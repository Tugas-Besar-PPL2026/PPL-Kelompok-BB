<?php

namespace Tests;

use Closure;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use Symfony\Component\Process\Process;

abstract class DuskTestCase extends BaseTestCase
{
    protected static ?Process $serveProcess = null;

    protected static bool $migrated = false;

    protected static mixed $previousErrorHandler = null;

    /**
     * Jeda antar browser callback (ms) agar alur Dusk tidak terlalu cepat.
     */
    protected int $duskStepPauseMs = 500;

    /**
     * Prepare for Dusk test execution.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        static::configureDatabaseFallback();

        if (! static::runningInSail()) {
            static::startChromeDriver(['--port=9515']);
            static::ensureLocalServerStarted();
        }
    }

    protected function setUp(): void
    {
        static::configureDatabaseFallback();

        parent::setUp();

        $consoleDir = base_path('tests/Browser/console');
        $screenshotsDir = base_path('tests/Browser/screenshots');
        if (! is_dir($consoleDir)) {
            @mkdir($consoleDir, 0777, true);
        }
        if (! is_dir($screenshotsDir)) {
            @mkdir($screenshotsDir, 0777, true);
        }

        if (static::$previousErrorHandler === null) {
            static::$previousErrorHandler = set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
                if (
                    str_contains($message, 'file_put_contents(/')
                    && str_contains($message, '.log)')
                    && str_contains($message, 'Permission denied')
                ) {
                    return true;
                }

                return false;
            });
        }

        if (! static::$migrated) {
            Artisan::call('migrate', ['--force' => true]);
            static::$migrated = true;
        }
    }

    public function browse(Closure $callback)
    {
        // Test dengan lebih dari satu jendela (misalnya function (Browser $first, Browser $second)) dijalankan apa adanya,
        // karena Dusk menentukan jumlah jendela dari jumlah parameter callback.
        if ((new \ReflectionFunction($callback))->getNumberOfParameters() > 1) {
            return parent::browse($callback);
        }

        $pauseMs = max(0, $this->duskStepPauseMs);

        return parent::browse(function ($browser) use ($callback, $pauseMs) {
            $callback($browser);

            if ($pauseMs > 0) {
                $browser->pause($pauseMs);
            }
        });
    }

    protected static function configureDatabaseFallback(): void
    {
        $basePath = dirname(__DIR__);
        $sqlitePath = $basePath.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'database.sqlite';

        $socket = @fsockopen('127.0.0.1', 3306, $errno, $errstr, 0.3);
        if (is_resource($socket)) {
            fclose($socket);

            return;
        }

        if (! file_exists($sqlitePath)) {
            @touch($sqlitePath);
        }

        $overrides = [
            'APP_URL' => 'http://127.0.0.1:8000',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => $sqlitePath,
            'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'file',
        ];

        foreach ($overrides as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    protected static function ensureLocalServerStarted(): void
    {
        if (static::$serveProcess !== null && static::$serveProcess->isRunning()) {
            return;
        }

        $socket = @fsockopen('127.0.0.1', 8000, $errno, $errstr, 0.3);
        if (is_resource($socket)) {
            fclose($socket);

            return;
        }

        $basePath = dirname(__DIR__);
        $publicPath = $basePath.DIRECTORY_SEPARATOR.'public';
        $serverScript = $basePath.DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR.'laravel'
            .DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR.'src'.DIRECTORY_SEPARATOR.'Illuminate'
            .DIRECTORY_SEPARATOR.'Foundation'.DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'server.php';

        // PBI-31: batas unggah dinaikkan agar uji berkas hasil pekerjaan 25 MB dapat berjalan.
        // upload_max_filesize 30M (> 25 MB batas aplikasi) dan post_max_size 32M (berkas + isian form).
        static::$serveProcess = new Process(
            [
                PHP_BINARY,
                '-d', 'variables_order=EGPCS',
                '-d', 'upload_max_filesize=30M',
                '-d', 'post_max_size=32M',
                '-S', '127.0.0.1:8000', $serverScript,
            ],
            $publicPath
        );
        static::$serveProcess->start();

        for ($i = 0; $i < 50; $i++) {
            $check = @fsockopen('127.0.0.1', 8000, $errno, $errstr, 0.1);
            if (is_resource($check)) {
                fclose($check);
                break;
            }
            usleep(100_000);
        }

        register_shutdown_function(static function (): void {
            if (static::$serveProcess !== null && static::$serveProcess->isRunning()) {
                static::$serveProcess->stop(1);
                static::$serveProcess = null;
            }
        });
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments(collect([
            $this->shouldStartMaximized()
                ? '--start-maximized'
                : '--window-size=1920,1600',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                //'--headless=new',
            ]);
        })->all());

        // Matikan Password Manager dan cek kebocoran password supaya pop-up "Change your password" tidak menutupi halaman saat test.
        $options->addArguments(['--disable-features=PasswordLeakDetection,PasswordCheck', '--disable-save-password-bubble']);
        $options->setExperimentalOption('prefs', [
            'credentials_enable_service' => false,
            'profile.password_manager_enabled' => false,
            'profile.password_manager_leak_detection' => false,
        ]);

        if ($binary = static::resolveBrowserBinary()) {
            $options->setBinary($binary);
        }

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY,
                $options
            )
        );
    }

    protected static function resolveBrowserBinary(): ?string
    {
        $candidates = array_filter([
            $_ENV['DUSK_CHROME_BINARY'] ?? env('DUSK_CHROME_BINARY'),
            'C:\\Program Files\\BraveSoftware\\Brave-Browser\\Application\\brave.exe',
            'C:\\Program Files (x86)\\BraveSoftware\\Brave-Browser\\Application\\brave.exe',
            getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA').'\\BraveSoftware\\Brave-Browser\\Application\\brave.exe' : null,
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            getenv('LOCALAPPDATA') ? getenv('LOCALAPPDATA').'\\Google\\Chrome\\Application\\chrome.exe' : null,
        ]);

        foreach ($candidates as $path) {
            if (is_string($path) && file_exists($path)) {
                return $path;
            }
        }

        return null;
    }
}