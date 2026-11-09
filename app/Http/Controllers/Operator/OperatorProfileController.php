<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class OperatorProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('operator.profile', [
            'user' => $user,
            'organization' => $user->organization,
            'requiresCompletion' => $user->profile_completed_at === null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $requiresCompletion = $user->profile_completed_at === null;

        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'organization_name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->getKey())],
            'profile_description' => ['required', 'string', 'max:2000'],
            'profile_photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'organization_category' => ['nullable', 'string', Rule::in([
                'Organisasi',
                'Pemerintahan',
                'Sekretariat',
                'Inspektorat',
                'Unsur Badan',
                'Unsur Dinas',
            ])],
            'head_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'website' => ['nullable', 'url', 'regex:/^https?:\/\//i', 'max:255'],
            'organization_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'digits_between:1,50'],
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
            'profile_description.required' => 'Deskripsi profil wajib diisi.',
            'profile_photo.image' => 'Foto profil harus berupa gambar.',
            'profile_photo.mimes' => 'Foto profil harus berupa berkas JPG, PNG, atau WebP.',
            'profile_photo.max' => 'Ukuran foto profil maksimal 2 MB.',
            'organization_category.in' => 'Kategori OPD tidak valid.',
            'phone.digits_between' => 'Telepon OPD hanya boleh berisi angka.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.regex' => 'Password baru harus mengandung minimal 1 angka dan 1 simbol.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $photoPath = null;

        if ($request->hasFile('profile_photo')) {
            $photoPath = $request->file('profile_photo')->store('profile-photos', 'public');

            if ($photoPath === false) {
                throw new RuntimeException('Berkas unggahan gagal disimpan.');
            }
        }

        $previousPhotoPath = $user->profile_photo_path;

        DB::transaction(function () use ($user, $validated, $photoPath): void {
            $user->fill([
                'email' => $validated['email'],
                'profile_description' => $validated['profile_description'],
                'profile_photo_path' => $photoPath ?? $user->profile_photo_path,
            ]);

            $user->profile_completed_at ??= now();

            if (! empty($validated['new_password'])) {
                $user->password = $validated['new_password'];
                $user->password_visible = $validated['new_password'];
            }

            $user->save();
            $organizationAttributes = [
                'description' => $validated['profile_description'],
                'organization_category' => $validated['organization_category'] ?? null,
                'head_name' => $validated['head_name'] ?? null,
                'address' => $validated['address'] ?? null,
                'website' => $validated['website'] ?? null,
                'organization_email' => $validated['organization_email'] ?? null,
                'phone' => $validated['phone'] ?? null,
            ];
            if (array_key_exists('organization_name', $validated)) {
                $organizationAttributes['name'] = $validated['organization_name'];
            }
            $user->organization?->update($organizationAttributes);
        });

        if ($photoPath !== null && $previousPhotoPath !== null && $previousPhotoPath !== $photoPath) {
            Storage::disk('public')->delete($previousPhotoPath);
        }

        if ($requiresCompletion) {
            return to_route('operator.dashboard')
                ->with('status', 'Profil berhasil disimpan.');
        }

        return to_route('operator.profile.edit')
            ->with('status', 'Profil berhasil diperbarui.');
    }
}
