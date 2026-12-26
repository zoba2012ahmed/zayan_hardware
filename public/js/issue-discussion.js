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

        const copyTarget = target.closest('[data-copy-issue-link], [data-copy-post-id]');
        if (copyTarget) {
            const isPostId = copyTarget.hasAttribute('data-copy-post-id');
            const value = isPostId ? String(copyTarget.getAttribute('data-copy-post-id') || '') : window.location.href;
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(value);
                } else {
                    const temporary = document.createElement('textarea');
                    temporary.value = value;
                    temporary.setAttribute('readonly', '');
                    temporary.style.position = 'fixed';
                    temporary.style.opacity = '0';
                    document.body.appendChild(temporary);
                    temporary.select();
                    const copied = document.execCommand('copy');
                    temporary.remove();
                    if (!copied) throw new Error('clipboard_unavailable');
                }
                const oldText = copyTarget.textContent;
                copyTarget.textContent = isPostId ? 'تم نسخ الرقم' : 'تم نسخ الرابط';
                window.setTimeout(() => { copyTarget.textContent = oldText; }, 1800);
            } catch (_) {
                window.prompt(isPostId ? 'انسخ رقم المنشور:' : 'انسخ رابط المنشور:', value);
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
