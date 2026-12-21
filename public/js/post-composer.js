'use strict';
(() => {
    const form = document.querySelector('[data-post-composer]');
    if (!form) return;

    const body = form.querySelector('[data-composer-description]');
    const count = form.querySelector('[data-description-count]');
    const cards = [...form.querySelectorAll('[data-type-card]')];
    const picker = form.querySelector('[data-media-input]');
    const gallery = form.querySelector('[data-media-list]');
    const cropDialog = form.querySelector('[data-crop-dialog]');
    const cropViewport = form.querySelector('[data-crop-viewport]');
    const cropImage = form.querySelector('[data-crop-image]');
    const cropZoom = form.querySelector('[data-crop-zoom]');
    const cropStatus = form.querySelector('[data-crop-status]');
    const mediaStatus = form.querySelector('[data-media-status]');
    const cropBack = form.querySelector('[data-crop-back]');
    const cropSave = form.querySelector('[data-crop-save]');
    const publishButton = form.querySelector('[data-publish-button]');
    const stepsList = form.querySelector('[data-steps-list]');
    const addStepButton = form.querySelector('[data-add-step]');
    const maxSteps = 30;
    let files = [];
    let activeIndex = -1;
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

    function renumberSteps() {
        if (!stepsList) return;
        [...stepsList.querySelectorAll('[data-step-row]')].forEach((row, index) => {
            const number = row.querySelector('.post-composer__step-number');
            if (number) number.textContent = String(index + 1).toLocaleString('ar-EG');
        });
    }

    function addStep(value = '', focus = true) {
        if (!stepsList || stepsList.querySelectorAll('[data-step-row]').length >= maxSteps) return;
        const row = document.createElement('div');
        row.className = 'post-composer__step-row';
        row.dataset.stepRow = '';

        const number = document.createElement('span');
        number.className = 'post-composer__step-number';
        number.setAttribute('aria-hidden', 'true');

        const input = document.createElement('input');
        input.type = 'text';
        input.name = 'steps[]';
        input.maxLength = 2000;
        input.className = 'field__input post-composer__step-input';
        input.placeholder = 'اكتب الخطوة هنا...';
        input.value = value;
        input.setAttribute('aria-label', 'خطوة فنية');

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'post-composer__remove-step';
        remove.textContent = '×';
        remove.setAttribute('aria-label', 'حذف الخطوة');
        remove.addEventListener('click', () => {
            row.remove();
            renumberSteps();
            if (!stepsList.children.length) stepsList.hidden = true;
            addStepButton?.classList.toggle('has-steps', Boolean(stepsList.children.length));
        });

        input.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' || event.isComposing) return;
            event.preventDefault();
            addStep('', true);
        });

        row.append(number, input, remove);
        stepsList.append(row);
        renumberSteps();
        stepsList.hidden = false;
        addStepButton?.classList.add('has-steps');
        if (focus) input.focus();
    }

    function updateType() {
        const type = form.querySelector('[name="content_type"]:checked')?.value || form.querySelector('[name="content_type"]')?.value || 'help_request';
        cards.forEach((card) => card.classList.toggle('is-selected', Boolean(card.querySelector('input')?.checked)));
        if (body) {
            body.required = type !== 'work_showcase';
            body.minLength = type === 'work_showcase' ? 0 : 10;
            body.maxLength = type === 'work_showcase' ? 1000 : 10000;
            updateCount();
        }
        if (publishButton) publishButton.textContent = type === 'work_showcase' ? 'حفظ في طاولتي' : 'نشر المنشور';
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

    function renderFiles() {
        gallery.replaceChildren();
        files.forEach((file, index) => {
            const card = document.createElement('article');
            card.className = 'post-composer__media-item';

            const image = document.createElement('img');
            image.alt = 'معاينة الصورة ' + (index + 1);
            const previewUrl = URL.createObjectURL(file);
            image.src = previewUrl;
            image.onload = () => URL.revokeObjectURL(previewUrl);
            image.onerror = () => URL.revokeObjectURL(previewUrl);

            const footer = document.createElement('div');
            footer.className = 'post-composer__media-actions';
            const name = document.createElement('span');
            name.textContent = file.name;
            const controls = document.createElement('div');
            controls.className = 'post-composer__media-controls';

            const crop = document.createElement('button');
            crop.type = 'button';
            crop.className = 'post-composer__crop-trigger';
            crop.textContent = 'قص الصورة';
            crop.setAttribute('aria-label', 'قص الصورة ' + (index + 1));
            crop.addEventListener('click', () => openCrop(index));

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'post-composer__remove-media';
            remove.textContent = 'إزالة';
            remove.setAttribute('aria-label', 'إزالة الصورة ' + (index + 1));
            remove.addEventListener('click', () => {
                files.splice(index, 1);
                syncFiles();
                renderFiles();
            });

            controls.append(crop, remove);
            footer.append(name, controls);
            card.append(image, footer);
            gallery.append(card);
        });
        updateMediaStatus();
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
    addStepButton?.addEventListener('click', () => addStep());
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
            publishButton.textContent = 'جارٍ الحفظ...';
        }
    });

    updateType();
    updateCount();
    resizeBody();
})();
