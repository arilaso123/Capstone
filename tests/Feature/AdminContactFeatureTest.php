<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\PoPeriod;
use App\Models\StoreSetting;
use App\Models\User;
use App\Support\AdminContact;
use Database\Seeders\ContactSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminContactFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role).' Uji Kontak',
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => $role,
        ]);
    }

    public function test_only_owner_can_access_and_update_admin_contact_settings(): void
    {
        $customer = $this->createUser(User::ROLE_CUSTOMER, 'cust.contact@uyuyjastip.test');
        $admin = $this->createUser(User::ROLE_ADMIN, 'admin.contact@uyuyjastip.test');
        $owner = $this->createUser(User::ROLE_OWNER, 'owner.contact@uyuyjastip.test');

        $this->get(route('owner.contact-settings.edit'))->assertRedirect(route('login'));
        $this->put(route('owner.contact-settings.update'), [])->assertRedirect(route('login'));

        $this->actingAs($customer)->get(route('owner.contact-settings.edit'))->assertForbidden();
        $this->actingAs($customer)->put(route('owner.contact-settings.update'), ['operational_hours' => 'Test'])->assertForbidden();

        $this->actingAs($admin)->get(route('owner.contact-settings.edit'))->assertForbidden();
        $this->actingAs($admin)->put(route('owner.contact-settings.update'), ['operational_hours' => 'Test'])->assertForbidden();

        $this->actingAs($owner)
            ->get(route('owner.contact-settings.edit'))
            ->assertOk()
            ->assertSee('Pengaturan kontak Admin');
    }

    public function test_owner_can_update_contact_settings_and_render_across_po_info_footer_and_order_detail(): void
    {
        $owner = $this->createUser(User::ROLE_OWNER, 'owner.save@uyuyjastip.test');
        $customerUser = $this->createUser(User::ROLE_CUSTOMER, 'cust.order@uyuyjastip.test');
        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'full_name' => 'Pelanggan Order',
            'phone_number' => '081211112222',
            'default_address' => 'Jl. Asia Afrika No. 8',
            'city' => 'Bandung',
        ]);
        $po = PoPeriod::create([
            'name' => 'PO Batch Kontak',
            'start_date' => now('Asia/Jakarta')->toDateString(),
            'end_date' => now('Asia/Jakarta')->addDays(5)->toDateString(),
            'status' => PoPeriod::STATUS_OPEN,
            'created_by' => $owner->id,
        ]);
        $order = Order::create([
            'order_number' => 'UJ-CONTACT-001',
            'customer_id' => $customer->id,
            'po_period_id' => $po->id,
            'total_amount' => 125000,
            'status' => Order::STATUS_WAITING_PAYMENT,
            'recipient_name' => $customer->full_name,
            'recipient_phone' => $customer->phone_number,
            'shipping_address' => 'Jl. Asia Afrika No. 8, Bandung',
        ]);

        $response = $this->actingAs($owner)->put(route('owner.contact-settings.update'), [
            'whatsapp_number' => '+62 812-3456-7890',
            'whatsapp_greeting' => 'Halo Admin Uyuy, mau tanya parfum.',
            'support_email' => 'CS@UyuyJastip.ID',
            'instagram_url' => 'https://www.instagram.com/uyuyjastip.official',
            'tiktok_url' => 'https://www.tiktok.com/@uyuyjastip.official',
            'threads_url' => 'https://www.threads.net/@uyuyjastip.official',
            'operational_hours' => 'Selasa – Minggu, 09.00 – 19.00 WIB',
            'recap_day_note' => 'Senin: Rekapitulasi In Parfume',
            'response_note' => 'Dibalas maksimal 1x24 jam kerja.',
        ]);

        $response->assertRedirect(route('owner.contact-settings.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('store_settings', [
            'key' => AdminContact::KEY_WHATSAPP_NUMBER,
            'value' => '081234567890',
            'updated_by' => $owner->id,
        ]);
        $this->assertDatabaseHas('store_settings', [
            'key' => AdminContact::KEY_SUPPORT_EMAIL,
            'value' => 'cs@uyuyjastip.id',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'contact_settings.updated',
            'actor_id' => $owner->id,
        ]);

        // Public PO Info & Footer reflect saved contact channels immediately
        $this->get(route('po.info'))
            ->assertOk()
            ->assertDontSee('Kanal kontak Admin belum dikonfigurasi.')
            ->assertSee('https://wa.me/6281234567890?text=Halo%20Admin%20Uyuy%2C%20mau%20tanya%20parfum.', false)
            ->assertSee('0812-3456-7890')
            ->assertSee('https://www.instagram.com/uyuyjastip.official', false)
            ->assertSee('https://www.tiktok.com/@uyuyjastip.official', false)
            ->assertSee('https://www.threads.net/@uyuyjastip.official', false)
            ->assertSee('mailto:cs@uyuyjastip.id', false)
            ->assertSee('Senin: Rekapitulasi In Parfume')
            ->assertSee('Dibalas maksimal 1x24 jam kerja.');

        // Customer order detail renders pre-filled WhatsApp inquiry link with order number
        $this->actingAs($customerUser)
            ->get(route('customer.orders.show', $order->id))
            ->assertOk()
            ->assertSee('Hubungi Admin via WhatsApp')
            ->assertSee('https://wa.me/6281234567890?text=', false)
            ->assertSee('UJ-CONTACT-001', false);
    }

    public function test_validation_rejects_invalid_phone_email_and_non_https_urls(): void
    {
        $owner = $this->createUser(User::ROLE_OWNER, 'owner.invalid@uyuyjastip.test');

        $this->actingAs($owner)
            ->from(route('owner.contact-settings.edit'))
            ->put(route('owner.contact-settings.update'), [
                'whatsapp_number' => '12345',
                'support_email' => 'bukan-email',
                'instagram_url' => 'javascript:alert(1)',
                'tiktok_url' => 'http://tiktok.com/@insecure',
                'threads_url' => 'not-a-url',
                'operational_hours' => '',
            ])
            ->assertRedirect(route('owner.contact-settings.edit'))
            ->assertSessionHasErrors([
                'whatsapp_number',
                'support_email',
                'instagram_url',
                'tiktok_url',
                'threads_url',
                'operational_hours',
            ]);

        $this->assertSame(0, StoreSetting::count());
    }

    public function test_contact_setting_seeder_populates_defaults_idempotently(): void
    {
        $this->seed(ContactSettingSeeder::class);

        $contact = AdminContact::resolve();
        $this->assertTrue($contact['has_any_channel']);
        $this->assertSame('081223456789', $contact['whatsapp_number']);
        $this->assertNotNull($contact['whatsapp_url']);
        $this->assertSame('admin@uyuyjastip.id', $contact['support_email']);

        // Updating WhatsApp manually and re-running seeder must NOT overwrite Owner's value.
        StoreSetting::where('key', AdminContact::KEY_WHATSAPP_NUMBER)->update(['value' => '081999888777']);
        $this->seed(ContactSettingSeeder::class);

        $this->assertSame('081999888777', AdminContact::resolve()['whatsapp_number']);
    }
}
