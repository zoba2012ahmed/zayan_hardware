(() => {
    'use strict';
    const dialog = document.getElementById('post-detail-modal');
    const frame = document.getElementById('post-detail-modal-frame');
    if (!(dialog instanceof HTMLDialogElement) || !(frame instanceof HTMLIFrameElement)) return;
    const closeModal = () => { if (dialog.open) dialog.close(); };
    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;
        if (target.closest('[data-close-post-modal]')) { closeModal(); return; }
        const opener = target.closest('a[data-post-modal-link]');
        if (!(opener instanceof HTMLAnchorElement)) return;
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (opener.target && opener.target !== '_self') return;
        event.preventDefault();
        const url = new URL(opener.href, window.location.href);
        url.searchParams.set('popup', '1');
        frame.src = url.toString();
        if (!dialog.open) dialog.showModal();
    });
    frame.addEventListener('load', () => {
        try {
            const frameDocument = frame.contentDocument;
            if (!frameDocument || !frameDocument.documentElement) return;
            let style = frameDocument.getElementById('post-modal-shell-overrides');
            if (!style) { style = frameDocument.createElement('style'); style.id = 'post-modal-shell-overrides'; frameDocument.head.appendChild(style); }
            style.textContent = [
                'html,body{min-height:100%;background:var(--color-bg);}',
                'body>.app>header,body>.app>.app__header,body>.app>.app__body>nav,body>.app>.app__body>.app__navigation{display:none!important;}',
                'body>.app>.app__body{display:block!important;min-height:100%;}',
                'body>.app>.app__body>.app__main{display:block!important;width:100%!important;max-width:none!important;margin:0!important;padding:0!important;}',
                '.issue-page-head{display:none!important;}',
                '.issue-layout{display:block!important;width:100%!important;max-width:none!important;margin:0!important;padding:0!important;}',
                '.issue-page{width:100%!important;max-width:none!important;margin:0!important;padding:.75rem!important;}',
                '.issue-sidebar{display:none!important;}',
                '@media(max-width:640px){.issue-page{padding:.55rem!important;}}'
            ].join('');
            frameDocument.addEventListener('click', (innerEvent) => {
                const innerTarget = innerEvent.target;
                if (innerTarget instanceof Element && innerTarget.closest('.issue-back')) { innerEvent.preventDefault(); closeModal(); }
            }, {once:true});
        } catch (_) { /* The standalone details URL remains the fallback. */ }
    });
    dialog.addEventListener('click', (event) => { if (event.target === dialog) closeModal(); });
    dialog.addEventListener('close', () => { frame.src = 'about:blank'; });
})();
