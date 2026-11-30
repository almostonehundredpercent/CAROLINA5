<article class="panel overview-area-chart">
    <header class="overview-chart-header">
        <div class="overview-chart-heading"><span class="overview-chart-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M4 12h4v8H4zm6-8h4v16h-4zm6 4h4v12h-4z"/></svg></span><div><h2>Booking activity</h2><p id="overview-chart-period"></p></div></div>
        <div class="overview-chart-controls"><div class="overview-chart-tabs" role="group" aria-label="Chart metric"><button type="button" data-overview-metric="0" aria-pressed="false">Net payments</button><button type="button" data-overview-metric="1" aria-pressed="true">Bookings</button></div><details class="overview-range-menu"><summary><span id="overview-range-label">This month</span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></summary><div class="overview-range-options" role="group" aria-label="Chart period"><button type="button" data-chart-range="month" aria-pressed="true">This month<span aria-hidden="true">✓</span></button><button type="button" data-chart-range="week" aria-pressed="false">Last 7 days<span aria-hidden="true">✓</span></button></div></details><input type="hidden" id="overview-chart-range" value="month"></div>
    </header>
    <div class="overview-chart-plot"><svg id="overview-chart-svg" viewBox="0 0 700 230" role="img" aria-label="Daily bookings this month"></svg><output id="overview-chart-tooltip" hidden></output></div>
    <p id="overview-chart-empty" hidden>Chart data is temporarily unavailable.</p>
</article>
<style>
.overview-area-chart{min-width:0;background:var(--white);padding:22px!important}
.overview-chart-header{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:18px}
.overview-chart-heading{display:flex;gap:10px;align-items:flex-start}.overview-chart-icon{display:grid;place-items:center;width:30px;height:30px;flex-shrink:0;background:#ffead5;border-radius:10px;color:#272922}.overview-chart-icon svg{width:20px;height:20px}
.overview-chart-heading h2{font:700 15px 'DM Sans',sans-serif;margin:0;color:var(--ink)}.overview-chart-heading p{font-size:11px;color:var(--muted);margin:4px 0 0}
.overview-chart-controls{display:flex;gap:12px;align-items:center}.overview-chart-tabs{display:flex;background:#f3f3f2;border-radius:22px;padding:3px}.overview-chart-tabs button{font:500 11px 'DM Sans',sans-serif;border:0;background:transparent!important;color:#666!important;border-radius:20px;padding:8px 12px;white-space:nowrap;cursor:pointer}.overview-chart-tabs button[aria-pressed=true]{background:#1c1e1c!important;color:#fff!important}.overview-chart-controls select{width:auto!important;min-height:32px!important;padding:6px 10px!important;border:0!important;border-radius:20px!important;background:#f3f3f2!important;color:#333!important;font-size:11px!important}
.overview-chart-plot{position:relative}.overview-chart-plot>svg{display:block;width:100%;height:auto;overflow:visible}.overview-chart-plot text{font:11px 'DM Sans',sans-serif;fill:var(--muted)}#overview-chart-tooltip{position:absolute;top:0;left:50%;padding:7px 10px;background:#1c1e1c;color:#fff;border-radius:6px;font-size:12px;pointer-events:none;transform:translateX(-50%);white-space:nowrap}.overview-chart-controls button:focus-visible{outline:2px solid #ec9f22;outline-offset:2px}
.overview-range-menu{position:relative;flex-shrink:0}.overview-range-menu summary{display:flex;align-items:center;gap:10px;list-style:none;cursor:pointer;background:var(--paper);color:var(--ink);padding:8px 12px;border-radius:18px;font-size:12px;line-height:18px}.overview-range-menu summary::-webkit-details-marker{display:none}.overview-range-menu summary svg{width:14px;height:14px;transition:transform .15s}.overview-range-menu[open] summary svg{transform:rotate(180deg)}.overview-range-menu summary:focus-visible{outline:2px solid #ec9f22;outline-offset:3px}.overview-range-options{position:absolute;right:0;top:calc(100% + 7px);z-index:20;min-width:154px;padding:5px;background:var(--white);border:1px solid var(--line);border-radius:12px;box-shadow:0 8px 22px #00000018}.overview-range-options button{display:flex;justify-content:space-between;align-items:center;gap:18px;width:100%;border:0;border-radius:7px;padding:10px 11px;background:transparent!important;color:var(--ink)!important;font:500 12px 'DM Sans',sans-serif;text-align:left;cursor:pointer}.overview-range-options button span{visibility:hidden}.overview-range-options button[aria-pressed=true]{background:#fff0da!important;color:#85490c!important}.overview-range-options button[aria-pressed=true] span{visibility:visible}.overview-range-options button:hover{background:var(--paper)!important}html.dark-mode .overview-range-options button[aria-pressed=true]{background:#49351f!important;color:#ffd18c!important}
html.dark-mode .overview-chart-tabs,html.dark-mode .overview-chart-controls select{background:#343632!important;color:#eee!important}html.dark-mode .overview-chart-tabs button{color:#ddd!important}
@media(max-width:700px){.overview-chart-header{flex-direction:column}.overview-chart-controls{width:100%;justify-content:space-between}}
</style>
<script>
(() => {
 const trends = {{ Illuminate\Support\Js::from($metricTrends ?? []) }};
 const svg=document.getElementById('overview-chart-svg'), tooltip=document.getElementById('overview-chart-tooltip'), range=document.getElementById('overview-chart-range');
 let metric=1;
 function render(){
  const data=trends[metric];
  if(!data?.values){document.getElementById('overview-chart-empty').hidden=false;return;}
  const all=data.values, offset=range.value==='week'?Math.max(0,all.length-7):0, values=all.slice(offset);
  const minimum=Math.min(0,...values), maximum=Math.max(1,...values), span=maximum-minimum;
  const x=i=>52+i*630/Math.max(1,values.length-1), y=v=>190-(v-minimum)/span*168;
  const format=v=>metric===0?'₱'+Number(v).toLocaleString('en-PH',{maximumFractionDigits:2}):Number(v).toLocaleString('en-PH');
  const month=new Date().toLocaleString('en-US',{month:'short',timeZone:'Asia/Manila'});
  document.getElementById('overview-chart-period').textContent=`${metric===0?'Net payments after refunds and stock purchases':'Reservations created'} · ${month} ${offset+1}–${all.length}`;
  svg.setAttribute('aria-label',document.getElementById('overview-chart-period').textContent);
  let markup='<defs><linearGradient id="overview-area-fill" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#f7b54c" stop-opacity=".38"/><stop offset="1" stop-color="#f7b54c" stop-opacity=".03"/></linearGradient></defs>';
  for(let i=0;i<5;i++){const value=minimum+span*i/4;markup+=`<line x1="52" x2="682" y1="${y(value)}" y2="${y(value)}" stroke="currentColor" opacity=".06"/><text x="42" y="${y(value)+4}" text-anchor="end">${format(metric===1?Math.ceil(value):value)}</text>`;}
  const points=values.map((v,i)=>`${x(i)},${y(v)}`).join(' ');
  markup+=`<polygon points="52,190 ${points} ${x(values.length-1)},190" fill="url(#overview-area-fill)"/><polyline points="${points}" fill="none" stroke="#f0a126" stroke-width="2.3" stroke-linejoin="round" stroke-linecap="round"/>`;
  const step=Math.max(1,Math.ceil(values.length/6));
  values.forEach((v,i)=>{if(i%step===0||i===values.length-1)markup+=`<text x="${x(i)}" y="214" text-anchor="middle">${month} ${offset+i+1}</text>`;markup+=`<circle data-day="${i}" cx="${x(i)}" cy="${y(v)}" r="5" fill="#f0a126" stroke="var(--white)" stroke-width="2" tabindex="0" role="img" aria-label="${month} ${offset+i+1}: ${format(v)}"><title>${month} ${offset+i+1}: ${format(v)}</title></circle>`;});
  svg.innerHTML=markup;
  svg.querySelectorAll('[data-day]').forEach(point=>{const show=()=>{tooltip.textContent=`${month} ${offset+Number(point.dataset.day)+1} · ${format(values[point.dataset.day])}`;tooltip.hidden=false;};point.addEventListener('mouseenter',show);point.addEventListener('focus',show);point.addEventListener('mouseleave',()=>tooltip.hidden=true);point.addEventListener('blur',()=>tooltip.hidden=true);});
 }
 document.querySelectorAll('[data-overview-metric]').forEach(button=>button.addEventListener('click',()=>{metric=Number(button.dataset.overviewMetric);document.querySelectorAll('[data-overview-metric]').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));render();}));
 const menu=document.querySelector('.overview-range-menu');
 document.querySelectorAll('[data-chart-range]').forEach(button=>button.addEventListener('click',()=>{range.value=button.dataset.chartRange;document.getElementById('overview-range-label').textContent=button.dataset.chartRange==='month'?'This month':'Last 7 days';document.querySelectorAll('[data-chart-range]').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));menu.open=false;menu.querySelector('summary').focus();render();}));
 document.addEventListener('click',event=>{if(!menu.contains(event.target))menu.open=false;});menu.addEventListener('keydown',event=>{if(event.key==='Escape'){menu.open=false;menu.querySelector('summary').focus();}});render();
})();
</script>
