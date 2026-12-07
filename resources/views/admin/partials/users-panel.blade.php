<div id="kelola-pengguna" class="modern-card flex flex-col overflow-hidden">
    <div class="p-4 border-b border-brandBorder bg-white">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-brandBlue border border-blue-100 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-users-gear text-sm"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="font-semibold text-sm text-brandText">Kelola Pengguna</h2>
                    <p class="text-[11px] text-brandMuted mt-0.5">Akun, role, dan akses operasional.</p>
                </div>
            </div>
            <button type="button" @click="createUserOpen = true"
                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brandGreen text-white text-[11px] font-semibold hover:bg-brandGreen/90 transition">
                <i class="fa-solid fa-user-plus text-[10px]"></i> Tambah
            </button>
        </div>

        <form method="GET" action="{{ route('admin.index') }}" class="mt-3">
            <input type="hidden" name="variety_q" value="{{ $varietySearch }}">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-[11px] text-brandMuted"></i>
                <input type="text" name="user_q" value="{{ $userSearch }}" placeholder="Cari nama atau email..."
                    class="w-full pl-8 pr-16 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs text-brandText focus:outline-none focus:border-brandGreen">
                <button type="submit" class="absolute right-1.5 top-1/2 -translate-y-1/2 px-2.5 py-1 rounded-md bg-white border border-brandBorder text-[10px] font-semibold text-brandMuted hover:text-brandGreen transition">
                    Cari
                </button>
            </div>
        </form>
    </div>

    <div class="flex-1 min-h-[220px] max-h-[520px] overflow-y-auto divide-y divide-gray-100">
        @forelse($users as $user)
        <div class="flex items-center gap-3 px-4 py-3 hover:bg-emerald-50/30 transition">
            <div class="w-9 h-9 rounded-full bg-brandGreen/10 text-brandGreen flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden">
                @if($user->profilePhotoUrl())
                <img src="{{ $user->profilePhotoUrl() }}" alt="Foto profil {{ $user->name }}" class="w-full h-full object-cover">
                @else
                {{ $user->profileInitial() }}
                @endif
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1.5 min-w-0">
                    <p class="font-semibold text-xs text-brandText truncate">{{ $user->name }}</p>
                    @if($user->is(auth()->user()))
                    <span class="shrink-0 text-[9px] font-semibold text-brandMuted">(Anda)</span>
                    @endif
                </div>
                <p class="text-[11px] text-brandMuted truncate mt-0.5">{{ $user->email }}</p>
                <span class="inline-flex items-center gap-1 mt-1.5 px-1.5 py-0.5 rounded-full text-[9px] font-semibold {{ $user->isAdmin() ? 'bg-indigo-50 text-brandBlue' : 'bg-green-50 text-brandGreen' }}">
                    <i class="fa-solid {{ $user->isAdmin() ? 'fa-user-shield' : 'fa-user-group' }} text-[8px]"></i>
                    {{ $user->roleLabel() }}
                </span>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button"
                    @click="openEditUser({{ Js::from(['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role]) }})"
                    class="px-2 py-1.5 text-[10px] font-semibold rounded-lg border border-brandBorder text-brandText hover:border-brandGreen hover:text-brandGreen transition" title="Ubah akun">
                    <i class="fa-solid fa-pen"></i>
                </button>
                @if(! $user->is(auth()->user()))
                <form method="POST" action="{{ route('users.destroy', $user) }}" class="inline"
                    onsubmit="return confirmSubmit(event, 'Akun ini akan dihapus. Catatan dan panen milik akun juga akan terhapus.', 'Hapus Akun?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-2 py-1.5 text-[10px] font-semibold rounded-lg border border-red-200 text-brandAlert hover:bg-red-50 transition" title="Hapus akun">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </form>
                @endif
            </div>
        </div>
        @empty
        <div class="py-10 px-4 text-center">
            <i class="fa-solid fa-users text-xl text-brandMuted/40 block mb-2"></i>
            <p class="text-xs text-brandMuted">{{ $userSearch !== '' ? 'Akun tidak ditemukan.' : 'Belum ada akun pengguna.' }}</p>
        </div>
        @endforelse
    </div>

    <div class="px-4 py-2.5 border-t border-brandBorder bg-gray-50 flex items-center justify-between gap-2">
        <p class="text-[10px] text-brandMuted">
            {{ $users->count() }} dari {{ $stats['users'] }} akun
            @if($userSearch !== '') &middot; hasil "{{ $userSearch }}" @endif
        </p>
        @if($users->hasPages())
        <div class="flex items-center gap-1">
            @if($users->previousPageUrl())
            <a href="{{ $users->previousPageUrl() }}" class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-brandBorder bg-white text-[10px] text-brandMuted hover:text-brandGreen transition" aria-label="Halaman sebelumnya">
                <i class="fa-solid fa-chevron-left"></i>
            </a>
            @endif
            <span class="px-1.5 text-[10px] font-semibold text-brandMuted">Hal. {{ $users->currentPage() }}</span>
            @if($users->hasMorePages())
            <a href="{{ $users->nextPageUrl() }}" class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-brandBorder bg-white text-[10px] text-brandMuted hover:text-brandGreen transition" aria-label="Halaman berikutnya">
                <i class="fa-solid fa-chevron-right"></i>
            </a>
            @endif
        </div>
        @endif
    </div>
</div>

