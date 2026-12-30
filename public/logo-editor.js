(() => {
    const dialog = document.getElementById('logo-editor');
    if (!dialog) return;
    const canvas = dialog.querySelector('canvas'), ctx = canvas.getContext('2d');
    const zoom = dialog.querySelector('[data-logo-zoom]');
    const x = dialog.querySelector('[data-logo-x]'), y = dialog.querySelector('[data-logo-y]');
    const apply = dialog.querySelector('[data-logo-apply]');
    const error = dialog.querySelector('[data-logo-error]');
    let image, input, container, drag, loading = 0;
    function draw() {
        ctx.clearRect(0, 0, 500, 500);
        dialog.querySelector('[data-logo-zoom-value]').textContent = `${Math.round(Number(zoom.value) * 100)}%`;
        if (!image) return;
        const scale = Math.min(500 / image.naturalWidth, 500 / image.naturalHeight) * Number(zoom.value);
        const width = image.naturalWidth * scale, height = image.naturalHeight * scale;
        ctx.drawImage(image, (500 - width) / 2 + Number(x.value), (500 - height) / 2 + Number(y.value), width, height);
    }
    function reset() { zoom.value = 1; x.value = y.value = 0; draw(); }
    document.querySelectorAll('[data-logo-editor]').forEach(button => {
        button.addEventListener('click', async () => {
            container = button.closest('.design-upload');
            input = container.querySelector('input[type=file]');
            const file = input.files[0], existing = container.querySelector('img');
            const status = container.querySelector('[data-logo-status]');
            if (!file && !existing) { status.textContent = 'Chọn ảnh logo trước khi điều chỉnh.'; return; }
            if (file && (file.size > 4 * 1024 * 1024 || !['image/png', 'image/jpeg', 'image/webp'].includes(file.type))) {
                status.textContent = 'Chọn PNG, JPG hoặc WebP tối đa 4 MB.'; return;
            }
            const token = ++loading;
            image = null; reset(); apply.disabled = true; error.textContent = '';
            dialog.querySelector('h2').textContent = `Điều chỉnh ${button.dataset.logoLabel}`;
            dialog.showModal();
            const source = file ? URL.createObjectURL(file) : existing.src;
            try {
                const loaded = new Image();
                loaded.src = source;
                await loaded.decode();
                if (token !== loading || !dialog.open) return;
                if (loaded.naturalWidth > 6000 || loaded.naturalHeight > 6000) throw new Error('dimensions');
                image = loaded; reset(); apply.disabled = false;
            } catch {
                if (token === loading) error.textContent = 'Không đọc được ảnh. Vui lòng chọn ảnh khác, kích thước tối đa 6000 × 6000 px.';
            } finally { if (file) URL.revokeObjectURL(source); }
        });
    });
    [zoom, x, y].forEach(control => control.addEventListener('input', draw));
    canvas.addEventListener('pointerdown', event => {
        if (!image) return;
        drag = { id: event.pointerId, x: event.clientX, y: event.clientY, offsetX: Number(x.value), offsetY: Number(y.value) };
        canvas.setPointerCapture(event.pointerId);
    });
    canvas.addEventListener('pointermove', event => {
        if (!drag || drag.id !== event.pointerId) return;
        const ratio = 500 / canvas.getBoundingClientRect().width;
        x.value = drag.offsetX + (event.clientX - drag.x) * ratio;
        y.value = drag.offsetY + (event.clientY - drag.y) * ratio;
        draw();
    });
    canvas.addEventListener('lostpointercapture', () => { drag = null; });
    dialog.querySelector('[data-logo-reset]').addEventListener('click', reset);
    dialog.querySelector('[data-logo-cancel]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { loading++; drag = null; });
    apply.addEventListener('click', () => {
        if (!image) return;
        apply.disabled = true;
        const target = input, targetContainer = container, token = loading;
        canvas.toBlob(blob => {
            if (token !== loading || !dialog.open) return;
            if (!blob) { error.textContent = 'Không thể cắt ảnh. Vui lòng thử lại.'; apply.disabled = false; return; }
            try {
                const transfer = new DataTransfer();
                transfer.items.add(new File([blob], `${target.name}-cropped.png`, { type: 'image/png' }));
                target.files = transfer.files;
                let preview = targetContainer.querySelector('img');
                if (!preview) { preview = document.createElement('img'); preview.alt = 'Logo sau khi cắt'; target.after(preview); }
                if (preview.dataset.localUrl) URL.revokeObjectURL(preview.dataset.localUrl);
                preview.src = URL.createObjectURL(blob); preview.dataset.localUrl = preview.src;
                const remove = targetContainer.querySelector('input[type=checkbox]');
                if (remove) remove.checked = false;
                targetContainer.querySelector('[data-logo-status]').textContent = 'Đã cắt logo. Bấm Lưu giao diện & nội dung để lưu.';
                target.dispatchEvent(new Event('change', { bubbles: true }));
                dialog.close();
            } catch {
                error.textContent = 'Trình duyệt chưa hỗ trợ lưu ảnh cắt. Hãy dùng Chrome, Edge hoặc Safari mới.';
                apply.disabled = false;
            }
        }, 'image/png');
    });
})();
