[CmdletBinding()]
param(
    [ValidateNotNullOrEmpty()]
    [string] $MySqlBin,

    [ValidateRange(1, 5)]
    [int] $Repeat = 2,

    [ValidatePattern('^[A-Za-z0-9-]+$')]
    [string] $Group = 'dusk-pilot',

    [switch] $Browse
)

$ErrorActionPreference = 'Stop'
$mysqlBinaries = @('mysqld.exe', 'mysql.exe', 'mysqladmin.exe')

if (-not $MySqlBin) {
    $mysqlCandidates = @(
        Get-Command mysqld.exe -CommandType Application -All -ErrorAction SilentlyContinue |
            ForEach-Object { Split-Path -Parent $_.Source }

        foreach ($programFiles in @($env:ProgramFiles, ${env:ProgramFiles(x86)}) | Select-Object -Unique) {
            if ($programFiles) {
                Get-ChildItem -Path (Join-Path $programFiles 'MySQL/MySQL Server */bin') -Directory -ErrorAction SilentlyContinue |
                    Select-Object -ExpandProperty FullName
            }
        }
    )

    $seenCandidates = [System.Collections.Generic.HashSet[string]]::new([System.StringComparer]::OrdinalIgnoreCase)
    $normalizedCandidates = foreach ($candidate in $mysqlCandidates) {
        if (-not $candidate) { continue }
        $resolved = Resolve-Path -LiteralPath $candidate -ErrorAction SilentlyContinue
        if ($resolved) {
            $normalized = $resolved.Path.TrimEnd('\', '/')
            if ($seenCandidates.Add($normalized)) {
                $normalized
            }
        }
    }

    $mysqlMatches = @($normalizedCandidates | Where-Object {
        $candidate = $_
        $missing = @($mysqlBinaries | Where-Object {
            -not (Test-Path -LiteralPath (Join-Path $candidate $_) -PathType Leaf)
        })
        $missing.Count -eq 0
    })

    if ($mysqlMatches.Count -eq 0) {
        throw 'MySQL Server tidak ditemukan di PATH atau Program Files. Jika sudah terpasang, berikan -MySqlBin dengan folder yang berisi mysqld.exe, mysql.exe, dan mysqladmin.exe.'
    }
    if ($mysqlMatches.Count -gt 1) {
        throw "Beberapa instalasi MySQL ditemukan. Pilih satu folder dengan -MySqlBin:`n$($mysqlMatches -join "`n")"
    }

    $MySqlBin = $mysqlMatches[0]
    Write-Host "MySQL ditemukan di $MySqlBin"
}

$MySqlBin = (Resolve-Path -LiteralPath $MySqlBin).Path
$serverBinary = Join-Path $MySqlBin 'mysqld.exe'
$clientBinary = Join-Path $MySqlBin 'mysql.exe'
$adminBinary = Join-Path $MySqlBin 'mysqladmin.exe'
$phpBinary = (Get-Command php.exe -CommandType Application | Select-Object -First 1).Source
$repo = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
$run = [guid]::NewGuid().ToString('N').Substring(0, 12)
$runtime = Join-Path $repo "storage/framework/dusk-pilot/$run"
$mysqlPort = 33317
$appPort = 8017
$driverPort = 19515
$url = "http://127.0.0.1:$appPort"
$mysqlServer = $null
$appServer = $null
$previous = @{}
$mysqlConnection = @('--no-defaults', '--protocol=TCP', '--host=127.0.0.1', "--port=$mysqlPort", '--user=root')

function Assert-DuskPortFree([int] $Port) {
    $listener = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, $Port)
    try { $listener.Start() } finally { $listener.Stop() }
}

function Invoke-DuskPhp([string[]] $CommandArguments) {
    & $phpBinary @CommandArguments
    if ($LASTEXITCODE -ne 0) {
        throw "PHP gagal ($LASTEXITCODE) ketika menjalankan $($CommandArguments -join ' ')."
    }
}

function Set-DuskProcessEnvironment([hashtable] $Values) {
    foreach ($name in $Values.Keys) {
        if (-not $previous.ContainsKey($name)) {
            $previous[$name] = [Environment]::GetEnvironmentVariable($name, 'Process')
        }
        [Environment]::SetEnvironmentVariable($name, $Values[$name], 'Process')
    }
}

function Wait-DuskApp {
    for ($attempt = 1; $attempt -le 40; $attempt++) {
        if ($appServer.HasExited) { throw "Server aplikasi berhenti. Periksa log di $runtime." }
        try {
            $response = Invoke-WebRequest -Uri "$url/login" -UseBasicParsing -TimeoutSec 3
            if ($response.StatusCode -eq 200) { return }
        } catch {
            if ($_.Exception.Response) { throw }
        }
        Start-Sleep -Milliseconds 250
    }
    throw "Server aplikasi belum siap. Periksa log di $runtime."
}

Push-Location -LiteralPath $repo
try {
    foreach ($binary in @($serverBinary, $clientBinary, $adminBinary)) {
        if (-not (Test-Path -LiteralPath $binary -PathType Leaf)) { throw "Biner MySQL tidak ditemukan: $binary" }
    }
    if (-not (Test-Path -LiteralPath 'public/build/manifest.json') -or (Test-Path -LiteralPath 'public/hot')) {
        throw 'Siapkan manifest dengan npm run build dan hentikan mode hot Vite sebelum pilot.'
    }
    if ((Test-Path -LiteralPath '.env.dusk.dusk-pilot') -or (Test-Path -LiteralPath '.env.dusk')) {
        throw 'Ada file .env.dusk.dusk-pilot atau .env.dusk. Runner memakai environment proses agar Dusk tidak menukar .env.'
    }
    foreach ($port in @($mysqlPort, $appPort, $driverPort)) { Assert-DuskPortFree $port }

    New-Item -ItemType Directory -Path $runtime | Out-Null
    $data = Join-Path $runtime 'mysql'
    $mysqlBase = Split-Path -Parent $MySqlBin
    Write-Host "Menyiapkan MySQL sementara di $runtime"
    $initialize = Start-Process -FilePath $serverBinary -WindowStyle Hidden -PassThru -Wait -ArgumentList @(
        '--no-defaults', '--initialize-insecure', "--basedir=`"$mysqlBase`"", "--datadir=`"$data`"",
        "--log-error=`"$runtime/mysql-init.log`""
    )
    if ($initialize.ExitCode -ne 0) { throw "Inisialisasi MySQL gagal. Periksa $runtime/mysql-init.log." }

    $mysqlServer = Start-Process -FilePath $serverBinary -WindowStyle Hidden -PassThru -ArgumentList @(
        '--no-defaults', "--basedir=`"$mysqlBase`"", "--datadir=`"$data`"",
        '--bind-address=127.0.0.1', "--port=$mysqlPort", '--mysqlx=OFF', '--skip-log-bin',
        '--innodb-flush-log-at-trx-commit=2',
        "--log-error=`"$runtime/mysql.log`""
    )
    for ($attempt = 1; $attempt -le 30; $attempt++) {
        if ($mysqlServer.HasExited) { throw "MySQL berhenti. Periksa $runtime/mysql.log." }
        & $adminBinary @mysqlConnection --silent ping 2>$null
        if ($LASTEXITCODE -eq 0) { break }
        Start-Sleep -Milliseconds 500
    }
    if ($LASTEXITCODE -ne 0) { throw 'MySQL sementara belum siap.' }
    $verifiedDir = (& $clientBinary @mysqlConnection --batch --skip-column-names -e 'SELECT @@datadir').TrimEnd('\', '/')
    if ((Resolve-Path -LiteralPath $verifiedDir).Path -ne (Resolve-Path -LiteralPath $data).Path) {
        throw 'Port menunjuk ke direktori data MySQL yang berbeda.'
    }

    for ($iteration = 1; $iteration -le $Repeat; $iteration++) {
        $token = [guid]::NewGuid().ToString('N')
        $database = 'symbionusa_dusk_' + $token.Substring(0, 12)
        $dbUser = 'dusk_' + $token.Substring(0, 12)
        $dbPassword = [guid]::NewGuid().ToString('N')
        $sql = "CREATE DATABASE $database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER '$dbUser'@'127.0.0.1' IDENTIFIED BY '$dbPassword'; GRANT ALL ON $database.* TO '$dbUser'@'127.0.0.1';"
        $sql | & $clientBinary @mysqlConnection
        if ($LASTEXITCODE -ne 0) { throw 'Gagal membuat skema dan akun khusus pilot.' }

        $key = [byte[]]::new(32)
        $random = [Security.Cryptography.RandomNumberGenerator]::Create()
        try { $random.GetBytes($key) } finally { $random.Dispose() }
        Set-DuskProcessEnvironment @{
            APP_ENV = 'dusk-pilot'; APP_URL = $url; APP_DEBUG = 'false'
            APP_KEY = 'base64:' + [Convert]::ToBase64String($key)
            APP_CONFIG_CACHE = "$runtime/config.php"; APP_ROUTES_CACHE = "$runtime/routes.php"
            APP_MAINTENANCE_DRIVER = 'file'; DEMO_LOGIN = 'false'
            DB_CONNECTION = 'mysql'; DB_HOST = '127.0.0.1'; DB_PORT = "$mysqlPort"
            DB_DATABASE = $database; DB_USERNAME = $dbUser; DB_PASSWORD = $dbPassword
            DB_URL = '(empty)'; DB_SOCKET = '(empty)'
            DUSK_PILOT_DATABASE = $database; SESSION_DRIVER = 'database'
            SESSION_COOKIE = $dbUser; SESSION_DOMAIN = '(null)'; SESSION_SECURE_COOKIE = 'false'
            CACHE_STORE = 'array'; QUEUE_CONNECTION = 'sync'; MAIL_MAILER = 'array'
            BROADCAST_CONNECTION = 'null'; LOG_CHANNEL = 'stderr'
        }

        Write-Host "Run $iteration/$Repeat pada database $database"
        Invoke-DuskPhp @('artisan', 'migrate', '--force', '--no-interaction')
        $router = Join-Path $repo 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'
        $appServer = Start-Process -FilePath $phpBinary -WorkingDirectory "$repo/public" -WindowStyle Hidden -PassThru -ArgumentList @(
            '-S', "127.0.0.1:$appPort", "`"$router`""
        ) -RedirectStandardOutput "$runtime/app-$iteration.out.log" -RedirectStandardError "$runtime/app-$iteration.err.log"
        try {
            Wait-DuskApp
            $arguments = @('artisan', 'dusk', '--without-tty', "--group=$Group", "--log-junit=$runtime/run-$iteration.xml")
            if ($Browse) { $arguments += '--browse' }
            Invoke-DuskPhp $arguments
        } finally {
            if ($appServer -and -not $appServer.HasExited) {
                $appServer.Kill()
                $appServer.WaitForExit()
            }
        }
    }
    Write-Host "Hasil dan log tersimpan di $runtime"
} finally {
    if ($mysqlServer -and -not $mysqlServer.HasExited) {
        & $adminBinary @mysqlConnection shutdown
        if (-not $mysqlServer.WaitForExit(10000) -and -not $mysqlServer.HasExited) {
            $mysqlServer.Kill()
        }
    }
    foreach ($name in $previous.Keys) {
        [Environment]::SetEnvironmentVariable($name, $previous[$name], 'Process')
    }
    Pop-Location
}
