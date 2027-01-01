// Vanilla JS only: no inline scripts or eval, so the strict CSP stays intact.
import { initOptionRows } from './options';
import { initClipboard } from './clipboard';
import { initPasskeys } from './passkeys';

function initConfirmForms() {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
}

// Removing options deletes their votes too: say how many before saving.
function initConfirmRemoval() {
    document.querySelectorAll('form[data-confirm-removal]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const marked = [...form.querySelectorAll('input[name="remove_options[]"]:checked')];
            if (marked.length === 0) {
                return;
            }
            const { one, many, votesOne, votesMany } = form.dataset;
            const votes = marked.reduce((sum, input) => sum + Number(input.dataset.votes), 0);
            const lines = [marked.length === 1 ? one : many.replace(':count', String(marked.length))];
            if (votes > 0) {
                lines.push(votes === 1 ? votesOne : votesMany.replace(':count', String(votes)));
            }
            if (!window.confirm(lines.join('\n\n'))) {
                event.preventDefault();
            }
        });
    });
}

// Unanswered options count as "no": say so once before sending, a second tap sends anyway.
function initMissingAnswers() {
    document.querySelectorAll('form[data-check-answers]').forEach((form) => {
        const notice = form.querySelector('[data-missing-answers]');
        const options = [...form.querySelectorAll('[data-answer-option]')];
        const isOpen = (option) => option.querySelector('input[type="radio"]:checked') === null;
        let warned = false;

        const refresh = () => {
            const open = options.filter(isOpen);
            options.forEach((option) => option.toggleAttribute('data-unanswered', open.includes(option)));
            notice.hidden = open.length === 0;
            notice.textContent = open.length === 1 ? notice.dataset.one : notice.dataset.many.replace(':count', String(open.length));
        };

        form.addEventListener('submit', (event) => {
            if (!warned && options.some(isOpen)) {
                event.preventDefault();
                warned = true;
                refresh();
            }
        });
        form.addEventListener('change', () => warned && refresh());
        // "All yes" / "all no" set the radios by script, which fires no change event.
        form.addEventListener('click', (event) => warned && event.target.closest('[data-set-all]') && refresh());
    });
}

function initSubmitOnce() {
    document.querySelectorAll('form:not([data-allow-resubmit])').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }
            form.querySelectorAll('button[type="submit"]').forEach((button) => {
                window.setTimeout(() => (button.disabled = true), 0);
            });
        });
    });
}

function initQuickAnswers() {
    document.querySelectorAll('[data-set-all]').forEach((button) => {
        button.addEventListener('click', () => {
            const value = button.dataset.setAll;
            const form = button.closest('form');
            form?.querySelectorAll(`input[type="radio"][value="${value}"]`).forEach((input) => {
                input.checked = true;
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initOptionRows();
    initClipboard();
    initPasskeys();
    initConfirmForms();
    initConfirmRemoval();
    initQuickAnswers();
    initMissingAnswers();
    initSubmitOnce();
});
