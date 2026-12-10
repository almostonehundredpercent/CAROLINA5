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
 const collapse=$('[data-cs-collapse]'),root=document.documentElement;
 const syncSidebar=()=>{
  const collapsed=root.dataset.csCollapsed==='true',label=collapsed?'Expand sidebar':'Collapse sidebar';
  collapse.setAttribute('aria-expanded',String(!collapsed));collapse.setAttribute('aria-label',label);collapse.title=label;
 };
 syncSidebar();
 collapse.onclick=()=>{
  root.dataset.csCollapsed=String(root.dataset.csCollapsed!=='true');
  try{localStorage.setItem('carolina-sidebar-collapsed',root.dataset.csCollapsed);}catch{}
  syncSidebar();
 };
 const mobile=matchMedia('(max-width: 1023px)');
 const drawerKey='carolina-sidebar-drawer';
 const openDrawer=()=>{
  drawer.append(sidebar);drawer.showModal();drawerButton.setAttribute('aria-expanded','true');
  try{localStorage.setItem(drawerKey,'open');}catch{}
 };
 mobile.addEventListener('change',()=>{if(!mobile.matches&&drawer.open)drawer.close();});
 drawerButton.onclick=openDrawer;
 $('[data-staff-drawer-close]',drawer).onclick=()=>drawer.close();
 drawer.onclose=()=>{
  document.querySelector('.cs-shell').prepend(sidebar);drawerButton.setAttribute('aria-expanded','false');
  try{localStorage.removeItem(drawerKey);}catch{}
  if(mobile.matches)drawerButton.focus();
 };
 try{if(mobile.matches&&localStorage.getItem(drawerKey)==='open')openDrawer();}catch{}
 sidebar.querySelector('.admin-ops-menu summary')?.addEventListener('click',e=>{
  if(!mobile.matches&&root.dataset.csCollapsed==='true'){
   e.preventDefault();collapse.click();e.currentTarget.parentElement.open=true;
  }
 });
 document.addEventListener('click',e=>{
  if(menu&&!e.target.closest('.staff-menu'))closeMenu();
  if(!popup.hidden&&!search.contains(e.target)&&!toggle.contains(e.target))closeSearch();
  if(e.target===drawer)drawer.close();
 });
 document.addEventListener('keydown',e=>{
  if(drawer.open)return;
  if(e.key==='Escape'){if(menu){e.preventDefault();closeMenu();}else if(!popup.hidden){e.preventDefault();closeSearch();input.blur();}return;}
  if(menu&&['Tab','ArrowDown','ArrowUp','Home','End'].includes(e.key)){
   const items=all('[role^=menuitem]',menu),i=items.indexOf(document.activeElement);
   if(items.length){e.preventDefault();items[e.key==='Home'?0:e.key==='End'?items.length-1:(i+(e.shiftKey||e.key==='ArrowUp'?-1:1)+items.length)%items.length].focus();}
   return;
  }
  if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();searchOpener=document.activeElement;openSearch();return;}
  if(e.ctrlKey||e.metaKey||e.altKey||e.target.closest('input,textarea,select,[contenteditable],dialog')||menu)return;
  if(e.key==='/'){e.preventDefault();searchOpener=document.activeElement;openSearch();}
  if(e.key.toLowerCase()==='n')$('[data-staff-walk-in]')?.click();
 });
 const refresh=$('[data-staff-refresh]');
 if(refresh)refresh.onclick=async()=>{
  const caption=$('[data-staff-updated]');refresh.disabled=true;caption.textContent='Refreshing…';
  try{
   const response=await fetch(location.href,{cache:'no-store'});
   if(!response.ok)throw new Error();
   const incoming=new DOMParser().parseFromString(await response.text(),'text/html');
   if(!$('[data-staff-live-status]',incoming))throw new Error();
   $('[data-staff-live-status]').textContent=$('[data-staff-live-status]',incoming).textContent;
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
