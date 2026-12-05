<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature\Haertung;

use Illuminate\Foundation\Testing\RefreshDatabase;
use ITHilbert\UserAuth\Tests\Fixtures\User;
use ITHilbert\UserAuth\Tests\Support\DrosselHilfen;
use ITHilbert\UserAuth\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Optionaler Limiter je IP auf POST /login (`userauth.login_limit_je_ip`, #2765).
 *
 * Jeder Versuch nutzt eine eigene Kennung, damit die Drosselung je Kennung aus ThrottlesLogins (5 Versuche)
 * nicht greift; ein 429 kann so nur vom Limiter je IP kommen.
 */
final class LoginLimitJeIpTest extends TestCase
{
    use DrosselHilfen;
    use RefreshDatabase;

    private const ANDERE_IP = '198.51.100.77';

    protected function setUp(): void
    {
        parent::setUp();

        $this->grundeinstellung();
        $this->travelTo(now()->startOfSecond());
    }

    /**
     * Status je Versuch, jeder mit einer neuen Kennung.
     *
     * @return list<int>
     */
    private function versucheMitVerschiedenenKennungen(int $anzahl, string $ip, string $praefix = 'k'): array
    {
        return array_map(
            fn (int $i): int => $this->versuch("{$praefix}{$i}@example.test", 'email', $ip)[0],
            range(1, $anzahl),
        );
    }

    // AK1
    public function test_ak1_der_31_versuch_einer_ip_wird_mit_429_abgewiesen(): void
    {
        config()->set('userauth.login_limit_je_ip', 30);

        foreach ($this->versucheMitVerschiedenenKennungen(30, self::IP) as $i => $status) {
            $this->assertNotSame(429, $status, 'Gegenprobe: Versuch '.($i + 1).' liegt im Limit.');
        }

        $this->assertSame(429, $this->versuch('k31@example.test', 'email', self::IP)[0]);
    }

    // AK1: auch eine gültige Anmeldung jenseits des Limits wird abgewiesen (die Anfrage erreicht den Login nicht)
    public function test_ak1_nach_dem_limit_meldet_auch_ein_gueltiges_konto_nicht_an(): void
    {
        config()->set('userauth.login_limit_je_ip', 30);
        User::factory()->create(['email' => 'echt@example.test']);
        $this->versucheMitVerschiedenenKennungen(30, self::IP);

        $this->neueSitzung();
        $this->withServerVariables(['REMOTE_ADDR' => self::IP]);
        $this->anmelden('email', 'echt@example.test')->assertStatus(429);
        $this->assertGuest();
    }

    /**
     * Option aus: nicht gesetzt, null, leer, 0, ungültig (Spec „Lösung“).
     *
     * @return array<string, array{bool, mixed}>
     */
    public static function optionAus(): array
    {
        return [
            'nicht gesetzt' => [false, null],
            'null' => [true, null],
            'leer' => [true, ''],
            'null als zahl' => [true, 0],
            'ungueltig' => [true, 'abc'],
        ];
    }

    // AK2
    #[DataProvider('optionAus')]
    public function test_ak2_ohne_option_wird_kein_versuch_mit_429_abgewiesen(bool $setzen, mixed $wert): void
    {
        $userauth = config('userauth');
        unset($userauth['login_limit_je_ip']);
        if ($setzen) {
            $userauth['login_limit_je_ip'] = $wert;
        }
        config()->set('userauth', $userauth);

        $status = $this->versucheMitVerschiedenenKennungen(40, self::IP);

        $this->assertNotContains(429, $status);
        $this->assertSame([302], array_values(array_unique($status)), 'Jeder Versuch ist ein gewöhnlicher Fehlversuch.');
    }

    // AK2: die Drosselung je Kennung aus ThrottlesLogins bleibt unverändert (auch bei gesetzter Option)
    public function test_ak2_drosselung_je_kennung_greift_weiter_vor_dem_ip_limit(): void
    {
        config()->set('userauth.login_limit_je_ip', 30);

        $this->assertFalse($this->gesperrt('gleich@example.test'), 'Gegenprobe: erster Versuch nicht gesperrt.');
        $this->versuche(4, 'gleich@example.test');

        $this->assertTrue($this->gesperrt('gleich@example.test'));
    }

    // AK3
    public function test_ak3_eine_andere_ip_zaehlt_getrennt(): void
    {
        config()->set('userauth.login_limit_je_ip', 30);

        $this->versucheMitVerschiedenenKennungen(30, self::IP);
        $this->assertSame(429, $this->versuch('k31@example.test', 'email', self::IP)[0], 'Gegenprobe: Die erste IP ist gedrosselt.');

        foreach ($this->versucheMitVerschiedenenKennungen(30, self::ANDERE_IP, 'b') as $i => $status) {
            $this->assertNotSame(429, $status, 'Versuch '.($i + 1).' der anderen IP liegt in ihrem eigenen Limit.');
        }
        $this->assertSame(429, $this->versuch('b31@example.test', 'email', self::ANDERE_IP)[0], 'Die andere IP hat ihren eigenen Zähler mit demselben Limit.');
    }
}
