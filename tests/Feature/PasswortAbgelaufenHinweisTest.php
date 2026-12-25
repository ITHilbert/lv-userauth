<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use ITHilbert\UserAuth\Tests\Fixtures\User;
use ITHilbert\UserAuth\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Hinweis nach der Umleitung wegen abgelaufenem Passwort (Spec anmeldung/vorpruefungen, #5171, #5186).
 */
final class PasswortAbgelaufenHinweisTest extends TestCase
{
    use RefreshDatabase;

    private const ROLLE = 3;

    private const FIXTURES = __DIR__.'/../Fixtures/';

    /**
     * @return array<string, array{0: list<string>}> View-Ordner, der erste mit include/message gewinnt
     */
    public static function meldungsViews(): array
    {
        return [
            'include.message ohne warning' => [['views']],
            'include.message mit warning' => [['hinweisviews', 'views']],
        ];
    }

    // AK6
    /**
     * @param  list<string>  $ordner
     */
    #[DataProvider('meldungsViews')]
    public function test_hinweis_steht_nach_der_umleitung_genau_einmal_und_ohne_warning_gar_nicht(array $ordner): void
    {
        foreach ($ordner as $name) {
            View::addLocation(self::FIXTURES.$name);
        }
        config(['userauth.password_policy.enabled' => true, 'userauth.password_policy.require_change_every_days' => 90]);
        Route::middleware(['web', 'auth'])->get('/seite', fn () => 'SEITE');
        $this->actingAs($this->abgelaufenerNutzer());

        $this->get('/seite')->assertRedirect(route('password.edit'));
        $hinweis = session('warning');
        $this->assertIsString($hinweis);
        $this->assertNotSame('', trim($hinweis), 'Gegenprobe: die Umleitung legt einen Hinweis in die Sitzung');

        $this->assertSame(1, $this->anzahlAufDerSeite($hinweis), 'Hinweis genau einmal nach der Umleitung');

        // erneut geladen: der Flash ist verbraucht, `warning` steht nicht mehr in der Sitzung
        $this->assertNull(session('warning'));
        $this->assertSame(0, $this->anzahlAufDerSeite($hinweis), 'ohne warning kein Hinweis');
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function hinweisJeSprache(): array
    {
        return [
            'Deutsch in Sie-Form' => ['de', 'Ihr Passwort ist abgelaufen. Bitte vergeben Sie aus Sicherheitsgründen ein neues.'],
            'Englisch' => ['en', 'Your password has expired. For security reasons, please set a new one.'],
        ];
    }

    // AK7
    #[DataProvider('hinweisJeSprache')]
    public function test_hinweis_kommt_in_der_sprache_der_anwendung(string $sprache, string $erwartet): void
    {
        $this->app->setLocale($sprache);

        $this->assertSame($erwartet, $this->hinweisNachUmleitung());
    }

    // AK7
    public function test_anwendung_ersetzt_den_hinweis_ueber_ihre_sprachdatei(): void
    {
        $this->app->setLocale('de');
        $this->app['translator']->addLines(['password.abgelaufen' => 'Eigener Text der Anwendung'], 'de', 'userauth');

        $this->assertSame('Eigener Text der Anwendung', $this->hinweisNachUmleitung());
    }

    private function hinweisNachUmleitung(): mixed
    {
        config(['userauth.password_policy.enabled' => true, 'userauth.password_policy.require_change_every_days' => 90]);
        Route::middleware(['web', 'auth'])->get('/seite', fn () => 'SEITE');
        $this->actingAs($this->abgelaufenerNutzer());
        $this->get('/seite')->assertRedirect(route('password.edit'));

        return session('warning');
    }

    private function anzahlAufDerSeite(string $hinweis): int
    {
        $html = (string) $this->get(route('password.edit'))->assertOk()
            ->assertSee('name="aktuelles_passwort"', false)
            ->getContent();

        return substr_count(html_entity_decode($html, ENT_QUOTES | ENT_HTML5), $hinweis);
    }

    private function abgelaufenerNutzer(): User
    {
        DB::table('roles')->insert(['id' => self::ROLLE, 'role' => 'user', 'role_display' => 'Anwender']);
        $nutzer = User::factory()->create(['role_id' => self::ROLLE]);
        DB::table('users')->where('id', $nutzer->id)->update(['password_changed_at' => now()->subDays(200)]);

        return $nutzer->fresh();
    }
}
