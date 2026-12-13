{{--
    SYM-25: cegah 419 (token CSRF basi) di form tamu: masuk, akun demo, lupa dan atur ulang kata sandi.

    1. Alert peringatan bila server baru saja menolak token basi (bootstrap/app.php mengarahkan ke sini dengan flash
       "session_expired").
    2. Sebelum form POST dikirim, ambil ulang halaman ini untuk token terbaru dari sesi saat ini. Token berganti saat
       pengguna masuk/keluar di tab lain atau sesi kedaluwarsa. Bila ternyata sudah masuk di tab lain, langsung ke dasbor.
    3. Halaman yang dipulihkan dari back-forward cache (tombol Back) dimuat ulang dari server.

    Pakai: <x-auth.session-guard action="masuk" /> tepat sebelum <form>. Tanpa JS, langkah 1 tetap jalan.
--}}
@props(['action' => 'mengirim formulir ini'])

@if (session('session_expired'))
    <x-ui.alert variant="warning" class="mt-6" title="Sesi halaman ini sudah berakhir.">
        Halaman terlalu lama terbuka, atau Anda baru masuk/keluar di tab lain. Sesi baru sudah disiapkan, silakan {{ $action }} sekali lagi.
    </x-ui.alert>
@endif

@once
    <script>
        (() => {
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    window.location.reload();
                }
            });

            const pending = new WeakSet();

            document.addEventListener('submit', async (event) => {
                const form = event.target;

                if (! (form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post'
                    || ! form.querySelector('input[name="_token"]') || pending.has(form)) {
                    return;
                }

                event.preventDefault();
                pending.add(form);

                try {
                    const controller = new AbortController();
                    const timer = setTimeout(() => controller.abort(), 5000);
                    const response = await fetch(window.location.href, {
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: { Accept: 'text/html' },
                        signal: controller.signal,
                    });
                    clearTimeout(timer);

                    // Sudah masuk di tab lain: middleware guest mengalihkan ke dasbor.
                    if (response.redirected && new URL(response.url).pathname !== window.location.pathname) {
                        window.location.assign(response.url);
                        return;
                    }

                    const fresh = new DOMParser()
                        .parseFromString(await response.text(), 'text/html')
                        .querySelector('input[name="_token"]');

                    if (fresh && fresh.value) {
                        document.querySelectorAll('input[name="_token"]').forEach((input) => { input.value = fresh.value; });
                    }
                } catch (error) {
                    // Jaringan gagal: kirim dengan token yang ada; token basi tetap ditangani server.
                }

                HTMLFormElement.prototype.submit.call(form);
            }, true);
        })();
    </script>
@endonce
