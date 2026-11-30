<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use App\Models\Suara;
use App\Models\User;
use App\Repositories\KandidatRepository;
use App\Repositories\PengaturanRepository;

class PilihController extends Controller
{
    protected $kandidatRepo;
    protected $pengaturanRepo;

    public function __construct(KandidatRepository $kandidatRepo, PengaturanRepository $pengaturanRepo)
    {
        $this->kandidatRepo   = $kandidatRepo;
        $this->pengaturanRepo = $pengaturanRepo;
    }

    public function index(Request $request)
    {
        $user     = $request->user();
        $hasVoted = (bool) $user->sudah_memilih;

        $candidates = $this->kandidatRepo->aktif();
        $election   = $this->pengaturanRepo->semua();
        $isAdmin    = (bool) $user->isAdmin();

        return view('pilih.index', compact('candidates', 'election', 'hasVoted', 'isAdmin'));
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return back()->withErrors(['vote' => 'Akun admin tidak dapat memberikan suara. Halaman ini hanya untuk pratinjau.']);
        }

        $election = $this->pengaturanRepo->semua();
        if (($election['status_pemilihan'] ?? '') !== 'berlangsung') {
            return back()->withErrors(['vote' => 'Pemilihan belum dibuka atau sudah selesai.']);
        }

        $validated = $request->validate([
            'candidate_id' => 'required|integer',
        ]);
        $candidateId = $validated['candidate_id'];

        $candidates = $this->kandidatRepo->aktif();
        $candidate  = collect($candidates)->firstWhere('id', $candidateId);
        if (! $candidate) {
            return back()->withErrors(['vote' => 'Kandidat yang dipilih tidak valid.']);
        }

        try {
            DB::transaction(function () use ($user, $candidateId) {
                // Kunci baris user ini sampai transaction selesai — request lain
                // yang mencoba vote dari akun yang sama akan MENUNGGU di titik ini,
                // bukan ikut lolos cek di bawah secara bersamaan.
                $userTerkunci = User::where('id', $user->id)->lockForUpdate()->first();

                if ($userTerkunci->sudah_memilih) {
                    throw new \RuntimeException('ALREADY_VOTED');
                }

                // Tabel suara SENGAJA tidak menyimpan user_id (anonimitas suara).
                Suara::create(['kandidat_id' => $candidateId]);

                $userTerkunci->sudah_memilih = true;
                $userTerkunci->save();
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'ALREADY_VOTED') {
                return back()->withErrors(['vote' => 'Anda sudah memilih sebelumnya.']);
            }
            throw $e;
        }

        Session::flash('pilihan', $candidate);

        return redirect()->route('pilih.index')->with('status', 'suara_terkirim');
    }
}
