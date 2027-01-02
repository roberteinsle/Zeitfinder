// Loading state of buttons: locked, with a spinner and the text from data-busy.
const busy = new Map();

export function setBusy(button, text = button.dataset.busy) {
    if (busy.has(button)) {
        return;
    }
    busy.set(button, [...button.childNodes]);
    if (text) {
        // Keep the size, so nothing jumps when the text gets shorter.
        button.style.minWidth = `${button.offsetWidth}px`;
        const spinner = document.createElement('span');
        spinner.className = 'spinner';
        spinner.setAttribute('aria-hidden', 'true');
        button.replaceChildren(spinner, text);
        button.setAttribute('aria-busy', 'true');
    }
    button.disabled = true;
}

export function clearBusy(button) {
    const content = busy.get(button);
    if (!content) {
        return;
    }
    busy.delete(button);
    button.replaceChildren(...content);
    button.removeAttribute('aria-busy');
    button.style.minWidth = '';
    button.disabled = false;
}

export function initBusyForms() {
    document.querySelectorAll('form:not([data-allow-resubmit])').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }
            // After the browser has collected the form data: disabled buttons are not sent.
            window.setTimeout(() => {
                form.querySelectorAll('button:not([type="button"])').forEach((button) => {
                    setBusy(button, button === event.submitter ? button.dataset.busy : '');
                });
            }, 0);
        });
    });

    // "Back" can show the page exactly as it was left, with locked buttons.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            [...busy.keys()].forEach(clearBusy);
        }
    });
}
