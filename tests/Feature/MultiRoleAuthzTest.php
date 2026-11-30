<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultiRoleAuthzTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $pembaca;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::create([
            'name' => 'Mahasiswa Praktikum',
            'email' => 'mahasiswa@example.test',
            'password' => Hash::make('LatihanWeb123!'),
            'role' => 'admin',
        ]);

        $this->pembaca = User::create([
            'name' => 'Pembaca Uji',
            'email' => 'pembaca@example.test',
            'password' => Hash::make('BacaWeb123!'),
            'role' => 'pembaca',
        ]);
    }

    public function test_admin_login_dan_get_buku_menampilkan_fungsi_tulis(): void
    {
        $response = $this->actingAs($this->admin)->get('/buku');

        $response->assertStatus(200)
            ->assertSee('Masuk sebagai Mahasiswa Praktikum (admin)')
            ->assertSee('Tambah Buku')
            ->assertSee('<th>Aksi</th>', false)
            ->assertSee('Ubah')
            ->assertSee('Hapus');
    }

    public function test_pembaca_login_dan_get_buku_menyembunyikan_fungsi_tulis(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku');

        $response->assertStatus(200)
            ->assertSee('Masuk sebagai Pembaca Uji (pembaca)')
            ->assertSee('BK001')
            ->assertDontSee('Tambah Buku')
            ->assertDontSee('<th>Aksi</th>', false)
            ->assertDontSee('>Ubah<', false)
            ->assertDontSee('>Hapus<', false);
    }

    public function test_pembaca_ditolak_403_pada_semua_route_tulis(): void
    {
        $basisData = Kategori::where('nama', 'Basis Data')->firstOrFail();
        $buku = Buku::where('kode', 'BK001')->firstOrFail();

        $this->actingAs($this->pembaca)->get('/buku/create')->assertStatus(403);

        $this->actingAs($this->pembaca)->post('/buku', [
            'kode' => 'BK099',
            'judul' => 'Coba Tambah Pembaca',
            'kategori_id' => $basisData->id,
        ])->assertStatus(403);
        $this->assertDatabaseCount('bukus', 2);

        $this->actingAs($this->pembaca)->get(route('buku.edit', $buku))->assertStatus(403);
        $this->actingAs($this->pembaca)->put(route('buku.update', $buku), [
            'kode' => 'BK001',
            'judul' => 'Diubah Pembaca',
            'kategori_id' => $basisData->id,
        ])->assertStatus(403);
        $this->actingAs($this->pembaca)->delete(route('buku.destroy', $buku))->assertStatus(403);
        $this->assertDatabaseHas('bukus', ['kode' => 'BK001', 'judul' => 'Dasar PHP']);
    }

    public function test_admin_validasi_duplikat_dan_csrf_hilang_ditolak(): void
    {
        $basisData = Kategori::where('nama', 'Basis Data')->firstOrFail();

        // Kode duplikat BK001 ditolak validasi
        $this->actingAs($this->admin)->from('/buku/create')->post('/buku', [
            'kode' => 'BK001',
            'judul' => 'Duplikat Admin',
            'kategori_id' => $basisData->id,
        ])->assertRedirect('/buku/create')
            ->assertSessionHasErrors('kode');

        // Form tanpa CSRF ditolak 419
        $this->app->bind(ValidateCsrfToken::class, function ($app) {
            return new class($app, $app->make(\Illuminate\Contracts\Encryption\Encrypter::class)) extends ValidateCsrfToken {
                protected function runningUnitTests()
                {
                    return false;
                }
            };
        });

        $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK005',
            'judul' => 'Tanpa CSRF',
            'kategori_id' => $basisData->id,
        ])->assertStatus(419);
    }

    public function test_blade_escaping_judul_berisi_tag_html(): void
    {
        $basisData = Kategori::where('nama', 'Basis Data')->firstOrFail();

        $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK006',
            'judul' => '<b>Uji</b>',
            'kategori_id' => $basisData->id,
        ])->assertRedirect(route('buku.index'));

        $this->actingAs($this->pembaca)->get('/buku')
            ->assertStatus(200)
            ->assertSee('&lt;b&gt;Uji&lt;/b&gt;', false)
            ->assertDontSee('<td><b>Uji</b></td>', false);
    }
}
