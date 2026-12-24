@props([
    'name',
    'label' => null,
    'type' => 'text',
    'icon' => null,
    'placeholder' => '',
    'value' => '',
    'required' => false
])

<div class="mb-4">
    @if($label)
        <label for="{{ $name }}" class="form-label mb-2">
            {{ $label }} @if($required)<span class="text-danger" aria-hidden="true">*</span>@endif
        </label>
    @endif

    <div class="input-group-uyuy d-flex align-items-center @error($name) is-invalid-group @enderror">
        @if($icon)
            <span class="input-group-text" aria-hidden="true"><i class="{{ $icon }}"></i></span>
        @endif
        <input
            type="{{ $type }}"
            name="{{ $name }}"
            id="{{ $name }}"
            value="{{ $type === 'password' ? '' : old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
            @if($errors->has($name)) aria-describedby="{{ $name }}-error" @endif
            {{ $required ? 'required' : '' }}
            {{ $attributes->merge(['class' => 'form-control form-control-uyuy']) }}
        >
        @if($type === 'password')
            <button
                type="button"
                class="auth-password-toggle"
                data-password-toggle="{{ $name }}"
                aria-label="Tampilkan kata sandi"
                aria-pressed="false"
            >
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        @endif
    </div>

    @error($name)
        <div id="{{ $name }}-error" class="auth-input-error" role="alert">
            <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
            <span>{{ $message }}</span>
        </div>
    @enderror
</div>
