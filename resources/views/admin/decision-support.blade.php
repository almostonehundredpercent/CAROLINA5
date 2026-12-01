<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CAROL · Decision Support · Carolina Admin</title>
    <link rel="icon" type="image/png" href="{{ asset('images/carolina-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <style>
        .dss-page { display: grid; gap: 18px; min-width: 0; }
        .dss-page > *, .dss-settings-grid > *, .dss-grid > * { min-width: 0; }
        .dss-lead { max-width: 850px; color: var(--muted); line-height: 1.6; }
        .dss-overview-strip { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin: 16px 0; }
        .dss-overview-item { display: flex; min-width: 0; align-items: center; gap: 10px; padding: 11px 13px; border: 1px solid #eadbca; border-radius: 11px; background: #faf5ef; }
        button.dss-overview-item { width: 100%; color: inherit; font: inherit; text-align: left; cursor: pointer; transition: border-color .16s ease, box-shadow .16s ease, background-color .16s ease; }
        button.dss-overview-item:hover, button.dss-overview-item[aria-pressed="true"] { border-color: #d69b5d; box-shadow: 0 3px 12px rgba(122, 69, 19, .09); }
        button.dss-overview-item:focus-visible { outline: 3px solid color-mix(in srgb, var(--orange) 35%, transparent); outline-offset: 2px; }
        .dss-overview-item strong { color: #30251d; font-size: 16px; line-height: 1.1; }
        .dss-overview-item small { color: #71645a; font-size: 11px; line-height: 1.35; }
        .dss-review-banner { display: flex; align-items: center; gap: 12px; margin: 0 0 17px; padding: 13px 14px; border: 1px solid #e8c995; border-radius: 12px; background: #fff6e8; color: #533a1e; font-size: 13px; line-height: 1.45; }
        .dss-review-count { display: grid; width: 38px; height: 38px; flex: 0 0 38px; place-items: center; border-radius: 11px; background: #f0dfc6; color: #8d4b0b; font-size: 15px; font-weight: 800; }
        .dss-review-copy { display: grid; flex: 1; gap: 2px; min-width: 0; }
        .dss-review-copy strong { color: #533a1e; font-size: 13px; }
        .dss-review-copy small { color: #71645a; font-size: 11px; }
        .dss-review-banner a { flex: 0 0 auto; color: #8d4b0b; font-weight: 800; text-decoration: none; }
        .dss-review-banner a:hover { text-decoration: underline; }
        .dss-reminder-panel { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 16px; }
        .dss-reminder-copy { display: grid; gap: 3px; min-width: 0; }
        .dss-reminder-copy .admin-kicker { margin: 0; font-size: 10px; }
        .dss-reminder-copy h2 { margin: 0; color: var(--ink); font-size: 15px; }
        .dss-reminder-copy p { margin: 0; color: var(--muted); font-size: 12px; line-height: 1.4; }
        .dss-reminder-status { display: flex; align-items: center; justify-content: flex-end; gap: 10px; padding: 0!important; border: 0!important; border-radius: 0!important; background: transparent!important; box-shadow: none!important; }
        .dss-reminder-status > span { min-width: max-content; color: var(--muted); font-size: 12px; font-weight: 700; }
        .dss-reminder-status form { width: auto; margin: 0; }
        @media(max-width:600px) { .dss-reminder-panel { align-items: flex-start; flex-direction: column; gap: 10px; } .dss-reminder-status { width: 100%; justify-content: space-between; } .dss-reminder-status > span { min-width: 0; } .dss-reminder-status button { width: auto; } }
        html.dark-mode .dss-overview-item { border-color: rgba(255,220,182,.14); background: rgba(255,255,255,.035); }
        html.dark-mode .dss-overview-item strong { color: #fff4e8; }
        html.dark-mode .dss-overview-item small { color: #cdbbae; }
        html.dark-mode .dss-review-banner { border-color: rgba(255,193,107,.28); background: rgba(227,138,0,.1); color: #f5dfc2; }
        html.dark-mode .dss-review-count { background: rgba(227,138,0,.18); color: #ffc16b; }
        html.dark-mode .dss-review-copy strong { color: #fff0dc; }
        html.dark-mode .dss-review-copy small { color: #cdbbae; }
        html.dark-mode .dss-review-banner a[data-carol-promo-link] {
            background: #914507 !important;
            color: #fff8ee !important;
            border-color: #bc7536 !important;
        }
        html.dark-mode .dss-review-banner a[data-carol-promo-link]:is(:hover, :focus-visible) {
            background: #a34f0a !important;
        }
        .dss-settings-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .dss-settings-card { min-width: 0; padding: 16px; border: 1px solid var(--line); border-radius: 10px; background: var(--paper); }
        .dss-page .panel-heading { flex-wrap: wrap; gap: 12px; }
        .dss-form { display: grid; gap: 11px; }
        .dss-form label { display: grid; gap: 5px; color: var(--muted); font-size: 12px; font-weight: 700; }
        .dss-form input, .dss-form select { width: 100%; min-height: 42px; padding: 9px 11px; border: 1px solid var(--line); border-radius: 8px; background: var(--paper); color: var(--ink); font: inherit; }
        .dss-form input[type="number"] { max-width: 170px; }
        .dss-primary, .dss-secondary { width: fit-content; padding: 10px 14px; border: 0; border-radius: 8px; background: var(--orange); color: #fff; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        .dss-secondary { padding: 7px 10px; background: transparent; color: var(--orange-dark); }
        .dss-promo-drafts { display: grid; gap: 10px; margin: 14px 0; }
        .dss-promo-review { display: grid; gap: 8px; padding: 14px; border: 1px solid var(--line); border-radius: 10px; background: var(--paper); }
        .dss-promo-review h3,.dss-promo-review p { margin: 0; }
        .dss-promo-review h3 { font-size: 15px; }
        .dss-promo-review p,.dss-promo-review small { color: var(--muted); line-height: 1.45; }
        .dss-promo-review-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .dss-promo-review-actions form { margin: 0; }
        .dss-promo-room-details, .dss-promo-edit { margin-top: 8px; }
        .dss-promo-room-details summary, .dss-promo-edit summary { width: fit-content; padding: 5px 0; color: var(--orange-dark); font-weight: 700; cursor: pointer; }
        .dss-promo-edit[open] ~ .dss-promo-review-actions { display: none; }
        .dss-promo-editor { display: grid; gap: 12px; margin: 8px 0; }
        .dss-promo-editor .promo-form-section, .dss-promo-editor .room-fieldset { display: grid; gap: 9px; min-width: 0; padding: 12px; margin: 0; border: 1px solid var(--line); border-radius: 8px; }
        .dss-promo-editor .promo-form-section-heading :is(.promo-step, p), .dss-promo-editor .room-fieldset > p { display: none; }
        .dss-promo-editor :is(.promo-grid, .room-checks) { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr)); gap: 9px; }
        .dss-promo-editor .room-checks label { display: flex; align-items: center; gap: 8px; min-height: 32px; }
        .dss-promo-editor input[type="checkbox"] { width: 17px; min-height: 17px; margin: 0; accent-color: var(--orange); }
        .dss-promo-editor textarea { width: 100%; padding: 9px 11px; border: 1px solid var(--line); border-radius: 8px; background: var(--paper); color: var(--ink); font: inherit; }
        .dss-promo-room-table { overflow-x: auto; }
        .dss-promo-room-table table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .dss-promo-room-table :is(th, td) { padding: 7px 6px; border-bottom: 1px solid var(--line); text-align: start; }
        .dss-promo-result { margin: 0; color: var(--orange-dark); font-size: 12px; font-weight: 700; }
        .dss-promo-edit[hidden], .dss-promo-review-actions[hidden], .dss-promo-result[hidden], [data-carol-promo-caught-up][hidden] { display: none !important; }
        .dss-primary:focus-visible, .dss-secondary:focus-visible, .dss-review-banner a:focus-visible, .dss-card .dss-action:focus-visible { outline: 3px solid #ffc16b; outline-offset: 3px; }
        .dss-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 320px), 1fr)); gap: 13px; }
        .dss-card { display: flex; min-width: 0; flex-direction: column; padding: 16px; border: 1px solid #eadbca; border-radius: 14px; background: #fffdf9; color: #30251d; box-shadow: 0 5px 16px rgba(48,31,14,.05); }
        .dss-card-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .dss-card h3 { margin: 0; color: #30251d; font-size: 17px; line-height: 1.3; }
        .dss-card-date { margin: 5px 0 0; color: #71645a; font-size: 13px; }
        .dss-tag { display: inline-flex; flex: 0 0 auto; padding: 6px 9px; border-radius: 999px; background: #fff0d8; color: #8d4b0b; font-size: 11px; font-weight: 800; }
        .dss-utilization { display: grid; gap: 7px; margin-top: 12px; }
        .dss-utilization-head { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; }
        .dss-utilization-head span { color: #71645a; font-size: 12px; font-weight: 650; }
        .dss-utilization-head strong { color: #30251d; font-size: 15px; }
        .dss-utilization-track { position: relative; height: 9px; border-radius: 99px; background: #eee5da; }
        .dss-utilization-track::after { position: absolute; top: -3px; left: var(--dss-threshold); width: 2px; height: 15px; border-radius: 2px; background: #8d4b0b; content: ''; }
        .dss-utilization-track > span { display: block; width: 0; height: 100%; border-radius: inherit; background: linear-gradient(90deg,#d98914,#b85b00); }
        .dss-utilization-note { color: #71645a; font-size: 11px; }
        .dss-metrics { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin: 12px 0 0; }
        .dss-metrics > div { display: grid; gap: 5px; padding: 10px; border: 1px solid #eee3d7; border-radius: 10px; background: #f8f4ee; }
        .dss-metrics small { color: #71645a; font-size: 11px; line-height: 1.4; }
        .dss-metrics strong { color: #30251d; font-size: 19px; line-height: 1.2; }
        .dss-card p { margin: 10px 0 0; line-height: 1.5; }
        .dss-card .dss-card-date { margin: 5px 0 0; }
        .dss-season-context { display: inline-flex; width: fit-content; padding: 6px 10px; border-radius: 999px; background: #fff4e1; color: #8d4b0b; font-size: 12px; font-weight: 700; }
        .dss-card small, .dss-note { color: #71645a; font-size: 12px; line-height: 1.5; }
        .dss-card > small { display: block; margin-top: 11px; }
        .dss-card-footer { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: auto; padding-top: 13px; }
        .dss-draft-label { color: #71645a; font-size: 11px; font-weight: 700; }
        .dss-card .dss-action { margin: 0; padding: 7px 9px; border: 1px solid #ead2b2; border-radius: 8px; color: #8d4b0b; }
        .dss-card .dss-action:hover { background: #fff4e1; text-decoration: none; }
        html.dark-mode .dss-card { border-color: rgba(255,220,182,.16); background: linear-gradient(145deg,#30231b,#241a15); color: #fff4e8; box-shadow: 0 8px 22px rgba(0,0,0,.18); }
        html.dark-mode .dss-card h3, html.dark-mode .dss-metrics strong { color: #fff4e8; }
        html.dark-mode .dss-card-date, html.dark-mode .dss-metrics small, html.dark-mode .dss-card > small { color: #cdbbae; }
        html.dark-mode .dss-note { color: #cdbbae; }
        html.dark-mode .dss-tag, html.dark-mode .dss-season-context { background: rgba(215,132,25,.16); color: #ffc16b; }
        html.dark-mode .dss-utilization-head span, html.dark-mode .dss-utilization-note { color: #cdbbae; }
        html.dark-mode .dss-utilization-head strong { color: #fff4e8; }
        html.dark-mode .dss-utilization-track { background: rgba(255,220,182,.14); }
        html.dark-mode .dss-utilization-track::after { background: #ffc16b; }
        html.dark-mode .dss-metrics > div { border-color: rgba(255,220,182,.12); background: rgba(17,13,10,.38); }
        html.dark-mode .dss-draft-label { color: #cdbbae; }
        html.dark-mode .dss-card .dss-action { border-color: rgba(255,193,107,.28); color: #ffc16b; }
        html.dark-mode .dss-card .dss-action:hover { background: rgba(227,138,0,.12); }
        .dss-action { display: inline-flex; margin-top: 10px; color: var(--orange-dark); font-size: 12px; font-weight: 700; text-decoration: none; }
        .dss-action:hover { text-decoration: underline; }
        .dss-season-list { display: grid; gap: 8px; margin-top: 14px; }
        .dss-season-row { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 9px 0; border-top: 1px solid var(--line); }
        .dss-season-row > span { min-width: 0; overflow-wrap: anywhere; }
        .dss-season-row form { margin: 0; }
        .dss-table-wrap { max-width: 100%; overflow-x: auto; overscroll-behavior-x: contain; -webkit-overflow-scrolling: touch; }
        .dss-table { width: 100%; min-width: 620px; border-collapse: collapse; }
        .dss-table th, .dss-table td { padding: 11px 9px; border-bottom: 1px solid var(--line); text-align: left; font-size: 12px; }
        .dss-table th { color: var(--muted); font-size: 10px; letter-spacing: .06em; text-transform: uppercase; }
        .dss-error { color: #b42318; font-size: 11px; }
        .dss-controls { padding: 0; overflow: hidden; }
        .dss-controls > summary { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 17px 18px; color: var(--ink); font-weight: 700; cursor: pointer; list-style: none; }
        .dss-controls > summary::-webkit-details-marker { display: none; }
        .dss-controls > summary span { display: grid; gap: 4px; }
        .dss-controls > summary small { color: var(--muted); font-size: 11px; font-weight: 400; }
        .dss-controls > summary::after { content: '+'; color: var(--orange-dark); font-size: 22px; line-height: 1; }
        .dss-controls[open] > summary::after { content: '−'; }
        .dss-controls-body { display: grid; gap: 12px; padding: 0 16px 16px; border-top: 1px solid var(--line); }
        .dss-how-it-works { color: var(--muted); font-size: 12px; line-height: 1.6; }
        .dss-how-it-works summary { width: fit-content; margin: 12px 0 6px; color: var(--orange-dark); font-weight: 700; cursor: pointer; }
        .dss-how-it-works p { max-width: 900px; margin: 6px 0 0; }
        .dss-operations-deck { display: grid; gap: 10px; }
        .dss-operations-deck .carol-recommendation-card { display: grid; gap: 9px; padding: 16px; border: 1px solid #ead3b8; border-radius: 12px; background: #fffaf4; color: #30251d; }
        .dss-operations-deck .carol-recommendation-heading { display: flex; align-items: center; gap: 7px; color: #995006; font-size: 10px; font-weight: 800; letter-spacing: .08em; }
        .dss-operations-deck .carol-recommendation-heading span:first-child { font-size: 15px; }
        .dss-operations-deck .carol-recommendation-card h3 { margin: 0; color: #30251d; font-size: 17px; line-height: 1.35; }
        .dss-operations-deck .carol-recommendation-card p { margin: 0; color: #65594f; font-size: 13px; line-height: 1.5; }
        .dss-operations-deck .carol-maintenance-summary { display: grid; grid-template-columns: minmax(0,.9fr) minmax(0,1.1fr); gap: 14px; padding-bottom: 10px; border-bottom: 1px solid #eadbca; }
        .dss-operations-deck .carol-maintenance-summary strong { display: block; color: #30251d; font-size: 12px; }
        .dss-operations-deck .carol-maintenance-cause span { display: inline-flex; margin-top: 7px; padding: 4px 8px; border-radius: 999px; background: #fff0d8; color: #8d4b0b; font-size: 11px; font-weight: 800; }
        .dss-operations-deck .carol-maintenance-evidence ul,.dss-operations-deck .carol-maintenance-active-orders { display: grid; gap: 6px; margin: 6px 0 0; padding: 0; list-style: none; }
        .dss-operations-deck .carol-maintenance-evidence li,.dss-operations-deck .carol-maintenance-active-orders li { display: grid; gap: 3px; color: #30251d; font-size: 12px; line-height: 1.4; }
        .dss-operations-deck .carol-maintenance-evidence li span,.dss-operations-deck .carol-maintenance-active-orders li span,.dss-operations-deck .carol-maintenance-review-note { color: #71645a; font-size: 11px; }
        .dss-operations-deck .carol-maintenance-active-orders li { grid-template-columns: minmax(0,1fr) auto; align-items: center; gap: 10px; }
        .dss-operations-deck .carol-maintenance-order-copy { display: grid; gap: 3px; min-width: 0; }
        .dss-operations-deck .carol-maintenance-active-orders form,.dss-operations-deck .carol-recommendation-actions form { margin: 0; }
        .dss-operations-deck .carol-recommendation-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .dss-operations-deck .carol-action-button { display: inline-flex; align-items: center; justify-content: center; min-height: 36px; padding: 8px 12px; border: 1px solid #ead2b2; border-radius: 8px; background: transparent; color: #8d4b0b; font: inherit; font-size: 12px; font-weight: 800; text-decoration: none; cursor: pointer; }
        .dss-operations-deck .carol-action-button.is-primary { border-color: #a1500a; background: #a1500a; color: #fff; }
        .dss-operations-deck .carol-action-button:focus-visible { outline: 3px solid #ffc16b; outline-offset: 3px; }
        .dss-operations-deck .carol-maintenance-dialog,.dss-operations-deck .carol-confirm-dialog { width: min(560px,calc(100vw - 28px)); max-width: none; max-height: min(88dvh,780px); margin: auto; padding: 0; overflow: hidden; border: 1px solid #ead3b8; border-radius: 14px; background: #fffaf4; color: #30251d; box-shadow: 0 24px 72px rgba(30,18,8,.3); }
        .dss-operations-deck .carol-maintenance-dialog::backdrop,.dss-operations-deck .carol-confirm-dialog::backdrop { background: rgba(28,20,15,.62); backdrop-filter: blur(2px); }
        .dss-operations-deck .carol-maintenance-dialog form { display: grid; max-height: min(88dvh,780px); overflow: auto; }
        .dss-operations-deck .carol-maintenance-dialog-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; padding: 17px 19px 13px; border-bottom: 1px solid #eadbca; }
        .dss-operations-deck .carol-maintenance-dialog-head .admin-kicker { margin: 0 0 4px; color: #995006; font-size: 10px; font-weight: 800; letter-spacing: .08em; }
        .dss-operations-deck .carol-maintenance-dialog-head h2,.dss-operations-deck .carol-confirm-dialog h2 { margin: 0; color: #30251d; font-size: 18px; line-height: 1.35; }
        .dss-operations-deck .carol-maintenance-dialog-order { margin: 3px 0 0!important; font-size: 11px!important; }
        .dss-operations-deck .carol-maintenance-dialog-close { display: grid; place-items: center; flex: 0 0 34px; width: 34px; height: 34px; border: 1px solid #e2c8ae; border-radius: 50%; background: transparent; color: #30251d; font: inherit; font-size: 22px; line-height: 1; cursor: pointer; }
        .dss-operations-deck .carol-maintenance-dialog-body,.dss-operations-deck .carol-confirm-dialog-content { display: grid; gap: 12px; padding: 15px 19px 18px; }
        .dss-operations-deck .carol-maintenance-dialog-body>p,.dss-operations-deck .carol-confirm-dialog-content>p { margin: 0; color: #65594f; font-size: 13px; line-height: 1.5; }
        .dss-operations-deck .carol-maintenance-dialog-body>label,.dss-operations-deck .carol-maintenance-cost-row label { display: grid; gap: 5px; min-width: 0; color: #30251d; font-size: 12px; font-weight: 800; }
        .dss-operations-deck .carol-maintenance-dialog-body label span { color: #71645a; font-size: 11px; font-weight: 500; }
        .dss-operations-deck .carol-maintenance-dialog :is(input,select,textarea) { box-sizing: border-box; width: 100%; min-width: 0; min-height: 38px; padding: 8px 9px; border: 1px solid #d9c3ad; border-radius: 7px; background: #fff; color: #382c22; font: inherit; font-size: 12px; }
        .dss-operations-deck .carol-maintenance-dialog textarea { min-height: 64px; resize: vertical; }
        .dss-operations-deck .carol-inspection-room-schedules,.dss-operations-deck .carol-maintenance-cost-row { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 10px; }
        .dss-operations-deck .carol-inspection-room-schedules fieldset { display: grid; gap: 7px; min-width: 0; margin: 0; padding: 9px; border: 1px solid #eadbca; border-radius: 8px; }
        .dss-operations-deck .carol-inspection-room-schedules legend { padding: 0 4px; color: #30251d; font-size: 12px; font-weight: 800; }
        .dss-operations-deck .carol-inspection-room-schedules label { display: grid; gap: 4px; color: #71645a; font-size: 11px; font-weight: 700; }
        .dss-operations-deck .carol-maintenance-dialog-actions { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 8px; }
        .dss-operations-deck .carol-maintenance-dialog-error:not([hidden]) { padding: 9px 10px; border: 1px solid #e2a29a; border-radius: 7px; background: #fff0ed; color: #8f2e22; font-size: 12px; }
        .dss-operations-deck .carol-confirm-dialog-content { padding: 20px; }
        .dss-operations-deck .carol-confirm-actions { display: flex; justify-content: flex-end; gap: 8px; }
        .dss-promo-content,.dss-promo-results { padding: 0; border: 0; border-radius: 0; background: transparent; box-shadow: none; }
        .dss-promo-content>.dss-lead { margin-top: 0; }
        html.dark-mode .dss-operations-deck .carol-recommendation-card { border-color: #715133; background: #28241f; color: #f2eee7; }
        html.dark-mode .dss-operations-deck .carol-recommendation-card h3,html.dark-mode .dss-operations-deck .carol-maintenance-summary strong,html.dark-mode .dss-operations-deck .carol-maintenance-evidence li,html.dark-mode .dss-operations-deck .carol-maintenance-active-orders li { color: #f2eee7; }
        html.dark-mode .dss-operations-deck .carol-recommendation-card p,html.dark-mode .dss-operations-deck .carol-maintenance-evidence li span,html.dark-mode .dss-operations-deck .carol-maintenance-active-orders li span,html.dark-mode .dss-operations-deck .carol-maintenance-review-note { color: #cdbbae; }
        html.dark-mode .dss-operations-deck .carol-maintenance-summary { border-color: #715133; }
        html.dark-mode .dss-operations-deck .carol-maintenance-dialog,html.dark-mode .dss-operations-deck .carol-confirm-dialog { border-color: #715133; background: #28241f; color: #f2eee7; }
        html.dark-mode .dss-operations-deck .carol-maintenance-dialog :is(input,select,textarea) { border-color: #715133; background: #1f201d; color: #f2eee7; }
        html.dark-mode .dss-operations-deck .carol-maintenance-dialog-head { border-color: #715133; }
        html.dark-mode .dss-operations-deck .carol-maintenance-dialog-head h2,html.dark-mode .dss-operations-deck .carol-confirm-dialog h2 { color: #f2eee7; }
        html.dark-mode .dss-operations-deck .carol-maintenance-dialog-body>p,html.dark-mode .dss-operations-deck .carol-confirm-dialog-content>p { color: #cdbbae; }
        @media(max-width:700px) { .dss-operations-deck .carol-maintenance-summary,.dss-operations-deck .carol-inspection-room-schedules,.dss-operations-deck .carol-maintenance-cost-row { grid-template-columns: 1fr; } .dss-operations-deck .carol-maintenance-summary>div+div { padding-top: 9px; border-top: 1px solid #eadbca; } .dss-operations-deck .carol-maintenance-active-orders li { grid-template-columns: 1fr; justify-items: start; } }
        @media(max-width: 850px) {
            .dss-settings-grid, .dss-grid { grid-template-columns: minmax(0, 1fr); }
        }
        @media(max-width: 600px) {
            .dss-page { gap: 14px; }
            .dss-page .panel { padding: 14px; }
            .dss-lead { font-size: 13px; }
            .dss-overview-strip { grid-template-columns: minmax(0, 1fr); gap: 7px; margin: 13px 0; }
            .dss-overview-item { padding: 9px 11px; }
            .dss-review-banner { align-items: flex-start; flex-wrap: wrap; }
            .dss-review-copy { min-width: calc(100% - 54px); }
            .dss-review-banner a { margin-left: 50px; }
            .dss-settings-grid { gap: 12px; }
            .dss-card { padding: 13px; }
            .dss-card-top { flex-wrap: wrap; align-items: center; }
            .dss-season-row { align-items: flex-start; }
            .dss-controls > summary { padding: 15px 14px; }
            .dss-controls-body { padding: 0 12px 12px; }
            .dss-page .panel-heading > .dss-primary { width: 100%; justify-content: center; text-align: center; }
            .dss-table-wrap::after { content: 'Swipe horizontally to see all promo results'; display: block; padding: 8px 2px 0; color: var(--muted); font-size: 10px; }
        }
    </style>
</head>
<body>
<div class="admin-shell">
    @include('admin.partials.sidebar')
    <main class="admin-main dss-page">
        <header class="admin-topbar">
            <div><p class="admin-kicker">CAROL · DECISION SUPPORT</p><h1>Operations</h1><p class="admin-subtitle">Review recurring issues, inspections, repairs, room availability, and turnover risks.</p></div>
            <div class="admin-user"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><div><b>{{ auth()->user()->name }}</b><small>Organization Admin</small></div></div>
        </header>
        @include('admin.partials.flash')

        <section class="panel dss-operations-panel" aria-labelledby="dss-operations-title" data-carol-operations>
            <div class="panel-heading"><div><p class="admin-kicker">OPERATIONS</p><h2 id="dss-operations-title">Issues and work orders to review</h2></div></div>
            <p class="dss-lead">CAROL puts maintenance evidence and open inspections first. Apply or dismiss suggestions here, then record inspection and repair details without leaving this page.</p>
            <div class="dss-overview-strip" aria-label="Operations review summary">
                <button class="dss-overview-item" type="button" data-carol-summary-filter="recurring" aria-pressed="false" aria-controls="carol-operations-deck"><strong>{{ $pendingMaintenanceCount }}</strong><small>recurring issue{{ $pendingMaintenanceCount === 1 ? '' : 's' }} to review</small></button>
                <button class="dss-overview-item" type="button" data-carol-summary-filter="work-orders" aria-pressed="false" aria-controls="carol-operations-deck"><strong>{{ $activeMaintenanceOrderCount }}</strong><small>open CAROL work order{{ $activeMaintenanceOrderCount === 1 ? '' : 's' }}</small></button>
                <button class="dss-overview-item" type="button" data-carol-summary-filter="alerts" aria-pressed="false" aria-controls="carol-operations-deck"><strong>{{ $operationalRuleCount }}</strong><small>other operation alert{{ $operationalRuleCount === 1 ? '' : 's' }}</small></button>
            </div>
            <div class="dss-operations-deck" id="carol-operations-deck">
                @include('admin.partials.carol-recommendation-deck', ['signals' => $operationSignals])
            </div>
        </section>

        <details class="panel dss-controls dss-automation-settings">
            <summary><span>Reservation reminder setting<small>Manage CAROL’s unpaid-hold email reminder</small></span></summary>
            <div class="dss-controls-body">
                @include('admin.partials.carol-payment-reminder-settings', ['paymentReminderEnabled' => $paymentReminderEnabled])
            </div>
        </details>

        <details class="panel dss-controls dss-secondary-section" @if($errors->any() || session('edited_carol_promo_id')) open @endif>
            <summary><span>Room demand and promotions<small>{{ $pendingPromoCount }} promo draft{{ $pendingPromoCount === 1 ? '' : 's' }} · {{ $opportunities->count() }} quiet-room opportunit{{ $opportunities->count() === 1 ? 'y' : 'ies' }}</small></span></summary>
            <div class="dss-controls-body">
        <section class="dss-promo-content">
            <div class="panel-heading"><div><p class="admin-kicker">RECOMMENDED ROOMS</p><h2>Quiet room opportunities</h2></div>@if($pendingPromoCount)<a class="dss-primary" href="#carol-promo-drafts">Review promo drafts</a>@endif</div>
            <p class="dss-lead">Rooms below {{ $threshold }}% weekly occupancy with at least 6 hours open can share a 10% draft when their offer dates and check-in rules match.</p>
            <div class="dss-overview-strip" aria-label="Suggestion overview">
                <div class="dss-overview-item"><strong>{{ $opportunities->count() }}</strong><small>room{{ $opportunities->count() === 1 ? '' : 's' }} meet the rule</small></div>
                <div class="dss-overview-item"><strong>&lt; {{ $threshold }}%</strong><small>weekly occupancy threshold</small></div>
                <div class="dss-overview-item"><strong>90 days</strong><small>look-ahead period</small></div>
            </div>
            <div class="dss-review-banner" role="status"><span class="dss-review-count" data-carol-promo-count>{{ $pendingPromoCount }}</span><span class="dss-review-copy"><strong data-carol-promo-heading>{{ $pendingPromoCount ? 'Promo drafts need your confirmation' : 'You are all caught up' }}</strong><small data-carol-promo-copy>{{ $pendingPromoCount ? 'Confirm here to activate a draft; no other page is needed.' : 'No CAROL promo drafts are waiting for review.' }}</small></span>@if($pendingPromoCount)<a href="#carol-promo-drafts" data-carol-promo-link>Review here →</a>@endif</div>
            @if($promoDrafts->isNotEmpty())
                <section id="carol-promo-drafts" class="dss-promo-drafts" data-carol-promo-deck aria-label="CAROL promo drafts awaiting confirmation">
                    @foreach($promoDrafts as $promo)
                        @php
                            $editingPromo = (int) old('carol_editor_id') === $promo->id;
                            $discount = $promo->discount_type === 'percentage'
                                ? rtrim(rtrim($promo->discount_value, '0'), '.').'% off'
                                : '₱'.number_format((float) $promo->discount_value, 2).($promo->discount_type === 'fixed_total' ? ' total' : ' off');
                            $stayStarts = $promo->stay_start_date;
                            $stayEnds = $promo->stay_end_date;
                            $stayDates = $stayStarts && $stayEnds
                                ? $stayStarts->format($stayStarts->year === $stayEnds->year ? 'M j' : 'M j, Y').' – '.$stayEnds->format('M j, Y')
                                : 'Any date';
                        @endphp
                        <article class="dss-promo-review" data-carol-promo>
                            <div class="dss-card-top"><h3>{{ $promo->name }}</h3><span class="dss-tag">Inactive draft</span></div>
                            <div class="dss-promo-stay-dates">
                                <span>Stay dates</span>
                                <strong>{{ $stayDates }}</strong>
                            </div>
                            <small>{{ $discount }} · {{ $promo->rooms->count() }} {{ Str::plural('room', $promo->rooms->count()) }}</small>
                            <p>{{ $promo->code }}@if($promo->stay_day_type) · {{ $promo->stay_day_type === 'weekday' ? 'Weekday check-in' : 'Weekend check-in' }}@endif</p>
                            @if($promo->description)<p>{{ $promo->description }}</p>@endif
                            <details class="dss-promo-room-details">
                                <summary>Eligible rooms</summary>
                                <p>{{ $promo->rooms->pluck('name')->join(', ') }}</p>
                            </details>
                            <details class="dss-promo-edit" data-carol-promo-editor @if($editingPromo) open @endif>
                                <summary>Edit draft</summary>
                                <form class="dss-form dss-promo-editor" method="POST" action="{{ route('admin.promos.update', $promo) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="carol_editor_id" value="{{ $promo->id }}">
                                    @include('admin.partials.promo-fields', ['promo' => $promo, 'rooms' => $promoEditorRooms, 'useOldPromoInput' => $editingPromo])
                                    <button class="dss-primary" type="submit">Save draft changes</button>
                                </form>
                            </details>
                            <div class="dss-promo-review-actions" data-carol-promo-actions>
                                <form method="POST" action="{{ route('admin.decision-support.promo-drafts.review', ['promo' => $promo, 'decision' => 'approve']) }}" data-carol-promo-action>@csrf<button class="dss-primary" type="submit">Confirm &amp; activate</button></form>
                                <form method="POST" action="{{ route('admin.decision-support.promo-drafts.review', ['promo' => $promo, 'decision' => 'dismiss']) }}" data-carol-promo-action>@csrf<button class="dss-secondary" type="submit">Dismiss draft</button></form>
                            </div>
                            <p class="dss-promo-result" data-carol-promo-result role="status" aria-live="polite" hidden></p>
                        </article>
                    @endforeach
                    <p class="empty-copy" data-carol-promo-caught-up hidden>No more CAROL promo drafts need review.</p>
                </section>
            @endif
            @if($opportunities->isNotEmpty())
                <div class="dss-grid">
                    @foreach($opportunityGroups as $roomGroup)
                        @php($opportunity = $roomGroup->first())
                        <article class="dss-card" data-carol-room-window>
                            <div class="dss-card-top">
                                <div><h3>{{ $opportunity['starts_at']->format('M j') }}–{{ $opportunity['ends_at']->format('M j, Y') }}</h3><p class="dss-card-date">{{ $roomGroup->count() }} {{ Str::plural('room', $roomGroup->count()) }} with low occupancy</p></div>
                            </div>
                            @if($opportunity['season_names']->isNotEmpty())<p class="dss-season-context">Dates overlap: {{ $opportunity['season_names']->join(', ') }}</p>@endif
                            <details class="dss-promo-room-details">
                                <summary>Room details</summary>
                                <div class="dss-promo-room-table">
                                    <table>
                                        <thead><tr><th scope="col">Room</th><th scope="col">Occupancy</th><th scope="col">Confirmed</th><th scope="col">Available</th><th scope="col">Bookable</th></tr></thead>
                                        <tbody>
                                            @foreach($roomGroup->sortBy('room.id') as $roomOpportunity)
                                                <tr><th scope="row">{{ $roomOpportunity['room']->name }}</th><td>{{ $roomOpportunity['utilization'] }}%</td><td>{{ number_format($roomOpportunity['confirmed_hours'], 1) }} h</td><td>{{ number_format($roomOpportunity['available_hours'], 1) }} h</td><td>{{ number_format($roomOpportunity['sellable_hours'], 1) }} h</td></tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="empty-copy">No rooms meet this rule right now. You can adjust the rule below to see more or fewer suggestions.</p>
            @endif
        </section>

        <details class="panel dss-controls dss-promo-rules" @if($errors->any()) open @endif>
            <summary><span>Adjust promo rules<small>Change the quiet-room threshold or add event dates</small></span></summary>
            <div class="dss-controls-body">
                <section class="dss-settings-grid" aria-label="Suggestion settings">
                    <article class="dss-settings-card">
                        <div class="panel-heading"><div><p class="admin-kicker">BOOKING RULE</p><h2>How quiet should a room be?</h2></div></div>
                        <form class="dss-form" method="POST" action="{{ route('admin.decision-support.settings') }}">
                            @csrf @method('PATCH')
                            <label for="low_occupancy_threshold">Show a suggestion when less than this percent of the room is booked in a week</label>
                            <input id="low_occupancy_threshold" name="low_occupancy_threshold" type="number" min="5" max="95" step="1" required value="{{ old('low_occupancy_threshold', $threshold) }}">
                            @error('low_occupancy_threshold')<small class="dss-error">{{ $message }}</small>@enderror
                            <small class="dss-note">Current rule: below {{ $threshold }}% booked, with at least 6 hours still open. A lower number shows fewer suggestions; a higher number shows more.</small>
                            <button class="dss-primary" type="submit">Save rule</button>
                        </form>
                    </article>
                    <article class="dss-settings-card">
                        <div class="panel-heading"><div><p class="admin-kicker">OPTIONAL</p><h2>Add event dates</h2></div></div>
                        <p class="dss-note">Add a holiday or seasonal date range. CAROL uses matching low-occupancy windows to create an inactive promo draft for admin review.</p>
                        <form class="dss-form" method="POST" action="{{ route('admin.decision-support.seasons.store') }}">
                            @csrf
                            <label>Window type<select name="kind" required><option value="season" @selected(old('kind', 'season') === 'season')>Seasonal period</option><option value="holiday" @selected(old('kind') === 'holiday')>Holiday</option></select></label>
                            @error('kind')<small class="dss-error">{{ $message }}</small>@enderror
                            <label>Event name<input type="text" name="name" maxlength="100" placeholder="Christmas" value="{{ old('name') }}" required></label>
                            @error('name')<small class="dss-error">{{ $message }}</small>@enderror
                            <div class="dss-settings-grid">
                                <label>Starts<input type="date" name="starts_on" min="{{ today()->toDateString() }}" value="{{ old('starts_on') }}" required></label>
                                <label>Ends<input type="date" name="ends_on" min="{{ today()->toDateString() }}" value="{{ old('ends_on') }}" required></label>
                            </div>
                            @error('starts_on')<small class="dss-error">{{ $message }}</small>@enderror
                            @error('ends_on')<small class="dss-error">{{ $message }}</small>@enderror
                            <button class="dss-primary" type="submit">Save event dates</button>
                        </form>
                        <div class="dss-season-list">
                            @forelse($seasons as $season)
                                <div class="dss-season-row"><span><b>{{ ucfirst($season->kind) }} · {{ $season->name }}</b><small> · {{ $season->starts_on->format('M j, Y') }}–{{ $season->ends_on->format('M j, Y') }}</small></span><form method="POST" action="{{ route('admin.decision-support.seasons.destroy', $season) }}">@csrf @method('DELETE')<button class="dss-secondary" type="submit" aria-label="Remove {{ $season->name }} dates">Remove</button></form></div>
                            @empty
                                <small class="dss-note">No event dates added.</small>
                            @endforelse
                        </div>
                    </article>
                </section>
                <details class="dss-how-it-works"><summary>How are suggestions chosen?</summary><p>CAROL checks each room weekly for the next 90 days. Rooms below the occupancy threshold with at least 6 hours open share one draft when their offer dates and check-in rules match. Weekday, weekend, holiday, and seasonal offers stay separate. You can edit the offer and its rooms before activating it.</p></details>
            </div>
        </details>

        <section class="dss-promo-results">
            <div class="panel-heading"><div><p class="admin-kicker">LAST 90 DAYS</p><h2>Promo code results</h2></div></div>
            <p class="dss-note">These counts show what happened to bookings that used a promo code. They do not show whether the promo caused a booking.</p>
            <div class="dss-table-wrap" role="region" aria-label="Promo results table. Swipe horizontally on small screens." tabindex="0"><table class="dss-table"><thead><tr><th>Promo code</th><th>Used</th><th>Confirmed</th><th>Paid</th><th>Completed</th><th>Cancelled</th><th>Refunded</th></tr></thead><tbody>
                @forelse($promoOutcomes as $outcome)
                    <tr><td><b>{{ $outcome['code'] }}</b></td><td>{{ $outcome['applied'] }}</td><td>{{ $outcome['confirmed'] }}</td><td>{{ $outcome['paid'] }}</td><td>{{ $outcome['completed'] }}</td><td>{{ $outcome['cancelled'] }}</td><td>{{ $outcome['refunded'] }}</td></tr>
                @empty
                    <tr><td colspan="7" class="no-bookings">No promo-code bookings were recorded in the last 90 days.</td></tr>
                @endforelse
            </tbody></table></div>
        </section>
            </div>
        </details>
    </main>
</div>
<script src="{{ asset('js/carol-recommendations.js') }}?v={{ filemtime(public_path('js/carol-recommendations.js')) }}" defer></script>
</body>
</html>
