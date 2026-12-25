<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature\Nachbesserung;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use ITHilbert\UserAuth\Tests\Fixtures\User;
use ITHilbert\UserAuth\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Felder, die das Formular ausblendet, fehlen in der Anfrage und bleiben beim Bearbeiten erhalten.
 * Spec: features/verwaltung/benutzer-bearbeiten.md (AK1–AK4).
 */
final class AusgeblendeteProfilfelderTest extends TestCase
{
    use RefreshDatabase;

    private const ROLLE = 3;

    private const PROFIL = [
        'firstname' => 'Erika', 'lastname' => 'Beispiel', 'smallname' => 'EB', 'title' => 'Dr.',
        'private_email' => 'privat@example.test', 'street' => 'Musterweg 1', 'postcode' => '12345',
        'city' => 'Musterstadt', 'country' => 'DE', 'ustid' => 'DE123456789', 'phone' => '0301', 'phone2' => '0302',
        'mobile' => '0170', 'fax' => '0303', 'skype' => 'erika', 'comment' => 'Notiz',
        'anrede_id' => 2, 'signature_rule_id' => 3,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        View::addLocation(__DIR__.'/../../Fixtures/views');

        $jetzt = now();
        DB::table('roles')->insert(['id' => self::ROLLE, 'role' => 'user', 'role_display' => 'Anwender', 'created_at' => $jetzt, 'updated_at' => $jetzt]);
        foreach (['user_create', 'user_edit'] as $i => $recht) {
            DB::table('permissions')->insert([
                'id' => $i + 1, 'permission' => $recht, 'permission_display' => $recht,
                'group_id' => 1, 'crud' => 'read', 'created_at' => $jetzt, 'updated_at' => $jetzt,
            ]);
            DB::table('role_permission')->insert(['role_id' => self::ROLLE, 'permission_id' => $i + 1]);
        }
    }

    // AK1
    public function test_ak1_fehlende_felder_behalten_beim_bearbeiten_ihren_wert(): void
    {
        $id = $this->bestehenderNutzer();

        $this->bearbeiten($id, ['name' => 'Geändert']);

        $this->assertSame('Geändert', DB::table('users')->where('id', $id)->value('name'), 'Gegenprobe: Update wurde angewendet');
        $this->assertEquals(self::PROFIL, $this->profil($id));
    }

    // AK2
    #[DataProvider('leereWerte')]
    public function test_ak2_leer_mitgeschickte_felder_werden_geleert(?string $leer): void
    {
        $id = $this->bestehenderNutzer();

        $this->bearbeiten($id, ['name' => 'Geändert'] + array_fill_keys(array_keys(self::PROFIL), $leer));

        $this->assertEquals($this->vorgaben(), $this->profil($id));
    }

    /**
     * @return array<string, array{0: ?string}>
     */
    public static function leereWerte(): array
    {
        return ['leer' => [''], 'null' => [null]];
    }

    // AK2
    public function test_ak2_nur_das_leer_mitgeschickte_feld_wird_geleert(): void
    {
        $id = $this->bestehenderNutzer();

        $this->bearbeiten($id, ['name' => 'Geändert', 'ustid' => '']);

        $this->assertEquals(['ustid' => ''] + self::PROFIL, $this->profil($id));
    }

    // AK3
    public function test_ak3_beim_anlegen_gelten_fuer_fehlende_felder_die_vorgabewerte(): void
    {
        $this->anlegen('neu@example.test');

        $this->assertEquals($this->vorgaben(), $this->profil((int) DB::table('users')->where('email', 'neu@example.test')->value('id')));
    }

    // AK3
    public function test_ak3_beim_wiederherstellen_gelten_fuer_fehlende_felder_die_vorgabewerte(): void
    {
        config(['userauth.geloeschte_email' => 'reaktivieren']);
        $id = $this->bestehenderNutzer();
        DB::table('users')->where('id', $id)->update(['deleted_at' => now()]);

        $this->anlegen('alt@example.test');

        $this->assertNull(DB::table('users')->where('id', $id)->value('deleted_at'), 'Vorbedingung: wiederhergestellt');
        $this->assertEquals($this->vorgaben(), $this->profil($id));
    }

    // AK4
    /**
     * @param  array<string, string>  $felder
     */
    #[DataProvider('anzeigenamen')]
    public function test_ak4_anzeigename_nutzt_fuer_fehlende_felder_den_gespeicherten_wert(string $modus, array $felder, string $erwartet): void
    {
        config(['userauth.name' => $modus]);
        $id = $this->bestehenderNutzer();

        $this->bearbeiten($id, $felder);

        $this->assertSame($erwartet, DB::table('users')->where('id', $id)->value('name'));
    }

    /**
     * @return array<string, array{0: string, 1: array<string, string>, 2: string}>
     */
    public static function anzeigenamen(): array
    {
        return [
            'manuell, Name fehlt' => ['0', [], 'Alter Name'],
            'Vorname Nachname, Vorname fehlt' => ['1', ['lastname' => 'Neu'], 'Erika Neu'],
            'Nachname, Vorname; Vorname fehlt' => ['2', ['lastname' => 'Neu'], 'Neu, Erika'],
            'Nachname fehlt' => ['3', [], 'Beispiel'],
            'Vorname fehlt' => ['4', [], 'Erika'],
            'leer mitgeschickt zählt als leer' => ['1', ['firstname' => '', 'lastname' => 'Neu'], ' Neu'],
        ];
    }

    private function bestehenderNutzer(): int
    {
        $user = User::factory()->create(['role_id' => self::ROLLE, 'email' => 'alt@example.test']);
        DB::table('users')->where('id', $user->id)->update(['name' => 'Alter Name'] + self::PROFIL);

        return (int) $user->id;
    }

    /**
     * @param  array<string, mixed>  $felder
     */
    private function bearbeiten(int $id, array $felder): void
    {
        $this->actingAs(User::factory()->create(['role_id' => self::ROLLE]))
            ->post('/users/update/'.$id, ['email' => 'alt@example.test', 'role_id' => self::ROLLE] + $felder)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user'));
    }

    private function anlegen(string $email): void
    {
        $this->actingAs(User::factory()->create(['role_id' => self::ROLLE]))
            ->post('/users/store', [
                'name' => 'Neuer Nutzer', 'email' => $email, 'role_id' => self::ROLLE,
                'password' => 'Ein-Passwort-456!', 'password2' => 'Ein-Passwort-456!',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('user'));
    }

    /**
     * @return array<string, mixed>
     */
    private function vorgaben(): array
    {
        return ['anrede_id' => 1, 'signature_rule_id' => 1] + array_fill_keys(array_keys(self::PROFIL), '');
    }

    /**
     * @return array<string, mixed>
     */
    private function profil(int $id): array
    {
        return (array) DB::table('users')->where('id', $id)->first(array_keys(self::PROFIL));
    }
}
