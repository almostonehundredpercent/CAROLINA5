const chart = document.querySelector('.report-main-plot');
const region = chart?.closest('.report-area-scroll');
const selection = document.querySelector('#report-chart-selection');
const points = chart ? [...chart.querySelectorAll('.report-plot-point')] : [];

if (region && selection && points.length) {
    const marker = document.createElementNS(chart.namespaceURI, 'circle');
    marker.setAttribute('class', 'report-plot-point');
    marker.setAttribute('r', '7');
    marker.setAttribute('aria-hidden', 'true');
    marker.style.cursor = 'grab';
    marker.style.touchAction = 'none';
    const guide = document.createElementNS(chart.namespaceURI, 'line');
    const gridY = [...chart.querySelectorAll('.report-plot-grid')].map(line => line.y1.baseVal.value);
    if (gridY.length) {
        guide.setAttribute('class', 'report-plot-guide');
        guide.setAttribute('aria-hidden', 'true');
        guide.setAttribute('y1', Math.min(...gridY));
        guide.setAttribute('y2', Math.max(...gridY));
        chart.append(guide);
    }
    chart.append(marker);
    let index = 0;
    let dragging = null;
    let frame = 0;
    let lastFrameTime = null;
    let displayedX = points[0].cx.baseVal.value;
    let targetX = displayedX;
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

    function draw(x, y) {
        displayedX = x;
        guide.setAttribute('x1', x);
        guide.setAttribute('x2', x);
        marker.setAttribute('cx', x);
        marker.setAttribute('cy', y);
    }

    function animate(now) {
        const elapsed = lastFrameTime === null ? 16 : Math.min(now - lastFrameTime, 40);
        lastFrameTime = now;
        const delta = targetX - displayedX;
        const ease = 1 - Math.exp(-elapsed / 110);
        const x = Math.abs(delta) < .25 ? targetX : displayedX + delta * ease;
        const right = points.findIndex(point => point.cx.baseVal.value >= x);
        const b = points[Math.max(0, right)];
        const a = points[Math.max(0, right - 1)];
        const span = b.cx.baseVal.value - a.cx.baseVal.value;
        const fraction = span ? (x - a.cx.baseVal.value) / span : 0;
        let low = 0;
        let high = 1;
        // The chart's cubic has both control points at the segment midpoint in x.
        for (let i = 0; i < 12; i++) {
            const t = (low + high) / 2;
            if (1.5 * t - 1.5 * t * t + t * t * t < fraction) low = t;
            else high = t;
        }
        const t = (low + high) / 2;
        const blend = t * t * (3 - 2 * t);
        draw(x, x === targetX ? points[index].cy.baseVal.value :
            a.cy.baseVal.value + (b.cy.baseVal.value - a.cy.baseVal.value) * blend);
        frame = x === targetX ? 0 : requestAnimationFrame(animate);
        if (!frame) lastFrameTime = null;
    }

    function select(next, glide = false) {
        index = Math.max(0, Math.min(points.length - 1, next));
        const point = points[index];
        targetX = point.cx.baseVal.value;
        if (glide && !reducedMotion.matches) {
            if (!frame && displayedX !== targetX) frame = requestAnimationFrame(animate);
        } else {
            cancelAnimationFrame(frame);
            frame = 0;
            lastFrameTime = null;
            draw(targetX, point.cy.baseVal.value);
        }
        const label = point.querySelector('title').textContent;
        if (selection.textContent !== label) selection.textContent = label;
    }

    function move(event) {
        const matrix = chart.getScreenCTM();
        if (!matrix) return;
        const x = new DOMPoint(event.clientX, event.clientY).matrixTransform(matrix.inverse()).x;
        const nearest = points.reduce((best, point, i) =>
            Math.abs(point.cx.baseVal.value - x) < Math.abs(points[best].cx.baseVal.value - x) ? i : best, 0);
        select(nearest, true);
    }

    marker.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.button !== 0) return;
        dragging = event.pointerId;
        marker.setPointerCapture(dragging);
        marker.style.cursor = 'grabbing';
        event.preventDefault();
    });
    region.addEventListener('pointermove', event => {
        if (dragging === event.pointerId ||
            (dragging === null && event.pointerType === 'mouse' && event.buttons === 0)) {
            move(event);
        }
    });
    marker.addEventListener('lostpointercapture', () => {
        dragging = null;
        marker.style.cursor = 'grab';
    });
    region.addEventListener('keydown', event => {
        const next = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: points.length - 1 }[event.key];
        if (typeof next !== 'number') return;
        event.preventDefault();
        select(next);
        const bounds = region.getBoundingClientRect();
        const dot = marker.getBoundingClientRect();
        if (dot.left < bounds.left || dot.right > bounds.right) {
            region.scrollLeft += (dot.left + dot.right - bounds.left - bounds.right) / 2;
        }
    });

    select(0);
    selection.hidden = false;
}
