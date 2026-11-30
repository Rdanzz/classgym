const element = document.getElementById('ui-strings');

let parsed = {};

if (element) {
    try {
        parsed = JSON.parse(element.textContent || '{}');
    } catch {
        parsed = {};
    }
}

export const strings = parsed;
