<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use ITHilbert\UserAuth\Entities\PermissionGroup;
use ITHilbert\UserAuth\Tests\Support\VerwaltungSeitenHilfe;
use ITHilbert\UserAuth\Tests\TestCase;
use RuntimeException;

/**
 * Löschen einer Rechtegruppe über `permission.delete` (Bugfix #2556): Rechte und Gruppe nur gemeinsam löschen.
 * Aufbau aus VerwaltungSeitenHilfe: Gruppe 1 `user` mit vier aktiven CRUD-Rechten, Admin mit Rolle `admin`.
 */
final class PermissionGruppeLoeschenTest extends TestCase
{
    use RefreshDatabase;
    use VerwaltungSeitenHilfe;

    private const GRUPPE = 1;

    private const OHNE_GRUPPE = 9;

    protected function setUp(): void
    {
        parent::setUp();

        $this->verwaltungAufbauen('adminviews');
    }

    protected function tearDown(): void
    {
        PermissionGroup::flushEventListeners();

        parent::tearDown();
    }

    private function aktiveRechte(int $groupId): int
    {
        return DB::table('permissions')->where('group_id', $groupId)->whereNull('deleted_at')->count();
    }

    private function gruppeAktiv(int $groupId): bool
    {
        return DB::table('permissions_groups')->where('id', $groupId)->whereNull('deleted_at')->exists();
    }

    /**
     * AK1 Gegeben eine Rechtegruppe-ID ohne Gruppe in `permission_groups`, aber mit Rechten, wenn
     * `DELETE permission/delete/{id}` aufgerufen wird, dann 404 und alle Rechte mit dieser `group_id` sind noch vorhanden.
     */
    public function test_ak1_fehlende_gruppe_ergibt_404_und_rechte_bleiben(): void
    {
        $jetzt = now();
        foreach (['a', 'b'] as $kennung) {
            DB::table('permissions')->insert([
                'permission' => 'waise_'.$kennung, 'permission_display' => 'Waise '.$kennung,
                'group_id' => self::OHNE_GRUPPE, 'crud' => 'single', 'created_at' => $jetzt, 'updated_at' => $jetzt,
            ]);
        }
        $this->assertFalse(DB::table('permissions_groups')->where('id', self::OHNE_GRUPPE)->exists());
        $this->assertSame(2, $this->aktiveRechte(self::OHNE_GRUPPE));

        $this->actingAs($this->admin)->delete(route('permission.delete', self::OHNE_GRUPPE))->assertNotFound();

        $this->assertSame(2, $this->aktiveRechte(self::OHNE_GRUPPE));
    }

    /**
     * AK2 Gegeben eine Rechtegruppe mit Rechten, wenn das Löschen der Gruppe scheitert (Ausnahme beim `delete`
     * der Gruppe), dann sind alle Rechte der Gruppe noch vorhanden (Rechte und Gruppe in einer Transaktion).
     */
    public function test_ak2_scheitert_das_loeschen_der_gruppe_bleiben_alle_rechte(): void
    {
        $this->assertSame(4, $this->aktiveRechte(self::GRUPPE));
        $ausgeloest = false;
        PermissionGroup::deleting(function () use (&$ausgeloest): void {
            $ausgeloest = true;
            throw new RuntimeException('Löschen der Gruppe scheitert (Test)');
        });

        $this->actingAs($this->admin)->delete(route('permission.delete', self::GRUPPE))->assertServerError();

        // Gegenprobe: der Aufbau greift, das Löschen der Gruppe wurde versucht und ist gescheitert.
        $this->assertTrue($ausgeloest);
        $this->assertTrue($this->gruppeAktiv(self::GRUPPE));
        $this->assertSame(4, $this->aktiveRechte(self::GRUPPE));
    }

    /**
     * AK3 Gegeben eine Rechtegruppe mit Rechten, wenn sie gelöscht wird, dann sind Gruppe und Rechte gelöscht
     * und es folgt die Weiterleitung auf Route `permission` mit Erfolgsmeldung (wie bisher).
     */
    public function test_ak3_gruppe_und_rechte_werden_geloescht_mit_weiterleitung_und_meldung(): void
    {
        $this->assertSame(4, $this->aktiveRechte(self::GRUPPE));

        // Die Test-Vorlage `include.message` zeigt keine Flash-Meldung; daher Session der Antwort selbst prüfen.
        $this->actingAs($this->admin)->delete(route('permission.delete', self::GRUPPE))
            ->assertRedirect(route('permission'))
            ->assertSessionHas('message', Lang::get('userauth::permission.MsgDeleteSuccess'))
            ->assertSessionHas('alert-type', 'success');

        $this->assertFalse($this->gruppeAktiv(self::GRUPPE));
        $this->assertSame(0, $this->aktiveRechte(self::GRUPPE));
    }
}
