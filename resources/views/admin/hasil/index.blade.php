@php
    $stat = $laporan['statistik'];
    $persen = fn(float $n): string => rtrim(rtrim(number_format($n, 1, ',', ''), '0'), ',');
@endphp

<x-layouts.admin title="Hasil Pemungutan Suara" heading="Hasil Pemungutan Suara">
    <div class="space-y-5" x-data="{
        showPratinjau: false,
        siap: false,
        urlPratinjau: @js(route('admin.hasil.pratinjau')),
        urlEkspor: @js(route('admin.hasil.ekspor-pdf')),
        bukaPratinjau() {
            this.siap = false;
            this.showPratinjau = true;
            this.$nextTick(() => { this.$refs.bingkai.src = this.urlPratinjau + '?t=' + Date.now(); });
        },
        tutupPratinjau() {
            this.showPratinjau = false;
            this.siap = false;
            this.$refs.bingkai.src = 'about:blank';
        }
    }" @keydown.escape.window="tutupPratinjau()">
        {{-- Flash Messages --}}
        @if (session('status'))
            <div
                class="flex items-center justify-between rounded-xl border border-[#DCECB8] bg-[#F1F9DF] px-4 py-3 text-xs font-medium text-[#071A3E]">
                <span>{{ session('status') }}</span>
                <button type="button" onclick="this.parentElement.remove()"
                    class="text-slate-500 hover:text-slate-800">&times;</button>
            </div>
        @endif

        @if (session('error'))
            <div
                class="flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700">
                <span>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()"
                    class="text-rose-500 hover:text-rose-800">&times;</button>
            </div>
        @endif

        {{-- 1. Hero Banner --}}
        <section
            class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#071A42] via-[#0B358C] to-[#0E46B8] px-6 py-6 text-white shadow-sm sm:px-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-1/2 opacity-20"
                style="background-image: linear-gradient(to right, rgba(255,255,255,0.22) 1px, transparent 1px), linear-gradient(to bottom, rgba(255,255,255,0.22) 1px, transparent 1px); background-size: 28px 28px;">
            </div>

            <div class="relative">
                <h2 class="text-2xl font-bold tracking-tight text-white">Hasil Pemungutan Suara</h2>
                <p class="mt-1.5 text-[13px] text-blue-100/90">
                    Pantau dan kelola hasil perolehan suara kandidat.
                </p>
            </div>
        </section>

        {{-- 2. Stat Cards --}}
        <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <p class="text-[13px] font-medium text-slate-600">Pemilih Berhak</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B42C1]">{{ $stat['pemilih_berhak'] }}</p>
                <p class="mt-3 text-xs text-slate-500">Anggota terdaftar</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <p class="text-[13px] font-medium text-slate-600">Suara Masuk</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B42C1]">{{ $stat['suara_masuk'] }}</p>
                <p class="mt-3 text-xs text-slate-500">Seluruh suara valid</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <p class="text-[13px] font-medium text-slate-600">Partisipasi</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B42C1]">{{ $persen($stat['partisipasi']) }}%
                </p>
                <p class="mt-3 text-xs text-slate-500">{{ $stat['belum_memilih'] }} anggota belum memilih</p>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            {{-- 3. Perolehan Suara Kandidat --}}
            <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs lg:col-span-2">
                <h3 class="text-base font-bold text-slate-900">Perolehan suara kandidat</h3>
                <p class="mt-3 text-[11px] text-slate-500">
                    Berdasarkan {{ $laporan['total_suara_valid'] }} suara valid &bull; {{ $laporan['status_label'] }}
                </p>

                <div class="mt-6 space-y-6">
                    @forelse ($laporan['kandidat'] as $k)
                        <div>
                            <div class="flex items-center gap-4">
                                <div class="h-14 w-24 shrink-0 overflow-hidden rounded-md bg-slate-100">
                                    @if (!empty($k['foto_url']))
                                        <img src="{{ $k['foto_url'] }}" alt="Foto {{ $k['nama'] }}"
                                            class="h-full w-full object-cover">
                                    @else
                                        <div
                                            class="flex h-full w-full items-center justify-center bg-gradient-to-br from-blue-50 to-blue-100 text-sm font-bold text-blue-400">
                                            {{ $k['nomor_label'] }}
                                        </div>
                                    @endif
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-[#0B42C1]">Kandidat {{ $k['nomor_label'] }}</p>
                                    <p class="mt-0.5 text-[10px] text-slate-500">Calon Ketua</p>
                                </div>
                            </div>

                            <p class="mt-3 text-[11px] font-semibold text-slate-800">{{ $k['nomor_label'] }}&nbsp;
                                {{ $k['nama'] }}</p>

                            <div class="mt-1.5 flex items-center gap-3">
                                <div class="h-5 flex-1 overflow-hidden rounded-sm bg-slate-100">
                                    <div class="h-full rounded-sm"
                                        style="width: {{ min(100, max(0, $k['persentase'])) }}%; background-color: {{ $k['warna'] }};">
                                    </div>
                                </div>
                                <p class="w-28 shrink-0 text-[11px] font-semibold text-slate-700">
                                    {{ $k['jumlah_suara'] }} suara / {{ $persen($k['persentase']) }}%
                                </p>
                            </div>
                        </div>
                    @empty
                        <div
                            class="rounded-xl border border-dashed border-slate-300 px-6 py-10 text-center text-xs text-slate-400">
                            Belum ada kandidat yang dipublikasikan.
                        </div>
                    @endforelse
                </div>

                @if ($laporan['kandidat'] !== [])
                    <div class="mt-4 flex justify-between text-[10px] text-slate-400">
                        <span>0%</span><span>25%</span><span>50%</span><span>75%</span><span>100%</span>
                    </div>

                    <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4 text-xs">
                        <span class="font-semibold text-slate-700">Total suara valid</span>
                        <span class="font-bold text-slate-900">{{ $laporan['total_suara_valid'] }} suara</span>
                    </div>
                @endif
            </section>

            <div class="space-y-5 self-start">
                {{-- 4. Peringkat Sementara --}}
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs">
                    <h3 class="text-base font-bold text-slate-900">Peringkat sementara</h3>

                    <div class="mt-4 space-y-5">
                        @forelse ($laporan['peringkat'] as $k)
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-bold text-slate-900">
                                        {{ str_pad((string) $k['peringkat'], 2, '0', STR_PAD_LEFT) }}&nbsp;
                                        {{ $k['nama'] }}
                                    </p>
                                    <p class="mt-2 text-sm font-bold text-[#0B42C1]">{{ $k['jumlah_suara'] }} suara</p>
                                </div>
                                <span
                                    class="mt-1 rounded-md bg-[#E4F5BE] px-2.5 py-1 text-[10px] font-semibold text-[#3F6212]">
                                    {{ $persen($k['persentase']) }}%
                                </span>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Belum ada data.</p>
                        @endforelse
                    </div>

                    <p class="mt-5 text-[10px] text-slate-400">Urutan ini bukan penetapan pemenang.</p>
                </section>

                {{-- 5. Ekspor Laporan --}}
                <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs">
                    <h3 class="text-base font-bold text-slate-900">Ekspor laporan</h3>
                    <p class="mt-3 text-[11px] leading-relaxed text-slate-500">
                        Unduh laporan grafik hasil pemungutan suara dalam format PDF. Periksa pratinjau terlebih dahulu
                        sebelum mengekspor.
                    </p>

                    <button type="button" @click="bukaPratinjau()"
                        class="mt-4 w-full rounded-lg bg-[#0B4CE0] px-4 py-3 text-xs font-semibold text-white transition hover:bg-[#083CB5]">
                        Pratinjau laporan
                    </button>

                    <p class="mt-4 text-[10px] leading-relaxed text-slate-400">
                        Laporan berisi ringkasan partisipasi dan perolehan suara kandidat, tanpa menghubungkan identitas
                        pemilih dengan pilihan kandidat.
                    </p>
                </section>
            </div>
        </div>

        <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">
            Data demo &bull; Identitas dan foto kandidat adalah ilustrasi fiktif.
        </p>

        {{-- Dialog: Pratinjau Laporan --}}
        <div x-show="showPratinjau" x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" style="display: none;">
            <div class="flex max-h-[94vh] w-full max-w-3xl flex-col rounded-3xl bg-white p-5 shadow-xl">
                <div
                    class="flex items-center justify-between rounded-xl bg-gradient-to-r from-[#071A42] to-[#0E46B8] px-4 py-2.5 text-[11px] font-semibold text-white">
                    <span>CSSMoRA / ADMIN &bull; Pratinjau laporan</span>
                    <button type="button" @click="tutupPratinjau()" class="hover:text-blue-200">Tutup &times;</button>
                </div>

                <p class="mt-3 text-[11px] text-slate-500">
                    Periksa isi laporan di bawah. Tombol Ekspor PDF aktif setelah pratinjau selesai dimuat.
                </p>

                <iframe x-ref="bingkai" src="about:blank" title="Pratinjau laporan hasil pemungutan suara"
                    @load="if ($refs.bingkai.src.startsWith(urlPratinjau)) { siap = true }"
                    class="mt-3 h-[62vh] w-full rounded-xl border border-slate-200 bg-slate-100"></iframe>

                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" @click="tutupPratinjau()"
                        class="rounded-xl border border-slate-200 bg-white px-6 py-2.5 text-xs font-semibold text-[#0B42C1] hover:bg-slate-50">
                        Batal
                    </button>
                    <a :href="siap ? urlEkspor : '#'" :aria-disabled="!siap"
                        :class="siap ? 'hover:bg-[#083CB5]' : 'pointer-events-none cursor-not-allowed opacity-50'"
                        class="rounded-xl bg-[#0B4CE0] px-6 py-2.5 text-xs font-semibold text-white">
                        Ekspor PDF
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
