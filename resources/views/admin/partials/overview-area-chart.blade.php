<article class="panel overview-area-chart">
    <header class="overview-chart-header">
        <div class="overview-chart-heading"><span class="overview-chart-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M4 12h4v8H4zm6-8h4v16h-4zm6 4h4v12h-4z"/></svg></span><div><h2>Booking activity</h2><p id="overview-chart-period"></p></div></div>
        <div class="overview-chart-controls"><div class="overview-chart-tabs" role="group" aria-label="Chart metric"><button type="button" data-overview-metric="0" aria-pressed="false">Net payments</button><button type="button" data-overview-metric="1" aria-pressed="true">Bookings</button></div><details class="overview-range-menu"><summary><span id="overview-range-label">This month</span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></summary><div class="overview-range-options" role="group" aria-label="Chart period"><button type="button" data-chart-range="month" aria-pressed="true">This month<span aria-hidden="true">✓</span></button><button type="button" data-chart-range="week" aria-pressed="false">Last 7 days<span aria-hidden="true">✓</span></button></div></details><input type="hidden" id="overview-chart-range" value="month"></div>
    </header>
    <div class="overview-chart-plot"><div id="overview-chart-svg"></div></div>
    <p id="overview-chart-empty" hidden>Chart data is temporarily unavailable.</p>
</article>
<link rel="stylesheet" href="{{ asset('css/overview-area-chart.css') }}?v={{ filemtime(public_path('css/overview-area-chart.css')) }}">
<script type="module">
await import({{ \Illuminate\Support\Js::from(\Illuminate\Support\Facades\Vite::asset('resources/js/admin/carolina-area-chart.js')) }});

(() => {
 const trends = {{ Illuminate\Support\Js::from($metricTrends ?? []) }};
 const plot=document.getElementById('overview-chart-svg'), range=document.getElementById('overview-chart-range');
 let metric=1, chart;
 const root=document.documentElement;
 const syncTheme=()=>{plot.dataset.theme=root.classList.contains('dark-mode')?'dark':'light';};
 const themeObserver=new MutationObserver(syncTheme);
 syncTheme();
 themeObserver.observe(root,{attributes:true,attributeFilter:['class']});
 const removalObserver=new MutationObserver(()=>{
  if(plot.isConnected)return;
  chart?.destroy();
  chart=undefined;
  themeObserver.disconnect();
  removalObserver.disconnect();
 });
 removalObserver.observe(document.body,{childList:true,subtree:true});
 window.addEventListener('pagehide',()=>{chart?.destroy();chart=undefined;});
 window.addEventListener('pageshow',event=>{if(event.persisted)render();});
 function render(){
  const data=trends[metric];
  if(!data?.values){document.getElementById('overview-chart-empty').hidden=false;return;}
  const all=data.values, offset=range.value==='week'?Math.max(0,all.length-7):0, values=all.slice(offset);
  const month=new Date().toLocaleString('en-US',{month:'short',timeZone:'Asia/Manila'});
  document.getElementById('overview-chart-period').textContent=`${metric===0?'Net payments after refunds and stock purchases':'Reservations created'} · ${month} ${offset+1}–${all.length}`;
  const options={height:164,heightSmall:164,labels:values.map((_,i)=>`${month} ${offset+i+1}`),values:values.map(value=>value??0),format:metric===0?'peso':'count',ariaLabel:document.getElementById('overview-chart-period').textContent};
  document.getElementById('overview-chart-empty').hidden=true;
  if(chart)chart.update(options);
  else chart=window.CarolinaAreaChart.render(plot,options);
  if(!matchMedia('(prefers-reduced-motion: reduce)').matches
      && root.dataset.perf!=='lite' && root.dataset.motion!=='reduced'){
   const timing={duration:650,easing:'cubic-bezier(.22,1,.36,1)'};
   plot.querySelectorAll('.cac-line,.cac-glow').forEach(path=>path.animate?.([
    {clipPath:'inset(0 100% 0 0)'},{clipPath:'inset(0 0 0 0)'}
   ],timing));
   plot.querySelectorAll('svg > path[clip-path],.cac-dot,.cac-endgrp').forEach(mark=>mark.animate?.([
    {opacity:0},{opacity:1}
   ],{...timing,duration:500,delay:100,fill:'backwards'}));
  }
 }
 document.querySelectorAll('[data-overview-metric]').forEach(button=>button.addEventListener('click',()=>{metric=Number(button.dataset.overviewMetric);document.querySelectorAll('[data-overview-metric]').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));render();}));
 const menu=document.querySelector('.overview-range-menu');
 document.querySelectorAll('[data-chart-range]').forEach(button=>button.addEventListener('click',()=>{range.value=button.dataset.chartRange;document.getElementById('overview-range-label').textContent=button.dataset.chartRange==='month'?'This month':'Last 7 days';document.querySelectorAll('[data-chart-range]').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));menu.open=false;menu.querySelector('summary').focus();render();}));
 document.addEventListener('click',event=>{if(!menu.contains(event.target))menu.open=false;});menu.addEventListener('keydown',event=>{if(event.key==='Escape'){menu.open=false;menu.querySelector('summary').focus();}});render();
})();
</script>
