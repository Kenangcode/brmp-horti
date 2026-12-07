<!-- Modal Tambah Petugas Lapangan -->
<div x-show="createUserOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="create-user-title">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div x-show="createUserOpen" x-transition.opacity class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="createUserOpen = false"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <form x-show="createUserOpen" method="POST" action="{{ route('users.store') }}"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-3 scale-95"
            class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            @csrf
            <input type="hidden" name="form" value="create-user">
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
                                <input id="create-name" type="text" name="name" required value="{{ old('form') === 'create-user' ? old('name') : '' }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="Nama petugas lapangan">
                            </div>
                            <div>
                                <label for="create-email" class="block text-xs font-medium text-brandMuted">Email</label>
                                <input id="create-email" type="email" name="email" required value="{{ old('form') === 'create-user' ? old('email') : '' }}"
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
                <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-3.5 py-2 bg-brandGreen text-sm font-semibold text-white hover:bg-brandGreen/90 sm:ml-3 sm:w-auto transition">
                    Simpan Akun
                </button>
                <button type="button" @click="createUserOpen = false" class="mt-2 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-3.5 py-2 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:mt-0 sm:ml-3 sm:w-auto transition">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Ubah Akun -->
<div x-show="editUserOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="edit-user-title">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div x-show="editUserOpen" x-transition.opacity class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="editUserOpen = false"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <form x-show="editUserOpen" method="POST" :action="'{{ url('users') }}/' + editUser.id"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-3 scale-95"
            class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            @csrf
            @method('PATCH')
            <input type="hidden" name="form" value="edit-user">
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
                <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-3.5 py-2 bg-brandGreen text-sm font-semibold text-white hover:bg-brandGreen/90 sm:ml-3 sm:w-auto transition">
                    Simpan Perubahan
                </button>
                <button type="button" @click="editUserOpen = false" class="mt-2 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-3.5 py-2 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:mt-0 sm:ml-3 sm:w-auto transition">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

