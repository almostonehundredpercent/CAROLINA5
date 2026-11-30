(() => {
    const table = document.querySelector('.bookings-panel .admin-table-wrap');
    if (table) {
        const controls = document.createElement('div');
        controls.className = 'overview-table-controls';
        controls.innerHTML = '<input type="search" aria-label="Search recent bookings" placeholder="Search recent bookings"><select aria-label="Filter recent bookings"><option value="">All statuses</option><option value="confirmed">Confirmed</option><option value="pending">Pending</option><option value="cancelled">Cancelled</option></select><span role="status" hidden>No matching bookings.</span>';
        const rows = [...table.querySelectorAll('tbody tr')].filter(row => !row.querySelector('.no-bookings'));
        if (rows.length) {
            table.before(controls);
            const [search, filter, empty] = controls.children;
            const update = () => {
                rows.forEach(row => {
                    const status = row.querySelector('select[name=status]')?.value ?? 'pending';
                    row.hidden = !(row.textContent.toLowerCase().includes(search.value.trim().toLowerCase()) && (!filter.value || filter.value === status));
                });
                empty.hidden = rows.some(row => !row.hidden);
            };
            search.addEventListener('input', update);
            filter.addEventListener('change', update);
        }
    }
    const canvas = document.getElementById('overview-load-chart');
    const note = document.getElementById('overview-load-note');
    if (!canvas) return;
    const load = () => {
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js';
        script.onerror = () => { note.textContent = 'Chart unavailable. Use Booking activity for daily totals.'; note.hidden = false; canvas.parentElement.hidden = true; };
        script.onload = () => {
            const [totals, confirmed] = JSON.parse(canvas.dataset.counts);
            const ctx = canvas.getContext('2d'), tile = document.createElement('canvas');
            tile.width = tile.height = 8;
            const stripe = tile.getContext('2d');
            stripe.fillStyle = '#d4471d';
            stripe.fillRect(0, 0, 8, 8);
            stripe.strokeStyle = '#ff9a72';
            stripe.beginPath();
            stripe.moveTo(0, 8);
            stripe.lineTo(8, 0);
            stripe.stroke();
            const token = key => getComputedStyle(document.body).getPropertyValue(key).trim();
            const chart = new Chart(ctx, {type:'bar',data:{labels:totals.map((_, i) => String(i + 1)),datasets:[
                {label:'Confirmed',data:confirmed,backgroundColor:token('--ov-action'),borderRadius:4},
                {label:'Other statuses',data:totals.map((value,i) => value - (confirmed[i] ?? 0)),backgroundColor:ctx.createPattern(tile,'repeat'),borderRadius:4}
            ]},options:{animation:false,maintainAspectRatio:false,plugins:{legend:{labels:{color:token('--ov-muted')}}},scales:{x:{stacked:true,ticks:{color:token('--ov-muted')}},y:{stacked:true,beginAtZero:true,ticks:{precision:0,color:token('--ov-muted')}}}}});
            new MutationObserver(() => {
                chart.data.datasets[0].backgroundColor = token('--ov-action');
                chart.options.plugins.legend.labels.color = chart.options.scales.x.ticks.color = chart.options.scales.y.ticks.color = token('--ov-muted');
                chart.update();
            }).observe(document.documentElement,{attributes:true,attributeFilter:['class']});
        };
        document.head.append(script);
    };
    if (!('IntersectionObserver' in window)) { load(); return; }
    const observer = new IntersectionObserver(entries => {
        if (entries.some(entry => entry.isIntersecting)) { observer.disconnect(); load(); }
    });
    observer.observe(canvas);
})();
