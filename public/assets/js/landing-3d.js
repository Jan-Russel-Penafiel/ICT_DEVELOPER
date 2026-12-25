/**
 * SKSU-IOMS Landing Page — Repeatable Scroll Transitions & CDN Three.js 3D UI Models
 *
 * - UI transitions initialize immediately and replay as elements enter the viewport.
 * - Three.js is loaded directly from CDN (no local installation).
 * - Uses a single offscreen WebGLRenderer blitting into scoped transparent 2D canvases inside each
 *   component container, preventing any full-screen WebGL overlay or black screen issue.
 */

const THREE_CDN_URLS = [
    'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js',
    'https://unpkg.com/three@0.160.0/build/three.module.js',
];

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const workflowState = {
    activeStep: 0,
    userHovering: false,
    setStepFn: null,
};

const scrollMotion = {
    lastY: window.scrollY || 0,
    currentY: window.scrollY || 0,
    velocity: 0,
    accumulatedAngle: 0,
};

const cardHoverState = new Map();

/* ==========================================================================
   1. IMMEDIATE UI COMPONENT & CONTINUOUS EVERY-SCROLL ANIMATION ENGINE
   ========================================================================== */

function initContinuousScrollAnimations() {
    window.__landingAnimInitialized = true;
    const animatedNodes = [...document.querySelectorAll('[data-animate]')];
    const stepsSection = document.querySelector('.landing-steps');

    if (prefersReducedMotion) {
        animatedNodes.forEach((node) => node.classList.add('is-visible'));
        window.addEventListener(
            'scroll',
            () => {
                document.body.classList.toggle('is-header-scrolled', (window.scrollY || 0) > 28);
            },
            { passive: true }
        );
        return;
    }

    let scrollIdleTimer = null;
    let rafPending = false;

    function updateViewportAnimations() {
        rafPending = false;
        const y = window.scrollY || window.pageYOffset || 0;
        const vh = Math.max(window.innerHeight || 1, 1);
        const docHeight = Math.max(document.documentElement.scrollHeight, vh);
        const atTop = y < 48;
        const atBottom = y + vh >= docHeight - 48;

        document.body.classList.toggle('is-header-scrolled', y > 28);

        // Compute active viewing zone so elements visibly animate right inside user's view
        const enterTop = atTop ? -120 : vh * 0.07;
        const enterBottom = atBottom ? vh + 120 : vh * 0.90;

        const kineticWave = Math.max(-18, Math.min(18, scrollMotion.velocity * 0.42));

        animatedNodes.forEach((node, idx) => {
            const rect = node.getBoundingClientRect();
            const inZone = rect.bottom > enterTop && rect.top < enterBottom;

            if (inZone) {
                node.classList.remove('is-above');
                node.classList.add('is-visible');

                // Continuous per-scroll depth glide based on position in viewport + scroll velocity
                const centerOffset = ((rect.top + rect.height * 0.5) / vh - 0.5) * 2; // -1..1
                const depthFactor = (idx % 3 === 1 ? 1.25 : idx % 3 === 2 ? 0.85 : 1.0);
                const shiftPx = (centerOffset * 10 - kineticWave * 0.55) * depthFactor;
                node.style.setProperty('--scroll-shift', `${shiftPx.toFixed(2)}px`);
            } else {
                node.classList.remove('is-visible');
                node.style.setProperty('--scroll-shift', '0px');
                if (rect.top < enterTop) {
                    node.classList.add('is-above');
                } else {
                    node.classList.remove('is-above');
                }
            }
        });

        // Scroll-driven step progression (01 <-> 02 <-> 03) as user scrolls through Process Steps
        if (stepsSection && !workflowState.userHovering && typeof workflowState.setStepFn === 'function') {
            const sRect = stepsSection.getBoundingClientRect();
            if (sRect.bottom > 0 && sRect.top < vh) {
                const progress = (vh * 0.62 - sRect.top) / Math.max(sRect.height * 0.75, 1);
                const clamped = Math.max(0, Math.min(0.999, progress));
                const stepIdx = Math.floor(clamped * 3);
                if (stepIdx !== workflowState.activeStep) {
                    workflowState.setStepFn(stepIdx);
                }
            }
        }
    }

    function onScroll() {
        const y = window.scrollY || window.pageYOffset || 0;
        const delta = y - scrollMotion.lastY;
        scrollMotion.lastY = y;
        scrollMotion.currentY = y;
        scrollMotion.velocity = Math.max(-48, Math.min(48, delta));
        scrollMotion.accumulatedAngle += delta * 0.0045;

        document.body.classList.add('is-scrolling');
        if (scrollIdleTimer) clearTimeout(scrollIdleTimer);
        scrollIdleTimer = setTimeout(() => {
            document.body.classList.remove('is-scrolling');
            scrollMotion.velocity = 0;
            if (!rafPending) {
                rafPending = true;
                requestAnimationFrame(updateViewportAnimations);
            }
        }, 160);

        if (!rafPending) {
            rafPending = true;
            requestAnimationFrame(updateViewportAnimations);
        }
    }

    updateViewportAnimations();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', () => {
        if (!rafPending) {
            rafPending = true;
            requestAnimationFrame(updateViewportAnimations);
        }
    }, { passive: true });
}

function initServiceCardTiltAndSpotlight() {
    const cards = [...document.querySelectorAll('.landing-service')];
    cards.forEach((card) => {
        const sceneKey = card.dataset.serviceKey || '';
        cardHoverState.set(sceneKey, { hovered: false, pointerX: 0, pointerY: 0 });

        card.addEventListener('pointerenter', () => {
            const state = cardHoverState.get(sceneKey);
            if (state) state.hovered = true;
            if (!prefersReducedMotion) card.classList.add('is-tilting');
        });

        card.addEventListener('pointermove', (event) => {
            const rect = card.getBoundingClientRect();
            const relX = (event.clientX - rect.left) / Math.max(rect.width, 1);
            const relY = (event.clientY - rect.top) / Math.max(rect.height, 1);

            card.style.setProperty('--spot-x', `${(relX * 100).toFixed(1)}%`);
            card.style.setProperty('--spot-y', `${(relY * 100).toFixed(1)}%`);

            const normX = (relX - 0.5) * 2;
            const normY = (relY - 0.5) * 2;

            const state = cardHoverState.get(sceneKey);
            if (state) {
                state.hovered = true;
                state.pointerX = normX;
                state.pointerY = normY;
            }

            if (!prefersReducedMotion) {
                const maxTilt = 5.5;
                card.style.setProperty('--tilt-x', `${(-normY * maxTilt).toFixed(2)}deg`);
                card.style.setProperty('--tilt-y', `${(normX * maxTilt).toFixed(2)}deg`);
            }
        });

        const resetCard = () => {
            const state = cardHoverState.get(sceneKey);
            if (state) {
                state.hovered = false;
                state.pointerX = 0;
                state.pointerY = 0;
            }
            card.classList.remove('is-tilting');
            card.style.setProperty('--tilt-x', '0deg');
            card.style.setProperty('--tilt-y', '0deg');
        };

        card.addEventListener('pointerleave', resetCard);
        card.addEventListener('focus', () => {
            const state = cardHoverState.get(sceneKey);
            if (state) state.hovered = true;
        });
        card.addEventListener('blur', resetCard);
    });
}

function initWorkflowStepInteractions() {
    const stepItems = [...document.querySelectorAll('[data-workflow-step]')];
    const stageLabel = document.querySelector('[data-workflow-stage-label]');
    const stageBadge = document.querySelector('[data-workflow-stage-badge]');

    const labels = [
        { badge: 'Step 01', title: 'Select service & submit form' },
        { badge: 'Step 02', title: 'Reference ticket generated' },
        { badge: 'Step 03', title: 'Track live status to resolution' },
    ];

    function setActiveStep(index) {
        const safeIndex = Math.max(0, Math.min(labels.length - 1, index));
        workflowState.activeStep = safeIndex;
        stepItems.forEach((item, idx) => {
            item.classList.toggle('is-active', idx === safeIndex);
        });
        if (stageBadge) stageBadge.textContent = labels[safeIndex].badge;
        if (stageLabel) stageLabel.textContent = labels[safeIndex].title;
    }

    stepItems.forEach((item, idx) => {
        item.addEventListener('pointerenter', () => setActiveStep(idx));
        item.addEventListener('focus', () => setActiveStep(idx));
        item.addEventListener('click', () => setActiveStep(idx));
    });

    workflowState.setStepFn = setActiveStep;

    const processList = document.querySelector('.landing-process');
    if (processList) {
        processList.addEventListener('pointerenter', () => { workflowState.userHovering = true; });
        processList.addEventListener('pointerleave', () => { workflowState.userHovering = false; });
    }

    setActiveStep(0);

    if (!prefersReducedMotion) {
        setInterval(() => {
            if (!workflowState.userHovering && !document.hidden && !document.body.classList.contains('is-scrolling')) {
                setActiveStep((workflowState.activeStep + 1) % labels.length);
            }
        }, 4200);
    }
}

/* ==========================================================================
   2. CDN THREE.JS LOADER & 3D UI MODELS ENGINE
   ========================================================================== */

async function loadThreeFromCDN() {
    for (const url of THREE_CDN_URLS) {
        try {
            return await import(url);
        } catch (err) {
            console.warn(`Failed loading Three.js from ${url}:`, err);
        }
    }
    return null;
}

function fillRoundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    if (typeof ctx.roundRect === 'function') {
        ctx.roundRect(x, y, w, h, r);
    } else {
        const rad = Math.min(r, w / 2, h / 2);
        ctx.moveTo(x + rad, y);
        ctx.arcTo(x + w, y, x + w, y + h, rad);
        ctx.arcTo(x + w, y + h, x, y + h, rad);
        ctx.arcTo(x, y + h, x, y, rad);
        ctx.arcTo(x, y, x + w, y, rad);
        ctx.closePath();
    }
    ctx.fill();
}

async function initThreeModels() {
    const THREE = await loadThreeFromCDN();
    if (!THREE) return;

    const damp = (current, target, lambda, dt) =>
        THREE.MathUtils.lerp(current, target, 1 - Math.exp(-lambda * dt));

    const applySRGB = (texture) => {
        if ('colorSpace' in texture && THREE.SRGBColorSpace) {
            texture.colorSpace = THREE.SRGBColorSpace;
        }
        return texture;
    };

    // Single offscreen WebGLRenderer (never attached to DOM -> zero overlay risk!)
    const glCanvas = document.createElement('canvas');
    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            canvas: glCanvas,
            alpha: true,
            antialias: true,
            premultipliedAlpha: true,
            powerPreference: 'high-performance',
        });
    } catch (err) {
        console.warn('WebGL unavailable, keeping fallback visuals.', err);
        return;
    }

    renderer.setPixelRatio(1);
    renderer.setClearColor(0x000000, 0);
    if (typeof renderer.setClearAlpha === 'function') {
        renderer.setClearAlpha(0);
    }
    if ('outputColorSpace' in renderer && THREE.SRGBColorSpace) {
        renderer.outputColorSpace = THREE.SRGBColorSpace;
    }

    // --- Geometry Builders ---
    function createRoundedRectShape(width, height, radius) {
        const shape = new THREE.Shape();
        const x = -width / 2;
        const y = -height / 2;
        const r = Math.min(radius, width / 2, height / 2);

        shape.moveTo(x + r, y);
        shape.lineTo(x + width - r, y);
        shape.quadraticCurveTo(x + width, y, x + width, y + r);
        shape.lineTo(x + width, y + height - r);
        shape.quadraticCurveTo(x + width, y + height, x + width - r, y + height);
        shape.lineTo(x + r, y + height);
        shape.quadraticCurveTo(x, y + height, x, y + height - r);
        shape.lineTo(x, y + r);
        shape.quadraticCurveTo(x, y, x + r, y);
        return shape;
    }

    function createRoundedCardGeometry(width, height, depth, radius, bevel = 0.025) {
        const shape = createRoundedRectShape(width, height, radius);
        const geo = new THREE.ExtrudeGeometry(shape, {
            depth,
            bevelEnabled: true,
            bevelSegments: 4,
            steps: 1,
            bevelSize: bevel,
            bevelThickness: bevel,
            curveSegments: 12,
        });
        geo.center();
        return geo;
    }

    function createShieldGeometry(width, height, depth) {
        const shape = new THREE.Shape();
        const hw = width / 2;
        const hh = height / 2;

        shape.moveTo(0, hh);
        shape.quadraticCurveTo(hw * 0.65, hh * 0.92, hw, hh * 0.72);
        shape.lineTo(hw * 0.92, -hh * 0.08);
        shape.quadraticCurveTo(hw * 0.72, -hh * 0.68, 0, -hh);
        shape.quadraticCurveTo(-hw * 0.72, -hh * 0.68, -hw * 0.92, -hh * 0.08);
        shape.lineTo(-hw, hh * 0.72);
        shape.quadraticCurveTo(-hw * 0.65, hh * 0.92, 0, hh);

        const geo = new THREE.ExtrudeGeometry(shape, {
            depth,
            bevelEnabled: true,
            bevelSegments: 3,
            steps: 1,
            bevelSize: 0.03,
            bevelThickness: 0.03,
        });
        geo.center();
        return geo;
    }

    function createGearGeometry(outerR, innerR, holeR, teeth, depth) {
        const shape = new THREE.Shape();
        const step = (Math.PI * 2) / teeth;

        for (let i = 0; i < teeth; i++) {
            const a0 = i * step;
            const a1 = a0 + step * 0.22;
            const a2 = a0 + step * 0.34;
            const a3 = a0 + step * 0.66;
            const a4 = a0 + step * 0.78;

            const p0x = Math.cos(a0) * innerR;
            const p0y = Math.sin(a0) * innerR;
            if (i === 0) shape.moveTo(p0x, p0y);
            else shape.lineTo(p0x, p0y);

            shape.lineTo(Math.cos(a1) * innerR, Math.sin(a1) * innerR);
            shape.lineTo(Math.cos(a2) * outerR, Math.sin(a2) * outerR);
            shape.lineTo(Math.cos(a3) * outerR, Math.sin(a3) * outerR);
            shape.lineTo(Math.cos(a4) * innerR, Math.sin(a4) * innerR);
        }
        shape.closePath();

        const hole = new THREE.Path();
        hole.absarc(0, 0, holeR, 0, Math.PI * 2, true);
        shape.holes.push(hole);

        const geo = new THREE.ExtrudeGeometry(shape, {
            depth,
            bevelEnabled: true,
            bevelSegments: 2,
            steps: 1,
            bevelSize: 0.018,
            bevelThickness: 0.018,
        });
        geo.center();
        return geo;
    }

    function createCheckmarkGeometry() {
        const shape = new THREE.Shape();
        shape.moveTo(-0.34, -0.02);
        shape.lineTo(-0.10, -0.26);
        shape.lineTo(0.38, 0.24);
        shape.lineTo(0.25, 0.37);
        shape.lineTo(-0.10, 0.01);
        shape.lineTo(-0.22, 0.12);
        shape.closePath();

        const geo = new THREE.ExtrudeGeometry(shape, {
            depth: 0.1,
            bevelEnabled: true,
            bevelSegments: 2,
            steps: 1,
            bevelSize: 0.02,
            bevelThickness: 0.02,
        });
        geo.center();
        return geo;
    }

    function createSmartIdTexture() {
        const canvas = document.createElement('canvas');
        canvas.width = 640;
        canvas.height = 400;
        const ctx = canvas.getContext('2d');

        const grad = ctx.createLinearGradient(0, 0, 640, 400);
        grad.addColorStop(0, '#073b22');
        grad.addColorStop(0.55, '#08673a');
        grad.addColorStop(1, '#0b874b');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, 640, 400);

        ctx.strokeStyle = 'rgba(167, 243, 208, 0.14)';
        ctx.lineWidth = 2;
        for (let r = 120; r <= 360; r += 60) {
            ctx.beginPath();
            ctx.arc(580, 70, r, 0, Math.PI * 2);
            ctx.stroke();
        }

        ctx.fillStyle = 'rgba(255, 255, 255, 0.10)';
        ctx.fillRect(0, 0, 640, 78);

        ctx.fillStyle = '#86efac';
        ctx.font = '800 16px Inter, Segoe UI, Arial, sans-serif';
        ctx.fillText('SULTAN KUDARAT STATE UNIVERSITY', 36, 36);

        ctx.fillStyle = '#ffffff';
        ctx.font = '700 13px Inter, Segoe UI, Arial, sans-serif';
        ctx.fillText('SKSU-IOMS • CAMPUS TECHNOLOGY PORTAL ID', 36, 58);

        ctx.fillStyle = 'rgba(74, 222, 128, 0.22)';
        fillRoundRect(ctx, 486, 22, 120, 32, 16);
        ctx.fillStyle = '#bbf7d0';
        ctx.font = '800 12px Inter, Segoe UI, Arial, sans-serif';
        ctx.fillText('● ACTIVE ID', 506, 42);

        ctx.fillStyle = 'rgba(255, 255, 255, 0.55)';
        ctx.font = '700 11px Inter, Segoe UI, Arial, sans-serif';
        ctx.fillText('DIGITAL CREDENTIAL', 200, 146);

        ctx.fillStyle = '#ffffff';
        ctx.font = '800 23px Inter, Segoe UI, Arial, sans-serif';
        ctx.fillText('CAMPUS SERVICE PASS', 200, 176);

        ctx.fillStyle = 'rgba(255, 255, 255, 0.22)';
        fillRoundRect(ctx, 200, 200, 240, 14, 7);

        ctx.fillStyle = 'rgba(134, 239, 172, 0.35)';
        fillRoundRect(ctx, 200, 226, 170, 14, 7);

        ctx.fillStyle = 'rgba(3, 22, 13, 0.42)';
        ctx.fillRect(0, 314, 640, 86);

        ctx.fillStyle = '#a7f3d0';
        ctx.font = '700 13px monospace';
        ctx.fillText('REF // IOMS-2026-SKSU', 36, 362);

        ctx.fillStyle = '#e6fbf0';
        let bx = 420;
        const widths = [4, 2, 6, 2, 3, 5, 2, 4, 2, 6, 3, 2, 5, 3, 2, 4, 6, 2, 3, 4];
        widths.forEach((w, idx) => {
            if (idx % 2 === 0) {
                ctx.fillRect(bx, 336, w, 40);
            }
            bx += w + 3;
        });

        const texture = new THREE.CanvasTexture(canvas);
        texture.anisotropy = 4;
        return applySRGB(texture);
    }

    function createConsoleWindowTexture() {
        const canvas = document.createElement('canvas');
        canvas.width = 512;
        canvas.height = 340;
        const ctx = canvas.getContext('2d');

        ctx.fillStyle = '#072719';
        ctx.fillRect(0, 0, 512, 340);

        ctx.fillStyle = '#0c3b26';
        ctx.fillRect(0, 0, 512, 48);

        ['#fb7185', '#fbbf24', '#4ade80'].forEach((color, idx) => {
            ctx.fillStyle = color;
            ctx.beginPath();
            ctx.arc(26 + idx * 20, 24, 6, 0, Math.PI * 2);
            ctx.fill();
        });

        ctx.fillStyle = '#a7f3d0';
        ctx.font = '700 13px monospace';
        ctx.fillText('ict-service-desk.sksu', 104, 29);

        [
            { w: 320, color: '#34d399', y: 84 },
            { w: 250, color: 'rgba(255,255,255,0.25)', y: 118 },
            { w: 380, color: 'rgba(110,231,160,0.45)', y: 152 },
            { w: 210, color: 'rgba(255,255,255,0.2)', y: 186 },
        ].forEach((r) => {
            ctx.fillStyle = r.color;
            fillRoundRect(ctx, 32, r.y, r.w, 16, 8);
        });

        ctx.fillStyle = 'rgba(255,255,255,0.1)';
        fillRoundRect(ctx, 32, 250, 448, 42, 12);

        ctx.fillStyle = '#10b981';
        fillRoundRect(ctx, 44, 263, 290, 16, 8);

        ctx.fillStyle = '#d1fae5';
        ctx.font = '800 13px Inter, Arial, sans-serif';
        ctx.fillText('ONLINE', 392, 276);

        return applySRGB(new THREE.CanvasTexture(canvas));
    }

    function createStudioLights(scene) {
        scene.add(new THREE.AmbientLight(0xe6faef, 1.55));
        const dirA = new THREE.DirectionalLight(0xffffff, 2.2);
        dirA.position.set(3, 5, 5);
        scene.add(dirA);
        const dirB = new THREE.DirectionalLight(0x34d399, 1.45);
        dirB.position.set(-4, -2, 3);
        scene.add(dirB);
    }

    /**
     * Renders any Three.js scene onto a local 2D canvas with crystal-clear transparency.
     */
    function blitSceneTo2DCanvas(scene, camera, targetCanvas, ctx2d) {
        const rect = targetCanvas.getBoundingClientRect();
        if (
            rect.bottom < -40 ||
            rect.top > window.innerHeight + 40 ||
            rect.width <= 0 ||
            rect.height <= 0
        ) {
            return;
        }

        const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
        const pixelW = Math.max(1, Math.round(rect.width * dpr));
        const pixelH = Math.max(1, Math.round(rect.height * dpr));

        if (targetCanvas.width !== pixelW || targetCanvas.height !== pixelH) {
            targetCanvas.width = pixelW;
            targetCanvas.height = pixelH;
        }

        if (glCanvas.width < pixelW || glCanvas.height < pixelH) {
            renderer.setSize(
                Math.max(glCanvas.width, pixelW),
                Math.max(glCanvas.height, pixelH),
                false
            );
        }

        camera.aspect = pixelW / pixelH;
        camera.updateProjectionMatrix();

        const glH = glCanvas.height;
        renderer.setScissorTest(true);
        renderer.setViewport(0, glH - pixelH, pixelW, pixelH);
        renderer.setScissor(0, glH - pixelH, pixelW, pixelH);
        renderer.setClearColor(0x000000, 0);
        renderer.clear(true, true, true);
        renderer.render(scene, camera);

        ctx2d.clearRect(0, 0, pixelW, pixelH);
        ctx2d.drawImage(glCanvas, 0, 0, pixelW, pixelH, 0, 0, pixelW, pixelH);
    }

    /* ---------- Build Hero Interactive 3D Coin-Toss ICT Logo ---------- */
    function createMilledCoinEdgeTexture() {
        const canvas = document.createElement('canvas');
        canvas.width = 1024;
        canvas.height = 128;
        const ctx = canvas.getContext('2d');

        const baseGrad = ctx.createLinearGradient(0, 0, 0, 128);
        baseGrad.addColorStop(0, '#fef08a');
        baseGrad.addColorStop(0.5, '#d97706');
        baseGrad.addColorStop(1, '#fbbf24');
        ctx.fillStyle = baseGrad;
        ctx.fillRect(0, 0, 1024, 128);

        // 160 milled coin ridges around circumference
        const ridges = 160;
        const step = 1024 / ridges;
        for (let i = 0; i < ridges; i++) {
            ctx.fillStyle = i % 2 === 0 ? 'rgba(255, 255, 255, 0.38)' : 'rgba(120, 53, 15, 0.42)';
            ctx.fillRect(i * step, 6, step * 0.52, 116);
        }

        const tex = new THREE.CanvasTexture(canvas);
        tex.wrapS = THREE.RepeatWrapping;
        tex.wrapT = THREE.ClampToEdgeWrapping;
        return applySRGB(tex);
    }

    function createCircularLogoCanvasTexture(img) {
        const size = 1024;
        const canvas = document.createElement('canvas');
        canvas.width = size;
        canvas.height = size;
        const ctx = canvas.getContext('2d');

        const cx = size / 2;
        const cy = size / 2;
        const radius = size * 0.492;

        ctx.save();
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        ctx.closePath();
        ctx.clip();

        // Clean crisp white medallion background inside circular seal
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, size, size);

        if (img) {
            const pad = size * 0.015;
            ctx.drawImage(img, pad, pad, size - pad * 2, size - pad * 2);
        }

        // Subtle inner radial metallic vignette for 3D medallion depth
        const sheen = ctx.createRadialGradient(cx * 0.72, cy * 0.68, size * 0.05, cx, cy, radius);
        sheen.addColorStop(0, 'rgba(255, 255, 255, 0.16)');
        sheen.addColorStop(0.78, 'rgba(255, 255, 255, 0)');
        sheen.addColorStop(1, 'rgba(6, 78, 44, 0.16)');
        ctx.fillStyle = sheen;
        ctx.fillRect(0, 0, size, size);
        ctx.restore();

        const tex = new THREE.CanvasTexture(canvas);
        tex.anisotropy = 8;
        return applySRGB(tex);
    }

    function createSoftShadowTexture() {
        const canvas = document.createElement('canvas');
        canvas.width = 256;
        canvas.height = 256;
        const ctx = canvas.getContext('2d');

        const grad = ctx.createRadialGradient(128, 128, 12, 128, 128, 120);
        grad.addColorStop(0, 'rgba(1, 20, 11, 0.58)');
        grad.addColorStop(0.55, 'rgba(2, 32, 18, 0.24)');
        grad.addColorStop(1, 'rgba(2, 32, 18, 0)');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, 256, 256);

        return new THREE.CanvasTexture(canvas);
    }

    function buildHeroView() {
        const heroCanvas = document.getElementById('hero-3d-canvas');
        const stage = document.querySelector('.hero-3d-stage');
        if (!heroCanvas || !stage) return null;
        const ctx2d = heroCanvas.getContext('2d');
        if (!ctx2d) return null;

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(36, 1, 0.1, 100);
        camera.position.set(0, 0.05, 7.8);

        // Rich metallic medallion studio lighting
        scene.add(new THREE.AmbientLight(0xecfdf5, 1.55));

        const keyLight = new THREE.DirectionalLight(0xffffff, 2.5);
        keyLight.position.set(4, 6, 7);
        scene.add(keyLight);

        const warmRimLight = new THREE.DirectionalLight(0xfde68a, 1.85);
        warmRimLight.position.set(-5, 3, 4);
        scene.add(warmRimLight);

        const emeraldBackLight = new THREE.DirectionalLight(0x34d399, 1.5);
        emeraldBackLight.position.set(0, -4, -5);
        scene.add(emeraldBackLight);

        // Dynamic cursor-tracked specular glint light
        const glintLight = new THREE.PointLight(0xffffff, 1.9, 14);
        glintLight.position.set(1.5, 1.5, 4.2);
        scene.add(glintLight);

        const baseRestY = -0.34;
        const coinRadius = 1.42;
        const coinThickness = 0.20;

        // Pivot group for position (toss jump height & Z pop) and hover tilt
        const coinStageGroup = new THREE.Group();
        coinStageGroup.position.y = baseRestY;
        scene.add(coinStageGroup);

        // Inner spinning coin group (handles multi-axis coin-toss flips & drag spin)
        const coinMeshGroup = new THREE.Group();
        coinStageGroup.add(coinMeshGroup);

        const edgeTex = createMilledCoinEdgeTexture();
        const goldRimMat = new THREE.MeshPhysicalMaterial({
            color: 0xfbbf24,
            roughness: 0.20,
            metalness: 0.88,
            clearcoat: 0.75,
            clearcoatRoughness: 0.15,
        });

        const milledEdgeMat = new THREE.MeshStandardMaterial({
            map: edgeTex,
            bumpMap: edgeTex,
            bumpScale: 0.025,
            roughness: 0.24,
            metalness: 0.86,
        });

        const emeraldInlayMat = new THREE.MeshPhysicalMaterial({
            color: 0x087b43,
            roughness: 0.22,
            metalness: 0.35,
            clearcoat: 0.9,
        });

        // 1. Milled Metallic Coin Cylinder Body
        const cylinderGeo = new THREE.CylinderGeometry(
            coinRadius,
            coinRadius,
            coinThickness,
            96,
            1,
            false
        );
        const coinCylinder = new THREE.Mesh(cylinderGeo, [
            milledEdgeMat,
            goldRimMat,
            goldRimMat,
        ]);
        coinCylinder.rotation.x = Math.PI / 2;
        coinMeshGroup.add(coinCylinder);

        // 2. Raised Beveled Outer Metallic Coin Rims (Front & Back lips)
        const rimTorusGeo = new THREE.TorusGeometry(coinRadius - 0.02, 0.052, 24, 96);
        const frontRim = new THREE.Mesh(rimTorusGeo, goldRimMat);
        frontRim.position.z = coinThickness / 2 - 0.008;
        coinMeshGroup.add(frontRim);

        const backRim = new THREE.Mesh(rimTorusGeo, goldRimMat);
        backRim.position.z = -(coinThickness / 2 - 0.008);
        coinMeshGroup.add(backRim);

        // Inner emerald accent bevel rings
        const innerRingGeo = new THREE.TorusGeometry(coinRadius - 0.075, 0.02, 16, 96);
        const frontInnerRing = new THREE.Mesh(innerRingGeo, emeraldInlayMat);
        frontInnerRing.position.z = coinThickness / 2 + 0.004;
        coinMeshGroup.add(frontInnerRing);

        const backInnerRing = new THREE.Mesh(innerRingGeo, emeraldInlayMat);
        backInnerRing.position.z = -(coinThickness / 2 + 0.004);
        coinMeshGroup.add(backInnerRing);

        // 3. Front ("Heads") & Back ("Tails") ICT Logo Seal Faces
        const placeholderLogoTex = createCircularLogoCanvasTexture(null);
        const faceMaterial = new THREE.MeshPhysicalMaterial({
            map: placeholderLogoTex,
            roughness: 0.20,
            metalness: 0.05,
            clearcoat: 0.95,
            clearcoatRoughness: 0.1,
        });

        const faceGeo = new THREE.CircleGeometry(coinRadius - 0.075, 96);

        const frontFace = new THREE.Mesh(faceGeo, faceMaterial);
        frontFace.position.z = coinThickness / 2 + 0.006;
        coinMeshGroup.add(frontFace);

        // Back face rotated Math.PI on Y so it is upright & non-mirrored when flipped 180 deg on Y
        const backFace = new THREE.Mesh(faceGeo, faceMaterial);
        backFace.rotation.y = Math.PI;
        backFace.position.z = -(coinThickness / 2 + 0.006);
        coinMeshGroup.add(backFace);

        // Load public/ict.png onto both coin faces cleanly clipped to a circle
        const logoUrl = stage.dataset.logoUrl;
        if (logoUrl) {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => {
                const crispTex = createCircularLogoCanvasTexture(img);
                faceMaterial.map = crispTex;
                faceMaterial.needsUpdate = true;
            };
            img.src = logoUrl;
        }

        // 4. Dynamic Ground Drop Shadow & Landing Ripple Shockwave Ring
        const shadowPlane = new THREE.Mesh(
            new THREE.PlaneGeometry(3.1, 0.85),
            new THREE.MeshBasicMaterial({
                map: createSoftShadowTexture(),
                transparent: true,
                opacity: 0.48,
                depthWrite: false,
            })
        );
        shadowPlane.position.set(0, -2.02, -0.2);
        scene.add(shadowPlane);

        const rippleRing = new THREE.Mesh(
            new THREE.TorusGeometry(0.95, 0.022, 12, 72),
            new THREE.MeshBasicMaterial({
                color: 0x6ee7a0,
                transparent: true,
                opacity: 0,
            })
        );
        rippleRing.rotation.x = Math.PI * 0.43;
        rippleRing.position.set(0, -1.96, 0);
        scene.add(rippleRing);

        // --- Coin-Toss Physics & Interactive Drag/Spin State ---
        const toss = {
            active: false,
            elapsed: 0,
            duration: 1.16,
            peakHeight: 1.22,
            startRotX: 0,
            targetRotX: 0,
            startRotY: 0,
            targetRotY: 0,
            bounceTime: -1,
            rippleTime: -1,
            sideCount: 0,
        };

        const pointer = {
            down: false,
            movedDistance: 0,
            lastX: 0,
            lastY: 0,
            velX: 0,
            velY: 0,
            spinInertiaY: 0,
            manualRotY: 0,
            manualRotX: 0,
            hoverX: 0,
            hoverY: 0,
        };

        function triggerCoinToss(extraFlips = 0, spinDirection = 1) {
            if (prefersReducedMotion) {
                toss.sideCount += 1;
                pointer.manualRotY = toss.sideCount * Math.PI;
                return;
            }

            // Normalize starting angles so repeated tosses never overflow
            const currentX = coinMeshGroup.rotation.x % (Math.PI * 2);
            const currentY = coinMeshGroup.rotation.y % (Math.PI * 2);
            coinMeshGroup.rotation.x = currentX;
            coinMeshGroup.rotation.y = currentY;

            toss.active = true;
            toss.elapsed = 0;
            toss.duration = 1.12 + Math.min(extraFlips * 0.08, 0.24);
            toss.peakHeight = 1.18 + Math.min(extraFlips * 0.06, 0.14);

            // End-over-end full 360-deg somersaults on X so logo always lands upright
            const fullFlipsX = 4 + Math.floor(Math.random() * 2) + extraFlips;
            toss.startRotX = currentX;
            toss.targetRotX = spinDirection * fullFlipsX * Math.PI * 2;

            // Randomly land on Front (even * PI) or Back (odd * PI) on Y
            toss.sideCount += Math.random() < 0.5 ? 1 : 2;
            toss.startRotY = currentY;
            toss.targetRotY = toss.sideCount * Math.PI;

            pointer.spinInertiaY = 0;
            pointer.manualRotX = 0;
            pointer.manualRotY = toss.targetRotY;
        }

        // Pointer & Keyboard Listeners on Hero Coin Stage
        stage.addEventListener('pointerdown', (e) => {
            pointer.down = true;
            pointer.movedDistance = 0;
            pointer.lastX = e.clientX;
            pointer.lastY = e.clientY;
            pointer.velX = 0;
            pointer.velY = 0;
            stage.setPointerCapture?.(e.pointerId);
        });

        stage.addEventListener('pointermove', (e) => {
            const rect = stage.getBoundingClientRect();
            pointer.hoverX = ((e.clientX - rect.left) / Math.max(rect.width, 1) - 0.5) * 2;
            pointer.hoverY = ((e.clientY - rect.top) / Math.max(rect.height, 1) - 0.5) * 2;

            if (pointer.down) {
                const dx = e.clientX - pointer.lastX;
                const dy = e.clientY - pointer.lastY;
                pointer.lastX = e.clientX;
                pointer.lastY = e.clientY;
                pointer.movedDistance += Math.hypot(dx, dy);
                pointer.velX = dx;
                pointer.velY = dy;

                if (!toss.active) {
                    pointer.manualRotY += dx * 0.014;
                    pointer.manualRotX = THREE.MathUtils.clamp(
                        pointer.manualRotX + dy * 0.01,
                        -0.65,
                        0.65
                    );
                }
            }
        });

        const onPointerRelease = () => {
            if (!pointer.down) return;
            pointer.down = false;

            // Tap / click (< 9px drag) OR brisk vertical flick -> TOSS THE COIN!
            if (pointer.movedDistance < 9) {
                triggerCoinToss(0, 1);
            } else if (Math.abs(pointer.velY) > 14) {
                const dir = pointer.velY < 0 ? -1 : 1;
                const bonus = Math.abs(pointer.velY) > 28 ? 1 : 0;
                triggerCoinToss(bonus, dir);
            } else {
                // Horizontal flick -> table-top coin spin inertia!
                pointer.spinInertiaY = THREE.MathUtils.clamp(pointer.velX * 0.22, -14, 14);
            }
        };

        stage.addEventListener('pointerup', onPointerRelease);
        stage.addEventListener('pointercancel', () => { pointer.down = false; });
        stage.addEventListener('pointerleave', () => {
            if (!pointer.down) {
                pointer.hoverX = 0;
                pointer.hoverY = 0;
            }
        });

        stage.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                triggerCoinToss(0, 1);
            }
        });

        // Signature welcome coin toss shortly after initialization, and whenever scrolling back to top
        if (!prefersReducedMotion) {
            setTimeout(() => triggerCoinToss(0, 1), 320);

            if ('IntersectionObserver' in window) {
                let wasOutOfView = false;
                const heroCoinObserver = new IntersectionObserver(
                    (entries) => {
                        const entry = entries[0];
                        if (!entry) return;
                        if (!entry.isIntersecting) {
                            wasOutOfView = true;
                        } else if (wasOutOfView && !toss.active) {
                            wasOutOfView = false;
                            triggerCoinToss(0, 1);
                        }
                    },
                    { threshold: 0.25 }
                );
                heroCoinObserver.observe(stage);
            }
        }

        return {
            canvas: heroCanvas,
            update(elapsed, dt, scrollTilt) {
                // Move specular glint light subtly with pointer hover
                glintLight.position.x = damp(glintLight.position.x, pointer.hoverX * 3.2 + 1.2, 6, dt);
                glintLight.position.y = damp(glintLight.position.y, -pointer.hoverY * 2.6 + 1.4, 6, dt);

                let jumpY = 0;
                let jumpZ = 0;

                if (toss.active) {
                    toss.elapsed += dt;
                    const t = Math.min(toss.elapsed / toss.duration, 1);

                    // Parabolic projectile height arc: peaks smoothly at t = 0.5
                    jumpY = 4 * toss.peakHeight * t * (1 - t);
                    jumpZ = Math.sin(t * Math.PI) * 0.62;

                    // Fast initial thumb-snap spin that eases cleanly into upright landing
                    const spinEase = 1 - Math.pow(1 - t, 2.4);
                    coinMeshGroup.rotation.x = THREE.MathUtils.lerp(
                        toss.startRotX,
                        toss.targetRotX,
                        spinEase
                    );
                    coinMeshGroup.rotation.y = THREE.MathUtils.lerp(
                        toss.startRotY,
                        toss.targetRotY,
                        spinEase
                    );
                    // Subtle mid-air gyroscopic coin wobble
                    coinMeshGroup.rotation.z = Math.sin(t * Math.PI * 4) * 0.16 * (1 - t);

                    if (t >= 1) {
                        toss.active = false;
                        coinMeshGroup.rotation.x = 0;
                        coinMeshGroup.rotation.y = toss.targetRotY % (Math.PI * 2);
                        coinMeshGroup.rotation.z = 0;
                        pointer.manualRotY = coinMeshGroup.rotation.y;
                        toss.bounceTime = 0;
                        toss.rippleTime = 0;
                    }
                } else {
                    // Post-landing tactile settle micro-bounce
                    if (toss.bounceTime >= 0) {
                        toss.bounceTime += dt;
                        const bt = toss.bounceTime / 0.22;
                        if (bt < 1) {
                            jumpY = Math.sin(bt * Math.PI) * 0.10;
                        } else {
                            toss.bounceTime = -1;
                        }
                    }

                    // Apply table-spin inertia when flicked horizontally
                    if (Math.abs(pointer.spinInertiaY) > 0.01) {
                        pointer.manualRotY += pointer.spinInertiaY * dt;
                        pointer.spinInertiaY *= Math.pow(0.08, dt);
                    } else if (!pointer.down && !prefersReducedMotion) {
                        // Gentle idle showcase oscillation
                        jumpY += Math.sin(elapsed * 1.9) * 0.065;
                        pointer.manualRotX = damp(pointer.manualRotX, 0, 4, dt);
                    }

                    const idleSwayY = prefersReducedMotion ? 0 : Math.sin(elapsed * 0.9) * 0.18;
                    const targetY =
                        pointer.manualRotY +
                        pointer.hoverX * 0.34 +
                        scrollMotion.accumulatedAngle * 1.4 +
                        scrollTilt * 0.45 +
                        idleSwayY;
                    const targetX =
                        pointer.manualRotX +
                        pointer.hoverY * 0.24 +
                        scrollTilt * 0.2;

                    coinMeshGroup.rotation.y = damp(coinMeshGroup.rotation.y, targetY, 8, dt);
                    coinMeshGroup.rotation.x = damp(coinMeshGroup.rotation.x, targetX, 8, dt);
                    coinMeshGroup.rotation.z = damp(coinMeshGroup.rotation.z, -pointer.hoverX * 0.06, 6, dt);
                }

                coinStageGroup.position.y = baseRestY + jumpY;
                coinStageGroup.position.z = jumpZ;

                // Dynamic shadow shrinks & softens as coin rises into the air
                const heightRatio = THREE.MathUtils.clamp(jumpY / 1.3, 0, 1);
                const shadowScale = 1 - heightRatio * 0.46;
                shadowPlane.scale.set(shadowScale, shadowScale, 1);
                shadowPlane.material.opacity = 0.48 * (1 - heightRatio * 0.68);

                // Landing ripple shockwave ring
                if (toss.rippleTime >= 0) {
                    toss.rippleTime += dt;
                    const rt = toss.rippleTime / 0.55;
                    if (rt < 1) {
                        const rScale = 0.65 + rt * 1.15;
                        rippleRing.scale.set(rScale, rScale, 1);
                        rippleRing.material.opacity = (1 - rt) * 0.62;
                    } else {
                        rippleRing.material.opacity = 0;
                        toss.rippleTime = -1;
                    }
                }

                blitSceneTo2DCanvas(scene, camera, heroCanvas, ctx2d);
            },
        };
    }

    /* ---------- Build Service Card, Workflow & Campus Map Pin 3D Views ---------- */
    function buildSlotView(slotElement) {
        const type = slotElement.getAttribute('data-3d-scene') || '';
        const key = slotElement.dataset.serviceKey || type;

        const targetCanvas = document.createElement('canvas');
        targetCanvas.className = 'slot-3d-canvas';
        targetCanvas.setAttribute('aria-hidden', 'true');
        slotElement.appendChild(targetCanvas);
        const ctx2d = targetCanvas.getContext('2d');
        if (!ctx2d) return null;

        const scene = new THREE.Scene();
        createStudioLights(scene);

        if (type === 'workflow-pipeline') {
            const camera = new THREE.PerspectiveCamera(36, 1.4, 0.1, 40);
            camera.position.set(0, 0.25, 5.4);

            const root = new THREE.Group();
            root.rotation.set(0.24, -0.42, 0);
            scene.add(root);

            const spine = new THREE.Mesh(
                new THREE.CylinderGeometry(0.035, 0.035, 2.1, 16),
                new THREE.MeshStandardMaterial({ color: 0x34d399, emissive: 0x10b981, emissiveIntensity: 0.55 })
            );
            spine.position.set(-0.95, 0, 0);
            root.add(spine);

            const tiers = [
                { y: 0.92, color: 0x087b43, accent: 0x6ee7a0 },
                { y: 0.0, color: 0x056237, accent: 0xfbbf24 },
                { y: -0.92, color: 0x044626, accent: 0x34d399 },
            ].map((cfg, idx) => {
                const group = new THREE.Group();
                group.position.y = cfg.y;
                root.add(group);

                group.add(new THREE.Mesh(
                    createRoundedCardGeometry(2.15, 0.54, 0.11, 0.12, 0.025),
                    new THREE.MeshPhysicalMaterial({ color: cfg.color, roughness: 0.24, metalness: 0.16, clearcoat: 0.85 })
                ));

                const nodeSphere = new THREE.Mesh(
                    new THREE.SphereGeometry(0.11, 20, 20),
                    new THREE.MeshStandardMaterial({ color: cfg.accent, emissive: cfg.accent, emissiveIntensity: 0.45 })
                );
                nodeSphere.position.set(-0.95, 0, 0.09);
                group.add(nodeSphere);

                if (idx === 0) {
                    [-0.42, 0.08, 0.58].forEach((tx) => {
                        const tile = new THREE.Mesh(
                            createRoundedCardGeometry(0.36, 0.24, 0.035, 0.05, 0.01),
                            new THREE.MeshStandardMaterial({ color: 0xecfdf5, roughness: 0.2 })
                        );
                        tile.position.set(tx, 0, 0.085);
                        group.add(tile);
                    });
                } else if (idx === 1) {
                    const refBar = new THREE.Mesh(
                        createRoundedCardGeometry(1.25, 0.22, 0.04, 0.06, 0.01),
                        new THREE.MeshStandardMaterial({ color: 0xfbbf24, metalness: 0.78, roughness: 0.24 })
                    );
                    refBar.position.set(0.14, 0, 0.085);
                    group.add(refBar);
                } else {
                    const check = new THREE.Mesh(
                        createCheckmarkGeometry(),
                        new THREE.MeshStandardMaterial({ color: 0x6ee7a0, emissive: 0x22c55e, emissiveIntensity: 0.4 })
                    );
                    check.scale.setScalar(0.58);
                    check.position.set(0.15, 0, 0.10);
                    group.add(check);
                }

                return { group, nodeSphere };
            });

            return {
                canvas: targetCanvas,
                update(elapsed, dt, scrollTilt) {
                    const active = workflowState.activeStep;
                    tiers.forEach((tier, idx) => {
                        const isCurrent = idx === active;
                        tier.group.position.z = damp(tier.group.position.z, isCurrent ? 0.42 : 0, 7, dt);
                        tier.group.position.x = damp(tier.group.position.x, isCurrent ? 0.14 : 0, 7, dt);
                        tier.group.scale.setScalar(damp(tier.group.scale.x, isCurrent ? 1.1 : 0.95, 7, dt));
                        tier.nodeSphere.scale.setScalar(isCurrent ? 1.35 : 0.95);
                    });

                    if (!prefersReducedMotion) {
                        root.rotation.y = -0.38 + Math.sin(elapsed * 0.75) * 0.14 + scrollTilt * 0.15;
                        root.position.y = Math.sin(elapsed * 1.3) * 0.06;
                    }
                    blitSceneTo2DCanvas(scene, camera, targetCanvas, ctx2d);
                },
            };
        }

        if (type === 'campus-pin') {
            // 3D Location Pin Beacon for SKSU ACCESS Campus Map
            const camera = new THREE.PerspectiveCamera(36, 1, 0.1, 30);
            camera.position.set(0, 0.1, 3.6);

            const root = new THREE.Group();
            scene.add(root);

            const pinMat = new THREE.MeshPhysicalMaterial({
                color: 0x10b981,
                emissive: 0x055a32,
                emissiveIntensity: 0.35,
                roughness: 0.2,
                metalness: 0.2,
                clearcoat: 0.9,
            });

            const pinHead = new THREE.Mesh(new THREE.SphereGeometry(0.46, 28, 28), pinMat);
            pinHead.position.y = 0.28;
            root.add(pinHead);

            const pinCone = new THREE.Mesh(new THREE.ConeGeometry(0.36, 0.68, 28), pinMat);
            pinCone.rotation.x = Math.PI;
            pinCone.position.y = -0.18;
            root.add(pinCone);

            const pinCenter = new THREE.Mesh(
                new THREE.SphereGeometry(0.19, 20, 20),
                new THREE.MeshStandardMaterial({ color: 0xfbbf24, metalness: 0.85, roughness: 0.2 })
            );
            pinCenter.position.set(0, 0.28, 0.34);
            root.add(pinCenter);

            const pulseRing = new THREE.Mesh(
                new THREE.TorusGeometry(0.56, 0.035, 12, 48),
                new THREE.MeshBasicMaterial({ color: 0x6ee7a0, transparent: true, opacity: 0.7 })
            );
            pulseRing.rotation.x = Math.PI / 2;
            pulseRing.position.y = -0.62;
            root.add(pulseRing);

            return {
                canvas: targetCanvas,
                update(elapsed, dt, scrollTilt) {
                    if (!prefersReducedMotion) {
                        root.rotation.y = Math.sin(elapsed * 1.4) * 0.45 + scrollTilt * 0.25;
                        pinHead.position.y = 0.28 + Math.sin(elapsed * 2.4) * 0.07;
                        pinCone.position.y = -0.18 + Math.sin(elapsed * 2.4) * 0.07;
                        pinCenter.position.y = 0.28 + Math.sin(elapsed * 2.4) * 0.07;
                        const s = 0.75 + ((Math.sin(elapsed * 2.4) + 1) * 0.5) * 0.45;
                        pulseRing.scale.setScalar(s);
                    }
                    blitSceneTo2DCanvas(scene, camera, targetCanvas, ctx2d);
                },
            };
        }

        // Service Card 3D Models (01 - 06)
        const camera = new THREE.PerspectiveCamera(36, 1, 0.1, 30);
        camera.position.set(0, 0.1, 3.6);

        const root = new THREE.Group();
        scene.add(root);

        const emeraldMat = new THREE.MeshPhysicalMaterial({
            color: 0x087b43,
            roughness: 0.24,
            metalness: 0.16,
            clearcoat: 0.85,
        });
        const darkEmeraldMat = new THREE.MeshPhysicalMaterial({
            color: 0x054a29,
            roughness: 0.28,
            metalness: 0.2,
            clearcoat: 0.8,
        });
        const whiteUiMat = new THREE.MeshPhysicalMaterial({
            color: 0xf4fbf7,
            roughness: 0.2,
            metalness: 0.05,
            clearcoat: 0.6,
        });
        const mintAccentMat = new THREE.MeshStandardMaterial({
            color: 0x34d399,
            emissive: 0x10b981,
            emissiveIntensity: 0.4,
            roughness: 0.25,
        });
        const goldMat = new THREE.MeshStandardMaterial({
            color: 0xfbbf24,
            roughness: 0.24,
            metalness: 0.85,
        });

        let customAnimate = () => {};

        if (type === 'service-id') {
            root.add(new THREE.Mesh(createRoundedCardGeometry(1.56, 1.02, 0.09, 0.14, 0.025), emeraldMat));
            const headerStrip = new THREE.Mesh(createRoundedCardGeometry(1.38, 0.18, 0.03, 0.05, 0.01), mintAccentMat);
            headerStrip.position.set(0, 0.30, 0.065);
            root.add(headerStrip);
            const chip = new THREE.Mesh(createRoundedCardGeometry(0.28, 0.22, 0.03, 0.04, 0.01), goldMat);
            chip.position.set(-0.44, -0.04, 0.07);
            root.add(chip);
            const lineA = new THREE.Mesh(createRoundedCardGeometry(0.68, 0.09, 0.025, 0.04, 0.008), whiteUiMat);
            lineA.position.set(0.18, 0.02, 0.068);
            root.add(lineA);
            const lineB = new THREE.Mesh(createRoundedCardGeometry(0.48, 0.08, 0.025, 0.04, 0.008), whiteUiMat);
            lineB.position.set(0.08, -0.18, 0.068);
            root.add(lineB);

            customAnimate = (elapsed, hovered) => {
                chip.rotation.z = hovered ? Math.sin(elapsed * 5) * 0.06 : 0;
            };
        } else if (type === 'service-repair') {
            const win = new THREE.Mesh(createRoundedCardGeometry(1.48, 1.02, 0.08, 0.12, 0.02), darkEmeraldMat);
            win.position.set(-0.08, 0.04, -0.08);
            root.add(win);
            const screen = new THREE.Mesh(createRoundedCardGeometry(1.28, 0.72, 0.02, 0.07, 0.008), whiteUiMat);
            screen.position.set(-0.08, -0.03, -0.02);
            root.add(screen);
            const gear = new THREE.Mesh(createGearGeometry(0.46, 0.33, 0.14, 8, 0.10), emeraldMat);
            gear.position.set(0.36, -0.18, 0.18);
            root.add(gear);
            const subGear = new THREE.Mesh(createGearGeometry(0.25, 0.18, 0.07, 6, 0.08), goldMat);
            subGear.position.set(-0.26, 0.24, 0.14);
            root.add(subGear);

            customAnimate = (elapsed, hovered) => {
                const speed = hovered ? 2.8 : 0.9;
                gear.rotation.z -= 0.016 * speed;
                subGear.rotation.z += 0.022 * speed;
            };
        } else if (type === 'service-email') {
            root.add(new THREE.Mesh(createRoundedCardGeometry(1.52, 1.0, 0.09, 0.13, 0.025), whiteUiMat));
            const flapShape = new THREE.Shape();
            flapShape.moveTo(-0.70, 0.44);
            flapShape.lineTo(0.70, 0.44);
            flapShape.lineTo(0, -0.08);
            flapShape.closePath();
            const flap = new THREE.Mesh(
                new THREE.ExtrudeGeometry(flapShape, { depth: 0.04, bevelEnabled: true, bevelSize: 0.015, bevelThickness: 0.015 }),
                emeraldMat
            );
            flap.position.z = 0.055;
            root.add(flap);

            const badgeRing = new THREE.Mesh(new THREE.TorusGeometry(0.24, 0.055, 14, 32), goldMat);
            badgeRing.position.set(0.48, 0.34, 0.22);
            root.add(badgeRing);
            const badgeCore = new THREE.Mesh(new THREE.SphereGeometry(0.13, 20, 20), mintAccentMat);
            badgeCore.position.set(0.48, 0.34, 0.22);
            root.add(badgeCore);

            customAnimate = (elapsed, hovered) => {
                const lift = hovered ? 0.12 : 0.04;
                const y = 0.34 + Math.sin(elapsed * 3) * lift;
                badgeRing.position.y = y;
                badgeCore.position.y = y;
                badgeRing.rotation.y = elapsed * (hovered ? 2.4 : 1.0);
            };
        } else if (type === 'service-reset') {
            const lockBody = new THREE.Mesh(createRoundedCardGeometry(1.12, 0.90, 0.16, 0.16, 0.03), emeraldMat);
            lockBody.position.y = -0.18;
            root.add(lockBody);
            const shackle = new THREE.Mesh(new THREE.TorusGeometry(0.34, 0.085, 16, 32, Math.PI), goldMat);
            shackle.position.set(0, 0.26, 0);
            root.add(shackle);
            const keyPlate = new THREE.Mesh(createRoundedCardGeometry(0.74, 0.24, 0.04, 0.09, 0.01), whiteUiMat);
            keyPlate.position.set(0, -0.18, 0.115);
            root.add(keyPlate);
            [-0.2, 0, 0.2].forEach((dx) => {
                const dot = new THREE.Mesh(new THREE.SphereGeometry(0.055, 16, 16), mintAccentMat);
                dot.position.set(dx, -0.18, 0.155);
                root.add(dot);
            });

            customAnimate = (elapsed, hovered, dt) => {
                shackle.position.y = damp(shackle.position.y, hovered ? 0.42 : 0.26, 8, dt);
                shackle.rotation.y = damp(shackle.rotation.y, hovered ? -0.25 : 0, 8, dt);
            };
        } else if (type === 'service-replacement') {
            const oldCard = new THREE.Mesh(
                createRoundedCardGeometry(1.30, 0.86, 0.06, 0.11, 0.015),
                new THREE.MeshPhysicalMaterial({ color: 0x94a3b8, transparent: true, opacity: 0.42, roughness: 0.35 })
            );
            oldCard.position.set(-0.22, 0.16, -0.18);
            root.add(oldCard);

            const newCard = new THREE.Mesh(createRoundedCardGeometry(1.34, 0.88, 0.08, 0.12, 0.02), emeraldMat);
            newCard.position.set(0.16, -0.10, 0.14);
            root.add(newCard);

            const newChip = new THREE.Mesh(createRoundedCardGeometry(0.24, 0.18, 0.03, 0.04, 0.008), goldMat);
            newChip.position.set(-0.28, -0.10, 0.205);
            root.add(newChip);

            const syncOrbit = new THREE.Mesh(new THREE.TorusGeometry(0.95, 0.022, 10, 64), mintAccentMat);
            syncOrbit.rotation.x = Math.PI * 0.38;
            root.add(syncOrbit);

            customAnimate = (elapsed, hovered, dt) => {
                const spread = hovered ? 0.28 : 0.16;
                newCard.position.x = damp(newCard.position.x, spread, 7, dt);
                newChip.position.x = damp(newChip.position.x, spread - 0.44, 7, dt);
                oldCard.position.x = damp(oldCard.position.x, -spread - 0.06, 7, dt);
                syncOrbit.rotation.z = elapsed * (hovered ? 1.8 : 0.6);
            };
        } else if (type === 'service-track') {
            root.add(new THREE.Mesh(createRoundedCardGeometry(1.50, 0.96, 0.08, 0.14, 0.02), darkEmeraldMat));
            const rail = new THREE.Mesh(new THREE.BoxGeometry(0.96, 0.06, 0.03), whiteUiMat);
            rail.position.z = 0.065;
            root.add(rail);
            const nodes = [-0.44, 0, 0.44].map((x, idx) => {
                const sphere = new THREE.Mesh(
                    new THREE.SphereGeometry(0.13, 20, 20),
                    idx === 2 ? goldMat : mintAccentMat
                );
                sphere.position.set(x, 0, 0.09);
                root.add(sphere);
                return sphere;
            });
            const radarRing = new THREE.Mesh(new THREE.TorusGeometry(0.28, 0.022, 12, 40), mintAccentMat);
            radarRing.position.set(0.44, 0, 0.10);
            root.add(radarRing);

            customAnimate = (elapsed, hovered) => {
                const speed = hovered ? 3.5 : 1.8;
                const cycle = (elapsed * speed) % (Math.PI * 2);
                radarRing.scale.setScalar(0.7 + (Math.sin(cycle) * 0.5 + 0.5) * 0.7);
                nodes.forEach((n, idx) => {
                    n.scale.setScalar(1 + Math.max(0, Math.sin(elapsed * speed - idx * 0.8)) * 0.22);
                });
            };
        }

        root.rotation.set(0.14, -0.28, 0);

        return {
            canvas: targetCanvas,
            update(elapsed, dt, scrollTilt) {
                const state = cardHoverState.get(key) || { hovered: false, pointerX: 0, pointerY: 0 };
                const motion = prefersReducedMotion ? 0 : 1;

                const baseY =
                    -0.26 +
                    Math.sin(elapsed * 1.2) * 0.16 * motion +
                    Math.sin(scrollMotion.accumulatedAngle) * 0.32 +
                    scrollTilt * 0.35;
                const targetY = state.hovered
                    ? state.pointerX * 0.55 + Math.sin(elapsed * 2.2) * 0.22 * motion
                    : baseY;
                const targetX = state.hovered
                    ? 0.12 + state.pointerY * 0.35
                    : 0.12 + Math.cos(elapsed * 1.0) * 0.08 * motion;

                root.rotation.y = damp(root.rotation.y, targetY, 7, dt);
                root.rotation.x = damp(root.rotation.x, targetX, 7, dt);
                root.scale.setScalar(damp(root.scale.x, state.hovered ? 1.15 : 1.0, 7, dt));

                if (!prefersReducedMotion) {
                    root.position.y = Math.sin(elapsed * 1.8) * 0.06;
                    customAnimate(elapsed, state.hovered, dt);
                }

                blitSceneTo2DCanvas(scene, camera, targetCanvas, ctx2d);
            },
        };
    }

    const heroView = buildHeroView();
    const slotViews = [...document.querySelectorAll('[data-3d-scene]')]
        .map((el) => buildSlotView(el))
        .filter(Boolean);

    document.body.classList.add('webgl-ready');

    const activeCanvases = new Set();
    let animationFrame = null;
    const viewObserver = 'IntersectionObserver' in window
        ? new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    activeCanvases.add(entry.target);
                } else {
                    activeCanvases.delete(entry.target);
                }
            });
            startAnimation();
        }, { rootMargin: '100px 0px' })
        : null;

    [heroView, ...slotViews].filter(Boolean).forEach((view) => {
        if (viewObserver) {
            viewObserver.observe(view.canvas);
        } else {
            activeCanvases.add(view.canvas);
        }
    });

    let lastTime = performance.now();
    let smoothScrollTilt = 0;

    function animate(nowMs) {
        animationFrame = null;
        if (document.hidden || activeCanvases.size === 0) return;

        const dt = Math.min(Math.max((nowMs - lastTime) * 0.001, 0.001), 0.05);
        lastTime = nowMs;
        const elapsed = nowMs * 0.001;

        // Smoothly decay scroll velocity impulse for scroll-reactive 3D rotation
        scrollMotion.velocity *= 0.9;
        smoothScrollTilt = damp(smoothScrollTilt, scrollMotion.velocity * 0.025, 6, dt);

        if (heroView && activeCanvases.has(heroView.canvas)) {
            heroView.update(elapsed, dt, smoothScrollTilt);
        }
        for (const view of slotViews) {
            if (activeCanvases.has(view.canvas)) {
                view.update(elapsed, dt, smoothScrollTilt);
            }
        }

        animationFrame = requestAnimationFrame(animate);
    }

    function startAnimation() {
        if (!document.hidden && activeCanvases.size > 0 && animationFrame === null) {
            lastTime = performance.now();
            animationFrame = requestAnimationFrame(animate);
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden && animationFrame !== null) {
            cancelAnimationFrame(animationFrame);
            animationFrame = null;
        } else {
            startAnimation();
        }
    });

    startAnimation();
}

/* ==========================================================================
   3. BOOTSTRAP
   ========================================================================== */

function bootstrap() {
    initContinuousScrollAnimations();
    initServiceCardTiltAndSpotlight();
    initWorkflowStepInteractions();
    if (prefersReducedMotion || navigator.connection?.saveData) return;
    const startModels = () => {
        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(initThreeModels, { timeout: 1500 });
        } else {
            window.setTimeout(initThreeModels, 0);
        }
    };
    if (document.readyState === 'complete') startModels();
    else window.addEventListener('load', startModels, { once: true });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootstrap, { once: true });
} else {
    bootstrap();
}
