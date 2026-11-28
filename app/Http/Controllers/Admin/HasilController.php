<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LaporanHasilService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HasilController extends Controller
{
    public const SESI_PRATINJAU = 'admin.hasil.pratinjau.versi';

    public function __construct(
        private readonly LaporanHasilService $laporanHasilService,
    ) {
    }

    public function index(): View
    {
        return view('admin.hasil.index', [
            'laporan' => $this->laporanHasilService->susun(),
        ]);
    }

    public function pratinjau(Request $request): View
    {
        $laporan = $this->laporanHasilService->susun();
        $request->session()->put(self::SESI_PRATINJAU, $laporan['versi']);

        return view('admin.hasil.pratinjau', [
            'laporan' => $laporan,
        ]);
    }

    public function eksporPdf(Request $request): Response
    {
        $versiPratinjau = $request->session()->get(self::SESI_PRATINJAU);

        if (! is_string($versiPratinjau) || $versiPratinjau === '') {
            return redirect()
                ->route('admin.hasil.index')
                ->with('error', 'Pratinjau laporan terlebih dahulu sebelum mengekspor PDF.');
        }

        $laporan = $this->laporanHasilService->susun(sertakanFoto: true);

        if (! hash_equals((string) $laporan['versi'], $versiPratinjau)) {
            $request->session()->forget(self::SESI_PRATINJAU);

            return redirect()
                ->route('admin.hasil.index')
                ->with('error', 'Data hasil berubah. Silakan buat pratinjau baru sebelum mengekspor PDF.');
        }

        $html = view('admin.hasil.pdf', [
            'laporan' => $laporan,
        ])->render();
        $pdf = $this->laporanHasilService->buatPdf($html);

        return response($pdf, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="laporan-hasil-pemungutan-suara.pdf"',
        ]);
    }
}
