<x-brmp-layout>
    <x-slot:title>Kelola Pengguna - BRMP Hortikultura</x-slot:title>

    <div
        x-data="{
            createOpen: {{ old('form') === 'create' ? 'true' : 'false' }},
            editOpen: false,
            editUser: { id: null, name: '', email: '', role: 'petugas_lapangan' },
            init() {
                const el = document.getElementById('initial-edit-user');
                if (!el) return;
                try {
                    const data = JSON.parse(el.textContent || '{}');
                    if (data && data.id) {
                        this.editUser = data;
                        this.editOpen = true;
                    }
                } catch (e) {
                    /* abaikan data tidak valid */
                }
            },
            openEdit(user) {
                this.editUser = user;
                this.editOpen = true;
            },
        }"
    >
        <!-- Header -->
        <div class="mb-5 flex flex-col sm:flex-row justify-between items-start sm:items-end gap-3">
            <div>
                <a href="{{ route('admin.index') }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-brandMuted hover:text-brandGreen transition mb-2">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i> Kelola Web
                </a>
                <h1 class="text-2xl md:text-3xl font-bold text-brandText tracking-tight">Kelola Pengguna</h1>
                <p class="text-brandMuted mt-1 text-sm">
                    Buat akun <strong>Petugas Lapangan</strong> baru dan atur perannya. Halaman ini hanya dapat diakses oleh Admin.
                </p>
            </div>
            <button type="button" @click="createOpen = true"
                class="bg-brandGreen text-white px-3.5 py-2 rounded-lg text-sm font-semibold hover:bg-brandGreen/90 transition shadow-sm whitespace-nowrap">
                <i class="fa-solid fa-user-plus mr-1.5"></i> Tambah Petugas Lapangan
            </button>
        </div>

        <!-- Flash Messages -->
        @if(session('success'))
        <div class="mb-4 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 flex items-center gap-2 text-sm">
            <i class="fa-solid fa-check-circle"></i>
            <p class="font-medium text-sm">{{ session('success') }}</p>
        </div>
        @endif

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

        <!-- Ringkasan -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
            <div class="modern-card p-4">
                <div class="p-1.5 bg-blue-50 rounded-lg text-brandBlue border border-blue-100 w-fit">
                    <i class="fa-solid fa-users text-base"></i>
                </div>
                <div class="mt-3">
                    <p class="text-xs font-medium text-brandMuted">Total Akun</p>
                    <h3 class="text-2xl font-bold text-brandText mt-0.5">{{ $stats['total'] }}</h3>
                </div>
            </div>
            <div class="modern-card p-4">
                <div class="p-1.5 bg-indigo-50 rounded-lg text-brandBlue border border-indigo-100 w-fit">
                    <i class="fa-solid fa-user-shield text-base"></i>
                </div>
                <div class="mt-3">
                    <p class="text-xs font-medium text-brandMuted">Admin</p>
                    <h3 class="text-2xl font-bold text-brandText mt-0.5">{{ $stats['admin'] }}</h3>
                </div>
            </div>
            <div class="modern-card p-4">
                <div class="p-1.5 bg-green-50 rounded-lg text-brandGreen border border-green-100 w-fit">
                    <i class="fa-solid fa-user-group text-base"></i>
                </div>
                <div class="mt-3">
                    <p class="text-xs font-medium text-brandMuted">Petugas Lapangan</p>
                    <h3 class="text-2xl font-bold text-brandText mt-0.5">{{ $stats['petugas'] }}</h3>
                </div>
            </div>
        </div>

        <!-- Daftar Pengguna -->
        <div class="modern-card overflow-hidden">
            <!-- Mobile -->
            <div class="md:hidden p-3 space-y-2">
                @forelse($users as $user)
                <div class="rounded-lg border border-gray-100 bg-white px-3 py-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-brandText truncate">{{ $user->name }}</p>
                            <p class="text-[11px] text-brandMuted truncate">{{ $user->email }}</p>
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $user->isAdmin() ? 'bg-indigo-50 text-brandBlue' : 'bg-green-50 text-brandGreen' }}">
                            <i class="fa-solid {{ $user->isAdmin() ? 'fa-user-shield' : 'fa-user-group' }} text-[9px]"></i>
                            {{ $user->roleLabel() }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between mt-2.5">
                        <span class="text-[11px] text-brandMuted">
                            Dibuat {{ $user->created_at?->format('d M Y') ?? '-' }}
                        </span>
                        <div class="flex items-center gap-2">
                            <button type="button"
                                @click="openEdit({{ Js::from(['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role]) }})"
                                class="px-2.5 py-1 text-[11px] font-semibold rounded-lg border border-brandBorder text-brandText hover:border-brandGreen hover:text-brandGreen transition">
                                <i class="fa-solid fa-pen mr-1"></i> Ubah
                            </button>
                            @if(! $user->is(auth()->user()))
                            <form method="POST" action="{{ route('users.destroy', $user) }}" class="inline"
                                onsubmit="return confirmSubmit(event, 'Akun ini akan dihapus. Catatan dan panen milik akun juga akan terhapus.', 'Hapus Akun?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 text-[11px] font-semibold rounded-lg border border-red-200 text-brandAlert hover:bg-red-50 transition">
                                    <i class="fa-solid fa-trash mr-1"></i> Hapus
                                </button>
                            </form>
                            @endif
                        </div>
                    </div>
                </div>
                @empty
                <p class="py-6 text-center text-xs text-brandMuted">
                    <i class="fa-solid fa-users mr-1"></i> Belum ada akun pengguna.
                </p>
                @endforelse
            </div>

            <!-- Tablet / Desktop -->
            <div class="hidden md:block overflow-auto">
                <table class="w-full min-w-[680px] text-left text-xs text-gray-500">
                    <thead class="text-[11px] text-brandMuted uppercase tracking-wide bg-gray-50 border-b border-brandBorder">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Nama</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Email</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Role</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Dibuat</th>
                            <th scope="col" class="px-4 py-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($users as $user)
                        <tr class="odd:bg-white even:bg-gray-50/50 hover:bg-emerald-50/40 transition">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-brandGreen/10 text-brandGreen flex items-center justify-center font-bold text-xs shrink-0">
                                        {{ substr($user->name, 0, 1) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-brandText truncate">{{ $user->name }}</p>
                                        @if($user->is(auth()->user()))
                                        <span class="text-[10px] text-brandMuted">(akun Anda)</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-brandText">{{ $user->email }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $user->isAdmin() ? 'bg-indigo-50 text-brandBlue' : 'bg-green-50 text-brandGreen' }}">
                                    <i class="fa-solid {{ $user->isAdmin() ? 'fa-user-shield' : 'fa-user-group' }} text-[10px]"></i>
                                    {{ $user->roleLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ $user->created_at?->format('d M Y') ?? '-' }}
                                <span class="block text-[11px] text-brandMuted">{{ $user->created_at?->format('H:i') }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button"
                                        @click="openEdit({{ Js::from(['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role]) }})"
                                        class="px-2.5 py-1.5 text-[11px] font-semibold rounded-lg border border-brandBorder text-brandText hover:border-brandGreen hover:text-brandGreen transition">
                                        <i class="fa-solid fa-pen mr-1"></i> Ubah
                                    </button>
                                    @if(! $user->is(auth()->user()))
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" class="inline"
                                        onsubmit="return confirmSubmit(event, 'Akun ini akan dihapus. Catatan dan panen milik akun juga akan terhapus.', 'Hapus Akun?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 text-[11px] font-semibold rounded-lg border border-red-200 text-brandAlert hover:bg-red-50 transition">
                                            <i class="fa-solid fa-trash mr-1"></i> Hapus
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-brandMuted">
                                <i class="fa-solid fa-users mr-1"></i> Belum ada akun pengguna.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Tambah Petugas Lapangan -->
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="create-user-title">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="createOpen" x-transition.opacity class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="createOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <form x-show="createOpen" method="POST" action="{{ route('users.store') }}"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-3 scale-95"
                    class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    @csrf
                    <input type="hidden" name="form" value="create">
                    <div class="bg-white p-5">
                        <div class="flex items-start gap-3">
                            <div class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-brandBg border border-gray-200">
                                <i class="fa-solid fa-user-plus text-brandGreen text-sm"></i>
                            </div>
                            <div class="w-full">
                                <h3 class="text-base font-semibold text-brandText" id="create-user-title">Tambah Akun Petugas Lapangan</h3>
                                <p class="text-xs text-brandMuted mt-1">Akun baru langsung aktif dan dapat login setelah kata sandi disimpan.</p>
                                <div class="mt-3 space-y-3">
                                    <div>
                                        <label for="create-name" class="block text-xs font-medium text-brandMuted">Nama Lengkap</label>
                                        <input id="create-name" type="text" name="name" required value="{{ old('form') === 'create' ? old('name') : '' }}"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="Nama petugas lapangan">
                                    </div>
                                    <div>
                                        <label for="create-email" class="block text-xs font-medium text-brandMuted">Email</label>
                                        <input id="create-email" type="email" name="email" required value="{{ old('form') === 'create' ? old('email') : '' }}"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="petugas@brmp.co.id">
                                    </div>
                                    <div class="px-3 py-2 bg-brandBg rounded-lg border border-brandBorder">
                                        <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted">Role Akun</p>
                                        <p class="text-xs font-bold text-brandGreen mt-0.5">Petugas Lapangan</p>
                                        <p class="text-[11px] text-brandMuted mt-1">Akses: dashboard, kontrol, riwayat, dan catatan.</p>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <div>
                                            <label for="create-password" class="block text-xs font-medium text-brandMuted">Kata Sandi</label>
                                            <input id="create-password" type="password" name="password" required autocomplete="new-password"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                        </div>
                                        <div>
                                            <label for="create-password-confirmation" class="block text-xs font-medium text-brandMuted">Ulangi Kata Sandi</label>
                                            <input id="create-password-confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-3.5 py-2 bg-brandGreen text-sm font-semibold text-white hover:bg-brandGreen/90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brandGreen sm:ml-3 sm:w-auto transition">
                            Simpan Akun
                        </button>
                        <button type="button" @click="createOpen = false" class="mt-2 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-3.5 py-2 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:mt-0 sm:ml-3 sm:w-auto transition">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Ubah Akun -->
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="edit-user-title">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="editOpen" x-transition.opacity class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="editOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <form x-show="editOpen" method="POST" :action="'{{ url('users') }}/' + editUser.id"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-3 scale-95"
                    class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="form" value="edit">
                    <input type="hidden" name="user_id" x-bind:value="editUser.id">
                    <div class="bg-white p-5">
                        <div class="flex items-start gap-3">
                            <div class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-brandBg border border-gray-200">
                                <i class="fa-solid fa-user-pen text-brandGreen text-sm"></i>
                            </div>
                            <div class="w-full">
                                <h3 class="text-base font-semibold text-brandText" id="edit-user-title">Ubah Data Akun</h3>
                                <p class="text-xs text-brandMuted mt-1">Biarkan kata sandi kosong jika tidak ingin menggantinya.</p>
                                <div class="mt-3 space-y-3">
                                    <div>
                                        <label for="edit-name" class="block text-xs font-medium text-brandMuted">Nama Lengkap</label>
                                        <input id="edit-name" type="text" name="name" required x-model="editUser.name"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                    </div>
                                    <div>
                                        <label for="edit-email" class="block text-xs font-medium text-brandMuted">Email</label>
                                        <input id="edit-email" type="email" name="email" required x-model="editUser.email"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                    </div>

                                    <div>
                                        <label for="edit-role" class="block text-xs font-medium text-brandMuted">Role</label>
                                        <select id="edit-role" name="role" required x-model="editUser.role"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                            <option value="{{ \App\Models\User::ROLE_PETUGAS_LAPANGAN }}">Petugas Lapangan</option>
                                            <option value="{{ \App\Models\User::ROLE_ADMIN }}">Admin</option>
                                        </select>
                                        <p class="text-[11px] text-brandMuted mt-1">Petugas Lapangan memiliki akses operasional yang sama dengan Admin, kecuali halaman Kelola Web.</p>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <div>
                                            <label for="edit-password" class="block text-xs font-medium text-brandMuted">Kata Sandi Baru (opsional)</label>
                                            <input id="edit-password" type="password" name="password" autocomplete="new-password"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                        </div>
                                        <div>
                                            <label for="edit-password-confirmation" class="block text-xs font-medium text-brandMuted">Ulangi Kata Sandi Baru</label>
                                            <input id="edit-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password"
                                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-3.5 py-2 bg-brandGreen text-sm font-semibold text-white hover:bg-brandGreen/90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brandGreen sm:ml-3 sm:w-auto transition">
                            Simpan Perubahan
                        </button>
                        <button type="button" @click="editOpen = false" class="mt-2 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-3.5 py-2 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:mt-0 sm:ml-3 sm:w-auto transition">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script type="application/json" id="initial-edit-user">@json($initialEditUser)</script>
    </div>
</x-brmp-layout>

