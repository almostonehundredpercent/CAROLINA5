<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Room operations · Carolina</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <script src="{{ asset('js/cleaning-countdown.js') }}?v={{ filemtime(public_path('js/cleaning-countdown.js')) }}" defer></script>
    <script src="{{ asset('js/room-work-countdown.js') }}?v={{ filemtime(public_path('js/room-work-countdown.js')) }}" defer></script>
    <script src="{{ asset('js/guest-stay-countdown.js') }}?v={{ filemtime(public_path('js/guest-stay-countdown.js')) }}" defer></script>
    <style>
        :root { --room-blue:#c65d00; --room-blue-soft:#fff1df; --room-surface:#fff; --room-subtle:#f5f5f7; --room-stroke:#e5e5ea; --room-text:#1d1d1f; --room-secondary:#6e6e73; --room-tile:#fff8f1; --room-tile-border:#e8d8c7; --room-tile-text:#2a1a10; --room-tile-muted:#9a8d82; --room-tile-selected:#c65d00; --room-tile-shadow:rgba(76,45,22,.10); }
        .room-operations-header { display:flex; align-items:center; justify-content:space-between; gap:24px; padding:8px 0 28px; border:0; }.room-operations-header .admin-kicker { margin:0 0 7px; color:var(--room-secondary); font-size:11px; letter-spacing:.08em; }.room-operations-header h1 { margin:0; color:var(--room-text); font:700 clamp(32px,4vw,42px)/1.05 var(--admin-font); letter-spacing:-.045em; }.room-operations-header .admin-subtitle { margin:9px 0 0; color:var(--room-secondary); font-size:15px; }.room-operations-actions { display:flex; flex:0 0 auto; }.room-create-button { display:inline-flex; min-height:40px; align-items:center; justify-content:center; padding:0 16px; border-radius:980px; background:var(--room-blue); color:#fff; font:600 14px var(--admin-font); text-decoration:none; box-shadow:0 2px 7px rgba(0,113,227,.18); transition:transform .18s ease,background .18s ease; }.room-create-button:hover { background:#0077ed; transform:scale(1.02); }
        .room-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin:0 0 28px; }.room-summary-card { position:relative; min-height:110px; padding:18px 76px 18px 20px; border:0; border-radius:18px; background:var(--room-surface); box-shadow:0 1px 2px rgba(0,0,0,.04),0 8px 24px rgba(0,0,0,.035); }.room-summary-card small { display:block; color:var(--room-secondary); font:600 12px var(--admin-font); text-transform:none; }.room-summary-card strong { display:block; margin-top:10px; color:var(--room-text); font:700 34px/1 var(--admin-font); letter-spacing:-.04em; }.room-summary-card.available strong { color:#3f8f5b; }.room-summary-card.reserved strong { color:#d97706; }.room-summary-card.occupied strong { color:#c94b3c; }.room-summary-card.unavailable strong { color:#b76500; }
        .room-summary-icon { position:absolute; top:20px; right:20px; display:grid; width:30px; height:30px; place-items:center; padding:0; border:0; background:transparent!important; }.room-summary-icon svg { display:block; width:25px; height:25px; fill:none!important; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }.room-summary-icon path,.room-summary-icon circle,.room-summary-icon rect,.room-summary-icon line,.room-summary-icon polyline { fill:none!important; stroke:currentColor; }.room-summary-card.available .room-summary-icon { color:#3f8f5b!important; }.room-summary-card.reserved .room-summary-icon { color:#d97706!important; }.room-summary-card.not-available .room-summary-icon { color:#c72b20!important; }
        .room-operations-note { display:flex; align-items:center; gap:9px; margin:0 0 18px; padding:12px 15px; border:0; border-radius:13px; background:var(--room-blue-soft); color:#23537a; font-size:13px; line-height:1.45; }.room-operations-note b { color:#154a75; }.room-operations-note span:first-child { display:grid; width:19px; height:19px; flex:0 0 auto; place-items:center; border-radius:50%; background:#9fcef9; color:#165d99; font-size:12px; }
        .room-card-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; }.room-card { overflow:hidden; border:0; border-radius:20px; background:var(--room-surface); box-shadow:0 1px 2px rgba(0,0,0,.04),0 10px 28px rgba(0,0,0,.035); }.room-card::before { display:none; }.room-card-main { padding:22px; }.room-card-top { display:flex; justify-content:space-between; gap:16px; }.room-card-title { margin:0; color:var(--room-text); font:700 20px/1.2 var(--admin-font); letter-spacing:-.025em; }.room-card-meta { margin:6px 0 0; color:var(--room-secondary); font-size:13px; }.room-card-rate { display:block; margin-top:7px; color:var(--room-text); font-size:13px; font-weight:650; }.room-status { display:block; width:auto!important; height:auto!important; min-height:0!important; flex:0 0 auto; padding:0!important; border:0!important; border-radius:0!important; background:transparent!important; font:700 15px/1.2 var(--admin-font)!important; letter-spacing:-.015em; text-transform:capitalize; box-shadow:none!important; }.room-status.available { color:#3f8f5b!important; }.room-status.reserved { color:#d97706!important; }.room-status.occupied { color:#c94b3c!important; }.room-status.cleaning,.room-status.maintenance { color:#a65a00!important; }
        .room-card-schedule { display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:22px; }.schedule-item { min-width:0; min-height:90px; padding:14px; border:1px solid var(--room-stroke); border-radius:14px; background:#fff; }.schedule-item.empty { background:var(--room-subtle); border-color:transparent; }.schedule-item small { display:block; margin-bottom:7px; color:var(--room-secondary); font:600 11px var(--admin-font); text-transform:none; }.schedule-item b { display:block; overflow:hidden; color:var(--room-text); text-overflow:ellipsis; white-space:nowrap; font-size:13px; }.schedule-item span { display:block; margin-top:4px; color:var(--room-secondary); font-size:11px; line-height:1.35; }.schedule-item.empty b { color:var(--room-secondary); font-weight:500; white-space:normal; }
        .room-card-actions { display:flex; flex-wrap:wrap; gap:8px; margin-top:18px; }.room-action-link,.room-archive-button { display:inline-flex; min-height:34px; align-items:center; justify-content:center; padding:0 12px; border:1px solid var(--room-stroke); border-radius:980px; background:#fff; color:var(--room-text); font:600 12px var(--admin-font); text-decoration:none; cursor:pointer; }.room-action-link:hover { border-color:#a8a8ad; }.room-archive-button { color:#b42318; }.room-archive-button:hover { border-color:#e8b4ae; background:#fff7f6; }
        .room-empty { grid-column:1 / -1; padding:52px 20px; border-radius:20px; background:#fff; text-align:center; color:var(--room-secondary); }
        @media (max-width:1050px) { .room-summary { grid-template-columns:repeat(2,1fr); }.room-card-grid { grid-template-columns:1fr; } } @media (max-width:700px) { .room-operations-header { display:block; padding-bottom:22px; }.room-operations-actions { margin-top:18px; }.room-create-button { width:100%; }.room-summary { gap:10px; margin-bottom:20px; }.room-summary-card { min-height:92px; padding:15px; border-radius:16px; }.room-summary-card strong { font-size:28px; }.room-operations-note { align-items:flex-start; }.room-card { border-radius:17px; }.room-card-main { padding:18px; }.room-card-title { font-size:18px; }.room-card-schedule { grid-template-columns:1fr; margin-top:18px; }.schedule-item { min-height:76px; }}
        /* Keep room details readable on phones. */
        @media (max-width:700px) {
            .room-operations-header { padding:4px 0 20px; }
            .room-operations-header h1 { font-size:30px; }
            .room-operations-header .admin-subtitle { font-size:14px; line-height:1.45; }
            .room-summary-card { min-height:96px; padding:16px; }
            .room-summary-card small { font-size:12px; }
            .room-summary-card strong { font-size:29px; }
            .room-operations-note { padding:14px; font-size:13px; }
            .room-card-main { padding:18px; }
            .room-card-top { align-items:flex-start; flex-direction:column; gap:7px; }
            .room-status { font-size:15px!important; }
            .room-card-title { font-size:20px; }
            .room-card-meta,.room-card-rate { font-size:14px; }
            .schedule-item { min-height:78px; padding:14px; }
            .schedule-item small { font-size:12px; }
            .schedule-item b { font-size:14px; }
            .schedule-item span { font-size:12px; }
            .room-card-actions { gap:9px; }
            .room-action-link,.room-archive-button { min-height:42px; padding:0 14px; font-size:13px; }
        }
        .room-summary { grid-template-columns:repeat(3,minmax(0,1fr)); }
        .room-summary-card.not-available strong { color:#c72b20; }
        .room-board-shell { display:grid; gap:20px; }
        .room-board-legend { display:flex; flex-wrap:wrap; gap:10px 18px; color:var(--room-secondary); font-size:12px; }
        .room-board-legend span { display:inline-flex; align-items:center; gap:7px; }
        .room-board-legend i { width:12px; height:12px; border-radius:4px; box-shadow:inset 0 0 0 1px rgba(0,0,0,.08); }
        .room-board-legend .available { background:#3f8f5b; }
        .room-board-legend .arriving { background:#d97706; }
        .room-board-legend .not-available { background:#c94b3c; }
        .room-selector-grid { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:12px; }
        .room-slot { --slot-accent:#9a8d82; position:relative; display:grid; min-height:104px; padding:17px 14px 14px; overflow:hidden; border:1px solid var(--room-tile-border); border-radius:16px; background:linear-gradient(145deg,var(--room-tile),#fff); color:var(--room-tile-text); text-align:left; cursor:pointer; box-shadow:0 8px 20px var(--room-tile-shadow); transition:transform .17s ease,box-shadow .17s ease,border-color .17s ease,background .17s ease; }
        .room-slot::before { content:''; position:absolute; inset:0 0 auto; height:5px; background:var(--slot-accent); }
        .room-slot:hover { transform:translateY(-2px); border-color:#d9b896; box-shadow:0 12px 25px rgba(76,45,22,.15); }
        .room-slot:focus-visible { outline:4px solid rgba(198,93,0,.24); outline-offset:3px; }
        .room-slot[aria-pressed="true"] { border-color:var(--room-tile-selected); background:linear-gradient(145deg,#fff0df,#fffaf4); outline:3px solid var(--room-tile-selected); outline-offset:2px; }
        .room-slot.available { --slot-accent:#3f8f5b; }
        .room-slot.arriving { --slot-accent:#d97706; }
        .room-slot.not-available { --slot-accent:#c94b3c; }
        .room-slot.unassigned { border:1px dashed var(--room-tile-border); background:#f7f2ed; color:var(--room-tile-muted); box-shadow:none; cursor:default; }
        .room-slot.unassigned::before { background:#b9aa9d; }
        .room-slot.unassigned:hover { transform:none; box-shadow:none; }
        .room-slot-number { font:800 31px/1 var(--admin-font); letter-spacing:-.045em; }
        .room-slot-name { align-self:end; display:-webkit-box; margin-top:12px; overflow:hidden; font:700 12px/1.25 var(--admin-font); -webkit-box-orient:vertical; -webkit-line-clamp:2; }
        .room-slot-state { position:absolute; top:13px; right:13px; padding:4px 7px; border-radius:999px; font:700 9px/1 var(--admin-font); letter-spacing:.05em; text-transform:uppercase; }
        .room-slot.available .room-slot-state { background:#e4f2e8; color:#2f7047; }
        .room-slot.arriving .room-slot-state { background:#ffead0; color:#9a4e00; }
        .room-slot.not-available .room-slot-state { background:#fbe2de; color:#9f332a; }
        .room-slot.unassigned .room-slot-state { background:#e9e1da; color:#7e7065; }
        .room-detail-stage { min-height:190px; scroll-margin-top:20px; }
        .room-detail-placeholder { display:grid; min-height:190px; place-content:center; gap:6px; padding:28px; border:1px dashed #c8c8cd; border-radius:20px; background:#fafafa; color:var(--room-secondary); text-align:center; }
        .room-detail-placeholder[hidden] { display:none; }
        .room-detail-placeholder strong { color:var(--room-text); font-size:18px; }
        .room-detail-card { max-width:900px; margin:0 auto; border:1px solid var(--room-stroke); }
        .room-detail-card[hidden] { display:none; }
        .room-selection-layout { display:grid; grid-template-columns:minmax(0, 1fr) minmax(0, 1.2fr); gap:14px; align-items:start; }
        .room-selection-layout[hidden] { display:none; }
        .room-selection-layout .room-detail-card { width:100%; max-width:none; margin:0; }
        .room-selection-checklist { min-width:0; }
        .room-selection-checklist h2 { margin:0 0 8px; }
        .room-selection-checklist a.room-inspection-link { display:inline-flex; align-items:center; gap:8px; min-height:44px; padding:8px 13px; border-radius:9px; background:#8e4308; color:#fff; font-size:13px; font-weight:700; text-decoration:none; }
        .room-selection-checklist a.room-inspection-link:hover { background:#713405; color:#fff; }
        .room-selection-checklist a.room-inspection-link:focus-visible { outline:2px solid var(--ink); outline-offset:3px; }
        .room-checkout-priority { padding:12px; border:1px solid var(--line); border-radius:12px; background:color-mix(in srgb,var(--orange) 9%,var(--admin-card)); }
        .room-selection-checklist .room-checkout-priority a.room-inspection-link { box-sizing:border-box; min-inline-size:min(210px,100%); justify-content:center; text-align:center; white-space:normal; }
        .room-checkout-priority h2 { margin:0 0 8px; }
        .room-checkout-priority ul { margin:0; padding:0; list-style:none; display:grid; gap:8px; }
        .room-checkout-priority li { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; }
        .room-selection-layout .room-card-schedule { align-items:start; margin-top:14px; }
        .room-selection-layout .schedule-item { min-height:0; padding:12px; }
        .room-selection-checklist .room-listing-checklist { margin:12px 0 0; padding:12px 0 0; border:0; border-top:1px solid var(--line); border-radius:0; }
        .room-selection-checklist .room-listing-groups fieldset { container-type:inline-size; }
        .room-selection-checklist .room-listing-options { grid-template-columns:repeat(3,minmax(0,1fr)); gap:6px; }
        @container (max-width:300px) {
            .room-selection-checklist .room-listing-options { grid-template-columns:repeat(2,minmax(0,1fr)); }
        }
        @container (max-width:190px) {
            .room-selection-checklist .room-listing-options { grid-template-columns:minmax(0,1fr); }
        }
        .room-selection-checklist .room-listing-options label { min-width:0; padding:6px 8px; overflow-wrap:normal; word-break:normal; }
        .room-selection-checklist .room-listing-checklist button[type=submit] { padding:8px 12px; border:1px solid var(--line); border-radius:8px; background:var(--paper); color:var(--ink); font:inherit; font-weight:700; cursor:pointer; }
        @media(max-width:1000px) { .room-selection-layout { grid-template-columns:minmax(0, 1fr); } }
        .room-selection-layout {
            gap:0; align-items:stretch; border:1px solid var(--line); border-radius:20px;
            background:var(--admin-card); overflow:hidden;
        }
        .room-selection-layout .room-detail-card { position:relative; border:0; border-radius:0; box-shadow:none; background:transparent; }
        html .room-selection-layout > :is(.room-detail-card, .room-selection-checklist) {
            border-radius:0 !important; background:transparent !important; box-shadow:none !important;
        }
        .room-selection-layout .room-detail-card .room-detail-heading {
            position:absolute; inset-block-start:14px; inset-inline-end:16px; z-index:1; background:transparent; padding:0;
        }
        .room-selection-layout .room-card-top { padding-inline-end:56px; }
        .room-selection-layout .room-detail-close {
            display:grid; place-items:center; width:44px; height:44px; padding:0;
            border:1px solid var(--orange-dark); border-radius:10px;
            color:var(--admin-card); background:var(--ink); font-size:26px; font-weight:700;
        }
        .room-selection-layout .room-detail-close:hover { background:var(--orange-dark); color:var(--admin-card); }
        .room-selection-layout .room-detail-close:focus-visible { outline:2px solid var(--orange); outline-offset:3px; }
        .room-selection-layout .room-card-title { font-size:1.6rem; }
        .room-selection-layout .room-card-rate { margin-top:12px; font-size:1.15rem; }
        .room-selection-layout .room-card-rate small { display:block; margin-top:3px; font-size:.8rem; color:var(--muted); }
        .room-selection-layout .room-card-schedule { grid-template-columns:minmax(0,1fr); gap:8px; }
        .room-selection-layout .schedule-item { background:var(--admin-canvas); }
        .room-selection-layout .room-selection-checklist {
            margin:0; border:0; border-inline-start:1px solid var(--line); border-radius:0; box-shadow:none;
            background:transparent; padding:20px;
        }
        .room-selection-checklist .room-listing-checklist { border:0; margin-top:16px; padding:0; }
        .room-selection-checklist .room-listing-groups { gap:10px; }
        .room-selection-checklist .room-listing-groups fieldset {
            border:1px solid var(--line); border-radius:10px; margin:0; padding:10px;
        }
        .room-selection-checklist .room-listing-groups legend { padding-inline:5px; margin:0; }
        .room-selection-checklist .room-listing-options label {
            position:relative; align-items:center; min-height:48px; padding:7px 9px;
            background:var(--admin-card); border-radius:9px; font-size:.875rem; font-weight:600;
        }
        .room-selection-checklist .room-listing-options input:is([type=checkbox], [type=radio]) {
            position:absolute; inset:0; width:100% !important; height:100%; margin:0; opacity:0; cursor:pointer;
        }
        .room-selection-checklist .room-listing-options label:has(input:checked) {
            background:linear-gradient(155deg, color-mix(in srgb,var(--orange) 6%,var(--admin-card)), color-mix(in srgb,var(--orange) 15%,var(--admin-card)));
            border-color:var(--orange);
            box-shadow:0 3px 9px color-mix(in srgb,var(--ink) 12%,transparent);
        }
        @media (hover:hover) and (pointer:fine) {
            .room-selection-checklist .room-listing-options label:hover {
                border-color:var(--orange);
                box-shadow:0 4px 10px color-mix(in srgb,var(--ink) 15%,transparent);
            }
        }
        .room-selection-checklist .room-listing-options label:active {
            box-shadow:inset 0 1px 3px color-mix(in srgb,var(--ink) 14%,transparent);
        }
        @media (prefers-reduced-motion:no-preference) {
            .room-selection-checklist .room-listing-options label { transition:transform 140ms ease-out, box-shadow 140ms ease-out, border-color 140ms ease-out; }
            @media (hover:hover) and (pointer:fine) {
                .room-selection-checklist .room-listing-options label:hover { transform:translateY(-1px); }
            }
            .room-selection-checklist .room-listing-options label:active { transform:scale(.985); }
        }
        .room-selection-checklist .room-listing-options label:has(input:focus-visible) { outline:2px solid var(--orange); outline-offset:2px; }
        .room-selection-checklist .room-listing-checklist button[type=submit] { min-height:44px; background:#8e4308; color:#fff; }
        @media(max-width:1000px) {
            .room-selection-layout .room-selection-checklist { border-inline-start:0; border-top:1px solid var(--line); }
        }
        .room-detail-heading { display:flex; align-items:center; justify-content:space-between; padding:12px 16px; color:#fff; }
        .room-detail-card .room-detail-heading { background:#c65d00; }
        .room-detail-number { font:800 14px var(--admin-font); }
        .room-detail-close { width:32px; height:32px; border:0; border-radius:50%; background:rgba(255,255,255,.2); color:#fff; font:400 25px/1 var(--admin-font); cursor:pointer; }
        .room-detail-close:hover { background:rgba(255,255,255,.32); }
        html.dark-mode { --room-tile:#1c1713; --room-tile-border:#4a3325; --room-tile-text:#fff7ed; --room-tile-muted:#9f9186; --room-tile-selected:#f28c28; --room-tile-shadow:rgba(0,0,0,.32); }
        html.dark-mode .room-slot { background:linear-gradient(145deg,#1c1713,#241b15); }
        html.dark-mode .room-slot:hover { border-color:#765036; box-shadow:0 12px 27px rgba(0,0,0,.4); }
        html.dark-mode .room-slot[aria-pressed="true"] { border-color:#f28c28; background:linear-gradient(145deg,#352115,#241913); outline-color:#f28c28; }
        html.dark-mode .room-slot.available .room-slot-state { background:#183c29; color:#8ad5a4; }
        html.dark-mode .room-slot.arriving .room-slot-state { background:#4b2b10; color:#ffb762; }
        html.dark-mode .room-slot.not-available .room-slot-state { background:#47201d; color:#ff9b90; }
        html.dark-mode .room-slot.unassigned { background:#181411; }
        html.dark-mode .room-slot.unassigned .room-slot-state { background:#302721; color:#ad9e92; }
        html.dark-mode .room-detail-card .room-detail-heading { background:#a94f00; }
        .room-summary-card.available strong,.room-status.available { color:#21623c!important; }
        .room-summary-card.reserved strong,.room-status.reserved { color:#8a4800!important; }
        .room-summary-card.not-available strong,.room-status.occupied,.room-status.unavailable { color:#a12920!important; }
        .room-status.cleaning,.room-status.maintenance { color:#874b11!important; }
        html.dark-mode .room-operations-header .admin-kicker { color:#ffc269; }
        html.dark-mode .room-operations-header .admin-subtitle,
        html.dark-mode .room-summary-card small,
        html.dark-mode .room-card-meta,
        html.dark-mode .room-board-legend { color:#d4c3b2; }
        html.dark-mode .room-card-rate { color:#fff8f1; }
        html.dark-mode .room-summary-card.available strong,html.dark-mode .room-status.available { color:#83dca0!important; }
        html.dark-mode .room-summary-card.reserved strong,html.dark-mode .room-status.reserved { color:#ffc269!important; }
        html.dark-mode .room-summary-card.not-available strong,html.dark-mode .room-status.occupied,html.dark-mode .room-status.unavailable { color:#ff8a80!important; }
        html.dark-mode .room-status.cleaning,html.dark-mode .room-status.maintenance { color:#ffc269!important; }
        @media (max-width:1050px) { .room-selector-grid { grid-template-columns:repeat(4,minmax(0,1fr)); } }
        @media (max-width:700px) {
            .room-summary { grid-template-columns:repeat(3,minmax(0,1fr)); }
            .room-summary-card { min-height:82px; padding:13px 58px 13px 13px; }
            .room-summary-card strong { font-size:25px; }
            .room-summary-icon { top:14px; right:14px; width:26px; height:26px; }
            .room-summary-icon svg { width:22px; height:22px; }
            .room-selector-grid { grid-template-columns:repeat(3,minmax(0,1fr)); gap:9px; }
            .room-slot { min-height:90px; padding:12px; border-radius:13px; }
            .room-slot-number { font-size:27px; }
            .room-slot-name { font-size:10px; }
            .room-slot-state { top:10px; right:9px; padding:3px 5px; font-size:7px; }
            .room-detail-card { border-radius:17px; }
        }
    </style>
    <style>
        .admin-main > .admin-topbar.room-operations-header { margin-bottom:16px; padding-bottom:0; }
        .rooms-workspace .rooms-breadcrumb { color:var(--muted); font-size:.8rem; margin:0 0 14px; padding-bottom:10px; border-bottom:1px solid var(--line); }
        .rooms-workspace .room-summary { margin-bottom:14px; }
        .rooms-workspace .room-board-shell { display:grid; grid-template-columns:minmax(0,1.3fr) minmax(0,1fr); align-items:start; gap:16px; }
        .rooms-workspace .rooms-board-panel { margin:0; padding:16px; min-width:0; }
        .rooms-workspace .rooms-board-panel h2 { margin:0 0 10px; font-size:1.2rem; }
        .rooms-workspace .room-board-legend { display:flex; flex-wrap:wrap; gap:6px; margin:0 0 12px; }
        .rooms-workspace .room-board-legend button { min-height:44px; padding:6px 10px; border:1px solid var(--line); border-radius:8px; background:var(--admin-card); color:var(--ink); cursor:pointer; }
        .rooms-workspace .room-board-legend button[aria-pressed="true"] { border-color:var(--orange-dark); box-shadow:inset 0 0 0 1px var(--orange-dark); }
        .rooms-workspace .room-selector-grid { grid-template-columns:repeat(auto-fit,minmax(min(100%,120px),1fr)); gap:9px; }
        html .rooms-workspace .room-slot { grid-template-columns:minmax(0,1fr); min-height:90px; padding:11px; border-radius:14px; background:var(--room-slot-fill,var(--admin-card)); }
        html .rooms-workspace .room-slot:not(:disabled) { box-shadow:0 2px 6px #261a171a,0 6px 14px #261a170d; }
        html .rooms-workspace .room-slot:not(:disabled):hover { box-shadow:0 4px 12px #261a1733; }
        html .rooms-workspace .room-slot[aria-pressed="true"] { outline:none; border-color:var(--room-tile-selected); box-shadow:0 0 0 1px var(--room-tile-selected),0 4px 12px #261a1733; }
        html .rooms-workspace .room-slot:focus-visible { outline:2px dashed currentColor; outline-offset:-5px; }
        .rooms-workspace .room-slot::before { content:none; }
        .rooms-workspace .room-slot.available { --room-slot-fill:#eaf4ec; }
        .rooms-workspace .room-slot.arriving { --room-slot-fill:#fff0dc; }
        .rooms-workspace .room-slot.not-available { --room-slot-fill:#fae9e6; }
        .rooms-workspace .room-slot.unassigned { --room-slot-fill:#f2eee9; }
        html.dark-mode .rooms-workspace .room-slot.available { --room-slot-fill:#20372a; }
        html.dark-mode .rooms-workspace .room-slot.arriving { --room-slot-fill:#3c2c1b; }
        html.dark-mode .rooms-workspace .room-slot.not-available { --room-slot-fill:#3d2726; }
        html.dark-mode .rooms-workspace .room-slot.unassigned { --room-slot-fill:#26211d; }
        .rooms-workspace .room-slot[hidden] { display:none; }
        html .rooms-workspace .room-slot .room-slot-state { position:static; justify-self:start; grid-row:3; margin-top:5px; padding:0; border-radius:0; background:transparent; white-space:normal; }
        .rooms-workspace .room-slot-name { margin-top:5px; }
        .rooms-workspace .room-detail-stage { margin:0; min-width:0; }
        .rooms-workspace .room-selection-layout { grid-template-columns:minmax(0,1fr); gap:0; }
        .rooms-workspace .room-selection-layout .room-selection-checklist { border-inline-start:0; border-top:1px solid var(--line); }
        .rooms-workspace .room-selection-layout .room-card-schedule { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .rooms-workspace .room-selection-layout .schedule-item b { white-space:normal; overflow-wrap:anywhere; }
        .rooms-workspace .room-detail-card .room-card-main { padding:14px 16px; }
        @media (width > 700px) {
            .rooms-workspace .room-detail-card .room-card-top > .room-status {
                align-self:flex-start;
                margin-block-start:calc((44px - 1.2em) / 2);
            }
        }
        .rooms-workspace .room-selection-layout .room-card-rate { margin-top:7px; }
        .rooms-workspace .room-selection-layout .room-card-schedule { align-items:stretch; margin-top:10px; }
        .rooms-workspace .room-selection-layout .schedule-item { padding:8px 10px; }
        .rooms-workspace .room-selection-layout .schedule-item small { margin-bottom:4px; }
        .rooms-workspace .room-detail-card .room-card-actions { margin-top:10px; }
        .rooms-workspace .room-selection-layout > .room-selection-checklist { padding:12px 16px 14px; }
        .rooms-workspace .room-selection-checklist .room-listing-checklist:first-child { margin-top:0; }
        .rooms-workspace .room-selection-checklist .room-listing-checklist form { margin-top:6px; }
        .rooms-workspace .room-selection-checklist .room-listing-checklist p { margin:0; }
        .rooms-workspace .room-selection-checklist .room-listing-groups { align-items:start; gap:8px; margin:8px 0 10px; }
        .rooms-workspace .room-selection-checklist .room-listing-groups fieldset { padding:6px 8px 8px; }
        .rooms-workspace .room-selection-checklist .room-listing-options { gap:8px; }
        .rooms-workspace .room-selection-checklist .room-listing-options label { min-height:44px; padding-block:5px; }
        .rooms-workspace .room-board-legend button:focus-visible,.rooms-workspace .room-slot:focus-visible { outline:2px solid var(--orange-dark); outline-offset:3px; }
        @media(max-width:1050px){ .rooms-workspace .room-board-shell { grid-template-columns:minmax(0,1fr); } }
        @media(prefers-reduced-motion:reduce){ .rooms-workspace .room-slot { transition:none; } }
    </style>
</head>
<body>
<div class="admin-shell">
    @include('admin.partials.sidebar')
    <main class="admin-main rooms-workspace">
        <p class="rooms-breadcrumb">Workspace / Rooms</p>
        <header class="admin-topbar room-operations-header"><div><p class="admin-kicker">PROPERTY MANAGEMENT</p><h1>Rooms</h1><p class="admin-subtitle">A live view of every room, stay, and task.</p></div>@if(auth()->user()->isAdmin())<div class="room-operations-actions"><a class="room-create-button" href="{{ route('admin.rooms.create') }}">Add room</a></div>@endif</header>
        @if(session('success'))<div class="admin-flash">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="admin-flash" style="background:#fbe3e0;color:#a84336">{{ $errors->first() }}</div>@endif
        @php
            $availableRoomCount = $rooms->whereIn('display_status', ['available', 'reserved'])->count();
            $arrivingRoomCount = $rooms->where('display_status', 'reserved')->count();
            $occupiedOrBlockedRoomCount = $rooms->whereIn('display_status', ['occupied', 'cleaning', 'maintenance'])->count();
            $roomSlots = $rooms->sortBy('id')->values();
            $boardSlotCount = max(18, $roomSlots->count());
        @endphp
        <section class="room-summary" aria-label="Room status summary"><article class="room-summary-card available"><span class="room-summary-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><polyline points="8 12 11 15 16 9"/></svg></span><small>Available now</small><strong>{{ $availableRoomCount }}</strong></article><article class="room-summary-card reserved"><span class="room-summary-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><line x1="8" y1="3" x2="8" y2="7"/><line x1="16" y1="3" x2="16" y2="7"/><line x1="3" y1="10" x2="21" y2="10"/><path d="M15.5 14v2.5l1.7 1"/></svg></span><small>Booked soon</small><strong>{{ $arrivingRoomCount }}</strong></article><article class="room-summary-card not-available"><span class="room-summary-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><line x1="9" y1="9" x2="15" y2="15"/><line x1="15" y1="9" x2="9" y2="15"/></svg></span><small>Occupied / blocked</small><strong>{{ $occupiedOrBlockedRoomCount }}</strong></article></section>
        <p class="room-operations-note"><span aria-hidden="true">i</span><span><b>Availability is protected.</b> Cleaning and maintenance blocks stop online bookings while the work is scheduled.</span></p>
        <section class="room-board-shell" aria-label="Room operations">
            <div class="panel rooms-board-panel">
            <h2>Room status board</h2>
            <div class="room-board-legend" role="group" aria-label="Filter rooms">
                @foreach(['all' => 'All rooms', 'available' => 'Available now', 'reserved' => 'Booked soon', 'blocked' => 'Occupied / blocked'] as $filter => $label)
                    <button type="button" data-room-filter="{{ $filter }}" aria-pressed="{{ $filter === 'all' ? 'true' : 'false' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="room-selector-grid" id="room-selector-grid">
                @foreach(range(1, $boardSlotCount) as $slot)
                    @php
                        $room = $roomSlots->get($slot - 1);
                        $boardStatus = 'unassigned';
                        $boardLabel = 'Empty';
                        if ($room?->display_status === 'reserved') {
                            $boardStatus = 'arriving';
                            $boardLabel = 'Booked soon';
                        } elseif ($room?->display_status === 'available') {
                            $boardStatus = 'available';
                            $boardLabel = 'Available';
                        } elseif ($room) {
                            $boardStatus = 'not-available';
                            $boardLabel = ucfirst($room->display_status);
                        }
                    @endphp
                    <button class="room-slot {{ $boardStatus }}" data-room-state="{{ $room?->display_status ?? 'empty' }}" type="button" @if($room)data-room-target="{{ $slot }}" aria-controls="room-detail-{{ $slot }}" aria-pressed="false"@else disabled aria-label="Room {{ $slot }} is not assigned"@endif>
                        <span class="room-slot-number">{{ $slot }}</span>
                        <span class="room-slot-state">{{ $boardLabel }}</span>
                        <span class="room-slot-name">{{ $room ? $room->name : 'No room assigned' }}</span>
                    </button>
                @endforeach
            </div>
            <p data-room-filter-empty hidden>No rooms match this filter.</p>
            </div>
            <div class="room-detail-stage" id="room-detail-stage">
                <div class="room-detail-placeholder"><strong>Select a room</strong><span>Choose a numbered room to view its stay, status, and management controls.</span></div>
                @foreach(range(1, $boardSlotCount) as $slot)
                    @php
                        $room = $roomSlots->get($slot - 1);
                    @endphp
                    @if($room)
                        <div class="room-selection-layout" data-room-detail="{{ $slot }}" hidden>
                            @include('admin.partials.room-detail-card', ['room' => $room, 'slot' => $slot, 'sideChecklist' => true])
                            @if(auth()->user()->isAdmin() || $room->pending_room_checkups?->isNotEmpty())
                            <section class="panel room-selection-checklist">
                                @include('admin.partials.room-checkout-checkups', ['priority' => true])
                                @if(auth()->user()->isAdmin())
                                    @include('admin.partials.room-inclusions-checklist')
                                @endif
                            </section>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
        </section>
    </main>
</div>
<script>
    (() => {
        const roomButtons = [...document.querySelectorAll('[data-room-target]')];
        const roomDetails = [...document.querySelectorAll('[data-room-detail]')];
        const detailStage = document.getElementById('room-detail-stage');
        const detailPlaceholder = detailStage?.querySelector('.room-detail-placeholder');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const tileAnimations = new WeakMap();
        detailStage?.addEventListener('change', ({ target }) => {
            if (!target.matches('.room-listing-options input[type="checkbox"]')) return;
            const tile = target.closest('label');
            tileAnimations.get(tile)?.cancel();
            if (reducedMotion.matches || !tile.animate) return;
            tileAnimations.set(tile, tile.animate([
                { scale: '.975' },
                { scale: '1.02', offset: .55 },
                { scale: '1' },
            ], { duration: 200, easing: 'ease-out' }));
        });
        const closeDetails = (restoreFocus = false) => {
            const selected = roomButtons.find(button => button.getAttribute('aria-pressed') === 'true');
            roomButtons.forEach((button) => button.setAttribute('aria-pressed', 'false'));
            roomDetails.forEach((detail) => detail.hidden = true);
            if (detailPlaceholder) detailPlaceholder.hidden = false;
            if (restoreFocus && !selected?.hidden) selected?.focus();
        };
        roomButtons.forEach((button) => button.addEventListener('click', () => {
            const target = button.dataset.roomTarget;
            roomButtons.forEach((candidate) => candidate.setAttribute('aria-pressed', String(candidate === button)));
            roomDetails.forEach((detail) => detail.hidden = detail.dataset.roomDetail !== target);
            if (detailPlaceholder) detailPlaceholder.hidden = true;
            if (window.matchMedia('(max-width: 1050px)').matches) detailStage?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
        }));
        document.querySelectorAll('.room-detail-close').forEach((button) => button.addEventListener('click', () => closeDetails(true)));
        const filterButtons = [...document.querySelectorAll('[data-room-filter]')];
        const slots = [...document.querySelectorAll('[data-room-state]')];
        filterButtons.forEach(button => button.addEventListener('click', () => {
            const filter = button.dataset.roomFilter;
            filterButtons.forEach(candidate => candidate.setAttribute('aria-pressed', String(candidate === button)));
            slots.forEach(slot => {
                const state = slot.dataset.roomState;
                slot.hidden = !(filter === 'all' || state === filter || (filter === 'available' && state === 'reserved')
                    || (filter === 'blocked' && ['occupied','cleaning','maintenance'].includes(state)));
            });
            document.querySelector('[data-room-filter-empty]').hidden = slots.some(slot => !slot.hidden);
            if (roomButtons.some(slot => slot.hidden && slot.getAttribute('aria-pressed') === 'true')) closeDetails();
        }));

    })();
</script>
</body>
</html>
