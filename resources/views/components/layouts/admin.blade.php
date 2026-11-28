@props([
    'title' => 'Dashboard',
    'heading' => 'Dashboard',
])

@php
    $user = auth()->user();
    $userName = $user?->name ?? 'Ahmad Fauzan';
    $userRole = $user?->isAdmin() ? 'Administrator' : 'Panitia';
    $initials = collect(explode(' ', trim($userName)))
        ->filter()
        ->take(2)
        ->map(fn(string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $navItems = [
        [
            'label' => 'Dashboard',
            'route' => 'admin.dashboard',
            'active' => request()->routeIs('admin.dashboard'),
            'icon' => 'dashboard',
        ],
        [
            'label' => 'Manajemen Pemilih',
            'route' => 'admin.pemilih.index',
            'active' => request()->routeIs('admin.pemilih.*'),
            'icon' => 'voters',
        ],
        [
            'label' => 'Manajemen Kandidat',
            'route' => 'admin.kandidat.index',
            'active' => request()->routeIs('admin.kandidat.*'),
            'icon' => 'candidates',
        ],
        [
            'label' => 'Pengaturan Pemilihan',
            'route' => 'admin.pengaturan.index',
            'active' => request()->routeIs('admin.pengaturan.*'),
            'icon' => 'settings',
        ],
        [
            'label' => 'Hasil Pemungutan Suara',
            'route' => 'admin.hasil.index',
            'active' => request()->routeIs('admin.hasil.*'),
            'icon' => 'results',
        ],
        [
            'label' => 'Pengumuman',
            'route' => 'admin.pengumuman.index',
            'active' => request()->routeIs('admin.pengumuman.*'),
            'icon' => 'announcements',
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">

    <title>{{ $title }} — {{ config('app.name', 'CSSMoRA E-Voting') }}</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F4F7FB] text-slate-900 antialiased font-sans" x-data="{ sidebarOpen: false }">
    <div class="flex min-h-screen">
        {{-- Mobile Sidebar Backdrop --}}
        <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs lg:hidden" style="display: none;"></div>

        {{-- Left Sidebar (Fixed across all admin pages) --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex h-screen w-[256px] shrink-0 flex-col bg-gradient-to-b from-[#092050] via-[#07183D] to-[#04102B] text-white transition-transform duration-200 ease-out">
            {{-- Brand Header --}}
            <div class="px-5 pt-6 pb-4">
                <div class="flex items-center justify-between">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                        <div
                            class="hidden">
                            <svg class="h-5 w-5 text-[#9FE800]" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                            </svg>
                        </div>
                        <img src="{{ asset('logo.png') }}" alt="Logo CSSMoRA"
                            class="h-7 w-auto max-w-[190px] object-contain object-left">
                    </a>

                    <button type="button" @click="sidebarOpen = false"
                        class="rounded-lg p-1.5 text-slate-300 hover:bg-white/10 hover:text-white lg:hidden"
                        aria-label="Tutup menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <p class="mt-5 text-[11px] font-medium text-slate-400">Administration Panel</p>
            </div>

            <div class="mx-5 border-t border-white/10"></div>

            {{-- Navigation --}}
            <nav class="flex-1 overflow-y-auto px-4 py-4">
                <p class="px-2 pb-2.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400/80">
                    Workspace
                </p>

                <ul class="space-y-1.5">
                    @foreach ($navItems as $item)
                        @php
                            $href = \Illuminate\Support\Facades\Route::has($item['route'])
                                ? route($item['route'])
                                : '#';
                        @endphp
                        <li>
                            <a href="{{ $href }}" @class([
                                'group flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-[13px] transition-all duration-150',
                                'bg-[#A3E635] font-semibold text-[#071A3E] shadow-sm' => $item['active'],
                                'font-medium text-slate-300 hover:bg-white/10 hover:text-white' => !$item[
                                    'active'
                                ],
                            ])>
                                @switch($item['icon'])
                                    @case('dashboard')
                                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                                        </svg>
                                    @break

                                    @case('voters')
                                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                        </svg>
                                    @break

                                    @case('candidates')
                                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.168-.789 3.376 3.376 0 016.338 0z" />
                                        </svg>
                                    @break

                                    @case('settings')
                                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                                        </svg>
                                    @break

                                    @case('results')
                                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                                        </svg>
                                    @break

                                    @case('announcements')
                                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 01-1.44-4.282m3.102.069a18.03 18.03 0 01-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 018.855 2.668.75.75 0 001.132-.648V6.117a.75.75 0 00-1.132-.648 23.848 23.848 0 01-8.855 2.668" />
                                        </svg>
                                    @break
                                @endswitch
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                {{-- Sidebar Integrity Card --}}
                <div class="mt-8 rounded-xl border border-white/10 bg-white/[0.04] p-4">
                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#9FE800]/15 text-[#9FE800]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                    </div>
                    <p class="mt-3 text-xs font-semibold text-white">Satu anggota. Satu suara.</p>
                    <p class="mt-1 text-[11px] leading-relaxed text-slate-400">Aman, rahasia, dan transparan.</p>
                </div>
            </nav>

            {{-- Bottom Logout --}}
            <div class="border-t border-white/10 p-4">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-[13px] font-medium text-slate-300 transition hover:bg-white/10 hover:text-white">
                        <span
                            class="flex h-7 w-7 items-center justify-center rounded-full border border-white/15 bg-white/5">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                            </svg>
                        </span>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Column --}}
        <div class="flex min-w-0 flex-1 flex-col lg:pl-[256px]">
            {{-- Topbar --}}
            <header
                class="sticky top-0 z-30 flex h-[68px] items-center justify-between gap-4 border-b border-slate-200/80 bg-white px-4 sm:px-8">
                <div class="flex shrink-0 items-center gap-3">
                    <button type="button" @click="sidebarOpen = true"
                        class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <h1 class="text-xl font-medium tracking-tight text-slate-700">{{ $heading }}</h1>
                </div>

                {{-- Right: Optional Search + User Menu --}}
                <div class="flex min-w-0 flex-1 items-center justify-end gap-3 sm:gap-5">
                    @isset($topbarSearch)
                        <div class="hidden min-w-0 flex-1 sm:block">
                            {{ $topbarSearch }}
                        </div>
                    @endisset

                    <div class="relative shrink-0" x-data="{ open: false }">
                        <button type="button" @click="open = !open" @click.outside="open = false"
                            class="flex items-center gap-3 rounded-xl px-2 py-1.5 text-left transition hover:bg-slate-50">
                            <div
                                class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-[#0A47D6] to-[#071A42] text-xs font-bold text-white shadow-xs">
                                {{ $initials ?: 'AF' }}
                            </div>
                            <div class="hidden sm:block">
                                <p class="text-[13px] font-semibold leading-tight text-slate-800">{{ $userName }}
                                </p>
                                <p class="text-[11px] leading-tight text-slate-500">{{ $userRole }}</p>
                            </div>
                            <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div x-show="open" x-transition
                            class="absolute right-0 mt-2 w-48 rounded-xl border border-slate-200 bg-white py-1.5 shadow-lg"
                            style="display: none;">
                            <a href="{{ route('home') }}"
                                class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                Lihat Portal Pemilih
                            </a>
                            <a href="{{ route('profile.edit') }}"
                                class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                Profil Akun
                            </a>
                            <div class="my-1 border-t border-slate-100"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit"
                                    class="block w-full px-4 py-2 text-left text-xs font-medium text-rose-600 hover:bg-rose-50">
                                    Logout
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            {{-- Page Body --}}
            <main class="flex-1 px-4 py-6 sm:px-8">
                {{ $slot }}
            </main>

            {{-- Footer --}}
            <footer class="px-4 pb-6 pt-2 text-[11px] text-slate-400 sm:px-8">
                &copy; {{ date('Y') }} CSSMoRA &middot; Sistem Pemilihan Elektronik &middot; Privasi suara
                terlindungi
            </footer>
        </div>
    </div>
</body>

</html>
