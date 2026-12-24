<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_id', 'event', 'subject_type', 'subject_id', 'before_state', 'after_state', 'ip_address', 'user_agent', 'created_at',
    ];

    protected function casts(): array
    {
        return ['before_state' => 'array', 'after_state' => 'array', 'created_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function eventLabel(): string
    {
        return match ($this->event) {
            'order.created' => 'Pesanan dibuat',
            'order.status_updated' => 'Status pesanan diubah',
            'order.expired' => 'Pesanan kedaluwarsa otomatis',
            'product.created' => 'Produk dibuat',
            'product.updated' => 'Produk diperbarui',
            'product.toggled' => 'Status produk diubah',
            'po_period.created' => 'Periode PO dibuat',
            'po_period.updated' => 'Periode PO diperbarui',
            'po_period.toggled' => 'Status PO diubah',
            'payment.uploaded', 'payment.proof_uploaded' => 'Bukti bayar diunggah',
            'payment.verified' => 'Pembayaran diverifikasi valid',
            'payment.rejected' => 'Pembayaran ditolak',
            'cancellation.requested' => 'Pembatalan diajukan',
            'cancellation.decided' => 'Keputusan pembatalan dicatat',
            'cancellation.approved' => 'Pembatalan disetujui',
            'cancellation.rejected' => 'Pembatalan ditolak',
            'contact_settings.updated' => 'Kontak Admin diperbarui',
            'user.password_updated' => 'Kata sandi diperbarui',
            default => Str::headline(str_replace('.', ' ', (string) $this->event)),
        };
    }

    public function subjectShortName(): string
    {
        return class_basename((string) $this->subject_type);
    }

    public static function record(string $event, Model $subject, ?array $before, ?array $after, ?int $actorId = null): self
    {
        return static::create([
            'actor_id' => $actorId ?? Auth::id(),
            'event' => $event,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'before_state' => $before,
            'after_state' => $after,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'created_at' => now(),
        ]);
    }
}
