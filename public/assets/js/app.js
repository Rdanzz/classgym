import { initConfirmations } from './confirm.js';
import { showFlashMessages } from './flash.js';
import { initNavigation } from './navigation.js';
import { initUploadPreviews } from './upload-preview.js';
import { strings } from './strings.js';

function initAlerts() {
    document.addEventListener('click', (event) => {
        const button = event.target instanceof Element ? event.target.closest('[data-alert-dismiss]') : null;

        if (button) {
            button.closest('[data-alert]')?.remove();
        }
    });
}

function openInvalidDialog() {
    const invalidDialog = Array.from(document.querySelectorAll('dialog')).find((dialog) => dialog.querySelector('[aria-invalid="true"]'));
    invalidDialog?.showModal();
}

function initModals() {
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const opener = event.target.closest('[data-modal-open]');

        if (opener) {
            document.getElementById(opener.dataset.modalOpen)?.showModal();
            return;
        }

        const closer = event.target.closest('[data-modal-close]');

        if (closer) {
            closer.closest('dialog')?.close();
            return;
        }

        if (event.target instanceof HTMLDialogElement) {
            event.target.close();
        }
    });
}

function initLoadingButtons() {
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
            return;
        }

        if (form.hasAttribute('data-confirm') && form.dataset.confirmed !== 'true') {
            return;
        }

        form.querySelectorAll('button[type="submit"][data-loading]').forEach((button) => {
            const label = button.querySelector('span');
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');

            if (label) {
                label.textContent = button.dataset.loading || strings.loading || label.textContent;
            }
        });
    });
}

initNavigation();
initAlerts();
initModals();
initConfirmations();
initLoadingButtons();
initUploadPreviews();
showFlashMessages().then(openInvalidDialog);
