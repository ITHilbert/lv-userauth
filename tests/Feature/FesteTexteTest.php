<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use ITHilbert\UserAuth\Tests\Support\VerwaltungSeitenHilfe;
use ITHilbert\UserAuth\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Deutsche Texte der Views kommen aus den Sprachdateien (texte/ansprache, AK8, #5362).
 */
class FesteTexteTest extends TestCase
{
    use RefreshDatabase;
    use VerwaltungSeitenHilfe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->verwaltungAufbauen('adminviews');
    }

    /** @return array<string, array{0: string, 1: string, 2: array<string, string>}> Seite, Theme, deutsch => englisch */
    public static function seiten(): array
    {
        return [
            'Anmeldung' => ['login', 'tailwind', ['Anmelden' => 'Sign in', 'Passwort' => 'Password', 'E-Mail-Adresse' => 'E-mail address']],
            'Passwort vergessen' => ['password.forgotten', 'tailwind', [
                'Passwort vergessen' => 'forgotten password', 'Reset-Link senden' => 'Send reset link', 'Zurück zum Login' => 'Back to login',
            ]],
            'Passwort vergessen, bootstrap' => ['password.forgotten', 'bootstrap', ['Zurück zum Login' => 'Back to login']],
            'Link angefordert' => ['password.tokensend', 'tailwind', ['Zurück zum Login' => 'Back to login']],
            'Passwort neu setzen' => ['password.editwithtoken', 'tailwind', ['Neues Passwort setzen' => 'Set new password']],
            'Benutzer' => ['user', 'tailwind', ['Benutzer löschen' => 'Delete user']],
            'Rollen' => ['role', 'tailwind', ['Rolle löschen' => 'Delete role']],
            'Rechte' => ['permission', 'tailwind', ['Recht löschen' => 'Delete permission']],
            'Recht anlegen' => ['permission.create', 'tailwind', [
                'Recht intern' => 'Internal permission', 'Neues Recht erstellen' => 'Create new permission', 'Löschen' => 'Delete',
            ]],
        ];
    }

    // AK8
    /** @param  array<string, string>  $texte */
    #[DataProvider('seiten')]
    public function test_texte_folgen_der_sprache_und_bleiben_auf_deutsch_wie_bisher(string $seite, string $theme, array $texte): void
    {
        config(['userauth.theme' => $theme]);

        $this->app->setLocale('de');
        $deutsch = $this->seite($seite);
        $this->app->setLocale('en');
        $englisch = $this->seite($seite);

        foreach ($texte as $de => $en) {
            $this->assertStringContainsString($de, $deutsch);
            $this->assertStringNotContainsString($de, $englisch);
            $this->assertStringContainsString($en, $englisch);
        }
    }

    // AK8
    public function test_kein_deutscher_text_der_sprachdateien_steht_fest_in_einer_view(): void
    {
        $texte = [];
        $ordner = dirname(__DIR__, 2).'/src/Resources/';
        foreach (glob($ordner.'lang/de/*.php') ?: [] as $datei) {
            $englisch = require $ordner.'lang/en/'.basename($datei);
            foreach (require $datei as $schluessel => $text) {
                if (is_string($text) && mb_strtolower($text) !== mb_strtolower((string) ($englisch[$schluessel] ?? ''))) {
                    $texte[] = preg_quote($text, '/');
                }
            }
        }
        // Text zwischen zwei Tags oder ein ganzes Literal/Attribut
        $muster = '/(?:>|&larr;)\s*(?:'.implode('|', $texte).')\s*<|(["\'])(?:'.implode('|', $texte).')\1/u';
        $this->assertMatchesRegularExpression($muster, "<h1>\n Anmelden\n</h1>", 'Gegenprobe Text');
        $this->assertMatchesRegularExpression($muster, 'tooltip="Löschen"', 'Gegenprobe Attribut');

        $funde = [];
        $views = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($ordner.'views', \FilesystemIterator::SKIP_DOTS));
        foreach ($views as $view) {
            $inhalt = (string) preg_replace('/\{\{--.*?--\}\}/s', '', (string) file_get_contents((string) $view));
            if (preg_match_all($muster, $inhalt, $treffer)) {
                $funde[substr((string) $view, strlen($ordner))] = array_map(trim(...), $treffer[0]);
            }
        }

        $this->assertSame([], $funde);
    }

    private function seite(string $seite): string
    {
        $html = match ($seite) {
            'login', 'password.forgotten', 'password.tokensend' => $this->get(route($seite))->assertOk()->getContent(),
            'password.editwithtoken' => $this->get(route($seite, ['token' => 'abc123', 'email' => 'ziel@example.test']))->assertOk()->getContent(),
            default => $this->verwaltungSeite($seite),
        };

        return html_entity_decode((string) $html, ENT_QUOTES | ENT_HTML5);
    }
}
