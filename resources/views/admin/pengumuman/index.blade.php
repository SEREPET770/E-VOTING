<x-layouts.admin title="Pengumuman" heading="Kelola Informasi">
    <div class="space-y-5">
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

            <div class="relative flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-white">Pengumuman</h2>
                    <p class="mt-1.5 text-[13px] text-blue-100/90">
                        Atur informasi tambahan di beranda dan konten footer situs.
                    </p>
                </div>

                <a href="{{ route('home') }}" target="_blank" rel="noopener"
                    class="rounded-lg bg-white px-5 py-2.5 text-xs font-semibold text-[#0B4CE0] shadow-sm transition hover:bg-blue-50">
                    Lihat beranda
                </a>
            </div>
        </section>

        {{-- 2. Tab --}}
        <nav class="flex flex-wrap gap-2" aria-label="Bagian informasi">
            @foreach ([['beranda', 'Informasi beranda'], ['footer', 'Footer']] as [$kunci, $label])
                <a href="{{ route('admin.pengumuman.index', ['tab' => $kunci]) }}"
                    @if ($tab === $kunci) aria-current="page" @endif @class([
                        'rounded-lg px-4 py-2.5 text-xs transition',
                        'bg-[#E9F7C8] font-semibold text-[#0B4CE0]' => $tab === $kunci,
                        'font-medium text-slate-700 hover:bg-white' => $tab !== $kunci,
                    ])>
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        @if ($tab === 'footer')
            @include('admin.pengumuman._footer')
        @else
            @include('admin.pengumuman._beranda')
        @endif
    </div>
</x-layouts.admin>
