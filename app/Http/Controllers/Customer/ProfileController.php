<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Support\IndonesianPhone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = Auth::user();
        $customer = $user->customer;

        return view('customer.profile', compact('user', 'customer'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone_number' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || ! IndonesianPhone::isValid($value)) {
                        $fail('Format nomor WhatsApp tidak valid. Gunakan nomor Indonesia (contoh: 081234567890).');
                    }
                },
            ],
            'default_address' => ['required', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'digits:5'],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'phone_number.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'default_address.required' => 'Alamat pengiriman default wajib diisi.',
            'city.required' => 'Kota / Kabupaten wajib diisi.',
            'postal_code.digits' => 'Kode pos harus terdiri dari 5 digit angka.',
        ]);

        $user = Auth::user();
        $normalizedPhone = IndonesianPhone::normalize($validated['phone_number']);

        DB::transaction(function () use ($user, $validated, $normalizedPhone): void {
            $user->update([
                'name' => $validated['full_name'],
            ]);

            Customer::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'full_name' => $validated['full_name'],
                    'phone_number' => $normalizedPhone,
                    'default_address' => $validated['default_address'],
                    'city' => $validated['city'],
                    'postal_code' => $validated['postal_code'] ?: null,
                ]
            );
        });

        return redirect()->route('customer.profile.edit')
            ->with('success', 'Profil dan alamat pengiriman Anda berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        $user = Auth::user();
        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        AuditLog::record('user.password_updated', $user, null, [
            'updated_at' => now('Asia/Jakarta')->toIso8601String(),
        ]);

        $request->session()->regenerate();

        if (config('session.driver') === 'database' && Schema::hasTable((string) config('session.table', 'sessions'))) {
            DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return redirect()->route('customer.profile.edit')
            ->with('success', 'Kata sandi akun Anda berhasil diperbarui.');
    }
}
