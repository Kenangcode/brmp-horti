<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'HortiSync' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    {{ $head ?? '' }}
</head>
<body class="flex h-[100dvh] overflow-hidden antialiased font-sans" x-data="{ sidebarOpen: false, profileDropdown: false }">

    <!-- OVERLAY MOBILE -->
    <div x-show="sidebarOpen" x-cloak class="fixed inset-0 bg-gray-900/50 z-20 md:hidden" x-transition.opacity @click="sidebarOpen = false"></div>

    <!-- 1. SIDEBAR -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="w-72 max-w-[85vw] bg-brandGreen fixed inset-y-0 left-0 -translate-x-full md:relative md:translate-x-0 flex flex-col flex-shrink-0 z-30 shadow-xl transition-transform duration-300 ease-in-out">
        <!-- Logo -->
        <div class="h-16 flex items-center justify-between md:justify-start px-4 border-b border-white/20 gap-3">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo-brmp.png') }}" alt="Logo HortiSync" class="w-9 h-9 object-contain bg-white rounded-lg p-1 shadow-sm" onerror="this.src='https://via.placeholder.com/36'">
                <span class="font-bold text-lg tracking-wide text-white">Horti<span class="text-brandYellow">Sync</span></span>
            </div>
            <!-- Tombol Close Sidebar (Mobile) -->
            <button type="button" @click="sidebarOpen = false" class="md:hidden text-white/80 hover:text-white p-2 rounded-lg hover:bg-white/10 transition" aria-label="Tutup Menu">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
        </div>
        
        <!-- Navigasi Sidebar -->
        <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
            <p class="px-2 text-xs font-semibold text-white/60 uppercase tracking-wider mb-2">Monitoring</p>
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('dashboard') ? 'bg-white/20 text-white border border-white/30 shadow-sm' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                <i class="fa-solid fa-chart-line w-5"></i> Dashboard
            </a>
            <a href="{{ route('control') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('control') ? 'bg-white/20 text-white border border-white/30 shadow-sm' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                <i class="fa-solid fa-sliders w-5"></i> Pusat Kontrol
            </a>
            <a href="{{ route('history') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('history') ? 'bg-white/20 text-white border border-white/30 shadow-sm' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                <i class="fa-solid fa-clock-rotate-left w-5"></i> Monitor &amp; Riwayat
            </a>

            <p class="px-2 pt-4 text-xs font-semibold text-white/60 uppercase tracking-wider mb-2">Aktivitas</p>
            <a href="{{ route('plant-log') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('plant-log') ? 'bg-white/20 text-white border border-white/30 shadow-sm' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                <i class="fa-solid fa-clipboard-list w-5"></i> Catatan &amp; Panen
            </a>

            <p class="px-2 pt-4 text-xs font-semibold text-white/60 uppercase tracking-wider mb-2">Inventaris</p>
            <a href="{{ route('inventory.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('inventory.*') ? 'bg-white/20 text-white border border-white/30 shadow-sm' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                <i class="fa-solid fa-boxes-stacked w-5"></i> Stok Bahan
            </a>

            @if(Auth::user()?->isAdmin())
            <p class="px-2 pt-4 text-xs font-semibold text-white/60 uppercase tracking-wider mb-2">Administrasi</p>
            <a href="{{ route('admin.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition {{ request()->routeIs('admin.*') || request()->routeIs('users.*') ? 'bg-white/20 text-white border border-white/30 shadow-sm' : 'text-white/80 hover:text-white hover:bg-white/10' }}">
                <i class="fa-solid fa-sliders w-5"></i> Kelola Web
            </a>
            @endif
        </nav>

        <!-- Akun Bawah -->
        <div class="p-4 border-t border-white/20 bg-black/10">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center text-brandGreen font-bold shadow-sm overflow-hidden shrink-0">
                    @if(Auth::user()?->profilePhotoUrl())
                    <img src="{{ Auth::user()->profilePhotoUrl() }}" alt="Foto profil {{ Auth::user()->name }}" class="w-full h-full object-cover">
                    @else
                    {{ Auth::user()->profileInitial() }}
                    @endif
                </div>
                <div>
                    <p class="text-sm font-semibold text-white truncate max-w-[120px]">{{ Auth::user()->name ?? 'User' }}</p>
                    <p class="text-xs text-white/70">{{ Auth::user()?->roleLabel() ?? 'Admin' }}</p>
                </div>
            </div>
        </div>
    </aside>

    <!-- KONTEN UTAMA -->
    <div class="flex-1 flex flex-col h-[100dvh] overflow-hidden relative bg-brandBg w-full min-w-0">
        
        <!-- 2. NAVBAR -->
        <header class="h-16 flex items-center justify-between px-4 md:px-6 bg-white/80 backdrop-blur-md border-b border-brandBorder sticky top-0 z-10 shadow-sm">
            <div class="flex items-center gap-4">
                <!-- Hamburger (Mobile) -->
                <button @click="sidebarOpen = true" class="md:hidden text-brandText hover:text-brandGreen p-1 rounded-md">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                
                @if(isset($headerTitle))
                    <h2 class="font-bold text-lg text-brandText hidden md:block">{{ $headerTitle }}</h2>
                @endif
                
                {{ $headerLeft ?? '' }}
            </div>

            <!-- Kanan: Notif & Status -->
            <div class="flex items-center gap-3 md:gap-5">
                <div class="hidden sm:flex items-center gap-2 bg-brandBg border border-brandBorder px-3 py-1 rounded-full text-xs font-semibold">
                    <span class="flex items-center gap-1.5" title="Hidroponik DFT">
                        <span id="dot-hydro" class="w-2.5 h-2.5 rounded-full bg-gray-400"></span>
                        <span class="text-brandMuted">Hidro</span>
                    </span>
                    <span class="w-px h-3 bg-brandBorder"></span>
                    <span class="flex items-center gap-1.5" title="Irigasi Tetes Cocopeat">
                        <span id="dot-coco" class="w-2.5 h-2.5 rounded-full bg-gray-400"></span>
                        <span class="text-brandMuted">Coco</span>
                    </span>
                    <span id="sensor-status" class="text-brandText hidden md:inline">memuat…</span>
                </div>
                <div class="relative hidden sm:block" x-data="{ notifOpen: false }">
                    <button type="button" @click="notifOpen = !notifOpen" @click.away="notifOpen = false"
                        aria-label="Notifikasi" title="Notifikasi"
                        class="relative text-brandMuted hover:text-brandGreen transition px-1 py-1">
                        <i class="fa-solid fa-bell text-lg"></i>
                        <span id="alert-badge"
                            class="hidden absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-brandAlert text-white text-[9px] font-bold grid place-items-center">0</span>
                    </button>
                    <div x-show="notifOpen" x-transition x-cloak
                        class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-lg border border-brandBorder z-50 overflow-hidden">
                        <div class="flex items-center justify-between px-3.5 py-2 border-b border-gray-100">
                            <p class="text-xs font-semibold text-brandText">Notifikasi</p>
                            <button type="button" onclick="Alerts.markAllRead()"
                                class="text-[10px] font-semibold text-brandMuted hover:text-brandGreen transition">Tandai dibaca</button>
                        </div>
                        <div id="alert-list" class="max-h-72 overflow-y-auto divide-y divide-gray-100">
                            <p class="px-3.5 py-6 text-center text-[11px] text-brandMuted">Memuat…</p>
                        </div>
                    </div>
                </div>
                
                <!-- Profil Dropdown -->
                <div class="relative">
                    <button @click="profileDropdown = !profileDropdown" @click.away="profileDropdown = false" class="flex items-center gap-2 text-sm text-brandText focus:outline-none bg-gray-100 hover:bg-gray-200 px-2.5 py-1.5 rounded-full transition">
                        @if(Auth::user()?->profilePhotoUrl())
                        <img src="{{ Auth::user()->profilePhotoUrl() }}" alt="Foto profil {{ Auth::user()->name }}" class="w-6 h-6 rounded-full object-cover shrink-0">
                        @else
                        <span class="w-6 h-6 rounded-full bg-brandGreen text-white text-[10px] font-bold flex items-center justify-center shrink-0">{{ Auth::user()->profileInitial() }}</span>
                        @endif
                        <span class="font-medium hidden sm:block">{{ Auth::user()->name ?? 'User' }}</span>
                        <i class="fa-solid fa-chevron-down text-xs text-brandMuted"></i>
                    </button>
                    <!-- Menu Dropdown -->
                    <div x-show="profileDropdown" x-transition x-cloak class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-brandBorder py-2 z-50">
                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-brandText hover:bg-gray-50 hover:text-brandGreen transition">
                            <i class="fa-solid fa-user mr-2 text-brandMuted"></i> Profil
                        </a>
                        <div class="border-t border-gray-100 my-1"></div>
                        <form method="POST" action="{{ route('logout') }}" class="m-0 block">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-sm text-brandAlert hover:bg-red-50 transition">
                                <i class="fa-solid fa-arrow-right-from-bracket mr-2"></i> Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- 3. MAIN DASHBOARD AREA -->
        <main id="main-content" class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 scroll-touch">
            {{ $slot }}
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmSubmit(event, message, title = 'Konfirmasi') {
            event.preventDefault();
            const form = event.currentTarget;

            if (typeof Swal === 'undefined') {
                if (window.confirm(message)) {
                    form.submit();
                }
                return false;
            }

            Swal.fire({
                title,
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                cancelButtonColor: '#6B7280',
                confirmButtonText: 'Ya, Lanjutkan',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: { popup: 'rounded-2xl' },
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });

            return false;
        }
    </script>
    {{ $scripts ?? '' }}
    <script src="{{ asset('js/device-status.js') }}"></script>
    <script src="{{ asset('js/alerts.js') }}"></script>
</body>
</html>
