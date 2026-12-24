<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\CancellationRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PrunePaymentProofs extends Command
{
    protected $signature = 'payments:prune-proofs
        {--days=30 : Minimum age in days before eligible terminal-order proofs can be pruned}
        {--apply : Actually delete eligible files and clear paths (defaults to dry-run)}';

    protected $description = 'Opt-in retention tool to prune old payment and refund proofs only on finalized (Selesai/Dibatalkan) orders';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $apply = (bool) $this->option('apply');
        $cutoff = now()->subDays($days);
        $disk = Storage::disk('local');

        $eligibleAttempts = 0;
        $prunedAttempts = 0;
        $eligibleRefunds = 0;
        $prunedRefunds = 0;

        // Only prune payment attempt proofs belonging to terminal orders with no pending cancellation.
        PaymentAttempt::query()
            ->with(['payment.order'])
            ->whereNotNull('proof_file_path')
            ->where('uploaded_at', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById(100, function ($attempts) use ($apply, $disk, &$eligibleAttempts, &$prunedAttempts): void {
                foreach ($attempts as $attempt) {
                    $payment = $attempt->payment;
                    $order = $payment?->order;

                    if (! $order || ! in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)) {
                        continue;
                    }

                    $hasPendingCancellation = CancellationRequest::query()
                        ->where('order_id', $order->id)
                        ->where('status', CancellationRequest::STATUS_PENDING)
                        ->exists();
                    if ($hasPendingCancellation) {
                        continue;
                    }

                    $eligibleAttempts++;
                    if (! $apply) {
                        continue;
                    }

                    $path = ltrim((string) $attempt->proof_file_path, '/');
                    DB::transaction(function () use ($attempt, $payment, $path, $disk): void {
                        $lockedAttempt = PaymentAttempt::query()->whereKey($attempt->id)->lockForUpdate()->first();
                        if (! $lockedAttempt || ! $lockedAttempt->proof_file_path) {
                            return;
                        }

                        if ($disk->exists($path)) {
                            $disk->delete($path);
                        }

                        $lockedAttempt->update(['proof_file_path' => null]);

                        if ($payment && $payment->proof_file_path === $attempt->proof_file_path) {
                            Payment::query()->whereKey($payment->id)->update(['proof_file_path' => null]);
                        }

                        AuditLog::record('payment.proof_pruned', $lockedAttempt, ['proof_file_path' => $path], ['proof_file_path' => null]);
                    }, 3);

                    $prunedAttempts++;
                }
            });

        // Only prune refund proofs on already-cancelled orders older than the retention window.
        CancellationRequest::query()
            ->with('order')
            ->whereNotNull('refund_proof_path')
            ->where('refunded_at', '<=', $cutoff)
            ->where('status', CancellationRequest::STATUS_APPROVED)
            ->orderBy('id')
            ->chunkById(100, function ($cancellations) use ($apply, $disk, &$eligibleRefunds, &$prunedRefunds): void {
                foreach ($cancellations as $cancellation) {
                    if ($cancellation->order?->status !== Order::STATUS_CANCELLED) {
                        continue;
                    }

                    $eligibleRefunds++;
                    if (! $apply) {
                        continue;
                    }

                    $path = ltrim((string) $cancellation->refund_proof_path, '/');
                    DB::transaction(function () use ($cancellation, $path, $disk): void {
                        $locked = CancellationRequest::query()->whereKey($cancellation->id)->lockForUpdate()->first();
                        if (! $locked || ! $locked->refund_proof_path) {
                            return;
                        }

                        if ($disk->exists($path)) {
                            $disk->delete($path);
                        }

                        $locked->update(['refund_proof_path' => null]);
                        AuditLog::record('cancellation.refund_proof_pruned', $locked, ['refund_proof_path' => $path], ['refund_proof_path' => null]);
                    }, 3);

                    $prunedRefunds++;
                }
            });

        $mode = $apply ? 'Prune' : 'Dry run';
        $this->info("{$mode} complete (cutoff > {$days} days). Eligible payment proofs: {$eligibleAttempts} (pruned: {$prunedAttempts}); eligible refund proofs: {$eligibleRefunds} (pruned: {$prunedRefunds}).");

        return self::SUCCESS;
    }
}
