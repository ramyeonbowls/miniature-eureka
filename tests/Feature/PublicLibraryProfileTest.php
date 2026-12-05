<?php

namespace Tests\Feature;

use App\Models\User;
use App\PublicLibraryProfile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicLibraryProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'app.client_id' => 'library-a',
            'session.driver' => 'array',
        ]);
        DB::purge('sqlite');

        Schema::create('tclient', function (Blueprint $table) {
            $table->string('client_id')->primary();
            $table->string('application_name')->nullable();
            $table->string('address')->nullable();
            $table->string('administrator_phone')->nullable();
        });
        Schema::create('tparameter', function (Blueprint $table) {
            $table->string('client_id');
            $table->string('name');
            $table->string('description');
            $table->string('value');
            $table->timestamps();
            $table->primary(['client_id', 'name']);
        });
        DB::table('tclient')->insert([
            ['client_id' => 'library-a', 'application_name' => 'Perpustakaan A', 'address' => 'Alamat A', 'administrator_phone' => 'private-a'],
            ['client_id' => 'library-b', 'application_name' => 'Perpustakaan B', 'address' => 'Alamat B', 'administrator_phone' => 'private-b'],
        ]);
    }

    public function test_public_profile_only_returns_current_clients_public_data(): void
    {
        $this->withoutMiddleware();
        DB::table('tparameter')->insert([
            ['client_id' => 'library-a', 'name' => 'public_slogan', 'description' => 'Slogan', 'value' => 'Slogan A'],
            ['client_id' => 'library-b', 'name' => 'public_slogan', 'description' => 'Slogan', 'value' => 'Slogan B'],
            ['client_id' => 'library-a', 'name' => 'private_key', 'description' => 'Private', 'value' => 'private-value'],
        ]);

        $this->getJson('/getPublicLibraryProfile')
            ->assertOk()
            ->assertJsonPath('address', 'Alamat A')
            ->assertJsonPath('settings.public_slogan', 'Slogan A')
            ->assertJsonMissing(['private_key' => 'private-value'])
            ->assertDontSee('private-a')
            ->assertDontSee('Slogan B');
    }

    public function test_admin_can_save_and_clear_public_settings_without_changing_other_clients(): void
    {
        $this->withoutMiddleware();
        DB::table('tparameter')->insert([
            'client_id' => 'library-b', 'name' => 'public_slogan', 'description' => 'Slogan', 'value' => 'Slogan B',
        ]);
        $this->actingAs(new User(['role' => 'admin', 'client_id' => 'library-a']));

        $settings = array_replace(PublicLibraryProfile::DEFAULTS, [
            'public_slogan' => 'Baca bersama',
            'public_instagram' => 'https://instagram.com/library-a',
            'public_email' => 'library@example.test',
            'public_whatsapp' => '628123456789',
        ]);
        $this->putJson('/setting/public-profile', $settings)->assertOk();
        $this->assertDatabaseHas('tparameter', ['client_id' => 'library-a', 'name' => 'public_slogan', 'value' => 'Baca bersama']);
        $this->assertDatabaseHas('tparameter', ['client_id' => 'library-b', 'name' => 'public_slogan', 'value' => 'Slogan B']);

        $settings['public_instagram'] = '';
        $this->putJson('/setting/public-profile', $settings)->assertOk();
        $this->getJson('/getPublicLibraryProfile')->assertJsonPath('settings.public_instagram', '');
    }

    public function test_invalid_links_and_unauthorized_users_cannot_update_settings(): void
    {
        $this->withoutMiddleware();
        $this->actingAs(new User(['role' => 'admin', 'client_id' => 'library-a']));
        $this->putJson('/setting/public-profile', array_replace(PublicLibraryProfile::DEFAULTS, [
            'public_instagram' => 'javascript:alert(1)',
            'public_whatsapp' => '+62 812',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['public_instagram', 'public_whatsapp']);
        $this->assertDatabaseCount('tparameter', 0);

        $this->actingAs(new User(['role' => 'teacher', 'client_id' => 'library-a']));
        $this->getJson('/setting/public-profile')->assertForbidden();
        $this->putJson('/setting/public-profile', PublicLibraryProfile::DEFAULTS)->assertForbidden();
        $this->postJson('/setting/appparam', [
            'app_reg_member' => 1,
            'maks_rent_book' => 3,
            'reg_member' => 1,
            'rent_book' => 3,
            'public_instagram' => 'javascript:alert(1)',
        ])->assertForbidden();

        $this->actingAs(new User(['role' => 'admin', 'client_id' => 'library-b']));
        $this->putJson('/setting/public-profile', PublicLibraryProfile::DEFAULTS)->assertForbidden();
    }

    public function test_sharing_metadata_uses_current_clients_description_and_mobile_logo(): void
    {
        $this->withoutVite();
        DB::table('tparameter')->insert([
            ['client_id' => 'library-a', 'name' => 'public_description', 'description' => 'Deskripsi', 'value' => 'Deskripsi A'],
            ['client_id' => 'library-b', 'name' => 'public_description', 'description' => 'Deskripsi', 'value' => 'Deskripsi B'],
        ]);

        $originalPublicPath = public_path();
        $testPublicPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'library-share-' . uniqid();
        $logoDirectory = $testPublicPath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'logo';
        mkdir($logoDirectory, 0777, true);
        $logoPath = $logoDirectory . DIRECTORY_SEPARATOR . 'logo_small.png';
        $logo = imagecreatetruecolor(40, 60);
        imagepng($logo, $logoPath);
        imagedestroy($logo);
        app()->usePublicPath($testPublicPath);

        try {
            $this->get('/')
                ->assertOk()
                ->assertSee('<meta property="og:title" content="Perpustakaan A"', false)
                ->assertSee('<meta property="og:description" content="Deskripsi A"', false)
                ->assertSee('/share-image?v=', false)
                ->assertDontSee('Deskripsi B');

            $response = $this->get('/share-image')->assertOk()->assertHeader('Content-Type', 'image/png');
            $image = imagecreatefromstring($response->getContent());
            $this->assertSame(1200, imagesx($image));
            $this->assertSame(630, imagesy($image));
            imagedestroy($image);
        } finally {
            app()->usePublicPath($originalPublicPath);
            unlink($logoPath);
            rmdir($logoDirectory);
            rmdir(dirname($logoDirectory));
            rmdir(dirname(dirname($logoDirectory)));
            rmdir($testPublicPath);
        }
    }
}
