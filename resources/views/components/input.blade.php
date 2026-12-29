@props([
    'name',
    'id' => null,
    'label' => null,
    'type' => 'text',
    'icon' => null,
    'placeholder' => '',
    'value' => '',
    'hint' => null,
    'autocomplete' => null,
    'inputmode' => null,
    'required' => false,
    'disabled' => false,
    'readonly' => false,
    'optional' => false,
    'wrapperClass' => null,
    'errorBag' => 'default',
    'variant' => 'group',
])

@php
    $inputId = $id ?: $name;
    $bag = $errors->getBag($errorBag);
    $hasError = $bag->has($name);
    $errorMessages = $hasError ? $bag->get($name) : [];
    $hintId = $hint ? $inputId . '-help' : null;
    $errorId = $hasError ? $inputId . '-error' : null;
    $extraDescribedBy = $attributes->get('aria-describedby');
    $describedBy = trim(implode(' ', array_filter([$hintId, $errorId, $extraDescribedBy])));
    $resolvedValue = $type === 'password' ? '' : old($name, $value);
    $isEditorial = $variant === 'editorial';
    $resolvedWrapperClass = $wrapperClass ?? ($isEditorial ? 'customer-checkout-field' : 'mb-4');
    $inputAttributes = $attributes->except(['aria-describedby', 'id', 'name', 'type', 'value']);
@endphp

<div class="{{ $resolvedWrapperClass }}">
    @if($label)
        <label for="{{ $inputId }}" @class(['form-label mb-2' => !$isEditorial])>
            {{ $label }}
            @if($required)
                <span @class(['text-danger' => !$isEditorial]) aria-hidden="true">*</span>
            @elseif($optional)
                <span class="customer-checkout-optional">Opsional</span>
            @endif
        </label>
    @endif

    @if($isEditorial)
        @if($type === 'password')
            <div class="customer-password-field">
                <input
                    type="password"
                    name="{{ $name }}"
                    id="{{ $inputId }}"
                    value=""
                    @if($placeholder !== '') placeholder="{{ $placeholder }}" @endif
                    @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                    @if($inputmode) inputmode="{{ $inputmode }}" @endif
                    aria-invalid="{{ $hasError ? 'true' : 'false' }}"
                    @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                    @required($required)
                    @disabled($disabled)
                    @readonly($readonly)
                    {{ $inputAttributes->class(['is-invalid' => $hasError]) }}
                >
                <button
                    type="button"
                    class="auth-password-toggle"
                    data-password-toggle="{{ $inputId }}"
                    aria-label="Tampilkan kata sandi"
                    aria-pressed="false"
                >
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
        @else
            <input
                type="{{ $type }}"
                name="{{ $name }}"
                id="{{ $inputId }}"
                value="{{ $resolvedValue }}"
                @if($placeholder !== '') placeholder="{{ $placeholder }}" @endif
                @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                @if($inputmode) inputmode="{{ $inputmode }}" @endif
                aria-invalid="{{ $hasError ? 'true' : 'false' }}"
                @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @required($required)
                @disabled($disabled)
                @readonly($readonly)
                {{ $inputAttributes->class(['is-invalid' => $hasError]) }}
            >
        @endif

        @if($hint)
            <small id="{{ $hintId }}">{{ $hint }}</small>
        @endif

        @if($hasError)
            <div id="{{ $errorId }}" class="customer-checkout-error" role="alert">
                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                <span>{{ implode(' ', $errorMessages) }}</span>
            </div>
        @endif
    @else
        <div class="input-group-uyuy d-flex align-items-center @if($hasError) is-invalid-group @endif">
            @if($icon)
                <span class="input-group-text" aria-hidden="true"><i class="{{ $icon }}"></i></span>
            @endif
            <input
                type="{{ $type }}"
                name="{{ $name }}"
                id="{{ $inputId }}"
                value="{{ $resolvedValue }}"
                placeholder="{{ $placeholder }}"
                @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                @if($inputmode) inputmode="{{ $inputmode }}" @endif
                aria-invalid="{{ $hasError ? 'true' : 'false' }}"
                @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @required($required)
                @disabled($disabled)
                @readonly($readonly)
                {{ $inputAttributes->merge(['class' => 'form-control form-control-uyuy' . ($hasError ? ' is-invalid' : '')]) }}
            >
            @if($type === 'password')
                <button
                    type="button"
                    class="auth-password-toggle"
                    data-password-toggle="{{ $inputId }}"
                    aria-label="Tampilkan kata sandi"
                    aria-pressed="false"
                >
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            @endif
        </div>

        @if($hint)
            <small id="{{ $hintId }}" class="form-text text-muted d-block mt-1">{{ $hint }}</small>
        @endif

        @if($hasError)
            <div id="{{ $errorId }}" class="auth-input-error" role="alert">
                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                <span>{{ implode(' ', $errorMessages) }}</span>
            </div>
        @endif
    @endif
</div>
