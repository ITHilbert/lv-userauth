<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature;

use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use ITHilbert\UserAuth\Tests\Support\DrosselHilfen;
use ITHilbert\UserAuth\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Schlüssel der Login-Drosselung in der Cache-Tabelle: passt immer hinein (#2609), nie Klartext, Kennung höchstens
 * 255 Zeichen (#5220).
 * SQLite prüft keine Spaltenlängen, darum CHECK; `insertOrIgnore` verwirft zu lange Schlüssel.
 */
final class DrosselschluesselTest extends TestCase
{
    use DrosselHilfen;
    use RefreshDatabase;

    private const PRAEFIX = 'test_';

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
        $this->cacheInDatenbank('testing', self::PRAEFIX);
    }

    /**
     * @return list<string>
     */
    private function schluessel(): array
    {
        return DB::table('cache')->orderBy('key')->pluck('key')->map(fn ($k): string => (string) $k)->all();
    }

    /**
     * @param  list<string>  $schluessel
     */
    private function assertGehasht(array $schluessel, string $praefix = self::PRAEFIX): void
    {
        $this->assertCount(2, $schluessel, 'Zähler und Timer erwartet.');
        $this->assertMatchesRegularExpression('~^'.$praefix.'userauth-login:[0-9a-f]{64}$~', $schluessel[0]);
        $this->assertSame($schluessel[0].':timer', $schluessel[1]);
    }

    // ------------------------------------------------------------------- AK1

    /**
     * @return array<string, array{string, string}>
     */
    public static function langeKennungen(): array
    {
        $faelle = [];
        foreach (array_keys(self::modi()) as $modus) {
            $faelle[$modus.' ASCII'] = [$modus, str_repeat('k', 255)];
            $faelle[$modus.' Multibyte'] = [$modus, str_repeat('漢', 255)];
            $faelle[$modus.' bereinigt länger'] = [$modus, str_repeat("'", 255)];
        }

        return $faelle;
    }

    // AK1, AK9: genau 255 Zeichen (nicht Bytes) werden gezählt und gesperrt wie eine kurze Kennung
    #[DataProvider('langeKennungen')]
    public function test_ak1_ak9_kennung_mit_255_zeichen_sperrt_wie_kurze(string $modus, string $kennung): void
    {
        $this->modus($modus);
        $feld = self::kennungsFeld($modus);

        $kurz = $this->versuche(6, 'unbekannt@example.test', $feld);
        $lang = $this->versuche(6, $kennung, $feld);

        $this->assertNotSame($kurz[4], $kurz[5], 'Der sechste Versuch ist gesperrt.');
        $this->assertSame($kurz, $lang);
        $this->assertTrue($this->gesperrt($kennung, $feld));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function ruempfe(): array
    {
        return ['kurz' => ['kunde'], 'lang' => [str_repeat('k', 240)]];
    }

    // AK1, Randfall 4
    #[DataProvider('ruempfe')]
    public function test_ak1_schreibweisen_einer_kennung_teilen_einen_zaehler(string $rumpf): void
    {
        foreach ([$rumpf.'a', strtoupper($rumpf).'A', '  '.$rumpf.'a ', $rumpf.'ä', $rumpf.'Ä'] as $kennung) {
            $this->assertFalse($this->gesperrt($kennung));
        }

        $this->assertTrue($this->gesperrt($rumpf.'a'));
        $this->assertGehasht($this->schluessel());
    }

    // AK1, Randfall 5
    public function test_ak1_andere_lange_kennung_oder_ip_hat_eigenen_zaehler(): void
    {
        $rumpf = str_repeat('k', 254);
        $this->versuche(5, $rumpf.'a');

        $this->assertTrue($this->gesperrt($rumpf.'a'));
        $this->assertFalse($this->gesperrt($rumpf.'b'));
        $this->assertFalse($this->gesperrt($rumpf.'a', ip: '198.51.100.11'));
    }

    // AK1, Randfall 6: mit langem Cache-Präfix
    public function test_ak1_erfolgreiche_anmeldung_leert_den_zaehler(): void
    {
        $praefix = str_repeat('p', 170);
        $this->cacheInDatenbank('testing', $praefix);
        $email = str_repeat('k', 60).'@example.test';
        $konto = $this->konto('kunde', $email);
        $this->versuche(4, $email);
        $this->assertGehasht($this->schluessel(), $praefix);

        $this->neueSitzung();
        $this->anmelden('email', $email)->assertRedirect('/');

        $this->assertAuthenticatedAs($konto);
        $this->assertSame([], $this->schluessel());
    }

    // AK1, AK8, Randfall 2: Präfix 170 + Schlüssel + `:timer` = 255, auch mit der längsten Kennung ohne Konto
    public function test_ak1_ak8_langes_praefix_sperrt_kennung_ohne_konto(): void
    {
        $praefix = str_repeat('p', 170);
        $this->cacheInDatenbank('testing', $praefix);
        $kennung = str_repeat('k', 255);

        $this->versuche(5, $kennung);

        $this->assertGehasht($this->schluessel(), $praefix);
        $this->assertTrue($this->gesperrt($kennung));
    }

    // AK8: ohne Präfix liefert der Store `null`, die Anmeldung darf daran nicht scheitern
    public function test_ak8_ohne_praefix(): void
    {
        config()->set('cache.prefix', null);
        $this->app['cache']->purge('database');
        $this->app->forgetInstance(RateLimiter::class);

        $this->versuch('kunde@example.test');

        $this->assertGehasht($this->schluessel(), '');
    }

    // ------------------------------------------------------------------- AK8

    /**
     * @return array<string, array{string, string}>
     */
    public static function kennungen(): array
    {
        return [
            'email bekannt' => ['email', 'max@example.test'],
            'email unbekannt' => ['email', 'niemand@example.test'],
            'benutzername bekannt' => ['benutzername', 'maxmuster'],
            'benutzername unbekannt' => ['benutzername', 'niemand'],
            'beides bekannt per benutzername' => ['beides', 'maxmuster'],
            'beides bekannt per email' => ['beides', 'max@example.test'],
            'beides unbekannt' => ['beides', 'niemand@example.test'],
        ];
    }

    // AK8 (#5220): auch nach der Sperre (6. Versuch)
    #[DataProvider('kennungen')]
    public function test_ak8_weder_kennung_noch_ip_stehen_im_klartext_im_cache(string $modus, string $kennung): void
    {
        $this->modus($modus);
        $this->konto('maxmuster', 'max@example.test');

        $this->versuche(6, $kennung, self::kennungsFeld($modus));

        $zeilen = DB::table('cache')->get(['key', 'value']);
        $this->assertCount(2, $zeilen, 'Zähler und Timer erwartet.');
        foreach ($zeilen as $zeile) {
            foreach ([$zeile->key, $zeile->value] as $inhalt) {
                $this->assertStringNotContainsStringIgnoringCase($kennung, (string) $inhalt);
                $this->assertStringNotContainsString(self::IP, (string) $inhalt);
            }
        }
        $this->assertGehasht($this->schluessel());
    }

    // ------------------------------------------------------------------- AK9

    /**
     * @return array<string, array{string, string}>
     */
    public static function zeichenJeModus(): array
    {
        $faelle = [];
        foreach (array_keys(self::modi()) as $modus) {
            $faelle[$modus.' ASCII'] = [$modus, 'k'];
            $faelle[$modus.' Multibyte'] = [$modus, '漢'];
        }

        return $faelle;
    }

    // AK9 (#5220)
    #[DataProvider('zeichenJeModus')]
    public function test_ak9_256_zeichen_lehnt_die_validierung_ohne_kontosuche_und_zaehler_ab(string $modus, string $zeichen): void
    {
        $this->modus($modus);
        $feld = self::kennungsFeld($modus);

        // Gegenprobe: 255 Zeichen werden gesucht und gezählt.
        [$fehlversuch, $suchen] = $this->versuchMitKontosuchen(str_repeat($zeichen, 255), $feld);
        $this->assertNotSame([], $suchen);
        $this->assertCount(2, $this->schluessel());
        DB::table('cache')->delete();

        [$abgelehnt, $suchen] = $this->versuchMitKontosuchen(str_repeat($zeichen, 256), $feld);

        $this->assertSame([], $suchen, 'Suche in users trotz Überlänge.');
        $this->assertSame([], $this->schluessel(), 'Cache-Eintrag trotz Überlänge.');
        $this->assertSame(302, $abgelehnt[0]);
        $this->assertSame([$feld], array_keys($abgelehnt[2]));
        $this->assertNotSame($fehlversuch[2], $abgelehnt[2], 'Validierungsfehler statt Fehlversuch erwartet.');
    }

    /**
     * @return array{array{int, string|null, array<string, list<string>>}, list<string>} Antwort und Abfragen auf `users`
     */
    private function versuchMitKontosuchen(string $kennung, string $feld): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $antwort = $this->versuch($kennung, $feld);
        $abfragen = array_column(DB::getQueryLog(), 'query');
        DB::disableQueryLog();

        return [$antwort, array_values(preg_grep('~\busers\b~', $abfragen) ?: [])];
    }
}
