<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PortalAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class AdminProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->getKey())],
            'profile_photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'new_password' => [
                'nullable',
                'string',
                'min:8',
                'regex:/^(?=.*[0-9])(?=.*[^A-Za-z0-9]).+$/',
                'confirmed',
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if (is_string($value) && $value !== '' && Hash::check($value, $user->password)) {
                        $fail('Password baru tidak boleh sama dengan password saat ini.');
                    }
                },
            ],
        ], [
            'profile_photo.image' => 'Foto profil harus berupa gambar.',
            'profile_photo.mimes' => 'Foto profil harus berupa berkas JPG, PNG, atau WebP.',
            'profile_photo.max' => 'Ukuran foto profil maksimal 2 MB.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.regex' => 'Password baru harus mengandung minimal 1 angka dan 1 simbol.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (! PortalAccess::allows($validated['email'])) {
            throw ValidationException::withMessages([
                'email' => 'Email harus terdaftar dalam daftar akses portal.',
            ]);
        }

        $photoPath = null;

        if ($request->hasFile('profile_photo')) {
            $photoPath = $request->file('profile_photo')->store('profile-photos', 'public');

            if ($photoPath === false) {
                throw new RuntimeException('Berkas unggahan gagal disimpan.');
            }
        }

        $previousPhotoPath = $user->profile_photo_path;

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'profile_photo_path' => $photoPath ?? $user->profile_photo_path,
        ]);

        if (! empty($validated['new_password'])) {
            $user->password = $validated['new_password'];
        }

        $user->save();

        if ($photoPath !== null && $previousPhotoPath !== null && $previousPhotoPath !== $photoPath) {
            Storage::disk('public')->delete($previousPhotoPath);
        }

        return redirect()
            ->route('admin.profile.edit')
            ->with('status', 'Profil berhasil diperbarui.');
    }
}
