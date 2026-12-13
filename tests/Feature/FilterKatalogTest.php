<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FilterKatalogTest extends TestCase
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

    public function test_admin_cari_laravel_menampilkan_bk002_dan_kolom_aksi(): void
    {
        $response = $this->actingAs($this->admin)->get('/buku?cari=Laravel');

        $response->assertStatus(200)
            ->assertSee('Masuk sebagai Mahasiswa Praktikum (admin)')
            ->assertSee('value="Laravel"', false)
            ->assertSee('BK002')
            ->assertSee('Belajar Laravel')
            ->assertDontSee('BK001')
            ->assertSee('Tambah Buku')
            ->assertSee('<th>Aksi</th>', false)
            ->assertSee('Ubah')
            ->assertSee('Hapus');
    }

    public function test_pembaca_cari_laravel_menampilkan_bk002_tanpa_aksi(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari=Laravel');

        $response->assertStatus(200)
            ->assertSee('Masuk sebagai Pembaca Uji (pembaca)')
            ->assertSee('value="Laravel"', false)
            ->assertSee('BK002')
            ->assertDontSee('BK001')
            ->assertDontSee('Tambah Buku')
            ->assertDontSee('<th>Aksi</th>', false);
    }

    public function test_cari_tidak_ada_menampilkan_pesan_buku_tidak_ditemukan(): void
    {
        $this->actingAs($this->admin)->get('/buku?cari=TidakAda')
            ->assertStatus(200)
            ->assertSee('colspan="4">Buku tidak ditemukan.</td>', false);

        $this->actingAs($this->pembaca)->get('/buku?cari=TidakAda')
            ->assertStatus(200)
            ->assertSee('colspan="3">Buku tidak ditemukan.</td>', false);
    }

    public function test_filter_kategori_pemrograman_dan_filter_kosong(): void
    {
        $pemrograman = Kategori::where('nama', 'Pemrograman')->firstOrFail();
        $basisData = Kategori::where('nama', 'Basis Data')->firstOrFail();

        $this->actingAs($this->pembaca)->get('/buku?kategori_id=' . $pemrograman->id)
            ->assertStatus(200)
            ->assertSee('BK001')
            ->assertSee('BK002');

        $this->actingAs($this->pembaca)->get('/buku?kategori_id=' . $basisData->id)
            ->assertStatus(200)
            ->assertSee('Buku tidak ditemukan.');

        // Nilai kosong (Semua)
        $this->actingAs($this->pembaca)->get('/buku?cari=&kategori_id=')
            ->assertStatus(200)
            ->assertSee('BK001')
            ->assertSee('BK002');
    }

    public function test_validasi_menolak_input_filter_tidak_valid_dan_escape_html(): void
    {
        // kategori_id tidak ada
        $this->actingAs($this->pembaca)->from('/buku')->get('/buku?kategori_id=999')
            ->assertRedirect('/buku')
            ->assertSessionHasErrors('kategori_id');

        // cari melebihi 100 karakter
        $panjang = str_repeat('a', 101);
        $this->actingAs($this->pembaca)->from('/buku')->get('/buku?cari=' . $panjang)
            ->assertRedirect('/buku')
            ->assertSessionHasErrors('cari');

        // karakter <b> aman ter-escape dan tidak menyebabkan SQL error
        $this->actingAs($this->pembaca)->get('/buku?cari=<b>')
            ->assertStatus(200)
            ->assertSee('value="&lt;b&gt;"', false)
            ->assertSee('Buku tidak ditemukan.');
    }

    public function test_pembaca_tetap_403_pada_create_dan_post(): void
    {
        $pemrograman = Kategori::where('nama', 'Pemrograman')->firstOrFail();

        $this->actingAs($this->pembaca)->get('/buku/create')->assertStatus(403);
        $this->actingAs($this->pembaca)->post('/buku', [
            'kode' => 'BK077',
            'judul' => 'Akses Ilegal',
            'kategori_id' => $pemrograman->id,
        ])->assertStatus(403);

        $this->assertDatabaseCount('bukus', 2);
    }
}
