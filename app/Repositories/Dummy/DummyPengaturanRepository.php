<?php

namespace App\Repositories\Dummy;

use App\Repositories\Dummy\Concerns\UsesDummyStore;
use App\Repositories\PengaturanRepository;
use Carbon\Carbon;

class DummyPengaturanRepository implements PengaturanRepository
{
    use UsesDummyStore;

    public function semua(): array
    {
        // Gabungkan dengan nilai bawaan agar kunci baru tetap tersedia
        // pada store lama, lalu tampilkan status efektif (memperhitungkan tenggat).
        $semua = array_merge($this->defaultData(), $this->loadStore());
        $semua['status_pemilihan'] = $this->hitungStatusEfektif($semua);

        return $semua;
    }

    public function ambil(string $kunci, mixed $default = null): mixed
    {
        return $this->semua()[$kunci] ?? $default;
    }

    public function perbaruiBanyak(array $data): array
    {
        $terkini = array_merge($this->defaultData(), $this->loadStore(), $data);
        $this->saveStore($terkini);

        return $this->semua();
    }

    public function statusPemilihan(): string
    {
        return $this->hitungStatusEfektif(
            array_merge($this->defaultData(), $this->loadStore())
        );
    }

    public function apakahPemilihanDibuka(): bool
    {
        return $this->statusPemilihan() === 'berlangsung';
    }

    /**
     * Status tersimpan 'berlangsung' otomatis dianggap 'selesai' jika sudah
     * melewati waktu selesai, sehingga suara tidak diterima setelah tenggat.
     * Pemilihan tidak pernah dimulai otomatis: harus lewat kontrol admin.
     *
     * @param  array<string, mixed>  $data
     */
    private function hitungStatusEfektif(array $data): string
    {
        $status = (string) ($data['status_pemilihan'] ?? 'belum_dimulai');

        if ($status === 'berlangsung' && ! empty($data['waktu_selesai'])) {
            $selesai = Carbon::parse((string) $data['waktu_selesai'], 'Asia/Jakarta');

            if (Carbon::now('Asia/Jakarta')->gt($selesai)) {
                return 'selesai';
            }
        }

        return $status;
    }

    protected function storeKey(): string
    {
        return 'cssmora_dummy_pengaturan_v1';
    }

    protected function defaultData(): array
    {
        return [
            'nama_pemilihan' => 'Pemilihan Ketua Umum CSSMoRA Periode 2026/2027',
            'nama_organisasi' => 'CSSMoRA',
            'deskripsi_hero' => 'Mari berpartisipasi dalam menentukan pemimpin terbaik untuk masa depan CSSMoRA yang lebih baik.',
            'teks_tombol' => 'Mulai Memilih',
            'judul_kandidat' => 'Daftar Kandidat',
            'deskripsi_kandidat' => 'Kenali visi dan misi para kandidat sebelum memberikan suara Anda.',
            'judul_pengumuman' => 'Pengumuman Terbaru',
            'judul_cta' => 'Suara Anda, Masa Depan CSSMoRA',
            'deskripsi_cta' => 'Bersama kita wujudkan organisasi yang lebih baik dan berdampak.',
            'tagline_footer' => 'Loyalitas Tanpa Batas',
            'footer_nama_situs' => 'CSSMoRA E-VOTING',
            'footer_hak_cipta' => 'Copyright © 2026 CSSMoRA Nasional, All rights reserved.',
            'footer_tautan_nama_1' => 'Tentang CSSMoRA',
            'footer_tautan_nama_2' => 'Bantuan',
            'footer_tautan_nama_3' => 'Kontak',
            'tampilkan_banner' => true,
            'link_tentang' => '',
            'link_bantuan' => '',
            'link_kontak' => '',
            'link_youtube' => '',
            'link_instagram' => '',
            'email_kontak' => '',
            'periode_pemilihan' => '2026–2027',
            'deskripsi_pemilihan' => 'Pemilihan kepengurusan CSSMoRA secara langsung, bebas, dan rahasia.',
            'status_pemilihan' => 'berlangsung',
            // Jendela bawaan relatif terhadap hari ini agar data demo selalu aktif.
            'waktu_mulai' => Carbon::now('Asia/Jakarta')->subDay()->setTime(8, 0)->format('Y-m-d H:i:s'),
            'waktu_selesai' => Carbon::now('Asia/Jakarta')->addDay()->setTime(17, 0)->format('Y-m-d H:i:s'),
            'hasil_terverifikasi' => false,
            'diperbarui_oleh' => null,
            'diperbarui_pada' => null,
            'riwayat_kontrol' => [],
            'tampilkan_hasil_sementara' => false,
            'catatan_panitia' => 'Gunakan hak pilih Anda secara jujur, langsung, bebas, dan rahasia.',
        ];
    }
}
