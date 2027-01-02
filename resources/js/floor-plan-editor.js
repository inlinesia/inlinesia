export function mountFloorPlanEditor(
    root,
    {
        readOnly = false,
        initialPlan = null,
        saveUrl = null,
        csrfToken = null,
    } = {},
) {
    if (!(root instanceof HTMLElement)) {
        throw new Error('Elemen editor denah tidak tersedia.');
    }

    const getElement = (selector) => {
        const element = root.querySelector(selector);

        if (!(element instanceof HTMLElement)) {
            throw new Error(`Kontrol editor denah "${selector}" tidak tersedia.`);
        }

        return element;
    };

    const canvas = getElement('[data-floor-plan-canvas]');
    const canvasShell = getElement('[data-floor-plan-canvas-shell]');
    const context = canvas.getContext('2d');
    const workspace = root.closest('.floor-plan-workspace');

    if (!(workspace instanceof HTMLElement)) {
        throw new Error('Area denah untuk layar penuh tidak tersedia.');
    }

    if (!context) {
        throw new Error('Kanvas editor denah tidak dapat dibuka.');
    }

    const status = getElement('[data-floor-plan-status]');
    const measurement = getElement('[data-floor-plan-measurement]');
    const selectionInfo = getElement('[data-floor-plan-selection]');
    const saveStatus = getElement('[data-floor-plan-save-status]');
    const zoomText = getElement('[data-floor-plan-zoom]');
    const scaleSelect = getElement('[data-floor-plan-scale]');
    const objectTypeSelect = readOnly ? null : getElement('[data-floor-plan-object-type]');
    const widthInput = readOnly ? null : getElement('[data-floor-plan-width]');
    const heightInput = readOnly ? null : getElement('[data-floor-plan-height]');
    const modeButtons = [...root.querySelectorAll('[data-floor-plan-mode]')];
    const saveButton = readOnly ? null : getElement('[data-floor-plan-action="save"]');
    const undoButton = getElement('[data-floor-plan-action="undo"]');
    const fullscreenButton = getElement('[data-floor-plan-action="fullscreen"]');
    const contextualToolbar = readOnly ? null : getElement('[data-floor-plan-context]');
    const updateSizeButton = readOnly ? null : getElement('[data-floor-plan-action="update-size"]');
    const gridSize = 32;
    const listeners = [];

    if (!readOnly && (!saveUrl || !csrfToken)) {
        throw new Error('Alamat atau token penyimpanan denah tidak tersedia.');
    }

    const savedPlan = initialPlan ?? { lines: [], objects: [], notes: [], scale: 0.1 };
    let lines = savedPlan.lines;
    let objects = savedPlan.objects;
    let notes = savedPlan.notes;
    let selected = null;
    let mode = 'select';
    let scale = Number(savedPlan.scale);
    let zoom = 1;
    let cameraX = 0;
    let cameraY = 0;
    let devicePixelRatio = 1;
    let gesture = null;
    let history = [];
    let changeVersion = 0;
    let fallbackFullscreen = false;
    let lastSizeSelection = null;
    let toolbarRepositionScheduled = false;
    const pointers = new Map();

    function markChanged() {
        changeVersion += 1;
        saveStatus.textContent = 'Ada perubahan yang belum disimpan.';
    }

    const listen = (element, eventName, handler, options) => {
        element.addEventListener(eventName, handler, options);
        listeners.push([element, eventName, handler, options]);
    };

    function saveHistory() {
        markChanged();
        history.push(JSON.stringify({ lines, objects, notes }));

        if (history.length > 100) {
            history.shift();
        }
    }

    function undo() {
        if (readOnly || history.length === 0) {
            return;
        }

        const previous = JSON.parse(history.pop());
        lines = previous.lines;
        objects = previous.objects;
        notes = previous.notes;
        selected = null;
        markChanged();
        draw();
    }

    function screenToWorld(x, y) {
        return { x: (x - cameraX) / zoom, y: (y - cameraY) / zoom };
    }

    function worldToScreen(x, y) {
        return { x: x * zoom + cameraX, y: y * zoom + cameraY };
    }

    function snap(point) {
        return {
            x: Math.round(point.x / gridSize) * gridSize,
            y: Math.round(point.y / gridSize) * gridSize,
        };
    }

    function meterToGrid(meters) {
        return meters / scale * gridSize;
    }

    function createObjectFromDrag(type, start, end) {
        const labels = {
            column: 'K',
            table: 'MEJA',
            chair: 'KURSI',
            bed: 'KASUR',
            sofa: 'SOFA',
            cabinet: 'LEMARI',
            window: 'JENDELA',
            door: 'PINTU',
            rect: 'OBJEK',
            circle: 'OBJEK',
        };
        const width = Math.max(gridSize, Math.abs(end.x - start.x));
        const height = Math.max(gridSize, Math.abs(end.y - start.y));

        return {
            type,
            label: labels[type],
            x: (start.x + end.x) / 2,
            y: (start.y + end.y) / 2,
            w: width,
            h: height,
            rotation: 0,
        };
    }

    function drawGrid(width, height) {
        const spacing = gridSize * zoom;

        if (spacing < 5) {
            return;
        }

        const startX = ((cameraX % spacing) + spacing) % spacing;
        const startY = ((cameraY % spacing) + spacing) % spacing;
        context.fillStyle = '#a5acb5';

        for (let x = startX; x < width; x += spacing) {
            for (let y = startY; y < height; y += spacing) {
                context.fillRect(x - 1, y - 1, 2, 2);
            }
        }
    }

    function lineLength(line) {
        return Math.hypot(line.b.x - line.a.x, line.b.y - line.a.y) / gridSize * scale;
    }

    function drawLines() {
        lines.forEach((line, index) => {
            const start = worldToScreen(line.a.x, line.a.y);
            const end = worldToScreen(line.b.x, line.b.y);
            const isSelected = selected?.type === 'line' && selected.index === index;

            context.beginPath();
            context.moveTo(start.x, start.y);
            context.lineTo(end.x, end.y);
            context.strokeStyle = isSelected ? '#ff6b35' : '#1769ff';
            context.lineWidth = isSelected ? 5 : 3;
            context.stroke();

            context.fillStyle = isSelected ? '#e65b00' : '#111827';
            context.font = '12px Arial';
            context.fillText(`${lineLength(line).toFixed(2)} m`, (start.x + end.x) / 2 + 5, (start.y + end.y) / 2 - 8);

            if (isSelected) {
                [start, end].forEach((point) => {
                    context.beginPath();
                    context.arc(point.x, point.y, 7, 0, Math.PI * 2);
                    context.fillStyle = '#f33';
                    context.fill();
                    context.strokeStyle = '#fff';
                    context.lineWidth = 2;
                    context.stroke();
                });
            }
        });
    }

    function drawObject(object, index) {
        const point = worldToScreen(object.x, object.y);
        const width = object.w * zoom;
        const height = object.h * zoom;
        const isSelected = selected?.type === 'object' && selected.index === index;

        context.save();
        context.translate(point.x, point.y);
        context.rotate(object.rotation * Math.PI / 180);
        context.lineWidth = isSelected ? 3 : 1.8;
        context.strokeStyle = isSelected ? '#f07818' : '#27364a';
        context.fillStyle = isSelected ? '#ffe0b5' : '#dce6ef';

        if (object.type === 'circle') {
            context.beginPath();
            context.ellipse(0, 0, width / 2, height / 2, 0, 0, Math.PI * 2);
            context.fill();
            context.stroke();
        } else {
            context.beginPath();
            context.rect(-width / 2, -height / 2, width, height);
            context.fill();
            context.stroke();
        }

        context.strokeStyle = isSelected ? '#d65c00' : '#62778c';
        context.lineWidth = 1.2;

        if (object.type === 'bed') {
            context.beginPath();
            context.moveTo(-width / 2 + 3, -height / 2 + 3);
            context.lineTo(width / 2 - 3, -height / 2 + 3);
            context.stroke();
            context.strokeRect(-width / 2 + 3, -height / 2 + 3, width * 0.38, height * 0.2);
            context.strokeRect(width * 0.05, -height / 2 + 3, width * 0.38, height * 0.2);
        }

        if (object.type === 'table') {
            context.beginPath();
            context.moveTo(-width * 0.3, -height * 0.3);
            context.lineTo(width * 0.3, height * 0.3);
            context.moveTo(width * 0.3, -height * 0.3);
            context.lineTo(-width * 0.3, height * 0.3);
            context.stroke();
        }

        if (object.type === 'sofa') {
            context.strokeRect(-width * 0.43, -height * 0.35, width * 0.86, height * 0.7);
            context.beginPath();
            context.moveTo(-width * 0.43, 0);
            context.lineTo(width * 0.43, 0);
            context.stroke();
        }

        if (object.type === 'chair') {
            context.strokeRect(-width * 0.4, -height * 0.4, width * 0.8, height * 0.25);
            context.strokeRect(-width * 0.4, height * 0.05, width * 0.8, height * 0.35);
        }

        if (object.type === 'cabinet') {
            context.beginPath();
            context.moveTo(0, -height / 2);
            context.lineTo(0, height / 2);
            context.stroke();
        }

        if (object.type === 'door') {
            context.beginPath();
            context.moveTo(-width / 2, -height / 2);
            context.lineTo(width / 2, -height / 2);
            context.stroke();
            context.beginPath();
            context.arc(-width / 2, -height / 2, width, 0, Math.PI / 2);
            context.stroke();
        }

        if (object.type === 'window') {
            context.beginPath();
            context.moveTo(0, -height / 2);
            context.lineTo(0, height / 2);
            context.stroke();
        }

        context.fillStyle = '#17202b';
        context.font = 'bold 11px Arial';
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.fillText(object.label, 0, 0);

        if (isSelected) {
            context.strokeStyle = '#f07818';
            context.setLineDash([4, 3]);
            context.strokeRect(-width / 2 - 5, -height / 2 - 5, width + 10, height + 10);
            context.setLineDash([]);
            context.fillStyle = '#f07818';
            context.fillRect(width / 2 - 5, height / 2 - 5, 10, 10);
        }

        context.restore();
    }

    function drawNotes() {
        notes.forEach((note, index) => {
            const point = worldToScreen(note.x, note.y);
            const isSelected = selected?.type === 'text' && selected.index === index;

            context.save();
            context.translate(point.x, point.y);
            context.rotate(note.rotation * Math.PI / 180);
            context.font = `${note.size * zoom}px Arial`;
            context.textAlign = 'left';
            context.textBaseline = 'top';

            const width = context.measureText(note.text).width;
            const height = note.size * zoom * 1.4;

            if (isSelected) {
                context.strokeStyle = '#f07818';
                context.lineWidth = 2;
                context.setLineDash([4, 3]);
                context.strokeRect(-4, -4, width + 8, height + 8);
                context.setLineDash([]);
            }

            context.fillStyle = note.color;
            context.fillText(note.text, 0, 0);
            context.restore();
        });
    }

    function drawPlacementPreview() {
        if (!gesture || !['draw', 'place-object'].includes(gesture.type)) {
            return;
        }

        if (gesture.type === 'draw') {
            const start = worldToScreen(gesture.start.x, gesture.start.y);
            const end = worldToScreen(gesture.end.x, gesture.end.y);

            context.save();
            context.beginPath();
            context.moveTo(start.x, start.y);
            context.lineTo(end.x, end.y);
            context.strokeStyle = '#1769ff';
            context.lineWidth = 3;
            context.setLineDash([7, 5]);
            context.stroke();
            context.setLineDash([]);
            context.fillStyle = '#111827';
            context.font = '12px Arial';
            context.fillText(
                `${(Math.hypot(gesture.end.x - gesture.start.x, gesture.end.y - gesture.start.y) / gridSize * scale).toFixed(2)} m`,
                (start.x + end.x) / 2 + 5,
                (start.y + end.y) / 2 - 8,
            );
            context.restore();

            return;
        }

        drawObject(createObjectFromDrag(gesture.objectType, gesture.start, gesture.end), -1);
    }

    function updateInfo() {
        const total = lines.reduce((sum, line) => sum + lineLength(line), 0);
        measurement.textContent = `Total panjang garis: ${total.toFixed(2)} m`;
        zoomText.textContent = `${Math.round(zoom * 100)}%`;
        status.textContent = {
            draw: 'Tarik dari titik awal ke titik akhir untuk membuat garis.',
            select: readOnly ? 'Pilih garis atau objek untuk melihat keterangannya.' : 'Pilih garis atau objek untuk menampilkan alat di dekatnya.',
            object: 'Tarik untuk menentukan posisi dan ukuran objek.',
            text: 'Pilih area denah untuk menambahkan catatan.',
            pan: 'Tarik layar untuk menggeser denah.',
        }[mode];

        let info = 'Belum ada objek dipilih.';

        if (selected?.type === 'line') {
            info = `Garis ${selected.index + 1}`;
        } else if (selected?.type === 'object') {
            info = objects[selected.index].label;
        } else if (selected?.type === 'text') {
            info = `Teks: ${notes[selected.index].text}`;
        }

        selectionInfo.textContent = info;
        undoButton.disabled = readOnly || history.length === 0;
        updateContextToolbar();
    }

    function selectedScreenBounds() {
        if (!selected) {
            return null;
        }

        if (selected.type === 'line') {
            const line = lines[selected.index];
            const start = worldToScreen(line.a.x, line.a.y);
            const end = worldToScreen(line.b.x, line.b.y);

            return {
                centerX: (start.x + end.x) / 2,
                bottom: Math.max(start.y, end.y) + 10,
            };
        }

        if (selected.type === 'object') {
            const object = objects[selected.index];
            const point = worldToScreen(object.x, object.y);
            const width = object.w * zoom;
            const height = object.h * zoom;
            const rotation = object.rotation * Math.PI / 180;
            const halfHeight = (
                Math.abs(Math.sin(rotation)) * width
                + Math.abs(Math.cos(rotation)) * height
            ) / 2;

            return {
                centerX: point.x,
                bottom: point.y + halfHeight + 10,
            };
        }

        const note = notes[selected.index];
        const point = worldToScreen(note.x, note.y);
        context.save();
        context.font = `${note.size * zoom}px Arial`;
        const width = context.measureText(note.text).width;
        context.restore();
        const height = note.size * zoom * 1.4;
        const rotation = note.rotation * Math.PI / 180;
        const centerX = point.x + width / 2 * Math.cos(rotation) - height / 2 * Math.sin(rotation);
        const centerY = point.y + width / 2 * Math.sin(rotation) + height / 2 * Math.cos(rotation);
        const halfHeight = (
            Math.abs(Math.sin(rotation)) * width
            + Math.abs(Math.cos(rotation)) * height
        ) / 2;

        return {
            centerX,
            bottom: centerY + halfHeight + 6,
        };
    }

    function updateContextToolbar() {
        if (!contextualToolbar) {
            return;
        }

        contextualToolbar.hidden = !selected;

        if (!selected) {
            lastSizeSelection = null;
            canvasShell.style.paddingBottom = '0px';
            return;
        }

        contextualToolbar.querySelectorAll('[data-floor-plan-context-type]').forEach((element) => {
            const allowedTypes = element.dataset.floorPlanContextType.split(',');
            element.hidden = !allowedTypes.includes(selected.type);
        });

        const sizeSelection = selected.type === 'object' ? `object:${selected.index}` : null;
        const shouldSyncSize = sizeSelection !== lastSizeSelection
            || (document.activeElement !== widthInput && document.activeElement !== heightInput);

        if (selected.type === 'object' && shouldSyncSize) {
            const object = objects[selected.index];
            widthInput.value = (object.w / gridSize * scale).toFixed(1);
            heightInput.value = (object.h / gridSize * scale).toFixed(1);
        }

        lastSizeSelection = sizeSelection;
        canvasShell.style.paddingBottom = '0px';
        const bounds = selectedScreenBounds();
        const canvasRectangle = canvas.getBoundingClientRect();
        const shellRectangle = canvasShell.getBoundingClientRect();
        const toolbarWidth = contextualToolbar.offsetWidth;
        const toolbarHeight = contextualToolbar.offsetHeight;
        const canvasTop = canvasRectangle.top - shellRectangle.top;
        const anchorX = canvasRectangle.left - shellRectangle.left + bounds.centerX;
        const left = Math.max(8, Math.min(
            anchorX - toolbarWidth / 2,
            canvasShell.clientWidth - toolbarWidth - 8,
        ));
        const top = canvasTop + bounds.bottom + 10;
        const canvasBottom = canvasRectangle.bottom - shellRectangle.top;
        const extraSpace = Math.max(0, top + toolbarHeight + 32 - canvasBottom);
        const isFullscreen = fallbackFullscreen || document.fullscreenElement === workspace;

        contextualToolbar.style.left = `${left}px`;
        contextualToolbar.style.top = `${top}px`;

        if (isFullscreen && extraSpace > 0) {
            cameraY -= extraSpace;

            if (!toolbarRepositionScheduled) {
                toolbarRepositionScheduled = true;
                window.requestAnimationFrame(() => {
                    toolbarRepositionScheduled = false;
                    draw();
                });
            }
        } else {
            canvasShell.style.paddingBottom = `${extraSpace}px`;
        }
    }

    function updateFullscreenButton() {
        const isFullscreen = fallbackFullscreen || document.fullscreenElement === workspace;

        fullscreenButton.textContent = isFullscreen ? 'Keluar layar penuh' : 'Layar penuh';
        fullscreenButton.setAttribute('aria-pressed', String(isFullscreen));
    }

    function enterFallbackFullscreen() {
        fallbackFullscreen = true;
        workspace.classList.add('is-fullscreen-fallback');
        updateFullscreenButton();
        window.requestAnimationFrame(() => {
            resizeCanvas();
            status.textContent = 'Denah diperluas memenuhi layar. Tekan Escape atau tombol layar penuh untuk menutup.';
        });
    }

    function exitFallbackFullscreen() {
        fallbackFullscreen = false;
        workspace.classList.remove('is-fullscreen-fallback');
        updateFullscreenButton();
        window.requestAnimationFrame(resizeCanvas);
    }

    async function toggleFullscreen() {
        if (fallbackFullscreen) {
            exitFallbackFullscreen();

            return;
        }

        try {
            if (document.fullscreenElement === workspace) {
                await document.exitFullscreen();

                return;
            }

            if (document.fullscreenElement) {
                await document.exitFullscreen();
            }

            if (typeof workspace.requestFullscreen !== 'function') {
                enterFallbackFullscreen();

                return;
            }

            await workspace.requestFullscreen();
        } catch (error) {
            console.error('Layar penuh peramban tidak tersedia.', error);
            enterFallbackFullscreen();
        }
    }

    function handleFullscreenChange() {
        updateFullscreenButton();
        window.requestAnimationFrame(resizeCanvas);
    }

    function handleFullscreenEscape(event) {
        if (event.key === 'Escape' && fallbackFullscreen) {
            event.preventDefault();
            exitFallbackFullscreen();
        }
    }

    function draw() {
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;

        context.setTransform(devicePixelRatio, 0, 0, devicePixelRatio, 0, 0);
        context.clearRect(0, 0, width, height);
        drawGrid(width, height);
        drawLines();
        objects.forEach(drawObject);
        drawNotes();
        drawPlacementPreview();
        updateInfo();
    }

    async function savePlan() {
        if (!saveButton) {
            return;
        }

        const submittedVersion = changeVersion;
        saveButton.disabled = true;
        saveStatus.textContent = 'Menyimpan denah...';

        try {
            const response = await fetch(saveUrl, {
                method: 'PUT',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    floor_plan: { lines, objects, notes, scale },
                }),
            });

            if (response.status === 401 || response.status === 419) {
                throw new Error('Sesi login berakhir. Masuk kembali, lalu simpan denah.');
            }

            if (response.status === 403) {
                throw new Error('Akun ini tidak memiliki izin untuk menyimpan denah.');
            }

            if (!response.ok) {
                if (response.status === 422 && response.headers.get('content-type')?.includes('application/json')) {
                    const errorResponse = await response.json();
                    const validationErrors = errorResponse?.errors && typeof errorResponse.errors === 'object'
                        ? Object.entries(errorResponse.errors).flatMap(([field, messages]) => {
                            if (!Array.isArray(messages)) {
                                return [];
                            }

                            return messages
                                .filter((message) => typeof message === 'string')
                                .map((message) => `${field}: ${message}`);
                        })
                        : [];
                    const details = validationErrors.slice(0, 3).join(' ');

                    if (details) {
                        throw new Error(`Data denah ditolak server: ${details}`);
                    }

                    if (typeof errorResponse?.message === 'string') {
                        throw new Error(`Data denah ditolak server: ${errorResponse.message}`);
                    }
                }

                throw new Error(`Denah gagal disimpan (HTTP ${response.status}).`);
            }

            if (!response.headers.get('content-type')?.includes('application/json')) {
                throw new Error('Respons penyimpanan tidak sesuai. Muat ulang halaman dan coba lagi.');
            }

            const result = await response.json();

            if (typeof result.message !== 'string') {
                throw new Error('Server tidak mengirim konfirmasi penyimpanan denah.');
            }

            saveButton.textContent = 'Simpan perubahan';
            saveStatus.textContent = submittedVersion === changeVersion
                ? result.message
                : 'Denah tersimpan, tetapi masih ada perubahan baru yang belum disimpan.';
        } catch (error) {
            console.error('Gagal menyimpan denah venue.', error);
            saveStatus.textContent = error instanceof Error
                ? error.message
                : 'Denah gagal disimpan. Coba lagi.';
        } finally {
            saveButton.disabled = false;
        }
    }

    function resizeCanvas() {
        const rectangle = canvas.getBoundingClientRect();
        devicePixelRatio = window.devicePixelRatio || 1;
        canvas.width = rectangle.width * devicePixelRatio;
        canvas.height = rectangle.height * devicePixelRatio;
        draw();
    }

    function setMode(nextMode) {
        mode = nextMode;
        gesture = null;
        modeButtons.forEach((button) => {
            const isActive = button.dataset.floorPlanMode === mode;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', String(isActive));
        });
        draw();
    }

    function addObject(start, end, type) {
        if (readOnly) {
            return;
        }

        saveHistory();
        objects.push(createObjectFromDrag(type, start, end));
        selected = { type: 'object', index: objects.length - 1 };
        draw();
    }

    function addText(point) {
        if (readOnly) {
            return;
        }

        const value = window.prompt('Masukkan catatan atau nama ruangan:');

        if (!value?.trim()) {
            return;
        }

        saveHistory();
        notes.push({
            text: value.trim(),
            x: point.x,
            y: point.y,
            size: 16,
            color: '#17202b',
            rotation: 0,
        });
        selected = { type: 'text', index: notes.length - 1 };
        draw();
    }

    function pointSegmentDistance(point, start, end) {
        const deltaX = end.x - start.x;
        const deltaY = end.y - start.y;
        const lengthSquared = deltaX * deltaX + deltaY * deltaY;
        const progress = lengthSquared
            ? Math.max(0, Math.min(1, ((point.x - start.x) * deltaX + (point.y - start.y) * deltaY) / lengthSquared))
            : 0;

        return Math.hypot(
            point.x - start.x - progress * deltaX,
            point.y - start.y - progress * deltaY,
        );
    }

    function hitTest(point) {
        for (let index = objects.length - 1; index >= 0; index -= 1) {
            const object = objects[index];
            const deltaX = point.x - object.x;
            const deltaY = point.y - object.y;
            const reverseRotation = -object.rotation * Math.PI / 180;
            const localX = deltaX * Math.cos(reverseRotation) - deltaY * Math.sin(reverseRotation);
            const localY = deltaX * Math.sin(reverseRotation) + deltaY * Math.cos(reverseRotation);

            if (Math.abs(localX) <= object.w / 2 + 8 / zoom && Math.abs(localY) <= object.h / 2 + 8 / zoom) {
                return { type: 'object', index };
            }
        }

        for (let index = notes.length - 1; index >= 0; index -= 1) {
            const note = notes[index];

            if (Math.hypot(point.x - note.x, point.y - note.y) < 35 / zoom) {
                return { type: 'text', index };
            }
        }

        for (let index = lines.length - 1; index >= 0; index -= 1) {
            const line = lines[index];
            const threshold = 12 / zoom;

            if (Math.hypot(point.x - line.a.x, point.y - line.a.y) < threshold) {
                return { type: 'line', index, part: 'a' };
            }

            if (Math.hypot(point.x - line.b.x, point.y - line.b.y) < threshold) {
                return { type: 'line', index, part: 'b' };
            }

            if (pointSegmentDistance(point, line.a, line.b) < threshold) {
                return { type: 'line', index, part: 'line' };
            }
        }

        return null;
    }

    function pointerToCanvas(event) {
        const rectangle = canvas.getBoundingClientRect();

        return { x: event.clientX - rectangle.left, y: event.clientY - rectangle.top };
    }

    function handlePointerDown(event) {
        event.preventDefault();
        const point = pointerToCanvas(event);
        pointers.set(event.pointerId, point);
        canvas.setPointerCapture(event.pointerId);

        if (pointers.size === 2) {
            const points = [...pointers.values()];
            const center = {
                x: (points[0].x + points[1].x) / 2,
                y: (points[0].y + points[1].y) / 2,
            };

            gesture = {
                type: 'pinch',
                distance: Math.hypot(points[1].x - points[0].x, points[1].y - points[0].y),
                zoom,
                world: screenToWorld(center.x, center.y),
            };
            return;
        }

        if (mode === 'pan') {
            gesture = { type: 'pan', x: point.x, y: point.y, cameraX, cameraY };
            return;
        }

        if (readOnly && mode !== 'select') {
            return;
        }

        const worldPoint = screenToWorld(point.x, point.y);

        if (mode === 'draw') {
            const start = snap(worldPoint);
            selected = null;
            gesture = { type: 'draw', start, end: start, screenStart: point };
            draw();
            return;
        }

        if (mode === 'object') {
            const start = snap(worldPoint);
            selected = null;
            gesture = {
                type: 'place-object',
                objectType: objectTypeSelect.value,
                start,
                end: start,
                screenStart: point,
            };
            draw();
            return;
        }

        if (mode === 'text') {
            addText(worldPoint);
            gesture = { type: 'placed' };
            return;
        }

        const hit = hitTest(worldPoint);
        selected = hit;

        if (!hit) {
            gesture = { type: 'empty' };
            draw();
            return;
        }

        const original = JSON.parse(JSON.stringify(
            hit.type === 'line' ? lines[hit.index] : hit.type === 'object' ? objects[hit.index] : notes[hit.index],
        ));

        gesture = { type: 'edit', hit, start: worldPoint, original, moved: false };
        draw();
    }

    function handlePointerMove(event) {
        if (!pointers.has(event.pointerId)) {
            return;
        }

        const point = pointerToCanvas(event);
        pointers.set(event.pointerId, point);

        if (pointers.size === 2 && gesture?.type === 'pinch') {
            const points = [...pointers.values()];
            const center = {
                x: (points[0].x + points[1].x) / 2,
                y: (points[0].y + points[1].y) / 2,
            };
            const distance = Math.hypot(points[1].x - points[0].x, points[1].y - points[0].y);

            zoom = Math.max(0.2, Math.min(8, gesture.zoom * distance / gesture.distance));
            cameraX = center.x - gesture.world.x * zoom;
            cameraY = center.y - gesture.world.y * zoom;
            draw();
            return;
        }

        if (!gesture) {
            return;
        }

        if (gesture.type === 'pan') {
            cameraX = gesture.cameraX + point.x - gesture.x;
            cameraY = gesture.cameraY + point.y - gesture.y;
            draw();
            return;
        }

        if (gesture.type === 'draw' || gesture.type === 'place-object') {
            gesture.end = snap(screenToWorld(point.x, point.y));
            draw();
            return;
        }

        if (gesture.type !== 'edit' || readOnly) {
            return;
        }

        const worldPoint = screenToWorld(point.x, point.y);
        const deltaX = worldPoint.x - gesture.start.x;
        const deltaY = worldPoint.y - gesture.start.y;

        if (Math.hypot(deltaX, deltaY) > 1) {
            gesture.moved = true;
        }

        const hit = gesture.hit;

        if (hit.type === 'line') {
            const line = lines[hit.index];

            if (hit.part === 'a') {
                line.a = snap(worldPoint);
            } else if (hit.part === 'b') {
                line.b = snap(worldPoint);
            } else {
                line.a = snap({ x: gesture.original.a.x + deltaX, y: gesture.original.a.y + deltaY });
                line.b = snap({ x: gesture.original.b.x + deltaX, y: gesture.original.b.y + deltaY });
            }
        } else if (hit.type === 'object') {
            objects[hit.index].x = gesture.original.x + deltaX;
            objects[hit.index].y = gesture.original.y + deltaY;
        } else if (hit.type === 'text') {
            notes[hit.index].x = gesture.original.x + deltaX;
            notes[hit.index].y = gesture.original.y + deltaY;
        }

        draw();
    }

    function finishPointer(event) {
        const wasPinch = gesture?.type === 'pinch' || pointers.size === 2;
        pointers.delete(event.pointerId);

        if (event.type === 'pointercancel') {
            gesture = null;
            draw();
            return;
        }

        if (wasPinch) {
            gesture = null;
            return;
        }

        if (!gesture) {
            return;
        }

        if ((gesture.type === 'draw' || gesture.type === 'place-object') && mode === (gesture.type === 'draw' ? 'draw' : 'object')) {
            const point = pointerToCanvas(event);
            const distance = Math.hypot(point.x - gesture.screenStart.x, point.y - gesture.screenStart.y);
            const end = snap(screenToWorld(point.x, point.y));

            if (distance >= 10) {
                if (gesture.type === 'draw' && (gesture.start.x !== end.x || gesture.start.y !== end.y)) {
                    saveHistory();
                    lines.push({ a: gesture.start, b: end });
                    selected = { type: 'line', index: lines.length - 1 };
                } else if (gesture.type === 'place-object') {
                    addObject(gesture.start, end, gesture.objectType);
                }
            }
        }

        if (gesture.type === 'edit' && gesture.moved) {
            saveHistory();
            const previous = JSON.parse(history.pop());

            if (gesture.hit.type === 'line') {
                previous.lines[gesture.hit.index] = gesture.original;
            } else if (gesture.hit.type === 'object') {
                previous.objects[gesture.hit.index] = gesture.original;
            } else if (gesture.hit.type === 'text') {
                previous.notes[gesture.hit.index] = gesture.original;
            }

            history.push(JSON.stringify(previous));
        }

        gesture = null;
        draw();
    }

    function rotateSelected() {
        if (readOnly || !selected || selected.type === 'line') {
            return;
        }

        saveHistory();
        const item = selected.type === 'object' ? objects[selected.index] : notes[selected.index];
        item.rotation = (item.rotation + 90) % 360;
        draw();
    }

    function updateSelectedSize() {
        if (readOnly || !selected || selected.type !== 'object') {
            return;
        }

        const width = Number(widthInput.value);
        const height = Number(heightInput.value);

        if (!Number.isFinite(width) || !Number.isFinite(height) || width <= 0 || height <= 0) {
            window.alert('Ukuran objek harus lebih dari nol.');
            return;
        }

        saveHistory();
        objects[selected.index].w = meterToGrid(width);
        objects[selected.index].h = meterToGrid(height);
        draw();
    }

    function editSelectedText() {
        if (readOnly || !selected || selected.type !== 'text') {
            return;
        }

        const note = notes[selected.index];
        const value = window.prompt('Edit catatan:', note.text);

        if (value === null || !value.trim()) {
            return;
        }

        saveHistory();
        note.text = value.trim();
        const size = window.prompt('Ukuran tulisan (px):', note.size);

        if (size !== null && Number(size) > 0) {
            note.size = Number(size);
        }

        draw();
    }

    function duplicateSelected() {
        if (readOnly || !selected) {
            return;
        }

        saveHistory();

        if (selected.type === 'line') {
            const line = lines[selected.index];
            lines.push({
                a: { x: line.a.x + gridSize, y: line.a.y + gridSize },
                b: { x: line.b.x + gridSize, y: line.b.y + gridSize },
            });
            selected = { type: 'line', index: lines.length - 1 };
        } else if (selected.type === 'object') {
            const object = JSON.parse(JSON.stringify(objects[selected.index]));
            object.x += gridSize;
            object.y += gridSize;
            objects.push(object);
            selected = { type: 'object', index: objects.length - 1 };
        } else if (selected.type === 'text') {
            const note = JSON.parse(JSON.stringify(notes[selected.index]));
            note.x += gridSize;
            note.y += gridSize;
            notes.push(note);
            selected = { type: 'text', index: notes.length - 1 };
        }

        draw();
    }

    function deleteSelected() {
        if (readOnly || !selected) {
            return;
        }

        saveHistory();

        if (selected.type === 'line') {
            lines.splice(selected.index, 1);
        } else if (selected.type === 'object') {
            objects.splice(selected.index, 1);
        } else if (selected.type === 'text') {
            notes.splice(selected.index, 1);
        }

        selected = null;
        draw();
    }

    function zoomAt(x, y, factor) {
        const worldPoint = screenToWorld(x, y);
        zoom = Math.max(0.2, Math.min(8, zoom * factor));
        cameraX = x - worldPoint.x * zoom;
        cameraY = y - worldPoint.y * zoom;
        draw();
    }

    function zoomAtCenter(factor) {
        zoomAt(canvas.clientWidth / 2, canvas.clientHeight / 2, factor);
    }

    function resetView() {
        zoom = 1;
        cameraX = 0;
        cameraY = 0;
        draw();
    }

    function handleWheel(event) {
        event.preventDefault();
        const rectangle = canvas.getBoundingClientRect();
        zoomAt(event.clientX - rectangle.left, event.clientY - rectangle.top, event.deltaY < 0 ? 1.15 : 0.87);
    }

    modeButtons.forEach((button) => {
        listen(button, 'click', () => setMode(button.dataset.floorPlanMode));
    });

    listen(getElement('[data-floor-plan-action="zoom-in"]'), 'click', () => zoomAtCenter(1.25));
    listen(getElement('[data-floor-plan-action="zoom-out"]'), 'click', () => zoomAtCenter(0.8));
    listen(getElement('[data-floor-plan-action="reset-view"]'), 'click', resetView);
    listen(undoButton, 'click', undo);
    listen(fullscreenButton, 'click', toggleFullscreen);
    if (!readOnly) {
        listen(saveButton, 'click', savePlan);
        listen(updateSizeButton, 'click', updateSelectedSize);
        listen(getElement('[data-floor-plan-action="rotate"]'), 'click', rotateSelected);
        listen(getElement('[data-floor-plan-action="edit-text"]'), 'click', editSelectedText);
        listen(getElement('[data-floor-plan-action="duplicate"]'), 'click', duplicateSelected);
        listen(getElement('[data-floor-plan-action="delete"]'), 'click', deleteSelected);
    }
    listen(scaleSelect, 'change', (event) => {
        scale = Number(event.currentTarget.value);
        markChanged();
        draw();
    });
    listen(canvas, 'pointerdown', handlePointerDown);
    listen(canvas, 'pointermove', handlePointerMove);
    listen(canvas, 'pointerup', finishPointer);
    listen(canvas, 'pointercancel', finishPointer);
    listen(canvas, 'wheel', handleWheel, { passive: false });
    listen(window, 'resize', resizeCanvas);
    listen(document, 'fullscreenchange', handleFullscreenChange);
    listen(document, 'keydown', handleFullscreenEscape);
    updateFullscreenButton();
    resizeCanvas();

    return () => {
        listeners.forEach(([element, eventName, handler, options]) => {
            element.removeEventListener(eventName, handler, options);
        });

        if (fallbackFullscreen) {
            workspace.classList.remove('is-fullscreen-fallback');
        }
    };
}
