@props([
    'product',
    'poOpen' => null,
])

@php
    $imageSource = $product->image_path
        ? (str_starts_with($product->image_path, 'http') ? $product->image_path : asset('storage/' . $product->image_path))
        : null;
    $availableSizes = $product->variants->sortBy('size_ml')->pluck('size_ml')->filter()->implode(' / ');
    $startingPrice = $product->startingPrice() ?? (float) $product->price;
    $brandName = $product->brand ?? 'In Parfume';
    $categoryName = $product->category ?? 'Parfum';
@endphp

<article {{ $attributes->merge(['class' => 'product-tile']) }}>
    <div class="product-tile-image">
        @if($imageSource)
            <img
                src="{{ $imageSource }}"
                alt="{{ $product->name }} — {{ $brandName }}"
                width="400"
                height="400"
                loading="lazy"
                decoding="async"
            >
        @else
            <span class="product-tile-placeholder" aria-hidden="true"><i class="bi bi-droplet"></i></span>
        @endif
        @if($availableSizes)
            <span class="product-tile-size">{{ $availableSizes }} ml</span>
        @endif
        @if($poOpen !== null)
            <span class="product-tile-po-flag {{ $poOpen ? 'is-open' : 'is-closed' }}">
                {{ $poOpen ? 'PO Dibuka' : 'PO Ditutup' }}
            </span>
        @endif
    </div>

    <div class="product-tile-content">
        <p class="product-tile-meta">{{ $brandName }} <span aria-hidden="true">·</span> {{ $categoryName }}</p>
        <h3>
            <a href="{{ route('product.detail', $product->id) }}" class="product-tile-stretched-link">
                {{ $product->name }}
            </a>
        </h3>
        <p class="product-tile-description">{{ $product->description ?: 'Informasi aroma belum tersedia.' }}</p>
        <div class="product-tile-footer">
            <div>
                <span>Mulai dari</span>
                <strong>Rp {{ number_format($startingPrice, 0, ',', '.') }}</strong>
            </div>
            <span class="product-tile-link" aria-hidden="true">Lihat produk →</span>
        </div>
    </div>
</article>
