<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use ITHilbert\UserAuth\Database\Seeders\DatabaseSeeder;
use ITHilbert\UserAuth\Database\Seeders\UsersTableSeeder;
use ITHilbert\UserAuth\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * UsersTableSeeder im Registrierungsmodus `erster` (#3320, AK9): kein Konto admin@admin.com, Hinweis auf /register.
 */
final class UsersTableSeederErsterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['userauth.admin_passwort' => null]);
        DB::table('roles')->insert([
            ['id' => 1, 'role' => 'dev', 'role_display' => 'Developer'],
            ['id' => 2, 'role' => 'admin', 'role_display' => 'Admin'],
        ]);
    }

    /**
     * @return array<string, array{string, class-string}>
     */
    public static function heimnetzUndSeeder(): array
    {
        return [
            '.lan, UsersTableSeeder' => ['https://dashboard.lan', UsersTableSeeder::class],
            'localhost, UsersTableSeeder' => ['http://localhost:8004', UsersTableSeeder::class],
            '.lan, DatabaseSeeder' => ['https://dashboard.lan', DatabaseSeeder::class],
        ];
    }

    /**
     * @param  class-string  $seeder
     */
    // AK9
    #[DataProvider('heimnetzUndSeeder')]
    public function test_ak9_im_modus_erster_legt_der_seeder_kein_konto_an_und_nennt_register(string $url, string $seeder): void
    {
        config(['app.url' => $url]);

        // Gegenprobe: Ohne `erster` legt der Seeder unter diesem Host das Konto an.
        config(['userauth.registration.enabled' => false]);
        Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);
        $this->assertSame(1, DB::table('users')->where('email', 'admin@admin.com')->count(), 'Gegenprobe: Ohne erster entsteht das Admin-Konto.');
        DB::table('users')->delete();

        config(['userauth.registration.enabled' => 'erster']);
        $exit = Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);
        $ausgabe = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertSame(0, DB::table('users')->count(), 'Im Modus erster darf der Seeder kein Konto anlegen.');
        $this->assertStringContainsString('/register', $ausgabe, 'Die Ausgabe nennt nicht, dass das erste Konto über /register entsteht.');
    }
}
