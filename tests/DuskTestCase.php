<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\TestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use RuntimeException;

abstract class DuskTestCase extends TestCase
{
    #[BeforeClass]
    public static function prepare(): void
    {
        static::startChromeDriver(['--port=19515']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $database = getenv('DUSK_PILOT_DATABASE');
        $connection = config('database.connections.mysql');

        if (! app()->environment('dusk-pilot')
            || ! is_string($database)
            || ! preg_match('/^symbionusa_dusk_[a-f0-9]{12}$/D', $database)
            || config('database.default') !== 'mysql'
            || $connection['host'] !== '127.0.0.1'
            || ! empty($connection['url'])
            || $connection['database'] !== $database
            || DB::connection()->getDatabaseName() !== $database
            || DB::selectOne('select database() as db')->db !== $database
        ) {
            throw new RuntimeException('Jalankan tes browser melalui lingkungan Dusk yang terisolasi.');
        }

        // Dusk dapat memakai browser yang sama. Setiap tes memulai sesi tamu.
        $this->browse(fn ($browser) => $browser->driver->manage()->deleteAllCookies());
    }

    protected function driver(): RemoteWebDriver
    {
        $arguments = ['--window-size=1440,1000', '--disable-search-engine-choice-screen', '--disable-smooth-scrolling'];

        if (! $this->hasHeadlessDisabled()) {
            $arguments[] = '--headless=new';
        }

        return RemoteWebDriver::create(
            'http://127.0.0.1:19515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY,
                (new ChromeOptions)->addArguments($arguments),
            ),
        );
    }
}
