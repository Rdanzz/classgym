import { strings } from './strings.js';

function collectMessages() {
    const container = document.querySelector('[data-flash-messages]');

    if (!container) {
        return [];
    }

    const messages = Array.from(container.querySelectorAll('[data-flash]')).map((element) => ({
        tone: element.dataset.flashTone === 'error' ? 'error' : 'success',
        text: element.textContent.trim(),
    }));

    container.remove();

    return messages.filter((message) => message.text !== '');
}

async function showMessage(message) {
    const labels = strings.flash || {};

    if (!window.Swal) {
        window.alert(message.text);
        return;
    }

    await window.Swal.fire({
        icon: message.tone,
        title: labels[message.tone],
        text: message.text,
        confirmButtonText: labels.close,
        buttonsStyling: true,
    });
}

export async function showFlashMessages() {
    for (const message of collectMessages()) {
        await showMessage(message);
    }
}
