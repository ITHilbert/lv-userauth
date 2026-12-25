<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature\Anmeldung;

use Composer\Autoload\ClassLoader;
use Illuminate\Filesystem\Filesystem;
use ITHilbert\UserAuth\Tests\Fixtures\User;
use Laravel\Sanctum\SanctumServiceProvider;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Passwortablauf neben Sanctum mit echten Cache-Dateien (Spec anmeldung/vorpruefungen, #5173).
 *
 * Eine kleine Anwendung im Temp-Ordner wird wie auf einem Server betrieben: `config:cache` und `route:cache` laufen als
 * eigene Prozesse, jeder Seitenaufruf ist ein eigener PHP-Prozess mit `public/index.php` (ohne Webserver und Port).
 * Die Prozesse erben die Umgebung des Testlaufs nicht; Host, vendor und Testbench werden nur gelesen.
 */
final class VorpruefungenMitCacheDateienTest extends TestCase
{
    private const NUTZER = 1;

    private string $app;

    /** @var array<string, string> */
    private array $cookies = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists(SanctumServiceProvider::class)) {
            $this->markTestSkipped('laravel/sanctum liegt nicht im vendor; ohne Sanctum gibt es das Fehlerbild nicht.');
        }

        $this->app = sys_get_temp_dir().'/userauth-vorpruefungen-'.getmypid().'-'.bin2hex(random_bytes(4));
        $this->anwendungAnlegen();
    }

    protected function tearDown(): void
    {
        if (isset($this->app)) {
            (new Filesystem)->deleteDirectory($this->app);
        }

        parent::tearDown();
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function cacheZustaende(): array
    {
        return ['ohne Cache-Dateien' => [false], 'mit Cache-Dateien' => [true]];
    }

    // AK2
    #[DataProvider('cacheZustaende')]
    public function test_abgelaufenes_passwort_leitet_um_und_ohne_ablauf_kommt_die_seite(bool $cache): void
    {
        $this->einrichten(ablauf: true, cache: $cache);

        // Gegenprobe: Die Anwendung läuft wirklich mit bzw. ohne Cache-Dateien
        $stand = json_decode($this->aufruf('/stand')['inhalt'], true);
        $this->assertSame($cache, $stand['configCache'] ?? null, 'configurationIsCached');
        $this->assertSame($cache, $stand['routenCache'] ?? null, 'routesAreCached');

        $this->assertSame(200, $this->aufruf('/anmelden')['status']);

        $antwort = $this->aufruf('/seite');
        $this->assertSame(302, $antwort['status'], 'Ablauf ein: Umleitung erwartet, Inhalt: '.substr($antwort['inhalt'], 0, 300));
        $this->assertSame($stand['passwortAendern'], $antwort['location']);

        // Ablauf aus: dieselbe Sitzung bekommt die Seite
        $this->einrichten(ablauf: false, cache: $cache);
        $antwort = $this->aufruf('/seite');
        $this->assertSame(200, $antwort['status'], 'Ablauf aus: Seite erwartet, Location: '.$antwort['location']);
        $this->assertSame('SEITE', $antwort['inhalt']);
    }

    /**
     * Schreibt `.env` und Routen. Mit Cache werden beide danach entfernt: Einstellung und Seite können dann nur noch aus
     * den Cache-Dateien kommen.
     */
    private function einrichten(bool $ablauf, bool $cache): void
    {
        $this->schreiben('.env', implode("\n", [
            'APP_KEY=base64:'.base64_encode(str_repeat('a', 32)),
            'APP_ENV=production',
            'APP_URL=http://localhost',
            'AUTH_MODEL='.User::class,
            'DB_CONNECTION=sqlite',
            'DB_DATABASE='.$this->app.'/database/db.sqlite',
            'SESSION_DRIVER=file',
            'CACHE_STORE=file',
            'QUEUE_CONNECTION=sync',
            'MAIL_MAILER=array',
            'LOG_CHANNEL=single',
            'USERAUTH_PASSWORD_POLICY_ENABLED='.($ablauf ? 'true' : 'false'),
        ]));
        $this->schreiben('routes/web.php', <<<'PHP'
            <?php
            use Illuminate\Support\Facades\Route;

            Route::get('/stand', [Pruefseite::class, 'stand']);
            Route::get('/anmelden', [Pruefseite::class, 'anmelden']);
            Route::get('/seite', [Pruefseite::class, 'seite'])->middleware('auth');
            PHP);

        if (! is_file($this->app.'/database/db.sqlite')) {
            $this->datenbankAnlegen();
        }

        if ($cache) {
            $this->artisan('config:cache');
            $this->artisan('route:cache');
            $this->assertFileExists($this->app.'/bootstrap/cache/config.php');
            $this->assertNotEmpty(glob($this->app.'/bootstrap/cache/routes-*.php'), 'Routen-Cache-Datei');

            unlink($this->app.'/.env');
            unlink($this->app.'/routes/web.php');
        }
    }

    private function datenbankAnlegen(): void
    {
        $this->schreiben('database/db.sqlite', '');
        $this->artisan('migrate', '--force');

        $db = new PDO('sqlite:'.$this->app.'/database/db.sqlite');
        $db->exec("INSERT INTO roles (id, role, role_display) VALUES (3, 'user', 'Anwender')");
        $db->prepare('INSERT INTO users (id, name, email, password, role_id, password_changed_at, created_at) VALUES (?, ?, ?, ?, 3, ?, ?)')
            ->execute([self::NUTZER, 'Anna', 'anna@example.test', 'unbenutzt', date('Y-m-d H:i:s', time() - 200 * 86400), date('Y-m-d H:i:s')]);
    }

    private function anwendungAnlegen(): void
    {
        foreach (['app', 'bootstrap/cache', 'database', 'public', 'routes', 'storage/logs', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views'] as $ordner) {
            mkdir($this->app.'/'.$ordner, 0700, true);
        }

        // Dasselbe vendor, mit dem dieser Test läuft
        $autoload = var_export(dirname((string) (new ReflectionClass(ClassLoader::class))->getFileName(), 2).'/autoload.php', true);
        $this->schreiben('autoload.php', <<<PHP
            <?php
            require {$autoload};
            require __DIR__.'/app/Pruefseite.php';
            PHP);

        $this->schreiben('bootstrap/app.php', <<<'PHP'
            <?php
            use Illuminate\Foundation\Application;

            return Application::configure(basePath: dirname(__DIR__))
                ->withProviders([
                    ITHilbert\UserAuth\UserAuthServiceProvider::class,
                    ITHilbert\LaravelKit\LaravelKitServiceProvider::class,
                    Laravel\Socialite\SocialiteServiceProvider::class,
                    Yajra\DataTables\DataTablesServiceProvider::class,
                    Laravel\Sanctum\SanctumServiceProvider::class,
                ], false)
                ->withRouting(web: __DIR__.'/../routes/web.php')
                ->withMiddleware()
                ->withExceptions()
                ->create();
            PHP);

        $this->schreiben('public/index.php', <<<'PHP'
            <?php
            require __DIR__.'/../autoload.php';
            (require __DIR__.'/../bootstrap/app.php')->handleRequest(Illuminate\Http\Request::capture());
            PHP);

        $this->schreiben('artisan', <<<'PHP'
            <?php
            require __DIR__.'/autoload.php';
            exit((require __DIR__.'/bootstrap/app.php')->handleCommand(new Symfony\Component\Console\Input\ArgvInput));
            PHP);

        $nutzer = self::NUTZER;
        $this->schreiben('app/Pruefseite.php', <<<PHP
            <?php
            final class Pruefseite
            {
                public function stand(): array
                {
                    return [
                        'configCache' => app()->configurationIsCached(),
                        'routenCache' => app()->routesAreCached(),
                        'passwortAendern' => route('password.edit'),
                    ];
                }

                public function anmelden(): string
                {
                    return Illuminate\Support\Facades\Auth::loginUsingId({$nutzer}) ? 'ANGEMELDET' : abort(500);
                }

                public function seite(): string
                {
                    return 'SEITE';
                }
            }
            PHP);

        // Ruft public/index.php wie ein Webserver auf und gibt die Antwort als JSON aus. PHP auf der Kommandozeile
        // verwirft Kopfzeilen (headers_list() bleibt leer); header() im Namensraum der Response fängt sie ab.
        $this->schreiben('aufruf.php', <<<'PHP'
            <?php
            namespace Symfony\Component\HttpFoundation {
                function header(string $zeile, bool $ersetzen = true, int $status = 0): void
                {
                    $GLOBALS['kopf'][] = $zeile;
                    \header($zeile, $ersetzen, $status);
                }
            }

            namespace {
                $kopf = [];
                [, $pfad, $cookies] = $argv;
                $_COOKIE = json_decode($cookies, true);
                $_SERVER = [
                    'REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $pfad, 'QUERY_STRING' => '', 'SERVER_PROTOCOL' => 'HTTP/1.1',
                    'HTTP_HOST' => 'localhost', 'SERVER_NAME' => 'localhost', 'SERVER_PORT' => '80', 'REMOTE_ADDR' => '127.0.0.1',
                    'SCRIPT_NAME' => '/index.php', 'PHP_SELF' => '/index.php', 'SCRIPT_FILENAME' => __DIR__.'/public/index.php',
                ] + $_SERVER;
                ob_start();
                register_shutdown_function(static function (): void {
                    $inhalt = (string) ob_get_clean();
                    echo json_encode(['status' => http_response_code(), 'kopf' => $GLOBALS['kopf'], 'inhalt' => $inhalt], JSON_INVALID_UTF8_SUBSTITUTE);
                });
                require __DIR__.'/public/index.php';
            }
            PHP);
    }

    /**
     * @return array{status: int|bool, location: string, inhalt: string}
     */
    private function aufruf(string $pfad): array
    {
        $ausgabe = $this->php(['aufruf.php', $pfad, json_encode((object) $this->cookies, JSON_THROW_ON_ERROR)], ['APP_RUNNING_IN_CONSOLE' => 'false']);
        $antwort = json_decode($ausgabe, true);
        $this->assertIsArray($antwort, "Aufruf {$pfad} ohne lesbare Antwort: ".substr($ausgabe, 0, 500));

        $location = '';
        foreach ($antwort['kopf'] as $zeile) {
            [$name, $wert] = explode(': ', $zeile, 2) + [1 => ''];
            if (strcasecmp($name, 'Location') === 0) {
                $location = $wert;
            }
            if (strcasecmp($name, 'Set-Cookie') === 0) {
                [$cookie, $inhalt] = explode('=', strtok($wert, ';'), 2);
                $this->cookies[$cookie] = urldecode($inhalt);
            }
        }

        return ['status' => $antwort['status'], 'location' => $location, 'inhalt' => $antwort['inhalt']];
    }

    private function artisan(string ...$argumente): void
    {
        $this->php(['artisan', ...$argumente, '--no-interaction']);
    }

    /**
     * @param  list<string>  $argumente
     * @param  array<string, string>  $umgebung
     */
    private function php(array $argumente, array $umgebung = []): string
    {
        $fehlerdatei = $this->app.'/storage/logs/stderr.log';
        $prozess = proc_open(
            [PHP_BINARY, ...$argumente],
            [['file', '/dev/null', 'r'], ['pipe', 'w'], ['file', $fehlerdatei, 'w']],
            $kanaele,
            $this->app,
            ['PATH' => (string) getenv('PATH'), ...$umgebung],
        );
        $this->assertIsResource($prozess);
        $ausgabe = (string) stream_get_contents($kanaele[1]);
        fclose($kanaele[1]);

        $this->assertSame(0, proc_close($prozess), $argumente[0].' '.($argumente[1] ?? '').': '.substr($ausgabe.file_get_contents($fehlerdatei), 0, 1500));

        return $ausgabe;
    }

    private function schreiben(string $datei, string $inhalt): void
    {
        file_put_contents($this->app.'/'.$datei, $inhalt);
    }
}
