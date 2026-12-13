<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature\Registrierung;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ITHilbert\UserAuth\Tests\Support\MariaDbVerbindung;
use ITHilbert\UserAuth\Tests\Support\RegistrierungHilfen;
use ITHilbert\UserAuth\Tests\TestCase;
use Throwable;

/**
 * Modus `erster` (#3320) gegen MariaDB: Gleichzeitige Anfragen legen höchstens ein Konto an (AK4).
 *
 * Die Anfragen laufen in eigenen Prozessen (pcntl_fork) mit je eigener Verbindung und starten zum selben Zeitpunkt.
 * Ob sie sich wirklich überschneiden, hängt vom Zeitplan des Betriebssystems ab; deshalb mehrere Runden mit
 * mehreren Prozessen. Ohne MariaDB oder pcntl wird übersprungen.
 */
final class RegistrierungErsterMariaDbTest extends TestCase
{
    use MariaDbVerbindung;
    use RegistrierungHilfen {
        RegistrierungHilfen::tearDown as private hilfenTearDown;
    }

    private const VERBINDUNG = 'registrierung_erster_mariadb';

    private const RUNDEN = 3;

    private const PROZESSE = 8;

    private bool $tabellenAngelegt = false;

    protected function setUp(): void
    {
        if (! function_exists('pcntl_fork') || ! function_exists('posix_kill')) {
            $this->markTestSkipped('pcntl/posix fehlt: AK4 (#3320) ist hier nicht nachgewiesen.');
        }
        $url = $this->mariaDbUrl('#3320 AK4');
        self::$konfiguration = ['enabled' => 'erster'];

        parent::setUp();

        $this->mariaDbVerbindungAnlegen(self::VERBINDUNG, $url);
        $this->assertSame([], Schema::connection(self::VERBINDUNG)->getTableListing(), 'Keine Wegwerf-DB: Es gibt schon Tabellen.');
        $this->tabellenAngelegt = true;

        config()->set('database.default', self::VERBINDUNG);
        $this->artisan('migrate', ['--database' => self::VERBINDUNG])->assertSuccessful();
        $this->rollenAnlegen();
        $this->grundeinstellung();
    }

    protected function tearDown(): void
    {
        if ($this->tabellenAngelegt) {
            config()->set('database.default', 'testing'); // Testbench rollt seine Laravel-Migrationen dort zurück.
            Schema::connection(self::VERBINDUNG)->dropAllTables();
            DB::purge(self::VERBINDUNG);
        }

        $this->hilfenTearDown();
    }

    // AK4
    public function test_ak4_gleichzeitige_anfragen_ergeben_genau_ein_konto_ohne_serverfehler(): void
    {
        $this->get('/register')->assertOk(); // Gegenprobe: bei leerer Tabelle offen

        for ($runde = 1; $runde <= self::RUNDEN; $runde++) {
            DB::table('users')->delete();
            $this->assertSame(0, DB::table('users')->count());

            $ergebnisse = $this->gleichzeitigRegistrieren($runde);

            $this->assertCount(self::PROZESSE, $ergebnisse, "Runde {$runde}: Nicht jeder Prozess hat ein Ergebnis geliefert.");
            foreach ($ergebnisse as $nr => $ergebnis) {
                $this->assertContains($ergebnis, ['302', '404'], "Runde {$runde}, Anfrage {$nr}: {$ergebnis}");
            }
            $this->assertSame(1, DB::table('users')->count(), "Runde {$runde}: Es muss genau ein Konto geben.");
            $this->assertSame(1, count(array_keys($ergebnisse, '302', true)), "Runde {$runde}: Genau eine Anfrage legt das Konto an.");
        }
    }

    /**
     * Startet je Prozess eine Registrierung mit eigener E-Mail und eigener IP; alle warten auf denselben Startzeitpunkt.
     *
     * @return array<int, string> Status je Prozess oder Beschreibung der Exception
     */
    private function gleichzeitigRegistrieren(int $runde): array
    {
        $ordner = sys_get_temp_dir().'/userauth-erster-'.bin2hex(random_bytes(6));
        mkdir($ordner, 0700);
        DB::disconnect(self::VERBINDUNG); // Kinder dürfen die Verbindung des Elternprozesses nicht teilen.
        $start = microtime(true) + 0.5;
        $kinder = [];

        for ($nr = 0; $nr < self::PROZESSE; $nr++) {
            $pid = pcntl_fork();
            $this->assertNotSame(-1, $pid, 'fork fehlgeschlagen');
            if ($pid === 0) {
                $this->kindLaufen($ordner, $nr, $runde, $start);
            }
            $kinder[] = $pid;
        }

        foreach ($kinder as $pid) {
            pcntl_waitpid($pid, $status);
        }

        $ergebnisse = [];
        for ($nr = 0; $nr < self::PROZESSE; $nr++) {
            if (is_file("{$ordner}/{$nr}")) {
                $ergebnisse[$nr] = (string) file_get_contents("{$ordner}/{$nr}");
                unlink("{$ordner}/{$nr}");
            }
        }
        rmdir($ordner);

        return $ergebnisse;
    }

    private function kindLaufen(string $ordner, int $nr, int $runde, float $start): never
    {
        try {
            DB::reconnect(self::VERBINDUNG);
            DB::connection(self::VERBINDUNG)->getPdo();
            while (microtime(true) < $start) {
                usleep(200);
            }
            $antwort = $this->registrieren(['email' => "konto{$runde}-{$nr}@example.test"], '198.51.100.'.(100 + $nr));
            $ergebnis = (string) $antwort->getStatusCode();
            if ($antwort->getStatusCode() >= 500) {
                $ergebnis .= ' '.substr((string) ($antwort->exception?->getMessage() ?? ''), 0, 300);
            }
        } catch (Throwable $e) {
            $ergebnis = 'Exception '.$e::class.': '.substr($e->getMessage(), 0, 300);
        }

        file_put_contents("{$ordner}/{$nr}", $ergebnis);
        posix_kill(posix_getpid(), SIGKILL); // ohne Shutdown-Handler von PHPUnit und ohne Abbau der geteilten Ressourcen
        exit(0);
    }
}
