<!-- Modal Tambah Varietas -->
<div x-show="createVarietyOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="create-variety-title">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div x-show="createVarietyOpen" x-transition.opacity class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="createVarietyOpen = false"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <form x-show="createVarietyOpen" method="POST" action="{{ route('admin.plant-varieties.store') }}" enctype="multipart/form-data"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-3 scale-95"
            class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full">
            @csrf
            <input type="hidden" name="form" value="create-variety">
            <div class="bg-white p-5">
                <div class="flex items-start gap-3">
                    <div class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-green-50 border border-green-100">
                        <i class="fa-solid fa-seedling text-brandGreen text-sm"></i>
                    </div>
                    <div class="w-full">
                        <h3 class="text-base font-semibold text-brandText" id="create-variety-title">Tambah Varietas Tanaman</h3>
                        <p class="text-xs text-brandMuted mt-1">Varietas dan gambar dipakai di pop up Hidroponik dan Cocopeat.</p>
                        <div class="mt-4 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label for="create-variety-name" class="block text-xs font-medium text-brandMuted">Nama Varietas</label>
                                    <input id="create-variety-name" type="text" name="name" required value="{{ old('form') === 'create-variety' ? old('name') : '' }}"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="Misal: Selada Keriting">
                                </div>
                                <div>
                                    <label for="create-variety-latin" class="block text-xs font-medium text-brandMuted">Nama Latin (opsional)</label>
                                    <input id="create-variety-latin" type="text" name="latin_name" value="{{ old('form') === 'create-variety' ? old('latin_name') : '' }}"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="Lactuca sativa">
                                </div>
                            </div>
                            <div>
                                <label for="create-variety-description" class="block text-xs font-medium text-brandMuted">Deskripsi (opsional)</label>
                                <textarea id="create-variety-description" name="description" rows="2"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm" placeholder="Keterangan singkat varietas...">{{ old('form') === 'create-variety' ? old('description') : '' }}</textarea>
                            </div>
                            <div>
                                <label for="create-variety-image" class="block text-xs font-medium text-brandMuted">Gambar Varietas (opsional)</label>
                                <input id="create-variety-image" type="file" name="image" accept="image/jpeg,image/png,image/webp"
                                    class="mt-1 block w-full text-xs text-brandMuted file:mr-3 file:rounded-lg file:border-0 file:bg-green-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brandGreen hover:file:bg-green-100">
                                <p class="text-[11px] text-brandMuted mt-1">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted mb-1.5"><i class="fa-solid fa-droplet mr-1 text-brandBlue"></i> Preset Hidroponik</p>
                                <div class="grid grid-cols-3 gap-2.5">
                                    <div>
                                        <label for="create-variety-setpoint" class="block text-xs font-medium text-brandMuted">Setpoint (PPM)</label>
                                        <input id="create-variety-setpoint" type="number" name="setpoint_ppm" min="100" max="3000" required value="{{ old('form') === 'create-variety' ? old('setpoint_ppm', 1200) : 1200 }}"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                    </div>
                                    <div>
                                        <label for="create-variety-hysteresis" class="block text-xs font-medium text-brandMuted">Histeresis (&plusmn;)</label>
                                        <input id="create-variety-hysteresis" type="number" name="hysteresis_ppm" min="10" max="500" required value="{{ old('form') === 'create-variety' ? old('hysteresis_ppm', 50) : 50 }}"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                    </div>
                                    <div>
                                        <label for="create-variety-dose" class="block text-xs font-medium text-brandMuted">Dosis (detik)</label>
                                        <input id="create-variety-dose" type="number" name="dose_duration_seconds" min="1" max="10" required value="{{ old('form') === 'create-variety' ? old('dose_duration_seconds', 3) : 3 }}"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                    </div>
                                </div>
                                <div class="mt-2.5">
                                    <label for="create-variety-days" class="block text-xs font-medium text-brandMuted">Umur Panen (HST)</label>
                                    <input id="create-variety-days" type="number" name="days_to_harvest" min="1" max="365" value="{{ old('form') === 'create-variety' ? old('days_to_harvest', 30) : 30 }}"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                </div>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted mb-1.5"><i class="fa-solid fa-wheat-awn mr-1 text-amber-600"></i> Preset Media Cocopeat</p>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <label for="create-variety-humidity" class="block text-xs font-medium text-brandMuted">Kelembapan minimum (%)</label>
                                        <input id="create-variety-humidity" type="number" name="threshold_humidity" min="0" max="100" required value="{{ old('form') === 'create-variety' ? old('threshold_humidity', 40) : 40 }}"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                    </div>
                                    <div>
                                        <label for="create-variety-temperature" class="block text-xs font-medium text-brandMuted">Suhu maksimum (&deg;C)</label>
                                        <input id="create-variety-temperature" type="number" name="threshold_temperature" min="0" max="100" required value="{{ old('form') === 'create-variety' ? old('threshold_temperature', 32) : 32 }}"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-3.5 py-2 bg-brandGreen text-sm font-semibold text-white hover:bg-brandGreen/90 sm:ml-3 sm:w-auto transition">
                    Simpan Varietas
                </button>
                <button type="button" @click="createVarietyOpen = false" class="mt-2 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-3.5 py-2 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:mt-0 sm:ml-3 sm:w-auto transition">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>


<!-- Modal Ubah Varietas -->
<div x-show="editVarietyOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="edit-variety-title">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div x-show="editVarietyOpen" x-transition.opacity class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="editVarietyOpen = false"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <form x-show="editVarietyOpen" method="POST" :action="'{{ url('admin/plant-varieties') }}/' + editVariety.id" enctype="multipart/form-data"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-3 scale-95"
            class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full">
            @csrf
            @method('PATCH')
            <input type="hidden" name="form" value="edit-variety">
            <input type="hidden" name="variety_id" x-bind:value="editVariety.id">
            <div class="bg-white p-5">
                <div class="flex items-start gap-3">
                    <div class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-blue-50 border border-blue-100">
                        <i class="fa-solid fa-pen-to-square text-brandBlue text-sm"></i>
                    </div>
                    <div class="w-full">
                        <h3 class="text-base font-semibold text-brandText" id="edit-variety-title">Ubah Varietas Tanaman</h3>
                        <p class="text-xs text-brandMuted mt-1">Perubahan langsung dipakai di pop up Hidroponik dan Cocopeat.</p>
                        <div class="mt-4 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label for="edit-variety-name" class="block text-xs font-medium text-brandMuted">Nama Varietas</label>
                                    <input id="edit-variety-name" type="text" name="name" required x-model="editVariety.name"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                </div>
                                <div>
                                    <label for="edit-variety-latin" class="block text-xs font-medium text-brandMuted">Nama Latin (opsional)</label>
                                    <input id="edit-variety-latin" type="text" name="latin_name" x-model="editVariety.latin_name"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                </div>
                            </div>
                            <div>
                                <label for="edit-variety-description" class="block text-xs font-medium text-brandMuted">Deskripsi (opsional)</label>
                                <textarea id="edit-variety-description" name="description" rows="2" x-model="editVariety.description"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm"></textarea>
                            </div>
                            <div class="flex items-start gap-3">
                                <div x-show="editVariety.image_url" class="w-14 h-14 rounded-lg overflow-hidden border border-brandBorder shrink-0">
                                    <img :src="editVariety.image_url" alt="Gambar varietas" class="w-full h-full object-cover">
                                </div>
                                <div class="flex-1">
                                    <label for="edit-variety-image" class="block text-xs font-medium text-brandMuted">Ganti Gambar (opsional)</label>
                                    <input id="edit-variety-image" type="file" name="image" accept="image/jpeg,image/png,image/webp"
                                        class="mt-1 block w-full text-xs text-brandMuted file:mr-3 file:rounded-lg file:border-0 file:bg-green-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brandGreen hover:file:bg-green-100">
                                    <p class="text-[11px] text-brandMuted mt-1">Biarkan kosong jika tidak mengganti gambar. Maksimal 2 MB.</p>
                                </div>
                            </div>

                            <div>
                                <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted mb-1.5"><i class="fa-solid fa-droplet mr-1 text-brandBlue"></i> Preset Hidroponik</p>
                                <div class="grid grid-cols-3 gap-2.5">
                                    <div>
                                        <label for="edit-variety-setpoint" class="block text-xs font-medium text-brandMuted">Setpoint (PPM)</label>
                                        <input id="edit-variety-setpoint" type="number" name="setpoint_ppm" min="100" max="3000" required x-model="editVariety.setpoint_ppm"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                    </div>
                                    <div>
                                        <label for="edit-variety-hysteresis" class="block text-xs font-medium text-brandMuted">Histeresis (&plusmn;)</label>
                                        <input id="edit-variety-hysteresis" type="number" name="hysteresis_ppm" min="10" max="500" required x-model="editVariety.hysteresis_ppm"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                    </div>
                                    <div>
                                        <label for="edit-variety-dose" class="block text-xs font-medium text-brandMuted">Dosis (detik)</label>
                                        <input id="edit-variety-dose" type="number" name="dose_duration_seconds" min="1" max="10" required x-model="editVariety.dose_duration_seconds"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                    </div>
                                </div>
                                <div class="mt-2.5">
                                    <label for="edit-variety-days" class="block text-xs font-medium text-brandMuted">Umur Panen (HST)</label>
                                    <input id="edit-variety-days" type="number" name="days_to_harvest" min="1" max="365" x-model="editVariety.days_to_harvest"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                </div>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted mb-1.5"><i class="fa-solid fa-wheat-awn mr-1 text-amber-600"></i> Preset Media Cocopeat</p>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div>
                                        <label for="edit-variety-humidity" class="block text-xs font-medium text-brandMuted">Kelembapan minimum (%)</label>
                                        <input id="edit-variety-humidity" type="number" name="threshold_humidity" min="0" max="100" required x-model="editVariety.threshold_humidity"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                    </div>
                                    <div>
                                        <label for="edit-variety-temperature" class="block text-xs font-medium text-brandMuted">Suhu maksimum (&deg;C)</label>
                                        <input id="edit-variety-temperature" type="number" name="threshold_temperature" min="0" max="100" required x-model="editVariety.threshold_temperature"
                                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brandGreen focus:ring-brandGreen sm:text-sm">
                                    </div>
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
                <button type="button" @click="editVarietyOpen = false" class="mt-2 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-3.5 py-2 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:mt-0 sm:ml-3 sm:w-auto transition">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

