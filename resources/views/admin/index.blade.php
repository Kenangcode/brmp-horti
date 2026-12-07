<x-brmp-layout>
    <x-slot:title>Kelola Web - BRMP Hortikultura</x-slot:title>

    <div x-data="{
        createUserOpen: {{ old('form') === 'create-user' ? 'true' : 'false' }},
        editUserOpen: false,
        editUser: { id: null, name: '', email: '', role: 'petugas_lapangan' },
        createVarietyOpen: {{ old('form') === 'create-variety' ? 'true' : 'false' }},
        editVarietyOpen: false,
        editVariety: { id: null, name: '', latin_name: '', description: '', image_url: null, setpoint_ppm: 1200, hysteresis_ppm: 50, dose_duration_seconds: 3, days_to_harvest: 30, threshold_humidity: 40, threshold_temperature: 32 },
        toastOpen: false,
        toastMessage: '',
        init() {
            const userEl = document.getElementById('initial-edit-user');
            if (userEl) {
                try {
                    const data = JSON.parse(userEl.textContent || '{}');
                    if (data && data.id) {
                        this.editUser = data;
                        this.editUserOpen = true;
                    }
                } catch (e) { /* abaikan */ }
            }

            const varietyEl = document.getElementById('initial-edit-variety');
            if (varietyEl) {
                try {
                    const data = JSON.parse(varietyEl.textContent || '{}');
                    if (data && data.id) {
                        this.editVariety = data;
                        this.editVarietyOpen = true;
                    }
                } catch (e) { /* abaikan */ }
            }

            const flash = document.getElementById('flash-success');
            if (flash) {
                try {
                    const message = JSON.parse(flash.textContent || 'null');
                    if (message) {
                        this.toastMessage = message;
                        this.toastOpen = true;
                        setTimeout(() => this.toastOpen = false, 3800);
                    }
                } catch (e) { /* abaikan */ }
            }
        },
        openEditUser(user) {
            this.editUser = user;
            this.editUserOpen = true;
        },
        openEditVariety(variety) {
            this.editVariety = variety;
            this.editVarietyOpen = true;
        }
    }">
        <div class="mb-5">
            <h1 class="text-2xl md:text-3xl font-bold text-brandText tracking-tight">Kelola Web</h1>
            <p class="text-brandMuted mt-1 text-sm">Kelola akun pengguna dan varietas tanaman langsung dari satu halaman.</p>
        </div>

        <!-- Toast animasi ringan -->
        <div x-show="toastOpen" x-cloak
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-1 scale-95"
            class="fixed top-4 right-4 z-[60] w-[calc(100vw-2rem)] max-w-sm">
            <div class="flex items-start gap-3 rounded-2xl border border-green-200 bg-white p-3.5 shadow-xl shadow-green-900/10">
                <div class="w-9 h-9 rounded-xl bg-green-50 text-brandGreen border border-green-100 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-check text-sm"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[10px] uppercase font-bold tracking-wider text-brandGreen">Berhasil</p>
                    <p class="text-xs font-medium text-brandText mt-0.5 leading-relaxed" x-text="toastMessage"></p>
                </div>
                <button type="button" @click="toastOpen = false" class="text-brandMuted hover:text-brandText p-1 rounded-lg hover:bg-gray-100 transition" aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
        </div>

        @if($errors->any())
        <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700">
            <div class="flex items-center gap-3 mb-2">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <p class="font-medium text-sm">Perubahan gagal disimpan:</p>
            </div>
            <ul class="list-disc list-inside text-sm ml-6">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
            <div class="modern-card p-3.5 flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-brandBlue border border-blue-100 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-users text-sm"></i>
                </div>
                <div>
                    <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Pengguna</p>
                    <p class="text-xl font-bold text-brandText leading-tight">{{ $stats['users'] }}</p>
                </div>
            </div>
            <div class="modern-card p-3.5 flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-brandBlue border border-indigo-100 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-user-shield text-sm"></i>
                </div>
                <div>
                    <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Admin</p>
                    <p class="text-xl font-bold text-brandText leading-tight">{{ $stats['admins'] }}</p>
                </div>
            </div>
            <div class="modern-card p-3.5 flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-green-50 text-brandGreen border border-green-100 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-user-group text-sm"></i>
                </div>
                <div>
                    <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Petugas</p>
                    <p class="text-xl font-bold text-brandText leading-tight">{{ $stats['petugas'] }}</p>
                </div>
            </div>
            <div class="modern-card p-3.5 flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-seedling text-sm"></i>
                </div>
                <div>
                    <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Varietas</p>
                    <p class="text-xl font-bold text-brandText leading-tight">{{ $stats['varieties'] }}</p>
                </div>
            </div>
        </div>

        <div class="mb-5 rounded-xl bg-brandBg border border-brandBorder px-4 py-2.5 text-[11px] text-brandMuted flex flex-wrap items-center gap-x-4 gap-y-1">
            <span><i class="fa-solid fa-droplet text-brandBlue mr-1"></i> Hidroponik: <strong class="text-brandText">{{ $stats['current_variety'] }}</strong></span>
            <span><i class="fa-solid fa-wheat-awn text-amber-600 mr-1"></i> Media Cocopeat: <strong class="text-brandText">{{ $stats['current_cocopeat_variety'] }}</strong></span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 lg:gap-5 items-start">
            @include('admin.partials.users-panel')
            @include('admin.partials.varieties-panel')
        </div>

        @include('admin.partials.user-modals')
        @include('admin.partials.variety-modals')

        <script type="application/json" id="flash-success">@json(session('success'))</script>
        <script type="application/json" id="initial-edit-user">@json($initialEditUser)</script>
        <script type="application/json" id="initial-edit-variety">@json($initialEditVariety)</script>
    </div>
</x-brmp-layout>

