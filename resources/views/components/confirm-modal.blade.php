@props([
    'id' => 'uyuyConfirmModal',
    'title' => 'Konfirmasi tindakan',
    'confirmLabel' => 'Lanjutkan',
    'cancelLabel' => 'Batal',
])

@php
    $titleId = $id . 'Title';
    $messageId = $id . 'Message';
@endphp

<div
    class="modal fade uyuy-confirm-modal"
    id="{{ $id }}"
    tabindex="-1"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $titleId }}"
    aria-describedby="{{ $messageId }}"
    aria-hidden="true"
    data-confirm-modal
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div class="uyuy-confirm-modal-heading">
                    <span class="uyuy-confirm-modal-icon" data-confirm-icon aria-hidden="true">
                        <i class="bi bi-exclamation-triangle"></i>
                    </span>
                    <h2 class="modal-title h5 mb-0" id="{{ $titleId }}" data-confirm-title>{{ $title }}</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog konfirmasi"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0 uyuy-confirm-modal-message" id="{{ $messageId }}" data-confirm-message>
                    Pastikan tindakan ini sudah sesuai sebelum dilanjutkan.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" data-confirm-cancel>
                    {{ $cancelLabel }}
                </button>
                <button type="button" class="btn btn-dark" data-confirm-accept>
                    {{ $confirmLabel }}
                </button>
            </div>
        </div>
    </div>
</div>
