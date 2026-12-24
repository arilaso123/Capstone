<?php

namespace App\Support;

use App\Models\StoreSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class AdminContact
{
    public const CACHE_KEY = 'store_settings.admin_contact';

    public const KEY_WHATSAPP_NUMBER = 'contact_whatsapp_number';

    public const KEY_WHATSAPP_GREETING = 'contact_whatsapp_greeting';

    public const KEY_SUPPORT_EMAIL = 'contact_support_email';

    public const KEY_INSTAGRAM_URL = 'contact_instagram_url';

    public const KEY_TIKTOK_URL = 'contact_tiktok_url';

    public const KEY_THREADS_URL = 'contact_threads_url';

    public const KEY_OPERATIONAL_HOURS = 'contact_operational_hours';

    public const KEY_RECAP_DAY_NOTE = 'contact_recap_day_note';

    public const KEY_RESPONSE_NOTE = 'contact_response_note';

    public const DEFAULT_OPERATIONAL_HOURS = 'Selasa – Minggu, 09.00 – 19.00 WIB';

    public const DEFAULT_RECAP_DAY_NOTE = 'Senin: Rekapitulasi vendor';

    public const DEFAULT_WHATSAPP_GREETING = 'Halo Admin Uyuy Jastip, saya ingin bertanya mengenai pre-order parfum.';

    public const DEFAULT_RESPONSE_NOTE = 'Pesan di luar jam operasional akan dibalas pada hari kerja berikutnya.';

    /** @return array<int, string> */
    public static function keys(): array
    {
        return [
            self::KEY_WHATSAPP_NUMBER,
            self::KEY_WHATSAPP_GREETING,
            self::KEY_SUPPORT_EMAIL,
            self::KEY_INSTAGRAM_URL,
            self::KEY_TIKTOK_URL,
            self::KEY_THREADS_URL,
            self::KEY_OPERATIONAL_HOURS,
            self::KEY_RECAP_DAY_NOTE,
            self::KEY_RESPONSE_NOTE,
        ];
    }

    /**
     * Load raw contact settings from database with short-lived caching.
     *
     * @return array<string, string|null>
     */
    public static function storedValues(): array
    {
        try {
            if (! Schema::hasTable('store_settings')) {
                return [];
            }

            /** @var array<string, string|null> $values */
            $values = Cache::remember(self::CACHE_KEY, now()->addMinutes(5), function (): array {
                return StoreSetting::query()
                    ->whereIn('key', self::keys())
                    ->pluck('value', 'key')
                    ->all();
            });

            return is_array($values) ? $values : [];
        } catch (Throwable) {
            return [];
        }
    }

    public static function clearCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // Ignore cache backend errors during non-fatal invalidation.
        }
    }

    /**
     * Persist contact settings atomically and return [before, after, anchorModel].
     *
     * @param  array<string, string|null>  $payload
     * @return array{before: array<string, string|null>, after: array<string, string|null>, subject: StoreSetting}
     */
    public static function saveValues(array $payload, ?int $actorId = null): array
    {
        $result = DB::transaction(function () use ($payload, $actorId): array {
            $existing = StoreSetting::query()
                ->whereIn('key', self::keys())
                ->lockForUpdate()
                ->get()
                ->keyBy('key');

            $before = [];
            $after = [];
            $subject = null;

            foreach (self::keys() as $key) {
                $before[$key] = $existing->get($key)?->value;
                $rawValue = $payload[$key] ?? null;
                $normalized = is_string($rawValue) ? trim($rawValue) : null;
                $value = $normalized === '' ? null : $normalized;

                $record = StoreSetting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $value, 'updated_by' => $actorId],
                );
                $after[$key] = $record->value;
                $subject ??= $record;
            }

            return [
                'before' => $before,
                'after' => $after,
                'subject' => $subject,
            ];
        });

        self::clearCache();

        return $result;
    }

    /**
     * Resolve sanitized, ready-to-render admin contact channels and operational schedule.
     *
     * @return array{
     *     whatsapp_number: string|null,
     *     whatsapp_display: string|null,
     *     whatsapp_url: string|null,
     *     whatsapp_greeting: string,
     *     support_email: string|null,
     *     instagram_url: string|null,
     *     tiktok_url: string|null,
     *     threads_url: string|null,
     *     operational_hours: string,
     *     recap_day_note: string,
     *     response_note: string,
     *     channels: array<string, array{label: string, icon: string, url: string, handle: string|null}>,
     *     has_any_channel: bool,
     * }
     */
    public static function resolve(): array
    {
        $db = self::storedValues();

        $greeting = self::nonEmptyString($db[self::KEY_WHATSAPP_GREETING] ?? null)
            ?? self::DEFAULT_WHATSAPP_GREETING;

        $operationalHours = self::nonEmptyString($db[self::KEY_OPERATIONAL_HOURS] ?? null)
            ?? self::DEFAULT_OPERATIONAL_HOURS;

        $recapDayNote = self::nonEmptyString($db[self::KEY_RECAP_DAY_NOTE] ?? null)
            ?? self::DEFAULT_RECAP_DAY_NOTE;

        $responseNote = self::nonEmptyString($db[self::KEY_RESPONSE_NOTE] ?? null)
            ?? self::DEFAULT_RESPONSE_NOTE;

        // WhatsApp: prefer validated DB phone number; fall back to config('jastip.social.whatsapp') if DB key not explicitly managed.
        $whatsappNumber = null;
        $whatsappDisplay = null;
        $whatsappUrl = null;

        if (array_key_exists(self::KEY_WHATSAPP_NUMBER, $db)) {
            $rawPhone = self::nonEmptyString($db[self::KEY_WHATSAPP_NUMBER]);
            if ($rawPhone !== null && IndonesianPhone::isValid($rawPhone)) {
                $whatsappNumber = IndonesianPhone::normalize($rawPhone);
                $whatsappDisplay = self::formatDisplayPhone($whatsappNumber);
                $whatsappUrl = self::buildWhatsAppUrl($whatsappNumber, $greeting);
            }
        } else {
            $configWa = self::sanitizeHttpsUrl(config('jastip.social.whatsapp'));
            if ($configWa !== null) {
                $whatsappUrl = $configWa;
            }
        }

        $supportEmail = null;
        if (array_key_exists(self::KEY_SUPPORT_EMAIL, $db)) {
            $rawEmail = self::nonEmptyString($db[self::KEY_SUPPORT_EMAIL]);
            if ($rawEmail !== null && filter_var($rawEmail, FILTER_VALIDATE_EMAIL) !== false) {
                $supportEmail = strtolower($rawEmail);
            }
        }

        $instagramUrl = self::resolveChannelUrl($db, self::KEY_INSTAGRAM_URL, 'jastip.social.instagram');
        $tiktokUrl = self::resolveChannelUrl($db, self::KEY_TIKTOK_URL, 'jastip.social.tiktok');
        $threadsUrl = self::resolveChannelUrl($db, self::KEY_THREADS_URL, 'jastip.social.threads');

        $channels = [];
        if ($whatsappUrl !== null) {
            $channels['whatsapp'] = [
                'label' => 'WhatsApp',
                'icon' => 'bi-whatsapp',
                'url' => $whatsappUrl,
                'handle' => $whatsappDisplay,
            ];
        }
        if ($instagramUrl !== null) {
            $channels['instagram'] = [
                'label' => 'Instagram',
                'icon' => 'bi-instagram',
                'url' => $instagramUrl,
                'handle' => self::extractHandle($instagramUrl),
            ];
        }
        if ($tiktokUrl !== null) {
            $channels['tiktok'] = [
                'label' => 'TikTok',
                'icon' => 'bi-tiktok',
                'url' => $tiktokUrl,
                'handle' => self::extractHandle($tiktokUrl),
            ];
        }
        if ($threadsUrl !== null) {
            $channels['threads'] = [
                'label' => 'Threads',
                'icon' => 'bi-threads',
                'url' => $threadsUrl,
                'handle' => self::extractHandle($threadsUrl),
            ];
        }

        return [
            'whatsapp_number' => $whatsappNumber,
            'whatsapp_display' => $whatsappDisplay,
            'whatsapp_url' => $whatsappUrl,
            'whatsapp_greeting' => $greeting,
            'support_email' => $supportEmail,
            'instagram_url' => $instagramUrl,
            'tiktok_url' => $tiktokUrl,
            'threads_url' => $threadsUrl,
            'operational_hours' => $operationalHours,
            'recap_day_note' => $recapDayNote,
            'response_note' => $responseNote,
            'channels' => $channels,
            'has_any_channel' => $channels !== [] || $supportEmail !== null,
        ];
    }

    /**
     * Build a pre-filled WhatsApp support link for a specific order number when WhatsApp is configured.
     */
    public static function orderInquiryUrl(string $orderNumber): ?string
    {
        $contact = self::resolve();
        $message = sprintf(
            'Halo Admin Uyuy Jastip, saya ingin menanyakan pesanan #%s.',
            trim($orderNumber),
        );

        if ($contact['whatsapp_number'] !== null) {
            return self::buildWhatsAppUrl($contact['whatsapp_number'], $message);
        }

        if ($contact['whatsapp_url'] !== null) {
            $separator = str_contains($contact['whatsapp_url'], '?') ? '&' : '?';

            return $contact['whatsapp_url'].$separator.'text='.rawurlencode($message);
        }

        return null;
    }

    public static function sanitizeHttpsUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($trimmed);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if ($scheme !== 'https' || $host === '' || ! str_contains($host, '.')) {
            return null;
        }

        return $trimmed;
    }

    public static function buildWhatsAppUrl(string $normalizedLocalPhone, ?string $message = null): string
    {
        $international = '62'.substr(IndonesianPhone::normalize($normalizedLocalPhone), 1);
        $base = 'https://wa.me/'.$international;

        $text = self::nonEmptyString($message);
        if ($text === null) {
            return $base;
        }

        return $base.'?text='.rawurlencode($text);
    }

    public static function formatDisplayPhone(string $normalizedLocalPhone): string
    {
        $digits = preg_replace('/\D+/', '', $normalizedLocalPhone) ?? $normalizedLocalPhone;
        if (strlen($digits) >= 10) {
            return substr($digits, 0, 4).'-'.substr($digits, 4, 4).'-'.substr($digits, 8);
        }

        return $digits;
    }

    /** @param array<string, string|null> $db */
    private static function resolveChannelUrl(array $db, string $dbKey, string $configKey): ?string
    {
        if (array_key_exists($dbKey, $db)) {
            return self::sanitizeHttpsUrl($db[$dbKey]);
        }

        return self::sanitizeHttpsUrl(config($configKey));
    }

    private static function nonEmptyString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function extractHandle(string $url): ?string
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        if ($path === '') {
            return null;
        }

        $segment = explode('/', $path)[0];
        if ($segment === '') {
            return null;
        }

        return str_starts_with($segment, '@') ? $segment : '@'.$segment;
    }
}
