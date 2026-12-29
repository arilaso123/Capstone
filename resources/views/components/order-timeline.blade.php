@props([
    'status',
    'histories' => null,
])

@php
    $steps = [
        \App\Models\Order::STATUS_WAITING_PAYMENT => ['icon' => 'bi-receipt', 'label' => 'Menunggu Pembayaran'],
        \App\Models\Order::STATUS_PAYMENT_VERIFIED => ['icon' => 'bi-check-circle', 'label' => 'Pembayaran Diverifikasi'],
        \App\Models\Order::STATUS_PROCESSING => ['icon' => 'bi-boxes', 'label' => 'Pesanan Diproses'],
        \App\Models\Order::STATUS_SHIPPED => ['icon' => 'bi-truck', 'label' => 'Barang Dikirim'],
        \App\Models\Order::STATUS_COMPLETED => ['icon' => 'bi-stars', 'label' => 'Pesanan Selesai'],
    ];

    $stepKeys = array_keys($steps);
    $currentIndex = array_search($status, $stepKeys, true);
    if ($currentIndex === false) {
        $currentIndex = -1;
    }

    $stepTimestamps = [];
    if ($histories && is_iterable($histories)) {
        foreach ($histories as $history) {
            if (!empty($history->new_status) && !empty($history->created_at)) {
                $stepTimestamps[$history->new_status] = $history->created_at
                    ->copy()
                    ->timezone('Asia/Jakarta');
            }
        }
    }
@endphp

@if($status === \App\Models\Order::STATUS_CANCELLED)
    <div class="order-timeline-cancelled my-2" role="status">
        <span class="order-timeline-cancelled-icon" aria-hidden="true">
            <i class="bi bi-x-octagon-fill"></i>
        </span>
        <div>
            <p class="order-timeline-cancelled-title mb-1">Pesanan Dibatalkan</p>
            <p class="small mb-0 order-timeline-cancelled-text">
                Pesanan ini telah dibatalkan.
                @if(isset($stepTimestamps[\App\Models\Order::STATUS_CANCELLED]))
                    Dicatat pada
                    <time datetime="{{ $stepTimestamps[\App\Models\Order::STATUS_CANCELLED]->toIso8601String() }}">
                        {{ $stepTimestamps[\App\Models\Order::STATUS_CANCELLED]->format('d M Y, H:i') }} WIB
                    </time>.
                @endif
            </p>
        </div>
    </div>
@else
    <ol class="order-stepper my-4" aria-label="Tahapan status pesanan">
        @foreach($steps as $key => $info)
            @php
                $itemIndex = array_search($key, $stepKeys, true);
                $isCompleted = $currentIndex !== -1 && $currentIndex > $itemIndex;
                $isActive = $currentIndex !== -1 && $currentIndex === $itemIndex;
                $stepTime = $stepTimestamps[$key] ?? null;
                $srState = $isCompleted ? 'Selesai' : ($isActive ? 'Tahap saat ini' : 'Menunggu');
            @endphp
            <li @class(['stepper-item', 'completed' => $isCompleted, 'active' => $isActive]) @if($isActive) aria-current="step" @endif>
                <div class="stepper-circle" aria-hidden="true">
                    @if($isCompleted)
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                    @else
                        <i class="bi {{ $info['icon'] }}" aria-hidden="true"></i>
                    @endif
                </div>
                <div class="stepper-copy">
                    <span class="stepper-label">
                        {{ $info['label'] }}
                        <span class="visually-hidden"> ({{ $srState }})</span>
                    </span>
                    @if($stepTime && ($isCompleted || $isActive))
                        <time class="stepper-time" datetime="{{ $stepTime->toIso8601String() }}">
                            {{ $stepTime->format('d M Y, H:i') }} WIB
                        </time>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
