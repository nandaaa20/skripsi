<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ isset($title) ? $title . ' | ' : '' }}SIMPEG</title>
        
        <!-- Fonts - Preload untuk performa -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,600,700&display=swap" rel="stylesheet" />
        
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased bg-gray-50" style="font-family: 'Inter', system-ui, sans-serif;">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-3 focus:text-emerald-800">
            Lewati ke konten utama
        </a>
        <div x-data="{ menuOpen: false }"
             @keydown.escape="if (menuOpen && $refs.menuToggle.offsetWidth) { menuOpen = false; $refs.menuToggle.focus() }"
             class="min-h-screen">
            <div class="flex items-center justify-between border-b border-gray-200 bg-white px-4 py-2 lg:hidden">
                <span class="font-bold text-gray-900">SIMPEG</span>
                <button type="button" x-ref="menuToggle" @click="menuOpen = !menuOpen"
                        aria-controls="navigasi-utama" aria-expanded="false" :aria-expanded="menuOpen.toString()"
                        class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-gray-300 px-3 text-sm font-medium text-gray-800 hover:bg-gray-100">
                    <svg aria-hidden="true" class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    Menu
                </button>
            </div>
            @include('layouts.navigation')
            
            <div class="flex min-h-screen min-w-0 flex-col lg:ml-64">
                @if (isset($header))
                    <header class="bg-white border-b border-gray-200 sticky top-0 z-10">
                        <div class="max-w-7xl mx-auto px-4 py-4 sm:px-6">
                            {{ $header }}
                        </div>
                    </header>
                @endif
                
                <main id="konten-utama" tabindex="-1" class="min-w-0 flex-1 scroll-mt-24 p-4 sm:p-6">
                    @if(auth()->user()?->isReadOnlyEmployee())
                        <p class="mx-auto mb-4 max-w-7xl rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                            <strong>Akses baca saja.</strong> Anda dapat melihat profil dan riwayat. Pengajuan cuti dan perubahan akun tersedia untuk pegawai aktif.
                        </p>
                    @endif
                    {{ $slot }}
                </main>
                
                <footer class="bg-white border-t border-gray-200 py-4">
                    <div class="max-w-7xl mx-auto flex flex-wrap justify-between gap-x-4 gap-y-1 px-4 text-sm text-gray-600 sm:px-6">
                        <span><strong>SIMPEG</strong> - Sistem Informasi Manajemen Pegawai</span>
                        <span>© {{ date('Y') }}</span>
                    </div>
                </footer>
            </div>
        </div>
    </body>
</html>
