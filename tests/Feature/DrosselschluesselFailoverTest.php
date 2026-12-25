<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature;

use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use ITHilbert\UserAuth\Tests\Support\DrosselHilfen;
use ITHilbert\UserAuth\Tests\TestCase;

/**
 * AK1, AK8, Randfall 2 (#2609, #5220): Die Drosselung zählt mit gehashtem Schlüssel auch über einen `failover`-Store.
 */
final class DrosselschluesselFailoverTest extends TestCase
{
    use DrosselHilfen;
    use RefreshDatabase;

    private const KURZ = 'kunde@example.test';

    protected function setUp(): void
    {
        parent::setUp();

        $this->grundeinstellung();
        $this->benutzernameSpalteAnlegen();
        $this->travelTo(now()->startOfSecond());

        DB::statement('DROP TABLE IF EXISTS cache');
        DB::statement('CREATE TABLE cache (
            "key" VARCHAR(255) PRIMARY KEY CHECK (length("key") <= 255),
            value TEXT NOT NULL,
            expiration INTEGER NOT NULL
        )');
        $this->cacheInDatenbank('testing', 'p_');
        config()->set('cache.stores.database.prefix', str_repeat('p', 100));
    }

    /**
     * @param  list<string>  $stores
     */
    private function failover(array $stores): void
    {
        config()->set('cache.stores.ausfall', ['driver' => 'failover', 'stores' => $stores]);
        config()->set('cache.limiter', 'ausfall');
        foreach (['ausfall', 'database', 'array'] as $store) {
            $this->app['cache']->purge($store);
        }
        $this->app->forgetInstance(RateLimiter::class);
    }

    private function gehasht(string $kennung): string
    {
        return 'userauth-login:'.hash('sha256', $kennung.'|'.self::IP);
    }

    // AK8
    public function test_ak8_failover_zaehlt_unter_dem_gehashten_schluessel(): void
    {
        $this->failover(['array', 'database']);

        $this->versuch(self::KURZ);

        $this->assertSame(1, $this->app['cache']->store('array')->get($this->gehasht(self::KURZ)));
    }

    // AK1: Fällt der erste Store aus, sperrt der nachrangige auch lange Kennungen.
    public function test_ak1_lange_kennung_sperrt_nach_ausfall_des_ersten_stores(): void
    {
        config()->set('cache.stores.kaputt', ['driver' => 'gibt-es-nicht']);
        $this->failover(['kaputt', 'database']);
        $kennung = str_repeat('k', 255);

        $this->versuche(5, $kennung);

        $this->assertTrue($this->gesperrt($kennung));
    }

    // AK8: verschachtelt
    public function test_ak8_failover_im_failover(): void
    {
        config()->set('cache.stores.innen', ['driver' => 'failover', 'stores' => ['database']]);
        $this->failover(['array', 'innen']);

        $this->versuch(self::KURZ);

        $this->assertSame(1, $this->app['cache']->store('array')->get($this->gehasht(self::KURZ)));
    }
}
