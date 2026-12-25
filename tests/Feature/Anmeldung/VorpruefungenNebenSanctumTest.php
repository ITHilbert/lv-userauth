<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature\Anmeldung;

use Illuminate\Contracts\Http\Kernel as HttpKernelContract;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ITHilbert\UserAuth\Http\Middleware\EnforcePasswordPolicy;
use ITHilbert\UserAuth\Http\Middleware\TwoFactorMiddleware;
use ITHilbert\UserAuth\Tests\Fixtures\User;
use ITHilbert\UserAuth\Tests\TestCase;
use Laravel\Sanctum\SanctumServiceProvider;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Vorprüfungen der Gruppe `web` neben Paketen, die den HTTP-Kernel beim Start ändern
 * (Spec anmeldung/vorpruefungen, #5171).
 *
 * Der Datensatz jedes Tests beschreibt den Aufbau der Anwendung: Provider vor und nach userauth sowie, ob der Kernel
 * vor den Paketen entsteht (`public/index.php`). Er wird schon beim Erzeugen der Anwendung gelesen.
 */
final class VorpruefungenNebenSanctumTest extends TestCase
{
    use RefreshDatabase;

    private const ROLLE = 3;

    /** @var list<class-string> */
    private const VORPRUEFUNGEN = [EnforcePasswordPolicy::class, TwoFactorMiddleware::class];

    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        $aufbau = $this->providedData();

        return array_values(array_filter(
            [...$aufbau['vorher'], ...parent::getPackageProviders($app), ...$aufbau['nachher']],
            class_exists(...),
        ));
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        if ($this->providedData()['kernelZuerst']) {
            $app->make(HttpKernelContract::class);
        }
    }

    /**
     * Die Anwendung trägt beide Prüfungen selbst in die Kernel-Gruppe `web` ein (bootstrap/app.php).
     */
    protected function anwendungTraegtSelbstEin($app): void
    {
        $eintragen = static function (HttpKernel $kernel): void {
            foreach (self::VORPRUEFUNGEN as $middleware) {
                $kernel->appendMiddlewareToGroup('web', $middleware);
            }
        };

        $app->resolved(HttpKernelContract::class)
            ? $eintragen($app->make(HttpKernelContract::class))
            : $app->afterResolving(HttpKernelContract::class, $eintragen);
    }

    protected function ohneGruppeWeb($app): void
    {
        $app->make(HttpKernelContract::class)->setMiddlewareGroups(['api' => []]);
        $app->make(Router::class)->flushMiddlewareGroups();
    }

    /**
     * @param  list<class-string>  $vorher
     * @param  list<class-string>  $nachher
     * @return array{vorher: list<class-string>, nachher: list<class-string>, kernelZuerst: bool}
     */
    private static function aufbau(array $vorher, array $nachher, bool $kernelZuerst): array
    {
        return ['vorher' => $vorher, 'nachher' => $nachher, 'kernelZuerst' => $kernelZuerst];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function sanctumAufbauten(): array
    {
        $faelle = [];
        foreach (['Stellvertreter' => SanctumStellvertreterProvider::class, 'Sanctum' => SanctumServiceProvider::class] as $name => $provider) {
            foreach (['Kernel vor den Paketen' => true, 'Kernel nach den Paketen' => false] as $kernel => $kernelZuerst) {
                $faelle["{$name} vor userauth, {$kernel}"] = self::aufbau([$provider], [], $kernelZuerst);
                $faelle["{$name} nach userauth, {$kernel}"] = self::aufbau([], [$provider], $kernelZuerst);
            }
        }

        return $faelle;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function stellvertreterAufbauten(): array
    {
        return array_filter(
            self::sanctumAufbauten(),
            static fn (string $name): bool => str_starts_with($name, 'Stellvertreter'),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /**
     * Der Aufbau des Fehlerbilds, mit und ohne Routen-Cache.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function fehlerbildMitUndOhneRoutenCache(): array
    {
        $aufbau = self::aufbau([], [SanctumStellvertreterProvider::class], true);

        return [
            'ohne Routen-Cache' => [...$aufbau, 'routenCache' => false],
            'mit Routen-Cache' => [...$aufbau, 'routenCache' => true],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function fremdesPaketVorUserauth(): array
    {
        return ['Kernel vor den Paketen' => self::aufbau([NurAmRouterProvider::class], [], true)];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function nurUserauth(): array
    {
        return ['Kernel vor den Paketen' => self::aufbau([], [], true)];
    }

    // AK1
    /**
     * @param  list<class-string>  $vorher
     * @param  list<class-string>  $nachher
     */
    #[DataProvider('sanctumAufbauten')]
    public function test_gruppe_web_enthaelt_beide_pruefungen_genau_einmal(array $vorher, array $nachher, bool $kernelZuerst): void
    {
        $provider = [...$vorher, ...$nachher][0];
        if (! class_exists($provider)) {
            $this->markTestSkipped('laravel/sanctum liegt nicht im vendor; der Stellvertreter deckt den Ablauf ab.');
        }
        $this->assertTrue($this->app->providerIsLoaded($provider), 'Gegenprobe: das andere Paket ist geladen');

        $this->pruefeJeGenauEinmal();
    }

    // AK2 (angenaehert: Routen-Cache im Prozess nachgestellt; Cache-Dateien und Config-Cache mit public/index.php fehlen)
    /**
     * @param  list<class-string>  $vorher
     * @param  list<class-string>  $nachher
     */
    #[DataProvider('fehlerbildMitUndOhneRoutenCache')]
    public function test_abgelaufenes_passwort_leitet_um_routen_cache_angenaehert(array $vorher, array $nachher, bool $kernelZuerst, bool $routenCache): void
    {
        $this->seite($routenCache);
        $nutzer = $this->nutzer(['password_changed_at' => now()->subDays(200)]);

        // Gegenprobe: Ablauf aus, dieselbe Person bekommt die Seite
        config(['userauth.password_policy.enabled' => false]);
        $this->actingAs($nutzer)->get('/seite')->assertOk()->assertSee('SEITE');

        config(['userauth.password_policy.enabled' => true, 'userauth.password_policy.require_change_every_days' => 90]);
        $this->actingAs($nutzer)->get('/seite')->assertRedirect(route('password.edit'));
    }

    // AK3
    /**
     * @param  list<class-string>  $vorher
     * @param  list<class-string>  $nachher
     */
    #[DataProvider('fehlerbildMitUndOhneRoutenCache')]
    public function test_altsitzung_ohne_markierung_wird_abgemeldet(array $vorher, array $nachher, bool $kernelZuerst, bool $routenCache): void
    {
        $this->seite($routenCache);
        $nutzer = $this->nutzer(['two_factor_code' => '123456']);

        // Gegenprobe: Zwei-Faktor aus, dieselbe Sitzung bleibt angemeldet
        config(['userauth.two_factor_enabled' => false]);
        $this->actingAs($nutzer)->get('/seite')->assertOk();
        $this->assertAuthenticatedAs($nutzer);

        config(['userauth.two_factor_enabled' => true]);
        $this->get('/seite')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // AK4
    /**
     * @param  list<class-string>  $vorher
     * @param  list<class-string>  $nachher
     */
    #[DataProvider('fremdesPaketVorUserauth')]
    public function test_eintraege_eines_anderen_pakets_nur_am_router_bleiben_erhalten(array $vorher, array $nachher, bool $kernelZuerst): void
    {
        $router = $this->app->make(Router::class);
        $gruppen = $router->getMiddlewareGroups();
        foreach (self::VORPRUEFUNGEN as $middleware) {
            $this->assertContains($middleware, $gruppen['web'], 'Gegenprobe: userauth hat danach eingetragen');
        }

        $this->assertCount(1, array_keys($gruppen['web'], FremdeMiddleware::class, true), 'Eintrag in der Gruppe web');
        $this->assertSame([FremdeMiddleware::class], $gruppen['fremde-gruppe'] ?? null, 'eigene Gruppe');
        $this->assertSame(FremdeMiddleware::class, $router->getMiddleware()['fremder-alias'] ?? null, 'Alias');
        $this->assertContains(FremdeMiddleware::class, $router->middlewarePriority, 'Priorität');
    }

    // AK5
    /**
     * @param  list<class-string>  $vorher
     * @param  list<class-string>  $nachher
     */
    #[DefineEnvironment('anwendungTraegtSelbstEin')]
    #[DataProvider('stellvertreterAufbauten')]
    public function test_selbst_eingetragene_pruefungen_stehen_nicht_doppelt(array $vorher, array $nachher, bool $kernelZuerst): void
    {
        $this->pruefeJeGenauEinmal();
    }

    // Regel „Kernel ohne Gruppe web“ (zu AK1)
    /**
     * @param  list<class-string>  $vorher
     * @param  list<class-string>  $nachher
     */
    #[DefineEnvironment('ohneGruppeWeb')]
    #[DataProvider('nurUserauth')]
    public function test_kernel_ohne_gruppe_web_bleibt_ohne_eintrag_und_ohne_fehler(array $vorher, array $nachher, bool $kernelZuerst): void
    {
        // Gegenprobe: userauth ist gestartet und hat am Router eingetragen
        $this->assertSame(self::VORPRUEFUNGEN, $this->app->make(Router::class)->getMiddlewareGroups()['web'] ?? null);

        $this->assertSame(['api' => []], $this->app->make(HttpKernelContract::class)->getMiddlewareGroups());
    }

    private function pruefeJeGenauEinmal(): void
    {
        // Kernel zuerst auflösen: entsteht er erst jetzt, schreibt er seine Gruppen auf den Router
        $kernel = $this->app->make(HttpKernelContract::class)->getMiddlewareGroups()['web'];
        $router = $this->app->make(Router::class)->getMiddlewareGroups()['web'];

        foreach (['Router' => $router, 'Kernel' => $kernel] as $name => $gruppe) {
            foreach (self::VORPRUEFUNGEN as $middleware) {
                $this->assertCount(1, array_keys($gruppe, $middleware, true), "{$name}, Gruppe web: {$middleware} genau einmal");
            }
        }
    }

    private function seite(bool $routenCache): void
    {
        Route::middleware(['web', 'auth'])->get('/seite', fn () => 'SEITE');

        if ($routenCache) {
            $router = $this->app->make(Router::class);
            $router->setCompiledRoutes($router->getRoutes()->compile());
        }
    }

    /**
     * @param  array<string, mixed>  $werte
     */
    private function nutzer(array $werte): User
    {
        DB::table('roles')->insert(['id' => self::ROLLE, 'role' => 'user', 'role_display' => 'Anwender']);
        $nutzer = User::factory()->create(['role_id' => self::ROLLE]);
        DB::table('users')->where('id', $nutzer->id)->update($werte);

        return $nutzer->fresh();
    }
}

final class FremdeMiddleware
{
    public function handle(Request $request, \Closure $next): mixed
    {
        return $next($request);
    }
}

/**
 * Tut beim Start dasselbe wie `SanctumServiceProvider::configureMiddleware`.
 */
final class SanctumStellvertreterProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->make(HttpKernelContract::class)->prependToMiddlewarePriority(FremdeMiddleware::class);
    }
}

/**
 * Anderes Paket, das sich nur am Router einträgt (Gruppe web, eigene Gruppe, Alias, Priorität).
 */
final class NurAmRouterProvider extends ServiceProvider
{
    public function boot(): void
    {
        $router = $this->app->make(Router::class);
        $router->pushMiddlewareToGroup('web', FremdeMiddleware::class);
        $router->middlewareGroup('fremde-gruppe', [FremdeMiddleware::class]);
        $router->aliasMiddleware('fremder-alias', FremdeMiddleware::class);
        $router->middlewarePriority = [FremdeMiddleware::class, ...$router->middlewarePriority];
    }
}
