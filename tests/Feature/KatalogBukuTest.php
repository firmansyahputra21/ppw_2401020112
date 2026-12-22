<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogBukuTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pembaca;
    private Kategori $pemrograman;
    private Kategori $jaringan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::forceCreate([
            'name' => 'Mahasiswa Praktikum',
            'email' => 'admin@example.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);
        $this->pembaca = User::forceCreate([
            'name' => 'Pembaca Uji',
            'email' => 'pembaca@example.test',
            'password' => bcrypt('password'),
            'role' => 'pembaca',
        ]);

        $this->pemrograman = Kategori::forceCreate(['nama' => 'Pemrograman']);
        $this->jaringan = Kategori::forceCreate(['nama' => 'Jaringan']);

        Buku::forceCreate(['kode' => 'BK001', 'judul' => 'Dasar PHP', 'kategori_id' => $this->pemrograman->id]);
        Buku::forceCreate(['kode' => 'BK002', 'judul' => 'Belajar Laravel', 'kategori_id' => $this->pemrograman->id]);
        Buku::forceCreate(['kode' => 'BK003', 'judul' => 'Jaringan Komputer', 'kategori_id' => $this->jaringan->id]);
    }

    public function test_admin_cari_laravel_hanya_bk002_dan_ada_aksi(): void
    {
        $this->actingAs($this->admin)->get('/buku?cari=Laravel')
            ->assertOk()
            ->assertSee('BK002')
            ->assertDontSee('BK001')
            ->assertDontSee('BK003')
            ->assertSee('Ubah')
            ->assertSee('Hapus')
            ->assertSee('Tambah Buku');
    }

    public function test_pembaca_cari_laravel_bk002_tanpa_aksi(): void
    {
        $this->actingAs($this->pembaca)->get('/buku?cari=Laravel')
            ->assertOk()
            ->assertSee('BK002')
            ->assertDontSee('Ubah')
            ->assertDontSee('Hapus')
            ->assertDontSee('Tambah Buku');
    }

    public function test_cari_tidak_ada_menampilkan_pesan_kosong(): void
    {
        $this->actingAs($this->pembaca)->get('/buku?cari=TidakAda')
            ->assertOk()
            ->assertSee('Buku tidak ditemukan.');
    }

    public function test_filter_kategori_pemrograman(): void
    {
        $this->actingAs($this->pembaca)->get('/buku?kategori_id='.$this->pemrograman->id)
            ->assertOk()
            ->assertSee('BK001')
            ->assertSee('BK002')
            ->assertDontSee('BK003');
    }

    public function test_kombinasi_cari_dan_kategori(): void
    {
        $this->actingAs($this->pembaca)
            ->get('/buku?cari=Laravel&kategori_id='.$this->jaringan->id)
            ->assertOk()
            ->assertSee('Buku tidak ditemukan.');
    }

    public function test_kategori_id_tidak_ada_ditolak_validasi(): void
    {
        $this->actingAs($this->pembaca)->get('/buku?kategori_id=9999')
            ->assertSessionHasErrors('kategori_id');
    }

    public function test_cari_lebih_dari_100_karakter_ditolak(): void
    {
        $this->actingAs($this->pembaca)->get('/buku?cari='.str_repeat('a', 101))
            ->assertSessionHasErrors('cari');
    }

    public function test_input_html_di_cari_di_escape(): void
    {
        $this->actingAs($this->pembaca)->get('/buku?cari='.urlencode('<b>x</b>'))
            ->assertOk()
            ->assertDontSee('<b>x</b>', false)
            ->assertSee('&lt;b&gt;x&lt;/b&gt;', false);
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get('/buku')->assertRedirect('/login');
    }

    public function test_pembaca_tidak_bisa_create_dan_post(): void
    {
        $this->actingAs($this->pembaca)->get('/buku/create')->assertForbidden();

        $this->actingAs($this->pembaca)->post('/buku', [
            'kode' => 'BK999',
            'judul' => 'Tidak Boleh',
            'kategori_id' => $this->pemrograman->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('bukus', ['kode' => 'BK999']);
    }

    public function test_pembaca_tidak_bisa_hapus(): void
    {
        $buku = Buku::where('kode', 'BK002')->first();

        $this->actingAs($this->pembaca)->delete('/buku/'.$buku->getRouteKey())->assertForbidden();

        $this->assertDatabaseHas('bukus', ['kode' => 'BK002']);
    }

    public function test_admin_tambah_buku_valid(): void
    {
        $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK010',
            'judul' => 'Buku Baru',
            'kategori_id' => $this->jaringan->id,
        ])->assertRedirect(route('buku.index'));

        $this->assertDatabaseHas('bukus', ['kode' => 'BK010', 'judul' => 'Buku Baru']);
    }

    public function test_admin_tambah_kode_duplikat_ditolak(): void
    {
        $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK001',
            'judul' => 'Duplikat',
            'kategori_id' => $this->jaringan->id,
        ])->assertSessionHasErrors('kode');

        $this->assertDatabaseMissing('bukus', ['judul' => 'Duplikat']);
    }

    public function test_admin_tambah_kategori_tidak_ada_ditolak(): void
    {
        $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK011',
            'judul' => 'Kategori Palsu',
            'kategori_id' => 9999,
        ])->assertSessionHasErrors('kategori_id');
    }

    public function test_admin_hapus_buku(): void
    {
        $buku = Buku::where('kode', 'BK003')->first();

        $this->actingAs($this->admin)->delete('/buku/'.$buku->getRouteKey())
            ->assertRedirect(route('buku.index'));

        $this->assertDatabaseMissing('bukus', ['kode' => 'BK003']);
    }
}