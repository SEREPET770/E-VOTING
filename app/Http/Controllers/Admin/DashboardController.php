<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\HasilSuaraRepository;
use App\Repositories\KandidatRepository;
use App\Repositories\PemilihRepository;
use App\Repositories\PengaturanRepository;
use App\Repositories\PengumumanRepository;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly PemilihRepository $pemilihRepository,
        private readonly KandidatRepository $kandidatRepository,
        private readonly PengaturanRepository $pengaturanRepository,
        private readonly PengumumanRepository $pengumumanRepository,
        private readonly HasilSuaraRepository $hasilSuaraRepository,
    ) {
    }

    public function __invoke(): View
    {
        $statistik = $this->pemilihRepository->statistikPartisipasi();
        $kandidatAktif = $this->kandidatRepository->aktif();
        $pengaturan = $this->pengaturanRepository->semua();
        $statusPemilihan = $this->pengaturanRepository->statusPemilihan();

        $pengumumanAktif = $this->pengumumanRepository->aktif();
        $pengumumanTerbaru = $pengumumanAktif[0] ?? ($this->pengumumanRepository->semua()[0] ?? null);

        $semuaPemilih = $this->pemilihRepository->semua();
        $aktivitasSuara = $this->hitungAktivitasSuara($semuaPemilih);

        $totalPemilih = (int) ($statistik['total_pemilih'] ?? 0);
        $sudahMemilih = (int) ($statistik['sudah_memilih'] ?? 0);
        $belumMemilih = (int) ($statistik['belum_memilih'] ?? 0);
        $persentasePartisipasi = (float) ($statistik['persentase'] ?? 0);
        $persentaseBelum = $totalPemilih > 0 ? round(100 - $persentasePartisipasi, 1) : 0.0;

        return view('admin.dashboard', [
            'statistik' => [
                'total_pemilih' => $totalPemilih,
                'sudah_memilih' => $sudahMemilih,
                'belum_memilih' => $belumMemilih,
                'persentase_sudah' => $persentasePartisipasi,
                'persentase_belum' => $persentaseBelum,
                'total_kandidat' => count($kandidatAktif),
                'total_suara_masuk' => max($sudahMemilih, $this->hasilSuaraRepository->totalSuaraMasuk()),
            ],
            'pengaturan' => $pengaturan,
            'statusPemilihan' => $statusPemilihan,
            'pengumumanTerbaru' => $pengumumanTerbaru,
            'aktivitasSuara' => $aktivitasSuara,
            'tanggalHariIni' => Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y'),
            'diperbaruiPada' => Carbon::now('Asia/Jakarta')->format('H.i'),
        ]);
    }

    /**
     * Susun distribusi waktu suara masuk per slot jam untuk grafik aktivitas.
     *
     * @param  array<int, array<string, mixed>>  $semuaPemilih
     * @return array<int, array{label: string, jumlah: int}>
     */
    private function hitungAktivitasSuara(array $semuaPemilih): array
    {
        $slots = [
            '08.00' => 0,
            '09.00' => 0,
            '10.00' => 0,
            '11.00' => 0,
            '12.00' => 0,
            '13.00' => 0,
            '14.00' => 0,
            '15.00' => 0,
            '16.00' => 0,
        ];

        foreach ($semuaPemilih as $pemilih) {
            if (! ($pemilih['sudah_memilih'] ?? false) || empty($pemilih['waktu_memilih'])) {
                continue;
            }

            try {
                $jam = (int) Carbon::parse((string) $pemilih['waktu_memilih'])
                    ->setTimezone('Asia/Jakarta')
                    ->format('H');
            } catch (\Throwable) {
                continue;
            }

            $jamTerkunci = max(8, min(16, $jam));
            $kunci = sprintf('%02d.00', $jamTerkunci);
            if (array_key_exists($kunci, $slots)) {
                $slots[$kunci]++;
            }
        }

        $hasil = [];
        foreach ($slots as $label => $jumlah) {
            $hasil[] = [
                'label' => $label,
                'jumlah' => $jumlah,
            ];
        }

        return $hasil;
    }
}
