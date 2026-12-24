<?php

namespace Database\Seeders;

use App\Models\StoreSetting;
use App\Support\AdminContact;
use Illuminate\Database\Seeder;

class ContactSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            AdminContact::KEY_WHATSAPP_NUMBER => '081223456789',
            AdminContact::KEY_WHATSAPP_GREETING => AdminContact::DEFAULT_WHATSAPP_GREETING,
            AdminContact::KEY_SUPPORT_EMAIL => 'admin@uyuyjastip.id',
            AdminContact::KEY_INSTAGRAM_URL => 'https://www.instagram.com/uyuyjastip',
            AdminContact::KEY_TIKTOK_URL => 'https://www.tiktok.com/@uyuyjastip',
            AdminContact::KEY_THREADS_URL => 'https://www.threads.net/@uyuyjastip',
            AdminContact::KEY_OPERATIONAL_HOURS => AdminContact::DEFAULT_OPERATIONAL_HOURS,
            AdminContact::KEY_RECAP_DAY_NOTE => AdminContact::DEFAULT_RECAP_DAY_NOTE,
            AdminContact::KEY_RESPONSE_NOTE => AdminContact::DEFAULT_RESPONSE_NOTE,
        ];

        foreach ($defaults as $key => $value) {
            StoreSetting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }

        AdminContact::clearCache();
    }
}
