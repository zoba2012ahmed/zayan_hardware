(() => {
    'use strict';

    const openDialog = (id) => {
        const dialog = document.getElementById(id);
        if (dialog instanceof HTMLDialogElement && typeof dialog.showModal === 'function') dialog.showModal();
    };

    document.addEventListener('click', async (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

        const startInlineEdit = target.closest('[data-start-inline-edit]');
        if (startInlineEdit) {
            const card = startInlineEdit.closest('.reply-card');
            const wrap = card?.querySelector('[data-inline-edit-wrap]');
            const body = wrap?.querySelector('[data-reply-body]');
            const form = wrap?.querySelector('[data-inline-reply-edit]');
            if (body instanceof HTMLElement && form instanceof HTMLFormElement) {
                body.hidden = true;
                form.hidden = false;
                const textarea = form.querySelector('[data-content-textarea]');
                if (textarea instanceof HTMLTextAreaElement) textarea.focus();
            }
            return;
        }

        const cancelInlineEdit = target.closest('[data-cancel-inline-edit]');
        if (cancelInlineEdit) {
            const form = cancelInlineEdit.closest('[data-inline-reply-edit]');
            const wrap = cancelInlineEdit.closest('[data-inline-edit-wrap]');
            const body = wrap?.querySelector('[data-reply-body]');
            if (form instanceof HTMLFormElement && body instanceof HTMLElement) {
                form.reset();
                form.hidden = true;
                body.hidden = false;
            }
            return;
        }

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
                const feedback = document.querySelector('[data-copy-feedback]');
                if (feedback instanceof HTMLElement) {
                    feedback.textContent = isPostId ? 'تم نسخ رقم المنشور' : 'تم نسخ رابط المنشور';
                    window.setTimeout(() => { feedback.textContent = ''; }, 2200);
                }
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
                    discussionLoadButton.setAttribute('aria-label', 'تحميل المزيد من التعليقات');
                    discussionLoadButton.title = 'تحميل المزيد من التعليقات';
                }
            } catch (_) {
                if (discussionLoadButton instanceof HTMLButtonElement) {
                    discussionLoadButton.hidden = false;
                    discussionLoadButton.setAttribute('aria-label', 'تعذر التحميل — حاول مرة أخرى');
                    discussionLoadButton.title = 'تعذر التحميل — حاول مرة أخرى';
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


    const newDiscussionIndicator = document.querySelector('[data-new-discussion]');
    if (discussionFeed instanceof HTMLElement && newDiscussionIndicator instanceof HTMLButtonElement) {
        let lastSeenReplyId = Number(discussionFeed.dataset.afterId || '0');
        let pendingNewNodes = [];
        let pendingCommentStart = Number(discussionFeed.dataset.commentStart || '0');
        let pollingDiscussion = false;

        const pollNewDiscussion = async () => {
            if (pollingDiscussion || document.visibilityState !== 'visible') return;
            pollingDiscussion = true;
            try {
                const url = new URL(discussionFeed.dataset.endpoint || '', window.location.href);
                url.searchParams.set('sort', discussionFeed.dataset.sort || 'newest');
                url.searchParams.set('q', discussionFeed.dataset.search || '');
                url.searchParams.set('after_id', String(lastSeenReplyId));
                url.searchParams.set('offset', '0');
                url.searchParams.set('comment_start', String(pendingCommentStart));
                const response = await fetch(url.toString(), {
                    credentials: 'same-origin',
                    headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html'}
                });
                if (!response.ok) return;
                const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
                const page = parsed.querySelector('.discussion-feed-page');
                if (!(page instanceof HTMLElement)) return;
                const currentStatus = page.dataset.currentStatus || '';
                if (currentStatus && currentStatus !== discussionFeed.dataset.currentStatus) {
                    discussionFeed.dataset.currentStatus = currentStatus;
                    const statusLabels = {open: 'نشط', in_progress: 'قيد المتابعة', awaiting_confirmation: 'قيد المتابعة', resolved: 'تم الحل', closed_unresolved: 'مغلق'};
                    const label = statusLabels[currentStatus] || currentStatus;
                    const stateNode = document.querySelector('[data-issue-state]');
                    const summaryNode = document.querySelector('[data-issue-status-summary]');
                    const updateNode = document.querySelector('[data-live-status-update]');
                    if (stateNode instanceof HTMLElement) {
                        stateNode.textContent = label;
                        stateNode.classList.toggle('issue-state--resolved', currentStatus === 'resolved');
                        stateNode.classList.toggle('issue-state--closed', currentStatus === 'closed_unresolved');
                    }
                    if (summaryNode instanceof HTMLElement) summaryNode.textContent = label;
                    document.querySelectorAll('[data-accepted-label]').forEach((acceptedLabel) => {
                        if (!(acceptedLabel instanceof HTMLElement)) return;
                        acceptedLabel.textContent = currentStatus === 'resolved' ? '✓ الحل المعتمد' : '✓ أفضل إجابة سابقة';
                        acceptedLabel.closest('.reply-card')?.classList.toggle('reply-card--accepted', currentStatus === 'resolved');
                    });
                    const acceptedSummary = document.querySelector('[data-accepted-summary]');
                    if (acceptedSummary instanceof HTMLElement) acceptedSummary.textContent = currentStatus === 'resolved' ? 'الحل المعتمد' : 'إجابة معتمدة سابقًا';
                    if (updateNode instanceof HTMLElement) {
                        updateNode.textContent = 'تم تحديث حالة المشكلة: ' + label;
                        updateNode.hidden = false;
                    }
                }
                const engagementTargets = [
                    ['[data-engagement-views]', 'viewsCount'],
                    ['[data-engagement-likes]', 'likesCount'],
                    ['[data-engagement-comments]', 'commentsCount'],
                    ['[data-engagement-replies]', 'repliesCount']
                ];
                engagementTargets.forEach(([selector, field]) => {
                    const target = document.querySelector(selector);
                    const value = page.dataset[field];
                    if (target instanceof HTMLElement && value !== undefined) target.textContent = value;
                });
                const existingIds = new Set([
                    ...Array.from(discussionFeed.querySelectorAll('[id^="reply-"]')).map((node) => node.id),
                    ...pendingNewNodes.map((node) => node.id)
                ]);
                const newNodes = Array.from(page.children).filter((node) => node instanceof HTMLElement && node.id.startsWith('reply-') && !existingIds.has(node.id));
                if (!newNodes.length) return;
                newNodes.forEach((node) => pendingNewNodes.push(document.importNode(node, true)));
                const pageAfterId = Number(page.dataset.afterId || '0');
                if (pageAfterId > lastSeenReplyId) lastSeenReplyId = pageAfterId;
                pendingCommentStart = Number(page.dataset.commentStart || pendingCommentStart);
                const count = pendingNewNodes.length;
                newDiscussionIndicator.setAttribute('aria-label', count + ' تعليقات وردود جديدة');
                newDiscussionIndicator.title = count + ' تعليقات وردود جديدة';
                newDiscussionIndicator.hidden = false;
            } catch (_) {
                // Polling is opportunistic; the discussion remains usable if a request fails.
            } finally {
                pollingDiscussion = false;
            }
        };

        const revealNewDiscussion = () => {
            if (!pendingNewNodes.length) return;
            const fragment = document.createDocumentFragment();
            const priorityNodes = [];
            const ordinaryNodes = [];
            pendingNewNodes.forEach((node) => {
                if (node.classList.contains('reply-card--accepted') || node.querySelector('.reply-pinned-badge')) priorityNodes.push(node);
                else ordinaryNodes.push(node);
            });
            const sort = discussionFeed.dataset.sort || 'newest';
            if (sort === 'newest') {
                [...priorityNodes, ...ordinaryNodes].forEach((node) => fragment.appendChild(node));
                discussionFeed.prepend(fragment);
            } else if (sort === 'oldest') {
                priorityNodes.forEach((node) => fragment.appendChild(node));
                discussionFeed.prepend(fragment);
                const ordinaryFragment = document.createDocumentFragment();
                ordinaryNodes.forEach((node) => ordinaryFragment.appendChild(node));
                discussionFeed.appendChild(ordinaryFragment);
            } else {
                priorityNodes.forEach((node) => fragment.appendChild(node));
                discussionFeed.prepend(fragment);
                ordinaryNodes.forEach((node) => discussionFeed.appendChild(node));
            }
            const firstNew = pendingNewNodes[0];
            firstNew.classList.add('reply-card--new');
            discussionFeed.dataset.afterId = String(lastSeenReplyId);
            discussionFeed.dataset.commentStart = String(pendingCommentStart);
            discussionFeed.dataset.nextOffset = String(Number(discussionFeed.dataset.nextOffset || '0') + pendingNewNodes.length);
            discussionFeed.querySelector('[data-discussion-empty]')?.remove();
            pendingNewNodes = [];
            newDiscussionIndicator.hidden = true;
            firstNew.scrollIntoView({behavior: 'smooth', block: 'start'});
        };

        newDiscussionIndicator.addEventListener('click', revealNewDiscussion);
        window.setInterval(pollNewDiscussion, 10000);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') pollNewDiscussion();
        });
    }


    document.addEventListener('submit', async (event) => {
        const form = event.target instanceof Element ? event.target.closest('[data-engagement-action]') : null;
        if (!(form instanceof HTMLFormElement)) return;
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const feedback = document.querySelector('[data-engagement-feedback]');
        if (button instanceof HTMLButtonElement) button.disabled = true;
        try {
            const payload = new FormData(form);
            payload.set('_ajax', '1');
            const response = await fetch(form.action, {
                method: 'POST',
                body: payload,
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
            });
            const result = await response.json();
            if (!response.ok || !result.ok) throw new Error(result.message || 'تعذر تحديث التفاعل.');
            const action = form.dataset.engagementAction;
            if (button instanceof HTMLButtonElement) {
                const active = action === 'like' ? Boolean(result.liked) : action === 'bookmark' ? Boolean(result.saved) : Boolean(result.following);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
                button.classList.toggle('is-active', active);
                const actionLabel = action === 'like'
                    ? (active ? 'إلغاء الإعجاب' : 'إعجاب')
                    : action === 'bookmark'
                        ? (active ? 'إزالة من المحفوظات' : 'حفظ')
                        : (active ? 'إلغاء المتابعة' : 'متابعة المنشور');
                button.setAttribute('aria-label', actionLabel);
                button.title = actionLabel;
            }
            const engagement = result.engagement || {};
            const targets = [
                ['[data-engagement-views]', 'views_count'],
                ['[data-engagement-likes]', 'likes_count'],
                ['[data-engagement-comments]', 'comments_count'],
                ['[data-engagement-replies]', 'replies_count']
            ];
            targets.forEach(([selector, key]) => {
                const target = document.querySelector(selector);
                if (target instanceof HTMLElement && engagement[key] !== undefined) target.textContent = String(engagement[key]);
            });
            if (feedback instanceof HTMLElement) feedback.textContent = 'تم تحديث التفاعل.';
        } catch (error) {
            if (feedback instanceof HTMLElement) feedback.textContent = error instanceof Error ? error.message : 'تعذر تحديث التفاعل.';
        } finally {
            if (button instanceof HTMLButtonElement) button.disabled = false;
        }
    });


    document.addEventListener('submit', async (event) => {
        const form = event.target instanceof Element ? event.target.closest('[data-reply-like-form]') : null;
        if (!(form instanceof HTMLFormElement)) return;
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        if (button instanceof HTMLButtonElement) button.disabled = true;
        try {
            const payload = new FormData(form);
            payload.set('_ajax', '1');
            const response = await fetch(form.action, {
                method: 'POST',
                body: payload,
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
            });
            const result = await response.json();
            if (!response.ok || !result.ok) throw new Error(result.message || 'تعذر تحديث الإعجاب.');
            if (button instanceof HTMLButtonElement) {
                button.setAttribute('aria-pressed', result.liked ? 'true' : 'false');
                button.classList.toggle('is-liked', Boolean(result.liked));
                const label = button.querySelector('[data-reply-like-label]');
                const count = button.querySelector('[data-reply-like-count]');
                if (label instanceof HTMLElement) label.textContent = result.liked ? 'إلغاء الإعجاب' : 'إعجاب';
                if (button instanceof HTMLButtonElement) {
                    const likeLabel = result.liked ? 'إلغاء الإعجاب' : 'إعجاب';
                    button.setAttribute('aria-label', likeLabel);
                    button.title = likeLabel;
                }
                if (count instanceof HTMLElement) count.textContent = String(result.count);
            }
        } catch (_) {
            // Keep the current state visible; the member can retry without losing their place.
        } finally {
            if (button instanceof HTMLButtonElement) button.disabled = false;
        }
    });

})();
