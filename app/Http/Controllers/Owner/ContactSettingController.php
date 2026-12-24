<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\AdminContact;
use App\Support\IndonesianPhone;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContactSettingController extends Controller
{
    public function edit()
    {
        $contact = AdminContact::resolve();

        return view('owner.contact-settings.edit', compact('contact'));
    }

    public function update(Request $request)
    {
        $httpsUrlRule = static function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || trim((string) $value) === '') {
                return;
            }

            if (AdminContact::sanitizeHttpsUrl($value) === null) {
                $fail('Tautan harus berupa URL HTTPS yang valid (diawali https://).');
            }
        };

        $validated = $request->validate([
            'whatsapp_number' => [
                'nullable',
                'string',
                'max:25',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || trim((string) $value) === '') {
                        return;
                    }

                    if (! IndonesianPhone::isValid((string) $value)) {
                        $fail('Nomor WhatsApp Admin tidak valid. Gunakan nomor seluler Indonesia (contoh: 081234567890).');
                    }
                },
            ],
            'whatsapp_greeting' => ['nullable', 'string', 'max:300'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'instagram_url' => ['nullable', 'string', 'max:255', $httpsUrlRule],
            'tiktok_url' => ['nullable', 'string', 'max:255', $httpsUrlRule],
            'threads_url' => ['nullable', 'string', 'max:255', $httpsUrlRule],
            'operational_hours' => ['required', 'string', 'max:120'],
            'recap_day_note' => ['nullable', 'string', 'max:120'],
            'response_note' => ['nullable', 'string', 'max:255'],
        ], [
            'operational_hours.required' => 'Jam operasional Admin wajib diisi.',
            'support_email.email' => 'Format alamat email Admin tidak valid.',
        ]);

        $normalizedPhone = isset($validated['whatsapp_number']) && trim((string) $validated['whatsapp_number']) !== ''
            ? IndonesianPhone::normalize((string) $validated['whatsapp_number'])
            : null;

        $normalizedEmail = isset($validated['support_email']) && trim((string) $validated['support_email']) !== ''
            ? strtolower(trim((string) $validated['support_email']))
            : null;

        $saved = AdminContact::saveValues([
            AdminContact::KEY_WHATSAPP_NUMBER => $normalizedPhone,
            AdminContact::KEY_WHATSAPP_GREETING => $validated['whatsapp_greeting'] ?? null,
            AdminContact::KEY_SUPPORT_EMAIL => $normalizedEmail,
            AdminContact::KEY_INSTAGRAM_URL => $validated['instagram_url'] ?? null,
            AdminContact::KEY_TIKTOK_URL => $validated['tiktok_url'] ?? null,
            AdminContact::KEY_THREADS_URL => $validated['threads_url'] ?? null,
            AdminContact::KEY_OPERATIONAL_HOURS => $validated['operational_hours'],
            AdminContact::KEY_RECAP_DAY_NOTE => $validated['recap_day_note'] ?? null,
            AdminContact::KEY_RESPONSE_NOTE => $validated['response_note'] ?? null,
        ], Auth::id());

        AuditLog::record(
            'contact_settings.updated',
            $saved['subject'],
            $saved['before'],
            $saved['after'],
            Auth::id(),
        );

        return redirect()
            ->route('owner.contact-settings.edit')
            ->with('success', 'Kanal kontak Admin berhasil diperbarui dan langsung tampil di halaman Informasi PO, Footer, serta Detail Pesanan.');
    }
}
