<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\IndonesianPhoneNumber;
use App\Rules\PersonName;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Profil akun admin yang sedang login.
 *
 * Admin hanya dapat mengubah namanya, nomor HP, dan password akunnya sendiri.
 * Email tidak dapat diubah karena dipakai sebagai identitas login.
 */
class ProfileController extends Controller
{
    public function __construct(
        protected ActivityLogService $activityLog,
    ) {}

    public function edit(): View
    {
        return view('admin.profile', [
            'admin' => Auth::user(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', new PersonName],
            'phone' => ['nullable', 'string', 'max:20', new IndonesianPhoneNumber],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
        ]);

        Auth::user()->update([
            'name' => trim($validated['name']),
            'phone' => IndonesianPhoneNumber::normalize($validated['phone'] ?? null),
        ]);

        $this->activityLog->record('admin.profile_updated', Auth::user()->name.' memperbarui data profilnya.');

        return back()->with('success', 'Profil admin berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'max:255',
                'confirmed',
                Password::min(8)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.mixed' => 'Password baru harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password baru harus mengandung angka.',
            'password.symbols' => 'Password baru harus mengandung simbol.',
        ]);

        $admin = Auth::user();

        if (! $admin->password || ! Hash::check($validated['current_password'], $admin->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini salah.',
            ]);
        }

        if (Hash::check($validated['password'], $admin->password)) {
            throw ValidationException::withMessages([
                'password' => 'Password baru tidak boleh sama dengan password saat ini.',
            ]);
        }

        $admin->update([
            'password' => $validated['password'],
        ]);

        $this->activityLog->record('admin.password_changed', $admin->name.' mengganti password akunnya.');

        // Regenerasi session setelah kredensial berubah.
        $request->session()->regenerate();

        return back()->with('success', 'Password admin berhasil diubah.');
    }
}
