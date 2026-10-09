const errorClass = 'text-[13px] leading-5 text-red-600 dark:text-red-400';
const invalidClass = ['!border-red-500', 'focus:!border-red-500', 'focus:!ring-2', 'focus:!ring-red-500'];
window.__mmscErrorId ||= 0;

function fieldLabel(field) {
    const associatedLabel = field.labels?.[0]
        || (field.id ? document.querySelector(`label[for="${CSS.escape(field.id)}"]`) : null)
        || field.parentElement?.querySelector(':scope > label');
    const labelClone = associatedLabel?.cloneNode(true);
    labelClone?.querySelectorAll('input, select, textarea, button, [data-form-error], [role="alert"], p').forEach(node => node.remove());
    const label = field.getAttribute('aria-label')
        || associatedLabel?.querySelector(':scope > span')?.textContent
        || labelClone?.textContent;
    const fallback = (field.name || 'This field').replace(/[_.\[\]]+/g, ' ').replace(/\b\w/g, character => character.toUpperCase());
    return (label || fallback)
        .replace(/[*:]/g, '').replace(/\s+/g, ' ').trim();
}

function fieldMessage(field) {
    if (field.dataset.validationMessage) return field.dataset.validationMessage;
    const label = fieldLabel(field);
    const validity = field.validity;
    if (validity.valueMissing) return `${label} is required.`;
    if (field.dataset.matchField) return field.dataset.matchMessage || `${fieldLabel(field)} does not match.`;
    if (validity.typeMismatch && field.type === 'email') return `Enter a valid ${label.toLowerCase()}.`;
    if (validity.patternMismatch) return field.dataset.patternMessage || `${label} has an invalid format.`;
    if (validity.tooShort) return `${label} must be at least ${field.minLength} characters.`;
    if (validity.tooLong) return `${label} must be no more than ${field.maxLength} characters.`;
    if (validity.rangeUnderflow || validity.rangeOverflow) return `${label} is outside the allowed range.`;
    if (validity.badInput) return `Enter a valid ${label.toLowerCase()}.`;
    return `${label} is invalid.`;
}

function errorNode(field) {
    const describedError = (field.getAttribute('aria-describedby') || '').split(/\s+/)
        .map(id => document.getElementById(id))
        .find(node => node?.hasAttribute('data-form-error'));
    if (describedError) return describedError;
    if (!field.dataset.validationErrorId) {
        field.dataset.validationErrorId = `${field.id || field.name || 'field'}-validation-error-${++window.__mmscErrorId}`
            .replace(/[^a-zA-Z0-9_-]/g, '-');
    }
    const id = field.dataset.validationErrorId;
    let node = document.getElementById(id);
    if (!node) {
        node = document.createElement('p');
        node.id = id;
        node.className = `mt-1 min-h-5 ${errorClass}`;
        node.setAttribute('role', 'alert');
        field.insertAdjacentElement('afterend', node);
    }
    node.hidden = false;
    return node;
}

function setInvalid(field, message) {
    const describedError = (field.getAttribute('aria-describedby') || '').split(/\s+/)
        .map(id => document.getElementById(id))
        .find(node => node?.hasAttribute('data-form-error'));
    const generatedError = field.dataset.validationErrorId
        ? document.getElementById(field.dataset.validationErrorId)
        : null;
    const existingNode = describedError || generatedError;

    if (!message && !existingNode) {
        field.setAttribute('aria-invalid', 'false');
        field.classList.remove(...invalidClass);
        return;
    }

    const node = existingNode || errorNode(field);
    node.textContent = message;
    if (node.id === field.dataset.validationErrorId) node.hidden = !message;
    field.setAttribute('aria-invalid', message ? 'true' : 'false');
    if (message) {
        const describedBy = new Set((field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
        describedBy.add(node.id);
        field.setAttribute('aria-describedby', [...describedBy].join(' '));
        field.classList.add(...invalidClass);
    } else {
        const describedBy = (field.getAttribute('aria-describedby') || '').split(/\s+/)
            .filter(id => !field.dataset.validationErrorId || id !== node.id);
        describedBy.length ? field.setAttribute('aria-describedby', describedBy.join(' ')) : field.removeAttribute('aria-describedby');
        field.classList.remove(...invalidClass);
    }
}

function shouldValidate(field) {
    return field instanceof HTMLElement
        && field.matches('input:not([type="hidden"]), select, textarea')
        && !field.disabled
        && !field.readOnly
        && field.getClientRects().length > 0
        && !field.closest('[hidden], [aria-hidden="true"]');
}

function validateField(field) {
    if (!shouldValidate(field)) return true;
    const matches = !field.dataset.matchField
        || field.value === document.querySelector(`[name="${CSS.escape(field.dataset.matchField)}"]`)?.value;
    const valid = field.checkValidity() && matches;
    setInvalid(field, valid ? '' : fieldMessage(field));
    return valid;
}

function alpineFieldContext(field) {
    const model = field.getAttribute('x-model') || '';
    const root = field.closest('[data-admission-validation]');
    const data = root && window.Alpine?.$data(root);
    if (!data) return null;

    const [scope, ...path] = model.split('.');
    const key = path.join('.');
    const methodName = scope === 'f' ? 'fieldInvalid' : (scope === 'wiForm' ? 'wiFieldInvalid' : null);
    if (!key || !methodName || typeof data[methodName] !== 'function') return null;
    return { data, key, methodName };
}

function validateAlpineField(field, markTouched = false) {
    const context = alpineFieldContext(field);
    if (!context) return false;
    const { data, key, methodName } = context;
    if (markTouched && data.touchedFields) data.touchedFields[key] = true;
    if (markTouched && data.addressTouched && key.startsWith('address_')) data.addressTouched[key] = true;
    const attemptedKey = methodName === 'wiFieldInvalid' ? 'wiValidationAttempted' : null;
    const wasAttempted = attemptedKey ? data[attemptedKey] : undefined;
    if (attemptedKey && markTouched) data[attemptedKey] = true;
    const invalid = !!data[methodName](key);
    if (attemptedKey && markTouched) data[attemptedKey] = wasAttempted;
    const errorBag = methodName === 'wiFieldInvalid' ? data.wiErrors : data.errors;
    const customMessage = data.clientFieldMessage?.(key)
        || (methodName === 'wiFieldInvalid' && key === 'lrn' ? data.wiLrnError : '')
        || errorBag?.[key]?.[0];
    const label = fieldLabel(field);
    const requiredMessage = field instanceof HTMLSelectElement
        ? `Select ${label.toLowerCase()}.`
        : `${label} is required.`;
    const message = customMessage || (!String(field.value || '').trim() ? requiredMessage : fieldMessage(field));
    setInvalid(field, invalid ? message : '');
    return true;
}

function installFormValidation() {
    if (window.__mmscFormValidationInstalled) return;
    window.__mmscFormValidationInstalled = true;

    document.querySelectorAll('form').forEach(form => { form.noValidate = true; });
    const serverInvalidFields = [...document.querySelectorAll('[aria-invalid="true"]')].filter(field => field.getClientRects().length);
    serverInvalidFields.forEach(field => {
        field.classList.add(...invalidClass);
        field.classList.add('border-red-500');
    });
    if (serverInvalidFields.length) window.setTimeout(() => {
        serverInvalidFields[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        serverInvalidFields[0].focus({ preventScroll: true });
    }, 80);

    document.addEventListener('blur', event => {
        if (!shouldValidate(event.target)) return;
        const form = event.target.closest('form');
        if (form?.hasAttribute('data-login-form')) return;
        if (form?.hasAttribute('data-validate-on-submit-only')
            && !String(event.target.value || '').trim()
            && event.target.getAttribute('aria-invalid') !== 'true') return;
        if (!validateAlpineField(event.target, true)) validateField(event.target);
    }, true);

    document.addEventListener('focusin', event => {
        const form = event.target.closest?.('form');
        if (form) form.noValidate = true;
    }, true);

    document.addEventListener('input', event => {
        const field = event.target;
        if (!shouldValidate(field)) return;
        if (field.closest('form')?.hasAttribute('data-login-form')) return;
        queueMicrotask(() => {
            if (field.getAttribute('aria-invalid') === 'true') {
                if (!validateAlpineField(field)) validateField(field);
            }
            const key = field.name || field.id;
            if (key) [...document.querySelectorAll(`[data-match-field="${CSS.escape(key)}"]`)]
                .filter(dependent => dependent.getAttribute('aria-invalid') === 'true')
                .forEach(validateField);
        });
    }, true);

    document.addEventListener('change', event => {
        const field = event.target;
        if (field.closest('form')?.hasAttribute('data-login-form')) return;
        if (shouldValidate(field) && field.getAttribute('aria-invalid') === 'true') queueMicrotask(() => validateField(field));
    }, true);

    document.addEventListener('click', event => {
        const button = event.target.closest?.('button');
        if (!button || !/wiGoTo|wiSubmit/.test(button.getAttribute('@click') || button.getAttribute('x-on:click') || '')) return;
        const root = button.closest('[data-admission-validation]');
        if (!root) return;
        queueMicrotask(() => {
            const fields = [...root.querySelectorAll('[x-model^="wiForm."]')].filter(shouldValidate);
            const invalid = fields.filter(field => validateAlpineField(field));
            const first = invalid[0];
            if (first) {
                first.scrollIntoView({ behavior: 'smooth', block: 'center' });
                first.focus({ preventScroll: true });
            }
        });
    }, true);

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.hasAttribute('data-login-form')) return;
        form.noValidate = true;
        const fields = [...form.querySelectorAll('input:not([type="hidden"]), select, textarea')].filter(shouldValidate);
        const invalidFields = fields.filter(field => !validateField(field));
        if (invalidFields.length) {
            event.preventDefault();
            const first = invalidFields[0];
            first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            first.focus({ preventScroll: true });
        }
    }, true);

    document.addEventListener('mmsc:validation-errors', event => {
        const errors = event.detail?.errors || {};
        const invalid = [];
        for (const [key, rawMessages] of Object.entries(errors)) {
            const message = (Array.isArray(rawMessages) ? rawMessages : [rawMessages]).filter(Boolean).join(' ');
            const candidates = [...document.querySelectorAll('input[name], select[name], textarea[name], input[x-model], select[x-model], textarea[x-model]')]
                .filter(field => {
                    const model = field.getAttribute('x-model') || '';
                    return field.name === key || field.name === `${key}[]`
                        || model === key || model.endsWith(`.${key}`)
                        || (key.includes('.') && model.endsWith(`.${key.split('.').at(-1)}`));
                });
            for (const field of candidates) {
                setInvalid(field, message);
                if (field.getClientRects().length) invalid.push(field);
            }
        }
        const first = invalid[0];
        if (first) window.setTimeout(() => {
            first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            first.focus({ preventScroll: true });
        }, 120);
    });

    const nativeFetch = window.fetch.bind(window);
    window.fetch = async (...args) => {
        const response = await nativeFetch(...args);
        if (response.status === 422) {
            response.clone().json().then(payload => {
                if (payload?.errors) document.dispatchEvent(new CustomEvent('mmsc:validation-errors', { detail: payload }));
            }).catch(() => {});
        }
        return response;
    };
}

window.MmscFormValidation = { setInvalid, validateField, validateAlpineField };
installFormValidation();
document.addEventListener('alpine:init', installFormValidation, { once: true });
