<?php
require_once dirname(__DIR__, 3) . '/library/VtI18n.php';
$vtLanguage = VtI18n::supported((string)($_GET['language'] ?? '')) ?? VtI18n::detect();
?>
<style>
.vt-language{display:inline-flex;align-items:center;gap:5px;font-size:11px;margin:3px 0}.vt-language select{font:inherit;border:1px solid #dde1e7;border-radius:4px;padding:2px;background:transparent}
/* VirusTotal Dashboard — inline styles (Plesk wraps this in its layout) */
#vt-wrap *{box-sizing:border-box}
#vt-wrap{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;font-size:14px;color:#1a1d23}
#vt-wrap :root,#vt-wrap{
  --bg:#f4f5f7;--surface:#fff;--border:#dde1e7;
  --text:#1a1d23;--muted:#6b7280;--heading:#111827;
  --red:#dc2626;--red-bg:#fef2f2;--red-border:#fca5a5;
  --green:#16a34a;--green-bg:#f0fdf4;--green-border:#86efac;
  --yellow:#d97706;--yellow-bg:#fffbeb;--yellow-border:#fcd34d;
  --blue:#2563eb;--blue-bg:#eff6ff;--blue-border:#93c5fd;
  --gray:#6b7280;--gray-bg:#f9fafb;
  --radius:8px;
}

#vt-wrap{padding-top:8px}

/* About */
.vt-update-tools{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:4px 0;font-size:12px;color:var(--muted)}
.vt-update-check{border:1px solid var(--border);border-radius:4px;background:#fff;color:var(--text);padding:3px 7px;font:inherit;cursor:pointer}
.vt-update-check:disabled{opacity:.6;cursor:wait}
.vt-update-banner{display:none;align-items:center;gap:10px;padding:9px 16px;margin-bottom:12px;border-radius:var(--radius);background:#fefce8;border:1px solid #fde047;font-size:13px;color:#713f12}
.vt-update-banner a{color:#92400e;font-weight:700;text-decoration:none;border-bottom:1px solid #d97706}
.vt-update-banner a:hover{color:#78350f}
.vt-update-icon{font-size:16px;flex-shrink:0}
.vt-update-btn{margin-left:4px;padding:4px 12px;border-radius:5px;border:none;background:#d97706;color:#fff;font-size:12px;font-weight:700;cursor:pointer}
.vt-update-btn:hover{background:#b45309}
.vt-update-btn:disabled{opacity:.6;cursor:not-allowed}
.vt-about{max-width:760px}
.vt-about .vt-card{max-width:none}
.vt-about p{font-size:13px;line-height:1.6;color:var(--text);margin:10px 0}
.vt-about-hero{display:flex;gap:18px;align-items:flex-start}
.vt-about-logo{flex-shrink:0;width:64px;height:64px}
.vt-about-sub{font-size:13px;color:var(--muted)}
.vt-about-sub a{color:#b91c1c;font-weight:600;text-decoration:none}
.vt-about-list{margin:6px 0 0;padding-left:18px;font-size:13px;line-height:1.6}
.vt-about-list li{margin-bottom:6px}
.vt-coffee{display:flex;align-items:center;gap:16px;background:linear-gradient(135deg,#fffbeb,#fff 70%);border-color:#fde68a}
.vt-coffee-cup{font-size:34px;line-height:1}
.vt-paypal{flex-shrink:0;display:inline-flex;align-items:center;gap:8px;padding:10px 18px;border-radius:24px;background:#ffc439;color:#111827;font-weight:700;font-size:13px;text-decoration:none;box-shadow:0 1px 2px rgba(0,0,0,.15)}
.vt-paypal:hover{background:#f2b52e;color:#111827}
.vt-paypal-pp{font-style:italic;font-weight:800;color:#003087}.vt-paypal-pp b{color:#009cde}
@media (max-width:640px){.vt-about-hero,.vt-coffee{flex-direction:column;align-items:flex-start}}

/* Brand header */
.vt-brand{display:grid;grid-template-columns:48px minmax(160px,1fr) minmax(150px,1.4fr);align-items:center;gap:10px;padding:8px 12px;margin-bottom:8px;border-radius:var(--radius);background:linear-gradient(135deg,#eff6ff 0%,#fff 60%);border:1px solid #dbe5f5}
.vt-brand-logo{width:48px;height:48px;flex-shrink:0;filter:drop-shadow(0 2px 4px rgba(37,99,235,.25))}
.vt-brand-text{display:flex;flex-wrap:wrap;align-items:center;gap:3px 12px;min-width:0}.vt-brand-text .vt-update-tools,.vt-brand-text .vt-language{margin:0}.vt-brand-text .vt-brand-tag{flex-basis:100%}#vt-wrap:not([data-tab="dashboard"]) .vt-brand{grid-template-columns:28px minmax(0,1fr);gap:8px;padding:6px 10px}
#vt-wrap:not([data-tab="dashboard"]) .vt-brand-logo{width:28px;height:28px;max-width:28px;max-height:28px}
#vt-wrap:not([data-tab="dashboard"]) .vt-brand-tag{display:none}
.vt-brand-name{flex:1 1 240px;font-size:16px;font-weight:700;color:var(--heading);line-height:1.3}
.vt-brand-ver{font-size:11px;font-weight:600;color:var(--blue);background:#dbeafe;border-radius:10px;padding:1px 7px;vertical-align:2px;margin-left:4px}
.vt-brand-tag{font-size:12px;color:var(--muted);margin-top:2px}
@media (max-width:640px){.vt-brand-tag{display:none}}

/* Tabs */
.vt-tabs a.vt-tab{text-decoration:none}
.vt-tabs{display:flex;border-bottom:2px solid var(--border);margin-bottom:16px}
.vt-tab{padding:10px 18px;font-size:13px;font-weight:500;color:var(--muted);cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-2px}
.vt-tab:hover{color:var(--text)}
.vt-tab.active{color:var(--blue);border-bottom-color:var(--blue);font-weight:600}

.vt-panel{display:none}.vt-panel.active{display:block}

/* Alert */
.vt-alert{padding:12px 16px;border-radius:var(--radius);font-size:13px;margin-bottom:14px;display:flex;align-items:center;gap:8px}
.vt-alert.warn{background:var(--yellow-bg);border:1px solid var(--yellow-border);color:#92400e}
.vt-alert a{font-weight:600;color:inherit;text-decoration:underline;cursor:pointer}

/* Budget strip */
.vt-budget{display:flex;flex-wrap:wrap;align-items:center;justify-content:flex-start;gap:16px;min-width:0;width:100%;height:auto}
#vt-wrap:not([data-tab="dashboard"]) .vt-budget{display:none}
.vt-bc-cell{display:flex;flex:0 0 auto;flex-direction:row;align-items:center;gap:7px}
.vt-bc-wrap{position:relative;width:76.8px;height:76.8px;flex-shrink:0}
.vt-bc-svg{display:block;width:100%;height:100%;transform:rotate(-90deg)}
.vt-bc-track{fill:none;stroke:#dbe5f5;stroke-width:7}
.vt-bc-arc{fill:none;stroke-width:7;stroke-linecap:butt;stroke-dasharray:0 100;transition:stroke-dasharray .7s cubic-bezier(0.215,0.61,0.355,1)}
.vt-bc-arc.auto{stroke:#2563eb}
.vt-bc-arc.manual{stroke:#16a34a}
.vt-bc-arc.quota{stroke:#d97706}
.vt-bc-mid{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;color:var(--heading)}
.vt-bc-name{font-size:10px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;line-height:1.3;white-space:nowrap}
.vt-bc-sub{font-size:11px;color:var(--muted);line-height:1.3;white-space:nowrap}
.vt-bc-sep{width:1px;height:40px;background:#dbe5f5;align-self:center}
.vt-bc-meta{font-size:11px;color:var(--muted);display:flex;flex-direction:column;gap:1px;line-height:1.3;white-space:nowrap}
.vt-bc-meta strong{color:var(--heading);font-weight:700}
.vt-bc-mlbl{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;margin-right:3px}
@media (max-width:1250px){.vt-bc-sep,.vt-bc-meta{display:none}}

@media (max-width:640px){.vt-brand{grid-template-columns:48px minmax(0,1fr)}.vt-budget{grid-column:1/-1;justify-content:flex-start;gap:10px}.vt-bc-name{display:none}}
.vt-b-fill{height:100%;background:var(--green);border-radius:2px;transition:width .4s}
.vt-b-fill.warn{background:var(--yellow)}.vt-b-fill.crit{background:var(--red)}

/* Toolbar */
.vt-toolbar{display:flex;align-items:center;gap:8px;margin-bottom:10px;flex-wrap:wrap}
.vt-search{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:6px 11px;color:var(--text);font-size:13px;width:190px;outline:none}
.vt-search:focus{border-color:var(--blue)}
.vt-filters{display:flex;gap:4px;flex-wrap:wrap}
.vt-fbtn{padding:4px 10px;border-radius:20px;border:1px solid var(--border);background:var(--surface);font-size:12px;font-weight:500;cursor:pointer;color:var(--muted);display:flex;align-items:center;gap:4px}
.vt-fbtn:hover{border-color:var(--blue);color:var(--blue)}
.vt-fbtn.active{background:var(--blue);border-color:var(--blue);color:#fff}

/* Dashboard categories use the solid Statistics palette. */
#vtpanel-dashboard .vt-fgroup[data-f="infected"]{--filter-color:#d03b3b}
#vtpanel-dashboard .vt-fgroup[data-f="suspicious"]{--filter-color:#d08a00}
#vtpanel-dashboard .vt-fgroup[data-f="clean"]{--filter-color:#2f8f5b}
#vtpanel-dashboard .vt-fgroup[data-f="pending"]{--filter-color:#2563eb}
#vtpanel-dashboard .vt-fgroup:is([data-f="infected"],[data-f="suspicious"],[data-f="clean"],[data-f="pending"]) :is(.vt-fbtn,.vt-fcaret){background-color:var(--filter-color);border-color:var(--filter-color);color:#fff}
#vtpanel-dashboard .vt-fgroup .vt-fbtn.active{box-shadow:inset 0 0 0 2px rgba(0,0,0,.3)}
#vtpanel-dashboard .vt-fgroup .vt-fbtn .vt-dot{background:#fff;box-shadow:none;animation:none;opacity:.85}
#vtpanel-dashboard .vt-fgroup .vt-fcaret{border-left-color:rgba(255,255,255,.35)}
#vtpanel-dashboard .vt-fgroup :is(.vt-fbtn,.vt-fcaret):hover{filter:brightness(.93)}
/* Category buttons that are not the active filter: only the fill 60% transparent; the border stays solid, text and dot darker so they stay readable on the light fill */
#vtpanel-dashboard .vt-fgroup:not(:has(.vt-fbtn.active)) :is(.vt-fbtn,.vt-fcaret){background-color:color-mix(in srgb,var(--filter-color,var(--surface)) 40%,transparent);border-color:var(--filter-color,var(--border));color:color-mix(in srgb,var(--filter-color,var(--muted)) 72%,#000);transition:background-color .15s}
#vtpanel-dashboard .vt-fgroup:not(:has(.vt-fbtn.active)) .vt-fcaret{border-left-color:color-mix(in srgb,var(--filter-color,var(--border)) 45%,transparent)}
#vtpanel-dashboard .vt-fgroup:not(:has(.vt-fbtn.active)) .vt-fbtn .vt-dot{background:color-mix(in srgb,var(--filter-color,var(--muted)) 72%,#000)}
#vtpanel-dashboard .vt-fgroup:not(:has(.vt-fbtn.active)):hover :is(.vt-fbtn,.vt-fcaret){background-color:color-mix(in srgb,var(--filter-color,var(--surface)) 65%,transparent)}
#vt-wrap .vt-queue-add{background-color:#eff6ff!important;background-image:linear-gradient(#93c5fd,#93c5fd)!important;background-repeat:no-repeat!important;background-position:left center!important;background-size:var(--queue-fill,0%) 100%;color:#172554!important;opacity:1;transition:background-size .18s linear;cursor:wait}
#vt-wrap .vt-queue-add.animating{animation:vtQueueAdding 1.2s ease-out both;animation-delay:var(--queue-delay,0ms)}
@keyframes vtQueueAdding{from{background-size:0% 100%}to{background-size:85% 100%}}
#vt-wrap .vt-queue-add.accepted{animation:none;--queue-fill:100%}
.vt-q-controls{display:flex;justify-content:flex-end;gap:3px;margin-top:5px}
.vt-q-controls button{display:inline-flex;align-items:center;justify-content:center;width:23px;height:23px;padding:0;border:1px solid var(--border);border-radius:4px;background:var(--surface);color:var(--text);cursor:pointer;font-size:13px}
.vt-q-controls button:hover:not(:disabled){background:var(--blue-bg);border-color:var(--blue);color:var(--blue)}
.vt-q-controls button:last-child:hover:not(:disabled){background:var(--red-bg);border-color:var(--red);color:var(--red)}
.vt-q-controls button:disabled{opacity:.3;cursor:default}
.vt-q-fs .vt-q-countdown{background:#111;color:#fff}
.vt-q-countdown[hidden]{display:none!important}
.vt-q-countdown{display:table;margin-left:auto;padding:2px 9px;border-radius:999px;background:#2563eb;color:#fff;font-size:15px;font-weight:750;line-height:1.4;font-variant-numeric:tabular-nums;white-space:nowrap}
@media(prefers-reduced-motion:reduce){#vt-wrap .vt-queue-add{transition:none}#vt-wrap .vt-queue-add.animating{animation:none;--queue-fill:35%}}

/* Category button + arrow menu */
.vt-fgroup{position:relative;display:inline-flex}
.vt-fgroup .vt-fbtn{border-top-right-radius:0;border-bottom-right-radius:0;border-right:none}
.vt-fcaret{padding:0 7px;border:1px solid var(--border);border-left:1px solid var(--border);border-radius:0 20px 20px 0;background:var(--surface);color:var(--muted);font-size:10px;cursor:pointer}
.vt-fcaret:hover{color:var(--blue);border-color:var(--blue)}
.vt-fgroup .vt-fbtn.active+.vt-fcaret{background:var(--blue);border-color:var(--blue);color:#fff;border-left-color:rgba(255,255,255,.4)}
.vt-fmenu{display:none;position:absolute;top:calc(100% + 4px);left:0;min-width:170px;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);box-shadow:0 6px 18px rgba(0,0,0,.12);padding:4px;z-index:50}
.vt-fmenu.open{display:block}
.vt-fmenu button{display:block;width:100%;text-align:left;padding:7px 10px;border:none;background:none;border-radius:5px;font-size:13px;color:var(--text);cursor:pointer}
.vt-fmenu button:hover{background:var(--blue-bg);color:var(--blue)}
.vt-dot{width:9px;height:9px;border-radius:50%;flex-shrink:0;display:inline-block}
.dot-r{background:var(--red);box-shadow:0 0 0 2px #fca5a5}
.dot-y{background:#f59e0b;box-shadow:0 0 0 2px #fde68a}
.dot-g{background:var(--green);box-shadow:0 0 0 2px #86efac}
.dot-b{background:var(--blue)}
@keyframes vt-pulse{0%,100%{opacity:1}50%{opacity:.4}}
.dot-r{animation:vt-pulse 1.4s ease-in-out infinite}
.vt-spacer{flex:1}
.vt-btn{padding:6px 12px;border-radius:var(--radius);border:1px solid transparent;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:4px}
.vt-btn:disabled{opacity:.4;cursor:not-allowed}
.vt-btn.primary{background:var(--blue);color:#fff;border-color:var(--blue)}
.vt-btn.primary:hover:not(:disabled){background:#1d4ed8}
.vt-btn.ghost{background:var(--surface);color:var(--muted);border-color:var(--border)}
.vt-btn.ghost:hover:not(:disabled){color:var(--text)}
.vt-btn.danger{background:var(--red-bg);color:var(--red);border-color:var(--red-border)}
.vt-status-txt{font-size:12px;color:var(--muted)}

/* Progress */
.vt-prog-wrap{height:2px;background:var(--border);margin-bottom:1px}
.vt-prog-fill{height:100%;background:var(--blue);transition:width .4s;width:0}
#vt-load-bar{padding:18px 0 14px;text-align:center}
#vt-load-bar.vt-load-done{display:none}
#vt-load-msg{font-size:13px;font-weight:600;color:var(--text);margin-bottom:4px}
#vt-load-sub{font-size:11px;color:var(--muted);margin-bottom:8px;min-height:1.4em}
.vt-load-row{display:flex;align-items:center;gap:8px;max-width:480px;margin:0 auto 6px}
.vt-load-track{height:10px;background:var(--border);border-radius:6px;overflow:hidden;flex:1}
.vt-load-fill{height:100%;background:var(--blue);border-radius:6px;transition:width 1s ease;width:0}
.vt-load-fill.ticking{background:repeating-linear-gradient(-45deg,#2563eb 0 8px,#60a5fa 8px 16px);background-size:22px 22px;animation:vtLdStripe .6s linear infinite}
@keyframes vtLdStripe{to{background-position:22px 0}}
#vt-load-pct{font-size:12px;color:var(--muted);white-space:nowrap;min-width:2.5em;text-align:right}

/* Table */
.vt-tbl-wrap{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.vt-tbl-wrap table{width:100%;border-collapse:collapse}
.vt-tbl-wrap thead th{padding:9px 13px;text-align:left;font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;background:var(--gray-bg);border-bottom:1px solid var(--border);white-space:nowrap}
th.vt-sortable{cursor:pointer;user-select:none}th.vt-sortable:hover{color:var(--blue)}th.vt-sortable::after{content:"";display:inline-block;width:14px;text-align:left}th.vt-sort-asc::after{content:" ↑"}th.vt-sort-desc::after{content:" ↓"}
.vt-tbl-wrap tbody tr{border-bottom:1px solid var(--border);transition:background .1s;border-left:3px solid transparent}
.vt-tbl-wrap tbody tr:last-child{border-bottom:none}
.vt-tbl-wrap tbody tr:hover{background:#fafbfc}
.vt-tbl-wrap tbody tr[data-status=infected]{background:#fff5f5;border-left-color:var(--red)}
.vt-tbl-wrap tbody tr[data-status=infected]:hover{background:#fee2e2}
.vt-tbl-wrap tbody tr[data-status=suspicious]{background:#fffbeb;border-left-color:#f59e0b}
.vt-tbl-wrap tbody tr[data-status=suspicious]:hover{background:#fef3c7}
.vt-tbl-wrap tbody td{padding:9px 13px;vertical-align:middle}

.vt-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;white-space:nowrap}
.vt-badge .vt-dot{width:7px;height:7px;border-radius:50%}
.vt-badge.infected  {background:var(--red-bg);   color:var(--red);   border:1px solid var(--red-border)}
.vt-badge.suspicious{background:var(--yellow-bg);color:var(--yellow);border:1px solid var(--yellow-border)}
.vt-badge.clean     {background:var(--green-bg);  color:var(--green); border:1px solid var(--green-border)}
.vt-badge.pending   {background:var(--blue-bg);   color:var(--blue);  border:1px solid var(--blue-border)}
.vt-badge.nokey{background:#fffbeb;color:#92400e;border:1px solid #fcd34d}
.vt-badge.scanning,.vt-badge.waiting{background:var(--blue-bg);color:var(--blue);border:1px solid var(--blue-border)}
.vt-badge.loading,.vt-badge.unchecked,.vt-badge.error,.vt-badge.ratelimit,.vt-badge.quota_exceeded,.vt-badge.budget_exceeded{background:var(--gray-bg);color:var(--gray);border:1px solid var(--border)}

.vt-domain-name{display:inline-block;max-width:240px;white-space:normal;overflow-wrap:anywhere;word-break:normal;vertical-align:middle;font-weight:600;font-size:13px;color:var(--heading)}
.vt-domain-route{font-size:11px;line-height:1.4;margin-top:3px;color:var(--muted);max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.vt-domain-route a{color:var(--blue)}
.vt-domain-ip{font-size:11px;color:var(--muted);margin-top:1px}
.vt-domain-ip{display:flex;align-items:center;gap:6px;white-space:nowrap}
.vt-ext{display:inline-block;font-size:10px;padding:1px 5px;border-radius:4px;font-weight:600;margin-left:4px;vertical-align:middle;background:#eef1fd;color:#3346b8;border:1px solid #c5cdf3;cursor:help}
.vt-pw-add{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:8px 0}
.vt-pw-add input{flex:0 1 320px;padding:7px 9px;border:1px solid var(--border);border-radius:5px;font:inherit;color:var(--text);background:var(--surface)}

.vt-tools-nav.vt-toc-tabbar{display:flex;flex-wrap:wrap;margin-bottom:16px}
.vt-toc-tabbar>a{position:relative;margin-bottom:-1px;border:1px solid #e2e8f0;border-bottom-color:#cbd5e1;background:#f1f5f9;color:#475569;border-radius:7px 7px 0 0;padding:8px 14px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;text-decoration:none;display:inline-flex;align-items:center;gap:5px;white-space:nowrap}
.vt-toc-tabbar>a:hover{background:#e2e8f0;color:var(--blue)}
.vt-toc-tabbar>a.active{background:#fff;color:var(--blue);border-color:#cbd5e1;border-bottom-color:#fff;border-top:2px solid var(--blue);z-index:1}
.vt-tools-nav-badge{display:inline-flex;align-items:center;justify-content:center;min-width:16px;height:16px;padding:0 4px;border-radius:8px;font-size:10px;font-weight:700;line-height:1}
.vt-tools-nav-badge.orange{background:#fef3c7;color:#d97706}
.vt-tools-nav-badge.red{background:#fee2e2;color:#dc2626}

.vt-vnd-grid{display:flex;flex-direction:column;gap:10px}
.vt-vnd-sites-sum{margin:0 0 12px;padding:8px 12px;border:1px solid var(--border);border-radius:6px;background:var(--surface,#fff);font-size:13px;display:flex;flex-direction:column;gap:4px}
.vt-vnd-jump{color:var(--blue,#1a73e8);cursor:pointer}
.vt-vnd-group{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.vt-vnd-head{display:flex;align-items:center;gap:8px;padding:9px 14px;background:var(--gray-bg);border-bottom:1px solid var(--border);flex-wrap:wrap;row-gap:6px}
.vt-vnd-name{font-weight:700;font-size:15px;color:var(--heading)}
.vt-vnd-head{cursor:pointer;user-select:none}
.vt-vnd-tog{border:none;background:none;cursor:pointer;font-size:18px;line-height:1;width:20px;padding:0;color:var(--muted);transform:rotate(90deg);transition:transform .15s}
.vt-vnd-tog:hover{color:var(--heading)}
.vt-vnd-group.collapsed .vt-vnd-tog{transform:none}
.vt-vnd-group.collapsed>:not(.vt-vnd-head){display:none}
.vt-vnd-group.collapsed>.vt-vnd-head{border-bottom:none;flex-wrap:nowrap;overflow:hidden}
.vt-vnd-group.collapsed .vt-vnd-name,.vt-vnd-group.collapsed .vt-vnd-prog{white-space:nowrap}
.vt-vnd-shutonly{display:none}
.vt-vnd-group.collapsed .vt-vnd-shutonly{display:inline-block}
.vt-vnd-all{padding:3px 10px;font-size:12px}
/* The sites under a vendor are indented, so the vendor name stands out */
.vt-vnd-group>.vt-why-tbl,.vt-vnd-group>.vt-vnd-how{margin-left:28px;width:calc(100% - 28px)}
.vt-vnd-how{font-size:12.5px;line-height:1.5;padding:8px 14px 8px 0;border-bottom:1px solid var(--border);box-sizing:border-box}
.vt-vnd-how-h{font-weight:700;color:var(--heading);display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.vt-vnd-prog{font-weight:600;font-size:11px;color:var(--muted);background:var(--gray-bg);border:1px solid var(--border);border-radius:9px;padding:0 8px}
.vt-vnd-how ol{margin:4px 0 0 18px;padding:0}
.vt-alert-id{display:inline-flex;align-items:center;gap:6px;font-size:11.5px;margin-left:6px;white-space:nowrap}
.vt-alert-id label{display:inline-flex;align-items:center;gap:5px;color:var(--muted)}
.vt-alert-id input{width:130px;padding:2px 6px;border:1px solid var(--border);border-radius:4px;font:12px ui-monospace,monospace;background:var(--surface);color:var(--text)}
.vt-alert-ok{color:#15803d;font-weight:600}
.vt-vnd-cp{display:inline-flex;vertical-align:middle;margin-left:4px;color:var(--muted);opacity:.7}
.vt-vnd-cp:hover{opacity:1;color:var(--blue)}.vt-vnd-cp svg{width:13px;height:13px}.vt-vnd-cp.done{color:#16a34a;opacity:1}
.vt-rt-btn{font-size:11.5px;margin-left:6px;cursor:pointer;white-space:nowrap;color:var(--blue)}
.vt-rt-panel{position:fixed;inset:0;background:rgba(0,0,0,.35);z-index:100000;display:flex;align-items:center;justify-content:center;padding:16px}
.vt-rt-box{background:var(--surface,#fff);border-radius:10px;box-shadow:0 10px 40px rgba(0,0,0,.25);padding:16px 18px;width:min(640px,100%);max-height:90vh;overflow:auto}
.vt-rt-head{display:flex;align-items:center;gap:8px}
.vt-rt-x{cursor:pointer;font-size:18px;line-height:1;color:var(--muted);padding:2px 6px;border-radius:6px}
.vt-rt-x:hover{background:var(--gray-bg,#f3f4f6);color:var(--text)}
.vt-rt-txt{width:100%;box-sizing:border-box;font:13px/1.5 inherit;padding:8px 10px;border:1px solid var(--border);border-radius:6px;resize:vertical;background:var(--surface);color:var(--text)}
.vt-rt-acts{margin-top:10px;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.vt-vnd-how li{margin:2px 0}
.vt-vnd-group>.vt-why-tbl{border-left:3px solid var(--border)}
/* Find box above a tool (Vendors, Stingy Activity log) */
.vt-tool-find{display:flex;align-items:center;gap:10px;margin:0 0 12px;flex-wrap:wrap}
.vt-tool-find input{width:340px;max-width:100%;padding:6px 9px;border:1px solid var(--border);border-radius:6px;font-size:13px;background:var(--surface);color:var(--text)}
mark.vt-hit{background:#fde68a;color:inherit;padding:0 1px;border-radius:2px}
.vt-vnd-cnt{font-size:12px;color:var(--muted);background:var(--border);border-radius:9px;padding:1px 7px;font-weight:600;white-space:nowrap}
.vt-vnd-actions{margin-left:auto;display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.vt-vnd-copy{font-size:11px;font-weight:600;padding:3px 10px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;border-radius:12px;cursor:pointer;white-space:nowrap;transition:background .15s}
.vt-vnd-copy:hover{background:#dbeafe}
.vt-vnd-recheck{display:inline-flex;align-items:center;gap:5px}.vt-vnd-recheck .vt-brand-ico{width:14px;height:14px}
.vt-q-kind .vt-brand-ico{width:12px;height:12px;margin-right:3px;vertical-align:-1px}
.vt-vnd-pill{display:inline-flex;align-items:center;gap:4px;padding:2px 8px 2px 6px;border-radius:10px;font-size:11px;font-weight:600;background:var(--red-bg);color:var(--red);border:1px solid var(--red-border);max-width:260px;overflow-wrap:anywhere}
.vt-vnd-pill.susp{background:#fffbeb;color:#d97706;border-color:#fde68a}
.vt-vnd-pill svg{flex-shrink:0}
.vt-blue-link{color:var(--blue);cursor:pointer;text-decoration:none}
.vt-blue-link:hover{text-decoration:underline}

.vt-fs-tbl.vt-ms-tbl td,.vt-fs-tbl.vt-ms-tbl td:last-child{white-space:normal;color:var(--text);font-family:inherit;word-break:normal}.vt-ms-tbl td:first-child{width:90px}

.vt-domain-age{display:inline-block;font-size:10px;padding:1px 5px;border-radius:4px;font-weight:600;margin-left:4px;vertical-align:middle}
.vt-domain-age.new-30d{background:var(--red-bg);color:var(--red);border:1px solid var(--red-border)}
.vt-domain-age.new-1y{background:var(--yellow-bg);color:var(--yellow);border:1px solid var(--yellow-border)}
.vt-tag{display:inline-block;font-size:10px;padding:1px 5px;border-radius:4px;font-weight:600;margin:1px 1px 0 0;background:var(--red-bg);color:var(--red);border:1px solid var(--red-border)}
.vt-dlinks{display:flex;flex-wrap:nowrap;align-items:center;gap:5px;width:max-content;margin:4px 0 0;white-space:nowrap}
.vt-dlinks>a,.vt-dlinks>button{flex:0 0 auto}

.vt-dlinks a{display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:20px;box-sizing:border-box;font-size:11px;color:var(--blue);text-decoration:none;padding:1px 5px;border:1px solid var(--blue-border);border-radius:4px;background:var(--blue-bg)}
.vt-dlinks a:hover{background:var(--blue);color:#fff}
.vt-dlinks a img{display:block;border-radius:2px}
.vt-dlinks a.done{background:var(--green,#16a34a);border-color:var(--green,#16a34a);color:#fff}

.vt-row-btn{padding:4px 9px;border-radius:5px;border:1px solid var(--border);background:var(--surface);color:var(--muted);font-size:11px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:4px}
.vt-row-btn:hover:not(:disabled){color:var(--blue);border-color:var(--blue-border);background:var(--blue-bg)}
.vt-row-btn:disabled{opacity:.5;cursor:not-allowed}
.vt-spin{display:inline-block;width:10px;height:10px;border:2px solid var(--border);border-top-color:var(--blue);border-radius:50%;animation:vtspin .6s linear infinite}
.vt-empty td{text-align:center;padding:40px;color:var(--muted)}
.vt-stale{font-size:10px;color:var(--yellow);font-weight:600;margin-left:4px}
.vt-status-age{font-size:10px;color:var(--muted);margin-top:2px;line-height:1.3}
.vt-status-age.warn{color:var(--yellow);font-weight:600}
.vt-status-age.old{color:var(--red);font-weight:600}

/* Scan Monitor panel — fixed right, starts at app header height, 50% wide */
.vt-queue{box-sizing:border-box;position:fixed;right:0;top:var(--vt-header-h,56px);width:50vw;max-height:calc(100vh - var(--vt-header-h,56px));
  overflow-y:auto;z-index:900;background:var(--surface);border:1px solid var(--blue-border);border-right:none;
  border-radius:10px 0 0 10px;box-shadow:-4px 0 24px rgba(0,0,0,.13);display:none}
.vt-queue.vt-q-suspended *{animation-play-state:paused!important;transition:none!important}
.vt-queue.vt-q-closing{animation:vtMonitorClose .18s ease-in both;pointer-events:none}
@keyframes vtMonitorClose{to{opacity:0;transform:translateY(-12px)}}
@media(prefers-reduced-motion:reduce){.vt-queue.vt-q-closing{animation:none}}
.vt-queue.vt-q-collapsed{max-height:none;overflow:visible}
.vt-queue.vt-q-collapsed .vt-q-body{display:none}
.vt-q-head{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:9px 48px 9px 13px;background:var(--blue-bg);border-bottom:1px solid var(--blue-border);position:sticky;top:0;z-index:1;cursor:grab;touch-action:none;user-select:none}
.vt-queue.vt-q-floating{right:auto;bottom:auto;z-index:2147483000;border-right:1px solid var(--blue-border);border-radius:10px}

.vt-qopen-btn.vt-qopen-pulse{animation:vtQPulse 1.2s ease-out 2}
@keyframes vtQPulse{0%{box-shadow:0 0 0 0 rgba(37,99,235,.55)}100%{box-shadow:0 0 0 10px rgba(37,99,235,0)}}
.vt-q-dragging .vt-q-head{cursor:grabbing}
.vt-q-dragging,.vt-q-resizing{user-select:none}.vt-q-resizing *{cursor:inherit!important}
.vt-q-head button,.vt-q-head a{cursor:pointer}
.vt-queue.vt-q-collapsed .vt-q-head{border-bottom:none}
.vt-q-title{font-size:12px;font-weight:700;color:var(--blue);text-transform:uppercase;letter-spacing:.4px}
.vt-q-sum{font-size:12px;color:var(--muted)}
.vt-q-close{position:absolute;top:7px;right:9px;margin:0;background:transparent;border:1px solid transparent;border-radius:4px;padding:2px 7px;font-size:15px;line-height:1.3;color:var(--muted);cursor:pointer;flex-shrink:0}
.vt-q-close:hover{background:var(--red-bg);color:var(--red);border-color:var(--red-border)}
.vt-qopen-btn{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border:1px solid var(--blue-border);border-radius:var(--radius);background:var(--blue-bg);color:var(--blue);font-size:12px;font-weight:600;cursor:pointer;white-space:nowrap;margin:4px 0 6px;align-self:center}
.vt-qopen-btn:hover{background:var(--blue);color:#fff;border-color:var(--blue)}
.vt-qopen-btn:hover .vt-dot{box-shadow:none}
.vt-qopen-btn.active{display:inline-flex}
.vt-qopen-cnt{min-width:18px;height:18px;padding:0 5px;border-radius:9px;background:var(--blue);color:#fff;font-size:11px;font-weight:700;line-height:18px;text-align:center;font-variant-numeric:tabular-nums}
.vt-qopen-btn:hover .vt-qopen-cnt{background:#fff;color:var(--blue)}
.vt-q-head .vt-row-btn{margin-left:4px}
.vt-q-body{}
.vt-q-list{}
/* Animated pause bar for VirusTotal's 4 requests/minute limit */
.vt-q-pause{display:none;align-items:center;gap:12px;padding:8px 13px;border-top:1px solid var(--border);background:#fafbff;font-size:12px;color:var(--muted)}
.vt-q-ptrack{flex:0 0 180px;height:8px;border-radius:4px;background:var(--border);overflow:hidden}
.vt-q-pfill{height:100%;width:0;border-radius:4px;transition:width 1s linear;
  background:repeating-linear-gradient(-45deg,#2563eb 0 6px,#60a5fa 6px 12px);background-size:17px 17px;animation:vt-stripes .8s linear infinite}
.vt-q-pfill.limit{background:repeating-linear-gradient(-45deg,#d97706 0 6px,#fbbf24 6px 12px);background-size:17px 17px}
@keyframes vt-stripes{to{background-position:17px 0}}
/* Overlay borders keep row geometry and existing service-color stripes unchanged. */
.vt-q-item::after{content:"";position:absolute;inset:0;border:2px solid transparent;border-radius:4px;pointer-events:none;transition:border-color .12s}
.vt-q-item:hover::after,.vt-q-item:focus-within::after{border-color:#60a5fa}
.vt-q-item[data-queue-moved]::after{animation:vtQueueMoved 1s ease-out both;animation-delay:var(--vt-move-delay,0ms);transition:none}
@keyframes vtQueueMoved{from{border-color:#1e3a8a}to{border-color:transparent}}
@media(prefers-reduced-motion:reduce){.vt-q-item::after{transition:none}.vt-q-item[data-queue-moved]::after{animation:none;border-color:#1e3a8a}}
.vt-q-item{position:relative;display:flex;align-items:center;gap:12px;padding:8px 13px 8px 10px;border-bottom:1px solid var(--border);font-size:13px;border-left:3px solid transparent}
.vt-q-item:last-child{border-bottom:none}
/* Active: blue left bar */
.vt-q-item.queued,.vt-q-item.submit,.vt-q-item.ratewait,.vt-q-item.processing,.vt-q-item.fetch,.vt-q-item.live{border-left-color:var(--blue);background:var(--surface)}
/* Completed: green or red tint */
.vt-q-item.done{background:var(--green-bg);border-left-color:var(--green-border)}
.vt-q-item.failed{background:var(--red-bg);border-left-color:var(--red-border)}
/* Section divider between active queue and completed */
.vt-q-divider{padding:4px 13px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--muted);background:var(--gray-bg);border-bottom:1px solid var(--border);border-top:1px solid var(--border)}
/* File scanner jobs — amber accent */
.vt-q-item.vt-q-fs.running,.vt-q-item.vt-q-fs.queued{border-left-color:#f59e0b;background:#fffbeb}
/* Server-queue items — purple accent */
.vt-q-item.vt-q-srv{border-left-color:#7c3aed;background:#faf5ff}

.vt-q-kind.srv{background:#ede9fe;border-color:#c4b5fd;color:#5b21b6}
.vt-q-kind.fs{background:#fef3c7;border-color:#fcd34d;color:#92400e}
.vt-q-kind.pw{background:#fee2e2;border-color:#fca5a5;color:#991b1b}

.vt-q-kind.geo{background:#cffafe;border-color:#a5f3fc;color:#0e7490}
.vt-q-item.vt-q-pw.running,.vt-q-item.vt-q-pw.queued{border-left-color:#dc2626;background:#fff5f5}
.vt-q-icon{width:26px;text-align:center;flex-shrink:0;font-weight:700;font-size:12px;color:var(--muted)}
.vt-q-icon.ok{color:var(--green)}.vt-q-icon.bad{color:var(--red)}
.vt-q-main{flex:1;min-width:0}
.vt-q-dom{font-weight:600;color:var(--heading)}
.vt-q-kind{white-space:nowrap;display:inline-block;font-size:10px;font-weight:600;padding:1px 5px;border-radius:4px;margin-left:6px;background:var(--gray-bg);border:1px solid var(--border);color:var(--muted);vertical-align:middle}
.vt-q-msg{font-size:12px;color:var(--muted);margin-top:1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.vt-q-steps{display:flex;gap:3px;margin-top:5px}
.vt-q-steps span{font-size:10px;padding:1px 6px;border-radius:10px;background:var(--gray-bg);border:1px solid var(--border);color:var(--muted)}
.vt-q-steps span.done{background:var(--green-bg);border-color:var(--green-border);color:var(--green)}
.vt-q-steps span.on{background:var(--blue);border-color:var(--blue);color:#fff}
.vt-q-steps span.bad{background:var(--red-bg);border-color:var(--red-border);color:var(--red)}
.vt-q-pbar{height:3px;background:var(--border);border-radius:2px;margin-top:5px;overflow:hidden;max-width:260px}
.vt-q-pbar div{height:100%;background:var(--blue);transition:width .4s}
/* Unknown duration (ClamAV scans one file and reports nothing until it is done): a moving stripe, no fake percentage */
.vt-q-pbar.indet div{width:30%!important;animation:vtIndet 1.2s ease-in-out infinite}
@keyframes vtIndet{0%{transform:translateX(-100%)}100%{transform:translateX(340%)}}

.vt-q-item.vt-q-fs .vt-q-pbar div{background:#f59e0b}
.vt-q-right{text-align:right;font-size:12px;color:var(--muted);white-space:nowrap}
.vt-q-right .vt-badge{margin-bottom:2px}
/* A waiting item with move / remove buttons: icon | text | buttons | countdown. The text takes all free width,
   so the site name with its scanner label and the status line stay on one line; buttons and countdown on the right */
.vt-q-item:has(>.vt-q-right>.vt-q-controls){display:grid;grid-template-columns:auto minmax(0,1fr) auto auto;grid-template-rows:auto auto;column-gap:12px;align-items:center}
.vt-q-item:has(>.vt-q-right>.vt-q-controls)>.vt-q-icon{grid-column:1;grid-row:1/-1}
.vt-q-item:has(>.vt-q-right>.vt-q-controls)>.vt-q-main{grid-column:2;grid-row:1/-1}
.vt-q-item:has(>.vt-q-right>.vt-q-controls)>.vt-q-right{display:contents}
.vt-q-right>.vt-q-controls{grid-column:3;grid-row:1/-1;margin-top:0;align-self:center}
.vt-q-item:has(>.vt-q-right>.vt-q-controls)>.vt-q-right>:not(.vt-q-controls){grid-column:4;justify-self:end;text-align:right}
/* Only a countdown (or one badge) next to the buttons: centred in the height of the item too */
.vt-q-right>:first-child:nth-last-child(2):not(.vt-q-controls){grid-row:1/-1;align-self:center}

/* Settings */
.vt-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:20px;max-width:600px;margin-bottom:14px}
.vt-card h3{font-size:14px;font-weight:700;color:var(--heading);margin-bottom:14px;padding-bottom:9px;border-bottom:1px solid var(--border)}
.vt-field{margin-bottom:14px}
.vt-field label{display:block;font-size:11px;font-weight:600;color:var(--muted);margin-bottom:4px;text-transform:uppercase;letter-spacing:.4px}
.vt-field input[type=text],.vt-field input[type=number]{width:100%;padding:8px 11px;border:1px solid var(--border);border-radius:var(--radius);font-size:13px;color:var(--text);outline:none;background:var(--surface);font-family:monospace}
.vt-field input:focus{border-color:var(--blue)}
.vt-field .hint{font-size:11px;color:var(--muted);margin-top:4px}
.vt-save-row{display:flex;align-items:center;gap:10px;margin-top:4px}
.vt-smsg{font-size:12px;font-weight:600;display:none}
.vt-smsg.ok{color:var(--green)}.vt-smsg.err{color:var(--red)}
.vt-key-display{margin-top:8px;padding:8px 11px;background:var(--gray-bg);border:1px solid var(--border);border-radius:var(--radius);font-family:monospace;font-size:12px;color:var(--text);word-break:break-all;display:none}
.vt-key-display .vt-key-label{font-size:10px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px}

/* Notifications */
.vt-n-group{margin:10px 0 12px 26px}
.vt-n-label{font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px}
.vt-check{display:flex;align-items:center;gap:6px;padding:3px 0;font-size:13px;cursor:pointer}
.vt-check .hint{font-size:12px;color:var(--muted)}
.vt-n-email{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:7px 11px;font-size:13px;width:100%;max-width:340px;outline:none}
.vt-n-email:focus{border-color:var(--blue)}
.vt-n-group.hint{color:var(--muted)}
.vt-scan-action{display:inline-flex!important;align-items:center;justify-content:center;gap:7px;min-width:100px;border-radius:4px}.vt-scan-action[aria-busy="true"]{cursor:progress;background:#e8f0ff!important;border-color:#94b7eb!important;color:#2158a8!important;opacity:1}

/* 3D depth — open site row casts a shadow down into the detail tray */
.vt-tbl-wrap tbody tr[data-domain]:not(.vt-fs-row):has(+.vt-fs-row)>td{
  position:relative;z-index:1;
  box-shadow:0 2px 4px -2px rgba(0,0,0,.16);
  border-bottom-color:transparent}
tr.vt-fs-row>td{background:#f3f4f6;border-top:0;padding:10px 13px 12px 50px;
  box-shadow:inset 0 2px 0 rgba(255,255,255,.55)}
@media(max-width:700px){tr.vt-fs-row>td{padding-left:13px}}
.vt-fs{font-size:12.5px;overflow-wrap:anywhere;background:var(--surface);border:1px solid #d7dce3;border-radius:7px;padding:14px;box-shadow:0 2px 5px rgba(17,24,39,.12)}
.vt-fs-row>td{max-width:0} /* the details never make the site table wider than the page */
.vt-why-tbl{table-layout:fixed}
.vt-why-tbl th:nth-child(1){width:22%}.vt-why-tbl th:nth-child(2){width:38%}
.vt-why-tbl td:last-child{white-space:normal;color:inherit}
.vt-why-tbl .vt-why-tip{white-space:normal;overflow-wrap:anywhere}
.vt-why-tbl code{word-break:break-all}
.vt-tbl-wrap tbody tr[data-domain]:has(.vt-why-btn):not(.vt-fs-row){cursor:pointer}
.vt-fs-head{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.vt-fs-head strong{color:var(--heading)}
.vt-fs-head .sp{flex:1}
.vt-fs-head a{cursor:pointer;color:var(--blue);font-weight:600}
.vt-vsince{font-size:10px;color:var(--muted);display:block;margin-top:1px}

@keyframes vtFsMove{to{background-position:28px 0}}
.vt-fs .bad{color:var(--red);font-weight:600}
.vt-fs .good{color:var(--green,#16a34a);font-weight:600}
.vt-fs-tbl{width:100%;border-collapse:collapse;margin-top:8px;font-size:12px;background:var(--surface)}
.vt-fs-tbl th,.vt-fs-tbl td{text-align:left;padding:5px 8px;border:1px solid var(--border);vertical-align:top}
.vt-fs-tbl th{font-size:11px;color:var(--muted);font-weight:600}
.vt-fs-tbl td:first-child{font-family:ui-monospace,Consolas,monospace;word-break:break-all}
.vt-fs-tbl td:last-child{color:var(--red);white-space:nowrap}

.vt-fs-tbl td.vt-fa-cell{color:#202020;white-space:nowrap}.vt-fa-q{margin:4px 0 8px;font-size:12px;color:#202020}.vt-fa-q.ok{color:#15803d}.vt-fa-q.err{color:#b91c1c}

.vt-sw{position:relative;width:36px;height:20px;flex:none}
.vt-sw input{opacity:0;width:0;height:0;position:absolute}
.vt-sw span{position:absolute;inset:0;border-radius:20px;background:#cbd5e1;cursor:pointer;transition:.15s}
.vt-sw span:before{content:"";position:absolute;width:16px;height:16px;left:2px;top:2px;border-radius:50%;background:#fff;transition:.15s}
.vt-sw input:checked+span{background:#16a34a}
.vt-sw input:checked+span:before{transform:translateX(16px)}
.vt-sw input:disabled+span{opacity:.45;cursor:not-allowed}
.vt-fs-note{color:var(--muted);font-size:11.5px;margin-top:6px;line-height:1.45}

tr.vt-grp-r>td{background:#e8edf5;font-size:13px;font-weight:700;padding:8px 12px!important;border-top:2px solid #cbd5e1;color:#1f2937}
tr.vt-grp-c>td{background:#f8fafc;font-size:12.5px;padding:6px 12px!important;cursor:pointer;color:#374151;font-weight:600}
tr.vt-grp-c:hover>td{background:#f1f5f9}
.vt-grp-badge{display:inline-block;font-size:10px;font-weight:600;padding:1px 5px;border-radius:4px;background:#dbeafe;color:#1d4ed8;vertical-align:middle;margin-left:5px}
.vt-grp-login{font-weight:400;color:var(--muted);font-size:11.5px}
.vt-grp-n{font-weight:400;color:var(--muted);font-size:11.5px;margin-left:6px}
.vt-grp-n .bad{color:#b91c1c;font-weight:600}
.vt-grp-caret{display:inline-block;transition:transform .15s;color:var(--muted)}
tr.vt-grp-c.closed .vt-grp-caret{transform:rotate(-90deg)}
.vt-seg{display:inline-flex;border:1px solid var(--border);border-radius:8px;overflow:hidden}
.vt-seg button{all:unset;cursor:pointer;font-size:12px;padding:5px 12px;color:var(--text);border-left:1px solid var(--border)}
.vt-seg button:first-child{border-left:0}
.vt-seg button.on{background:#2563eb;color:#fff}

.vt-tr-tiles{display:flex;gap:12px;flex-wrap:wrap;margin:6px 0 14px}
.vt-tr-grid{display:grid;grid-template-columns:10fr 2fr;gap:16px;align-items:start}
.vt-tr-main{display:flex;flex-direction:column;gap:16px}
.vt-usage{margin-bottom:0}
.vt-us-row{display:flex;gap:14px;flex-wrap:wrap;align-items:flex-start}
.vt-us-col{display:flex;flex-direction:column;gap:14px;flex:1;min-width:200px}
.vt-us-svc{border:1px solid var(--border);border-radius:10px;padding:12px 16px;display:flex;flex-direction:column;gap:10px;min-width:170px}
.vt-us-vt{background:linear-gradient(135deg,#eff6ff 0%,#fff 70%);border-color:#dbe5f5;flex-shrink:0}
.vt-tr-side .vt-us-row{flex-direction:column}
.vt-tr-side .vt-us-col{min-width:0;flex:none;width:100%}
.vt-tr-side .vt-us-vt{flex-shrink:1}
.vt-tr-side .vt-us-vt .vt-us-rings{flex-direction:column;gap:14px;align-items:center;flex-wrap:nowrap}
.vt-tr-legend i.bar{height:10px;border-top:none;border-radius:2px}
.vt-us-head{display:flex;align-items:center;gap:8px;font-size:14px;color:var(--heading)}
.vt-us-head img{border-radius:5px;object-fit:contain}
.vt-us-dot{width:22px;height:22px;border-radius:6px;background:#ede9fe;color:#5b21b6;font-weight:800;font-size:12px;display:inline-flex;align-items:center;justify-content:center}
.vt-us-rings{display:flex;gap:22px;flex-wrap:wrap;align-items:flex-start;flex:1}
.vt-us-cell{display:flex;flex-direction:column;align-items:center;gap:2px;min-width:96px}
.vt-us-wrap{position:relative;width:96px;height:96px}
.vt-us-svg{width:96px;height:96px;transform:rotate(-90deg)}
.vt-us-mid{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:800;color:var(--heading)}
.vt-us-num{height:96px;display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:800;color:var(--heading)}
.vt-us-name{font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;margin-top:4px}
.vt-us-sub{font-size:12px;color:var(--muted);text-align:center}
.vt-us-meta{font-size:12px;color:var(--muted)}
.vt-us-sub strong{color:var(--heading)}
.vt-us-meta strong{color:var(--heading)}
.vt-bc-arc.svc{stroke:#7c3aed}
.vt-tr-tile{border:1px solid var(--border);border-radius:10px;padding:10px 14px 12px;min-width:150px}
.vt-tr-tile .l{display:inline-block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#fff;padding:2px 10px;border-radius:99px;margin-bottom:6px}
.vt-tr-tile .v{font-size:24px;font-weight:800;line-height:1.1}
.vt-tr-tile .d{font-size:12px;color:var(--muted);margin-top:1px}
.vt-tr-tile .d.up{color:#b91c1c}.vt-tr-tile .d.down{color:#15803d}
.vt-tr-legend{display:flex;gap:8px;font-size:12px;color:var(--text);margin-bottom:4px;flex-wrap:wrap;align-items:center}
.vt-tr-legend button{all:unset;cursor:pointer;display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border:1px solid var(--border);border-radius:12px;color:var(--text)}
.vt-tr-legend button:hover{border-color:#9ca3af}
.vt-tr-legend button.off{opacity:.45;text-decoration:line-through}
.vt-tr-legend i{display:inline-block;width:14px;height:0;border-top:2px solid;vertical-align:middle}
.vt-tr-legend i.dash{border-top-style:dashed}
.vt-tr-legend .hint{margin-left:6px}
.vt-tr-chart{position:relative;width:100%}
.vt-tr-chart svg{display:block;width:100%;overflow:visible}
.vt-tr-title{font-size:13px;font-weight:600;margin:16px 0 4px}
.vt-tr-tip{position:fixed;pointer-events:none;background:#fff;border:1px solid var(--border);border-radius:8px;box-shadow:0 4px 16px rgba(0,0,0,.15);padding:8px 10px;font-size:12px;line-height:1.5;display:none;z-index:50;min-width:150px}
.vt-chg-bar{opacity:.33;transition:transform .45s cubic-bezier(.34,1.56,.64,1),opacity .12s}
.vt-chg-bar:hover,.vt-chg-bar.is-hovered{opacity:.85}
.vt-chg-net{display:inline-flex;align-items:center;padding:2px 8px;border:1px solid #cbd5e1;border-radius:999px;background:#f8fafc;color:#64748b;font-size:11px;font-weight:650;line-height:1.5;white-space:nowrap}
.vt-chg-net.positive{background:#ecfdf5;border-color:#a7f3d0;color:#047857}
.vt-chg-net.negative{background:#fef2f2;border-color:#fecaca;color:#b91c1c}
.vt-chg-arr{display:inline-block;vertical-align:-2px;margin-left:3px;flex-shrink:0}
/* Worsened / Improved / 7-day avg and Other scanners: on their own line below the chart title */
.vt-chg-controls{flex-basis:100%;display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:2px}
label.vt-tr-ext{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:500;color:var(--text);cursor:pointer;margin-left:6px;white-space:nowrap}
#vt-tr-bars-legend .vt-chg-ma-key{display:inline-block;width:18px;height:3px;border:0;border-radius:2px;background:linear-gradient(90deg,#059669 0%,#059669 50%,#dc2626 50%,#dc2626 100%)}
#vt-tr-bars svg [data-ma-shape],#vt-chg-end{pointer-events:none}
@media(prefers-reduced-motion:reduce){.vt-chg-bar,#vt-chg-mavg{transition:none!important}}
#vt-chg-mavg{transition:opacity .3s;}
.vt-tr-tip b{display:block;margin-bottom:2px}
.vt-tr-tip .row{display:flex;justify-content:space-between;gap:14px}
.vt-tr-tip i{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:6px}
.vt-tr-table{margin-top:10px;font-size:12px}
.vt-tr-table table{border-collapse:collapse;margin-top:6px}
.vt-tr-table td,.vt-tr-table th{padding:3px 10px;border-bottom:1px solid var(--border);text-align:right}
.vt-tr-table td:first-child,.vt-tr-table th:first-child{text-align:left}

a.vt-row-btn{text-decoration:none;display:inline-block;margin-right:4px}

.vt-why-howto{font-size:12.5px;line-height:1.55;color:#374151;background:#f8fafc;border:1px solid #e5e7eb;border-radius:6px;padding:8px 11px;margin:8px 0}
.vt-why-howto code{font-size:12px}
.vt-why-note{background:#fffbeb;border:1px solid #fcd34d;color:#92400e;border-radius:6px;padding:8px 11px;font-size:12.5px;line-height:1.5;margin:8px 0}
.vt-why-notes-wrap{display:flex;gap:8px;align-items:stretch;margin:8px 0}
.vt-why-notes-wrap .vt-why-note{margin:0;flex:1}
.vt-why-notes-left{flex:1;display:flex;flex-direction:column;gap:8px}
.vt-cal-outer{filter:drop-shadow(0 2px 6px rgba(0,0,0,.12));flex-shrink:0;display:flex;flex-direction:row;gap:8px;align-items:flex-start}
.vt-cal-blue .vt-cal-head,.vt-cal-blue .vt-cal-foot{background:#3b82f6}.vt-cal-wrap{display:flex;flex-direction:column;width:110px;min-width:110px;overflow:hidden;clip-path:polygon(0% 4px,2% 1px,4.5% 0,6% 3px,8% 1px,10% 5px,13% 0,15.5% 2px,17% 0,19.5% 4px,22% 1px,25% 5px,27.5% 0,29% 3px,31.5% 1px,34% 4px,36% 0,38.5% 2px,40% 5px,42.5% 1px,45% 3px,47% 0,49.5% 4px,52% 1px,54% 0,56.5% 3px,59% 1px,61% 4px,63.5% 0,65% 3px,67.5% 1px,70% 5px,72% 0,74.5% 3px,76.5% 1px,79% 4px,81% 0,83.5% 2px,85.5% 1px,88% 4px,90% 0,92.5% 3px,95% 1px,97% 4px,100% 2px,100% 100%,0% 100%)}.vt-cal-head{background:#c0392b;color:#fff;font-size:10px;font-weight:700;padding:5px 8px 4px;text-align:center;line-height:1.3;letter-spacing:.01em;text-transform:uppercase}.vt-cal-body{background:#f5f4f0;padding:6px 10px 10px;text-align:center;display:flex;flex-direction:column;align-items:center}.vt-cal-lbl{font-size:10px;font-weight:600;color:#444;margin-bottom:3px;letter-spacing:-.01em}.vt-cal-day{font-family:'Arial Narrow','Impact',ui-sans-serif,sans-serif;font-size:40px;font-weight:700;color:#1a1a1a;line-height:1;letter-spacing:-.02em}.vt-cal-mon{font-family:'Arial Narrow','Impact',ui-sans-serif,sans-serif;font-size:11px;font-weight:700;letter-spacing:.15em;color:#1a1a1a;margin-top:2px}.vt-cal-foot{background:#c0392b;color:#fff;font-size:10px;font-weight:600;padding:5px 8px;text-align:center;letter-spacing:-.01em;white-space:nowrap}.vt-cal-note{background:#f5f4f0;font-size:10px;color:#555;font-style:italic;text-align:center;padding:4px 8px 6px;line-height:1.4;border-top:1px solid #ddd}.vt-why-steps{margin:10px 0 4px 18px;padding:0;font-size:12.5px;line-height:1.55}
.vt-why-steps li{margin-bottom:5px}
.vt-why-tbl td:first-child{font-family:inherit;font-weight:600}

@keyframes vtLsNeedleSettle{0%{transform:rotate(var(--needle-start))}65%{transform:rotate(var(--needle-over))}80%{transform:rotate(var(--needle-under))}91%{transform:rotate(var(--needle-settle))}100%{transform:rotate(var(--needle-end))}}
@keyframes vtLsNeedleEndStop{0%{transform:rotate(var(--needle-start));animation-timing-function:cubic-bezier(.55,0,1,.55)}56%{transform:rotate(var(--needle-end));animation-timing-function:ease-out}70%{transform:rotate(calc(var(--needle-end) + var(--needle-rebound) * 9deg));animation-timing-function:ease-in}82%{transform:rotate(var(--needle-end));animation-timing-function:ease-out}89%{transform:rotate(calc(var(--needle-end) + var(--needle-rebound) * 3deg));animation-timing-function:ease-in}95%{transform:rotate(var(--needle-end));animation-timing-function:ease-out}98%{transform:rotate(calc(var(--needle-end) + var(--needle-rebound) * .8deg));animation-timing-function:ease-in}100%{transform:rotate(var(--needle-end))}}
@keyframes vtLsEaseOutBounce{0%{transform:rotate(var(--needle-start));animation-timing-function:cubic-bezier(.5,0,1,.65)}52%{transform:rotate(var(--needle-end));animation-timing-function:ease-out}65%{transform:rotate(calc(var(--needle-end) - clamp(0deg,calc((var(--needle-end) - var(--needle-start)) * .08),6.666667deg)));animation-timing-function:ease-in}76%{transform:rotate(var(--needle-end));animation-timing-function:ease-out}84%{transform:rotate(calc(var(--needle-end) - clamp(0deg,calc((var(--needle-end) - var(--needle-start)) * .024),2.0deg)));animation-timing-function:ease-in}91%{transform:rotate(var(--needle-end));animation-timing-function:ease-out}96%{transform:rotate(calc(var(--needle-end) - clamp(0deg,calc((var(--needle-end) - var(--needle-start)) * .0064),0.533333deg)));animation-timing-function:ease-in}100%{transform:rotate(var(--needle-end))}}
@keyframes vtLsEaseOutElastic{0%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.00000000),225deg))}1%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.08735602),225deg))}2%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.20471249),225deg))}3%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.34287401),225deg))}4%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.49289383),225deg))}5%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.64644661),225deg))}6%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.79612482),225deg))}7%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.93565518),225deg))}8%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.06003584),225deg))}9%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.16559811),225deg))}10%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.25000000),225deg))}11%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.31216047),225deg))}12%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.35214510),225deg))}13%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.37101474),225deg))}14%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.37064863),225deg))}15%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.35355339),225deg))}16%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.32266837),225deg))}17%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.28117660),225deg))}18%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.23232912),225deg))}19%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.17928911),225deg))}20%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.12500000),225deg))}21%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.07208076),225deg))}22%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.02274933),225deg))}23%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.97877413),225deg))}24%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.94145223),225deg))}25%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.91161165),225deg))}26%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.88963461),225deg))}27%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.87549791),225deg))}28%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.86882648),225deg))}29%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.86895592),225deg))}30%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.87500000),225deg))}31%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.88591950),225deg))}32%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.90058906),225deg))}33%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.91785925),225deg))}34%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.93661173),225deg))}35%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.95580583),225deg))}36%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.97451560),225deg))}37%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99195690),225deg))}38%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00750448),225deg))}39%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.02069976),225deg))}40%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.03125000),225deg))}41%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.03902006),225deg))}42%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.04401814),225deg))}43%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.04637684),225deg))}44%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.04633108),225deg))}45%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.04419417),225deg))}46%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.04033355),225deg))}47%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.03514707),225deg))}48%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.02904114),225deg))}49%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.02241114),225deg))}50%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.01562500),225deg))}51%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00901010),225deg))}52%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00284367),225deg))}53%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99734677),225deg))}54%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99268153),225deg))}55%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98895146),225deg))}56%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98620433),225deg))}57%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98443724),225deg))}58%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98360331),225deg))}59%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98361949),225deg))}60%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98437500),225deg))}61%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98573994),225deg))}62%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98757363),225deg))}63%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98973241),225deg))}64%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99207647),225deg))}65%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99447573),225deg))}66%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99681445),225deg))}67%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99899461),225deg))}68%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00093806),225deg))}69%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00258747),225deg))}70%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00390625),225deg))}71%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00487751),225deg))}72%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00550227),225deg))}73%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00579711),225deg))}74%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00579138),225deg))}75%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00552427),225deg))}76%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00504169),225deg))}77%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00439338),225deg))}78%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00363014),225deg))}79%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00280139),225deg))}80%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00195312),225deg))}81%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00112626),225deg))}82%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00035546),225deg))}83%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99966835),225deg))}84%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99908519),225deg))}85%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99861893),225deg))}86%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99827554),225deg))}87%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99805465),225deg))}88%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99795041),225deg))}89%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99795244),225deg))}90%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99804688),225deg))}91%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99821749),225deg))}92%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99844670),225deg))}93%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99871655),225deg))}94%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99900956),225deg))}95%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99930947),225deg))}96%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99960181),225deg))}97%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99987433),225deg))}98%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00011726),225deg))}99%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00032343),225deg))}100%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00000000),225deg))}}

.vt-sh-row{display:flex;align-items:center;gap:12px;padding:6px 2px;border-bottom:1px solid var(--border);font-size:12.5px;flex-wrap:wrap}
.vt-sh-row:last-child{border-bottom:none}

.vt-sh-time{color:var(--muted);white-space:nowrap;min-width:150px;font-variant-numeric:tabular-nums}
.vt-sh-time small{font-size:11px}
.vt-sh-what{display:flex;align-items:center;gap:6px;min-width:215px}
.vt-sh-what .vt-badge{min-width:80px;justify-content:center}
.vt-sh-arr{color:var(--muted);font-weight:700}
.vt-sh-text{flex:1;min-width:200px}
.vt-sh-pill{display:inline-flex;align-items:center;justify-content:center;gap:4px;min-width:92px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;background:var(--gray-bg);color:var(--gray);border:1px solid var(--border)}
.vt-sh-pill.bad{background:var(--red-bg);color:var(--red);border-color:var(--red-border)}
.vt-sh-pill.good{background:var(--green-bg);color:var(--green);border-color:var(--green-border)}
.vt-sh-pill.warn{background:var(--yellow-bg);color:var(--yellow);border-color:var(--yellow-border)}
.vt-av-badge{all:unset;cursor:pointer;display:inline-flex;white-space:nowrap;flex-shrink:0;align-items:center;gap:5px;margin-top:3px;padding:1px 8px;border-radius:20px;font-size:10.5px;font-weight:600;background:var(--red-bg);color:var(--red);border:1px dashed var(--red-border)}
.vt-av a{cursor:pointer}
.vt-av{font-size:12.5px;line-height:1.7}
.vt-rev-deny{display:flex;align-items:center;gap:6px;margin-top:4px;font-size:11.5px}
.vt-rev-deny input{flex:1;min-width:180px;padding:3px 7px;border:1px solid var(--border);border-radius:6px;font-size:12px}
.vt-rev-deny a{color:var(--muted);cursor:pointer}
.vt-sh-pill.info{background:var(--blue-bg);color:var(--blue);border-color:var(--blue-border)}
.vt-rev-done{display:block;margin-top:3px}
.vt-rev-pill{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;color:var(--green);background:var(--green-bg);border:1px solid var(--green-border);border-radius:20px;padding:1px 8px;white-space:nowrap}
.vt-rev-actions{display:flex;flex-wrap:wrap;gap:4px;margin-top:3px;font-size:11px;color:var(--muted)}
.vt-rev-actions a{color:var(--blue);cursor:pointer;text-decoration:none}
.vt-rev-actions a:hover{text-decoration:underline}
.vt-rev-confirmed{display:block;margin-top:3px}
.vt-rev-conf-pill{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:700;color:#14532d;background:#bbf7d0;border:1px solid #4ade80;border-radius:20px;padding:1px 8px;white-space:nowrap}
.vt-rev-conf-pill a{color:#166534;font-weight:400;cursor:pointer;text-decoration:none}
.vt-rev-conf-pill a:hover{text-decoration:underline}
.vt-why-tbl tr.asked.confirmed td:first-child::after{content:' \2713 delisting confirmed';font-size:11px}
.vt-why-tbl tr.vt-av-row td{background:var(--gray-bg)}
.vt-why-tbl tr.vt-why-grp td{background:var(--gray-bg);font-weight:700;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:var(--heading);padding-top:8px;padding-bottom:6px;white-space:normal}
.vt-why-tbl tr.vt-why-grp td span{font-weight:400;text-transform:none;letter-spacing:0;color:var(--muted);margin-left:8px}
.vt-why-tbl tr.asked td:first-child::after{content:' \2713';color:var(--green)}
.vt-why-tip{font-size:11px;color:var(--muted);margin-top:2px;line-height:1.35}
#vt-n-opts{margin-left:0}
#vt-n-opts>.vt-btn{margin-left:26px}
.vt-pn-grid{display:grid;grid-template-columns:max-content max-content max-content;gap:6px 14px;align-items:center;margin-top:6px}
.vt-pn-grid .vt-check{margin:0}
.vt-pn-h{font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.4px}
.vt-pn-style{font:inherit;font-size:13px;padding:3px 8px;border:1px solid var(--border);border-radius:6px;background:var(--surface);color:var(--text)}
.vt-pn-test{padding:3px 12px;font-size:12px}
@media(max-width:700px){.vt-pn-grid{grid-template-columns:1fr auto}.vt-pn-grid .vt-check{grid-column:1/-1}.vt-pn-h{display:none}}
#vt-n-opts.off{opacity:.45;pointer-events:none}

/* Settings: primary service, experimental providers, then server scanners. */
#vtpanel-settings{max-width:1440px}
#vtpanel-settings>.vt-card,#vtpanel-settings>.vt-set-group{scroll-margin-top:16px}
#vtpanel-settings>.vt-card.vt-toc{padding:16px 24px}
#vtpanel-settings .vt-card.vt-toc>*{margin-left:0!important}
.vt-toc-title{display:flex;align-items:center;gap:10px;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:10px}
.vt-toc-mode{margin-left:auto;display:inline-flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:13px;font-weight:600;color:#334155;cursor:pointer;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:6px;padding:5px 10px}
.vt-toc-tabbar{display:none;flex-wrap:wrap;align-items:flex-end;gap:2px;border-bottom:1px solid #cbd5e1;padding:0 4px}
.vt-set-tabs .vt-toc-tabbar{display:flex}
.vt-set-tabs .vt-toc-cols{display:none}
.vt-toc-tabbar button{position:relative;margin-bottom:-1px;border:1px solid #e2e8f0;border-bottom-color:#cbd5e1;background:#f1f5f9;color:#475569;border-radius:7px 7px 0 0;padding:8px 14px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit}
.vt-toc-tabbar button:hover{background:#e2e8f0;color:var(--blue)}
.vt-toc-tabbar button.active{background:#fff;color:var(--blue);border-color:#cbd5e1;border-bottom-color:#fff;border-top:2px solid var(--blue);z-index:1}
#vtpanel-settings>.vt-tab-off{display:none!important}
#vtpanel-settings.vt-set-tabs>.vt-set-group{margin-top:16px}
.vt-toc-cols{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);align-items:stretch;gap:18px 18px}
@media(max-width:800px){.vt-toc-cols{grid-auto-flow:row;grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:480px){.vt-toc-cols{grid-template-columns:minmax(0,1fr);grid-auto-rows:auto}}
.vt-toc-col{display:flex;flex-direction:column;gap:7px;min-width:0;box-sizing:border-box;break-inside:avoid;border-left:3px solid var(--border);padding:4px 0 8px 12px}
.vt-toc-section{display:flex;flex-direction:column;gap:7px;break-inside:avoid}.vt-toc-section+.vt-toc-section{margin-top:12px}
.vt-toc-col a{overflow-wrap:anywhere;line-height:1.4;font-size:13px;color:var(--blue);text-decoration:none;cursor:pointer}
.vt-toc-col a:hover{text-decoration:underline}
.vt-toc-col a.vt-toc-grp{font-weight:700;color:var(--heading);font-size:14px;margin-bottom:2px}
.vt-set-group{display:flex;align-items:baseline;gap:12px;margin:30px 0 10px;padding-bottom:6px;border-bottom:2px solid var(--heading)}
.vt-set-group h2{margin:0;font-size:22px;font-weight:700;color:var(--heading)}
.vt-set-group span{font-size:13px;color:var(--muted)}
.vt-set-group .vt-totop{margin-left:auto}
.vt-totop{font-size:12px;font-weight:600;color:var(--blue);text-decoration:none;cursor:pointer;white-space:nowrap}
.vt-totop:hover{text-decoration:underline}
#vtpanel-settings .vt-card>.vt-totop-row{display:flex;justify-content:flex-end;margin-top:12px}
@keyframes vtTocHit{0%{box-shadow:0 0 0 3px #2563eb}100%{box-shadow:0 0 0 3px transparent}}
.vt-toc-hit{animation:vtTocHit 1.6s ease-out}
.vt-stats-info{margin-top:10px}
.vt-fs-tbl.vt-stats-tbl td,.vt-fs-tbl.vt-stats-tbl td:last-child{white-space:normal;font-family:inherit;color:var(--text)}.vt-stats-tbl td:first-child{width:160px;font-weight:600}

#vtpanel-settings>.vt-card{max-width:none;padding:24px}
#vtpanel-settings .vt-field label{font-size:12px;text-transform:none;letter-spacing:0;color:var(--text)}
#vtpanel-settings .vt-field input{font-family:inherit}
#vtpanel-settings .hint{font-size:12px;line-height:1.5;color:var(--muted)}
#vtpanel-settings .vt-save-row{flex-wrap:wrap;gap:10px;margin-top:16px}
#vtpanel-settings .vt-save-row button{white-space:nowrap;flex-shrink:0}
/* Settings: clear section names, the section's content indented below them */
#vtpanel-settings .vt-card>h3,#vtpanel-settings .vt-settings-title h3{font-size:18px;font-weight:700;color:var(--heading);border-left:4px solid #2563eb;padding:2px 0 2px 10px;line-height:1.3}
#vtpanel-settings .vt-card>h3{border-bottom:0;margin-bottom:14px}
#vtpanel-settings .vt-settings-title{border-bottom:1px solid var(--border);padding-bottom:9px}
#vtpanel-settings .vt-card>*:not(h3):not(.vt-settings-title){margin-left:5em}
@media (max-width:900px){#vtpanel-settings .vt-card>*:not(h3):not(.vt-settings-title){margin-left:1.5em}}
.vt-settings-title{display:flex;align-items:center;gap:10px;margin-bottom:14px}
.vt-settings-title h3{margin:0}
.vt-settings-title .hint{margin-left:auto}
.vt-settings-main{border-left:3px solid var(--blue)}
.vt-settings-numbers{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:16px;margin-top:20px}
.vt-settings-numbers .vt-field{grid-column:span 2}
.vt-settings-numbers .vt-field.wide{grid-column:span 6}
.vt-settings-numbers .vt-field{min-width:0;margin:0}
.vt-settings-usage{margin-top:18px;padding-top:12px;border-top:1px solid var(--border);font-size:12px}
.vt-usage-heading{display:flex;align-items:center;justify-content:space-between;gap:8px}
.vt-usage-heading{margin-bottom:10px}
.vt-usage-heading>span{color:var(--muted)}
.vt-settings-experimental{border-color:var(--yellow-border);border-left:3px solid var(--yellow)}
.vt-experimental-tag{font-size:11px;font-weight:600;color:#92400e;background:var(--yellow-bg);border:1px solid var(--yellow-border);padding:3px 8px;border-radius:4px}
.vt-provider{display:grid;grid-template-columns:1fr auto;gap:8px 16px;align-items:center;padding:14px 0;border-top:1px solid var(--border)}
.vt-provider .vt-radio{margin:0}
.vt-provider .hint{grid-column:1/-1}
.vt-rate{display:flex;gap:7px;align-items:center;font-size:12px;color:var(--muted);white-space:nowrap}
.vt-rate input{width:58px;padding:7px;border:1px solid var(--border);border-radius:5px;font:inherit;color:var(--text);background:var(--surface)}

#vtpanel-settings input:focus-visible{outline:2px solid var(--blue);outline-offset:2px}
@media(max-width:850px){.vt-settings-numbers .vt-field{grid-column:span 4}}
@media(max-width:560px){.vt-settings-numbers .vt-field{grid-column:span 6}}
/* ── Tools tab ───────────────────────────────────────────────── */
/* Badge on tab label */
.vt-tab-badge{display:inline-flex;align-items:center;justify-content:center;min-width:17px;height:17px;border-radius:9px;background:var(--red);color:#fff;font-size:10px;font-weight:800;padding:0 4px;margin-left:5px;vertical-align:-2px;line-height:17px}
/* Tool cards grid: responsive, 240 px minimum per card */
.vt-tools-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px;margin-bottom:24px}

.vt-q-busy{display:inline-block;font-size:17px;line-height:1;animation:vtQBusy 2s ease-in-out infinite}
@keyframes vtQBusy{0%,40%{transform:rotate(0)}50%,90%{transform:rotate(180deg)}100%{transform:rotate(360deg)}}
@media(prefers-reduced-motion:reduce){.vt-q-busy{animation:none}}

.vt-tool-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:16px 18px;cursor:pointer;transition:border-color .15s,box-shadow .15s;display:flex;flex-direction:column;gap:10px;border-left:4px solid transparent}
.vt-tool-card:hover{border-color:var(--blue-border);box-shadow:0 2px 8px rgba(37,99,235,.08)}
.vt-tool-card.active,.vt-tool-card:focus-visible{border-color:var(--blue);border-left-color:var(--blue);box-shadow:0 2px 14px rgba(37,99,235,.13);outline:none}
.vt-tool-card.alert{border-left-color:var(--red)}
.vt-tool-card.alert:hover,.vt-tool-card.alert.active{border-color:var(--red-border);box-shadow:0 2px 8px rgba(220,38,38,.1)}
.vt-tool-top{display:flex;gap:16px;align-items:flex-start}
.vt-tool-icon{width:52px;height:52px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.vt-tool-info{flex:1;min-width:0}
.vt-tool-title{font-size:14px;font-weight:700;color:var(--heading);display:flex;align-items:center;gap:7px;flex-wrap:wrap;line-height:1.3}
.vt-tool-badge{font-size:10px;font-weight:700;padding:1px 7px;border-radius:10px;white-space:nowrap}
.vt-tool-badge.red{background:var(--red-bg);color:var(--red);border:1px solid var(--red-border)}
.vt-tool-badge.orange{background:var(--yellow-bg);color:var(--yellow);border:1px solid var(--yellow-border)}

.vt-tool-badge.purple{background:#fdf4ff;color:#9333ea;border:1px solid #e9d5ff}
.vt-tools-nav-badge.purple{background:#fdf4ff;color:#9333ea}
.vt-tool-desc{font-size:12px;color:var(--muted);line-height:1.5;margin-top:4px}
.vt-tool-open{font-size:12px;font-weight:600;color:var(--blue);text-align:right;padding-top:4px;margin-top:auto}
.vt-tool-card.active .vt-tool-open,.vt-tool-card:hover .vt-tool-open{color:#1d4ed8}
/* Back link + section heading when a tool is open */
/* Show/hide tool sections */
.vt-tool-section{display:none}.vt-tool-section.active{display:block}
/* A tool page: its big icon floats top left; title, explanation and search bar sit to its right, the lists start below it */
.vt-tool-hero{float:left;width:8em;height:8em;margin:0 20px 10px 0}
.vt-tool-hero svg{width:8em;height:8em;stroke-width:1.5;display:block}

.vt-tool-host::after{content:"";display:block;clear:both}
.vt-tool-host>h3{display:flow-root}
.vt-tool-host .vt-tbl-wrap,#vt-vnd-box,#vt-log-pre{clear:left}
@media(max-width:800px){.vt-tool-hero,.vt-tool-hero svg{width:4em;height:4em}}

/* Settings: no text lighter than rgb(32,32,32) */
#vtpanel-settings{--muted:#202020;color:#202020}
#vtpanel-settings .hint,#vtpanel-settings label,#vtpanel-settings .vt-sl-name span,#vtpanel-settings .vt-sl-part.manual .vt-sl-name span,
#vtpanel-settings .vt-av-title small,#vtpanel-settings .vt-av-calls,#vtpanel-settings .vt-rate,#vtpanel-settings .vt-sl-scale,
#vtpanel-settings .vt-qs-today .parts,#vtpanel-settings .vt-gsb-key,#vtpanel-settings .vt-usage-heading>span{color:#202020}
/* Online services: each in its own tinted block with a large logo */
.vt-brand-ico.lg{width:32px;height:32px;border-radius:7px}
.vt-svc-head{padding:10px 14px;border-radius:9px;border:1px solid #c7d2fe;background:#eef2ff}
.vt-svc-head h3{font-size:17px}
.vt-provider-list .vt-provider.vt-svc{border:1px solid var(--border);border-radius:9px;padding:14px 16px;margin-top:12px}
.vt-svc.avg{background:#eef5fc;border-color:#bfd7f0}
.vt-svc.avast{background:#fff4ec;border-color:#fcd2b3}
.vt-svc.google{background:#f0f6ff;border-color:#c6dafc}
.vt-svc .vt-av-title strong{font-size:15px;gap:10px}
.vt-key-state{display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;border-radius:20px;padding:2px 10px;white-space:nowrap}
.vt-key-state:empty{display:none}
.vt-key-state.ok{color:#14532d;background:#dcfce7;border:1px solid #86efac}
.vt-key-state.ok::before{content:'\2713';font-weight:800;color:#16a34a}
.vt-key-state.bad{color:#7f1d1d;background:#fee2e2;border:1px solid #fca5a5}
.vt-key-state.bad::before{content:'\2717';font-weight:800;color:#dc2626}
.vt-key-state.off{color:#202020;background:#f3f4f6;border:1px solid var(--border)}
/* Brand favicons next to scanner names */
.vt-brand-ico{width:20px;height:20px;flex-shrink:0;border-radius:4px;vertical-align:middle;object-fit:contain}
.vt-brand-ico-btn{width:14px;height:14px;border-radius:3px;vertical-align:middle;margin-right:4px;flex-shrink:0;object-fit:contain}
.vt-provider .vt-radio strong,.vt-settings-title h3{display:inline-flex;align-items:center;gap:7px}
/* VirusTotal daily budget: two sliders, each with its name inside, coloured ranges and today's usage (orange) */
.vt-qs-today{display:flex;align-items:baseline;flex-wrap:wrap;gap:4px 14px;margin:2px 0 14px}
.vt-qs-today .big{font-size:26px;font-weight:700;color:var(--heading);font-variant-numeric:tabular-nums;line-height:1}
.vt-qs-today .lbl{font-size:13px;color:var(--text)}
.vt-qs-today .parts{font-size:12px;color:var(--muted);display:inline-flex;gap:14px;flex-wrap:wrap}
.vt-qs-today .parts>span{display:inline-flex;align-items:center;gap:5px}
.vt-qs-today .parts strong{color:var(--text);font-variant-numeric:tabular-nums}
.vt-sl{position:relative;height:44px;margin:0 10px;touch-action:none;user-select:none}
.vt-sl-track{position:absolute;inset:0;border-radius:8px;overflow:hidden;cursor:pointer;border:1px solid var(--border);
  background:repeating-linear-gradient(135deg,#f3f4f6 0 6px,#e9ebef 6px 12px)}
.vt-sl-part{position:absolute;top:0;bottom:0;left:0;overflow:hidden}
.vt-sl-part.auto{background:#dbeafe}
.vt-sl-part.manual{background:#ede9fe;border-left:1px solid #c4b5fd}
.vt-sl-used{position:absolute;left:0;bottom:0;height:7px;background:#f59e0b;max-width:100%}
.vt-sl-used.on{min-width:3px}
.vt-sl-name{position:absolute;left:10px;top:5px;right:6px;display:flex;flex-direction:column;line-height:1.15;white-space:nowrap;overflow:hidden;pointer-events:none}
.vt-sl-name span{font-size:10.5px;text-transform:uppercase;letter-spacing:.4px;color:#1e40af;text-overflow:ellipsis;overflow:hidden}
.vt-sl-part.manual .vt-sl-name span{color:#5b21b6}
.vt-sl-part .vt-sl-name span{text-transform:none;letter-spacing:0;font-size:11.5px;font-weight:600}
.vt-sl-part.manual .vt-sl-name{left:10px}
.vt-sl-name strong{font-size:14px;color:var(--heading);font-variant-numeric:tabular-nums}
.vt-sl-knob{position:absolute;top:-6px;width:6px;height:56px;margin-left:-3px;border-radius:3px;background:#111827;box-shadow:0 0 0 2px #fff,0 1px 4px rgba(0,0,0,.35);cursor:ew-resize;outline:none}
.vt-sl-knob:focus-visible,.vt-sl-knob.drag{box-shadow:0 0 0 2px #fff,0 0 0 5px rgba(37,99,235,.35)}
.vt-sl-scale{position:relative;height:15px;margin:8px 10px 16px;font-size:10.5px;color:var(--muted);font-variant-numeric:tabular-nums}
.vt-sl-scale span{position:absolute;transform:translateX(-50%);white-space:nowrap}
.vt-sl-scale span:first-child{transform:none}.vt-sl-scale span:last-child{transform:translateX(-100%)}
.vt-qs-legend{display:flex;flex-wrap:wrap;align-items:center;gap:8px 22px;font-size:12px}
.vt-qs-legend>span,.vt-qs-legend>label{display:inline-flex;align-items:center;gap:6px;color:var(--muted)}
.vt-qs-legend input{width:78px;padding:5px 7px;border:1px solid var(--border);border-radius:5px;font:inherit;color:var(--text);background:var(--surface)}
.vt-qs-legend input#vt-s-manual-pct{width:56px}
.vt-qs-sw{width:11px;height:11px;border-radius:3px;display:inline-block;flex-shrink:0}
.vt-qs-sw.auto{background:#dbeafe;border:1px solid var(--blue-border)}
.vt-qs-sw.manual{background:#ede9fe;border:1px solid #c4b5fd}
.vt-qs-sw.free{background:repeating-linear-gradient(135deg,#f3f4f6 0 3px,#dde0e6 3px 6px);border:1px solid var(--border)}
.vt-qs-sw.used{background:#f59e0b}
/* AVG / Avast: one below the other */
.vt-provider-list{display:flex;flex-direction:column;margin-top:14px}
.vt-av-off{margin-top:12px;padding:0 16px}
.vt-provider-list .vt-provider{grid-template-columns:1fr auto auto}
.vt-av-title{display:flex;flex-direction:column;gap:2px}
.vt-av-title small{font-weight:400;color:var(--muted);font-size:12px}
.vt-av-calls{font-size:12px;color:var(--muted);white-space:nowrap}
.vt-gsb-help summary{cursor:pointer;font-size:13px}
.vt-gsb-key{grid-column:1/-1;display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-size:12px;color:var(--muted)}
.vt-gsb-key input{flex:0 1 380px;padding:7px 9px;border:1px solid var(--border);border-radius:5px;font:inherit;font-family:monospace;color:var(--text);background:var(--surface)}
.vt-av-badge.stale{opacity:.6;border-style:dotted}
.vt-av-calls strong{font-size:16px;color:var(--heading);font-variant-numeric:tabular-nums;margin-right:4px}
@media(max-width:560px){#vtpanel-settings>.vt-card{padding:16px}.vt-settings-numbers{gap:14px}.vt-settings-title{flex-wrap:wrap}.vt-settings-title .hint{margin-left:0}}

/* Status-change events feed */
.vt-ev-wrap{margin-top:14px}
.vt-ev-row{display:flex;align-items:center;gap:12px;padding:7px 2px;border-bottom:1px solid var(--border);font-size:13px;flex-wrap:wrap}
.vt-ev-row:last-of-type{border-bottom:none}
.vt-ev-time{color:var(--muted);white-space:nowrap;flex-shrink:0;min-width:150px;font-variant-numeric:tabular-nums}
.vt-ev-time small{font-size:11px}
.vt-ev-domain{font-weight:600;flex:1;min-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--heading)}
.vt-ev-domain a{color:inherit;text-decoration:none}
.vt-ev-domain a:hover{text-decoration:underline}
.vt-ev-change{display:flex;align-items:center;gap:6px;flex-shrink:0}
.vt-ev-change .vt-badge{min-width:92px;justify-content:center}
.vt-ev-arrow{display:inline-flex;align-items:center;flex-shrink:0}
.vt-ev-arrow svg{width:22px;height:14px;display:block}
.vt-ev-change .vt-badge.gone{background:var(--gray-bg);color:var(--gray);border:1px dashed var(--gray)}

/* Radio options */
.vt-radio{display:flex;align-items:flex-start;gap:10px;padding:8px 0;cursor:pointer;font-size:13px}
.vt-radio input{margin-top:3px;flex-shrink:0} /* a long text next to it must not squeeze the box */
.vt-radio .hint{font-size:12px;color:var(--muted)}

/* Toasts */
.vt-toasts{position:fixed;bottom:20px;right:20px;display:flex;flex-direction:column;gap:6px;z-index:9999;pointer-events:none}
.vt-toast{background:#fff;border:1px solid #dde1e7;border-radius:var(--radius);padding:10px 14px;font-size:13px;animation:vt-tin .2s ease;max-width:320px;box-shadow:0 4px 16px rgba(0,0,0,.18);line-height:1.4}
.vt-toast.ok  {background:#f0fdf4;border-color:#86efac;color:#166534}
.vt-toast.err {background:#fef2f2;border-color:#fca5a5;color:#991b1b}
.vt-toast.info{background:#eff6ff;border-color:#93c5fd;color:#1e40af}
.vt-toast.warn{background:#fffbeb;border-color:#fcd34d;color:#92400e}
@keyframes vtspin{to{transform:rotate(360deg)}}
@keyframes vt-tin{from{transform:translateX(16px);opacity:0}to{transform:translateX(0);opacity:1}}
/* Collapsible sections in details panel */
@keyframes vtSlideDown{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:translateY(0)}}
.vt-collapsible{margin-top:10px;background:#f1f3f5;border-radius:7px}
.vt-collapsible>summary{cursor:pointer;font-size:13px;font-weight:600;padding:7px 10px;user-select:none;list-style:none;display:flex;align-items:center;gap:10px;background:#eceff2;border:1px solid #d5dbe2;border-radius:6px;transition:background .15s}
.vt-collapsible>summary:hover{background:#e9eef6}
.vt-collapsible[open]>summary{border-bottom-left-radius:0;border-bottom-right-radius:0;border-bottom-color:transparent}
.vt-collapsible>summary::-webkit-details-marker{display:none}
/* A fixed square keeps the chevron's pivot at its geometric centre. */
.vt-collapsible>summary::before{content:'';display:inline-block;width:16px;height:16px;flex:0 0 16px;vertical-align:middle;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M5 2 L11 8 L5 14' fill='none' stroke='%23475569' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center/16px 16px no-repeat;transform:rotate(0deg);transform-origin:8px 8px;transform-box:border-box;transition:transform .2s ease-out}

@media(prefers-reduced-motion:reduce){.vt-collapsible>summary::before{transition:none}}

.vt-collapsible[open]>summary::before{transform:rotate(90deg)}
.vt-collapsible>:not(summary){border:1px solid var(--border);border-top:none;border-radius:0 0 6px 6px;padding:12px;background:#f1f3f5}

/* ── Responsive: phone / narrow viewport ─────────────────────── */
@media(max-width:700px){
  /* Table wrapper: allow horizontal scroll as fallback */
  .vt-tbl-wrap{overflow-x:auto}
  /* Narrow the Status column, hide Last scan (4th column) */
  #vt-thead-main th:nth-child(1){width:150px!important}
  #vt-thead-main th:nth-child(3){width:95px!important}
  #vt-thead-main th:nth-child(4),
  #vt-tbody td:nth-child(4){display:none}
  /* Shrink the score bar min-width */
  .vt-sbar{min-width:30px}
  /* Compact the toolbar */
  .vt-search{width:130px}
  .vt-toolbar{gap:6px}
  /* Tabs: horizontal scroll instead of wrap */
  .vt-tabs{overflow-x:auto;flex-wrap:nowrap;scrollbar-width:none;-webkit-overflow-scrolling:touch}
  .vt-tabs::-webkit-scrollbar{display:none}
  /* Scan monitor panel: full width on mobile */
  .vt-queue{width:100vw;border-right:none;border-radius:10px 10px 0 0;top:auto;bottom:0;max-height:60vh}
}
@media(max-width:480px){
  /* Further narrow Status */
  #vt-thead-main th:nth-child(1){width:120px!important}
  
  /* Domain links: hide rarely-used icons, keep site link + VT */
  .vt-dlinks{gap:3px}
}

@keyframes vt-dbs-flow{to{background-position:120px 0}}

/* Keep expanded panels neutral, independent of site verdict/hover colours. */
tr.vt-fs-row>td,.vt-fs-row .vt-fs{background:#efefef!important;color:#1f2937}

.vt-review-count{display:inline-flex;align-items:center;gap:6px;color:#b91c1c;font-size:12px;font-weight:600;white-space:nowrap}.vt-review-circle{display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:22px;padding:0 4px;box-sizing:border-box;border-radius:50%;background:#c1322c;color:#fff;font-size:11px;font-weight:700}.vt-why-btn .vt-review-count{margin-left:auto;flex:0 0 auto}.vt-why-btn .vt-review-count>span:last-child{display:none}
.vt-why-btn{display:flex;flex-wrap:nowrap;align-items:center;gap:4px;box-sizing:border-box;width:210px;min-width:210px;max-width:210px;margin-top:1px;padding:2px 5px;border:1px solid var(--border);border-radius:5px;background:var(--surface);color:var(--muted);font:inherit;font-size:10px;cursor:pointer;white-space:nowrap}.vt-why-btn>b{display:block;flex:0 0 6.5em;width:6.5em;overflow:hidden;text-overflow:ellipsis;text-align:left}.vt-why-btn .vt-badge{font-size:10px;padding:2px 4px}.vt-why-btn:hover,.vt-why-btn.open{border-color:var(--blue)}

.vt-tool-find select{max-width:100%;padding:6px;border:1px solid var(--border);border-radius:5px}

.vt-fs .vt-btn.primary{background:#efefef;color:#242424;border:1px solid #e4e4e4;border-bottom-color:#b9b9b9;box-shadow:0 1px 0 #bbb}.vt-fs .vt-btn.primary:hover:not(:disabled){background:#e4e4e4;border-color:#aaa}.vt-fs .vt-btn.primary:disabled{color:#777;background:#efefef}
#vtpanel-settings{--vt-settings-indent:5em}#vtpanel-settings>.vt-card:not(.vt-toc)>*:not(h3):not(.vt-settings-title){margin-left:var(--vt-settings-indent)!important}#vtpanel-settings button.vt-btn{background:#efefef;color:var(--text);border:1px solid #d3d5d8;box-shadow:0 1px 0 #b8bbc0}#vtpanel-settings button.vt-btn:hover:not(:disabled){background:#e5e7eb}#vtpanel-settings button.vt-btn[onclick="vtSaveSettings()"],#vtpanel-settings button.vt-btn[onclick="vtSaveSettings()"]:hover:not(:disabled){background:var(--blue);color:#fff;border-color:var(--blue);box-shadow:none}@media(max-width:900px){#vtpanel-settings{--vt-settings-indent:1.5em}}

@keyframes vtNatPulse{50%{box-shadow:0 0 0 6px rgba(22,163,74,0)}}

.vt-nat-opt{display:flex;flex-direction:column;gap:6px;padding:12px 14px;border:1px solid var(--border);border-radius:10px;background:#fff;margin:0}

#vtpanel-settings #vt-set-dbscanner>*:not(h3){margin-left:var(--vt-settings-indent)!important}#vt-set-dbscanner .vt-tbl-wrap{overflow-x:auto}

tr.vt-focus-hidden{display:none!important}

.vt-sig-src-row{border-top:1px solid var(--border);padding:10px 0}
.vt-sig-src-row:first-of-type{border-top:0;padding-top:0}

.vt-sig-src-row dl{display:grid;grid-template-columns:auto 1fr;gap:2px 8px;margin:6px 0 0;color:#4b5563}
.vt-sig-src-row dt{color:#6b7280}.vt-sig-src-row dd{margin:0}

.vt-fs-tbl td:first-child{min-width:12ch}

.vt-tool-card{position:relative;overflow:hidden}
.vt-tool-prog{position:absolute;left:0;right:0;bottom:0;height:4px;background:#e5e7eb}
.vt-tool-prog>i{display:block;height:100%;width:0;background:linear-gradient(90deg,#7c3aed,#2563eb);transition:width .6s ease}
.vt-tool-prog.indet>i{width:35%;animation:vtToolIndet 1.4s ease-in-out infinite}
@keyframes vtToolIndet{0%{transform:translateX(-100%)}100%{transform:translateX(290%)}}
@media (prefers-reduced-motion:reduce){.vt-tool-prog.indet>i{animation:none;width:100%;opacity:.5}}

@container (max-width:420px){.vt-flist-acts{margin-left:0;text-align:left;flex-basis:100%}}

@keyframes vtPieLegend{from{opacity:0;transform:translateX(-6px)}to{opacity:1;transform:none}}

@keyframes vtPieSweep{from{stroke-dasharray:0 400}to{stroke-dasharray:var(--len) 400}}

/* Domain names wrap only after a dot; dates and numbers do not wrap */
.vt-dn-part{white-space:nowrap}

@keyframes vtPieLabel{from{opacity:0}to{opacity:1}}

/* A search word carried over from another tool: red, flashing twice for attention */
.vt-carried{color:#b91c1c!important;font-weight:600;animation:vtCarry .6s ease-in-out 3}
@keyframes vtCarry{50%{opacity:.25}}
@media (prefers-reduced-motion:reduce){.vt-carried{animation:none}}

tbody input[type=checkbox]{user-select:none}

/* Website names in every list: always 14px */
.vt-domain-name,
.vt-vnd-site-sum>strong,td>a.vt-blue-link,.vt-q-dom{font-size:14px!important}

/* Scan Monitor head: overall progress fills the background in a darker pastel blue */
@property --qp{syntax:'<percentage>';inherits:false;initial-value:0%}
#vt-queue .vt-q-head{background:linear-gradient(90deg,#bfdbfe 0,#bfdbfe var(--qp),var(--blue-bg) var(--qp),var(--blue-bg) 100%);transition:--qp .6s ease-out}
@media (prefers-reduced-motion:reduce){#vt-queue .vt-q-head{transition:none}}
/* Scan Monitor: collapse button left of close; queue progress also fills the Scan Monitor button */
.vt-q-close.vt-q-min{right:38px;font-weight:700}
.vt-q-head{padding-right:72px}
.vt-qopen-btn{background-image:linear-gradient(90deg,#bfdbfe 0,#bfdbfe var(--qp),transparent var(--qp));transition:--qp .6s ease-out}

@property --qp{syntax:'<percentage>';inherits:false;initial-value:0%}

/* Settings search */
.vt-set-search{display:inline-flex;align-items:center;gap:8px;margin-left:auto;text-transform:none;letter-spacing:0;font-weight:400}
.vt-set-search input{width:260px;font-size:13px}
.vt-set-search .hint{font-size:12px;white-space:nowrap}
.vt-toc-title .vt-set-search+.vt-toc-mode{margin-left:10px}
#vtpanel-settings.vt-set-searching>.vt-tab-off{display:block!important}
#vtpanel-settings.vt-set-searching>.vt-search-off{display:none!important}
#vtpanel-settings.vt-set-searching .vt-totop-row{display:none}
.vt-set-hit{background:#fef9c3;box-shadow:0 0 0 3px #fef9c3;border-radius:4px}
/* Indented sections only in the one-page index view; tabs use the full width */
#vtpanel-settings.vt-set-tabs{--vt-settings-indent:0}

.vt-sig-src-row dl{grid-template-columns:1fr;gap:0}
.vt-sig-src-row dt{font-size:11px;text-transform:uppercase;letter-spacing:.03em;margin-top:6px}
.vt-sig-src-row dd{color:#1f2937}
#vtpanel-dashboard{font-size:calc(1em + 1px)}
</style>
<script>
// Dashboard: every text size 1px larger. Each px font-size rule above gets a copy that only applies inside the
// dashboard panel, so the other tabs keep their sizes and the proportions between texts stay the same.
(function(){
  const own=document.currentScript.previousElementSibling?.sheet;if(!own)return;
  const P='#vtpanel-dashboard',out=[];
  const scope=sel=>sel.split(/,(?![^()]*\))/).map(x=>x.trim()).filter(x=>x&&!/^(html|body|:root)\b/.test(x)&&!/#vtpanel-(?!dashboard)/.test(x)).map(x=>x.includes(P)?x:P+' '+x).join(',');
  const walk=(rules,acc)=>{for(const r of rules){
    if(r.type===1){const m=/^(\d+(?:\.\d+)?)px$/.exec(r.style.getPropertyValue('font-size'));if(!m)continue;const sel=scope(r.selectorText);
      if(sel)acc.push(sel+'{font-size:'+(parseFloat(m[1])+1)+'px'+(r.style.getPropertyPriority('font-size')?' !important':'')+'}');}
    else if(r.type===4){const inner=[];walk(r.cssRules,inner);if(inner.length)acc.push('@media '+r.conditionText+'{'+inner.join('')+'}');}
  }};
  try{walk(own.cssRules,out);}catch(e){return;}
  const st=document.createElement('style');st.id='vt-dash-font-plus';st.textContent=out.join('\n');document.head.appendChild(st);
})();
</script>

<div id="vt-wrap" lang="<?= htmlspecialchars($vtLanguage) ?>" data-tab="dashboard">

  <div class="vt-brand">
    <img class="vt-brand-logo" src="<?= htmlspecialchars(($this->baseUrl ?: '') . 'images/logo-128.png') ?>" alt="" width="48" height="48">
    <div class="vt-brand-text">
      <div class="vt-brand-name">Stingy Reputation Scanner<?php if ($this->version): ?> <span class="vt-brand-ver">v<?= htmlspecialchars($this->version) ?></span><?php endif; ?></div>
      <?php if ($this->isAdmin && !VtEdition::CATALOG): ?>
      <div class="vt-update-tools"><button type="button" class="vt-update-check" id="vt-update-check-btn" onclick="vtCheckUpdate(true)"><?= VtI18n::htmlText('Check for updates', $vtLanguage) ?></button><span id="vt-update-check-state" role="status" aria-live="polite"></span></div>
      <?php endif; ?>
      <label class="vt-language"><?= VtI18n::htmlText('Language', $vtLanguage) ?>
        <select aria-label="<?= VtI18n::htmlText('Language', $vtLanguage) ?>" onchange="vtSetLanguage(this.value)">
          <option value="" <?= empty($_GET['language']) ? 'selected' : '' ?>><?= VtI18n::htmlText('Automatic', $vtLanguage) ?></option>
<?php foreach (['en'=>'English','nl'=>'Nederlands','de'=>'Deutsch','fr'=>'Français','es'=>'Español','it'=>'Italiano','tr'=>'Türkçe'] as $code=>$label): ?>
          <option value="<?= $code ?>" <?= ($_GET['language'] ?? '') === $code ? 'selected' : '' ?>><?= $label ?></option>
<?php endforeach; ?>
        </select>
      </label>
      <div class="vt-brand-tag"><?= VtI18n::htmlText('Watches the reputation of every website on this server and helps a site win its good name back after an attack', $vtLanguage) ?></div>
    </div>
    <div class="vt-budget" title="<?= VtI18n::htmlText('VirusTotal API calls today', $vtLanguage) ?>">
      <div class="vt-bc-cell">
        <div class="vt-bc-wrap">
          <svg class="vt-bc-svg" viewBox="0 0 44 44"><circle class="vt-bc-track" cx="22" cy="22" r="15.9"/><circle class="vt-bc-arc auto" id="vt-auto-ring" cx="22" cy="22" r="15.9"/></svg>
          <div class="vt-bc-mid" id="vt-auto-num">—</div>
        </div>
        <div class="vt-bc-lbl">
          <div class="vt-bc-name">Auto</div>
          <div class="vt-bc-sub" id="vt-auto-sub">of —</div>
        </div>
      </div>
      <div class="vt-bc-cell">
        <div class="vt-bc-wrap">
          <svg class="vt-bc-svg" viewBox="0 0 44 44"><circle class="vt-bc-track" cx="22" cy="22" r="15.9"/><circle class="vt-bc-arc manual" id="vt-manual-ring" cx="22" cy="22" r="15.9"/></svg>
          <div class="vt-bc-mid" id="vt-manual-num">—</div>
        </div>
        <div class="vt-bc-lbl">
          <div class="vt-bc-name">Manual left</div>
          <div class="vt-bc-sub" id="vt-manual-sub">of —</div>
        </div>
      </div>
      <div class="vt-bc-cell">
        <div class="vt-bc-wrap">
          <svg class="vt-bc-svg" viewBox="0 0 44 44"><circle class="vt-bc-track" cx="22" cy="22" r="15.9"/><circle class="vt-bc-arc quota" id="vt-quota-ring" cx="22" cy="22" r="15.9"/></svg>
          <div class="vt-bc-mid" id="vt-quota-num">—</div>
        </div>
        <div class="vt-bc-lbl">
          <div class="vt-bc-name">VT quota</div>
          <div class="vt-bc-sub" id="vt-quota-sub">of 500</div>
        </div>
      </div>
      <div class="vt-bc-sep"></div>
      <div class="vt-bc-meta">
        <div><span class="vt-bc-mlbl">Limit</span> <strong id="vt-daily-total">—</strong> req/day</div>
        <div><span class="vt-bc-mlbl"><?= VtI18n::htmlText('Date', $vtLanguage) ?></span> <strong id="vt-budget-date">—</strong></div>
        <div style="font-size:10px">resets at midnight UTC</div>
      </div>
    </div>
  </div>

  <div class="vt-update-banner" id="vt-update-banner">
    <span class="vt-update-icon">🔔</span>
    <span id="vt-update-msg"></span>
  </div>

  <section class="vt-card" id="vt-api-setup" style="display:none;margin:12px 0" aria-labelledby="vt-api-setup-title">
    <h3 id="vt-api-setup-title"><?= VtI18n::htmlText('VirusTotal API key', $vtLanguage) ?></h3>
    <ol>
      <li><a href="https://www.virustotal.com/gui/my-apikey" target="_blank" rel="noopener"><?= VtI18n::htmlText('VirusTotal API key', $vtLanguage) ?> ↗</a> — <?= VtI18n::htmlText('Create a VirusTotal account, copy your API key and save it under Settings → VirusTotal.', $vtLanguage) ?></li>
    </ol>
    <button type="button" class="vt-btn ghost" onclick="vtGoSetting(null,'vt-set-vt')">VirusTotal · <?= VtI18n::htmlText('Settings', $vtLanguage) ?></button>
  </section>

  <!-- Scan Monitor: fixed right panel, starts below the app header -->
  <div class="vt-queue" id="vt-queue">
    <div class="vt-q-head">
      <span class="vt-q-title"><?= VtI18n::htmlText('Scan Monitor', $vtLanguage) ?></span>
      <span class="vt-q-sum" id="vt-q-sum"></span>
      <div class="vt-spacer"></div>
      <button class="vt-row-btn" id="vt-q-cancel" onclick="vtCancelWaiting();event.stopPropagation()" style="display:none"><?= VtI18n::htmlText('Cancel waiting', $vtLanguage) ?></button>
      <button class="vt-row-btn" onclick="vtClearFinished();event.stopPropagation()" style="margin-left:4px"><?= VtI18n::htmlText('Clear done', $vtLanguage) ?></button>
      <button class="vt-q-close vt-q-min" id="vt-q-min" title="<?= VtI18n::htmlText('Collapse Scan Monitor', $vtLanguage) ?>" aria-expanded="true" onclick="vtQueueCollapse();event.stopPropagation()">&minus;</button>
      <button class="vt-q-close" title="<?= VtI18n::htmlText('Close Scan Monitor', $vtLanguage) ?>" onclick="vtQueueClose();event.stopPropagation()">&#x2715;</button>
    </div>
    <div class="vt-q-body" id="vt-q-body">
      <div class="vt-q-list" id="vt-q-list"></div>
      <div class="vt-q-pause" id="vt-q-pause">
        <div class="vt-q-ptrack"><div class="vt-q-pfill" id="vt-q-pfill"></div></div>
        <span id="vt-q-ptext"></span>
      </div>
    </div>
  </div>

  <div class="vt-tabs">
    <a class="vt-tab active" id="vtab-dashboard" href="#/dashboard" onclick="event.preventDefault();vtNavigate('dashboard')"><?= VtI18n::htmlText('Dashboard', $vtLanguage) ?></a>
    <a class="vt-tab" id="vtab-trend" href="#/statistics" onclick="event.preventDefault();vtNavigate('statistics')"><?= VtI18n::htmlText('Statistics', $vtLanguage) ?></a>
    <a class="vt-tab" id="vtab-tools" href="#/tools" onclick="event.preventDefault();vtNavigate('tools')"><?= VtI18n::htmlText('Tools', $vtLanguage) ?><span class="vt-tab-badge" id="vt-tools-badge" style="display:none"></span></a>
    <a class="vt-tab" id="vtab-settings" href="#/settings" onclick="event.preventDefault();vtNavigate('settings')"><?= VtI18n::htmlText('Settings', $vtLanguage) ?></a>
    <div style="flex:1"></div>
    <button class="vt-qopen-btn" id="vt-qopen-btn" onclick="vtQueueButtonToggle()" title="Scan Monitor">
      <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg><?= VtI18n::htmlText('
      Scan Monitor
    ', $vtLanguage) ?></button>
    <a class="vt-tab" id="vtab-about" href="#/about" onclick="event.preventDefault();vtNavigate('about')"><?= VtI18n::htmlText('About', $vtLanguage) ?></a>
  </div>

    <div id="vt-load-bar" role="status" aria-live="polite">
      <div id="vt-load-msg"><?= VtI18n::htmlText('Connecting to StingyScan…', $vtLanguage) ?></div>
      <div id="vt-load-sub"></div>
      <div class="vt-load-row"><div class="vt-load-track"><div class="vt-load-fill ticking" id="vt-load-fill"></div></div><div id="vt-load-pct">0%</div></div>
    </div>

  <!-- Dashboard -->
  <div class="vt-panel active" id="vtpanel-dashboard">

<?php if (!empty($this->oldVtInstalled)): ?>
    <div class="vt-alert warn">
      <strong>VT Site Scanner (the old name of Stingy Scanner) is still installed.</strong> Its settings, keys and history have been copied to Stingy Scanner,
      but both run their own scans and use your VirusTotal budget. Remove the old one as root:
      <code>plesk bin extension --uninstall virustotal-extension</code>
    </div>
<?php endif; ?>
    <div class="vt-alert warn" id="vt-api-warning" style="display:none">
      <span id="vt-api-warning-text"><?= VtI18n::htmlText('VirusTotal needs a valid API key. Other local scans remain available.', $vtLanguage) ?></span>
      <a onclick="vtShowTab('settings')" style="cursor:pointer"><?= VtI18n::htmlText('Configure in Settings &rarr;', $vtLanguage) ?></a>
    </div>

    <div class="vt-toolbar">
      <input class="vt-search" type="search" id="vt-search" placeholder="<?= VtI18n::htmlText('Search domain or customer...', $vtLanguage) ?>" oninput="vtApplyFilter()" aria-label="<?= VtI18n::htmlText('Search domain, database or customer', $vtLanguage) ?>">
      <div class="vt-filters">
        <div class="vt-fgroup" data-f="all">
          <button class="vt-fbtn active" data-f="all" onclick="vtSetFilter('all')"><?= VtI18n::htmlText('All ', $vtLanguage) ?><strong id="vt-cnt-all">—</strong></button>
          <button class="vt-fcaret" onclick="vtToggleMenu(event,'all')" aria-label="<?= VtI18n::htmlText('All options', $vtLanguage) ?>">&#9662;</button>
          <div class="vt-fmenu" id="vt-fmenu-all">
            <button onclick="event.stopPropagation();vtMenuAction('rescan','all')"><?= VtI18n::htmlText('Rescan', $vtLanguage) ?></button>
            <button onclick="vtMenuAction('refresh')"><?= VtI18n::htmlText('Refresh site list', $vtLanguage) ?></button>
          </div>
        </div>
        <div class="vt-fgroup" data-f="infected">
          <button class="vt-fbtn" data-f="infected" onclick="vtSetFilter('infected')" title="<?= VtI18n::htmlText('Flagged by VirusTotal, Google Safe Browsing or a blocklist', $vtLanguage) ?>"><span class="vt-dot dot-r"></span><?= VtI18n::htmlText('Infected (reputation)', $vtLanguage) ?> <strong id="vt-cnt-infected">0</strong></button>
          <button class="vt-fcaret" onclick="vtToggleMenu(event,'infected')" aria-label="<?= VtI18n::htmlText('Infected options', $vtLanguage) ?>">&#9662;</button>
          <div class="vt-fmenu" id="vt-fmenu-infected">
            <button onclick="event.stopPropagation();vtMenuAction('rescan','infected')"><?= VtI18n::htmlText('Rescan', $vtLanguage) ?></button>
          </div>
        </div>
        <div class="vt-fgroup" data-f="suspicious">
          <button class="vt-fbtn" data-f="suspicious" onclick="vtSetFilter('suspicious')"><span class="vt-dot dot-y"></span><?= VtI18n::htmlText(' Suspicious ', $vtLanguage) ?><strong id="vt-cnt-suspicious">0</strong></button>
          <button class="vt-fcaret" onclick="vtToggleMenu(event,'suspicious')" aria-label="<?= VtI18n::htmlText('Suspicious options', $vtLanguage) ?>">&#9662;</button>
          <div class="vt-fmenu" id="vt-fmenu-suspicious">
            <button onclick="event.stopPropagation();vtMenuAction('rescan','suspicious')"><?= VtI18n::htmlText('Rescan', $vtLanguage) ?></button>
          </div>
        </div>
        <div class="vt-fgroup" data-f="clean">
          <button class="vt-fbtn" data-f="clean" onclick="vtSetFilter('clean')"><span class="vt-dot dot-g"></span><?= VtI18n::htmlText(' Clean ', $vtLanguage) ?><strong id="vt-cnt-clean">0</strong></button>
          <button class="vt-fcaret" onclick="vtToggleMenu(event,'clean')" aria-label="<?= VtI18n::htmlText('Clean options', $vtLanguage) ?>">&#9662;</button>
          <div class="vt-fmenu" id="vt-fmenu-clean">
            <button onclick="event.stopPropagation();vtMenuAction('rescan','clean')"><?= VtI18n::htmlText('Rescan', $vtLanguage) ?></button>
          </div>
        </div>
        <div class="vt-fgroup" data-f="pending">
          <button class="vt-fbtn" data-f="pending" onclick="vtSetFilter('pending')"><span class="vt-dot dot-b"></span><?= VtI18n::htmlText(' Queued ', $vtLanguage) ?><strong id="vt-cnt-pending">0</strong></button>
          <button class="vt-fcaret" onclick="vtToggleMenu(event,'pending')" aria-label="<?= VtI18n::htmlText('Queued options', $vtLanguage) ?>">&#9662;</button>
          <div class="vt-fmenu" id="vt-fmenu-pending">
            <button onclick="event.stopPropagation();vtMenuAction('rescan','pending')"><?= VtI18n::htmlText('Rescan', $vtLanguage) ?></button>
          </div>
        </div>
      </div>
      <div class="vt-spacer"></div>
      <div class="vt-seg" id="vt-view-seg" style="margin-right:4px"><button type="button" data-mode="group" onclick="vtSetViewMode('group')"><?= VtI18n::htmlText('Grouped', $vtLanguage) ?></button><button type="button" data-mode="sort" onclick="vtSetViewMode('sort')"><?= VtI18n::htmlText('Sort', $vtLanguage) ?></button></div>
      <span id="vt-grp-opts"><label title="Every customer folded up; its header still shows how many sites are flagged. Click a customer to open or close it."><input type="checkbox" id="vt-grp-collapse" onchange="vtSetGrpCollapse(this.checked)"> Collapsed</label></span><!-- grouped view only: fold every customer up -->
      <span class="vt-status-txt" id="vt-scan-status"></span>
    </div>

    <div class="vt-prog-wrap"><div class="vt-prog-fill" id="vt-prog"></div></div>

    <div class="vt-tbl-wrap">
      <table>
        <thead id="vt-thead-main">
          <tr>
            <th style="width:230px"><?= VtI18n::htmlText('Status', $vtLanguage) ?></th>
            <th data-col="domain"><?= VtI18n::htmlText('Domain', $vtLanguage) ?></th>
            <th style="width:155px" data-col="score"><?= VtI18n::htmlText('Score', $vtLanguage) ?></th>
            <th style="width:135px" data-col="lastscan"><?= VtI18n::htmlText('Last scan', $vtLanguage) ?></th>
            <th style="width:85px;text-align:right"><?= VtI18n::htmlText('Action', $vtLanguage) ?></th>
          </tr>
        </thead>
        <tbody id="vt-tbody"><tr class="vt-empty"><td colspan="5"><?= VtI18n::htmlText('Loading...', $vtLanguage) ?></td></tr></tbody>
      </table>
    </div>

  </div><!-- end vtpanel-dashboard -->

  <!-- Statistics -->
  <div class="vt-panel" id="vtpanel-trend">
    <div class="vt-tr-grid">
      <div class="vt-tr-main">
        <div class="vt-card" style="max-width:100%">
          <h3 style="display:flex;align-items:center;gap:10px;flex-wrap:wrap"><span id="vt-tr-h"><?= VtI18n::htmlText('Infections on this server', $vtLanguage) ?></span>
            <span class="hint" style="font-weight:400" id="vt-tr-sub"></span>
            <span style="flex:1"></span>
            <span class="vt-seg" id="vt-tr-range">
              <button data-d="30" onclick="vtTrendRange(30)"><?= VtI18n::htmlText('1 month', $vtLanguage) ?></button><button data-d="61" onclick="vtTrendRange(61)"><?= VtI18n::htmlText('2 months', $vtLanguage) ?></button><button data-d="92" onclick="vtTrendRange(92)"><?= VtI18n::htmlText('3 months', $vtLanguage) ?></button>
            </span>
          </h3>
          <div class="vt-tr-title" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap"><?= VtI18n::htmlText('Daily changes in site health', $vtLanguage) ?> <span class="hint" id="vt-chg-sub" style="font-weight:400;font-size:12px"></span><span class="vt-chg-net" id="vt-chg-net" role="status"></span><div class="vt-chg-controls"><div class="vt-tr-legend" id="vt-tr-bars-legend" style="margin-bottom:0" role="group" aria-label="<?= VtI18n::htmlText('Bar chart series', $vtLanguage) ?>"></div><label class="vt-tr-ext" id="vt-tr-ext" style="display:none"><input type="checkbox" id="vt-tr-ext-on" onchange="vtTrExt(this.checked)"> <span id="vt-tr-ext-lbl"></span></label></div></div>
          <div class="vt-tr-chart" id="vt-tr-bars"></div>
          <div class="vt-tr-tiles" id="vt-tr-tiles"></div>
          <div class="vt-tr-legend" id="vt-tr-legend" role="group" aria-label="<?= VtI18n::htmlText('Lines in the chart', $vtLanguage) ?>"></div>
          <div class="vt-tr-chart" id="vt-tr-lines"></div>
          <div class="vt-tr-tip" id="vt-tr-tip"></div>
          <div class="vt-fs-note" id="vt-tr-note"></div>
          <details class="vt-tr-table"><summary><?= VtI18n::htmlText('Show as table', $vtLanguage) ?></summary><div id="vt-tr-table"></div></details>
          <div class="vt-ev-wrap">
            <div class="vt-tr-title" style="display:flex;align-items:center;gap:8px 12px;flex-wrap:wrap"><?= VtI18n::htmlText('Recent status changes', $vtLanguage) ?> <span class="hint"><?= VtI18n::htmlText('(per site, newest first)', $vtLanguage) ?></span><label style="display:inline-flex;align-items:center;gap:5px;margin-left:auto;font-size:12px;font-weight:400;cursor:pointer"><input type="checkbox" id="vt-ev-hide-new" checked onchange="vtEvHideNew(this.checked)"> <?= VtI18n::htmlText('Hide added and removed sites', $vtLanguage) ?></label></div>
            <div id="vt-ev-list"><span class="hint"><?= VtI18n::htmlText('Loading…', $vtLanguage) ?></span></div>
          </div>
        </div>
      </div>
      <div class="vt-tr-side">
        <div class="vt-card vt-usage" style="max-width:100%">
          <h3 style="display:flex;align-items:center;gap:10px;flex-wrap:wrap"><?= VtI18n::htmlText('API usage', $vtLanguage) ?> <span class="hint" style="font-weight:400" id="vt-us-sub"></span></h3>
          <div class="vt-us-row" id="vt-us-row"><span class="hint"><?= VtI18n::htmlText('Loading…', $vtLanguage) ?></span></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ── Tools ─────────────────────────────────────────────────────── -->
  <div class="vt-panel" id="vtpanel-tools">

    <!-- Persistent tools submenu — visible while inside any tool -->
    <nav class="vt-tools-nav vt-toc-tabbar" id="vt-tools-nav" role="tablist" style="display:none">
      <a class="vt-tools-nav-item" role="tab" id="vtnav-overview" href="#/tools" onclick="event.preventDefault();vtNavigate('tools')"><?= VtI18n::htmlText('&#8592; Tools', $vtLanguage) ?></a>
      <a class="vt-tools-nav-item" role="tab" id="vtnav-vendors" href="#/tools/vendors" onclick="event.preventDefault();vtNavigate('tools/vendors')"><?= VtI18n::htmlText('Vendors', $vtLanguage) ?> <span class="vt-tools-nav-badge purple" id="vtnb-vendors" style="display:none"></span></a>
      <a class="vt-tools-nav-item" role="tab" id="vtnav-log" href="#/tools/log" onclick="event.preventDefault();vtNavigate('tools/log')"><?= VtI18n::htmlText('Activity log', $vtLanguage) ?></a>
    </nav>

    <!-- Tool launcher: grid of cards, hidden when a tool is open -->
    <div id="vt-tools-home">
      <div class="vt-tools-grid">

        <!-- Reputation Scanner: opens the dashboard (VirusTotal reputation of every website) -->
        <div class="vt-tool-card" id="vtcard-reputation" tabindex="0" onclick="vtNavigate('dashboard')" onkeydown="if(event.key==='Enter')vtNavigate('dashboard')">
          <div class="vt-tool-top">
            <div class="vt-tool-icon" style="color:#2563eb"><svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" aria-hidden="true" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 3 27 7.5v7.7c0 6.4-4.6 11.2-11 13.8-6.4-2.6-11-7.4-11-13.8V7.5Z"/><path d="m16 9.6 1.9 3.9 4.3.6-3.1 3 .7 4.2-3.8-2-3.8 2 .7-4.2-3.1-3 4.3-.6Z"/></svg></div>
            <div class="vt-tool-info">
              <div class="vt-tool-title"><?= VtI18n::htmlText('Reputation Scanner', $vtLanguage) ?> <span class="vt-tool-badge red" id="vttb-reputation" style="display:none"></span></div>
              <div class="vt-tool-desc"><?= VtI18n::htmlText('The VirusTotal reputation of every website: which security vendors flag a site, rescans and the history per site', $vtLanguage) ?></div>
            </div>
          </div>
          <div class="vt-tool-open"><?= VtI18n::htmlText('Open &rarr;', $vtLanguage) ?></div>
        </div>

        <!-- Vendor requests -->
        <div class="vt-tool-card" id="vtcard-vendors" tabindex="0" onclick="vtToolSelect('vendors')" onkeydown="if(event.key==='Enter')vtToolSelect('vendors')">
          <div class="vt-tool-top">
            <div class="vt-tool-icon" style="color:#9333ea">
              <svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" aria-hidden="true" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3,24 H7 Q4,22 5,18 Q7,12 13,14 L16,17 M12,18 L10,22 16,24 H20 M21,20 A3,3 0 1 1 15,20 A3,3 0 1 1 21,20 M25,8 H30 L29,20 30,24 H23 Q23,21 26,20 Z"/></svg>
            </div>
            <div class="vt-tool-info">
              <div class="vt-tool-title"><?= VtI18n::htmlText('Vendor requests', $vtLanguage) ?> <span class="vt-tool-badge purple" id="vttb-vendors" style="display:none"></span></div>
              <div class="vt-tool-desc">Every security vendor that flags one of your sites, with how to ask each one for a review — request, track and confirm delisting per site</div>
            </div>
          </div>
          <div class="vt-tool-open"><?= VtI18n::htmlText('Open &rarr;', $vtLanguage) ?></div>
        </div>

        <!-- Stingy Activity log -->
        <div class="vt-tool-card" id="vtcard-log" tabindex="0" onclick="vtToolSelect('log')" onkeydown="if(event.key==='Enter')vtToolSelect('log')">
          <div class="vt-tool-top">
            <div class="vt-tool-icon" style="color:#6b7280">
              <svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" aria-hidden="true" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8,4 H21 Q24,4 24,7 V12 Q24,15 19,16 Q15,17 15,20 Q15,23 23,23 Q28,23 28,27 Q28,30 24,30 H13 Q9,30 9,27 V24 Q9,21 13,20 M8,4 Q4,4 4,8 Q4,11 8,11 H11 V8 Q11,4 8,4 M14,8 H20 M14,12 H19 M19,26 H24"/></svg>
            </div>
            <div class="vt-tool-info">
              <div class="vt-tool-title"><?= VtI18n::htmlText('Stingy Activity log', $vtLanguage) ?></div>
              <div class="vt-tool-desc"><?= VtI18n::htmlText('Background scan history, errors and event log', $vtLanguage) ?></div>
            </div>
          </div>
          <div class="vt-tool-open"><?= VtI18n::htmlText('Open &rarr;', $vtLanguage) ?></div>
        </div>

      </div>
    </div><!-- end vt-tools-home -->

    <!-- ── Tool sections ─────────────────────────────────────────── -->

    <div class="vt-tool-section" id="vtool-vendors">
      <div class="vt-card" style="max-width:100%">
        <h3 style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
          <?= VtI18n::htmlText('Vendor requests', $vtLanguage) ?> <span class="hint" style="font-weight:400" id="vt-vnd-sub"></span>
          <span style="flex:1"></span>
          <button class="vt-btn ghost" onclick="vtVendorsRender()"><?= VtI18n::htmlText('Refresh', $vtLanguage) ?></button>
        </h3>
        <div class="hint" style="margin-bottom:12px"><?= VtI18n::htmlText('Every security vendor that flags one or more of your sites. Click a site name to open its detail panel.', $vtLanguage) ?>
          <?= str_replace(['{button}','{link}'], ['<strong>'.VtI18n::htmlText('Copy domain names', $vtLanguage).'</strong>', '<a href="https://threatcenter.crdf.fr/false_positive.html" target="_blank" rel="noopener">CRDF / Fortinet ↗</a>'], VtI18n::htmlText('Use {button} to copy all flagged site addresses to the clipboard at once — handy for vendors whose form accepts multiple URLs (like {link}).', $vtLanguage)) ?></div>
        <div class="vt-tool-find"><input type="search" id="vt-vnd-q" placeholder="<?= VtI18n::htmlText('Search domain or vendor…', $vtLanguage) ?>" oninput="vtVendorsRender()" aria-label="<?= VtI18n::htmlText('Search vendors and domains', $vtLanguage) ?>"><span class="hint" id="vt-vnd-shown"></span><span class="vt-spacer"></span><button type="button" class="vt-btn ghost vt-vnd-all" onclick="vtVndAll(true)"><?= VtI18n::htmlText('Collapse all', $vtLanguage) ?></button><button type="button" class="vt-btn ghost vt-vnd-all" onclick="vtVndAll(false)"><?= VtI18n::htmlText('Expand all', $vtLanguage) ?></button></div>
        <div id="vt-vnd-box"><span class="hint"><?= VtI18n::htmlText('Loading…', $vtLanguage) ?></span></div>
      </div>
    </div>

    <div class="vt-tool-section" id="vtool-log">
      <div class="vt-card" style="max-width:100%">
        <h3 style="display:flex;align-items:center;gap:10px"><?= VtI18n::htmlText('Stingy Activity log', $vtLanguage) ?><span style="font-size:11px;font-weight:400;color:var(--muted)" id="vt-log-meta"></span>
          <div style="flex:1"></div>
          <button class="vt-btn ghost" onclick="vtLoadLog()"><?= VtI18n::htmlText('Refresh', $vtLanguage) ?></button>
          <button class="vt-btn danger" onclick="vtClearLog()" style="margin-left:4px"><?= VtI18n::htmlText('Clear log', $vtLanguage) ?></button>
        </h3>
        <div class="vt-tool-find"><input type="search" id="vt-log-q" placeholder="<?= VtI18n::htmlText('Find in the log (domain, [db], error&hellip;)', $vtLanguage) ?>" oninput="vtLogFilter()" aria-label="<?= VtI18n::htmlText('Find in the scan log', $vtLanguage) ?>"><span class="hint" id="vt-log-shown"></span></div>
        <pre id="vt-log-pre" style="margin:0;padding:10px;background:var(--gray-bg);border:1px solid var(--border);border-radius:var(--radius);font-size:11px;line-height:1.6;overflow-x:auto;white-space:pre-wrap;max-height:600px;overflow-y:auto;color:var(--text)"><?= VtI18n::htmlText('Loading...', $vtLanguage) ?></pre>
      </div>
    </div>

  </div><!-- end vtpanel-tools -->

  <!-- Settings -->
  <div class="vt-panel" id="vtpanel-settings">
    <div id="vt-settings-load-error" class="vt-card" role="alert" style="display:none"><strong><?= VtI18n::htmlText('Settings could not be loaded.', $vtLanguage) ?></strong><p id="vt-settings-load-detail"></p><p><?= VtI18n::htmlText('Saving is disabled until your saved settings have loaded.', $vtLanguage) ?></p><button type="button" class="vt-btn" onclick="vtRetrySettings()"><?= VtI18n::htmlText('Retry loading saved settings', $vtLanguage) ?></button></div>
    <nav class="vt-card vt-toc" id="vt-toc" aria-label="<?= VtI18n::htmlText('Settings sections', $vtLanguage) ?>">
      <div class="vt-toc-title"><span><?= VtI18n::htmlText('Settings', $vtLanguage) ?></span>
        <span class="vt-set-search"><input type="search" class="vt-search" id="vt-set-search" autocomplete="off" spellcheck="false" placeholder="<?= VtI18n::htmlText('Search settings', $vtLanguage) ?>" aria-label="<?= VtI18n::htmlText('Search settings', $vtLanguage) ?>" oninput="vtSetSearch(this.value)" onkeydown="if(event.key==='Escape'){this.value='';vtSetSearch('');}"><span class="hint" id="vt-set-search-count" aria-live="polite"></span></span>
        <label class="vt-toc-mode" title="<?= VtI18n::htmlText('Show all sections on one page, with an index of every setting', $vtLanguage) ?>"><label class="vt-sw"><input type="checkbox" id="vt-toc-tabs" onchange="vtTocSetTabs(!this.checked)"><span></span></label><?= VtI18n::htmlText('Index', $vtLanguage) ?></label></div>
      <div class="vt-toc-tabbar" id="vt-toc-tabbar" role="tablist"></div>
      <div class="vt-toc-cols" id="vt-toc-cols"></div>
    </nav>
    <div class="vt-set-group" id="vt-grp-rep" data-toc-group="<?= VtI18n::htmlText('Reputation services', $vtLanguage) ?>"><h2><?= VtI18n::htmlText('Reputation services', $vtLanguage) ?></h2><span><?= VtI18n::htmlText('Who checks the reputation of the sites', $vtLanguage) ?></span></div>
    <div class="vt-card vt-settings-main" id="vt-set-vt" data-toc="VirusTotal">
      <div class="vt-settings-title vt-svc-head"><h3><img class="vt-brand-ico lg" src="<?= htmlspecialchars(($this->baseUrl ?: '') . 'images/brands/virustotal.png') ?>" alt="" width="32" height="32">VirusTotal</h3><span class="vt-key-state" id="vt-vt-keystate"></span><span class="hint"><?= VtI18n::htmlText('Primary website reputation service', $vtLanguage) ?></span></div>
      <div class="vt-field">
        <label for="vt-s-apikey"><?= VtI18n::htmlText('API Key', $vtLanguage) ?></label>
        <input type="text" id="vt-s-apikey" oninput="vtOwnBudgetUi()" placeholder="<?= VtI18n::htmlText('Paste your VirusTotal API key here...', $vtLanguage) ?>" autocomplete="off" spellcheck="false">
        <div class="hint"><?= VtI18n::htmlText('Get your free key at virustotal.com &rarr; Profile &rarr; API key', $vtLanguage) ?></div>
        <div class="vt-alert warn" id="vt-own-key-note" style="display:none;margin-top:8px"><?= VtI18n::htmlText('Your hosting provider does not share their VirusTotal API key: add a key of your own here (free at virustotal.com) to check your sites.', $vtLanguage) ?></div>
        <label class="vt-radio" id="vt-share-key-row" style="display:none;margin-top:10px"><input type="checkbox" id="vt-share-key">
          <span><strong><?= VtI18n::htmlText('Resellers and customers may use my API key', $vtLanguage) ?></strong><br><span class="hint">When they have no key of their own, their checks and rescans use this key and its daily limit. Off: each reseller and customer must add their own VirusTotal key in their Settings; until they do, they cannot check or rescan sites.</span></span></label>
        <div class="vt-key-display" id="vt-key-display">
          <div class="vt-key-label"><?= VtI18n::htmlText('Stored key', $vtLanguage) ?></div>
          <div id="vt-key-value">—</div>
        </div>
      </div>
      <section class="vt-settings-usage" aria-label="<?= VtI18n::htmlText('VirusTotal daily API budget and usage today', $vtLanguage) ?>">
        <div class="vt-usage-heading"><strong><?= VtI18n::htmlText('Daily API budget', $vtLanguage) ?></strong><span><?= VtI18n::htmlText('today: ', $vtLanguage) ?><span id="vts-date">—</span></span></div>
        <div class="vt-qs-today">
          <span class="big" id="vts-total">—</span><span class="lbl"><?= VtI18n::htmlText('VirusTotal calls made today', $vtLanguage) ?></span>
          <span class="parts"><span><i class="vt-qs-sw auto"></i><?= VtI18n::htmlText(' background ', $vtLanguage) ?><strong id="vts-auto-label">—</strong></span>
            <span><i class="vt-qs-sw manual"></i><?= VtI18n::htmlText(' manual rescans ', $vtLanguage) ?><strong id="vts-manual-label">—</strong></span></span>
        </div>
        <p class="hint" id="vt-own-budget-note" style="display:none"><?= VtI18n::htmlText('Add your own VirusTotal key to manage your daily API budget and manual reserve. Shared provider keys remain hidden.', $vtLanguage) ?></p>
        <fieldset id="vt-vt-budget-fields" style="border:0;padding:0;margin:0;min-width:0">
        <div class="vt-settings-numbers" style="margin:0 0 16px">
          <div class="vt-field">
            <label for="vt-s-daily"><?= VtI18n::htmlText('Max calls / day', $vtLanguage) ?></label>
            <input type="number" id="vt-s-daily" min="1" max="1000000" step="10" value="500">
          </div>
          <div class="vt-field wide"><label>&nbsp;</label><div class="hint" style="padding-top:8px">500 = free tier &nbsp;|&nbsp; more needs a premium key</div></div>
        </div>
        <div class="vt-sl" id="vt-sl-split">
          <div class="vt-sl-track" id="vt-sl-split-track">
            <div class="vt-sl-part auto" id="vt-sl-auto"><div class="vt-sl-used" id="vt-sl-auto-used" title="<?= VtI18n::htmlText('Background calls made today', $vtLanguage) ?>"></div>
              <div class="vt-sl-name"><span><?= VtI18n::htmlText('Background scan', $vtLanguage) ?></span><strong id="vt-sl-auto-val">—</strong></div></div>
            <div class="vt-sl-part manual" id="vt-sl-manual"><div class="vt-sl-used" id="vt-sl-manual-used" title="<?= VtI18n::htmlText('Manual rescans made today', $vtLanguage) ?>"></div>
              <div class="vt-sl-name" title="<?= VtI18n::htmlText('Reserved for manual scans (%)', $vtLanguage) ?>"><span><?= VtI18n::htmlText('Reserved for manual scans', $vtLanguage) ?></span><strong id="vt-sl-manual-val">—</strong></div></div>
          </div>
          <div class="vt-sl-knob split" id="vt-sl-split-knob" role="slider" tabindex="0" aria-label="<?= VtI18n::htmlText('Reserved for manual scans (%)', $vtLanguage) ?>" title="<?= VtI18n::htmlText('Drag: reserved for manual scans (%)', $vtLanguage) ?>"></div>
        </div>
        <div class="vt-sl-scale"><span style="left:0">0%</span><span style="left:25%">25%</span><span style="left:50%">50%</span><span style="left:75%">75%</span><span style="left:100%">100%</span></div>
        <div class="vt-qs-legend">
          <label for="vt-s-manual-pct"><?= VtI18n::htmlText('Reserved for manual scans ', $vtLanguage) ?><input type="number" id="vt-s-manual-pct" min="5" max="90" step="1" value="20"> %</label>
          <span><i class="vt-qs-sw used"></i><?= VtI18n::htmlText('used today', $vtLanguage) ?></span>
        </div>
        <input type="hidden" id="vt-s-share" value="80">
        <div class="hint" style="margin-top:6px"><?= VtI18n::htmlText('Drag the black line: what is left of it is for the nightly background scan, what is right of it is kept for manual rescans.', $vtLanguage) ?></div>
        </fieldset>
      </section>
      <div class="vt-save-row">
        <button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button>
        <span class="vt-smsg" id="vt-smsg"></span>
      </div>
    </div>

    <div class="vt-card" id="vt-gsb-card" style="display:<?= $this->isAdmin ? '' : 'none' ?>" data-toc="Google Safe Browsing">
      <div class="vt-settings-title"><h3>Google Safe Browsing</h3><span class="hint"><?= VtI18n::htmlText('Official Google API &middot; optional', $vtLanguage) ?></span></div>
      <div class="vt-provider-list" style="margin-top:0">
        <div class="vt-provider vt-svc google" style="margin-top:0">
          <label class="vt-radio"><input type="checkbox" id="vt-gsb-on"><span class="vt-av-title"><strong><img class="vt-brand-ico lg" src="<?= htmlspecialchars(($this->baseUrl ?: '') . 'images/brands/google.png') ?>" alt="" width="32" height="32">Google Safe Browsing <span class="vt-key-state" id="vt-gsb-keystate"></span></strong><small><?= VtI18n::htmlText('Google\'s list of unsafe sites, used by Chrome, Firefox and Safari to warn visitors', $vtLanguage) ?></small></span></label>
          <span class="vt-av-calls"><strong id="vt-gsb-calls">0</strong><?= VtI18n::htmlText('calls today', $vtLanguage) ?></span>
          <label class="vt-rate" for="vt-rate-google"><input type="number" id="vt-rate-google" min="1" max="5" step="1" value="2" data-check-rate="google" aria-label="<?= VtI18n::htmlText('Google requests per minute', $vtLanguage) ?>"><?= VtI18n::htmlText(' / minute', $vtLanguage) ?></label>
          <div class="vt-gsb-key"><label for="vt-gsb-key"><?= VtI18n::htmlText('API key', $vtLanguage) ?></label><input type="password" id="vt-gsb-key" placeholder="<?= VtI18n::htmlText('Paste a new Google API key to replace the stored one', $vtLanguage) ?>" autocomplete="off" spellcheck="false"><span id="vt-gsb-stored"><?= VtI18n::htmlText('no key stored', $vtLanguage) ?></span></div>
          <span class="hint"><?= VtI18n::htmlText('Every site is checked each night (up to 250 per request), and live when you open its details or rescan it. Adds no VirusTotal API usage.', $vtLanguage) ?></span>
        </div>
      </div>
      <details class="vt-gsb-help" style="margin-top:12px">
        <summary><strong><?= VtI18n::htmlText('How to get an API key', $vtLanguage) ?></strong><?= VtI18n::htmlText(' (Google Cloud Console, free)', $vtLanguage) ?></summary>
        <ol class="vt-why-steps">
          <li><?= VtI18n::htmlText('Open or create a project in the ', $vtLanguage) ?><a href="https://console.cloud.google.com/projectselector2/home/dashboard" target="_blank" rel="noopener">Google Cloud Console &#8599;</a>.</li>
          <li><?= VtI18n::htmlText('Enable the API: ', $vtLanguage) ?><a href="https://console.cloud.google.com/apis/library/safebrowsing.googleapis.com" target="_blank" rel="noopener"><?= VtI18n::htmlText('Safe Browsing API &rarr; Enable &#8599;', $vtLanguage) ?></a>.</li>
          <li><?= VtI18n::htmlText('Create the key: ', $vtLanguage) ?><a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener"><?= VtI18n::htmlText('APIs &amp; Services &rarr; Credentials &#8599;', $vtLanguage) ?></a> &rarr; <em><?= VtI18n::htmlText('+ Create credentials', $vtLanguage) ?></em> &rarr; <em><?= VtI18n::htmlText('API key', $vtLanguage) ?></em>.</li>
          <li><?= VtI18n::htmlText('Restrict it (Edit API key): ', $vtLanguage) ?><em><?= VtI18n::htmlText('API restrictions', $vtLanguage) ?></em> &rarr; only <strong>Safe Browsing API</strong>; <em><?= VtI18n::htmlText('Application restrictions', $vtLanguage) ?></em> &rarr; <strong><?= VtI18n::htmlText('IP addresses', $vtLanguage) ?></strong><?= VtI18n::htmlText(' &rarr; this server\'s outgoing IP address.', $vtLanguage) ?></li>
          <li><?= VtI18n::htmlText('Paste the key above and click ', $vtLanguage) ?><strong><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></strong>. It is tested with Google's own test page first; the green check shows it works.</li>
          <li><?= VtI18n::htmlText('Usage and limits: ', $vtLanguage) ?><a href="https://console.cloud.google.com/apis/api/safebrowsing.googleapis.com/quotas" target="_blank" rel="noopener"><?= VtI18n::htmlText('Quotas &#8599;', $vtLanguage) ?></a> and <a href="https://console.cloud.google.com/apis/api/safebrowsing.googleapis.com/metrics" target="_blank" rel="noopener"><?= VtI18n::htmlText('Metrics &#8599;', $vtLanguage) ?></a> of the Safe Browsing API.</li>
        </ol>
        <div class="hint">Google allows the Safe Browsing API for <strong>non-commercial use only</strong>. Only the site addresses are sent; Google may use them to improve its services. A result is used for 30 minutes at most, then shown as <em><?= VtI18n::htmlText('last known', $vtLanguage) ?></em><?= VtI18n::htmlText(' and checked again.', $vtLanguage) ?></div>
      </details>
      <div class="vt-save-row">
        <button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button>
      </div>
    </div>

    <div class="vt-card vt-settings-experimental" id="vt-av-card" style="display:<?= $this->isAdmin ? '' : 'none' ?>" data-toc="<?= VtI18n::htmlText('AVG or Avast', $vtLanguage) ?>">
      <div class="vt-settings-title"><h3><?= VtI18n::htmlText('AVG and Avast reputation checks', $vtLanguage) ?></h3><span class="vt-experimental-tag"><?= VtI18n::htmlText('Experimental', $vtLanguage) ?></span></div>
      <p class="hint"><?= VtI18n::htmlText('Optional direct check with AVG ', $vtLanguage) ?><em>or</em> Avast. Checks run when opening site details and after a rescan. Off by default.</p>
      <div class="vt-why-note vt-av-same" style="margin-top:6px"><strong><?= VtI18n::htmlText('AVG and Avast are the same engine.', $vtLanguage) ?></strong> <?= VtI18n::htmlText('Both belong to Gen Digital and use one URL reputation database: they give the same verdict and the same detection ID for a site. Choose one; a review request to either clears both.', $vtLanguage) ?></div>
      <div class="vt-why-note" style="margin-top:6px"><strong><?= VtI18n::htmlText('Experimental, undocumented endpoints.', $vtLanguage) ?></strong> AVG and Avast do not offer a public API for these checks: Stingy Scanner asks the same reputation service their browser protection uses. That service is not documented or supported by Gen Digital, so it may change, give different answers, limit requests or stop working at any time, without notice. Use the results as a hint, not as proof; VirusTotal (which also includes AVG and Avast) stays the main source.</div>
      <div class="vt-provider-list">
        <div class="vt-provider vt-svc avg">
          <label class="vt-radio"><input type="radio" name="vt-av" value="147"><span class="vt-av-title"><strong><img class="vt-brand-ico lg" src="<?= htmlspecialchars(($this->baseUrl ?: '') . 'images/brands/avg.png') ?>" alt="" width="32" height="32">AVG Web Shield</strong><small>URL reputation of AVG AntiVirus and the AVG Online Security browser extension</small></span></label>
          <span class="vt-av-calls"><strong id="vt-av-calls-147">0</strong><?= VtI18n::htmlText('calls today', $vtLanguage) ?></span>
          <label class="vt-rate" for="vt-rate-avg"><input type="number" id="vt-rate-avg" min="1" max="5" step="1" value="2" data-check-rate="avg" aria-label="<?= VtI18n::htmlText('AVG requests per minute', $vtLanguage) ?>"><?= VtI18n::htmlText(' / minute', $vtLanguage) ?></label>
          <span class="hint">The verdict an AVG user gets when opening the site, asked directly from AVG's reputation service. Adds no VirusTotal API usage.</span>
        </div>
        <div class="vt-provider vt-svc avast">
          <label class="vt-radio"><input type="radio" name="vt-av" value="146"><span class="vt-av-title"><strong><img class="vt-brand-ico lg" src="<?= htmlspecialchars(($this->baseUrl ?: '') . 'images/brands/avast.png') ?>" alt="" width="32" height="32">Avast Web Shield</strong><small>URL reputation of Avast Antivirus and the Avast Online Security &amp; Privacy browser extension</small></span></label>
          <span class="vt-av-calls"><strong id="vt-av-calls-146">0</strong><?= VtI18n::htmlText('calls today', $vtLanguage) ?></span>
          <label class="vt-rate" for="vt-rate-avast"><input type="number" id="vt-rate-avast" min="1" max="5" step="1" value="2" data-check-rate="avast" aria-label="<?= VtI18n::htmlText('Avast requests per minute', $vtLanguage) ?>"><?= VtI18n::htmlText(' / minute', $vtLanguage) ?></label>
          <span class="hint">The verdict an Avast user gets when opening the site, asked directly from Avast's reputation service. Gives the same results as AVG.</span>
        </div>
        <label class="vt-radio vt-av-off"><input type="radio" name="vt-av" value="0"> <span><strong><?= VtI18n::htmlText('Off', $vtLanguage) ?></strong> <span class="hint"><?= VtI18n::htmlText('no AVG or Avast check', $vtLanguage) ?></span></span></label>
      </div>
      <div class="vt-save-row">
        <button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button>
      </div>
    </div>

    <div class="vt-card" id="vt-set-review" data-toc="<?= VtI18n::htmlText('Review requests', $vtLanguage) ?>">
      <h3><?= VtI18n::htmlText('Review requests to vendors', $vtLanguage) ?></h3>
      <div class="hint" style="margin-bottom:10px">Who signs a review request. Filled in on the vendor forms that allow it (AVG, Fortinet) and used in the ready-made texts behind <strong>📋 text</strong> next to every <em><?= VtI18n::htmlText('request a review', $vtLanguage) ?></em>. Only sent when you open a vendor's form and send it yourself.</div>
      <div class="vt-settings-numbers">
        <div class="vt-field"><label for="vt-rv-name"><?= VtI18n::htmlText('Your name', $vtLanguage) ?></label><input type="text" id="vt-rv-name" maxlength="100" placeholder="<?= VtI18n::htmlText('First and last name', $vtLanguage) ?>"></div>
        <div class="vt-field"><label for="vt-rv-company"><?= VtI18n::htmlText('Company', $vtLanguage) ?></label><input type="text" id="vt-rv-company" maxlength="100" placeholder="<?= VtI18n::htmlText('Your hosting company or agency', $vtLanguage) ?>"></div>
        <div class="vt-field"><label for="vt-rv-email"><?= VtI18n::htmlText('E-mail address', $vtLanguage) ?></label><input type="email" id="vt-rv-email" maxlength="200" placeholder="<?= VtI18n::htmlText('the notification address', $vtLanguage) ?>"></div>
      </div>
      <div class="vt-save-row"><button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button></div>
    </div>

    <div class="vt-set-group" id="vt-grp-sites" data-toc-group="<?= VtI18n::htmlText('Sites', $vtLanguage) ?>"><h2><?= VtI18n::htmlText('Sites', $vtLanguage) ?></h2><span><?= VtI18n::htmlText('Which sites are watched', $vtLanguage) ?></span></div>
    <div class="vt-card" id="vt-set-access" style="display:none" data-toc="<?= VtI18n::htmlText('Access for resellers and customers', $vtLanguage) ?>">
      <h3><?= VtI18n::htmlText('Access for resellers and customers', $vtLanguage) ?></h3>
      <label class="vt-radio"><input type="checkbox" id="vt-acc-res"> <span><strong><?= VtI18n::htmlText('Resellers can use Stingy Scanner', $vtLanguage) ?></strong><br><span class="hint">For their own sites and their customers' sites: the entry in their Plesk menu, the page and the e-mails</span></span></label>
      <label class="vt-radio"><input type="checkbox" id="vt-acc-cl"> <span><strong><?= VtI18n::htmlText('Customers can use Stingy Scanner', $vtLanguage) ?></strong><br><span class="hint">For their own sites only: the entry in their Plesk menu (and the tab on their subscription), the page and the e-mails</span></span></label>
      <div class="hint" style="margin-top:6px">When switched off, the entry disappears from their menu and the page refuses them. The sites are still scanned; only you see the results. Plesk may need a page reload before the menu changes.</div>
      <div class="vt-save-row"><button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button></div>
    </div>

    <div class="vt-card" id="vt-set-scope" data-toc="<?= VtI18n::htmlText('Sites to scan', $vtLanguage) ?>">
      <h3><?= VtI18n::htmlText('Sites to scan', $vtLanguage) ?></h3>
      <label class="vt-radio"><input type="radio" name="vt-s-scope" id="vt-s-scope-all" value="all" checked>
        <span><strong><?= VtI18n::htmlText('All hosted websites', $vtLanguage) ?></strong><br><span class="hint"><?= VtI18n::htmlText('Every active domain and subdomain with web hosting, whatever it runs', $vtLanguage) ?></span></span></label>
      <label class="vt-radio"><input type="radio" name="vt-s-scope" id="vt-s-scope-wp" value="wp">
        <span><strong><?= VtI18n::htmlText('WordPress sites only', $vtLanguage) ?></strong><br><span class="hint"><?= VtI18n::htmlText('Only sites with a WordPress database on this server', $vtLanguage) ?></span></span></label>
    </div>

    <div class="vt-card" id="vt-ext-card" data-toc="<?= VtI18n::htmlText('Add custom not hosted domains', $vtLanguage) ?>">
      <div class="vt-settings-title"><h3><?= VtI18n::htmlText('Add custom not hosted domains', $vtLanguage) ?></h3><span class="hint"><?= VtI18n::htmlText('Sites hosted elsewhere, watched like the others', $vtLanguage) ?></span></div>
      <div class="hint">Watch the reputation of a site hosted somewhere else. It is checked like the other sites by VirusTotal, Google Safe Browsing and Avast / AVG,
        and listed under Infected, Suspicious or Clean, marked <span class="vt-ext"><?= VtI18n::htmlText('External', $vtLanguage) ?></span>.</div>
      <div class="vt-pw-add"><input type="text" id="vt-ext-new" placeholder="example.com" autocomplete="off" spellcheck="false" onkeydown="if(event.key==='Enter')vtExtAdd()"><button type="button" class="vt-btn primary" onclick="vtExtAdd()"><?= VtI18n::htmlText('Add site', $vtLanguage) ?></button><span id="vt-ext-msg" class="hint"></span></div>
      <div id="vt-ext-list"></div>
    </div>

    <div class="vt-set-group" id="vt-grp-mail" data-toc-group="<?= VtI18n::htmlText('Notifications', $vtLanguage) ?>"><h2><?= VtI18n::htmlText('Notifications', $vtLanguage) ?></h2><span><?= VtI18n::htmlText('E-mail and Plesk notifications, and the address e-mail is sent from', $vtLanguage) ?></span></div>
    <div class="vt-card" id="vt-set-notify" data-toc="<?= VtI18n::htmlText('E-mail notifications', $vtLanguage) ?>">
      <h3><?= VtI18n::htmlText('E-mail notifications', $vtLanguage) ?></h3>
      <label class="vt-radio"><input type="checkbox" id="vt-n-enabled" onchange="vtNotifyUi()">
        <span><strong><?= VtI18n::htmlText('E-mail me when a site\'s status changes', $vtLanguage) ?></strong><br><span class="hint"><?= VtI18n::htmlText('One summary with the changes and all infected sites', $vtLanguage) ?></span></span></label>
      <div id="vt-n-opts">
        <div class="vt-n-group">
          <div class="vt-n-label"><?= VtI18n::htmlText('When a site becomes', $vtLanguage) ?></div>
          <label class="vt-check"><input type="checkbox" name="vt-n-ev" value="infected"> <span class="vt-dot dot-r"></span><?= VtI18n::htmlText(' Infected', $vtLanguage) ?></label>
          <label class="vt-check"><input type="checkbox" name="vt-n-ev" value="suspicious"> <span class="vt-dot dot-y"></span><?= VtI18n::htmlText(' Suspicious', $vtLanguage) ?></label>
          <label class="vt-check"><input type="checkbox" name="vt-n-ev" value="clean"> <span class="vt-dot dot-g"></span><?= VtI18n::htmlText(' Clean again ', $vtLanguage) ?><span class="hint"><?= VtI18n::htmlText('(after being infected or suspicious)', $vtLanguage) ?></span></label>
        </div>
        <div class="vt-n-group">
          <div class="vt-n-label"><?= VtI18n::htmlText('Send to', $vtLanguage) ?></div>
          <input type="email" id="vt-n-email" class="vt-n-email" placeholder="" autocomplete="email">
          <div class="hint" style="margin-top:4px"><?= VtI18n::htmlText('One address. Leave empty to use the address of your Plesk account.', $vtLanguage) ?></div>
        </div>
        <div class="vt-n-group hint" style="font-size:12px;line-height:1.5">
          You get <strong><?= VtI18n::htmlText('one summary e-mail', $vtLanguage) ?></strong> with the status changes and the full list of your infected sites:
          after the nightly scan, and during the day 10 minutes after a change (so several changes share one e-mail).
        </div>
        <button class="vt-btn ghost" type="button" onclick="vtTestNotify()"><?= VtI18n::htmlText('Send test e-mail', $vtLanguage) ?></button>
        <span class="vt-smsg" id="vt-n-msg"></span>
      </div>
      <div class="vt-save-row">
        <button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button>
        <span class="vt-smsg" id="vt-smsg2"></span>
      </div>
    </div>

    <div class="vt-card" id="vt-set-progress" data-toc="<?= VtI18n::htmlText('Background task progress', $vtLanguage) ?>">
      <div class="vt-settings-title"><h3><?= VtI18n::htmlText('Background task progress', $vtLanguage) ?></h3><span class="hint"><?= VtI18n::htmlText('Saved at once', $vtLanguage) ?></span></div>
      <div class="hint"><?= VtI18n::htmlText('How this page shows scans and other tasks that run in the background.', $vtLanguage) ?></div>
      <label class="vt-radio"><input type="radio" name="vt-progress-ui" value="monitor" onchange="vtProgressUiSet(this.value)">
        <span><strong><?= VtI18n::htmlText('Scan Monitor', $vtLanguage) ?></strong><br><span class="hint"><?= VtI18n::htmlText('A window you can move and resize. It opens by itself when a scan starts.', $vtLanguage) ?></span></span></label>
      <label class="vt-radio"><input type="radio" name="vt-progress-ui" value="popover" onchange="vtProgressUiSet(this.value)">
        <span><strong><?= VtI18n::htmlText('Background Task Progress Popover', $vtLanguage) ?></strong><br><span class="hint"><?= VtI18n::htmlText('Plesk\'s own list of background tasks, at the top right of every Plesk page: rescans keep showing their progress, and what they found, while you work elsewhere in Plesk. The Scan Monitor opens only from its button.', $vtLanguage) ?></span></span></label>
    </div>

    <div class="vt-card" id="vt-pn-box" style="display:none" data-toc="<?= VtI18n::htmlText('Plesk notifications', $vtLanguage) ?>">
      <div class="vt-settings-title"><h3><?= VtI18n::htmlText('Plesk notifications', $vtLanguage) ?></h3><span class="hint"><?= VtI18n::htmlText('The bell at the top of Plesk, for the administrator', $vtLanguage) ?></span></div>
        <div class="vt-pn-grid">
          <span class="vt-pn-h"><?= VtI18n::htmlText('Send', $vtLanguage) ?></span><span class="vt-pn-h"><?= VtI18n::htmlText('Shown in Plesk as', $vtLanguage) ?></span><span></span>
<?php foreach (['infected' => ['A site became infected', 'dot-r'], 'suspicious' => ['A site became suspicious', 'dot-y'], 'clean' => ['A site is clean again', 'dot-g']] as $pk => [$pl, $pd]): ?>
          <label class="vt-check"><input type="checkbox" name="vt-pn" value="<?= $pk ?>"> <?= $pd ? '<span class="vt-dot ' . $pd . '"></span> ' : '' ?><?= VtI18n::htmlText($pl, $vtLanguage) ?></label>
          <select class="vt-pn-style" data-k="<?= $pk ?>" aria-label="How &quot;<?= VtI18n::htmlText($pl, $vtLanguage) ?>&quot; shows in Plesk" onchange="vtPnStyleUi(this)">
            <option value="Alert"><?= VtI18n::htmlText('Alert', $vtLanguage) ?></option><option value="Warning"><?= VtI18n::htmlText('Warning', $vtLanguage) ?></option><option value="Information"><?= VtI18n::htmlText('Information', $vtLanguage) ?></option><option value="None"><?= VtI18n::htmlText('None', $vtLanguage) ?></option>
          </select>
          <button class="vt-btn ghost vt-pn-test" type="button" onclick="vtPanelTest(this,'<?= $pk ?>')" title="<?= VtI18n::htmlText('Send a test of this kind in the chosen style', $vtLanguage) ?>"><?= VtI18n::htmlText('Test', $vtLanguage) ?></button>
<?php endforeach; ?>
        </div>
        <div class="hint" style="margin:8px 0 0"><?= VtI18n::htmlText('Plesk lists notifications under the bell. Alerts are critical notifications; warnings and information have lower priority. ', $vtLanguage) ?><strong><?= VtI18n::htmlText('Test', $vtLanguage) ?></strong><?= VtI18n::htmlText(' sends a notification using the selected type and saves that choice. Status changes are grouped within 5 minutes. Plesk also has notification controls under ', $vtLanguage) ?><em><?= VtI18n::htmlText('Tools &amp; Settings → Notifications → Panel', $vtLanguage) ?></em>.</div>
      <div class="vt-save-row"><button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button></div>
    </div>

    <div class="vt-card" id="vt-ms-card" style="display:none" data-toc="<?= VtI18n::htmlText('E-mail sender', $vtLanguage) ?>">
      <h3><?= VtI18n::htmlText('E-mail sender', $vtLanguage) ?></h3>
      <div class="hint">The address every e-mail of Stingy Scanner is sent from: the Pwned? warnings to site administrators and the status notifications.
        It is also used as the envelope sender, so receiving mail servers check SPF, DKIM and DMARC against this address. Empty = your Plesk administrator address<span id="vt-ms-default"></span>.</div>
      <div class="vt-settings-numbers" style="margin-top:10px">
        <div class="vt-field wide"><label for="vt-ms-from"><?= VtI18n::htmlText('Sender address', $vtLanguage) ?></label><input type="email" id="vt-ms-from" placeholder="webmaster@example.com" autocomplete="off" spellcheck="false" style="width:100%"></div>
        <div class="vt-field" style="grid-column:span 4"><label for="vt-ms-name"><?= VtI18n::htmlText('Sender name', $vtLanguage) ?></label><input type="text" id="vt-ms-name" placeholder="<?= VtI18n::htmlText('Company name in Plesk', $vtLanguage) ?>" maxlength="100" style="width:100%"></div>
      </div>
      <div class="vt-pw-add"><button type="button" class="vt-btn" onclick="vtMsCheck()"><?= VtI18n::htmlText('Check SPF, DKIM and DMARC', $vtLanguage) ?></button>
        <input type="email" id="vt-ms-testto" placeholder="<?= VtI18n::htmlText('send a test to…', $vtLanguage) ?>" autocomplete="off"><button type="button" class="vt-btn ghost" onclick="vtMsTest()"><?= VtI18n::htmlText('Send test', $vtLanguage) ?></button>
        <span class="hint"><?= VtI18n::htmlText('check and test use the saved address; save first', $vtLanguage) ?></span></div>
      <div id="vt-ms-result"></div>
      <div class="vt-save-row">
        <button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button>
      </div>
    </div>

<?php include __DIR__ . '/queue-scheduling.php'; // Settings → Queue Management & Scan Scheduling ?>

    <div class="vt-set-group" id="vt-grp-maint" data-toc-group="<?= VtI18n::htmlText('Maintenance', $vtLanguage) ?>"><h2><?= VtI18n::htmlText('Maintenance', $vtLanguage) ?></h2><span><?= VtI18n::htmlText('Housekeeping', $vtLanguage) ?></span></div>
    <div class="vt-card" id="vt-stats-card" style="display:none" data-toc="<?= VtI18n::htmlText('Talk to mama (statistics)', $vtLanguage) ?>">
      <h3><?= VtI18n::htmlText('Installation statistics', $vtLanguage) ?></h3>
      <label class="vt-radio"><input type="checkbox" id="vt-stats-share">
        <span><strong><?= VtI18n::htmlText('Talk to mama: Share installation statistics', $vtLanguage) ?></strong><br>
        <span class="hint">Off by default; nothing is sent until you tick this and save. When on, StingyScan sends your server’s hostname, StingyScan version, number of hosted websites, and a random installation ID
          to stats.digizaal.nl once a week. Digizaal uses this information to count active installations and understand which versions and hosting sizes it supports.
          Individual server details are visible to Digizaal. You can turn sharing off again at any time: untick this and save. StingyScan does not send hosted domain names, customer information, API keys, or scan results.</span></span></label>
      <div class="vt-stats-info" id="vt-stats-info"></div>
      <div class="vt-save-row">
        <button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button>
      </div>
    </div>

    <div class="vt-card" id="vt-lr-card" style="display:none" data-toc="<?= VtI18n::htmlText('Log rotation', $vtLanguage) ?>">
      <h3><?= VtI18n::htmlText('Log rotation', $vtLanguage) ?></h3>
      <div class="hint">Keeps the scan logs small. A log larger than the limit is compressed to an old copy and a new log is started. Server-wide; checked every 5 minutes.</div>
      <div class="vt-settings-numbers">
        <div class="vt-field">
          <label for="vt-s-log-mb"><?= VtI18n::htmlText('Rotate above (MB)', $vtLanguage) ?></label>
          <input type="number" id="vt-s-log-mb" min="1" max="100" value="5">
        </div>
        <div class="vt-field">
          <label for="vt-s-log-keep"><?= VtI18n::htmlText('Old copies to keep', $vtLanguage) ?></label>
          <input type="number" id="vt-s-log-keep" min="1" max="30" value="5">
        </div>
        <div class="vt-field">
          <label for="vt-s-log-days"><?= VtI18n::htmlText('Delete copies after (days)', $vtLanguage) ?></label>
          <input type="number" id="vt-s-log-days" min="1" max="365" value="90">
        </div>
      </div>
      <div class="hint" id="vt-lr-info" style="margin-top:10px"></div>
      <div class="vt-save-row">
        <button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button>
      </div>
    </div>

  </div>

  <!-- About -->
  <div class="vt-panel" id="vtpanel-about">
    <div class="vt-about">
      <div class="vt-card vt-about-hero">
        <img class="vt-about-logo" src="<?= htmlspecialchars(($this->baseUrl ?: '') . 'images/logo-128.png') ?>" alt="" width="64" height="64">
        <div>
          <h3 style="margin:0 0 4px">Why Stingy Scanner exists</h3>
          <div class="vt-about-sub">A reputation scanner, and a helper to win a site's good name back</div>
          <p><strong>What happens when a WordPress administrator is pwned.</strong> Passwords from old data breaches are traded by the billion,
          and bots try them on every WordPress login page. When an administrator once used the same password elsewhere, the attacker simply logs in.
          The site gets infected, and its reputation goes down fast: it lands on the blocklists of security vendors, and the
          web shields that people buy or get with their computer (antivirus suites, browser protection, Chrome and Firefox warnings) block it for every visitor.
          Even your e-mail suffers: a message can be refused or sent to spam only because it mentions your website, which is now listed as a malware site.
          And one hacked site can drag down the server's IP address and every other site on it.</p>
          <p><strong>What this tool does about it.</strong> Stingy Scanner shows the damage to a site's reputation as soon as it happens, and helps you get delisted again
          after cleaning: which vendors flag the site, a review request per vendor, and the history until every one of them has removed it.
          It looks at reputation only: it does not scan files or databases on the server.</p>
          <p><strong>Free to run.</strong> Stingy Scanner is built for the free APIs of external services (VirusTotal, Google Safe Browsing),
          and spends their limited quota carefully, so it works completely free of charge.</p>
        </div>
      </div>

      <div class="vt-card">
        <h3>Who this tool is for</h3>
        <p>For hosting companies, agencies and server admins who look after <strong>more sites than VirusTotal's free API can check in a day</strong>.
        The free key allows 500 requests per day and 4 per minute. With 500 sites or more you can't check them all daily,
        and a simple scanner burns the whole quota before you get to the site you just cleaned up.</p>
        <ul class="vt-about-list">
          <li><strong>Every site gets its turn.</strong> The nightly scan picks up where it stopped, so all sites are checked in rotation, however many there are.</li>
          <li><strong>Quota left for you.</strong> Part of the daily budget is always kept for manual rescans, for the moment you need one.</li>
          <li><strong>No wasted calls.</strong> Results are cached: clean sites are re-checked after 7 days, infected or suspicious sites after 12 hours by default.</li>
          <li><strong>One overview.</strong> All sites with their status on one page and on the Plesk Home page, so a flagged site stands out right away.</li>
        </ul>
      </div>

      <div class="vt-card">
        <h3>Cleaned, but still red?</h3>
        <p>The status in this extension comes from <strong>VirusTotal</strong>, not from the files on your server. VirusTotal shows what dozens of
        security vendors think of the site, and each vendor keeps its own blocklist. After you clean a site, it can stay
        <strong>infected</strong> or <strong>suspicious</strong> here for days or even weeks, until those vendors check it again and take it off their list.</p>
        <ul class="vt-about-list">
          <li><strong>Click the score</strong> (for example <em>8/92 · Why?</em>) to see which vendors flag the site, with a link per vendor to ask for a review.</li>
          <li><strong>Click Rescan</strong> after cleaning. VirusTotal then asks all vendors again; the ones that find nothing turn clean right away.</li>
          <li><strong>Ask the rest for a review</strong>, and for Chrome warnings use Google Search Console. Then rescan again after a few days.</li>
        </ul>
        <p class="hint">Before asking for a review, make sure the site is really clean and safe: updates installed, unused plugins removed and all passwords changed. Otherwise it is soon hacked again and listed again.</p>
      </div>

      <div class="vt-card">
        <h3>Help and support</h3>
        <p>Questions, a problem or an idea? The Stingy Scanner page has the answers to common questions and how to reach Digizaal.</p>
        <a class="vt-btn ghost" href="https://www.digizaal.nl/stingy-scanner/#support" target="_blank" rel="noopener">Support &rarr;</a>
        <a class="vt-btn ghost" href="https://www.digizaal.nl/stingy-scanner/privacy/" target="_blank" rel="noopener">Privacy policy &rarr;</a>
      </div>

      <div class="vt-card">
        <h3>What's new</h3>
        <p>You are using version <strong><?= htmlspecialchars($this->version ?: '?') ?></strong>. See what changed in this version and in every version before it.</p>
        <a class="vt-btn ghost" href="https://github.com/dzaal/StingyScan-for-Plesk/releases/latest" target="_blank" rel="noopener">Latest changes &rarr;</a>
        <a class="vt-btn ghost" href="https://github.com/dzaal/StingyScan-for-Plesk/blob/main/CHANGELOG.md" target="_blank" rel="noopener">All versions &rarr;</a>
      </div>

      <div class="vt-card">
        <h3>License and trademarks</h3>
        <p>&copy; 2026 Dirk Zaal, trading as Digizaal. All rights reserved. Stingy Scanner, its code, design and the way it works, is the intellectual property of Dirk Zaal. You may install and use it exactly as published, free of charge; changing or distributing it needs written permission. <a href="https://github.com/dzaal/StingyScan-for-Plesk/blob/main/LICENSE" target="_blank" rel="noopener">License &rarr;</a></p>
        <p class="hint">Stingy Scanner is an independent product. It is not affiliated with, endorsed or sponsored by VirusTotal, Google, Gen Digital (AVG, Avast), or WebPros (Plesk).</p>
        <p class="hint">The following are trademarks or registered trademarks of their respective owners, used here only to identify their products and services: <strong>VirusTotal</strong>, <strong>Google Safe Browsing</strong> and <strong>Chrome</strong> — Google LLC; <strong>AVG</strong> and <strong>Avast</strong> — Gen Digital Inc.; <strong>Plesk</strong> — WebPros International GmbH; <strong>WordPress</strong> — WordPress Foundation. All logos displayed next to these names are the property of their respective owners. Stingy Scanner does not claim any rights to them. <a href="https://github.com/dzaal/StingyScan-for-Plesk#trademarks" target="_blank" rel="noopener">Full trademark notice &rarr;</a></p>
      </div>

      <div class="vt-card vt-coffee">
        <div class="vt-coffee-cup" aria-hidden="true">&#9749;</div>
        <div style="flex:1">
          <h3 style="margin:0 0 4px">Buy me a cup of coffee</h3>
          <p style="margin:0">Stingy Scanner is free. If it saves you time or catches a hacked site, a coffee is a nice way to say thanks.</p>
        </div>
        <?php if ($this->paypalUrl): ?>
          <a class="vt-paypal" href="<?= htmlspecialchars($this->paypalUrl) ?>" target="_blank" rel="noopener">
            <span class="vt-paypal-pp">Pay<b>Pal</b></span> Buy me a coffee &middot; $3
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div><!-- #vt-wrap -->

<div class="vt-toasts" id="vt-toasts"></div>

<script src="<?= htmlspecialchars(($this->baseUrl ?: '') . 'js/cron-forecast.js?v=6') ?>"></script>
<script src="<?= htmlspecialchars(($this->baseUrl ?: '') . 'js/scan-schedule.js?v=1') ?>"></script>
<script>
<?= VtI18n::runtime() ?>
const vtI18n = StingyI18n.create(<?= json_encode($vtLanguage) ?>, <?= json_encode(VtI18n::catalog($vtLanguage), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);

// Opened inside a Plesk frame (e.g. a custom button with "Open URL in Plesk"):
// that nests a second Plesk UI, so notifications appear twice. Break out.
try{ if(window.top!==window && top.location.origin===location.origin) top.location.replace(location.href); }catch(e){}
(function(){
window.vtSetLanguage=function(language){const u=new URL(location.href);if(['en','nl','de','fr','es','it','tr'].includes(language))u.searchParams.set('language',language);else u.searchParams.delete('language');location.assign(u.href);};
const BASE = <?= json_encode($this->baseUrl ?: '') ?> || location.pathname;
const BRAND_IMG = <?= json_encode(($this->baseUrl ?: '') . 'images/brands/') ?>;

const BRAND_ICO = {virustotal:1,avast:1,avg:1,google:1,146:'avast',147:'avg'};
/** Brand favicon: cls defaults to 20px settings size; pass 'vt-brand-ico-btn' for 14px button size */
function vtBrandIco(id,cls='vt-brand-ico'){const k=BRAND_ICO[id]; if(!k) return ''; const f=k===1?id+'.png':(k.includes('.')?k:k+'.png'); return '<img class="'+cls+'" src="'+BRAND_IMG+f+'" alt="" width="20" height="20">';}

// Keep --vt-header-h in sync so the fixed Scan Monitor panel starts right below the app header
function vtSyncHeaderH(){
  const brand=document.querySelector('.vt-brand');
  const banner=document.getElementById('vt-update-banner');
  const h=(brand?brand.offsetHeight:56)+((banner&&banner.offsetHeight>0)?banner.offsetHeight:0);
  document.documentElement.style.setProperty('--vt-header-h',h+'px');
}
window.addEventListener('resize',vtSyncHeaderH);
document.addEventListener('DOMContentLoaded',vtSyncHeaderH);

let domains=[], results={}, budget={}, activeFilter='all', gsb={enabled:false};
let fsOpen={}, reviews={}, histSites=new Set(), siteHist={}, avast={products:[]}, alertIds={}, myEmail='', reviewFrom={name:'',company:''}; // fsOpen: the site whose details panel is open
let scanQueue=[], inFlight=0;
// Server-side rescan queue (declared early: rowHTML reads it)
let serverQueue=[], serverQueueAt={}, serverQueuePoll=null, srvSkipped={};
// What the server's queue processor (cron) is doing: the domain it checks now, when it may take each waiting one, its next run
let serverCurrent=null, serverTakeAt={}, serverNextRun=0, serverClockSkew=0;
const SRV_STEP={submit:'asking VirusTotal for a new analysis',analysing:vtI18n.literal('VirusTotal is analysing the site'),
  fetch:'fetching the fresh report',ratewait:'waiting for VirusTotal\'s rate limit'};
const srvNow=()=>Date.now()/1000+serverClockSkew; // the server's clock, in seconds
function srvBusy(d){ return serverCurrent?.domain===d; }
function srvPos(d){ return serverQueue.filter(x=>!srvBusy(x)).indexOf(d)+1; }
const MAX_C=1;          // one at a time to stay within VT rate limits
const PUMP_DELAY=15500; // 15.5s between requests = safe for 4 req/min free tier
const MAX_PUMP=10;      // max domains to auto-scan per page load (cron handles bulk)
const LABELS={
  infected:vtI18n.literal('Infected'),suspicious:vtI18n.literal('Suspicious'),clean:vtI18n.literal('Clean'),
  loading:'Loading',pending:vtI18n.literal('Queued'),error:vtI18n.literal('Error'),
  ratelimit:'Rate limit',quota_exceeded:'Quota exceeded',budget_exceeded:vtI18n.literal('Daily limit'),
  scanning:'Scanning...',waiting:vtI18n.literal('VT processing...'),nokey:'Needs API key',unchecked:'Not checked'
};
let external=[], extSet=new Set(), extAsk=null; // sites not hosted on this server, added by hand
let owners={}, grpClosed=new Set();
let websiteRouting={}; // aliases and redirects per site (VtDomainRouting)
function domainRoutingHTML(domain){
  const r=websiteRouting[domain];if(!r||!['alias','redirect','frame'].includes(r.kind))return '';
  let u;try{u=new URL(r.target);}catch{return '';}
  if(!['http:','https:'].includes(u.protocol)||u.username||u.password)return '';
  const display=u.host+(u.pathname==='/'?'':u.pathname),link='<a href="'+vtEsc(u.origin+u.pathname)+'" target="_blank" rel="noopener">'+vtEsc(display)+'</a>';
  const code=[301,302,303,307,308].includes(Number(r.code))?Number(r.code):null;
  const key=r.kind==='frame'?'Frame redirect to {target}':r.kind==='alias'&&!code?'Alias for {target}':code?'{code} redirect to {target}':'Redirect to {target}';
  const label=vtEsc(vtI18n.format(key,{code,target:'__VT_ROUTE_TARGET__'})).replace('__VT_ROUTE_TARGET__',link);
  return '<div class="vt-domain-route" title="'+vtEsc(vtI18n.text(r.source==='plesk'?'Configured in Plesk':'Observed HTTP redirect'))+'">↪ '+label+'</div>';
}
let noKey=false; // no (valid) VirusTotal API key: don't look anything up yet
const DOT_CLS={infected:'dot-r',suspicious:'dot-y',clean:'dot-g',pending:'dot-b'};
// Dangerous VT tags to highlight
const DANGER_TAGS=['malware','phishing','spam','ransomware','trojan','malicious','phishing-site','malware-site'];

// ── Init ──────────────────────────────────────────────────────
let vtPageLoadCount=0,vtLoadHideTimer=null;
function vtPageLoadStart(label){
  vtPageLoadCount++;if(vtLoadHideTimer){clearTimeout(vtLoadHideTimer);vtLoadHideTimer=null;}
  document.getElementById('vt-load-bar')?.classList.remove('vt-load-done');vtLoadProgress(10,label||vtI18n.text('Loading…'),'');document.getElementById('vt-load-fill')?.classList.add('ticking');
  let done=false;return ()=>{if(done)return;done=true;vtPageLoadCount=Math.max(0,vtPageLoadCount-1);if(!vtPageLoadCount){vtStopLoadTick();vtLoadProgress(100,vtI18n.text('Ready'),'');}else document.getElementById('vt-load-fill')?.classList.add('ticking');};
}
function vtTrackPageLoad(promise,label){if(!promise?.then)return promise;const done=vtPageLoadStart(label);promise.then(done,done);return promise;}
function vtLoadProgress(pct,msg,sub){
  if(pct>=100&&vtPageLoadCount>0){pct=96;msg=vtI18n.text('Finishing background data…');}
  const bar=document.getElementById('vt-load-bar');
  if(!bar) return;
  if(msg) document.getElementById('vt-load-msg').textContent=msg;
  if(sub!==undefined){ const el=document.getElementById('vt-load-sub'); if(el) el.textContent=sub; }
  document.getElementById('vt-load-fill').style.width=Math.min(pct,100)+'%';
  document.getElementById('vt-load-pct').textContent=Math.min(pct,100)+'%';
  if(pct<100){if(vtLoadHideTimer)clearTimeout(vtLoadHideTimer);bar.classList.remove('vt-load-done');}
  if(pct>=100&&!vtPageLoadCount)vtLoadHideTimer=setTimeout(()=>{if(!vtPageLoadCount)bar.classList.add('vt-load-done');},600);
}

let _ltTimer=null;
function vtStartLoadTick(){
  document.getElementById('vt-load-fill')?.classList.add('ticking');
}
function vtStopLoadTick(){
  if(_ltTimer){ clearInterval(_ltTimer); _ltTimer=null; }
  document.getElementById('vt-load-fill')?.classList.remove('ticking');
}

let vtDashboardInitPromise=null;
function vtEnsureDashboardInit(){
  if(!vtDashboardInitPromise){const done=vtPageLoadStart(vtI18n.text('Loading Stingy Scanner…'));vtDashboardInitPromise=init().then(()=>{vtRouteReady=true;vtApplyRoute(true);}).catch(e=>{console.error('Stingy Scanner dashboard initialization failed',e);}).finally(done);}
  return vtDashboardInitPromise;
}
function vtStartApp(){
  const route=vtParseRoute();
  if(route?.tab==='tools'&&['dbscan','frameworks'].includes(route.tool)){
    vtRouteReady=true;vtApplyRoute(true);
    return Promise.resolve();
  }
  return vtEnsureDashboardInit();
}
async function init(){
  // Phase 1 — fast: get domain list only, render table skeleton immediately
  vtLoadProgress(5,vtI18n.literal('Connecting to StingyScan…'),'Requesting domain list from server');
  const quick=await vtFetch('?action=domains-quick').catch(()=>({}));
  websiteRouting=quick.routing||websiteRouting;
  domains=quick.domains||[];
  budget=quick.budget||{};
  vtSet('vt-cnt-all',domains.length);
  updateBudget();
  for(const d of domains) if(!results[d]) results[d]={status:'loading',domain:d};
  vtSyncViewSeg();
  renderTable(); updateCounts();
  vtLoadProgress(30,`Found ${domains.length} domain${domains.length===1?'':'s'}…`,`Loading scan data for ${domains.length} site${domains.length===1?'':'s'}`);
  vtStartLoadTick();

  // Phase 2 — full data and settings in parallel
  vtBuildToc(); // show static settings TOC immediately while data loads
  const pending=new Set(['Scan results','Settings']);
  const loaded=label=>{pending.delete(label);vtLoadProgress(pending.size?65:85,vtI18n.text('Loading…'),[...pending].map(x=>vtI18n.text(x)).join(' · '));};
  const [data,cfg]=await Promise.all([
    vtFetch('?action=all&bootstrap=1').catch(()=>({})).finally(()=>loaded('Scan results')),
    vtFetch('?action=get-settings&bootstrap=1').catch(e=>({error:vtRequestError(e)})).finally(()=>loaded('Settings'))
  ]);
  vtStopLoadTick();
  vtLoadProgress(90,vtI18n.literal('Building dashboard…'),'Rendering site list and vendor data');
  external=data.external||[]; extSet=new Set(external.map(x=>x.domain)); vtRenderExternal();
  websiteRouting=data.routing||websiteRouting;
  panelUrl=data.panel||{}; domains=data.domains||domains; owners=data.owners||{}; results=data.results||{};
  budget=data.budget||budget; reviews=data.reviews||{}; if(data.vendors?.vendors){ VENDORS=data.vendors.vendors; vendorSrc=data.vendors.source; } alertIds=data.alert_ids||{}; myEmail=data.my_email||''; reviewFrom=data.review_from||reviewFrom; histSites=new Set(data.history||[]); avast=data.avast||{products:[]}; gsb=data.gsb||{enabled:false}; infectedSince=data.detected_since||{};
  vtSet('vt-cnt-all',domains.length);
  vtSyncViewSeg();
  updateBudget(); renderTable(); updateCounts(); vtRenderExternal();
  vndLoaded=true; vtVendorsRender(); // the scan results are in: draw the vendor list (and its badges) now

  if(vtSettingsValid(cfg)&&(!cfg.has_key||cfg.api_key_invalid)) document.getElementById('vt-api-warning').style.display='flex';
  loadSettingsForm(cfg); // also rebuilds TOC with dynamic sections
  if(!vtSettingsValid(cfg)) return; // Unknown settings must never be treated as a missing API key.
  if(!cfg.has_key||cfg.api_key_invalid){
    // Without a working key every lookup fails: show the sites as waiting for a key, not as errors
    noKey=true;
    for(const d of domains) if(!results[d]||results[d].status==='error') results[d]={status:'nokey',domain:d};
    scanQueue=[]; renderTable(); updateCounts();
    return;
  }

  // Auto-pump: only scan truly unseen domains (no cache at all) + errors
  // Cron handles bulk stale refresh; web UI just fills gaps
  scanQueue=domains
    .filter(d=>!results[d]||['error','ratelimit','pending'].includes(results[d].status))
    .slice(0, MAX_PUMP);
  updateCounts();
  pump();

  // Check server queue — show any domains queued from a previous browser session
  vtPollServerQueue().then(()=>{ if(serverQueue.length) startServerQueuePoll(); });
}
let updateChecking=false, updateInstalling=false;
async function vtCheckUpdate(fresh=false){
  if(updateChecking||updateInstalling) return;
  updateChecking=true;
  const btn=document.getElementById('vt-update-check-btn'), state=document.getElementById('vt-update-check-state');
  if(btn) btn.disabled=true;
  if(state&&fresh) state.textContent=vtI18n.literal('Checking GitHub…');
  try{
    const r=await vtFetch('?action=check-update'+(fresh?'&fresh=1':''));
    if(r.error) throw new Error(r.error);
    if(r.catalog){if(btn) btn.hidden=true;return;}
    if(state) state.textContent=r.update_available?'v'+r.latest+vtI18n.literal(' available'):vtI18n.literal('Up to date · v')+r.current;
    if(!r.update_available){document.getElementById('vt-update-banner').style.display='none';vtSyncHeaderH();return;}
    const releaseLink='<a href="'+vtEsc(r.url)+vtI18n.literal('" target="_blank" rel="noopener">release notes</a>');
    let installBtn='';
    if(r.zip&&scIsAdmin) installBtn='<button class="vt-update-btn" id="vt-update-install-btn" data-zip="'+vtEsc(r.zip)+'" data-ver="'+vtEsc(r.latest)+'" onclick="vtInstallUpdate(this.dataset.zip,this.dataset.ver)">Install v'+vtEsc(r.latest)+'</button>';
    document.getElementById('vt-update-msg').innerHTML=
      'Version <strong>v'+vtEsc(r.latest)+'</strong> is available (you have v'+vtEsc(r.current)+') — '+releaseLink+installBtn;
    document.getElementById('vt-update-banner').style.display='flex';vtSyncHeaderH();
  }catch(e){if(state) state.textContent=vtI18n.literal('Update check failed: ')+(e.message||'connection error');}
  finally{updateChecking=false;if(btn) btn.disabled=false;}
}
window.vtCheckUpdate=vtCheckUpdate;
window.vtInstallUpdate=async function(zip,ver){
  updateInstalling=true;
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  const btn=document.getElementById('vt-update-install-btn');
  btn.disabled=true; btn.innerHTML='<span class="vt-spin"></span> Installing…';
  const fail=(msg)=>{document.getElementById('vt-update-msg').textContent=vtI18n.literal('Update failed: ')+msg;};
  try{
    const res=await fetch(BASE+'?action=install-update',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},body:new URLSearchParams({version:ver})});
    const j=await res.json();
    if(!res.ok||!j.ok) throw new Error(j.error||vtI18n.literal('Could not start updater'));
    document.getElementById('vt-update-msg').textContent='Downloading and installing v'+ver+'…';
    for(let i=0;i<150;i++){
      await new Promise(resolve=>setTimeout(resolve,2000));
      let status;
      try{status=await vtFetch('?action=update-status');}catch(e){continue;}
      if(status.state==='failed'||status.error) throw new Error(status.error||status.message||'Plesk rejected the update');
      if(status.state==='done'){
        const installed=await vtFetch('?action=check-update');
        if(installed.current!==ver) throw new Error('Plesk finished, but the installed version is '+installed.current+' instead of '+ver);
        location.reload(); return;
      }
    }
    throw new Error('Update has not finished. Reload to check the installed version.');
  }catch(e){fail(e.message||vtI18n.literal('Connection lost. Reload to check the installed version.'));}
  finally{updateInstalling=false;}
};

function isStale(d){
  if(!results[d]||!results[d].cached_at) return true;
  const st=results[d].status;
  if(st==='error'||st==='ratelimit') return true;
  const ttl=['infected','suspicious'].includes(st)?86400:30*86400;
  return (Date.now()/1000-results[d].cached_at)>ttl;
}

// Shareable client-side routes; hashes retain Plesk's existing controller URLs and permissions.
let vtRouteReady=false,vtRouteApplying=false,vtRouteSite=null,vtRouteWritePending=false,vtLastRouteHash=null;
function vtParseRoute(hash=location.hash){
  if(hash&&!hash.startsWith('#/'))return null; // Preserve existing in-page anchors.
  const path=(hash||'#/dashboard').slice(2).split('?')[0].split('/').filter(Boolean);
  try{for(let i=0;i<path.length;i++)path[i]=decodeURIComponent(path[i]);}catch{return {tab:'dashboard',filter:'all'};}
  const first=path[0]||'dashboard';
  const filters={all:'all',infected:'infected',suspicious:'suspicious',clean:'clean',queued:'pending',queue:'pending',pending:'pending',error:'error'};
  if(first==='dashboard')return {tab:'dashboard',filter:filters[path[1]]||'all'};
  if(first==='site'&&path[1])return {tab:'dashboard',site:path[1]};
  if(first==='statistics'||first==='trend')return {tab:'trend'};
  if(first==='settings')return {tab:'settings',section:/^[a-z0-9-]+$/.test(path[1]||'')?path[1]:null};
  if(first==='about')return {tab:'about'};
  if(first==='tools')return {tab:'tools',tool:['vendors','log'].includes(path[1])?path[1]:null};
  if(first==='log')return {tab:'tools',tool:'log'};
  if(first==='scan-monitor')return {tab:'dashboard',filter:'all',monitor:true};
  return {tab:'dashboard',filter:'all'};
}
function vtCurrentRouteHash(){
  const tab=document.getElementById('vt-wrap')?.dataset.tab||'dashboard';
  if(tab==='trend')return '#/statistics';
  if(tab==='tools')return '#/tools'+(currentTool?'/'+currentTool:'');
  if(tab==='settings'||tab==='about')return '#/'+tab;
  if(vtRouteSite&&fsOpen[vtRouteSite]==='vt')return '#/site/'+encodeURIComponent(vtRouteSite);
  return '#/dashboard'+(activeFilter&&activeFilter!=='all'?'/'+(activeFilter==='pending'?'queued':activeFilter):'');
}
function vtRouteSync(){
  if(vtRouteApplying||vtRouteWritePending)return;
  vtRouteWritePending=true;
  queueMicrotask(()=>{
    vtRouteWritePending=false;if(vtRouteApplying)return;
    const hash=vtCurrentRouteHash();
    if(location.hash!==hash)history.pushState(null,'',hash);
    vtLastRouteHash=hash;
  });
}
function vtApplyRoute(force=false){
  if(!force&&location.hash===vtLastRouteHash)return;
  const route=vtParseRoute();if(!route)return;
  vtLastRouteHash=location.hash;vtRouteApplying=true;
  try{
    if(vtRouteSite&&vtRouteSite!==route.site){const previous=vtRouteSite;vtRouteSite=null;vtFsClose(previous);}
    vtShowTab(route.tab);
    if(route.tab==='dashboard'){
      if(route.site){
        if(!vtRouteReady)return;
        const domain=route.site;
        if(!domains.includes(domain)){vtToast(vtI18n.text('This site is not available in your account.'),'warn');return;}
        const search=document.getElementById('vt-search');if(search)search.value='';
        vtSetFilter('all');
        if(owners[domain]){const group=grpKey(owners[domain]);grpManual.add(group);grpClosed.delete(group);}
        renderTable();vtRouteSite=domain;
        if(fsOpen[domain]!=='vt')vtWhyClick(domain);
        requestAnimationFrame(()=>document.getElementById('vtfs-'+rid(domain))?.scrollIntoView({block:'center',behavior:'auto'}));
      }else{
        vtRouteSite=null;
        const search=document.getElementById('vt-search');if(search)search.value='';
        vtSetFilter(route.filter||'all');
      }
      if(route.monitor&&vtRouteReady)vtQueueOpen();
    }else if(route.tab==='tools'){
      const tool=route.tool&&document.getElementById('vtool-'+route.tool)?route.tool:null;
      if(vtRouteReady)vtToolSelect(tool);
    }else if(route.tab==='trend'){
      if(vtRouteReady)vtLoadTrend();
    }else if(route.tab==='settings'&&route.section&&vtRouteReady){
      requestAnimationFrame(()=>{
        const aliases={virustotal:'vt','api-key':'vt','review-requests':'review',notifications:'notify'};
        const target=document.getElementById('vt-set-'+(aliases[route.section]||route.section));
        if(target&&target.style.display!=='none')target.scrollIntoView({block:'start',behavior:'auto'});
      });
    }
  }finally{vtRouteApplying=false;}
}
window.vtNavigate=function(path){
  const hash='#/'+path.replace(/^#?\/?/,'');
  if(location.hash!==hash)history.pushState(null,'',hash);
  vtApplyRoute(true);
};
window.addEventListener('hashchange',()=>vtApplyRoute());
window.addEventListener('popstate',()=>vtApplyRoute());

// ── Tabs ──────────────────────────────────────────────────────
window.vtShowTab=function(name){
  if(name!=='tools')vtEnsureDashboardInit();
  document.querySelectorAll('.vt-tab').forEach(t=>t.classList.remove('active'));
  document.querySelectorAll('.vt-panel').forEach(p=>p.classList.remove('active'));
  document.getElementById('vtab-'+name)?.classList.add('active');
  document.getElementById('vtpanel-'+name)?.classList.add('active');
  document.getElementById('vt-wrap')?.setAttribute('data-tab',name); // the API usage rings in the header are for the Dashboard only
  vtRouteSync();
  if(name==='dashboard'&&typeof vtCarrySearch==='function')vtCarrySearch(document.getElementById('vtpanel-dashboard'));
};

// ── Tools ──────────────────────────────────────────────────────
let currentTool=null;
// One search word across the tools and the Dashboard: what you search in one, the next one shows (red, flashing once)
const VT_SHARED_SEARCH=['vt-search','vt-vnd-q','vt-log-q'];
let vtSharedQ='';
// Shift-click range selection in every list with row checkboxes:
// click one checkbox, shift-click another, and all enabled ones in between get the same state
let vtRangeAnchor=null;
function vtRangeKey(cb){return cb.getAttribute('aria-label')||cb.dataset.domain||cb.dataset.dbsComment||cb.getAttribute('onchange')||'';}
function vtRangeBoxes(cb){const scope=cb.closest('tbody')||cb.closest('table');return scope?[...scope.querySelectorAll('input[type=checkbox]')].filter(x=>x.closest('tbody')===cb.closest('tbody')):[];}
if(typeof document!=='undefined'){
  document.addEventListener('mousedown',e=>{const t=e.target;if(e.shiftKey&&t?.matches?.('tbody input[type=checkbox]'))e.preventDefault();},true);
  document.addEventListener('click',e=>{
    const cb=e.target;if(!cb?.matches?.('tbody input[type=checkbox]')||cb.disabled)return;
    const scope=(cb.closest('table')?.id||cb.closest('[id]')?.id||'');
    if(e.shiftKey&&vtRangeAnchor&&vtRangeAnchor.scope===scope){
      const boxes=vtRangeBoxes(cb),a=boxes.findIndex(x=>vtRangeKey(x)===vtRangeAnchor.key),b=boxes.indexOf(cb);
      if(a>=0&&b>=0&&a!==b){const on=cb.checked,range=boxes.slice(Math.min(a,b),Math.max(a,b)+1).filter(x=>!x.disabled),how=cb.getAttribute('onchange')||'';
        // Known lists: update the selection once and render once (one change per row re-rendered the whole list each time)
        {cb.dispatchEvent(new Event('change',{bubbles:true})); // the clicked one first: a re-render by a handler would swallow its own change
          for(const x of range){if(x===cb||x.checked===on)continue;x.checked=on;x.dispatchEvent(new Event('change',{bubbles:true}));}}}
    }
    vtRangeAnchor={scope,key:vtRangeKey(cb)};
  },true);
}
if(typeof document!=='undefined')document.addEventListener('input',e=>{const t=e.target;if(!e.isTrusted||!t)return;if(VT_SHARED_SEARCH.includes(t.id)||false){vtSharedQ=t.value.trim()?t.value:'';t.classList.remove('vt-carried');}},true);
function vtCarrySearch(scope){
  if(!scope)return;
  const flash=el=>{el.classList.remove('vt-carried');void el.offsetWidth;if(vtSharedQ)el.classList.add('vt-carried');};
  for(const id of VT_SHARED_SEARCH){const el=document.getElementById(id);if(!el||!scope.contains(el)||el.value===vtSharedQ)continue;el.value=vtSharedQ;el.dispatchEvent(new Event('input',{bubbles:true}));flash(el);}
}
// Each tool's page shows the icon of its card in Tools, large, at the top left: the title, the explanation
// and the search bar sit to the right of it, the lists start below it (see .vt-tool-host in the CSS).
(function vtToolHeroes(){
  document.querySelectorAll('.vt-tool-section').forEach(sec=>{
    const name=sec.id.replace(/^vtool-/,''), ico=document.querySelector('#vtcard-'+name+' .vt-tool-icon');
    if(!ico) return;
    const put=()=>{
      const h=sec.querySelector('h3'), host=h?.parentElement; if(!host||host.querySelector(':scope>.vt-tool-hero')) return;
      const hero=document.createElement('div'); hero.className='vt-tool-hero'; hero.setAttribute('aria-hidden','true');
      hero.style.color=ico.style.color; hero.innerHTML=ico.innerHTML;
      host.classList.add('vt-tool-host'); host.insertBefore(hero,h);
    };
    put();
    new MutationObserver(put).observe(sec,{childList:true,subtree:true});
  });
})();
window.vtToolSelect=function(name){
  vtEnsureDashboardInit();
  currentTool=name;vtRouteSync();
  document.querySelectorAll('.vt-tool-card').forEach(c=>c.classList.remove('active'));
  document.querySelectorAll('.vt-tool-section').forEach(s=>s.classList.remove('active'));
  document.querySelectorAll('.vt-tools-nav-item').forEach(i=>{i.classList.remove('active');i.setAttribute('aria-selected','false');});
  const nav=document.getElementById('vt-tools-nav');
  if(nav) nav.style.display=name?'':'none';
  document.getElementById('vt-tools-home').style.display=name?'none':'';
  if(!name) return;
  document.getElementById('vtcard-'+name)?.classList.add('active');
  document.getElementById('vtool-'+name)?.classList.add('active');
  vtCarrySearch(document.getElementById('vtool-'+name));
  document.getElementById('vtnav-'+name)?.classList.add('active');document.getElementById('vtnav-'+name)?.setAttribute('aria-selected','true');
  if(name==='vendors')    vtVendorsRender();
  if(name==='log')        vtTrackPageLoad(vtLoadLog(),vtI18n.text('Loading…'));
};
function vtToolsBadge(){
  const badge=document.getElementById('vt-tools-badge'); if(!badge) return;
  const total=0;
  if(total>0){ badge.textContent=total>9?'!':total; badge.style.display=''; }
  else badge.style.display='none';
}

// ── Vendors tool ──────────────────────────────────────────────
function vtVendorsBuild(){
  const map={};
  for(const domain of domains){
    const d=results[domain]||{};
    const st=d.status||'';
    const flags=d.flagged_by||[];
    const gThreats=gsb.enabled?(gsb.results?.[domain]?.threats||[]):[];
    const avHit=(avast.products||[]).some(pr=>(avast.results?.[domain]?.[pr.id]?.findings||[]).length);
    // Also a site that only Google or AVG / Avast flags (VirusTotal may call it clean)
    if(!flags.length&&!gThreats.length&&!avHit&&!['infected','suspicious'].includes(st)) continue;
    for(const s of flags){
      const i=s.indexOf(': ');
      const vendor=i>0?s.slice(0,i):s, verdict=i>0?s.slice(i+2):'';
      if(!map[vendor]) map[vendor]=[];
      map[vendor].push({domain,verdict,status:st});
    }
    // Google Safe Browsing
    if(gThreats.length){
      if(!map['Google Safe Browsing']) map['Google Safe Browsing']=[];
      map['Google Safe Browsing'].push({domain,verdict:gThreats.join(', '),status:st});
    }
    // AVG / Avast products
    for(const pr of (avast.products||[])){
      if((avast.results?.[domain]?.[pr.id]?.findings||[]).length){
        const vname=pr.name||pr.id;
        if(!map[vname]) map[vname]=[];
        // A finding is {classification: "URL:Botnet", detection: "URF9C…-0200", raw}: show it as in the site list
        const fs=avast.results[domain][pr.id].findings;
        const verdict=fs.map(f=>typeof f==='string'?f:String(f.classification||f.raw||'flagged').replace(/^URL:/,'')+(f.detection?' ('+f.detection+')':'')).join(', ');
        map[vname].push({domain,verdict:verdict||'flagged',status:st});
      }
    }
  }
  return map;
}
let vndLoaded=false; // true once the scan results of all sites are loaded
window.vtVendorsRender=vtVendorsRender; // called from the search box and the Refresh button
function vtVendorsRender(){
  const box=document.getElementById('vt-vnd-box'), sub=document.getElementById('vt-vnd-sub');
  if(!box) return;
  const map=vtVendorsBuild();
  const vendors=Object.keys(map).sort((a,b)=>map[b].length-map[a].length||a.localeCompare(b));
  const tb=document.getElementById('vttb-vendors'), nb=document.getElementById('vtnb-vendors');
  if(vendors.length){
    if(tb){tb.textContent=vendors.length;tb.style.display='';}
    if(nb){nb.textContent=vendors.length;nb.style.display='';}
  } else {
    if(tb) tb.style.display='none';
    if(nb) nb.style.display='none';
  }
  const totalFlags=Object.values(map).reduce((s,a)=>s+a.length,0);
  if(sub) sub.textContent=vendors.length?vtI18n.format(vendors.length===1?'{count} vendor':'{count} vendors',{count:vendors.length})+', '+vtI18n.format(totalFlags===1?'{count} flag':'{count} flags',{count:totalFlags}):vtI18n.text('no flags');
  if(currentTool!=='vendors')return;
  if(!vndLoaded){ box.innerHTML='<p class="hint"><span class="vt-spin"></span> '+vtEsc(vtI18n.text('Loading the scan results…'))+'</p>'; if(sub) sub.textContent=''; return; }
  if(!vendors.length){ box.innerHTML='<p class="hint">'+vtEsc(vtI18n.text('No sites are currently flagged by any vendor.'))+'</p>'; return; }
  // Search. A word that is part of a flagged domain makes it a site search: only the matching sites, under every
  // vendor that flags them, with a summary of those vendors on top. Otherwise it is a vendor search: the vendors
  // whose name matches, with all their sites. Every word must match the vendor or the domain.
  const words=(document.getElementById('vt-vnd-q')?.value||'').trim().toLowerCase().split(/\s+/).filter(Boolean);
  const shownEl=document.getElementById('vt-vnd-shown');
  const allDomains=new Set(Object.values(map).flatMap(a=>a.map(x=>x.domain.toLowerCase())));
  const siteSearch=words.some(w=>[...allDomains].some(d=>d.includes(w)));
  const hit=(vl,x)=>words.every(w=>vl.includes(w)||x.domain.toLowerCase().includes(w))
    &&(!siteSearch||words.some(w=>x.domain.toLowerCase().includes(w)));
  let h='<div class="vt-vnd-grid">', nV=0, nS=0;
  const found={}; // domain -> vendors that flag it (site search)
  for(const vendor of vendors){
    const vl=vendor.toLowerCase();
    const sites=words.length?map[vendor].filter(x=>hit(vl,x)):map[vendor];
    if(!sites.length) continue;
    nV++; nS+=sites.length;
    if(siteSearch) for(const x of sites) (found[x.domain]=found[x.domain]||[]).push(vendor);
    const k=vtFpKey(vendor), tip=k&&VENDORS[k].advice?VENDORS[k].advice:'';
    vndCopyLists[vendor]=sites.map(s=>s.domain); // the shown sites (search applied): copied one per line
    const shut=!words.length&&vndCollapsed.has(vendor);
    const asked=sites.filter(x=>reviews[x.domain]?.[vendor]).length, done=sites.filter(x=>reviews[x.domain]?.[vendor]?.confirmed_at).length;
    h+='<div class="vt-vnd-group'+(shut?' collapsed':'')+'" data-vendor="'+vtEsc(vendor)+'">';
    // Header row: also the whole section when it is collapsed (click it, or the arrow, to open or close)
    h+='<div class="vt-vnd-head" onclick="vtVndToggle(event,this)">'
      +'<button type="button" class="vt-vnd-tog" aria-expanded="'+(!shut)+'" title="'+vtEsc(vtI18n.text(shut?'Expand':'Collapse'))+'">›</button>'
      +'<span class="vt-vnd-name">'+vtEsc(vendor)+'</span>'
      +'<span class="vt-vnd-cnt">'+vtEsc(vtI18n.format(sites.length===1?'{count} site':'{count} sites',{count:sites.length}))+'</span>'
      +'<span class="vt-vnd-prog vt-vnd-shutonly">'+vtVndProgress(asked,sites.length,done)+'</span>'
      +'<div class="vt-vnd-actions">'
      +((avast.products||[]).some(pr=>pr.name===vendor)
        ?'<button class="vt-vnd-copy vt-vnd-recheck" data-vendor="'+vtEsc(vendor)+'" onclick="vtAvRecheckAll(this.dataset.vendor)" title="'+vtEsc(vtI18n.format('Ask {name} again about every site listed here, one at a time; follow it in the Scan Monitor. Uses no VirusTotal requests.',{name:vendor}))+'">'+vtBrandIco(String((avast.products.find(pr=>pr.name===vendor)||{}).id))+vtEsc(vtI18n.format('Check all again with {name}',{name:vendor}))+'</button>'
        :'')
      +'<button class="vt-vnd-copy" data-vendor="'+vtEsc(vendor)+'" onclick="vtVndCopy(this)" title="'+vtEsc(vtI18n.text('Copy the domain names, one per line'))+'">'+vtEsc(vtI18n.format(sites.length>1?'Copy {count} domain names':'Copy domain name',{count:sites.length}))+'</button>'
      +'</div></div>';
    // How to ask this vendor for a review: the steps, the vendor's own requirements, and what to do afterwards
    h+=vtVndHowTo(vendor,sites,tip);
    // Sites table — same columns as the Why? panel
    h+=vtI18n.literal('<table class="vt-fs-tbl vt-why-tbl"><thead><tr><th style="width:200px">Site</th><th style="width:120px">Verdict</th><th>Ask for a review</th></tr></thead><tbody>');
    for(const {domain,verdict,status} of sites){
      const rev=reviews[domain]?.[vendor];
      const rowCls=rev?' class="asked'+(rev.confirmed_at?' confirmed':'')+'\"':'';
      h+='<tr'+rowCls+'>'
        +'<td><a class="vt-blue-link" onclick="vtVndOpenSite(\''+vtEsca(domain)+'\')">'+vtEsc(domain)+'</a>'
        +' <a href="#" class="vt-vnd-cp" data-copy="'+vtEsc(domain)+'" onclick="return vtCopyDomain(this)" title="'+vtEsc(vtI18n.text('Copy the domain name'))+'" aria-label="'+vtEsc(vtI18n.text('Copy the domain name'))+'">'+ICO.copy+'</a></td>'
        +'<td><span class="vt-vnd-pill'+(status==='suspicious'?' susp':'')+'">'+ICO.shieldx+vtEsc(verdict||status)+'</span></td>'
        +'<td>'+vtFpLink(vendor,domain,false)+'</td>'
        +'</tr>';
    }
    h+='</tbody></table></div>';
  }
  h+='</div>';
  const nSites=siteSearch?Object.keys(found).length:nS; // a site flagged by several vendors counts once
  if(shownEl) shownEl.textContent=words.length?vtI18n.format('{vendors}, {sites} match',{vendors:vtI18n.format(nV===1?'{count} vendor':'{count} vendors',{count:nV}),sites:vtI18n.format(nSites===1?'{count} site':'{count} sites',{count:nSites})}):'';
  // Site search: per matching site, every vendor that flags it (click one to go to its section)
  if(siteSearch&&nV){
    const doms=Object.keys(found).sort();
    h='<div class="vt-vnd-sites-sum">'+doms.slice(0,20).map(d=>'<div class="vt-vnd-site-sum"><strong>'+vtEsc(d)+'</strong> <span class="hint">'
      +vtEsc(vtI18n.format(found[d].length===1?'flagged by {count} vendor:':'flagged by {count} vendors:',{count:found[d].length}))+'</span> '
      +found[d].map(v=>'<a href="#" class="vt-vnd-jump" data-vendor="'+vtEsc(v)+'" onclick="return vtVndJump(this.dataset.vendor)">'+vtEsc(v)+'</a>').join(', ')+'</div>').join('')
      +(doms.length>20?'<div class="hint">'+vtEsc(vtI18n.format('and {count} more sites',{count:doms.length-20}))+'</div>':'')+'</div>'+h;
  }
  box.innerHTML=nV?h:'<p class="hint">'+vtEsc(vtI18n.format('No vendor or site matches \u201c{query}\u201d.',{query:words.join(' ')}))+'</p>';
}
window.vtVndJump=function(vendor){
  const g=[...document.querySelectorAll('#vt-vnd-box .vt-vnd-group')].find(x=>x.dataset.vendor===vendor);
  if(g){ g.classList.remove('collapsed'); g.scrollIntoView({behavior:'smooth',block:'start'}); }
  return false;
};
// Collapsed vendor sections (one line each), remembered in this browser
const vndCollapsed=new Set((()=>{try{return JSON.parse(localStorage.getItem('vt_vnd_collapsed')||'[]');}catch(e){return [];}})());
function vtVndSave(){ try{localStorage.setItem('vt_vnd_collapsed',JSON.stringify([...vndCollapsed]));}catch(e){} }
window.vtVndToggle=function(ev,head){
  if(ev&&ev.target.closest('button:not(.vt-vnd-tog),a,input')) return; // the copy button and links keep their own action
  const g=head.closest('.vt-vnd-group'), v=g.dataset.vendor, shut=!g.classList.contains('collapsed');
  g.classList.toggle('collapsed',shut);
  if(shut) vndCollapsed.add(v); else vndCollapsed.delete(v);
  const t=g.querySelector('.vt-vnd-tog'); t.setAttribute('aria-expanded',String(!shut)); t.title=vtI18n.text(shut?'Expand':'Collapse');
  vtVndSave();
};
window.vtVndAll=function(shut){
  document.querySelectorAll('#vt-vnd-box .vt-vnd-group').forEach(g=>{
    g.classList.toggle('collapsed',shut);
    if(shut) vndCollapsed.add(g.dataset.vendor); else vndCollapsed.delete(g.dataset.vendor);
    const t=g.querySelector('.vt-vnd-tog'); t.setAttribute('aria-expanded',String(!shut)); t.title=vtI18n.text(shut?'Expand':'Collapse');
  });
  vtVndSave();
};
function vtVndHowTo(vendor,sites,tip){
  const v=vtVendorOf(vendor), c=v?.form||'', mail=v?.method==='email', n=sites.length;
  const asked=sites.filter(x=>reviews[x.domain]?.[vendor]).length, done=sites.filter(x=>reviews[x.domain]?.[vendor]?.confirmed_at).length;
  // The catalog texts below are reviewed literals with markup; values are escaped before they are put in
  let how;
  if(!c) how='<li>'+vtI18n.text("No review form is known for this vendor. Look on the vendor's website for a <em>false positive</em> or <em>dispute</em> form, or wait: some vendors clear a site by themselves.")+'</li>';
  else if(mail) how='<li>'+vtI18n.format("Click <em>request a review ↗</em> next to a site: an e-mail to <strong>{address}</strong> opens, already filled in with the site and the VirusTotal link. Check it and send it.",{address:vtEsc(String(c).replace(/^mailto:/,'').split('?')[0])})+'</li>';
  else if(v.method==='prefill') how='<li>'+vtI18n.text("Click <em>request a review ↗</em> next to a site: the vendor's form opens <strong>already filled in</strong>")
    +(v.copy==='text'?vtI18n.text(", and the text for the description box is <strong>copied</strong>: paste it there"):'')+'. '
    +(v.captcha?vtI18n.format('Check it, pass the {captcha} check and send it.',{captcha:vtEsc(v.captcha)}):vtI18n.text('Check it, and send it.'))+'</li>';
  else if(v.copy==='text') how='<li>'+vtI18n.text("Click <em>request a review ↗</em> next to a site: the vendor's form opens and the <strong>text for the description</strong> is copied: paste it there")
    +(v.account?' '+vtEsc(vtI18n.text('(log in or sign up first)')):'')+'.</li>';
  else how='<li>'+vtI18n.text("Click <em>request a review ↗</em> next to a site: the vendor's form opens in a new tab and the site address is <strong>copied to your clipboard</strong>. Paste it into the form")
    +(n>1?' '+vtI18n.format('(or use <strong>Copy {count} domain names</strong> above if the form takes several addresses at once)',{count:n}):'')+'.</li>';
  return '<div class="vt-vnd-how"><div class="vt-vnd-how-h">'+vtEsc(vtI18n.format('How to ask {vendor} for a review',{vendor}))
    +'<span class="vt-vnd-prog">'+vtVndProgress(asked,n,done)+'</span></div><ol>'
    +'<li>'+vtEsc(vtI18n.text('Make sure the site is clean first (a file scan, the admin accounts): a vendor that finds the problem still there will refuse.'))+'</li>'
    +how
    +(tip?'<li><strong>'+vtEsc(vtI18n.format('What {vendor} asks for:',{vendor}))+'</strong> '+vtEsc(tip)+'</li>':'')
    +'<li>'+vtI18n.text('Stingy Scanner remembers the request (<em>✓ Requested</em>, with date and who). When the vendor answers, click <em>✓ delisting confirmed</em>, or <em>denied</em> with the reason.')+'</li>'
    +'</ol></div>';
}
// "2 of 3 requested · 1 delisting confirmed", escaped for HTML
function vtVndProgress(asked,total,done){
  return vtEsc(vtI18n.format('{asked} of {total} requested',{asked,total}))+(done?' · '+vtEsc(vtI18n.format('{count} delisting confirmed',{count:done})):'');
}
window.vtVndOpenSite=function(domain){
  // The site's details on the Dashboard, through its own address (#/site/…): Back returns to Vendor requests
  vtNavigate('site/'+encodeURIComponent(domain));
};
const vndCopyLists={};
// Copy the domain names of a vendor, one per line, the same way as a single name (works inside the Plesk frame,
// where the clipboard API is often not allowed). Before, the list itself broke the button's onclick.
window.vtVndCopy=function(btn){
  const list=vndCopyLists[btn.dataset.vendor]||[], text=list.join('\n');
  const ok=()=>{const orig=btn.textContent; btn.textContent=vtI18n.format('✓ Copied {count}',{count:list.length}); btn.style.background='#dcfce7'; btn.style.color='#166534'; btn.style.borderColor='#4ade80';
    setTimeout(()=>{btn.textContent=orig; btn.style.cssText='';},2000);};
  if(vtCopyNow(text)) ok();
  else navigator.clipboard?.writeText(text).then(ok,()=>vtToast(vtI18n.text('Could not copy to the clipboard'),'err'));
};

// ── Scan pump ─────────────────────────────────────────────────
// Sequential with delay — stays within VT free tier (4 req/min).
// Manual rescans bypass the pump entirely (they use vtReanalyzeSingle directly).
let pumpRunning=false, pumpCurrent=null, pumpPauseFrom=0, pumpPauseUntil=0, pumpPauseLimit=false;
async function pump(){
  if(pumpRunning) return;
  pumpRunning=true;
  while(scanQueue.length){
    const d=scanQueue.shift();
    const st=results[d]?.status;
    if(activeJob(d)) continue; // being manually rescanned
    if(st&&st!=='error'&&st!=='ratelimit'&&st!=='quota_exceeded'&&st!=='pending') continue; // already has a valid result
    inFlight=1; pumpCurrent=d;
    const prev=results[d]||null, t0=Date.now();
    updateProgress();
    try{
      const data=await withVtSlot(()=>vtFetch('?action=scan&domain='+encodeURIComponent(d)));
      if(data.status==='ratelimit'){
        // Per-minute limit (shared with manual rescans): wait it out and retry
        scanQueue.unshift(d);
        const wait=Math.max(5,Number(data.wait||data.retry_after||60));
        inFlight=0; pumpCurrent=null; pumpPauseFrom=Date.now(); pumpPauseUntil=pumpPauseFrom+wait*1000; pumpPauseLimit=true; updateProgress();
        await delay(wait*1000);
        pumpPauseUntil=0; pumpPauseLimit=false;
        continue;
      }
      results[d]=data; updateRow(d,data); updateCounts();
      logAutoJob(d,prev,data,t0);
      if(data.status==='quota_exceeded'){ scanQueue=[]; inFlight=0; pumpCurrent=null; renderTable(); updateCounts(); break; }
      // Bump counters locally — no extra server round-trip needed
      if(data.status!=='error'){ budget.auto_used=(budget.auto_used??0)+1; budget.vt_quota_used=(budget.vt_quota_used??0)+1; updateBudget(); }
    }catch(e){
      results[d]={status:'error',domain:d}; updateRow(d,results[d]);
      logAutoJob(d,prev,results[d],t0);
    }
    inFlight=0; pumpCurrent=null;
    updateProgress(); updateCounts();
    if(scanQueue.length){ // respect 4 req/min limit
      pumpPauseFrom=Date.now(); pumpPauseUntil=pumpPauseFrom+PUMP_DELAY; pumpPauseLimit=false; renderQueue();
      await delay(PUMP_DELAY);
      pumpPauseUntil=0;
    }
  }
  pumpRunning=false; pumpCurrent=null;
  updateProgress();
}

function updateProgress(){
  const remaining=scanQueue.length+inFlight;
  const loaded=domains.filter(d=>results[d]&&!['loading','scanning','waiting'].includes(results[d].status)).length;
  document.getElementById('vt-prog').style.width=(domains.length?loaded/domains.length*100:0)+'%';
  document.getElementById('vt-scan-status').textContent=remaining>0?('Loading: '+remaining+' remaining...'):(domains.length?vtI18n.literal('All loaded'):'');
  renderQueue();
}

// ── Budget ────────────────────────────────────────────────────
function updateBudget(){
  if(!budget.auto_max) return;
  const au=budget.auto_used??0, am=budget.auto_max;
  const mu=budget.manual_used??0, mm=budget.manual_max;
  vtSet('vt-auto-num',    au);
  vtSet('vt-auto-sub',    'of '+am);
  vtSet('vt-manual-num',  mm-mu);
  vtSet('vt-manual-sub',  'of '+mm);
  vtSet('vt-daily-total', am+mm);
  vtSet('vt-budget-date', budget.date??'—');
  vtRing('vt-auto-ring',   Math.round(au/am*100));
  vtRing('vt-manual-ring', Math.round((mm-mu)/mm*100));
  const qused=budget.vt_quota_used??0;
  vtSet('vt-quota-num', qused);
  vtSet('vt-quota-sub', 'of 500');
  vtRing('vt-quota-ring', Math.round(qused/500*100));
  vtSet('vts-auto-label',   au+' / '+am);
  vtSet('vts-manual-label', mu+' / '+mm);
  vtSet('vts-date', budget.date??'—');
  vtQsRender();
}

// ── VirusTotal daily budget (Settings) ─────────────────────────
// Max calls per day is a number field. The slider sets the share reserved for manual rescans; the rest
// is for the background scan. Each coloured range shows in orange how much of it was used today.
function vtQsVals(){
  const lim=Math.max(1,parseInt(document.getElementById('vt-s-daily').value)||500);
  const share=Math.min(95,Math.max(10,parseInt(document.getElementById('vt-s-share').value)||80));
  return {lim,share};
}
// Settings → Queue Management & Scan Scheduling (htdocs/js/scan-schedule.js): the budget fields feed its queue preview
const vtSched=globalThis.VtScanScheduleUi?VtScanScheduleUi.init({fetch:vtFetch,i18n:vtI18n,esc:vtEsc,budget:()=>{const {lim,share}=vtQsVals();
  return {daily_limit:String(lim),auto_scan_share:String(share/100),wordpress_only:document.getElementById('vt-s-scope-wp')?.checked?'true':'false'};}})
  :{load(){},changed(){},payload(){return {};}};
function vtCronPreview(){vtSched.changed();}
function vtQsRender(){
  if(!document.getElementById('vt-sl-split')) return;
  const {lim,share}=vtQsVals(), man=100-share, clamp=v=>Math.min(100,Math.max(0,v));
  const am=Math.floor(lim*share/100), mm=lim-am, au=budget.auto_used??0, mu=budget.manual_used??0;
  const st=(id,o)=>Object.assign(document.getElementById(id).style,o), on=(id,b)=>document.getElementById(id).classList.toggle('on',b);
  const n=x=>Number(x).toLocaleString('en-US');
  st('vt-sl-auto',{width:share+'%'}); st('vt-sl-manual',{left:share+'%',width:man+'%'});
  st('vt-sl-auto-used',{width:clamp(am?au/am*100:0)+'%'}); on('vt-sl-auto-used',au>0);
  st('vt-sl-manual-used',{width:clamp(mm?mu/mm*100:0)+'%'}); on('vt-sl-manual-used',mu>0);
  st('vt-sl-split-knob',{left:share+'%'});
  vtSet('vt-sl-auto-val',n(au)+' / '+n(am)+' used');
  vtSet('vt-sl-manual-val',man+'% · '+n(mu)+' / '+n(mm)+' used');
  vtSet('vts-total',n(au+mu)); vtSet('vts-auto-label',n(au)+' of '+n(am)); vtSet('vts-manual-label',n(mu)+' of '+n(mm));
  const mp=document.getElementById('vt-s-manual-pct'); if(document.activeElement!==mp) mp.value=man;
  const ks=document.getElementById('vt-sl-split-knob');
  vtCronPreview();
  ks.setAttribute('aria-valuemin',5); ks.setAttribute('aria-valuemax',90); ks.setAttribute('aria-valuenow',man);
}
(function vtQsInit(){
  if(!document.getElementById('vt-sl-split')) return;
  const share=document.getElementById('vt-s-share');
  const frac=x=>{const r=document.getElementById('vt-sl-split').getBoundingClientRect(); return Math.max(0,Math.min(1,(x-r.left)/r.width));};
  const setManual=p=>{if(document.getElementById('vt-vt-budget-fields')?.disabled)return;share.value=100-Math.max(5,Math.min(90,Math.round(p))); vtQsRender();};
  const splitAt=x=>setManual(100-frac(x)*100), knob=document.getElementById('vt-sl-split-knob');
  const drag=el=>el.addEventListener('pointerdown',e=>{
    if(document.getElementById('vt-vt-budget-fields')?.disabled)return;
    e.preventDefault(); e.stopPropagation();
    knob.focus(); knob.classList.add('drag'); el.setPointerCapture(e.pointerId); splitAt(e.clientX);
    const mv=ev=>splitAt(ev.clientX), up=()=>{knob.classList.remove('drag');el.removeEventListener('pointermove',mv);el.removeEventListener('pointerup',up);el.removeEventListener('pointercancel',up);};
    el.addEventListener('pointermove',mv); el.addEventListener('pointerup',up); el.addEventListener('pointercancel',up);
  });
  // Drag the line, or press anywhere on the bar and drag from there
  drag(knob); drag(document.getElementById('vt-sl-split-track'));
  knob.addEventListener('keydown',e=>{const d={ArrowLeft:-1,ArrowDown:-1,ArrowRight:1,ArrowUp:1}[e.key]; if(!d) return; e.preventDefault(); setManual(100-vtQsVals().share-d*(e.shiftKey?5:1));});
  document.getElementById('vt-s-daily').addEventListener('input',vtQsRender);
  const mp=document.getElementById('vt-s-manual-pct');
  mp.addEventListener('input',()=>{const v=parseInt(mp.value); if(v>=5&&v<=90){share.value=100-v; vtQsRender();}});
  mp.addEventListener('change',()=>setManual(parseInt(mp.value)||20));
  for(const id of ['vt-s-scope-wp','vt-s-scope-all'])document.getElementById(id)?.addEventListener('change',vtCronPreview);
  vtQsRender();
})();

function vtBar(id,pct){
  const el=document.getElementById(id);
  if(!el) return;
  el.style.width=pct+'%';
  el.className='vt-b-fill'+(pct>85?' crit':pct>65?' warn':'');
}
function vtRing(id,pct){
  const el=document.getElementById(id); if(!el) return;
  const p=Math.max(0,Math.min(100,pct));
  // Establish the empty ring before its first animated fill.
  if(!el.style.strokeDasharray) el.getBoundingClientRect();
  el.style.strokeDasharray=p+' 100';
  if(p>85) el.style.stroke='#dc2626'; else el.style.removeProperty('stroke');
}

// ── Table ─────────────────────────────────────────────────────
function vtBytes(n){n=+n||0;const u=['B','KB','MB','GB'];let i=0;while(n>=1024&&i<3){n/=1024;i++;}return (i?n.toFixed(1):n)+' '+u[i];}
function renderTable(){
  const tbody=document.getElementById('vt-tbody');
  if(!domains.length){tbody.innerHTML='<tr class="vt-empty"><td colspan="5">No sites found. Click Refresh.</td></tr>';return;}
  updateSortHeaders();
  tbody.innerHTML=viewMode==='sort'?sortedDomains().map(d=>rowHTML(d,results[d]||null)).join(''):groupedRowsHTML();
  vtFocusApply('dash');
  vtApplyFilter();
}

// ── Grouping by reseller and customer ─────────────────────────
function grpKey(o){return (o.rl||'-')+'|'+o.cl;}
let viewMode=localStorage.getItem('vt_view_mode')||'group';
let sortCol=localStorage.getItem('vt_sort_col')||'domain';
let sortDir=localStorage.getItem('vt_sort_dir')||'asc';
function vtSyncViewSeg(){
  document.querySelectorAll('#vt-view-seg [data-mode]').forEach(b=>b.classList.toggle('on',b.dataset.mode===viewMode));
  const cb=document.getElementById('vt-grp-collapse'); if(cb) cb.checked=grpCollapse;
  const go=document.getElementById('vt-grp-opts'); if(go) go.hidden=viewMode!=='group'; // only in the grouped view
}
window.vtSetViewMode=function(m){
  viewMode=m;
  localStorage.setItem('vt_view_mode',m);
  vtSyncViewSeg();
  renderTable();
};
// Grouped → collapsed: every customer folded up; the header of each still shows how many of its sites are flagged.
// A customer you open or close yourself stays that way until the checkbox changes.
let grpCollapse=localStorage.getItem('vt_grp_collapsed')==='1', grpManual=new Set();
window.vtSetGrpCollapse=function(on){
  grpCollapse=!!on; localStorage.setItem('vt_grp_collapsed',on?'1':'0');
  grpManual.clear(); grpClosed.clear();
  if(viewMode!=='group'){ viewMode='group'; localStorage.setItem('vt_view_mode','group'); }
  vtSyncViewSeg();
  renderTable();
};
window.vtSortBy=function(col){
  if(sortCol===col) sortDir=sortDir==='asc'?'desc':'asc';
  else{sortCol=col;sortDir=col==='lastscan'?'desc':'asc';}
  localStorage.setItem('vt_sort_col',sortCol);
  localStorage.setItem('vt_sort_dir',sortDir);
  renderTable();
};
function sortedDomains(list){
  return [...(list||domains)].sort((a,b)=>{
    if(sortCol==='domain') return sortDir==='asc'?a.localeCompare(b,undefined,{sensitivity:'base'}):b.localeCompare(a,undefined,{sensitivity:'base'});
    if(sortCol==='score'){
      const scoreVal=dom=>{
        const r=results[dom]; if(!r) return -1;
        if(r.malicious>0) return 1000+r.malicious;
        if((r.suspicious??0)>0) return 100+r.suspicious;
        return -100; // clean
      };
      const va=scoreVal(a),vb=scoreVal(b);
      return sortDir==='asc'?va-vb:vb-va;
    }
    if(sortCol==='lastscan'){
      const va=results[a]?.cached_at??0, vb=results[b]?.cached_at??0;
      return sortDir==='asc'?va-vb:vb-va;
    }
    return 0;
  });
}
function updateSortHeaders(){
  const thead=document.getElementById('vt-thead-main');
  if(!thead) return;
  thead.querySelectorAll('th[data-col]').forEach(th=>{
    const col=th.dataset.col;
    th.classList.add('vt-sortable');
    th.classList.toggle('vt-sort-asc',sortCol===col&&sortDir==='asc');
    th.classList.toggle('vt-sort-desc',sortCol===col&&sortDir==='desc');
    th.onclick=()=>vtSortBy(col);
  });
}
function groupedRowsHTML(){
  const withOwner=domains.filter(d=>owners[d]);
  const custs=new Set(withOwner.map(d=>grpKey(owners[d])));
  if(custs.size<2) return domains.map(d=>rowHTML(d,results[d]||null)).join(''); // one customer: no headers
  const resellers=new Set(withOwner.map(d=>owners[d].rl).filter(Boolean));
  const byRes={};
  for(const d of domains){
    const o=owners[d]||{c:vtI18n.literal('Unknown owner'),cl:'?',ct:'client',r:'',rl:''};
    const rk=o.rl||'-';
    (byRes[rk]=byRes[rk]||{name:o.r,cust:{}});
    const ck=grpKey(o);
    (byRes[rk].cust[ck]=byRes[rk].cust[ck]||{o,list:[]}).list.push(d);
  }
  const cmp=(a,b)=>a.localeCompare(b,undefined,{sensitivity:'base'});
  const resKeys=Object.keys(byRes).sort((a,b)=>a==='-'?-1:b==='-'?1:cmp(byRes[a].name,byRes[b].name));
  const bad=list=>list.filter(d=>['infected','suspicious'].includes(results[d]?.status)).length;
  let h='';
  for(const rk of resKeys){
    const R=byRes[rk], all=Object.values(R.cust).flatMap(c=>c.list);
    if(resellers.size){
      const b=bad(all);
      h+='<tr class="vt-grp-r" data-res="'+vtEsc(rk)+'"><td colspan="5">'
        +(rk==='-'?'Customers of the administrator':'<strong>'+vtEsc(R.name||rk)+'</strong><span class="vt-grp-badge">reseller</span> <span class="vt-grp-login">'+vtEsc(rk)+'</span>')
        +' <span class="vt-grp-n">'+all.length+' site'+(all.length===1?'':'s')+(b?' · <span class="bad">'+b+' flagged</span>':'')+'</span></td></tr>';
    }
    const custKeys=Object.keys(R.cust).sort((a,b)=>{const A=R.cust[a].o,B=R.cust[b].o;
      const w=o=>o.ct==='admin'||o.ct==='reseller'?0:o.ct==='external'?2:1; return w(A)-w(B)||cmp(A.c,B.c);});
    for(const ck of custKeys){
      const C=R.cust[ck], b=bad(C.list);
      if(grpCollapse&&!grpManual.has(ck)) grpClosed.add(ck); // collapsed: every customer folded up (the header still shows how many are flagged)
      const closed=grpClosed.has(ck);
      const label=C.o.ct==='reseller'?'Own sites of the reseller':C.o.ct==='admin'?'Administrator':C.o.ct==='external'?vtI18n.literal('External sites <span class="hint">(not hosted on this server)</span>'):vtEsc(C.o.c);
      h+='<tr class="vt-grp-c'+(closed?' closed':'')+'" data-res="'+vtEsc(rk)+'" data-gk="'+vtEsc(ck)+'" onclick="vtGrpToggle(this)"><td colspan="5">'
        +'<span class="vt-grp-caret">▾</span> '+label+(C.o.ct==='client'?' <span class="vt-grp-login">'+vtEsc(C.o.cl)+'</span>':'')
        +' <span class="vt-grp-n">'+C.list.length+' site'+(C.list.length===1?'':'s')+(b?' · <span class="bad">'+b+' flagged</span>':'')+'</span></td></tr>';
      h+=sortedDomains(C.list).map(d=>rowHTML(d,results[d]||null)).join('');
    }
  }
  return h;
}
window.vtGrpToggle=function(tr){
  const k=tr.dataset.gk;
  if(grpClosed.has(k)) grpClosed.delete(k); else grpClosed.add(k);
  grpManual.add(k);
  tr.classList.toggle('closed',grpClosed.has(k));
  vtApplyFilter();
};
const fsSlidePending=new Set();
function updateRow(domain,data,applyFilter=true){
  const row=document.getElementById('vtr-'+rid(domain));
  if(!row){renderTable();vtSlideSitePanel(domain);return;}
  document.getElementById('vtfs-'+rid(domain))?.remove();
  row.outerHTML=rowHTML(domain,data);
  vtSlideSitePanel(domain);
  if(applyFilter)vtApplyFilter();
  vtFocusApply('dash');
}

function rid(d){return d.replace(/[^a-z0-9]/gi,'_');}
// Date formatters — always use the browser's own locale (never a hardcoded one)
const fmtDT=ts=>ts?new Date(ts*1000).toLocaleString(vtI18n.language,{day:'numeric',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'}):'—';
const fmtD=ts=>ts?new Date(ts*1000).toLocaleDateString(vtI18n.language):'—';
function vtAgo(ts){
  if(!ts) return null;
  const s=Math.floor(Date.now()/1000-ts);
  if(s<60) return 'just now';
  if(s<3600) return Math.floor(s/60)+'m ago';
  if(s<86400) return Math.floor(s/3600)+'h ago';
  if(s<86400*30) return Math.floor(s/86400)+' days ago';
  if(s<86400*365) return Math.floor(s/86400/30)+'mo ago';
  return Math.floor(s/86400/365)+'y ago';
}

function vtScoreBadge(domain,data){
  const known=data?.malicious!==undefined&&data?.total!==undefined;
  const malicious=Math.max(0,Number(data?.malicious)||0),suspicious=Math.max(0,Number(data?.suspicious)||0);
  const state=known?(malicious?'infected':suspicious?'suspicious':'clean'):(data?.status||'loading');
  const count=known?malicious+suspicious:new Set((data?.flagged_by||[]).map(value=>String(value).split(':')[0].trim().toLowerCase()).filter(Boolean)).size;
  const label=vtI18n.text(LABELS[state]||'Not scanned'),dot=DOT_CLS[state],busy=['loading','scanning','waiting'].includes(state);
  const status='<span class="vt-badge '+vtEsc(state)+'">'+(busy?'<span class="vt-spin"></span> ':dot?'<span class="vt-dot '+dot+'"></span> ':'')+vtEsc(label)+'</span>';
  const title='VirusTotal · '+label+' · '+vtI18n.text('Vendors to resolve')+': '+count;
  return '<button type="button" class="vt-why-btn'+(fsOpen[domain]==='vt'?' open':'')+'" title="'+vtEsc(title)+'" aria-expanded="'+(fsOpen[domain]==='vt')+'" onclick="vtWhyClick(\''+vtEsca(domain)+'\')"><b>VT-Score:</b> '+status+vtReviewCount(count)+'</button>';
}

function rowHTML(domain,data){
  const st=data?.status??'loading';
  const isScanning=st==='scanning'||st==='waiting';
  const dc=DOT_CLS[st]??'';
  const job=activeJob(domain);
  let badge;
  if(job){
    badge=job.state==='queued'
      ?'<span class="vt-badge pending"><span class="vt-dot dot-b"></span>In queue #'+queuePos(job)+'</span>'
      :'<span class="vt-badge scanning"><span class="vt-spin"></span> '+JOB_SHORT[job.state]+'</span>';
  }else if(serverQueue.includes(domain)){
    badge=srvBusy(domain)
      ?vtI18n.literal('<span class="vt-badge scanning" title="The server is checking this site now"><span class="vt-spin"></span> Server: checking</span>')
      :'<span class="vt-badge pending" title="Waiting in the server\'s queue: it checks these while no page is open"><span class="vt-dot dot-b"></span>In queue #'+srvPos(domain)+' (server)</span>';
  }else if(isScanning){
    badge='<span class="vt-badge '+st+'"><span class="vt-spin"></span> '+(LABELS[st]??st)+'</span>';
  }else{
    const dot=dc?'<span class="vt-dot '+dc+'"></span>':'';
    // On the rows: this status is the site's reputation (VirusTotal and the other services), not its files
    badge='<span class="vt-badge '+st+'" title="Reputation of the site address (VirusTotal and the other online services), not a file scan">'+dot+(st==='infected'?'Infected Reputation':(LABELS[st]??st))+'</span>';
    // For infected/suspicious: show when first detected + VT date if stale
    if(st==='infected'||st==='suspicious'){
      // StingyScan: when first detected (from events log — populated after events load)
      const evTs=infectedSince[domain]||infectedSince['www.'+domain];
      if(evTs){
        const pad=n=>String(n).padStart(2,'0');
        const sinceDate=new Date(evTs*1000);
        const sinceStr=pad(sinceDate.getDate())+'-'+pad(sinceDate.getMonth()+1)+'-'+sinceDate.getFullYear();
        const ageSince=Math.floor((Date.now()/1000-evTs)/86400);
        const sinceAgo=ageSince===0?'today':ageSince===1?'yesterday':ageSince+' days ago';
        badge+='<div class="vt-status-age warn" title="StingyScan first recorded this status on '+sinceStr+'">Since '+sinceStr+' ('+sinceAgo+')</div>';
      }
      // VT's own analysis date — only show if older than 1 day (it's usually today for active scans)
      if(data?.last_scan_ts){
        const ageDays=Math.floor((Date.now()/1000-data.last_scan_ts)/86400);
        if(ageDays>1){
          const cls=ageDays>30?'old':'warn';
          badge+='<div class="vt-status-age '+cls+'" title="VirusTotal last analyzed this URL '+ageDays+' days ago — the verdict may be from an earlier infection">VT last analyzed: '+fmtD(data.last_scan_ts)+' ('+ageDays+' days ago)</div>';
        }
      }
    }
  }

  // Dangerous tags
  const dangerTags=(data?.tags??[]).filter(t=>DANGER_TAGS.some(k=>t.toLowerCase().includes(k)));
  const tagHtml=dangerTags.length?'<div style="margin-top:3px">'+dangerTags.slice(0,3).map(t=>'<span class="vt-tag">'+vtEsc(t)+'</span>').join('')+'</div>':'';
  const avHtml=(avast.products||[]).map(pr=>{const avr=avast.results?.[domain]?.[pr.id];
  return avr&&avr.state==='ok'&&avr.findings?.length
    ?'<div><button type="button" class="vt-av-badge" onclick="vtWhyClick(\''+vtEsca(domain)+'\')" title="'+vtEsc(pr.name)+' classification: '+vtEsc(avr.findings.map(f=>f.raw).join(', '))+'"><span class="vt-dot dot-r"></span>'
      +vtEsc(pr.name)+': '+vtEsc(avr.findings.map(f=>f.classification.replace(/^URL:/,'')).join(', '))+'</button></div>':'';}).join('');
  const gr=gsb.enabled?gsb.results?.[domain]:null, gStale=gr&&Date.now()/1000-gr.checked_at>(gsb.fresh||1800);
  const gsbHtml=gr&&gr.state==='ok'&&gr.threats?.length
    ?'<div><button type="button" class="vt-av-badge'+(gStale?' stale':'')+'" onclick="vtWhyClick(\''+vtEsca(domain)+'\')" title="Google Safe Browsing'+(gStale?' (last known, checked again when you open the details)':'')+'"><span class="vt-dot dot-r"></span>Google: '+vtEsc(gr.threats.join(', '))+'</button></div>':'';
  const statusCell=badge+tagHtml+avHtml+gsbHtml;

  // Domain age badge
  let ageHtml='';
  if(data?.creation_date){
    const ageInDays=(Date.now()/1000-data.creation_date)/86400;
    if(ageInDays<30) ageHtml='<span class="vt-domain-age new-30d">&lt; 30 days old</span>';
    else if(ageInDays<365) ageHtml='<span class="vt-domain-age new-1y">&lt; 1 year old</span>';
  }
  // IP address
  const ipHtml=data?.ip?'<div class="vt-domain-ip">'+vtEsc(data.ip)+'</div>':'';
  const vtId=btoa('https://'+domain).replace(/=/g,'');
  const extHtml=extSet.has(domain)?vtI18n.literal('<span class="vt-ext" title="Not hosted on this server: only the online reputation services check it">External</span>'):'';
  let domainCell='<span class="vt-domain-name">'+vtDomainHTML(domain)+'</span>'+extHtml+ageHtml+'<span class="vt-dlinks">'
    +'<a href="https://'+vtEsc(domain)+'" target="_blank" rel="noopener" title="Open the website" aria-label="Open the website">'+ICO.site+'</a>'
    +'<a href="https://www.virustotal.com/gui/domain/'+vtEsc(domain)+vtI18n.literal('/detection" target="_blank" rel="noopener" title="VirusTotal report" aria-label="VirusTotal report"><img src="')+BRAND_IMG+'virustotal.png" alt="" width="14" height="14"></a>'
    +(panelUrl[domain]?'<a href="'+vtEsc(panelUrl[domain])+'" target="_blank" rel="noopener" title="Open this site in Plesk (Websites &amp; Domains)" aria-label="Open in Plesk">'+ICO.panel+'</a>':'')
    +'<a href="#" data-copy="'+vtEsc(domain)+'" onclick="return vtCopyDomain(this)" title="Copy the domain name" aria-label="Copy the domain name">'+ICO.copy+'</a>'
    +'</span>'+ipHtml+domainRoutingHTML(domain);

  const score=vtScoreBadge(domain,data);
  let scanDate='—';
  if(data?.cached_at){
    const _ago=vtAgo(data.cached_at);
    const _full=fmtDT(data.cached_at);
    scanDate='<span title="Checked: '+_full+'" style="cursor:default">'+_ago+'</span>';
    if(data?.stale) scanDate+=' <span class="vt-stale">stale</span>';
    if(data?.last_scan_ts) scanDate+='<div style="font-size:10px;color:var(--muted);margin-top:2px">VT: '+fmtD(data.last_scan_ts)+'</div>';
  }else if(data?.last_scan_ts){
    scanDate=fmtDT(data.last_scan_ts)+(data?.stale?'<span class="vt-stale">stale</span>':'');
  }else if(st==='loading'||isScanning) scanDate='<span class="vt-spin"></span>';
  else if(st==='pending') scanDate='Queued...';

  // Rescan button: show spinner while scanning/waiting
  let actionBtn;
  const addingJob=jobs.find(j=>j.domain===domain&&j.queueAddingAt);
  if(addingJob){
    actionBtn=vtQueueAddingHTML(addingJob);
  }else if(job){
    actionBtn='<button type="button" class="vt-btn primary vt-scan-action" aria-busy="true" disabled>'+(job.state==='queued'?'<span class="vt-spin"></span> '+vtI18n.literal('Queued'):'<span class="vt-spin"></span> Busy')+'</button>';
  }else if(serverQueue.includes(domain)){
    actionBtn='<button type="button" class="vt-btn primary vt-scan-action" aria-busy="true" disabled>'+(srvBusy(domain)?'<span class="vt-spin"></span> Busy':'<span class="vt-spin"></span> '+vtI18n.literal('Queued'))+'</button>';
  }else if(isScanning){
    const lbl=st==='waiting'?vtI18n.literal('VT processing...'):'Scanning...';
    actionBtn='<button type="button" class="vt-btn primary vt-scan-action" aria-busy="true" disabled><span class="vt-spin"></span> '+lbl+'</button>';
  }else{
    actionBtn='<button type="button" class="vt-btn primary vt-scan-action" aria-busy="false" id="vrb-'+rid(domain)+'" onclick="vtReanalyzeSingle(\''+vtEsca(domain)+vtI18n.literal('\')">Rescan</button>');
  }

  const own=owners[domain];
  return '<tr id="vtr-'+rid(domain)+'" data-domain="'+vtEsc(domain)+'" data-status="'+st+'"'+(inQueue(domain)?' data-job="1"':'')
    +(own?' data-grp="'+vtEsc(grpKey(own))+'" data-own="'+vtEsc((own.c+' '+own.cl+' '+own.r).toLowerCase())+'"':'')+'>'
    +'<td>'+statusCell+'</td><td>'+domainCell+'</td><td>'+score+'</td><td style="font-size:12px;color:var(--muted)">'+scanDate+'</td><td style="text-align:right;white-space:nowrap">'+actionBtn+'</td>'
    +'</tr>'+(fsOpen[domain]==='vt'?vtWhyRowHTML(domain,st):'');
}

// ── Trend (server totals per day, administrator) ──────────────
const TR_COL={infected:'#d03b3b',suspicious:'#d08a00',clean:'#2f8f5b',cleaned:'#0ca30c',grid:'#e1e0d9',axis:'#c3c2b7',muted:'#898781',surface:'#fcfcfb'};
let trDays=[], trRange=+localStorage.getItem('vt_tr_range')||61, trPin=null; // 2 months by default
// Lines in the chart: click one in the legend to hide or show it; the scale follows the visible lines
const TR_SERIES=[['infected',vtI18n.text('Infected')],['suspicious',vtI18n.text('Suspicious')],['clean',vtI18n.text('Clean sites')]];
let trTimeZone=Intl.DateTimeFormat().resolvedOptions().timeZone||'UTC';
function trEventDate(ts){
  const parts=new Intl.DateTimeFormat('en-CA',{timeZone:trTimeZone,year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date(ts*1000));
  const value=Object.fromEntries(parts.map(p=>[p.type,p.value]));return value.year+'-'+value.month+'-'+value.day;
}
let trShow={infected:true,suspicious:true,clean:true};
let trLog=localStorage.getItem('vt_tr_log')!=='0'; // logarithmic scale by default: the small red line stays readable next to the clean sites
window.vtTrendLog=function(on){
  if(!!on===trLog) return;
  const prev=_trendCtx;
  trLog=!!on; localStorage.setItem('vt_tr_log',on?'1':'0');
  if(prev) _animateLinesScale(prev); else vtTrendDraw(true);
};
window.vtTrendToggle=function(k){
  trShow[k]=!trShow[k];
  if(!TR_SERIES.some(([x])=>trShow[x])) trShow[k]=true;
  vtTrendDraw(true);
};
let chgShow={worse:true,better:true,mavg:true};
// Health chart: also count the changes of the external services that are switched on (AVG or Avast, Google Safe Browsing)
let trExt=localStorage.getItem('vt_tr_ext')==='1';
function trExtNames(){
  const n=(avast.products||[]).map(p=>p.name); if(gsb.enabled) n.push('Google Safe Browsing');
  return n;
}
window.vtTrExt=function(on){ trExt=!!on; localStorage.setItem('vt_tr_ext',on?'1':'0'); vtTrendDraw(); };
let _chgState=null, _chgAnimId=null;
let _trendCtx=null, _linesAnimId=null;
// Health-chart presentation only; transition totals and rolling-average inputs stay upstream.
const CHG_COL={positive:'#059669',negative:'#dc2626',neutral:'#64748b'};
// Well visible arrows for the health chart: green up = improved, red down = worsened
function chgArrow(dir,color){
  return '<svg class="vt-chg-arr" viewBox="0 0 12 14" width="12" height="14" aria-hidden="true" style="color:'+(color||(dir==='up'?'#059669':'#dc2626'))+(dir==='up'?'':';transform:rotate(180deg)')+'"><path d="M6 12.5V2M1.8 6.2 6 2l4.2 4.2" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}
function chgTone(value){return value>0?'positive':value<0?'negative':'neutral';}
function chgRateText(value){
  const number=Math.abs(value).toLocaleString(vtI18n.language,{minimumFractionDigits:1,maximumFractionDigits:1});
  return vtI18n.format('{value}/day {arrow}',{value:(value>0?'+':value<0?'-':'')+number,arrow:value>0?'↑':value<0?'↓':'→'});
}
function chgMaGeometry(values,xFn,yscFn,mid){
  const line=values.map((value,i)=>(i?'L':'M')+xFn(i).toFixed(2)+' '+(mid-yscFn(value)).toFixed(2)).join(' ');
  return {line,area:line+' L'+xFn(values.length-1).toFixed(2)+' '+mid.toFixed(2)+' L'+xFn(0).toFixed(2)+' '+mid.toFixed(2)+' Z'};
}
function chgEndMarkup(value,x,y,layout){
  const tone=chgTone(value),color=CHG_COL[tone],text=chgRateText(value);
  const cy=Math.max(layout.top+12,Math.min(layout.bottom-12,y)),bx=layout.right+8;
  const fills={positive:['#ecfdf5','#a7f3d0','#047857'],negative:['#fef2f2','#fecaca','#b91c1c'],neutral:['#f8fafc','#cbd5e1','#64748b']};
  const [bg,border,ink]=fills[tone];
  return '<circle cx="'+x.toFixed(2)+'" cy="'+y.toFixed(2)+'" r="7" fill="'+color+'" fill-opacity=".14"/>'
    +'<circle cx="'+x.toFixed(2)+'" cy="'+y.toFixed(2)+'" r="3.8" fill="'+color+'" stroke="#fff" stroke-width="1.5"/>'
    +'<path d="M'+x.toFixed(2)+' '+y.toFixed(2)+' L'+(bx-3).toFixed(2)+' '+cy.toFixed(2)+'" stroke="'+color+'" stroke-opacity=".45" fill="none"/>'
    +'<g transform="translate('+bx.toFixed(2)+' '+(cy-11).toFixed(2)+')"><rect width="'+layout.badgeWidth+'" height="22" rx="11" fill="'+bg+'" stroke="'+border+'"/>'
    +(tone==='neutral'
      ?'<text x="'+layout.badgeWidth/2+'" y="14.7" text-anchor="middle" font-size="11" font-weight="600" fill="'+ink+'">'+vtEsc(text)+'</text>'
      // the rate, then a drawn arrow (thicker than the font's arrow character)
      :'<text x="'+((layout.badgeWidth-12)/2)+'" y="14.7" text-anchor="middle" font-size="11" font-weight="600" fill="'+ink+'">'+vtEsc(text.replace(/\s*[↑↓]$/,''))+'</text>'
        +'<path transform="translate('+(layout.badgeWidth-19)+' 4)'+(tone==='negative'?' rotate(180 6 7)':'')+'" d="M6 12.5V2M1.8 6.2 6 2l4.2 4.2" fill="none" stroke="'+ink+'" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>')
    +'</g>';
}
function chgMaMarkup(values,layout){
  const {line,area}=chgMaGeometry(values,layout.xFn,layout.yscFn,layout.mid);
  const shapes=dash=>'<path data-ma-shape="area" d="'+area+'" fill="url(#vt-chg-area-pos)" clip-path="url(#vt-chg-pos)"/>'
    +'<path data-ma-shape="area" d="'+area+'" fill="url(#vt-chg-area-neg)" clip-path="url(#vt-chg-neg)"/>'
    +'<path data-ma-shape="line" d="'+line+'" fill="none" stroke="'+(values.every(v=>Math.abs(v)<1e-9)?CHG_COL.neutral:'url(#vt-chg-stroke)')+'" stroke-width="3.75" stroke-linejoin="round" stroke-linecap="round"'+(dash?' stroke-dasharray="5 4"':'')+'/>';
  const last=values.length-1;
  return '<g clip-path="url(#vt-chg-demo-clip)" opacity=".8">'+shapes(true)+'</g>'
    +'<g clip-path="url(#vt-chg-live-clip)">'+shapes(false)+'</g>'
    +'<g id="vt-chg-end" pointer-events="none">'+chgEndMarkup(values[last],layout.xFn(last),layout.mid-layout.yscFn(values[last]),layout)+'</g>';
}
function chgAreaExtents(values,layout){
  // User-space gradients terminate at the exact zero baseline. Clipping splits sign crossings.
  return {positive:layout.mid-layout.yscFn(Math.max(.001,...values)),negative:layout.mid-layout.yscFn(Math.min(-.001,...values))};
}
function _chgUpdateMa(values){
  const el=document.getElementById('vt-chg-mavg');if(!el||!_chgState)return;
  const layout=_chgState.layout,{line,area}=chgMaGeometry(values,layout.xFn,layout.yscFn,layout.mid);
  el.querySelectorAll('[data-ma-shape]').forEach(path=>{path.setAttribute('d',path.dataset.maShape==='area'?area:line);if(path.dataset.maShape==='line')path.setAttribute('stroke',values.every(v=>Math.abs(v)<1e-9)?CHG_COL.neutral:'url(#vt-chg-stroke)');});
  const extent=chgAreaExtents(values,layout);
  document.getElementById('vt-chg-area-pos')?.setAttribute('y1',extent.positive);
  document.getElementById('vt-chg-area-neg')?.setAttribute('y2',extent.negative);
  const last=values.length-1,end=document.getElementById('vt-chg-end');
  if(end)end.innerHTML=chgEndMarkup(values[last],layout.xFn(last),layout.mid-layout.yscFn(values[last]),layout);
  _chgState.displayMa=[...values];
}

function _chgAnimateMa(fromMa,toMa){
  if(_chgAnimId)cancelAnimationFrame(_chgAnimId);
  if(!_chgState||!document.getElementById('vt-chg-mavg'))return;
  if(window.matchMedia?.('(prefers-reduced-motion: reduce)').matches){_chgUpdateMa(toMa);return;}
  const start=_chgState.displayMa||fromMa,dur=480,t0=performance.now();
  const ease=t=>t<.5?2*t*t:-1+(4-2*t)*t;
  (function frame(now){
    const p=ease(Math.min(1,(now-t0)/dur));
    _chgUpdateMa(start.map((value,i)=>value+(toMa[i]-value)*p));
    if(p<1)_chgAnimId=requestAnimationFrame(frame);else _chgAnimId=null;
  })(t0);
}
window.vtChgToggle=function(k){
  chgShow[k]=!chgShow[k];
  if(!['worse','better','mavg'].some(x=>chgShow[x])) chgShow[k]=true;
  // Update legend buttons without full re-render
  document.querySelectorAll('#vt-tr-bars-legend button[data-k]').forEach(btn=>{ btn.className=chgShow[btn.dataset.k]?'':'off';btn.setAttribute('aria-pressed',String(chgShow[btn.dataset.k])); });
  if(!_chgState){ vtTrendDraw(); return; }
  if(k==='better'||k==='worse'){
    // Animate bars in/out via CSS scaleY
    document.querySelectorAll('#vt-tr-bars .vt-chg-bar.'+k).forEach(el=>{ el.style.transform=chgShow[k]?'scaleY(1)':'scaleY(0)'; });
    // Recompute MA excluding the deselected series and animate the line
    const {chgDays,mavg7:curMa}=_chgState;
    const newMa=chgDays.map((_,i)=>{
      const sl=chgDays.slice(Math.max(0,i-6),i+1);
      return sl.reduce((a,d)=>a+(chgShow.better?d.better:0)-(chgShow.worse?d.worse:0),0)/sl.length;
    });
    _chgAnimateMa(curMa,newMa);
    _chgState.mavg7=[...newMa];
  } else {
    const el=document.getElementById('vt-chg-mavg');
    if(el) el.style.opacity=chgShow.mavg?'1':'0';
  }
};
// ── Statistics: API usage today (VirusTotal large, then every other online service that is switched on) ──
function vtUsRing(pct,cls,num,name,sub){
  const p=Math.max(0,Math.min(100,pct||0));
  return '<div class="vt-us-cell"><div class="vt-us-wrap"><svg class="vt-us-svg" viewBox="0 0 44 44"><circle class="vt-bc-track" cx="22" cy="22" r="15.9"/>'
    +'<circle class="vt-bc-arc '+cls+'" cx="22" cy="22" r="15.9" data-usage-fill="'+p+'" style="stroke-dasharray:0 100"/></svg><div class="vt-us-mid">'+num+'</div></div>'
    +'<div class="vt-us-name">'+name+'</div><div class="vt-us-sub">'+sub+'</div></div>';
}
let vtUsageRingObserver=null;
function vtObserveUsageRings(root){
  if(vtUsageRingObserver){vtUsageRingObserver.disconnect();vtUsageRingObserver=null;}
  const rings=[...root.querySelectorAll('[data-usage-fill]')];
  const fill=arc=>{
    arc.getBoundingClientRect(); // establish the zero fill before its first transition
    requestAnimationFrame(()=>{if(arc.isConnected)arc.style.strokeDasharray=arc.dataset.usageFill+' 100';});
  };
  const reduced=window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
  if(reduced||!('IntersectionObserver' in window)){
    rings.forEach(arc=>{arc.style.transition=reduced?'none':'';arc.style.strokeDasharray=arc.dataset.usageFill+' 100';});
    return;
  }
  const observer=new IntersectionObserver(entries=>{
    for(const entry of entries){
      if(!entry.isIntersecting)continue;
      const arc=entry.target.querySelector('[data-usage-fill]');
      if(arc)fill(arc);
      observer.unobserve(entry.target);
    }
  },{threshold:.35});
  vtUsageRingObserver=observer;
  rings.forEach(arc=>observer.observe(arc.closest('.vt-us-wrap')));
}
const US_LOGO={avg:'avg',avast:'avast',google:'google'};
window.vtLoadUsage=async function(){
  const b=await vtFetch('?action=budget').catch(()=>null);
  const row=document.getElementById('vt-us-row'); if(!row) return;
  if(!b||!b.auto_max){ row.innerHTML='<span class="hint">'+vtEsc(vtI18n.text('No VirusTotal budget yet: add the API key in Settings.'))+'</span>'; return; }
  budget=Object.assign(budget||{},b); updateBudget(); // the rings in the Dashboard header too
  const au=b.auto_used??0, am=b.auto_max, mu=b.manual_used??0, mm=b.manual_max, q=b.vt_quota_used??0, lim=am+mm;
  let h='<div class="vt-us-svc vt-us-vt"><div class="vt-us-head"><img src="'+BRAND_IMG+'virustotal.png" alt="" width="22" height="22"><strong>VirusTotal</strong></div>'
    +'<div class="vt-us-rings">'
    +vtUsRing(au/am*100,'auto',au,vtEsc(vtI18n.text('Auto')),vtEsc(vtI18n.format('of {max} (background scan)',{max:am})))
    +vtUsRing((mm-mu)/mm*100,'manual',mm-mu,vtEsc(vtI18n.text('Manual left')),vtEsc(vtI18n.format('of {max} (rescans)',{max:mm})))
    +vtUsRing(q/500*100,'quota',q,vtEsc(vtI18n.text('VT quota')),vtEsc(vtI18n.format('of {max} (this API key)',{max:500})))
    +'</div><div class="vt-us-meta">'+vtI18n.format('Limit <strong>{limit}</strong> requests a day',{limit:vtEsc(String(lim))})+' · '+vtEsc(b.date||'')+' · '+vtEsc(vtI18n.text('resets at midnight UTC'))+'</div></div>';
  let col='';
  for(const s of (b.services||[])){
    const logo=US_LOGO[s.key]?'<img src="'+BRAND_IMG+US_LOGO[s.key]+'.png" alt="" width="22" height="22">':'<span class="vt-us-dot">'+vtEsc(s.name.charAt(0))+'</span>';
    // "Today" starts at 00:00 server time (AVG, Avast, Google) or 00:00 UTC (the breach check, like its limit)
    const since=vtEsc(vtI18n.format('since 00:00 {zone}',{zone:s.day_start==='utc'?'UTC':(b.server_tz||vtI18n.text('server time'))}));
    const yest=s.yesterday==null?'':'<div class="vt-us-sub">'+vtEsc(vtI18n.text('yesterday'))+' <strong>'+s.yesterday+'</strong></div>';
    const big=s.limit
      ?vtUsRing(s.calls/s.limit*100,'svc',s.calls,vtEsc(vtI18n.text('Today')),since+' · '+vtEsc(vtI18n.format('of {max}',{max:s.limit}))).replace(/<\/div><\/div>$/,'</div>'+yest+'</div>')
      :'<div class="vt-us-cell"><div class="vt-us-num">'+s.calls+'</div><div class="vt-us-name">'+vtEsc(vtI18n.text('Today'))+'</div><div class="vt-us-sub">'+since+'</div>'+yest+'</div>';
    col+='<div class="vt-us-svc"><div class="vt-us-head">'+logo+'<strong>'+vtEsc(s.name)+'</strong></div>'
      +'<div class="vt-us-rings">'+big+'</div>'
      +'<div class="vt-us-meta">'+vtEsc(vtI18n.text(String(s.what||'')))+(s.rpm?' · '+vtEsc(vtI18n.format('at most {count} a minute',{count:s.rpm})):'')+'</div></div>';
  }
  if(col) h+='<div class="vt-us-col">'+col+'</div>';
  row.innerHTML=h;
  vtObserveUsageRings(row);
  vtSet('vt-us-sub',vtI18n.text((b.services||[]).length?'VirusTotal and the other online services that are switched on':'VirusTotal (no other online services are switched on)')
    +(b.server_time?' · '+vtI18n.format('server time {time}',{time:b.server_time+' '+(b.server_tz||'')}):''));
};
window.vtLoadTrend=async function(){
  const done=vtPageLoadStart(vtI18n.text('Loading statistics…'));try{
  const [r,ev]=await Promise.all([
    vtFetch('?action=history').catch(()=>null),
    vtFetch('?action=events').catch(()=>null),
    vtLoadUsage(),
  ]);
  trDays=r?.days||[];
  if(r?.timezone){try{new Intl.DateTimeFormat('en',{timeZone:r.timezone});trTimeZone=r.timezone;}catch{}}
  document.getElementById('vt-tr-h').textContent=vtI18n.text(r?.scope==='own'?'Infections on your sites':'Infections on this server');
  vtRenderEvents(ev?.events||[]);
  vtTrendRange(trRange);
  }finally{done();}
};
let evAll=[],evShowAll=false,evHideNew=localStorage.getItem('vt_ev_hide_new')!=='0';
let infectedSince={}; // domain -> first-detected timestamp (from VtSiteLog via allAction)
window.vtEvShowAll=function(){evShowAll=true; vtRenderEvents();};
window.vtEvHideNew=function(hide){
  evHideNew=!!hide;evShowAll=false;localStorage.setItem('vt_ev_hide_new',hide?'1':'0');vtRenderEvents();
};
function vtEventIsFirstAppearance(event){
  if(event.type==='av')return !!event.observed;
  return !['clean','suspicious','infected','gone'].includes(event.from);
}
function vtRenderEvents(events){
  if(events) evAll=events;
  const el=document.getElementById('vt-ev-list');
  if(!el) return;
  const checkbox=document.getElementById('vt-ev-hide-new');if(checkbox)checkbox.checked=evHideNew;
  if(!evAll.length){
    el.innerHTML='<span class="hint">'+vtEsc(vtI18n.text('No status changes recorded yet. The list fills as sites are scanned.'))+'</span>';
    return;
  }
  const LBL={infected:vtI18n.text('Infected'),suspicious:vtI18n.text('Suspicious'),clean:vtI18n.text('Clean'),gone:vtI18n.text('Left the list')};
  const RANK={clean:0,suspicious:1,infected:2};
  const badge=st=>'<span class="vt-badge '+(LBL[st]?st:'unchecked')+'">'
    +(st==='gone'?'':'<span class="vt-dot" style="background:currentColor"></span>')+vtEsc(LBL[st]||st||vtI18n.text('unknown'))+'</span>';
  const pad=n=>String(n).padStart(2,'0');
  const filtered=evHideNew?evAll.filter(event=>!vtEventIsFirstAppearance(event)&&event.to!=='gone'):evAll;
  if(!filtered.length){el.innerHTML='<span class="hint">'+vtEsc(vtI18n.text('No status changes remain after hiding added and removed sites.'))+'</span>';return;}
  const shown=evShowAll?filtered:filtered.slice(0,50);
  el.innerHTML=shown.map(e=>{
    const d=new Date(e.ts*1000);
    const when=pad(d.getDate())+'-'+pad(d.getMonth()+1)+'-'+d.getFullYear()
      +' <small>('+(e.approx?vtEsc(vtI18n.text('last seen'))+' ':'')+pad(d.getHours())+':'+pad(d.getMinutes())+')</small>';
    const direct=e.type==='av';
    const better=direct?(e.observed?null:!e.to):e.to==='gone'?null:(RANK[e.to]??0)<(RANK[e.from]??0);
    const avBadge=(value,first)=>'<span class="vt-badge '+(first?'unchecked':value?'infected':'clean')+'">'
      +vtEsc(e.product)+': '+(first?vtEsc(vtI18n.text('First check')):value?vtEsc(value.replace(/^URL:/,'')):vtEsc(vtI18n.text('No classification')))+'</span>';
    const change=direct?avBadge(e.from,!!e.observed):badge(e.from);
    const arrow='<span class="vt-ev-arrow" style="color:'+(better===null?'var(--muted)':better?'var(--green)':'var(--red)')+'" aria-label="'+vtEsc(vtI18n.text(better===null?'to':better?'better: to':'worse: to'))+'">'
      +'<svg viewBox="0 0 22 14" aria-hidden="true"><path d="M1 5h12V1l8 6-8 6V9H1z" fill="currentColor"/></svg></span>';
    return '<div class="vt-ev-row">'
      +'<div class="vt-ev-time">'+when+'</div>'
      +'<div class="vt-ev-change">'+change+arrow+(direct?avBadge(e.to,false):badge(e.to))+'</div>'
      +'<div class="vt-ev-domain"><a href="https://www.virustotal.com/gui/domain/'+vtEsc(e.domain)+'/detection" target="_blank" rel="noopener" title="'+vtEsc(vtI18n.text('Open on VirusTotal'))+'">'+vtEsc(e.domain)+'</a></div>'
      +'</div>';
  }).join('')
  +(filtered.length>shown.length?'<button class="vt-btn ghost" style="margin-top:8px" onclick="vtEvShowAll()">'+vtEsc(vtI18n.format('Show all {count}',{count:filtered.length}))+'</button>':'');
}

window.vtTrendRange=function(n){
  trRange=n; trPin=null; localStorage.setItem('vt_tr_range',n);
  document.querySelectorAll('#vt-tr-range button').forEach(b=>b.classList.toggle('on',+b.dataset.d===n));
  vtTrendDraw();
};
function trNice(max){for(const s of [1,2,5,10,20,25,50,100,200,250,500,1000]){if(max/s<=5)return s;}return Math.ceil(max/5);}
function trDate(iso,long){const p=iso.split('-');return long?p[2]+'-'+p[1]+'-'+p[0]:p[2]+'-'+p[1];}
// Day name for the chart tooltip: Today, Yesterday, else the weekday in the panel language
function trDayName(iso){
  const [y,m,d]=iso.split('-').map(Number), day=new Date(y,m-1,d), now=new Date(), t0=new Date(now.getFullYear(),now.getMonth(),now.getDate());
  const diff=Math.round((t0-day)/86400000);
  if(diff===0) return vtI18n.text('Today');
  if(diff===1) return vtI18n.text('Yesterday');
  const w=day.toLocaleDateString(vtI18n.language,{weekday:'long'});
  return w.charAt(0).toUpperCase()+w.slice(1);
}
function _animateLinesScale(ctx){
  if(_linesAnimId) cancelAnimationFrame(_linesAnimId);
  const {days,x,y1:oldY1,n,B1,T}=ctx;
  const vis=TR_SERIES.filter(([k])=>trShow[k]).map(([k])=>k);
  const max1=Math.max(5,...days.map(d=>Math.max(0,...vis.map(k=>+d[k]||0))));
  let newY1;
  if(trLog){
    const TK=[0,1,2,5,10,20,50,100,200,500,1000,2000,5000,10000,20000,50000];
    const top=TK.find(v=>v>=max1)||max1, lt=Math.log10(1+top);
    newY1=v=>B1-(Math.log10(1+Math.max(0,v))/lt)*(B1-T);
  } else {
    const st=trNice(max1), top=Math.max(st,Math.ceil(max1/st)*st);
    newY1=v=>B1-(Math.max(0,v)/top)*(B1-T);
  }
  const dur=400, t0=performance.now();
  const ease=t=>t<.5?2*t*t:-1+(4-2*t)*t;
  (function frame(now){
    const p=ease(Math.min(1,(now-t0)/dur));
    for(const k of vis){
      const pts=days.map((d,i)=>(i?'L':'M')+x(i).toFixed(1)+' '+(oldY1(+d[k]||0)+(newY1(+d[k]||0)-oldY1(+d[k]||0))*p).toFixed(1)).join(' ');
      document.querySelectorAll('#vt-tr-lines path[data-k="'+k+'"]').forEach(el=>el.setAttribute('d',pts));
    }
    if(p<1) _linesAnimId=requestAnimationFrame(frame);
    else { _linesAnimId=null; vtTrendDraw(true); }
  })(t0);
}
function vtTrendDraw(onlyLines){
  // Clean sites in the chart = every site that is not flagged, counted at today's number of sites. Earlier days
  // may have counted fewer sites (WordPress sites only, or sites not checked yet); the recorded number is in the tooltip.
  const nowTotal=+(trDays[trDays.length-1]?.total)||0;
  const days=trDays.slice(-trRange).map(d=>Object.assign({},d,{clean_rec:+d.clean||0,
    clean:Math.max(0,Math.max(nowTotal,+d.total||0)-(+d.infected||0)-(+d.suspicious||0))}));
  const tiles=document.getElementById('vt-tr-tiles');
  if(!days.length){
    _chgState=null;
    const net=document.getElementById('vt-chg-net');if(net)net.textContent='';
    tiles.innerHTML='<span class="hint">'+vtEsc(vtI18n.text('No history yet. Totals are saved once a day from now on.'))+'</span>';
    ['vt-tr-lines','vt-tr-bars','vt-tr-table'].forEach(id=>document.getElementById(id).innerHTML='');
    return;
  }
  const first=days[0], last=days[days.length-1];
  const sum=k=>days.reduce((a,d)=>a+(+d[k]||0),0);
  const delta=k=>{const v=(+last[k]||0)-(+first[k]||0);return '<div class="d '+(v>0?'up':v<0?'down':'')+'">'+vtEsc(vtI18n.format('{value} since {date}',{value:(v>0?'+':'')+v,date:trDate(first.date)}))+'</div>';};
  const tile=(col,label,val,subHtml)=>'<div class="vt-tr-tile" style="border-top:3px solid '+col+'">'
    +'<div class="l" style="background:'+col+'">'+label+'</div>'
    +'<div class="v" style="color:'+col+'">'+val+'</div>'
    +(subHtml||'')+'</div>';
  if(!onlyLines){
    tiles.innerHTML=
      tile(TR_COL.infected,vtEsc(vtI18n.text('Infected now')),last.infected,delta('infected'))
     +tile(TR_COL.suspicious,vtEsc(vtI18n.text('Suspicious now')),last.suspicious,delta('suspicious'))
     +tile(TR_COL.clean,vtEsc(vtI18n.text('Cleaned this period')),sum('cleaned'),'<div class="d">'+vtEsc(vtI18n.format('in {start} – {end}',{start:trDate(first.date,1),end:trDate(last.date,1)}))+'</div>')
     +tile(TR_COL.clean,vtEsc(vtI18n.text('Clean sites now')),last.clean_rec,'<div class="d">'+vtEsc(vtI18n.format(+last.total===1?'of {count} site':'of {count} sites',{count:last.total}))+'</div>');
    const extCount=extSet.size;
    document.getElementById('vt-tr-sub').innerHTML=
      vtEsc(vtI18n.format('{start} to {end}',{start:trDate(first.date,1),end:trDate(last.date,1)}))
      +(last.total?' · <span style="font-weight:500">'+vtEsc(vtI18n.format('{count} hosted',{count:last.total}))+'</span>'+(extCount?' + <span style="font-weight:500">'+vtEsc(vtI18n.format('{count} external',{count:extCount}))+'</span>':''):'');
  }
  const demo=days.filter(d=>d.demo);
  if(!onlyLines) document.getElementById('vt-tr-note').innerHTML=demo.length
    ?vtI18n.format('<strong>Demo data:</strong> the days up to {date} (shaded) are made-up example figures. Real totals replace them day by day.',{date:vtEsc(trDate(demo[demo.length-1].date,1))})
    :vtEsc(vtI18n.text('Totals are saved once a day, by the nightly scan and when you open the dashboard.'));

  const W=Math.max(320,document.getElementById('vt-tr-lines').clientWidth||900),L=36,T=10;
  // Reserve a label lane; endpoints and labels are joined rather than drawn over the data.
  const endpointNames={infected:vtI18n.text('Infected'),suspicious:vtI18n.text('Suspicious'),clean:vtI18n.text('Clean')};
  const R=Math.min(164,Math.max(112,...Object.keys(endpointNames).map(k=>(endpointNames[k]+' '+last[k]).length*6.4+28)));
  const n=days.length, step=(W-L-R)/Math.max(1,n-1), x=i=>L+(n<=1?0:i*step), bw=Math.max(2,Math.min(24,(W-L-R)/n-2));
  const demoEnd=demo.length?days.findIndex(d=>!d.demo):-1;
  const shadeW=demo.length?(demoEnd<0?x(n-1)-L:x(demoEnd)-step/2-L):0;
  const shade=B=>shadeW>0?'<rect x="'+L+'" y="'+T+'" width="'+shadeW+'" height="'+(B-T)+'" fill="#f1f0ec"/>':'';
  const xticks=B=>{let h='';const st=Math.max(1,Math.ceil(n/Math.max(2,Math.floor((W-L-R)/64))));for(let i=0;i<n;i+=st)h+='<text x="'+x(i)+'" y="'+(B+16)+'" font-size="11" fill="'+TR_COL.muted+'" text-anchor="middle">'+trDate(days[i].date)+'</text>';return h;};
  const yaxis=(max,B)=>{const st=trNice(max),top=Math.max(st,Math.ceil(max/st)*st);let h='';
    for(let v=0;v<=top;v+=st){const y=B-(v/top)*(B-T);
      h+='<line x1="'+L+'" x2="'+(W-R)+'" y1="'+y+'" y2="'+y+'" stroke="'+(v?TR_COL.grid:TR_COL.axis)+'" stroke-width="1"/>'
        +'<text x="'+(L-6)+'" y="'+(y+4)+'" font-size="11" fill="'+TR_COL.muted+'" text-anchor="end">'+v+'</text>';}
    return {h,top};};

  const H1=260,B1=H1-24;
  // Lines: infected, suspicious and clean sites, one scale. Hidden lines (legend) don't count for the scale.
  const vis=TR_SERIES.filter(([k])=>trShow[k]).map(([k])=>k);
  document.getElementById('vt-tr-legend').innerHTML=TR_SERIES.map(([k,name])=>
    '<button type="button" class="'+(trShow[k]?'':'off')+'" aria-pressed="'+trShow[k]+'" onclick="vtTrendToggle(\''+k+'\')" title="'+vtEsc(vtI18n.text(trShow[k]?'Hide this line':'Show this line'))+'">'
    +'<i class="'+(k==='clean'?'dash':'')+'" style="border-color:'+TR_COL[k]+'"></i>'+vtEsc(name)+'</button>').join('')
    +'<span class="vt-seg" style="margin-left:6px"><button type="button" class="'+(trLog?'on':'')+'" onclick="vtTrendLog(1)" title="'+vtEsc(vtI18n.text('Logarithmic scale: small numbers stay readable next to large ones'))+'">Log</button><button type="button" class="'+(trLog?'':'on')+'" onclick="vtTrendLog(0)">'+vtEsc(vtI18n.text('Linear'))+'</button></span>'
    +'<span class="hint">'+vtEsc(vtI18n.text('Click a line name to hide or show it. Click the chart to pin a day.'))+'</span>';
  const max1=Math.max(5,...days.map(d=>Math.max(0,...vis.map(k=>+d[k]||0))));
  let ya, y1;
  if(trLog){
    const TK=[0,1,2,5,10,20,50,100,200,500,1000,2000,5000,10000,20000,50000];
    const top=TK.find(v=>v>=max1)||max1, lt=Math.log10(1+top);
    y1=v=>B1-(Math.log10(1+Math.max(0,v))/lt)*(B1-T);
    let h='';
    for(const v of TK){ if(v>top) break; const y=y1(v);
      h+='<line x1="'+L+'" x2="'+(W-R)+'" y1="'+y+'" y2="'+y+'" stroke="'+(v?TR_COL.grid:TR_COL.axis)+'" stroke-width="1"/>'
        +'<text x="'+(L-6)+'" y="'+(y+4)+'" font-size="11" fill="'+TR_COL.muted+'" text-anchor="end">'+v+'</text>'; }
    ya={h,top};
  }else{
    ya=yaxis(max1,B1); y1=v=>B1-(v/ya.top)*(B1-T);
  }
  const path=k=>days.map((d,i)=>(i?'L':'M')+x(i).toFixed(1)+' '+y1(+d[k]||0).toFixed(1)).join(' ');
  const area=k=>path(k)+' L'+x(n-1).toFixed(1)+' '+B1+' L'+x(0).toFixed(1)+' '+B1+' Z';
  // Label centers stay separated in the right lane even when series converge or cross.
  const ends=vis.map(k=>({k,y:y1(+last[k]||0)})).sort((a,b)=>a.y-b.y);
  for(let i=0;i<ends.length;i++)ends[i].y=Math.max(T+12,ends[i].y,i?ends[i-1].y+26:T+12);
  for(let i=ends.length-1;i>=0;i--)ends[i].y=Math.min(ends[i].y,B1-12-(ends.length-1-i)*26);
  const endY={};ends.forEach(e=>endY[e.k]=e.y);
  const endLbl=(k,name)=>{
    if(!trShow[k])return '';
    const px=x(n-1),py=y1(+last[k]||0),cy=endY[k],bx=W-R+12,bw=R-18,color=TR_COL[k];
    return '<g pointer-events="none" data-end-label="'+k+'">'
      +'<circle cx="'+px.toFixed(2)+'" cy="'+py.toFixed(2)+'" r="4" fill="'+color+'" stroke="'+TR_COL.surface+'" stroke-width="2"/>'
      +'<path d="M'+px.toFixed(2)+' '+py.toFixed(2)+' H'+(px+5).toFixed(2)+' L'+(bx-4).toFixed(2)+' '+cy.toFixed(2)+' H'+bx.toFixed(2)+'" fill="none" stroke="'+color+'" stroke-width="1" stroke-opacity=".65"/>'
      +'<rect x="'+bx.toFixed(2)+'" y="'+(cy-10).toFixed(2)+'" width="'+bw.toFixed(2)+'" height="20" rx="5" fill="#fff" stroke="'+color+'" stroke-opacity=".35"/>'
      +'<text x="'+(bx+7).toFixed(2)+'" y="'+(cy+4).toFixed(2)+'" font-size="11" font-weight="600" fill="'+color+'">'+vtEsc(name+' '+last[k])+'</text></g>';
  };
  const line=(k,dash)=>trShow[k]?
    '<path data-k="'+k+'" d="'+path(k)+'" fill="none" stroke="white" stroke-width="5" stroke-linejoin="round" stroke-linecap="round" opacity=".85"'+(dash?' stroke-dasharray="6 4"':'')+'/>'+
    '<path data-k="'+k+'" d="'+path(k)+'" fill="none" stroke="'+TR_COL[k]+'" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"'+(dash?' stroke-dasharray="6 4"':'')+'/>':'';
  document.getElementById('vt-tr-lines').innerHTML='<svg viewBox="0 0 '+W+' '+H1+'" height="'+H1+'" role="img" aria-label="'+vtEsc(vtI18n.text('Infected and suspicious sites per day'))+'">'
    +shade(B1)+ya.h+xticks(B1)
    +(trShow.infected?'<path d="'+area('infected')+'" fill="'+TR_COL.infected+'" opacity=".1"/>':'')
    +line('clean',true)+line('suspicious')+line('infected')
    +endLbl('clean',vtI18n.text('Clean'))+endLbl('suspicious',vtI18n.text('Suspicious'))+endLbl('infected',vtI18n.text('Infected'))
    +'<g id="vt-tr-dots"></g>'
    +'<line id="vt-tr-x1" y1="'+T+'" y2="'+B1+'" stroke="#9ca3af" stroke-width="1" style="display:none"/>'
    +'<rect x="'+L+'" y="'+T+'" width="'+(W-L-R)+'" height="'+(B1-T)+'" fill="transparent"/></svg>';
  _trendCtx={days,x,y1,n,W,L,R,T,H1,B1};

  // ── Health-change bars: event-based, two-sided ──────────────
  // Classify transitions by rank change: clean=0, suspicious=1, infected=2
  const EVRANK={clean:0,suspicious:1,infected:2};
  const evIsWorse=(f,t)=>t!=='gone'&&(EVRANK[t]??-1)>(EVRANK[f]??-1);
  const evIsBetter=(f,t)=>t!=='gone'&&EVRANK[f]!==undefined&&EVRANK[t]!==undefined&&EVRANK[t]<EVRANK[f];
  const evByDate={};
  const extOn=new Set(trExt?trExtNames():[]);
  for(const e of evAll){
    if(e.type==='av'){
      // An external service: a classification appearing is worse, disappearing is better; its first check is not a change
      if(!e.ts||e.observed||!extOn.has(e.product)) continue;
      const was=!!e.from, now=!!e.to; if(was===now) continue;
      const aDate=trEventDate(e.ts);
      if(!evByDate[aDate]) evByDate[aDate]={worse:0,better:0,wEvs:[],bEvs:[]};
      if(now){evByDate[aDate].worse++;evByDate[aDate].wEvs.push(e);} else {evByDate[aDate].better++;evByDate[aDate].bEvs.push(e);}
      continue;
    }
    if(!e.ts||!e.from||!e.to) continue;
    const eDate=trEventDate(e.ts);
    if(!evByDate[eDate]) evByDate[eDate]={worse:0,better:0,wEvs:[],bEvs:[]};
    if(evIsWorse(e.from,e.to)){evByDate[eDate].worse++;evByDate[eDate].wEvs.push(e);}
    else if(evIsBetter(e.from,e.to)){evByDate[eDate].better++;evByDate[eDate].bEvs.push(e);}
  }
  // For demo days: synthesise worse/better from day-to-day deltas in trDays snapshot
  const chgDays=days.map((d,i)=>{
    if(d.demo&&i>0){
      const p=days[i-1];
      const dInfUp=Math.max(0,(+d.infected||0)-(+p.infected||0));
      const dSuspUp=Math.max(0,(+d.suspicious||0)-(+p.suspicious||0));
      const dInfDn=Math.max(0,(+p.infected||0)-(+d.infected||0));
      const dSuspDn=Math.max(0,(+p.suspicious||0)-(+d.suspicious||0));
      const cleaned=+d.cleaned||0;
      return {date:d.date,demo:true,
        worse:dInfUp+dSuspUp,
        better:Math.max(dInfDn,cleaned)+dSuspDn,
        wEvs:[],bEvs:[]};
    }
    return {date:d.date,demo:!!d.demo,
      worse:evByDate[d.date]?.worse||0,better:evByDate[d.date]?.better||0,
      wEvs:evByDate[d.date]?.wEvs||[],bEvs:evByDate[d.date]?.bEvs||[]};
  });
  // 7-day moving average of (better − worse): positive = improving trend, negative = worsening
  const mavg7=chgDays.map((_,i)=>{
    const sl=chgDays.slice(Math.max(0,i-6),i+1);
    return sl.reduce((a,d)=>a+(chgShow.better?d.better:0)-(chgShow.worse?d.worse:0),0)/sl.length;
  });
  const totalWorse=chgDays.reduce((a,d)=>a+d.worse,0);
  const totalBetter=chgDays.reduce((a,d)=>a+d.better,0);
  const subEl=document.getElementById('vt-chg-sub');
  if(subEl) subEl.textContent=vtI18n.format('First appearances excluded · {worse} worsened, {better} improved',{worse:totalWorse,better:totalBetter})+(extOn.size?' · VirusTotal + '+[...extOn].join(', '):'')+ ' · '+chgDays.filter(d=>!d.demo).slice(-3).map(d=>trDate(d.date)+': +'+d.better+' / −'+d.worse).join(' · ');
  const net=totalBetter-totalWorse,netEl=document.getElementById('vt-chg-net');
  if(netEl){
    const value=(net>0?'+':net<0?'-':'')+Math.abs(net).toLocaleString(vtI18n.language);
    netEl.className='vt-chg-net '+chgTone(net);
    netEl.textContent=vtI18n.format(net>0?'{value} net improved':net<0?'{value} net worsened':'{value} net change',{value});
  }

  // Health changes have their own right gutter, leaving the shared snapshot chart untouched.
  const H2=220, B2=H2-24, healthTop=26, mid2=(healthTop+B2)/2, halfH2=mid2-healthTop;
  const maxV=Math.max(3,...chgDays.map(d=>Math.max(d.worse,d.better)));
  const ysc=v=>halfH2*Math.max(-1,Math.min(1,v/maxV));
  const HL=Math.max(L,String(Math.ceil(maxV)).length*7+20);
  const badgeWidth=Math.max(88,Math.ceil(Math.max(...mavg7.map(v=>chgRateText(v).length))*6.7+16));
  const HR=badgeWidth+16, healthRight=W-HR, healthStep=(healthRight-HL)/Math.max(1,n-1);
  const hx=i=>n<=1?(HL+healthRight)/2:HL+i*healthStep;
  const layout={xFn:hx,yscFn:ysc,mid:mid2,top:healthTop,bottom:B2,right:healthRight,badgeWidth};
  const extent=chgAreaExtents(mavg7,layout), zeroOffset=(mid2-healthTop)/(B2-healthTop)*100;
  let demoCount=0;while(demoCount<n&&chgDays[demoCount].demo)demoCount++;
  const demoCut=demoCount?(demoCount===n?healthRight:(hx(demoCount-1)+hx(demoCount))/2):HL;
  const demoWidth=Math.max(0,demoCut-HL),plotWidth=healthRight-HL;
  const rect=(x,y,w,h)=>'<rect x="'+x.toFixed(2)+'" y="'+y.toFixed(2)+'" width="'+Math.max(0,w).toFixed(2)+'" height="'+Math.max(0,h).toFixed(2)+'"/>';
  const defs='<defs>'
    +'<pattern id="vt-chg-hatch" patternUnits="userSpaceOnUse" width="6" height="6" patternTransform="rotate(45)"><rect width="6" height="6" fill="rgba(248,250,252,0.65)"/><line x1="0" y1="0" x2="0" y2="6" stroke="rgba(148,163,184,0.22)" stroke-width="1"/></pattern>'
    +'<linearGradient id="vt-chg-stroke" gradientUnits="userSpaceOnUse" x1="0" x2="0" y1="'+healthTop+'" y2="'+B2+'"><stop offset="0" stop-color="#059669"/><stop offset="'+zeroOffset+'%" stop-color="#059669"/><stop offset="'+zeroOffset+'%" stop-color="#dc2626"/><stop offset="100%" stop-color="#dc2626"/></linearGradient>'
    +'<linearGradient id="vt-chg-area-pos" gradientUnits="userSpaceOnUse" x1="0" x2="0" y1="'+extent.positive+'" y2="'+mid2+'"><stop stop-color="#10b981" stop-opacity=".28"/><stop offset="1" stop-color="#10b981" stop-opacity=".02"/></linearGradient>'
    +'<linearGradient id="vt-chg-area-neg" gradientUnits="userSpaceOnUse" x1="0" x2="0" y1="'+mid2+'" y2="'+extent.negative+'"><stop stop-color="#ef4444" stop-opacity=".02"/><stop offset="1" stop-color="#ef4444" stop-opacity=".28"/></linearGradient>'
    +'<clipPath id="vt-chg-pos">'+rect(HL-4,healthTop-4,plotWidth+8,mid2-healthTop+4)+'</clipPath>'
    +'<clipPath id="vt-chg-neg">'+rect(HL-4,mid2,plotWidth+8,B2-mid2+4)+'</clipPath>'
    +'<clipPath id="vt-chg-demo-clip">'+rect(HL-4,healthTop-4,demoWidth?demoWidth+4:0,B2-healthTop+8)+'</clipPath>'
    +'<clipPath id="vt-chg-live-clip">'+rect(demoCut,healthTop-4,demoCount===n?0:healthRight-demoCut+4,B2-healthTop+8)+'</clipPath>'
    +'</defs>';
  // Demo labels occupy a separate top lane, never the line's endpoint gutter.
  let demoOverlay='',demoBackdrop='';
  if(demoCount){
    demoBackdrop='<rect x="'+HL+'" y="'+healthTop+'" width="'+demoWidth+'" height="'+(B2-healthTop)+'" fill="url(#vt-chg-hatch)"/>';
    const demoLabel=vtI18n.text('Demo backfill'),liveLabel=vtI18n.text('Live data →');
    const dw=demoLabel.length*6.5+14,lw=liveLabel.length*6.5+14;
    const hasLive=demoCount<n,total=dw+(hasLive?lw+6:0);
    const labelStart=Math.max(HL,Math.min(demoCut-dw-3,W-total-4));
    const tag=(x,label,w)=>'<g transform="translate('+x.toFixed(2)+' 2)"><rect width="'+w.toFixed(2)+'" height="19" rx="5" fill="#f8fafc" fill-opacity=".96" stroke="#e2e8f0"/><text x="7" y="13" font-size="11" fill="#64748b">'+vtEsc(label)+'</text></g>';
    demoOverlay='<g pointer-events="none">'+(hasLive?'<line x1="'+demoCut+'" x2="'+demoCut+'" y1="'+healthTop+'" y2="'+B2+'" stroke="#94a3b8" stroke-width="1" stroke-dasharray="4 4"/>':'')
      +tag(labelStart,demoLabel,dw)+(hasLive?tag(labelStart+dw+6,liveLabel,lw):'')+'</g>';
  }
  const ystep=maxV<=4?1:maxV<=8?2:Math.ceil(maxV/4);
  let yGridH='';
  for(let v=ystep;v<=maxV;v+=ystep){
    const ya=mid2-ysc(v),yb=mid2+ysc(v);
    yGridH+='<line x1="'+HL+'" x2="'+healthRight+'" y1="'+ya.toFixed(2)+'" y2="'+ya.toFixed(2)+'" stroke="'+TR_COL.grid+'" stroke-width="1"/>'
      +'<line x1="'+HL+'" x2="'+healthRight+'" y1="'+yb.toFixed(2)+'" y2="'+yb.toFixed(2)+'" stroke="'+TR_COL.grid+'" stroke-width="1"/>'
      +'<text x="'+(HL-6)+'" y="'+(ya+4).toFixed(2)+'" font-size="11" fill="#64748b" text-anchor="end">+'+v+'</text>'
      +'<text x="'+(HL-6)+'" y="'+(yb+4).toFixed(2)+'" font-size="11" fill="#64748b" text-anchor="end">-'+v+'</text>';
  }
  const zeroLine='<line x1="'+HL+'" x2="'+healthRight+'" y1="'+mid2+'" y2="'+mid2+'" stroke="#64748b" stroke-width="1.5"/>'
    +'<text x="'+(HL-6)+'" y="'+(mid2+4)+'" font-size="11" fill="#64748b" text-anchor="end">0</text>';
  const bw2=Math.max(1,Math.min(20,plotWidth/Math.max(1,n)*.75));
  const barSVG=(i,kind)=>{
    const v=chgDays[i][kind];if(!v)return '';
    const h=ysc(v),cx=hx(i),radius=Math.min(3,h/2,bw2/2);
    return '<rect class="vt-chg-bar '+kind+'" data-chg-index="'+i+'" x="'+(cx-bw2/2).toFixed(2)+'" y="'+(kind==='better'?mid2-h:mid2).toFixed(2)+'" width="'+bw2.toFixed(2)+'" height="'+h.toFixed(2)+'" rx="'+radius.toFixed(2)+'" fill="'+(kind==='better'?TR_COL.clean:TR_COL.infected)+'" style="transform-origin:'+cx.toFixed(2)+'px '+mid2.toFixed(2)+'px"/>';
  };
  const MONTHS_S=vtI18n.language==='en'?['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']
    :Array.from({length:12},(_,m)=>new Date(Date.UTC(2000,m,1)).toLocaleDateString(vtI18n.language,{month:'short',timeZone:'UTC'}));
  const xticksAbbr=()=>{
    let html='',previous='';const st=Math.max(1,Math.ceil(n/Math.max(1,Math.floor(plotWidth/64))));
    for(let i=0;i<n;i+=st){
      const p=days[i].date.split('-'),month=p[1];
      html+='<text x="'+hx(i).toFixed(2)+'" y="'+(B2+18)+'" font-size="11" fill="'+TR_COL.muted+'" text-anchor="middle">'+(month!==previous?p[2]+' '+vtEsc(MONTHS_S[+month-1]):p[2])+'</text>';previous=month;
    }
    return html;
  };
  const mavgDotsId='vt-tr-mavg-dots';
  if(!onlyLines){
    if(_chgAnimId){cancelAnimationFrame(_chgAnimId);_chgAnimId=null;}
    const extNames=trExtNames(), extBox=document.getElementById('vt-tr-ext');
    if(extBox){
      extBox.style.display=extNames.length?'':'none';
      const lbl=extNames.length>1?extNames.slice(0,-1).join(', ')+' '+vtI18n.text('and')+' '+extNames[extNames.length-1]:(extNames[0]||'');
      vtSet('vt-tr-ext-lbl',vtI18n.text('Other scanners'));
      extBox.title=vtI18n.format('Also count {names}, next to VirusTotal: a site that one of them starts listing counts as worsened, a site it stops listing as improved, in the bars and the 7-day average. The first check of a site by such a service is not counted.',{names:lbl});
      document.getElementById('vt-tr-ext-on').checked=trExt&&extNames.length>0;
    }
    const bLegend=document.getElementById('vt-tr-bars-legend');
    if(bLegend)bLegend.innerHTML=
      '<button type="button" data-k="worse" class="'+(chgShow.worse?'':'off')+'" aria-pressed="'+chgShow.worse+'" onclick="vtChgToggle(\'worse\')"><i class="bar" style="background:'+TR_COL.infected+'"></i>'+vtEsc(vtI18n.text('Worsened ↓').replace(/\s*[↑↓]$/,''))+' '+chgArrow('down')+'</button>'
      +'<button type="button" data-k="better" class="'+(chgShow.better?'':'off')+'" aria-pressed="'+chgShow.better+'" onclick="vtChgToggle(\'better\')"><i class="bar" style="background:'+TR_COL.clean+'"></i>'+vtEsc(vtI18n.text('Improved ↑').replace(/\s*[↑↓]$/,''))+' '+chgArrow('up')+'</button>'
      +'<button type="button" data-k="mavg" class="'+(chgShow.mavg?'':'off')+'" aria-pressed="'+chgShow.mavg+'" onclick="vtChgToggle(\'mavg\')"><i class="vt-chg-ma-key"></i>'+vtEsc(vtI18n.text('7-day avg'))+'</button>';
    const zoneLabels='<g pointer-events="none" font-size="11" paint-order="stroke" stroke="#fff" stroke-width="3" stroke-linejoin="round"><path d="M'+(HL+12)+' '+(healthTop+15)+'V'+(healthTop+3)+'M'+(HL+7.5)+' '+(healthTop+7.5)+' '+(HL+12)+' '+(healthTop+3)+' '+(HL+16.5)+' '+(healthTop+7.5)+'" fill="none" stroke="#059669" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>'
      +'<text x="'+(HL+22)+'" y="'+(healthTop+13)+'" fill="#047857" font-weight="600">'+vtEsc(vtI18n.text('↑ Net cleaned').replace(/^[↑↓]\s*/,''))+'</text>'
      +'<path d="M'+(HL+12)+' '+(B2-17)+'V'+(B2-5)+'M'+(HL+7.5)+' '+(B2-9.5)+' '+(HL+12)+' '+(B2-5)+' '+(HL+16.5)+' '+(B2-9.5)+'" fill="none" stroke="#dc2626" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>'
      +'<text x="'+(HL+22)+'" y="'+(B2-7)+'" fill="#b91c1c" font-weight="600">'+vtEsc(vtI18n.text('↓ New infected').replace(/^[↑↓]\s*/,''))+'</text></g>';
    document.getElementById('vt-tr-bars').innerHTML='<svg data-chart="health" viewBox="0 0 '+W+' '+H2+'" height="'+H2+'" role="img" aria-label="'+vtEsc(vtI18n.text('Daily changes in site health'))+'">'
      +defs+demoBackdrop+yGridH+xticksAbbr()
      +chgDays.map((_,i)=>barSVG(i,'better')+barSVG(i,'worse')).join('')
      +'<g id="vt-chg-mavg" style="opacity:'+(chgShow.mavg?1:0)+'">'+chgMaMarkup(mavg7,layout)+'</g>'
      +zeroLine+zoneLabels+demoOverlay
      +'<g id="'+mavgDotsId+'" pointer-events="none"></g>'
      +'<line id="vt-tr-x2" y1="'+healthTop+'" y2="'+B2+'" stroke="#94a3b8" stroke-width="1" style="display:none" pointer-events="none"/>'
      +'<rect x="'+HL+'" y="'+healthTop+'" width="'+plotWidth+'" height="'+(B2-healthTop)+'" fill="transparent"/></svg>'
      +'<div class="hint" style="font-size:11px;margin-top:4px">'+vtEsc(vtI18n.text('Each status change counts once. Infected → suspicious counts as improved, even though the site is still flagged.'))+(demo.length?' '+vtEsc(vtI18n.text('Demo bars derived from daily snapshot deltas.')):'')+'</div>';
    _chgState={chgDays:[...chgDays],mavg7:[...mavg7],displayMa:[...mavg7],layout};
    const bars=document.querySelectorAll('#vt-tr-bars .vt-chg-bar');
    const reduced=window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    bars.forEach(el=>{el.style.transform=chgShow[el.classList.contains('better')?'better':'worse']?'scaleY(1)':'scaleY(0)';});
    if(!reduced){
      bars.forEach(el=>{el.style.transition='none';el.style.transform='scaleY(0)';});
      requestAnimationFrame(()=>requestAnimationFrame(()=>{
        const stagger=Math.min(10,280/Math.max(1,bars.length));
        bars.forEach((el,i)=>{el.style.transition='transform .45s cubic-bezier(.34,1.56,.64,1) '+(i*stagger).toFixed(0)+'ms, opacity .12s';el.style.transform=chgShow[el.classList.contains('better')?'better':'worse']?'scaleY(1)':'scaleY(0)';});
      }));
    }
  }

  // Hover: shared crosshair, tooltip shows both charts' data
  const tip=document.getElementById('vt-tr-tip');
  const dots=i=>{const g=document.getElementById('vt-tr-dots'); if(!g) return;
    g.innerHTML=vis.map(k=>'<circle cx="'+x(i)+'" cy="'+y1(+days[i][k]||0)+'" r="4.5" fill="'+TR_COL[k]+'" stroke="'+TR_COL.surface+'" stroke-width="2"/>').join('');};
  const mavgDots=i=>{const g=document.getElementById(mavgDotsId);if(!g)return;
    const ma=_chgState?.mavg7[i]??mavg7[i];
    g.innerHTML=chgShow.mavg?'<circle cx="'+hx(i).toFixed(2)+'" cy="'+(mid2-ysc(ma)).toFixed(2)+'" r="4" fill="'+CHG_COL[chgTone(ma)]+'" stroke="'+TR_COL.surface+'" stroke-width="2"/>':'';};
  const highlightBars=i=>document.querySelectorAll('#vt-tr-bars .vt-chg-bar').forEach(bar=>bar.classList.toggle('is-hovered',i!==null&&Number(bar.dataset.chgIndex)===i));
  const domEvLine=e=>{
    if(e.type==='av') return '<div class="hint" style="font-size:11px;padding-left:10px">'+vtEsc(e.domain)+': '+vtEsc(e.product)+' '
      +(e.to?vtEsc(String(e.to).replace(/^URL:/,'')):vtEsc(vtI18n.text('no longer listed')))+'</div>';
    const f=e.from==='infected'?vtI18n.literal('Infected'):e.from==='suspicious'?vtI18n.literal('Suspicious'):vtI18n.literal('Clean');
    const t=e.to==='infected'?vtI18n.literal('Infected'):e.to==='suspicious'?vtI18n.literal('Suspicious'):vtI18n.literal('Clean');
    return '<div class="hint" style="font-size:11px;padding-left:10px">'+vtEsc(e.domain)+': '+f+' → '+t+'</div>';};
  document.querySelectorAll('#vt-tr-lines svg,#vt-tr-bars svg').forEach(svg=>{
    svg.style.cursor='crosshair';
    svg.onclick=ev=>{
      const rc=svg.getBoundingClientRect(),px=(ev.clientX-rc.left)*W/rc.width,health=svg.dataset.chart==='health';
      const i=Math.max(0,Math.min(n-1,Math.round((px-(health?HL:L))/(health?healthStep:step))));
      trPin=trPin===i?null:i; svg.onmousemove(ev);
    };
    svg.onmousemove=ev=>{
      const rc=svg.getBoundingClientRect(),px=(ev.clientX-rc.left)*W/rc.width,health=svg.dataset.chart==='health';
      const i=trPin??Math.max(0,Math.min(n-1,Math.round((px-(health?HL:L))/(health?healthStep:step))));
      const d=days[i], cd=chgDays[i];
      dots(i);mavgDots(i);highlightBars(i);
      ['vt-tr-x1','vt-tr-x2'].forEach(id=>{const l=document.getElementById(id),cx=id==='vt-tr-x2'?hx(i):x(i);l.setAttribute('x1',cx);l.setAttribute('x2',cx);l.style.display='';});
      const ma=_chgState?.mavg7[i]??mavg7[i];
      tip.innerHTML='<b>'+vtEsc(trDayName(d.date))+' · '+trDate(d.date,1)+(d.demo?' ('+vtEsc(vtI18n.text('Demo data'))+')':'')+'</b>'
        +(cd.better?'<div class="row"><span><i style="background:'+TR_COL.clean+'"></i>'+vtEsc(vtI18n.text('Improved ↑').replace(/\s*[↑↓]$/,''))+' '+chgArrow('up')+'</span><span>'+cd.better+'</span></div>'
          +cd.bEvs.slice(0,4).map(domEvLine).join('')+(cd.bEvs.length>4?'<div class="hint" style="font-size:11px;padding-left:10px">'+vtEsc(vtI18n.format('…+{count} more',{count:cd.bEvs.length-4}))+'</div>':''):'')
        +(cd.worse?'<div class="row"><span><i style="background:'+TR_COL.infected+'"></i>'+vtEsc(vtI18n.text('Worsened ↓').replace(/\s*[↑↓]$/,''))+' '+chgArrow('down')+'</span><span>'+cd.worse+'</span></div>'
          +cd.wEvs.slice(0,4).map(domEvLine).join('')+(cd.wEvs.length>4?'<div class="hint" style="font-size:11px;padding-left:10px">'+vtEsc(vtI18n.format('…+{count} more',{count:cd.wEvs.length-4}))+'</div>':''):'')
        +(!cd.worse&&!cd.better?'<div class="hint">'+vtEsc(vtI18n.text('No status changes'))+'</div>':'')
        +(chgShow.mavg?'<div class="row"><span><i style="background:'+CHG_COL[chgTone(ma)]+'"></i>'+vtEsc(vtI18n.text('7-day avg'))+'</span><span style="color:'+(ma>0?TR_COL.clean:ma<0?TR_COL.infected:'inherit')+'">'+(ma>0?'+':'')+ma.toFixed(1)+'</span></div>':'')
        +'<div class="row" style="margin-top:4px"><span><i style="background:'+TR_COL.clean+'"></i>'+vtEsc(vtI18n.text('Clean sites'))+'</span><span>'+vtEsc(vtI18n.format('{count} of {total}',{count:d.clean,total:d.total}))+'</span></div>'
        +(trPin!==null?'<div class="hint" style="margin-top:4px">'+vtEsc(vtI18n.text('Pinned · click again to release'))+'</div>':'');
      tip.style.display='block';
      const tx=ev.clientX+14+tip.offsetWidth>innerWidth?ev.clientX-tip.offsetWidth-14:ev.clientX+14;
      tip.style.left=tx+'px'; tip.style.top=(ev.clientY+12)+'px';
    };
    svg.onmouseleave=()=>{if(trPin!==null)return;highlightBars(null);tip.style.display='none';
      document.getElementById('vt-tr-dots')&&(document.getElementById('vt-tr-dots').innerHTML='');
      document.getElementById(mavgDotsId)&&(document.getElementById(mavgDotsId).innerHTML='');
      ['vt-tr-x1','vt-tr-x2'].forEach(id=>document.getElementById(id).style.display='none');};
  });
  // Also hide on leaving the chart container divs (belt-and-suspenders)
  const hideHover=()=>{if(trPin!==null)return;highlightBars(null);tip.style.display='none';
    document.getElementById('vt-tr-dots')&&(document.getElementById('vt-tr-dots').innerHTML='');
    document.getElementById(mavgDotsId)&&(document.getElementById(mavgDotsId).innerHTML='');
    ['vt-tr-x1','vt-tr-x2'].forEach(id=>document.getElementById(id).style.display='none');};
  document.getElementById('vt-tr-bars').onmouseleave=
  document.getElementById('vt-tr-lines').onmouseleave=hideHover;

  if(!onlyLines) document.getElementById('vt-tr-table').innerHTML=vtI18n.literal('<table><thead><tr><th>Date</th><th>Infected</th><th>Suspicious</th><th>Clean (not flagged)</th><th>Clean recorded</th><th>Sites counted</th><th>Cleaned</th></tr></thead><tbody>')
    +days.slice().reverse().map(d=>'<tr><td>'+trDate(d.date,1)+(d.demo?' ('+vtEsc(vtI18n.text('demo'))+')':'')+'</td><td>'+d.infected+'</td><td>'+d.suspicious+'</td><td>'+d.clean+'</td><td>'+d.clean_rec+'</td><td>'+(d.total||0)+'</td><td>'+(d.cleaned||0)+'</td></tr>').join('')+'</tbody></table>';
}
window.addEventListener('resize',()=>{if(document.getElementById('vtpanel-trend')?.classList.contains('active'))vtTrendDraw();});

// ── Filter ────────────────────────────────────────────────────
window.vtSetFilter=function(f){
  activeFilter=f;vtRouteSite=null;vtRouteSync();
  document.querySelectorAll('.vt-fbtn').forEach(b=>b.classList.toggle('active',b.dataset.f===f));
  vtApplyFilter();
};
window.vtApplyFilter=function(){
  const q=document.getElementById('vt-search').value.toLowerCase();
  const panels=[];
  document.querySelectorAll('#vt-tbody tr[data-domain]').forEach(row=>{
    if(row.classList.contains('vt-fs-row')){panels.push(row);return;} // a site's open panel follows its site row (below)
    const st=row.dataset.status;
    const match=activeFilter==='all'||st===activeFilter
      ||(activeFilter==='pending'&&(row.dataset.job==='1'||st==='scanning'||st==='waiting'));
    const show=match&&(!q||row.dataset.domain.includes(q)||(row.dataset.own||'').includes(q));
    row.dataset.vis=show?'1':'';
    row.style.display=show&&!(viewMode==='group'&&grpClosed.has(row.dataset.grp))?'':'none'; // folded-up customers only in the grouped view
  });
  // The open panel has the domain but not the customer/reseller names the search also matches: show it with its site
  for(const panel of panels){const site=document.getElementById('vtr-'+rid(panel.dataset.domain));panel.dataset.vis=site?.dataset.vis||'';panel.style.display=site&&site.style.display!=='none'?'':'none';}
  // Group headers: only when the group has a site that matches the filter
  const tb=document.getElementById('vt-tbody'), resVis={};
  tb.querySelectorAll('tr.vt-grp-c').forEach(hd=>{
    const any=[...tb.querySelectorAll('tr[data-domain]')].some(r=>r.dataset.grp===hd.dataset.gk&&r.dataset.vis==='1');
    hd.style.display=any?'':'none';
    if(any) resVis[hd.dataset.res]=1;
  });
  tb.querySelectorAll('tr.vt-grp-r').forEach(hd=>{hd.style.display=resVis[hd.dataset.res]?'':'none';});
};

function updateCounts(){
  const c={infected:0,suspicious:0,clean:0,pending:0,error:0};
  for(const d of domains){
    const s=results[d]?.status??'loading';
    if(s in c) c[s]++;
    if(s!=='pending'&&inQueue(d)) c.pending++; // in the rescan queue or waiting for an automatic lookup
  }
  vtSet('vt-cnt-infected',c.infected);
  vtSet('vt-cnt-suspicious',c.suspicious);
  vtSet('vt-cnt-clean',c.clean);
  vtSet('vt-cnt-pending',c.pending);
}

// ── Rescan queue ──────────────────────────────────────────────
// Every Rescan click becomes a job. VT-quota calls (submit + fetch report) run
// one at a time through a shared slot (also used by the auto pump); polling the
// analysis doesn't need the slot, so the next job can submit meanwhile.
// Per-minute rate limits are waited out instead of failing the job.
let jobs=[], jobSeq=0, qTicker=null;
const ACTIVE=new Set(['queued','submit','ratewait','processing','fetch']);
const JOB_SHORT={submit:'Submitting...',ratewait:'Rate limit wait',processing:vtI18n.literal('VT processing...'),fetch:'Fetching...'};
const STEPS=[vtI18n.literal('Queued'),'Submit','VT analysis','Report','Done'];
const POLL_MAX=12, POLL_MS=5000;

function inQueue(d){return !!activeJob(d)||d===pumpCurrent||scanQueue.includes(d);}
function activeJob(d){return jobs.find(j=>j.domain===d&&ACTIVE.has(j.state));}
function queuePos(j){return jobs.filter(x=>x.state==='queued').indexOf(j)+1;}
let vtSlotQueue=[], vtSlotActive=null, vtSlotNextAt=0, vtSlotTimer=null;
function withVtSlot(fn,job=null){
  return new Promise((resolve,reject)=>{
    vtSlotQueue.push({fn,job,resolve,reject});
    queueMicrotask(vtDrainVtSlots);
  });
}
async function vtDrainVtSlots(){
  if(vtSlotActive||!vtSlotQueue.length) return;
  const wait=vtSlotNextAt-Date.now();
  if(wait>0){
    if(!vtSlotTimer) vtSlotTimer=setTimeout(()=>{vtSlotTimer=null;vtDrainVtSlots();},wait);
    return;
  }
  const task=vtSlotQueue.shift();
  vtSlotActive=task; vtSlotNextAt=Date.now()+PUMP_DELAY;
  try{task.resolve(task.job?.cancelled?{status:'cancelled'}:await task.fn());}
  catch(error){task.reject(error);}
  finally{vtSlotActive=null;queueMicrotask(vtDrainVtSlots);}
}
function vtQueueStartSeconds(j){
  if(j.state==='ratewait') return Math.max(0,Math.ceil((j.until-Date.now())/1000));
  const index=vtSlotQueue.findIndex(t=>t.job===j);
  if(index<0) return 0;
  const blocked=vtSlotActive?.job;
  const next=blocked?.state==='ratewait'?blocked.until+PUMP_DELAY:vtSlotNextAt;
  return Math.max(0,Math.ceil((Math.max(next,0)+index*PUMP_DELAY-Date.now())/1000));
}
// A running task shows no countdown: an hourglass that turns while it works
function vtQueueBusyHTML(){const t=vtEsc(vtI18n.text('Running'));return '<div class="vt-q-busy" title="'+t+'" aria-label="'+t+'" role="img">⏳</div>';}
// Only the first VT_Q_COUNTDOWNS countdowns in the monitor are shown and updated each second (whatever the wait); the rest stay hidden
const VT_Q_COUNTDOWNS=10;
function vtQueueCountdownText(s){return s<60?s+'s':s<3600?Math.floor(s/60)+'m '+String(s%60).padStart(2,'0')+'s':Math.floor(s/3600)+'h '+String(Math.floor(s%3600/60)).padStart(2,'0')+'m';}
function vtQueueCountdown(seconds,estimated=true){
  seconds=Math.max(0,Math.ceil(Number(seconds)||0));
  // Rendered hidden; vtTickQueueCounters shows the first ones right after the list is drawn
  return '<div class="vt-q-countdown" data-queue-until="'+(Date.now()+seconds*1000)+'" data-estimated="'+(estimated?'1':'0')+'" hidden></div>';
}
function vtTickQueueCounters(){
  if(queueDismissed||document.visibilityState==='hidden')return;
  const now=Date.now();
  document.querySelectorAll('#vt-q-list [data-queue-until]').forEach((node,index)=>{
    if(index>=VT_Q_COUNTDOWNS){if(!node.hidden)node.hidden=true;return;} // further down the queue: no per-second DOM writes
    const seconds=Math.max(0,Math.ceil((Number(node.dataset.queueUntil)-now)/1000)),text=vtQueueCountdownText(seconds);
    if(node.hidden)node.hidden=false;
    if(node.textContent!==text){const label=vtI18n.format(node.dataset.countdownKind==='finish'?'Estimated finish in {seconds}s':node.dataset.estimated==='1'?'Estimated start in {seconds}s':'Starts in {seconds}s',{seconds});node.textContent=text;node.title=label;node.setAttribute('aria-label',label);}
  });
  vtQueuePauseTick();
}
function vtQueueControlsHTML(kind,key,canMove,canRemove=canMove){
  const actions=[['up','↑','Move up one place'],['down','↓','Move down one place'],['top','⇈','Move to top'],['remove','×',kind==='file'&&!canMove?'Stop':'Remove from queue']];
  return '<div class="vt-q-controls">'+actions.map(([action,icon,label])=>'<button type="button" data-kind="'+kind+'" data-key="'+vtEsc(String(key))+'" data-move="'+action+'" title="'+vtEsc(vtI18n.text(label))+'" aria-label="'+vtEsc(vtI18n.text(label))+'"'+((action==='remove'?canRemove:canMove)?'':' disabled')+' onclick="event.stopPropagation();vtQueueControl(this.dataset.kind,this.dataset.key,this.dataset.move)">'+icon+'</button>').join('')+'</div>';
}
function vtQueueAddingHTML(j){
  return '<button type="button" class="vt-row-btn vt-queue-add '+(j.queueAccepted?'accepted':'animating')+'" style="--queue-delay:-'+Math.max(0,Date.now()-j.queueAddingAt)+'ms" disabled aria-busy="true">'+vtEsc(vtI18n.text(j.queueAccepted?'Queued':'Queueing…'))+'</button>';
}

function setJob(j,patch){
  Object.assign(j,patch);
  renderQueue();
  // Refresh rows of all waiting jobs too (their queue position may change)
  updateRow(j.domain,results[j.domain]||null);
  jobs.filter(x=>x!==j&&x.state==='queued').forEach(x=>updateRow(x.domain,results[x.domain]||null));
  updateCounts();
}

function finishJob(j,state,msg){
  if(!ACTIVE.has(j.state)) return; // already finished (e.g. cancelled)
  // For failed jobs that never reached the fetch step, results[domain] may still be
  // the initial {status:'loading'} placeholder — that keeps spinners in the row forever.
  // Restore the previous result (or fall back to 'error') so the row clears correctly.
  if(state==='failed'){
    const cur=results[j.domain];
    if(!cur||['loading','scanning','waiting'].includes(cur.status)){
      const prev=j.prev&&!['loading','scanning','waiting'].includes(j.prev?.status)
        ?j.prev:{status:'error',domain:j.domain,message:msg||vtI18n.literal('Failed')};
      results[j.domain]=prev;
    }
  }
  setJob(j,{state,msg:msg||'',endedAt:Date.now()});
}

// Call a VT-spending endpoint; on per-minute rate limit wait and retry.
async function vtCallRetry(j,url,stepState){
  for(let attempt=0;attempt<6;attempt++){
    if(j.cancelled) return {status:'cancelled'};
    setJob(j,{state:stepState,step:stepState});
    vtSlotNextAt=Date.now()+PUMP_DELAY;
    const data=await vtFetch(url).catch(()=>({status:'error',message:vtI18n.literal('Network error')}));
    if(data.status!=='ratelimit') return data;
    const wait=Math.max(5,Number(data.wait||data.retry_after||60));
    setJob(j,{state:'ratewait',waitFrom:Date.now(),until:Date.now()+wait*1000});
    await delay(wait*1000);
  }
  return {status:'ratelimit'};
}

async function runJob(j){
  const enc=encodeURIComponent(j.domain);

  // 1. Request re-analysis (costs 1 manual call)
  const sub=await withVtSlot(()=>{ if(!j.startedAt) j.startedAt=Date.now(); return vtCallRetry(j,'?action=reanalyze&domain='+enc,'submit'); },j);
  if(j.cancelled) return;
  if(sub.status==='budget_exceeded') return finishJob(j,'failed',vtI18n.literal('Daily manual rescan limit reached'));
  if(sub.status==='quota_exceeded')  return finishJob(j,'failed',vtI18n.literal('VT daily quota exhausted — resumes after midnight UTC'));
  if(sub.status==='ratelimit')       return finishJob(j,'failed',vtI18n.literal('Still rate limited after retries'));
  if(sub.status!=='queued')          return finishJob(j,'failed','Submit failed'+(sub.http_code?' (HTTP '+sub.http_code+')':''));
  j.manualCharged=true; // included in the server budget from this point onward
  budget.manual_used=(budget.manual_used??0)+1; budget.vt_quota_used=(budget.vt_quota_used??0)+1; updateBudget();

  // 2. Wait for VT to finish the analysis (polling doesn't use the slot)
  setJob(j,{state:'processing',step:'processing',polls:0,vtState:'queued'});
  if(sub.analysis_id){
    for(let i=1;i<=POLL_MAX;i++){
      j.nextPollAt=Date.now()+POLL_MS;
      await delay(POLL_MS);
      j.nextPollAt=0;
      const poll=await vtFetch('?action=poll-analysis&id='+encodeURIComponent(sub.analysis_id)).catch(()=>({status:'unknown'}));
      setJob(j,{polls:i,vtState:poll.status});
      if(poll.status==='completed'||poll.status==='unknown'||poll.status==='quota_exceeded') break; // 'ratelimit': the key is busy, poll again later
    }
  }else{
    j.nextPollAt=Date.now()+15000;
    await delay(15000);
    j.nextPollAt=0;
  }

  // 3. Fetch the fresh report (costs 1 call)
  const fresh=await withVtSlot(()=>vtCallRetry(j,'?action=scan&force=1&domain='+enc,'fetch'),j);
  if(['ratelimit','quota_exceeded','error','cancelled'].includes(fresh.status)){
    return finishJob(j,'failed','Could not fetch new report ('+fresh.status+') — previous result kept');
  }
  results[j.domain]=fresh;
  budget.auto_used=(budget.auto_used??0)+1; budget.vt_quota_used=(budget.vt_quota_used??0)+1; updateBudget();
  j.result=fresh;
  finishJob(j,'done');
  vtAvastLive(j.domain,1); vtGsbLive(j.domain,1); // a rescan also asks Avast / AVG and Google

  if(fresh.status==='infected') vtToast('⚠ INFECTED: '+j.domain,'err');
  else if(fresh.status==='suspicious') vtToast('Suspicious: '+j.domain,'warn');
}

// Finished automatic lookups stay in the scan queue with their result
function logAutoJob(domain,prev,data,t0){
  const ok=['clean','suspicious','infected','pending'].includes(data.status);
  const msgs={quota_exceeded:vtI18n.literal('VT daily quota exhausted — resumes after midnight UTC'),
              budget_exceeded:vtI18n.literal('Daily background budget used up — the nightly scan continues'),
              error:data.message||'Lookup failed'};
  jobs.push({id:++jobSeq,domain,kind:'auto',state:ok?'done':'failed',prev,result:data,
             msg:ok?'':(msgs[data.status]||data.message||data.status),
             createdAt:t0,startedAt:t0,endedAt:Date.now()});
  renderQueue();
}

function enqueueRescan(domain){
  if(activeJob(domain)) return false;
  scanQueue=scanQueue.filter(d=>d!==domain); // manual takes priority over auto pump
  const j={id:++jobSeq,domain,state:'queued',step:'queued',prev:results[domain]||null,createdAt:Date.now(),queueAddingAt:Date.now(),queueAccepted:false};
  jobs.push(j);
  setJob(j,{});
  startQTicker();
  j.queuePromise=vtServerPost('enqueue-rescan',domain).then(data=>{
    j.queueAccepted=!!data?.ok;
    if(!j.queueAccepted&&!vtCategoryAdding.size)vtToast(vtI18n.text('Some queue entries could not be saved. Keep this page open while scanning.'),'warn');
    updateRow(domain,results[domain]||null);
    return data;
  });
  j.queuePromise.then(()=>delay(Math.max(350,700-(Date.now()-j.queueAddingAt)))).then(()=>{
    j.queueAddingAt=0;updateRow(domain,results[domain]||null);
  });
  startServerQueuePoll();
  runJob(j).finally(()=>j.queuePromise.then(()=>vtServerPost('dequeue-rescan',domain))); // browser finished it: remove from server queue
  return true;
}

window.vtReanalyzeSingle=function(domain){
  if(noKey){vtToast(vtI18n.literal('Add your VirusTotal API key in Settings first'),'warn');vtShowTab('settings');return;}
  if(!enqueueRescan(domain)) vtToast(domain+' is already in the scan queue','info');
};

// ── Category menus (arrow next to each filter button) ──────────
window.vtToggleMenu=function(ev,f){
  ev.stopPropagation();
  const m=document.getElementById('vt-fmenu-'+f), open=m.classList.contains('open');
  document.querySelectorAll('.vt-fmenu.open').forEach(x=>x.classList.remove('open'));
  if(!open) m.classList.add('open');
};
document.addEventListener('click',()=>document.querySelectorAll('.vt-fmenu.open').forEach(x=>x.classList.remove('open')));

function inCategory(d,f){
  const st=results[d]?.status;
  if(f==='all') return true;
  if(f==='error') return ['error','ratelimit','quota_exceeded','budget_exceeded'].includes(st);
  return st===f;
}

function vtApplyBudget(fresh){
  if(!fresh||fresh.error||!['manual_max','manual_used','auto_max','auto_used'].every(k=>Number.isFinite(fresh[k])&&fresh[k]>=0)) return false;
  budget=Object.assign({},budget,fresh);updateBudget();return true;
}
const vtCategoryAdding=new Set();
window.vtMenuAction=async function(action,f){
  if(action==='refresh'){
    document.querySelectorAll('.vt-fmenu.open').forEach(x=>x.classList.remove('open'));
    return vtRefreshDomains();
  }
  if(vtCategoryAdding.has(f)) return;
  if(noKey){vtToast(vtI18n.literal('Add your VirusTotal API key in Settings first'),'warn');vtShowTab('settings');return;}
  // Settings can change in this page or another tab. Never reject using an old browser budget.
  vtCategoryAdding.add(f);
  try{
    if(!vtApplyBudget(await vtFetch('?action=budget'))) throw new Error('budget unavailable');
  }catch(e){
    vtCategoryAdding.delete(f);vtToast(vtI18n.text('Request failed'),'error');return;
  }
  const targets=domains.filter(d=>inCategory(d,f)&&!activeJob(d));
  if(!targets.length){vtCategoryAdding.delete(f);vtToast('No sites to rescan in this category','info');return;}
  // Submitted requests are already in manual_used: reserve only calls not yet charged.
  const reserved=jobs.filter(j=>ACTIVE.has(j.state)&&!j.manualCharged&&!['auto','cron'].includes(j.kind)).length;
  const left=Math.max(0,budget.manual_max-budget.manual_used-reserved);
  if(!left){vtCategoryAdding.delete(f);vtToast(vtI18n.literal('Daily manual rescan limit reached — resets at midnight UTC'),'warn');return;}
  const rank={infected:0,suspicious:1};
  targets.sort((a,b)=>(rank[results[a]?.status]??2)-(rank[results[b]?.status]??2));
  const pick=targets.slice(0,left), menu=document.getElementById('vt-fmenu-'+f);
  const button=menu?.querySelector('button');
  const feedback=[button].filter(Boolean),previous=button?.textContent;
  vtCategoryAdding.add(f);
  feedback.forEach(el=>{el.classList.add('vt-queue-add');el.style.setProperty('--queue-fill','0%');el.setAttribute('aria-busy','true');});
  if(button){button.disabled=true;button.textContent=vtI18n.text('Queueing…');}
  await delay(30);
  let acknowledged=0,added=0;
  try{
    const pending=[];
    for(const domain of pick){
      if(!enqueueRescan(domain)) continue;
      added++;
      const j=jobs.find(j=>j.domain===domain&&j.queueAddingAt);
      pending.push(j.queuePromise.then(data=>{
        if(data?.ok) acknowledged++;
        feedback.forEach(el=>el.style.setProperty('--queue-fill',Math.round(acknowledged/pick.length*100)+'%'));
        if(button) button.textContent=vtI18n.text('Queueing…')+' '+acknowledged+'/'+pick.length;
      }));
      if(added%8===0) await delay(0);
    }
    await Promise.all(pending);
    feedback.forEach(el=>el.style.setProperty('--queue-fill',Math.round(acknowledged/Math.max(1,added)*100)+'%'));
    if(button) button.textContent=vtI18n.text(acknowledged===added?'Queued':'Queue not saved');
    if(acknowledged<added) vtToast(vtI18n.text('Some queue entries could not be saved. Keep this page open while scanning.'),'warn');
    else vtToast(added+' site'+(added===1?'':'s')+' added to the scan queue'+(added<targets.length?' ('+(targets.length-added)+' skipped: daily manual limit)':''),'info');
    await delay(700);
  }finally{
    feedback.forEach(el=>{el.classList.remove('vt-queue-add');el.style.removeProperty('--queue-fill');el.removeAttribute('aria-busy');});
    if(button){button.disabled=false;button.textContent=previous;}
    menu?.classList.remove('open');vtCategoryAdding.delete(f);
  }
};

window.vtReanalyzeInfected=function(){
  const targets=domains.filter(d=>results[d]&&['infected','suspicious'].includes(results[d].status));
  if(!targets.length){vtToast('No infected or suspicious sites','info');return;}
  const added=targets.filter(enqueueRescan).length;
  vtToast(added?added+' sites added to the scan queue':vtI18n.literal('All already in the scan queue'),'info');
};

// Reconcile queue rows in place: a countdown tick must not replace the button under a click.
function vtPatchQueueNode(current,next){
  if(current.nodeType!==next.nodeType||current.nodeName!==next.nodeName){current.replaceWith(document.importNode(next,true));return;}
  if(current.nodeType===3||current.nodeType===8){if(current.nodeValue!==next.nodeValue)current.nodeValue=next.nodeValue;return;}
  if(current.nodeType!==1)return;
  const oldMove=current.getAttribute('data-queue-moved'),newMove=next.getAttribute('data-queue-moved');
  const sameMove=oldMove!==null&&oldMove===newMove;
  if(oldMove!==null&&newMove!==null&&!sameMove){current.removeAttribute('data-queue-moved');void current.offsetWidth;}
  for(const attr of [...current.attributes])if(!next.hasAttribute(attr.name))current.removeAttribute(attr.name);
  for(const attr of [...next.attributes]){if(attr.name==='style'&&sameMove)continue;if(current.getAttribute(attr.name)!==attr.value)current.setAttribute(attr.name,attr.value);}
  for(let i=0;i<next.childNodes.length;i++){
    const child=current.childNodes[i],incoming=next.childNodes[i];
    if(child)vtPatchQueueNode(child,incoming);else current.appendChild(document.importNode(incoming,true));
  }
  while(current.childNodes.length>next.childNodes.length)current.lastChild.remove();
}
function vtRenderQueueItems(html){
  if(queueDismissed||document.visibilityState==='hidden')return;
  const list=document.getElementById('vt-q-list');if(!list)return;
  const template=document.createElement('template');template.innerHTML=html;
  const keyed=new Map([...list.children].filter(node=>node.dataset.queueId).map(node=>[node.dataset.queueId,node]));
  let cursor=list.firstChild;
  for(const incoming of [...template.content.children]){
    const current=incoming.dataset.queueId?keyed.get(incoming.dataset.queueId):null;
    const node=current||document.importNode(incoming,true);
    if(current)vtPatchQueueNode(current,incoming);
    if(node===cursor)cursor=cursor.nextSibling;else list.insertBefore(node,cursor);
  }
  while(cursor){const next=cursor.nextSibling;cursor.remove();cursor=next;}
  vtTickQueueCounters(); // fill the first countdowns before the browser paints
}
let vtQueueWriteChain=Promise.resolve(),vtQueuePendingWrites=0,vtQueueRevision=0;
function vtPersistQueueChange(action){
  vtQueuePendingWrites++;
  const request=vtQueueWriteChain.then(action);
  vtQueueWriteChain=request.catch(()=>{});
  return request.finally(()=>{vtQueuePendingWrites--;});
}
function vtDropWaitingTask(job){
  const index=vtSlotQueue.findIndex(task=>task.job===job);
  if(index>=0){const [task]=vtSlotQueue.splice(index,1);task.resolve({status:'cancelled'});}
}

const vtQueueMoveTimes=new Map();
function vtQueueMoveAttrs(kind,key){
  const id=kind+':'+key,stamp=vtQueueMoveTimes.get(id);
  const age=stamp===undefined?1000:Math.max(0,Date.now()-stamp);
  return ' data-queue-id="'+vtEsc(id)+'"'+(age<1000?' data-queue-moved="'+stamp+'" style="--vt-move-delay:-'+age+'ms"':'');
}
function vtQueueMarkMoved(kind,key){
  const id=kind+':'+key,stamp=Date.now();
  vtQueueMoveTimes.set(id,stamp);
  setTimeout(()=>{
    if(vtQueueMoveTimes.get(id)!==stamp)return;
    vtQueueMoveTimes.delete(id);renderQueue();
  },1000);
}
window.vtQueueControl=async function(kind,key,move){
  if(kind==='auto'){
    const index=scanQueue.indexOf(key);if(index<0)return;
    if(move==='remove'){
      scanQueue.splice(index,1);
      if(!results[key]||results[key].status==='loading')results[key]={domain:key,status:'unchecked'};
    }else{
      const target=move==='top'?0:Math.max(0,Math.min(scanQueue.length-1,index+(move==='up'?-1:1)));
      if(target===index)return;
      const [item]=scanQueue.splice(index,1);scanQueue.splice(target,0,item);
      vtQueueMarkMoved('auto',key);
    }
    updateRow(key,results[key]||null);updateCounts();updateProgress();return;
  }
  if(kind==='pw'){if(move==='remove')vtQSkip(key);return;}
  if(move==='remove'){
    if(kind==='server')vtQSkipSrv(key);else vtQSkip(Number(key));
    return;
  }
  let domain, list;
  if(kind==='vt'){
    const waiting=jobs.filter(j=>j.state==='queued'), index=waiting.findIndex(j=>j.id===Number(key));
    if(index<0)return;
    domain=waiting[index].domain;
    const target=move==='top'?0:Math.max(0,Math.min(waiting.length-1,index+(move==='up'?-1:1)));
    if(target===index)return;
    const [item]=waiting.splice(index,1);waiting.splice(target,0,item);
    let n=0;jobs=jobs.map(j=>j.state==='queued'?waiting[n++]:j);
    const tasks=waiting.map(j=>vtSlotQueue.find(t=>t.job===j)).filter(Boolean);
    n=0;vtSlotQueue=vtSlotQueue.map(t=>t.job?.state==='queued'?tasks[n++]:t);
  }else if(kind==='server'){
    if(srvBusy(key))return;
    domain=key;list=serverQueue.filter(d=>!srvBusy(d));
    const index=list.indexOf(key);if(index<0)return;
    const target=move==='top'?0:Math.max(0,Math.min(list.length-1,index+(move==='up'?-1:1)));
    if(target===index)return;
    const [item]=list.splice(index,1);list.splice(target,0,item);
    let n=0;serverQueue=serverQueue.map(d=>srvBusy(d)?d:list[n++]);
  }else return;
  vtQueueMarkMoved(kind,key);
  renderQueue();updateCounts();
  jobs.filter(j=>j.state==='queued').forEach(j=>updateRow(j.domain,results[j.domain]||null));
  vtQueueRevision++;
  const job=jobs.find(j=>j.domain===domain&&j.queuePromise);
  const result=await vtPersistQueueChange(async()=>{
    if(job)await job.queuePromise;
    return vtPostAct('move-rescan',{domain,move});
  });
  if(!result?.ok)vtToast(vtI18n.text('Could not save queue order'),'warn');
};

// Skip one waiting entry of the Scan Monitor (a VirusTotal rescan or a Pwned? check)
window.vtQSkip=function(id){
  const j=jobs.find(x=>x.id===id&&x.state==='queued');
  if(j){
    j.cancelled=true;j.hiddenFromMonitor=true;vtQueueRevision++;
    srvSkipped[j.domain]=Date.now();serverQueue=serverQueue.filter(d=>d!==j.domain);
    vtDropWaitingTask(j);finishJob(j,'failed','Skipped');
    (j.queuePromise||Promise.resolve()).then(()=>vtServerPost('dequeue-rescan',j.domain));return;
  } // runJob stops before it calls VirusTotal
  const p=pwJobs.find(x=>x.id===id&&x.state==='queued');
  if(p){p.skipped=true;p.hiddenFromMonitor=true;p.wake&&p.wake();renderQueue();}
};
// Skip a rescan that waits in the server queue (for cron)
window.vtQSkipSrv=function(domain){
  if(!domain) return;
  vtServerPost('dequeue-rescan',domain);
  vtQueueRevision++;
  srvSkipped[domain]=Date.now(); // a queue poll already on its way may still list it
  serverQueue=serverQueue.filter(d=>d!==domain);
  updateRow(domain,results[domain]||null);
  renderQueue(); vtToast(domain+' taken out of the queue','info');
};

window.vtCancelWaiting=function(){
  jobs.filter(j=>j.state==='queued').forEach(j=>{ j.cancelled=true; finishJob(j,'failed','Cancelled'); (j.queuePromise||Promise.resolve()).then(()=>vtServerPost('dequeue-rescan',j.domain)); });
  // and the sites waiting on the server (the one it checks right now finishes)
  const srv=serverQueue.filter(d=>!srvBusy(d)&&!activeJob(d));
  srv.forEach(d=>{ vtServerPost('dequeue-rescan',d); srvSkipped[d]=Date.now(); });
  if(srv.length){ serverQueue=serverQueue.filter(d=>!srv.includes(d)); srv.forEach(d=>updateRow(d,results[d]||null)); renderQueue(); }
};

window.vtClearFinished=function(){
  jobs=jobs.filter(j=>ACTIVE.has(j.state));
  pwJobs=pwJobs.filter(j=>!j.endedAt);
  renderQueue();
};

function stopQTicker(){if(qTicker){clearInterval(qTicker);qTicker=null;}}
function startQTicker(){
  if(queueDismissed||document.visibilityState==='hidden'||qTicker) return;
  qTicker=setInterval(()=>{
    if(queueDismissed||document.visibilityState==='hidden'){stopQTicker();return;}
    // Structural updates only when a completed task expires, never for a countdown tick.
    const cut=Date.now()-30000;
    const expired=[jobs,pwJobs].some(list=>list.some(j=>j.endedAt&&j.endedAt<=cut));
    if(expired){
      jobs=jobs.filter(j=>ACTIVE.has(j.state)||!j.endedAt||j.endedAt>cut);
      pwJobs=pwJobs.filter(j=>!j.endedAt||j.endedAt>cut);
      renderQueue();
    }else vtTickQueueCounters();
    if(!jobs.some(j=>ACTIVE.has(j.state))&&!pumpRunning&&!serverQueue.length&&!pwJobs.length){clearInterval(qTicker);qTicker=null;}
  },1000);
}

function fmtSecs(ms){const s=Math.max(0,Math.round(ms/1000));return s<60?s+'s':Math.floor(s/60)+'m '+(s%60)+'s';}
function scoreTxt(r){return r&&r.malicious!==undefined&&r.total!==undefined?r.malicious+'/'+r.total:'—';}
function stepIdx(j){
  if(j.state==='done') return 4;
  // For failed: return index of the step that failed so only prior steps show green
  if(j.state==='failed'){
    const idx={submit:1,processing:2,fetch:3}[j.step];
    return idx!==undefined?idx:4; // 4 = only the Done/Failed pill is marked bad
  }
  const s=j.state==='ratewait'?j.step:j.state;
  return {queued:0,submit:1,processing:2,fetch:3}[s]??0;
}

function jobMsg(j){
  const now=Date.now();
  switch(j.state){
    case 'queued':     return 'Waiting for a VT slot — #'+queuePos(j)+' in line';
    case 'submit':     return 'Requesting re-analysis at VirusTotal...';
    case 'ratewait':   return 'VT rate limit (4/min) — retrying in '+fmtSecs(j.until-now);
    case 'processing': return 'VT is analysing ('+(j.vtState||'queued')+') — check '+(j.polls||0)+'/'+POLL_MAX;
    case 'fetch':      return vtI18n.literal('Fetching the new report...');
    case 'done':
      if(j.kind==='cron') return 'Processed by cron at '+new Date(j.endedAt).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
      if(j.kind==='auto') return j.result&&j.result.status==='pending'
        ?'New to VirusTotal — submitted for a first scan, result follows later'
        :'Report fetched at '+new Date(j.endedAt).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
      return vtI18n.literal('Finished at ')+new Date(j.endedAt).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'})+' in '+fmtSecs(j.endedAt-(j.startedAt||j.createdAt));
    case 'failed':     return j.msg||vtI18n.literal('Failed');
  }
  return '';
}

function jobHTML(j){
  const fin=!ACTIVE.has(j.state);
  let icon;
  if(j.state==='done') icon='<div class="vt-q-icon ok">✓</div>';
  else if(j.state==='cancelled')icon='<div class="vt-q-icon">■</div>';
  else if(j.state==='failed') icon='<div class="vt-q-icon bad">✕</div>';
  else if(j.state==='queued') icon='<div class="vt-q-icon">#'+queuePos(j)+'</div>';
  else icon='<div class="vt-q-icon"><span class="vt-spin"></span></div>';

  const si=stepIdx(j);
  const steps='<div class="vt-q-steps">'+STEPS.map((s,i)=>{
    let c='';
    if(i<si||(i===4&&j.state==='done')) c='done';
    else if(i===si&&!fin) c='on';
    else if((i===4||(i===si&&si<4))&&j.state==='failed') c='bad';
    return '<span class="'+c+'">'+(i===4&&j.state==='failed'?vtI18n.literal('Failed'):s)+'</span>';
  }).join('')+'</div>';
  const auto=j.kind==='auto', cron=j.kind==='cron';
  const kindLabel=cron?'Cron':auto?'Auto':vtI18n.literal('Rescan');
  const pbar=j.state==='processing'?'<div class="vt-q-pbar"><div style="width:'+Math.round((j.polls||0)/POLL_MAX*100)+'%"></div></div>':'';

  let right;
  if(j.state==='done'&&j.result){
    const st=j.result.status, dc=DOT_CLS[st];
    right='<span class="vt-badge '+st+'">'+(dc?'<span class="vt-dot '+dc+'"></span>':'')+(LABELS[st]??st)+'</span>'
      +'<div>'+(j.prev&&j.prev.malicious!==undefined?scoreTxt(j.prev)+' → ':'')+'<strong>'+scoreTxt(j.result)+'</strong></div>';
  }else if(fin){
    right='<div>was '+scoreTxt(j.prev)+'</div>';
  }else{
    right='<div>was '+scoreTxt(j.prev)+'</div>';
    if(j.state==='queued'||j.state==='ratewait'){
      right=vtQueueCountdown(vtQueueStartSeconds(j),j.state!=='ratewait')+'<div>'+vtEsc(vtI18n.text(j.state==='queued'?'Until start':'Until retry'))+'</div>'+right;
    }else right=vtQueueBusyHTML()+right;
    right+=vtQueueControlsHTML('vt',j.id,j.state==='queued');
  }

  return '<div'+vtQueueMoveAttrs('vt',j.id)+' class="vt-q-item '+j.state+'">'+icon
    +'<div class="vt-q-main"><div class="vt-q-dom">'+vtEsc(j.domain)+'<span class="vt-q-kind">'+kindLabel+'</span></div>'
    +'<div class="vt-q-msg">'+vtEsc(jobMsg(j))+'</div>'+(auto||cron?'':steps)+pbar+'</div>'
    +'<div class="vt-q-right">'+right+'</div></div>';
}

function autoWaitingHTML(domain,index){
  const start=Math.max(pumpPauseUntil,vtSlotNextAt);
  const seconds=Math.max(0,Math.ceil((start+index*PUMP_DELAY-Date.now())/1000));
  return '<div'+vtQueueMoveAttrs('auto',domain)+' class="vt-q-item queued"><div class="vt-q-icon">#'+(index+1)+'</div><div class="vt-q-main"><div class="vt-q-dom">'+vtEsc(domain)+'<span class="vt-q-kind">Auto</span></div><div class="vt-q-msg">'+vtEsc(vtI18n.text('Waiting for a VirusTotal request slot'))+'</div></div><div class="vt-q-right">'+vtQueueCountdown(seconds)+vtQueueControlsHTML('auto',domain,true)+'</div></div>';
}

function liveHTML(d){
  return '<div'+vtQueueMoveAttrs('auto',d)+' class="vt-q-item live"><div class="vt-q-icon"><span class="vt-spin"></span></div>'
    +'<div class="vt-q-main"><div class="vt-q-dom">'+vtEsc(d)+'<span class="vt-q-kind">Auto</span></div>'
    +vtI18n.literal('<div class="vt-q-msg">Fetching the report from VirusTotal...</div></div>')
    +'<div class="vt-q-right">'+vtQueueBusyHTML()+'</div></div>';
}

// One line only: what is being checked right now, otherwise the latest result.
// Below it, an animated bar while waiting for VirusTotal's 4 requests/minute limit.
// Drag the monitor by its header. Controls keep their normal click/keyboard behavior.
let vtQueuePosition=null,vtQueueSize=null;
try{const saved=JSON.parse(localStorage.getItem('vt_q_size')||'null');if(saved&&Number.isFinite(saved.width)&&Number.isFinite(saved.height)&&saved.width>0&&saved.height>0)vtQueueSize=saved;}catch{}
try{
  const saved=JSON.parse(localStorage.getItem('vt_q_position')||'null');
  if(saved&&Number.isFinite(saved.x)&&Number.isFinite(saved.y))vtQueuePosition=saved;
}catch{}
// Background task progress: 'popover' = Plesk's own background task list (default; the Scan Monitor opens only
// from its button) or 'monitor' = the Scan Monitor opens by itself. Stored per user on the server (VtLongTask).
let vtProgressUi=localStorage.getItem('vt_progress_ui')==='monitor'?'monitor':'popover';
function vtPlaceQueue(){
  const box=document.getElementById('vt-queue');
  if(!box||box.style.display==='none')return;
  if(vtQueueSize)box.style.width=Math.max(Math.min(320,innerWidth-16),Math.min(vtQueueSize.width,innerWidth-16))+'px';
  if(!vtQueuePosition){if(!vtQueueSize)return;const rect=box.getBoundingClientRect();vtQueuePosition={x:rect.left,y:rect.top};}
  const head=box.querySelector('.vt-q-head');
  const width=box.getBoundingClientRect().width,headerHeight=head?.getBoundingClientRect().height||42;
  // As high as the top of the window: a moved monitor lies above Plesk's own top bar, so its header can always be grabbed
  const top=0;
  const x=Math.max(0,Math.min(vtQueuePosition.x,Math.max(0,innerWidth-width)));
  const y=Math.max(top,Math.min(vtQueuePosition.y,Math.max(top,innerHeight-headerHeight-8)));
  if(x!==vtQueuePosition.x||y!==vtQueuePosition.y){ try{localStorage.setItem('vt_q_position',JSON.stringify({x,y}));}catch{} }
  vtQueuePosition={x,y};
  box.classList.add('vt-q-floating');box.style.left=x+'px';box.style.top=y+'px';
  box.style.maxHeight=Math.max(headerHeight,innerHeight-y-8)+'px';
  if(vtQueueSize)box.style.height=box.classList.contains('vt-q-collapsed')?'auto':Math.max(headerHeight,Math.min(vtQueueSize.height,innerHeight-y-8))+'px';
}
(function vtEnableQueueDrag(){
  const box=document.getElementById('vt-queue'),head=box?.querySelector('.vt-q-head');if(!head)return;
  let drag=null,suppressClickUntil=0;
  head.addEventListener('pointerdown',event=>{
    if(event.button!==0||event.isPrimary===false||event.target.closest('button,a,input,select,textarea'))return;
    const rect=box.getBoundingClientRect();
    drag={id:event.pointerId,startX:event.clientX,startY:event.clientY,left:rect.left,top:rect.top,moved:false};
    head.setPointerCapture?.(event.pointerId);
  });
  head.addEventListener('pointermove',event=>{
    if(!drag||event.pointerId!==drag.id)return;
    const dx=event.clientX-drag.startX,dy=event.clientY-drag.startY;
    if(!drag.moved&&Math.hypot(dx,dy)<4)return;
    drag.moved=true;box.classList.add('vt-q-dragging');
    vtQueuePosition={x:drag.left+dx,y:drag.top+dy};vtPlaceQueue();event.preventDefault();
  });
  const finish=event=>{
    if(!drag||event.pointerId!==drag.id)return;
    if(drag.moved){
      suppressClickUntil=Date.now()+500;
      try{localStorage.setItem('vt_q_position',JSON.stringify(vtQueuePosition));}catch{}
    }
    drag=null;box.classList.remove('vt-q-dragging');
    if(head.hasPointerCapture?.(event.pointerId))head.releasePointerCapture(event.pointerId);
  };
  head.addEventListener('pointerup',finish);head.addEventListener('pointercancel',finish);head.addEventListener('lostpointercapture',finish);
  head.addEventListener('click',event=>{
    if(Date.now()<suppressClickUntil&&!event.target.closest('button,a')){event.preventDefault();event.stopImmediatePropagation();}
  },true);
})();
function vtQueueResizeRect(rect,edge,dx,dy,vw,vh){
  const minW=Math.min(320,vw-16),minH=Math.min(180,vh-8),clamp=(n,lo,hi)=>Math.max(lo,Math.min(n,Math.max(lo,hi)));
  let left=rect.left,top=rect.top,right=left+rect.width,bottom=top+rect.height;
  if(edge.includes('e'))right=clamp(right+dx,left+minW,vw);
  if(edge.includes('s'))bottom=clamp(bottom+dy,top+minH,vh-8);
  if(edge.includes('w'))left=clamp(left+dx,0,right-minW);
  if(edge.includes('n'))top=clamp(top+dy,0,bottom-minH);
  return {x:left,y:top,width:right-left,height:bottom-top};
}
(function vtEnableQueueResize(){
  // Invisible grab zone around every edge: 8 px outside the monitor plus 10 px inside (a collapsed monitor: left and right only)
  const box=document.getElementById('vt-queue');if(!box)return;
  const OUT=8,IN=10,root=document.documentElement;
  let active=null,suppressClickUntil=0,hover='';
  const edgeAt=event=>{
    if(box.style.display==='none'||box.classList.contains('vt-q-closing'))return '';
    if(box.contains(event.target)&&event.target.closest('button,a,input,select,textarea'))return '';
    const r=box.getBoundingClientRect(),x=event.clientX,y=event.clientY;
    if(x<r.left-OUT||x>r.right+OUT||y<r.top-OUT||y>r.bottom+OUT)return '';
    const we=x<=r.left+IN?'w':x>=r.right-IN?'e':'';
    if(box.classList.contains('vt-q-collapsed'))return y>=r.top&&y<=r.bottom?we:''; // collapsed: width only, the height is the head
    return (y<=r.top+IN?'n':y>=r.bottom-IN?'s':'')+we;
  };
  const cursor=edge=>{if(edge===hover)return;hover=edge;const c=edge?edge+'-resize':'';box.style.cursor=c;root.style.cursor=c;};
  const apply=rect=>{
    // Collapsed: keep the height the open monitor had (the resize box is only the head)
    const collapsed=box.classList.contains('vt-q-collapsed');
    vtQueuePosition={x:rect.x,y:collapsed?(vtQueuePosition?.y??rect.y):rect.y};vtQueueSize={width:rect.width,height:collapsed?(vtQueueSize?.height??480):rect.height};vtPlaceQueue();
  };
  const save=()=>{try{localStorage.setItem('vt_q_size',JSON.stringify(vtQueueSize));localStorage.setItem('vt_q_position',JSON.stringify(vtQueuePosition));}catch{}};
  document.addEventListener('pointerdown',event=>{
    if(event.button!==0||event.isPrimary===false)return;const edge=edgeAt(event);if(!edge)return;
    active={id:event.pointerId,edge,x:event.clientX,y:event.clientY,rect:box.getBoundingClientRect()};box.setPointerCapture?.(event.pointerId);box.classList.add('vt-q-resizing');cursor(edge);event.preventDefault();event.stopPropagation();
  },true);
  document.addEventListener('pointermove',event=>{
    if(active){if(active.id!==event.pointerId)return;active.moved=true;apply(vtQueueResizeRect(active.rect,active.edge,event.clientX-active.x,event.clientY-active.y,innerWidth,innerHeight));event.preventDefault();return;}
    cursor(edgeAt(event));
  },{passive:false});
  const finish=event=>{if(!active||active.id!==event.pointerId)return;if(active.moved)suppressClickUntil=Date.now()+350;active=null;box.classList.remove('vt-q-resizing');cursor('');save();if(box.hasPointerCapture?.(event.pointerId))box.releasePointerCapture(event.pointerId);};
  box.addEventListener('pointerup',finish);box.addEventListener('pointercancel',finish);box.addEventListener('lostpointercapture',finish);
  document.addEventListener('click',event=>{if(Date.now()<suppressClickUntil){event.preventDefault();event.stopImmediatePropagation();}},true);
  document.addEventListener('pointerleave',()=>{if(!active)cursor('');});
})();
window.addEventListener('resize',vtPlaceQueue);
document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden')stopQTicker();else if(!queueDismissed){renderQueue();startQTicker();}});

const vtQBatch={total:0,prev:0};let vtQPct=0;
let queueCollapsed=false; // the monitor always opens fully; ignore legacy collapsed preference
let queueDismissed=vtProgressUi==='popover'||localStorage.getItem('vt_q_closed')==='1'; // only an explicit close hides the monitor
let queueCloseTimer=null;
window.vtQueueButtonToggle=function(){
  const box=document.getElementById('vt-queue');
  if(!queueDismissed&&box&&box.style.display!=='none')vtQueueClose();else vtQueueOpen();
};
window.vtQueueClose=function(){
  queueDismissed=true;
  stopQTicker();
  if(vtProgressUi!=='popover')localStorage.setItem('vt_q_closed','1');
  const box=document.getElementById('vt-queue');
  if(queueCloseTimer!==null)clearTimeout(queueCloseTimer);
  if(box){box.classList.add('vt-q-suspended');box.classList.add('vt-q-closing');queueCloseTimer=setTimeout(()=>{queueCloseTimer=null;if(queueDismissed){box.style.display='none';box.classList.remove('vt-q-closing');}},180);}
  vtSyncQueueBtn();
};
window.vtQueueOpen=function(){
  if(queueCloseTimer!==null){clearTimeout(queueCloseTimer);queueCloseTimer=null;}
  document.getElementById('vt-queue')?.classList.remove('vt-q-closing','vt-q-suspended');
  queueDismissed=false;
  if(vtProgressUi!=='popover')localStorage.setItem('vt_q_closed','0');
  // Opening it from the button always shows the whole monitor, never just its collapsed header
  queueCollapsed=false; localStorage.setItem('vt_q_collapsed','0');
  renderQueue(); applyQueueCollapse();startQTicker();
};
// A task started: the monitor opens by itself; with Plesk's task list it stays closed and its button pulses
window.vtQueueAutoOpen=function(){
  if(vtProgressUi!=='popover')return vtQueueOpen();
  const b=document.getElementById('vt-qopen-btn');if(!b)return;
  b.classList.remove('vt-qopen-pulse');void b.offsetWidth;b.classList.add('vt-qopen-pulse');vtSyncQueueBtn();
};
window.vtProgressUiSet=function(mode){
  mode=mode==='popover'?'popover':'monitor';if(mode===vtProgressUi)return;
  vtProgressUi=mode;localStorage.setItem('vt_progress_ui',mode);
  if(mode==='popover'){if(!queueDismissed)vtQueueClose();}
  else if(localStorage.getItem('vt_q_closed')!=='1')vtQueueOpen();
  vtPostAct('progress-ui',{mode}).then(r=>vtToast(r?.ok?vtI18n.text(mode==='popover'?'Background Task Progress Popover':'Scan Monitor')+' ✓':vtI18n.text('Could not save'),r?.ok?'success':'error')).catch(()=>vtToast(vtI18n.text('Could not save'),'error'));
};
// The server's choice wins (it is per user, the page's copy per browser)
function vtProgressUiFromServer(cfg){
  if(typeof cfg?.plesk_task_progress!=='boolean')return;
  const mode=cfg.plesk_task_progress?'popover':'monitor';if(mode===vtProgressUi)return;
  vtProgressUi=mode;localStorage.setItem('vt_progress_ui',mode);
  const r=document.querySelector('input[name="vt-progress-ui"][value="'+mode+'"]');if(r)r.checked=true;
}
(function vtPopoverInit(){
  const r=document.querySelector('input[name="vt-progress-ui"][value="'+vtProgressUi+'"]');if(r)r.checked=true;
})();
// Overall progress of the queue, on the monitor head and the Scan Monitor button (also while the monitor is closed).
// A batch starts when the queue goes from idle to busy; added work grows it; finished work still listed counts as done.
function vtQProgressPaint(){
  const busy=jobs.filter(j=>ACTIVE.has(j.state)&&!j.hiddenFromMonitor).length+scanQueue.length+(pumpCurrent?1:0)
    +pwJobs.filter(j=>!j.endedAt&&!j.skipped).length+serverQueue.length;
  const fin=jobs.filter(j=>!ACTIVE.has(j.state)&&!j.hiddenFromMonitor).length+pwJobs.filter(j=>j.endedAt&&!j.skipped).length;
  const B=vtQBatch;
  if(busy>0&&B.prev===0)B.total=busy+fin;else if(busy>B.prev)B.total+=busy-B.prev;B.total=Math.max(B.total,busy+fin);B.prev=busy;
  const done=Math.max(0,B.total-busy),pct=busy?Math.round(100*done/B.total):(B.total||fin?100:0);vtQPct=pct;
  const tip=B.total?vtI18n.format('{done} of {total} done ({pct}%)',{done,total:B.total,pct}):'';
  const head=document.querySelector('#vt-queue .vt-q-head');if(head){head.style.setProperty('--qp',pct+'%');head.title=tip;}
  const qb=document.getElementById('vt-qopen-btn');if(qb){qb.style.setProperty('--qp',pct+'%');qb.title=tip?vtI18n.text('Scan Monitor')+' · '+tip:vtI18n.text('Scan Monitor');}
}
function vtSyncQueueBtn(){
  try{vtQProgressPaint();}catch(e){}
  const btn=document.getElementById('vt-qopen-btn');
  if(!btn) return;
  btn.classList.add('active');
  btn.setAttribute('aria-expanded',String(!queueDismissed&&!queueCollapsed));
  btn.setAttribute('aria-controls','vt-queue');
  const busy=pumpRunning&&(pumpCurrent||scanQueue.length);
  const anyActive=jobs.length||pwJobs.length||busy||serverQueue.length;
  btn.classList.toggle('active',true);
  // How many requests are being made or wait their turn (VirusTotal, AVG / Avast, server queue)
  const n=jobs.filter(j=>ACTIVE.has(j.state)&&!j.hiddenFromMonitor).length+scanQueue.length+(pumpCurrent?1:0)
    +pwJobs.filter(j=>!j.endedAt&&!j.skipped).length+serverQueue.length;
  let cnt=btn.querySelector('.vt-qopen-cnt');
  if(n&&!cnt){cnt=document.createElement('span'); cnt.className='vt-qopen-cnt'; btn.appendChild(cnt);}
  if(cnt){ if(n){cnt.textContent=n; cnt.title=n+' waiting or running';} else cnt.remove(); }
  // Show pulsing dot when scans are running in the background
  let dot=btn.querySelector('.vt-dot');
  if(anyActive&&!dot){
    dot=document.createElement('span'); dot.className='vt-dot dot-b';
    btn.insertBefore(dot,btn.firstChild);
  } else if(!anyActive&&dot){
    dot.remove();
  }
}
window.vtQueueCollapse=function(){queueCollapsed=!queueCollapsed;applyQueueCollapse();vtSyncQueueBtn();};
function applyQueueCollapse(){
  const box=document.getElementById('vt-queue');
  if(!box) return;
  box.classList.toggle('vt-q-collapsed',queueCollapsed);
  const m=document.getElementById('vt-q-min');if(m){m.innerHTML=queueCollapsed?'+':'&minus;';m.title=vtI18n.text(queueCollapsed?'Expand Scan Monitor':'Collapse Scan Monitor');m.setAttribute('aria-expanded',String(!queueCollapsed));}
  vtPlaceQueue();
}
// ── Server-side manual queue ───────────────────────────────────
// Domains pushed to the server on Rescan, so the cron can finish them if the
// browser navigates away before the in-browser job completes.

function vtServerPost(action,domain){
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  return fetch(BASE+'?action='+action,{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},
    body:new URLSearchParams({domain})}).then(r=>r.ok?r.json():null).catch(()=>null);
}

async function vtPollServerQueue(){
  try{
    // Heartbeat: rescans this page still runs or has waiting stay with this page, not with cron
    const mine=[...new Set(jobs.filter(j=>j.kind!=='auto'&&j.kind!=='cron'&&ACTIVE.has(j.state)).map(j=>j.domain))];
    if(mine.length){
      const fpToken=document.getElementById('forgery_protection_token')?.content||'';
      fetch(BASE+'?action=rescan-alive',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},body:new URLSearchParams({domains:mine.join(',')})}).catch(()=>{});
    }
    const queueRevision=vtQueueRevision;
    const data=await vtFetch('?action=queue-status');
    const inBrowser=new Set(jobs.filter(j=>ACTIVE.has(j.state)).map(j=>j.domain));
    const prev=serverQueue.slice(), prevCur=serverCurrent?.domain||'';
    serverQueue=(data.pending||[]).filter(d=>!inBrowser.has(d)&&!(Date.now()-(srvSkipped[d]||0)<60000));
    if(vtQueuePendingWrites||queueRevision!==vtQueueRevision){
      const order=new Map(prev.map((domain,index)=>[domain,index]));
      serverQueue.sort((a,b)=>(order.get(a)??Number.MAX_SAFE_INTEGER)-(order.get(b)??Number.MAX_SAFE_INTEGER));
    }
    serverQueueAt=data.queued_at||{};
    serverTakeAt=data.takeable_at||{}; serverNextRun=data.next_run||0;
    if(data.now) serverClockSkew=data.now-Date.now()/1000;
    serverCurrent=(data.current&&serverQueue.includes(data.current.domain))?data.current:null;
    if(serverQueue.length) startQTicker(); // countdowns in the monitor
    // Rows of the sites that joined, left or changed state in the server queue
    new Set([...prev,...serverQueue,prevCur,serverCurrent?.domain||'']).forEach(d=>{
      if(d&&document.getElementById('vtr-'+rid(d))) updateRow(d,results[d]||null);
    });

    // Domains that cron processed: show them in the monitor as done jobs
    const cronDone=new Set(jobs.filter(j=>j.kind==='cron').map(j=>j.domain));
    for(const d of (data.completed||[])){
      if(!cronDone.has(d)&&!inBrowser.has(d)){
        const doneAt=(data.completed_at?.[d]||0)*1000||Date.now();
        jobs.push({id:++jobSeq,domain:d,kind:'cron',state:'done',
          msg:'',result:null,prev:null,createdAt:doneAt,startedAt:doneAt,endedAt:doneAt});
        startQTicker();
        // Fetch fresh result to update the table row
        vtFetch('?action=scan&domain='+encodeURIComponent(d)) // cron already saved the fresh result: no new VirusTotal call
          .then(r=>{results[d]=r;updateRow(d,r);updateCounts();})
          .catch(()=>{});
      }
    }
    // Also handle domains that left the pending list without appearing in completed
    // (e.g. dequeued by browser from another tab)
    for(const d of prev){
      if(!data.pending?.includes(d)&&!inBrowser.has(d)&&!cronDone.has(d)){
        vtFetch('?action=scan&domain='+encodeURIComponent(d)) // cron already saved the fresh result: no new VirusTotal call
          .then(r=>{results[d]=r;updateRow(d,r);updateCounts();})
          .catch(()=>{});
      }
    }
    renderQueue();
  }catch(e){}
}

function startServerQueuePoll(){
  if(serverQueuePoll) return;
  serverQueuePoll=setInterval(vtPollServerQueue,15000);
}

function serverJobHTML(domain){
  const now=srvNow();
  if(srvBusy(domain)){
    const c=serverCurrent, step=SRV_STEP[c.step]||'checking';
    const stepNo={submit:1,ratewait:1,analysing:2,fetch:3}[c.step]||1;
    return '<div'+vtQueueMoveAttrs('server',domain)+' class="vt-q-item vt-q-srv running">'
      +'<div class="vt-q-icon"><span class="vt-spin"></span></div>'
      +'<div class="vt-q-main"><div class="vt-q-dom">'+vtEsc(domain)
      +'<span class="vt-q-kind srv">Server</span></div>'
      +vtI18n.literal('<div class="vt-q-msg">The server is checking it: ')+step+' — step '+stepNo+' of 3</div></div>'
      +'<div class="vt-q-right">'+vtQueueBusyHTML()+'</div></div>';
  }
  const takeAt=serverTakeAt[domain]||0, pos=srvPos(domain);
  let when;
  if(takeAt>now) when='handed to the server in '+fmtSecs((takeAt-now)*1000)+' (a page had not finished it)';
  else if(serverCurrent) when='after the site the server is checking now';
  else when='next server run in '+fmtSecs(Math.max(0,serverNextRun-now)*1000);
  return '<div'+vtQueueMoveAttrs('server',domain)+' class="vt-q-item vt-q-srv queued">'
    +'<div class="vt-q-icon">#'+pos+'</div>'
    +'<div class="vt-q-main"><div class="vt-q-dom">'+vtEsc(domain)
    +'<span class="vt-q-kind srv">Server</span></div>'
    +vtI18n.literal('<div class="vt-q-msg">Waiting on the server — ')+when+'</div></div>'
    +'<div class="vt-q-right">'+vtQueueCountdown(Math.max(0,Math.ceil(Math.max(takeAt-now,serverNextRun-now,0)+(Math.max(1,pos)-1)*45)))+vtQueueControlsHTML('server',domain,true)+'</div></div>';
}





// ── Provider checks in the Scan Monitor: one line per AVG / Avast request ──
let pwJobs=[];
function pwJobWait(j,secs){j.state='queued'; j.until=Date.now()+secs*1000;if(j.av){j.estimated=false;avQueueSchedule(j.av.id,j);} renderQueue();}
// Wait, but stop early when the entry is skipped in the Scan Monitor
function pwJobDelay(j,ms){return new Promise(res=>{const t=setTimeout(res,ms); j.wake=()=>{clearTimeout(t); res();};});}
function pwJobEnd(j,state,result,msg){j.state=state; j.result=result||null; j.msg=msg||''; j.endedAt=Date.now(); renderQueue();}
function pwJobHTML(j){return j.av?avJobHTML(j):j.live?vtLiveJobHTML(j):'';}

// ── AVG / Avast checks in the Scan Monitor (Vendor requests → Check all again with AVG / Avast) ──
function avQueueSchedule(product,waiting=null){
  const interval=60000/Math.max(1,Math.min(5,Number(checkRates[Number(product)===147?'avg':'avast'])||2));
  const pending=pwJobs.filter(j=>Number(j.av?.id)===Number(product)&&!j.endedAt&&!j.skipped);
  const current=waiting||pending.find(j=>j.state==='running');
  let next=current?Math.max(Date.now(),Number(current.until)||0)+interval:Date.now();
  for(const j of pending){
    if(j===current)continue;
    if(j.state==='queued'){j.until=next;j.estimated=true;next+=interval;}
  }
}
function avJobHTML(j){
  const n=j.av.name;
  let icon, msg=j.msg, right='';
  if(j.state==='done') icon='<div class="vt-q-icon ok">✓</div>';
  else if(j.state==='failed') icon='<div class="vt-q-icon bad">✕</div>';
  else if(j.state==='queued') icon='<div class="vt-q-icon">…</div>';
  else icon='<div class="vt-q-icon"><span class="vt-spin"></span></div>';
  if(!msg){
    if(j.state==='running') msg='Asking '+n+'…';
    else if(j.state==='queued') msg=j.until>Date.now()?vtI18n.literal('Waiting for the request limit of ')+n+' — next try in '+fmtSecs(j.until-Date.now()):vtI18n.literal('Waiting for its turn');
    else if(j.state==='done') msg='Checked with '+n+' at '+new Date(j.endedAt).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
    else msg='Check failed';
  }
  if(j.state==='done'&&j.result){
    const fs=j.result.findings||[];
    right=fs.length?'<span class="vt-badge infected"><span class="vt-dot dot-r"></span>'+vtEsc(n+': '+String(fs[0].classification||fs[0].raw||'flagged').replace(/^URL:/,''))+'</span>'
                   :'<span class="vt-badge clean"><span class="vt-dot dot-g"></span>'+vtEsc(n)+': no classification</span>';
  }else if(!j.endedAt) right=(j.state==='queued'&&j.until>Date.now()?vtQueueCountdown(Math.max(0,Math.ceil((j.until-Date.now())/1000)),!!j.estimated):j.state==='queued'?'':vtQueueBusyHTML())+vtQueueControlsHTML('pw',j.id,false,j.state==='queued');
  return '<div'+vtQueueMoveAttrs('pw',j.id)+' class="vt-q-item vt-q-pw '+j.state+'">'+icon
    +'<div class="vt-q-main"><div class="vt-q-dom">'+vtEsc(j.domain)+'<span class="vt-q-kind pw">'+vtBrandIco(String(j.av.id))+vtEsc(n)+'</span></div>'
    +'<div class="vt-q-msg">'+vtEsc(msg)+'</div></div>'
    +'<div class="vt-q-right">'+right+'</div></div>';
}
const avRecheckBusy={};
// Ask AVG (or Avast) again about every site listed under it in Vendor requests: one at a time, each a line in the Scan Monitor
window.vtAvRecheckAll=async function(vendor){
  const pr=(avast.products||[]).find(p=>p.name===vendor); if(!pr) return;
  const list=(vndCopyLists[vendor]||[]).slice(); if(!list.length) return;
  if(avRecheckBusy[pr.id]){vtToast(vtI18n.format('{name} is already checking these sites: see the Scan Monitor.',{name:pr.name}),'info');return;}
  avRecheckBusy[pr.id]=true;
  const js=list.map(d=>({id:'av-'+(++jobSeq),pw:true,av:pr,domain:d,state:'queued',startedAt:Date.now(),endedAt:null,result:null,msg:'',until:0}));
  pwJobs.push(...js); avQueueSchedule(pr.id); startQTicker(); renderQueue();
  vtToast(vtI18n.format('{count} sites will be checked again with {name}: follow it in the Scan Monitor.',{count:js.length,name:pr.name}),'info');
  try{
    for(const j of js){
      if(j.skipped) continue;
      j.state='running'; j.until=0;j.estimated=false;j.startedAt=Date.now();avQueueSchedule(pr.id); renderQueue();
      let r;
      for(;;){
        r=await vtFetch('?action=avast-live&domain='+encodeURIComponent(j.domain)+'&product='+pr.id+'&force=1').catch(e=>({error:vtRequestError(e)}));
        if(r?.result?.state!=='rate_limited') break;
        const secs=Math.max(1,r.result.retry_after||60);
        pwJobWait(j,secs); await pwJobDelay(j,secs*1000);
        if(j.skipped) break;
        j.state='running'; renderQueue();
      }
      if(j.skipped) continue;
      const res=avast.results=avast.results||{}; res[j.domain]=res[j.domain]||{};
      if(r?.result){res[j.domain][pr.id]=r.result; if(r.result.state==='ok') histSites.add(j.domain);}
      const ok=r?.result?.state==='ok';
      pwJobEnd(j,ok?'done':'failed',ok?r.result:null,ok?'':(r?.result?.error||r?.error||vtI18n.text('Check failed')));
      if(document.getElementById('vtr-'+rid(j.domain))) updateRow(j.domain,results[j.domain]||null);
      if(fsOpen[j.domain]==='vt') vtFsRefresh(j.domain);
    }
  }finally{
    delete avRecheckBusy[pr.id];
    vtVendorsRender();
    if(document.getElementById('vtpanel-trend')?.classList.contains('active')) vtLoadTrend();
  }
};

function vtQueuePauseTick(){
  // Pause bar
  const now=Date.now(), rw=jobs.find(j=>j.state==='ratewait');
  let from=0, until=0, limit=false;
  if(rw){ from=rw.waitFrom||now; until=rw.until; limit=true; }
  else if(pumpPauseUntil>now){ from=pumpPauseFrom; until=pumpPauseUntil; limit=pumpPauseLimit; }
  const bar=document.getElementById('vt-q-pause');
  if(until>now){
    bar.style.display='flex';
    const fill=document.getElementById('vt-q-pfill');
    fill.classList.toggle('limit',limit);
    fill.style.width=Math.min(100,Math.round((now-from)/Math.max(1,until-from)*100))+'%';
    vtSet('vt-q-ptext',(limit?vtI18n.literal('VirusTotal rate limit reached, waiting'):'Pausing for VirusTotal\'s limit of 4 requests per minute')
      +' — next check in '+fmtSecs(until-now));
  }else{
    bar.style.display='none';
  }

}

function renderQueue(){
  if(queueDismissed||document.visibilityState==='hidden'){vtSyncQueueBtn();return;}
  const box=document.getElementById('vt-queue');
  if(!box) return;
  const pumpBusy=pumpRunning&&(pumpCurrent||scanQueue.length);
  // Expire geo/logsec done items older than 30s
  if(queueDismissed){if(!box.classList.contains('vt-q-closing'))box.style.display='none';vtSyncQueueBtn();return;}
  box.style.display='block';
  applyQueueCollapse();
  vtSyncQueueBtn();
  startQTicker();

  const running=jobs.filter(j=>ACTIVE.has(j.state)&&j.state!=='queued');
  const waiting=jobs.filter(j=>j.state==='queued');
  const finished=jobs.filter(j=>!ACTIVE.has(j.state)&&!j.hiddenFromMonitor).sort((a,b)=>b.endedAt-a.endedAt);
  const pwActive=pwJobs.filter(j=>!j.endedAt&&!j.hiddenFromMonitor);
  const pwDone=pwJobs.filter(j=>j.endedAt&&!j.hiddenFromMonitor);
  const allFinished=[...finished,...pwDone].sort((a,b)=>b.endedAt-a.endedAt).slice(0,8);
  // Server-queue: domains pushed to server but not in any active in-browser job
  const inBrowserDomains=new Set([...jobs.filter(j=>ACTIVE.has(j.state)).map(j=>j.domain),...(pumpCurrent?[pumpCurrent]:[])]);
  const srvItems=serverQueue.filter(d=>!inBrowserDomains.has(d)).sort((a,b)=>srvBusy(b)-srvBusy(a)); // the one the server checks now first
  const srvRunning=srvItems.filter(srvBusy).length, srvWaiting=srvItems.length-srvRunning;
  const hasActive=pumpCurrent||running.length||waiting.length||srvItems.length||pwActive.length;

  // Active items first, then completed
  let html='';
  // One list in order of seconds to wait: what runs now on top, then what starts first
  const act=[],now=Date.now();let seq=0;
  const waitOf=h=>{const m=/data-queue-until="(\d+)"/.exec(h);return m?Math.max(0,(Number(m[1])-now)/1000):Infinity;};
  const put=(h,run)=>{if(h)act.push({h,w:run?-1:waitOf(h),i:seq++});};
  if(pumpCurrent) put(liveHTML(pumpCurrent),true);
  running.forEach(j=>put(jobHTML(j),true));
  pwActive.forEach(j=>put(pwJobHTML(j),j.state!=='queued'));
  waiting.forEach(j=>put(jobHTML(j),false));
  scanQueue.forEach((domain,index)=>put(autoWaitingHTML(domain,index),false));
  srvItems.forEach(d=>put(serverJobHTML(d),srvBusy(d)));
  act.sort((x,y)=>x.w-y.w||x.i-y.i).forEach(x=>{html+=x.h;});
  if(allFinished.length&&hasActive) html+=vtI18n.literal('<div class="vt-q-divider">Completed</div>');
  allFinished.forEach(j=>{ html+=(j.pw?pwJobHTML(j):jobHTML(j)); });
  vtRenderQueueItems(html||'<div class="vt-q-divider" style="padding:18px">'+vtEsc(vtI18n.text('Queued'))+': 0</div>');

  vtQueuePauseTick();

  const left=waiting.length+scanQueue.length;
  const parts=[];
  // AVG / Avast checks that wait for their turn or a request limit count as queued, not as checking
  const pwWaiting=pwActive.filter(j=>j.state==='queued').length;
  const checking=running.length+(pwActive.length-pwWaiting)+(pumpCurrent?1:0)+srvRunning;
  if(checking) parts.push('checking '+checking);
  if(left+pwWaiting+srvWaiting) parts.push((left+pwWaiting+srvWaiting)+' queued'+(srvWaiting?' ('+(left+pwWaiting?srvWaiting+' ':'')+'on server)':''));
  if(allFinished.length) parts.push(allFinished.length+' done');
  vtSet('vt-q-sum',parts.join(' · '));
  // Overall progress as the background of the head: done / (done + checking + waiting); 100% fills the whole width
  vtQProgressPaint();
  document.getElementById('vt-q-cancel').style.display=(waiting.length||srvWaiting)?'':'none';
}

window.vtRefreshDomains=async function(){
  vtToast('Refreshing site list...','info');
  const data=await vtFetch('?action=refresh-domains').catch(()=>({}));
  if(data.domains){
    domains=data.domains; vtSet('vt-cnt-all',domains.length);
    const all=await vtFetch('?action=all').catch(()=>null);
    if(all){
      owners=all.owners||{};
      external=all.external||[]; extSet=new Set(external.map(x=>x.domain)); vtRenderExternal();
      Object.assign(results,all.results||{});
    }
    scanQueue=domains.filter(d=>!results[d]); renderTable(); updateCounts(); pump();
  }
};

// ── Settings ──────────────────────────────────────────────────
window.vtNotifyUi=function(){
  document.getElementById('vt-n-opts').classList.toggle('off',!document.getElementById('vt-n-enabled').checked);
};
window.vtTestNotify=async function(){
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  const msg=document.getElementById('vt-n-msg'); msg.style.display='inline'; msg.className='vt-smsg'; msg.textContent='Sending...';
  const body=new URLSearchParams({email:document.getElementById('vt-n-email').value.trim()});
  const res=await fetch(BASE+'?action=test-notify',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},body}).then(r=>r.json()).catch(()=>({error:vtI18n.literal('Network error')}));
  msg.className='vt-smsg '+(res.ok?'ok':'err');
  msg.textContent=res.ok?vtI18n.literal('Test e-mail sent to ')+res.email:(res.error||vtI18n.literal('Could not send'));
  setTimeout(()=>{msg.style.display='none';},6000);
};
let savedWpOnly=false;
let settingsLoaded=false;
function vtSettingsValid(cfg){return !!cfg&&typeof cfg.has_key==='boolean'&&!cfg.error;}
function vtSettingsLoadState(cfg){
  const valid=vtSettingsValid(cfg);settingsLoaded=valid;
  const error=document.getElementById('vt-settings-load-error');if(error) error.style.display=valid?'none':'block';
  const detail=document.getElementById('vt-settings-load-detail');if(detail) detail.textContent=valid?'':(cfg?.error||vtI18n.literal('The server did not return saved settings.'));
  document.querySelectorAll('button[onclick="vtSaveSettings()"]').forEach(b=>b.disabled=!valid);
  return valid;
}
window.vtRetrySettings=async function(){
  const cfg=await vtFetch('?action=get-settings&verify_key=1').catch(e=>({error:vtRequestError(e)}));
  if(!loadSettingsForm(cfg)) return;
  noKey=!cfg.has_key||!!cfg.api_key_invalid;
  const warning=document.getElementById('vt-api-warning');if(warning)warning.style.display=noKey?'flex':'none';
  vtToast('Saved settings loaded.','success');
};
function vtApiSetupNeeded(cfg,isAdmin){return vtSettingsValid(cfg)&&!cfg.has_key;}
function vtUpdateApiSetup(cfg,isAdmin){const setup=document.getElementById('vt-api-setup');if(setup)setup.style.display=vtApiSetupNeeded(cfg,isAdmin)?'block':'none';const valid=vtSettingsValid(cfg),warning=document.getElementById('vt-api-warning'),text=document.getElementById('vt-api-warning-text');if(warning)warning.style.display=valid&&(!cfg.has_key||cfg.api_key_invalid)?'flex':'none';if(text&&valid)text.textContent=cfg.has_key&&cfg.api_key_invalid?vtI18n.text('API key not accepted')+' · VirusTotal':vtI18n.text('VirusTotal needs a valid API key. Other local scans remain available.');}
let vtBudgetSavedOwnKey=false,vtBudgetAdmin=false;
function vtOwnBudgetUi(){
  const own=vtBudgetSavedOwnKey||!!document.getElementById('vt-s-apikey')?.value?.trim(),allowed=vtBudgetAdmin||own,fields=document.getElementById('vt-vt-budget-fields');if(fields)fields.disabled=!allowed;
  const knob=document.getElementById('vt-sl-split-knob');if(knob){knob.setAttribute('aria-disabled',String(!allowed));knob.tabIndex=allowed?0:-1;}
  const note=document.getElementById('vt-own-budget-note');if(note)note.style.display=allowed?'none':'';return allowed;
}
function loadSettingsForm(cfg){
  vtUpdateApiSetup(cfg,scIsAdmin);
  if(typeof vtProgressUiFromServer==='function')vtProgressUiFromServer(cfg);
  if(!vtSettingsLoadState(cfg)) return false;
  vtBudgetSavedOwnKey=cfg.has_own_key??!!cfg.api_key_readable;vtBudgetAdmin=cfg.role==='admin';vtOwnBudgetUi();
  LABELS.nokey=cfg.has_key&&cfg.api_key_invalid?vtI18n.literal('API key not accepted'):'Needs API key';
  document.getElementById('vt-av-card').style.display=scIsAdmin?'':'none';
  document.getElementById('vt-gsb-card').style.display=scIsAdmin?'':'none';
  const keyInput=document.getElementById('vt-s-apikey');
  const kd=document.getElementById('vt-key-display');
  if(cfg.api_key_readable){
    keyInput.placeholder='Current key: '+(cfg.api_key_readable.substring(0,8))+'...';
    document.getElementById('vt-key-value').textContent=cfg.api_key_readable;
    kd.style.display='block';
  }
  document.getElementById(cfg.wordpress_only?'vt-s-scope-wp':'vt-s-scope-all').checked=true;
  savedWpOnly=!!cfg.wordpress_only;
  if(cfg.role==='admin'){
  }
  // Notifications: only offer the recipients this role may use
  document.getElementById('vt-n-enabled').checked=!!cfg.notify_enabled;
  const evs=cfg.notify_events||['infected','suspicious'];
  document.querySelectorAll('input[name=vt-n-ev]').forEach(c=>c.checked=evs.includes(c.value));
  const em=document.getElementById('vt-n-email');
  em.value=cfg.notify_email||'';
  if(cfg.access){ document.getElementById('vt-set-access').style.display='';
    document.getElementById('vt-acc-res').checked=!!cfg.access.resellers; document.getElementById('vt-acc-cl').checked=!!cfg.access.clients;
    document.getElementById('vt-share-key-row').style.display=''; document.getElementById('vt-share-key').checked=cfg.access.share_key!==false; }
  document.getElementById('vt-own-key-note').style.display=cfg.needs_own_key?'':'none';
  if(cfg.panel){ document.getElementById('vt-pn-box').style.display=cfg.panel.available?'':'none';
    document.querySelectorAll('input[name=vt-pn]').forEach(c=>c.checked=(cfg.panel.kinds||[]).includes(c.value));
    document.querySelectorAll('.vt-pn-style').forEach(sel=>{ const v=(cfg.panel.styles||{})[sel.dataset.k]; if(v) sel.value=v; vtPnStyleUi(sel); }); }
  document.getElementById('vt-rv-name').value=cfg.review_name||'';
  document.getElementById('vt-rv-company').value=cfg.review_company||'';
  document.getElementById('vt-rv-email').value=cfg.review_email||'';
  document.getElementById('vt-rv-email').placeholder=cfg.notify_email||cfg.my_email||'name@example.com';
  reviewFrom={name:cfg.review_name||'',company:cfg.review_company||''};
  if(cfg.review_email||cfg.notify_email) myEmail=cfg.review_email||cfg.notify_email;
  em.placeholder=cfg.my_email||'name@example.com';
  vtNotifyUi();
  if(cfg.daily_limit)       document.getElementById('vt-s-daily').value    =cfg.daily_limit;
  if(cfg.auto_scan_share)   document.getElementById('vt-s-share').value    =Math.round(cfg.auto_scan_share*100);
  vtQsRender();
  vtSched.load(cfg); // scan intervals, preferred time, cache durations and the expected queue
  checkRates=cfg.check_rates||{};
  { const av=+((cfg.avast_products||[])[0]||0); document.querySelectorAll('input[name=vt-av]').forEach(r=>r.checked=(+r.value===av)); } // one of AVG / Avast, or off
  for(const id of [146,147]) vtSet('vt-av-calls-'+id,(cfg.avast_calls||{})[id]??0);
  // Green check when a key is accepted and in use, red cross with the reason when not
  const ks=(id,cls,text,title)=>{const e=document.getElementById(id); if(!e) return; e.className='vt-key-state'+(cls?' '+cls:''); e.textContent=text; e.title=title||'';};
  if(cfg.api_key_invalid) ks('vt-vt-keystate','bad',vtI18n.literal('API key not accepted'),'VirusTotal rejected the stored key (HTTP 401)');
  else if(cfg.has_key) ks('vt-vt-keystate','ok',vtI18n.literal('API key active'),vtI18n.literal('VirusTotal accepted the key'));
  else ks('vt-vt-keystate','off','no API key');
  if(cfg.gsb){
    const g=cfg.gsb, last=g.last||{};
    if(!g.key) ks('vt-gsb-keystate','off','no API key');
    else if(last.ok===false) ks('vt-gsb-keystate','bad',vtI18n.literal('API key problem'),last.error||'');
    else if(!g.enabled) ks('vt-gsb-keystate','off','key stored, switched off');
    else ks('vt-gsb-keystate','ok',vtI18n.literal('API key active'),last.at?'Last answer from Google: '+new Date(last.at*1000).toLocaleString(vtI18n.language):vtI18n.literal('Key tested when it was saved'));
    document.getElementById('vt-gsb-on').checked=!!cfg.gsb.enabled;
    vtSet('vt-gsb-calls',cfg.gsb.calls??0);
    vtSet('vt-gsb-stored',cfg.gsb.key?'stored key '+cfg.gsb.key:vtI18n.literal('no key stored'));
    document.getElementById('vt-gsb-key').value='';
  }
  vtRenderStats(cfg.stats||null);
  const ms=cfg.mail_sender;
  document.getElementById('vt-ms-card').style.display=ms?'':'none';
  if(ms){
    document.getElementById('vt-ms-from').value=ms.from||''; document.getElementById('vt-ms-name').value=ms.name||'';
    vtSet('vt-ms-default',ms.default?' ('+ms.default+')':'');
  }
  const lr=cfg.log_rotation;
  document.getElementById('vt-lr-card').style.display=lr?'':'none';
  if(lr){
    document.getElementById('vt-s-log-mb').value=lr.log_max_mb; document.getElementById('vt-s-log-keep').value=lr.log_keep; document.getElementById('vt-s-log-days').value=lr.log_max_days;
    const mb=b=>(b/1048576).toFixed(b<104858?2:1)+' MB';
    vtSet('vt-lr-info','Now: '+lr.logs+' log'+(lr.logs===1?'':'s')+' ('+mb(lr.logs_bytes)+'), '+lr.old+' old cop'+(lr.old===1?'y':'ies')+' ('+mb(lr.old_bytes)+').');
  }
  document.querySelectorAll('[data-check-rate]').forEach(input=>{input.value=cfg.check_rates?.[input.dataset.checkRate]||2;input.disabled=!scIsAdmin;});
  vtBuildToc();
  return true;
}

// ── Contents at the top of Settings: one column per group, a link per visible section ──
function vtBuildToc(){
  const panel=document.getElementById('vtpanel-settings'), cols=[]; let col=null;
  for(const el of panel.children){
    if(el.dataset.tocGroup){ col={el,label:el.dataset.tocGroup,items:[]}; cols.push(col); continue; }
    if(!el.dataset.toc||!col) continue;
    if(el.style.display!=='none') col.items.push(el);
  }
  cols.forEach(c=>c.el.style.display=c.items.length?'':'none');
  // A way back to this index from every group heading and at the end of every section
  const back='<a class="vt-totop" href="#vt-toc" onclick="vtTocGo(event,\'vt-toc\')" title="Back to the index at the top of Settings">↑ Index</a>';
  for(const c of cols){
    if(!c.el.querySelector('.vt-totop')) c.el.insertAdjacentHTML('beforeend',back);
    for(const it of c.items) if(!it.querySelector(':scope>.vt-totop-row')) it.insertAdjacentHTML('beforeend','<div class="vt-totop-row">'+back+'</div>');
  }
  const visible=cols.filter(c=>c.items.length);
  // Reputation shares the first column; Scheduling sits below Maintenance in the last.
  const first=visible.filter(c=>c.el.id==='vt-grp-rep');
  const last=['vt-grp-maint','vt-grp-cron'].map(id=>visible.find(c=>c.el.id===id)).filter(Boolean);
  const columns=(first.length?[first]:[]).concat(visible.filter(c=>!first.includes(c)&&!last.includes(c)).map(c=>[c]),last.length?[last]:[]);
  // Tabs mode: one tab per group, in page order
  document.getElementById('vt-toc-tabbar').innerHTML=visible.map(c=>'<button type="button" role="tab" data-grp="'+c.el.id+'" onclick="vtTocTab(\''+c.el.id+'\')">'+vtEsc(c.label)+'</button>').join('');
  vtTocApplyTabs();
  document.getElementById('vt-toc-cols').innerHTML=columns.map(groups=>
    '<div class="vt-toc-col">'+groups.map(c=>
      '<div class="vt-toc-section"><a class="vt-toc-grp" href="#'+c.el.id+'" onclick="vtTocGo(event,\''+c.el.id+'\')">'+vtEsc(c.label)+'</a>'
      +c.items.map(it=>'<a href="#'+it.id+'" onclick="vtTocGo(event,\''+it.id+'\')">'+(it.dataset.tocIcon&&globalThis.VtScanScheduleUi?VtScanScheduleUi.icon(it.dataset.tocIcon):'')+it.dataset.toc+'</a>').join('')+'</div>').join('')+'</div>').join('');
}
// ── Search in Settings: section titles, their text and options, plus aliases for words people use ──
// Extra words per section; a section can add its own with data-keywords="…"
const VT_SET_ALIASES={
  'vt-set-vt':'virustotal vt api key sleutel quota credits budget daily limit rate limit requests per minute reputation',
  'vt-set-review':'false positive review request delist vendor report whitelist request herbeoordeling',
  'vt-set-access':'reseller resellers customer customers client klant klanten permissions access toegang menu',
  'vt-set-scope':'sites domains which sites wordpress only subdomains hosted',
  'vt-ext-card':'external custom domains not hosted extern',
  'vt-set-notify':'email e-mail mail notifications alerts meldingen smtp report weekly',
  'vt-set-progress':'background task progress toast plesk tasks taken voortgang',
  'vt-stats-card':'statistics stats statistieken history',
  'vt-lr-card':'log logs retention bewaren access log'
};
const vtSetNorm=v=>String(v||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
let vtSetSearchTimer=0;
window.vtSetSearch=function(q){clearTimeout(vtSetSearchTimer);vtSetSearchTimer=setTimeout(()=>vtSetSearchApply(q),120);};
function vtSetSearchApply(q){
  const panel=document.getElementById('vtpanel-settings');if(!panel)return;
  panel.querySelectorAll('.vt-set-hit').forEach(e=>e.classList.remove('vt-set-hit'));
  const terms=vtSetNorm(q).split(/\s+/).filter(Boolean),count=document.getElementById('vt-set-search-count');
  panel.classList.toggle('vt-set-searching',terms.length>0);
  if(!terms.length){panel.querySelectorAll('.vt-search-off').forEach(e=>e.classList.remove('vt-search-off'));if(count)count.textContent='';return;}
  let group=null,groupHit=false,hits=0;
  const closeGroup=()=>{if(group)group.classList.toggle('vt-search-off',!groupHit);};
  for(const el of panel.children){
    if(el.id==='vt-toc')continue;
    if(el.dataset.tocGroup){closeGroup();group=el;groupHit=false;continue;}
    if(el.style.display==='none'){el.classList.add('vt-search-off');continue;}
    const hay=vtSetNorm((el.dataset.toc||'')+' '+(el.dataset.keywords||'')+' '+(VT_SET_ALIASES[el.id]||'')+' '+el.textContent);
    const hit=terms.every(t=>hay.includes(t));
    el.classList.toggle('vt-search-off',!hit);
    if(hit){groupHit=true;hits++;
      // Mark the smallest blocks inside that mention a search word
      const blocks=[...el.querySelectorAll('.vt-field,.vt-nat-opt,fieldset,.vt-radio,.vt-heur-row,.vt-sig-src-row,label,h3,h4')].filter(b=>terms.some(t=>vtSetNorm(b.textContent).includes(t)));
      blocks.filter(b=>!blocks.some(o=>o!==b&&b.contains(o))).slice(0,40).forEach(b=>b.classList.add('vt-set-hit'));}
  }
  closeGroup();
  if(count)count.textContent=hits?vtI18n.format(hits===1?'{count} section':'{count} sections',{count:hits}):vtI18n.text('No settings found');
}
// ── Settings as tabs (switch at the top of the index; remembered in this browser) ──
let tocTabs=localStorage.getItem('vt_set_view')!=='index', tocTab=localStorage.getItem('vt_set_tab')||'';
function vtTocApplyTabs(){
  const panel=document.getElementById('vtpanel-settings'); if(!panel) return;
  panel.classList.toggle('vt-set-tabs',tocTabs);
  const cb=document.getElementById('vt-toc-tabs'); if(cb) cb.checked=!tocTabs; // the switch shows the Index
  let grp=null; const groups=[];
  for(const el of panel.children){
    if(el.id==='vt-toc') continue;
    if(el.dataset.tocGroup){ grp=el.id; if(el.style.display!=='none') groups.push(grp); }
    el.dataset.tocOf=grp||'';
  }
  if(!groups.includes(tocTab)) tocTab=groups[0]||'';
  for(const el of panel.children) if(el.id!=='vt-toc') el.classList.toggle('vt-tab-off',tocTabs&&!!el.dataset.tocOf&&el.dataset.tocOf!==tocTab);
  document.querySelectorAll('#vt-toc-tabbar button').forEach(b=>{const on=b.dataset.grp===tocTab;b.classList.toggle('active',on);b.setAttribute('aria-selected',on?'true':'false');});
}
window.vtTocSetTabs=function(on){ tocTabs=!!on; localStorage.setItem('vt_set_view',on?'tabs':'index'); vtTocApplyTabs(); };
window.vtTocTab=function(id){
  tocTab=id; localStorage.setItem('vt_set_tab',id); vtTocApplyTabs();
  const nav=document.getElementById('vt-toc'); if(nav&&nav.getBoundingClientRect().top<0) nav.scrollIntoView({block:'start'});
};
window.vtTocGo=function(ev,id){
  if(ev) ev.preventDefault();
  const el=document.getElementById(id); if(!el) return;
  // Tabs mode: open the tab the section is in first
  if(tocTabs&&id!=='vt-toc'){
    const card=el.closest('#vtpanel-settings>*'), g=card?(card.dataset.tocGroup?card.id:card.dataset.tocOf):'';
    if(g&&g!==tocTab){ tocTab=g; localStorage.setItem('vt_set_tab',g); vtTocApplyTabs(); }
  }
  el.scrollIntoView({behavior:'smooth',block:'start'});
  el.classList.remove('vt-toc-hit'); void el.offsetWidth; el.classList.add('vt-toc-hit');
};
// From another tab: open Settings, then go to the section
window.vtGoSetting=function(ev,id){ if(ev) ev.preventDefault(); vtShowTab('settings'); setTimeout(()=>vtTocGo(null,id),60); };

// ── Installation statistics (Settings, administrator): what would be sent, shown from this server only ──
function vtRenderStats(st){
  const card=document.getElementById('vt-stats-card'); card.style.display=st?'':'none'; if(!st) return;
  document.getElementById('vt-stats-share').checked=!!st.enabled;
  const d=ts=>ts?new Date(ts*1000).toLocaleString(vtI18n.language):'—';
  const row=(k,v)=>'<tr><td>'+k+'</td><td>'+v+'</td></tr>';
  let last=st.enabled?(st.last_ok?'last sent '+d(st.last_ok):'not sent yet')
    +(st.last_status==='failed'?' · last try failed ('+vtEsc(st.last_error||'no answer')+'), next try '+d(st.next_try)
     :st.last_status==='inventory'?' · waiting: the site count could not be read':st.next_try?' · next '+d(st.next_try):''):'sharing is off: nothing is sent';
  document.getElementById('vt-stats-info').innerHTML='<table class="vt-fs-tbl vt-stats-tbl"><tbody>'
    +row('Hostname',st.hostname?vtEsc(st.hostname):'<span class="hint">unknown (nothing would be sent)</span>')
    +row(vtI18n.literal('Hosted websites'),st.hosted_sites===null?'<span class="hint">could not be counted (nothing would be sent)</span>':st.hosted_sites)
    +row('Version',vtEsc(st.version||'—'))
    +row(vtI18n.literal('Installation ID'),st.has_id?'<span class="hint">random, stored on this server</span>':'<span class="hint">made when you switch sharing on</span>')
    +row(vtI18n.literal('Status'),vtEsc(last))+'</tbody></table>';
}

// ── E-mail sender (Settings, administrator) ───────────────────
window.vtMsCheck=async function(){
  const el=document.getElementById('vt-ms-result'); el.innerHTML=vtI18n.literal('<span class="vt-spin"></span> Checking the DNS records of the sender domain…');
  const r=await vtFetch('?action=mail-check').catch(()=>({error:vtI18n.literal('Network error')}));
  if(r.error){el.innerHTML='<div class="vt-fa-q err">'+vtEsc(r.error)+'</div>'; return;}
  const ic={ok:'<span style="color:var(--green,#16a34a)">✓</span>',warn:'<span style="color:#d97706">!</span>',bad:'<span style="color:var(--red)">✕</span>'};
  el.innerHTML='<table class="vt-fs-tbl vt-ms-tbl"><thead><tr><th colspan="2">'+vtEsc(r.address)+'</th></tr></thead><tbody>'
    +r.checks.map(c=>'<tr><td><strong>'+ic[c.state]+' '+vtEsc(c.label)+'</strong></td><td>'+c.detail+'</td></tr>').join('')+'</tbody></table>';
};
window.vtMsTest=async function(){
  const to=document.getElementById('vt-ms-testto').value.trim(), el=document.getElementById('vt-ms-result'); if(!to) return;
  const r=await vtPostAct('mail-test',{to});
  el.innerHTML='<div class="vt-fa-q '+(r.ok?'ok':'err')+'">'+(r.ok?vtI18n.literal('Test sent from ')+vtEsc(r.from)+' to '+vtEsc(r.to)+'. In the message source, <em>Authentication-Results</em> shows whether SPF, DKIM and DMARC passed.':vtEsc(r.error||vtI18n.literal('Failed')))+'</div>';
};


// ── File scanners on/off (server-wide, administrator) ─────────
const scIsAdmin=<?= json_encode((bool)$this->isAdmin) ?>;
let checkRates={};


// Feedback on every Save settings button (each section has one): Saving… → ✓ Saved / ✕ Not saved
function vtSaveBtns(state,text){
  document.querySelectorAll('button[onclick="vtSaveSettings()"]').forEach(b=>{
    if(!b.dataset.label) b.dataset.label=b.textContent;
    clearTimeout(b._t); b.classList.remove('vt-saved','vt-savefail');
    if(state==='busy'){b.disabled=true; b.innerHTML='<span class="vt-spin"></span> Saving…'; return;}
    b.disabled=false; b.textContent=text; b.classList.add(state==='ok'?'vt-saved':'vt-savefail');
    b._t=setTimeout(()=>{b.textContent=b.dataset.label; b.classList.remove('vt-saved','vt-savefail');},2500);
  });
}
window.vtSaveSettings=async function(){
  if(!settingsLoaded){vtToast(vtI18n.literal('Load saved settings before saving.'),'error');return;}
  if(document.querySelector('button[onclick="vtSaveSettings()"][disabled]')) return; // already saving
  const key  =document.getElementById('vt-s-apikey').value.trim();
  const daily=parseInt(document.getElementById('vt-s-daily').value)||500;
  const share=(parseInt(document.getElementById('vt-s-share').value)||80)/100;
  const sched=vtSched.payload(); if(!sched) return; // intervals, preferred time and cache durations
  const wpOnly=document.getElementById('vt-s-scope-wp').checked;
  const checked=n=>[...document.querySelectorAll('input[name='+n+']:checked')].map(c=>c.value).join(',');
  const payload={wordpress_only:wpOnly?'true':'false',
    notify_enabled:document.getElementById('vt-n-enabled').checked?'true':'false',
    notify_events:checked('vt-n-ev'),notify_email:document.getElementById('vt-n-email').value.trim(),
    ...(document.getElementById('vt-pn-box').style.display!=='none'?{panel_notify:[...document.querySelectorAll('input[name=vt-pn]:checked')].map(c=>c.value).join(',')||'none',
      panel_style:[...document.querySelectorAll('.vt-pn-style')].map(x=>x.dataset.k+':'+x.value).join(',')}:{}),
    ...(document.getElementById('vt-set-access').style.display!=='none'?{show_resellers:document.getElementById('vt-acc-res').checked?'true':'false',show_clients:document.getElementById('vt-acc-cl').checked?'true':'false',
      share_api_key:document.getElementById('vt-share-key').checked?'true':'false'}:{}),
    review_name:document.getElementById('vt-rv-name').value.trim(),review_company:document.getElementById('vt-rv-company').value.trim(),review_email:document.getElementById('vt-rv-email').value.trim(),daily_limit:daily,auto_scan_share:share,...sched};
  if(scIsAdmin){
    const rates={};
    for(const input of document.querySelectorAll('[data-check-rate]')){
      const n=Number(input.value);
      if(!Number.isInteger(n)||n<1||n>5){input.reportValidity();vtToast(vtI18n.literal('Request limits must be whole numbers from 1 to 5 per minute'),'error');return;}
      rates[input.dataset.checkRate]=n;
    }
    payload.check_rates=JSON.stringify(rates);
    checkRates=rates;
  }
  if(key) payload.api_key=key;
  if(document.getElementById('vt-stats-card').style.display!=='none') payload.stats_share=document.getElementById('vt-stats-share').checked?'true':'false';
  if(document.getElementById('vt-ms-card').style.display!=='none'){
    payload.mail_from=document.getElementById('vt-ms-from').value.trim();
    payload.mail_from_name=document.getElementById('vt-ms-name').value.trim();
  }
  if(document.getElementById('vt-lr-card').style.display!=='none'){
    payload.log_max_mb=parseInt(document.getElementById('vt-s-log-mb').value)||5;
    payload.log_keep=parseInt(document.getElementById('vt-s-log-keep').value)||5;
    payload.log_max_days=parseInt(document.getElementById('vt-s-log-days').value)||90;
  }
  if(document.getElementById('vt-gsb-card').style.display!=='none'){
    payload.gsb_enabled=document.getElementById('vt-gsb-on').checked?'true':'false';
    const gk=document.getElementById('vt-gsb-key').value.trim(); if(gk) payload.gsb_api_key=gk;
  }
  if(document.getElementById('vt-av-card').style.display!=='none') payload.avast_products=document.querySelector('input[name=vt-av]:checked')?.value||'0';

  if(!vtOwnBudgetUi()){delete payload.daily_limit;delete payload.auto_scan_share;}
  const body=new URLSearchParams(payload);
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  vtSaveBtns('busy');
  const res=await fetch(BASE+'?action=save-settings',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},body}).then(r=>r.json()).catch(()=>({error:vtI18n.literal('Network error')}));
  if(res.ok){if(key){vtBudgetSavedOwnKey=true;vtOwnBudgetUi();}vtApplyBudget(res.budget);vtSaveBtns('ok','✓ Saved'); vtToast(vtI18n.literal('Settings saved')+(res.gsb_message?': '+res.gsb_message:''),'ok');}
  else{vtSaveBtns('err','✕ Not saved'); vtToast(res.error??vtI18n.literal('Error saving'),'err');}
  // Two save buttons (top and bottom of Settings): show the message next to both
  const msgs=['vt-smsg','vt-smsg2','vt-cron-msg'].map(id=>document.getElementById(id)).filter(Boolean);
  const msg={set className(v){msgs.forEach(m=>m.className=v);},set textContent(v){msgs.forEach(m=>m.textContent=v);},
             style:{set display(v){msgs.forEach(m=>m.style.display=v);}}};
  msg.style.display='inline';
  if(res.ok){
    msg.className='vt-smsg ok'; msg.textContent='Saved!'+(res.gsb_message?' '+res.gsb_message:'');
    document.getElementById('vt-api-warning').style.display='none';
    document.getElementById('vt-s-apikey').value='';
    if(key){setTimeout(()=>location.reload(),800);} // discard old-key quota/rate-wait UI after a saved key
    const scopeChanged=wpOnly!==savedWpOnly;
    const cfg=await vtFetch('?action=get-settings').catch(e=>({error:vtRequestError(e)}));
    loadSettingsForm(cfg);
    if(scopeChanged) vtRefreshDomains(); // reload the site list for the new scope
  }else{msg.className='vt-smsg err'; msg.textContent=res.error??vtI18n.literal('Error saving');}
  setTimeout(()=>{msg.style.display='none';},4000);
};

// ── External sites ────────────────────────────────────────────
function vtPostAct(action,params,timeoutMs=0){
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  const controller=timeoutMs&&typeof AbortController==='function'?new AbortController():null;
  const timeout=controller?setTimeout(()=>controller.abort(),timeoutMs):null;
  return fetch(BASE+'?action='+action,{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},body:new URLSearchParams(params),...(controller?{signal:controller.signal}:{})})
    .then(r=>r.json()).catch(()=>({error:vtI18n.text(controller?.signal.aborted?'Request timed out; the server may still finish this address.':'Network error'),network_error:true,timed_out:!!controller?.signal.aborted})).finally(()=>{if(timeout!==null)clearTimeout(timeout);});
}

function extNoteHTML(domain){
  if(!extSet.has(domain)) return '';
  const e=vtEsca(domain), x=external.find(x=>x.domain===domain)||{};
  return vtI18n.literal('<div class="vt-why-note"><strong>External site.</strong> Not hosted on this server')+(x.by?' · added by '+vtEsc(x.by):'')
    +(x.added?' on '+new Date(x.added*1000).toLocaleDateString(vtI18n.language):'')+'. Only the online reputation services check it; its files and accounts are not here. '
    +(extAsk===domain?'<strong>Remove it from the list?</strong> <a onclick="vtExtRemove(\''+e+'\')">Yes, remove</a> · <a onclick="vtExtAskRm(null,\''+e+vtI18n.literal('\')">No</a>')
                     :'<a onclick="vtExtAskRm(\''+e+'\',\''+e+'\')">Remove from the list</a>')+'</div>';
}
window.vtExtAskRm=function(d,domain){extAsk=d; if(fsOpen[domain]==='vt') vtFsRefresh(domain); vtRenderExternal();};
function vtRenderExternal(){
  const el=document.getElementById('vt-ext-list'); if(!el) return;
  if(!external.length){el.innerHTML='<div class="hint">No external sites yet.</div>'; return;}
  el.innerHTML=vtI18n.literal('<table class="vt-fs-tbl"><thead><tr><th>Site</th><th>Reputation</th><th>Added</th><th></th></tr></thead><tbody>')
    +external.map(x=>{const e=vtEsca(x.domain), st=results[x.domain]?.status;
      return '<tr><td>'+vtEsc(x.domain)+'</td><td>'+vtEsc(st?(LABELS[st]??st):'not checked yet')+'</td><td>'+(x.added?new Date(x.added*1000).toLocaleDateString(vtI18n.language):'')+(x.by?' · '+vtEsc(x.by):'')+'</td><td class="vt-fa-cell">'
        +(extAsk===x.domain?'<strong>Remove?</strong> <a class="vt-fa-del" onclick="vtExtRemove(\''+e+vtI18n.literal('\')">Yes</a> · <a onclick="vtExtAskRm(null,\'')+e+vtI18n.literal('\')">No</a>')
                           :'<a class="vt-fa-del" onclick="vtExtAskRm(\''+e+'\',\''+e+vtI18n.literal('\')">Remove</a>'))+'</td></tr>';}).join('')+'</tbody></table>';
}
/** The site list again after adding or removing an external site; new sites are looked up */
async function vtReloadSites(){
  const all=await vtFetch('?action=all').catch(()=>null);
  if(!all) return;
  domains=all.domains||domains; vtSet('vt-cnt-all',domains.length);
  owners=all.owners||{}; panelUrl=all.panel||panelUrl; Object.assign(results,all.results||{});
  external=all.external||[]; extSet=new Set(external.map(x=>x.domain));
  renderTable(); updateCounts(); vtRenderExternal();
  if(!noKey){ for(const d of domains) if(!results[d]&&!scanQueue.includes(d)) scanQueue.push(d); pump(); }
}
window.vtExtAdd=async function(){
  const inp=document.getElementById('vt-ext-new'), msg=document.getElementById('vt-ext-msg'), v=inp.value.trim();
  if(!v) return;
  msg.textContent='Adding…';
  const r=await vtPostAct('external',{op:'add',domain:v});
  if(!r.ok){msg.innerHTML='<span style="color:var(--red)">'+vtEsc(r.error||vtI18n.literal('Failed'))+'</span>'; return;}
  inp.value=''; msg.textContent=r.domain+' added. VirusTotal looks it up now.';
  external=r.external||external; extSet=new Set(external.map(x=>x.domain));
  await vtReloadSites();
};
window.vtExtRemove=async function(domain){
  const r=await vtPostAct('external',{op:'remove',domain});
  extAsk=null;
  if(!r.ok){vtToast(r.error||vtI18n.literal('Could not remove the site'),'error'); vtRenderExternal(); return;}
  vtToast(domain+' removed from the list','info');
  scanQueue=scanQueue.filter(d=>d!==domain);
  document.getElementById('vtfs-'+rid(domain))?.remove(); delete fsOpen[domain];
  await vtReloadSites();
};



// ── Log ───────────────────────────────────────────────────────
window.vtLoadLog=async function(){
  const pre=document.getElementById('vt-log-pre');
  const meta=document.getElementById('vt-log-meta');
  pre.textContent=vtI18n.literal('Loading...');
  const data=await vtFetch('?action=get-log').catch(()=>({log:'',size:0}));
  vtLogLines=data.log?data.log.split('\n'):[];
  if(!data.log){pre.textContent='(Log is empty — no cron runs yet)';meta.textContent='';return;}
  vtLogFilter();
  const kb=Math.round(data.size/1024*10)/10;
  meta.textContent='('+kb+' KB — last 200 lines, newest first)';
};
let vtLogLines=[];
window.vtLogFilter=function(){
  const pre=document.getElementById('vt-log-pre'); if(!pre||!vtLogLines.length) return;
  const words=(document.getElementById('vt-log-q')?.value||'').trim().toLowerCase().split(/\s+/).filter(Boolean);
  const lines=words.length?vtLogLines.filter(l=>{const x=l.toLowerCase(); return words.every(w=>x.includes(w));}):vtLogLines;
  const shown=document.getElementById('vt-log-shown');
  if(shown) shown.textContent=words.length?lines.length+' of '+vtLogLines.length+' lines':'';
  const re=words.length?new RegExp('('+words.map(w=>w.replace(/[.*+?^${}()|[\]\\]/g,'\\$&').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;')).join('|')+')','gi'):null;
  if(!lines.length){pre.textContent='(No lines match)';return;}
  pre.innerHTML=lines.map(l=>{
    let esc=l.replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]||c));
    if(re) esc=esc.replace(re,'<mark class="vt-hit">$1</mark>');
    if(/\[!\]|\[ERR\]|INFECTED/.test(l)) return '<span style="color:#dc2626;font-weight:600">'+esc+'</span>';
    if(/\[\?]|suspicious|possible botnet/.test(l)) return '<span style="color:#d97706;font-weight:600">'+esc+'</span>';
    if(/\[ok\]|\[manual\]/.test(l))      return '<span style="color:#16a34a">'+esc+'</span>';
    if(/Done —/.test(l))                 return '<span style="font-weight:600">'+esc+'</span>';
    return esc;
  }).join('\n');
};

window.vtClearLog=async function(){
  if(!confirm(vtI18n.literal('Clear the scan log?'))) return;
  await fetch(BASE+'?action=clear-log&confirm=1').then(r=>r.json()).catch(()=>{});
  vtLogLines=[]; document.getElementById('vt-log-pre').textContent='(Log cleared)';
  document.getElementById('vt-log-meta').textContent='';
  vtToast('Log cleared','ok');
};

// ── Utils ─────────────────────────────────────────────────────
// ── File scanners (ClamAV, maldet, …) ─────────────────────────
// Every site gets a bar with one button per scanner found on the server.
// A click opens a second line under the site: scan progress, then the result
// and the list of infected files. Scans run on demand, one at a time on the server.
function vtAgo(ts){
  if(!ts) return '';
  const s=Date.now()/1000-ts;
  if(s<90) return 'just now';
  if(s<3600) return Math.round(s/60)+' min ago';
  if(s<86400) return Math.round(s/3600)+' h ago';
  return new Date(ts*1000).toLocaleDateString(vtI18n.language);
}
let panelUrl={}; // site → its page in Plesk
const svgI=d=>'<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+d+'</svg>';
const ICO={
  site: svgI('<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>'),        // globe
  panel:svgI('<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M7 13h4M7 16h7"/>'),                          // control panel window
  copy: svgI('<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/>'),                       // two sheets
  ok:   svgI('<path d="M5 12.5l4.5 4.5L19 7"/>'),
  users:svgI('<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'), // people
  shieldx:svgI('<path d="M12 2L3 6v5c0 5 3.6 9.6 9 11 5.4-1.4 9-6 9-11V6L12 2z"/><path d="M9 9l6 6M15 9l-6 6"/>'), // shield with cross
  thumbup:svgI('<path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3H14z"/><path d="M7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/>'), // thumbs up
};
// Copy within the click itself (works without window focus); the Clipboard API only as a fallback
window.vtCopyDomain=function(el){
  const name=el.dataset.copy, done=()=>{el.innerHTML=ICO.ok; el.classList.add('done'); el.title=vtI18n.literal('Copied'); setTimeout(()=>{el.innerHTML=ICO.copy; el.classList.remove('done'); el.title=vtI18n.literal('Copy the domain name');},1500);};
  if(vtCopyNow(name)) done();
  else navigator.clipboard?.writeText(name).then(done,()=>{el.title=vtI18n.literal('Copy failed');});
  return false;
};
function vtCopyNow(text){
  const t=document.createElement('textarea'); t.value=text; t.setAttribute('readonly',''); t.style.position='fixed'; t.style.top='-1000px';
  document.body.appendChild(t); t.select(); let ok=false; try{ok=document.execCommand('copy');}catch(e){} t.remove(); return ok;
}




function vtReviewCount(count){
  count=Math.max(0,Number(count)||0);if(!count)return '';
  return '<span class="vt-review-count"><span class="vt-review-circle">'+count+'</span><span>'+vtEsc(vtI18n.text(count===1?'item to review':'items to review'))+'</span></span>';
}
function vtDomainHTML(domain){const parts=String(domain).split('.');return parts.map((p,i)=>'<span class="vt-dn-part">'+vtEsc(p+(i<parts.length-1?'.':''))+'</span>').join('<wbr>');}












// ── Why flagged, and how to get delisted after cleaning ─────────
// Review / false-positive contacts per vendor, from VirusTotal's list:
// https://docs.virustotal.com/docs/false-positive-contacts
// Where a vendor has its own form for websites, that form is used instead (alphaMountain, Gridinsoft).
const VT_FP_LIST='https://docs.virustotal.com/docs/false-positive-contacts';
const VT_FP={
  abusix:'https://lookup.abusix.com/', adminus:'samples@adminus.net', rising:'fp@rising.com.cn', acronis:'virustotal-falsepositive@acronis.com', ailabs:'aicc@monitorapp.com',
  alibaba:'virustotal@list.alibaba-inc.com', alienvault:'otx-support@alienvault.com', alphamountain:'https://alphamountain.freshdesk.com/support/tickets/new',
  alphasoc:'virustotal@alphasoc.com', antiy:'avlsdk_support@antiy.cn', arcsight:'virustotalsupport@opentext.com',
  avira:'https://www.avira.com/en/analysis/submit-url', antivir:'https://www.avira.com/en/analysis/submit-url',
  avast:'DL-Virus@gendigital.com', avg:'https://www.avg.com/en-ww/report-false-positive', bitdefender:'https://www.bitdefender.com/submit',
  bfore:'https://portal.bfore.ai/knowledge-base/kb-tickets/new', blueliv:'klabs_services@outpost24.com', certego:'fp@certego.net', chainpatrol:'dispute@chainpatrol.io',
  chongluadao:'https://chongluadao.vn/en/report/reportmistake', cins:'http://cinsscore.com/#contact', cleanmx:'abuse@clean-mx.de', cluster25:'threatintel@cluster25.io',
  crdf:'https://threatcenter.crdf.fr/false_positive.html', criminalip:'support@aispera.com', crowdstrike:'VTscanner@crowdstrike.com',
  csis:'abuse-reporting@csis.com', cyble:'cyblevt_patnership@cyble.com', cyradar:'https://cyradar.com/reportfp/',
  desenmascara:'vt-falsepositives@desenmascara.me', dns8:'dns8@layer8.pt', drweb:'vms@drweb.com', elastic:'https://discuss.elastic.co/t/submitting-false-positives/232322',
  emsisoft:'fp@emsisoft.com', estsecurity:'esrc@estsecurity.com', alyac:'esrc@estsecurity.com', emergingthreats:'support@emergingthreats.net', ermes:'support-vt@ermes.company',
  eset:'https://support.eset.com/kb141/?page=content&id=SOLN141', forcepoint:'reviewmysite@forcepoint.com',
  fortinet:'https://www.fortiguard.com/faq/malurl', gdata:'https://submit.gdatasoftware.com/privacy',
  googlesafebrowsing:'https://safebrowsing.google.com/safebrowsing/report_error/?hl=en', greensnow:'https://greensnow.co/contact',
  gridinsoft:'https://portal.gridinsoft.com/false-positive', guardpot:'virustotal@guardpot.com', heimdal:'report-vt@heimdalsecurity.com', ikarus:'fp@ikarus.at',
  ipsum:'https://github.com/stamparm/ipsum', k7:'reportfp@labs.k7computing.com', kaspersky:'newvirus@kaspersky.com',
  lionic:'https://www.lionic.com/supports/report-false-positive/', lumu:'vt@lumu.io', malbeacon:'vtreport@malbeacon.com',
  malwarebytes:'https://forums.malwarebytes.com/forum/122-false-positives/', malwarepatrol:'fp@malwarepatrol.net', malwareurl:'team@malwareurl.com',
  mcafee:'https://www.mcafee.com/support/s/article/000001921', microsoft:'https://www.microsoft.com/en-us/wdsi/filesubmission',
  mimecast:'bep-soc@mimecast.com', netcraft:'https://report.netcraft.com/report/mistake', openphish:'support@openphish.com',
  paloalto:'vt-pan-false-positive@paloaltonetworks.com', panda:'falsepositives@pandasecurity.com',
  phishingdatabase:'https://github.com/phishing-Database/Phishing.Database/?tab=readme-ov-file#requests--support', phishlabs:'info@phishlabs.com',
  phishtank:'https://www.phishtank.com/contact.php', prebytes:'https://www.support.prebytes.com/helpcenter/removals/', quickheal:'viruslab@quickheal.com',
  quttera:'support@quttera.com', safetoopen:'virustotal@safetoopen.com', sansec:'virustotal@sansec.io', scantitan:'fp@scantitan.com',
  scumware:'https://www.scumware.org/removals.php', seclookup:'info@seclookup.com', securolytics:'https://tickets.securolytics.io/portal/en/kb/securolytics-1',
  sentinelone:'report@sentinelone.com', skyhigh:'gatewayantimalwarefpsubmission@skyhighsecurity.com', socradar:'vt@socradar.io',
  sophos:'https://support.sophos.com/support/s/filesubmission', spam404:'https://www.spam404.com/revision-request-domain.html', spamhaus:'https://www.spamhaus.org/dbl/removal/form/',
  stopforumspam:'https://www.stopforumspam.com/removal', sucuri:'soc@sucuri.net', symantec:'https://symsubmit.symantec.com',
  tencent:'TAVfp@tencent.com', trellix:'datasubmission@trellix.com', trendmicro:'https://www.trendmicro.com/en_us/about/legal/detection-reevaluation.html',
  trustwave:'https://support.trustwave.com/virustotal-detection-review/', levelblue:'LevelBlueVirusTotalEscalations@levelblue.com', urlhaus:'vt-fp@abuse.ch',
  urlquery:'contact@urlquery.net', viettel:'cyberthreat@viettel.com.vn', vipre:'https://helpdesk.vipre.com/hc/en-us/requests/new',
  virusdie:'partners@virusdie.com', webroot:'https://support.threatintel.opentext.com/tools/change-request.php', xcitium:'support@xcitium.com',
  comodo:'support@xcitium.com', yandexsafebrowsing:'sbapi@support.yandex.ru', yandex:'yandex-antivir@support.yandex.ru', zerofox:'ask@zerofox.com',
  zillya:'support@zillya.com', zonealarm:'zonealarm_VT_reports@checkpoint.com', zoner:'false@zonerantivirus.com'
};
// Short tips per vendor, from their own help pages and what site owners report
const VT_FP_TIP={
  gdata:'G Data\'s submission site first asks you to agree to its privacy terms and to pass an "I am human" check (do that yourself; it is not remembered for long). The form after it is made for file samples and takes no values from Stingy Scanner: choose "File has been incorrectly classified as malicious", put the site address under "Where did you get this file?", paste the copied text into Comment and add your e-mail. If it insists on a file, use G Data\'s contact form instead.',
  alphamountain:'Ticket form on alphaMountain\'s Freshdesk; log in or sign up first (your e-mail address is then filled in). The form cannot be filled from here: the text for the description is copied when you click. Subject: False positive: the domain name; Website: the site address. Takes up to 24 h to apply after approval.',
  gridinsoft:'Website form. It works without an account only for an e-mail address that has not been used there before; otherwise create a free Gridinsoft account first. Give the full address and proof the site was cleaned; no passwords or tokens in the URL.',
  sophos:'Choose "Web Address (URL)". No Sophos account needed; usually 24–72 h.',
  bitdefender:'Choose "False positive" and "URL". Mention you own the site and add the VirusTotal link.',
  fortinet:'Opens the Malicious URL Appeal form with the URL, your name, e-mail and company filled in (Settings → Review requests). The comment box cannot be filled from here: the text for it is copied when you click, so paste it there.',
  chongluadao:'Complaint form for mislabelled sites.',
  trustwave:'Form for VirusTotal detections.',
  bfore:'Ticket form.',
  googlesafebrowsing:'Site owners can also ask for a review in Google Search Console.',
  socradar:'No form; e-mail with the VirusTotal link. Site owners report this works.',
  crdf:'False positive form at threatcenter.crdf.fr — paste each URL on a separate line; multiple URLs in one submission are accepted.',
  cyradar:'Form at cyradar.com/reportfp — no separate domain field, put the domain in the Message box.',
  malwareurl:'No form; e-mail with the VirusTotal link.',
  spamhaus:'Check the domain first; removal needs the cause fixed.',
  avg:'Stingy Scanner opens AVG\'s form already filled in: Website, the site address, your e-mail address, the detection name, the alert ID and a description. You only tick the reCAPTCHA and click Send. The alert ID is on AVG Web Shield\'s block page: open the site in a browser with AVG and Web Shield on (it is blocked, which is safe), copy the ID and enter it in the Alert ID box here first.',
  avast:'Avast and AVG share the form (both are Gen Digital). If it asks for an alert ID: open the site with Avast Web Shield on, copy the ID from the block page, and mention the detection name shown here.'
};
// How to ask each vendor for a review. From vendors.json (the copy in the data folder, else the one in the package),
// sent with the page data; until then, or without that file, the built-in list above (addresses and advice only).
function vtBuiltinVendors(){
  const o={};
  for(const k in VT_FP){ const c=VT_FP[k]; o[k]={form:c,method:(c.includes('@')&&!/^https?:/i.test(c))?'email':'form',copy:'url'}; if(VT_FP_TIP[k]) o[k].advice=VT_FP_TIP[k]; }
  return o;
}
let VENDORS=vtBuiltinVendors(), vendorSrc='built-in';
function vtFpKey(vendor){
  const n=String(vendor).toLowerCase().replace(/[^a-z0-9]/g,'');
  let best='';
  for(const k in VENDORS){
    for(const m of [k,...(VENDORS[k].match||[])]) if(n.startsWith(m)&&m.length>best.length){ best=k; }
  }
  return best;
}
function vtFpContact(vendor){const k=vtFpKey(vendor);return k?VENDORS[k].form:'';}
function vtVendorOf(vendor){const k=vtFpKey(vendor);return k?Object.assign({key:k},VENDORS[k]):null;}
function vtRevDone(domain,vendor){
  const r=reviews[domain]?.[vendor]; if(!r) return vtI18n.literal('');
  const d=new Date(r.ts*1000), p=n=>String(n).padStart(2,vtI18n.literal('0'));
  const reqDate=p(d.getDate())+vtI18n.literal('-')+p(d.getMonth()+1)+vtI18n.literal('-')+d.getFullYear()+vtI18n.literal(' (')+p(d.getHours())+vtI18n.literal(':')+p(d.getMinutes())+vtI18n.literal(')');
  if(r.confirmed_at){
    const c=new Date(r.confirmed_at*1000);
    return vtI18n.literal('<div class="vt-rev-confirmed">')
      +vtI18n.literal('<span class="vt-rev-conf-pill">&#10003; Delisting confirmed ')+p(c.getDate())+vtI18n.literal('-')+p(c.getMonth()+1)+vtI18n.literal('-')+c.getFullYear()
      +vtI18n.literal(' · <a onclick="vtReviewConfirm(\'')+vtEsca(domain)+vtI18n.literal('\',\'')+vtEsca(vendor)+vtI18n.literal('\',1)" title="Undo: the delisting was not actually confirmed">undo</a></span>')
      +(r.by?vtI18n.literal('<div class="vt-rev-actions">requested by ')+vtEsc(r.by)+vtI18n.literal('</div>'):vtI18n.literal(''))
      +vtI18n.literal('</div>');
  }
  return vtI18n.literal('<div class="vt-rev-done">')
    +vtI18n.literal('<span class="vt-rev-pill">&#10003; Requested ')+reqDate+(r.by?vtI18n.literal(' by ')+vtEsc(r.by):vtI18n.literal(''))+vtI18n.literal('</span>')
    +vtI18n.literal('<div class="vt-rev-actions">')
    +vtI18n.literal('<a onclick="vtReviewConfirm(\'')+vtEsca(domain)+vtI18n.literal('\',\'')+vtEsca(vendor)+vtI18n.literal('\')" title="The vendor confirmed the delisting: record this">&#10003; delisting confirmed</a>')
    +vtI18n.literal(' · <a onclick="vtReviewDeny(this,\'')+vtEsca(domain)+vtI18n.literal('\',\'')+vtEsca(vendor)+vtI18n.literal('\')" title="The vendor turned the request down">denied</a>')
    +vtI18n.literal(' · <a onclick="vtReviewMark(\'')+vtEsca(domain)+vtI18n.literal('\',\'')+vtEsca(vendor)+vtI18n.literal('\',1)" title="Clicked by mistake: forget this request">undo</a>')
    +vtI18n.literal('</div></div>');
}
window.vtReviewConfirm=async function(domain,vendor,undo){
  try{
    const r=await vtPostAct('review-confirm',{domain,vendor,remove:undo?'1':''});
    if(r&&r.ok){reviews[domain]=r.reviews; vtFsRefresh(domain); vtLoadSiteHist(domain); if(currentTool==='vendors') vtVendorsRender();}
    else vtToast(r?.error||vtI18n.literal('Could not save'),'error');
  }catch(e){vtToast(vtI18n.literal('Could not save'),'error');}
};
window.vtReviewDeny=function(a,domain,vendor){
  const box=a.closest('.vt-rev-done');
  box.outerHTML='<div class="vt-rev-deny"><input type="text" maxlength="300" placeholder="'+vtEsc(vtI18n.text('Reason (optional), e.g. added less than a day ago'))+'">'
    +'<button class="vt-btn sm" onclick="vtReviewMark(\''+vtEsca(domain)+'\',\''+vtEsca(vendor)+vtI18n.literal('\',1,\'\',\'\',this.previousElementSibling.value)">Save</button>')
    +'<a onclick="vtFsRefresh(\''+vtEsca(domain)+'\')">'+vtEsc(vtI18n.text('cancel'))+'</a></div>';
  const inp=document.querySelector('.vt-rev-deny input'); if(inp){inp.focus(); inp.onkeydown=ev=>{if(ev.key==='Enter')inp.nextElementSibling.click(); if(ev.key==='Escape')vtFsRefresh(domain);};}
};
window.vtCopyReviewUrl=function(url){
  const fallback=()=>{
    const input=document.createElement('textarea');
    input.value=url;
    input.setAttribute('readonly','');
    input.style.cssText='position:fixed;top:0;left:-9999px';
    const previous=document.activeElement;
    document.body.appendChild(input);
    input.select();
    let copied=false;
    try{copied=document.execCommand('copy');}catch(e){}
    input.remove();
    if(previous&&previous.focus) previous.focus({preventScroll:true});
    return copied;
  };
  const done=()=>vtToast(vtI18n.format('Site address copied: {url}',{url}),'ok');
  const failed=()=>vtToast(vtI18n.format('Could not copy automatically. Site address: {url}',{url}),'info');
  // First the old way, still inside the click: the clipboard API is often refused inside the Plesk frame,
  // and once it has refused, the click no longer counts and the old way fails too
  if(fallback()) return done();
  if(navigator.clipboard&&navigator.clipboard.writeText) navigator.clipboard.writeText(url).then(done,failed);
  else failed();
};
// Copy text without a message; true when it worked
function vtCopyText(text){
  const t=document.createElement('textarea'); t.value=text; t.setAttribute('readonly',''); t.style.cssText='position:fixed;top:0;left:-9999px';
  const prev=document.activeElement; document.body.appendChild(t); t.select();
  let ok=false; try{ok=document.execCommand('copy');}catch(e){} t.remove(); if(prev&&prev.focus) prev.focus({preventScroll:true});
  if(!ok&&navigator.clipboard?.writeText){ navigator.clipboard.writeText(text).catch(()=>{}); }
  return ok;
}
window.vtReviewMark=async function(domain,vendor,remove,via,to,deniedReason){
  const denied=typeof deniedReason==='string';
  if(!remove&&!denied) vtCopyReviewUrl('https://'+domain+'/');
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  if(!remove){ // show it at once; the server copy follows
    (reviews[domain]=reviews[domain]||{})[vendor]={ts:Math.floor(Date.now()/1000),by:''};
    setTimeout(()=>vtFsRefresh(domain),60); // after the browser has followed the link
  }
  try{
    const r=await fetch(BASE+'?action=review-mark',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},
      body:new URLSearchParams({domain,vendor,remove:remove?'1':'',via:via||'',to:to||'',denied:denied?'1':'',reason:denied?deniedReason:''})}).then(x=>x.json());
    if(r&&r.ok){reviews[domain]=r.reviews; if(Array.isArray(r.reviews)) reviews[domain]={};}
    else vtToast(vtI18n.text('Could not save the review request'),'error');
  }catch(e){vtToast(vtI18n.text('Could not save the review request'),'error');}
  vtFsRefresh(domain); vtLoadSiteHist(domain); if(currentTool==='vendors') vtVendorsRender();
};
// ── Ready-made texts for review requests ─────────────────────
// A vendor's form always has a free text box. 📋 text copies a polite, factual request to paste there; every click gives
// another wording. It says the site was checked and cleaned: only send it when that is true.
const RT_PICK=a=>a[Math.floor(Math.random()*a.length)];
const rvCompany=()=>reviewFrom.company||(String(myEmail).split('@')[1]||''); // Company in Settings, else the domain of your e-mail address
function vtVerdictOf(domain,vendor){
  const k=vtFpKey(vendor);
  if(k==='avg'||k==='avast'){
    const pid=k==='avg'?147:146, f=(avast.results?.[domain]?.[pid]?.findings||[])[0];
    if(f) return String(f.classification||'').replace(/^URL:/,'').toLowerCase()+(f.detection?' ('+f.detection+')':'');
  }
  const hit=(results[domain]?.flagged_by||[]).find(x=>String(x).toLowerCase().startsWith(String(vendor).toLowerCase()+':'));
  return hit?String(hit).slice(String(hit).indexOf(': ')+2):'malicious';
}
function vtReviewText(domain,vendor){
  const url='https://'+domain+'/', v=vendor, cls=vtVerdictOf(domain,vendor);
  const art=/^[aeiou]/i.test(cls)?'an':'a';
  const hello=RT_PICK(['Hello '+v+' team,','Dear '+v+' team,','Hello,','Dear Sir or Madam,']);
  const intro=RT_PICK([
    v+' currently lists '+url+' as '+cls+'. I manage this website'+(rvCompany()?' at '+rvCompany():'')+'.',
    'I am '+(rvCompany()?'with '+rvCompany()+', ':'')+'responsible for the website '+url+', which '+v+' classifies as '+cls+'.',
    'Our website '+url+' is flagged by '+v+' as '+art+' '+cls+' site.',
    'The website '+url+', which I look after'+(rvCompany()?' for '+rvCompany():'')+', is marked as '+cls+' by '+v+'.']);
  const steps=[
    'we checked the website files with a malware scanner and removed what was found',
    'the software of the site (CMS, plugins and theme) has been updated',
    'the passwords of all administrator accounts were changed and unknown admin accounts removed',
    'the server keeps checking the site for malware and for its reputation every day'];
  const pick=steps.sort(()=>Math.random()-.5).slice(0,RT_PICK([2,3]));
  const list=pick.slice(0,-1).join(', ')+' and '+pick[pick.length-1];
  const done=RT_PICK([
    'The site has been cleaned: '+list+'.',
    'We have cleaned and secured the site. In short: '+pick.join('; ')+'.',
    'Since the warning, '+list+'.']);
  const proof=RT_PICK(['VirusTotal report: https://www.virustotal.com/gui/domain/'+domain+'/detection',
    'You can see the current results on VirusTotal: https://www.virustotal.com/gui/domain/'+domain+'/detection']);
  const ask=RT_PICK([
    'Could you please review the site and remove the detection?',
    'We kindly ask you to re-evaluate the site and update its classification.',
    'Please review the domain and remove it from your list if you agree that it is safe.',
    'Would you be so kind as to check it again and lift the block?']);
  const bye=RT_PICK(['Thank you for your help.','Thanks in advance.','Many thanks for looking into this.']);
  const sign=[reviewFrom.name,rvCompany(),myEmail].filter(Boolean).join('\n');
  return hello+'\n\n'+intro+' '+done+'\n\n'+proof+'\n\n'+ask+' '+bye+(sign?'\n\nKind regards,\n'+sign:'');
}
window.vtCopyReviewText=function(domain,vendor){
  const ok=vtCopyText(vtReviewText(domain,vendor));
  vtToast(ok?vtI18n.format('Text for the {vendor} form copied: paste it into the description box.',{vendor}):vtI18n.text('Click 📋 text to see the text and copy it.'),ok?'ok':'info');
};
window.vtReviewTextPanel=function(domain,vendor){
  document.getElementById('vt-rt-panel')?.remove();
  const d=document.createElement('div'); d.id='vt-rt-panel'; d.className='vt-rt-panel'; d.setAttribute('role','dialog'); d.setAttribute('aria-label',vtI18n.text('Text for the review request'));
  d.innerHTML='<div class="vt-rt-box"><div class="vt-rt-head"><strong>'+vtEsc(vtI18n.format('Text for {vendor}',{vendor}))+'</strong> <span class="hint">'+vtEsc(domain)+vtI18n.literal('</span><span style="flex:1"></span><a class="vt-rt-x" title="Close" aria-label="Close">✕</a></div>')
    +'<div class="hint" style="margin:4px 0 8px">'+vtEsc(vtI18n.text("Paste this into the form's description or comment box. Check it first: it says the site was checked and cleaned. You can edit it here."))+'</div>'
    +'<textarea class="vt-rt-txt" rows="12"></textarea>'
    +vtI18n.literal('<div class="vt-rt-acts"><button type="button" class="vt-btn primary vt-rt-copy">Copy text</button> <button type="button" class="vt-btn ghost vt-rt-new">Another wording</button> <span class="vt-rt-msg hint"></span><span style="flex:1"></span><button type="button" class="vt-btn ghost vt-rt-close">Close</button></div></div>');
  (document.getElementById('vt-wrap')||document.body).appendChild(d); // inside #vt-wrap: its colours and button styles apply
  const ta=d.querySelector('textarea'), msg=d.querySelector('.vt-rt-msg');
  ta.value=vtReviewText(domain,vendor);
  const close=()=>d.remove();
  d.querySelector('.vt-rt-x').onclick=close;
  d.querySelector('.vt-rt-close').onclick=close;
  d.onclick=e=>{if(e.target===d) close();};
  d.querySelector('.vt-rt-new').onclick=()=>{ta.value=vtReviewText(domain,vendor); msg.textContent='';};
  d.querySelector('.vt-rt-copy').onclick=()=>{
    ta.focus(); ta.select();
    let ok=false; try{ok=document.execCommand('copy');}catch(e){}
    if(!ok&&navigator.clipboard?.writeText) navigator.clipboard.writeText(ta.value).then(()=>{msg.textContent=vtI18n.text('✓ Copied');},()=>{msg.textContent=vtI18n.text('Select the text and press Ctrl+C');});
    else msg.textContent=vtI18n.text(ok?'✓ Copied':'Select the text and press Ctrl+C');
  };
  document.addEventListener('keydown',function esc(e){if(e.key==='Escape'){close();document.removeEventListener('keydown',esc);}});
  ta.focus();
};
function vtTextBtn(domain,vendor){
  return ' <a class="vt-rt-btn" onclick="event.stopPropagation();vtReviewTextPanel(\''+vtEsca(domain)+'\',\''+vtEsca(vendor)+'\')" title="'+vtEsc(vtI18n.text("Show a ready-made text for the form's description box, to copy or edit"))+'">'+vtEsc(vtI18n.text('📋 text'))+'</a>';
}
// Fortinet's appeal form fills URL, name, e-mail and company from the address (not the comment: that one comes from 📋)
// The vendor's form address; for a form that takes its fields from the address ("fill" in vendors.json) with those filled in
function vtDetectionOf(domain,key){
  const pid=key==='avg'?147:key==='avast'?146:0, f=pid?(avast.results?.[domain]?.[pid]?.findings||[])[0]:null;
  return f?String(f.detection||'').slice(0,30):'';
}
function vtVendorUrl(v,domain,vendor){
  if(!v.fill) return v.form;
  const vars={site:'https://'+domain+'/',domain,my_email:myEmail||'',my_name:reviewFrom.name||'',my_company:rvCompany(),
    detection:vtDetectionOf(domain,v.key),classification:vtVerdictOf(domain,vendor),alert_id:alertIds[domain]?.[v.key]||''};
  const q=new URLSearchParams();
  for(const [field,tpl] of Object.entries(v.fill)){
    const val=String(tpl).replace(/\{(\w+)\}/g,(m,x)=>x==='text'?vtReviewText(domain,vendor):(vars[x]??''));
    if(val.trim()) q.set(field,val);
  }
  const qs=q.toString();
  return qs?v.form+(v.form.includes('?')?'&':'?')+qs:v.form;
}
// AVG (the direct AVG check in a site's details) uses the same entry
function vtAvgFormUrl(domain){
  const v=vtVendorOf('AVG');
  return v?vtVendorUrl(v,domain,'AVG'):'https://www.avg.com/en-ww/report-false-positive';
}
function vtAlertIdHTML(domain){
  const v=alertIds[domain]?.avg||'';
  return '<span class="vt-alert-id"><label>'+vtEsc(vtI18n.text('Alert ID'))+' <input type="text" maxlength="20" value="'+vtEsc(v)+'" placeholder="'+vtEsc(vtI18n.text('from the block page'))+'" '
    +'onchange="vtSetAlertId(\''+vtEsca(domain)+'\',this)" onclick="event.stopPropagation()"></label>'+(v?' <span class="vt-alert-ok">'+vtEsc(vtI18n.text('✓ saved'))+'</span>':'')+'</span>';
}
// The style dropdown takes the colour of the style it shows
window.vtPnStyleUi=function(sel){
  sel.dataset.v=sel.value;
  const test=sel.nextElementSibling?.matches('.vt-pn-test')?sel.nextElementSibling:null;
  if(test){test.disabled=sel.value==='None';test.title=sel.value==='None'?vtI18n.text('This notification is disabled'):vtI18n.text('Send a test of this kind in the chosen style');}
};
window.vtPanelTest=async function(btn,kind){
  const category=document.querySelector('.vt-pn-style[data-k="'+kind+'"]')?.value||'';
  if(category==='None'){vtToast(vtI18n.text('This notification is disabled'),'err');return;}
  btn.disabled=true;
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  const r=await fetch(BASE+'?action=panel-notify-test',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},body:new URLSearchParams({kind:kind||'test',category})}).then(x=>x.json()).catch(()=>({error:vtI18n.literal('Network error')}));
  btn.disabled=false;
  vtToast(r.ok?vtI18n.literal('Test sent as ')+(r.category||category)+': look at the bell at the top of Plesk (reload the page if it does not show yet)':(r.error||'Not sent'),r.ok?'ok':'err');
};
window.vtSetAlertId=async function(domain,inp){
  const v=inp.value.trim();
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  const r=await fetch(BASE+'?action=alert-id',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},body:new URLSearchParams({domain,vendor:'avg',alert_id:v})})
    .then(x=>x.json()).catch(()=>({error:vtI18n.literal('Network error')}));
  if(!r.ok){ vtToast(r.error||vtI18n.text('Could not save the alert ID'),'err'); return; }
  alertIds[domain]=r.alert_ids||{}; if(!Object.keys(alertIds[domain]).length) delete alertIds[domain];
  vtToast(vtI18n.text(v?'Alert ID saved: the AVG form opens with it filled in':'Alert ID removed'),'ok');
  if(fsOpen[domain]==='vt') vtFsRefresh(domain);
  if(currentTool==='vendors') vtVendorsRender();
};
function vtFpLink(vendor,domain,showTip=true){
  const v=vtVendorOf(vendor), tip=showTip&&v?.advice?'<div class="vt-why-tip">'+vtEsc(v.advice)+'</div>':'';
  const done=vtRevDone(domain,vendor);
  if(!v||!v.form) return '<a data-site-url="'+vtEsc('https://'+domain+'/')+'" onclick="vtCopyReviewUrl(this.dataset.siteUrl)" href="'+VT_FP_LIST+'" target="_blank" rel="noopener">'+vtEsc(vtI18n.text('find the contact'))+'</a>';
  const mark=(via,to)=>'vtReviewMark(\''+vtEsca(domain)+'\',\''+vtEsca(vendor)+'\',0,\''+via+'\',\''+vtEsca(to)+'\')';
  if(v.method==='email') return '<a onclick="'+mark('email',v.form)+'" href="mailto:'+vtEsc(v.form)+'?subject='+encodeURIComponent('Review request: '+domain+' has been cleaned')
    +'&body='+encodeURIComponent(vtReviewText(domain,vendor))+'">'+vtEsc(v.form)+'</a>'+done+vtTextBtn(domain,vendor)+tip;
  // A form: opened (filled in when it allows that); the site address or the ready-made text goes on the clipboard
  const copyText=v.copy==='text'?';setTimeout(()=>vtCopyReviewText(\''+vtEsca(domain)+'\',\''+vtEsca(vendor)+'\'),80)':'';
  const title=vtI18n.text(v.method==='prefill'?(v.copy==='text'?'Opens the form with your details filled in; the text for the description is copied':'Opens the form with your details filled in')
    :v.copy==='text'?"Opens the vendor's form; the text for the description is copied":"Opens the vendor's form; the site address is copied");
  return '<a onclick="'+mark('form',v.form)+copyText+'" href="'+vtEsc(vtVendorUrl(v,domain,vendor))+'" target="_blank" rel="noopener" title="'+vtEsc(title)+vtI18n.literal('">request a review ↗</a>')
    +done+vtTextBtn(domain,vendor)+(v.alert_id?' '+vtAlertIdHTML(domain):'')+tip;
}

const reputationOpen={};
window.vtReputationToggle=function(el,domain){if(el.isConnected!==false)reputationOpen[domain]=el.open;};
function vtWhyRowHTML(domain,st){
  const d=results[domain]||{}, e=vtEsca(domain);
  const list=(d.flagged_by||[]).map(s=>{const i=String(s).indexOf(': ');return i>0?[s.slice(0,i),s.slice(i+2)]:[s,''];});
  const close='<a onclick="vtFsClose(\''+e+vtI18n.literal('\')">Close</a>');
  // Build vendor-since map from site history (detected + flag entries, oldest first)
  const hist=siteHist[domain]||[];
  const vendorSince={};
  let detectedEnt=null;
  for(const ent of hist){
    if(ent.type==='detected'){if(!detectedEnt)detectedEnt=ent; for(const v of(ent.vendors||[]))if(!vendorSince[v])vendorSince[v]=ent.ts;}
    else if(ent.type==='flag'&&ent.vendor&&!vendorSince[ent.vendor])vendorSince[ent.vendor]=ent.ts;
  }
  const detTs=detectedEnt?.ts||(infectedSince[domain]||infectedSince['www.'+domain]||0);
  const fmtDate=(ts)=>{const pad=n=>String(n).padStart(2,'0'),dt=new Date(ts*1000);return pad(dt.getDate())+'-'+pad(dt.getMonth()+1)+'-'+dt.getFullYear();};
  const fmtAgo=(ts)=>{const d=Math.floor((Date.now()/1000-ts)/86400);return d===0?vtI18n.text('today'):d===1?vtI18n.text('yesterday'):vtI18n.format('{days} days ago',{days:d});};
  const fmtDet=(ts)=>fmtDate(ts)+' ('+fmtAgo(ts)+')';
  const vtFirstSeen=d.vt_first_seen||0;
  const calWidget=(ts,lbl,foot,extra,note)=>{const dt=new Date(ts*1000);return '<div class="vt-cal-wrap'+extra+'">'+'<div class="vt-cal-head">'+lbl+'</div>'+'<div class="vt-cal-body">'+'<div class="vt-cal-lbl">'+foot+'</div>'+'<div class="vt-cal-day">'+dt.getDate()+'</div>'+'<div class="vt-cal-mon">'+vtEsc(dt.toLocaleDateString(vtI18n.language,{month:'short',year:'numeric'}))+'</div>'+'</div>'+'<div class="vt-cal-foot">'+fmtAgo(ts)+'</div>'+(note?'<div class="vt-cal-note">'+note+'</div>':'')+'</div>';};
  let detCol='';
  if(detTs||vtFirstSeen){
    const redCal=detTs?calWidget(detTs,vtI18n.literal('Detection history'),vtI18n.literal('First flagged')+(detectedEnt?.partial?' *':''),'',detectedEnt?.partial?vtI18n.text('* From scan logs; actual date may be earlier'):''):'';
    const blueCal=vtFirstSeen?calWidget(vtFirstSeen,'VirusTotal',vtI18n.text('Known to VT since'),' vt-cal-blue',''):'';
    detCol='<div class="vt-cal-outer">'+redCal+blueCal+'</div>';
  }
  let h='<details class="vt-collapsible vt-reputation-sites"'+(reputationOpen[domain]?' open':'')+' ontoggle="vtReputationToggle(this,\''+e+'\')"><summary>'+vtEsc(vtI18n.text('Reputation Sites'))+'</summary><div class="vt-fs-head"><strong>VirusTotal</strong>'
    +(list.length?'<span class="bad">'+vtEsc(vtI18n.format(list.length===1?'flagged by {count} vendor':'flagged by {count} vendors',{count:list.length}))+'</span>':'<span>'+vtEsc(LABELS[st]||st)+'</span>')
    +(d.last_scan_ts?'<span>'+vtEsc(vtI18n.format('last checked {date}',{date:fmtDT(d.last_scan_ts)}))+'</span>':'')
    +(list.length?'<span>'+vtEsc(vtI18n.format('review requested at {requested} of {total}',{requested:list.filter(([v])=>reviews[domain]?.[v]).length,total:list.length}))+'</span>':'')
    +'<span class="sp"></span><a href="https://www.virustotal.com/gui/domain/'+vtEsc(domain)+vtI18n.literal('/detection" target="_blank" rel="noopener">Full report ↗</a> · ')+close+'</div>';
  h+=extNoteHTML(domain);
  // Only for a red or orange site: for a clean one the explanation is not needed
  if(['infected','suspicious'].includes(st)||list.length) h+='<div class="vt-why-notes-wrap">'
    +'<div class="vt-why-notes-left">'
    +'<div class="vt-why-note">'+vtI18n.text("<strong>Already cleaned the site, and it is still red or orange?</strong> That is normal for a while. This status comes from VirusTotal, not from the files on the server. Each vendor below keeps its own blocklist and updates it on its own schedule: some within hours, others only after days or weeks, and some only when you ask.")+'</div>'
    +'<div class="vt-why-note">'+vtI18n.text("<strong>Turned red, or worse, while nothing changed on the site?</strong> The overall verdict is VirusTotal’s, not Stingy Scanner’s: one vendor that calls the site <em>malicious</em> makes it <strong>infected</strong> (red); vendors that only call it <em>suspicious</em> make it orange. VirusTotal regularly <strong>adds new vendors</strong>, and a newly added vendor that already had the site on its blocklist can turn it from suspicious to infected overnight, without a new infection. Compare the vendors below with the site’s history: a vendor that appears there for the first time may simply be new on VirusTotal. Check the site anyway (file scan, admin accounts), and ask that vendor for a review if the site is clean.")+'</div>'
    +'</div>'
    +detCol
    +'</div>';
  if(list.length||avast.products?.length||gsb.enabled){
    // First the vendors of VirusTotal, below them the extra services switched on in Settings
    const extra=vtGsbRow(domain)+vtAvastRow(domain), tot=d.total?' of '+d.total:'';
    const anyFlagged=list.length>0
      ||(avast.products||[]).some(pr=>avast.results?.[domain]?.[pr.id]?.findings?.length)
      ||(gsb.enabled&&gsb.results?.[domain]?.threats?.length);
    if(anyFlagged){
      h+='<details class="vt-collapsible"'+(stepsOpen[domain]?' open':'')+' ontoggle="vtStepsToggle(this,\''+e+'\')">'
        +vtI18n.literal('<summary>How to clean up and remove VT Flag</summary>')
        +'<ol class="vt-why-steps">'
        +'<li>'+vtI18n.text("<strong>Clean the site first.</strong> Update WordPress, plugins and themes, remove plugins you don't use, change all passwords (admin, FTP/SFTP, database, hosting) and remove admin users you don't know. Otherwise the site is infected again soon and the vendors list it again.")+'</li>'
        +'<li>'+vtI18n.text("<strong>Click Rescan.</strong> VirusTotal then checks the site address again with all vendors (this uses one manual call). The score shown here comes from the VirusTotal report for the whole domain, which follows when the vendors update their own lists, so it does not always drop right away.")+'</li>'
        +'<li>'+vtI18n.text("<strong>Ask the vendors that still flag it for a review.</strong> Opening a review link copies the site URL to your clipboard. Paste it into the form and mention that it has been cleaned and what you did. Most answer within a few days.")+'</li>'
        +'<li>'+vtI18n.text("<strong>Google:</strong> if Chrome shows a red warning, the site owner can ask Google for a review in <a href=\"https://search.google.com/search-console/security-issues\" target=\"_blank\" rel=\"noopener\">Search Console → Security issues</a>. Google usually handles this within a few days.")+'</li>'
        +'<li>'+vtI18n.text("<strong>Click Rescan again after a few days</strong> to see which vendors have removed the site from their list. Results of infected sites are refreshed every day by the background scan anyway. When a vendor says it has removed the site but VirusTotal still shows it: VirusTotal keeps separate reports for <code>www.</code> and <code>http://</code> versions of the address; open them on virustotal.com and click <em>Reanalyze</em> on each.")+'</li>'
        +'</ol><div class="vt-fs-note">'+vtI18n.format("Contacts from <a href=\"{contacts}\" target=\"_blank\" rel=\"noopener\">VirusTotal's list of vendor contacts</a>. Stingy Scanner never changes anything on the site; cleaning is up to you.",{contacts:vtEsc(VT_FP_LIST)})+'</div>';
      h+='<div class="vt-why-howto">'+vtI18n.format("<strong>How asking for a review works:</strong> click <em>request a review ↗</em>. The vendor's form opens in a new tab and the site address (<code>{site}</code>) is <strong>copied to your clipboard</strong>: paste it into the form. Stingy Scanner <strong>remembers every request</strong>: the vendor gets <em>✓ Requested</em> with the date and who asked, the count at the top goes up, and it is added to the site's history, for everyone who manages this site. When the vendor confirms the delisting (by e-mail or in their portal), click <em>✓ delisting confirmed</em> to record it — it turns green and is added to the history. Turned down? Click <em>denied</em> (with the reason). Clicked by mistake? <em>undo</em>.",{site:vtEsc('https://'+domain+'/')})+'</div>';
      h+='</details>';
    }

    h+=vtI18n.literal('<table class="vt-fs-tbl vt-why-tbl"><thead><tr><th>Vendor</th><th>Verdict</th><th>Ask for a review</th></tr></thead><tbody>')
      +'<tr class="vt-why-grp"><td colspan="3">'+vtI18n.text('VirusTotal vendors')+' <span>'+vtEsc(vtI18n.format(list.length?(d.total?'{count} of {total} flag this site':'{count} flag this site'):(d.total?'none of {total} flags this site':'none flags this site'),{count:list.length,total:d.total}))+'</span></td></tr>'
      +(list.length?list.map(([v,r])=>{const sinceTs=vendorSince[v];const sinceHtml=sinceTs?'<span class="vt-vsince">'+vtEsc(vtI18n.format('since {date}',{date:fmtDet(sinceTs)}))+'</span>':'';return '<tr'+(reviews[domain]?.[v]?' class="asked'+(reviews[domain][v].confirmed_at?' confirmed':'')+'\"':'')+'><td>'+vtEsc(v)+'</td><td><span class="vt-vnd-pill">'+ICO.shieldx+vtEsc(r)+'</span>'+sinceHtml+'</td><td>'+vtFpLink(v,domain)+'</td></tr>';}).join('')
        :'<tr><td colspan="3" class="hint">'+vtI18n.text('No VirusTotal vendor flags this site')+(d.last_scan?vtEsc(vtI18n.format(' (report of {date})',{date:d.last_scan})):'' )+'.</td></tr>')
      +(extra?'<tr class="vt-why-grp"><td colspan="3">'+vtI18n.literal('Extra services <span>switched on in Settings</span>')+'</td></tr>'+extra:'')
      +'</tbody></table>';
  }
  h+='</details>';
  h+='<details class="vt-collapsible"'+(histOpen[domain]?' open':'')+' ontoggle="vtHistToggle(this,\''+e+'\')">'
    +vtI18n.literal('<summary>History of this site <span style="font-weight:400;color:var(--muted)">(newest first)</span></summary>')
    +'<div id="vtsh-'+rid(domain)+'">'+vtSiteHistHTML(domain)+'</div>'
    +'</details>';

  if(!list.length) return '<tr class="vt-fs-row" id="vtfs-'+rid(domain)+'" data-domain="'+vtEsc(domain)+'" data-status="'+st+'"><td colspan="5"><div class="vt-fs">'+h+'</div></td></tr>';
  return '<tr class="vt-fs-row" id="vtfs-'+rid(domain)+'" data-domain="'+vtEsc(domain)+'" data-status="'+st+'"'+(inQueue(domain)?' data-job="1"':'')+'><td colspan="5"><div class="vt-fs">'+h+'</div></td></tr>';
}
// A click anywhere on a site's row (not on a button, link or field) opens or closes its details
document.addEventListener('click',ev=>{
  const tr=ev.target.closest('#vt-tbody tr[data-domain]');
  if(!tr||tr.classList.contains('vt-fs-row')) return;
  if(ev.target.closest('a,button,input,select,textarea,label,summary')) return;
  if(window.getSelection&&String(window.getSelection())) return; // selecting text, not clicking
  vtWhyClick(tr.dataset.domain);
});
window.vtWhyClick=function(domain){
  if(fsOpen[domain]==='vt'){vtFsClose(domain);return;}
  vtDashCloseOthers(domain);
  fsOpen[domain]='vt';vtFocusState().dash=domain;vtRouteSite=domain;vtRouteSync(); fsSlidePending.add(domain); vtFsRefresh(domain); vtFocusSet('dash',domain); vtLoadSiteHist(domain); vtAvastLive(domain); vtGsbLive(domain);
};
const siteHistPending=new Map(),siteHistErrors=new Map();
window.vtLoadSiteHist=function(domain){
  if(siteHistPending.has(domain))return siteHistPending.get(domain);
  siteHistErrors.delete(domain);
  const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),20000);
  const task=Promise.resolve().then(async()=>{
    try{
      const r=await vtFetch('?action=site-history&domain='+encodeURIComponent(domain),{signal:controller.signal});
      if(!r||!Array.isArray(r.history))throw new Error('Invalid history response');
      siteHist[domain]=r.history;if(r.history.length)histSites.add(domain);
    }catch(e){siteHistErrors.set(domain,true);}
    finally{
      clearTimeout(timer);siteHistPending.delete(domain);
      const el=document.getElementById('vtsh-'+rid(domain));
      if(el)el.innerHTML=vtSiteHistHTML(domain);
      if(fsOpen[domain]==='vt')vtFsRefresh(domain);
    }
  });siteHistPending.set(domain,task);return task;
};
let avChecking={};
/** Google Safe Browsing as its own vendor row in the details: official API, checked live and every night */
let gsbChecking={};



function vtGsbRow(domain){
  if(!gsb.enabled) return '';
  const r=gsb.results?.[domain], p=x=>String(x).padStart(2,'0'), name='Google Safe Browsing';
  let verdict, action='—';
  if(gsbChecking[domain]) verdict='<span class="vt-spin"></span> '+(gsbChecking[domain]==='waiting'?'queued for request limit':'checking Google…');
  else if(!r) verdict='<span class="hint">not checked yet</span>';
  else{
    const d=new Date(r.checked_at*1000), stale=Date.now()/1000-r.checked_at>(gsb.fresh||1800);
    const meta='<div class="vt-why-tip">'+(stale?vtI18n.literal('<strong>last known</strong> · '):'')+p(d.getDate())+'-'+p(d.getMonth()+1)+'-'+d.getFullYear()+' ('+p(d.getHours())+':'+p(d.getMinutes())+')'
      +' · <a onclick="vtGsbLive(\''+vtEsca(domain)+vtI18n.literal('\',1)">check again</a></div>');
    if(r.state!=='ok') verdict='<span class="vt-sh-pill warn">Check failed</span> '+vtEsc(r.error||'')+meta;
    else if(!r.threats?.length) verdict='<span class="vt-sh-pill good" title="No match for the checked URLs in Google Safe Browsing. This is not a full malware scan or a guarantee that the website is clean.">'+ICO.thumbup+vtI18n.literal('Not listed</span>')+meta;
    else{
      verdict=r.threats.map(t=>'<span class="vt-sh-pill bad">'+ICO.shieldx+vtEsc(t)+'</span>').join(' ')+meta;
      const url=gsb.review||'https://search.google.com/search-console/security-issues';
      action='<a onclick="vtReviewMark(\''+vtEsca(domain)+'\',\''+name+'\',0,\'form\',\''+vtEsca(url)+'\')" href="'+vtEsc(url)+'" target="_blank" rel="noopener">request a review in Search Console ↗</a>'
        +vtRevDone(domain,name)+'<div class="vt-why-tip">The site owner adds the site to Google Search Console, fixes what is listed under <strong>Security issues</strong>, ticks <em>I have fixed these issues</em> and clicks <strong>Request review</strong>. Phishing reviews usually take a day, malware reviews a few days.</div>';
    }
  }
  return '<tr class="vt-av-row'+(reviews[domain]?.[name]?' asked':'')+'"><td>'+vtBrandIco('google')+' '+name+' <span class="hint" title="Checks only this domain’s HTTP and HTTPS homepage URLs against Google’s Safe Browsing lists. No full-site crawl. Nightly checks run separately.">(direct)</span></td><td>'+verdict+'</td><td>'+action+'</td></tr>';
}
/** Ask Google now (force = also when a result of the last 30 minutes exists) */
window.vtGsbLive=async function(domain,force){
  if(!gsb.enabled||gsbChecking[domain]) return;
  gsbChecking[domain]=true; if(fsOpen[domain]==='vt') vtFsRefresh(domain);
  const started=Date.now(),job=vtLiveJobStart(domain,'live-gsb','Google Safe Browsing');
  let r;
  for(;;){
    r=await vtFetch('?action=gsb-live&domain='+encodeURIComponent(domain)+(force?'&force=1':'')).catch(()=>null);
    if(r?.result?.state!=='rate_limited') break;
    gsbChecking[domain]='waiting'; if(fsOpen[domain]==='vt') vtFsRefresh(domain); vtLiveJobWait(job);
    await delay(Math.max(1,r.result.retry_after||60)*1000);
    if(fsOpen[domain]!=='vt'){delete gsbChecking[domain];pwJobs=pwJobs.filter(x=>x!==job);renderQueue();return;}
    gsbChecking[domain]=true;
  }
  delete gsbChecking[domain];
  gsb.results=gsb.results||{};
  if(r?.result) gsb.results[domain]=r.result;
  else gsb.results[domain]={checked_at:Math.floor(Date.now()/1000),state:'failed',threats:[],error:r?.error||vtI18n.literal('Network error')};
  vtLiveJobEnd(job,gsb.results[domain],started,(gsb.results[domain].threats||[]).length);
  vtFsRefresh(domain); if(typeof updateRow==='function'&&results[domain]) updateRow(domain,results[domain]);
  if(fsOpen[domain]==='vt') vtLoadSiteHist(domain);
};
/** Avast / AVG as their own vendor rows in the details: checked live, not via VirusTotal */
function vtAvastRow(domain){
  return (avast.products||[]).map(pr=>vtAvastRow1(domain,pr)).join('');
}
function vtAvastRow1(domain,pr){
  const r=avast.results?.[domain]?.[pr.id], n=vtEsc(pr.name), p=x=>String(x).padStart(2,'0');
  let verdict, action='—';
  if(avChecking[domain+'|'+pr.id]) verdict='<span class="vt-spin"></span> '+(avChecking[domain+'|'+pr.id]==='waiting'?'queued for request limit':('checking '+n+'…'));
  else if(!r) verdict='<span class="hint">not checked yet</span>';
  else{
    const d=new Date(r.checked_at*1000);
    const meta='<div class="vt-why-tip">'+vtEsc(r.url)+' · '+p(d.getDate())+'-'+p(d.getMonth()+1)+'-'+d.getFullYear()+' ('+p(d.getHours())+':'+p(d.getMinutes())+') · HTTP '+(r.http||'–')
      +' · <a onclick="vtAvastLive(\''+vtEsca(domain)+vtI18n.literal('\',1)">check again</a></div>');
    if(r.state!=='ok') verdict='<span class="vt-sh-pill warn">Check failed</span> '+vtEsc(r.error||'')+meta;
    else if(!r.findings?.length) verdict='<span class="vt-sh-pill good">'+ICO.thumbup+'No classification received</span>'+meta;
    else{
      verdict=r.findings.map(f=>'<span class="vt-sh-pill bad">'+ICO.shieldx+vtEsc(f.classification)+'</span> <code>'+vtEsc(f.detection||f.raw)+'</code>').join('<br>')+meta;
      action=pr.id===147
        ?'<a onclick="vtReviewMark(\''+vtEsca(domain)+'\',\''+vtEsca(pr.name)+'\',0,\'form\',\''+vtEsca(pr.form)+'\')" href="'+vtEsc(vtAvgFormUrl(domain))+'" target="_blank" rel="noopener" title="Opens AVG\'s form filled in; tick the reCAPTCHA and click Send">report a false positive ↗</a>'
          +vtRevDone(domain,pr.name)+' '+vtAlertIdHTML(domain)
          +'<div class="vt-why-tip">Opens AVG\'s form <strong>already filled in</strong>: Website, the site address, your e-mail address, the detection name'
          +(alertIds[domain]?.avg?', the alert ID':'')+vtI18n.literal(' and a description. Only tick the reCAPTCHA and click <strong>Send</strong>. ')
          +(alertIds[domain]?.avg?'':'Enter the <strong>Alert ID</strong> first: it is on AVG Web Shield\'s block page when you open the site on a computer with AVG (blocked, so safe). ')+'</div>'
        :'<a onclick="vtReviewMark(\''+vtEsca(domain)+'\',\''+vtEsca(pr.name)+'\',0,\'form\',\''+vtEsca(pr.form)+'\')" href="'+vtEsc(pr.form)+'" target="_blank" rel="noopener">report a false positive ↗</a>'
        +vtRevDone(domain,pr.name)+'<div class="vt-why-tip">Official '+n+' form; choose <strong>URL</strong> and enter the site address. '
        +'The form asks for an <strong>Alert ID</strong>: that is not the code above, it only appears in the warning popup of the '+n+' app on a computer that blocks the site. '
        +'Leave it empty if the form allows it, or open the site on a PC with '+n+' installed and copy the Alert ID from the popup. '
        +'Mention the classification (<code>'+vtEsc(r.findings.map(f=>f.classification).join(', '))+'</code>) in the description.</div>';
    }
  }
  return '<tr class="vt-av-row'+(reviews[domain]?.[pr.name]?' asked':'')+'"><td>'+vtBrandIco(pr.id)+' '+n+' <span class="hint" title="Asked directly from '+n+'\'s URL reputation service, not via VirusTotal. Unofficial, may stop working.">(direct)</span></td><td>'+verdict+'</td><td>'+action+'</td></tr>';
}
/**
 * Live reputation checks (Avast, AVG, Google) as lines in the Scan Monitor. A result reused from the last 5 minutes
 * (checked before this request started) is not a new check: its line is removed again.
 */
function vtLiveJobStart(domain,id,label){
  pwJobs=pwJobs.filter(x=>!(x.live&&x.domain===domain&&x.kind===id));
  const j={id:'live-'+(++jobSeq),pw:true,live:true,kind:id,domain,label,state:'running',startedAt:Date.now(),endedAt:null,result:null,msg:vtI18n.text('Checking…')};
  pwJobs.push(j);startQTicker();renderQueue();return j;
}
function vtLiveJobHTML(j){
  const icon=j.state==='done'?'<div class="vt-q-icon ok">✓</div>':j.state==='failed'?'<div class="vt-q-icon bad">✕</div>':'<div class="vt-q-icon"><span class="vt-spin"></span></div>';
  let right='';
  if(j.state==='done'&&j.result)right=(j.endedAt&&j.startedAt?'<div>'+fmtSecs(j.endedAt-j.startedAt)+'</div>':'')
    +(j.result.infected?'<span class="vt-badge infected"><span class="vt-dot dot-r"></span>'+vtEsc(vtI18n.text('Listed'))+'</span>':'<span class="vt-badge clean"><span class="vt-dot dot-g"></span>'+vtEsc(vtI18n.text('Clean'))+'</span>');
  else if(!j.endedAt)right=vtQueueBusyHTML();
  return '<div class="vt-q-item vt-q-fs '+j.state+'">'+icon+'<div class="vt-q-main"><div class="vt-q-dom">'+vtEsc(j.domain)+'<span class="vt-q-kind fs">'+vtEsc(j.label)+'</span></div>'
    +'<div class="vt-q-msg">'+vtEsc(j.msg)+'</div></div><div class="vt-q-right">'+right+'</div></div>';
}
function vtLiveJobWait(j){if(j&&!j.endedAt){j.msg=vtI18n.text('Waiting for the request limit');renderQueue();}}
function vtLiveJobEnd(j,res,started,found){
  if(!j)return;
  if(res&&res.state!=='failed'&&Number(res.checked_at||0)*1000<started-2000){pwJobs=pwJobs.filter(x=>x!==j);renderQueue();return;}
  const failed=!res||res.state==='failed';
  j.msg=failed?(res?.error?vtI18n.text(String(res.error)):vtI18n.text('Check failed')):found?vtI18n.format('Listed: {count}',{count:found}):vtI18n.text('Not listed');
  j.state=failed?'failed':'done';j.result=failed?null:{infected:found||0};j.endedAt=Date.now();renderQueue();
}
/** Ask Avast and/or AVG now, one after the other (force = also when a result of the last 5 minutes exists) */
window.vtAvastLive=async function(domain,force){
  for(const pr of (avast.products||[])){
    const k=domain+'|'+pr.id;
    if(avChecking[k]) continue;
    avChecking[k]=true; if(fsOpen[domain]==='vt') vtFsRefresh(domain);
    const started=Date.now(),job=vtLiveJobStart(domain,'live-'+pr.id,pr.name+' '+vtI18n.text('check'));
    let r;
    for(;;){
      r=await vtFetch('?action=avast-live&domain='+encodeURIComponent(domain)+'&product='+pr.id+(force?'&force=1':'')).catch(()=>null);
      if(r?.result?.state!=='rate_limited') break;
      avChecking[k]='waiting'; if(fsOpen[domain]==='vt') vtFsRefresh(domain); vtLiveJobWait(job);
      await delay(Math.max(1,r.result.retry_after||60)*1000);
      if(fsOpen[domain]!=='vt'){delete avChecking[k];pwJobs=pwJobs.filter(x=>x!==job);renderQueue();return;}
      avChecking[k]=true;
    }
    delete avChecking[k];
    const res=avast.results=avast.results||{}; res[domain]=res[domain]||{};
    if(r?.result){res[domain][pr.id]=r.result; if(r.result.state==='ok') histSites.add(domain);}
    else res[domain][pr.id]={url:'https://'+domain+'/',checked_at:Math.floor(Date.now()/1000),http:0,state:'failed',findings:[],error:r?.error||vtI18n.literal('Network error')};
    vtLiveJobEnd(job,res[domain][pr.id],started,(res[domain][pr.id].findings||[]).length);
    vtFsRefresh(domain);
  }
  if(fsOpen[domain]==='vt') vtLoadSiteHist(domain);
  if(document.getElementById('vtpanel-trend')?.classList.contains('active')) vtLoadTrend();
};
function vtSiteHistHTML(domain){
  const list=siteHist[domain];
  if(siteHistErrors.has(domain))return '<span class="bad">'+vtEsc(vtI18n.text('History could not be loaded. Close and reopen this section to retry.'))+'</span>';
  if(!list) return '<span class="hint">'+vtEsc(vtI18n.text('Loading history…'))+'</span>';
  if(!list.length) return '<span class="hint">'+vtEsc(vtI18n.text('Nothing recorded yet for this site.'))+'</span>';
  const p=n=>String(n).padStart(2,'0');
  const LBL={infected:vtI18n.literal('Infected'),suspicious:vtI18n.literal('Suspicious'),clean:vtI18n.literal('Clean'),gone:'Left the list'};
  const badge=st=>'<span class="vt-badge '+(LBL[st]?st:'unchecked')+'">'+vtEsc(LBL[st]||st||'unknown')+'</span>';
  const pill=(cls,t)=>'<span class="vt-sh-pill '+cls+'">'+t+'</span>';
  return list.map(e=>{
    const d=new Date(e.ts*1000);
    const when=p(d.getDate())+'-'+p(d.getMonth()+1)+'-'+d.getFullYear()+' <small>('+(e.approx?'last seen ':'')+p(d.getHours())+':'+p(d.getMinutes())+')</small>';
    let what='', text='';
    if(e.type==='status'){what=badge(e.from)+'<span class="vt-sh-arr">&rarr;</span>'+badge(e.to);}
    else if(e.type==='detected'){what=pill('bad','Detected');text='<strong>'+vtEsc(e.score||'')+'</strong>'+(e.vendors?.length?' by '+vtEsc(e.vendors.join(', '))+(e.partial?' and others':''):'');}
    else if(e.type==='flag'){what=pill('bad','Flagged');text='<strong>'+vtEsc(e.vendor)+'</strong>'+(e.verdict?': '+vtEsc(e.verdict):'');}
    else if(e.type==='unflag'){what=pill('good','Delisted');text='<strong>'+vtEsc(e.vendor)+'</strong> no longer flags the site';}
    else if(e.type==='review'){what=pill('info','Review asked');text='<strong>'+vtEsc(e.vendor)+'</strong> '+(e.via==='email'?'by e-mail'+(e.to?' to '+vtEsc(e.to):''):'via website form'+(e.to?' ('+(/^https?:\/\//i.test(e.to)?'<a href="'+vtEsc(e.to)+'" target="_blank" rel="noopener">'+vtEsc(e.to.replace(/^https?:\/\//i,'').slice(0,50))+'</a>':vtEsc(e.to.slice(0,50)))+')':''))+(e.by?' · by '+vtEsc(e.by):'');}
    else if(e.type==='denied'){what=pill('warn','Review denied');text='<strong>'+vtEsc(e.vendor)+'</strong>'+(e.reason?': '+vtEsc(e.reason):'')+(e.by?' · by '+vtEsc(e.by):'');}
    else if(e.type==='av'){what=e.to?pill('bad',vtEsc(e.product)+': '+vtEsc(e.to.replace(/^URL:/,''))):pill('good',vtEsc(e.product)+': none');
      text=e.to?vtEsc(e.product)+' classifies the site as <strong>'+vtEsc(e.to)+'</strong>'+(e.detection?' (<code>'+vtEsc(e.detection)+'</code>)':'')+(e.from?', was '+vtEsc(e.from):'')
               :vtEsc(e.product)+(e.observed?' check returned no classification':' no longer classifies the site')+(e.from?' (was '+vtEsc(e.from)+')':'');}
    else if(e.type==='file'){const L={found:['bad',vtI18n.text('Found')],approve:['good',vtI18n.text('Approved')],unapprove:['warn',vtI18n.text('Approval undone')],clean:['good','Cleaned'],unclean:['warn',vtI18n.literal('Cleanup undone')],quarantine:['good','Quarantined'],unquarantine:['warn','Restored'],qdelete:['','Deleted'],cache_deleted:['good',vtI18n.text('Cache malware automatically deleted')],cache_quarantined:['good',vtI18n.text('Cache malware automatically quarantined')],cache_failed:['bad',vtI18n.text('Cache remediation failed')],process_stopped:['warn',vtI18n.text('Process stopped')],process_would_stop:['',vtI18n.text('Process would be stopped')]}[e.action]||['',vtEsc(e.action)];
      what=pill(L[0],L[1]);text='<code>'+vtEsc(e.file)+'</code>'+(e.detail?' · '+vtEsc(e.detail):'')+(e.by?' · by '+vtEsc(e.by):'');}
    else if(e.type==='scan_findings'){
      const label=e.kind==='logs'?'Access log security scan':e.kind==='wordpress'?'WordPress file review':e.kind==='files:native'?'Stingy File scanner':'File Scanner';
      what=pill('warn',vtI18n.text(label));text=Object.entries(e.counts||{}).filter(([,n])=>Number(n)>0).map(([k,n])=>vtEsc(vtI18n.text({review:'Review',infected:'Findings',failed_logins:'Failed logins',spam:'Spam'}[k]||'Review'))+': '+Number(n).toLocaleString(vtI18n.language)).join(' · ');
    }
    else if(e.type==='dbcontent'){what=pill(e.error?'warn':e.high||e.medium?'bad':'good',vtI18n.text('Database scan'));text=e.error?vtEsc(e.error):vtEsc(vtI18n.text('High / Medium / Low'))+': '+[e.high||0,e.medium||0,e.low||0].join(' / ');}
    else if(e.type==='dbscan'){const tgt='<code>'+vtEsc(e.db)+'</code>'+(e.prefix?' (tables <code>'+vtEsc(e.prefix)+'*</code>)':'');
      what=e.error?pill('warn','DB scan failed'):e.clean?pill('good','DB scan: clean'):pill('bad','DB scan: found');
      text='ClamAV scan of '+tgt+(e.error?': '+vtEsc(e.error):e.clean?': nothing found':': '+vtEsc((e.found||[]).join(', ')))+(e.size?' · '+vtBytes(e.size)+' dump, deleted':'')+(e.by?' · by '+vtEsc(e.by):'');}
    else if(e.type==='unreview'){what=pill('','Undone');text='review request for <strong>'+vtEsc(e.vendor)+'</strong> undone'+(e.by?' · by '+vtEsc(e.by):'');}
    else if(e.type==='confirmed'){what=pill('good','Delisting confirmed');text='<strong>'+vtEsc(e.vendor)+'</strong> confirmed the delisting'+(e.by?' · by '+vtEsc(e.by):'');}
    else if(e.type==='unconfirmed'){what=pill('','Undone');text='delisting confirmation for <strong>'+vtEsc(e.vendor)+'</strong> undone'+(e.by?' · by '+vtEsc(e.by):'');}
    return '<div class="vt-sh-row"><div class="vt-sh-time">'+when+'</div><div class="vt-sh-what">'+what+'</div><div class="vt-sh-text">'+text+'</div></div>';
  }).join('');
}
function vtFsRefresh(domain){updateRow(domain,results[domain]||null);}
window.vtFsRefresh=vtFsRefresh;
// ── Focused site: one open panel at a time, the other site rows hidden; closing keeps the clicked row still ──
function vtFocusCfg(screen){
  if(screen==='dash')return {body:()=>document.getElementById('vt-tbody'),row:d=>document.getElementById('vtr-'+rid(d)),keep:d=>[document.getElementById('vtfs-'+rid(d))]};
  return null;
}
function vtFocusState(){return window.vtFocused||(window.vtFocused={});}
function vtFocusApply(screen){
  const cfg=vtFocusCfg(screen),body=cfg?.body();if(!body)return;
  const d=vtFocusState()[screen],row=d?cfg.row(d):null;
  if(d&&!row)delete vtFocusState()[screen];
  const keep=row?[row,...cfg.keep(d,row)]:null;
  for(const r of body.children)r.classList.toggle('vt-focus-hidden',!!keep&&!keep.includes(r));
}
function vtFocusSet(screen,domain){vtFocusState()[screen]=domain;vtFocusApply(screen);const row=vtFocusCfg(screen)?.row(domain);if(row&&row.getBoundingClientRect().top<0)row.scrollIntoView({block:'start'});}
function vtScrollParentOf(el){for(let n=el?.parentElement;n&&n!==document.body;n=n.parentElement){const o=getComputedStyle(n).overflowY;if((o==='auto'||o==='scroll')&&n.scrollHeight>n.clientHeight)return n;}return null;}
/** Close the focused site: show every row again, then scroll so the clicked row stays exactly where it was */
function vtFocusRelease(screen,domain,rerender){
  const cfg=vtFocusCfg(screen),before=cfg?.row(domain)?.getBoundingClientRect().top;
  if(vtFocusState()[screen]===domain)delete vtFocusState()[screen];
  rerender();vtFocusApply(screen);
  const row=cfg?.row(domain);if(before==null||!row)return;
  const delta=row.getBoundingClientRect().top-before;if(Math.abs(delta)<1)return;
  const sc=vtScrollParentOf(row);if(sc)sc.scrollTop+=delta;else window.scrollBy(0,delta);
}
function vtSlideSitePanel(domain){
  if(!fsSlidePending.delete(domain)||window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches) return;
  const panel=document.getElementById('vtfs-'+rid(domain))?.querySelector('.vt-fs');
  if(!panel?.animate) return;
  const animation=panel.animate([{height:'0px',opacity:0,overflow:'hidden',transform:'translateY(-6px)'},{height:panel.scrollHeight+'px',opacity:1,overflow:'hidden',transform:'translateY(0)'}],{duration:230,easing:'cubic-bezier(.2,.7,.2,1)'});
  animation.onfinish=()=>animation.cancel();
}
window.vtFsClose=function(domain){
  delete fsOpen[domain];fsSlidePending.delete(domain);
  if(vtRouteSite===domain){vtRouteSite=null;vtRouteSync();}
  const panel=document.getElementById('vtfs-'+rid(domain))?.querySelector('.vt-fs');
  if(!panel?.animate||window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches){vtFocusRelease('dash',domain,()=>vtFsRefresh(domain));return;}
  const animation=panel.animate([{height:panel.scrollHeight+'px',opacity:1,overflow:'hidden'},{height:'0px',opacity:0,overflow:'hidden'}],{duration:170,easing:'ease-out'});
  animation.onfinish=()=>vtFocusRelease('dash',domain,()=>vtFsRefresh(domain));
};
function vtDashCloseOthers(domain){for(const d of Object.keys(fsOpen))if(d!==domain){delete fsOpen[d];fsSlidePending.delete(d);vtFsRefresh(d);}}


function vtRequestError(error){
  const detail=error?.message||'';
  if(detail==='session') return 'Plesk session expired; reloading…';
  return vtI18n.literal('Request failed')+(detail?' · '+detail:'');
}
function vtFetch(url,options){
  return fetch(BASE+url,options).then(r=>{
    // Plesk redirects to its login page when the session expires
    if(r.redirected&&!r.url.startsWith(location.origin+BASE)){
      vtToast('Session expired — reloading...','info');
      setTimeout(()=>window.location.reload(),1200);
      throw new Error('session');
    }
    if(!r.ok)throw new Error('HTTP '+r.status+(r.status===504?' — server timeout':r.status===502?' — upstream server unavailable':''));
    return r.json().catch(()=>{throw new Error('Server returned an empty or invalid JSON response (HTTP '+r.status+')');});
  });
}
function vtSet(id,v){const e=document.getElementById(id);if(e)e.textContent=v;}
function vtEsc(s){return String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]||c));}
function vtEsca(s){return s.replace(/'/g,"\\'");}
function delay(ms){return new Promise(r=>setTimeout(r,ms));}
function vtToast(msg,type){
  const c=document.getElementById('vt-toasts');
  const t=document.createElement('div');
  t.className='vt-toast '+type; t.textContent=msg; c.prepend(t);
  setTimeout(()=>t.remove(),5000);
}

let histOpen={};        // {domain: bool} — history collapsible state
let stepsOpen={};       // {domain: bool} — cleanup steps collapsible state

window.vtHistToggle=function(el,domain){if(el.isConnected===false)return;const wasOpen=histOpen[domain];histOpen[domain]=el.open;if(el.open&&!wasOpen)vtLoadSiteHist(domain);};
window.vtStepsToggle=function(el,domain){stepsOpen[domain]=el.open;};







// ── Tools: a thin overall progress bar at the bottom of a tool card while that tool scans ──
// Overall = finished jobs of the current run plus the part done of the running ones, over all jobs seen in this run.
const vtToolRun={};
function vtToolActive(){
  const st=(n,d)=>d>0?Math.max(0,Math.min(1,n/d)):0;
  const out={};
  try{out.reputation=[...jobs.filter(j=>ACTIVE.has(j.state)).map(j=>({id:'vt|'+j.domain,f:j.state==='queued'?0:.5})),...serverQueue.map(d=>({id:'vt|'+d,f:0}))];}catch{}
  return out;
}
function vtToolProgressPaint(){
  const home=document.getElementById('vt-tools-home');if(!home||!home.offsetParent)return;
  const act=vtToolActive();
  for(const [tool,list] of Object.entries(act)){
    const card=document.getElementById('vtcard-'+tool);if(!card)continue;
    let run=vtToolRun[tool];
    if(!list.length){delete vtToolRun[tool];card.querySelector(':scope>.vt-tool-prog')?.remove();continue;}
    if(!run)run=vtToolRun[tool]={seen:new Set()};
    list.forEach(x=>run.seen.add(x.id));
    const total=run.seen.size,done=total-list.length+list.reduce((n,x)=>n+x.f,0),pct=Math.round(done/total*100);
    const unknown=total===1&&list[0].f===0;
    let bar=card.querySelector(':scope>.vt-tool-prog');
    if(!bar){bar=document.createElement('div');bar.className='vt-tool-prog';bar.setAttribute('role','progressbar');bar.setAttribute('aria-valuemin','0');bar.setAttribute('aria-valuemax','100');bar.innerHTML='<i></i>';card.append(bar);}
    bar.classList.toggle('indet',unknown);
    bar.firstChild.style.width=unknown?'':Math.max(3,pct)+'%';
    if(unknown)bar.removeAttribute('aria-valuenow');else bar.setAttribute('aria-valuenow',String(pct));
    bar.title=unknown?vtI18n.text('Scanning…'):vtI18n.format('{done} of {total} done · {pct}%',{done:total-list.length,total,pct});
  }
}
setInterval(vtToolProgressPaint,1000);

// Restore the user's monitor visibility even before scans or dashboard data arrive.
renderQueue();
// Update discovery must survive slow or failing dashboard/settings initialization.
vtCheckUpdate(scIsAdmin);
setInterval(()=>{if(document.visibilityState!=='hidden') vtCheckUpdate();},60000);
vtApplyRoute();
vtStartApp();
})();
</script>
