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

document.addEventListener('submit', (event) => {
    const { confirm } = event.target.dataset;
    if (confirm && !window.confirm(confirm)) {
        event.preventDefault();
    }
});
