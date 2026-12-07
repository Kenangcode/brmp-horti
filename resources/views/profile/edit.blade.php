<x-brmp-layout>
    <x-slot:title>Profil Pengguna - BRMP Hortikultura</x-slot:title>
    <x-slot:headerTitle>Pengaturan Profil</x-slot:headerTitle>

    <div class="max-w-7xl mx-auto space-y-6">
        <div class="mb-4">
            <h1 class="text-2xl font-bold text-brandText tracking-tight">Profil Pengguna</h1>
            <p class="text-brandMuted mt-1 text-sm">Perbarui informasi profil dan kata sandi Anda.</p>
        </div>

        <div class="p-4 sm:p-6 bg-white border border-brandBorder shadow-sm rounded-xl sm:rounded-2xl">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="p-4 sm:p-6 bg-white border border-brandBorder shadow-sm rounded-xl sm:rounded-2xl">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="p-4 sm:p-6 bg-white border border-brandBorder shadow-sm rounded-xl sm:rounded-2xl">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-brmp-layout>
