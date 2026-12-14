<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use ITHilbert\UserAuth\Tests\Support\VerwaltungSeitenHilfe;
use ITHilbert\UserAuth\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rechte-Formular nur in der Entwicklung (#3352, Spec rechte-formular-entwicklung, AK1–AK8):
 * Schalter `userauth.rechte_formular`, Standard an in `local`/`testing`, sonst aus; Routen bleiben registriert, antworten aber mit 404.
 * Aufbau aus VerwaltungSeitenHilfe: Gruppe 1 `user` mit vier CRUD-Rechten, Admin (Rolle 1 `admin`), Ziel-Nutzer (Rolle 4 `editor`).
 */
final class RechteFormularEntwicklungTest extends TestCase
{
    use RefreshDatabase;
    use VerwaltungSeitenHilfe;

    private const GRUPPE = 1;

    private const ROLLE_EDITOR = 4;

    /** Außerhalb von `testing` prüft Laravel CSRF; die Formulare senden das Token wie der Browser mit. */
    private const TOKEN = 'gueltiges-csrf-token-1234567890abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        $this->verwaltungAufbauen('adminviews');
    }

    protected function tearDown(): void
    {
        // RefreshDatabase fragt in `production` vor dem Aufräumen nach; Umgebung zurücksetzen
        $this->app['env'] = 'testing';

        parent::tearDown();
    }

    /** Umgebung und Schalter setzen; `null` = nicht gesetzt (Standard der Config ohne `USERAUTH_RECHTE_FORMULAR`). */
    private function umgebung(string $env, mixed $schalter = null): void
    {
        $this->app['env'] = $env;
        config(['userauth.rechte_formular' => $schalter]);
    }

    /** @return array<string, list<array<string, mixed>>> */
    private function datenstand(): array
    {
        $stand = [];
        foreach (['permissions', 'permissions_groups', 'role_permission'] as $tabelle) {
            $stand[$tabelle] = DB::table($tabelle)->orderBy('id')->get()->map(fn ($z): array => (array) $z)->all();
        }

        return $stand;
    }

    /** @return TestResponse<Response> */
    private function rechteRouteAufrufen(string $route): TestResponse
    {
        $als = $this->actingAs($this->admin)->withSession(['_token' => self::TOKEN]);
        $token = ['_token' => self::TOKEN];

        return match ($route) {
            'permission' => $als->get(route('permission')),
            'permission.create' => $als->get(route('permission.create')),
            'permission.store' => $als->post(route('permission.store'), [
                'group_display' => 'Neue Gruppe', 'group_name' => 'neue_gruppe', 'ckPermissionGroup' => 'on',
            ] + $token),
            'permission.edit' => $als->get(route('permission.edit', self::GRUPPE)),
            'permission.update' => $als->post(route('permission.update', self::GRUPPE), [
                'group_display' => 'Geaenderte Gruppe', 'group_name' => 'user',
            ] + $token),
            'permission.delete' => $als->delete(route('permission.delete', self::GRUPPE), $token),
        };
    }

    /** @return array<string, array{0: string}> */
    public static function rechteRouten(): array
    {
        $faelle = [];
        foreach (['permission', 'permission.create', 'permission.store', 'permission.edit', 'permission.update', 'permission.delete'] as $route) {
            $faelle[$route] = [$route];
        }

        return $faelle;
    }

    /**
     * AK1 Gegeben `APP_ENV=production` und `USERAUTH_RECHTE_FORMULAR` nicht gesetzt, wenn ein angemeldeter Administrator
     * eine der Routen `permission`, `permission.create`, `permission.store`, `permission.edit`, `permission.update`,
     * `permission.delete` aufruft, dann antwortet die Anwendung mit 404 und es wird nichts angelegt, geändert oder gelöscht.
     */
    #[DataProvider('rechteRouten')]
    public function test_ak1_produktion_ohne_schalter_antwortet_jede_rechte_route_mit_404_ohne_aenderung(string $route): void
    {
        $this->umgebung('production');
        $vorher = $this->datenstand();

        $this->rechteRouteAufrufen($route)->assertNotFound();

        $this->assertSame($vorher, $this->datenstand());
    }

    /** @return TestResponse<Response> */
    private function schreibenOhneToken(string $route, string $wer): TestResponse
    {
        $als = $wer === 'admin' ? $this->actingAs($this->admin) : $this;

        return $route === 'permission.store'
            ? $als->post(route('permission.store'), ['group_display' => 'Neue Gruppe', 'group_name' => 'neue_gruppe', 'ckPermissionGroup' => 'on'])
            : $als->delete(route('permission.delete', self::GRUPPE));
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function schreibRoutenJeNutzer(): array
    {
        $faelle = [];
        foreach (['permission.store', 'permission.delete'] as $route) {
            foreach (['gast', 'admin'] as $wer) {
                $faelle[$route.' als '.$wer] = [$route, $wer];
            }
        }

        return $faelle;
    }

    /**
     * AK1 / AK5 / Lösung „bei aus vor allen anderen Prüfungen 404“: auch ohne CSRF-Token (Gast und Admin)
     * antworten die schreibenden Routen mit 404 statt 419 oder Weiterleitung, der Datenstand bleibt.
     * Gegenprobe: mit Schalter an greift in `production` die CSRF-Prüfung (419), ebenfalls ohne Änderung.
     */
    #[DataProvider('schreibRoutenJeNutzer')]
    public function test_ak1_ak5_schreibende_route_ohne_csrf_token_bekommt_404_vor_der_csrf_pruefung(string $route, string $wer): void
    {
        $vorher = $this->datenstand();

        $this->umgebung('production', true);
        $this->schreibenOhneToken($route, $wer)->assertStatus(419);
        $this->assertSame($vorher, $this->datenstand());

        $this->umgebung('production');
        $antwort = $this->schreibenOhneToken($route, $wer);

        $antwort->assertNotFound();
        $this->assertFalse($antwort->headers->has('Location'));
        $this->assertSame($vorher, $this->datenstand());
    }

    /**
     * AK1 / Lösung: Die 404 kommt vor allen anderen Prüfungen – auch ein angemeldeter Nutzer ohne Admin-Rolle
     * bekommt 404 statt Weiterleitung oder 403 (die Seite wird nicht verraten). Gegenprobe: mit Schalter an kein 404.
     */
    public function test_ak1_nutzer_ohne_adminrolle_bekommt_404_vor_der_rechtepruefung(): void
    {
        $this->umgebung('production', true);
        $mitSchalter = $this->actingAs($this->ziel)->get(route('permission'));
        $this->assertNotSame(404, $mitSchalter->getStatusCode());

        $this->umgebung('production');
        $this->actingAs($this->ziel)->get(route('permission'))->assertNotFound();
    }

    /** @return array<string, array{0: string}> */
    public static function entwicklungsUmgebungen(): array
    {
        return ['local' => ['local'], 'testing' => ['testing']];
    }

    /**
     * AK2 Gegeben `APP_ENV=local` (oder `testing`) und der Schalter ist nicht gesetzt, wenn ein Administrator
     * `GET permissions` aufruft, dann wird die Rechte-Seite wie bisher angezeigt.
     */
    #[DataProvider('entwicklungsUmgebungen')]
    public function test_ak2_entwicklung_ohne_schalter_zeigt_die_rechte_seite(string $env): void
    {
        $this->umgebung($env);

        $this->rechteRouteAufrufen('permission')->assertOk();
        $this->rechteRouteAufrufen('permission.edit')->assertOk()->assertSee('Gruppe Nutzer', false);
    }

    /**
     * AK2 … und Anlegen, Bearbeiten und Löschen funktionieren wie bisher (APP_ENV=local, Schalter nicht gesetzt).
     */
    public function test_ak2_entwicklung_ohne_schalter_anlegen_bearbeiten_loeschen_wie_bisher(): void
    {
        $this->umgebung('local');

        $this->rechteRouteAufrufen('permission.store')->assertRedirect();
        $this->assertTrue(DB::table('permissions_groups')->where('group_name', 'neue_gruppe')->exists());

        $this->rechteRouteAufrufen('permission.update')->assertRedirect();
        $this->assertSame('Geaenderte Gruppe', DB::table('permissions_groups')->where('id', self::GRUPPE)->value('group_display'));

        $this->rechteRouteAufrufen('permission.delete')->assertRedirect();
        $this->assertNotNull(DB::table('permissions_groups')->where('id', self::GRUPPE)->value('deleted_at'));
    }

    /** @return array<string, array{0: mixed}> */
    public static function schalterAn(): array
    {
        return [
            'bool true' => [true], 'int 1' => [1], 'text 1' => ['1'], 'text true' => ['true'],
            'text on' => ['on'], 'text yes' => ['yes'], 'gross mit leerzeichen' => ['  TRUE '], 'Yes' => ['Yes'],
        ];
    }

    /**
     * AK3 Gegeben `APP_ENV=production` und `USERAUTH_RECHTE_FORMULAR=true`, wenn ein Administrator `GET permissions`
     * aufruft, dann wird die Seite angezeigt. (Werte laut Lösung: true, 1, "1", "true", "on", "yes", Schreibweise egal.)
     */
    #[DataProvider('schalterAn')]
    public function test_ak3_produktion_mit_schalter_an_zeigt_die_rechte_seite(mixed $schalter): void
    {
        $this->umgebung('production', $schalter);

        $this->rechteRouteAufrufen('permission')->assertOk();
    }

    /** @return array<string, array{0: mixed}> */
    public static function schalterAus(): array
    {
        return [
            'bool false' => [false], 'int 0' => [0], 'text 0' => ['0'], 'text false' => ['false'],
            'text off' => ['off'], 'text no' => ['no'], 'unbekannt' => ['vielleicht'],
        ];
    }

    /**
     * AK4 Gegeben `APP_ENV=local` und `USERAUTH_RECHTE_FORMULAR=false`, wenn ein Administrator `GET permissions`
     * aufruft, dann antwortet die Anwendung mit 404. (Jeder andere Wert als die An-Werte gilt als aus.)
     */
    #[DataProvider('schalterAus')]
    public function test_ak4_local_mit_schalter_aus_antwortet_mit_404(mixed $schalter): void
    {
        $this->umgebung('local', $schalter);

        $this->rechteRouteAufrufen('permission')->assertNotFound();
    }

    /**
     * Lösung: leer gesetzt (`''`) gilt wie nicht gesetzt – in `local` an, in `production` aus.
     */
    public function test_ak2_ak1_leer_gesetzter_schalter_folgt_der_umgebung(): void
    {
        $this->umgebung('local', '');
        $this->rechteRouteAufrufen('permission')->assertOk();

        $this->umgebung('production', '');
        $this->rechteRouteAufrufen('permission')->assertNotFound();
    }

    /**
     * Randfall: `APP_ENV=staging` gilt als ausgeliefert → aus, außer der Schalter ist an.
     */
    public function test_randfall_staging_ist_aus_ausser_schalter_an(): void
    {
        $this->umgebung('staging');
        $this->rechteRouteAufrufen('permission')->assertNotFound();

        $this->umgebung('staging', 'true');
        $this->rechteRouteAufrufen('permission')->assertOk();
    }

    /**
     * Randfall: Prüfung zur Request-Zeit – Umschalten wirkt ohne Neuregistrieren der Routen (Routen-Cache).
     * angenaehert: ein echter `route:cache` wird nicht gebaut; geprüft wird das Umschalten im selben App-Lauf.
     */
    public function test_randfall_umschalten_wirkt_zur_request_zeit_angenaehert(): void
    {
        $this->umgebung('production', true);
        $this->rechteRouteAufrufen('permission')->assertOk();

        config(['userauth.rechte_formular' => false]);
        $this->rechteRouteAufrufen('permission')->assertNotFound();
    }

    /**
     * AK5 Gegeben das Formular ist aus, wenn ein Gast `GET permissions` aufruft, dann antwortet die Anwendung mit 404
     * (keine Weiterleitung zum Login, die die Seite verriete).
     */
    public function test_ak5_gast_bekommt_404_statt_weiterleitung_zum_login(): void
    {
        // Gegenprobe: mit Formular an wird der Gast zum Login weitergeleitet
        $this->umgebung('production', true);
        $this->get(route('permission'))->assertRedirect();

        $this->umgebung('production');
        $antwort = $this->get(route('permission'));

        $antwort->assertNotFound();
        $this->assertFalse($antwort->headers->has('Location'));
    }

    /**
     * AK6 Gegeben das Formular ist aus, wenn eine View `route('permission')` erzeugt, dann entsteht keine Ausnahme
     * (Routen bleiben registriert).
     */
    public function test_ak6_routen_bleiben_registriert_und_route_permission_rendert(): void
    {
        $this->umgebung('production');

        foreach (array_keys(self::rechteRouten()) as $name) {
            $this->assertTrue(Route::has($name), 'Route fehlt: '.$name);
        }
        $html = Blade::render('<a href="{{ route(\'permission\') }}">x</a>');

        $this->assertStringContainsString('href="'.route('permission').'"', $html);
    }

    /** @return array<string, array{0: string, 1: mixed, 2: string}> */
    public static function bladeFaelle(): array
    {
        return [
            'local ohne schalter' => ['local', null, 'A'],
            'testing ohne schalter' => ['testing', null, 'A'],
            'production ohne schalter' => ['production', null, 'B'],
            'production schalter an' => ['production', 'true', 'A'],
            'local schalter aus' => ['local', 'false', 'B'],
        ];
    }

    /**
     * AK7 Gegeben eine View mit `@userauthRechteFormular A @else B @enduserauthRechteFormular`, wenn das Formular an ist,
     * dann erscheint A, sonst B.
     */
    #[DataProvider('bladeFaelle')]
    public function test_ak7_blade_bedingung_zeigt_a_wenn_an_sonst_b(string $env, mixed $schalter, string $erwartet): void
    {
        $this->umgebung($env, $schalter);

        $html = Blade::render('[@userauthRechteFormular A @else B @enduserauthRechteFormular]');

        $this->assertSame('['.$erwartet.']', preg_replace('/\s+/', '', $html));
    }

    /**
     * AK8 Gegeben das Formular ist aus, wenn ein Administrator eine Rolle bearbeitet, dann sieht er weiter
     * die Rechte zum Zuordnen und kann sie speichern.
     */
    public function test_ak8_rolle_bearbeiten_zeigt_und_speichert_rechte_bei_formular_aus(): void
    {
        $this->umgebung('production');
        // Gegenprobe: das Formular ist wirklich aus
        $this->rechteRouteAufrufen('permission')->assertNotFound();

        $ids = DB::table('permissions')->where('group_id', self::GRUPPE)->orderBy('id')->pluck('id')->map(intval(...))->all();
        $html = $this->actingAs($this->admin)->get(route('role.edit', self::ROLLE_EDITOR))->assertOk()->getContent();
        foreach ($ids as $id) {
            $this->assertStringContainsString('name="permission['.$id.']"', $html);
        }

        $this->actingAs($this->admin)->withSession(['_token' => self::TOKEN])->post(route('role.update', self::ROLLE_EDITOR), [
            'role_display' => 'Editor', 'role' => 'editor', 'permission' => [$ids[0] => $ids[0], $ids[2] => $ids[2]],
            '_token' => self::TOKEN,
        ])->assertSessionHasNoErrors()->assertRedirect(route('role'));

        $zugeordnet = DB::table('role_permission')->where('role_id', self::ROLLE_EDITOR)->orderBy('permission_id')
            ->pluck('permission_id')->map(intval(...))->all();
        $this->assertSame([$ids[0], $ids[2]], $zugeordnet);
    }

    /**
     * AK8 … `no-permission` antwortet wie bisher (Formular aus).
     */
    public function test_ak8_no_permission_antwortet_wie_bisher_bei_formular_aus(): void
    {
        $this->umgebung('production');

        $this->actingAs($this->ziel)->get(route('no-permission'))
            ->assertOk()
            ->assertSee(__('userauth::permission.no-permission'), false);
    }
}
