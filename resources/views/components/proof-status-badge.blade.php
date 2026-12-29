@props([
    'payment' => null,
    'status' => null,
    'uploaded' => null,
    'emptyLabel' => 'Belum diunggah',
    'variant' => 'customer',
])

@php
    if ($payment !== null) {
        $resolvedStatus = $payment->proof_file_path ? $payment->verification_status : null;
    } elseif ($uploaded === false) {
        $resolvedStatus = null;
    } else {
        $resolvedStatus = is_string($status) && trim($status) !== '' ? trim($status) : null;
    }

    $isUnuploaded = $resolvedStatus === null
        || in_array(mb_strtolower($resolvedStatus), ['belum diunggah', 'bukti belum diunggah'], true);

    $baseClass = $variant === 'admin' ? 'admin-payment-status' : 'customer-proof-status';

    [$stateClass, $icon, $label] = match(true) {
        $isUnuploaded => ['customer-proof-status-empty is-empty', 'bi-upload', $emptyLabel],
        $resolvedStatus === \App\Models\Payment::STATUS_VALID => ['is-valid', 'bi-check2-all', $resolvedStatus],
        $resolvedStatus === \App\Models\Payment::STATUS_PENDING => ['is-pending', 'bi-hourglass-split', $resolvedStatus],
        $resolvedStatus === \App\Models\Payment::STATUS_REJECTED => ['is-rejected', 'bi-x-circle', $resolvedStatus],
        $resolvedStatus === \App\Models\PaymentAttempt::STATUS_SUPERSEDED => ['is-empty', 'bi-arrow-repeat', $resolvedStatus],
        default => ['is-empty', 'bi-info-circle', $resolvedStatus],
    };
@endphp

<span {{ $attributes->merge(['class' => "{$baseClass} {$stateClass}"]) }}>
    <i class="bi {{ $icon }}" aria-hidden="true"></i>
    <span>{{ $label }}</span>
</span>
