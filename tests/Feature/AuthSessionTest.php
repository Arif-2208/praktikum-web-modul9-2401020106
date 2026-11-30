<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthSessionTest extends TestCase
{
    use RefreshDatabase;

    protected User $testUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->testUser = User::updateOrCreate(
            ['email' => 'mahasiswa@example.test'],
            [
                'name' => 'Mahasiswa Praktikum',
                'password' => Hash::make('LatihanWeb123!'),
            ]
        );
    }

    public function test_get_buku_tanpa_login_dialihkan_ke_login(): void
    {
        $this->get('/buku')
            ->assertRedirect('/login');
    }

    public function test_halaman_login_tampil_dan_memuat_token_csrf(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Login Praktikum')
            ->assertSee('name="_token"', false);
    }

    public function test_login_salah_menampilkan_pesan_generik_dan_mempertahankan_email(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'mahasiswa@example.test',
            'password' => 'SandiSalah123',
        ]);

        $response->assertRedirect('/login')
            ->assertSessionHasErrors([
                'email' => 'Email atau kata sandi salah.',
            ])
            ->assertSessionHasInput('email', 'mahasiswa@example.test')
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();
    }

    public function test_login_benar_regenerasi_session_dan_buka_daftar_buku(): void
    {
        $this->assertTrue(Hash::isHashed($this->testUser->password));
        $this->assertNotEquals('LatihanWeb123!', $this->testUser->password);

        $response = $this->post('/login', [
            'email' => 'mahasiswa@example.test',
            'password' => 'LatihanWeb123!',
        ]);

        $response->assertRedirect(route('buku.index'));
        $this->assertAuthenticatedAs($this->testUser);

        $this->get('/buku')
            ->assertStatus(200)
            ->assertSee('Masuk sebagai Mahasiswa Praktikum')
            ->assertSee('Keluar')
            ->assertSee('BK001');
    }

    public function test_logout_membatalkan_sesi_dan_menolak_akses_buku(): void
    {
        $this->actingAs($this->testUser);

        $this->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->get('/buku')
            ->assertRedirect('/login');
    }

    public function test_post_form_tanpa_csrf_ditolak_419(): void
    {
        $this->app->bind(ValidateCsrfToken::class, function ($app) {
            return new class($app, $app->make(\Illuminate\Contracts\Encryption\Encrypter::class)) extends ValidateCsrfToken {
                protected function runningUnitTests()
                {
                    return false;
                }
            };
        });

        $this->post('/login', [
            'email' => 'mahasiswa@example.test',
            'password' => 'LatihanWeb123!',
        ])->assertStatus(419);
    }
}
