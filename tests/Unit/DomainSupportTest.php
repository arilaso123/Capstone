<?php

namespace Tests\Unit;

use App\Models\AuditLog;
use App\Models\Order;
use App\Support\IndonesianPhone;
use App\Support\Money;
use PHPUnit\Framework\TestCase;

class DomainSupportTest extends TestCase
{
    public function test_money_matches_exact_cent_amounts_and_rejects_mismatches(): void
    {
        $this->assertTrue(Money::matches(120000, '120000.00'));
        $this->assertTrue(Money::matches(0.1 + 0.2, 0.30));
        $this->assertFalse(Money::matches(120000, 120000.01));
        $this->assertFalse(Money::matches(120000, 119999));
    }

    public function test_indonesian_phone_normalizes_and_validates_mobile_numbers(): void
    {
        $this->assertSame('081234567890', IndonesianPhone::normalize('+62 812-3456-7890'));
        $this->assertSame('081234567890', IndonesianPhone::normalize('6281234567890'));
        $this->assertSame('081234567890', IndonesianPhone::normalize('0812 (3456) 7890'));

        $this->assertTrue(IndonesianPhone::isValid('+62 812-3456-7890'));
        $this->assertTrue(IndonesianPhone::isValid('085712345678'));
        $this->assertFalse(IndonesianPhone::isValid('0211234567'));
        $this->assertFalse(IndonesianPhone::isValid('08012345678'));
        $this->assertFalse(IndonesianPhone::isValid('12345'));
    }

    public function test_order_cancellation_eligibility_and_operational_state_machine(): void
    {
        $waiting = new Order(['status' => Order::STATUS_WAITING_PAYMENT]);
        $verified = new Order(['status' => Order::STATUS_PAYMENT_VERIFIED]);
        $processing = new Order(['status' => Order::STATUS_PROCESSING]);
        $shipped = new Order(['status' => Order::STATUS_SHIPPED]);
        $completed = new Order(['status' => Order::STATUS_COMPLETED]);
        $cancelled = new Order(['status' => Order::STATUS_CANCELLED]);

        $this->assertTrue($waiting->canBeCancelled());
        $this->assertTrue($verified->canBeCancelled());
        $this->assertFalse($processing->canBeCancelled());
        $this->assertFalse($shipped->canBeCancelled());
        $this->assertFalse($completed->canBeCancelled());
        $this->assertFalse($cancelled->canBeCancelled());

        $this->assertSame([], $waiting->nextOperationalStatuses());
        $this->assertSame([Order::STATUS_PROCESSING], $verified->nextOperationalStatuses());
        $this->assertSame([Order::STATUS_SHIPPED], $processing->nextOperationalStatuses());
        $this->assertSame([Order::STATUS_COMPLETED], $shipped->nextOperationalStatuses());
        $this->assertSame([], $completed->nextOperationalStatuses());
        $this->assertSame([], $cancelled->nextOperationalStatuses());
    }

    public function test_audit_log_event_labels_are_localized_in_indonesian(): void
    {
        $cases = [
            'order.created' => 'Pesanan dibuat',
            'order.expired' => 'Pesanan kedaluwarsa otomatis',
            'payment.proof_uploaded' => 'Bukti bayar diunggah',
            'payment.verified' => 'Pembayaran diverifikasi valid',
            'payment.rejected' => 'Pembayaran ditolak',
            'po_period.created' => 'Periode PO dibuat',
            'po_period.updated' => 'Periode PO diperbarui',
            'po_period.toggled' => 'Status PO diubah',
            'product.toggled' => 'Status produk diubah',
            'cancellation.requested' => 'Pembatalan diajukan',
            'cancellation.decided' => 'Keputusan pembatalan dicatat',
            'user.password_updated' => 'Kata sandi diperbarui',
        ];

        foreach ($cases as $event => $expectedLabel) {
            $log = new AuditLog(['event' => $event]);
            $this->assertSame($expectedLabel, $log->eventLabel());
        }
    }
}
