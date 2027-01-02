(() => {
    const dialog = document.getElementById('logo-editor');
    if (!dialog) return;
    const canvas = dialog.querySelector('canvas'), ctx = canvas.getContext('2d');
    const zoom = dialog.querySelector('[data-logo-zoom]');
    const x = dialog.querySelector('[data-logo-x]'), y = dialog.querySelector('[data-logo-y]');
    const apply = dialog.querySelector('[data-logo-apply]');
    const error = dialog.querySelector('[data-logo-error]');
    const removeWhite = dialog.querySelector('[data-logo-remove-white]');
    let original;
    function prepareImage() {
        if (!original) return;
        image = original;
        if (removeWhite.checked) {
            const work = document.createElement('canvas');
            const ratio = Math.min(1, 1500 / Math.max(original.naturalWidth, original.naturalHeight));
            const w = work.width = Math.round(original.naturalWidth * ratio);
            const h = work.height = Math.round(original.naturalHeight * ratio);
            const context = work.getContext('2d');
            context.drawImage(original, 0, 0, w, h);
            const pixels = context.getImageData(0, 0, w, h), data = pixels.data;
            const seen = new Uint8Array(w * h), queue = new Int32Array(w * h);
            let head = 0, tail = 0;
            function visit(index) {
                if (seen[index]) return;
                seen[index] = 1;
                const p = index * 4;
                if (data[p + 3] === 0 || Math.min(data[p], data[p + 1], data[p + 2]) >= 235) {
                    data[p + 3] = 0;
                    queue[tail++] = index;
                }
            }
            for (let col = 0; col < w; col++) { visit(col); visit((h - 1) * w + col); }
            for (let row = 0; row < h; row++) { visit(row * w); visit(row * w + w - 1); }
            while (head < tail) {
                const i = queue[head++], col = i % w;
                if (col > 0) visit(i - 1);
                if (col < w - 1) visit(i + 1);
                if (i >= w) visit(i - w);
                if (i < w * (h - 1)) visit(i + w);
            }
            let left = w, top = h, right = -1, bottom = -1;
            for (let row = 0; row < h; row++) for (let col = 0; col < w; col++) {
                if (data[(row * w + col) * 4 + 3] > 0) {
                    left = Math.min(left, col); right = Math.max(right, col);
                    top = Math.min(top, row); bottom = Math.max(bottom, row);
                }
            }
            context.putImageData(pixels, 0, 0);
            if (right >= left) {
                const cropped = document.createElement('canvas');
                cropped.width = right - left + 1; cropped.height = bottom - top + 1;
                cropped.getContext('2d').drawImage(work, left, top, cropped.width, cropped.height, 0, 0, cropped.width, cropped.height);
                image = cropped;
            }
        }
        reset();
    }
    let image, input, container, drag, loading = 0;
    function draw() {
        ctx.clearRect(0, 0, 500, 500);
        dialog.querySelector('[data-logo-zoom-value]').textContent = `${Math.round(Number(zoom.value) * 100)}%`;
        if (!image) return;
        const sourceWidth = image.naturalWidth || image.width, sourceHeight = image.naturalHeight || image.height;
        const scale = Math.min(500 / sourceWidth, 500 / sourceHeight) * Number(zoom.value);
        const width = sourceWidth * scale, height = sourceHeight * scale;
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
            image = original = null; removeWhite.checked = false; reset(); apply.disabled = true; error.textContent = '';
            dialog.querySelector('h2').textContent = `Điều chỉnh ${button.dataset.logoLabel}`;
            dialog.showModal();
            const source = file ? URL.createObjectURL(file) : existing.src;
            try {
                const loaded = new Image();
                loaded.src = source;
                await loaded.decode();
                if (token !== loading || !dialog.open) return;
                if (loaded.naturalWidth > 6000 || loaded.naturalHeight > 6000) throw new Error('dimensions');
                original = loaded; prepareImage(); apply.disabled = false;
            } catch {
                if (token === loading) error.textContent = 'Không đọc được ảnh. Vui lòng chọn ảnh khác, kích thước tối đa 6000 × 6000 px.';
            } finally { if (file) URL.revokeObjectURL(source); }
        });
    });
    [zoom, x, y].forEach(control => control.addEventListener('input', draw));
    removeWhite.addEventListener('change', prepareImage);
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
