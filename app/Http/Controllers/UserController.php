<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Kelola akun pengguna. Hanya dapat diakses oleh role admin.
 *
 * Admin dapat membuat akun baru dengan role Petugas Lapangan, mengubah data
 * akun, mengganti role, mereset kata sandi, dan menghapus akun.
 */
class UserController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.index');
    }

    /**
     * Buat akun baru. Sesuai kebutuhan, akun baru selalu ber-role Petugas Lapangan.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [], [
            'name' => 'nama',
            'password' => 'kata sandi',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_PETUGAS_LAPANGAN,
        ]);

        // Akun buatan admin langsung aktif agar bisa login tanpa verifikasi email.
        $user->forceFill(['email_verified_at' => now()])->save();

        return redirect()
            ->route('admin.index')
            ->with('success', "Akun Petugas Lapangan \"{$validated['name']}\" berhasil dibuat.");
    }

    /**
     * Perbarui nama, email, role, dan (opsional) kata sandi akun.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ], [], [
            'name' => 'nama',
            'password' => 'kata sandi',
        ]);

        if ($user->is($request->user()) && $validated['role'] !== User::ROLE_ADMIN) {
            return back()
                ->withErrors(['role' => 'Anda tidak dapat mengubah role akun sendiri dari Admin ke Petugas Lapangan.'])
                ->withInput();
        }

        if ($user->isAdmin()
            && $validated['role'] !== User::ROLE_ADMIN
            && User::where('role', User::ROLE_ADMIN)->count() === 1) {
            return back()
                ->withErrors(['role' => 'Sistem harus memiliki minimal satu akun Admin.'])
                ->withInput();
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];

        if (! empty($validated['password'] ?? null)) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()
            ->route('admin.index')
            ->with('success', "Akun \"{$user->name}\" berhasil diperbarui.");
    }

    /**
     * Hapus akun. Akun sendiri dan admin terakhir tidak boleh dihapus.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun sendiri.']);
        }

        if ($user->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() === 1) {
            return back()->withErrors(['user' => 'Sistem harus memiliki minimal satu akun Admin.']);
        }

        $name = $user->name;
        $photo = $user->profile_photo_path;
        $user->delete();

        if ($photo) {
            Storage::disk('public')->delete($photo);
        }

        return redirect()
            ->route('admin.index')
            ->with('success', "Akun \"{$name}\" berhasil dihapus.");
    }
}
