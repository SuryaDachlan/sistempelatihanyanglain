(function () {
    function sampleField(x, y, t) {
        return (
            Math.sin(x * 0.0085 + t * 0.42) * Math.cos(y * 0.0075 - t * 0.31) +
            0.62 * Math.sin((x * 0.0062 - y * 0.0068) + t * 0.27) +
            0.45 * Math.cos((x * 0.0112 + y * 0.0094) - t * 0.22) +
            0.28 * Math.sin(Math.hypot(x * 0.0048, y * 0.0048) - t * 0.19)
        );
    }

    function lerpPos(a, b, va, vb, level) {
        const diff = vb - va;
        if (Math.abs(diff) < 1e-6) {
            return (a + b) * 0.5;
        }
        const ratio = (level - va) / diff;
        return a + (b - a) * Math.max(0, Math.min(1, ratio));
    }

    function initTopoContainer(container) {
        if (container.dataset.topoInitialized === 'true') {
            return;
        }
        container.dataset.topoInitialized = 'true';

        if (getComputedStyle(container).position === 'static') {
            container.style.position = 'relative';
        }

        const canvas = document.createElement('canvas');
        canvas.style.position = 'absolute';
        canvas.style.inset = '0';
        canvas.style.width = '100%';
        canvas.style.height = '100%';
        canvas.style.pointerEvents = 'none';
        canvas.style.zIndex = '0';
        container.insertBefore(canvas, container.firstChild);

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            return;
        }

        const parsedOpacity = parseFloat(container.dataset.topoOpacity || '0.26');
        const opacity = Number.isFinite(parsedOpacity) ? Math.max(0.02, Math.min(1, parsedOpacity)) : 0.26;
        const cellSize = 16;
        const levels = [-1.4, -1.05, -0.7, -0.35, 0, 0.35, 0.7, 1.05, 1.4];

        let width = 0;
        let height = 0;
        let dpr = 1;
        let cols = 0;
        let rows = 0;
        let grid = new Float32Array(0);
        let timeOffset = Math.random() * 12;
        let lastTimestamp = 0;
        let rafId = null;

        function resize() {
            const rect = container.getBoundingClientRect();
            width = rect.width;
            height = rect.height;
            if (width < 2 || height < 2) {
                return;
            }
            dpr = Math.min(window.devicePixelRatio || 1, 2.5);
            canvas.width = Math.round(width * dpr);
            canvas.height = Math.round(height * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            cols = Math.ceil(width / cellSize) + 1;
            rows = Math.ceil(height / cellSize) + 1;
            grid = new Float32Array(cols * rows);
        }

        function drawFrame(t) {
            if (width < 2 || height < 2 || cols < 2 || rows < 2) {
                return;
            }

            ctx.clearRect(0, 0, width, height);

            for (let r = 0; r < rows; r++) {
                const y = r * cellSize;
                const rowOffset = r * cols;
                for (let c = 0; c < cols; c++) {
                    grid[rowOffset + c] = sampleField(c * cellSize, y, t);
                }
            }

            ctx.strokeStyle = 'rgba(255, 255, 255, ' + opacity + ')';
            ctx.lineWidth = 1.25;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.beginPath();

            for (let l = 0; l < levels.length; l++) {
                const level = levels[l];

                for (let r = 0; r < rows - 1; r++) {
                    const y0 = r * cellSize;
                    const y1 = y0 + cellSize;
                    const row0 = r * cols;
                    const row1 = row0 + cols;

                    for (let c = 0; c < cols - 1; c++) {
                        const x0 = c * cellSize;
                        const x1 = x0 + cellSize;

                        const vTL = grid[row0 + c];
                        const vTR = grid[row0 + c + 1];
                        const vBR = grid[row1 + c + 1];
                        const vBL = grid[row1 + c];

                        const mask =
                            (vTL >= level ? 8 : 0) |
                            (vTR >= level ? 4 : 0) |
                            (vBR >= level ? 2 : 0) |
                            (vBL >= level ? 1 : 0);

                        if (mask === 0 || mask === 15) {
                            continue;
                        }

                        let tx = 0;
                        let rx = 0;
                        let bx = 0;
                        let lx = 0;
                        let ty = 0;
                        let ry = 0;
                        let by = 0;
                        let ly = 0;

                        if (mask === 1 || mask === 3 || mask === 6 || mask === 7 || mask === 8 || mask === 9 || mask === 11 || mask === 12 || mask === 13 || mask === 14 || mask === 5 || mask === 10) {
                            if ((vTL >= level) !== (vTR >= level)) {
                                tx = lerpPos(x0, x1, vTL, vTR, level);
                                ty = y0;
                            }
                            if ((vTR >= level) !== (vBR >= level)) {
                                rx = x1;
                                ry = lerpPos(y0, y1, vTR, vBR, level);
                            }
                            if ((vBL >= level) !== (vBR >= level)) {
                                bx = lerpPos(x0, x1, vBL, vBR, level);
                                by = y1;
                            }
                            if ((vTL >= level) !== (vBL >= level)) {
                                lx = x0;
                                ly = lerpPos(y0, y1, vTL, vBL, level);
                            }
                        }

                        switch (mask) {
                            case 1:
                            case 14:
                                ctx.moveTo(lx, ly);
                                ctx.lineTo(bx, by);
                                break;
                            case 2:
                            case 13:
                                ctx.moveTo(bx, by);
                                ctx.lineTo(rx, ry);
                                break;
                            case 3:
                            case 12:
                                ctx.moveTo(lx, ly);
                                ctx.lineTo(rx, ry);
                                break;
                            case 4:
                            case 11:
                                ctx.moveTo(tx, ty);
                                ctx.lineTo(rx, ry);
                                break;
                            case 6:
                            case 9:
                                ctx.moveTo(tx, ty);
                                ctx.lineTo(bx, by);
                                break;
                            case 7:
                            case 8:
                                ctx.moveTo(lx, ly);
                                ctx.lineTo(tx, ty);
                                break;
                            case 5: {
                                const center = (vTL + vTR + vBR + vBL) * 0.25;
                                if (center >= level) {
                                    ctx.moveTo(lx, ly);
                                    ctx.lineTo(tx, ty);
                                    ctx.moveTo(bx, by);
                                    ctx.lineTo(rx, ry);
                                } else {
                                    ctx.moveTo(lx, ly);
                                    ctx.lineTo(bx, by);
                                    ctx.moveTo(tx, ty);
                                    ctx.lineTo(rx, ry);
                                }
                                break;
                            }
                            case 10: {
                                const center = (vTL + vTR + vBR + vBL) * 0.25;
                                if (center >= level) {
                                    ctx.moveTo(lx, ly);
                                    ctx.lineTo(bx, by);
                                    ctx.moveTo(tx, ty);
                                    ctx.lineTo(rx, ry);
                                } else {
                                    ctx.moveTo(lx, ly);
                                    ctx.lineTo(tx, ty);
                                    ctx.moveTo(bx, by);
                                    ctx.lineTo(rx, ry);
                                }
                                break;
                            }
                        }
                    }
                }
            }

            ctx.stroke();
        }

        function tick(timestamp) {
            if (!document.hidden) {
                if (lastTimestamp === 0) {
                    lastTimestamp = timestamp;
                }
                const dt = Math.min(0.05, (timestamp - lastTimestamp) / 1000);
                lastTimestamp = timestamp;
                timeOffset += dt * 0.34;
                drawFrame(timeOffset);
            } else {
                lastTimestamp = timestamp;
            }
            rafId = window.requestAnimationFrame(tick);
        }

        const observer = new ResizeObserver(function () {
            resize();
            drawFrame(timeOffset);
        });
        observer.observe(container);

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                lastTimestamp = performance.now();
            }
        });

        resize();
        drawFrame(timeOffset);
        rafId = window.requestAnimationFrame(tick);
    }

    function boot() {
        const targets = document.querySelectorAll('[data-topo-bg]');
        for (let i = 0; i < targets.length; i++) {
            initTopoContainer(targets[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
