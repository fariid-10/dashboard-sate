import './bootstrap';

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

// Conditional focusgroup polyfill (modern-web-guidance: tabs)
if (!Object.hasOwn(HTMLElement.prototype, 'focusGroup')) {
    import('@microsoft/focusgroup-polyfill')
        .then((mod) => {
            if (typeof mod.polyfill === 'function') {
                mod.polyfill();
            }
        })
        .catch(() => {});
}

// Light-dismiss fallback for <dialog closedby="any"> where closedBy is unsupported (modern-web-guidance: dialog)
function initNativeDialogs() {
    const supportsClosedBy = 'closedBy' in HTMLDialogElement.prototype;
    const isOutside = (e, dialog) => {
        const r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };

    document.querySelectorAll('dialog').forEach((dialog) => {
        dialog.addEventListener('close', () => {
            dialog.returnValue = '';
        });

        if (!supportsClosedBy && dialog.getAttribute('closedby') === 'any') {
            let pressedOutside = false;
            dialog.addEventListener('pointerdown', (e) => {
                pressedOutside = isOutside(e, dialog);
            });
            dialog.addEventListener('pointerup', (e) => {
                if (pressedOutside && isOutside(e, dialog)) {
                    dialog.close();
                }
            });
        }
    });

    // Wire declarative confirmation delete dialog if present
    const deleteDialog = document.getElementById('confirm-delete-dialog');
    if (deleteDialog) {
        const messageEl = deleteDialog.querySelector('[data-delete-message]');
        const formEl = deleteDialog.querySelector('form[data-delete-form]');

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('[data-confirm-delete-url]');
            if (!trigger) return;
            e.preventDefault();
            if (formEl) {
                formEl.setAttribute('action', trigger.getAttribute('data-confirm-delete-url'));
            }
            if (messageEl) {
                messageEl.textContent =
                    trigger.getAttribute('data-confirm-delete-message') ||
                    'Tindakan ini akan menghapus data secara permanen.';
            }
            deleteDialog.showModal();
        });
    }
}

document.addEventListener('DOMContentLoaded', initNativeDialogs);

Alpine.start();
