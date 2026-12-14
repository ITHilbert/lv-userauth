<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature\Registrierung;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use ITHilbert\UserAuth\Application\Registrierung\Exceptions\RegistrierungFalschKonfiguriertException;
use ITHilbert\UserAuth\Domain\Registrierung\Events\KontoRegistriert;
use ITHilbert\UserAuth\Tests\Fixtures\User;
use ITHilbert\UserAuth\Tests\Support\RegistrierungHilfen;
use ITHilbert\UserAuth\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;

/**
 * Registrierung im Modus `erster` (#3320): Das erste Konto wird Administrator, danach ist die Registrierung zu.
 * Spec: .project/specs/features/registrierung/registrierung-erster.md
 *
 * Standardzustand: `userauth.registration.enabled = 'erster'`, Rolle `user` konfiguriert, Rollen dev/admin/user,
 * Tabelle users leer. Andere Werte starten die App neu (`neuStarten()`).
 */
final class RegistrierungErsterTest extends TestCase
{
    use RefreshDatabase;
    use RegistrierungHilfen;

    private const EMAIL = 'erster@example.test';

    private const ZIEL_NACH_LOGIN = '/start-nach-login';

    private const ROLLE_ADMIN = 2;

    private const ROLLE_USER = 3;

    protected function setUp(): void
    {
        self::$konfiguration = ['enabled' => 'erster'];

        parent::setUp();

        $this->einstellen();
        $this->rollenAnlegen();
    }

    private function einstellen(): void
    {
        $this->grundeinstellung();
        config()->set('userauth.redirect_after_login', self::ZIEL_NACH_LOGIN);
    }

    /**
     * @param  array<string, mixed>  $konfiguration
     */
    private function neuEinstellen(array $konfiguration): void
    {
        $this->neuStarten($konfiguration);
        config()->set('userauth.redirect_after_login', self::ZIEL_NACH_LOGIN);
    }

    private function hatRegisterLink(string $html): bool
    {
        foreach ($this->verweiseDerSeite($html) as $ziel) {
            if (str_ends_with((string) parse_url($ziel, PHP_URL_PATH), '/register')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function themes(): array
    {
        return ['tailwind' => ['tailwind'], 'bootstrap' => ['bootstrap']];
    }

    // AK1
    #[DataProvider('themes')]
    public function test_ak1_login_zeigt_link_und_formular_zeigt_hinweis_administrator(string $theme): void
    {
        config()->set('userauth.theme', $theme);
        $hinweis = __('userauth::registrierung.erster_hinweis');
        $this->assertNotSame('userauth::registrierung.erster_hinweis', $hinweis, 'Sprachschlüssel erster_hinweis fehlt (de).');
        $this->assertStringContainsString('Administrator', $hinweis);
        app()->setLocale('en');
        $this->assertNotSame('userauth::registrierung.erster_hinweis', __('userauth::registrierung.erster_hinweis'), 'Sprachschlüssel erster_hinweis fehlt (en).');
        app()->setLocale('de');

        $login = (string) $this->get('/login')->assertOk()->getContent();
        $formular = (string) $this->get('/register')->assertOk()->getContent();

        $this->assertTrue($this->hatRegisterLink($login), "Login-Seite ({$theme}) zeigt keinen Link zum ersten Konto.");
        $this->assertArrayHasKey('email', $this->formularFelder($formular, '/register'));
        $this->assertStringContainsString($this->seitentext($hinweis), $this->seitentext($formular));

        // Gegenprobe: Im Modus `alle` steht der Hinweis nicht im Formular, und die Login-Seite unterscheidet sich.
        $this->neuEinstellen(['enabled' => 'alle']);
        config()->set('userauth.theme', $theme);
        $this->assertStringNotContainsString($this->seitentext($hinweis), $this->seitentext((string) $this->get('/register')->assertOk()->getContent()));
        $this->assertNotSame($this->seitentext($login), $this->seitentext((string) $this->get('/login')->assertOk()->getContent()), 'Der Login-Link nennt im Modus erster nicht, dass das Konto Administrator wird.');
    }

    /**
     * Die Rolle aus USERAUTH_REGISTRATION_ROLE gilt im Modus `erster` nicht.
     *
     * @return array<string, array{string}>
     */
    public static function rollenKonfiguration(): array
    {
        return [
            'role user' => ['user'],
            'role nicht gesetzt' => [self::NICHT_GESETZT],
            'role admin (sonst gesperrt)' => ['admin'],
            'role unbekannt' => ['gibt-es-nicht'],
        ];
    }

    // AK2
    #[DataProvider('rollenKonfiguration')]
    public function test_ak2_erstes_konto_ist_admin_bestaetigt_angemeldet_ohne_mail_danach_404(string $rolle): void
    {
        $this->neuEinstellen(['enabled' => 'erster', 'role' => $rolle]);
        $felder = $this->formularFelder((string) $this->get('/register')->assertOk()->getContent(), '/register');
        $felder = array_merge($felder, $this->gueltigeDaten(self::EMAIL));

        $antwort = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->from('/register')->post('/register', $felder);

        $antwort->assertRedirect(self::ZIEL_NACH_LOGIN);
        $this->assertSame(1, DB::table('users')->count(), 'Es muss genau ein Konto geben.');
        $konto = $this->konto(self::EMAIL);
        $this->assertSame(self::ROLLE_ADMIN, (int) $konto->role_id, 'Das erste Konto hat nicht die Rolle admin.');
        $this->assertNotNull($konto->email_verified_at, 'Das erste Konto gilt nicht als bestätigt.');
        $this->assertSame([], $this->gesendeteNachrichten(), 'Es darf keine Mail hinausgehen.');
        $this->assertAuthenticatedAs(User::query()->findOrFail($konto->id));

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->assertGuest();
        $this->get('/register')->assertNotFound();
        $this->registrieren(['email' => 'zweiter@example.test'])->assertNotFound();
        $this->assertSame(1, DB::table('users')->count());

        // Gegenprobe: Das Abfangen der Mails greift (im Modus `alle` geht eine Bestätigungsmail hinaus).
        $this->neuEinstellen(['enabled' => 'alle']);
        $this->registrieren(['email' => 'dritter@example.test'])->assertRedirect();
        $this->assertNotEmpty($this->nachrichtenAn('dritter@example.test'));
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function vorhandeneBenutzer(): array
    {
        return ['aktiver Benutzer' => [false], 'nur ein gelöschter Benutzer' => [true]];
    }

    // AK3
    #[DataProvider('vorhandeneBenutzer')]
    public function test_ak3_mit_vorhandenem_benutzer_antworten_register_und_bestaetigungsrouten_mit_404(bool $geloescht): void
    {
        $this->get('/register')->assertOk(); // Gegenprobe: bei leerer Tabelle offen
        $this->neuEinstellen(['enabled' => 'alle']);
        $link = $this->registriertMitLink(self::EMAIL);
        $erneut = '/'.ltrim($this->erneutAnfordernRoute()->uri(), '/');
        if ($geloescht) {
            DB::table('users')->update(['deleted_at' => now()]);
        }

        $this->neuEinstellen(['enabled' => 'erster']);

        $this->get('/register')->assertNotFound();
        $this->registrieren(['email' => 'neu@example.test'])->assertNotFound();
        $this->get($link)->assertNotFound();
        $this->post($erneut, ['email' => self::EMAIL])->assertNotFound();
        $this->assertSame(1, DB::table('users')->count(), 'Es darf kein Konto dazukommen.');
        $this->assertNull($this->konto(self::EMAIL)->email_verified_at, 'Der Link darf nichts bestätigen.');
        foreach (['tailwind', 'bootstrap'] as $theme) {
            config()->set('userauth.theme', $theme);
            $this->assertFalse($this->hatRegisterLink((string) $this->get('/login')->assertOk()->getContent()), "Login-Seite ({$theme}) zeigt einen Link zur Registrierung.");
        }
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function alleWerte(): array
    {
        return [
            'true' => [true],
            'int 1' => [1],
            'string 1' => ['1'],
            'string true' => ['true'],
            'on' => ['on'],
            'YES' => ['YES'],
            'alle' => ['alle'],
            'Alle mit Leerzeichen' => ['  Alle '],
        ];
    }

    // AK5
    #[DataProvider('alleWerte')]
    public function test_ak5_alle_behaelt_bisheriges_verhalten_auch_bei_leerer_tabelle(mixed $wert): void
    {
        $this->neuEinstellen(['enabled' => $wert, 'role' => 'user']);
        $this->assertSame(0, DB::table('users')->count(), 'Gegenprobe: Tabelle ist leer.');

        $this->registrieren(['email' => self::EMAIL])->assertRedirect();

        $konto = $this->konto(self::EMAIL);
        $this->assertSame(self::ROLLE_USER, (int) $konto->role_id);
        $this->assertNull($konto->email_verified_at);
        $this->assertNotEmpty($this->nachrichtenAn(self::EMAIL), 'Es ging keine Bestätigungsmail hinaus.');
        $this->assertGuest();
    }

    /**
     * Nur neue Lesarten; false, '', null und „Eintrag fehlt“ prüft RegistrierungTest::ausZustaende.
     *
     * @return array<string, array{mixed}>
     */
    public static function ausWerte(): array
    {
        return [
            'aus' => ['aus'],
            'AUS mit Leerzeichen' => [' AUS '],
            'unbekannt erste' => ['erste'],
            'unbekannt off' => ['off'],
            'string false' => ['false'],
            'unbekannte Zahl 2' => [2],
            'Liste alle' => [['alle']],
            'Liste erster' => [['erster']],
        ];
    }

    // AK6
    #[DataProvider('ausWerte')]
    public function test_ak6_aus_und_unbekannte_werte_ergeben_404(mixed $wert): void
    {
        $this->get('/register')->assertOk(); // Gegenprobe: im Modus erster offen

        $this->neuEinstellen(['enabled' => $wert]);

        $this->get('/register')->assertNotFound();
        $this->registrieren(['email' => self::EMAIL])->assertNotFound();
        $this->assertSame(0, DB::table('users')->count());
    }

    // AK7
    public function test_ak7_passwort_login_nie_haelt_den_modus_erster_zu(): void
    {
        $this->get('/register')->assertOk(); // Gegenprobe: mit Passwort-Login offen
        $this->assertTrue($this->hatRegisterLink((string) $this->get('/login')->assertOk()->getContent()));

        config()->set('userauth.passwort_login', 'nie');

        $this->get('/register')->assertNotFound();
        $this->registrieren(['email' => self::EMAIL])->assertNotFound();
        $this->assertSame(0, DB::table('users')->count());
        foreach (['tailwind', 'bootstrap'] as $theme) {
            config()->set('userauth.theme', $theme);
            $this->assertFalse($this->hatRegisterLink((string) $this->get('/login')->assertOk()->getContent()), "Login-Seite ({$theme}) zeigt einen Link zur Registrierung.");
        }
    }

    // AK8
    public function test_ak8_ohne_rolle_admin_kein_konto_und_konfigurationsfehler(): void
    {
        DB::table('roles')->where('role', 'admin')->delete();
        $this->assertSame(0, DB::table('roles')->where('role', 'admin')->count(), 'Gegenprobe: Rolle admin fehlt.');
        $this->withoutExceptionHandling();

        $ausnahme = null;
        try {
            $this->registrieren(['email' => self::EMAIL]);
        } catch (Throwable $e) {
            $ausnahme = $e;
        }

        $this->assertInstanceOf(RegistrierungFalschKonfiguriertException::class, $ausnahme);
        $this->assertStringContainsString('admin', $ausnahme->getMessage());
        $this->assertSame(0, DB::table('users')->count(), 'Es darf kein Konto entstehen.');

        // Gegenprobe: Mit Rolle admin entsteht das Konto.
        DB::table('roles')->insert(['id' => self::ROLLE_ADMIN, 'role' => 'admin', 'role_display' => 'Administrator', 'created_at' => now(), 'updated_at' => now()]);
        $this->registrieren(['email' => self::EMAIL]);
        $this->assertSame(self::ROLLE_ADMIN, (int) $this->konto(self::EMAIL)->role_id);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function ungueltigeEingaben(): array
    {
        return [
            'Wiederholung passt nicht' => [['password_confirmation' => 'Anderes-Passwort-2026!'], 'password'],
            'E-Mail ungültig' => [['email' => 'keine-adresse'], 'email'],
        ];
    }

    /**
     * @param  array<string, string>  $felder
     */
    // AK10
    #[DataProvider('ungueltigeEingaben')]
    public function test_ak10_ungueltige_eingabe_legt_kein_konto_an_und_fehler_steht_am_feld(array $felder, string $feld): void
    {
        $antwort = $this->registrieren($felder);

        $antwort->assertRedirect('/register');
        $antwort->assertSessionHasErrors($feld);
        $meldung = (string) session('errors')->first($feld);
        $this->assertSame(0, DB::table('users')->count(), 'Es darf kein Konto entstehen.');
        $this->assertGuest();
        $this->assertStringContainsString($this->seitentext($meldung), $this->seitentext((string) $this->get('/register')->assertOk()->getContent()));
    }

    /**
     * Legt einen Benutzer direkt an (wie Seeder oder Admin); für Tests, die eine nicht leere Tabelle brauchen.
     */
    private function benutzerAnlegen(string $email, bool $geloescht = false): void
    {
        DB::table('users')->insert([
            'role_id' => self::ROLLE_USER, 'name' => 'Vorhanden', 'email' => $email, 'password' => Hash::make('x'),
            'created_at' => now(), 'updated_at' => now(), 'deleted_at' => $geloescht ? now() : null,
        ]);
    }

    // AK3 Randfall: Konto per Seeder oder Admin angelegt, während `erster` gesetzt ist → ab dann zu (ohne Neustart).
    #[DataProvider('vorhandeneBenutzer')]
    public function test_ak3_direkt_angelegter_benutzer_schliesst_den_modus_zur_laufzeit(bool $geloescht): void
    {
        $this->get('/register')->assertOk(); // Gegenprobe: leere Tabelle, offen

        $this->benutzerAnlegen('admin@example.test', $geloescht);

        $this->get('/register')->assertNotFound();
        $this->registrieren(['email' => self::EMAIL])->assertNotFound();
        $this->assertSame([], $this->konten(self::EMAIL));
        $this->assertFalse($this->hatRegisterLink((string) $this->get('/login')->assertOk()->getContent()));
    }

    // AK2 Audit (Spec „Lösung“): Event KontoRegistriert genau einmal, dazu ein notice-Log mit der Konto-ID;
    // abgelehnte Anfrage (es gibt schon ein Konto → 404) meldet weder Event noch notice.
    public function test_ak2_erstes_konto_meldet_event_und_notice_log(): void
    {
        Event::fake([KontoRegistriert::class]);
        Log::spy();

        $this->registrieren(['email' => self::EMAIL])->assertRedirect(self::ZIEL_NACH_LOGIN);

        $id = (int) $this->konto(self::EMAIL)->id;
        Event::assertDispatchedTimes(KontoRegistriert::class, 1);
        Event::assertDispatched(KontoRegistriert::class, fn (KontoRegistriert $e): bool => (int) $e->nutzerId === $id && $e->email === self::EMAIL);
        Log::shouldHaveReceived('notice')->once()->withArgs(fn (string $nachricht, array $kontext = []): bool => ($kontext['nutzer_id'] ?? null) === $id);

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->registrieren(['email' => 'zweiter@example.test'])->assertNotFound();

        Event::assertDispatchedTimes(KontoRegistriert::class, 1);
        Log::shouldHaveReceived('notice')->once();
    }
}
