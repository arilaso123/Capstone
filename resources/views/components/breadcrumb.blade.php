@props([
    'items' => [],
    'variant' => 'customer',
    'ariaLabel' => 'Jejak navigasi',
])

@php
    $navClass = match($variant) {
        'workspace' => 'workspace-breadcrumb',
        'form' => 'owner-form-breadcrumb',
        'public' => 'product-breadcrumb',
        default => 'customer-checkout-breadcrumb',
    };

    $useBootstrapBreadcrumb = in_array($variant, ['customer', 'workspace'], true);
    $normalizedItems = array_values($items);
    $lastIndex = count($normalizedItems) - 1;
@endphp

@if($lastIndex >= 0)
    <nav {{ $attributes->merge(['class' => $navClass]) }} aria-label="{{ $ariaLabel }}">
        @if($useBootstrapBreadcrumb)
            <ol class="breadcrumb{{ $variant === 'workspace' ? ' mb-1 small' : '' }}">
                @foreach($normalizedItems as $index => $item)
                    @php
                        $isLast = $index === $lastIndex;
                        $url = $item['url'] ?? null;
                        $label = $item['label'] ?? '';
                    @endphp
                    @if($isLast || empty($url))
                        <li class="breadcrumb-item active" @if($isLast) aria-current="page" @endif>{{ $label }}</li>
                    @else
                        <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
                    @endif
                @endforeach
            </ol>
        @else
            <ol class="uyuy-breadcrumb-list">
                @foreach($normalizedItems as $index => $item)
                    @php
                        $isLast = $index === $lastIndex;
                        $url = $item['url'] ?? null;
                        $label = $item['label'] ?? '';
                    @endphp
                    <li class="uyuy-breadcrumb-item">
                        @if($index > 0)
                            <span class="uyuy-breadcrumb-sep" aria-hidden="true">/</span>
                        @endif
                        @if($isLast || empty($url))
                            <span class="uyuy-breadcrumb-current" @if($isLast) aria-current="page" @endif>{{ $label }}</span>
                        @else
                            <a href="{{ $url }}">{{ $label }}</a>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </nav>
@endif
