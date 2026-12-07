<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div x-data="{
            photoPreview: null,
            previewPhoto(event) {
                const file = event.target.files[0];
                if (!file) {
                    this.photoPreview = null;
                    return;
                }
                const reader = new FileReader();
                reader.onload = (e) => this.photoPreview = e.target.result;
                reader.readAsDataURL(file);
            }
        }" class="rounded-xl border border-brandBorder bg-brandBg p-3.5">
            <p class="text-[10px] uppercase font-bold tracking-wider text-brandMuted mb-3">Foto Profil</p>
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="w-20 h-20 rounded-full overflow-hidden bg-brandGreen/10 text-brandGreen border-2 border-white shadow-sm flex items-center justify-center font-bold text-2xl shrink-0">
                    <img x-show="photoPreview" :src="photoPreview" x-cloak alt="Preview foto profil" class="w-full h-full object-cover">
                    @if($user->profilePhotoUrl())
                    <img x-show="!photoPreview" src="{{ $user->profilePhotoUrl() }}" alt="Foto profil {{ $user->name }}" class="w-full h-full object-cover">
                    @else
                    <span x-show="!photoPreview">{{ $user->profileInitial() }}</span>
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <label for="profile_photo" class="block text-xs font-medium text-brandMuted">Ganti foto profil</label>
                    <input id="profile_photo" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"
                        @change="previewPhoto($event)"
                        class="mt-1 block w-full text-xs text-brandMuted file:mr-3 file:rounded-lg file:border-0 file:bg-green-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brandGreen hover:file:bg-green-100">
                    <p class="text-[11px] text-brandMuted mt-1">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
                    <x-input-error class="mt-1" :messages="$errors->get('profile_photo')" />

                    @if($user->profile_photo_path)
                    <label class="inline-flex items-center gap-2 mt-2 text-[11px] font-medium text-brandMuted cursor-pointer">
                        <input type="checkbox" name="remove_profile_photo" value="1" class="rounded border-gray-300 text-brandGreen focus:ring-brandGreen">
                        Hapus foto profil saat menyimpan
                    </label>
                    @endif
                </div>
            </div>
        </div>

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
