<?php

namespace Tests\Feature;

use App\Models\PoPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PoInfoScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function createOwner(): User
    {
        return User::create([
            'name' => 'Owner Jadwal',
            'email' => 'owner.schedule@uyuyjastip.test',
            'password' => Hash::make('Password123!'),
            'role' => User::ROLE_OWNER,
        ]);
    }

    public function test_po_info_shows_upcoming_po_scheduled_by_owner_when_no_active_po(): void
    {
        $owner = $this->createOwner();
        $today = now('Asia/Jakarta');

        PoPeriod::create([
            'name' => 'PO Parfum NATARU',
            'start_date' => $today->copy()->addDay()->toDateString(),
            'end_date' => $today->copy()->addDays(7)->toDateString(),
            'status' => PoPeriod::STATUS_OPEN,
            'notes' => 'Edisi spesial akhir tahun.',
            'created_by' => $owner->id,
        ]);
        PoPeriod::clearActiveCache();

        $this->get(route('po.info'))
            ->assertOk()
            ->assertSee('JADWAL PO BERIKUTNYA')
            ->assertSee('PO Parfum NATARU')
            ->assertSee('Terjadwal')
            ->assertSee('Dimulai besok')
            ->assertSee('Edisi spesial akhir tahun.')
            ->assertDontSee('Jadwal berikutnya belum tersedia');
    }

    public function test_po_info_lists_additional_upcoming_periods_alongside_active_po(): void
    {
        $owner = $this->createOwner();
        $today = now('Asia/Jakarta');

        PoPeriod::create([
            'name' => 'PO Sedang Berlangsung',
            'start_date' => $today->copy()->subDay()->toDateString(),
            'end_date' => $today->copy()->addDays(3)->toDateString(),
            'status' => PoPeriod::STATUS_OPEN,
            'created_by' => $owner->id,
        ]);

        PoPeriod::create([
            'name' => 'PO Batch Berikutnya',
            'start_date' => $today->copy()->addDays(7)->toDateString(),
            'end_date' => $today->copy()->addDays(14)->toDateString(),
            'status' => PoPeriod::STATUS_CLOSED,
            'notes' => 'Batch reguler pekan depan.',
            'created_by' => $owner->id,
        ]);
        PoPeriod::clearActiveCache();

        $this->get(route('po.info'))
            ->assertOk()
            ->assertSee('PERIODE PO BERLANGSUNG')
            ->assertSee('PO Sedang Berlangsung')
            ->assertSee('Jadwal PO mendatang')
            ->assertSee('PO Batch Berikutnya')
            ->assertSee('7 hari lagi')
            ->assertSee('Batch reguler pekan depan.');
    }

    public function test_po_info_shows_empty_state_when_only_past_periods_exist(): void
    {
        $owner = $this->createOwner();
        $today = now('Asia/Jakarta');

        PoPeriod::create([
            'name' => 'PO Sudah Selesai',
            'start_date' => $today->copy()->subDays(14)->toDateString(),
            'end_date' => $today->copy()->subDays(7)->toDateString(),
            'status' => PoPeriod::STATUS_CLOSED,
            'created_by' => $owner->id,
        ]);
        PoPeriod::clearActiveCache();

        $this->get(route('po.info'))
            ->assertOk()
            ->assertSee('Jadwal berikutnya belum tersedia')
            ->assertDontSee('PO Sudah Selesai');
    }
}
