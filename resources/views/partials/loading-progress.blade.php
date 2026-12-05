<style>
    #page-loader[hidden]{display:none!important}
    #page-loader.is-visible{display:grid;position:fixed;inset:0;z-index:9999;place-items:center;background:rgba(247,239,230,.55);color:#2b1a12}
    .dark-mode #page-loader.is-visible{background:rgba(20,10,8,.55);color:#fbf5ee}
</style>
<div class="page-loader" id="page-loader" role="dialog" aria-modal="true" aria-labelledby="page-loader-title" tabindex="-1" hidden>
    <div class="page-loader-card">
        <div class="loader-mark" role="progressbar" aria-label="Loading progress" aria-valuemin="0" aria-valuemax="100" aria-valuetext="Contacting Carolina…">
            <svg viewBox="0 0 112 112" aria-hidden="true">
                <defs><linearGradient id="carolina-progress-gold" x2="1" y2="1"><stop stop-color="#f0a020"/><stop offset="100%" stop-color="#d48400"/></linearGradient></defs>
                <circle class="loader-ring-outer" cx="56" cy="56" r="53"/>
                <circle class="loader-ring-track" cx="56" cy="56" r="44"/>
                <circle class="loader-ring-arc" cx="56" cy="56" r="44" pathLength="100"/>
                <g class="loader-quarters"><circle cx="105" cy="56" r="2.5"/><circle cx="56" cy="105" r="2.5"/><circle cx="7" cy="56" r="2.5"/><circle cx="56" cy="7" r="2.5"/></g>
            </svg>
            <img src="{{ asset('images/carolina-logo-256.webp') }}" width="56" height="56" alt="">
        </div>
        <div class="loader-percent" aria-hidden="true" hidden></div>
        <b id="page-loader-title">Opening your next step</b>
        <p id="page-loader-message">Getting everything ready…</p>
        <p class="loader-stage" aria-live="polite" aria-atomic="true">Contacting Carolina…</p>
        <div class="loader-steps" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
        <div class="loader-linear" aria-hidden="true"><i></i></div>
        <div class="loader-actions" hidden><button type="button" class="loader-retry" hidden>Try again</button><button type="button" class="loader-cancel">Cancel</button></div>
    </div>
</div>
<div class="network-loader" id="network-loader" role="status" aria-live="polite">
    <span class="network-loader-label">Updating availability…</span>
    <div class="network-loader-track" role="progressbar" aria-label="Request progress" aria-valuemin="0" aria-valuemax="100"><i></i></div>
    <span class="network-loader-stage"></span><span class="network-loader-percent" aria-hidden="true" hidden></span>
</div>
<script>
    (()=>{try{const n=JSON.parse(sessionStorage.getItem('carolina:nav'));if(!n||performance.timeOrigin<n.startedAt||Date.now()-n.startedAt>45000)return;
        window.carolinaArrival=n;const el=document.getElementById('page-loader');
        window.carolinaArrivalTimer=setTimeout(()=>{if(document.readyState!=='complete'){el.hidden=false;el.classList.add('is-visible');el.dataset.shownAt=performance.now();}},250);
        setTimeout(()=>{if(!window.carolinaArrival)return;clearTimeout(window.carolinaArrivalTimer);el.hidden=true;el.classList.remove('is-visible');},12000);
    }catch{}})();
</script>
