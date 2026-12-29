import './bootstrap';
import { initWordReveal } from './animations/wordReveal';

const filledFieldSelector = 'input:not([type="hidden"]):not([type="submit"]):not([type="reset"]):not([type="button"]):not([type="image"]):not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]), select, textarea';

const syncFilledFieldState = (field) => {
    if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement)) {
        return;
    }

    if (!field.matches(filledFieldSelector)) {
        return;
    }

    const hasValue = field instanceof HTMLInputElement && field.type === 'file'
        ? field.files.length > 0
        : field.value.trim().length > 0;

    if (hasValue) {
        field.dataset.uiFilled = 'true';
    } else {
        delete field.dataset.uiFilled;
    }
};

document.querySelectorAll(filledFieldSelector).forEach(syncFilledFieldState);
document.addEventListener('input', (event) => syncFilledFieldState(event.target));
document.addEventListener('change', (event) => syncFilledFieldState(event.target));
document.addEventListener('reset', (event) => {
    const form = event.target;

    if (form instanceof HTMLFormElement) {
        queueMicrotask(() => form.querySelectorAll(filledFieldSelector).forEach(syncFilledFieldState));
    }
});

let copyBankAccountTimeout = null;

const createConfirmController = () => {
    let pendingAction = null;
    let triggerToRestore = null;
    let confirmedThisSession = false;

    const resolveVariant = (sourceEl, message) => {
        const explicit = sourceEl?.dataset?.confirmVariant;
        if (explicit === 'danger' || explicit === 'success' || explicit === 'primary') {
            return explicit;
        }
        if (sourceEl?.classList?.contains('btn-danger') || sourceEl?.classList?.contains('btn-outline-danger')) {
            return 'danger';
        }
        if (sourceEl?.classList?.contains('btn-success') || sourceEl?.classList?.contains('btn-outline-success')) {
            return 'success';
        }
        if (/^(hapus|tutup|nonaktifkan|tolak|batalkan)/i.test((message || '').trim())) {
            return 'danger';
        }
        return 'primary';
    };

    const getModalParts = () => {
        const modalEl = document.getElementById('uyuyConfirmModal');
        const ModalCtor = window.bootstrap?.Modal;
        if (!(modalEl instanceof HTMLElement) || typeof ModalCtor !== 'function') {
            return null;
        }
        return {
            modalEl,
            instance: ModalCtor.getOrCreateInstance(modalEl, { backdrop: true, keyboard: true }),
            titleEl: modalEl.querySelector('[data-confirm-title]'),
            messageEl: modalEl.querySelector('[data-confirm-message]'),
            iconEl: modalEl.querySelector('[data-confirm-icon] i'),
            cancelBtn: modalEl.querySelector('[data-confirm-cancel]'),
            acceptBtn: modalEl.querySelector('[data-confirm-accept]'),
        };
    };

    const bindOnce = (parts) => {
        if (parts.modalEl.dataset.confirmBound === 'true') {
            return;
        }
        parts.modalEl.dataset.confirmBound = 'true';

        parts.acceptBtn?.addEventListener('click', () => {
            const action = pendingAction;
            pendingAction = null;
            confirmedThisSession = true;
            parts.instance.hide();
            if (typeof action === 'function') {
                action();
            }
        });

        parts.modalEl.addEventListener('shown.bs.modal', () => {
            const focusTarget = parts.modalEl.dataset.variant === 'danger'
                ? parts.cancelBtn
                : parts.acceptBtn;
            if (focusTarget instanceof HTMLElement) {
                focusTarget.focus();
            }
        });

        parts.modalEl.addEventListener('hidden.bs.modal', () => {
            const shouldRestore = !confirmedThisSession;
            confirmedThisSession = false;
            pendingAction = null;
            const restoreEl = triggerToRestore;
            triggerToRestore = null;
            if (shouldRestore && restoreEl instanceof HTMLElement && restoreEl.isConnected) {
                restoreEl.focus();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && parts.modalEl.classList.contains('show')) {
                event.preventDefault();
                parts.instance.hide();
            }
        });
    };

    const open = ({ sourceEl, triggerEl, message, onConfirm }) => {
        const parts = getModalParts();
        if (!parts) {
            if (window.confirm(message)) {
                onConfirm();
            }
            return;
        }

        bindOnce(parts);

        const variant = resolveVariant(sourceEl, message);
        const title = sourceEl?.dataset?.confirmTitle
            || (variant === 'danger'
                ? 'Konfirmasi tindakan'
                : (variant === 'success' ? 'Konfirmasi aktivasi' : 'Konfirmasi penyimpanan'));
        const confirmLabel = sourceEl?.dataset?.confirmLabel
            || (variant === 'danger' ? 'Ya, lanjutkan' : 'Konfirmasi');

        parts.modalEl.dataset.variant = variant;
        if (parts.titleEl) parts.titleEl.textContent = title;
        if (parts.messageEl) parts.messageEl.textContent = message;
        if (parts.iconEl) {
            parts.iconEl.className = variant === 'danger'
                ? 'bi bi-exclamation-triangle'
                : (variant === 'success' ? 'bi bi-check2-circle' : 'bi bi-question-circle');
        }
        if (parts.acceptBtn instanceof HTMLButtonElement) {
            parts.acceptBtn.textContent = confirmLabel;
            parts.acceptBtn.className = variant === 'danger'
                ? 'btn btn-danger'
                : (variant === 'success' ? 'btn btn-success' : 'btn btn-dark');
        }

        pendingAction = onConfirm;
        triggerToRestore = triggerEl instanceof HTMLElement ? triggerEl : null;
        confirmedThisSession = false;
        parts.instance.show();
    };

    return { open };
};

const confirmController = createConfirmController();

const submitConfirmedForm = (form, submitter) => {
    form.dataset.confirmApproved = 'true';
    if (typeof form.requestSubmit === 'function') {
        if (submitter instanceof HTMLElement && form.contains(submitter)) {
            form.requestSubmit(submitter);
        } else {
            form.requestSubmit();
        }
    } else {
        form.submit();
    }
};

document.addEventListener('click', async (event) => {
    const target = event.target;
    if (!(target instanceof Element)) {
        return;
    }

    const confirmControl = target.closest('[data-confirm]:not(form)');
    if (confirmControl instanceof HTMLElement && confirmControl.dataset.confirm) {
        const ownerForm = confirmControl.closest('form');
        const isFormSubmitter = ownerForm instanceof HTMLFormElement
            && confirmControl.matches('button:not([type]), button[type="submit"], input[type="submit"], input[type="image"]');

        if (isFormSubmitter) {
            if (ownerForm.dataset.confirmApproved === 'true') {
                return;
            }
            event.preventDefault();
            if (typeof ownerForm.reportValidity === 'function' && !ownerForm.hasAttribute('novalidate') && !ownerForm.reportValidity()) {
                return;
            }
            confirmController.open({
                sourceEl: confirmControl,
                triggerEl: confirmControl,
                message: confirmControl.dataset.confirm,
                onConfirm: () => submitConfirmedForm(ownerForm, confirmControl),
            });
            return;
        }

        if (confirmControl.dataset.confirmApproved === 'true') {
            delete confirmControl.dataset.confirmApproved;
            return;
        }
        event.preventDefault();
        confirmController.open({
            sourceEl: confirmControl,
            triggerEl: confirmControl,
            message: confirmControl.dataset.confirm,
            onConfirm: () => {
                confirmControl.dataset.confirmApproved = 'true';
                confirmControl.click();
            },
        });
        return;
    }

    const printButton = target.closest('[data-print-trigger]');
    if (printButton) {
        window.print();
        return;
    }

    const passwordToggle = target.closest('[data-password-toggle]');
    if (passwordToggle instanceof HTMLButtonElement && passwordToggle.dataset.passwordToggle) {
        const input = document.getElementById(passwordToggle.dataset.passwordToggle);
        if (input instanceof HTMLInputElement) {
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            passwordToggle.setAttribute('aria-pressed', reveal ? 'true' : 'false');
            passwordToggle.setAttribute('aria-label', reveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            const icon = passwordToggle.querySelector('i');
            if (icon) {
                icon.className = reveal ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
            input.focus();
        }
        return;
    }

    const copyButton = target.closest('#copyBankAccount[data-copy-account]');
    if (copyButton instanceof HTMLElement) {
        const status = document.getElementById('copyBankAccountStatus');
        const btnText = document.getElementById('copyButtonText') || copyButton;
        const icon = document.getElementById('copyIcon');
        const account = copyButton.dataset.copyAccount ?? '';
        try {
            await navigator.clipboard.writeText(account);
            if (status) {
                status.textContent = 'Nomor rekening berhasil disalin.';
            }
            copyButton.classList.add('copied');
            btnText.textContent = 'Tersalin ✓';
            if (icon) icon.className = 'bi bi-check2 me-1';

            if (copyBankAccountTimeout) clearTimeout(copyBankAccountTimeout);
            copyBankAccountTimeout = setTimeout(() => {
                copyButton.classList.remove('copied');
                btnText.textContent = 'Salin';
                if (icon) icon.className = 'bi bi-copy me-1';
            }, 2000);
        } catch {
            if (status) {
                status.textContent = 'Nomor rekening tidak dapat disalin otomatis. Silakan salin secara manual.';
            }
        }
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
        return;
    }

    if (form.dataset.confirmApproved === 'true') {
        delete form.dataset.confirmApproved;
    } else if (form.dataset.confirm) {
        event.preventDefault();
        const activeElement = document.activeElement;
        const submitter = event.submitter instanceof HTMLElement
            ? event.submitter
            : (activeElement instanceof HTMLElement && form.contains(activeElement) ? activeElement : null);
        confirmController.open({
            sourceEl: form,
            triggerEl: submitter || form,
            message: form.dataset.confirm,
            onConfirm: () => submitConfirmedForm(form, submitter),
        });
        return;
    }

    if (form.dataset.uiSubmitting === 'true') {
        event.preventDefault();
        return;
    }

    const activeElement = document.activeElement;
    const candidate = event.submitter instanceof HTMLElement
        ? event.submitter
        : (activeElement instanceof HTMLElement && form.contains(activeElement) ? activeElement : null);
    const submitter = candidate?.matches('button:not([type]), button[type="submit"], input[type="submit"], input[type="image"]')
        ? candidate
        : null;

    form.dataset.uiSubmitting = 'true';
    form.setAttribute('aria-busy', 'true');
    form.classList.add('ui-form-submitting');

    if (submitter) {
        submitter.classList.add('ui-submit-is-loading');
        submitter.setAttribute('aria-disabled', 'true');
    }

    if (!form.querySelector('.ui-submit-status')) {
        const status = document.createElement('span');
        status.className = 'visually-hidden ui-submit-status';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');
        status.textContent = 'Permintaan sedang diproses. Mohon tunggu.';
        form.append(status);
    }
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form.ui-form-submitting').forEach((form) => {
        delete form.dataset.uiSubmitting;
        form.removeAttribute('aria-busy');
        form.classList.remove('ui-form-submitting');
        form.querySelectorAll('.ui-submit-is-loading').forEach((submitter) => {
            submitter.classList.remove('ui-submit-is-loading');
            submitter.removeAttribute('aria-disabled');
        });
        form.querySelector('.ui-submit-status')?.remove();
    });
});

const initProductDetailPricing = () => {
    const quantityInput = document.getElementById('qtyInput');
    const displayPrice = document.getElementById('displayPrice');
    if (!quantityInput && !displayPrice) {
        return;
    }

    const minus = document.getElementById('btnMinus');
    const plus = document.getElementById('btnPlus');
    const displayUnit = document.getElementById('displayUnit');
    const displayTotal = document.getElementById('displayTotal');
    const sizeOptions = document.querySelectorAll('input[name="size_ml"][type="radio"]');
    const fallbackSize = document.querySelector('input[name="size_ml"][type="hidden"]');
    const formatter = new Intl.NumberFormat('id-ID');

    const updatePricing = () => {
        const selected = document.querySelector('input[name="size_ml"]:checked') || fallbackSize;
        const unitPrice = selected instanceof HTMLElement ? Number(selected.dataset.price) || 0 : 0;
        const rawQuantity = quantityInput instanceof HTMLInputElement ? Number.parseInt(quantityInput.value, 10) : 1;
        const quantity = Number.isFinite(rawQuantity) ? Math.max(1, Math.min(50, rawQuantity)) : 0;

        if (displayPrice) {
            displayPrice.textContent = 'Rp ' + formatter.format(unitPrice);
        }
        if (displayUnit && selected instanceof HTMLInputElement) {
            displayUnit.textContent = '/ ' + selected.value + ' ml';
        }
        if (displayTotal) {
            displayTotal.textContent = quantity ? 'Rp ' + formatter.format(unitPrice * quantity) : '—';
        }
    };

    if (quantityInput instanceof HTMLInputElement) {
        quantityInput.addEventListener('input', updatePricing);
        quantityInput.addEventListener('change', () => {
            const parsed = Number.parseInt(quantityInput.value, 10);
            quantityInput.value = String(Number.isFinite(parsed) ? Math.max(1, Math.min(50, parsed)) : 1);
            syncFilledFieldState(quantityInput);
            updatePricing();
        });
    }

    if (minus && quantityInput instanceof HTMLInputElement) {
        minus.addEventListener('click', () => {
            const current = Number.parseInt(quantityInput.value, 10) || 1;
            quantityInput.value = String(Math.max(1, current - 1));
            syncFilledFieldState(quantityInput);
            updatePricing();
        });
    }

    if (plus && quantityInput instanceof HTMLInputElement) {
        plus.addEventListener('click', () => {
            const current = Number.parseInt(quantityInput.value, 10) || 1;
            quantityInput.value = String(Math.min(50, current + 1));
            syncFilledFieldState(quantityInput);
            updatePricing();
        });
    }

    sizeOptions.forEach((option) => {
        option.addEventListener('change', updatePricing);
        option.addEventListener('click', updatePricing);
    });

    updatePricing();
};

const initPaymentProofPreview = () => {
    const paymentFileInput = document.getElementById('proof_file');
    const dropzone = document.getElementById('paymentDropzone');
    if (!(paymentFileInput instanceof HTMLInputElement)) {
        return;
    }

    let previewObjectUrl = null;

    const formatBytes = (bytes) => {
        if (!bytes || bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.min(sizes.length - 1, Math.floor(Math.log(bytes) / Math.log(k)));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    };

    const allowedProofMimes = new Set(['image/jpeg', 'image/png', 'application/pdf']);
    const maxProofBytes = 2 * 1024 * 1024;

    const emptyPreviewPlaceholder = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    const handleFileChange = () => {
        const file = paymentFileInput.files?.[0];
        const preview = document.getElementById('customerPaymentPreview');
        const image = document.getElementById('customerPaymentPreviewImage');
        const pdfIcon = document.getElementById('customerPaymentPreviewPdf');
        const name = document.getElementById('customerPaymentPreviewName');
        const sizeEl = document.getElementById('customerPaymentPreviewSize');

        if (previewObjectUrl) {
            URL.revokeObjectURL(previewObjectUrl);
            previewObjectUrl = null;
        }

        if (!file || !preview) {
            if (preview) {
                preview.hidden = true;
            }
            if (image instanceof HTMLImageElement) {
                image.src = emptyPreviewPlaceholder;
                image.hidden = true;
            }
            if (pdfIcon) {
                pdfIcon.hidden = true;
            }
            return;
        }

        const isAllowedType = allowedProofMimes.has(file.type)
            || /\.(jpe?g|png|pdf)$/i.test(file.name);
        const isAllowedSize = file.size <= maxProofBytes;
        const previewTitle = preview.querySelector('.customer-payment-preview-title');

        preview.hidden = false;
        if (name) name.textContent = file.name;
        if (sizeEl) {
            sizeEl.textContent = !isAllowedType
                ? `${formatBytes(file.size)} — Format tidak didukung (gunakan JPG, PNG, atau PDF)`
                : (!isAllowedSize
                    ? `${formatBytes(file.size)} — Melebihi batas maksimal 2 MB`
                    : formatBytes(file.size));
        }
        if (previewTitle) {
            previewTitle.textContent = (isAllowedType && isAllowedSize)
                ? 'Berkas siap diunggah'
                : 'Berkas perlu diperiksa sebelum dikirim';
        }

        if (file.type.startsWith('image/') && isAllowedType && image instanceof HTMLImageElement) {
            previewObjectUrl = URL.createObjectURL(file);
            image.src = previewObjectUrl;
            image.hidden = false;
            if (pdfIcon) pdfIcon.hidden = true;
        } else {
            if (image instanceof HTMLImageElement) {
                image.src = emptyPreviewPlaceholder;
                image.hidden = true;
            }
            if (pdfIcon) pdfIcon.hidden = false;
        }
    };

    paymentFileInput.addEventListener('change', handleFileChange);

    // Drag & drop handlers on dropzone
    if (dropzone instanceof HTMLElement) {
        ['dragenter', 'dragover'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('dragover');
            });
        });

        ['dragleave', 'drop'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('dragover');
            });
        });

        dropzone.addEventListener('drop', (e) => {
            const files = e.dataTransfer?.files;
            if (files && files.length > 0) {
                paymentFileInput.files = files;
                paymentFileInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    }

    const removeBtn = document.getElementById('removePaymentPreview');
    if (removeBtn) {
        removeBtn.addEventListener('click', () => {
            paymentFileInput.value = '';
            syncFilledFieldState(paymentFileInput);
            handleFileChange();
            paymentFileInput.click();
        });
    }
};

const initRefundRequirementToggle = () => {
    const approveCancellation = document.getElementById('decisionApprove');
    const rejectCancellation = document.getElementById('decisionReject');
    const statusValid = document.getElementById('statusValid');
    const statusReject = document.getElementById('statusReject');
    const adminNotes = document.getElementById('admin_notes');

    if (approveCancellation || rejectCancellation) {
        const paidRefundFields = ['refund_amount', 'refund_reference', 'refund_proof']
            .map((id) => document.getElementById(id))
            .filter((field) => field instanceof HTMLInputElement);
        const initiallyRequiredNotes = adminNotes instanceof HTMLTextAreaElement && adminNotes.hasAttribute('required');

        const syncRefundRequirement = () => {
            const isApproved = Boolean(approveCancellation instanceof HTMLInputElement && approveCancellation.checked);
            const isRejected = Boolean(rejectCancellation instanceof HTMLInputElement && rejectCancellation.checked);
            paidRefundFields.forEach((field) => {
                field.required = isApproved;
            });
            if (adminNotes instanceof HTMLTextAreaElement) {
                adminNotes.required = isRejected || initiallyRequiredNotes;
            }
        };

        approveCancellation?.addEventListener('change', syncRefundRequirement);
        rejectCancellation?.addEventListener('change', syncRefundRequirement);
        syncRefundRequirement();
    }

    if ((statusValid || statusReject) && adminNotes instanceof HTMLTextAreaElement) {
        const syncPaymentNotes = () => {
            adminNotes.required = Boolean(statusReject instanceof HTMLInputElement && statusReject.checked);
        };
        statusValid?.addEventListener('change', syncPaymentNotes);
        statusReject?.addEventListener('change', syncPaymentNotes);
        syncPaymentNotes();
    }
};

const initSmartBackNavigation = () => {
    const STACK_KEY = 'uyuy_nav_stack';
    const GOING_BACK_KEY = 'uyuy_nav_going_back';
    const isRoot = document.body?.dataset.navRoot === 'true';
    const isAuth = document.body?.dataset.navAuth === 'true';
    const currentUrl = window.location.pathname + window.location.search;

    const isBlockedForAuth = (url) => {
        if (!isAuth || !url) return false;
        const path = url.split('?')[0];
        return path === '/login' || path === '/register' || path === '/forgot-password' || path.startsWith('/reset-password');
    };

    const normalizePath = (url) => {
        if (!url) return '';
        try {
            const parsed = new URL(url, window.location.origin);
            return parsed.pathname + parsed.search;
        } catch {
            return url;
        }
    };

    const readStack = () => {
        try {
            const raw = sessionStorage.getItem(STACK_KEY);
            const arr = raw ? JSON.parse(raw) : [];
            if (!Array.isArray(arr)) return [];
            return arr.filter((item) => typeof item === 'string' && item.length > 0 && !isBlockedForAuth(item));
        } catch {
            return [];
        }
    };

    const writeStack = (arr) => {
        try {
            sessionStorage.setItem(STACK_KEY, JSON.stringify(arr.slice(-30)));
        } catch {}
    };

    let stack = readStack();
    let goingBack = false;
    try {
        goingBack = sessionStorage.getItem(GOING_BACK_KEY) === '1';
        sessionStorage.removeItem(GOING_BACK_KEY);
    } catch {}

    if (isRoot) {
        stack = [currentUrl];
    } else if (goingBack) {
        const backIdx = stack.lastIndexOf(currentUrl);
        stack = backIdx !== -1 ? stack.slice(0, backIdx + 1) : [...stack, currentUrl];
    } else {
        const existingIdx = stack.lastIndexOf(currentUrl);
        stack = existingIdx !== -1 ? stack.slice(0, existingIdx + 1) : [...stack, currentUrl];
    }
    writeStack(stack);

    const resolveTarget = (fallbackAttr) => {
        const currentStack = readStack();
        for (let i = currentStack.length - 1; i >= 0; i--) {
            if (currentStack[i] !== currentUrl && !isBlockedForAuth(currentStack[i])) {
                return { url: currentStack[i], stackIndex: i };
            }
        }
        const fallbackPath = normalizePath(fallbackAttr);
        if (fallbackPath && fallbackPath !== currentUrl && !isBlockedForAuth(fallbackPath)) {
            return { url: fallbackPath, stackIndex: -1 };
        }
        return null;
    };

    document.querySelectorAll('.editorial-back-btn').forEach((btn) => {
        if (!(btn instanceof HTMLButtonElement)) return;
        const fallback = btn.dataset.fallbackUrl || '';
        const target = resolveTarget(fallback);

        if (isRoot || !target) {
            const wrapper = btn.closest('.editorial-back-wrapper');
            if (wrapper instanceof HTMLElement) {
                wrapper.hidden = true;
            } else {
                btn.hidden = true;
            }
            return;
        }

        btn.addEventListener('click', () => {
            const latestTarget = resolveTarget(fallback);
            if (!latestTarget) return;
            if (latestTarget.stackIndex >= 0) {
                writeStack(readStack().slice(0, latestTarget.stackIndex + 1));
            }
            try {
                sessionStorage.setItem(GOING_BACK_KEY, '1');
            } catch {}
            window.location.href = latestTarget.url;
        });
    });
};

const initRealTimeCartStepper = () => {
    const forms = document.querySelectorAll('.customer-cart-stepper-form');
    if (!forms.length) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const syncAlert = document.getElementById('cartSyncAlert');
    const syncAlertMessage = syncAlert?.querySelector('[data-cart-sync-message]');
    const syncStatus = document.getElementById('cartSyncStatus');
    const formatIdr = (amount) => 'Rp ' + Number(amount).toLocaleString('id-ID');

    const showSyncError = (message) => {
        if (syncAlert instanceof HTMLElement && syncAlertMessage) {
            syncAlertMessage.textContent = message;
            syncAlert.hidden = false;
        }
        if (syncStatus) {
            syncStatus.textContent = message;
        }
    };

    const clearSyncError = () => {
        if (syncAlert instanceof HTMLElement) {
            syncAlert.hidden = true;
        }
        if (syncAlertMessage) {
            syncAlertMessage.textContent = '';
        }
    };

    const announceStatus = (message) => {
        if (syncStatus) {
            syncStatus.textContent = message;
        }
    };

    const recalcUI = () => {
        let grandTotal = 0;
        let totalBottles = 0;

        document.querySelectorAll('.customer-cart-item[data-unit-price]').forEach((itemEl) => {
            const unitPrice = parseInt(itemEl.dataset.unitPrice || '0', 10) || 0;
            const input = itemEl.querySelector('.customer-cart-stepper-input');
            const minus = itemEl.querySelector('[data-cart-step="minus"]');
            const plus = itemEl.querySelector('[data-cart-step="plus"]');
            const subtotalEl = itemEl.querySelector('[data-cart-item-subtotal]');

            let qty = parseInt(input instanceof HTMLInputElement ? input.value : '1', 10) || 1;
            qty = Math.max(1, Math.min(50, qty));

            const itemSubtotal = unitPrice * qty;
            grandTotal += itemSubtotal;
            totalBottles += qty;

            if (subtotalEl) subtotalEl.textContent = formatIdr(itemSubtotal);
            if (minus instanceof HTMLButtonElement) minus.disabled = qty <= 1;
            if (plus instanceof HTMLButtonElement) plus.disabled = qty >= 50;
        });

        document.querySelectorAll('[data-cart-grand-total]').forEach((el) => {
            el.textContent = formatIdr(grandTotal);
        });
        document.querySelectorAll('[data-cart-total-bottles]').forEach((el) => {
            el.textContent = String(totalBottles);
        });
        const navBadge = document.getElementById('navbarCartBadge');
        if (navBadge) navBadge.textContent = String(totalBottles);
        const navLink = document.getElementById('navbarCartLink');
        if (navLink) navLink.setAttribute('aria-label', `Keranjang Belanja, ${totalBottles} botol`);

        return { grandTotal, totalBottles };
    };

    const activeControllers = new WeakMap();
    let globalSyncSeq = 0;

    const syncToServer = async (form, input, qty) => {
        if (!window.fetch || !csrfToken) {
            form.submit();
            return;
        }

        const previousController = activeControllers.get(form);
        if (previousController) {
            previousController.abort();
        }
        const controller = new AbortController();
        activeControllers.set(form, controller);
        const seq = ++globalSyncSeq;
        const confirmedQty = Math.max(1, Math.min(50, parseInt(input.dataset.confirmedQty || input.defaultValue || '1', 10) || 1));

        clearSyncError();
        form.classList.add('is-syncing');
        form.setAttribute('aria-busy', 'true');

        const payload = new URLSearchParams();
        payload.append('_method', 'PUT');
        payload.append('_token', csrfToken);
        payload.append('quantity', String(qty));

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                signal: controller.signal,
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                },
                body: payload.toString(),
            });
            if (res.status === 419) {
                window.location.reload();
                return;
            }

            let data = null;
            try {
                data = await res.json();
            } catch {
                data = null;
            }

            if (!res.ok || !data || data.success !== true) {
                throw new Error(data?.message || 'Gagal menyimpan perubahan jumlah ke server.');
            }

            const confirmedFromServer = Math.max(1, Math.min(50, parseInt(String(data.quantity ?? qty), 10) || qty));
            input.value = String(confirmedFromServer);
            input.dataset.confirmedQty = String(confirmedFromServer);

            if (seq === globalSyncSeq && data.checkout_token) {
                const tokenInput = document.querySelector('input[name="checkout_token"]');
                if (tokenInput instanceof HTMLInputElement) {
                    tokenInput.value = data.checkout_token;
                }
            }

            const { grandTotal, totalBottles } = recalcUI();
            announceStatus(`Jumlah keranjang diperbarui. Total ${formatIdr(grandTotal)} untuk ${totalBottles} botol.`);
        } catch (err) {
            if (err instanceof DOMException && err.name === 'AbortError') {
                return;
            }
            // Roll back optimistic UI quantity to last server-confirmed value while preserving shipping fields.
            input.value = String(confirmedQty);
            recalcUI();
            const rawReason = err instanceof Error && err.message ? err.message.trim() : 'Gagal menyimpan perubahan jumlah ke server.';
            const reason = /[.!?]$/.test(rawReason) ? rawReason : `${rawReason}.`;
            showSyncError(`${reason} Jumlah dikembalikan ke ${confirmedQty} botol. Periksa koneksi Anda lalu coba lagi.`);
        } finally {
            if (activeControllers.get(form) === controller) {
                form.classList.remove('is-syncing');
                form.removeAttribute('aria-busy');
            }
        }
    };

    forms.forEach((form) => {
        if (!(form instanceof HTMLFormElement)) return;
        const input = form.querySelector('.customer-cart-stepper-input');
        const minus = form.querySelector('[data-cart-step="minus"]');
        const plus = form.querySelector('[data-cart-step="plus"]');
        if (!(input instanceof HTMLInputElement)) return;

        if (!input.dataset.confirmedQty) {
            input.dataset.confirmedQty = String(Math.max(1, Math.min(50, parseInt(input.value, 10) || 1)));
        }

        minus?.addEventListener('click', () => {
            const current = parseInt(input.value, 10) || 1;
            if (current > 1) {
                input.value = String(current - 1);
                recalcUI();
                syncToServer(form, input, current - 1);
            }
        });

        plus?.addEventListener('click', () => {
            const current = parseInt(input.value, 10) || 1;
            if (current < 50) {
                input.value = String(current + 1);
                recalcUI();
                syncToServer(form, input, current + 1);
            }
        });

        input.addEventListener('input', recalcUI);
        input.addEventListener('change', () => {
            const clamped = Math.max(1, Math.min(50, parseInt(input.value, 10) || 1));
            input.value = String(clamped);
            recalcUI();
            syncToServer(form, input, clamped);
        });
    });
};

const initCopyTextButtons = () => {
    const announceCopy = (message) => {
        let liveRegion = document.getElementById('uyuyClipboardStatus');
        if (!(liveRegion instanceof HTMLElement)) {
            liveRegion = document.createElement('span');
            liveRegion.id = 'uyuyClipboardStatus';
            liveRegion.className = 'visually-hidden';
            liveRegion.setAttribute('role', 'status');
            liveRegion.setAttribute('aria-live', 'polite');
            liveRegion.setAttribute('aria-atomic', 'true');
            document.body.append(liveRegion);
        }
        liveRegion.textContent = '';
        queueMicrotask(() => {
            liveRegion.textContent = message;
        });
    };

    document.addEventListener('click', async (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;
        const btn = target.closest('[data-copy-text]');
        if (!(btn instanceof HTMLElement)) return;

        const text = btn.dataset.copyText || '';
        if (!text) return;

        try {
            await navigator.clipboard.writeText(text);
            const original = btn.dataset.originalLabel || btn.textContent || 'Salin';
            btn.dataset.originalLabel = original;
            btn.classList.add('copied');
            btn.textContent = 'Tersalin ✓';
            announceCopy('Teks berhasil disalin ke papan klip.');
            setTimeout(() => {
                btn.classList.remove('copied');
                btn.textContent = original;
            }, 2000);
        } catch {
            announceCopy('Teks tidak dapat disalin otomatis. Silakan salin secara manual.');
        }
    });
};

const setCountdownText = (node, label) => {
    let textSpan = node.querySelector('[data-countdown-text]');
    if (!textSpan) {
        const icon = node.querySelector('i');
        textSpan = document.createElement('span');
        textSpan.setAttribute('data-countdown-text', 'true');
        node.replaceChildren();
        if (icon) {
            node.append(icon, document.createTextNode(' '));
        }
        node.append(textSpan);
    }
    textSpan.textContent = label;
};

const initPoCountdown = () => {
    const nodes = document.querySelectorAll('[data-po-countdown][data-po-end]');
    if (!nodes.length) return;

    let timerId = null;

    const updateAll = () => {
        const now = Date.now();
        let activeCount = 0;

        nodes.forEach((node) => {
            if (!(node instanceof HTMLElement)) return;
            const endTs = Date.parse(node.dataset.poEnd || '');
            if (Number.isNaN(endTs)) return;
            const diff = endTs - now;
            if (diff <= 0) {
                setCountdownText(node, 'Batas pemesanan telah berakhir');
                return;
            }
            activeCount++;
            const days = Math.floor(diff / 86400000);
            const hours = Math.floor((diff % 86400000) / 3600000);
            const mins = Math.floor((diff % 3600000) / 60000);
            const parts = [];
            if (days > 0) parts.push(`${days} hari`);
            parts.push(`${hours} jam`);
            if (days === 0) parts.push(`${mins} menit`);
            setCountdownText(node, `Ditutup dalam ${parts.join(' ')}`);
        });

        if (activeCount === 0 && timerId !== null) {
            window.clearInterval(timerId);
            timerId = null;
        }
    };

    updateAll();
    timerId = window.setInterval(updateAll, 30000);
};

const initPaymentDeadlineCountdown = () => {
    const nodes = document.querySelectorAll('[data-payment-countdown][data-deadline]');
    if (!nodes.length) return;

    const pad = (n) => String(Math.max(0, n)).padStart(2, '0');
    let timerId = null;

    const updateAll = () => {
        const now = Date.now();
        let activeCount = 0;

        nodes.forEach((node) => {
            if (!(node instanceof HTMLElement)) return;
            const deadlineTs = Date.parse(node.dataset.deadline || '');
            if (Number.isNaN(deadlineTs)) return;

            const diff = deadlineTs - now;
            if (diff <= 0) {
                setCountdownText(node, 'Batas pembayaran berakhir');
                node.classList.add('is-urgent');
                return;
            }

            activeCount++;
            const totalSeconds = Math.floor(diff / 1000);
            const hours = Math.floor(totalSeconds / 3600);
            const mins = Math.floor((totalSeconds % 3600) / 60);
            const secs = totalSeconds % 60;

            node.classList.toggle('is-urgent', diff < 7200000);
            setCountdownText(node, `Sisa ${pad(hours)}:${pad(mins)}:${pad(secs)}`);
        });

        if (activeCount === 0 && timerId !== null) {
            window.clearInterval(timerId);
            timerId = null;
        }
    };

    updateAll();
    timerId = window.setInterval(updateAll, 1000);
};

const initShippingLabelPrint = () => {
    const buttons = document.querySelectorAll('[data-print-shipping-label]');
    if (!buttons.length) return;

    const cleanup = () => {
        document.body.classList.remove('printing-shipping-label');
    };

    window.addEventListener('afterprint', cleanup);
    if (window.matchMedia) {
        const printQuery = window.matchMedia('print');
        const handlePrintChange = (e) => {
            if (!e.matches) cleanup();
        };
        if (typeof printQuery.addEventListener === 'function') {
            printQuery.addEventListener('change', handlePrintChange);
        }
    }

    buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
            document.body.classList.add('printing-shipping-label');
            window.print();
        });
    });
};

const initScentFinder = () => {
    const containers = document.querySelectorAll('[data-scent-finder]');
    if (!containers.length) return;

    containers.forEach((container) => {
        if (!(container instanceof HTMLElement)) return;
        const baseUrl = container.dataset.catalogUrl || '/katalog';
        const categoryBtns = container.querySelectorAll('[data-scent-category]');
        const sizeBtns = container.querySelectorAll('[data-scent-size]');
        const noteEl = container.querySelector('[data-scent-finder-note]');
        const ctaEl = container.querySelector('[data-scent-finder-cta]');

        let selectedCategory = 'Fresh';
        let selectedNote = 'Segar, bersih, cocok untuk aktivitas harian, kuliah, atau kantor.';
        let selectedSize = '';

        const sync = () => {
            const params = new URLSearchParams();
            if (selectedCategory) params.set('category', selectedCategory);
            if (selectedSize) params.set('size_ml', selectedSize);

            if (ctaEl instanceof HTMLAnchorElement) {
                const qs = params.toString();
                ctaEl.href = qs ? `${baseUrl}?${qs}` : baseUrl;
            }

            if (noteEl) {
                const sizeText = selectedSize ? ` (${selectedSize} ml)` : '';
                noteEl.textContent = `Rekomendasi: kategori ${selectedCategory}${sizeText} — ${selectedNote}`;
            }
        };

        categoryBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!(btn instanceof HTMLElement)) return;
                categoryBtns.forEach((b) => {
                    b.classList.remove('is-selected');
                    b.setAttribute('aria-pressed', 'false');
                });
                btn.classList.add('is-selected');
                btn.setAttribute('aria-pressed', 'true');
                selectedCategory = btn.dataset.scentCategory || '';
                selectedNote = btn.dataset.scentNote || '';
                sync();
            });
        });

        sizeBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!(btn instanceof HTMLElement)) return;
                sizeBtns.forEach((b) => {
                    b.classList.remove('is-selected');
                    b.setAttribute('aria-pressed', 'false');
                });
                btn.classList.add('is-selected');
                btn.setAttribute('aria-pressed', 'true');
                selectedSize = btn.dataset.scentSize || '';
                sync();
            });
        });

        sync();
    });
};

const initSidebarFadeEdge = () => {
    const scroller = document.querySelector('.dashboard-sidebar');
    const wrapper = scroller?.closest('.role-sidebar');
    if (!(scroller instanceof HTMLElement) || !(wrapper instanceof HTMLElement)) {
        return;
    }

    const syncFade = () => {
        const atEnd = scroller.scrollWidth <= scroller.clientWidth + 2
            || scroller.scrollLeft + scroller.clientWidth >= scroller.scrollWidth - 2;
        wrapper.dataset.sidebarScrollEnd = atEnd ? 'true' : 'false';
    };

    scroller.addEventListener('scroll', syncFade, { passive: true });
    window.addEventListener('resize', syncFade, { passive: true });
    syncFade();
};

const initFocusFirstValidationError = () => {
    const firstInvalid = document.querySelector(
        'form :is(input, select, textarea)[aria-invalid="true"]:not([type="hidden"]):not(:disabled), form :is(input, select, textarea).is-invalid:not([type="hidden"]):not(:disabled)'
    );
    if (firstInvalid instanceof HTMLElement) {
        firstInvalid.focus({ preventScroll: false });
    }
};

const initPageBehaviors = () => {
    document.querySelectorAll(filledFieldSelector).forEach(syncFilledFieldState);
    initProductDetailPricing();
    initPaymentProofPreview();
    initRefundRequirementToggle();
    initSmartBackNavigation();
    initRealTimeCartStepper();
    initCopyTextButtons();
    initPoCountdown();
    initPaymentDeadlineCountdown();
    initShippingLabelPrint();
    initScentFinder();
    initSidebarFadeEdge();
    initWordReveal();
    initFocusFirstValidationError();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPageBehaviors);
} else {
    initPageBehaviors();
}
