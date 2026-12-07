<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BRMP Hortikultura</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brandBg: '#F8FAFC',
                        brandCard: '#FFFFFF',
                        brandGreen: '#2E6C31',     /* Hijau logo BRMP */
                        brandBlue: '#153987',      /* Biru logo Hortikultura */
                        brandYellow: '#EBC815',    /* Kuning emblem */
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
        .login-card {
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

    <div class="w-full max-w-md">
        
        <!-- Logo BRMP pada halaman Login -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-white shadow-md mb-4 p-2 border border-brandBorder">
                <img src="{{ asset('images/logo-brmp.png') }}" alt="Logo BRMP" class="w-full h-full object-contain">
            </div>
            <h1 class="text-2xl font-bold text-brandText">BRMP Hortikultura</h1>
            <p class="text-sm text-brandMuted mt-1">Sistem Pemantauan Irigasi & Sensor Lahan</p>
        </div>

        <!-- Card Login Form -->
        <div class="login-card p-5 sm:p-8">
            
            <!-- Session Status (Jika ada notifikasi sukses) -->
            @if (session('status'))
                <div class="mb-4 text-sm font-medium text-green-600 bg-green-50 p-3 rounded-lg border border-green-200">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <!-- Email Address -->
                <div class="mb-5">
                    <label for="email" class="block text-sm font-semibold text-brandText mb-2">Email Instansi</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-brandMuted">
                            <i class="fa-solid fa-envelope text-sm"></i>
                        </span>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                            class="w-full pl-10 pr-4 py-3 bg-brandBg border border-brandBorder rounded-xl text-base sm:text-sm text-brandText focus:outline-none focus:border-brandGreen focus:ring-1 focus:ring-brandGreen transition"
                            placeholder="nama@brmp.go.id">
                    </div>
                    @error('email')
                        <p class="text-xs text-brandAlert mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password -->
                <div class="mb-5">
                    <div class="flex justify-between items-center mb-2">
                        <label for="password" class="block text-sm font-semibold text-brandText">Kata Sandi</label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="text-xs text-brandBlue hover:underline font-medium"></a>
                        @endif
                    </div>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-brandMuted">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                            class="w-full pl-10 pr-4 py-3 bg-brandBg border border-brandBorder rounded-xl text-base sm:text-sm text-brandText focus:outline-none focus:border-brandGreen focus:ring-1 focus:ring-brandGreen transition"
                            placeholder="••••••••">
                    </div>
                    @error('password')
                        <p class="text-xs text-brandAlert mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between mb-6">
                    <label for="remember_me" class="flex items-center cursor-pointer">
                        <input id="remember_me" type="checkbox" name="remember" class="w-4 h-4 text-brandGreen border-brandBorder rounded focus:ring-brandGreen">
                        <span class="ml-2 text-sm text-brandMuted">Ingat saya</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full min-h-12 py-3 bg-brandGreen hover:bg-opacity-90 text-white font-semibold rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                    <span>Masuk ke Dashboard</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>
            </form>

            <!-- Opsi ke halaman pendaftaran -->
            <div class="mt-6 text-center border-t border-brandBorder pt-5">
                <p class="text-sm text-brandMuted">
                    Belum punya akun? 
                    <a href="{{ url('/login') }}" class="text-brandBlue font-semibold hover:underline ml-1">Hubungi Admin BRMP.</a>
                </p>
            </div>

        </div>

        <!-- Footer Kecil -->
        <p class="text-center text-xs text-brandMuted mt-8">
            &copy; 2026 BRMP Hortikultura. All rights reserved.
        </p>

    </div>

</body>
</html>