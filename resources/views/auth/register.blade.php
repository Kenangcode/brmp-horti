<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - BRMP Hortikultura</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brandBg: '#F8FAFC',
                        brandCard: '#FFFFFF',
                        brandGreen: '#2E6C31',
                        brandBlue: '#153987',
                        brandYellow: '#EBC815',
                        brandText: '#1F2937',
                        brandMuted: '#6B7280',
                        brandBorder: '#E5E7EB',
                        brandAlert: '#DC2626'
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        body { background-color: #F8FAFC; color: #1F2937; }
        .auth-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 20px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
        }
        @media (max-width: 640px) {
            input:not([type=checkbox]):not([type=radio]), select, textarea { font-size: 16px; }
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 font-sans antialiased">

    <div class="w-full max-w-md my-8">
        
        <!-- Logo & Header Branding -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-white shadow-md mb-4 p-2 border border-brandBorder">
                <img src="{{ asset('images/logo-brmp.png') }}" alt="Logo BRMP" class="w-full h-full object-contain">
            </div>
            <h1 class="text-2xl font-bold text-brandText">Pendaftaran Akun</h1>
            <p class="text-sm text-brandMuted mt-1">Gabung ke Sistem Pemantauan BRMP Hortikultura</p>
        </div>

        <!-- Card Register Form -->
        <div class="auth-card p-5 sm:p-8">
            <form method="POST" action="{{ route('register') }}">
                @csrf

                <!-- Name -->
                <div class="mb-4">
                    <label for="name" class="block text-sm font-semibold text-brandText mb-2">Nama Lengkap</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-brandMuted">
                            <i class="fa-solid fa-user text-sm"></i>
                        </span>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                            class="w-full pl-10 pr-4 py-3 bg-brandBg border border-brandBorder rounded-xl text-base sm:text-sm text-brandText focus:outline-none focus:border-brandGreen focus:ring-1 focus:ring-brandGreen transition"
                            placeholder="Nama Lengkap Anda">
                    </div>
                    @error('name')
                        <p class="text-xs text-brandAlert mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email Address -->
                <div class="mb-4">
                    <label for="email" class="block text-sm font-semibold text-brandText mb-2">Email Instansi</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-brandMuted">
                            <i class="fa-solid fa-envelope text-sm"></i>
                        </span>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                            class="w-full pl-10 pr-4 py-3 bg-brandBg border border-brandBorder rounded-xl text-base sm:text-sm text-brandText focus:outline-none focus:border-brandGreen focus:ring-1 focus:ring-brandGreen transition"
                            placeholder="nama@brmp.go.id">
                    </div>
                    @error('email')
                        <p class="text-xs text-brandAlert mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password -->
                <div class="mb-4">
                    <label for="password" class="block text-sm font-semibold text-brandText mb-2">Kata Sandi</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-brandMuted">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input id="password" type="password" name="password" required autocomplete="new-password"
                            class="w-full pl-10 pr-4 py-3 bg-brandBg border border-brandBorder rounded-xl text-base sm:text-sm text-brandText focus:outline-none focus:border-brandGreen focus:ring-1 focus:ring-brandGreen transition"
                            placeholder="••••••••">
                    </div>
                    @error('password')
                        <p class="text-xs text-brandAlert mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Confirm Password -->
                <div class="mb-6">
                    <label for="password_confirmation" class="block text-sm font-semibold text-brandText mb-2">Konfirmasi Kata Sandi</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-brandMuted">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                            class="w-full pl-10 pr-4 py-3 bg-brandBg border border-brandBorder rounded-xl text-base sm:text-sm text-brandText focus:outline-none focus:border-brandGreen focus:ring-1 focus:ring-brandGreen transition"
                            placeholder="••••••••">
                    </div>
                    @error('password_confirmation')
                        <p class="text-xs text-brandAlert mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full min-h-12 py-3 bg-brandGreen hover:bg-opacity-90 text-white font-semibold rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                    <span>Daftar Akun</span>
                    <i class="fa-solid fa-user-plus text-xs"></i>
                </button>
            </form>

            <!-- Opsi kembali ke Login -->
            <div class="mt-6 text-center border-t border-brandBorder pt-5">
                <p class="text-sm text-brandMuted">
                    Sudah punya akun? 
                    <a href="{{ route('login') }}" class="text-brandBlue font-semibold hover:underline ml-1">Masuk di sini</a>
                </p>
            </div>

        </div>

    </div>

</body>
</html>