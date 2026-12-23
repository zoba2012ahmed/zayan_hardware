(() => {
    'use strict';

    const openDialog = (id) => {
        const dialog = document.getElementById(id);
        if (dialog instanceof HTMLDialogElement && typeof dialog.showModal === 'function') dialog.showModal();
    };

    document.addEventListener('click', async (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

        const opener = target.closest('[data-open-dialog]');
        if (opener) {
            openDialog(opener.getAttribute('data-open-dialog') || '');
            return;
        }

        const closer = target.closest('[data-close-dialog]');
        if (closer) {
            const dialog = closer.closest('dialog');
            if (dialog instanceof HTMLDialogElement) dialog.close();
            return;
        }

        if (target.closest('[data-copy-issue-link]')) {
            const url = window.location.href;
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(url);
                } else {
                    const temporary = document.createElement('textarea');
                    temporary.value = url;
                    temporary.setAttribute('readonly', '');
                    temporary.style.position = 'fixed';
                    temporary.style.opacity = '0';
                    document.body.appendChild(temporary);
                    temporary.select();
                    document.execCommand('copy');
                    temporary.remove();
                }
                const button = target.closest('[data-copy-issue-link]');
                if (button) {
                    const oldText = button.textContent;
                    button.textContent = 'تم نسخ الرابط';
                    window.setTimeout(() => { button.textContent = oldText; }, 1800);
                }
            } catch (_) {
                window.prompt('انسخ رابط المنشور:', url);
            }
        }
    });

    document.querySelectorAll('[data-closure-form]').forEach((form) => {
        const textarea = form.querySelector('[data-outcome-text]');
        const label = form.querySelector('[data-outcome-label]');
        const radios = form.querySelectorAll('input[name="outcome"]');
        if (!(textarea instanceof HTMLTextAreaElement)) return;

        const update = () => {
            const selected = form.querySelector('input[name="outcome"]:checked');
            const success = selected instanceof HTMLInputElement && selected.value === 'success';
            if (label) label.textContent = success ? 'وصف الحل الذي تم الوصول إليه' : 'سبب فشل الإصلاح';
            textarea.placeholder = success ? 'اكتب الحل النهائي بالتفصيل...' : 'اكتب سبب تعثر الإصلاح...';
            textarea.required = true;
        };
        radios.forEach((radio) => radio.addEventListener('change', update));
        form.addEventListener('submit', (event) => {
            const selected = form.querySelector('input[name="outcome"]:checked');
            if (!selected || textarea.value.trim() === '') {
                event.preventDefault();
                if (!selected) radios[0]?.focus();
                else textarea.focus();
                textarea.setCustomValidity(textarea.value.trim() === '' ? 'هذا الحقل مطلوب.' : '');
                textarea.reportValidity();
                return;
            }
            textarea.setCustomValidity('');
        });
        textarea.addEventListener('input', () => textarea.setCustomValidity(''));
    });

    document.querySelectorAll('dialog[data-issue-dialog]').forEach((dialog) => {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog && dialog instanceof HTMLDialogElement) dialog.close();
        });
    });
})();
