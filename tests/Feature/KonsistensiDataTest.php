<?php

namespace Tests\Feature;

use App\Models\User;
use App\Repositories\HasilSuaraRepository;
use App\Repositories\PemilihRepository;
use Tests\TestCase;

class KonsistensiDataTest extends TestCase
{
  protected function setUp(): void
  {
    parent::setUp();

    $this->withoutVite();
  }

  private function admin(): User
  {
    return User::factory()->make(['id' => 1, 'name' => 'Ahmad Fauzan', 'role' => 'admin']);
  }

  public function test_data_bawaan_partisipasi_sama_dengan_suara_masuk(): void
  {
    $partisipasi = app(PemilihRepository::class)->statistikPartisipasi();

    $this->assertSame(
      $partisipasi['sudah_memilih'],
      app(HasilSuaraRepository::class)->totalSuaraMasuk(),
      'Jumlah pemilih yang sudah memilih harus sama dengan total suara masuk.'
    );
  }

  public function test_memilih_lewat_halaman_pilih_mencatat_partisipasi_dan_suara(): void
  {
    $hasil = app(HasilSuaraRepository::class);
    $pemilih = app(PemilihRepository::class);

    $suaraAwal = $hasil->totalSuaraMasuk();
    $sudahAwal = $pemilih->statistikPartisipasi()['sudah_memilih'];

    $this->post('/pilih', ['candidate_id' => 1])->assertRedirect('/pilih');

    $this->assertSame($suaraAwal + 1, $hasil->totalSuaraMasuk());
    $this->assertSame($sudahAwal + 1, $pemilih->statistikPartisipasi()['sudah_memilih']);

    // Percobaan kedua oleh pemilih yang sama ditolak dan tidak menambah suara.
    $this->post('/pilih', ['candidate_id' => 2])->assertSessionHasErrors('vote');
    $this->assertSame($suaraAwal + 1, $hasil->totalSuaraMasuk());
  }

  public function test_pemilih_yang_sudah_memilih_tidak_dapat_dihapus(): void
  {
    // Pemilih id 2 pada data bawaan berstatus sudah memilih.
    $this->actingAs($this->admin())->delete('/admin/pemilih/2')->assertSessionHas('error');

    $this->assertNotNull(app(PemilihRepository::class)->cariById(2));
  }

  public function test_edit_pemilih_nonaktif_tidak_mengaktifkannya_kembali(): void
  {
    // Pemilih id 5 pada data bawaan berstatus nonaktif.
    $this->actingAs($this->admin())->put('/admin/pemilih/5', [
      'nim' => '202501005',
      'nia_pbsb' => '2025000105',
      'nama' => 'Hana Pertiwi',
      'email' => 'hana.pertiwi@cssmora.test',
      'angkatan' => '2025',
      'asal_instansi' => 'Universitas Mataram',
    ])->assertSessionHas('status');

    $this->assertFalse((bool) app(PemilihRepository::class)->cariById(5)['status_aktif']);
  }
}
