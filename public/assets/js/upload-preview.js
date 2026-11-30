import { strings } from './strings.js';

function formatBytes(bytes) {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(0)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function showPreview(wrapper, file) {
    const preview = wrapper.querySelector('[data-file-preview]');

    if (!preview) {
        return;
    }

    if (!file || !file.type.startsWith('image/')) {
        preview.hidden = true;
        preview.removeAttribute('src');
        return;
    }

    const reader = new FileReader();
    reader.addEventListener('load', () => {
        preview.src = String(reader.result);
        preview.hidden = false;
    });
    reader.readAsDataURL(file);
}

export function initUploadPreviews() {
    document.querySelectorAll('[data-file-input]').forEach((wrapper) => {
        const input = wrapper.querySelector('input[type="file"]');
        const nameLabel = wrapper.querySelector('[data-file-name]');

        if (!input || !nameLabel) {
            return;
        }

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            nameLabel.textContent = file ? `${file.name} (${formatBytes(file.size)})` : (strings.noFile || '');

            if (input.dataset.preview === 'true') {
                showPreview(wrapper, file);
            }
        });
    });
}
