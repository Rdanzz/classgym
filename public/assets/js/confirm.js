import { strings } from './strings.js';

async function askForConfirmation(element) {
    const labels = strings.confirm || {};
    const options = {
        title: element.dataset.confirmTitle || labels.title,
        text: element.dataset.confirm || labels.text,
        icon: element.dataset.confirmTone === 'danger' ? 'warning' : 'question',
        showCancelButton: true,
        confirmButtonText: element.dataset.confirmButton || labels.confirm,
        cancelButtonText: labels.cancel,
        reverseButtons: true,
        focusCancel: true,
        buttonsStyling: true,
    };

    if (!window.Swal) {
        return window.confirm([options.title, options.text].filter(Boolean).join('\n\n'));
    }

    const result = await window.Swal.fire(options);

    return result.isConfirmed;
}

export function initConfirmations() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm') || form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();

        if (await askForConfirmation(form)) {
            form.dataset.confirmed = 'true';
            form.requestSubmit(event.submitter || undefined);
        }
    });
}
