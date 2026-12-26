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

    const discussionFeed = document.querySelector('[data-endpoint][data-next-offset]');
    const discussionSentinel = document.querySelector('[data-discussion-sentinel]');
    const discussionLoadButton = document.querySelector('[data-load-more]');
    const discussionLoading = document.querySelector('[data-discussion-loading]');

    if (discussionFeed instanceof HTMLElement) {
        let loadingDiscussionPage = false;
        const loadDiscussionPage = async () => {
            if (loadingDiscussionPage || discussionFeed.dataset.hasMore !== '1') return;
            loadingDiscussionPage = true;
            if (discussionLoading instanceof HTMLElement) discussionLoading.hidden = false;
            if (discussionLoadButton instanceof HTMLButtonElement) discussionLoadButton.disabled = true;
            try {
                const url = new URL(discussionFeed.dataset.endpoint || '', window.location.href);
                url.searchParams.set('sort', discussionFeed.dataset.sort || 'newest');
                url.searchParams.set('q', discussionFeed.dataset.search || '');
                url.searchParams.set('offset', discussionFeed.dataset.nextOffset || '0');
                url.searchParams.set('comment_start', discussionFeed.dataset.commentStart || '0');
                const response = await fetch(url.toString(), {
                    credentials: 'same-origin',
                    headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html'}
                });
                if (!response.ok) throw new Error('discussion_page_failed');
                const html = await response.text();
                const parsed = new DOMParser().parseFromString(html, 'text/html');
                const page = parsed.querySelector('.discussion-feed-page');
                if (!(page instanceof HTMLElement)) throw new Error('discussion_page_invalid');
                discussionFeed.querySelector('[data-discussion-empty]')?.remove();
                const existingIds = new Set(Array.from(discussionFeed.querySelectorAll('[id^="reply-"]')).map((node) => node.id));
                Array.from(page.children).forEach((node) => {
                    if (!(node instanceof HTMLElement)) return;
                    if (node.id && existingIds.has(node.id)) return;
                    discussionFeed.appendChild(document.importNode(node, true));
                });
                discussionFeed.dataset.nextOffset = page.dataset.nextOffset || discussionFeed.dataset.nextOffset || '0';
                discussionFeed.dataset.commentStart = page.dataset.commentStart || discussionFeed.dataset.commentStart || '0';
                discussionFeed.dataset.hasMore = page.dataset.hasMore || '0';
                if (discussionLoadButton instanceof HTMLButtonElement) {
                    discussionLoadButton.hidden = discussionFeed.dataset.hasMore !== '1';
                    discussionLoadButton.textContent = 'تحميل المزيد من التعليقات';
                }
            } catch (_) {
                if (discussionLoadButton instanceof HTMLButtonElement) {
                    discussionLoadButton.hidden = false;
                    discussionLoadButton.textContent = 'تعذر التحميل — حاول مرة أخرى';
                }
            } finally {
                loadingDiscussionPage = false;
                if (discussionLoading instanceof HTMLElement) discussionLoading.hidden = true;
                if (discussionLoadButton instanceof HTMLButtonElement) discussionLoadButton.disabled = false;
            }
        };

        discussionLoadButton?.addEventListener('click', loadDiscussionPage);
        if ('IntersectionObserver' in window && discussionSentinel instanceof HTMLElement) {
            const observer = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) loadDiscussionPage();
            }, {rootMargin: '420px 0px'});
            observer.observe(discussionSentinel);
        } else if (discussionLoadButton instanceof HTMLButtonElement) {
            discussionLoadButton.hidden = discussionFeed.dataset.hasMore !== '1';
        }
    }

})();
