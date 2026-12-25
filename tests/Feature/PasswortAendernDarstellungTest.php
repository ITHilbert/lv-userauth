<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature;

use DOMDocument;
use DOMElement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use ITHilbert\UserAuth\Tests\Fixtures\User;
use ITHilbert\UserAuth\Tests\TestCase;

/**
 * passwort-aendern-darstellung (#5308): Die Kontraste sind im Browser gemessen, hier stehen die Klassen fest.
 */
final class PasswortAendernDarstellungTest extends TestCase
{
    use RefreshDatabase;

    private const FELDER = ['password-current', 'password', 'password-confirm'];

    protected function setUp(): void
    {
        parent::setUp();

        View::addLocation(__DIR__.'/../Fixtures/views');
        config()->set('userauth.password_policy.enabled', false);
        config()->set('userauth.two_factor_enabled', false);
        DB::table('roles')->insert(['id' => 3, 'role' => 'user', 'role_display' => 'Anwender', 'created_at' => now(), 'updated_at' => now()]);
    }

    /**
     * @param  array<string, string>  $fehler
     * @return array<string, list<string>> Klassen je Feld
     */
    private function klassen(array $fehler = []): array
    {
        $html = $this->actingAs(User::factory()->create(['role_id' => 3]))
            ->withSession(['errors' => (new ViewErrorBag)->put('default', new MessageBag($fehler))])
            ->get(route('password.edit'))
            ->assertOk()
            ->getContent();

        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);

        $klassen = [];
        foreach (self::FELDER as $id) {
            $feld = $dom->getElementById($id);
            $this->assertInstanceOf(DOMElement::class, $feld, $id);
            $klassen[$id] = preg_split('/\s+/', trim($feld->getAttribute('class'))) ?: [];
        }

        return $klassen;
    }

    public function test_ak1_jedes_feld_setzt_rahmen_grund_und_schriftfarbe_selbst(): void
    {
        foreach ($this->klassen() as $id => $klassen) {
            foreach (['border', 'border-slate-500', 'bg-white', 'text-slate-900', 'placeholder:text-slate-500'] as $klasse) {
                $this->assertContains($klasse, $klassen, $id);
            }
        }
    }

    public function test_ak2_feld_mit_fehler_hat_nur_den_roten_rahmen(): void
    {
        $klassen = $this->klassen(['aktuelles_passwort' => 'falsch', 'password' => 'zu kurz']);

        foreach (['password-current', 'password'] as $id) {
            $this->assertContains('border', $klassen[$id], $id);
            $this->assertContains('border-red-500', $klassen[$id], $id);
            $this->assertNotContains('border-slate-500', $klassen[$id], $id);
            $this->assertContains('text-slate-900', $klassen[$id], $id);
        }
    }

    public function test_ak3_der_fokusring_ist_kraeftig_auch_mit_fehler(): void
    {
        foreach ([[], ['aktuelles_passwort' => 'falsch', 'password' => 'zu kurz']] as $fehler) {
            foreach ($this->klassen($fehler) as $id => $klassen) {
                $this->assertContains('focus:ring-2', $klassen, $id);
                $this->assertContains('focus:ring-indigo-500', $klassen, $id);
                $this->assertNotContains('focus:ring-indigo-100', $klassen, $id);
            }
        }
    }
}
