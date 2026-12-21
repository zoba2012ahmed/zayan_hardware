'use strict';
(() => {
    const form = document.querySelector('[data-post-composer]');
    if (!form) return;

    const body = form.querySelector('[data-composer-description]');
    const count = form.querySelector('[data-description-count]');
    const cards = [...form.querySelectorAll('[data-type-card]')];
    const picker = form.querySelector('[data-media-input]');
    const gallery = form.querySelector('[data-media-list]');
    const mediaMenu = form.querySelector('[data-media-menu]');
    const mediaMenuPreview = form.querySelector('[data-media-menu-preview]');
    const mediaMenuClose = form.querySelector('[data-media-menu-close]');
    const mediaPreviewButton = form.querySelector('[data-media-preview]');
    const mediaCropButton = form.querySelector('[data-media-crop]');
    const mediaPrimaryButton = form.querySelector('[data-media-primary]');
    const mediaDeleteButton = form.querySelector('[data-media-delete]');
    const mediaPreviewDialog = form.querySelector('[data-media-preview-dialog]');
    const mediaPreviewImage = form.querySelector('[data-media-preview-image]');
    const mediaPreviewClose = form.querySelector('[data-media-preview-close]');
    const cropDialog = form.querySelector('[data-crop-dialog]');
    const cropViewport = form.querySelector('[data-crop-viewport]');
    const cropImage = form.querySelector('[data-crop-image]');
    const cropZoom = form.querySelector('[data-crop-zoom]');
    const cropStatus = form.querySelector('[data-crop-status]');
    const mediaStatus = form.querySelector('[data-media-status]');
    const cropBack = form.querySelector('[data-crop-back]');
    const cropSave = form.querySelector('[data-crop-save]');
    const publishButton = form.querySelector('[data-publish-button]');
    const publishLabel = form.querySelector('[data-publish-label]');
    const stepsList = form.querySelector('[data-steps-list]');
    const maxSteps = 30;
    let files = [];
    let activeIndex = -1;
    let selectedMediaIndex = -1;
    let menuPreviewUrl = null;
    let fullPreviewUrl = null;
    let cropUrl = null;
    let baseScale = 1;
    let zoom = 1;
    let offsetX = 0;
    let offsetY = 0;
    let renderedWidth = 0;
    let pointer = null;

    const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

    function updateCount() {
        if (count && body) {
            count.textContent = body.value.length.toLocaleString('ar-EG') + ' / ' + body.maxLength.toLocaleString('ar-EG');
        }
    }

    function resizeBody() {
        if (!body) return;
        body.style.height = 'auto';
        body.style.height = body.scrollHeight + 'px';
    }

    function syncStepActions() {
        if (!stepsList) return;
        const rows = [...stepsList.querySelectorAll('[data-step-row]')];
        rows.forEach((row, index) => {
            const action = row.querySelector('.post-composer__step-action');
            const isLast = index === rows.length - 1;
            if (!action) return;
            action.textContent = isLast ? '+' : '×';
            action.classList.toggle('is-add', isLast);
            action.setAttribute('aria-label', isLast ? 'إضافة خطوة بعد هذه الخطوة' : 'حذف الخطوة');
            action.title = isLast ? 'إضافة خطوة' : 'حذف الخطوة';
        });
    }

    function renumberSteps() {
        if (!stepsList) return;
        [...stepsList.querySelectorAll('[data-step-row]')].forEach((row, index) => {
            const number = row.querySelector('.post-composer__step-number');
            if (number) number.textContent = String(index + 1).toLocaleString('ar-EG');
        });
        syncStepActions();
    }

    function addStep(value = '', focus = true) {
        if (!stepsList) return;
        const existingRows = [...stepsList.querySelectorAll('[data-step-row]')];
        const emptyInput = existingRows
            .map((row) => row.querySelector('.post-composer__step-input'))
            .find((field) => field && !field.value.trim());
        if (emptyInput) {
            emptyInput.setCustomValidity('اكتب الخطوة الحالية أولاً قبل إضافة خطوة جديدة.');
            emptyInput.reportValidity();
            emptyInput.focus();
            return;
        }
        if (existingRows.length >= maxSteps) return;
        const row = document.createElement('div');
        row.className = 'post-composer__step-row';
        row.dataset.stepRow = '';

        const number = document.createElement('span');
        number.className = 'post-composer__step-number';
        number.setAttribute('aria-hidden', 'true');

        const field = document.createElement('div');
        field.className = 'post-composer__step-field';

        const input = document.createElement('input');
        input.type = 'text';
        input.name = 'steps[]';
        input.maxLength = 2000;
        input.className = 'field__input post-composer__step-input';
        input.placeholder = 'اكتب الخطوة هنا...';
        input.value = value;
        input.setAttribute('aria-label', 'خطوة فنية');

        const characterCount = document.createElement('span');
        characterCount.className = 'post-composer__step-count';
        characterCount.textContent = input.value.length.toLocaleString('ar-EG') + ' / ' + input.maxLength.toLocaleString('ar-EG');

        const action = document.createElement('button');
        action.type = 'button';
        action.className = 'post-composer__step-action';
        action.addEventListener('click', () => {
            const rows = [...stepsList.querySelectorAll('[data-step-row]')];
            if (row === rows[rows.length - 1]) {
                addStep('', true);
                return;
            }
            row.remove();
            renumberSteps();
        });

        input.addEventListener('input', () => {
            input.setCustomValidity('');
            characterCount.textContent = input.value.length.toLocaleString('ar-EG') + ' / ' + input.maxLength.toLocaleString('ar-EG');
        });

        input.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' || event.isComposing) return;
            event.preventDefault();
            addStep('', true);
        });

        field.append(input, characterCount);
        row.append(number, field, action);
        stepsList.append(row);
        renumberSteps();
        if (focus) input.focus();
    }

    if (stepsList && !stepsList.querySelector('[data-step-row]')) addStep('', false);

    function updateType() {
        const type = form.querySelector('[name="content_type"]:checked')?.value || form.querySelector('[name="content_type"]')?.value || 'help_request';
        cards.forEach((card) => card.classList.toggle('is-selected', Boolean(card.querySelector('input')?.checked)));
        if (body) {
            body.required = type !== 'work_showcase';
            body.minLength = type === 'work_showcase' ? 0 : 10;
            body.maxLength = type === 'work_showcase' ? 1000 : 10000;
            updateCount();
        }
        if (publishLabel) publishLabel.textContent = type === 'work_showcase' ? 'حفظ في طاولتي' : 'نشر';
    }

    function syncFiles() {
        const transfer = new DataTransfer();
        files.forEach((file) => transfer.items.add(file));
        picker.files = transfer.files;
    }

    function updateMediaStatus(message = '', isError = false) {
        if (!mediaStatus) return;
        mediaStatus.textContent = message || (files.length ? 'تم اختيار ' + files.length.toLocaleString('ar-EG') + ' من 8 صور.' : '');
        mediaStatus.classList.toggle('is-error', isError);
    }

    function closeMediaMenu() {
        if (mediaMenu?.open) mediaMenu.close();
        if (menuPreviewUrl) URL.revokeObjectURL(menuPreviewUrl);
        menuPreviewUrl = null;
        selectedMediaIndex = -1;
    }

    function openMediaMenu(index) {
        const file = files[index];
        if (!file || !mediaMenu || !mediaMenuPreview) return;
        closeMediaMenu();
        selectedMediaIndex = index;
        menuPreviewUrl = URL.createObjectURL(file);
        mediaMenuPreview.src = menuPreviewUrl;
        mediaPrimaryButton.disabled = index === 0;
        if (!mediaMenu.open) mediaMenu.showModal();
    }

    function openFullPreview(index) {
        const file = files[index];
        if (!file || !mediaPreviewDialog || !mediaPreviewImage) return;
        if (fullPreviewUrl) URL.revokeObjectURL(fullPreviewUrl);
        fullPreviewUrl = URL.createObjectURL(file);
        mediaPreviewImage.src = fullPreviewUrl;
        if (!mediaPreviewDialog.open) mediaPreviewDialog.showModal();
    }

    function closeFullPreview() {
        if (mediaPreviewDialog?.open) mediaPreviewDialog.close();
        if (fullPreviewUrl) URL.revokeObjectURL(fullPreviewUrl);
        fullPreviewUrl = null;
        if (mediaPreviewImage) mediaPreviewImage.removeAttribute('src');
    }

    function renderFiles() {
        gallery.replaceChildren();
        files.forEach((file, index) => {
            const card = document.createElement('article');
            card.className = 'post-composer__media-item';
            if (index === 0) card.classList.add('is-primary');

            const imageButton = document.createElement('button');
            imageButton.type = 'button';
            imageButton.className = 'post-composer__media-open';
            imageButton.setAttribute('aria-label', 'خيارات الصورة ' + (index + 1));
            imageButton.setAttribute('aria-haspopup', 'dialog');

            const image = document.createElement('img');
            image.alt = 'معاينة الصورة ' + (index + 1);
            const previewUrl = URL.createObjectURL(file);
            image.src = previewUrl;
            image.onload = () => URL.revokeObjectURL(previewUrl);
            image.onerror = () => URL.revokeObjectURL(previewUrl);
            imageButton.append(image);

            if (index === 0) {
                const primary = document.createElement('span');
                primary.className = 'post-composer__primary-badge';
                primary.textContent = 'أساسية';
                imageButton.append(primary);
            }

            imageButton.addEventListener('click', () => openMediaMenu(index));
            card.append(imageButton);
            gallery.append(card);
        });
        updateMediaStatus();
    }

    function deleteSelectedMedia() {
        if (selectedMediaIndex < 0 || !files[selectedMediaIndex]) return;
        files.splice(selectedMediaIndex, 1);
        syncFiles();
        closeMediaMenu();
        renderFiles();
    }

    function setPrimaryMedia() {
        if (selectedMediaIndex <= 0 || !files[selectedMediaIndex]) return;
        const [selected] = files.splice(selectedMediaIndex, 1);
        files.unshift(selected);
        syncFiles();
        closeMediaMenu();
        renderFiles();
        updateMediaStatus('تم تعيين الصورة الأساسية. ستظهر أول صورة في المنشور.');
    }
    function drawCrop() {
        const side = cropViewport.clientWidth;
        if (!side || !cropImage.naturalWidth) return;
        renderedWidth = cropImage.naturalWidth * baseScale * zoom;
        const renderedHeight = cropImage.naturalHeight * baseScale * zoom;
        const left = clamp((side - renderedWidth) / 2 + offsetX, side - renderedWidth, 0);
        const top = clamp((side - renderedHeight) / 2 + offsetY, side - renderedHeight, 0);
        offsetX = left - (side - renderedWidth) / 2;
        offsetY = top - (side - renderedHeight) / 2;
        cropImage.style.width = renderedWidth + 'px';
        cropImage.style.height = renderedHeight + 'px';
        cropImage.style.left = left + 'px';
        cropImage.style.top = top + 'px';
    }

    function closeCrop() {
        if (cropDialog.open) cropDialog.close();
        if (cropUrl) URL.revokeObjectURL(cropUrl);
        cropUrl = null;
        activeIndex = -1;
        pointer = null;
    }

    function openCrop(index) {
        const file = files[index];
        if (!file) return;
        activeIndex = index;
        if (cropUrl) URL.revokeObjectURL(cropUrl);
        cropUrl = URL.createObjectURL(file);
        cropStatus.textContent = 'اسحب الصورة داخل الإطار، ثم احفظ القص.';
        cropZoom.value = '1';
        cropImage.onload = () => {
            if (!cropDialog.open) cropDialog.showModal();
            requestAnimationFrame(() => {
                const side = cropViewport.clientWidth;
                baseScale = Math.max(side / cropImage.naturalWidth, side / cropImage.naturalHeight);
                zoom = 1;
                offsetX = 0;
                offsetY = 0;
                drawCrop();
            });
        };
        cropImage.onerror = () => {
            cropStatus.textContent = 'تعذر فتح الصورة. اختار صورة أخرى.';
        };
        cropImage.src = cropUrl;
    }

    function saveCrop() {
        if (activeIndex < 0 || !files[activeIndex] || !cropImage.naturalWidth) return;
        const side = cropViewport.clientWidth;
        const left = Number.parseFloat(cropImage.style.left) || 0;
        const top = Number.parseFloat(cropImage.style.top) || 0;
        const scale = renderedWidth / cropImage.naturalWidth;
        const sourceSide = side / scale;
        const sx = clamp(-left / scale, 0, cropImage.naturalWidth - sourceSide);
        const sy = clamp(-top / scale, 0, cropImage.naturalHeight - sourceSide);
        if (!Number.isFinite(sourceSide) || sourceSide <= 0) {
            cropStatus.textContent = 'تعذر قص الصورة. حاول مرة أخرى.';
            return;
        }
        const canvas = document.createElement('canvas');
        canvas.width = 1200;
        canvas.height = 1200;
        const context = canvas.getContext('2d');
        if (!context) {
            cropStatus.textContent = 'المتصفح لا يدعم قص الصورة.';
            return;
        }
        context.drawImage(cropImage, sx, sy, sourceSide, sourceSide, 0, 0, 1200, 1200);
        const targetIndex = activeIndex;
        const previous = files[targetIndex];
        cropSave.disabled = true;
        canvas.toBlob((blob) => {
            cropSave.disabled = false;
            if (!blob) {
                cropStatus.textContent = 'تعذر حفظ القص. حاول مرة أخرى.';
                return;
            }
            // Ignore a late canvas callback if the user backed out of the crop dialog.
            if (activeIndex !== targetIndex || !files[targetIndex]) return;
            files[targetIndex] = new File([blob], previous.name.replace(/\.[^.]+$/, '') + '-cropped.jpg', {
                type: 'image/jpeg',
                lastModified: Date.now()
            });
            syncFiles();
            renderFiles();
            closeCrop();
        }, 'image/jpeg', 0.92);
    }

    mediaMenu?.addEventListener('close', () => {
        if (menuPreviewUrl) URL.revokeObjectURL(menuPreviewUrl);
        menuPreviewUrl = null;
        selectedMediaIndex = -1;
    });
    mediaMenuClose?.addEventListener('click', closeMediaMenu);
    mediaPreviewButton?.addEventListener('click', () => {
        if (selectedMediaIndex < 0) return;
        const index = selectedMediaIndex;
        closeMediaMenu();
        openFullPreview(index);
    });
    mediaCropButton?.addEventListener('click', () => {
        if (selectedMediaIndex < 0) return;
        const index = selectedMediaIndex;
        closeMediaMenu();
        openCrop(index);
    });
    mediaDeleteButton?.addEventListener('click', deleteSelectedMedia);
    mediaPrimaryButton?.addEventListener('click', setPrimaryMedia);
    mediaPreviewClose?.addEventListener('click', closeFullPreview);
    mediaPreviewDialog?.addEventListener('click', (event) => {
        if (event.target === mediaPreviewDialog) closeFullPreview();
    });
    mediaPreviewDialog?.addEventListener('cancel', () => {
        if (fullPreviewUrl) URL.revokeObjectURL(fullPreviewUrl);
        fullPreviewUrl = null;
        if (mediaPreviewImage) mediaPreviewImage.removeAttribute('src');
    });
    mediaMenu?.addEventListener('click', (event) => {
        if (event.target === mediaMenu) closeMediaMenu();
    });

    picker?.addEventListener('change', () => {
        const incoming = [...picker.files];
        if (files.length + incoming.length > 8) {
            updateMediaStatus('الحد الأقصى 8 صور للمنشور الواحد.', true);
            syncFiles();
            return;
        }
        if (incoming.some((file) => !['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(file.type))) {
            updateMediaStatus('اختار صور JPG أو PNG أو WEBP أو GIF فقط.', true);
            syncFiles();
            return;
        }
        if (incoming.some((file) => file.size > 8 * 1024 * 1024)) {
            updateMediaStatus('حجم الصورة الواحدة يجب ألا يتجاوز 8 ميجابايت.', true);
            syncFiles();
            return;
        }
        files.push(...incoming);
        syncFiles();
        renderFiles();
        updateMediaStatus();
    });

    cards.forEach((card) => card.querySelector('input')?.addEventListener('change', updateType));
    body?.addEventListener('input', () => { updateCount(); resizeBody(); });
    cropZoom?.addEventListener('input', () => {
        zoom = Number(cropZoom.value) || 1;
        drawCrop();
    });
    cropViewport?.addEventListener('pointerdown', (event) => {
        pointer = { id: event.pointerId, x: event.clientX, y: event.clientY, ox: offsetX, oy: offsetY };
        cropViewport.setPointerCapture(event.pointerId);
    });
    cropViewport?.addEventListener('pointermove', (event) => {
        if (!pointer || pointer.id !== event.pointerId) return;
        offsetX = pointer.ox + event.clientX - pointer.x;
        offsetY = pointer.oy + event.clientY - pointer.y;
        drawCrop();
    });
    const stopPointer = () => { pointer = null; };
    cropViewport?.addEventListener('pointerup', stopPointer);
    cropViewport?.addEventListener('pointercancel', stopPointer);
    cropBack?.addEventListener('click', closeCrop);
    cropSave?.addEventListener('click', saveCrop);
    cropDialog?.addEventListener('cancel', () => {
        if (cropUrl) URL.revokeObjectURL(cropUrl);
        cropUrl = null;
        activeIndex = -1;
    });

    form.addEventListener('submit', (event) => {
        const type = form.querySelector('[name="content_type"]:checked')?.value || form.querySelector('[name="content_type"]')?.value || 'help_request';
        if (type === 'work_showcase' && files.length === 0) {
            event.preventDefault();
            picker?.focus();
            return;
        }
        if (type !== 'work_showcase' && (!body || body.value.trim().length < 10)) {
            event.preventDefault();
            body?.focus();
            return;
        }
        if (publishButton) {
            publishButton.disabled = true;
            if (publishLabel) publishLabel.textContent = 'جارٍ النشر...';
        }
    });

    updateType();
    updateCount();
    resizeBody();
})();
