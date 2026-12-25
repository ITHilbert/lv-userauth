<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use ITHilbert\UserAuth\Mail\PasswortZuruecksetzenLink;
use ITHilbert\UserAuth\Mail\RegistrierungBestaetigen;
use ITHilbert\UserAuth\Mail\SocialAccountLinked;
use ITHilbert\UserAuth\Mail\SocialLinkConfirmation;
use ITHilbert\UserAuth\Mail\TwoFactorCode;
use ITHilbert\UserAuth\Tests\Support\AnspracheHilfen;
use ITHilbert\UserAuth\Tests\Support\VerwaltungSeitenHilfe;
use ITHilbert\UserAuth\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Deutsche Texte in Sie- oder Du-Form über `userauth.ansprache` (Spec texte/ansprache, #5356).
 *
 * Der Provider liest den Wert beim Booten: `starten()` baut die App mit dem gewünschten Wert neu auf.
 */
final class AnspracheTest extends TestCase
{
    use AnspracheHilfen;
    use VerwaltungSeitenHilfe;

    private const NICHT_GESETZT = '__nicht_gesetzt__';

    /** Sätze, die vor #5356 fest in den Views standen */
    private const NEUE_SCHLUESSEL = [
        'login.untertitel', 'password.reset_text', 'password.forgotten_text_email',
        'user.delete_frage', 'role.delete_frage', 'permission.delete_frage',
    ];

    private mixed $ansprache = self::NICHT_GESETZT;

    private ?string $sprachordner = null;

    /** @var list<string> */
    private array $temporaer = [];

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.locale', 'de');
        $app['config']->set('userauth.registration', ['enabled' => true, 'role' => 'user', 'verify_ttl_minutes' => 60]);
        if ($this->ansprache !== self::NICHT_GESETZT) {
            $app['config']->set('userauth.ansprache', $this->ansprache);
        }
        if ($this->sprachordner !== null) {
            $app->useLangPath($this->sprachordner);
        }
    }

    /** Nur die Tests mit Datenbank migrieren, siehe `starten()`. */
    protected function defineDatabaseMigrations(): void {}

    protected function tearDown(): void
    {
        foreach ($this->temporaer as $ordner) {
            File::deleteDirectory($ordner);
        }

        parent::tearDown();
    }

    private function starten(mixed $ansprache, bool $datenbank = false): void
    {
        $this->ansprache = $ansprache;
        $this->refreshApplication();

        if ($datenbank) {
            parent::defineDatabaseMigrations();
            $this->artisan('migrate')->run();
            $this->verwaltungAufbauen('adminviews');
        }
    }

    /** @return array<string, string> Seite => lesbarer Inhalt */
    private function seiten(): array
    {
        $seiten = [];
        foreach ([
            'login' => route('login'),
            'password.forgotten' => route('password.forgotten'),
            'password.editwithtoken' => route('password.editwithtoken', ['token' => 'abc123', 'email' => 'ziel@example.test']),
            'register' => route('register'),
        ] as $name => $url) {
            $seiten[$name] = self::lesbar((string) $this->get($url)->assertOk()->getContent());
        }
        foreach (['user', 'role', 'permission'] as $liste) {
            $seiten[$liste] = self::lesbar($this->verwaltungSeite($liste));
        }

        return $seiten;
    }

    /** @return array<string, array{0: Mailable, 1: string}> Mail und Schlüssel eines Satzes mit Anrede */
    private static function mails(): array
    {
        return [
            'PasswortZuruecksetzenLink' => [new PasswortZuruecksetzenLink('https://example.test/r', 60), 'password.mail.einleitung'],
            'RegistrierungBestaetigen' => [new RegistrierungBestaetigen('https://example.test/b', 60), 'registrierung.mail.einleitung'],
            'SocialAccountLinked' => [new SocialAccountLinked('Google'), 'social.mail.linked_intro'],
            'SocialLinkConfirmation' => [new SocialLinkConfirmation('https://example.test/c', 'Google', 60), 'social.mail.confirmation_intro'],
            'TwoFactorCode' => [new TwoFactorCode('123456', 10), 'zwei_faktor.mail.code'],
        ];
    }

    private static function mailText(Mailable $mail): string
    {
        return self::lesbar($mail->envelope()->subject.' '.$mail->render());
    }

    /** @return array<string, array{0: mixed}> */
    public static function werteFuerSie(): array
    {
        return [
            'nicht gesetzt' => [self::NICHT_GESETZT], 'sie' => ['sie'], 'leer' => [''], 'null' => [null],
            'unbekannt' => ['xyz'], 'Array' => [['du']],
        ];
    }

    // AK1
    #[DataProvider('werteFuerSie')]
    public function test_ohne_oder_mit_ungueltigem_wert_bleibt_die_sie_form(mixed $wert): void
    {
        $this->starten($wert);

        $this->assertStringContainsString('Melden Sie sich mit Ihrem Konto an', self::lesbar((string) $this->get(route('login'))->assertOk()->getContent()));
        $this->assertStringContainsString('Ihr Sicherheitscode', self::mailText(new TwoFactorCode('123456', 10)));
    }

    // AK1
    public function test_wortlaut_der_seiten_bleibt_ohne_einstellung_wie_bisher(): void
    {
        $this->starten(self::NICHT_GESETZT, datenbank: true);
        $seiten = $this->seiten();

        foreach ([
            'login' => 'Melden Sie sich mit Ihrem Konto an',
            'password.forgotten' => 'Geben Sie Ihre E-Mail-Adresse ein — wir senden Ihnen einen Reset-Link.',
            'password.editwithtoken' => 'Geben Sie Ihr neues Passwort ein.',
            'register' => 'Legen Sie ein neues Konto an',
            'user' => 'Wollen Sie wirklich diesen Benutzer löschen?',
            'role' => 'Wollen Sie wirklich diese Rolle löschen?',
            'permission' => 'Wollen Sie wirklich dieses Recht löschen?',
        ] as $seite => $satz) {
            $this->assertStringContainsString($satz, $seiten[$seite], $seite);
        }
        $this->assertSame('Ihr Passwort ist abgelaufen. Bitte vergeben Sie aus Sicherheitsgründen ein neues.', __('userauth::password.abgelaufen'));
    }

    /** @return array<string, array{0: string}> */
    public static function werteFuerDu(): array
    {
        return ['du' => ['du'], 'Großschreibung und Leerzeichen' => [' DU ']];
    }

    // AK2
    #[DataProvider('werteFuerDu')]
    public function test_bei_du_stehen_alle_seiten_in_der_du_form(string $wert): void
    {
        $this->starten($wert, datenbank: true);
        $seiten = $this->seiten();

        foreach ([
            'login' => 'login.untertitel',
            'password.forgotten' => 'password.forgotten_text_email',
            'password.editwithtoken' => 'password.reset_text',
            'register' => 'registrierung.schon_registriert',
            'user' => 'user.delete_frage',
            'role' => 'role.delete_frage',
            'permission' => 'permission.delete_frage',
        ] as $seite => $schluessel) {
            $satz = (string) __('userauth::'.$schluessel);
            $this->assertMatchesRegularExpression(self::DU_FORM, $satz, $schluessel);
            $this->assertStringContainsString($satz, $seiten[$seite], $seite);
            $this->assertDoesNotMatchRegularExpression(self::SIE_FORM, $seiten[$seite], $seite);
        }
    }

    // AK2
    public function test_bei_du_stehen_alle_mails_in_der_du_form(): void
    {
        $this->starten('du');
        $mails = self::mails();
        $klassen = array_map(static fn (string $datei): string => basename($datei, '.php'), glob(self::paketOrdner('src/Mail/*.php')) ?: []);
        $this->assertEqualsCanonicalizing($klassen, array_keys($mails), 'jede Mail des Pakets ist dabei');

        foreach ($mails as $name => [$mail, $schluessel]) {
            $satz = (string) __('userauth::'.$schluessel, ['provider' => 'Google', 'minutes' => 60]);
            $text = self::mailText($mail);
            $this->assertMatchesRegularExpression(self::DU_FORM, $satz, $schluessel);
            $this->assertStringContainsString($satz, $text, $name);
            $this->assertDoesNotMatchRegularExpression(self::SIE_FORM, $text, $name);
        }
    }

    // AK1, AK2
    public function test_meldung_der_drosselung_ist_in_beiden_ansprachen_dieselbe_und_neutral(): void
    {
        $this->starten('sie');
        $sie = __('auth.throttle', ['seconds' => 30]);
        $this->starten('du');

        $this->assertSame($sie, __('auth.throttle', ['seconds' => 30]));
        $this->assertStringContainsString('30 Sekunden', $sie);
        $this->assertDoesNotMatchRegularExpression('/\bversuche\b/u', $sie, 'Du-Befehlsform');
        $this->assertDoesNotMatchRegularExpression(self::SIE_FORM, $sie);
    }

    // AK3
    public function test_bei_du_fehlt_kein_text_und_texte_ohne_anrede_bleiben_gleich(): void
    {
        foreach (['de', 'en'] as $sprache) {
            foreach (self::gruppen($sprache) as $gruppe) {
                $this->assertFileExists(self::paketOrdner("src/Resources/lang-du/{$sprache}/{$gruppe}.php"));
            }
        }

        $this->starten('du');
        $du = $this->geladeneTexte('de');
        foreach (self::texteAusDateien('de') as $schluessel => $deutsch) {
            $this->assertIsString($du[$schluessel] ?? null, $schluessel);
            $this->assertNotSame('', trim($du[$schluessel]), $schluessel);
            if (preg_match(self::SIE_FORM, $deutsch) !== 1) {
                $this->assertSame($deutsch, $du[$schluessel], $schluessel);
            }
        }
        $this->assertSame('Passwort ändern', __('userauth::password.header_change'));
    }

    // AK4
    public function test_text_der_anwendung_gilt_in_beiden_ansprachen_und_der_rest_folgt_der_einstellung(): void
    {
        $this->sprachordner = $this->temporaererOrdner();
        self::dateienSchreiben($this->sprachordner, [
            'vendor/userauth/de/login.php' => "<?php return ['untertitel' => 'Eigener Satz der Anwendung'];",
            'vendor/userauth/de/password.php' => "<?php return ['mail' => ['einleitung' => 'Eigene Einleitung der Anwendung']];",
        ]);

        foreach (['sie' => self::SIE_FORM, 'du' => self::DU_FORM] as $ansprache => $form) {
            $this->starten($ansprache);
            $this->assertStringContainsString('Eigener Satz der Anwendung', self::lesbar((string) $this->get(route('login'))->assertOk()->getContent()), $ansprache);
            $this->assertStringContainsString('Eigene Einleitung der Anwendung', self::mailText(new PasswortZuruecksetzenLink('https://example.test/r', 60)), $ansprache);

            foreach (['login.seite_text', 'password.mail.ignorieren', 'password.abgelaufen'] as $schluessel) {
                $this->assertMatchesRegularExpression($form, (string) __('userauth::'.$schluessel), $ansprache.': '.$schluessel);
            }
        }
    }

    // AK5
    public function test_englische_texte_sind_bei_du_dieselben_und_die_neuen_saetze_gibt_es_auch_englisch(): void
    {
        $this->starten('sie');
        $sie = $this->geladeneTexte('en');
        $this->starten('du');

        $this->assertSame(self::texteAusDateien('en'), $sie);
        $this->assertSame($sie, $this->geladeneTexte('en'));
        foreach (self::NEUE_SCHLUESSEL as $schluessel) {
            $this->assertTrue(Lang::hasForLocale('userauth::'.$schluessel, 'en'), $schluessel);
        }
    }

    // AK6
    public function test_bei_du_gibt_es_in_den_sprachdateien_keine_sie_form(): void
    {
        $funde = fn (): array => array_keys(array_filter($this->geladeneTexte('de'), static fn (mixed $text): bool => preg_match(self::SIE_FORM, (string) $text) === 1));

        // Gegenprobe: Bei „sie“ schlägt dieselbe Suche an, auch bei verschachtelten Texten
        $this->starten('sie');
        $this->assertContains('login.seite_text', $funde());
        $this->assertContains('password.mail.einleitung', $funde());

        $this->starten('du');
        $this->assertSame([], $funde());
    }

    // AK6
    public function test_weder_views_noch_code_enthalten_feste_sie_texte(): void
    {
        $this->assertSame([], self::festeSieTexte(self::paketOrdner('src')));
    }

    // AK6 Gegenprobe
    public function test_suche_findet_eingeschleuste_sie_texte_und_uebergeht_kommentare(): void
    {
        $ordner = $this->temporaererOrdner();
        self::dateienSchreiben($ordner, [
            'Resources/views/a.blade.php' => "{{-- Kommentar für Sie --}}\n<p>Prüfen Sie\n   Ihre Daten</p>",
            'B.php' => "<?php\n// Hinweis: Sie gilt\n/** Ihre Rolle */\n\$a = 'Bitte warten Sie';\n\$b = \"Hallo {\$a}, Ihnen fehlt etwas\";\n\$c = <<<TEXT\n    Ihrem Konto\n    TEXT;\n# Sie\n",
            'Resources/assets/js/c.js' => "// Sie\n/* Ihre\n Ihnen */\nconst u = 'https://example.test/'; alert('Möchten Sie das?');\nconst t = `Ihr Gerät`;",
            'Resources/lang/de/d.php' => "<?php return ['x' => 'Sie'];",
            'E.php' => "<?php \$x = 'Siegel, Ihringen, sie und ihr';",
        ]);

        $this->assertEqualsCanonicalizing([
            'Resources/views/a.blade.php: <p>Prüfen Sie',
            'Resources/views/a.blade.php: Ihre Daten</p>',
            "B.php: 'Bitte warten Sie'",
            'B.php: , Ihnen fehlt etwas',
            'B.php: Ihrem Konto',
            "Resources/assets/js/c.js: const u = 'https://example.test/'; alert('Möchten Sie das?');",
            'Resources/assets/js/c.js: const t = `Ihr Gerät`;',
        ], self::festeSieTexte($ordner));
    }

    // AK7
    public function test_du_form_erscheint_auch_mit_config_cache_und_view_cache(): void
    {
        $app = $this->anwendungMitDuAnlegen();
        $this->phpProzess($app, 'artisan', 'config:cache', '--no-interaction');
        $this->phpProzess($app, 'artisan', 'view:cache', '--no-interaction');
        $this->assertNotEmpty(glob($app.'/storage/framework/views/*.php'), 'View-Cache-Dateien');
        // Ohne .env kann die Einstellung nur noch aus der Cache-Datei kommen
        File::delete($app.'/.env');

        $antwort = json_decode($this->phpProzess($app, 'seite.php', '/login'), true);
        $this->assertTrue($antwort['configCache'] ?? null, 'Gegenprobe: die Anwendung läuft mit Config-Cache');
        $this->assertSame(200, $antwort['status'], substr((string) @file_get_contents($app.'/storage/logs/laravel.log'), 0, 500));

        $this->starten('du');
        $html = self::lesbar($antwort['html']);
        $this->assertStringContainsString('<h1', $html);
        $this->assertDoesNotMatchRegularExpression(self::SIE_FORM, $html);
        $this->assertStringContainsString((string) __('userauth::login.untertitel'), $html);
    }
}
