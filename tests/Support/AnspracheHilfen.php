<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Support;

use Composer\Autoload\ClassLoader;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use ReflectionClass;
use Symfony\Component\Finder\Finder;

/**
 * Hilfen zur Ansprache (texte/ansprache, #5356): geladene Texte, Suche nach Sie-Formen und eine kleine Anwendung im
 * Temp-Ordner, die mit echten Dateien aus `config:cache` und `view:cache` läuft.
 */
trait AnspracheHilfen
{
    private const SIE_FORM = '/\b(?:Sie|Ihr|Ihre|Ihren|Ihrem|Ihrer|Ihres|Ihnen)\b/u';

    private const DU_FORM = '/\b(?:du|dich|dir|dein(?:e|en|em|er|es)?)\b/iu';

    protected static function paketOrdner(string $relativ = ''): string
    {
        return dirname(__DIR__, 2).'/'.$relativ;
    }

    /** @return list<string> */
    protected static function gruppen(string $sprache): array
    {
        return array_map(static fn (string $datei): string => basename($datei, '.php'), glob(self::paketOrdner("src/Resources/lang/{$sprache}/*.php")) ?: []);
    }

    /**
     * Texte des Pakets, wie sie die laufende App in genau dieser Sprache lädt (ohne Rückfall auf eine andere).
     *
     * @return array<string, mixed> z. B. `password.mail.einleitung` => Text; global: `(global) auth.failed`
     */
    protected function geladeneTexte(string $sprache): array
    {
        $texte = [];
        foreach (self::gruppen($sprache) as $gruppe) {
            $texte[$gruppe] = Lang::getLoader()->load($sprache, $gruppe, 'userauth');
        }

        return Arr::dot($texte) + Arr::dot(Lang::getLoader()->load($sprache, 'auth'), '(global) auth.');
    }

    /** @return array<string, mixed> Texte direkt aus src/Resources/lang */
    protected static function texteAusDateien(string $sprache): array
    {
        $texte = [];
        foreach (self::gruppen($sprache) as $gruppe) {
            $texte[$gruppe] = require self::paketOrdner("src/Resources/lang/{$sprache}/{$gruppe}.php");
        }

        return Arr::dot($texte) + Arr::dot(require self::paketOrdner("src/Resources/lang/global/{$sprache}/auth.php"), '(global) auth.');
    }

    /**
     * Fest eingebaute Sie-Texte: Views ohne Blade-Kommentare, String-Literale im PHP-Code, JavaScript ohne Kommentare.
     * Die Sprachdateien fehlen hier absichtlich, sie prüft der Test über die geladenen Texte.
     *
     * @return list<string> `datei: Fundstelle`
     */
    protected static function festeSieTexte(string $quellordner): array
    {
        $funde = [];
        $dateien = (new Finder)->files()->in($quellordner)->name(['*.php', '*.js'])->notPath('#(^|/)Resources/lang(-du)?/#')->sortByName();
        foreach ($dateien as $datei) {
            $inhalt = $datei->getContents();
            $texte = match (true) {
                str_ends_with($datei->getFilename(), '.blade.php') => [(string) preg_replace('/\{\{--.*?--\}\}/s', '', $inhalt)],
                $datei->getExtension() === 'js' => [self::ohneJsKommentare($inhalt)],
                default => array_map(
                    static fn (\PhpToken $token): string => $token->text,
                    array_filter(\PhpToken::tokenize($inhalt), static fn (\PhpToken $token): bool => $token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML])),
                ),
            };
            foreach ($texte as $text) {
                if (preg_match_all('/.*'.substr(self::SIE_FORM, 1, -2).'.*/u', $text, $treffer) > 0) {
                    foreach ($treffer[0] as $zeile) {
                        $funde[] = $datei->getRelativePathname().': '.trim($zeile);
                    }
                }
            }
        }

        return $funde;
    }

    /** Strings bleiben stehen, damit `//` in einer Adresse nicht als Kommentar zählt. */
    private static function ohneJsKommentare(string $js): string
    {
        return (string) preg_replace_callback(
            '~("(?:\\\\.|[^"\\\\\n])*"|\'(?:\\\\.|[^\'\\\\\n])*\'|`(?:\\\\.|[^`\\\\])*`)|//[^\n]*|/\*.*?\*/~s',
            static fn (array $treffer): string => $treffer[1] ?? '',
            $js,
        );
    }

    /** HTML so, wie es ein Mensch liest: Entities aufgelöst, Umbrüche als ein Leerzeichen. */
    protected static function lesbar(string $html): string
    {
        return (string) preg_replace('/\s+/u', ' ', html_entity_decode($html, ENT_QUOTES | ENT_HTML5));
    }

    protected function temporaererOrdner(): string
    {
        $ordner = sys_get_temp_dir().'/userauth-ansprache-'.getmypid().'-'.bin2hex(random_bytes(4));
        File::makeDirectory($ordner, 0700, true);

        return $this->temporaer[] = $ordner;
    }

    /** @param array<string, string> $dateien Pfad relativ zum Ordner => Inhalt */
    protected static function dateienSchreiben(string $ordner, array $dateien): void
    {
        foreach ($dateien as $pfad => $inhalt) {
            File::ensureDirectoryExists(dirname($ordner.'/'.$pfad));
            File::put($ordner.'/'.$pfad, $inhalt);
        }
    }

    protected function anwendungMitDuAnlegen(): string
    {
        $app = $this->temporaererOrdner();
        foreach (['app', 'bootstrap/cache', 'resources/views', 'storage/logs', 'storage/framework/views'] as $ordner) {
            File::makeDirectory($app.'/'.$ordner, 0700, true);
        }
        $autoload = var_export(dirname((string) (new ReflectionClass(ClassLoader::class))->getFileName(), 2).'/autoload.php', true);

        self::dateienSchreiben($app, [
            '.env' => implode("\n", [
                'APP_KEY=base64:'.base64_encode(str_repeat('a', 32)), 'APP_ENV=production', 'APP_LOCALE=de',
                'DB_CONNECTION=sqlite', 'DB_DATABASE=:memory:', 'SESSION_DRIVER=array', 'CACHE_STORE=array',
                'QUEUE_CONNECTION=sync', 'MAIL_MAILER=array', 'LOG_CHANNEL=single', 'USERAUTH_ANSPRACHE=du',
            ]),
            // `view:cache` liest daraus den Namensraum der Anwendung
            'composer.json' => '{"autoload":{"psr-4":{"App\\\\":"app/"}}}',
            'app.php' => <<<PHP
                <?php
                require_once {$autoload};

                return Illuminate\Foundation\Application::configure(basePath: __DIR__)
                    ->withProviders([
                        ITHilbert\UserAuth\UserAuthServiceProvider::class,
                        ITHilbert\LaravelKit\LaravelKitServiceProvider::class,
                        Laravel\Socialite\SocialiteServiceProvider::class,
                        Yajra\DataTables\DataTablesServiceProvider::class,
                    ], false)
                    ->withRouting(web: __DIR__.'/routes.php')
                    ->withMiddleware()
                    ->withExceptions()
                    ->create();
                PHP,
            'routes.php' => "<?php\n",
            'artisan' => <<<'PHP'
                <?php
                $app = require __DIR__.'/app.php';
                exit($app->handleCommand(new Symfony\Component\Console\Input\ArgvInput));
                PHP,
            'seite.php' => <<<'PHP'
                <?php
                $app = require __DIR__.'/app.php';
                $antwort = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle(Illuminate\Http\Request::create($argv[1]));
                echo json_encode(['configCache' => $app->configurationIsCached(), 'status' => $antwort->getStatusCode(), 'html' => $antwort->getContent()]);
                PHP,
        ]);
        // `config:cache` lädt die App über diesen Pfad ein zweites Mal
        File::put($app.'/bootstrap/app.php', "<?php\nreturn require dirname(__DIR__).'/app.php';\n");

        return $app;
    }

    /** Eigener PHP-Prozess ohne die Umgebung des Testlaufs. */
    protected function phpProzess(string $app, string ...$argumente): string
    {
        $prozess = proc_open(
            [PHP_BINARY, ...$argumente],
            [['file', '/dev/null', 'r'], ['pipe', 'w'], ['file', $app.'/storage/logs/stderr.log', 'w']],
            $kanaele,
            $app,
            ['PATH' => (string) getenv('PATH')],
        );
        $this->assertIsResource($prozess);
        $ausgabe = (string) stream_get_contents($kanaele[1]);
        fclose($kanaele[1]);
        $this->assertSame(0, proc_close($prozess), implode(' ', $argumente).': '.substr($ausgabe.File::get($app.'/storage/logs/stderr.log'), 0, 1500));

        return $ausgabe;
    }
}
