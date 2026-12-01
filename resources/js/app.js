import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import { copyBatchReport, formatInstantIpeField } from './instant-ipe';
import { serviceRequestCopy } from './service-request-copy';

window.copyBatchReport = copyBatchReport;
window.serviceRequestCopy = serviceRequestCopy;
Alpine.plugin(focus);
window.Alpine = Alpine;
Alpine.start();

document.addEventListener('change', ({ target }) => {
    if (!target.matches('[data-configure]') || !target.form) {
        return;
    }

    const button = document.createElement('button');
    button.type = 'submit';
    button.name = '_configure';
    button.value = '1';
    button.formNoValidate = true;
    button.hidden = true;
    target.form.append(button);
    target.form.requestSubmit(button);
    button.remove();
});

document.addEventListener('input', ({ target }) => {
    if (target.matches('[data-tracking]')) {
        formatInstantIpeField(target, target.dataset.tracking === 'bulk');
    }
});

const toast = document.querySelector('[data-feedback-toast]');
const progress = document.querySelector('[data-request-progress]');
let pendingForm;
const timeoutNotice = document.querySelector('[data-request-timeout]');
const requestTimeoutMs = 30_000;
let progressTimeout;
let resumingSubmission = false;

for (const notice of [toast, timeoutNotice]) {
    notice?.querySelector('[data-dismiss-feedback]')?.addEventListener('click', () => {
        notice.hidden = true;
    });
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    const submitter = event.submitter;
    const method = submitter?.getAttribute('formmethod') ?? form.getAttribute('method') ?? 'get';
    const target = submitter?.getAttribute('formtarget') ?? form.getAttribute('target');

    if (resumingSubmission && pendingForm === form) {
        return;
    }

    if (event.defaultPrevented) {
        return;
    }

    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }

    if (!progress || method.toLowerCase() !== 'post'
        || (target && target !== '_self') || form.hasAttribute('data-skip-progress')
        || submitter?.name === '_configure') {
        return;
    }

    if (pendingForm) {
        event.preventDefault();
        return;
    }

    pendingForm = form;
    form.setAttribute('aria-busy', 'true');
    progress.hidden = false;

    event.preventDefault();
    const label = form.querySelector('[data-verify-label]');
    if (label && form.hasAttribute('data-verification-form')) {
        label.textContent = 'Verifying…';
    }

    // Let the browser paint the loading state before navigating.
    let resumed = false;
    const resume = () => {
        if (resumed || pendingForm !== form || !form.isConnected) {
            return;
        }

        resumed = true;
        clearTimeout(fallback);
        progressTimeout = setTimeout(() => {
            progress.hidden = true;
            form.removeAttribute('aria-busy');
            if (label) {
                label.textContent = 'Awaiting confirmation…';
            }
            if (toast) {
                toast.hidden = true;
            }
            if (timeoutNotice) {
                timeoutNotice.hidden = false;
            }
        }, requestTimeoutMs);

        resumingSubmission = true;
        form.requestSubmit(submitter ?? undefined);
        resumingSubmission = false;
    };
    const fallback = setTimeout(resume, 150);
    requestAnimationFrame(() => requestAnimationFrame(resume));
});

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }
    clearTimeout(progressTimeout);
    if (timeoutNotice) {
        timeoutNotice.hidden = true;
    }
    pendingForm?.removeAttribute('aria-busy');
    const label = pendingForm?.querySelector('[data-verify-label]');
    if (label) {
        label.textContent = 'Verify';
    }
    pendingForm = undefined;
    if (progress) {
        progress.hidden = true;
    }
});
