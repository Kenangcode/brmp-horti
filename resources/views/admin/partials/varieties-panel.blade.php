<div id="kelola-varietas" class="modern-card flex flex-col overflow-hidden">
    <div class="p-4 border-b border-brandBorder bg-white">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-green-50 text-brandGreen border border-green-100 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-seedling text-sm"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="font-semibold text-sm text-brandText">Varietas Tanaman</h2>
                    <p class="text-[11px] text-brandMuted mt-0.5">Satu gambar &amp; preset untuk dua media.</p>
                </div>
            </div>
            <button type="button" @click="createVarietyOpen = true"
                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-brandGreen text-white text-[11px] font-semibold hover:bg-brandGreen/90 transition">
                <i class="fa-solid fa-plus text-[10px]"></i> Tambah
            </button>
        </div>

        <form method="GET" action="{{ route('admin.index') }}" class="mt-3">
            <input type="hidden" name="user_q" value="{{ $userSearch }}">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-[11px] text-brandMuted"></i>
                <input type="text" name="variety_q" value="{{ $varietySearch }}" placeholder="Cari nama atau nama latin..."
                    class="w-full pl-8 pr-16 py-2 bg-brandBg border border-brandBorder rounded-lg text-xs text-brandText focus:outline-none focus:border-brandGreen">
                <button type="submit" class="absolute right-1.5 top-1/2 -translate-y-1/2 px-2.5 py-1 rounded-md bg-white border border-brandBorder text-[10px] font-semibold text-brandMuted hover:text-brandGreen transition">
                    Cari
                </button>
            </div>
        </form>
    </div>

    <div class="flex-1 min-h-[220px] max-h-[520px] overflow-y-auto divide-y divide-gray-100">
        @forelse($varieties as $variety)
        <div class="flex items-start gap-3 px-4 py-3 hover:bg-emerald-50/30 transition">
            <div class="w-10 h-10 rounded-xl bg-green-50 text-brandGreen border border-green-100 flex items-center justify-center shrink-0 overflow-hidden">
                @if($variety->imageUrl())
                <img src="{{ $variety->imageUrl() }}" alt="Gambar {{ $variety->name }}" class="w-full h-full object-cover">
                @else
                <i class="fa-solid fa-leaf text-sm"></i>
                @endif
            </div>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1.5 min-w-0">
                    <p class="font-semibold text-xs text-brandText truncate">{{ $variety->name }}</p>
                    @if($activeSlugs->contains($variety->slug))
                    <span class="shrink-0 inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-blue-50 text-brandBlue border border-blue-100 text-[9px] font-semibold">
                        <i class="fa-solid fa-circle-check text-[8px]"></i> Aktif
                    </span>
                    @endif
                </div>
                @if($variety->latin_name)
                <p class="text-[10px] italic text-brandMuted truncate mt-0.5">{{ $variety->latin_name }}</p>
                @endif
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mt-1.5 text-[10px] text-brandMuted">
                    <span><i class="fa-solid fa-droplet text-brandBlue text-[9px] mr-0.5"></i>{{ $variety->setpoint_ppm }} PPM</span>
                    <span><i class="fa-solid fa-wheat-awn text-amber-600 text-[9px] mr-0.5"></i>{{ $variety->threshold_humidity ?? '-' }}% / {{ $variety->threshold_temperature ?? '-' }}&deg;C</span>
                    <span><i class="fa-solid fa-calendar-day text-brandGreen text-[9px] mr-0.5"></i>{{ $variety->days_to_harvest ?? 30 }} HST</span>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button"
                    @click="openEditVariety({{ Js::from([
                        'id' => $variety->id,
                        'name' => $variety->name,
                        'latin_name' => $variety->latin_name ?? '',
                        'description' => $variety->description ?? '',
                        'image_url' => $variety->imageUrl(),
                        'setpoint_ppm' => $variety->setpoint_ppm,
                        'hysteresis_ppm' => $variety->hysteresis_ppm,
                        'dose_duration_seconds' => $variety->dose_duration_seconds,
                        'days_to_harvest' => $variety->days_to_harvest,
                        'threshold_humidity' => $variety->threshold_humidity,
                        'threshold_temperature' => $variety->threshold_temperature,
                    ]) }})"
                    class="px-2 py-1.5 text-[10px] font-semibold rounded-lg border border-brandBorder text-brandText hover:border-brandGreen hover:text-brandGreen transition" title="Ubah varietas">
                    <i class="fa-solid fa-pen"></i>
                </button>
                <form method="POST" action="{{ route('admin.plant-varieties.destroy', $variety) }}" class="inline"
                    onsubmit="return confirmSubmit(event, 'Varietas ini akan dihapus. Jika sedang aktif, pengaturan alat dialihkan ke varietas lain.', 'Hapus Varietas?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-2 py-1.5 text-[10px] font-semibold rounded-lg border border-red-200 text-brandAlert hover:bg-red-50 transition" title="Hapus varietas">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </form>
            </div>
        </div>
        @empty
        <div class="py-10 px-4 text-center">
            <i class="fa-solid fa-seedling text-xl text-brandMuted/40 block mb-2"></i>
            <p class="text-xs text-brandMuted">{{ $varietySearch !== '' ? 'Varietas tidak ditemukan.' : 'Belum ada varietas.' }}</p>
        </div>
        @endforelse
    </div>


    <div class="px-4 py-2.5 border-t border-brandBorder bg-gray-50 flex items-center justify-between gap-2">
        <p class="text-[10px] text-brandMuted">
            {{ $varieties->count() }} dari {{ $stats['varieties'] }} varietas
            @if($varietySearch !== '') &middot; hasil "{{ $varietySearch }}" @endif
        </p>
        @if($varieties->hasPages())
        <div class="flex items-center gap-1">
            @if($varieties->previousPageUrl())
            <a href="{{ $varieties->previousPageUrl() }}" class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-brandBorder bg-white text-[10px] text-brandMuted hover:text-brandGreen transition" aria-label="Halaman sebelumnya">
                <i class="fa-solid fa-chevron-left"></i>
            </a>
            @endif
            <span class="px-1.5 text-[10px] font-semibold text-brandMuted">Hal. {{ $varieties->currentPage() }}</span>
            @if($varieties->hasMorePages())
            <a href="{{ $varieties->nextPageUrl() }}" class="w-7 h-7 inline-flex items-center justify-center rounded-lg border border-brandBorder bg-white text-[10px] text-brandMuted hover:text-brandGreen transition" aria-label="Halaman berikutnya">
                <i class="fa-solid fa-chevron-right"></i>
            </a>
            @endif
        </div>
        @endif
    </div>
</div>

