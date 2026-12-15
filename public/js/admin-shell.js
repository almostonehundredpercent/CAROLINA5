(() => {
 const h=document.querySelector('[data-staff-header]');
 if(!h)return;
 const $=(s,p=h)=>p.querySelector(s), all=(s,p=h)=>[...p.querySelectorAll(s)];
 const search=$('.staff-search'), input=$('input',search), results=$('#staff-search-results'), popup=$('.staff-search-results');
 const toggle=$('[data-staff-search-toggle]'), status=$('[data-search-status]'), drawer=document.getElementById('staff-sidebar-drawer');
 const sidebar=document.querySelector('.cs-shell > .admin-sidebar'), drawerButton=$('[data-staff-drawer]');
 const key='carolina-admin-search-'+h.dataset.user;
 const json=async(url,options={})=>{
  const response=await fetch(url,{...options,headers:{Accept:'application/json'}});
  if(!response.ok)throw new Error(response.status);
  return response.json();
 };
 let menu, trigger, searchOpener, timer, request, selected=-1;
 const recent=()=>{try{return JSON.parse(sessionStorage.getItem(key)||'[]');}catch{return [];}};
 const closeMenu=()=>{
  if(!menu)return;
  menu.hidden=true;trigger.setAttribute('aria-expanded','false');trigger.focus();
  menu=trigger=null;
 };
 const closeSearch=()=>{
  request?.abort();clearTimeout(timer);popup.hidden=true;search.classList.remove('is-open');
  input.setAttribute('aria-expanded','false');input.removeAttribute('aria-activedescendant');
  toggle.setAttribute('aria-expanded','false');
  searchOpener?.focus();searchOpener=null;
 };
 const render=(groups,message='')=>{
  results.replaceChildren();selected=-1;input.removeAttribute('aria-activedescendant');
  status.textContent=message;popup.hidden=false;input.setAttribute('aria-expanded','true');
  for(const [type,items] of Object.entries(groups)){
   if(!items.length)continue;
   const group=document.createElement('div'),heading=document.createElement('strong');
   group.setAttribute('role','group');group.setAttribute('aria-label',type);heading.textContent=type;group.append(heading);
   for(const item of items){
    const option=document.createElement('a');
    option.id='staff-result-'+(results.querySelectorAll('a').length+group.querySelectorAll('a').length);
    option.setAttribute('role','option');option.setAttribute('aria-selected','false');option.tabIndex=-1;
    option.href=item.url;option.textContent=item.label;
    option.onclick=event=>{
     if(type==='Recent searches'){event.preventDefault();input.value=item.label;lookup();return;}
     const q=input.value.trim();
     try{sessionStorage.setItem(key,JSON.stringify([q,...recent().filter(x=>x!==q)].slice(0,5)));}catch{}
    };
    group.append(option);
   }
   results.append(group);
  }
 };
 function lookup(){
  clearTimeout(timer);request?.abort();const q=input.value.trim();
  if(!q){const items=recent().map(label=>({label,url:'#staff-search'}));render({'Recent searches':items},items.length?'':'Enter a name, reference, or room.');return;}
  if(q.length<2){render({},'Enter at least two characters.');return;}
  render({},'Searching…');
  timer=setTimeout(async()=>{
   const current=new AbortController();request=current;
   try{const groups=await json(h.dataset.searchUrl+'?q='+encodeURIComponent(q),{signal:current.signal});
    if(!current.signal.aborted)render(groups,Object.values(groups).some(x=>x.length)?'':'No results');
   }catch{if(!current.signal.aborted)render({},'Search unavailable. Try again.');}
  },250);
 }
 const openSearch=()=>{closeMenu();if(matchMedia('(max-width:1023px)').matches){search.classList.add('is-open');toggle.setAttribute('aria-expanded','true');} input.focus();lookup();};
 input.addEventListener('focus',()=>{if(popup.hidden)lookup();});
 input.addEventListener('input',lookup);
 toggle.onclick=()=>{searchOpener=toggle;openSearch();};
 $('[data-staff-search-close]').onclick=closeSearch;
 input.onkeydown=e=>{
  const options=all('[role=option]',results);if(!options.length)return;
  if(e.key==='Enter'&&selected>=0){e.preventDefault();options[selected].click();}
  if(!['ArrowDown','ArrowUp'].includes(e.key))return;
  e.preventDefault();selected=e.key==='ArrowDown'?(selected+1)%options.length:(selected<=0?options.length-1:selected-1);
  options.forEach((o,i)=>o.setAttribute('aria-selected',String(i===selected)));
  input.setAttribute('aria-activedescendant',options[selected].id);options[selected].scrollIntoView({block:'nearest'});
 };
 const clock=(options)=>new Intl.DateTimeFormat('en-PH',{timeZone:'Asia/Manila',...options}).format(new Date());
 const time=()=>clock({hour:'numeric',minute:'2-digit'});
 const tick=()=>{$('[data-staff-clock]').textContent=clock({weekday:'short',month:'short',day:'numeric'})+' · '+time();};
 tick();setInterval(tick,30000);
 const badge=$('[data-staff-unread]');
 async function notifications(){
  const target=$('[data-staff-notification-items]'),message=$('[data-notification-status]');
  message.textContent='Loading notifications…';
  try{
   const data=await json(h.dataset.notificationsUrl);
   badge.hidden=!data.unread;badge.textContent=data.unread>9?'9+':data.unread;
   const sidebar=document.querySelector('[data-admin-notification-count]');
   if(sidebar){
    sidebar.hidden=!data.unread;
    sidebar.textContent=data.unread>=100?'99+':String(data.unread);
    sidebar.setAttribute('aria-label',data.unread>=100?'100 or more unread':data.unread+' unread');
   }
   target.replaceChildren();
   for(const item of data.items){
    const a=document.createElement('a'),label=document.createElement('span'),stamp=document.createElement('small');
    a.href=item.url;a.setAttribute('role','menuitem');a.className=item.unread?'staff-notification-unread':'';
    label.textContent=item.label;stamp.textContent=item.time;
    a.append($('.staff-bell svg').cloneNode(true),label,stamp);target.append(a);
   }
   message.textContent=data.items.length?'':'No notifications yet.';
  }catch{message.textContent='Notifications unavailable.';}
 }
 notifications();
 all('[data-staff-menu]').forEach(button=>button.onclick=()=>{
  const panel=document.getElementById(button.getAttribute('aria-controls')),wasOpen=menu===panel;
  closeMenu();if(wasOpen)return;closeSearch();
  menu=panel;trigger=button;menu.hidden=false;button.setAttribute('aria-expanded','true');
  $('[role^=menuitem]',menu)?.focus();if(panel.id==='staff-notification-menu')notifications();
 });
 $('[data-staff-read-all]').onsubmit=async e=>{
  e.preventDefault();try{await json(e.target.action,{method:'POST',body:new FormData(e.target)});await notifications();}catch{$('[data-notification-status]').textContent='Could not mark notifications as read.';}
 };
 $('[data-header-theme]').onclick=()=>document.querySelector('.cs-sidebar [data-admin-theme-toggle]')?.click();
 const syncTheme=()=>{
  const dark=document.documentElement.classList.contains('dark-mode');
  $('[data-header-theme]').setAttribute('aria-checked',String(dark));$('[data-theme-state]').textContent=dark?'On':'Off';
 };
 syncTheme();window.addEventListener('carolina:themechange',syncTheme);
 const collapse = $('[data-cs-collapse]');
 const root = document.documentElement;
 const shell = sidebar.closest('.cs-shell');
 const mobile = matchMedia('(max-width: 1023px)');
 const compact = matchMedia('(max-width: 1279px)');
 const tooltip = shell.querySelector('[data-cs-tooltip]');
 const operations = sidebar.querySelector('.admin-ops-menu');
 const summary = operations?.querySelector('summary');
 const submenu = operations?.querySelector('.admin-ops-submenu');
 let preference;
 try { preference = localStorage.getItem('carolina-sidebar-collapsed'); } catch {}
 let tooltipAnchor;
 const hideTooltip = () => { tooltip.hidden = true; tooltipAnchor = null; };
 const collapsed = () => shell.classList.contains('is-collapsed');
 const setSidebar = () => {
  const value = !mobile.matches && (preference === 'true' || (preference !== 'false' && compact.matches));
  root.classList.toggle('cs-rail-collapsed', value);
  shell.classList.toggle('is-collapsed', value);
  const label = value ? 'Expand sidebar' : 'Collapse sidebar';
  collapse.setAttribute('aria-expanded', String(!value));
  collapse.setAttribute('aria-label', label);
  collapse.title = label;
  hideTooltip();
  if (submenu) {
   if (submenu.matches(':popover-open')) submenu.hidePopover();
   if (value) {
    submenu.setAttribute('popover', 'auto');
    summary.setAttribute('aria-expanded', 'false');
   } else {
    submenu.removeAttribute('popover');
    summary.removeAttribute('aria-expanded');
   }
  }
  if (!mobile.matches && drawer.open) drawer.close();
 };
 setSidebar();
 requestAnimationFrame(() => shell.classList.add('is-ready'));
 collapse.onclick = () => {
  preference = String(!collapsed());
  try { localStorage.setItem('carolina-sidebar-collapsed', preference); } catch {}
  setSidebar();
 };
 mobile.addEventListener('change', setSidebar);
 compact.addEventListener('change', setSidebar);
 drawerButton.onclick = () => {
  drawer.append(sidebar);
  drawer.showModal();
  drawerButton.setAttribute('aria-expanded', 'true');
 };
 $('[data-staff-drawer-close]', drawer).onclick = () => drawer.close();
 drawer.onclose = () => {
  shell.prepend(sidebar);
  drawerButton.setAttribute('aria-expanded', 'false');
  if (mobile.matches) drawerButton.focus();
 };
 sidebar.addEventListener('click', event => {
  if (drawer.open && event.target.closest('a[href]') && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) drawer.close();
 });
 function showTooltip(event) {
  const anchor = event.target.closest('[data-tooltip]');
  if (!anchor || (!collapsed() && !anchor.closest('.cs-footer')) || drawer.open || submenu?.matches(':popover-open') || anchor === tooltipAnchor) return;
  const rect = anchor.getBoundingClientRect();
  tooltip.textContent = anchor.dataset.tooltip;
  tooltip.style.left = shell.getBoundingClientRect().left + sidebar.offsetWidth + 8 + 'px';
  tooltip.style.top = rect.top + rect.height / 2 + 'px';
  tooltip.hidden = false;
  tooltipAnchor = anchor;
 }
 sidebar.addEventListener('pointerover', showTooltip);
 sidebar.addEventListener('focusin', showTooltip);
 sidebar.addEventListener('pointerout', event => {
  if (tooltipAnchor && !tooltipAnchor.contains(event.relatedTarget) && document.activeElement !== tooltipAnchor) hideTooltip();
 });
 sidebar.addEventListener('focusout', event => {
  if (event.target === tooltipAnchor) hideTooltip();
 });
 sidebar.querySelector('.cs-navigation').addEventListener('scroll', hideTooltip, { passive: true });
 if (submenu) {
  summary.toggleAttribute('data-active', !!submenu.querySelector('[aria-current="page"]'));
  summary.addEventListener('click', event => {
   if (!collapsed()) return;
   event.preventDefault();
   hideTooltip();
   if (submenu.matches(':popover-open')) {
    submenu.hidePopover();
    return;
   }
   operations.open = true;
   const anchor = summary.getBoundingClientRect();
   submenu.showPopover({ source: summary });
   submenu.style.left = sidebar.getBoundingClientRect().right + 8 + 'px';
   submenu.style.top = Math.max(8, Math.min(anchor.top, innerHeight - submenu.offsetHeight - 8)) + 'px';
   summary.setAttribute('aria-expanded', 'true');
   submenu.querySelector('[aria-current="page"], a')?.focus();
  });
  submenu.addEventListener('toggle', () => {
   if (collapsed()) summary.setAttribute('aria-expanded', String(submenu.matches(':popover-open')));
  });
 }
 document.addEventListener('click',e=>{
  if(menu&&!e.target.closest('.staff-menu'))closeMenu();
  if(!popup.hidden&&!search.contains(e.target)&&!toggle.contains(e.target))closeSearch();
  if(e.target===drawer)drawer.close();
 });
 document.addEventListener('keydown',e=>{
  if(drawer.open)return;
  if(e.key==='Escape'&&submenu?.matches(':popover-open')){e.preventDefault();submenu.hidePopover();summary.focus();hideTooltip();return;}
  if(e.key==='Escape'){hideTooltip();if(menu){e.preventDefault();closeMenu();}else if(!popup.hidden){e.preventDefault();closeSearch();input.blur();}return;}
  if(menu&&['Tab','ArrowDown','ArrowUp','Home','End'].includes(e.key)){
   const items=all('[role^=menuitem]',menu),i=items.indexOf(document.activeElement);
   if(items.length){e.preventDefault();items[e.key==='Home'?0:e.key==='End'?items.length-1:(i+(e.shiftKey||e.key==='ArrowUp'?-1:1)+items.length)%items.length].focus();}
   return;
  }
  if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();searchOpener=document.activeElement;openSearch();return;}
  if(e.ctrlKey||e.metaKey||e.altKey||e.target.closest('input,textarea,select,[contenteditable],dialog')||menu)return;
  if(e.key==='/'){e.preventDefault();searchOpener=document.activeElement;openSearch();}
  if(e.key.toLowerCase()==='n')$('[data-staff-walk-in]',document)?.click();
 });
 const refresh=$('[data-staff-refresh]',document);
 if(refresh)refresh.onclick=async()=>{
  const caption=$('[data-staff-updated]',document);refresh.disabled=true;caption.textContent='Refreshing…';
  try{
   const response=await fetch(location.href,{cache:'no-store'});
   if(!response.ok)throw new Error();
   const incoming=new DOMParser().parseFromString(await response.text(),'text/html');
   if(!$('[data-staff-live-status]',incoming))throw new Error();
   for (const selector of [
    '.staff-hero-stats',
    '[data-staff-live-status]',
    '#frontdesk-rooms-dialog .dashboard-detail-body',
    '[data-room-total]',
   ]) {
    const current = $(selector, document), updated = $(selector, incoming);
    if (current && updated) current.replaceChildren(...updated.childNodes);
   }
   const roomTiles = [...document.querySelectorAll('[data-room-statuses]')];
   for (const updated of incoming.querySelectorAll('[data-room-statuses]')) {
    const current = roomTiles.find(tile => tile.dataset.roomStatuses === updated.dataset.roomStatuses);
    const count = updated.querySelector('strong');
    if (current && count) {
     current.dataset.tone = updated.dataset.tone;
     const currentCount = current.querySelector('strong');
     if (currentCount) currentCount.textContent = count.textContent;
    }
   }
   for(const id of ['shift-arrivals','shift-in-house','shift-departures','shift-operations']){
    const panel=document.getElementById(id),next=incoming.getElementById(id);
    if(panel&&next)panel.replaceChildren(...next.childNodes);
    const count=$('a[href="#'+id+'"] b',document),updated=$('a[href="#'+id+'"] b',incoming);
    if(count&&updated){count.textContent=updated.textContent;count.className=updated.className;}
   }
   document.dispatchEvent(new Event('carolina:shift-refreshed'));
   caption.textContent='Updated '+time();
  }catch{caption.textContent='Refresh failed. Retry.';}finally{refresh.disabled=false;}
 };
})();
(() => {
    let state;
    const items = (popup) => [...popup.querySelectorAll('[role="menuitem"]')];
    const snapshot = (form) => JSON.stringify([...new FormData(form)]);
    function close(force = false) {
        if (!state || state.pending) return;
        const { popup, trigger, form, initial } = state;
        if (!force && form && snapshot(form) !== initial) {
            const prompt = popup.querySelector('[data-popup-discard]');
            if (prompt) {
                prompt.hidden = false;
                prompt.querySelector('button').focus();
                return;
            }
        }
        state = null;
        if (popup instanceof HTMLDialogElement) popup.close();
        else {
            popup.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        }
        trigger.focus();
    }
    function place(popup, trigger) {
        const anchor = trigger.getBoundingClientRect();
        const left = Math.max(8, Math.min(anchor.right - popup.offsetWidth, innerWidth - popup.offsetWidth - 8));
        const below = anchor.bottom + 4;
        popup.style.left = left + 'px';
        popup.style.top = Math.max(8, below + popup.offsetHeight <= innerHeight - 8 ? below : anchor.top - popup.offsetHeight - 4) + 'px';
    }
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-popup]');
        if (trigger) {
            const popup = document.getElementById(trigger.dataset.popup);
            if (!popup || state?.pending) return;
            const returnTo = state?.popup.contains(trigger) ? state.trigger : trigger;
            if (state?.trigger === trigger) return close();
            close();
            if (state) return;
            const form = popup.querySelector('[data-popup-form]');
            popup.dispatchEvent(new CustomEvent('admin:popup-open', { detail: { trigger }, bubbles: true }));
            state = { popup, trigger: returnTo, form, initial: form && snapshot(form), pending: false };
            if (popup instanceof HTMLDialogElement) popup.showModal();
            else {
                popup.hidden = false;
                place(popup, trigger);
                trigger.setAttribute('aria-expanded', 'true');
            }
            const first = popup.querySelector('input:not([type="hidden"]), select:not(:disabled), textarea')
                ?? popup.querySelector('[role="menuitem"], [type="submit"]')
                ?? popup.querySelector('[data-popup-close]');
            first?.focus();
            return;
        }
        if (!state) return;
        if (event.target.closest('[data-popup-keep]')) {
            event.target.closest('[data-popup-discard]').hidden = true;
            state.form?.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
        } else if (event.target.closest('[data-popup-drop], [data-copy]')) close(true);
        else if (event.target.closest('[data-popup-close]') || event.target === state.popup || !state.popup.contains(event.target)) close();
    });
    document.addEventListener('cancel', (event) => {
        if (event.target !== state?.popup) return;
        event.preventDefault();
        close();
    }, true);
    document.addEventListener('keydown', (event) => {
        if (!state || state.popup instanceof HTMLDialogElement) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }
        const menu = items(state.popup);
        if (!menu.length) return;
        const index = menu.indexOf(document.activeElement);
        const next = { ArrowDown: (index + 1) % menu.length, ArrowUp: (index + menu.length - 1) % menu.length, Home: 0, End: menu.length - 1 }[event.key];
        if (next !== undefined) {
            event.preventDefault();
            menu[next].focus();
        }
    });
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.matches('[data-popup-form]') || state?.form !== form) return;
        event.preventDefault();
        if (state.pending) return;
        const data = new FormData(form);
        const submit = form.querySelector('[type="submit"]');
        const label = submit.textContent;
        const controls = [...state.popup.querySelectorAll('button:not(:disabled)')];
        const error = form.querySelector('[data-form-error]');
        const fields = [...form.querySelectorAll('[data-field-error]')];
        state.pending = true;
        fields.forEach((field) => { field.textContent = ''; });
        if (error) error.textContent = '';
        controls.forEach((control) => { control.disabled = true; });
        submit.textContent = 'Saving…';
        try {
            const response = await fetch(form.getAttribute('action') || location.href, { method: form.method, body: data, headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (!response.ok) throw result;
            const popup = state.popup;
            state.pending = false;
            close(true);
            form.dispatchEvent(new CustomEvent('admin:popup-saved', { detail: { result, popup }, bubbles: true }));
        } catch (failure) {
            fields.forEach((field) => { field.textContent = failure.errors?.[field.dataset.fieldError]?.[0] ?? ''; });
            const message = failure.message || 'Could not save changes. Try again.';
            if (error) error.textContent = message;
            form.dispatchEvent(new CustomEvent('admin:popup-error', { detail: { message }, bubbles: true }));
        } finally {
            if (state?.form === form) state.pending = false;
            controls.forEach((control) => { control.disabled = false; });
            submit.textContent = label;
        }
    });
    window.addEventListener('resize', () => {
        if (state && !(state.popup instanceof HTMLDialogElement)) place(state.popup, state.trigger);
    });
})();

(() => {
    const header = document.querySelector('.admin-page .staff-page-header');
    const subtitle = header?.querySelector('[data-page-subtitle], .admin-subtitle, .ov-header > div > p');
    const title = header?.querySelector('h1');
    if (!subtitle || !title || header.querySelector('[data-popup]')) return;
    const text = subtitle.textContent.trim();
    if (text.length <= 100) return;
    const wrap = title.closest('.staff-page-title') ?? document.createElement('div');
    if (!wrap.contains(title)) {
        wrap.className = 'staff-page-title';
        title.before(wrap);
        wrap.append(title);
    }
    const info = document.createElement('button');
    info.type = 'button';
    info.className = 'staff-title-info';
    info.dataset.popup = 'staff-page-description';
    info.setAttribute('aria-expanded', 'false');
    info.setAttribute('aria-controls', 'staff-page-description');
    info.setAttribute('aria-label', 'About this page');
    info.textContent = 'ⓘ';
    const popup = document.createElement('p');
    popup.id = 'staff-page-description';
    popup.className = 'admin-popover';
    popup.hidden = true;
    popup.textContent = text;
    subtitle.textContent = text.slice(0, 96).replace(/\s+\S*$/, '') + '…';
    wrap.append(info);
    header.append(popup);
})();
