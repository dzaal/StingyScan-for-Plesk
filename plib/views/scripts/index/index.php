<?php
require_once dirname(__DIR__, 3) . '/library/VtI18n.php';
require_once dirname(__DIR__, 3) . '/library/VtFramework.php';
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

/* Our branded header replaces Plesk's page header (breadcrumb + title); only on this page */
body:has(#vt-wrap) .pul-page-header.page-content-header{display:none}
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

.vt-wp-audit{margin-top:12px;padding:10px;background:#fff;color:#20242a;border:1px solid var(--border);border-radius:5px}.vt-wp-panel{background:#fff!important;color:#20242a;padding:14px;margin:12px 0;border:1px solid var(--border);border-radius:6px}.vt-wp-panel>header{display:flex;align-items:center;gap:8px}.vt-wp-panel>header>button{margin-left:auto}.vt-wp-audit summary{cursor:pointer;font-weight:600}.vt-wp-audit summary .vt-review-circle{margin-right:7px}.vt-wp-audit-hash[data-file]{cursor:zoom-in;text-decoration:underline dotted;text-underline-offset:3px}.vt-wp-audit-hash.vt-wp-preview-file{white-space:normal;overflow-wrap:anywhere;overflow:visible;text-overflow:clip}.vt-wp-audit-hash:focus{outline:2px solid #2563eb}.vt-core-repair-control{display:flex;justify-content:flex-end;margin:10px 0}.vt-core-repair-dialog{--blue:#2563eb;--surface:#fff;--border:#cbd5e1;--muted:#64748b;--text:#20242a;--radius:4px;width:min(720px,92vw);max-height:85vh;overflow:auto;border:1px solid #cbd5e1;border-radius:8px;padding:20px;background:#fff;color:#20242a}.vt-core-repair-dialog::backdrop{background:#0007}.vt-core-repair-dialog label{display:flex;gap:8px;padding:5px 0;overflow-wrap:anywhere}.vt-core-repair-dialog footer{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:10px;margin-top:20px;padding-top:14px;border-top:1px solid #cbd5e1}.vt-core-repair-dialog .vt-btn{min-height:34px}.vt-core-repair-dialog .vt-btn.primary{background:#2563eb;border-color:#2563eb;color:#fff}.vt-core-repair-dialog .vt-btn.primary:hover:not(:disabled){background:#1d4ed8}.vt-wp-preview{position:fixed;inset:auto;margin:0;width:min(560px,calc(100vw - 40px));box-sizing:border-box;z-index:2147483100;box-shadow:0 10px 28px #0003;border:1px solid #cbd5e1;border-radius:10px;padding:0;overflow:visible;background:#fff;color:#20242a}.vt-wp-preview:before,.vt-wp-preview:after{content:"";position:absolute;top:var(--wp-arrow-y,30px);right:100%;border:12px solid transparent;transform:translateY(-50%);pointer-events:none}.vt-wp-preview:before{border-right-color:#cbd5e1;margin-right:1px}.vt-wp-preview:after{border-right-color:#fff}.vt-wp-preview[data-side="left"]:before,.vt-wp-preview[data-side="left"]:after{right:auto;left:100%;margin-right:0;border-right-color:transparent}.vt-wp-preview[data-side="left"]:before{border-left-color:#cbd5e1;margin-left:1px}.vt-wp-preview[data-side="left"]:after{border-left-color:#fff}.vt-wp-preview[data-side="below"]:before,.vt-wp-preview[data-side="below"]:after{display:none}.vt-wp-preview-content{padding:16px;max-height:min(75vh,var(--wp-preview-max-height,75vh));overflow:auto}.vt-wp-preview h3{font-size:14px;line-height:1.4;margin:0 0 8px}.vt-wp-preview p{font-size:12px;line-height:1.5}.vt-wp-preview img{display:block;max-width:100%;max-height:45vh;object-fit:contain;margin:auto}.vt-wp-preview .vt-wp-preview-tabs{display:flex;gap:0;border-bottom:1px solid #cbd5e1;margin:14px 0 12px}.vt-wp-preview .vt-wp-preview-tabs>button{appearance:none;box-shadow:none;background:#f1f5f9;color:#64748b;border:1px solid transparent;border-bottom:0;border-radius:6px 6px 0 0;margin:0 3px -1px 0;padding:8px 14px;font:inherit;font-size:13px;cursor:pointer}.vt-wp-preview .vt-wp-preview-tabs>button[aria-selected="true"]{background:#fff;color:#1d4ed8;border-color:#cbd5e1;border-top:3px solid #2563eb;padding-top:6px;border-bottom:1px solid #fff}.vt-wp-preview .vt-wp-preview-tabs>button:focus-visible{outline:2px solid #2563eb;outline-offset:2px}.vt-wp-preview mark{background:#fbbf24;color:#111;padding:1px 3px}.vt-wp-preview-actions{margin-top:14px;padding-top:12px;border-top:1px solid #cbd5e1;display:flex;flex-wrap:wrap;justify-content:flex-end;gap:10px}.vt-wp-preview-actions p{flex-basis:100%}.vt-wp-preview-actions .vt-btn.danger{background:#b91c1c;color:#fff;border-color:#991b1b}.vt-wp-preview-actions .vt-btn{border-radius:4px}.vt-wp-preview pre{white-space:pre-wrap;overflow-wrap:anywhere;max-height:55vh;overflow:auto;background:#efefef;padding:12px}.vt-wp-preview h3{overflow-wrap:anywhere}.vt-wp-approved>td{background:#e8f5e9!important}.vt-wp-audit-table{overflow-x:auto}.vt-wp-audit-table table{table-layout:fixed;width:100%}.vt-wp-audit-table th:first-child{width:60%}.vt-wp-audit-table th:nth-child(2){width:40%}.vt-wp-audit-table td{overflow-wrap:anywhere}.vt-wp-audit .vt-wp-audit-table td:nth-child(2){color:#20242a}.vt-wp-audit-hash{display:block;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}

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
.dot-b{background:var(--blue)}.dot-gr{background:var(--gray)}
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
.vt-ban-tbl-wrap{overflow-x:auto}.vt-ban-tbl{min-width:860px;font-size:13px}.vt-ban-tbl td{vertical-align:top!important}.vt-ban-tbl td:first-child{white-space:nowrap}
#vt-ban-card .vt-field select{width:100%;max-width:100%}@media(max-width:700px){#vt-ban-card .vt-settings-numbers .vt-field{grid-column:span 12}}
.vt-ban-scroll{max-height:480px;overflow:auto}.vt-ban-scroll thead th{position:sticky;top:0}
.vt-ban-sites{white-space:nowrap}.vt-ban-sites summary{cursor:pointer;color:var(--blue);font-size:12px}.vt-ban-sites details[open] summary{margin-bottom:2px}.vt-ban-sub{font-size:11px;color:var(--muted);margin-top:3px}.vt-ban-keep{color:var(--green)}.vt-ban-lost{color:var(--yellow)}.vt-ban-notes{margin:12px 0 0;padding-left:18px}.vt-ban-notes li{margin:3px 0}
.vt-badge{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:20px;font-size:11px;font-weight:600;white-space:nowrap}
.vt-badge .vt-dot{width:7px;height:7px;border-radius:50%}
.vt-badge.infected  {background:var(--red-bg);   color:var(--red);   border:1px solid var(--red-border)}
.vt-badge.suspicious{background:var(--yellow-bg);color:var(--yellow);border:1px solid var(--yellow-border)}
.vt-badge.clean     {background:var(--green-bg);  color:var(--green); border:1px solid var(--green-border)}
.vt-badge.pending   {background:var(--blue-bg);   color:var(--blue);  border:1px solid var(--blue-border)}
.vt-badge.nokey{background:#fffbeb;color:#92400e;border:1px solid #fcd34d}
.vt-badge.scanning,.vt-badge.waiting{background:var(--blue-bg);color:var(--blue);border:1px solid var(--blue-border)}
.vt-badge.loading,.vt-badge.unchecked,.vt-badge.error,.vt-badge.ratelimit,.vt-badge.quota_exceeded,.vt-badge.budget_exceeded{background:var(--gray-bg);color:var(--gray);border:1px solid var(--border)}
.vt-fs-badge{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;padding:2px 7px;border-radius:10px;background:var(--red-bg);color:var(--red);border:1px solid var(--red-border);cursor:pointer;margin-top:3px;white-space:nowrap}
.vt-fs-badge:hover{background:var(--red);color:#fff}
.vt-fw-compact-group{margin:8px 0;border:1px solid var(--border);border-radius:6px;overflow:hidden}.vt-fw-compact-group summary{display:flex;align-items:center;gap:8px;padding:7px 10px;background:#f3f4f6;cursor:pointer;list-style:none;font-size:16px}.vt-fw-compact-group summary::-webkit-details-marker{display:none}.vt-fw-compact-group summary img{height:20px;width:auto;max-width:40px;object-fit:contain}.vt-fw-group-count{font-size:13px;color:var(--muted);margin-left:auto}.vt-fw-group-arrow{width:12px;height:12px;flex:none;background:center/12px no-repeat url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='m6 3 5 5-5 5' fill='none' stroke='%236b7280' stroke-width='2'/%3E%3C/svg%3E");transform-origin:center;transition:transform .2s}.vt-fw-compact-group[open] .vt-fw-group-arrow{transform:rotate(90deg)}.vt-fw-compact-group ul{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:0 16px;list-style:none;padding:3px 10px;margin:0}.vt-fw-compact-group li{display:flex;align-items:center;gap:6px;padding:5px 0;min-width:0;border-bottom:1px solid #f1f3f5;font-size:15px}.vt-fw-compact-group li a{color:var(--heading);overflow-wrap:anywhere;min-width:0;text-decoration:none}.vt-fw-compact-group li a:hover{text-decoration:underline;color:var(--blue)}.vt-fw-compact-group li a span{color:var(--muted);font-size:12px}.vt-fw-compact-group li small{margin-left:auto;white-space:nowrap;color:var(--muted);font-size:12px}@media(max-width:600px){.vt-fw-compact-group ul{grid-template-columns:minmax(0,1fr)}}
.vt-fw-stats-section{margin-top:24px;padding-top:20px;border-top:1px solid var(--border)}.vt-fw-chart-link{cursor:pointer}.vt-fw-chart-link:hover text{text-decoration:underline}.vt-fw-chart-list button{font:inherit;border:0;background:transparent;color:var(--blue);padding:3px 0;cursor:pointer}.vt-fw-chart-list button:hover{text-decoration:underline}.vt-framework-active-filter{font-size:12px;border:1px solid var(--border);background:var(--blue-bg);color:var(--blue);padding:7px 10px;border-radius:6px;cursor:pointer}
.vt-framework-pie .vt-fw-slice{transform:translate(0,0);transition:transform .24s cubic-bezier(.2,.7,.25,1),filter .24s ease-out}.vt-framework-pie .vt-fw-slice.is-hovered{transform:translate(var(--pie-lift-x),var(--pie-lift-y));filter:drop-shadow(0 2px 2px #0f172a30)}.vt-fw-piece-trigger,.vt-fw-chart-link{cursor:pointer}@media(prefers-reduced-motion:reduce){.vt-framework-pie .vt-fw-slice{transition:none!important}}
.vt-framework-pie{display:block;width:100%;max-width:780px;margin:auto;overflow:visible}.vt-fw-chart-label{font-size:11px;font-weight:600;fill:var(--text)}.vt-fw-chart-number{font-size:10px;fill:var(--muted)}.vt-fw-chart-total{font-size:28px;font-weight:700;fill:var(--heading)}.vt-fw-chart-list{display:flex;gap:8px 20px;flex-wrap:wrap;list-style:none;padding:0;font-size:12px;color:var(--muted)}.vt-hosting{font-size:10px;line-height:1.35;margin-top:3px;color:var(--muted);max-width:300px}.vt-hosting.elsewhere,.vt-hosting.unresolved{color:#b91c1c}.vt-hosting.mixed,.vt-hosting.proxy{color:#92400e}.vt-hosting.local_verified>strong,.vt-hosting.local_proxy>strong,.vt-hosting.local>strong{color:#15803d}.vt-hosting small{display:block;font-size:10px;font-weight:400}.vt-http{display:inline-block;margin-left:6px;white-space:nowrap;font-weight:600}@media(max-width:600px){.vt-fw-chart-label{font-size:12px}.vt-fw-chart-list{font-size:11px}}
.vt-dbs-site-identity .vt-fw-name{display:none}.vt-dbs-site-identity .vt-framework-indicator{width:60px;flex-basis:60px}.vt-dbs-site-identity .vt-framework-indicator img{height:30px!important;max-width:60px}.vt-dbs-site-identity{display:grid;grid-template-columns:16px 60px minmax(0,1fr);align-items:center;gap:6px}.vt-dbs-site-identity>.vt-dbs-disclosure{margin:0}.vt-dbs-site-identity>div{min-width:0}
.vt-framework-score .vt-framework-indicator:not([data-framework="unknown"]):not([data-framework="unavailable"]) .vt-fw-name>span{display:none}
.vt-framework-score .vt-framework-indicator{flex-basis:72px;width:72px}.vt-framework-score .vt-framework-indicator img{height:36px!important;max-width:72px}.vt-framework-score .vt-fw-name{width:72px;max-width:72px}
.vt-framework-domain{display:flex;align-items:center;gap:8px;min-width:0}.vt-framework-domain>div{min-width:0}.vt-framework-indicator{display:inline-flex;flex:0 0 62px;width:62px;align-items:center;justify-content:center;flex-direction:column;gap:1px;text-align:center;line-height:1.05;vertical-align:middle;background:transparent;color:var(--muted);border:0;box-shadow:none}.vt-framework-indicator .vt-fw-label{font-size:7.5px;letter-spacing:.04em}.vt-framework-indicator img{height:20px!important;width:auto!important;max-width:40px;object-fit:contain;display:block}.vt-framework-indicator .vt-fw-name{display:flex;align-items:center;justify-content:center;gap:2px;width:62px;font-size:8.5px;text-transform:uppercase;max-width:62px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.vt-fw-name>span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0}.vt-fw-more{flex:none;font-size:8px;font-weight:700;color:var(--heading)}.vt-framework-filter{max-width:190px;min-width:130px;padding:7px;border:1px solid var(--border);border-radius:6px;background:var(--surface);color:var(--text)}.vt-fw-refresh{font-size:11px}.vt-db-app-list td{vertical-align:middle}@media(max-width:600px){.vt-framework-domain{gap:4px}.vt-framework-indicator{flex-basis:54px;width:54px}.vt-framework-filter{max-width:150px}}
#vtool-frameworks .vt-toolbar,#vtool-frameworks .vt-search{font-size:15px}
#vt-wrap #vt-fw-tool-filter{box-sizing:border-box;height:auto;min-height:36px;padding:7px 28px 7px 10px;font:inherit;font-size:14px;line-height:1.4;vertical-align:middle;width:240px;min-width:160px;max-width:260px}
.vt-domain-name{display:inline-block;max-width:240px;white-space:normal;overflow-wrap:anywhere;word-break:normal;vertical-align:middle;font-weight:600;font-size:13px;color:var(--heading)}
.vt-domain-route{font-size:11px;line-height:1.4;margin-top:3px;color:var(--muted);max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.vt-domain-route a{color:var(--blue)}
.vt-domain-ip{font-size:11px;color:var(--muted);margin-top:1px}
.vt-domain-ip{display:flex;align-items:center;gap:6px;white-space:nowrap}.vt-domain-ip .vt-hosting{display:inline-flex;align-items:center;gap:5px;margin:0;max-width:none;white-space:nowrap}.vt-domain-ip .vt-http{margin:0;padding:2px 6px;border-radius:4px;color:#fff;font-size:10px;font-weight:700;line-height:1.3}.vt-domain-ip .vt-http.good{background:#15803d;color:#fff}.vt-domain-ip .vt-http.bad{background:#b91c1c;color:#fff}.vt-hosting-elsewhere{color:#b91c1c;font-size:9px}
.vt-ext{display:inline-block;font-size:10px;padding:1px 5px;border-radius:4px;font-weight:600;margin-left:4px;vertical-align:middle;background:#eef1fd;color:#3346b8;border:1px solid #c5cdf3;cursor:help}
.vt-pw-add{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:8px 0}
.vt-pw-add input{flex:0 1 320px;padding:7px 9px;border:1px solid var(--border);border-radius:5px;font:inherit;color:var(--text);background:var(--surface)}
.vt-pw-ok{color:var(--green)}
.vt-pw-bad{color:var(--red);font-weight:600}
.vt-pw-wait{color:var(--muted)}
.vt-pw-br{font-size:11px;color:var(--muted);margin-top:2px;line-height:1.5}
.vt-pw-src{display:flex;gap:14px;flex-wrap:wrap;align-items:center;margin:6px 0 10px;font-size:13px}
.vt-pw-src label{display:flex;gap:5px;align-items:center;cursor:pointer}
.vt-pw-src input[type=password]{padding:6px 8px;border:1px solid var(--border);border-radius:5px;font-family:monospace;width:280px}
.vt-fs-tbl.vt-pw-tbl td,.vt-fs-tbl.vt-pw-tbl td:last-child{white-space:normal;color:var(--text);word-break:normal;font-family:inherit}.vt-fs-tbl.vt-pw-tbl td:first-child{word-break:break-word}.vt-fs-tbl.vt-pw-tbl td.vt-fa-cell{white-space:nowrap}
.vt-pw-tbl td.site{font-weight:600;vertical-align:top;width:28%}
.vt-pw-tbl th:first-child{width:32%;min-width:260px}
.vt-pw-em.bad{color:#dc2626;font-weight:600}
.vt-pw-fixbtn{display:inline-flex;align-items:center;gap:4px;padding:2px 10px;border-radius:5px;border:1px solid #dc2626;background:#dc2626;color:#fff!important;font-size:11px;font-weight:700;cursor:pointer;text-decoration:none!important;vertical-align:1px}
.vt-pw-fixbtn:hover{background:#b91c1c;border-color:#b91c1c}
.vt-aw-ev{border:1px solid var(--border);border-radius:6px;background:var(--surface);padding:8px 10px;margin-top:8px;font-size:13px}
.vt-aw-ev.open{border-left:4px solid #dc2626}
.vt-aw-ev.info{opacity:.8}
.vt-aw-head{display:flex;gap:8px;align-items:baseline;flex-wrap:wrap}
.vt-aw-when{margin-left:auto;font-size:12px;color:var(--muted)}
.vt-aw-body{margin:4px 0 6px}
.vt-aw-act{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.vt-aw-ok{color:var(--green,#16a34a);font-size:12px;font-weight:600}
.vt-aw-explain{margin-top:8px;padding-top:8px;border-top:1px dashed var(--border)}
.vt-aw-sub{font-weight:700;font-size:12px;margin:10px 0 4px;color:var(--heading)}
.vt-fs-tbl.vt-aw-tbl td,.vt-fs-tbl.vt-aw-tbl td:last-child{white-space:normal;word-break:break-word;font-family:inherit;color:var(--text)}
/* Same address on sites of different customers: the address column has one fixed width, a long address wraps */
.vt-fs-tbl.vt-aw-cross{table-layout:fixed;width:100%}
.vt-fs-tbl.vt-aw-cross td:first-child{width:300px;overflow-wrap:anywhere}
.vt-aw-toolbar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px}
.vt-aw-search{flex:1;min-width:160px;padding:5px 8px;border:1px solid var(--border);border-radius:5px;font-size:13px;background:var(--surface);color:var(--text)}
.vt-aw-summary{font-size:13px;margin-bottom:12px}
.vt-aw-domain-group{margin-bottom:16px}
.vt-aw-domain-header{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:700;padding:6px 0;border-bottom:1px solid var(--border);margin-bottom:6px}
.vt-aw-domain-header a{cursor:pointer;color:var(--heading)}
.vt-aw-domain-pend{background:#dc2626;color:#fff;border-radius:9px;font-size:11px;font-weight:700;padding:1px 6px}
.vt-tools-nav{display:flex;align-items:center;gap:4px;padding:0 0 12px;margin-bottom:16px;border-bottom:1px solid var(--border);overflow-x:auto;flex-wrap:nowrap;scrollbar-width:none}
.vt-tools-nav::-webkit-scrollbar{display:none}
.vt-tools-nav-item{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:20px;font-size:13px;font-weight:600;color:var(--muted);background:transparent;border:1px solid transparent;cursor:pointer;white-space:nowrap;text-decoration:none;transition:background .15s,color .15s}
.vt-tools-nav-item:hover{background:var(--gray-bg);color:var(--heading)}
.vt-tools-nav-item.active{background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe}
.vt-tools-nav-badge{display:inline-flex;align-items:center;justify-content:center;min-width:16px;height:16px;padding:0 4px;border-radius:8px;font-size:10px;font-weight:700;line-height:1}
.vt-tools-nav-badge.orange{background:#fef3c7;color:#d97706}
.vt-tools-nav-badge.red{background:#fee2e2;color:#dc2626}
.vt-tools-nav-badge.gray{background:#f3f4f6;color:#6b7280}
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
.vt-wu-pill.hintpill{background:var(--gray-bg);color:var(--muted);border:1px solid var(--border)}
.vt-fs-tbl.vt-ms-tbl td,.vt-fs-tbl.vt-ms-tbl td:last-child{white-space:normal;color:var(--text);font-family:inherit;word-break:normal}.vt-ms-tbl td:first-child{width:90px}
.vt-pw-cms{display:inline-block;font-size:10px;font-weight:600;padding:0 5px;border-radius:4px;background:#eef2ff;color:#3730a3;border:1px solid #c7d2fe;margin-left:4px;vertical-align:middle}
.vt-pw-fixed{color:var(--green,#16a34a);font-weight:600;cursor:help}
.vt-pw-fixbox{border:1px solid #fca5a5;background:#fff;border-radius:8px;padding:12px 14px;margin:10px 0 14px}
.vt-pw-fixbox .vt-pw-shield svg{width:18px;height:18px}
.vt-pw-fixhead{display:flex;align-items:center;gap:8px;margin-bottom:8px}.vt-pw-fixhead .sp{flex:1}
.vt-pw-steps{margin:4px 0 10px;padding-left:20px;font-size:13px}.vt-pw-steps ul{margin:4px 0;padding-left:18px}
.vt-pw-subj{font-size:13px;margin:6px 0}
.vt-pw-kinds{display:flex;flex-direction:column;gap:6px;margin:4px 0 10px}
.vt-pw-kinds label{display:block;padding:7px 10px;border:1px solid var(--border);border-radius:6px;cursor:pointer;font-size:13px}
.vt-pw-kinds label.on{border-color:#2563eb;background:#eff6ff}.vt-pw-kinds label.on.danger{border-color:#dc2626;background:#fef2f2}
.vt-pw-steps li.skip{opacity:.55}
.vt-pw-prev{width:100%;height:420px;border:1px solid var(--border);border-radius:6px;background:#fff}
.vt-pw-shield{color:#dc2626;display:inline-block;vertical-align:middle;margin-right:5px;cursor:help;line-height:0}
.vt-pw-tbl td.site small{display:block;font-weight:400;color:var(--muted)}
.vt-domain-age{display:inline-block;font-size:10px;padding:1px 5px;border-radius:4px;font-weight:600;margin-left:4px;vertical-align:middle}
.vt-domain-age.new-30d{background:var(--red-bg);color:var(--red);border:1px solid var(--red-border)}
.vt-domain-age.new-1y{background:var(--yellow-bg);color:var(--yellow);border:1px solid var(--yellow-border)}
.vt-tag{display:inline-block;font-size:10px;padding:1px 5px;border-radius:4px;font-weight:600;margin:1px 1px 0 0;background:var(--red-bg);color:var(--red);border:1px solid var(--red-border)}
.vt-dlinks{display:flex;flex-wrap:nowrap;align-items:center;gap:5px;width:max-content;margin:4px 0 0;white-space:nowrap}
.vt-dlinks>a,.vt-dlinks>button{flex:0 0 auto}
.vt-dlinks .vt-fw-refresh{margin:0;padding:1px 5px;height:20px;box-sizing:border-box;line-height:1}
.vt-dlinks a{display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:20px;box-sizing:border-box;font-size:11px;color:var(--blue);text-decoration:none;padding:1px 5px;border:1px solid var(--blue-border);border-radius:4px;background:var(--blue-bg)}
.vt-dlinks a:hover{background:var(--blue);color:#fff}
.vt-dlinks a img{display:block;border-radius:2px}
.vt-dlinks a.done{background:var(--green,#16a34a);border-color:var(--green,#16a34a);color:#fff}
.vt-score{display:flex;align-items:center;gap:7px}
.vt-sbar{flex:1;height:10px;background:var(--border);border-radius:5px;overflow:hidden;min-width:60px}
.vt-sbar-fill{height:100%;border-radius:5px;transition:width .3s}
.vt-sbar-fill.clean{background:var(--green)}
.vt-snum{font-size:12px;font-weight:600;min-width:38px;text-align:right;color:var(--muted)}
.vt-snum.infected{color:var(--red);font-size:16px;font-weight:800;letter-spacing:-.5px}
.vt-snum.suspicious{color:#d97706;font-size:16px;font-weight:800;letter-spacing:-.5px}
.vt-snum.clean{color:var(--green)}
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
/* Background Task Progress Popover: anchored under the Scan Monitor button, not movable */
.vt-q-item.vt-q-alert{border-left:4px solid var(--red);background:#fef2f2}
.vt-q-item.vt-q-alert .vt-q-main{flex:1;min-width:0}
.vt-q-alert-btns{display:flex;align-items:center;gap:6px}
.vt-q-alert-x{border:0;background:transparent;color:#991b1b;cursor:pointer;font-size:14px;padding:2px 6px;border-radius:4px}
.vt-q-alert-x:hover{background:#fee2e2}
.vt-qopen-btn.vt-qopen-alert{border-color:var(--red);color:var(--red);background:#fef2f2}
.vt-qopen-btn.vt-qopen-alert .vt-qopen-cnt{background:var(--red)}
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
/* Geo IP lookups — teal accent, first-priority */
.vt-q-item.vt-q-geo.running{border-left-color:#0891b2;background:#ecfeff}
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
.vt-q-stats{font-size:11px;color:var(--muted);margin-top:3px;line-height:1.45}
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
/* File scanners (ClamAV, maldet, …) */
.vt-sc-widgets{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:10px;align-items:start;grid-template-rows:min-content 1fr}.vt-sc-widgets>.vt-sc-native-column{grid-row:span 2;display:flex;flex-direction:column;gap:12px;min-width:0}.vt-sc-native-column>.vt-wp-panel{margin:0;min-width:0;overflow:auto}@media(max-width:900px){.vt-sc-widgets{grid-template-columns:1fr;grid-template-rows:none}.vt-sc-widgets>.vt-sc-native-column{grid-row:auto}}.vt-sc-panel-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}.vt-sc-widget .vt-sc-panel-head h4{margin:0;min-width:0;flex:1;overflow-wrap:anywhere}.vt-sc-panel-head .vt-sc-widget-controls{margin:0;flex:0 0 auto}.vt-dbs-comment-bulk .vt-btn{border-radius:4px;padding:7px 12px;font-weight:600}.vt-dbs-comment-bulk .vt-btn.primary{background:var(--blue);border-color:var(--blue);color:#fff}.vt-dbs-comment-bulk .vt-btn.danger{background:#b91c1c;border-color:#b91c1c;color:#fff}.vt-dbs-comment-bulk .vt-btn:disabled{opacity:.45}.vt-scan-action{display:inline-flex!important;align-items:center;justify-content:center;gap:7px;min-width:100px;border-radius:4px}.vt-scan-action[aria-busy="true"]{cursor:progress;background:#e8f0ff!important;border-color:#94b7eb!important;color:#2158a8!important;opacity:1}.vt-sc-widget{background:#fff;border:1px solid var(--border);border-radius:7px;padding:13px;min-width:0;overflow:auto}.vt-sc-result.busy{height:160px;overflow:auto;overflow-wrap:anywhere}.vt-sc-widget h4{display:flex;align-items:center;gap:6px;margin:0 0 10px;font-size:15px}.vt-sc-widget .vt-fs-head{font-size:12px}.vt-sc-widget .vt-fs-head>strong{display:none}.vt-sc-widget .vt-fs-tbl td:last-child{white-space:normal}.vt-sc-widget-controls{margin-bottom:10px}

.vt-fs-tools{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:0 0 10px;font-size:12px;font-weight:600}
.vt-fs-tools .hint{font-weight:400}
.vt-fs-n{background:var(--red);color:#fff;border-radius:8px;padding:0 5px;font-size:10px;font-weight:700}
.vt-scanbar{display:inline-flex;border:1px solid var(--border);border-radius:5px;overflow:hidden;vertical-align:middle;margin-right:6px}
.vt-sbtn{padding:4px 9px;border:0;border-left:1px solid var(--border);background:var(--gray-bg);color:#374151;font-size:11px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:4px;white-space:nowrap}
.vt-sbtn:first-child{border-left:0}
.vt-sbtn:disabled{cursor:not-allowed;color:#6b7280;background:#f3f4f6}
.vt-sbtn:not(:disabled):hover{color:var(--blue);background:var(--blue-bg)}
.vt-sbtn.open{color:var(--blue);background:var(--blue-bg);box-shadow:inset 0 -2px 0 var(--blue)}
.vt-sbtn .n{background:var(--red);color:#fff;border-radius:8px;padding:0 5px;font-size:10px}
.vt-sbtn .ok{color:var(--green,#16a34a)}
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
.vt-geoip{font-size:11px;color:var(--muted);margin-left:3px;white-space:nowrap}
.vt-geoflag{width:16px;height:12px;vertical-align:-1px;border-radius:2px;box-shadow:0 0 0 1px rgba(0,0,0,.12);object-fit:cover}
.vt-trust{font-size:10px;font-weight:700;padding:1px 4px;border-radius:3px;margin-left:3px;white-space:nowrap;vertical-align:middle}
.vt-trust.ok{background:#dcfce7;color:#15803d;border:1px solid #bbf7d0}
.vt-trust.cloudflare{background:#fff0df;color:#a34b08;border:1px solid #f5c99d}
.vt-trust.warn{background:#fef9c3;color:#a16207;border:1px solid #fde68a}
.vt-fs-bar{height:6px;border-radius:3px;margin-top:8px;background:repeating-linear-gradient(45deg,var(--blue) 0 10px,#93c5fd 10px 20px);background-size:28px 28px;animation:vtFsMove 1s linear infinite;opacity:.8}
.vt-fs-prog{height:8px;border-radius:4px;margin-top:8px;background:#e2e8f0;overflow:hidden}
.vt-fs-prog>div{height:100%;background:var(--blue);border-radius:4px;transition:width .8s ease}
.vt-fs-bar.wait{background:repeating-linear-gradient(45deg,#cbd5e1 0 10px,#e2e8f0 10px 20px);background-size:28px 28px}
@keyframes vtFsMove{to{background-position:28px 0}}
.vt-fs .bad{color:var(--red);font-weight:600}
.vt-fs .good{color:var(--green,#16a34a);font-weight:600}
.vt-fs-tbl{width:100%;border-collapse:collapse;margin-top:8px;font-size:12px;background:var(--surface)}
.vt-fs-tbl th,.vt-fs-tbl td{text-align:left;padding:5px 8px;border:1px solid var(--border);vertical-align:top}
.vt-fs-tbl th{font-size:11px;color:var(--muted);font-weight:600}
.vt-fs-tbl td:first-child{font-family:ui-monospace,Consolas,monospace;word-break:break-all}
.vt-fs-tbl td:last-child{color:var(--red);white-space:nowrap}
.vt-fs-tbl tr.handled td{color:var(--muted)!important;text-decoration:line-through}
.vt-fs-tbl td.vt-fa-sig{color:var(--red)}.vt-fs-tbl td.vt-fa-cell{color:#202020;white-space:nowrap}.vt-fs-tbl tr.handled td.vt-fa-cell{text-decoration:none}.vt-fs-tbl tr.vt-fa-row td{background:#f8fafc;color:#202020;font-family:inherit;word-break:normal;white-space:normal}.vt-fa-done{color:var(--green,#16a34a);font-weight:600}.vt-fa-diff{max-height:260px;overflow:auto;margin:6px 0;padding:8px;border:1px solid var(--border);border-radius:4px;background:#fff;font-size:11px;line-height:1.45;white-space:pre-wrap;word-break:break-all}.vt-fa-diff .del,.vt-fa-q .del{color:#b91c1c;background:#fee2e2}.vt-fa-diff .add{color:#15803d;background:#dcfce7}.vt-fa-diff .hunk{color:#6b21a8}.vt-fa-q{margin:4px 0 8px;font-size:12px;color:#202020}.vt-fa-q.ok{color:#15803d}.vt-fa-q.err{color:#b91c1c}.vt-fa-bulk{margin:8px 0 0;font-size:12px}
.vt-sc-sub{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;margin:14px 0 2px}
.vt-sc-sub:first-child{margin-top:0}
.vt-sc-row{display:flex;align-items:center;gap:12px;padding:9px 0;border-top:1px solid var(--border)}
.vt-sc-row:first-child{border-top:0}
.vt-sc-row .vt-sc-name{font-weight:700;min-width:80px}
.vt-sc-row .vt-sc-info{flex:1;font-size:12px;color:var(--muted);overflow-wrap:anywhere}
.vt-sc-row.missing .vt-sc-name{color:var(--muted)}
.vt-sw{position:relative;width:36px;height:20px;flex:none}
.vt-sw input{opacity:0;width:0;height:0;position:absolute}
.vt-sw span{position:absolute;inset:0;border-radius:20px;background:#cbd5e1;cursor:pointer;transition:.15s}
.vt-sw span:before{content:"";position:absolute;width:16px;height:16px;left:2px;top:2px;border-radius:50%;background:#fff;transition:.15s}
.vt-sw input:checked+span{background:#16a34a}
.vt-sw input:checked+span:before{transform:translateX(16px)}
.vt-sw input:disabled+span{opacity:.45;cursor:not-allowed}
.vt-fs-note{color:var(--muted);font-size:11.5px;margin-top:6px;line-height:1.45}
.vt-rel{margin-top:4px}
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
.vt-orphan{font-size:11.5px;color:var(--muted);margin-top:4px;line-height:1.45}
.vt-orphan code{font-size:11px}
.vt-orphan-kind{font-size:11px;margin-top:1px}
.vt-orphan-kind.free{color:#15803d}
.vt-orphan-kind.part{color:#b45309}
.vt-orphan-kind.live{color:#b91c1c;font-weight:600}
.vt-orph-bar{display:flex;align-items:center;gap:10px;margin:0 0 10px;flex-wrap:wrap}
.vt-orph-q{width:340px;max-width:100%;padding:6px 9px;border:1px solid var(--border);border-radius:6px;font-size:13px;background:var(--surface);color:var(--text)}
/* Keep the action column inside the card; scroll only on narrow screens. */
#vt-rel .vt-tbl-wrap{overflow-x:auto}
.vt-orph-tbl{table-layout:fixed;width:100%;min-width:800px}
.vt-orph-tbl th,.vt-orph-tbl td{min-width:0;white-space:normal;overflow-wrap:anywhere;vertical-align:top;padding:9px 8px}
.vt-orph-tbl th:first-child{width:24%}
.vt-orph-tbl th:nth-child(2){width:23%}
.vt-orph-tbl th:nth-child(3){width:6%}
.vt-orph-tbl th:nth-child(4){width:8%}
.vt-orph-tbl th:nth-child(5){width:12%}
.vt-orph-tbl th:nth-child(6){width:11%}
.vt-orph-tbl th:nth-child(7){width:16%}
.vt-orph-tbl .num{text-align:right;font-variant-numeric:tabular-nums}
.vt-orph-tbl .vt-orph-act{text-align:right}
.vt-orph-tbl td.vt-orph-act .vt-orph-btns{display:flex;flex-direction:column;align-items:stretch;gap:4px;min-width:0}
.vt-orph-tbl td.vt-orph-act .vt-row-btn{margin:0;text-align:center;white-space:normal;overflow-wrap:anywhere}
.vt-clam{font-size:12px;line-height:1.4}
.vt-clam.ok{color:#15803d}.vt-clam.bad{color:#b91c1c;font-weight:600}.vt-clam.none{color:var(--muted)}
.vt-clam small{display:block;font-weight:400;color:var(--muted);font-size:11px}
a.vt-row-btn{text-decoration:none;display:inline-block;margin-right:4px}
#vt-tbody-rel .vt-row-btn{margin-left:4px}
.vt-rel h3{font-size:15px;margin:0 0 6px;display:flex;align-items:center;gap:8px}
.vt-rel .vt-rel-cnt{font-size:12px;font-weight:600;background:var(--gray-bg);border:1px solid var(--border);border-radius:10px;padding:1px 8px;color:var(--muted)}
.vt-rel .hint{font-size:12.5px;line-height:1.5;margin:0 0 10px;max-width:900px}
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
/* Access log security stats */
.vt-ls-cards{display:flex;flex-wrap:wrap;gap:12px;margin-top:10px;align-items:flex-start}.vt-ls-side{flex:1 1 280px;min-width:0;display:flex;flex-direction:column;gap:12px}.vt-ls-side>.vt-ls-card{flex:0 0 auto;box-sizing:border-box;width:100%}.vt-ls-card{flex:1 1 280px;min-width:0;max-width:100%;border:1px solid var(--border);border-radius:6px;padding:12px;background:transparent}.vt-ls-card h4{font-size:14px;margin:0 0 12px}.vt-ls-card p{font-size:12px;line-height:1.6;margin:8px 0}.vt-ls-key{display:flex;align-items:center;justify-content:space-between;gap:8px}.vt-ls-key>div:first-child{min-width:0}.vt-ls-card .vt-ls-val.vt-ls-secondary{margin-top:12px;color:var(--text)}.vt-ls-key strong{font-size:13px}.vt-ls-val{font-size:30px;font-weight:700;line-height:1.25;margin-bottom:5px;font-variant-numeric:tabular-nums}.vt-ls-card.danger{border-top:3px solid #c1322c}.vt-ls-card.warn{border-top:3px solid #c68100}.vt-ls-card.danger .vt-ls-val{color:#ad201d}.vt-ls-card.warn .vt-ls-val{color:#8a5900}
.vt-ls-alert{box-sizing:border-box;width:100%;min-width:0;background:#f8fafc;border:1px solid #cbd5e1;border-left:4px solid #667788;border-radius:6px;padding:16px 18px;margin:0 0 18px}.vt-ls-alert strong{font-size:16px;line-height:1.4;display:block;margin-bottom:10px}.vt-ls-alert .vt-review-count{margin-top:10px}.vt-ls-alert small{display:block;font-size:13px;margin:0;line-height:1.65}.vt-ls-alert.danger,.vt-ls-alert.warn{border:8px solid #fff;background:#b45309;color:#fff;outline:1px solid #fed7aa;border-radius:10px}.vt-ls-alert.danger .vt-review-count,.vt-ls-alert.danger strong,.vt-ls-alert.danger small,.vt-ls-alert.danger .vt-ls-alert-period{color:#fff}.vt-ls-alert.danger .vt-review-circle{outline:1px solid #fff}@media(max-width:760px){.vt-ls-alert{width:100%}}.vt-ls-alert.warn{border-color:#fff}.vt-ls-alert.danger strong{color:#fff}.vt-ls-alert.warn strong,.vt-ls-alert.warn small,.vt-ls-alert.warn .vt-review-count{color:#fff}.vt-ls-alert-heading{display:flex;align-items:center;gap:12px;margin-bottom:10px}.vt-ls-alert .vt-ls-alert-heading strong{margin:0}.vt-ls-warning-shield{width:32px;height:36px;flex-shrink:0}.vt-ls-alert-period{display:block;margin-top:12px;font-size:11px;opacity:.85}
@keyframes vtLsNeedleSettle{0%{transform:rotate(var(--needle-start))}65%{transform:rotate(var(--needle-over))}80%{transform:rotate(var(--needle-under))}91%{transform:rotate(var(--needle-settle))}100%{transform:rotate(var(--needle-end))}}
@keyframes vtLsNeedleEndStop{0%{transform:rotate(var(--needle-start));animation-timing-function:cubic-bezier(.55,0,1,.55)}56%{transform:rotate(var(--needle-end));animation-timing-function:ease-out}70%{transform:rotate(calc(var(--needle-end) + var(--needle-rebound) * 9deg));animation-timing-function:ease-in}82%{transform:rotate(var(--needle-end));animation-timing-function:ease-out}89%{transform:rotate(calc(var(--needle-end) + var(--needle-rebound) * 3deg));animation-timing-function:ease-in}95%{transform:rotate(var(--needle-end));animation-timing-function:ease-out}98%{transform:rotate(calc(var(--needle-end) + var(--needle-rebound) * .8deg));animation-timing-function:ease-in}100%{transform:rotate(var(--needle-end))}}
@keyframes vtLsEaseOutBounce{0%{transform:rotate(var(--needle-start));animation-timing-function:cubic-bezier(.5,0,1,.65)}52%{transform:rotate(var(--needle-end));animation-timing-function:ease-out}65%{transform:rotate(calc(var(--needle-end) - clamp(0deg,calc((var(--needle-end) - var(--needle-start)) * .08),6.666667deg)));animation-timing-function:ease-in}76%{transform:rotate(var(--needle-end));animation-timing-function:ease-out}84%{transform:rotate(calc(var(--needle-end) - clamp(0deg,calc((var(--needle-end) - var(--needle-start)) * .024),2.0deg)));animation-timing-function:ease-in}91%{transform:rotate(var(--needle-end));animation-timing-function:ease-out}96%{transform:rotate(calc(var(--needle-end) - clamp(0deg,calc((var(--needle-end) - var(--needle-start)) * .0064),0.533333deg)));animation-timing-function:ease-in}100%{transform:rotate(var(--needle-end))}}
@keyframes vtLsEaseOutElastic{0%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.00000000),225deg))}1%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.08735602),225deg))}2%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.20471249),225deg))}3%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.34287401),225deg))}4%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.49289383),225deg))}5%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.64644661),225deg))}6%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.79612482),225deg))}7%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.93565518),225deg))}8%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.06003584),225deg))}9%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.16559811),225deg))}10%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.25000000),225deg))}11%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.31216047),225deg))}12%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.35214510),225deg))}13%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.37101474),225deg))}14%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.37064863),225deg))}15%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.35355339),225deg))}16%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.32266837),225deg))}17%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.28117660),225deg))}18%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.23232912),225deg))}19%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.17928911),225deg))}20%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.12500000),225deg))}21%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.07208076),225deg))}22%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.02274933),225deg))}23%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.97877413),225deg))}24%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.94145223),225deg))}25%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.91161165),225deg))}26%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.88963461),225deg))}27%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.87549791),225deg))}28%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.86882648),225deg))}29%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.86895592),225deg))}30%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.87500000),225deg))}31%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.88591950),225deg))}32%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.90058906),225deg))}33%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.91785925),225deg))}34%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.93661173),225deg))}35%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.95580583),225deg))}36%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.97451560),225deg))}37%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99195690),225deg))}38%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00750448),225deg))}39%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.02069976),225deg))}40%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.03125000),225deg))}41%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.03902006),225deg))}42%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.04401814),225deg))}43%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.04637684),225deg))}44%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.04633108),225deg))}45%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.04419417),225deg))}46%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.04033355),225deg))}47%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.03514707),225deg))}48%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.02904114),225deg))}49%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.02241114),225deg))}50%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.01562500),225deg))}51%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00901010),225deg))}52%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00284367),225deg))}53%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99734677),225deg))}54%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99268153),225deg))}55%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98895146),225deg))}56%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98620433),225deg))}57%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98443724),225deg))}58%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98360331),225deg))}59%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98361949),225deg))}60%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98437500),225deg))}61%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98573994),225deg))}62%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98757363),225deg))}63%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.98973241),225deg))}64%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99207647),225deg))}65%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99447573),225deg))}66%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99681445),225deg))}67%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99899461),225deg))}68%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00093806),225deg))}69%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00258747),225deg))}70%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00390625),225deg))}71%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00487751),225deg))}72%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00550227),225deg))}73%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00579711),225deg))}74%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00579138),225deg))}75%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00552427),225deg))}76%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00504169),225deg))}77%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00439338),225deg))}78%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00363014),225deg))}79%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00280139),225deg))}80%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00195312),225deg))}81%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00112626),225deg))}82%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00035546),225deg))}83%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99966835),225deg))}84%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99908519),225deg))}85%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99861893),225deg))}86%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99827554),225deg))}87%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99805465),225deg))}88%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99795041),225deg))}89%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99795244),225deg))}90%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99804688),225deg))}91%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99821749),225deg))}92%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99844670),225deg))}93%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99871655),225deg))}94%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99900956),225deg))}95%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99930947),225deg))}96%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99960181),225deg))}97%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 0.99987433),225deg))}98%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00011726),225deg))}99%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00032343),225deg))}100%{transform:rotate(clamp(-45deg,calc(var(--needle-start) + (var(--needle-end) - var(--needle-start)) * 1.00000000),225deg))}}
.vt-ls-needle-hit{fill:none;stroke:transparent;stroke-width:20;stroke-linecap:round;pointer-events:stroke;cursor:default}.vt-ls-pointer-tip,.vt-ls-counterweight{pointer-events:none;stroke:#1a1d23;stroke-width:2px;stroke-linejoin:round;vector-effect:non-scaling-stroke}
.vt-ls-needle-motion{transform-box:view-box;transform-origin:110px 110px;transform:rotate(var(--needle-end));animation:var(--needle-animation,vtLsNeedleSettle) var(--needle-duration,1.15s) var(--needle-easing,ease-out) both}
@media(prefers-reduced-motion:reduce){.vt-ls-needle-motion{animation:none}}
.vt-ls-card h4>.vt-ls-period{display:block;width:fit-content;margin:6px 0 0;padding:3px 7px;border:1px solid var(--border);border-radius:4px;font-size:13px;font-weight:700;color:var(--heading)}.vt-ls-traffic{display:flex;flex-wrap:wrap;gap:12px 24px;margin:12px 0;padding:10px 0;border-top:1px solid var(--border);border-bottom:1px solid var(--border)}.vt-ls-traffic b{display:block;font-size:23px;line-height:1.3;font-variant-numeric:tabular-nums}.vt-ls-traffic span{font-size:12px}.vt-ls-period{display:inline-block;font-size:10px;font-weight:500;white-space:nowrap;margin-left:4px;color:var(--muted)}.vt-ls-ipbox{max-width:100%;overflow-x:hidden;margin-top:12px}.vt-ls-ipbox summary,.vt-ls-comments summary,.vt-ls-users summary,.vt-ls-spam summary{cursor:pointer;font-size:12px;font-weight:600}.vt-ls-ipbox table{width:100%;table-layout:fixed;border-collapse:collapse;margin-top:7px}.vt-ls-ipbox th,.vt-ls-ipbox td{padding:4px;font-size:11px;text-align:left;white-space:nowrap;word-break:normal;overflow-wrap:normal}.vt-ls-ipbox th:last-child,.vt-ls-ipbox td:last-child{text-align:right;width:65px;vertical-align:top;font-weight:700}.vt-ls-ip-address{display:block;white-space:nowrap;overflow-x:auto;max-width:100%}.vt-ls-ip-meta{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%;margin-top:3px}.vt-ls-ban{display:inline-block;font-size:10px;color:#8a5900;margin-top:3px;white-space:normal}
.vt-ls-ban.mine{color:#b42318;font-weight:600}
.vt-ls-ban-tool{margin:6px 0 0}
.vt-ls-banbtn{margin-left:8px;vertical-align:middle}.vt-ls-banbtn.armed{background:var(--blue);color:#fff}
.vt-ls-ban-note{font-size:10px!important;line-height:1.5!important}.vt-ls-user-badges{display:flex;flex-wrap:wrap;gap:4px;margin-top:5px}.vt-ls-user-badges>span{display:inline-flex;align-items:baseline;gap:4px;max-width:100%;overflow-wrap:anywhere;white-space:normal;padding:3px 7px;border:1px solid var(--border);border-radius:4px;font-size:12px;background:var(--surface)}
.vt-ls-user-badges>span b{font-weight:700;color:var(--heading);font-family:ui-monospace,SFMono-Regular,Consolas,monospace}
.vt-ls-user-badges>span small{font-size:11px;color:var(--muted)}
.vt-ls-cloud{display:flex;flex-wrap:wrap;align-items:baseline;justify-content:center;gap:4px 14px;margin:10px 0;padding:12px 14px;border:1px solid var(--border);border-radius:6px;background:#fffafa;line-height:1.15}
.vt-ls-cloud>span{font-weight:700;color:#9f1d1d;font-family:ui-monospace,SFMono-Regular,Consolas,monospace;overflow-wrap:anywhere;cursor:default}
.vt-ls-cloud>span small{font-size:10px;font-weight:600;color:var(--muted);margin-left:2px;vertical-align:super;font-family:inherit}
.vt-ls-rescan{display:flex;align-items:center;justify-content:flex-end;gap:10px;margin:-4px 0 8px}.vt-ls-users{margin-top:10px;font-size:12px}.vt-ls-spam{border-top:1px solid var(--border);padding-top:10px;margin-top:10px;font-size:12px}.vt-ls-comments{margin-top:12px}.vt-ls-comment{padding:8px 0;border-bottom:1px solid var(--border);overflow-wrap:anywhere}.vt-ls-counts{margin:0}.vt-ls-counts>div{display:flex;justify-content:space-between;gap:12px;align-items:baseline;border-bottom:1px solid var(--border);padding:8px 0}.vt-ls-counts dt{font-size:12px;line-height:1.5}.vt-ls-counts dd{margin:0;font-size:20px;font-weight:700;font-variant-numeric:tabular-nums}
.vt-ls-meter-wrap{flex:0 0 110px;min-width:0;display:flex;flex-direction:column;align-items:center;background:transparent;padding:0}.vt-ls-meter-wrap{cursor:default;border-radius:8px}.vt-ls-meter-wrap:focus-visible{outline:2px solid var(--blue);outline-offset:4px}.vt-ls-meter-wrap svg{display:block;width:110px;max-width:100%;height:auto;overflow:visible}.vt-ls-meter-title{font-size:11px;font-weight:600;line-height:1.4;text-align:center;margin-top:3px}.vt-ls-meter-reading{font-size:16px;font-weight:700;line-height:1.4;text-align:center;margin-top:3px}.vt-ls-meter-reading small{font-size:10px;font-weight:500;margin-left:4px}.vt-ls-meter-sub{font-size:11px;line-height:1.4;color:var(--muted);margin-top:3px;text-align:center}

.vt-sh-row{display:flex;align-items:center;gap:12px;padding:6px 2px;border-bottom:1px solid var(--border);font-size:12.5px;flex-wrap:wrap}
.vt-sh-row:last-child{border-bottom:none}
.vt-act-ip{margin-left:auto;font-size:12px;white-space:nowrap}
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
#vtpanel-settings{max-width:1080px}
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
.vt-pwcfg-opts{display:flex;flex-direction:column;gap:2px;margin-top:10px}
.vt-pwcfg-tag{display:inline-block;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;padding:1px 6px;border-radius:4px;background:#dcfce7;color:#166534;vertical-align:1px}
.vt-pwcfg-tag.paid{background:#e0e7ff;color:#3730a3}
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
.vt-other-intervals{border:1px solid var(--border);border-radius:8px;padding:16px;margin-top:20px;max-width:760px}.vt-other-intervals h3{margin:0 0 14px}.vt-other-intervals .hint{margin-top:8px}
.vt-cron-interval-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}#vt-cron-card .vt-cron-heading{margin:0;padding:0;border:0}.vt-cron-heading{margin:24px 0 0;padding-top:16px;border-top:1px solid var(--border)}.vt-cron-site.minute-alt{background:#efefef;color:#1f2937}.vt-cron-site.minute-alt time{color:#4b5563}
.vt-cache-settings{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px;align-items:start;margin-top:20px}.vt-cache-controls{display:flex;flex-direction:column;gap:20px;min-width:0}.vt-cache-settings .vt-field{margin:0;min-width:0}.vt-cache-settings .vt-cron-forecast{margin-top:0;min-width:0}.vt-cron-time-layout{display:grid;grid-template-columns:minmax(90px,0.8fr) minmax(0,1.2fr);gap:12px;align-items:start}.vt-cron-sites{margin-top:0;min-width:0}.vt-cron-sites-list{max-height:420px;overflow:auto;margin-top:8px}.vt-cron-site{display:grid;grid-template-columns:65px minmax(0,1fr);gap:8px;padding:4px 0;border-bottom:1px solid var(--border);font-size:12px}.vt-cron-site time{font-variant-numeric:tabular-nums;color:var(--muted)}.vt-cron-site span{overflow-wrap:anywhere}.vt-cron-domain{display:flex;align-items:baseline;gap:6px;min-width:0}.vt-cron-status{display:inline-block;flex:0 0 8px;width:8px;height:8px;border-radius:50%;background:#9ca3af}.vt-cron-status.infected{background:#dc2626}.vt-cron-status.suspicious{background:#eab308}.vt-cron-status.clean{background:#16a34a}
.vt-cache-controls label .vt-badge{text-transform:uppercase;vertical-align:middle;margin-bottom:3px}
.vt-cache-slider{display:flex;align-items:center;gap:12px}.vt-cache-slider input[type=range]{width:100%;min-width:0;accent-color:var(--blue);cursor:pointer}.vt-cache-slider output{min-width:8ch;white-space:nowrap;font-weight:700;font-variant-numeric:tabular-nums}.vt-cron-forecast{margin-top:14px;padding:12px;background:var(--bg);border:1px solid var(--border);border-radius:6px}.vt-cron-forecast strong{font-size:16px}.vt-cron-forecast .hint{display:block;margin-top:5px}@media(max-width:700px){.vt-cache-settings{grid-template-columns:minmax(0,1fr);gap:20px}}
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
#vtpanel-settings .vt-sc-row{flex-wrap:wrap;padding:14px 0}
#vtpanel-settings .vt-sc-info{flex:1;min-width:220px}
#vtpanel-settings input:focus-visible{outline:2px solid var(--blue);outline-offset:2px}
@media(max-width:850px){.vt-settings-numbers .vt-field{grid-column:span 4}}
@media(max-width:560px){.vt-settings-numbers .vt-field{grid-column:span 6}}
/* ── Tools tab ───────────────────────────────────────────────── */
/* Badge on tab label */
.vt-tab-badge{display:inline-flex;align-items:center;justify-content:center;min-width:17px;height:17px;border-radius:9px;background:var(--red);color:#fff;font-size:10px;font-weight:800;padding:0 4px;margin-left:5px;vertical-align:-2px;line-height:17px}
/* Tool cards grid: responsive, 240 px minimum per card */
.vt-tools-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px;margin-bottom:24px}
.vt-ls-banbtn.busy{opacity:.85;cursor:progress;display:inline-flex;align-items:center;gap:5px}
.vt-lsc-bulk-progress{margin-top:8px;color:var(--text);font-size:13px;line-height:1.5;opacity:1}.vt-lsc-bulk-progress strong{display:block}.vt-lsc-tbl{width:100%;font-size:13px}.vt-lsc-row{cursor:pointer}.vt-lsc-row:hover td{background:var(--gray-bg)}.vt-lsc-row.open td{background:var(--blue-bg)}
.vt-vs-hero{display:flex;align-items:center;gap:16px;padding-bottom:14px;border-bottom:1px solid var(--border)}
.vt-vs-logo{flex:none;width:64px;height:64px;border-radius:16px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,#8b5cf6,#6d28d9 60%,#4c1d95);box-shadow:0 6px 18px rgba(109,40,217,.35)}
.vt-vs-title{flex:1;min-width:0}.vt-vs-title h3{margin:0 0 4px;padding:0;border:0;font-size:19px}
.vt-vs-title span{font-size:13px;color:var(--muted);line-height:1.5}
.vt-vs-state{flex:none;display:flex;flex-direction:column;align-items:flex-end;gap:4px;font-size:12px;color:var(--muted)}
.vt-vs-pill{display:inline-flex;align-items:center;gap:6px;padding:4px 11px;border-radius:999px;font-size:12px;font-weight:700;white-space:nowrap;border:1px solid}
.vt-vs-pill i{width:8px;height:8px;border-radius:50%;background:currentColor}
.vt-vs-pill.run{color:#5b21b6;background:#ede9fe;border-color:#c4b5fd}.vt-vs-pill.run i{animation:vtNatPulse 1.6s ease-in-out infinite}
.vt-vs-pill.pause{color:#92400e;background:#fef3c7;border-color:#fcd34d}
.vt-vs-pill.idle{color:#475569;background:#f1f5f9;border-color:#e2e8f0}
.vt-vs-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;margin-top:14px;border:1px solid var(--border);border-radius:10px;background:#fafbff}
.vt-vs-actions{display:flex;flex-wrap:wrap;align-items:center;gap:6px}
.vt-vs-sep{width:1px;height:24px;background:var(--border);margin:0 4px}
.vt-vs-ctl.danger{color:var(--red)}.vt-vs-ctl:disabled{opacity:.4;cursor:not-allowed}
.vt-vs-tune{display:flex;flex-wrap:wrap;align-items:center;gap:16px}
.vt-vs-cpu,.vt-vs-conc{display:inline-flex;align-items:center;gap:8px;font-size:12.5px;font-weight:600;color:var(--heading)}
.vt-vs-cpu input[type=range]{width:160px;accent-color:#7c3aed}
.vt-vs-cpu output{min-width:40px;font-variant-numeric:tabular-nums;color:#6d28d9;font-weight:700}
.vt-wp-why{margin-top:3px;font-size:11.5px;color:var(--muted);font-family:inherit;white-space:normal}
.vt-wp-acts{white-space:nowrap}
.vt-q-busy{display:inline-block;font-size:17px;line-height:1;animation:vtQBusy 2s ease-in-out infinite}
@keyframes vtQBusy{0%,40%{transform:rotate(0)}50%,90%{transform:rotate(180deg)}100%{transform:rotate(360deg)}}
@media(prefers-reduced-motion:reduce){.vt-q-busy{animation:none}}
.vt-q-more{padding:8px 12px;font-size:12px;color:var(--muted);border-top:1px dashed var(--border)}
.vt-vs-widgets{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:14px;align-items:start}
.vt-vs-wcol{display:flex;flex-direction:column;gap:14px;min-width:0}
.vt-vs-wcol>*{margin:0!important}
.vt-vs-limiter{margin-top:6px;font-size:11.5px;color:var(--muted)}.vt-vs-limiter b{color:#5b21b6}
.vt-vs-conc select{padding:4px 8px;border:1px solid #cbd5e1;border-radius:6px}
.vt-vs-tbl{width:100%;font-size:13px;margin-top:8px}
.vt-vs-tbl th{white-space:nowrap;text-align:left}.vt-vs-tbl td{vertical-align:middle;text-align:left}
.vt-vs-tbl th .vt-lsc-sort{text-align:left;justify-content:flex-start;padding-left:0}
/* Status takes all free width (long file names); the other columns only what they need */
.vt-vs-tbl th,.vt-vs-tbl td{width:1%;white-space:nowrap}
.vt-vs-tbl th:nth-child(3),.vt-vs-tbl td:nth-child(3){width:auto;white-space:normal}
.vt-vs-row{cursor:pointer}.vt-vs-row:hover td{background:var(--gray-bg,#f8fafc)}.vt-vs-row.open td{background:#f5f3ff}
.vt-vs-dom{font-weight:600;color:var(--blue)}
.vt-vs-st{display:inline-flex;align-items:center;gap:5px;padding:2px 9px;border-radius:999px;font-size:11.5px;font-weight:700;white-space:nowrap;border:1px solid}
.vt-vs-st.infected{color:#991b1b;background:#fee2e2;border-color:#fca5a5}
.vt-vs-st.clean{color:#166534;background:#dcfce7;border-color:#86efac}
.vt-vs-st.partial{color:#92400e;background:#fef3c7;border-color:#fcd34d}
.vt-vs-st.busy{color:#5b21b6;background:#ede9fe;border-color:#c4b5fd}
.vt-vs-st.none{color:#475569;background:#f1f5f9;border-color:#e2e8f0}
.vt-vs-st.error{color:#991b1b;background:#fff;border-color:#fca5a5}
.vt-vs-prog{display:inline-block;width:120px;height:21px;border-radius:999px;background:#ede9fe;border:1px solid #c4b5fd;box-sizing:border-box;overflow:hidden;vertical-align:middle;margin-left:6px}
.vt-vs-prog i{display:block;height:100%;background:#7c3aed;transition:width .4s}
.vt-vs-n{font-weight:700;font-variant-numeric:tabular-nums}.vt-vs-n.bad{color:var(--red)}
.vt-vs-num{font-variant-numeric:tabular-nums;color:var(--muted)}
.vt-vs-panel>td{padding:0 0 12px!important;background:#fff}
.vt-vs-detail{border:1px solid #ddd6fe;border-left:4px solid #7c3aed;border-radius:8px;padding:12px 14px;margin:2px 4px 0;background:#fff}
.vt-vs-cur{display:block;max-width:none;font-size:11px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.vt-lsc-caret{display:inline-block;width:12px;color:var(--muted)}.vt-lsc-sort{background:none;border:0;padding:0;font:inherit;font-weight:600;color:inherit;cursor:pointer}
.vt-lsc-num{font-variant-numeric:tabular-nums;font-weight:600}.vt-lsc-num.warn{color:#b45309}.vt-lsc-num.danger{color:var(--red)}.vt-lsc-panel>td{padding:0 0 10px!important;background:var(--surface)}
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
.vt-tool-badge.gray{background:var(--gray-bg);color:var(--gray);border:1px solid var(--border)}
.vt-tool-badge.blue{background:var(--blue-bg);color:var(--blue);border:1px solid var(--blue-border)}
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
#vtool-orphan>.vt-card{max-width:none}
.vt-tool-host::after{content:"";display:block;clear:both}
.vt-tool-host>h3{display:flow-root}
#vt-pw-list,.vt-tool-host .vt-tbl-wrap,#vt-vnd-box,#vt-log-pre,#vt-aw-box .vt-aw-toolbar~*{clear:left}
@media(max-width:800px){.vt-tool-hero,.vt-tool-hero svg{width:4em;height:4em}}
#vtool-dbscan .vt-tool-hero,#vtool-dbscan .vt-tool-hero svg{width:4em;height:4em}
@media(max-width:800px){#vtool-dbscan .vt-tool-hero,#vtool-dbscan .vt-tool-hero svg{width:2em;height:2em}}
#vtool-dbscan>.vt-card.vt-tool-host{display:grid;grid-template-columns:4em minmax(0,1fr);column-gap:12px;align-items:start}
#vtool-dbscan .vt-tool-hero{float:none;margin:0;grid-column:1;grid-row:1}
#vtool-dbscan>.vt-tool-host>h3{grid-column:2;grid-row:1;align-self:center;display:flex}
#vtool-dbscan>.vt-tool-host>:not(.vt-tool-hero):not(h3){grid-column:1/-1;min-width:0}
#vtool-dbscan>.vt-tool-host::after{display:none}
@media(max-width:800px){#vtool-dbscan>.vt-card.vt-tool-host{grid-template-columns:2em minmax(0,1fr)}}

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
.vt-sc-row .vt-sc-name,.vt-provider .vt-radio strong,.vt-settings-title h3{display:inline-flex;align-items:center;gap:7px}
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
.vt-collapsible,.vt-wu-collapsible{margin-top:10px;background:#f1f3f5;border-radius:7px}
.vt-collapsible>summary,.vt-wu-collapsible>summary{cursor:pointer;font-size:13px;font-weight:600;padding:7px 10px;user-select:none;list-style:none;display:flex;align-items:center;gap:10px;background:#eceff2;border:1px solid #d5dbe2;border-radius:6px;transition:background .15s}
.vt-collapsible>summary:hover,.vt-wu-collapsible>summary:hover{background:#e9eef6}
.vt-collapsible[open]>summary,.vt-wu-collapsible[open]>summary{border-bottom-left-radius:0;border-bottom-right-radius:0;border-bottom-color:transparent}
.vt-collapsible>summary::-webkit-details-marker,.vt-wu-collapsible>summary::-webkit-details-marker{display:none}
/* A fixed square keeps the chevron's pivot at its geometric centre. */
.vt-collapsible>summary::before,.vt-wu-collapsible>summary::before,.vt-dbs-help>summary::before,.vt-dbs-approved-comment>summary::before,.vt-dbs-disclosure{content:'';display:inline-block;width:16px;height:16px;flex:0 0 16px;vertical-align:middle;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath d='M5 2 L11 8 L5 14' fill='none' stroke='%23475569' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") center/16px 16px no-repeat;transform:rotate(0deg);transform-origin:8px 8px;transform-box:border-box;transition:transform .2s ease-out}
.vt-dbs-disclosure{margin-right:7px;pointer-events:none}
.vt-dbs-help>summary{list-style:none;display:flex;align-items:center;gap:6px}.vt-dbs-help>summary::-webkit-details-marker{display:none}
.vt-dbs-help[open]>summary::before,.vt-dbs-approved-comment[open]>summary::before,[aria-expanded="true"]>.vt-dbs-disclosure{transform:rotate(90deg)}
@media(prefers-reduced-motion:reduce){.vt-collapsible>summary::before,.vt-wu-collapsible>summary::before,.vt-dbs-help>summary::before,.vt-dbs-approved-comment>summary::before,.vt-dbs-disclosure{transition:none}}

.vt-collapsible[open]>summary::before,.vt-wu-collapsible[open]>summary::before{transform:rotate(90deg)}
.vt-collapsible>:not(summary),.vt-wu-collapsible>:not(summary){border:1px solid var(--border);border-top:none;border-radius:0 0 6px 6px;padding:12px;background:#f1f3f5}
/* WordPress admin user scan */
.vt-wu-tbl{width:100%;border-collapse:collapse;font-size:12px;margin-top:4px}
.vt-wu-tbl th{text-align:left;padding:4px 8px;border-bottom:2px solid var(--border);font-weight:600;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.04em}
.vt-wu-tbl td{padding:5px 8px;border-bottom:1px solid var(--border);vertical-align:middle;white-space:nowrap}
.vt-wu-tbl td.wrap{white-space:normal}
.vt-wu-tbl tr:last-child td{border-bottom:none}
.vt-wu-pill{display:inline-block;padding:1px 6px;border-radius:999px;font-size:10px;font-weight:700;white-space:nowrap;cursor:help;margin-right:3px}
.vt-wu-pill.warn{background:#fef9c3;color:#854d0e;border:1px solid #fde047}
.vt-wu-pill.info{background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe}
.vt-wu-pill.bad{background:#fef2f2;color:#991b1b;border:1px solid #fca5a5}
.vt-wu-actions{display:flex;gap:5px;justify-content:flex-end}
.vt-wu-actions button{font-size:11px;padding:2px 8px;line-height:1.6}
.vt-wu-new-pass{font-family:monospace;font-size:11px;background:#f0fdf4;border:1px solid #86efac;color:#166534;padding:3px 8px;border-radius:5px;word-break:break-all}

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
  /* Score: hide the number, just show the bar */
  .vt-snum{display:none}
  /* Domain links: hide rarely-used icons, keep site link + VT */
  .vt-dlinks{gap:3px}
}
#vtool-dbscan>.vt-card{max-width:none;min-width:0}#vtool-dbscan .vt-tbl-wrap,.vt-dbs-coll .vt-tbl-wrap{overflow-x:auto}.vt-dbs-table td,.vt-dbs-table td:last-child,.vt-dbs-coll .vt-fs-tbl td{font-family:inherit;color:var(--text);white-space:normal;word-break:normal}.vt-dbs-hosts .bad{color:var(--red);font-weight:600}.vt-dbs-coll .vt-sc-result{min-width:0}
.vt-dbscanner-heading{display:flex;align-items:center;gap:8px}.vt-dbscanner-logo{object-fit:contain;flex-shrink:0}#vt-set-dbscanner .vt-dbscanner-logo{width:32px;height:32px}#vtool-dbscan .vt-dbscanner-logo{width:20px;height:20px}
.vt-btn.vt-dbs-trash,.vt-btn.vt-dbs-action{display:inline-flex;align-items:center;justify-content:center;box-sizing:border-box;width:72px;height:24px;padding:3px 6px;font-size:11px;line-height:1.2;white-space:nowrap;vertical-align:middle}.vt-dbs-trash svg{flex-shrink:0}
.vt-dbs-approved-row>td{padding:0!important;background:#dcfce7!important}.vt-dbs-approved-comment{border-left:3px solid #22c55e;background:#dcfce7;color:#166534}.vt-dbs-approved-comment>summary{display:flex;align-items:center;gap:8px;cursor:pointer;padding:7px 10px;white-space:nowrap;list-style:none}.vt-dbs-approved-comment>summary::-webkit-details-marker{display:none}.vt-dbs-approved-comment>summary strong{color:#166534}.vt-dbs-approved-excerpt{max-width:100ch;min-width:0;flex:1;overflow:hidden;text-overflow:ellipsis;font-size:12px}.vt-dbs-approved-more{font-size:11px;font-weight:600}.vt-dbs-approved-body{padding:8px;background:#f0fdf4;overflow:auto}.vt-dbs-approved-body table{width:100%;margin:0}.vt-dbs-approved-comment>summary .vt-sh-pill{flex-shrink:0}
.vt-dbs-url-summary{display:grid;grid-template-columns:minmax(160px,1fr) minmax(100px,.7fr) minmax(210px,1.5fr) minmax(90px,.6fr) auto;gap:12px;align-items:center}.vt-dbs-url-progress .vt-dbs-progress{margin:8px 0 0;padding:10px 0 0;background:transparent;border:0;border-top:1px solid #0002;border-radius:0}.vt-dbs-url-progress .vt-dbs-stage{background:transparent}.vt-dbs-url-cell{background:inherit!important}.vt-dbs-post-cleanup[hidden]{display:none}
.vt-dbs-slim{height:3px;width:100%;overflow:hidden;background:#0001;border-radius:2px}.vt-dbs-slim>span{display:block;height:100%;background:var(--blue);transition:width .25s}.vt-dbs-slim>span.busy{background-image:linear-gradient(110deg,transparent 25%,#ffffff66 50%,transparent 75%);background-size:120px 100%;animation:vt-dbs-flow 1.2s linear infinite}.vt-dbs-url-progress{margin-top:7px}.vt-q-database .vt-q-main{min-width:0;width:100%}.vt-q-database .vt-dbs-progress{margin:5px 0;padding:7px;font-size:11px}.vt-q-database .vt-dbs-stage{margin-top:7px}.vt-q-database .vt-dbs-progress-track{height:4px}.vt-dbs-filters .vt-fgroup[data-dbs-category="infected"]{--filter-color:#d03b3b}.vt-dbs-filters .vt-fgroup[data-dbs-category="suspicious"]{--filter-color:#d08a00}.vt-dbs-filters .vt-fgroup:is([data-dbs-category="clean"],[data-dbs-category="approved"]){--filter-color:#2f8f5b}.vt-dbs-filters .vt-fcaret{background:color-mix(in srgb,var(--filter-color,var(--surface)) 40%,transparent);border-color:var(--filter-color,var(--border));color:color-mix(in srgb,var(--filter-color,var(--muted)) 72%,#000)}.vt-dbs-filters .vt-fbtn.active+.vt-fcaret{background:var(--filter-color,var(--blue));border-color:var(--filter-color,var(--blue));color:#fff}@media(prefers-reduced-motion:reduce){.vt-dbs-slim>span{animation:none!important;transition:none}}
.vt-dbs-findings{border:1px solid #94a3b8;border-collapse:collapse;color:#111827}.vt-dbs-findings>thead>tr>th{background:#e2e8f0;color:#0f172a;border-bottom:2px solid #94a3b8;font-weight:700}.vt-dbs-findings>tbody>tr>td{padding:10px;border-bottom:1px solid #cbd5e1;vertical-align:top;background:#fff;color:#111827}.vt-dbs-findings>tbody>tr[data-dbs-severity="high"]>td{background:#efefef}.vt-dbs-findings>tbody>tr[data-dbs-severity="medium"]>td{background:#efefef}.vt-dbs-findings>tbody>tr[data-dbs-severity="high"]>td.vt-dbs-first{border-left:4px solid #b91c1c}.vt-dbs-findings>tbody>tr[data-dbs-severity="medium"]>td.vt-dbs-first{border-left:4px solid #b45309}.vt-dbs-findings .hint{color:#334155}.vt-dbs-findings .vt-dbs-excerpt{background:#fff;border:1px solid #cbd5e1;border-radius:4px;padding:8px;color:#111827;line-height:1.55}.vt-dbs-approved-body td{color:#14532d!important;background:#f0fdf4!important}
.vt-dbs-comment-bulk{display:flex;align-items:center;gap:12px;padding:8px 0}.vt-dbs-comment-bulk label{display:inline-flex;align-items:center;gap:5px}.vt-dbs-comment-select{width:18px!important;height:18px;margin:0;flex-shrink:0}
.vt-dbs-findings>thead>tr>th:nth-child(2),.vt-dbs-findings>tbody>tr>td:nth-child(2){min-width:230px;width:18%}.vt-dbs-source>strong{white-space:nowrap}.vt-dbs-source code{display:inline-block;white-space:nowrap;max-width:230px;overflow:hidden;text-overflow:ellipsis;vertical-align:bottom}.vt-dbs-source>div:not(.hint){white-space:nowrap;max-width:230px;overflow:hidden;text-overflow:ellipsis}.vt-dbs-findings>thead>tr>th:nth-child(3),.vt-dbs-findings>tbody>tr>td:nth-child(3){min-width:342px;width:38%}.vt-dbs-hit{background:#a71925;color:#fff;padding:1px 3px;border-radius:2px;font-weight:700}
.vt-dbs-cleanup{margin:12px 0;padding:12px;border:1px solid var(--border);border-radius:6px;background:#fff}.vt-dbs-cleanup-list{max-height:300px;overflow:auto;margin:10px 0;border:1px solid var(--border)}.vt-dbs-cleanup-list label{display:block;padding:8px;border-bottom:1px solid var(--border);overflow-wrap:anywhere}
.vt-dbs-table{min-width:620px;width:100%}.vt-dbs-actions,.vt-dbs-filters{display:flex;flex-wrap:wrap;gap:6px}.vt-dbs-filters .active{background:var(--blue-bg);color:var(--blue);border-color:var(--blue)}.vt-dbs-detail{padding:12px;background:var(--gray-bg)}.vt-dbs-excerpt{white-space:pre-wrap;overflow-wrap:anywhere;display:block;min-width:342px;max-width:836px}.vt-dbs-hosts{display:flex;flex-wrap:wrap;gap:8px 16px}.vt-dbs-result-head{display:flex;flex-wrap:wrap;align-items:center;gap:12px}
.vt-dbs-result-overview{display:grid;grid-template-columns:minmax(0,1fr) clamp(340px,34vw,420px);gap:20px;align-items:start}.vt-dbs-database-info{padding:10px 12px;border:1px solid #cbd5e1;border-radius:5px;background:#fff;color:#334155;font-size:12px}.vt-dbs-database-info dl{display:grid;grid-template-columns:minmax(0,.95fr) minmax(0,1.3fr);gap:5px 10px;margin:9px 0}.vt-dbs-database-info dt{margin:0}.vt-dbs-database-info dd{margin:0;text-align:right;font-weight:600;overflow-wrap:anywhere}.vt-dbs-database-info .vt-row-btn{margin:10px 0 0}.vt-dbs-database-info small{display:block;margin-top:12px;font-size:10px;color:#64748b}.vt-dbs-database-action{display:block;margin-top:12px}.vt-dbs-database-action .vt-row-btn{margin:0}@media(max-width:900px){.vt-dbs-result-overview{grid-template-columns:minmax(0,1fr)}.vt-dbs-database-info{max-width:none}}
.vt-dbs-limited{color:#92400e;background:#fffbeb;padding:8px;border:1px solid #fde68a;border-radius:4px}.vt-dbs-coll{margin-top:12px}.vt-dbs-coll .vt-sc-widget{margin:10px}.vt-dbs-detail code,.vt-dbs-coll code{overflow-wrap:anywhere}

.vt-dbs-filters [data-dbs-filter="infected"]{--filter-color:#d03b3b}.vt-dbs-filters [data-dbs-filter="suspicious"]{--filter-color:#d08a00}.vt-dbs-filters [data-dbs-filter="clean"],.vt-dbs-filters [data-dbs-filter="approved"]{--filter-color:#2f8f5b}
.vt-dbs-filters :is([data-dbs-filter="infected"],[data-dbs-filter="suspicious"],[data-dbs-filter="clean"],[data-dbs-filter="approved"]){background:color-mix(in srgb,var(--filter-color) 40%,transparent);border-color:var(--filter-color);color:color-mix(in srgb,var(--filter-color) 72%,#000)}
.vt-dbs-filters .vt-fbtn.active{background:var(--filter-color,var(--blue));border-color:var(--filter-color,var(--blue));color:#fff;box-shadow:inset 0 0 0 2px #0003}
.vt-dbs-listed{display:inline-block;background:#fee2e2;border:1px solid #fca5a5;color:#b91c1c!important;border-radius:4px;padding:1px 5px;font-size:10px;font-weight:700;white-space:nowrap}.vt-dbs-urgent{border-left:4px solid #d03b3b;background:color-mix(in srgb,#d03b3b 6%,var(--surface))}.vt-dbs-alert{display:block;color:#b91c1c;font-size:11px;font-weight:700;margin-top:5px}
.vt-dbs-progress{margin:14px 0;padding:12px 14px;border:1px solid var(--border);border-radius:8px;background:var(--gray-bg)}.vt-dbs-progress[hidden]{display:none}.vt-dbs-progress-head,.vt-dbs-progress-meta{display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap}.vt-dbs-progress-meta{font-size:11px;color:var(--muted);margin-top:7px}.vt-dbs-progress-track{height:9px;overflow:hidden;border-radius:20px;background:var(--border);margin-top:9px}.vt-dbs-progress-fill{height:100%;background:var(--blue);transition:width .25s}.vt-dbs-progress-track.busy .vt-dbs-progress-fill{background-image:linear-gradient(110deg,transparent 25%,#ffffff66 50%,transparent 75%);background-size:120px 100%;animation:vt-dbs-flow 1.2s linear infinite}@keyframes vt-dbs-flow{to{background-position:120px 0}}@media(prefers-reduced-motion:reduce){.vt-dbs-progress-fill{animation:none!important;transition:none}}

.vt-dbs-view-controls{display:flex;align-items:center;gap:10px;margin-left:auto;flex-wrap:wrap;font-size:12px}.vt-dbs-view-controls label{display:inline-flex;align-items:center;gap:5px;white-space:nowrap}#vtool-dbscan .vt-dbs-view-controls input{width:auto;max-width:none;padding:0}.vt-dbs-help{font-size:11px;color:var(--muted);margin:0 0 6px}.vt-dbs-help summary{cursor:pointer;width:fit-content}#vtool-dbscan>.vt-card{padding:12px 16px}#vtool-dbscan h3{margin-bottom:6px;padding-bottom:6px}#vt-dbs-threat-status{margin:4px 0 8px}#vtool-dbscan .vt-tool-find{gap:8px;margin-bottom:8px}
#vtool-dbscan>.vt-card.vt-tool-host{grid-template-columns:4em minmax(160px,1fr) minmax(220px,1.3fr)}#vtool-dbscan>.vt-tool-host>details.vt-dbs-help{grid-column:3;grid-row:1;align-self:start;justify-self:end;max-width:560px;margin:0;color:#334155}#vtool-dbscan .vt-dbs-help>summary{margin-left:auto}#vtool-dbscan .vt-dbs-help p{line-height:1.55;color:#334155}@media(max-width:700px){#vtool-dbscan>.vt-card.vt-tool-host{grid-template-columns:2em minmax(0,1fr)}#vtool-dbscan>.vt-tool-host>details.vt-dbs-help{grid-column:2;grid-row:2;justify-self:stretch;max-width:none}#vtool-dbscan .vt-dbs-help>summary{margin-left:0}}
.vt-dbs-detail-row>td{padding:0!important}.vt-dbs-detail[data-status]{padding:14px;background:#f3f4f6;border:0;border-bottom:1px solid #d7dce3;box-shadow:inset 0 3px 6px rgba(17,24,39,.12)}.vt-dbs-site-row{cursor:pointer}.vt-dbs-site-row:focus-visible{outline:2px solid var(--blue);outline-offset:-2px}.vt-dbs-site-row.vt-dbs-open>td{position:relative;z-index:1;border-bottom-color:transparent;box-shadow:0 5px 7px -4px rgba(17,24,39,.4),inset 0 1px 0 rgba(255,255,255,.75)}.vt-dbs-site-row.vt-dbs-open>td:first-child{border-top-left-radius:5px}.vt-dbs-site-row.vt-dbs-open>td:last-child{border-top-right-radius:5px}
.vt-dbs-table{font-size:14px}.vt-dbs-table>tbody>tr>td:first-child>strong{font-size:13px;font-weight:600;color:var(--heading)}#vtool-dbscan .vt-dbs-table>tbody>tr.vt-dbs-urgent>td{background:#fee2e2}#vtool-dbscan .vt-dbs-table>tbody>tr.vt-dbs-urgent>td:first-child{box-shadow:inset 4px 0 #b91c1c}.vt-dbs-critical-pill{display:block;width:fit-content;margin-top:6px;padding:5px 9px;border-radius:6px;background:#b91c1c;color:#fff;font-size:11px;font-weight:800;line-height:1.4;max-width:230px}.vt-dbs-critical{display:flex;flex-direction:column;gap:5px;background:#b91c1c;color:#fff;border:2px solid #7f1d1d;border-radius:6px;padding:12px 14px;margin-bottom:12px}.vt-dbs-critical strong{color:#fff;font-size:15px}.vt-dbs-critical span{font-size:12px}
/* Finding surfaces stay neutral; severity is communicated by labels and borders. */
.vt-dbs-findings tr[data-dbs-severity]>td{background:#efefef!important}.vt-dbs-detail .vt-dbs-findings>tbody>tr[data-dbs-severity]>td,.vt-dbs-coll .vt-dbs-findings tr[data-dbs-severity]>td{background:#efefef!important}
/* Keep expanded panels neutral, independent of site verdict/hover colours. */
tr.vt-fs-row>td,.vt-fs-row .vt-fs,.vt-dbs-detail-row>td,.vt-dbs-detail[data-status],.vt-dbs-coll>.vt-sc-widget{background:#efefef!important;color:#1f2937}.vt-dbs-coll>.vt-sc-widget{border:1px solid #d1d5db;box-shadow:inset 0 2px 5px #11182712}.vt-dbs-detail-row>td{border-bottom:1px solid #cbd0d8}
.vt-dbs-findings .vt-dbs-checkcell{box-sizing:border-box;width:36px;min-width:36px;max-width:36px;text-align:center;padding:10px 8px;position:sticky;left:0;z-index:2;background:#efefef}.vt-dbs-findings th.vt-dbs-checkcell{background:#e2e8f0}.vt-dbs-findings .vt-dbs-comment-select,.vt-dbs-findings [data-dbs-select-all]{width:18px;height:18px;min-width:18px;margin:0;cursor:pointer;accent-color:#315bdc;vertical-align:middle}
.vt-dbs-disconnected{display:block;color:#92400e;background:#fef3c7;border:1px solid #d97706;border-radius:4px;padding:4px 7px;font-size:12px;margin:5px 0}
.vt-dbs-finding-search{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:12px 0}.vt-dbs-finding-search input{width:240px;max-width:100%}.vt-dbs-finding-search span{font-size:12px;color:#374151}
.vt-dbs-findings td.vt-dbs-checkcell{padding:0}.vt-dbs-select-label{display:flex;align-items:center;justify-content:center;box-sizing:border-box;min-height:36px;width:100%;padding:9px 8px;cursor:pointer}.vt-dbs-findings .vt-dbs-record-actions,.vt-dbs-findings>thead>tr>th:last-child{position:sticky;right:0;z-index:2;min-width:170px;background:#efefef;box-shadow:-3px 0 5px #11182714}.vt-dbs-findings>thead>tr>th:last-child{background:#e2e8f0}
.vt-review-count{display:inline-flex;align-items:center;gap:6px;color:#b91c1c;font-size:12px;font-weight:600;white-space:nowrap}.vt-review-circle{display:inline-flex;align-items:center;justify-content:center;min-width:22px;height:22px;padding:0 4px;box-sizing:border-box;border-radius:50%;background:#c1322c;color:#fff;font-size:11px;font-weight:700}.vt-dbs-dashboard .vt-review-count,.vt-why-btn .vt-review-count{margin-left:auto;flex:0 0 auto}.vt-dbs-dashboard .vt-review-count>span:last-child,.vt-why-btn .vt-review-count>span:last-child{display:none}
.vt-dbs-dashboard,.vt-why-btn{display:flex;flex-wrap:nowrap;align-items:center;gap:4px;box-sizing:border-box;width:210px;min-width:210px;max-width:210px;margin-top:1px;padding:2px 5px;border:1px solid var(--border);border-radius:5px;background:var(--surface);color:var(--muted);font:inherit;font-size:10px;cursor:pointer;white-space:nowrap}.vt-dbs-dashboard>b,.vt-why-btn>b{display:block;flex:0 0 6.5em;width:6.5em;overflow:hidden;text-overflow:ellipsis;text-align:left}.vt-dbs-dashboard .vt-badge,.vt-why-btn .vt-badge{font-size:10px;padding:2px 4px}.vt-dbs-dashboard:hover,.vt-why-btn:hover,.vt-why-btn.open{border-color:var(--blue)}
.vt-dbs-group-flagged{color:#b91c1c;font-weight:700}
.vt-dbs-group-alert{display:inline-block;margin-left:8px;border-radius:4px;padding:2px 6px;background:#b91c1c;color:#fff;font-size:11px;font-weight:700}
/* Keep long comment evidence inside its own scroll area, never widen the site list. */
.vt-dbs-table{table-layout:fixed}.vt-dbs-table>thead>tr>th:nth-child(1){width:27%}.vt-dbs-table>thead>tr>th:nth-child(2){width:15%}.vt-dbs-table>thead>tr>th:nth-child(3){width:30%}.vt-dbs-table>thead>tr>th:nth-child(4){width:12%}.vt-dbs-table>thead>tr>th:nth-child(5){width:16%}.vt-dbs-detail{min-width:0;overflow-wrap:anywhere}.vt-dbs-detail .vt-tbl-wrap,.vt-dbs-coll .vt-tbl-wrap{max-width:100%;min-width:0}.vt-dbs-result-overview>div,.vt-dbs-database-info{min-width:0}.vt-dbs-database-info code{white-space:normal;overflow-wrap:anywhere}.vt-dbs-category{grid-template-columns:104px minmax(5ch,max-content) 42px minmax(3ch,max-content) minmax(0,1fr)}.vt-dbs-category>strong{white-space:nowrap;overflow-wrap:normal;word-break:normal}.vt-dbs-comment-bulk{flex-wrap:wrap}
.vt-dbs-categories{display:grid;gap:3px;min-width:210px;font-size:11px;margin:6px 0}.vt-dbs-category{display:grid;grid-template-columns:104px minmax(5ch,max-content) 42px minmax(3ch,max-content) minmax(0,1fr);align-items:baseline;gap:4px}.vt-dbs-category>span{color:var(--muted)}.vt-dbs-category.bad>strong{color:var(--red)}.vt-dbs-category .good,.vt-dbs-detail .good{color:#047857}.vt-dbs-sort,.vt-dbs-group-toggle{background:none;border:0;color:inherit;font:inherit;cursor:pointer;text-align:left}.vt-dbs-group-toggle{display:block;width:100%;padding:0;font:inherit;color:inherit}.vt-dbs-progress-row>td{padding:0 12px!important}.vt-dbs-stage{margin-top:12px}.vt-dbs-stage .hint{margin:5px 0 0}.vt-dbs-progress-row .vt-dbs-progress{margin:8px 0 12px}.vt-dbs-group-toggle:focus-visible,.vt-dbs-sort:focus-visible{outline:2px solid var(--blue);outline-offset:3px}.vt-dbs-table>tbody>tr.vt-grp-r>td{background:#e8edf5;font-size:13px;font-weight:700;padding:8px 12px!important;border-top:2px solid #cbd5e1;color:#1f2937}.vt-dbs-table>tbody>tr.vt-grp-c>td{background:#f8fafc;font-size:12.5px;padding:6px 12px!important;color:#374151;font-weight:600}.vt-dbs-table>tbody>tr.vt-grp-c:hover>td{background:#f1f5f9}.vt-dbs-table>tbody>tr>td:first-child{min-width:165px}.vt-dbs-detail .vt-fs-tbl td:last-child{min-width:150px}.vt-tool-find select{max-width:100%;padding:6px;border:1px solid var(--border);border-radius:5px}

.vt-ls-comments-card .vt-ls-key{align-items:flex-start;padding:12px;background:#fff;border:1px solid var(--border);border-radius:8px;gap:14px}.vt-ls-comments-card .vt-ls-key>div:first-child{flex:1}.vt-ls-comments-card .vt-ls-val{color:#166534}.vt-ls-comments-card .vt-ls-val.vt-ls-secondary{font-size:22px;margin-top:14px;color:var(--heading)}.vt-ls-comments-card .vt-ls-key strong{display:block;font-weight:600;line-height:1.45}.vt-ls-comments-card .vt-ls-meter-title{font-size:11px;line-height:1.4}.vt-ls-comments-card .vt-ls-meter-reading{font-size:15px}.vt-ls-comments-card .vt-ls-meter-reading small{font-size:10px;line-height:1.4}.vt-ls-comments-card .vt-ls-traffic{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;border:0;padding:0;margin:10px 0}.vt-ls-comments-card .vt-ls-comment-status{grid-template-columns:repeat(3,minmax(0,1fr))}.vt-ls-comments-card .vt-ls-traffic>div{background:#fff;border:1px solid var(--border);border-radius:6px;padding:10px;min-width:0}.vt-ls-comments-card .vt-ls-traffic b{font-size:23px}.vt-ls-comments-card .vt-ls-traffic span{display:block;font-size:11px;line-height:1.4;margin-top:3px}.vt-ls-comments-card .vt-ls-traffic .approved{background:#f0fdf4;border-color:#bbf7d0;color:#166534}.vt-ls-comments-card .vt-ls-traffic .pending{background:#fffbeb;border-color:#fde68a;color:#92400e}.vt-ls-comments-card .vt-ls-traffic .spam,.vt-ls-comments-card .vt-ls-spam .vt-ls-traffic>div{background:#fff1f2;border-color:#fecdd3;color:#9f1239}.vt-ls-comments-card .vt-ls-spam{padding-top:12px;margin-top:12px}.vt-ls-comments-card .vt-ls-comments{padding:10px 0}
.vt-ls-ipbox{overflow-x:auto}.vt-ls-ipbox table{min-width:280px}.vt-ls-ipbox table th,.vt-ls-ipbox table td{box-sizing:border-box;padding:10px 6px;vertical-align:middle}.vt-ls-ipbox table th{font-size:10px;letter-spacing:0;white-space:nowrap;word-break:normal;overflow-wrap:normal}.vt-ls-ipbox table .vt-ls-attempts{width:64px;text-align:right;font-variant-numeric:tabular-nums}.vt-ls-ipbox table .vt-ls-ip-actions{width:82px;text-align:right;vertical-align:middle}.vt-ls-ipbox td.vt-ls-ip-actions .vt-btn{box-sizing:border-box;min-width:0;width:100%;max-width:100%;margin:0;padding:6px 8px;font-size:12px;line-height:1.4;white-space:normal;overflow-wrap:normal}.vt-ls-ipbox .vt-ls-ip-meta{white-space:normal;overflow:visible;text-overflow:clip;line-height:1.6}.vt-ls-ipbox .vt-trust{display:inline-block;vertical-align:middle;max-width:100%;white-space:normal}

.vt-fs .vt-btn.primary,.vt-dbs-detail .vt-btn.primary{background:#efefef;color:#242424;border:1px solid #e4e4e4;border-bottom-color:#b9b9b9;box-shadow:0 1px 0 #bbb}.vt-fs .vt-btn.primary:hover:not(:disabled),.vt-dbs-detail .vt-btn.primary:hover:not(:disabled){background:#e4e4e4;border-color:#aaa}.vt-fs .vt-btn.primary:disabled,.vt-dbs-detail .vt-btn.primary:disabled{color:#777;background:#efefef}
#vtpanel-settings{--vt-settings-indent:5em}#vtpanel-settings>.vt-card:not(.vt-toc)>*:not(h3):not(.vt-settings-title){margin-left:var(--vt-settings-indent)!important}#vtpanel-settings button.vt-btn{background:#efefef;color:var(--text);border:1px solid #d3d5d8;box-shadow:0 1px 0 #b8bbc0}#vtpanel-settings button.vt-btn:hover:not(:disabled){background:#e5e7eb}#vtpanel-settings button.vt-btn[onclick="vtSaveSettings()"],#vtpanel-settings button.vt-btn[onclick="vtSaveSettings()"]:hover:not(:disabled){background:var(--blue);color:#fff;border-color:var(--blue);box-shadow:none}@media(max-width:900px){#vtpanel-settings{--vt-settings-indent:1.5em}}
.vt-native-settings{border:1px solid #dbeafe;border-radius:12px;padding:18px 20px;margin:12px 0 18px;background:linear-gradient(180deg,#f5f9ff 0,#fff 120px);box-shadow:0 1px 2px rgba(15,23,42,.05)}
.vt-nat-head{display:flex;align-items:center;gap:14px}
.vt-nat-head img{flex:none;filter:drop-shadow(0 2px 4px rgba(37,99,235,.25))}
.vt-nat-title{flex:1;min-width:0;display:flex;flex-direction:column;gap:3px}
.vt-nat-title h4{margin:0;font-size:17px;font-weight:700;color:var(--heading)}
.vt-nat-title span{font-size:12.5px;color:var(--muted);line-height:1.45}
.vt-nat-live{flex:none;display:inline-flex;align-items:center;gap:6px;padding:4px 11px;border-radius:999px;background:#dcfce7;border:1px solid #86efac;color:#166534;font-size:12px;font-weight:700;white-space:nowrap}
.vt-nat-live i{width:8px;height:8px;border-radius:50%;background:#16a34a;box-shadow:0 0 0 3px rgba(22,163,74,.2);animation:vtNatPulse 2s ease-in-out infinite}
@keyframes vtNatPulse{50%{box-shadow:0 0 0 6px rgba(22,163,74,0)}}
.vt-nat-chips{display:flex;flex-wrap:wrap;gap:6px;margin:14px 0 4px}
.vt-nat-chip{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:999px;background:#fff;border:1px solid var(--border);font-size:12px;color:#334155;white-space:nowrap}
.vt-nat-chip i{width:7px;height:7px;border-radius:50%;background:#16a34a}
.vt-nat-chip.warn i{background:#f59e0b}
.vt-nat-chip.off i{background:#94a3b8}
.vt-native-options{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:14px}
.vt-nat-opt.vt-nat-depth{grid-column:1/-1;display:grid;grid-template-columns:minmax(200px,.8fr) minmax(0,2fr);gap:18px;align-items:start}
.vt-nat-depth-pick{display:flex;flex-direction:column;gap:6px;margin:0}
.vt-nat-limits{border:1px solid #c7d2fe;border-left:4px solid #6366f1;background:#eef2ff;border-radius:8px;padding:10px 12px}
.vt-nat-ltitle{font-size:12px;font-weight:700;color:#3730a3;margin-bottom:6px}
.vt-nat-ltbl{width:100%;border-collapse:collapse;font-size:12px;font-variant-numeric:tabular-nums}
.vt-nat-ltbl th{text-align:left;font-weight:600;color:#4338ca;padding:4px 8px;border-bottom:1px solid #c7d2fe;white-space:nowrap}
.vt-nat-ltbl td{padding:5px 8px;border-bottom:1px solid #e0e7ff;color:#1e293b;white-space:nowrap}
.vt-nat-ltbl tr:last-child td{border-bottom:0}
.vt-nat-ltbl tbody tr{cursor:pointer}.vt-nat-ltbl tbody tr:hover td{background:#e0e7ff}
.vt-nat-ltbl tr.on td{background:#fff;font-weight:700;color:#3730a3}
.vt-nat-ltbl tr.on td:first-child{box-shadow:inset 3px 0 0 #6366f1}
.vt-nat-ltbl .def{font-weight:400;color:#64748b;font-size:11px}
.vt-nat-lnote{margin:8px 0 0;font-size:11.5px;line-height:1.5;color:#334155}
.vt-nat-opt{display:flex;flex-direction:column;gap:6px;padding:12px 14px;border:1px solid var(--border);border-radius:10px;background:#fff;margin:0}
.vt-nat-lbl{font-size:13px;font-weight:700;color:var(--heading)}
#vt-native-settings .vt-nat-opt select{width:100%;min-width:0;height:auto;min-height:36px;line-height:1.4;padding:7px 10px;font-size:13px;font-weight:500;color:var(--text);background-color:#fff;border:1px solid #cbd5e1;border-radius:7px;box-sizing:border-box}
#vt-native-settings .vt-nat-opt select:focus{border-color:var(--blue);outline:none;box-shadow:0 0 0 3px rgba(37,99,235,.15)}
.vt-nat-help{font-size:11.5px;line-height:1.5;color:var(--muted);font-weight:400}
.vt-nat-foot{margin-top:12px;font-size:12px;color:var(--muted)}
@media(max-width:850px){.vt-native-options{grid-template-columns:1fr}.vt-nat-opt.vt-nat-depth{grid-template-columns:1fr}.vt-nat-head{flex-wrap:wrap}.vt-nat-limits{overflow-x:auto}}
#vtpanel-settings #vt-set-dbscanner>*:not(h3){margin-left:var(--vt-settings-indent)!important}#vt-set-dbscanner #vt-abusech-downloads{min-width:0;max-width:100%}#vt-set-dbscanner .vt-tbl-wrap{overflow-x:auto}
#vt-dbs-rows tr.vt-dbs-above{display:none}
.vt-cache-rem{border:1px solid var(--border);border-radius:8px;padding:10px 14px;margin:14px 0 6px}
.vt-cache-rem legend{font-weight:700;padding:0 6px}
.vt-cache-rem-opts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:8px 0}
.vt-cache-rem-opts label{display:block;border:1px solid var(--border);border-radius:8px;padding:8px 10px;cursor:pointer}
.vt-cache-rem-opts label:has(input:checked){border-color:#6366f1;background:#eef2ff}
.vt-cache-rem-opts .vt-nat-help{display:block;margin-top:4px}
.vt-cache-rem .def{font-weight:400;color:#64748b;font-size:11px}
@media(max-width:850px){.vt-cache-rem-opts{grid-template-columns:1fr}}
.vt-cache-box{white-space:normal;overflow-wrap:anywhere;margin:10px 0;border:1px solid var(--border);border-radius:8px;padding:8px 10px}
.vt-cache-head{display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:6px}
.vt-cache-only{margin-left:auto;font-size:12px;display:inline-flex;gap:6px;align-items:center}
.vt-cache-warn{background:#fef2f2;border:1px solid #fecaca;border-left:4px solid #dc2626;border-radius:6px;padding:8px 10px;margin-bottom:8px;color:#7f1d1d}
.vt-cache-tbl .vt-cache-group td{background:#f8fafc;font-weight:600;font-size:12px}
tr.vt-focus-hidden{display:none!important}
.vt-ign-add{display:flex;gap:8px;flex-wrap:wrap;margin:8px 0}
.vt-ign-add #vt-ign-path{flex:2 1 320px;width:auto}.vt-ign-add #vt-ign-note{flex:1 1 200px;width:auto}
.vt-ign-tools{display:flex;gap:10px;align-items:center;margin:6px 0}
.vt-ign-tbl td code{word-break:break-all}
.vt-sig-src{display:block;margin:2px 0}.vt-sig-src label{font-weight:normal}
.vt-sc-layout{display:grid;grid-template-columns:minmax(0,1fr) 290px;gap:16px;align-items:start}
.vt-sc-main{min-width:0}
@media(max-width:1100px){.vt-sc-layout{grid-template-columns:1fr}}
.vt-sig-panel{position:sticky;top:12px;margin-top:12px;border:1px solid var(--border);border-radius:12px;padding:14px;background:#fff;font-size:12.5px}
.vt-sig-panel h4{margin:0 0 10px;font-size:14px}
.vt-sig-src-row{border-top:1px solid var(--border);padding:10px 0}
.vt-sig-src-row:first-of-type{border-top:0;padding-top:0}
.vt-sig-src-name{display:flex;align-items:center;gap:6px;font-weight:700;margin-bottom:4px}
.vt-sig-src-name .vt-brand-ico{width:16px;height:16px}
.vt-sig-age{display:flex;align-items:baseline;gap:6px;flex-wrap:wrap}
.vt-sig-age i{width:8px;height:8px;border-radius:50%;background:#9ca3af;flex:0 0 auto;align-self:center}
.vt-sig-src-row.ok .vt-sig-age i{background:var(--green,#16a34a)}.vt-sig-src-row.ok .vt-sig-age strong{color:var(--green,#16a34a)}
.vt-sig-src-row.warn .vt-sig-age i{background:var(--orange,#d97706)}.vt-sig-src-row.warn .vt-sig-age strong{color:var(--orange,#d97706)}
.vt-sig-src-row.bad .vt-sig-age i{background:var(--red)}.vt-sig-src-row.bad .vt-sig-age strong{color:var(--red)}
.vt-sig-src-row.off .vt-sig-age strong{color:#6b7280;font-weight:600}
.vt-sig-src-row dl{display:grid;grid-template-columns:auto 1fr;gap:2px 8px;margin:6px 0 0;color:#4b5563}
.vt-sig-src-row dt{color:#6b7280}.vt-sig-src-row dd{margin:0}
.vt-sig-fix{margin-top:6px;color:var(--orange,#d97706)}
.vt-cache-tbl td:first-child{overflow-wrap:anywhere}.vt-cache-tbl td:last-child{width:1%;white-space:nowrap}.vt-cache-removed{margin:6px 0}.vt-cache-removed summary{cursor:pointer;font-size:12.5px;color:var(--blue)}
.vt-fs-tbl.vt-fa-htbl td:first-child{min-width:16ch;word-break:normal;overflow-wrap:anywhere}
.vt-fs-tbl.vt-fa-htbl td.vt-fa-what{white-space:normal;color:#202020;font-family:inherit;min-width:12ch}
.vt-fs-tbl td:first-child{min-width:12ch}
.vt-cache-line{font-size:12.5px;padding:8px 10px;border:1px solid var(--border);border-radius:6px;background:#f8fafc;margin:6px 0}
.vt-vs-tbl th:nth-child(n+4),.vt-vs-tbl td:nth-child(n+4){padding-left:22px;text-align:right}
.vt-vs-tbl th:nth-child(n+4) .vt-lsc-sort{justify-content:flex-end;margin-left:auto}
.vt-vs-tbl tr.vt-vs-panel>td{white-space:normal;text-align:left;padding-left:0}
.vt-nat-find-wrap{overflow:visible}
.vt-fs-tbl.vt-nat-find{table-layout:fixed;width:100%}
.vt-fs-tbl.vt-nat-find td{padding:8px 10px;vertical-align:top}
.vt-fs-tbl.vt-nat-find td:first-child{font-family:inherit;word-break:normal;overflow-wrap:anywhere}
.vt-fs-tbl.vt-nat-find td:first-child .vt-wp-preview-file{font-weight:600}
.vt-fs-tbl.vt-nat-find th:last-child,.vt-fs-tbl.vt-nat-find td.vt-nat-acts{width:200px;white-space:normal;text-align:right;color:inherit}
.vt-nat-acts .vt-btn{margin:2px 0 2px 4px}
.vt-nat-what{margin-top:3px;font-size:12.5px;font-weight:600}.vt-nat-what.bad{color:#b91c1c}.vt-nat-what.warn{color:#b45309}
.vt-nat-meta{margin-top:4px;display:flex;flex-wrap:wrap;gap:4px 6px;align-items:center;font-size:11.5px}
.vt-nat-sig{display:inline-block;font:11px ui-monospace,Consolas,monospace;background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;border-radius:4px;padding:1px 6px;overflow-wrap:anywhere;max-width:100%}
.vt-btn.vt-rescan{background:#ececec;border:1px solid #d6d6d6;color:#222;font-weight:600;letter-spacing:.02em}
.vt-btn.vt-rescan:hover:not(:disabled){background:#e0e0e0;border-color:#c8c8c8}
.vt-sc-widget{overflow:visible}
.vt-fs-tbl.vt-nat-find td:first-child code.vt-wp-preview-file{font-weight:600;overflow-wrap:anywhere;word-break:break-all;white-space:normal;text-decoration:none}
.vt-fs-tbl.vt-eng-find th:last-child,.vt-fs-tbl.vt-eng-find td.vt-nat-acts{width:150px}
.vt-fs-tbl.vt-nat-find td.vt-fa-cell{white-space:normal;text-align:right}
.vt-nat-sig.bad{color:#b91c1c;background:#fef2f2;border-color:#fecaca}
.vt-fs-tbl.vt-fa-htbl.vt-nat-find th:last-child,.vt-fs-tbl.vt-fa-htbl.vt-nat-find td:last-child{width:130px;white-space:normal}
.vt-fs-tbl.vt-fa-htbl.vt-nat-find td:first-child{font-family:ui-monospace,Consolas,monospace;font-size:11.5px;word-break:break-all}
.vt-fs-tbl.vt-nat-find tr.vt-fa-row td{text-align:left}
.vt-tool-card{position:relative;overflow:hidden}
.vt-tool-prog{position:absolute;left:0;right:0;bottom:0;height:4px;background:#e5e7eb}
.vt-tool-prog>i{display:block;height:100%;width:0;background:linear-gradient(90deg,#7c3aed,#2563eb);transition:width .6s ease}
.vt-tool-prog.indet>i{width:35%;animation:vtToolIndet 1.4s ease-in-out infinite}
@keyframes vtToolIndet{0%{transform:translateX(-100%)}100%{transform:translateX(290%)}}
@media (prefers-reduced-motion:reduce){.vt-tool-prog.indet>i{animation:none;width:100%;opacity:.5}}
.vt-nat-size{font-size:11px;color:#475569;font-variant-numeric:tabular-nums}
#vtool-virus .vt-tool-hero,#vtool-virus .vt-tool-hero svg{width:64px;height:64px}
#vtool-virus .vt-tool-host{grid-template-columns:64px minmax(0,1fr)}
.vt-vs-dom{display:inline-block;padding:1px 9px;border:1px solid #bfdbfe;border-radius:6px;background:#f8fbff;line-height:1.5}
.vt-vs-row:hover .vt-vs-dom{border-color:#93c5fd;background:#eff6ff}
.vt-aw-prog{margin:10px 0 4px}
.vt-aw-prog-bar{height:8px;border-radius:999px;background:#e5e7eb;overflow:hidden}
.vt-aw-prog-bar>i{display:block;height:100%;width:0;background:linear-gradient(90deg,#d97706,#f59e0b);transition:width .5s ease}
.vt-aw-prog-bar.indet>i{width:35%;animation:vtToolIndet 1.4s ease-in-out infinite}
.vt-aw-prog-text{margin-top:5px;font-size:12px;color:var(--muted);overflow-wrap:anywhere}
#vtool-adminwatch .vt-tool-hero,#vtool-adminwatch .vt-tool-hero svg{width:64px;height:64px}
#vtool-adminwatch .vt-tool-host{grid-template-columns:64px minmax(0,1fr)}
/* Approved findings: one line, file name and Undo approval only */
tr.vt-wp-approved .vt-wp-why,tr.vt-wp-approved .vt-nat-size,tr.vt-wp-approved .vt-nat-what,tr.vt-wp-approved .vt-nat-meta,tr.vt-wp-approved td>.hint,tr.vt-wp-approved td>div:not(.vt-wp-acts){display:none}
tr.vt-wp-approved td{padding-top:4px!important;padding-bottom:4px!important;vertical-align:middle!important}
tr.vt-wp-approved td:first-child{white-space:nowrap!important;overflow:hidden;text-overflow:ellipsis;max-width:0}
tr.vt-wp-approved td:first-child .vt-wp-preview-file{white-space:nowrap!important;word-break:normal!important}
tr.vt-wp-approved td:last-child{white-space:nowrap}
tr.vt-wp-approved td:last-child .vt-btn{display:none}tr.vt-wp-approved td:last-child .vt-btn[data-approved="0"]{display:inline-flex}
.vt-flist{margin-top:8px;border:1px solid var(--border);border-radius:6px;background:var(--surface);container-type:inline-size}
.vt-flist-head{padding:6px 10px;font-size:11px;color:var(--muted);font-weight:600;border-bottom:1px solid var(--border);overflow-wrap:anywhere}
.vt-flist-item{display:flex;flex-wrap:wrap;align-items:flex-start;gap:6px 12px;padding:8px 10px;border-bottom:1px solid var(--border)}
.vt-flist-item:last-child{border-bottom:0}
.vt-flist-main{flex:1 1 260px;min-width:0}
.vt-flist-acts{flex:0 0 auto;margin-left:auto;text-align:right;font-size:12px;white-space:nowrap}
.vt-flist-acts a{cursor:pointer;color:var(--blue);font-weight:600}
.vt-flist-panel{flex:1 1 100%;background:#f8fafc;border-radius:5px;padding:8px;font-size:12px;overflow-wrap:anywhere}
.vt-flist-item.handled .vt-path{color:var(--muted);text-decoration:line-through}
.vt-flist-what{margin-top:3px;font-size:12px;color:#202020}
@container (max-width:420px){.vt-flist-acts{margin-left:0;text-align:left;flex-basis:100%}}
.vt-path{display:block;font:12px/1.45 ui-monospace,Consolas,monospace;white-space:normal;word-break:normal;overflow-wrap:anywhere;background:none;padding:0;color:inherit}
.vt-path-dir{color:#64748b}.vt-path-name{font-weight:700;color:#0f172a}
.vt-dbs-findings .vt-dbs-checkcell.vt-dbs-first{width:170px;min-width:150px;max-width:200px;text-align:left;padding:10px 10px}
.vt-dbs-first-in{display:flex;flex-direction:column;align-items:flex-start;gap:6px}.vt-dbs-first-in input{margin:0}
thead .vt-dbs-first-in{flex-direction:row;align-items:center;gap:8px}
.vt-dbs-first-body{min-width:0;font:12px/1.45 inherit;font-family:inherit;color:#1f2937;word-break:normal;overflow-wrap:break-word;white-space:normal}
.vt-dbs-sev{display:inline-block;padding:2px 10px;border-radius:999px;font-weight:700;font-size:12px;line-height:1.5;border:1px solid}
.vt-dbs-sev.medium{background:#fef3c7;border-color:#f2a600;color:#78350f}.vt-dbs-sev.high,.vt-dbs-sev.urgent{background:#fee2e2;border-color:#dc2626;color:#991b1b}
.vt-dbs-sev.low,.vt-dbs-sev.review{background:#f1f5f9;border-color:#cbd5e1;color:#334155}
.vt-dbs-sigs{margin-top:6px}.vt-dbs-hosts{margin-top:4px;display:flex;flex-direction:column;gap:2px;color:#475569;overflow-wrap:anywhere}
.vt-dbs-clean-prog{display:flex;align-items:center;gap:10px;margin:8px 0 4px;max-width:520px}.vt-dbs-clean-prog b{font-size:12px;min-width:38px;text-align:right;color:#202020}
.vt-dbs-clean-bar{flex:1;height:10px;border-radius:5px;background:#e5e7eb;overflow:hidden}.vt-dbs-clean-bar span{display:block;height:100%;background:#28aade;border-radius:5px;transition:width .3s}
.vt-dbs-storage{margin-top:12px;padding-top:10px;border-top:1px solid #e2e8f0}.vt-dbs-storage>strong{display:block;margin-bottom:6px}
.vt-dbs-storage-in{display:flex;flex-wrap:wrap;align-items:center;gap:10px}

.vt-dbs-storage text{font-size:11px;font-weight:700;fill:#191919}.vt-dbs-storage text.sub{font-size:8px;font-weight:400;fill:#666}
.vt-dbs-storage ul{list-style:none;margin:0;padding:0;flex:1 1 150px;min-width:150px;font-size:12px}
.vt-dbs-storage li{display:grid;grid-template-columns:10px 1fr auto;column-gap:6px;align-items:center;padding:1px 0;color:#191919}
.vt-dbs-storage li i{width:10px;height:10px;border-radius:2px}.vt-dbs-storage li b{font-weight:600}.vt-dbs-storage li em{grid-column:2/4;font-style:normal;color:#666;font-size:11px;margin-top:-2px}
.vt-dbs-limited ul,.vt-dbs-notes ul{margin:4px 0 0 18px;padding:0;list-style:disc}.vt-dbs-notes{margin:8px 0;padding:8px;border:1px solid #e2e8f0;border-radius:4px;background:#f8fafc;font-size:12px;color:#334155}
.vt-fs-tbl.vt-dbs-findings td.vt-dbs-first{font-family:inherit;word-break:normal}

@keyframes vtPieLegend{from{opacity:0;transform:translateX(-6px)}to{opacity:1;transform:none}}

.vt-dbs-storage.vt-anim li{animation:vtPieLegend .4s ease-out both}
.vt-dbs-storage.vt-anim text{animation:vtPieLegend .5s ease-out .3s both}
@media (prefers-reduced-motion:reduce){.vt-dbs-storage.vt-anim circle,.vt-dbs-storage.vt-anim li,.vt-dbs-storage.vt-anim text{animation:none}}
/* Comment findings: narrow first (74px) and last (120px) columns; Excerpt is the one column that grows and shrinks */
.vt-dbs-findings{width:100%}
.vt-dbs-findings .vt-dbs-checkcell.vt-dbs-first{box-sizing:border-box;width:74px;min-width:74px;max-width:74px;padding:8px 6px}
.vt-dbs-findings .vt-dbs-first .vt-dbs-sev{padding:1px 6px;font-size:11px;max-width:100%;white-space:normal;overflow-wrap:anywhere}
.vt-dbs-findings .vt-dbs-first .vt-dbs-first-body{font-size:11px;overflow-wrap:anywhere}
.vt-dbs-findings>thead .vt-dbs-first-in{flex-direction:column;align-items:flex-start;gap:4px;font-size:11px}
.vt-dbs-findings .vt-dbs-record-actions,.vt-dbs-findings>thead>tr>th:last-child{box-sizing:border-box;width:120px;min-width:0;max-width:120px;padding:8px 6px;overflow-wrap:anywhere}
.vt-dbs-findings .vt-dbs-record-actions button,.vt-dbs-findings .vt-dbs-record-actions .vt-btn{display:block;width:100%;box-sizing:border-box;margin:4px 0 0;padding-left:4px;padding-right:4px;white-space:normal}
.vt-dbs-findings>thead>tr>th:nth-child(2),.vt-dbs-findings>tbody>tr>td:nth-child(2){min-width:200px;width:220px}
.vt-dbs-findings>thead>tr>th:nth-child(3),.vt-dbs-findings>tbody>tr>td:nth-child(3){min-width:220px;width:auto}
.vt-dbs-storage svg{width:204px;height:204px;flex:0 0 204px;overflow:visible}
.vt-dbs-storage circle{stroke-width:24;translate:0 0;transition:translate .18s ease-out,filter .18s ease-out,opacity .15s;cursor:default}
@keyframes vtPieSweep{from{stroke-dasharray:0 400}to{stroke-dasharray:var(--len) 400}}
.vt-dbs-storage.vt-anim circle{animation:vtPieSweep linear both}
/* Hover a slice or its legend line: the slice moves 4px out of the ring with a small shadow */
.vt-dbs-storage circle:hover,.vt-dbs-storage-in:has(li[data-k="pages"]:hover) circle[data-k="pages"],.vt-dbs-storage-in:has(li[data-k="posts"]:hover) circle[data-k="posts"],.vt-dbs-storage-in:has(li[data-k="forum_online"]:hover) circle[data-k="forum_online"],.vt-dbs-storage-in:has(li[data-k="forum_offline"]:hover) circle[data-k="forum_offline"],.vt-dbs-storage-in:has(li[data-k="comments_online"]:hover) circle[data-k="comments_online"],.vt-dbs-storage-in:has(li[data-k="comments_offline"]:hover) circle[data-k="comments_offline"],.vt-dbs-storage-in:has(li[data-k="settings"]:hover) circle[data-k="settings"],.vt-dbs-storage-in:has(li[data-k="plugins"]:hover) circle[data-k="plugins"],.vt-dbs-storage-in:has(li[data-k="logs"]:hover) circle[data-k="logs"],.vt-dbs-storage-in:has(li[data-k="other"]:hover) circle[data-k="other"]{translate:var(--dx) var(--dy);filter:drop-shadow(0 1px 2px rgba(0,0,0,.35))}
.vt-dbs-storage-in:has(circle:hover) circle:not(:hover),.vt-dbs-storage-in:has(li[data-k="pages"]:hover) circle:not([data-k="pages"]),.vt-dbs-storage-in:has(li[data-k="posts"]:hover) circle:not([data-k="posts"]),.vt-dbs-storage-in:has(li[data-k="forum_online"]:hover) circle:not([data-k="forum_online"]),.vt-dbs-storage-in:has(li[data-k="forum_offline"]:hover) circle:not([data-k="forum_offline"]),.vt-dbs-storage-in:has(li[data-k="comments_online"]:hover) circle:not([data-k="comments_online"]),.vt-dbs-storage-in:has(li[data-k="comments_offline"]:hover) circle:not([data-k="comments_offline"]),.vt-dbs-storage-in:has(li[data-k="settings"]:hover) circle:not([data-k="settings"]),.vt-dbs-storage-in:has(li[data-k="plugins"]:hover) circle:not([data-k="plugins"]),.vt-dbs-storage-in:has(li[data-k="logs"]:hover) circle:not([data-k="logs"]),.vt-dbs-storage-in:has(li[data-k="other"]:hover) circle:not([data-k="other"]){opacity:.5}
.vt-dbs-storage li{cursor:default;border-radius:3px}.vt-dbs-storage li:hover{background:#f1f5f9}
</style>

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
      <div class="vt-brand-tag"><?= VtI18n::htmlText('Watches the reputation of every website on this server, finds malware, phishing and hacked admin accounts, and helps a site win its good name back after an attack', $vtLanguage) ?></div>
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
    <h3 id="vt-api-setup-title"><?= VtI18n::htmlText('Set up both API keys', $vtLanguage) ?></h3>
    <p><?= VtI18n::htmlText('Obtain two separate keys: VirusTotal for website reputation and abuse.ch for malicious-host lists used by Database scan.', $vtLanguage) ?></p>
    <ol>
      <li><a href="https://www.virustotal.com/gui/my-apikey" target="_blank" rel="noopener"><?= VtI18n::htmlText('VirusTotal API key', $vtLanguage) ?> ↗</a> — <?= VtI18n::htmlText('Create a VirusTotal account, copy your API key and save it under Settings → VirusTotal.', $vtLanguage) ?></li>
      <li><a href="https://auth.abuse.ch/" target="_blank" rel="noopener"><?= VtI18n::htmlText('abuse.ch Auth-Key', $vtLanguage) ?> ↗</a> — <?= VtI18n::htmlText('Create an abuse.ch account, obtain an Auth-Key and ask the server administrator to save it under Settings → Stingy DB comment spam scanner.', $vtLanguage) ?></li>
    </ol>
    <p class="hint"><?= VtI18n::htmlText('Free keys are available subject to provider usage terms. Local database checks still work without these keys; VirusTotal lookups and abuse.ch downloads each need their respective key.', $vtLanguage) ?></p>
    <button type="button" class="vt-btn ghost" onclick="vtGoSetting(null,'vt-set-vt')">VirusTotal · <?= VtI18n::htmlText('Settings', $vtLanguage) ?></button>
<?php if ($this->isAdmin): ?>
    <button type="button" class="vt-btn ghost" onclick="vtGoSetting(null,'vt-set-dbscanner')">abuse.ch · <?= VtI18n::htmlText('Settings', $vtLanguage) ?></button>
<?php endif; ?>
  </section>

  <!-- Scan Monitor: fixed right panel, starts below the app header -->
  <div class="vt-queue" id="vt-queue">
    <div class="vt-q-head">
      <span class="vt-q-title"><?= VtI18n::htmlText('Scan Monitor', $vtLanguage) ?></span>
      <span class="vt-q-sum" id="vt-q-sum"></span>
      <div class="vt-spacer"></div>
      <button class="vt-row-btn" id="vt-q-cancel" onclick="vtCancelWaiting();event.stopPropagation()" style="display:none"><?= VtI18n::htmlText('Cancel waiting', $vtLanguage) ?></button>
      <button class="vt-row-btn" onclick="vtClearFinished();event.stopPropagation()" style="margin-left:4px"><?= VtI18n::htmlText('Clear done', $vtLanguage) ?></button>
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
    <div class="vt-alert warn" id="vt-aw-alert" style="display:none">
      &#x26A1; <strong><span id="vt-aw-alert-text"></span></strong>
      &mdash; <a onclick="vtShowTab('tools');vtToolSelect('adminwatch')" style="cursor:pointer"><?= VtI18n::htmlText('Review in Tools &rarr;', $vtLanguage) ?></a>
    </div>
    <div class="vt-alert warn" id="vt-api-warning" style="display:none">
      <span id="vt-api-warning-text"><?= VtI18n::htmlText('VirusTotal needs a valid API key. Other local scans remain available.', $vtLanguage) ?></span>
      <a onclick="vtShowTab('settings')" style="cursor:pointer"><?= VtI18n::htmlText('Configure in Settings &rarr;', $vtLanguage) ?></a>
    </div>

    <div class="vt-toolbar">
      <input class="vt-search" type="search" id="vt-search" placeholder="<?= VtI18n::htmlText('Search domain or customer...', $vtLanguage) ?>" oninput="vtApplyFilter()" aria-label="<?= VtI18n::htmlText('Search domain, database or customer', $vtLanguage) ?>">
      <button type="button" class="vt-framework-active-filter" id="vt-framework-active-filter" hidden onclick="vtClearFrameworkSites()"></button>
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
          <button class="vt-fbtn" data-f="infected" onclick="vtSetFilter('infected')"><span class="vt-dot dot-r"></span><?= VtI18n::htmlText(' Infected ', $vtLanguage) ?><strong id="vt-cnt-infected">0</strong></button>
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
          <p class="hint" id="vt-tr-hit-note"></p>
          <div class="vt-tr-tip" id="vt-tr-tip"></div>
          <div class="vt-fs-note" id="vt-tr-note"></div>
          <details class="vt-tr-table"><summary><?= VtI18n::htmlText('Show as table', $vtLanguage) ?></summary><div id="vt-tr-table"></div></details>
          <section class="vt-fw-stats-section"><h3><?= VtI18n::htmlText('Framework distribution', $vtLanguage) ?></h3><p class="hint"><?= VtI18n::htmlText('Hosted websites in your account · one primary framework per website · cached local detection', $vtLanguage) ?></p><div id="vt-framework-chart"></div></section>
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
    <nav class="vt-tools-nav" id="vt-tools-nav" style="display:none">
      <a class="vt-tools-nav-item" id="vtnav-overview" href="#/tools" onclick="event.preventDefault();vtNavigate('tools')"><?= VtI18n::htmlText('&#8592; All tools', $vtLanguage) ?></a>
      <?php if ($this->isAdmin): ?><a class="vt-tools-nav-item" id="vtnav-virus" href="#/tools/virus" onclick="event.preventDefault();vtNavigate('tools/virus')"><?= VtI18n::htmlText('Malware File Scanner', $vtLanguage) ?> <span class="vt-tools-nav-badge red" id="vtnb-virus" style="display:none"></span></a><?php endif; ?>
      <a class="vt-tools-nav-item" id="vtnav-dbscan" href="#/tools/dbscan" onclick="event.preventDefault();vtNavigate('tools/dbscan')"><?= VtI18n::htmlText('Database scan', $vtLanguage) ?> <span class="vt-tools-nav-badge red" id="vtnb-dbscan" style="display:none"></span></a>
      <a class="vt-tools-nav-item" id="vtnav-vendors" href="#/tools/vendors" onclick="event.preventDefault();vtNavigate('tools/vendors')"><?= VtI18n::htmlText('Vendor requests', $vtLanguage) ?> <span class="vt-tools-nav-badge purple" id="vtnb-vendors" style="display:none"></span></a>
      <a class="vt-tools-nav-item" id="vtnav-pwned" href="#/tools/pwned" onclick="event.preventDefault();vtNavigate('tools/pwned')"<?= $this->pwnedOn === false ? ' style="display:none"' : '' ?>>Pwned Admins <span class="vt-tools-nav-badge red" id="vtnb-pwned" style="display:none"></span></a>
      <a class="vt-tools-nav-item" id="vtnav-adminwatch" href="#/tools/adminwatch" onclick="event.preventDefault();vtNavigate('tools/adminwatch')"><?= VtI18n::htmlText('Admin changes ', $vtLanguage) ?><span class="vt-tools-nav-badge orange" id="vtnb-adminwatch" style="display:none"></span></a>
      <a class="vt-tools-nav-item" id="vtnav-frameworks" href="#/tools/frameworks" onclick="event.preventDefault();vtNavigate('tools/frameworks')"><?= VtI18n::htmlText('Frameworks', $vtLanguage) ?></a>
      <a class="vt-tools-nav-item" id="vtnav-orphan" href="#/tools/orphan" onclick="event.preventDefault();vtNavigate('tools/orphan')"><?= VtI18n::htmlText('Orphan DBs ', $vtLanguage) ?><span class="vt-tools-nav-badge gray" id="vtnb-orphan" style="display:none"></span></a>
      <a class="vt-tools-nav-item" id="vtnav-logscan" href="#/tools/logscan" onclick="event.preventDefault();vtNavigate('tools/logscan')"><?= VtI18n::htmlText('Log file scanner', $vtLanguage) ?> <span class="vt-tools-nav-badge red" id="vtnb-logscan" style="display:none"></span></a>
      <?php if ($this->isAdmin): ?><a class="vt-tools-nav-item" id="vtnav-bannedips" href="#/tools/bannedips" onclick="event.preventDefault();vtNavigate('tools/bannedips')"><?= VtI18n::htmlText('Banned IP addresses', $vtLanguage) ?></a><?php endif; ?>
      <a class="vt-tools-nav-item" id="vtnav-log" href="#/tools/log" onclick="event.preventDefault();vtNavigate('tools/log')"><?= VtI18n::htmlText('Stingy Activity log', $vtLanguage) ?></a>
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

        <?php if ($this->isAdmin): ?>
        <!-- Malware File Scanner -->
        <div class="vt-tool-card" id="vtcard-virus" tabindex="0" onclick="vtToolSelect('virus')" onkeydown="if(event.key==='Enter')vtToolSelect('virus')">
          <div class="vt-tool-top">
            <div class="vt-tool-icon" style="color:#7c3aed"><svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" aria-hidden="true" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M16 2.6 27.2 7v8.2c0 6.7-4.8 11.7-11.2 14.3C9.6 26.9 4.8 21.9 4.8 15.2V7Z"/><circle cx="16" cy="15.6" r="3.6" fill="currentColor" fill-opacity=".22"/><path d="M16 9.4v2.6M16 19.2v2.6M9.8 15.6h2.6M19.6 15.6h2.6M11.6 11.2l1.8 1.8M18.6 18.2l1.8 1.8M20.4 11.2l-1.8 1.8M13.4 18.2l-1.8 1.8"/><path d="M8.6 7.9a10.6 10.6 0 0 1 6-2.4" stroke-opacity=".55"/></svg></div>
            <div class="vt-tool-info">
              <div class="vt-tool-title"><?= VtI18n::htmlText('Malware File Scanner', $vtLanguage) ?> <span class="vt-tool-badge red" id="vttb-virus" style="display:none"></span></div>
              <div class="vt-tool-desc"><?= VtI18n::htmlText('Scan the files of many websites at once for viruses and malware, with pause, continue and a CPU limit', $vtLanguage) ?></div>
            </div>
          </div>
          <div class="vt-tool-open"><?= VtI18n::htmlText('Open &rarr;', $vtLanguage) ?></div>
        </div>
        <?php endif; ?>

        <div class="vt-tool-card" id="vtcard-dbscan" tabindex="0" onclick="vtToolSelect('dbscan')" onkeydown="if(event.key==='Enter')vtToolSelect('dbscan')"><div class="vt-tool-top"><div class="vt-tool-icon" style="color:#0891b2"><svg width="32" height="32" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="7" rx="8" ry="4"/><path d="M4 7v14c0 3 6 5 10 4M20 7v6M4 14c3 3 9 4 14 1"/><circle cx="23" cy="22" r="6"/><path d="m27 27 4 4"/></svg></div><div class="vt-tool-info"><div class="vt-tool-title"><?= VtI18n::htmlText('Database scan', $vtLanguage) ?> <span class="vt-tool-badge red" id="vttb-dbscan" style="display:none"></span></div><div class="vt-tool-desc"><?= VtI18n::htmlText('Looks inside each WordPress database for injected scripts, redirects, hidden spam links and a hijacked site address. Read-only: nothing is changed.', $vtLanguage) ?></div></div></div><div class="vt-tool-open"><?= VtI18n::htmlText('Open', $vtLanguage) ?> &rarr;</div></div>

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

        <!-- Pwned Admins -->
        <div class="vt-tool-card" id="vtcard-pwned" tabindex="0" onclick="vtToolSelect('pwned')" onkeydown="if(event.key==='Enter')vtToolSelect('pwned')"<?= $this->pwnedOn === false ? ' style="display:none"' : '' ?>>
          <div class="vt-tool-top">
            <div class="vt-tool-icon" style="color:#dc2626">
              <svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" aria-hidden="true" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6,27 V4 H26 V27 M4,28 H28 M16,4 V8 M10,8 H22 V11 L10,15 Z M7,23 H11 M21,23 H25 M21,22 A5,5 0 1 1 11,22 A5,5 0 1 1 21,22 M14,21 H14.2 M17.8,21 H18 M15,24 Q16,23 17,24"/></svg>
            </div>
            <div class="vt-tool-info">
              <div class="vt-tool-title">Pwned Admins <span class="vt-tool-badge red" id="vttb-pwned" style="display:none"></span></div>
              <div class="vt-tool-desc">Admin e-mail addresses found in known data breaches — change their passwords and enable two-factor login</div>
            </div>
          </div>
          <div class="vt-tool-open"><?= VtI18n::htmlText('Open &rarr;', $vtLanguage) ?></div>
        </div>

        <!-- Admin changes -->
        <div class="vt-tool-card" id="vtcard-adminwatch" tabindex="0" onclick="vtToolSelect('adminwatch')" onkeydown="if(event.key==='Enter')vtToolSelect('adminwatch')">
          <div class="vt-tool-top">
            <div class="vt-tool-icon" style="color:#d97706">
              <svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" aria-hidden="true" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13,6 Q16,1 19,6 L29,24 Q31,28 27,28 H5 Q1,28 3,24 Z M16,11 V18 M16,23 H16.1"/></svg>
            </div>
            <div class="vt-tool-info">
              <div class="vt-tool-title"><?= VtI18n::htmlText('Admin changes ', $vtLanguage) ?><span class="vt-tool-badge orange" id="vttb-adminwatch" style="display:none"></span></div>
              <div class="vt-tool-desc"><?= VtI18n::htmlText('New or changed admin accounts since the last hourly scan — approve what you did, investigate anything unexpected', $vtLanguage) ?></div>
            </div>
          </div>
          <div class="vt-tool-open"><?= VtI18n::htmlText('Open &rarr;', $vtLanguage) ?></div>
        </div>

        <!-- Orphan databases -->
        <div class="vt-tool-card" id="vtcard-frameworks" tabindex="0" onclick="vtNavigate('tools/frameworks')" onkeydown="if(event.key==='Enter')vtNavigate('tools/frameworks')">
          <div class="vt-tool-top"><div class="vt-tool-icon" style="color:#2563eb"><svg viewBox="0 0 32 32" width="52" height="52" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 9 13-6 13 6-13 6zm0 7 13 6 13-6M3 23l13 6 13-6"/></svg></div><div class="vt-tool-info"><div class="vt-tool-title"><?= VtI18n::htmlText('Frameworks', $vtLanguage) ?></div><div class="vt-tool-desc"><?= VtI18n::htmlText('Compact website lists grouped by detected framework', $vtLanguage) ?></div></div></div><div class="vt-tool-open"><?= VtI18n::htmlText('Open', $vtLanguage) ?> →</div>
        </div>
        <div class="vt-tool-card" id="vtcard-orphan" tabindex="0" onclick="vtToolSelect('orphan')" onkeydown="if(event.key==='Enter')vtToolSelect('orphan')">
          <div class="vt-tool-top">
            <div class="vt-tool-icon" style="color:#16a34a">
              <svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" aria-hidden="true" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6,20 V13 Q6,6 12,6 H21 Q27,6 27,13 V20 M6,13 H14 M19,13 H27 M12,7 Q10,9 10,13 M22,7 Q24,9 24,13 M14,12 H19 V17 H14 Z M2,23 Q5,23 7,21 Q10,19 13,22 Q16,25 19,22 Q22,19 25,22 Q28,25 30,22 M5,28 Q8,25 11,28 Q14,31 17,28 Q20,25 23,28 Q26,31 29,28"/></svg>
            </div>
            <div class="vt-tool-info">
              <div class="vt-tool-title">Orphan databases <span class="vt-tool-badge gray" id="vttb-orphan" style="display:none"></span></div>
              <div class="vt-tool-desc">WordPress databases for domains that no longer exist in DNS — back up and remove what is no longer needed</div>
            </div>
          </div>
          <div class="vt-tool-open"><?= VtI18n::htmlText('Open &rarr;', $vtLanguage) ?></div>
        </div>


        <!-- Log file scanner -->
        <div class="vt-tool-card" id="vtcard-logscan" tabindex="0" onclick="vtToolSelect('logscan')" onkeydown="if(event.key==='Enter')vtToolSelect('logscan')">
          <div class="vt-tool-top">
            <div class="vt-tool-icon" style="color:#e11d48">
              <svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" aria-hidden="true" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14,28 H6 V3 H18 L23,8 V13 M18,3 V8 H23 M10,10 H17 M10,14 H16 M10,18 H13 M10,22 H12"/><circle cx="21" cy="21" r="6"/><path d="M25.5,25.5 L30,30 M19,19 L23,23 M23,19 L19,23"/></svg>
            </div>
            <div class="vt-tool-info">
              <div class="vt-tool-title"><?= VtI18n::htmlText('Log file scanner', $vtLanguage) ?> <span class="vt-tool-badge red" id="vttb-logscan" style="display:none"></span></div>
              <div class="vt-tool-desc"><?= VtI18n::htmlText('Failed logins and comment posts of the past 24 hours on every website, from the access logs — open a site to see who attacks it and ban them', $vtLanguage) ?></div>
            </div>
          </div>
          <div class="vt-tool-open"><?= VtI18n::htmlText('Open &rarr;', $vtLanguage) ?></div>
        </div>

        <?php if ($this->isAdmin): ?>
        <div class="vt-tool-card" id="vtcard-bannedips" tabindex="0" onclick="vtToolSelect('bannedips')" onkeydown="if(event.key==='Enter')vtToolSelect('bannedips')">
          <div class="vt-tool-top"><div class="vt-tool-icon" style="color:#2563eb"><svg viewBox="0 0 32 32" width="52" height="52" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 3 28 8v8c0 6-7 11-12 14C11 27 4 22 4 16V8Z"/><circle cx="16" cy="15" r="6"/><path d="m12 11 8 8"/></svg></div><div class="vt-tool-info"><div class="vt-tool-title"><?= VtI18n::htmlText('Banned IP addresses', $vtLanguage) ?></div><div class="vt-tool-desc"><?= VtI18n::htmlText('Find blocked IP addresses, review failed logins, change ban durations or unban.', $vtLanguage) ?></div></div></div>
          <div class="vt-tool-open"><?= VtI18n::htmlText('Open', $vtLanguage) ?> →</div>
        </div>
        <?php endif; ?>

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

    <div class="vt-tool-section" id="vtool-dbscan"><div class="vt-card"><h3 class="vt-dbscanner-heading"><?= VtI18n::htmlText('Database scan', $vtLanguage) ?></h3><details class="vt-dbs-help"><summary><?= VtI18n::htmlText('About this scan', $vtLanguage) ?></summary><p class="hint"><?= VtI18n::htmlText('Signals for review, not proof of infection. Scanning does not change content. Trash runs only when selected.', $vtLanguage) ?></p><p class="hint"><?= VtI18n::htmlText('Online means matched in public HTML. Drafts, spam comments and internal form submissions are separated. A failed or partial public check is not proof that a finding is offline.', $vtLanguage) ?></p></details><p class="hint" id="vt-dbs-threat-status" role="status"></p><div class="vt-toolbar vt-dbs-filter-toolbar"><input class="vt-search" type="search" id="vt-dbs-search" autocomplete="off" placeholder="<?= VtI18n::htmlText('Search domain, database or customer', $vtLanguage) ?>" aria-label="<?= VtI18n::htmlText('Search domain, database or customer', $vtLanguage) ?>" oninput="vtDbsRender()"><label class="hint" style="display:inline-flex;align-items:center;gap:6px"><input type="checkbox" id="vt-dbs-orphans" onchange="vtDbsRender()"> <?= VtI18n::htmlText('Include orphaned databases', $vtLanguage) ?></label><select class="vt-framework-filter" id="vt-dbs-framework-filter" aria-label="<?= VtI18n::htmlText('Framework', $vtLanguage) ?>" onchange="vtDbsFrameworkFilter()"></select><div class="vt-dbs-filters vt-filters"><div class="vt-fgroup" data-dbs-category="all"><button type="button" class="vt-fbtn" data-dbs-filter="all" onclick="vtDbsFilter(this.dataset.dbsFilter)"><?= VtI18n::htmlText('All', $vtLanguage) ?></button><button type="button" class="vt-fcaret" data-dbs-menu="all" onclick="vtDbsToggleMenu(event,this.dataset.dbsMenu)" aria-label="<?= VtI18n::htmlText('Scan options', $vtLanguage) ?>" aria-haspopup="true" aria-expanded="false">▾</button><div class="vt-fmenu" id="vt-fmenu-dbs-all"><button type="button" data-dbs-scan="all" onclick="event.stopPropagation();vtDbsCategoryScan(this.dataset.dbsScan)"><?= VtI18n::htmlText('Rescan', $vtLanguage) ?></button></div></div><div class="vt-fgroup" data-dbs-category="infected"><button type="button" class="vt-fbtn" data-dbs-filter="infected" onclick="vtDbsFilter(this.dataset.dbsFilter)"><?= VtI18n::htmlText('Infected', $vtLanguage) ?></button><button type="button" class="vt-fcaret" data-dbs-menu="infected" onclick="vtDbsToggleMenu(event,this.dataset.dbsMenu)" aria-label="<?= VtI18n::htmlText('Scan options', $vtLanguage) ?>" aria-haspopup="true" aria-expanded="false">▾</button><div class="vt-fmenu" id="vt-fmenu-dbs-infected"><button type="button" data-dbs-scan="infected" onclick="event.stopPropagation();vtDbsCategoryScan(this.dataset.dbsScan)"><?= VtI18n::htmlText('Rescan', $vtLanguage) ?></button></div></div><div class="vt-fgroup" data-dbs-category="suspicious"><button type="button" class="vt-fbtn" data-dbs-filter="suspicious" onclick="vtDbsFilter(this.dataset.dbsFilter)"><?= VtI18n::htmlText('Suspicious', $vtLanguage) ?></button><button type="button" class="vt-fcaret" data-dbs-menu="suspicious" onclick="vtDbsToggleMenu(event,this.dataset.dbsMenu)" aria-label="<?= VtI18n::htmlText('Scan options', $vtLanguage) ?>" aria-haspopup="true" aria-expanded="false">▾</button><div class="vt-fmenu" id="vt-fmenu-dbs-suspicious"><button type="button" data-dbs-scan="suspicious" onclick="event.stopPropagation();vtDbsCategoryScan(this.dataset.dbsScan)"><?= VtI18n::htmlText('Rescan', $vtLanguage) ?></button></div></div><div class="vt-fgroup" data-dbs-category="review"><button type="button" class="vt-fbtn" data-dbs-filter="review" onclick="vtDbsFilter(this.dataset.dbsFilter)"><?= VtI18n::htmlText('Review', $vtLanguage) ?></button><button type="button" class="vt-fcaret" data-dbs-menu="review" onclick="vtDbsToggleMenu(event,this.dataset.dbsMenu)" aria-label="<?= VtI18n::htmlText('Scan options', $vtLanguage) ?>" aria-haspopup="true" aria-expanded="false">▾</button><div class="vt-fmenu" id="vt-fmenu-dbs-review"><button type="button" data-dbs-scan="review" onclick="event.stopPropagation();vtDbsCategoryScan(this.dataset.dbsScan)"><?= VtI18n::htmlText('Rescan', $vtLanguage) ?></button></div></div><div class="vt-fgroup" data-dbs-category="clean"><button type="button" class="vt-fbtn" data-dbs-filter="clean" onclick="vtDbsFilter(this.dataset.dbsFilter)"><?= VtI18n::htmlText('Clean', $vtLanguage) ?></button><button type="button" class="vt-fcaret" data-dbs-menu="clean" onclick="vtDbsToggleMenu(event,this.dataset.dbsMenu)" aria-label="<?= VtI18n::htmlText('Scan options', $vtLanguage) ?>" aria-haspopup="true" aria-expanded="false">▾</button><div class="vt-fmenu" id="vt-fmenu-dbs-clean"><button type="button" data-dbs-scan="clean" onclick="event.stopPropagation();vtDbsCategoryScan(this.dataset.dbsScan)"><?= VtI18n::htmlText('Rescan', $vtLanguage) ?></button></div></div><div class="vt-fgroup" data-dbs-category="stored-only"><button type="button" class="vt-fbtn" data-dbs-filter="stored-only" onclick="vtDbsFilter(this.dataset.dbsFilter)"><?= VtI18n::htmlText('Stored only', $vtLanguage) ?></button><button type="button" class="vt-fcaret" data-dbs-menu="stored-only" onclick="vtDbsToggleMenu(event,this.dataset.dbsMenu)" aria-label="<?= VtI18n::htmlText('Scan options', $vtLanguage) ?>" aria-haspopup="true" aria-expanded="false">▾</button><div class="vt-fmenu" id="vt-fmenu-dbs-stored-only"><button type="button" data-dbs-scan="stored-only" onclick="event.stopPropagation();vtDbsCategoryScan(this.dataset.dbsScan)"><?= VtI18n::htmlText('Rescan', $vtLanguage) ?></button></div></div><div class="vt-fgroup" data-dbs-category="approved"><button type="button" class="vt-fbtn" data-dbs-filter="approved" onclick="vtDbsFilter(this.dataset.dbsFilter)"><?= VtI18n::htmlText('Approved', $vtLanguage) ?></button><button type="button" class="vt-fcaret" data-dbs-menu="approved" onclick="vtDbsToggleMenu(event,this.dataset.dbsMenu)" aria-label="<?= VtI18n::htmlText('Scan options', $vtLanguage) ?>" aria-haspopup="true" aria-expanded="false">▾</button><div class="vt-fmenu" id="vt-fmenu-dbs-approved"><button type="button" data-dbs-scan="approved" onclick="event.stopPropagation();vtDbsCategoryScan(this.dataset.dbsScan)"><?= VtI18n::htmlText('Rescan', $vtLanguage) ?></button></div></div><div class="vt-fgroup" data-dbs-category="not-scanned"><button type="button" class="vt-fbtn" data-dbs-filter="not-scanned" onclick="vtDbsFilter(this.dataset.dbsFilter)"><?= VtI18n::htmlText('Not scanned', $vtLanguage) ?></button><button type="button" class="vt-fcaret" data-dbs-menu="not-scanned" onclick="vtDbsToggleMenu(event,this.dataset.dbsMenu)" aria-label="<?= VtI18n::htmlText('Scan options', $vtLanguage) ?>" aria-haspopup="true" aria-expanded="false">▾</button><div class="vt-fmenu" id="vt-fmenu-dbs-not-scanned"><button type="button" data-dbs-scan="not-scanned" onclick="event.stopPropagation();vtDbsCategoryScan(this.dataset.dbsScan)"><?= VtI18n::htmlText('Scan all', $vtLanguage) ?></button></div></div></div></div><div class="vt-tool-find"><button type="button" class="vt-btn" id="vt-dbs-stop" style="display:none" onclick="dbsStop=true"><?= VtI18n::htmlText('Stop', $vtLanguage) ?></button><div class="vt-dbs-view-controls"><div class="vt-seg" id="vt-dbs-view"><button type="button" data-mode="group" onclick="vtDbsGroup('client')"><?= VtI18n::htmlText('Grouped', $vtLanguage) ?></button><button type="button" data-mode="sort" onclick="vtDbsGroup('none')"><?= VtI18n::htmlText('Sort', $vtLanguage) ?></button></div><span id="vt-dbs-collapse-wrap"><label><input type="checkbox" id="vt-dbs-collapse" onchange="vtDbsCollapse(this.checked)"> <?= VtI18n::htmlText('Collapsed', $vtLanguage) ?></label></span></div></div><div id="vt-dbs-progress" class="vt-dbs-progress" role="status" aria-live="polite" hidden></div><p id="vt-dbs-error" class="bad" role="alert" style="display:none"></p><div class="vt-tbl-wrap"><table class="vt-dbs-table"><thead><tr><th><button type="button" class="vt-dbs-sort" onclick="vtDbsSort('domain')"><?= VtI18n::htmlText('Site / database', $vtLanguage) ?> ↕</button></th><th><button type="button" class="vt-dbs-sort" onclick="vtDbsSort('verdict')"><?= VtI18n::htmlText('Verdict', $vtLanguage) ?> ↕</button></th><th><button type="button" class="vt-dbs-sort" onclick="vtDbsSort('online')"><?= VtI18n::htmlText('Findings / confirmed online', $vtLanguage) ?> ↕</button></th><th><button type="button" class="vt-dbs-sort" onclick="vtDbsSort('last')"><?= VtI18n::htmlText('Last scan', $vtLanguage) ?> ↕</button></th><th><?= VtI18n::htmlText('Actions', $vtLanguage) ?></th></tr></thead><tbody id="vt-dbs-rows"></tbody></table></div></div></div>

    <!-- ── Tool sections ─────────────────────────────────────────── -->

<?php if ($this->isAdmin): ?>
    <div class="vt-tool-section" id="vtool-virus">
      <div class="vt-card" style="max-width:100%">
        <div class="vt-vs-hero">
          <div class="vt-vs-title"><h3><?= VtI18n::htmlText('Malware File Scanner', $vtLanguage) ?></h3>
            <span><?= VtI18n::htmlText('Scans the files of many websites at once with the Stingy anti-virus Scanner. Website code is never executed and no VirusTotal credits are used.', $vtLanguage) ?></span></div>
          <div class="vt-vs-state" id="vt-vs-state"></div>
        </div>
        <div class="vt-vs-bar">
          <div class="vt-vs-actions">
            <button type="button" class="vt-btn primary" id="vt-vs-scan-sel" onclick="vtVsScanSelected()" disabled><?= VtI18n::htmlText('Scan selected', $vtLanguage) ?> <span id="vt-vs-selcnt"></span></button>
            <button type="button" class="vt-btn" id="vt-vs-scan-shown" onclick="vtVsScanShown()"><?= VtI18n::htmlText('Scan all shown', $vtLanguage) ?></button>
            <span class="vt-vs-sep"></span>
            <button type="button" class="vt-btn ghost vt-vs-ctl" id="vt-vs-pause" onclick="vtVsControl('pause')" title="<?= VtI18n::htmlText('Running scans stop with a checkpoint; waiting scans keep their place', $vtLanguage) ?>">⏸ <?= VtI18n::htmlText('Pause', $vtLanguage) ?></button>
            <button type="button" class="vt-btn ghost vt-vs-ctl" id="vt-vs-continue" onclick="vtVsControl('continue')" title="<?= VtI18n::htmlText('Paused scans continue where they stopped', $vtLanguage) ?>">▶ <?= VtI18n::htmlText('Continue', $vtLanguage) ?></button>
            <button type="button" class="vt-btn ghost vt-vs-ctl danger" id="vt-vs-stop" onclick="vtVsControl('stop')" title="<?= VtI18n::htmlText('Cancel all waiting scans and stop the running ones', $vtLanguage) ?>">■ <?= VtI18n::htmlText('Stop', $vtLanguage) ?></button>
          </div>
          <div class="vt-vs-tune">
            <label class="vt-vs-cpu" title="<?= VtI18n::htmlText('How much of one CPU core each scan may use. Lower is gentler on the websites, but slower.', $vtLanguage) ?>"><span><?= VtI18n::htmlText('CPU per scan', $vtLanguage) ?></span>
              <input type="range" id="vt-vs-cpu" min="10" max="100" step="10" value="100" oninput="vtVsCpuShow(this.value)" onchange="vtVsTune('cpu',this.value)"><output id="vt-vs-cpu-out">100%</output></label>
            <label class="vt-vs-cpu" title="<?= VtI18n::htmlText('How fast each scan may read from disk. Lower keeps websites fast when the disk is busy, but scans take longer.', $vtLanguage) ?>"><span><?= VtI18n::htmlText('Disk read per scan', $vtLanguage) ?></span>
              <input type="range" id="vt-vs-io" min="0" max="7" step="1" value="7" oninput="vtVsIoShow(this.value)" onchange="vtVsTuneIo(this.value)"><output id="vt-vs-io-out" style="min-width:76px"></output></label>
            <label class="vt-vs-conc"><span><?= VtI18n::htmlText('Simultaneous scans', $vtLanguage) ?></span>
              <select id="vt-vs-conc" onchange="vtVsTune('concurrency',this.value)"><option value="1">1</option><option value="2">2</option><option value="3">3</option><option value="4">4</option></select></label>
          </div>
        </div>
        <div class="vt-toolbar" style="margin-top:12px">
          <input class="vt-search" type="search" id="vt-vs-search" placeholder="<?= VtI18n::htmlText('Search website', $vtLanguage) ?>" aria-label="<?= VtI18n::htmlText('Search website', $vtLanguage) ?>" oninput="vtVsRender()" style="width:240px">
          <div class="vt-filters" id="vt-vs-filters">
            <button class="vt-fbtn active" data-vsf="all" onclick="vtVsFilter('all')"><?= VtI18n::htmlText('All', $vtLanguage) ?> <strong id="vt-vs-c-all">0</strong></button>
            <button class="vt-fbtn" data-vsf="infected" onclick="vtVsFilter('infected')"><span class="vt-dot dot-r"></span> <?= VtI18n::htmlText('Infected', $vtLanguage) ?> <strong id="vt-vs-c-infected">0</strong></button>
            <button class="vt-fbtn" data-vsf="clean" onclick="vtVsFilter('clean')"><span class="vt-dot dot-g"></span> <?= VtI18n::htmlText('Clean', $vtLanguage) ?> <strong id="vt-vs-c-clean">0</strong></button>
            <button class="vt-fbtn" data-vsf="none" onclick="vtVsFilter('none')"><span class="vt-dot"></span> <?= VtI18n::htmlText('Not scanned', $vtLanguage) ?> <strong id="vt-vs-c-none">0</strong></button>
            <button class="vt-fbtn" data-vsf="busy" onclick="vtVsFilter('busy')"><span class="vt-dot dot-b"></span> <?= VtI18n::htmlText('Scanning', $vtLanguage) ?> <strong id="vt-vs-c-busy">0</strong></button>
          </div>
        </div>
        <div id="vt-vs-list"><span class="hint"><?= VtI18n::htmlText('Loading…', $vtLanguage) ?></span></div>
      </div>
    </div>
<?php endif; ?>

    <div class="vt-tool-section" id="vtool-logscan">
      <div class="vt-card" style="max-width:100%">
        <h3 style="display:flex;align-items:center;gap:10px;flex-wrap:wrap"><?= VtI18n::htmlText('Log file scanner', $vtLanguage) ?> <span class="hint" style="font-weight:400" id="vt-lsc-sub"></span><button type="button" class="vt-btn primary vt-scan-action" style="margin-left:auto" id="vt-lsc-scan" onclick="vtLscLoad(true)"><?= VtI18n::htmlText('Scan now', $vtLanguage) ?></button></h3>
        <div class="hint"><?= VtI18n::htmlText('Failed logins and comment posts of the past 24 hours, per website, from the access logs of every site on this server. Click a website for the full access log scan: the attacking addresses, the user names they tried, and a Ban button.', $vtLanguage) ?></div>
        <div class="vt-toolbar" style="margin-top:10px">
          <input class="vt-search" type="search" id="vt-lsc-search" placeholder="<?= VtI18n::htmlText('Search website', $vtLanguage) ?>" aria-label="<?= VtI18n::htmlText('Search website', $vtLanguage) ?>" oninput="vtLscRender()" style="width:260px">
          <label class="hint" style="display:inline-flex;align-items:center;gap:5px"><input type="checkbox" id="vt-lsc-active" checked onchange="vtLscRender()"> <?= VtI18n::htmlText('Only websites with activity', $vtLanguage) ?></label>
          <div class="vt-spacer"></div>
          <label class="hint" for="vt-lsc-period"><?= VtI18n::htmlText('Log period', $vtLanguage) ?></label><select id="vt-lsc-period" onchange="vtLscPeriodChange(this.value)"><option value="3600"><?= VtI18n::htmlText('Last hour', $vtLanguage) ?></option><option value="86400" selected><?= VtI18n::htmlText('1 day', $vtLanguage) ?></option><option value="172800"><?= VtI18n::htmlText('2 days', $vtLanguage) ?></option><option value="604800"><?= VtI18n::htmlText('1 week', $vtLanguage) ?></option></select>
        </div>
        <div id="vt-lsc-list"><span class="hint"><?= VtI18n::htmlText('Loading…', $vtLanguage) ?></span></div>
      </div>
    </div>

    <div class="vt-tool-section" id="vtool-pwned">
      <div class="vt-card" style="max-width:100%">
        <h3 style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">Pwned Admins <span class="hint" style="font-weight:400" id="vt-pw-sub"></span>
          <span style="flex:1"></span><span id="vt-pw-actions"></span></h3>
        <div class="hint">The administrator accounts of every WordPress, Joomla, Drupal, Wotan, Nextcloud, WHMCS and Laravel site, and whether their e-mail address appears in a known data breach.
          A breached address means a password used with it may be known: change the WordPress password (and any other place it was used) and turn on two-factor login.
          Each address is checked once; the result stays valid, so it is never checked again.</div>
        <div id="vt-pw-src"></div>
        <div id="vt-pw-note"></div>
        <div id="vt-pw-fix"></div>
        <div class="vt-toolbar" style="margin-top:6px">
          <input class="vt-search" type="text" id="vt-pw-search" placeholder="<?= VtI18n::htmlText('Search site, customer, login, e-mail or breach...', $vtLanguage) ?>" oninput="vtRenderPwned()" style="width:300px">
          <div class="vt-filters">
            <button class="vt-fbtn active" data-pwf="all" onclick="vtPwFilter('all')"><?= VtI18n::htmlText('All ', $vtLanguage) ?><strong id="vt-pw-cnt-all">0</strong></button>
            <button class="vt-fbtn" data-pwf="bad" onclick="vtPwFilter('bad')"><span class="vt-dot dot-r"></span> Pwned <strong id="vt-pw-cnt-bad">0</strong></button>
            <button class="vt-fbtn" data-pwf="ok" onclick="vtPwFilter('ok')"><span class="vt-dot dot-g"></span><?= VtI18n::htmlText(' Not pwned ', $vtLanguage) ?><strong id="vt-pw-cnt-ok">0</strong></button>
            <button class="vt-fbtn" data-pwf="new" onclick="vtPwFilter('new')"><span class="vt-dot dot-gr"></span><?= VtI18n::htmlText(' Not tested ', $vtLanguage) ?><strong id="vt-pw-cnt-new">0</strong></button>
          </div>
          <div class="vt-spacer"></div>
          <div class="vt-seg" id="vt-pw-view"><button data-v="group" onclick="vtPwView('group')" title="<?= VtI18n::htmlText('One block per site', $vtLanguage) ?>"><?= VtI18n::htmlText('Group', $vtLanguage) ?></button><button data-v="sort" onclick="vtPwView('sort')" title="<?= VtI18n::htmlText('One row per e-mail address, with the sites it administers; click a column to sort', $vtLanguage) ?>"><?= VtI18n::htmlText('Sort', $vtLanguage) ?></button></div>
        </div>
        <div id="vt-pw-list"><span class="hint"><?= VtI18n::htmlText('Loading…', $vtLanguage) ?></span></div>
        <div class="vt-tr-title"><?= VtI18n::htmlText('Other e-mail addresses ', $vtLanguage) ?><span class="hint"><?= VtI18n::htmlText('(added by hand, for example your own or a customer\'s)', $vtLanguage) ?></span></div>
        <div class="vt-pw-add"><input type="email" id="vt-pw-new" placeholder="name@example.com" autocomplete="off" onkeydown="if(event.key==='Enter')vtPwAdd()"><button type="button" class="vt-btn primary" onclick="vtPwAdd()"><?= VtI18n::htmlText('Add address', $vtLanguage) ?></button><span id="vt-pw-addmsg" class="hint"></span></div>
        <div id="vt-pw-custom"></div>
        <div class="hint" id="vt-pw-attr" style="margin-top:12px"></div>
      </div>
    </div>

    <div class="vt-tool-section" id="vtool-adminwatch">
      <h3 style="margin:0 0 12px"><?= VtI18n::htmlText('Admin changes ', $vtLanguage) ?><span class="hint" style="font-weight:400"><?= VtI18n::htmlText('New or changed admin accounts since the last hourly scan', $vtLanguage) ?></span></h3>
      <div id="vt-aw-box"></div>
    </div>

    <?php if ($this->isAdmin): ?>
    <div class="vt-tool-section" id="vtool-bannedips"><div class="vt-card" style="max-width:100%">
      <h3><?= VtI18n::htmlText('Banned IP addresses', $vtLanguage) ?></h3>
      <div class="vt-toolbar"><input id="vt-ban-search" class="vt-search" type="search" placeholder="<?= VtI18n::htmlText('Search IP address or website', $vtLanguage) ?>" aria-label="<?= VtI18n::htmlText('Search IP address or website', $vtLanguage) ?>" oninput="vtBanListSearch()"><span class="hint" id="vt-ban-search-count" role="status"></span><button type="button" class="vt-btn ghost" onclick="vtTrackPageLoad(vtBanSetLoad(),vtI18n.text('Loading…'))"><?= VtI18n::htmlText('Refresh list', $vtLanguage) ?></button></div>
      <p class="hint"><?= VtI18n::htmlText('Addresses banned with the Ban button. Bans made in the tools themselves are not listed here.', $vtLanguage) ?></p>
      <div id="vt-banlist"><span class="vt-spin"></span></div>
    </div></div>
    <?php endif; ?>

    <div class="vt-tool-section" id="vtool-frameworks"><div class="vt-card" style="max-width:100%"><h3><?= VtI18n::htmlText('Frameworks', $vtLanguage) ?></h3><div class="vt-toolbar"><input id="vt-fw-tool-search" class="vt-search" type="search" placeholder="<?= VtI18n::htmlText('Search domain or framework', $vtLanguage) ?>" aria-label="<?= VtI18n::htmlText('Search domain or framework', $vtLanguage) ?>" oninput="vtFrameworkToolSearch()"><select id="vt-fw-tool-filter" class="vt-framework-filter" aria-label="<?= VtI18n::htmlText('Framework', $vtLanguage) ?>" onchange="vtFrameworkToolFilter(this.value)"></select><span class="hint" id="vt-fw-tool-count" role="status"></span><button type="button" class="vt-btn ghost" id="vt-fw-tool-refresh" onclick="vtFrameworkToolLoad(true)"><?= VtI18n::htmlText('Refresh list', $vtLanguage) ?></button></div><p class="bad" id="vt-fw-tool-error" role="alert" hidden></p><div id="vt-fw-tool-list"><p class="hint"><?= VtI18n::htmlText('Loading…', $vtLanguage) ?></p></div></div></div>

    <div class="vt-tool-section" id="vtool-orphan">
      <div class="vt-card vt-rel" id="vt-rel">
        <h3><?= VtI18n::htmlText('Orphan databases', $vtLanguage) ?> <span class="vt-rel-cnt" id="vt-rel-cnt"></span></h3>
        <p class="hint"><?= VtI18n::htmlText('Unused databases may retain personal data, old credentials or passwords stored without encryption. A disconnected website does not make its database safe. Review each database, back up anything you need, and remove unused databases in Plesk.', $vtLanguage) ?></p>

        <div class="vt-orph-bar">
          <input type="search" id="vt-orph-q" class="vt-orph-q" placeholder="<?= VtI18n::htmlText('Search domain, database, prefix or subscription&hellip;', $vtLanguage) ?>" oninput="vtOrphanFilter()" aria-label="<?= VtI18n::htmlText('Search orphan databases', $vtLanguage) ?>">
          <span class="hint" id="vt-orph-shown"></span>
        </div>
        <div class="vt-tbl-wrap">
          <table class="vt-orph-tbl">
            <thead>
              <tr id="vt-orph-head">
                <th data-ocol="domain"><?= VtI18n::htmlText('Domain', $vtLanguage) ?></th>
                <th data-ocol="db">Database</th>
                <th data-ocol="tables" class="num">Tables</th>
                <th data-ocol="size" class="num"><?= VtI18n::htmlText('Size', $vtLanguage) ?></th>
                <th data-ocol="kind"><?= VtI18n::htmlText('Why orphan', $vtLanguage) ?></th>
                <th data-ocol="clam">ClamAV</th>
                <th class="vt-orph-act"><?= VtI18n::htmlText('Actions', $vtLanguage) ?></th>
              </tr>
            </thead>
            <tbody id="vt-tbody-rel"></tbody>
          </table>
        </div>
      </div>
    </div>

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
        and listed under Infected, Suspicious or Clean, marked <span class="vt-ext"><?= VtI18n::htmlText('External', $vtLanguage) ?></span>. ClamAV, Maldet, Imunify and Pwned? do not apply: its files and accounts are not on this server.</div>
      <div class="vt-pw-add"><input type="text" id="vt-ext-new" placeholder="example.com" autocomplete="off" spellcheck="false" onkeydown="if(event.key==='Enter')vtExtAdd()"><button type="button" class="vt-btn primary" onclick="vtExtAdd()"><?= VtI18n::htmlText('Add site', $vtLanguage) ?></button><span id="vt-ext-msg" class="hint"></span></div>
      <div id="vt-ext-list"></div>
    </div>

    <div class="vt-set-group" id="vt-grp-server" data-toc-group="<?= VtI18n::htmlText('Scanners', $vtLanguage) ?>"><h2><?= VtI18n::htmlText('Scanners', $vtLanguage) ?></h2><span><?= VtI18n::htmlText('File and database scanners, quarantine and admin accounts', $vtLanguage) ?></span></div>
    <div class="vt-card" id="vt-set-scanners" data-toc="<?= VtI18n::htmlText('File scanners', $vtLanguage) ?>">
      <h3 style="display:flex;align-items:center;gap:10px"><?= VtI18n::htmlText('Internal serverside file scanners
        ', $vtLanguage) ?><div style="flex:1"></div>
        <button class="vt-btn ghost" type="button" onclick="vtDetectScanners()" id="vt-sc-detect"><?= VtI18n::htmlText('Re-detect engines', $vtLanguage) ?></button></h3>

      <div class="hint" style="margin-bottom:10px"><?= VtI18n::htmlText('The built-in scanner runs with site scans. Antivirus scans use ClamAV or Maldet; Imunify reads existing results.', $vtLanguage) ?></div>
      <div class="vt-sc-layout"><div class="vt-sc-main">
      <section id="vt-native-settings" class="vt-native-settings">
        <header class="vt-nat-head"><img src="<?= htmlspecialchars(($this->baseUrl ?: '') . 'images/logo-128.png') ?>" width="40" height="40" alt="">
          <div class="vt-nat-title"><h4><?= VtI18n::htmlText('Stingy File scanner', $vtLanguage) ?></h4>
            <span><?= VtI18n::htmlText('Built in and always enabled. Runs alongside site scans without VirusTotal credits. Website code is never executed.', $vtLanguage) ?></span></div>
          <span class="vt-nat-live"><i></i><?= VtI18n::htmlText('Always active', $vtLanguage) ?></span></header>
        <div id="vt-native-status" class="vt-nat-chips"></div>
<?php if ($this->isAdmin): ?>
        <div class="vt-native-options">
          <div class="vt-nat-opt vt-nat-depth">
            <label class="vt-nat-depth-pick"><span class="vt-nat-lbl"><?= VtI18n::htmlText('Scan depth', $vtLanguage) ?></span><select id="vt-native-profile" onchange="vtNativeOptionsChanged()"><option value="quick"><?= VtI18n::htmlText('Quick', $vtLanguage) ?></option><option value="balanced"><?= VtI18n::htmlText('Balanced', $vtLanguage) ?></option><option value="thorough"><?= VtI18n::htmlText('Thorough', $vtLanguage) ?></option></select>
              <span class="vt-nat-help" id="vt-native-profile-info"></span></label>
            <div class="vt-nat-limits" id="vt-native-limits" aria-live="polite"></div>
          </div>
          <label class="vt-nat-opt"><span class="vt-nat-lbl"><?= VtI18n::htmlText('Signature source', $vtLanguage) ?></span><select id="vt-native-abusech" onchange="vtNativeOptionsChanged()"><option value="fixed"><?= VtI18n::htmlText('Internal / fixed signatures', $vtLanguage) ?></option><option value="abusech"><?= VtI18n::htmlText('Internal signatures + abuse.ch', $vtLanguage) ?></option></select>
            <span class="vt-nat-help"><?= VtI18n::htmlText('Shares the existing URLhaus/ThreatFox downloads and Auth-Key with the database scanner. Checks active and decoded script destinations locally. No files are uploaded.', $vtLanguage) ?> <a href="#vt-set-dbscanner" onclick="vtTocGo(event,'vt-set-dbscanner')"><?= VtI18n::htmlText('abuse.ch downloads on this server', $vtLanguage) ?></a></span></label>
          <div class="vt-nat-opt"><span class="vt-nat-lbl"><?= VtI18n::htmlText('Extra signatures', $vtLanguage) ?></span>
            <span class="vt-sig-src"><label><input type="checkbox" id="vt-native-maldet" onchange="vtNativeOptionsChanged()"> <?= VtI18n::htmlText('Maldet signatures', $vtLanguage) ?></label> <span class="hint" id="vt-native-maldet-info"></span></span>
            <span class="vt-sig-src"><label><input type="checkbox" id="vt-native-clamav" onchange="vtNativeOptionsChanged()"> <?= VtI18n::htmlText('ClamAV hash databases', $vtLanguage) ?></label> <span class="hint" id="vt-native-clamav-info"></span></span>
            <span class="vt-nat-help"><?= VtI18n::htmlText('Uses the signature files Maldet and ClamAV already keep up to date on this server: known malware files by hash, and Maldet’s byte patterns. ClamAV’s full engine databases stay with the ClamAV scanner. Nothing is downloaded or uploaded.', $vtLanguage) ?></span></div>
          <label class="vt-nat-opt"><span class="vt-nat-lbl"><?= VtI18n::htmlText('Detection sensitivity', $vtLanguage) ?></span><select id="vt-native-review-php" onchange="vtNativeOptionsChanged()"><option value="strict"><?= VtI18n::htmlText('Recognised injection patterns only', $vtLanguage) ?></option><option value="review"><?= VtI18n::htmlText('Also review encoded PHP execution', $vtLanguage) ?></option></select>
            <span class="vt-nat-help"><?= VtI18n::htmlText('Deeper scans cover more source files and can find more issues, but use more CPU, disk reads and time. Broader PHP review can also flag legitimate code. Images remain excluded; incomplete coverage is reported.', $vtLanguage) ?></span></label>
          <label class="vt-nat-opt"><span class="vt-nat-lbl"><?= VtI18n::htmlText('Simultaneous site scans', $vtLanguage) ?></span><select id="vt-native-concurrency"><option value="1">1</option><option value="2">2</option><option value="3">3</option><option value="4">4</option></select>
            <span class="vt-nat-help"><?= VtI18n::htmlText('Default: 1 simultaneous scan. More scans use more CPU, memory and disk I/O. Sites sharing a webroot remain sequential. Lower limits apply after running scans finish.', $vtLanguage) ?></span></label>
        </div>
        <fieldset class="vt-cache-rem" id="vt-cache-rem"><legend><?= VtI18n::htmlText('Cache Malware Remediation', $vtLanguage) ?></legend>
          <p class="vt-nat-help"><?= VtI18n::htmlText('Cache files are temporary files generated by websites and applications. StingyScan can automatically remove confirmed malicious cache files because they can normally be regenerated. Removing infected cache files does not necessarily remove the original source of the infection.', $vtLanguage) ?></p>
          <div class="vt-cache-rem-opts" role="radiogroup">
            <label><input type="radio" name="vt-cache-action" value="delete"> <b><?= VtI18n::htmlText('Delete', $vtLanguage) ?></b> <span class="def">(<?= VtI18n::htmlText('default', $vtLanguage) ?>)</span><span class="vt-nat-help"><?= VtI18n::htmlText('Automatically delete confirmed malicious files in verified disposable cache directories. Executable files (such as .php) are quarantined instead.', $vtLanguage) ?></span></label>
            <label><input type="radio" name="vt-cache-action" value="quarantine"> <b><?= VtI18n::htmlText('Quarantine', $vtLanguage) ?></b><span class="vt-nat-help"><?= VtI18n::htmlText('Automatically move confirmed malicious cache files to the StingyScan quarantine.', $vtLanguage) ?></span></label>
            <label><input type="radio" name="vt-cache-action" value="off"> <b><?= VtI18n::htmlText('Off', $vtLanguage) ?></b><span class="vt-nat-help"><?= VtI18n::htmlText('Detect and report malware in cache directories without automatically removing it.', $vtLanguage) ?></span></label>
          </div>
          <p class="vt-nat-help"><?= VtI18n::htmlText('Only confirmed detections in cache folders of a verified application and cache plugin are handled. Heuristic findings, unknown cache folders and protected files (.htaccess, index.php, configuration) are always left for your review. Cache folders are scanned in every mode.', $vtLanguage) ?></p>
        </fieldset>
        <fieldset class="vt-cache-rem" id="vt-cleanup-procs"><legend><?= VtI18n::htmlText('Processes during malware cleanup', $vtLanguage) ?></legend>
          <p class="vt-nat-help"><?= VtI18n::htmlText('During malware cleanup, stop processes of the file owner that run the detected file or hold it open, so they cannot restore it. Web servers, workers shared by several accounts, root and system processes are never stopped.', $vtLanguage) ?></p>
          <div class="vt-cache-rem-opts" role="radiogroup">
            <label><input type="radio" name="vt-cleanup-procs" value="report"> <b><?= VtI18n::htmlText('Report only', $vtLanguage) ?></b> <span class="def">(<?= VtI18n::htmlText('default', $vtLanguage) ?>)</span><span class="vt-nat-help"><?= VtI18n::htmlText('Nothing is stopped; each process that would be stopped is listed in the malware history and the StingyScan log.', $vtLanguage) ?></span></label>
            <label><input type="radio" name="vt-cleanup-procs" value="stop"> <b><?= VtI18n::htmlText('Stop process', $vtLanguage) ?></b><span class="vt-nat-help"><?= VtI18n::htmlText('Stops at most 5 processes per cleanup, right before the file is cleaned, quarantined or deleted. Each stop is listed in the malware history and the StingyScan log.', $vtLanguage) ?></span></label>
            <label><input type="radio" name="vt-cleanup-procs" value="off"> <b><?= VtI18n::htmlText('Off', $vtLanguage) ?></b><span class="vt-nat-help"><?= VtI18n::htmlText('Processes are not checked.', $vtLanguage) ?></span></label>
          </div>
          <p class="vt-nat-help"><?= VtI18n::htmlText('Applies to Stingy File scanner CLEAN, Quarantine and automatic cache remediation. Imunify cleanups follow Imunify’s own setting.', $vtLanguage) ?></p>
        </fieldset>
        <fieldset class="vt-cache-rem" id="vt-ignore"><legend><?= VtI18n::htmlText('Ignore list', $vtLanguage) ?></legend>
          <p class="vt-nat-help"><?= VtI18n::htmlText('Files and folders on this list are not reported by the StingyScan file scanners, whatever their content. A folder covers everything below it. Findings stay on record as ignored. Imunify’s own ignore list is shown for reference and is managed in Imunify.', $vtLanguage) ?></p>
          <div class="vt-ign-add">
            <input type="text" class="vt-search" id="vt-ign-path" autocomplete="off" spellcheck="false" placeholder="/var/www/vhosts/example.com/httpdocs/tool.php" aria-label="<?= VtI18n::htmlText('File or folder', $vtLanguage) ?>">
            <input type="text" class="vt-search" id="vt-ign-note" autocomplete="off" maxlength="200" placeholder="<?= VtI18n::htmlText('Reason (optional)', $vtLanguage) ?>" aria-label="<?= VtI18n::htmlText('Reason (optional)', $vtLanguage) ?>">
            <button type="button" class="vt-btn" onclick="vtIgnoreAdd()"><?= VtI18n::htmlText('Add to ignore list', $vtLanguage) ?></button>
          </div>
          <div class="vt-ign-tools"><input type="search" class="vt-search" id="vt-ign-search" autocomplete="off" placeholder="<?= VtI18n::htmlText('Search path, reason or user', $vtLanguage) ?>" aria-label="<?= VtI18n::htmlText('Search path, reason or user', $vtLanguage) ?>" oninput="vtIgnoreRender()"><span class="hint" id="vt-ign-count"></span></div>
          <div id="vt-ign-list" class="vt-tbl-wrap"><span class="hint"><?= VtI18n::htmlText('Loading…', $vtLanguage) ?></span></div>
        </fieldset>
        <div class="vt-nat-foot">ⓘ <?= VtI18n::htmlText('Save settings to apply these choices to the next scan. Cached analysis is invalidated when the policy changes.', $vtLanguage) ?></div>
<?php else: ?>
        <div class="vt-nat-foot"><?= VtI18n::htmlText('Set by the administrator', $vtLanguage) ?></div>
<?php endif; ?>
      </section>
      <div id="vt-sc-list"><span class="hint"><?= VtI18n::htmlText('Loading…', $vtLanguage) ?></span></div>
      </div>
      <aside class="vt-sig-panel" id="vt-sig-panel" aria-live="polite"><h4><?= VtI18n::htmlText('Signature sources', $vtLanguage) ?></h4><span class="hint"><?= VtI18n::htmlText('Loading…', $vtLanguage) ?></span></aside>
      </div>
      <span class="vt-smsg" id="vt-sc-msg"></span>
      <div class="vt-save-row"><button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button><span class="hint"><?= VtI18n::htmlText('Scanner switches save immediately. Save settings to apply request limits.', $vtLanguage) ?></span></div>
    </div>

<?php if ($this->isAdmin): ?>
    <div class="vt-card" id="vt-set-dbscanner" data-toc="<?= VtI18n::htmlText('Stingy DB comment spam scanner', $vtLanguage) ?>">
      <h3 class="vt-dbscanner-heading"><img class="vt-dbscanner-logo" src="<?= htmlspecialchars(($this->baseUrl ?: '') . 'images/logo-128.png') ?>" alt="" width="32" height="32"><?= VtI18n::htmlText('Stingy DB comment spam scanner', $vtLanguage) ?></h3>
      <p class="hint"><?= VtI18n::htmlText('Scans WordPress database content for injected scripts, redirects, hidden spam links and suspicious links. The same Scan action checks whether findings are visible on public pages. Nothing in WordPress is changed.', $vtLanguage) ?></p>
      <p class="hint"><?= VtI18n::htmlText('Built into Stingy Scanner; no ClamAV or Maldet installation is needed. Optional URLhaus and ThreatFox lists improve malicious-host detection. Matching happens locally; your database content is not sent to abuse.ch.', $vtLanguage) ?> <span><?= VtI18n::htmlText('Live WordPress sites are checked daily in the background. Disconnected databases remain manual.', $vtLanguage) ?></span></p>
<div class="vt-field wide" style="margin:12px 0"><label><input type="checkbox" id="vt-dbs-email-links"> <?= VtI18n::htmlText('Allow encoded email links', $vtLanguage) ?></label><div class="hint"><?= VtI18n::htmlText('Whitelist recognised email-hiding links only. Other encoded code, redirects and suspicious scripts are still checked. Rescan after changing this setting.', $vtLanguage) ?></div></div><div class="vt-field wide" style="margin:12px 0"><label for="vt-dbs-allow"><?= VtI18n::htmlText('Allowed script hosts (database scan)', $vtLanguage) ?></label><textarea id="vt-dbs-allow" rows="4" style="width:100%;max-width:640px" placeholder="cdn.example.org"></textarea><div class="hint"><?= VtI18n::htmlText('One host per line. Trusted hosts and their subdomains are excluded from external script and iframe warnings.', $vtLanguage) ?></div></div><div class="vt-field wide" style="margin:12px 0"><label for="vt-abusech-key"><?= VtI18n::htmlText('abuse.ch Auth-Key', $vtLanguage) ?></label><div class="vt-dbs-actions"><input type="password" id="vt-abusech-key" autocomplete="new-password" spellcheck="false" style="max-width:350px;width:100%"><button type="button" class="vt-btn ghost" onclick="vtThreatKeyTest(this)"><?= VtI18n::htmlText('Test', $vtLanguage) ?></button><span id="vt-abusech-test" role="status" aria-live="polite"></span></div><p class="hint"><a href="https://auth.abuse.ch/" target="_blank" rel="noopener"><?= VtI18n::htmlText('Get an abuse.ch key', $vtLanguage) ?></a> · <?= VtI18n::htmlText('Each server needs its own key. Nothing is downloaded before a key is saved.', $vtLanguage) ?></p><label><input type="checkbox" id="vt-threatfox-on"> <?= VtI18n::htmlText('Also use ThreatFox domains', $vtLanguage) ?></label><br><label><input type="checkbox" id="vt-abusech-clear"> <?= VtI18n::htmlText('Remove stored abuse.ch key', $vtLanguage) ?></label></div><div id="vt-abusech-downloads" style="margin-top:16px" aria-live="polite"></div><button type="button" class="vt-btn ghost" onclick="vtThreatStatusRefresh(this)"><?= VtI18n::htmlText('Refresh download status', $vtLanguage) ?></button>
      <div class="vt-save-row"><button type="button" class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button><a class="vt-btn ghost" href="#/tools/dbscan" onclick="event.preventDefault();vtNavigate('tools/dbscan')"><?= VtI18n::htmlText('Open Database scan', $vtLanguage) ?> →</a></div>
    </div>
<?php endif; ?>

    <div class="vt-card" id="vt-q-card" style="display:none" data-toc="<?= VtI18n::htmlText('Quarantine', $vtLanguage) ?>">
      <h3><?= VtI18n::htmlText('Quarantine', $vtLanguage) ?></h3>
      <div class="hint">Files you move to quarantine from a site's file scan are kept in <code>/var/lib/stingyscan/quarantine</code>, a folder only root can open. <strong><?= VtI18n::htmlText('Restore', $vtLanguage) ?></strong> in the site's details puts a file back; deleted files are gone for good.</div>
      <div id="vt-q-info" style="margin:12px 0;font-size:13px"></div>
      <div class="vt-settings-numbers">
        <div class="vt-field">
          <label for="vt-s-q-days"><?= VtI18n::htmlText('Delete quarantined files after (days)', $vtLanguage) ?></label>
          <input type="number" id="vt-s-q-days" min="0" max="3650" value="30">
        </div>
      </div>
      <div class="hint"><?= VtI18n::htmlText('0 = keep them until you delete them. Checked every night.', $vtLanguage) ?></div>
      <div id="vt-q-del" style="margin-top:14px"></div>
      <div class="vt-save-row">
        <button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button>
      </div>
    </div>

    <div class="vt-card" id="vt-set-wp" data-toc="<?= VtI18n::htmlText('WordPress admin accounts', $vtLanguage) ?>">
      <h3><?= VtI18n::htmlText('WordPress admin accounts', $vtLanguage) ?></h3>
      <label class="vt-radio"><input type="checkbox" id="vt-s-rogue-scan">
        <span><strong><?= VtI18n::htmlText('Scan for rogue WordPress admin accounts', $vtLanguage) ?></strong><br>
        <span class="hint">Shows every account with admin rights in a site's details and flags suspicious ones. Visible to the server administrator, and to resellers for the sites of their own customers (each reseller sets these two switches for themselves). Customers do not see it.</span></span></label>
      <label class="vt-radio"><input type="checkbox" id="vt-s-wp-delete">
        <span><strong><?= VtI18n::htmlText('Show a Delete button for admin accounts', $vtLanguage) ?></strong><br>
        <span class="hint">Off by default. When on, each account in a site's details gets a <em><?= VtI18n::htmlText('Delete', $vtLanguage) ?></em> button (click it twice to confirm); its posts and pages go to another admin of that site. Deleting cannot be undone: <em><?= VtI18n::htmlText('Reset pwd', $vtLanguage) ?></em> or <em>🛠 Fix</em> locks an account out without losing anything.</span></span></label>
      <div class="hint" style="margin-top:10px;font-size:12px;line-height:1.6">
        <strong>What makes an account suspected.</strong> Only a <strong>strong signal</strong> (red) marks an account <em>to review</em>:
        <ul style="margin:4px 0 0;padding-left:18px">
          <li><strong>A change in admin rights</strong> since the scan before (checked every hour; the first scan is the baseline): a new admin, an existing account made admin, admin rights through capabilities or a custom role instead of the administrator role, a new Multisite super admin, an admin's e-mail address changed, or a new application password. These show on <em>Dashboard → Admin changes</em> with <em>Approve</em> and <em>Explain</em>. Joomla, Drupal and the other systems in Pwned Admins are compared too.</li>
          <li><strong>A breached address</strong>: the e-mail address is in a known data breach, so a reused password may let an attacker in.</li>
          <li><strong>A new account</strong> (yellow): younger than 30 days.</li>
        </ul>
        <strong>Hints</strong> (grey) are not suspicious on their own, because many real admins have them: a generic username (<code>admin2</code>, <code>support</code>…), a free e-mail provider, an e-mail domain unrelated to the site, or admin rights on sites of other customers.
        A badge is a reason to investigate, not proof. Always check before deleting an account.
      </div>
      <div class="vt-settings-numbers" style="margin-top:12px">
        <div class="vt-field wide"><label for="vt-aw-trusted"><?= VtI18n::htmlText('Trusted admin addresses', $vtLanguage) ?></label>
          <textarea id="vt-aw-trusted" rows="4" style="width:100%;font-family:inherit;font-size:13px;padding:6px 8px;border:1px solid var(--border);border-radius:5px" placeholder="you@your-agency.com&#10;@your-agency.com"></textarea>
          <div class="hint">One per line: an address, or <code>@domain</code> for everyone at that domain. Your own and your agencies' addresses: their admin changes are approved automatically, they are not flagged for being admin on sites of different customers, and they are left out of <em>Pwned Admins</em> (not shown, not checked; an address you added there by hand stays).</div></div>
      </div>
      <label class="vt-radio" style="margin-top:6px"><input type="checkbox" id="vt-aw-mail">
        <span><strong>E-mail me when admin rights change</strong><br><span class="hint">Once per change, to the notification address (or your Plesk address). Checked every hour.</span></span></label>
      <div class="hint" style="margin-top:8px;font-size:12px"><strong>Data breach check:</strong> each admin e-mail address is checked once against the breach service chosen under <a href="#vt-pwcfg-card" onclick="vtTocGo(event,'vt-pwcfg-card')"><?= VtI18n::htmlText('Breached admin accounts', $vtLanguage) ?></a> (XposedOrNot, free, by default; or Have I Been Pwned with your own key). A red badge appears when an address was found in known breach data, with the breach names in the tooltip. The Pwned Admins tab lists every site's administrators at once.</div>
      <div class="vt-save-row">
        <button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button>
      </div>
    </div>

    <div class="vt-card" id="vt-pwcfg-card" style="display:none" data-toc="<?= VtI18n::htmlText('Breached admin accounts', $vtLanguage) ?>">
      <div class="vt-settings-title"><h3><?= VtI18n::htmlText('Breached admin accounts', $vtLanguage) ?></h3><span class="hint"><?= VtI18n::htmlText('The Pwned Admins tab &middot; optional', $vtLanguage) ?></span></div>
      <div class="hint">Which service tests whether the e-mail addresses of the site administrators appear in a known data breach. Only the e-mail address is sent.
        Each address is tested once; addresses that were never tested are also tested in the background and each night.</div>
      <div class="vt-pwcfg-opts">
        <label class="vt-radio"><input type="radio" name="vt-pw-src" value=""><span><strong><?= VtI18n::htmlText('Off', $vtLanguage) ?></strong><br><span class="hint"><?= VtI18n::htmlText('Nothing is sent, and the Pwned Admins tab is hidden', $vtLanguage) ?></span></span></label>
        <label class="vt-radio"><input type="radio" name="vt-pw-src" value="xon"><span><strong>XposedOrNot</strong> <span class="vt-pwcfg-tag">free</span><br><span class="hint"><?= VtI18n::htmlText('No key needed. About 25 addresses an hour and 90 a day; the rest is tested in the background.', $vtLanguage) ?></span></span></label>
        <label class="vt-radio"><input type="radio" name="vt-pw-src" value="hibp"><span><strong>Have I Been Pwned</strong> <span class="vt-pwcfg-tag paid"><?= VtI18n::htmlText('own API key', $vtLanguage) ?></span><br><span class="hint"><?= VtI18n::htmlText('Paid subscription; faster, with the full breach details. Get a key at ', $vtLanguage) ?><a href="https://haveibeenpwned.com/API/Key" target="_blank" rel="noopener">haveibeenpwned.com/API/Key &#8599;</a>.</span></span></label>
      </div>
      <div class="vt-settings-numbers" style="margin-top:6px">
        <div class="vt-field wide"><label for="vt-pw-key"><?= VtI18n::htmlText('Have I Been Pwned API key', $vtLanguage) ?></label><input type="password" id="vt-pw-key" placeholder="<?= VtI18n::htmlText('Paste a key to replace the stored one', $vtLanguage) ?>" autocomplete="off" spellcheck="false" style="width:100%"><div class="hint" id="vt-pw-keyinfo"><?= VtI18n::htmlText('no key stored', $vtLanguage) ?></div></div>
      </div>
      <div class="vt-save-row">
        <button class="vt-btn primary" onclick="vtPwSaveSrc()"><?= VtI18n::htmlText('Save', $vtLanguage) ?></button>
        <span class="hint" id="vt-pw-srcmsg"></span>
      </div>
    </div>

    <div class="vt-card" id="vt-set-trusted" data-toc="<?= VtI18n::htmlText('Trusted admin IPs', $vtLanguage) ?>">
      <h3><?= VtI18n::htmlText('Trusted admin IPs', $vtLanguage) ?></h3>
      <label class="vt-radio"><input type="checkbox" id="vt-s-ip-geo">
        <span><strong>Show country flag for admin IP addresses</strong><br>
        <span class="hint">Looks up the country of each IP address in admin logins, access logs and history (via ipwho.is — HTTPS, free, no API key). Shown as a flag and two-letter code next to each IP.</span></span></label>
      <div class="vt-settings-numbers" style="margin-top:10px" id="vt-trusted-wrap">
        <div class="vt-field wide">
          <label for="vt-trusted-ips"><?= VtI18n::htmlText('Trusted IP addresses', $vtLanguage) ?></label>
          <textarea id="vt-trusted-ips" rows="4" style="width:100%;font-family:monospace;font-size:12px;padding:6px 8px;border:1px solid var(--border);border-radius:5px" placeholder="203.0.113.1&#10;2001:db8::1"></textarea>
          <div class="hint">One IPv4 or IPv6 address per line. Logins from these IPs are shown with a green <em>trusted</em> badge; from any other IP with an amber <em><?= VtI18n::htmlText('not trusted', $vtLanguage) ?></em> badge (only when this list is not empty).</div>
        </div>
        <div class="vt-field wide" style="margin-top:8px">
          <label for="vt-trusted-hosts"><?= VtI18n::htmlText('Trusted DNS hostnames', $vtLanguage) ?></label>
          <textarea id="vt-trusted-hosts" rows="3" style="width:100%;font-family:monospace;font-size:12px;padding:6px 8px;border:1px solid var(--border);border-radius:5px" placeholder="office.yourcompany.com"></textarea>
          <div class="hint">One hostname per line. Each is resolved to its current A and AAAA records. Useful for offices with a stable hostname but a dynamic IP — StingyScan resolves it on every settings page load. Example: <code>office.digizaal.nl</code></div>
          <div id="vt-trusted-resolved" class="hint" style="margin-top:4px;line-height:1.6"></div>
          <button type="button" class="vt-btn ghost" onclick="vtResolveTrustedHosts()" id="vt-trusted-resolve-btn" style="margin-top:4px"><?= VtI18n::htmlText('Resolve now', $vtLanguage) ?></button>
        </div>
      </div>
      <div class="vt-save-row">
        <button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button>
      </div>
    </div>

    <div class="vt-set-group" id="vt-grp-ban" style="display:<?= $this->isAdmin ? '' : 'none' ?>" data-toc-group="<?= VtI18n::htmlText('IP blocking', $vtLanguage) ?>"><h2><?= VtI18n::htmlText('IP blocking', $vtLanguage) ?></h2><span><?= VtI18n::htmlText('How the Ban button blocks an address, for how long, and which addresses are banned', $vtLanguage) ?></span></div>
    <div class="vt-card" id="vt-ban-card" style="display:<?= $this->isAdmin ? '' : 'none' ?>" data-toc="<?= VtI18n::htmlText('Method and ban length', $vtLanguage) ?>">
      <h3><?= VtI18n::htmlText('Method and ban length', $vtLanguage) ?></h3>
      <div class="hint"><?= VtI18n::htmlText('How the Ban button in a site\'s access log scan blocks an address: for all sites, mail, FTP and SSH. Methods that are not on this server cannot be chosen.', $vtLanguage) ?></div>
      <div class="vt-settings-numbers">
        <div class="vt-field wide">
          <label for="vt-s-ban-method"><?= VtI18n::htmlText('Block with', $vtLanguage) ?></label>
          <select id="vt-s-ban-method" onchange="vtBanSetUi()">
            <option value="auto"><?= VtI18n::htmlText('Automatic (the first available)', $vtLanguage) ?></option>
            <option value="imunify">Imunify360</option>
            <option value="fail2ban"><?= VtI18n::htmlText('Fail2ban (Plesk IP Address Banning)', $vtLanguage) ?></option>
            <option value="csf">CSF (ConfigServer Firewall)</option>
            <option value="firewalld">firewalld</option>
            <option value="pleskfw"><?= VtI18n::htmlText('Plesk Firewall', $vtLanguage) ?></option>
            <option value="iptables">iptables</option>
          </select>
        </div>
        <div class="vt-field wide" id="vt-ban-period-field">
          <label for="vt-s-ban-period"><?= VtI18n::htmlText('Ban for', $vtLanguage) ?></label>
          <select id="vt-s-ban-period" onchange="vtBanSetUi()">
            <option value="day"><?= VtI18n::htmlText('1 day', $vtLanguage) ?></option>
            <option value="week"><?= VtI18n::htmlText('1 week', $vtLanguage) ?></option>
            <option value="month"><?= VtI18n::htmlText('30 days', $vtLanguage) ?></option>
            <option value="permanent"><?= VtI18n::htmlText('Permanent (until you unban it)', $vtLanguage) ?></option>
          </select>
        </div>
        <div class="vt-field wide">
          <label for="vt-s-ban-threshold"><?= VtI18n::htmlText('Failed-login threshold', $vtLanguage) ?></label>
          <input type="number" id="vt-s-ban-threshold" min="0" max="100000" step="1" value="5">
          <div class="hint"><?= VtI18n::htmlText('Bulk ban includes only IP addresses with more failed logins than this number in the selected log period. Default: 5.', $vtLanguage) ?></div>
        </div>
      </div>
      <div style="margin:8px 0"><button type="button" class="vt-btn ghost" onclick="vtBanMethodsRefresh(this)"><?= VtI18n::htmlText('Recheck blocking methods', $vtLanguage) ?></button><span class="hint" id="vt-ban-method-status" role="status" style="margin-left:8px"></span></div>
      <div class="hint" id="vt-ban-set-note"></div>
      <div id="vt-ban-fail2ban-options" style="margin-top:12px" hidden><button type="button" class="vt-btn primary" id="vt-ban-jails-setup" onclick="vtBanJailsSetup(this)"><?= VtI18n::htmlText('Check and create Fail2ban jails', $vtLanguage) ?></button><p class="hint"><?= VtI18n::htmlText('Creates separate StingyScan jails for 1 day, 1 week, 30 days and permanent blocks, and verifies their active durations.', $vtLanguage) ?></p><p class="hint"><?= VtI18n::htmlText('Existing StingyScan blocks are moved without extending their expiry.', $vtLanguage) ?></p><div id="vt-ban-jails-result" role="status" aria-live="polite"></div></div>
      <div class="vt-save-row">
        <button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button>
        <span class="hint"><?= VtI18n::htmlText('A new length applies to new bans; existing bans keep theirs.', $vtLanguage) ?></span>
      </div>
    </div>

    <div class="vt-card" id="vt-ban-methods-card" style="display:<?= $this->isAdmin ? '' : 'none' ?>" data-toc="<?= VtI18n::htmlText('Blocking methods explained', $vtLanguage) ?>">
      <h3><?= VtI18n::htmlText('Blocking methods explained', $vtLanguage) ?></h3>
      <div class="hint" style="margin-bottom:10px"><?= VtI18n::htmlText('Stingy Scanner can ban with six tools. The column On this server shows which ones this server has.', $vtLanguage) ?></div>
      <div class="vt-tbl-wrap vt-ban-tbl-wrap"><table class="vt-ban-tbl">
        <thead><tr><th><?= VtI18n::htmlText('Method', $vtLanguage) ?></th><th><?= VtI18n::htmlText('On this server', $vtLanguage) ?></th><th><?= VtI18n::htmlText('How it blocks', $vtLanguage) ?></th><th><?= VtI18n::htmlText('How long', $vtLanguage) ?></th><th><?= VtI18n::htmlText('After a reboot', $vtLanguage) ?></th></tr></thead>
        <tbody>
          <tr><td><strong>Imunify360</strong></td><td id="vt-banm-imunify"><span class="vt-spin"></span></td>
            <td><?= VtI18n::htmlText('Puts the address on Imunify360\'s own block list (Imunify360 → Firewall → Black list).', $vtLanguage) ?></td>
            <td><?= VtI18n::htmlText('Until you unban it. With 1 day, 1 week or 30 days, Stingy Scanner lifts the ban when the time is up.', $vtLanguage) ?></td>
            <td class="vt-ban-keep"><?= VtI18n::htmlText('Kept', $vtLanguage) ?></td></tr>
          <tr><td><strong><?= VtI18n::htmlText('Fail2ban (Plesk IP Address Banning)', $vtLanguage) ?></strong></td><td id="vt-banm-fail2ban"><span class="vt-spin"></span></td>
            <td><?= VtI18n::htmlText('Bans the address in a Plesk jail. All bans are listed, and can be lifted, under Tools & Settings → IP Address Banning.', $vtLanguage) ?></td>
            <td><?= VtI18n::htmlText('1 week: jail plesk-one-week-ban, fail2ban lifts the ban itself. 30 days and permanent: jail plesk-permanent-ban. Stingy Scanner lifts bans of 1 day and 30 days.', $vtLanguage) ?></td>
            <td class="vt-ban-keep"><?= VtI18n::htmlText('Kept: fail2ban restores its bans from its database when it starts', $vtLanguage) ?></td></tr>
          <tr><td><strong>CSF</strong></td><td id="vt-banm-csf"><span class="vt-spin"></span></td>
            <td><?= VtI18n::htmlText('csf -d: the address is added to /etc/csf/csf.deny.', $vtLanguage) ?></td>
            <td><?= VtI18n::htmlText('Until you unban it. With 1 day, 1 week or 30 days, Stingy Scanner lifts the ban when the time is up.', $vtLanguage) ?></td>
            <td class="vt-ban-keep"><?= VtI18n::htmlText('Kept', $vtLanguage) ?></td></tr>
          <tr><td><strong>firewalld</strong></td><td id="vt-banm-firewalld"><span class="vt-spin"></span></td>
            <td><?= VtI18n::htmlText('Adds the address to the zone "drop", in the running firewall and in its saved configuration (no reload).', $vtLanguage) ?></td>
            <td><?= VtI18n::htmlText('Until you unban it. With 1 day, 1 week or 30 days, Stingy Scanner lifts the ban when the time is up.', $vtLanguage) ?></td>
            <td class="vt-ban-keep"><?= VtI18n::htmlText('Kept', $vtLanguage) ?></td></tr>
          <tr><td><strong><?= VtI18n::htmlText('Plesk Firewall', $vtLanguage) ?></strong></td><td id="vt-banm-pleskfw"><span class="vt-spin"></span></td>
            <td><?= VtI18n::htmlText('One deny rule, "Stingy Scanner bans", holds every banned address (Tools & Settings → Firewall). Each ban or unban applies the firewall again, which can take a minute.', $vtLanguage) ?></td>
            <td><?= VtI18n::htmlText('Until you unban it. With 1 day, 1 week or 30 days, Stingy Scanner lifts the ban when the time is up.', $vtLanguage) ?></td>
            <td class="vt-ban-keep"><?= VtI18n::htmlText('Kept', $vtLanguage) ?></td></tr>
          <tr><td><strong>iptables</strong></td><td id="vt-banm-iptables"><span class="vt-spin"></span></td>
            <td><?= VtI18n::htmlText('A DROP rule per address in the iptables chain STINGYSCAN.', $vtLanguage) ?></td>
            <td><?= VtI18n::htmlText('Until you unban it. With 1 day, 1 week or 30 days, Stingy Scanner lifts the ban when the time is up.', $vtLanguage) ?></td>
            <td class="vt-ban-lost"><?= VtI18n::htmlText('Lost after a reboot or a firewall reload. Stingy Scanner puts the rules back within 5 minutes.', $vtLanguage) ?></td></tr>
        </tbody>
      </table></div>
      <ul class="hint vt-ban-notes">
        <li><?= VtI18n::htmlText('Automatic uses the first available method in this order: Imunify360, Fail2ban, CSF, firewalld, Plesk Firewall, iptables.', $vtLanguage) ?></li>
        <li><?= VtI18n::htmlText('Stingy Scanner checks every 5 minutes for bans whose time is up. If you remove Stingy Scanner, the bans it would lift stay until you lift them in the tool itself.', $vtLanguage) ?></li>
        <li><?= VtI18n::htmlText('Unban always uses the method that made the ban, also after you choose another method.', $vtLanguage) ?></li>
        <li><?= VtI18n::htmlText('Never banned: the address you are logged in from, your trusted admin IPs and hosts, the addresses of this server, and private addresses.', $vtLanguage) ?></li>
      </ul>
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
        <span><strong><?= VtI18n::htmlText('Background Task Progress Popover', $vtLanguage) ?></strong><br><span class="hint"><?= VtI18n::htmlText('Plesk\'s own list of background tasks, at the top right of every Plesk page: file scans and rescans keep showing their progress, and what they found, while you work elsewhere in Plesk. The Scan Monitor opens only from its button.', $vtLanguage) ?></span></span></label>
      <div class="vt-n-label" style="margin-top:14px"><?= VtI18n::htmlText('Show a notification when', $vtLanguage) ?></div>
      <label class="vt-radio"><input type="checkbox" id="vt-find-native" onchange="vtFindAlertSet('native',this.checked)">
        <span><strong><?= VtI18n::htmlText('the Stingy anti-virus Scanner finds infected or suspicious files', $vtLanguage) ?></strong></span></label>
      <label class="vt-radio"><input type="checkbox" id="vt-find-db" onchange="vtFindAlertSet('db',this.checked)">
        <span><strong><?= VtI18n::htmlText('the Stingy DB comment spam scanner finds harmful comments or malware', $vtLanguage) ?></strong></span></label>
      <div class="hint"><?= VtI18n::htmlText('On this page the notification appears at the top of the Scan Monitor, with the website and an Open button, and the Scan Monitor button turns red. It stays until you dismiss it. Plesk\'s task list names the websites with findings too.', $vtLanguage) ?></div>
    </div>

    <div class="vt-card" id="vt-pn-box" style="display:none" data-toc="<?= VtI18n::htmlText('Plesk notifications', $vtLanguage) ?>">
      <div class="vt-settings-title"><h3><?= VtI18n::htmlText('Plesk notifications', $vtLanguage) ?></h3><span class="hint"><?= VtI18n::htmlText('The bell at the top of Plesk, for the administrator', $vtLanguage) ?></span></div>
        <div class="vt-pn-grid">
          <span class="vt-pn-h"><?= VtI18n::htmlText('Send', $vtLanguage) ?></span><span class="vt-pn-h"><?= VtI18n::htmlText('Shown in Plesk as', $vtLanguage) ?></span><span></span>
<?php foreach (['infected' => ['A site became infected', 'dot-r'], 'suspicious' => ['A site became suspicious', 'dot-y'], 'clean' => ['A site is clean again', 'dot-g'], 'admin_change' => ['Admin rights changed on a site', '']] as $pk => [$pl, $pd]): ?>
          <label class="vt-check"><input type="checkbox" name="vt-pn" value="<?= $pk ?>"> <?= $pd ? '<span class="vt-dot ' . $pd . '"></span> ' : '' ?><?= VtI18n::htmlText($pl, $vtLanguage) ?></label>
          <select class="vt-pn-style" data-k="<?= $pk ?>" aria-label="How &quot;<?= VtI18n::htmlText($pl, $vtLanguage) ?>&quot; shows in Plesk" onchange="vtPnStyleUi(this)">
            <option value="Alert"><?= VtI18n::htmlText('Alert', $vtLanguage) ?></option><option value="Warning"><?= VtI18n::htmlText('Warning', $vtLanguage) ?></option><option value="Information"><?= VtI18n::htmlText('Information', $vtLanguage) ?></option>
          </select>
          <button class="vt-btn ghost vt-pn-test" type="button" onclick="vtPanelTest(this,'<?= $pk ?>')" title="Send a test of this kind, in the style chosen here (the style is saved)"><?= VtI18n::htmlText('Test', $vtLanguage) ?></button>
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

    <div class="vt-set-group" id="vt-grp-cron" data-toc-group="<?= VtI18n::htmlText('CRON jobs', $vtLanguage) ?>"><h2><?= VtI18n::htmlText('CRON jobs', $vtLanguage) ?></h2><span><?= VtI18n::htmlText('Automatic checks and scan intervals', $vtLanguage) ?></span></div>
    <div class="vt-card" id="vt-cron-card" data-toc="<?= VtI18n::htmlText('Automatic checks and scan intervals', $vtLanguage) ?>">
      <h3 class="vt-cron-heading"><?= VtI18n::htmlText('Automatic check (CRON job)', $vtLanguage) ?></h3>
      <div class="vt-cache-settings">
        <div class="vt-cache-controls">
      <div class="vt-cron-time-layout" id="vt-schedule-row" style="display:none">
        <div class="vt-field"><label for="vt-s-scan-time"><?= VtI18n::htmlText('Daily automatic scan', $vtLanguage) ?></label>
        <input type="time" id="vt-s-scan-time" value="03:00" required></div>
        <div class="hint"><?= VtI18n::htmlText('Server time:', $vtLanguage) ?> <span id="vt-s-scan-zone"></span>. <?= VtI18n::htmlText('Queue workers run every five minutes. Only sites with expired cached results use the automatic VirusTotal budget.', $vtLanguage) ?></div>
      </div>
        <div class="vt-field">
          <label for="vt-s-clean-ttl"><span class="vt-badge clean"><?= VtI18n::htmlText('Clean', $vtLanguage) ?></span> <?= VtI18n::htmlText('Cache duration', $vtLanguage) ?></label>
          <div class="vt-cache-slider"><input type="range" id="vt-s-clean-ttl" min="0" max="1000" step="any" value="1000"><output for="vt-s-clean-ttl" id="vt-s-clean-days">7 <?= VtI18n::htmlText('days', $vtLanguage) ?></output></div>
        </div>
        <div class="vt-field">
          <label for="vt-s-inf-ttl"><span class="vt-badge infected"><?= VtI18n::htmlText('Infected', $vtLanguage) ?></span> <span class="vt-badge suspicious"><?= VtI18n::htmlText('Suspicious', $vtLanguage) ?></span> <?= VtI18n::htmlText('Cache duration', $vtLanguage) ?></label>
          <div class="vt-cache-slider"><input type="range" id="vt-s-inf-ttl" min="0" max="1000" step="any" value="608.0647832985455"><output for="vt-s-inf-ttl" id="vt-s-inf-days">12 <?= VtI18n::htmlText('hours', $vtLanguage) ?></output></div>
        </div>
        </div>
      <div id="vt-cron-forecast" class="vt-cron-forecast" style="display:none" aria-live="polite"></div>
      <div id="vt-cron-sites" class="vt-cron-sites" aria-live="polite"></div>
      </div>
        <section id="vt-cron-intervals" class="vt-other-intervals" style="display:none" aria-labelledby="vt-other-intervals-title">
          <h3 id="vt-other-intervals-title"><?= VtI18n::htmlText('Intervals of other scans', $vtLanguage) ?></h3>
          <div class="vt-cron-interval-fields">
            <div class="vt-field"><label for="vt-s-db-interval"><?= VtI18n::htmlText('Database scan interval (minutes)', $vtLanguage) ?></label><input type="number" id="vt-s-db-interval" min="1440" max="10080" step="5" value="1440" required></div>
            <div class="vt-field"><label for="vt-s-admin-interval"><?= VtI18n::htmlText('Admin account changes interval (minutes)', $vtLanguage) ?></label><input type="number" id="vt-s-admin-interval" min="5" max="10080" step="5" value="60" required></div>
          </div>
          <div class="hint"><?= VtI18n::htmlText('Workers check every 5 minutes. Database scans default to 1440 minutes (24 hours); admin changes to 60 minutes. These checks do not use VirusTotal credits.', $vtLanguage) ?></div>
          <div class="hint" id="vt-db-interval-unavailable" style="display:none"><?= VtI18n::htmlText('Database scanner is not included in this edition.', $vtLanguage) ?></div>
        </section>
      <div class="vt-save-row"><button class="vt-btn primary" onclick="vtSaveSettings()"><?= VtI18n::htmlText('Save settings', $vtLanguage) ?></button><span class="vt-smsg" id="vt-cron-msg"></span></div>
    </div>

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
          It also watches the cause: whether an administrator's e-mail address appears in a known data breach (<a onclick="vtOpenPwned(event)" style="cursor:pointer">Pwned?</a>),
          and whether a site has a rogue administrator account that an attacker added.</p>
          <p><strong>Free to run.</strong> Stingy Scanner is built for the free APIs of external services (VirusTotal, Google Safe Browsing, XposedOrNot),
          and spends their limited quota carefully, so it works completely free of charge. If they are installed on the server, it can also use
          the server's own malware scanners: Imunify, and the free open-source scanners Maldet and ClamAV.</p>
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
        <p class="hint">Stingy Scanner is an independent product. It is not affiliated with, endorsed or sponsored by VirusTotal, Google, Gen Digital (AVG, Avast), WebPros (Plesk), Doctor Web, Sophos, CloudLinux or the makers of any other file scanner it integrates with.</p>
        <p class="hint">The following are trademarks or registered trademarks of their respective owners, used here only to identify their products and services: <strong>VirusTotal</strong>, <strong>Google Safe Browsing</strong> and <strong>Chrome</strong> — Google LLC; <strong>AVG</strong> and <strong>Avast</strong> — Gen Digital Inc.; <strong>Plesk</strong> — WebPros International GmbH; <strong>WordPress</strong> — WordPress Foundation; <strong>ClamAV</strong> — Cisco Systems, Inc.; <strong>Imunify360</strong> and <strong>ImunifyAV</strong> — CloudLinux Software, Inc.; <strong>Dr.Web</strong> — Doctor Web, Ltd.; <strong>Sophos Anti-Virus</strong> — Sophos Limited; <strong>Linux Malware Detect (Maldet)</strong> — Ryan MacDonald / rfxn.com. All logos displayed next to these names are the property of their respective owners. Stingy Scanner does not claim any rights to them. <a href="https://github.com/dzaal/StingyScan-for-Plesk#trademarks" target="_blank" rel="noopener">Full trademark notice &rarr;</a></p>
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
const FRAMEWORK_ASSET_BASE = <?= json_encode($this->baseUrl ?: '') ?>;
const FRAMEWORK_APPS = <?= json_encode(array_map(static fn($a)=>array_intersect_key($a,array_flip(['name','category','logo'])),VtFramework::registry()), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
<?= file_get_contents(dirname(__DIR__,3).'/library/frameworks.js') ?>
<?= file_get_contents(dirname(__DIR__,3).'/library/framework-browser.js') ?>
<?= file_get_contents(dirname(__DIR__,3).'/library/finding-chart.js') ?>
<?= file_get_contents(dirname(__DIR__,3).'/library/file-queue.js') ?>

const BRAND_ICO = {clamav:1,maldet:1,imunify:1,virustotal:1,avast:1,avg:1,google:1,drweb:'drweb.svg',sophos:'sophos.svg',146:'avast',147:'avg'};
/** Brand favicon: cls defaults to 20px settings size; pass 'vt-brand-ico-btn' for 14px button size */
function vtBrandIco(id,cls='vt-brand-ico'){if(id==='native')return '<img class="'+cls+'" src="'+FRAMEWORK_ASSET_BASE+'images/logo-128.png" alt="" width="20" height="20">';const k=BRAND_ICO[id]; if(!k) return ''; const f=k===1?id+'.png':(k.includes('.')?k:k+'.png'); return '<img class="'+cls+'" src="'+BRAND_IMG+f+'" alt="" width="20" height="20">';}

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
let scanners=[], scans={}, fsOpen={}, fsFull={}, reviews={}, histSites=new Set(), siteHist={}, avast={products:[]}, dbScanOk=false, alertIds={}, myEmail='', reviewFrom={name:'',company:''}; // file scanners: installed list, results per site, open panel per site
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
function dashboardOrphanSet(hostnames,sites){const hosted=new Set(sites);return new Set(hostnames.filter(domain=>!hosted.has(domain)));}
let related=[], relSet=new Set(), orphans={}, owners={}, grpClosed=new Set(); // hostnames from WordPress databases that are not in DNS, and their databases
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
  websiteRouting=quick.routing||websiteRouting;websiteFrameworks=quick.frameworks||websiteFrameworks;websiteHosting=quick.hosting||websiteHosting;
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
  dbsSummary=data.dbcontent||{};dbsEnabled=data.dbcontent_available!==false;dbsWpSites=new Set(data.wordpress_sites||[]);dbsUpdateBadges();
  external=data.external||[]; extSet=new Set(external.map(x=>x.domain)); vtRenderExternal();
  websiteRouting=data.routing||websiteRouting;websiteHosting=data.hosting||websiteHosting;websiteFrameworks=data.frameworks||websiteFrameworks;databaseApplications=data.database_applications||databaseApplications;
  panelUrl=data.panel||{}; domains=data.domains||domains; related=data.related||[]; relSet=dashboardOrphanSet(related,domains); orphans=data.orphans||{}; owners=data.owners||{}; results=data.results||{};
  for(const d of related) if(!results[d]) results[d]={status:'unchecked',domain:d}; budget=data.budget||budget; scanners=cfg.scanners?.buttons||data.scanners||[]; dbScanOk=!!data.dbscan; fileact=data.fileact||fileact; scans=data.scans||{}; Object.assign(wpReviewSummary,data.wordpress_review||{}); reviews=data.reviews||{}; if(data.vendors?.vendors){ VENDORS=data.vendors.vendors; vendorSrc=data.vendors.source; } alertIds=data.alert_ids||{}; myEmail=data.my_email||''; reviewFrom=data.review_from||reviewFrom; histSites=new Set(data.history||[]); avast=data.avast||{products:[]}; gsb=data.gsb||{enabled:false}; infectedSince=data.detected_since||{};
  for(const d in scans) for(const id in scans[d]) if(fsBusy(d,id)) vtFsPoll(d,id);
  vtSet('vt-cnt-all',domains.length);
  vtSyncViewSeg();
  frameworkRenderDatabases();
  updateBudget(); renderTable(); updateCounts(); vtRenderExternal();
  vndLoaded=true; vtVendorsRender(); // the scan results are in: draw the vendor list (and its badges) now
  await new Promise(resolve=>setTimeout(resolve,0));
  vtLoadPwned(); // load in background so clean-site health bars can reflect pwned admin counts

  if(vtSettingsValid(cfg)&&(!cfg.has_key||cfg.api_key_invalid)) document.getElementById('vt-api-warning').style.display='flex';
  loadSettingsForm(cfg); // also rebuilds TOC with dynamic sections
  await new Promise(resolve=>setTimeout(resolve,0));
  vtAwLoad();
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
  if(first==='dashboard'&&path[1]==='framework')return {tab:'dashboard',framework:(path[2]||'').split(',').filter(id=>Object.hasOwn(FRAMEWORK_APPS,id)),filter:filters[path[3]]||'all'};
  if(first==='dashboard')return {tab:'dashboard',filter:filters[path[1]]||'all'};
  if(first==='site'&&path[1])return {tab:'dashboard',site:path[1]};
  if(first==='statistics'||first==='trend')return {tab:'trend'};
  if(first==='settings')return {tab:'settings',section:/^[a-z0-9-]+$/.test(path[1]||'')?path[1]:null};
  if(first==='about')return {tab:'about'};
  if(first==='tools')return {tab:'tools',tool:['vendors','pwned','adminwatch','orphan','frameworks','dbscan','logscan','virus','bannedips','log'].includes(path[1])?path[1]:null,target:['dbscan','frameworks'].includes(path[1])?path[2]||null:null};
  if(first==='log')return {tab:'tools',tool:'log'};
  if(first==='scan-monitor')return {tab:'dashboard',filter:'all',monitor:true};
  return {tab:'dashboard',filter:'all'};
}
// The opened site in Database scan belongs in the address, so a page refresh reopens it
function vtDbsRouteTarget(){
  try{const open=[...dbsExpanded].find(d=>!dbsDetailMotion.get(d)?.dbsClosing);return open?'/'+encodeURIComponent(open):'';}catch(e){return '';}
}
function vtCurrentRouteHash(){
  const tab=document.getElementById('vt-wrap')?.dataset.tab||'dashboard';
  if(tab==='trend')return '#/statistics';
  if(tab==='tools')return '#/tools'+(currentTool?'/'+currentTool:'')+(currentTool==='frameworks'&&typeof frameworkToolSelection!=='undefined'&&frameworkToolSelection.length?'/'+encodeURIComponent(frameworkToolSelection.join(',')):'')+(currentTool==='dbscan'?vtDbsRouteTarget():'');
  if(tab==='settings'||tab==='about')return '#/'+tab;
  if(vtRouteSite&&fsOpen[vtRouteSite]==='vt')return '#/site/'+encodeURIComponent(vtRouteSite);
  if(typeof dashboardFrameworkFilter!=='undefined'&&dashboardFrameworkFilter.length)return '#/dashboard/framework/'+encodeURIComponent(dashboardFrameworkFilter.join(','))+(activeFilter&&activeFilter!=='all'?'/'+activeFilter:'');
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
      if(typeof dashboardFrameworkFilter!=='undefined')dashboardFrameworkFilter=route.framework||[];
      if(route.site){
        if(!vtRouteReady)return;
        const domain=route.site;
        if(!domains.includes(domain)||relSet.has(domain)){vtToast(vtI18n.text('This site is not available in your account.'),'warn');return;}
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
        if(typeof dashboardFrameworkFilter!=='undefined'&&dashboardFrameworkFilter.length&&vtRouteReady){for(const domain of domains)if(frameworkDashboardMatches(websiteFrameworks[domain])&&owners[domain]){const group=grpKey(owners[domain]);grpManual.add(group);grpClosed.delete(group);}renderTable();}
      }
      if(route.monitor&&vtRouteReady)vtQueueOpen();
    }else if(route.tab==='tools'){
      const tool=route.tool&&document.getElementById('vtool-'+route.tool)?route.tool:null;
      if(vtRouteReady){if(tool==='frameworks')frameworkToolSelection=frameworkToolIds(route.target);vtToolSelect(tool);if(tool==='dbscan'&&route.target)vtDbsLoad().then(()=>vtDbsReveal(route.target));}
    }else if(route.tab==='trend'){
      if(vtRouteReady)vtLoadTrend();
    }else if(route.tab==='settings'&&route.section&&vtRouteReady){
      requestAnimationFrame(()=>{
        const aliases={virustotal:'vt','api-key':'vt','review-requests':'review','admin-accounts':'wp','file-scanners':'scanners','database-scanner':'dbscanner',notifications:'notify'};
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
  if(name==='settings'&&scIsAdmin&&typeof vtBanSetLoad==='function')vtBanSetLoad();
  if(name==='settings'&&scIsAdmin)
    vtFetch('?action=quarantine-info').then(r=>{ if(r?.quarantine) vtRenderQuarantine(r.quarantine); }).catch(()=>{});
};

// ── Tools ──────────────────────────────────────────────────────
let currentTool=null;
// Each tool's page shows the icon of its card in Tools, large, at the top left: the title, the explanation
// and the search bar sit to the right of it, the lists start below it (see .vt-tool-host in the CSS).
(function vtToolHeroes(){
  document.querySelectorAll('.vt-tool-section').forEach(sec=>{
    const name=sec.id.replace(/^vtool-/,''), ico=document.querySelector('#vtcard-'+name+' .vt-tool-icon');
    if(!ico||['frameworks','bannedips'].includes(name)) return;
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
  if(name==='bannedips'&&!scIsAdmin)name=null;
  if(!['dbscan','frameworks'].includes(name))vtEnsureDashboardInit();
  currentTool=name;vtRouteSync();
  document.querySelectorAll('.vt-tool-card').forEach(c=>c.classList.remove('active'));
  document.querySelectorAll('.vt-tool-section').forEach(s=>s.classList.remove('active'));
  document.querySelectorAll('.vt-tools-nav-item').forEach(i=>i.classList.remove('active'));
  const nav=document.getElementById('vt-tools-nav');
  if(nav) nav.style.display=name?'':'none';
  document.getElementById('vt-tools-home').style.display=name?'none':'';
  if(!name) return;
  document.getElementById('vtcard-'+name)?.classList.add('active');
  document.getElementById('vtool-'+name)?.classList.add('active');
  document.getElementById('vtnav-'+name)?.classList.add('active');
  if(name==='pwned')      vtTrackPageLoad(vtLoadPwned(),vtI18n.text('Loading…'));
  if(name==='adminwatch') vtTrackPageLoad(vtAwLoad(),vtI18n.text('Loading…'));
  if(name==='vendors')    vtVendorsRender();
  if(name==='orphan'){vtRenderOrphans();frameworkRenderDatabases();}
  if(name==='frameworks') vtFrameworkToolLoad();
  if(name==='dbscan')     {const q=document.getElementById('vt-dbs-search');if(q)q.value='';dbsFilter='all';const fw=document.getElementById('vt-dbs-framework-filter');if(fw)fw.value='';vtDbsLoad();}
  if(name==='bannedips') vtTrackPageLoad(vtBanSetLoad(),vtI18n.text('Loading…'));
  if(name==='logscan')    vtTrackPageLoad(vtLscLoad(false),vtI18n.text('Loading…'));
  if(name==='virus')      vtTrackPageLoad(vtVsLoad(),vtI18n.text('Loading…'));
  if(name==='log')        vtTrackPageLoad(vtLoadLog(),vtI18n.text('Loading…'));
};
function vtToolsBadge(){
  const badge=document.getElementById('vt-tools-badge'); if(!badge) return;
  const awCount=aw?(aw.events||[]).filter(e=>!e.approved&&e.type!=='removed').length:0;
  const total=awCount+dbsBadgeCount();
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
    if(typeof dbsScanWithSite==='function')dbsScanWithSite(d);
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
let vtCronSnapshot=null, vtCronRequest=0, vtCronPending=false;
function vtCronPreview(){
  for(const id of ['clean','inf']){
    const input=document.getElementById('vt-s-'+id+'-ttl'), out=document.getElementById('vt-s-'+id+'-days');
    if(input&&out&&globalThis.VtCronForecast){const days=VtCronForecast.cacheDaysFromPosition(input.value);out.textContent=VtCronForecast.formatCacheDays(days,vtI18n.language);input.setAttribute('aria-valuetext',out.textContent);}
  }
  const box=document.getElementById('vt-cron-forecast');
  if(!box||!vtCronSnapshot||!globalThis.VtCronForecast)return;
  box.style.display='';
  const sites=document.getElementById('vt-cron-sites');if(sites)sites.replaceChildren();
  if(vtCronPending){box.textContent=vtI18n.text('Calculating…');return;}
  const {lim,share}=vtQsVals();
  const f=VtCronForecast.calculate(vtCronSnapshot,{daily:lim,share,cleanDays:VtCronForecast.cacheDaysFromPosition(document.getElementById('vt-s-clean-ttl').value),infectedDays:VtCronForecast.cacheDaysFromPosition(document.getElementById('vt-s-inf-ttl').value),wordpressOnly:document.getElementById('vt-s-scope-wp').checked});
  if(!f){box.textContent=vtI18n.text('Estimate unavailable. Refresh the website list first.');return;}
  box.innerHTML='<strong>'+vtEsc(vtI18n.format('Next cron: about {calls} VirusTotal calls',{calls:f.calls}))+'</strong> · '+vtEsc(vtCronSnapshot.next_label)
    +'<div>'+vtEsc(vtI18n.format('{due} sites due · {deferred} deferred · available for this cron {available} · reserved for manual scans {manual}',{due:f.due,deferred:f.deferred,available:f.available,manual:f.manualReserved}))+'</div>'
    +'<span class="hint">'+vtEsc(vtI18n.text('Estimate using current results and unsaved settings. Daily counters reset for a new day. Other scans, shared-key usage and retries can change the total. No API calls are made for this estimate.'))+'</span>';
  if(sites){
    const formatter=new Intl.DateTimeFormat(vtI18n.language||'en',{hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false,timeZone:vtCronSnapshot.timezone});
    sites.innerHTML='<b>'+vtEsc(vtI18n.text('Expected cron queue'))+'</b>'
      +'<div class="vt-cron-sites-list">'+(f.queue.length?f.queue.map(r=>'<div class="vt-cron-site'+(Math.floor((r.at-vtCronSnapshot.next_at)/60)%2?' minute-alt':'')+'"><time>'+vtEsc(formatter.format(new Date(r.at*1000)))+'</time><span class="vt-cron-domain"><i class="vt-cron-status '+(['infected','suspicious','clean'].includes(r.status)?r.status:'unknown')+'" role="img" aria-label="'+vtEsc(vtI18n.text(({infected:'Infected',suspicious:'Suspicious',clean:'Clean'})[r.status]||'Unknown'))+'" title="'+vtEsc(vtI18n.text(({infected:'Infected',suspicious:'Suspicious',clean:'Clean'})[r.status]||'Unknown'))+'"></i><span>'+vtEsc(r.domain)+'</span></span></div>').join(''):'<span class="hint">'+vtEsc(vtI18n.text('No sites scheduled within this budget.'))+'</span>')+'</div>'
      +'<span class="hint">'+vtEsc(vtI18n.text('Approximate server times at 4 calls per minute. Scan duration and retries can delay the start.'))+'</span>';
  }

}
async function vtCronRefresh(){
  if(!vtCronSnapshot)return;
  const time=document.getElementById('vt-s-scan-time');if(!time.checkValidity())return;
  const request=++vtCronRequest;
  vtCronPending=true;
  vtCronPreview();
  const r=await vtFetch('?action=cron-forecast&time='+encodeURIComponent(time.value)).catch(()=>({available:false}));
  if(request!==vtCronRequest)return;
  vtCronPending=false;vtCronSnapshot=r;vtCronPreview();
}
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
  for(const id of ['vt-s-clean-ttl','vt-s-inf-ttl','vt-s-scope-wp','vt-s-scope-all'])document.getElementById(id)?.addEventListener('input',vtCronPreview);
  document.getElementById('vt-s-scan-time')?.addEventListener('change',vtCronRefresh);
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
const ORPHAN_KIND={
  database:['free','No WordPress install on this server uses this database'],
  tables:['part','Old tables inside a database a live site uses: delete only these tables, not the database'],
  inuse:['live','A WordPress install on disk uses these tables: check before deleting'],
  unknown:['live',vtI18n.literal('Could not check whether a site uses it')]
};
function orphanInfoHTML(domain){
  return (orphans[domain]||[]).map(o=>{
    const k=ORPHAN_KIND[o.kind]||ORPHAN_KIND.unknown;
    return '<div class="vt-orphan"><code>'+vtEsc(o.db)+'</code>'+(o.kind==='tables'?' · tables <code>'+vtEsc(o.prefix)+'*</code>':'')
      +' · '+o.tables+' table'+(o.tables===1?'':'s')+' · <strong>'+vtBytes(o.size)+'</strong>'
      +(o.webspace?' · '+vtEsc(o.webspace):'')
      +(o.in_plesk===false?' · <span title="Created outside Plesk, so Plesk cannot show or delete it">not registered in Plesk: remove it with phpMyAdmin or the mysql command</span>':'')
      +'<div class="vt-orphan-kind '+k[0]+'">'+vtEsc(k[1])+(o.used_by&&o.used_by.length&&o.kind!=='database'?' ('+o.used_by.map(vtEsc).join(', ')+')':'')+'</div></div>';
  }).join('');
}
function orphanBtns(domain){
  const e=vtEsca(domain);
  return (orphans[domain]||[]).map(o=>{
    let h='';
    if(o.kind==='database'||o.kind==='tables') h+='<button class="vt-row-btn" title="Make a .sql.gz copy in the private folder of the subscription" onclick="vtDumpDb(\''+e+'\',\''+vtEsca(o.db)+'\',this)">Back up</button>';
    if(o.plesk_url) h+='<a class="vt-row-btn" href="'+vtEsc(o.plesk_url)+'" target="_top" title="Open the Databases page of '+vtEsc(o.webspace)+vtI18n.literal(' in Plesk">Delete in Plesk ↗</a>');
    return h;
  }).join('');
}
let orphSort={col:'size',dir:'desc'};
const ORPH_KIND_ORDER={inuse:0,unknown:1,tables:2,database:3};
function orphEntries(){
  const list=[];
  for(const d of related){
    const os=orphans[d]||[];
    for(const o of os)if(o.kind==='database'&&o.unused===true)list.push({domain:d,o});
  }
  const k=orphSort.col, m=orphSort.dir==='asc'?1:-1;
  const val=e=>{const o=e.o||{};
    switch(k){
      case 'db': return (o.db||'')+'|'+(o.prefix||'');
      case 'tables': return +o.tables||0;
      case 'size': return +o.size||0;
      case 'kind': return ORPH_KIND_ORDER[o.kind]??9;
      case 'clam': return o.clamav?(o.clamav.clean?2:0):1;   // found, not scanned, clean
      default: return e.domain;
    }};
  return list.sort((a,b)=>{const x=val(a),y=val(b);
    const c=typeof x==='number'?x-y:String(x).localeCompare(String(y));
    return (c||a.domain.localeCompare(b.domain))*m;});
}
function orphClamHTML(o){
  const c=o.clamav;
  if(!c) return '<span class="vt-clam none">not scanned</span>';
  const when='<small>'+vtAgo(c.ts)+' · '+(c.tables?c.tables+' tables · ':'')+vtBytes(c.size)+' dump'+(c.secs!=null?' · '+vtSecs(c.secs):'')+'</small>';
  return c.clean?'<span class="vt-clam ok">✓ Nothing found'+when+'</span>'
    :'<span class="vt-clam bad">'+(c.found||[]).length+' found: '+(c.found||[]).map(vtEsc).join(', ')+when+'</span>';
}
function vtRenderOrphans(force=false){
  if(!force&&currentTool!=='orphan')return;
  const tb=document.getElementById('vt-tbody-rel'); if(!tb) return;
  document.querySelectorAll('#vt-orph-head th[data-ocol]').forEach(th=>{
    th.classList.add('vt-sortable');
    th.classList.toggle('vt-sort-asc',orphSort.col===th.dataset.ocol&&orphSort.dir==='asc');
    th.classList.toggle('vt-sort-desc',orphSort.col===th.dataset.ocol&&orphSort.dir==='desc');
    th.onclick=()=>vtOrphanSort(th.dataset.ocol);
  });
  const rows=orphEntries().map(({domain,o})=>{
    const e=vtEsca(domain);
    const dcell='<span class="vt-domain-name">'+vtDomainHTML(domain)+'</span>'+(o?.site_name?'<div class="hint">'+vtEsc(o.site_name)+'</div>':'')+(o&&o.webspace&&o.webspace!==domain?'<div class="hint" style="font-size:11px">in '+vtEsc(o.webspace)+'</div>':'');
    const search=(domain+' '+(o?[o.db,o.prefix,o.site_name,o.home_url,o.webspace,...(o.used_by||[]),...(o.subscription_sites||[])].join(' '):'')).toLowerCase();
    if(!o) return '<tr data-domain="'+vtEsc(domain)+'" data-q="'+vtEsc(search)+'"><td>'+dcell+'</td><td colspan="4" class="hint">No database details: the database is not in one of your subscriptions</td><td></td><td></td></tr>';
    const k=ORPHAN_KIND[o.kind]||ORPHAN_KIND.unknown, canDb=o.kind==='database'||o.kind==='tables';
    let act=canDb&&o.content_target?'<button class="vt-row-btn" data-content-target="'+vtEsc(o.content_target)+'" onclick="vtDbsOpenTarget(this.dataset.contentTarget,true)">'+vtEsc(vtI18n.text('Scan database content'))+'</button>':'';
    if(canDb&&o.manage!==false){
      act+='<button class="vt-row-btn" title="Make a .sql.gz copy in the private folder of the subscription" onclick="vtDumpDb(\''+e+'\',\''+vtEsca(o.db)+'\',this)">Back up</button>';
      if(dbScanOk) act+=o.scanning
        ?'<button class="vt-row-btn" data-dbscan="'+vtEsc(o.db)+'" disabled><span class="vt-spin"></span> Scanning</button>'
        :'<button class="vt-row-btn" data-dbscan="'+vtEsc(o.db)+'" title="Scan the data with ClamAV: a temporary dump in a root-only folder, deleted right after the scan" onclick="vtScanDb(\''+e+'\',\''+vtEsca(o.db)+'\',this)">Scan with ClamAV</button>';
      if(o.scanning) setTimeout(()=>vtDbScanFollow(domain,o.db),0);
    }
    if(o.plesk_url) act+='<a class="vt-row-btn" href="'+vtEsc(o.plesk_url)+'" target="_top" title="Open the Databases page of '+vtEsc(o.webspace)+vtI18n.literal(' in Plesk">Delete in Plesk ↗</a>');
    return '<tr data-domain="'+vtEsc(domain)+'" data-q="'+vtEsc(search)+'">'
      +'<td>'+dcell+'</td>'
      +'<td><code>'+vtEsc(o.db)+'</code>'+'<div class="hint" style="font-size:11px">WordPress'+(dbApplicationInfo(o.db,o.prefix).version?' '+vtEsc(dbApplicationInfo(o.db,o.prefix).version):'')+' · <code>'+vtEsc(o.prefix||'∅')+'</code></div>'
        +(o.in_plesk===false?'<div class="hint" style="font-size:11px" title="Created outside Plesk, so Plesk cannot show or delete it">not in Plesk: remove with phpMyAdmin or mysql</div>':'')+'</td>'
      +'<td class="num">'+(+o.tables||0)+'</td>'
      +'<td class="num"><strong>'+vtBytes(o.size)+'</strong></td>'
      +'<td><div class="vt-orphan-kind '+k[0]+'">'+vtEsc(k[1])+(o.used_by&&o.used_by.length&&o.kind!=='database'?' ('+o.used_by.map(vtEsc).join(', ')+')':'')+'</div></td>'
      +'<td>'+(canDb?orphClamHTML(o):'<span class="vt-clam none">—</span>')+'</td>'
      +'<td class="vt-orph-act"><div class="vt-orph-btns">'+act+'</div></td></tr>';
  });
  tb.innerHTML=rows.length?rows.join(''):'<tr class="vt-empty"><td colspan="7">No orphan databases found.</td></tr>';
  vtOrphanFilter();
}
window.vtOrphanSort=function(col){
  if(orphSort.col===col) orphSort.dir=orphSort.dir==='asc'?'desc':'asc';
  else orphSort={col,dir:(col==='size'||col==='tables')?'desc':'asc'};
  vtRenderOrphans();
};
// Its own keyword search; independent of the main dashboard search box
window.vtOrphanFilter=function(){
  const q=(document.getElementById('vt-orph-q')?.value||'').trim().toLowerCase().split(/\s+/).filter(Boolean);
  let shown=0, all=0;
  document.querySelectorAll('#vt-tbody-rel tr[data-domain]').forEach(row=>{
    all++;
    const ok=q.every(w=>row.dataset.q.includes(w));
    row.style.display=ok?'':'none'; if(ok) shown++;
  });
  const el=document.getElementById('vt-orph-shown');
  if(el) el.textContent=q.length?shown+' of '+all+' shown':'';
};
// ClamAV scan of an orphan database: runs in the background on the server; the Scan Monitor follows it every second
const dbPolls={};
const vtSecs=n=>{n=Math.max(0,Math.round(+n||0));return n<60?n+' s':Math.floor(n/60)+' min '+(n%60)+' s';};
function dbScanStats(st){
  const p=[];
  if(st.tables) p.push(st.tables+' table'+(st.tables===1?'':'s'));
  if(st.rows) p.push('≈'+(+st.rows).toLocaleString(vtI18n.language)+' rows');
  if(st.db_bytes) p.push(vtBytes(st.db_bytes)+' in the database');
  if(st.size) p.push(vtBytes(st.size)+' dump'+(st.dump_secs!=null?' in '+vtSecs(st.dump_secs):''));
  if(st.scan_secs!=null) p.push('scanned by '+(st.engine||'ClamAV')+' in '+vtSecs(st.scan_secs));
  if(st.signatures) p.push('ClamAV '+st.signatures);
  return p.join(' · ');
}
function vtDbScanFollow(domain,db){
  const key=domain+'|'+db; if(dbPolls[key]) return;
  const jid='db:'+db;
  let j=getFsJob(domain,jid);
  if(!j){ j=addFsJob(domain,jid); j.label='ClamAV · database'; j.msg=vtI18n.literal('Starting the scan of ')+db+'…'; j.indet=true; }
  renderQueue();
  const tick=async()=>{
    const st=await vtFetch('?action=scan-db-status&domain='+encodeURIComponent(domain)+'&db='+encodeURIComponent(db)).catch(()=>null);
    if(!st||st.status==='none'){ dbPolls[key]=setTimeout(tick,1500); return; }
    const el=(st.now||Math.floor(Date.now()/1000))-(st.started||0);
    if(st.status==='running'){
      j.stats=dbScanStats(st);
      if(st.phase==='dump'){
        // Real progress: tables written of all tables (the bytes as a fallback while the first table is dumped)
        j.indet=false;
        j.pct=st.tables?Math.round(100*(st.tables_done||0)/st.tables):(st.db_bytes?Math.min(95,Math.round(100*(st.bytes||0)/st.db_bytes)):0);
        j.msg='Dumping '+db+': table '+Math.min(st.tables||0,(st.tables_done||0))+' of '+(st.tables||'?')+' · '+vtBytes(st.bytes||0)+' written · '+vtSecs(el);
      }else if(st.phase==='scan'){
        j.pct=null; j.indet=true;
        j.msg='ClamAV ('+(st.engine||'')+') is scanning the '+vtBytes(st.size)+' dump · '+vtSecs((st.now||0)-(st.scan_started||st.now||0));
      }else{ j.indet=true; j.msg='Preparing the scan of '+db+'…'; }
      renderQueue();
      dbPolls[key]=setTimeout(tick,1000); return;
    }
    delete dbPolls[key];
    const btn=document.querySelector('#vt-tbody-rel button[data-dbscan="'+CSS.escape(db)+'"]');
    if(st.status==='done'){
      for(const o of orphans[domain]||[]) if(o.db===db){ o.clamav={clean:st.clean,found:st.found||[],size:st.size,engine:st.engine,secs:st.secs,ts:st.finished||Math.floor(Date.now()/1000),
        tables:st.tables,rows:st.rows,dump_secs:st.dump_secs,scan_secs:st.scan_secs}; o.scanning=false; }
      j.pct=null; j.indet=false; j.stats=dbScanStats(st)+' · dump deleted';
      updateFsJob(domain,jid,'done',{infected:st.clean?0:(st.found||[]).length,files:1},
        st.clean?'Nothing found in '+db+' · '+vtSecs(st.secs||el)+' in total':'Found in '+db+': '+(st.found||[]).join(', '));
      vtToast(st.clean?'ClamAV: nothing found in '+db+' (temporary dump deleted)':'ClamAV found '+(st.found||[]).join(', ')+' in '+db,st.clean?'ok':'err');
      histSites.add(domain);
    }else{
      for(const o of orphans[domain]||[]) if(o.db===db) o.scanning=false;
      j.pct=null; j.indet=false;
      updateFsJob(domain,jid,'failed',null,(st.error||vtI18n.literal('The scan failed'))+' ('+db+')');
      vtToast(st.error||vtI18n.literal('The scan failed'),'err');
    }
    vtRenderOrphans();
  };
  tick();
}
window.vtScanDb=async function(domain,db,btn){
  btn.disabled=true; btn.innerHTML='<span class="vt-spin"></span> Scanning';
  for(const o of orphans[domain]||[]) if(o.db===db) o.scanning=true;
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  const res=await fetch(BASE+'?action=scan-db',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},body:new URLSearchParams({domain,db})})
    .then(r=>r.json()).catch(()=>({error:vtI18n.literal('Network error')}));
  if(!res.started){
    for(const o of orphans[domain]||[]) if(o.db===db) o.scanning=false;
    btn.disabled=false; btn.textContent='Scan with ClamAV';
    vtToast(res.error||vtI18n.literal('The scan could not start'),'err'); return;
  }
  vtDbScanFollow(domain,db);
};
window.vtDumpDb=async function(domain,db,btn){
  btn.disabled=true; btn.innerHTML=vtI18n.literal('<span class="vt-spin"></span> Backing up');
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  const res=await fetch(BASE+'?action=dump-db',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},body:new URLSearchParams({domain,db})})
    .then(r=>r.json()).catch(()=>({error:vtI18n.literal('Network error')}));
  btn.disabled=false; btn.textContent='Back up';
  if(res.ok) vtToast(vtI18n.literal('Backup saved: ')+res.file+' ('+vtBytes(res.size)+')','ok');
  else vtToast(res.error||'The backup failed','err');
};
const wpReviewDisclosureState=new Map();
function wpReviewRemember(root){
  for(const node of root?.querySelectorAll?.('details[data-wp-review-kind]')||[]){
    const table=node.querySelector('.vt-wp-audit-table');
    wpReviewDisclosureState.set(JSON.stringify([node.dataset.domain,node.dataset.wpReviewKind]),{open:node.open,top:table?.scrollTop||0,left:table?.scrollLeft||0});
  }
}
function wpReviewRestore(root){
  for(const node of root?.querySelectorAll?.('details[data-wp-review-kind]')||[]){
    const saved=wpReviewDisclosureState.get(JSON.stringify([node.dataset.domain,node.dataset.wpReviewKind]));if(!saved)continue;
    node.open=saved.open;const table=node.querySelector('.vt-wp-audit-table');if(table){table.scrollTop=saved.top;table.scrollLeft=saved.left;}
  }
}
function renderTable(){
  const tbody=document.getElementById('vt-tbody');
  wpReviewRemember(tbody);
  if(!domains.length){tbody.innerHTML='<tr class="vt-empty"><td colspan="5">No sites found. Click Refresh.</td></tr>';return;}
  updateSortHeaders();
  tbody.innerHTML=viewMode==='sort'?sortedDomains().map(d=>rowHTML(d,results[d]||null)).join(''):groupedRowsHTML();
  wpReviewRestore(tbody);
  vtFocusApply('dash');
  const orphanCount=new Set(orphEntries().map(e=>e.o.db)).size;
  vtSet('vt-rel-cnt',orphanCount); vtSet('vt-cnt-orphan',orphanCount);
  const ocard=document.getElementById('vtcard-orphan'), obadge=document.getElementById('vttb-orphan');
  const onav=document.getElementById('vtnav-orphan'), onb=document.getElementById('vtnb-orphan');
  if(obadge){ obadge.textContent=orphanCount; obadge.style.display=orphanCount?'':'none'; }
  if(onb){ onb.textContent=orphanCount; onb.style.display=orphanCount?'':'none'; }
  vtRenderOrphans();
  frameworkRenderDatabases();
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
        const pc=(pw?.sites?.[dom]||[]).filter(a=>pwBad(a.email)).length;
        if((r.suspicious??0)>0) return 100+pc; // suspicious: sort by pwned admins
        return -(100-pc*20); // clean: -100 (healthy) to 0 (5+ pwned)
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
        +' <span class="vt-grp-n">'+all.length+' site'+(all.length===1?'':'s')+(b?' · <span class="bad">'+b+' flagged</span>':'')+' '+wpReviewPill(all.reduce((n,d)=>n+(wpReviewSummary[d]?.count||0),0))+'</span></td></tr>';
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
        +' <span class="vt-grp-n">'+C.list.length+' site'+(C.list.length===1?'':'s')+(b?' · <span class="bad">'+b+' flagged</span>':'')+' '+wpReviewPill(C.list.reduce((n,d)=>n+(wpReviewSummary[d]?.count||0),0))+'</span></td></tr>';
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
  if(relSet.has(domain)){vtRenderOrphans();return;}
  const row=document.getElementById('vtr-'+rid(domain));
  if(!row){renderTable();vtSlideSitePanel(domain);return;}
  wpReviewRemember(document.getElementById('vtfs-'+rid(domain)));
  document.getElementById('vtfs-'+rid(domain))?.remove();
  row.outerHTML=rowHTML(domain,data);
  wpReviewRestore(document.getElementById('vtfs-'+rid(domain)));
  vtSlideSitePanel(domain);
  vtGeoFill(document.getElementById('vtfs-'+rid(domain)));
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
  // File scanner infected-files badge: show when any scanner has found infections
  let fsBadgeHtml='';
  if(!relSet.has(domain)&&scans[domain]){
    for(const id in scans[domain]){
      const r=scans[domain][id];
      if(id==='native'){fsBadgeHtml+=nativeInfectedPill(domain);continue;}
      if(r?.status==='done'&&r.infected>0){
        const e=vtEsca(domain);
        fsBadgeHtml+='<div><button type="button" class="vt-fs-badge" onclick="vtFsClick(\''+e+'\',\''+vtEsc(id)+'\')" title="Click to see the infected files found by '+vtEsc(fsName(id))+'">'
          +'<span class="vt-dot dot-r"></span>'+r.infected+' file'+(r.infected===1?'':'s')+' infected — '+vtEsc(fsName(id))+'</button></div>';
      }
    }
  }
  const avHtml=(avast.products||[]).map(pr=>{const avr=avast.results?.[domain]?.[pr.id];
  return avr&&avr.state==='ok'&&avr.findings?.length
    ?'<div><button type="button" class="vt-av-badge" onclick="vtWhyClick(\''+vtEsca(domain)+'\')" title="'+vtEsc(pr.name)+' classification: '+vtEsc(avr.findings.map(f=>f.raw).join(', '))+'"><span class="vt-dot dot-r"></span>'
      +vtEsc(pr.name)+': '+vtEsc(avr.findings.map(f=>f.classification.replace(/^URL:/,'')).join(', '))+'</button></div>':'';}).join('');
  const gr=gsb.enabled?gsb.results?.[domain]:null, gStale=gr&&Date.now()/1000-gr.checked_at>(gsb.fresh||1800);
  const gsbHtml=gr&&gr.state==='ok'&&gr.threats?.length
    ?'<div><button type="button" class="vt-av-badge'+(gStale?' stale':'')+'" onclick="vtWhyClick(\''+vtEsca(domain)+'\')" title="Google Safe Browsing'+(gStale?' (last known, checked again when you open the details)':'')+'"><span class="vt-dot dot-r"></span>Google: '+vtEsc(gr.threats.join(', '))+'</button></div>':'';
  const statusCell=badge+tagHtml+fsBadgeHtml+avHtml+gsbHtml;

  // Domain age badge
  let ageHtml='';
  if(data?.creation_date){
    const ageInDays=(Date.now()/1000-data.creation_date)/86400;
    if(ageInDays<30) ageHtml='<span class="vt-domain-age new-30d">&lt; 30 days old</span>';
    else if(ageInDays<365) ageHtml='<span class="vt-domain-age new-1y">&lt; 1 year old</span>';
  }
  // IP address
  const hostingHtml=!relSet.has(domain)?hostingIndicator(domain):'';
  const ipHtml=data?.ip||hostingHtml?'<div class="vt-domain-ip">'+(data?.ip?vtEsc(data.ip):'')+hostingHtml+'</div>':'';
  const vtId=btoa('https://'+domain).replace(/=/g,'');
  const extHtml=extSet.has(domain)?vtI18n.literal('<span class="vt-ext" title="Not hosted on this server: only the online reputation services check it">External</span>'):'';
  let domainCell='<span class="vt-domain-name">'+vtDomainHTML(domain)+'</span>'+extHtml+ageHtml+'<span class="vt-dlinks">'
    +'<a href="https://'+vtEsc(domain)+'" target="_blank" rel="noopener" title="Open the website" aria-label="Open the website">'+ICO.site+'</a>'
    +'<a href="https://www.virustotal.com/gui/domain/'+vtEsc(domain)+vtI18n.literal('/detection" target="_blank" rel="noopener" title="VirusTotal report" aria-label="VirusTotal report"><img src="')+BRAND_IMG+'virustotal.png" alt="" width="14" height="14"></a>'
    +(panelUrl[domain]?'<a href="'+vtEsc(panelUrl[domain])+'" target="_blank" rel="noopener" title="Open this site in Plesk (Websites &amp; Domains)" aria-label="Open in Plesk">'+ICO.panel+'</a>':'')
    +'<a href="#" data-copy="'+vtEsc(domain)+'" onclick="return vtCopyDomain(this)" title="Copy the domain name" aria-label="Copy the domain name">'+ICO.copy+'</a>'
    +(scSeesAccounts&&!extSet.has(domain)?'<a onclick="vtAdminClick(\''+vtEsca(domain)+'\')" title="Admin accounts — click to open" aria-label="Admin accounts">'+ICO.users+'</a>':'')
    +(extSet.has(domain)?'':'<button type="button" class="vt-row-btn vt-fw-refresh" data-domain="'+vtEsc(domain)+'" onclick="event.stopPropagation();vtFrameworkRefresh(this)" title="'+vtEsc(vtI18n.text('Refresh Framework Detection'))+'">↻</button>')
    +'</span>'+ipHtml+domainRoutingHTML(domain);
  if(relSet.has(domain)) domainCell+=orphanInfoHTML(domain);

  let score=relSet.has(domain)?'<span style="color:var(--muted)">—</span>':vtScoreBadge(domain,data);
  score='<div class="vt-framework-domain vt-framework-score">'+(extSet.has(domain)||relSet.has(domain)?'':frameworkIndicator(websiteFrameworks[domain],false))+'<div>'+score+dbsDashboardBadge(domain)+wpReviewRowBadge(domain)+nativeDashboardBadge(domain)+'</div></div>';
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
  // File scanners are for further investigation: their buttons are in the details (click the site), never started by a scan or rescan
  if(relSet.has(domain)) actionBtn=orphanBtns(domain)+actionBtn; // orphan databases have no files to scan

  const own=owners[domain];
  return '<tr id="vtr-'+rid(domain)+'" data-domain="'+vtEsc(domain)+'" data-status="'+st+'"'+(inQueue(domain)?' data-job="1"':'')
    +(own?' data-grp="'+vtEsc(grpKey(own))+'" data-own="'+vtEsc((own.c+' '+own.cl+' '+own.r).toLowerCase())+'"':'')+'>'
    +((typeof dbsSiteProgress!=='undefined'&&dbsSiteProgress.has(domain))?dbsProgressCells(domain,[statusCell,domainCell,score,'<span class="hint">'+scanDate+'</span>',actionBtn]):'<td>'+statusCell+'</td><td>'+domainCell+'</td><td>'+score+'</td><td style="font-size:12px;color:var(--muted)">'+scanDate+'</td><td style="text-align:right;white-space:nowrap">'+actionBtn+'</td>')
    +'</tr>'+fsRowHTML(domain,st);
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
let trNativeHits=[],trNativeHitDemo=[],trHitDemo=null,trHitShow=true;
window.vtTrendHits=function(on){trHitShow=!!on;vtTrendDraw(true);};
window.vtTrendHitDemo=function(on){trHitDemo=!!on;vtTrendDraw(true);};
// Demo hits only fill the days before the first real recorded day (at the latest until yesterday); from then on the real hits
function trHitSeries(){
  if(!trHitDemo)return trNativeHits;
  const today=new Date().toLocaleDateString('en-CA'),real=trNativeHits.map(r=>r.date).sort()[0]||today;
  return [...trNativeHitDemo.filter(r=>r.date<real&&r.date<today),...trNativeHits];
}
function trHitIsDemo(date){return !!trHitDemo&&trHitSeries().some(r=>r.demo&&r.date===date);}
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
  frameworkRenderPie(r?.framework_distribution);
  trDays=r?.days||[];
  trNativeHits=r?.native_hits||[];trNativeHitDemo=r?.native_hit_demo||[];if(trHitDemo===null)trHitDemo=trNativeHitDemo.length>0;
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
  const R=Math.min(164,Math.max(112,...Object.keys(endpointNames).map(k=>(endpointNames[k]+' '+last[k]).length*6.4+28)))+(trHitShow?52:0);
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
  const hitValues=VtFindingChart.values(days,trHitSeries()),hitScale=VtFindingChart.scale(hitValues,T,B1),hitUnit=hitScale.unit===1?'':vtI18n.format('× {factor}',{factor:hitScale.unit.toLocaleString(vtI18n.language)});
  const hitLabel=vtI18n.text('Stingy File Scanner hits')+(hitUnit?' ('+hitUnit+')':'')+(trHitDemo?' · '+vtI18n.text('Demo data'):'');
  const hitNote=document.getElementById('vt-tr-hit-note');if(hitNote)hitNote.textContent=vtI18n.text('Daily peak findings per site, summed across your sites. Repeated rescans are not added. Review hits are not proof of infection.')+(trHitDemo?' '+vtI18n.text('Development demo: made-up hits for the past 3 months; real statistics are unchanged.'):'');
  // Lines: infected, suspicious and clean sites, one scale. Hidden lines (legend) don't count for the scale.
  const vis=TR_SERIES.filter(([k])=>trShow[k]).map(([k])=>k);
  document.getElementById('vt-tr-legend').innerHTML=TR_SERIES.map(([k,name])=>
    '<button type="button" class="'+(trShow[k]?'':'off')+'" aria-pressed="'+trShow[k]+'" onclick="vtTrendToggle(\''+k+'\')" title="'+vtEsc(vtI18n.text(trShow[k]?'Hide this line':'Show this line'))+'">'
    +'<i class="'+(k==='clean'?'dash':'')+'" style="border-color:'+TR_COL[k]+'"></i>'+vtEsc(name)+'</button>').join('')
    +'<span class="vt-seg" style="margin-left:6px"><button type="button" class="'+(trLog?'on':'')+'" onclick="vtTrendLog(1)" title="'+vtEsc(vtI18n.text('Logarithmic scale: small numbers stay readable next to large ones'))+'">Log</button><button type="button" class="'+(trLog?'':'on')+'" onclick="vtTrendLog(0)">'+vtEsc(vtI18n.text('Linear'))+'</button></span>'
    +'<button type="button" class="'+(trHitShow?'':'off')+'" aria-pressed="'+trHitShow+'" onclick="vtTrendHits('+!trHitShow+')"><i style="border-color:'+VtFindingChart.color+'"></i>'+vtEsc(hitLabel)+'</button>'
    +(trNativeHitDemo.length?'<label class="vt-tr-ext"><input type="checkbox" '+(trHitDemo?'checked ':'')+'onchange="vtTrendHitDemo(this.checked)"> '+vtEsc(vtI18n.text('Demo hits (3 months)'))+'</label>':'')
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
    const px=x(n-1),py=y1(+last[k]||0),cy=endY[k],bx=W-R+12,bw=R-18-(trHitShow?52:0),color=TR_COL[k];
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
    +VtFindingChart.svg(hitValues,x,{top:T,bottom:B1,width:W,label:hitUnit||vtI18n.text('Hits')},trHitShow).html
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
    g.innerHTML=vis.map(k=>'<circle cx="'+x(i)+'" cy="'+y1(+days[i][k]||0)+'" r="4.5" fill="'+TR_COL[k]+'" stroke="'+TR_COL.surface+'" stroke-width="2"/>').join('')+(trHitShow?'<circle cx="'+x(i)+'" cy="'+hitScale.y(hitValues[i])+'" r="4.5" fill="'+VtFindingChart.color+'" stroke="white" stroke-width="2"/>':'');};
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
        +(trHitShow?'<div class="row"><span><i style="background:'+VtFindingChart.color+'"></i>'+vtEsc(vtI18n.text('Stingy File Scanner hits')+(trHitIsDemo(d.date)?' · '+vtI18n.text('Demo data'):''))+'</span><span>'+hitValues[i].toLocaleString(vtI18n.language)+'</span></div>':'')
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
  frameworkActiveFilterBadge();
  const q=document.getElementById('vt-search').value.toLowerCase();
  // Orphan databases are their own view: shown only with the Orphan DBs button, instead of the site list
  document.getElementById('vt-tbody').closest('.vt-tbl-wrap').style.display='';
  vtOrphanFilter();
  document.querySelectorAll('#vt-tbody tr[data-domain]').forEach(row=>{
    const st=row.dataset.status;
    const match=activeFilter==='all'||st===activeFilter
      ||(activeFilter==='pending'&&(row.dataset.job==='1'||st==='scanning'||st==='waiting'));
    const show=match&&frameworkDashboardMatches(websiteFrameworks[row.dataset.domain])&&(!q||row.dataset.domain.includes(q)||(row.dataset.own||'').includes(q));
    row.dataset.vis=show?'1':'';
    row.style.display=show&&!(viewMode==='group'&&grpClosed.has(row.dataset.grp))?'':'none'; // folded-up customers only in the grouped view
  });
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
function vtQueueCountdown(seconds,estimated=true){
  seconds=Math.max(0,Math.ceil(Number(seconds)||0));
  const visible=seconds<1000,label=visible?vtI18n.format(estimated?'Estimated start in {seconds}s':'Starts in {seconds}s',{seconds}):'';
  return '<div class="vt-q-countdown" data-queue-until="'+(Date.now()+seconds*1000)+'" data-estimated="'+(estimated?'1':'0')+'"'+(visible?'':' hidden')+' title="'+vtEsc(label)+'" aria-label="'+vtEsc(label)+'">'+(visible?seconds+'s':'')+'</div>';
}
function vtTickQueueCounters(){
  if(queueDismissed||document.visibilityState==='hidden')return;
  const now=Date.now();
  document.querySelectorAll('#vt-q-list [data-queue-until]').forEach(node=>{
    const seconds=Math.max(0,Math.ceil((Number(node.dataset.queueUntil)-now)/1000));
    if(seconds>=1000)return; // Long waits have no per-second DOM writes.
    const label=vtI18n.format(node.dataset.countdownKind==='finish'?'Estimated finish in {seconds}s':node.dataset.estimated==='1'?'Estimated start in {seconds}s':'Starts in {seconds}s',{seconds});
    if(node.hidden)node.hidden=false;
    if(node.textContent!==seconds+'s'){node.textContent=seconds+'s';node.title=label;node.setAttribute('aria-label',label);}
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
  if(typeof dbsScanWithSite==='function')dbsScanWithSite(j.domain);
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
      if(poll.status==='completed'||poll.status==='unknown') break;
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
  if(activeJob(domain)||relSet.has(domain)) return false; // orphan databases are never checked by VirusTotal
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
  if(kind==='file')return vtFileQueueControl(key,move);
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
  fsJobs=fsJobs.filter(j=>j.state==='running'||j.state==='queued');
  logSecJobs=logSecJobs.filter(j=>!j.endedAt);
  renderQueue();
};

function stopQTicker(){if(qTicker){clearInterval(qTicker);qTicker=null;}}
function startQTicker(){
  if(queueDismissed||document.visibilityState==='hidden'||qTicker) return;
  qTicker=setInterval(()=>{
    if(queueDismissed||document.visibilityState==='hidden'){stopQTicker();return;}
    // Structural updates only when a completed task expires, never for a countdown tick.
    const cut=Date.now()-30000;
    const expired=[jobs,fsJobs,pwJobs,logSecJobs,dbJobs,geoJobs].some(list=>list.some(j=>j.endedAt&&j.endedAt<=cut));
    if(expired){
      jobs=jobs.filter(j=>ACTIVE.has(j.state)||!j.endedAt||j.endedAt>cut);
      fsJobs=fsJobs.filter(j=>!j.endedAt||j.endedAt>cut);
      pwJobs=pwJobs.filter(j=>!j.endedAt||j.endedAt>cut);
      logSecJobs=logSecJobs.filter(j=>!j.endedAt||j.endedAt>cut);
      renderQueue();
    }else vtTickQueueCounters();
    const fsIdle=!fsJobs.some(j=>!j.endedAt)&&!pwJobs.some(j=>!j.endedAt)&&!logSecJobs.some(j=>!j.endedAt);
    if(!jobs.some(j=>ACTIVE.has(j.state))&&!pumpRunning&&fsIdle&&!serverQueue.length&&!pwJobs.length&&!dbJobs.some(j=>!j.endedAt)&&!geoJobs.some(j=>j.state==='running')){clearInterval(qTicker);qTicker=null;}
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
  const box=document.getElementById('vt-queue');if(!box)return;
  let active=null,suppressClickUntil=0;
  const edgeAt=event=>{
    if(box.classList.contains('vt-q-collapsed'))return '';
    if(event.target.closest('button,a,input,select,textarea'))return '';
    const r=box.getBoundingClientRect(),pad=7;
    return (event.clientY-r.top<=pad?'n':r.bottom-event.clientY<=pad?'s':'')+(event.clientX-r.left<=pad?'w':r.right-event.clientX<=pad?'e':'');
  };
  const apply=rect=>{vtQueuePosition={x:rect.x,y:rect.y};vtQueueSize={width:rect.width,height:rect.height};vtPlaceQueue();};
  const save=()=>{try{localStorage.setItem('vt_q_size',JSON.stringify(vtQueueSize));localStorage.setItem('vt_q_position',JSON.stringify(vtQueuePosition));}catch{}};
  box.addEventListener('pointerdown',event=>{
    if(event.button!==0||event.isPrimary===false)return;const edge=edgeAt(event);if(!edge)return;
    active={id:event.pointerId,edge,x:event.clientX,y:event.clientY,rect:box.getBoundingClientRect()};box.setPointerCapture?.(event.pointerId);box.classList.add('vt-q-resizing');box.style.cursor=edge+'-resize';event.preventDefault();event.stopPropagation();
  },true);
  box.addEventListener('pointermove',event=>{
    if(active){if(active.id!==event.pointerId)return;active.moved=true;apply(vtQueueResizeRect(active.rect,active.edge,event.clientX-active.x,event.clientY-active.y,innerWidth,innerHeight));event.preventDefault();return;}
    const edge=edgeAt(event);box.style.cursor=edge?edge+'-resize':'';
  });
  const finish=event=>{if(!active||active.id!==event.pointerId)return;if(active.moved)suppressClickUntil=Date.now()+350;active=null;box.classList.remove('vt-q-resizing');box.style.cursor='';save();if(box.hasPointerCapture?.(event.pointerId))box.releasePointerCapture(event.pointerId);};
  box.addEventListener('pointerup',finish);box.addEventListener('pointercancel',finish);box.addEventListener('lostpointercapture',finish);
  box.addEventListener('click',event=>{if(Date.now()<suppressClickUntil){event.preventDefault();event.stopImmediatePropagation();}},true);
  box.addEventListener('pointerleave',()=>{if(!active)box.style.cursor='';});

})();
window.addEventListener('resize',vtPlaceQueue);
document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden')stopQTicker();else if(!queueDismissed){renderQueue();startQTicker();}});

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
// ── Findings notifications (native file scan, database comment scan): on top of the popover / monitor ──
var vtFindAlerts=(()=>{try{const a=JSON.parse(localStorage.getItem('vt_find_alerts')||'[]');return Array.isArray(a)?a.slice(0,20):[];}catch{return [];}})();
var vtFindSeen=(()=>{try{return new Set(JSON.parse(localStorage.getItem('vt_find_seen')||'[]'));}catch{return new Set();}})();
function vtFindAlertOn(kind){return localStorage.getItem('vt_find_'+kind)!=='0';} // on by default
window.vtFindAlertSet=function(kind,on){localStorage.setItem('vt_find_'+kind,on?'1':'0');};
function vtFindAlertSave(){try{localStorage.setItem('vt_find_alerts',JSON.stringify(vtFindAlerts));localStorage.setItem('vt_find_seen',JSON.stringify([...vtFindSeen].slice(-300)));}catch{}}
window.vtFindAlert=function(kind,domain,count,id){
  count=Number(count)||0;if(!count||!domain||!vtFindAlertOn(kind))return;
  const key=kind+'|'+domain+'|'+String(id||count);if(vtFindSeen.has(key))return;vtFindSeen.add(key);
  vtFindAlerts=vtFindAlerts.filter(a=>!(a.kind===kind&&a.domain===domain));
  vtFindAlerts.unshift({key,kind,domain,count,ts:Date.now()});vtFindAlerts=vtFindAlerts.slice(0,20);vtFindAlertSave();
  if(typeof vtQueueAutoOpen==='function')vtQueueAutoOpen(); else vtSyncQueueBtn(); // the button turns red
};
window.vtFindAlertClose=function(key){vtFindAlerts=vtFindAlerts.filter(a=>a.key!==key);vtFindAlertSave();renderQueue();};
window.vtFindAlertOpen=function(key){
  const a=vtFindAlerts.find(x=>x.key===key);if(!a)return;vtFindAlertClose(key);
  if(a.kind==='native'){vtNavigate('site/'+encodeURIComponent(a.domain));setTimeout(()=>vtFsClick(a.domain,'native'),120);}
  else vtNavigate('tools/dbscan');
};
function vtFindAlertsHTML(){
  if(typeof vtFindAlerts==='undefined'||!vtFindAlerts)return '';
  return vtFindAlerts.map(a=>{const k=vtEsca(a.key);
    return '<div class="vt-q-item vt-q-alert" data-queue-id="alert-'+vtEsc(a.key)+'"><div class="vt-q-main"><div class="vt-q-dom">⚠ '+vtEsc(a.domain)+' <span class="vt-q-kind">'+vtEsc(vtI18n.text(a.kind==='native'?'Stingy anti-virus Scanner':'Stingy DB comment spam scanner'))+'</span></div>'
      +'<div>'+vtEsc(vtI18n.format(a.kind==='native'?'{count} infected or suspicious files':'{count} harmful comments or database findings',{count:a.count}))+' · '+vtEsc(fmtDT(Math.round(a.ts/1000)))+'</div></div>'
      +'<div class="vt-q-alert-btns"><button type="button" class="vt-row-btn" onclick="vtFindAlertOpen(\''+k+'\')">'+vtEsc(vtI18n.text('Open'))+'</button>'
      +'<button type="button" class="vt-q-alert-x" title="'+vtEsc(vtI18n.text('Dismiss'))+'" aria-label="'+vtEsc(vtI18n.text('Dismiss'))+'" onclick="vtFindAlertClose(\''+k+'\')">✕</button></div></div>';}).join('');
}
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
  for(const k of ['native','db']){const c=document.getElementById('vt-find-'+k);if(c)c.checked=vtFindAlertOn(k);}
})();
function vtSyncQueueBtn(){
  const btn=document.getElementById('vt-qopen-btn');
  if(!btn) return;
  btn.classList.add('active');
  btn.setAttribute('aria-expanded',String(!queueDismissed&&!queueCollapsed));
  btn.setAttribute('aria-controls','vt-queue');
  const busy=pumpRunning&&(pumpCurrent||scanQueue.length);
  const anyActive=jobs.length||fsJobs.length||pwJobs.length||busy||serverQueue.length||geoJobs.some(j=>j.state==='running')||logSecJobs.some(j=>!j.endedAt)||dbJobs.some(j=>!j.endedAt);
  btn.classList.toggle('active',true);
  btn.classList.toggle('vt-qopen-alert',typeof vtFindAlerts!=='undefined'&&!!vtFindAlerts?.length);
  // How many requests are being made or wait their turn (VirusTotal, file scans, breach, AVG / Avast, server queue)
  const n=jobs.filter(j=>ACTIVE.has(j.state)&&!j.hiddenFromMonitor).length+scanQueue.length+(pumpCurrent?1:0)
    +fsJobs.filter(j=>!j.endedAt).length+pwJobs.filter(j=>!j.endedAt&&!j.skipped).length+serverQueue.length+logSecJobs.filter(j=>!j.endedAt).length+dbJobs.filter(j=>!j.endedAt).length;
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
function applyQueueCollapse(){
  const box=document.getElementById('vt-queue');
  if(!box) return;
  box.classList.toggle('vt-q-collapsed',queueCollapsed);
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
    if(data.wordpress_review)wpReviewSyncSummaries(data.wordpress_review);
    if(data.wordpress_jobs)wpReviewSyncJobs(data.wordpress_jobs);
    if(data.native_jobs)nativeSyncJobs(data.native_jobs);
    // Server-side queues (Stingy File scanner, WordPress review) keep the monitor polling until they are empty
    if([...(data.native_jobs||[]),...(data.wordpress_jobs||[])].some(j=>['queued','running'].includes(j.state)))startServerQueuePoll();
    if(data.detection_revision)frameworkSyncRevision(data.detection_revision);
    if(data.dbcontent||data.dbcontent_jobs)dbsSyncServerStatus(data.dbcontent,data.dbcontent_jobs);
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

function vtNormalizeTrustedResolved(resolved){
  if(!resolved||typeof resolved!=='object') return {};
  return Object.fromEntries(Object.entries(resolved).map(([host,value])=>{
    const candidates=Array.isArray(value)?value:typeof value==='string'?value.split(/[\s,;]+/):Array.isArray(value?.ips)?value.ips:value&&typeof value==='object'?Object.values(value):[];
    const ips=candidates.filter(ip=>typeof ip==='string'&&(/^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$/.test(ip)||(/^[0-9a-f:]+$/i.test(ip)&&ip.includes(':'))));
    return [host,[...new Set(ips)]];
  }));
}
function vtShowTrustedResolved(resolved){
  resolved=vtNormalizeTrustedResolved(resolved);
  const el=document.getElementById('vt-trusted-resolved'); if(!el) return;
  if(!resolved||!Object.keys(resolved).length){el.textContent=''; return;}
  el.innerHTML=Object.entries(resolved).map(([h,ips])=>'<strong>'+vtEsc(h)+'</strong> → '+(ips.length?ips.map(vtEsc).join(', '):'<em>no A/AAAA records found</em>')).join('<br>');
}
window.vtResolveTrustedHosts=async function(){
  const btn=document.getElementById('vt-trusted-resolve-btn');
  const hosts=document.getElementById('vt-trusted-hosts').value;
  if(btn){btn.disabled=true;btn.textContent='Resolving…';}
  const r=await vtFetch('?action=resolve-trusted-hosts&hosts='+encodeURIComponent(hosts)).catch(()=>null);
  if(btn){btn.disabled=false;btn.textContent=vtI18n.literal('Resolve now');}
  if(r?.resolved){
    vtShowTrustedResolved(r.resolved);
    // Also refresh the trustedIpSet so the UI updates immediately
    Object.values(vtNormalizeTrustedResolved(r.resolved)).forEach(ips=>ips.forEach(ip=>trustedIpSet.add(ip)));
  }
};
// ── Geo IP lookup jobs in the Scan Monitor (first priority) ───────────────
let dbJobs=[];
let geoJobs=[], geoSeq=0;
function geoJobHTML(){
  const active=geoJobs.filter(j=>j.state==='running');
  const done=geoJobs.filter(j=>j.state!=='running');
  if(!active.length&&!done.length) return '';
  if(active.length){
    const n=active.length;
    return '<div class="vt-q-item vt-q-geo running">'
      +'<div class="vt-q-icon"><span class="vt-spin"></span></div>'
      +vtI18n.literal('<div class="vt-q-main"><div class="vt-q-dom">IP-to-country lookups<span class="vt-q-kind geo">Geo IP</span></div>')
      +'<div class="vt-q-msg">Resolving '+n+vtI18n.literal(' IP address')+(n===1?'':'es')+' via ipwho.is'
      +(active[0]?' — '+vtEsc(active[0].ip):'')+'</div></div>'
      +'<div class="vt-q-right">'+(done.length?done.length+' done':'')+'</div></div>';
  }
  const resolved=done.filter(j=>j.result).length, failed=done.filter(j=>j.state==='failed').length;
  return '<div class="vt-q-item vt-q-geo done">'
    +'<div class="vt-q-icon ok">✓</div>'
    +vtI18n.literal('<div class="vt-q-main"><div class="vt-q-dom">IP-to-country lookups<span class="vt-q-kind geo">Geo IP</span></div>')
    +'<div class="vt-q-msg">'+resolved+vtI18n.literal(' IP address')+(resolved===1?'':'es')+' resolved'+(failed?' · '+failed+' failed':'')+'</div></div>'
    +'<div class="vt-q-right"></div></div>';
}

// ── Access log security scan jobs in the Scan Monitor ─────────────────────
let logSecJobs=[];
function logSecJobHTML(j){
  if(j.bulkban)return vtBulkBanJobHTML(j);
  let icon;
  if(j.state==='done')        icon='<div class="vt-q-icon ok">✓</div>';
  else if(j.state==='failed') icon='<div class="vt-q-icon bad">✕</div>';
  else                        icon='<div class="vt-q-icon"><span class="vt-spin"></span></div>';
  let msg=j.msg;
  if(!msg){
    if(j.state==='running') msg=vtI18n.literal('Scanning access logs…');
    else if(j.state==='done'&&j.result){
      const r=j.result;
      msg=r.failed_logins+' failed login'+(r.failed_logins===1?'':'s')
        +(r.botnet_possible?' · possible botnet detected':'')
        +' · '+r.unique_ips+' unique IP'+(r.unique_ips===1?'':'s');
    } else msg='Log scan failed';
  }
  let right='';
  if(j.endedAt&&j.startedAt) right='<div>'+fmtSecs(j.endedAt-j.startedAt)+'</div>';else if(!j.endedAt)right=vtQueueBusyHTML();
  if(j.state==='done'&&j.result){
    const r=j.result;
    right+=(r.failed_logins>0
      ?'<span class="vt-badge infected"><span class="vt-dot dot-r"></span>'+r.failed_logins+' failed</span>'
      :vtI18n.literal('<span class="vt-badge clean"><span class="vt-dot dot-g"></span>Clean</span>'));
  }
  return '<div data-queue-id="'+vtEsc(j.id)+'" class="vt-q-item vt-q-fs '+j.state+'">'+icon
    +'<div class="vt-q-main"><div class="vt-q-dom">'+vtEsc(j.domain)
    +'<span class="vt-q-kind" style="background:#fef3c7;border-color:#fde68a;color:#92400e">Log Scan</span></div>'
    +'<div class="vt-q-msg">'+vtEsc(msg)+'</div>'+(j.state==='running'?vtLogSecProgressHTML(j.domain):'')+'</div>'
    +'<div class="vt-q-right">'+right+'</div></div>';
}

// ── File-scanner jobs in the Scan Monitor ──────────────────────
let fsJobs=[],nativeQueueOrder=[];
function fsQueueSorted(list){return list.slice().sort((a,b)=>a.scanner==='native'&&b.scanner==='native'&&a.state==='queued'&&b.state==='queued'?nativeQueueOrder.indexOf(a.domain)-nativeQueueOrder.indexOf(b.domain):0);}
function fileCountdownHTML(j){
  if(j.state==='running')return vtQueueBusyHTML();
  const seconds=VtFileQueue.estimates(fsQueueSorted(fsJobs),nativeSettingsState.concurrency||1)[j.id]??0;
  let html=vtQueueCountdown(seconds,true);if(j.state==='running')html=html.replace('data-estimated="1"','data-estimated="1" data-countdown-kind="finish"').replace(/title="[^"]*" aria-label="[^"]*"/,'title="'+vtEsc(vtI18n.format('Estimated finish in {seconds}s',{seconds}))+'" aria-label="'+vtEsc(vtI18n.format('Estimated finish in {seconds}s',{seconds}))+'"');return html;
}
async function vtFileQueueControl(key,move){
  const j=fsJobs.find(x=>x.id===key);if(!j||!['queued','running'].includes(j.state))return;
  if(move==='remove'){if(['wordpress-review','imunify'].includes(j.scanner))return;await vtFsStop(j.domain,j.scanner,{disabled:false});return;}
  if(j.scanner!=='native'||j.state!=='queued')return;
  try{const r=await vtPostAct('file-queue',{domain:j.domain,scanner:'native',move});if(!r?.ok)throw new Error(r?.error||'Invalid queue action');nativeSyncJobs(r.jobs||[]);vtQueueMarkMoved('file',key);renderQueue();}catch(e){vtToast(vtI18n.text(e.message),'error');}
}
function getFsJob(domain,id){return fsJobs.find(j=>j.domain===domain&&j.scanner===id&&!j.endedAt);}
function addFsJob(domain,id){
  fsJobs=fsJobs.filter(j=>!(j.domain===domain&&j.scanner===id)); // drop any old entry
  const j={id:'fs-'+(++jobSeq),domain,scanner:id,state:'running',startedAt:Date.now(),endedAt:null,result:null,msg:'',progress:null};
  fsJobs.push(j); startQTicker(); return j;
}
function updateFsJob(domain,id,state,result,msg,progress){
  const j=getFsJob(domain,id); if(!j) return;
  j.state=state; if(result) j.result=result; if(msg) j.msg=msg; if(progress!==undefined) j.progress=progress;
  if(state==='done'&&id==='native'&&result){j.reviewCount=Number(result.review_count)||0;if(typeof vtFindAlert==='function')vtFindAlert('native',domain,j.reviewCount,result.scan_id||result.finished||result.ts);}
  if(state==='done'||state==='failed'||state==='cancelled'){j.endedAt=Date.now();if(id==='native')setTimeout(()=>vtPollServerQueue(),1500);} // the next waiting scan starts now: show it
  renderQueue();
}
function fsJobHTML(j){
  let icon;
  if(j.state==='done')   icon=j.reviewCount?'<div class="vt-q-icon bad">!</div>':'<div class="vt-q-icon ok">✓</div>';
  else if(j.state==='failed') icon='<div class="vt-q-icon bad">✕</div>';
  else if(j.state==='queued') icon='<div class="vt-q-icon">…</div>';
  else icon='<div class="vt-q-icon"><span class="vt-spin"></span></div>';

  const prog=j.state==='running'&&j.progress?fsProgress(j.progress):null;

  let msg=j.msg;
  if(!msg){
    if(j.state==='running'){
      if(prog){
        const imu=String(j.progress?.phase||'').startsWith('Imunify');
        msg=imu?(j.progress.phase+(prog.pct?' · '+prog.pct+'%':''))
               :(prog.files+(prog.left?' · '+prog.left:''));
      } else {
        msg=['WordPress startup and uploads check','Checking official WordPress core checksums'].includes(j.progress?.phase)?vtI18n.text(j.progress.phase):'Scanning files…';
      }
    }
    else if(j.state==='queued')  msg=vtI18n.literal('Waiting — another scan is running on the server');
    else if(j.state==='done'&&j.scanner==='native')msg=j.result?.review_count?vtI18n.format('Review observations: {count}',{count:j.result.review_count}):vtI18n.text('Nothing found');
    else if(j.state==='done')    msg=j.result?(j.result.infected?j.result.infected+' infected file(s) found in '+(j.result.files||0).toLocaleString(vtI18n.language)+' files':'No infected files in '+(j.result.files||0).toLocaleString(vtI18n.language)+' files'):'Scan complete';
    else                         msg='Scan failed';
  }

  if(j.scanner==='native'&&j.progress?.current_file)msg=(j.progress.phase?vtI18n.text(j.progress.phase)+' · ':'')+j.progress.current_file+(prog?' · '+prog.pct+'% · '+prog.files:'')+(j.progress.review_count?' · '+vtI18n.format('Review observations: {count}',{count:j.progress.review_count}):'');
  let pbar='';
  if(j.state==='running'&&(j.pct!=null||j.indet)){
    pbar='<div class="vt-q-pbar'+(j.indet?' indet':'')+'"><div style="width:'+(j.indet?30:Math.max(2,Math.min(100,j.pct)))+'%"></div></div>';
  }else if(prog){
    pbar='<div class="vt-q-pbar"><div style="width:'+prog.pct+'%"></div></div>';
  }else if(j.state==='running'){
    const pct=Math.min(90,Math.round((Date.now()-j.startedAt)/300000*100));
    pbar='<div class="vt-q-pbar"><div style="width:'+pct+'%"></div></div>';
  }else if(j.state==='done'){
    pbar='<div class="vt-q-pbar"><div style="width:100%"></div></div>';
  }

  let right=j.reviewCount?wpReviewPill(j.reviewCount):'';
  if(j.state==='done'&&j.result){
    const dur=(j.endedAt&&j.startedAt)?'<div>'+fmtSecs(j.endedAt-j.startedAt)+'</div>':'';
    right=dur+(j.scanner==='native'&&j.reviewCount?'<span class="vt-badge infected">'+j.reviewCount+' '+vtEsc(vtI18n.text('Infected files'))+'</span>':j.result.infected
      ?'<span class="vt-badge infected"><span class="vt-dot dot-r"></span>'+j.result.infected+(j.label?' found':' infected')+'</span>'
      :vtI18n.literal('<span class="vt-badge clean"><span class="vt-dot dot-g"></span>Clean</span>'));
  }else if(['running','queued'].includes(j.state)){
    right=fileCountdownHTML(j)+vtQueueControlsHTML('file',j.id,j.scanner==='native'&&j.state==='queued',!['wordpress-review','imunify'].includes(j.scanner));
  }
  return '<div'+vtQueueMoveAttrs('file',j.id)+' class="vt-q-item vt-q-fs '+j.state+'">'+icon
    +'<div class="vt-q-main"><div class="vt-q-dom">'+vtEsc(j.domain)
    +'<span class="vt-q-kind fs">'+vtEsc(j.label||fsName(j.scanner))+'</span></div>'
    +'<div class="vt-q-msg">'+vtEsc(msg)+'</div>'+pbar+(j.stats?'<div class="vt-q-stats">'+vtEsc(j.stats)+'</div>':'')+'</div>'
    +'<div class="vt-q-right">'+right+'</div></div>';
}

// ── Pwned? checks in the Scan Monitor ─────────────────────────
// One line per e-mail address that is sent to the breach service (XposedOrNot or Have I Been Pwned)
let pwJobs=[];
function pwJobStart(email){
  const j={id:'pw-'+(++jobSeq),pw:true,domain:email,state:'running',startedAt:Date.now(),endedAt:null,result:null,msg:'',until:0};
  pwJobs=pwJobs.filter(x=>!(x.domain===email&&!x.endedAt)); pwJobs.push(j);
  startQTicker(); renderQueue(); return j;
}
function pwJobWait(j,secs){j.state='queued'; j.until=Date.now()+secs*1000;if(j.av){j.estimated=false;avQueueSchedule(j.av.id,j);} renderQueue();}
// Wait, but stop early when the entry is skipped in the Scan Monitor
function pwJobDelay(j,ms){return new Promise(res=>{const t=setTimeout(res,ms); j.wake=()=>{clearTimeout(t); res();};});}
function pwJobEnd(j,state,result,msg){j.state=state; j.result=result||null; j.msg=msg||''; j.endedAt=Date.now(); renderQueue();}
function pwJobHTML(j){
  if(j.av) return avJobHTML(j);
  const src=pw?.config?.source_name||'breach service';
  let icon, msg=j.msg, right='';
  if(j.state==='done') icon='<div class="vt-q-icon ok">✓</div>';
  else if(j.state==='failed') icon='<div class="vt-q-icon bad">✕</div>';
  else if(j.state==='queued') icon='<div class="vt-q-icon">…</div>';
  else icon='<div class="vt-q-icon"><span class="vt-spin"></span></div>';
  if(!msg){
    if(j.state==='running') msg='Asking '+src+'…';
    else if(j.state==='queued') msg=vtI18n.literal('Waiting for the request limit of ')+src+' — next try in '+fmtSecs(Math.max(0,j.until-Date.now()));
    else if(j.state==='done') msg='Checked with '+src+' at '+new Date(j.endedAt).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
    else msg='Check failed';
  }
  if(j.state==='done'&&j.result){
    const n=j.result.breaches?.length||0;
    right=n?'<span class="vt-badge infected"><span class="vt-dot dot-r"></span>Pwned: '+n+'</span>':vtI18n.literal('<span class="vt-badge clean"><span class="vt-dot dot-g"></span>Not pwned</span>');
  }else if(!j.endedAt) right=(j.state==='queued'?vtQueueCountdown(Math.max(0,Math.ceil((j.until-Date.now())/1000)),false):vtQueueBusyHTML())+vtQueueControlsHTML('pw',j.id,false,j.state==='queued');
  return '<div'+vtQueueMoveAttrs('pw',j.id)+' class="vt-q-item vt-q-pw '+j.state+'">'+icon
    +'<div class="vt-q-main"><div class="vt-q-dom">'+vtEsc(j.domain)+'<span class="vt-q-kind pw">Pwned?</span></div>'
    +'<div class="vt-q-msg">'+vtEsc(msg)+'</div></div>'
    +'<div class="vt-q-right">'+right+'</div></div>';
}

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
  const geoCutoff=Date.now()-30000;
  geoJobs=geoJobs.filter(j=>j.state==='running'||j.endedAt>geoCutoff);
  logSecJobs=logSecJobs.filter(j=>!j.endedAt||(j.endedAt>geoCutoff));
  dbJobs=dbJobs.filter(j=>!j.endedAt||j.endedAt>geoCutoff);
  if(queueDismissed){if(!box.classList.contains('vt-q-closing'))box.style.display='none';vtSyncQueueBtn();return;}
  box.style.display='block';
  applyQueueCollapse();
  vtSyncQueueBtn();
  startQTicker();

  const running=jobs.filter(j=>ACTIVE.has(j.state)&&j.state!=='queued');
  const waiting=jobs.filter(j=>j.state==='queued');
  const finished=jobs.filter(j=>!ACTIVE.has(j.state)&&!j.hiddenFromMonitor).sort((a,b)=>b.endedAt-a.endedAt);
  const fsActive=fsQueueSorted(fsJobs.filter(j=>j.state==='running'||j.state==='queued'));
  const fsDone=fsJobs.filter(j=>['done','failed','cancelled'].includes(j.state)).sort((a,b)=>b.endedAt-a.endedAt);
  const pwActive=pwJobs.filter(j=>!j.endedAt&&!j.hiddenFromMonitor);
  const pwDone=pwJobs.filter(j=>j.endedAt&&!j.hiddenFromMonitor);
  const geoActive=geoJobs.filter(j=>j.state==='running');
  const geoDone=geoJobs.filter(j=>j.state!=='running');
  const lsActive=logSecJobs.filter(j=>!j.endedAt);
  const lsDone=logSecJobs.filter(j=>j.endedAt);
  const dbActive=dbJobs.filter(j=>!j.endedAt),dbDone=dbJobs.filter(j=>j.endedAt);
  const allFinished=[...finished,...fsDone,...pwDone,...lsDone,...dbDone].sort((a,b)=>b.endedAt-a.endedAt).slice(0,8);
  // Server-queue: domains pushed to server but not in any active in-browser job
  const inBrowserDomains=new Set([...jobs.filter(j=>ACTIVE.has(j.state)).map(j=>j.domain),...(pumpCurrent?[pumpCurrent]:[])]);
  const srvItems=serverQueue.filter(d=>!inBrowserDomains.has(d)).sort((a,b)=>srvBusy(b)-srvBusy(a)); // the one the server checks now first
  const srvRunning=srvItems.filter(srvBusy).length, srvWaiting=srvItems.length-srvRunning;
  const hasActive=pumpCurrent||running.length||waiting.length||fsActive.length||srvItems.length||pwActive.length||geoActive.length||lsActive.length||dbActive.length;

  // Findings notifications first, then Geo IP, then other active items, then completed
  let html=vtFindAlertsHTML();
  if(geoActive.length||geoDone.length) html+=geoJobHTML();
  if(typeof dbsMonitorBatchHTML==='function')html+=dbsMonitorBatchHTML();
  // One list in order of seconds to wait: what runs now on top, then what starts first
  const act=[],now=Date.now();let seq=0;
  const waitOf=h=>{const m=/data-queue-until="(\d+)"/.exec(h);return m?Math.max(0,(Number(m[1])-now)/1000):Infinity;};
  const put=(h,run)=>{if(h)act.push({h,w:run?-1:waitOf(h),i:seq++});};
  if(pumpCurrent) put(liveHTML(pumpCurrent),true);
  running.forEach(j=>put(jobHTML(j),true));
  dbActive.forEach(j=>put(dbsMonitorJobHTML(j),j.phase!=='queued'));
  pwActive.forEach(j=>put(pwJobHTML(j),j.state!=='queued'));
  lsActive.forEach(j=>put(logSecJobHTML(j),true));
  let hiddenQueued=0;{const FS_SHOW=25;let shownQueued=0;
   fsActive.forEach(j=>{if(j.state==='queued'){if(shownQueued>=FS_SHOW){hiddenQueued++;return;}shownQueued++;}put(fsJobHTML(j),j.state==='running');});}
  waiting.forEach(j=>put(jobHTML(j),false));
  scanQueue.forEach((domain,index)=>put(autoWaitingHTML(domain,index),false));
  srvItems.forEach(d=>put(serverJobHTML(d),srvBusy(d)));
  act.sort((x,y)=>x.w-y.w||x.i-y.i).forEach(x=>{html+=x.h;});
  if(hiddenQueued)html+='<div class="vt-q-more">'+vtEsc(vtI18n.format('+ {count} more file scans waiting',{count:hiddenQueued}))+'<?php if ($this->isAdmin): ?> · <a href="#/tools/virus" onclick="event.preventDefault();vtNavigate(\'tools/virus\')">'+vtEsc(vtI18n.text('Manage in Tools → Malware File Scanner'))+'</a><?php endif; ?></div>'
  if(allFinished.length&&hasActive) html+=vtI18n.literal('<div class="vt-q-divider">Completed</div>');
  allFinished.forEach(j=>{ html+=(j.database?dbsMonitorJobHTML(j):j.logsec?logSecJobHTML(j):j.pw?pwJobHTML(j):j.scanner?fsJobHTML(j):jobHTML(j)); });
  vtRenderQueueItems(html||'<div class="vt-q-divider" style="padding:18px">'+vtEsc(vtI18n.text('Queued'))+': 0</div>');

  vtQueuePauseTick();

  const left=waiting.length+scanQueue.length+dbActive.filter(j=>j.phase==='queued').length;
  const parts=[];
  // Breach and AVG / Avast checks that wait for their turn or a request limit count as queued, not as checking
  const pwWaiting=pwActive.filter(j=>j.state==='queued').length;
  const fsWaiting=fsActive.filter(j=>j.state==='queued').length;
  const checking=running.length+fsActive.length-fsWaiting+(pwActive.length-pwWaiting)+lsActive.length+dbActive.filter(j=>j.phase!=='queued').length+(pumpCurrent?1:0)+srvRunning;
  if(geoActive.length) parts.push(geoActive.length+' geo IP lookup'+(geoActive.length===1?'':'s'));
  if(checking) parts.push('checking '+checking);
  if(left+pwWaiting+srvWaiting+fsWaiting) parts.push((left+pwWaiting+srvWaiting+fsWaiting)+' queued'+(srvWaiting?' ('+(left+pwWaiting+fsWaiting?srvWaiting+' ':'')+'on server)':''));
  if(allFinished.length) parts.push(allFinished.length+' done');
  vtSet('vt-q-sum',parts.join(' · '));
  document.getElementById('vt-q-cancel').style.display=(waiting.length||srvWaiting)?'':'none';
}

window.vtRefreshDomains=async function(){
  vtToast('Refreshing site list...','info');
  const data=await vtFetch('?action=refresh-domains').catch(()=>({}));
  if(data.domains){
    domains=data.domains; vtSet('vt-cnt-all',domains.length);
    // Orphan databases too (the server cache was just cleared, so a deleted database drops out)
    const all=await vtFetch('?action=all').catch(()=>null);
    if(all){
      related=all.related||[]; relSet=dashboardOrphanSet(related,domains); orphans=all.orphans||{}; owners=all.owners||{};
      external=all.external||[]; extSet=new Set(external.map(x=>x.domain)); vtRenderExternal();
      Object.assign(results,all.results||{});
      for(const d of related) if(!results[d]) results[d]={status:'unchecked',domain:d};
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
function vtApiSetupNeeded(cfg,isAdmin){return vtSettingsValid(cfg)&&(!cfg.has_key||(isAdmin&&cfg.abusech_key_set===false));}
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
  document.getElementById('vt-s-rogue-scan').checked=cfg.wp_rogue_scan!==false;
  document.getElementById('vt-s-wp-delete').checked=!!cfg.wp_user_delete;
  document.getElementById('vt-s-ip-geo').checked=!!cfg.ip_geo_lookup;
  geoLookup=!!cfg.ip_geo_lookup;
  if(cfg.trusted_ips!==undefined) document.getElementById('vt-trusted-ips').value=cfg.trusted_ips||'';
  if(cfg.trusted_hosts!==undefined) document.getElementById('vt-trusted-hosts').value=cfg.trusted_hosts||'';
  // Build the set of trusted IPs from stored IPs + DNS-resolved IPs
  trustedIpSet=new Set();
  (cfg.trusted_ips||'').split('\n').forEach(ip=>{ip=ip.trim();if(ip) trustedIpSet.add(ip);});
  if(cfg.trusted_resolved){
    Object.values(vtNormalizeTrustedResolved(cfg.trusted_resolved)).forEach(ips=>ips.forEach(ip=>trustedIpSet.add(ip)));
    vtShowTrustedResolved(cfg.trusted_resolved);
  }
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
  document.getElementById('vt-schedule-row').style.display=cfg.role==='admin'?'':'none';
  document.getElementById('vt-s-scan-time').value=cfg.background_scan_time||'03:00';
  document.getElementById('vt-s-scan-zone').textContent=cfg.schedule_timezone||'';
  document.getElementById('vt-cron-intervals').style.display=cfg.role==='admin'?'':'none';
  document.getElementById('vt-s-db-interval').value=cfg.db_scan_interval_minutes??1440;
  document.getElementById('vt-s-admin-interval').value=cfg.admin_scan_interval_minutes??60;
  document.getElementById('vt-s-db-interval').disabled=cfg.database_scanner_available===false;
  document.getElementById('vt-db-interval-unavailable').style.display=cfg.database_scanner_available===false?'':'none';
  if(cfg.clean_ttl_days!=null)    document.getElementById('vt-s-clean-ttl').value=VtCronForecast.cachePositionFromDays(cfg.clean_ttl_days);
  if(cfg.infected_ttl_days!=null) document.getElementById('vt-s-inf-ttl').value=VtCronForecast.cachePositionFromDays(cfg.infected_ttl_days);
  ++vtCronRequest;vtCronPending=false;vtCronSnapshot=cfg.cron_forecast||null;vtCronPreview();
  checkRates=cfg.check_rates||{};
  const nativeAbuse=document.getElementById('vt-native-abusech');if(nativeAbuse)nativeAbuse.value=cfg.native_scanner?.abusech!==false?'abusech':'fixed';
  const nativeProfile=document.getElementById('vt-native-profile');if(nativeProfile)nativeProfile.value=cfg.native_scanner?.profile||'balanced';
  for(const k of ['maldet','clamav']){const box=document.getElementById('vt-native-'+k),info=document.getElementById('vt-native-'+k+'-info'),st=cfg.native_scanner?.signature_sources?.[k];if(!box)continue;
    box.checked=!!cfg.native_scanner?.[k];box.disabled=!st?.available&&!box.checked;
    if(info)info.textContent=st?.available?vtI18n.format('{files} files, updated {date}',{files:st.files,date:fmtDT(st.updated)}):vtI18n.text('Not installed on this server');}
  const nativeReview=document.getElementById('vt-native-review-php');if(nativeReview)nativeReview.value=cfg.native_scanner?.review_encoded_php!==false?'review':'strict';
  if(document.getElementById('vt-ign-list'))vtIgnoreLoad();
  {const v=cfg.cleanup_stop_processes||'report';document.querySelectorAll('input[name="vt-cleanup-procs"]').forEach(x=>{x.checked=x.value===v;});}
  {const v=cfg.cache_malware_action||'delete';document.querySelectorAll('input[name="vt-cache-action"]').forEach(x=>{x.checked=x.value===v;});}
  nativeSettingsState=cfg.native_scanner||{};const nativeConcurrency=document.getElementById('vt-native-concurrency');if(nativeConcurrency)nativeConcurrency.value=String(nativeSettingsState.concurrency||1);vtNativeOptionsChanged();
  const dbEmail=document.getElementById('vt-dbs-email-links');if(dbEmail)dbEmail.checked=cfg.dbscan_allow_email_links!==false;
  const dbAllow=document.getElementById('vt-dbs-allow');if(dbAllow)dbAllow.value=(cfg.dbscan_allow_hosts||[]).join('\n');
  const ak=document.getElementById('vt-abusech-key');if(ak){ak.value='';ak.placeholder=vtI18n.text(cfg.abusech_key_set?'Key stored — leave blank to keep':'No key configured');document.getElementById('vt-threatfox-on').checked=!!cfg.threatfox_domains;document.getElementById('vt-abusech-clear').checked=false;}
  vtThreatDownloadsRender(cfg.abusech_downloads);
  vtRenderScanners(cfg.scanners||[],scIsAdmin);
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
  if(Object.prototype.hasOwnProperty.call(cfg,'quarantine')) vtRenderQuarantine(cfg.quarantine||null);
  if(cfg.ipban_period) document.getElementById('vt-s-ban-period').value=['day','week','month','permanent'].includes(cfg.ipban_period)?cfg.ipban_period:'week';
  lscBanThreshold=Number(cfg.ipban_min_failures??5);document.getElementById('vt-s-ban-threshold').value=lscBanThreshold;
  if(cfg.ipban_method) document.getElementById('vt-s-ban-method').value=cfg.ipban_method;
  if(scIsAdmin) vtBanSetLoad();
  vtRenderPwCfg(cfg.pwned||null);
  vtRenderStats(cfg.stats||null);
  if(cfg.admin_watch){document.getElementById('vt-aw-trusted').value=cfg.admin_watch.trusted||''; document.getElementById('vt-aw-mail').checked=!!cfg.admin_watch.mail;}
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
  // Reputation shares the first column; CRON jobs sits below Maintenance in the last.
  const first=visible.filter(c=>c.el.id==='vt-grp-rep');
  const last=['vt-grp-maint','vt-grp-cron'].map(id=>visible.find(c=>c.el.id===id)).filter(Boolean);
  const columns=(first.length?[first]:[]).concat(visible.filter(c=>!first.includes(c)&&!last.includes(c)).map(c=>[c]),last.length?[last]:[]);
  // Tabs mode: one tab per group, in page order
  document.getElementById('vt-toc-tabbar').innerHTML=visible.map(c=>'<button type="button" role="tab" data-grp="'+c.el.id+'" onclick="vtTocTab(\''+c.el.id+'\')">'+vtEsc(c.label)+'</button>').join('');
  vtTocApplyTabs();
  document.getElementById('vt-toc-cols').innerHTML=columns.map(groups=>
    '<div class="vt-toc-col">'+groups.map(c=>
      '<div class="vt-toc-section"><a class="vt-toc-grp" href="#'+c.el.id+'" onclick="vtTocGo(event,\''+c.el.id+'\')">'+vtEsc(c.label)+'</a>'
      +c.items.map(it=>'<a href="#'+it.id+'" onclick="vtTocGo(event,\''+it.id+'\')">'+it.dataset.toc+'</a>').join('')+'</div>').join('')+'</div>').join('');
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
// Pwned Admins tool, or (when switched off and hidden) its setting
window.vtOpenPwned=function(ev){
  if(ev) ev.preventDefault();
  if(document.getElementById('vtcard-pwned')?.style.display==='none') return vtGoSetting(null,'vt-pwcfg-card');
  vtShowTab('tools'); vtToolSelect('pwned');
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

// ── Quarantine (Settings, administrator) ──────────────────────
let qInfo=null;
function vtQSize(b){return b<1024?b+' bytes':b<1048576?(b/1024).toFixed(1)+' KB':(b/1048576).toFixed(1)+' MB';}
window.vtQuarantineCancel=function(){vtRenderQuarantine(qInfo);};
function vtRenderQuarantine(q){
  qInfo=q;
  const card=document.getElementById('vt-q-card'); card.style.display=q?'':'none'; if(!q) return;
  document.getElementById('vt-s-q-days').value=q.days??30;
  const info=document.getElementById('vt-q-info'), del=document.getElementById('vt-q-del');
  if(q.error){info.innerHTML='<span style="color:var(--red)">'+vtEsc(q.error)+'</span>'; del.innerHTML=''; return;}
  info.innerHTML='<strong>'+q.count+' file'+(q.count===1?'':'s')+'</strong> in quarantine'
    +(q.count?' · '+vtQSize(q.bytes||0)+' · oldest from '+new Date(q.oldest*1000).toLocaleDateString(vtI18n.language):'');
  del.innerHTML=q.count?vtI18n.literal('<button type="button" class="vt-btn danger" onclick="vtQAsk()">Delete all quarantined files</button>'):'';
}
window.vtQAsk=function(){
  const n=qInfo?.count||0;
  document.getElementById('vt-q-del').innerHTML=vtI18n.literal('<div class="vt-fa-q err"><strong>Delete all ')+n+' quarantined file'+(n===1?'':'s')+' permanently?</strong> '
    +'They cannot be restored afterwards, not even by Stingy Scanner.</div>'
    +vtI18n.literal('<button type="button" class="vt-btn danger" onclick="vtQDeleteAll()">Delete permanently</button> ')
    +vtI18n.literal('<button type="button" class="vt-btn ghost" onclick="vtQuarantineCancel()">Cancel</button>');
};
window.vtQDeleteAll=async function(){
  const el=document.getElementById('vt-q-del'); el.innerHTML='<span class="vt-spin"></span> Deleting…';
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  const r=await fetch(BASE+'?action=quarantine-delete-all',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken}}).then(x=>x.json()).catch(()=>({error:vtI18n.literal('Network error')}));
  if(r.quarantine) vtRenderQuarantine(r.quarantine);
  handled={}; // the per-site lists are loaded again when a site is opened
  el.insertAdjacentHTML('beforeend','<div class="vt-fa-q '+(r.ok?'ok':'err')+'">'+(r.ok?r.deleted+' file'+(r.deleted===1?'':'s')+' deleted for good.':vtEsc(r.error||vtI18n.literal('Failed')))+'</div>');
};

// ── File scanners on/off (server-wide, administrator) ─────────
const scIsAdmin=<?= json_encode((bool)$this->isAdmin) ?>;
const scSeesAccounts=<?= json_encode((bool)$this->isAdmin) ?>||<?= json_encode((bool)($this->seesAccounts ?? false)) ?>; // admin and resellers: WordPress admin accounts
let checkRates={};
// One scan engine only (see VtScanEngine): ClamAV when installed, else Maldet when "Maldet enabled" is on.
let nativeSettingsState={};
// ── Settings → Ignore list ──
let ignData=null,ignSortDir=-1;
async function vtIgnoreCall(params){
  const r=await vtPostAct('file-ignore',params);
  if(!r?.ok)throw new Error(vtI18n.text(r?.error||'Request failed'));
  ignData=r;vtIgnoreRender();return r;
}
window.vtIgnoreLoad=function(){return vtIgnoreCall({op:'list'}).catch(e=>{const el=document.getElementById('vt-ign-list');if(el)el.innerHTML='<span class="hint" style="color:var(--red)">'+vtEsc(e.message)+'</span>';});};
window.vtIgnoreAdd=async function(){
  const path=document.getElementById('vt-ign-path'),note=document.getElementById('vt-ign-note');if(!path?.value.trim())return;
  try{await vtIgnoreCall({op:'add',path:path.value.trim(),note:note?.value||''});path.value='';if(note)note.value='';vtToast(vtI18n.text('Added to the ignore list. It applies to saved results now and to every next scan.'),'success');}
  catch(e){vtToast(e.message,'error');}
};
window.vtIgnoreRemove=async function(button){
  if(button.dataset.confirm!=='1'){button.dataset.confirm='1';button.textContent=vtI18n.text('Confirm');setTimeout(()=>{if(button.isConnected){button.dataset.confirm='';button.textContent=vtI18n.text('Remove');}},4000);return;}
  try{await vtIgnoreCall({op:'remove',path:button.dataset.path});}catch(e){vtToast(e.message,'error');}
};
window.vtIgnoreSort=function(){ignSortDir*=-1;vtIgnoreRender();};
function vtIgnoreRender(){
  const box=document.getElementById('vt-ign-list');if(!box||!ignData)return;
  const t=x=>vtEsc(vtI18n.text(x)),q=(document.getElementById('vt-ign-search')?.value||'').trim().toLowerCase();
  const rows=[...(ignData.items||[]).map(x=>({...x,src:'stingy'})),...(ignData.imunify?.items||[]).map(x=>({...x,src:'imunify',by:'',note:''}))]
    .filter(x=>!q||[x.path,x.note,x.by].join(' ').toLowerCase().includes(q)).sort((a,b)=>((a.added||0)-(b.added||0))*ignSortDir);
  const total=(ignData.items||[]).length+(ignData.imunify?.items||[]).length,cnt=document.getElementById('vt-ign-count');
  if(cnt)cnt.textContent=q?vtI18n.format('{shown} of {total}',{shown:rows.length,total}):vtI18n.format('{count} entries',{count:total});
  if(!rows.length){box.innerHTML='<span class="hint">'+t(q?'No entry matches the search.':'The ignore list is empty.')+'</span>';return;}
  box.innerHTML='<table class="vt-fs-tbl vt-ign-tbl"><thead><tr><th>'+t('Path')+'</th><th>'+t('Source')+'</th><th><button type="button" class="vt-lsc-sort" onclick="vtIgnoreSort()">'+t('Added')+(ignSortDir<0?' ▼':' ▲')+'</button></th><th>'+t('By')+'</th><th></th></tr></thead><tbody>'
    +rows.map(x=>'<tr><td><code>'+vtEsc(x.path)+'</code>'+(x.note?'<div class="hint">'+vtEsc(x.note)+'</div>':'')+'</td><td>'+(x.src==='imunify'?vtBrandIco('imunify')+' Imunify':t('StingyScan'))+'</td><td style="white-space:nowrap">'+(x.added?vtEsc(fmtDT(x.added)):'—')+'</td><td>'+vtEsc(x.by||'')+'</td><td>'
      +(x.src==='stingy'?'<button type="button" class="vt-btn sm ghost" data-path="'+vtEsc(x.path)+'" onclick="vtIgnoreRemove(this)">'+t('Remove')+'</button>':'<span class="hint">'+t('Managed in Imunify')+'</span>')+'</td></tr>').join('')+'</tbody></table>';
}
window.vtIgnoreRender=vtIgnoreRender;
function vtIgnoredNote(r){const n=(r?.ignored||[]).length;return n?'<p class="hint">'+vtEsc(vtI18n.format('{count} findings ignored (ignore list in Settings)',{count:n}))+'</p>':'';}
function vtNativeOptionsChanged(){
  const state=nativeSettingsState,profile=document.getElementById('vt-native-profile')?.value||state.profile||'balanced',limits=state.profiles?.[profile]||state.limits||{},abuse=document.getElementById('vt-native-abusech')?.value?(document.getElementById('vt-native-abusech').value==='abusech'):state.abusech;
  const info=document.getElementById('vt-native-profile-info');if(info)info.textContent=vtI18n.format('Per scan: up to {files} source files, {size} MB, {seconds} sec.; {fileSize} MB per file, directory depth {depth}.',{files:limits.files||0,size:Math.round((limits.bytes||0)/1048576),seconds:limits.seconds||0,fileSize:Math.round((limits.file_bytes||0)/1048576),depth:limits.depth||0});
  const lim=document.getElementById('vt-native-limits'),all=state.profiles||{};
  if(lim&&Object.keys(all).length){
    const t=x=>vtEsc(vtI18n.text(x)),mb=b=>Math.round((b||0)/1048576)+' MB',n=v=>Number(v||0).toLocaleString(vtI18n.language);
    lim.innerHTML='<div class="vt-nat-ltitle">'+t('What each scan depth may read')+'</div><table class="vt-nat-ltbl"><thead><tr><th>'+t('Scan depth')+'</th><th>'+t('Max per file')+'</th><th>'+t('Max per scan')+'</th><th>'+t('Max files')+'</th><th>'+t('Max time')+'</th></tr></thead><tbody>'
      +['quick','balanced','thorough'].filter(k=>all[k]).map(k=>{const l=all[k];return '<tr class="'+(k===profile?'on':'')+'" title="'+t('Choose this scan depth')+'" onclick="vtNativeProfilePick(\''+k+'\')"><td>'+t(k[0].toUpperCase()+k.slice(1))+(k==='balanced'?' <span class="def">('+t('default')+')</span>':'')+'</td><td>'+mb(l.file_bytes)+'</td><td>'+mb(l.bytes)+'</td><td>'+n(l.files)+'</td><td>'+n(l.seconds)+' s</td></tr>';}).join('')
      +'</tbody></table><p class="vt-nat-lnote">ⓘ '+t('“Some files exceed the read limit” means a file was larger than the maximum per file, or the scan had read its maximum per scan. Choose Thorough for large websites. Files over 8 MB are always skipped: usually minified bundles, logs or database dumps, and a PHP file that size is suspicious in itself.')+'</p><p class="vt-nat-lnote">ⓘ '+t('WordPress review: the same scan depth sets its limits (Quick 2 MB per file and 512 MB per scan, Balanced 8 MB and 2 GB, Thorough 64 MB and 8 GB). Images above the limit are checked at their start and end, where hidden PHP sits.')+'</p>';
  }
  const chip=(cls,text)=>'<span class="vt-nat-chip '+cls+'"><i></i>'+vtEsc(text)+'</span>';
  const status=document.getElementById('vt-native-status');if(status)status.innerHTML=chip('',vtI18n.text('Internal signatures ready'))
    +(abuse?(state.feed_available?chip('',vtI18n.text('Shared abuse.ch indicators ready'))+chip('',vtI18n.format('{count} downloaded indicators · updated {date}',{count:(state.feed_count||0).toLocaleString(vtI18n.language),date:fmtDT(state.feed_updated)})):chip('warn',vtI18n.text('No abuse.ch data available; internal detection remains active'))):chip('off',vtI18n.text('Internal / fixed signatures')));
  vtSigPanel();
}
window.vtNativeOptionsChanged=vtNativeOptionsChanged;
window.vtNativeProfilePick=function(k){const sel=document.getElementById('vt-native-profile');if(sel&&!sel.disabled){sel.value=k;vtNativeOptionsChanged();}};
// ── Settings → File scanners: far-right column with the age of every signature source ──
// good/warn: hours after which the age turns orange / red, from each provider's publication rhythm
const SIG_SOURCES=[
  {id:'abusech',name:'abuse.ch URLhaus / ThreatFox',ico:'',publishes:'Some exports every 5 minutes',check:'15–60 minutes',good:2,warn:24,fix:'StingyScan downloads it at most once an hour, with scans; check the Auth-Key in the database scanner settings'},
  {id:'maldet',name:'Maldet',ico:'maldet',publishes:'As new signatures become available',check:'6 hours',good:36,warn:168,fix:'run <code>maldet -u</code> on the server'},
  {id:'clamav',name:'ClamAV',ico:'clamav',publishes:'Generally daily, sometimes more frequently',check:'1 hour',good:36,warn:72,fix:'check that <code>freshclam</code> runs (<code>systemctl status clamav-freshclam</code>)'},
];
let sigScanners=null;
function vtSigPanel(){
  const el=document.getElementById('vt-sig-panel');if(!el)return;
  const t=x=>vtEsc(vtI18n.text(x)),st=nativeSettingsState||{},eng=sigScanners?.engines||{};
  const nat=k=>document.getElementById('vt-native-'+k)?(document.getElementById('vt-native-'+k).checked):!!st[k];
  const abuseOn=document.getElementById('vt-native-abusech')?(document.getElementById('vt-native-abusech').value==='abusech'):st.abusech!==false;
  const info={
    abusech:{installed:!!st.feed_available,ts:st.feed_updated||0,extra:st.feed_count?vtI18n.format('{count} indicators',{count:Number(st.feed_count).toLocaleString(vtI18n.language)}):'',
      used:[abuseOn&&'Stingy File scanner','Stingy DB comment spam scanner'].filter(Boolean)},
    maldet:{installed:!!eng.maldet?.installed||!!st.signature_sources?.maldet?.available,ts:eng.maldet?.sigdate||st.signature_sources?.maldet?.updated||0,
      used:[nat('maldet')&&'Stingy File scanner',eng.clamav?.installed&&Object.values(eng.clamav?.rfxn||{}).some(Boolean)&&'ClamAV scanner (rfxn copy)',eng.maldet?.installed&&!eng.clamav?.installed&&sigScanners?.maldet_enabled&&'Maldet scanner'].filter(Boolean)},
    clamav:{installed:!!eng.clamav?.installed||!!st.signature_sources?.clamav?.available,ts:eng.clamav?.sigdate||st.signature_sources?.clamav?.updated||0,
      used:[eng.clamav?.installed&&'ClamAV scanner',nat('clamav')&&'Stingy File scanner (hash databases)'].filter(Boolean)},
  };
  let h='<h4>'+t('Signature sources')+'</h4>';
  for(const s of SIG_SOURCES){
    const d=info[s.id],age=d.ts?(Date.now()/1000-d.ts)/3600:Infinity,cls=!d.installed?'off':!d.ts?'warn':age<=s.good?'ok':age<=s.warn?'warn':'bad';
    h+='<div class="vt-sig-src-row '+cls+'"><div class="vt-sig-src-name">'+(s.ico?vtBrandIco(s.ico):'')+vtEsc(s.name)+'</div>'
      +(d.installed
        ?'<div class="vt-sig-age"><i></i>'+(d.ts?'<strong title="'+vtEsc(fmtDT(d.ts))+'">'+vtEsc(vtAgo(d.ts))+'</strong> <span class="hint">'+vtEsc(fmtDT(d.ts))+'</span>':'<strong>'+t('Update date unknown')+'</strong>')+'</div>'
          +(d.extra?'<div class="hint">'+vtEsc(d.extra)+'</div>':'')
        :'<div class="vt-sig-age"><i></i><strong>'+t(s.id==='abusech'?'No data downloaded':'Not installed on this server')+'</strong></div>')
      +'<dl><dt>'+t('Publishes')+'</dt><dd>'+t(s.publishes)+'</dd><dt>'+t('Recommended update check')+'</dt><dd>'+t(s.check)+'</dd><dt>'+t('Used by')+'</dt><dd>'+(d.used.length?d.used.map(t).join(', '):t('Not used'))+'</dd></dl>'
      +(d.installed&&(cls==='warn'||cls==='bad')?'<div class="vt-sig-fix">'+vtI18n.literal(s.fix)+'</div>':'')+'</div>';
  }
  el.innerHTML=h+'<p class="hint">'+t('Green: as fresh as the provider publishes. Orange: older than expected. Red: out of date.')+'</p>';
}
window.vtSigPanel=vtSigPanel;
function vtRenderScanners(sc,isAdmin){
  sigScanners=sc;vtSigPanel();
  const el=document.getElementById('vt-sc-list');
  document.getElementById('vt-sc-detect').style.display=isAdmin?'':'none';
  if(!sc||!sc.engines||sc.failed){el.innerHTML=vtI18n.literal('<span class="hint">Could not ask the server which scanners are installed.</span>');return;}
  const c=sc.engines.clamav||{}, m=sc.engines.maldet||{}, a=sc.active||{}, i=sc.imunify||{}, dw=sc.drweb||{}, so=sc.sophos||{};
  const rate=(id,name)=>'<label class="vt-rate" for="vt-rate-'+id+'"><input type="number" id="vt-rate-'+id+'" data-check-rate="'+id+'" min="1" max="5" step="1" value="'+(checkRates[id]||2)+'" '+(!isAdmin?'disabled ':'')+'aria-label="'+name+vtI18n.literal(' scans per minute"> / minute</label>');
  const sw=(id,on,can,title)=>'<label class="vt-sw" title="'+title+'"><input type="checkbox" '+(on?'checked ':'')+(can&&isAdmin?'':'disabled ')+'onchange="vtToggleScanner(\''+id+'\',this.checked)"><span></span></label>';
  // How recent the newest signatures (definitions) are: orange after 3 days, red after 7, with how to update them
  const sig=(ts,fix)=>{
    if(!ts) return '<br>Latest definitions: <span class="hint">unknown</span>';
    const days=(Date.now()/1000-ts)/86400, col=days>7?'var(--red)':days>3?'var(--orange,#d97706)':'var(--green,#16a34a)';
    const full=fmtDT(ts);
    return '<br>Latest definitions: <strong style="color:'+col+'" title="'+full+'">'+vtAgo(ts)+'</strong> <span class="hint">('+full+')</span>'
      +(days>3&&fix?' · <span style="color:'+col+'">'+fix+'</span>':'');
  };
  let h=vtI18n.literal('<div class="vt-sc-sub">Scan engine</div>');
  h+='<div class="vt-sc-row'+(c.installed?'':' missing')+'"><span class="vt-sc-name">'+vtBrandIco('clamav')+'ClamAV</span><span class="vt-sc-info">'
    +(c.installed?vtI18n.literal('<strong>Installed</strong>')+(c.version?' · version '+vtEsc(c.version):'')+' · daemon running: <strong>'+(c.daemon?'yes':'no')+'</strong>'+(sc.clamav_detail?' · '+vtEsc(sc.clamav_detail):'')
      +sig(c.sigdate,'check that <code>freshclam</code> runs (e.g. <code>systemctl status clamav-freshclam</code>)')
                 :vtI18n.literal('Not installed'))+'</span>'+(c.installed?rate('clamav','ClamAV'):'')+'</div>';
  h+='<div class="vt-sc-row'+(m.installed?'':' missing')+'">'+sw('maldet',sc.maldet_enabled,m.installed,'Maldet enabled')
    +'<span class="vt-sc-name">'+vtBrandIco('maldet')+'Maldet</span><span class="vt-sc-info">'
    +(m.installed?vtI18n.literal('<strong>Installed</strong>')+(m.version?' · version '+vtEsc(m.version):'')+sig(m.sigdate,'run <code>maldet -u</code> on the server'):vtI18n.literal('Not installed'))
    +' · Maldet enabled: <strong>'+(sc.maldet_enabled?'on':'off')+'</strong>'
    +(c.installed?'<br>Ignored while ClamAV is installed: ClamAV already scans with the Maldet signatures, so Maldet never runs.':'<br>Used only when ClamAV is not installed.')
    +'</span>'+(m.installed&&!c.installed?rate('maldet','Maldet'):'')+'</div>';
  if(c.installed&&m.installed){
    const r=c.rfxn||{}, miss=Object.keys(r).filter(k=>!r[k]);
    h+='<div class="vt-sc-row"><span class="vt-sc-name">Signatures</span><span class="vt-sc-info">Maldet signatures in ClamAV'+(c.sigdir?' (<code>'+vtEsc(c.sigdir)+'</code>)':'')+': '
      +Object.keys(r).map(k=>'<code>'+vtEsc(k)+'</code> '+(r[k]?'<span style="color:var(--green,#16a34a)">✓</span>':'<span style="color:var(--red)">missing</span>')).join(' · ')
      +(miss.length?'<br><span style="color:var(--red)">Run <code>maldet -u</code> on the server: it copies the Maldet signatures into ClamAV.</span>':'')+'</span></div>';
  }
  h+=vtI18n.literal('<div class="vt-sc-row"><span class="vt-sc-name">Active engine</span><span class="vt-sc-info">')
    +(a.id?'<strong>'+vtEsc(a.name)+'</strong> · button in the site details: <strong>'+vtEsc(a.label)+'</strong>':vtI18n.literal('<strong style="color:var(--red)">None</strong> · ')+vtEsc(a.message||''))+'</span></div>';
  if(i.installed){
    h+=vtI18n.literal('<div class="vt-sc-sub">Other results</div><div class="vt-sc-row">')+sw('imunify',i.enabled,true,isAdmin?'Switch on or off':'Set by the administrator')
      +'<span class="vt-sc-name">'+vtBrandIco('imunify')+'Imunify</span><span class="vt-sc-info">Installed: '+vtEsc(i.detail||'')+' · shows the results of Imunify\'s own scans, starts no scan'+(i.enabled?'':vtI18n.literal(' · <strong>switched off</strong>'))+sig(i.sigdate,'Imunify updates itself: check its service')+'</span>'
      +rate('imunify','Imunify')+'</div>';
  }
  h+=vtI18n.literal('<div class="vt-sc-sub">Additional active file scanners</div>');
  // The built-in scanner: always on, scans alongside the engines above; its options are in the block above this list
  h+='<div class="vt-sc-row"><label class="vt-sw" title="'+vtEsc(vtI18n.text('Always active'))+'"><input type="checkbox" checked disabled><span></span></label>'
    +'<span class="vt-sc-name"><img src="'+vtEsc(<?= json_encode(($this->baseUrl ?: '') . 'images/logo-128.png') ?>)+'" width="16" height="16" alt="">'+vtEsc(vtI18n.text('Stingy anti-virus Scanner'))+'</span>'
    +'<span class="vt-sc-info"><strong>'+vtEsc(vtI18n.text('Built in'))+'</strong> · '+vtEsc(vtI18n.text('Scans alongside ClamAV/Maldet with every site scan; no VirusTotal credits, website code is never run'))
    +' · <a href="#vt-native-settings" onclick="vtTocGo(event,\'vt-native-settings\')">'+vtEsc(vtI18n.text('Options'))+' ↑</a></span></div>';
  if(dw.installed) h+='<div class="vt-sc-row'+(dw.installed?'':' missing')+'">'+sw('drweb',dw.enabled,dw.installed,isAdmin?'Switch Dr.Web on or off':'Set by the administrator')
    +'<span class="vt-sc-name">'+vtBrandIco('drweb')+'Dr.Web</span>'
    +'<span class="vt-sc-info">'
    +(dw.installed
      ?vtI18n.literal('<strong>Installed</strong>')+(dw.detail?' · '+vtEsc(dw.detail):'')+' · Scans <em>alongside</em> ClamAV/Maldet'+(dw.enabled?'':vtI18n.literal(' · <strong>switched off</strong>'))
      :vtI18n.literal('No supported command-line file scanner detected. Dr.Web mail protection may still be installed. Website scans require <code>drweb-ctl</code> or the legacy <code>drweb</code> scanner.'))
    +'</span>'
    +(dw.installed&&isAdmin?rate('drweb','Dr.Web'):'')
    +'</div>';
  h+='<div class="vt-sc-row'+(so.installed?'':' missing')+'">'+sw('sophos',so.enabled,so.installed,isAdmin?'Switch Sophos on or off':'Set by the administrator')
    +'<span class="vt-sc-name">'+vtBrandIco('sophos')+'Sophos</span>'
    +'<span class="vt-sc-info">'
    +(so.installed
      ?vtI18n.literal('<strong>Installed</strong>')+(so.detail?' · '+vtEsc(so.detail):'')+' · Scans <em>alongside</em> ClamAV/Maldet'+(so.enabled?'':vtI18n.literal(' · <strong>switched off</strong>'))
      :'Not installed — install <strong>Sophos Anti-Virus</strong> (<code>savscan</code> or <code>sweep</code>)')
    +'</span>'
    +(so.installed&&isAdmin?rate('sophos','Sophos'):'')
    +'</div>';
  el.innerHTML=h+(isAdmin?'':'<div class="hint" style="margin-top:6px">Only the administrator can change these.</div>');
}
function vtScMsg(ok,text){
  const m=document.getElementById('vt-sc-msg');
  m.style.display='inline';m.className='vt-smsg '+(ok?'ok':'err');m.textContent=text;
  setTimeout(()=>{m.style.display='none';},4000);
}
function vtApplyScanners(sc){
  document.querySelectorAll('[data-check-rate]').forEach(input=>{checkRates[input.dataset.checkRate]=input.value;});
  scanners=sc.buttons||[];
  vtRenderScanners(sc,scIsAdmin);
  renderTable();
}
window.vtToggleScanner=async function(id,on){
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  const res=await fetch(BASE+'?action=save-scanner',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},
    body:new URLSearchParams({scanner:id,enabled:on?'true':'false'})}).then(r=>r.json()).catch(()=>({error:vtI18n.literal('Network error')}));
  if(res.ok){vtApplyScanners(res.scanners);vtScMsg(true,vtI18n.literal('Saved'));}
  else{vtScMsg(false,res.error||vtI18n.literal('Could not save'));const cfg=await vtFetch('?action=get-settings').catch(e=>({error:vtRequestError(e)}));vtRenderScanners(cfg.scanners||[],scIsAdmin);}
};
window.vtDetectScanners=async function(){
  const b=document.getElementById('vt-sc-detect');b.disabled=true;b.textContent='Detecting…';
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  const res=await fetch(BASE+'?action=detect-scanners',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken}}).then(r=>r.json()).catch(()=>({error:vtI18n.literal('Network error')}));
  b.disabled=false;b.textContent=vtI18n.literal('Re-detect engines');
  if(res.scanners&&!res.scanners.failed){vtApplyScanners(res.scanners);const a=res.scanners.active||{};vtScMsg(!!a.id,a.id?'Active engine: '+a.name:a.message);}
  else vtScMsg(false,res.error||vtI18n.literal('Could not detect'));
};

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
  const cttl =VtCronForecast.cacheDaysFromPosition(document.getElementById('vt-s-clean-ttl').value);
  const ittl =VtCronForecast.cacheDaysFromPosition(document.getElementById('vt-s-inf-ttl').value);
  const wpOnly=document.getElementById('vt-s-scope-wp').checked;
  const rogueScan=document.getElementById('vt-s-rogue-scan').checked;
  const checked=n=>[...document.querySelectorAll('input[name='+n+']:checked')].map(c=>c.value).join(',');
  geoLookup=document.getElementById('vt-s-ip-geo').checked;
  const payload={wordpress_only:wpOnly?'true':'false',wp_rogue_scan:rogueScan?'true':'false',
    ip_geo_lookup:geoLookup?'true':'false',
    wp_user_delete:document.getElementById('vt-s-wp-delete').checked?'true':'false',
    notify_enabled:document.getElementById('vt-n-enabled').checked?'true':'false',
    notify_events:checked('vt-n-ev'),notify_email:document.getElementById('vt-n-email').value.trim(),
    ...(document.getElementById('vt-pn-box').style.display!=='none'?{panel_notify:[...document.querySelectorAll('input[name=vt-pn]:checked')].map(c=>c.value).join(',')||'none',
      panel_style:[...document.querySelectorAll('.vt-pn-style')].map(x=>x.dataset.k+':'+x.value).join(',')}:{}),
    ...(document.getElementById('vt-set-access').style.display!=='none'?{show_resellers:document.getElementById('vt-acc-res').checked?'true':'false',show_clients:document.getElementById('vt-acc-cl').checked?'true':'false',
      share_api_key:document.getElementById('vt-share-key').checked?'true':'false'}:{}),
    review_name:document.getElementById('vt-rv-name').value.trim(),review_company:document.getElementById('vt-rv-company').value.trim(),review_email:document.getElementById('vt-rv-email').value.trim(),daily_limit:daily,auto_scan_share:share,clean_ttl_days:cttl,infected_ttl_days:ittl};
  if(scIsAdmin){
    const scanTimeInput=document.getElementById('vt-s-scan-time');
    if(!scanTimeInput.checkValidity()){scanTimeInput.reportValidity();return;}
    payload.background_scan_time=scanTimeInput.value;
    for(const [id,key] of [['vt-s-db-interval','db_scan_interval_minutes'],['vt-s-admin-interval','admin_scan_interval_minutes']]){
      const input=document.getElementById(id);if(input.disabled)continue;
      if(!input.checkValidity()){input.reportValidity();return;}
      payload[key]=Number(input.value);
    }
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
  if(scIsAdmin){
    payload.ipban_period=document.getElementById('vt-s-ban-period').value;
    payload.ipban_method=document.getElementById('vt-s-ban-method').value;
    const threshold=document.getElementById('vt-s-ban-threshold').value;
    if(!/^(?:0|[1-9][0-9]{0,5})$/.test(threshold)||Number(threshold)>100000){vtToast(vtI18n.text('Failed-login threshold must be a whole number from 0 to 100000.'),'error');return;}
    payload.ipban_min_failures=threshold;
    payload.admin_trusted=document.getElementById('vt-aw-trusted').value;
    payload.admin_watch_mail=document.getElementById('vt-aw-mail').checked?'true':'false';
    payload.trusted_ips=document.getElementById('vt-trusted-ips').value;
    payload.trusted_hosts=document.getElementById('vt-trusted-hosts').value;
  }
  if(document.getElementById('vt-ms-card').style.display!=='none'){
    payload.mail_from=document.getElementById('vt-ms-from').value.trim();
    payload.mail_from_name=document.getElementById('vt-ms-name').value.trim();
  }
  if(document.getElementById('vt-q-card').style.display!=='none'){
    const qd=parseInt(document.getElementById('vt-s-q-days').value);
    payload.quarantine_days=isNaN(qd)?30:Math.max(0,Math.min(3650,qd));
    fileact.qdays=payload.quarantine_days;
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

  {const ca=document.querySelector('input[name="vt-cache-action"]:checked');if(scIsAdmin&&ca)payload.cache_malware_action=ca.value;}
  {const cp=document.querySelector('input[name="vt-cleanup-procs"]:checked');if(scIsAdmin&&cp)payload.cleanup_stop_processes=cp.value;}
  const nativeAbuse=document.getElementById('vt-native-abusech');if(scIsAdmin&&nativeAbuse){payload.native_abusech=nativeAbuse.value==='abusech'?'true':'false';payload.native_maldet=document.getElementById('vt-native-maldet')?.checked?'true':'false';payload.native_clamav=document.getElementById('vt-native-clamav')?.checked?'true':'false';payload.native_profile=document.getElementById('vt-native-profile').value;payload.native_concurrency=document.getElementById('vt-native-concurrency').value;payload.native_review_encoded_php=document.getElementById('vt-native-review-php').value==='review'?'true':'false';}
  const dbAllow=document.getElementById('vt-dbs-allow');if(scIsAdmin&&dbAllow){payload.dbscan_allow_email_links=document.getElementById('vt-dbs-email-links').checked?'true':'false';payload.dbscan_allow_hosts=dbAllow.value;payload.abusech_auth_key=document.getElementById('vt-abusech-key').value.trim();payload.threatfox_domains=document.getElementById('vt-threatfox-on').checked?'true':'false';payload.abusech_clear_key=document.getElementById('vt-abusech-clear').checked?'true':'false';}
  if(!vtOwnBudgetUi()){delete payload.daily_limit;delete payload.auto_scan_share;}
  const body=new URLSearchParams(payload);
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  vtSaveBtns('busy');
  const res=await fetch(BASE+'?action=save-settings',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},body}).then(r=>r.json()).catch(()=>({error:vtI18n.literal('Network error')}));
  if(res.ok){if(key){vtBudgetSavedOwnKey=true;vtOwnBudgetUi();}if(payload.ipban_min_failures!==undefined){lscBanThreshold=Number(payload.ipban_min_failures);for(const [key,state] of lscBulk)if(!state.busy)lscBulk.delete(key);}ipBan.loaded=false;vtApplyBudget(res.budget);vtSaveBtns('ok','✓ Saved'); vtToast(vtI18n.literal('Settings saved')+(res.gsb_message?': '+res.gsb_message:''),'ok');}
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

// ── Pwned? (WordPress administrators in known data breaches) ──
let pw=null, pwRun=false, pwBusy=null, pwNote='', pwAsk=null, pwFilter='all';
let pwViewMode=localStorage.getItem('vt_pw_view')||'group', pwSortCol=localStorage.getItem('vt_pw_sort')||'email', pwSortDir=localStorage.getItem('vt_pw_dir')||'asc';
// Same red shield as in a site's WordPress admin accounts
const PW_SHIELD='<span class="vt-pw-shield" title="This address is in a known data breach"><svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg></span>';
/** Status of an address: bad (pwned), ok (not pwned) or new (not checked yet, or the check failed) */
function pwState(email){const r=pw.results?.[email]; return r?.state==='ok'?(r.breaches?.length?'bad':'ok'):'new';}
function pwEmailHTML(email){return pwState(email)==='bad'?'<span class="vt-pw-em bad">'+PW_SHIELD+vtEsc(email)+'</span>':vtEsc(email||'—');}
window.vtPwFilter=function(f){pwFilter=f; vtRenderPwned();};
window.vtPwView=function(v){pwViewMode=v; localStorage.setItem('vt_pw_view',v); vtRenderPwned();};
window.vtPwSort=function(col){
  if(pwSortCol===col) pwSortDir=pwSortDir==='asc'?'desc':'asc'; else {pwSortCol=col; pwSortDir=col==='email'?'asc':'desc';}
  localStorage.setItem('vt_pw_sort',pwSortCol); localStorage.setItem('vt_pw_dir',pwSortDir); vtRenderPwned();
};
function pwRiskCounts(data){const out={};for(const [domain,accounts] of Object.entries(data?.sites||{}))out[domain]=accounts.filter(a=>data?.results?.[a.email]?.breaches?.length).length;return out;}
window.vtLoadPwned=async function(fresh){
  const done=vtPageLoadStart(vtI18n.text('Loading administrator risk data…'));
  try{
    if(fresh) document.getElementById('vt-pw-list').innerHTML='<span class="vt-spin"></span> Reading the WordPress accounts…';
    const r=await vtFetch('?action=pwned'+(fresh?'&fresh=1':'')).catch(()=>null);
    if(!r){if(currentTool==='pwned')document.getElementById('vt-pw-list').innerHTML=vtI18n.literal('<span style="color:var(--red)">Could not load the accounts.</span>');return;}
    const before=pwRiskCounts(pw);pw=r;const after=pwRiskCounts(pw);vtRenderPwned();
    const changed=domains.filter(d=>results[d]?.status==='clean'&&(before[d]||0)!==(after[d]||0));
    for(let i=0;i<changed.length;i++){updateRow(changed[i],results[changed[i]],false);if(i%8===7)await new Promise(resolve=>setTimeout(resolve,0));}
    if(changed.length)vtApplyFilter();
  }finally{done();}
};
function pwEmails(){
  const set=new Set();
  for(const list of Object.values(pw.sites||{})) for(const a of list) if(a.email) set.add(a.email);
  for(const e of Object.keys(pw.custom||{})) set.add(e);
  return [...set];
}
function pwUnchecked(){
  const now=Date.now()/1000;
  return pwEmails().filter(e=>{const r=pw.results[e]; return !r||(r.state!=='ok'&&now-(r.checked_at||0)>3600);});
}
function pwStatusHTML(email){
  const r=pw.results?.[email], e=vtEsca(email);
  if(pwBusy===email) return '<span class="vt-spin"></span> checking…';
  const now=pw.config.source&&!pwRun?' · <a onclick="vtPwCheck(\''+e+'\')">check now</a>':'';
  if(!r) return '<span class="vt-pw-wait">not tested yet</span>'+now;
  if(r.state!=='ok') return '<span class="vt-pw-wait" title="'+vtEsc(r.error||'')+'">check failed ('+vtEsc(r.error||'error')+')</span>'+now;
  if(!r.breaches?.length) return '<span class="vt-pw-ok">✓ not in a known breach</span>';
  const n=r.breaches.length, fx=pw.fixed?.[email];
  const fix=!(pw.config.can_fix??pw.config.admin)||!pwIsAdminAddr(email)?''
    :fx?' · <span class="vt-pw-fixed" title="'+vtEsc((fx.kind==='reset'?'Password reset on ':'Warned about ')+fx.sites.join(', ')+(fx.failed?.length?'; failed on '+fx.failed.join(', '):'')+(fx.by?' · by '+fx.by:''))+'">✓ '+(fx.kind==='reset'?'reset':'warned')+' '+new Date(fx.at*1000).toLocaleDateString(vtI18n.language)+'</span> · <a onclick="vtPwFixOpen(\''+e+'\')">again…</a>'
    :' <a class="vt-pw-fixbtn" onclick="vtPwFixOpen(\''+e+'\')" title="Warn this administrator by e-mail, or reset the password in an emergency">🛠 Fix</a>';
  return '<span class="vt-pw-bad">Pwned: '+n+' breach'+(n===1?'':'es')+'</span>'+fix+'<div class="vt-pw-br">'
    +r.breaches.slice(0,8).map(b=>'<span title="'+vtEsc((b.data||[]).join(', '))+'">'+vtEsc(b.title||b.name)+(b.date?' ('+vtEsc(b.date.slice(0,4))+')':'')+'</span>').join(', ')
    +(n>8?' and '+(n-8)+' more':'')+'</div>';
}
/** Small label with the CMS of an account (WordPress is the default and gets none) */
function pwCmsHTML(cms,base){return (cms&&cms!=='WordPress'?' <span class="vt-pw-cms">'+vtEsc(cms)+'</span>':'')+(base?vtI18n.literal(' <span class="vt-pw-cms" title="Installed in this folder of the site">')+vtEsc(base)+'</span>':'');}
function pwBad(email){return !!pw.results?.[email]?.breaches?.length;}
function vtRenderPwned(){
  if(!pw) return;
  if(currentTool!=='pwned'){const count=pwEmails().filter(pwBad).length;for(const id of ['vttb-pwned','vtnb-pwned']){const el=document.getElementById(id);if(el){el.textContent=count;el.style.display=count?'':'none';}}return;}
  const c=pw.config||{}, sites=pw.sites||{}, hosts=Object.keys(sites).sort();
  const accounts=hosts.reduce((t,h)=>t+sites[h].length,0), emails=pwEmails(), bad=emails.filter(pwBad).length, left=pwUnchecked().length;
  vtSet('vt-pw-sub',accounts+' administrator account'+(accounts===1?'':'s')+' on '+hosts.length+' site'+(hosts.length===1?'':'s')
    +' · '+bad+' pwned address'+(bad===1?'':'es')+(left?' · '+left+' not tested yet':''));
  // Actions
  let act='';
  if(c.source&&(left||pwRun)) act+='<button type="button" class="vt-btn'+(pwRun?' ghost':' primary')+'" onclick="vtPwRun()">'+(pwRun?vtI18n.literal('Stop'):'Check '+left+' address'+(left===1?'':'es'))+'</button> ';
  if(c.admin) act+='<button type="button" class="vt-btn ghost" onclick="vtLoadPwned(1)" title="Read the administrator accounts from the WordPress databases again (they are read every 6 hours)">Read accounts again</button> ';
  document.getElementById('vt-pw-actions').innerHTML=act;
  // Source
  let src='';
  if(c.admin){
    const go='<a href="#vt-pwcfg-card" onclick="vtGoSetting(event,\'vt-pwcfg-card\')">Settings → Breached admin accounts</a>';
    src=c.source
      ?'<div class="vt-pw-src"><span>Breach data from <strong>'+vtEsc(c.source_name||c.source)+'</strong>'+(c.calls?' · '+c.calls+' request'+(c.calls===1?'':'s')+' today':'')+'</span><span class="hint">change in '+go+'</span></div>'
      :'<div class="vt-alert warn" style="display:block">Breach data is switched off, so the addresses are not tested. Choose a service in '+go+'.</div>';
  }else if(!c.source){
    src='<div class="vt-alert warn" style="display:block">The administrator has not chosen a breach data service yet, so the addresses are not tested.</div>';
  }
  document.getElementById('vt-pw-src').innerHTML=src;
  document.getElementById('vt-pw-note').innerHTML=pwNote?'<div class="vt-fs-note">'+pwNote+'</div>':'';
  // Filter buttons (counted per address) and search
  const cnt={all:emails.length,bad:0,ok:0,new:0}; for(const em of emails) cnt[pwState(em)]++;
  for(const k in cnt) vtSet('vt-pw-cnt-'+k,cnt[k]);
  document.querySelectorAll('[data-pwf]').forEach(b=>b.classList.toggle('active',b.dataset.pwf===pwFilter));
  document.querySelectorAll('#vt-pw-view button').forEach(b=>b.classList.toggle('on',b.dataset.v===pwViewMode));
  const q=(document.getElementById('vt-pw-search')?.value||'').trim().toLowerCase();
  const breachText=em=>(pw.results?.[em]?.breaches||[]).map(b=>(b.title||b.name)).join(' ').toLowerCase();
  const who=h=>{const o=pw.owners?.[h]; return o?(o.ct==='admin'?'Administrator':o.c):'';};
  const stOk=em=>pwFilter==='all'||pwState(em)===pwFilter;
  const filterNote=pwFilter==='bad'?'No pwned addresses':pwFilter==='ok'?'No addresses that were checked and found clean':pwFilter==='new'?'Every address has been tested':'Nothing';
  let html='';
  if(pwViewMode==='sort'){
    // One row per address: the sites it administers, sortable
    const by={};
    for(const h of hosts) for(const a of sites[h]) if(a.email) (by[a.email]=by[a.email]||{email:a.email,sites:[],custom:null}).sites.push({h,login:a.login,cms:a.cms,base:a.base});
    for(const [em,x] of Object.entries(pw.custom||{})) (by[em]=by[em]||{email:em,sites:[],custom:null}).custom=x;
    let list=Object.values(by).filter(x=>stOk(x.email)&&(!q||x.email.includes(q)||breachText(x.email).includes(q)
      ||x.sites.some(s=>s.h.includes(q)||s.login.toLowerCase().includes(q)||who(s.h).toLowerCase().includes(q))));
    const nB=em=>pw.results?.[em]?.state==='ok'?(pw.results[em].breaches?.length||0):-1, dir=pwSortDir==='asc'?1:-1;
    list.sort((a,b)=>(pwSortCol==='sites'?(a.sites.length-b.sites.length):pwSortCol==='breaches'?(nB(a.email)-nB(b.email)):0)*dir||(pwSortCol==='email'?dir:1)*a.email.localeCompare(b.email));
    const th=(col,label)=>'<th class="vt-sortable'+(pwSortCol===col?' vt-sort-'+pwSortDir:'')+'" onclick="vtPwSort(\''+col+'\')">'+label+'</th>';
    html=list.length?'<table class="vt-fs-tbl vt-pw-tbl"><thead><tr>'+th('email',vtI18n.literal('E-mail address'))+th('sites','Administrator of')+th('breaches','Data breaches')+'</tr></thead><tbody>'
      +list.map(x=>'<tr><td>'+pwEmailHTML(x.email)+'</td><td>'
        +x.sites.map(s=>'<div><strong>'+vtEsc(s.h+(s.base||''))+'</strong>'+pwCmsHTML(s.cms)+' <span class="vt-pw-br">as '+vtEsc(s.login)+(who(s.h)?' · '+vtEsc(who(s.h)):'')+'</span></div>').join('')
        +(x.custom?'<div class="vt-pw-br">added by hand'+(x.custom.by?' by '+vtEsc(x.custom.by):'')+'</div>':'')
        +'</td><td>'+pwStatusHTML(x.email)+'</td></tr>').join('')+'</tbody></table>'
      :'<div class="hint">'+(q?'No address matches this search.':filterNote+'.')+'</div>';
  }else{
    // One block per WordPress site
    let rows='';
    for(const h of hosts){
      const siteHit=!q||h.includes(q)||who(h).toLowerCase().includes(q);
      const list=sites[h].filter(a=>stOk(a.email)&&(siteHit||a.login.toLowerCase().includes(q)||(a.cms||'').toLowerCase().includes(q)||(a.base||'').toLowerCase().includes(q)||(a.email||'').includes(q)||breachText(a.email).includes(q)));
      if(!list.length) continue;
      rows+=list.map((a,i)=>'<tr>'+(i===0?'<td class="site" rowspan="'+list.length+'">'+vtEsc(h)+(who(h)?'<small>'+vtEsc(who(h))+'</small>':'')+'</td>':'')
        +'<td>'+vtEsc(a.login)+pwCmsHTML(a.cms,a.base)+(a.registered?'<div class="vt-pw-br">since '+new Date(a.registered*1000).toLocaleDateString(vtI18n.language)+'</div>':'')+'</td><td>'+pwEmailHTML(a.email)+'</td><td>'+(a.email?pwStatusHTML(a.email):'')+'</td></tr>').join('');
    }
    html=rows?vtI18n.literal('<table class="vt-fs-tbl vt-pw-tbl"><thead><tr><th>Site</th><th>Administrator</th><th>E-mail address</th><th>Data breaches</th></tr></thead><tbody>')+rows+'</tbody></table>'
      :'<div class="hint">'+(q?'No account matches this search.':hosts.length?filterNote+' among the site administrators.':'No sites with administrator accounts found.')+'</div>';
  }
  document.getElementById('vt-pw-list').innerHTML=html;
  // Addresses added by hand (same filter and search)
  const all=Object.entries(pw.custom||{}).sort((a,b)=>a[0].localeCompare(b[0]));
  const cl=all.filter(([em])=>stOk(em)&&(!q||em.includes(q)||breachText(em).includes(q)));
  document.getElementById('vt-pw-custom').innerHTML=cl.length?vtI18n.literal('<table class="vt-fs-tbl vt-pw-tbl"><thead><tr><th>E-mail address</th><th>Added</th><th>Data breaches</th><th></th></tr></thead><tbody>')
    +cl.map(([em,x])=>{const e=vtEsca(em); return '<tr><td>'+pwEmailHTML(em)+'</td><td>'+(x.added?new Date(x.added*1000).toLocaleDateString(vtI18n.language):'')+(x.by?' · '+vtEsc(x.by):'')+'</td><td>'+pwStatusHTML(em)+'</td><td class="vt-fa-cell">'
      +(pwAsk===em?'<strong>Remove?</strong> <a class="vt-fa-del" onclick="vtPwRemove(\''+e+vtI18n.literal('\')">Yes</a> · <a onclick="vtPwAskRm(null)">No</a>')
                  :'<a class="vt-fa-del" onclick="vtPwAskRm(\''+e+vtI18n.literal('\')">Remove</a>'))+'</td></tr>';}).join('')+'</tbody></table>'
    :'<div class="hint">'+(all.length?'None of the added addresses matches.':'No addresses added.')+'</div>';
  document.getElementById('vt-pw-attr').innerHTML=c.source==='hibp'?'Breach data: <a href="https://haveibeenpwned.com" target="_blank" rel="noopener">Have I Been Pwned ↗</a> (CC BY 4.0)'
    :c.source==='xon'?'Breach data: <a href="https://xposedornot.com" target="_blank" rel="noopener">XposedOrNot ↗</a>':'';
}
window.vtPwAskRm=function(e){pwAsk=e; vtRenderPwned();};

// ── Fix a pwned address (administrator) ──
// Two options. Warn (default): an e-mail that changes nothing and asks the owner to check the account
// and change the password. Emergency: reset the WordPress password(s), log out, and an e-mail that says why.
// Both can be previewed and sent as a test to another address first.
let pwFix=null; // {email, kind: warn|reset, data, step: ''|'ask'|'busy', msg, ok, testTo}
function pwIsAdminAddr(email){return Object.values(pw.sites||{}).some(l=>l.some(a=>a.email===email));}
async function pwFixLoad(){
  const f=pwFix; if(!f) return;
  f.data=null; f.msg=''; f.step=''; vtPwFixRender();
  const r=await vtPostAct('pwned-fix',{email:f.email,kind:f.kind,mode:'preview'});
  if(pwFix!==f) return;
  if(r.error){f.msg=vtEsc(r.error); f.ok=false;} else f.data=r;
  vtPwFixRender();
}
window.vtPwFixOpen=function(email){
  pwFix={email,kind:'warn',data:null,step:'',msg:'',ok:false,testTo:pwFix?.testTo||''};
  pwFixLoad(); document.getElementById('vt-pw-fix').scrollIntoView({block:'start',behavior:'smooth'});
};
window.vtPwFixKind=function(k){if(pwFix&&pwFix.kind!==k){pwFix.kind=k; pwFixLoad();}};
window.vtPwFixClose=function(){pwFix=null; vtPwFixRender();};
window.vtPwFixAsk=function(v){if(pwFix){pwFix.step=v?'ask':''; vtPwFixRender();}};
function pwActTxt(a){
  if(!a) return '';
  const d=ts=>new Date(ts*1000).toLocaleString(vtI18n.language, {day:'numeric',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'});
  const p=[];
  p.push(a.last_login?'last login '+d(a.last_login)+(a.last_ip?' from '+a.last_ip+vtGeoSpan(a.last_ip)+vtTrustBadge(a.last_ip):''):'last login not recorded');
  if(a.sessions!==undefined) p.push(a.sessions+' active session'+(a.sessions===1?'':'s'));
  if(a.last_edit) p.push('last edit '+d(a.last_edit));
  return p.join(' · ');
}
function vtPwFixRender(){
  const el=document.getElementById('vt-pw-fix'); if(!el) return;
  if(!pwFix){el.innerHTML=''; return;}
  const f=pwFix, d=f.data, fx=pw?.fixed?.[f.email], reset=f.kind==='reset';
  let h='<div class="vt-pw-fixbox"><div class="vt-pw-fixhead"><strong>Fix pwned address '+PW_SHIELD+vtEsc(f.email)+vtI18n.literal('</strong><span class="sp"></span><a onclick="vtPwFixClose()">Close</a></div>')
    +'<div class="vt-pw-kinds">'
    +'<label class="'+(reset?'':'on')+'"><input type="radio" name="vt-pw-kind" '+(reset?'':'checked ')+'onchange="vtPwFixKind(\'warn\')"> <strong>Warn</strong> <span class="hint">(recommended) — e-mail only, nothing is changed: check the account and change the password</span></label>'
    +'<label class="'+(reset?'on danger':'')+'"><input type="radio" name="vt-pw-kind" '+(reset?'checked ':'')+'onchange="vtPwFixKind(\'reset\')"> <strong>Emergency: reset and warn</strong> <span class="hint">— reset the WordPress password now, log out everywhere, and an e-mail that explains why</span></label>'
    +'</div>'
    +(fx?'<div class="vt-fs-note">Already '+(fx.kind==='reset'?'reset':'warned')+' on '+new Date(fx.at*1000).toLocaleString(vtI18n.language)+(fx.by?' by '+vtEsc(fx.by):'')+'.</div>':'');
  if(!d&&!f.msg){el.innerHTML=h+'<span class="vt-spin"></span> Preparing the e-mail…</div>'; return;}
  if(d){
    const ready=d.sites.filter(s=>s.resettable);
    h+='<div class="vt-pw-steps"><strong>'+(reset?'Sites where the password is reset':'Sites in the e-mail')+'</strong>, with what is known about the account:<ul>'
      +d.sites.map(s=>{
        const skip=reset&&!s.resettable;
        return '<li'+(skip?' class="skip"':'')+'>'+vtEsc(s.site||s.host)+pwCmsHTML(s.cms)+' <span class="hint">as '+vtEsc(s.login)+' · '+vtEsc(pwActTxt(s.act))
          +(skip?' · '+(s.cms!=='WordPress'?vtEsc(s.cms)+' cannot be reset from here; send the warning':vtI18n.literal('WordPress install not found on disk'))+', not in this e-mail':'')+'</span></li>';}).join('')+'</ul>'
      +'E-mail from <em>'+vtEsc(d.from[0])+' &lt;'+vtEsc(d.from[1])+'&gt;</em>, sent by the server <strong>'+vtEsc(d.server||'')+'</strong>.</div>';
    if(d.none){h+='<div class="vt-fa-q err">'+vtEsc(d.none)+'</div>';}
    else{
      h+='<div class="vt-pw-subj">Subject: <strong>'+vtEsc(d.subject)+'</strong> <span class="hint">· preview: the buttons are greyed out and do nothing here; in the real e-mail they are blue</span></div>'
        +'<iframe class="vt-pw-prev" sandbox="" title="Preview of the e-mail"></iframe>'
        +'<div class="vt-pw-add"><label class="hint" for="vt-pw-testto">Send a test of this e-mail to</label><input type="email" id="vt-pw-testto" placeholder="you@example.com" value="'+vtEsc(f.testTo||'')+'">'
        +'<button type="button" class="vt-btn" onclick="vtPwFixTest()"'+(f.step==='busy'?' disabled':'')+vtI18n.literal('>Send test</button><span class="hint">changes nothing; marked as a test</span></div>');
      if(f.step==='ask') h+=reset
        ?'<div class="vt-fa-q err"><strong>Emergency: reset the password of '+vtEsc(f.email)+' on '+ready.length+' WordPress site'+(ready.length===1?'':'s')+' and send the e-mail?</strong> '
          +'They are logged out right away and can only log in again after choosing a new password via the link in the e-mail.</div>'
          +vtI18n.literal('<button type="button" class="vt-btn danger" onclick="vtPwFixGo()">Yes, reset and send</button> <button type="button" class="vt-btn ghost" onclick="vtPwFixAsk(0)">Cancel</button>')
        :'<div class="vt-fa-q"><strong>Send the warning to '+vtEsc(f.email)+'?</strong> Nothing is changed on the sites.</div>'
          +vtI18n.literal('<button type="button" class="vt-btn primary" onclick="vtPwFixGo()">Yes, send the warning</button> <button type="button" class="vt-btn ghost" onclick="vtPwFixAsk(0)">Cancel</button>');
      else if(f.step==='busy') h+='<div><span class="vt-spin"></span> '+(reset?'Resetting passwords and sending the e-mail…':'Sending the warning…')+'</div>';
      else h+=reset
        ?'<button type="button" class="vt-btn danger" onclick="vtPwFixAsk(1)"'+(ready.length?'':' disabled')+'>Reset password'+(ready.length===1?'':'s')+' and send e-mail…</button>'
        :'<button type="button" class="vt-btn primary" onclick="vtPwFixAsk(1)">Send warning e-mail…</button>';
    }
  }
  if(f.msg) h+='<div class="vt-fa-q '+(f.ok?'ok':'err')+'">'+f.msg+'</div>';
  el.innerHTML=h+'</div>';
  // Preview only: the buttons and links are greyed out and cannot be clicked (they would open the customer's site)
  const PREVIEW_CSS='<style>a{pointer-events:none!important;cursor:not-allowed!important}'
    +'a[style*="background"]{background:#cbd5e1!important;color:#475569!important;border:1px dashed #94a3b8}</style>';
  const fr=el.querySelector('.vt-pw-prev'); if(fr&&d) fr.srcdoc=PREVIEW_CSS+d.html;
}
window.vtPwFixTest=async function(){
  const to=document.getElementById('vt-pw-testto').value.trim(); if(!to) return;
  pwFix.testTo=to; pwFix.msg='Sending the test…'; pwFix.ok=true; vtPwFixRender();
  const r=await vtPostAct('pwned-fix',{email:pwFix.email,kind:pwFix.kind,mode:'test',to});
  pwFix.msg=r.ok?vtI18n.literal('Test sent to ')+vtEsc(r.sent_to)+'. Nothing was changed.':vtEsc(r.error||vtI18n.literal('Failed')); pwFix.ok=!!r.ok; vtPwFixRender();
};
window.vtPwFixGo=async function(){
  const f=pwFix, email=f.email, kind=f.kind; f.step='busy'; f.msg=''; vtPwFixRender();
  const r=await vtPostAct('pwned-fix',{email,kind,mode:'send'});
  f.step='';
  const fails=(r.failed||[]).map(x=>vtEsc(x.host)+': '+vtEsc(x.error)).join('<br>');
  if(r.ok){
    pw.fixed=pw.fixed||{}; pw.fixed[email]=r.fixed;
    f.ok=r.mailed&&!(r.failed||[]).length;
    f.msg=(kind==='reset'?'Password reset on '+r.sites.map(vtEsc).join(', ')+'. ':'')
      +(r.mailed?(kind==='reset'?'E-mail':vtI18n.literal('Warning'))+' sent to '+vtEsc(email)+'.':vtI18n.literal('<strong>The e-mail could not be sent</strong>; tell them yourself.'))
      +(fails?'<br>Not reset:<br>'+fails:'');
  }else{f.ok=false; f.msg=vtEsc(r.error||vtI18n.literal('Failed'))+(fails?'<br>'+fails:'');}
  vtRenderPwned(); vtPwFixRender();
};
window.vtRenderPwned=vtRenderPwned; // the search box redraws the list on every key
// Settings → Breached admin accounts (administrator): which service tests the addresses of the Pwned Admins tab
function vtRenderPwCfg(c){
  const card=document.getElementById('vt-pwcfg-card'); card.style.display=c?'':'none'; if(!c) return;
  document.querySelectorAll('input[name=vt-pw-src]').forEach(r=>r.checked=r.value===(c.setting||''));
  document.getElementById('vt-pw-key').value='';
  vtSet('vt-pw-keyinfo',c.key?vtI18n.literal('Stored key ')+c.key+'. Paste a new one to replace it; it is tested before it is saved.':'No key stored. It is tested before it is saved.');
  vtSet('vt-pw-srcmsg',c.source?vtI18n.literal('In use: ')+(c.source_name||c.source)+(c.calls?' · '+c.calls+' request'+(c.calls===1?'':'s')+' today':''):'Switched off');
}
window.vtPwSaveSrc=async function(){
  const src=document.querySelector('input[name=vt-pw-src]:checked')?.value||'', key=document.getElementById('vt-pw-key').value.trim();
  const m=document.getElementById('vt-pw-srcmsg'); m.textContent=key?vtI18n.literal('Testing the key…'):'Saving…';
  const r=await vtPostAct('pwned-settings',{source:src,key});
  if(!r.ok){m.innerHTML='<span style="color:var(--red)">'+vtEsc(r.error||vtI18n.literal('Failed'))+'</span>'; return;}
  vtRenderPwCfg(r.config);
  if(r.message) m.textContent+=' · '+r.message;
  if(pw){pw.config=r.config; vtRenderPwned();}
  document.getElementById('vtcard-pwned').style.display=r.config.source?'':'none'; // off: hide Pwned Admins tool card
  document.getElementById('vtnav-pwned').style.display=r.config.source?'':'none';
  vtToast(src?'Breach data from '+(r.config.source_name||src):'Breached admin accounts switched off: the Pwned Admins tab is hidden','info');
};
/**
 * Check one address, shown in the Scan Monitor. Short waits for the service's request limit are
 * waited out; returns {ok, remaining} or {stop: message} (error, daily limit, or stopped).
 */
async function pwCheckOne(email,loop){
  const job=pwJobStart(email);
  pwBusy=email; vtRenderPwned();
  try{
    while(true){
      const r=await vtPostAct('pwned-check',{email});
      if(r.error){pwJobEnd(job,'failed',null,r.error); return {stop:vtEsc(r.error)};}
      if(r.result?.state==='wait'){
        const s=r.result.retry_after;
        if(s>180){
          const day=r.result.reason==='day', mins=Math.ceil(s/60);
          pwJobEnd(job,'failed',null,day?vtI18n.literal('Daily maximum reached'):vtI18n.literal('The service asks to wait ')+mins+' min');
          return {stop:(day?vtI18n.literal('Today\'s maximum for this service is reached.'):vtI18n.literal('The service asks to wait ')+mins+' minutes (its request limit).')
            +' The rest is tested in the background, a few addresses an hour; you don\'t need to keep this page open.'};
        }
        pwJobWait(job,s); await pwJobDelay(job,s*1000);
        if(job.skipped){pwJobEnd(job,'failed',null,'Skipped'); return {skipped:true};}
        if(loop&&!pwRun){pwJobEnd(job,'failed',null,'Stopped'); return {stop:'Stopped.'};}
        job.state='running'; renderQueue(); continue;
      }
      pw.results[r.email]=r.result;
      if(r.result?.state==='ok') pwJobEnd(job,'done',r.result);
      else pwJobEnd(job,'failed',null,vtI18n.literal('Check failed: ')+(r.result?.error||'unknown error'));
      return {ok:true,remaining:r.remaining};
    }
  }finally{pwBusy=null; vtRenderPwned();}
}
window.vtPwCheck=async function(email){
  const r=await pwCheckOne(email,false);
  pwNote=r.stop&&r.stop!=='Stopped.'?r.stop:''; vtRenderPwned();
};
window.vtPwRun=async function(){
  if(pwRun){pwRun=false; pwNote='Stopped.'; vtRenderPwned(); return;}
  pwRun=true; pwNote=''; vtRenderPwned();
  const tried=new Set();
  while(pwRun){
    const next=pwUnchecked().find(e=>!tried.has(e)); if(!next) break;
    tried.add(next); // a failed check is not repeated in the same run
    const r=await pwCheckOne(next,true);
    if(r.stop){pwNote=r.stop; break;}
    if(r.skipped) continue; // skipped in the Scan Monitor: go on with the next address
    if(!r.remaining) break;
  }
  pwRun=false; vtRenderPwned();
};
window.vtPwAdd=async function(){
  const inp=document.getElementById('vt-pw-new'), m=document.getElementById('vt-pw-addmsg'), v=inp.value.trim();
  if(!v) return;
  const r=await vtPostAct('pwned-email',{op:'add',email:v});
  if(!r.ok){m.innerHTML='<span style="color:var(--red)">'+vtEsc(r.error||vtI18n.literal('Failed'))+'</span>'; return;}
  inp.value=''; m.textContent=''; pw.custom=r.custom||pw.custom; vtRenderPwned();
  if(pw.config.source&&!pwRun) vtPwCheck(r.email);
};
window.vtPwRemove=async function(email){
  const r=await vtPostAct('pwned-email',{op:'remove',email});
  pwAsk=null;
  if(!r.ok) vtToast(r.error||vtI18n.literal('Could not remove the address'),'error');
  else pw.custom=r.custom||{};
  vtRenderPwned();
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

// Read-only database content review. Scans share one serial browser queue; cleanup requires a separate confirmation.
const dbsSelectedComments=new Map(),dbsTrashChains=new Map(),dbsFindingQueries=new Map();
let dbsSites=[],dbsSummary={},dbsResults={},dbsWpSites=new Set(),dbsEnabled=true,dbsPending=new Map(),dbsLoading=new Set(),dbsExpanded=new Set(),dbsCollOpen={};
let dbsGroup='client',dbsClosed=new Set(),dbsSort='domain',dbsDirection=1;try{dbsGroup=localStorage.getItem('vt_dbs_group')==='none'?'none':'client';}catch{}
let dbsCollapse=false,dbsManual=new Set();try{dbsCollapse=localStorage.getItem('vt_dbs_collapsed')==='1';}catch{}
const dbsSiteProgress=new Map();
const dbsDetailMotion=new Map();
let dbsFocus=null,dbsPin=null;
let dbsThreatStatus=null;
let dbsProgress=null;
let dbsFilter='all',dbsListError='',dbsBatchBusy=false,dbsStop=false,dbsStatus='',dbsChain=Promise.resolve();
const DBS_SIGS={fromcharcode:'Encoded character payload','eval-decode':'Decoded code execution','doc-write-unescape':'Encoded document write','js-redirect':'Script redirect','meta-refresh':'External refresh redirect','hex-blob':'Long hexadecimal payload','php-in-db':'Encoded PHP execution','ext-script':'Unknown external script','ext-iframe':'Unknown external iframe','hidden-links':'Hidden links','spam-words':'Spam wording with links','event-handler':'HTML event handler','bad-tld-script':'Script on unusual domain suffix','inline-script':'Inline script for review','site-host-mismatch':'Site address host mismatch','odd-cron-hook':'Unusual scheduled hook','phishing-form':'External password form','urlhaus-host':'Listed malicious script or iframe host','urlhaus-link':'Link to a listed malicious host'};
const dbsBackgroundJobs=new Map();
function vtReviewCount(count){
  count=Math.max(0,Number(count)||0);if(!count)return '';
  return '<span class="vt-review-count"><span class="vt-review-circle">'+count+'</span><span>'+vtEsc(vtI18n.text(count===1?'item to review':'items to review'))+'</span></span>';
}
function dbsDashboardBadge(domain){
  if(!dbsEnabled||relSet.has(domain)||extSet.has(domain)||(!dbsWpSites.has(domain)&&!dbsSummary[domain]))return '';
  const r=dbsSummary[domain],busy=dbsPending.has(domain)||!!dbsBackgroundJobs.get(domain),status=busy?'<span class="vt-badge unchecked"><span class="vt-spin"></span> '+vtEsc(vtI18n.text('Scanning…'))+'</span>':dbsVerdict(r);
  const tip=vtI18n.text('Database scan')+' · '+(r?.ts?new Date(r.ts*1000).toLocaleString(vtI18n.language):vtI18n.text('Not scanned'));
  return '<button type="button" class="vt-dbs-dashboard" data-dbs-dashboard="'+vtEsc(domain)+'" title="'+vtEsc(tip)+'" onclick="event.stopPropagation();vtDbsOpenTarget(this.dataset.dbsDashboard)"><b>'+vtEsc(vtI18n.text('Database'))+'</b> '+status+vtReviewCount((r?.pending_counts?.high??r?.counts?.high??0)+(r?.pending_counts?.medium??r?.counts?.medium??0))+'</button>';
}
function dbsRefreshDashboardBadges(){
  document.querySelectorAll('[data-dbs-dashboard]').forEach(node=>{const html=dbsDashboardBadge(node.dataset.dbsDashboard);if(node.outerHTML!==html)node.outerHTML=html;});
}
function dbsSummaryStamp(r){return JSON.stringify([r?.ts,r?.ok,r?.verdict,r?.limited,r?.error,r?.approved_count,r?.attention_counts,r?.pending_counts,r?.counts,r?.public_checked_at,r?.online_comment_alerts,r?.online_malware_comments]);}
function dbsSyncServerStatus(summaries,background){
  if(document.visibilityState==='hidden')return;
  const activeTool=document.getElementById('vtool-dbscan')?.classList.contains('active');let changed=false;
  for(const [domain,r]of Object.entries(summaries||{})){
    if(dbsSummaryStamp(dbsSummary[domain])===dbsSummaryStamp(r))continue;
    dbsSummary[domain]=r;changed=true;
    if(Object.prototype.hasOwnProperty.call(dbsResults,domain)){delete dbsResults[domain];if(activeTool&&dbsExpanded.has(domain))dbsFetchResult(domain);}
  }
  dbsBackgroundJobs.clear();
  for(const item of background||[]){
    let p=dbJobs.find(j=>j.background&&j.job===item.job);if(!p){p={...item,id:'database-daily-'+item.job,database:true};dbJobs.push(p);}else Object.assign(p,item);
    dbsApplyProgress(p,item);
    if(!item.endedAt)dbsBackgroundJobs.set(item.domain,p);
    else if(['complete','partial'].includes(item.phase)&&typeof vtFindAlert==='function')vtFindAlert('db',item.domain,(Number(item.counts?.high)||0)+(Number(item.counts?.medium)||0)||Number(item.findings)||0,item.job);
  }
  if(changed){dbsUpdateBadges();if(activeTool)dbsRender();}else dbsRefreshDashboardBadges();
}
function dbsBadgeCount(){return Object.values(dbsSummary).filter(r=>r?.ok&&((r.attention_counts?.high??r.pending_counts?.high??r.counts?.high??0)+(r.attention_counts?.medium??r.pending_counts?.medium??r.counts?.medium??0)>0)).length;}
function dbsUpdateBadges(){const n=dbsBadgeCount();for(const id of ['vttb-dbscan','vtnb-dbscan']){const el=document.getElementById(id);if(el){el.textContent=n;el.style.display=n?'':'none';}}vtToolsBadge();dbsRefreshDashboardBadges();}
function dbsOnlineComments(r){return Number(r?.online_comment_alerts??(r?.findings||[]).filter(f=>!f.approved&&['high','medium'].includes(f.sev)&&f.public?.state==='online'&&String(f.source?.comment_approved??'1')==='1'&&/_comments$/.test(f.table||'')).length);}
function dbsMalwareComments(r){return Number(r?.online_malware_comments??(r?.findings||[]).filter(f=>!f.approved&&f.public?.state==='online'&&String(f.source?.comment_approved??'1')==='1'&&/_comments$/.test(f.table||'')&&(f.sev==='high'||(f.sigs||[]).some(id=>['urlhaus-host','urlhaus-link'].includes(id)))).length);}
function dbsCriticalPill(r){return '<span class="vt-dbs-critical-pill">⚠ '+vtEsc(vtI18n.text(dbsMalwareComments(r)?'ONLINE MALWARE':'HARMFUL COMMENTS ONLINE'))+' · '+dbsOnlineComments(r)+'</span>';}
function dbsCriticalBanner(r){const n=dbsOnlineComments(r);return n?'<div class="vt-dbs-critical" role="note"><strong>⚠ '+vtEsc(vtI18n.text(dbsMalwareComments(r)?'Malware signals in public comments':'Harmful comments confirmed online'))+' · '+n+'</strong><span>'+vtEsc(vtI18n.text('Review these public comments immediately. Use Edit in WordPress below.'))+'</span></div>':'';}
function dbsEffectiveVerdict(r){if(dbsOnlineComments(r)>0)return 'infected';const c=r?.pending_counts||r?.counts||{},a=r?.attention_counts||c;if(r?.ok&&r.approved_count&&!((c.high||0)+(c.medium||0)))return 'approved';if(r?.ok&&!((a.high||0)+(a.medium||0))&&c.medium>0)return 'stored-only';return r?.verdict||'not-scanned';}
function dbsVerdict(r){const c=r?.pending_counts||r?.counts||{},n=(c.high||0)+(c.medium||0),approved=!!r?.approved_count&&!n;const raw=dbsEffectiveVerdict(r),value=['infected','suspicious','review','clean','error','not-scanned','approved','stored-only'].includes(raw)?raw:'error';let label={infected:'Infected',suspicious:'Suspicious',review:'Review',clean:'Clean',error:'Error','not-scanned':'Not scanned',approved:'Approved','stored-only':'Stored only'}[value]||'Error';if(value==='review'&&r?.limited&&!n&&!c.low)label='No hits (limited)';const dot=['infected','suspicious','clean','approved'].includes(value)?'<span class="vt-dot '+(value==='infected'?'dot-r':value==='suspicious'?'dot-y':'dot-g')+'"></span>':'';return '<span class="vt-badge '+(value==='approved'?'clean':value==='review'||value==='not-scanned'||value==='stored-only'?'unchecked':value)+'">'+dot+vtEsc(vtI18n.text(label))+'</span>';}

function vtDomainHTML(domain){return vtEsc(domain).replace(/\./g,'.<wbr>');}
function dbsTargetLabel(domain){const target=dbsSites.find(s=>s.domain===domain);return target?.orphan?(target.origin?target.origin+' · ':'')+target.db+' · '+target.prefix+'*':domain;}
window.vtDbsReveal=async function(domain){
  const site=dbsSites.find(s=>s.domain===domain);if(site?.orphan){const include=document.getElementById('vt-dbs-orphans');if(include)include.checked=true;}if(!site){vtToast(vtI18n.text('This site is not available in your account.'),'warn');return;}
  const search=document.getElementById('vt-dbs-search');if(search)search.value='';dbsFilter='all';const owner=dbsOwner(site),keys=['r:'+(owner.rl||'-'),'c:'+dbsCustomerKey(site)];for(const key of keys){dbsClosed.delete(key);dbsManual.add(key);}dbsExpanded.add(domain);dbsRender();await dbsFetchResult(domain);document.getElementById(dbsPanelId(domain))?.scrollIntoView?.({block:'nearest'});
};
window.vtDbsOpenTarget=async function(domain,scan=false){vtNavigate('tools/dbscan/'+encodeURIComponent(domain));await vtDbsLoad();await vtDbsReveal(domain);if(scan)return vtDbsScan(domain);};
function dbsMatchingSites(){
  const q=(document.getElementById('vt-dbs-search')?.value||'').trim().toLowerCase();
  const includeOrphans=!!document.getElementById('vt-dbs-orphans')?.checked;
  return dbsSites.filter(s=>includeOrphans||!s.orphan).filter(s=>frameworkMatches(frameworkDatabaseForSite(s),'vt-dbs-framework-filter')).filter(s=>!q||[s.domain,s.db,s.prefix,s.origin,s.site_name,s.home_url,s.owner,s.owner_info?.r,s.owner_info?.cl,s.owner_info?.c].filter(Boolean).join(' ').toLowerCase().includes(q));
}
function dbsFilterCounts(){const counts={all:0};for(const s of dbsMatchingSites()){counts.all++;const key=dbsEffectiveVerdict(dbsSummary[s.domain]);counts[key]=(counts[key]||0)+1;}return counts;}
function dbsVisible(){return dbsMatchingSites().filter(s=>dbsFilter==='all'||dbsEffectiveVerdict(dbsSummary[s.domain])===dbsFilter).sort((a,b)=>{const A=dbsSort==='last'?Number(dbsSummary[a.domain]?.ts||0):dbsSort==='owner'?a.owner:dbsSort==='verdict'?dbsEffectiveVerdict(dbsSummary[a.domain]):dbsSort==='online'?Object.values(dbsSummary[a.domain]?.categories||{}).reduce((n,c)=>n+(c.online_unapproved||0),0):a.domain;const B=dbsSort==='last'?Number(dbsSummary[b.domain]?.ts||0):dbsSort==='owner'?b.owner:dbsSort==='verdict'?dbsEffectiveVerdict(dbsSummary[b.domain]):dbsSort==='online'?Object.values(dbsSummary[b.domain]?.categories||{}).reduce((n,c)=>n+(c.online_unapproved||0),0):b.domain;return (typeof A==='number'?A-B:String(A||'').localeCompare(String(B||'')))*dbsDirection;});}
window.vtDbsFilter=function(value){dbsFilter=value;dbsRender();};
// Inline handlers (search box, orphan checkbox) need a global; dbsRender itself is local to this script
window.vtDbsRender=()=>dbsRender();
// Nothing found: say which filter hides the sites the search matches, with one click to clear them
function dbsEmptyHTML(){
  if(dbsListError)return vtEsc(vtI18n.text('Request failed'));
  const fw=document.getElementById('vt-dbs-framework-filter'),active=[];
  if(dbsFilter!=='all')active.push(vtI18n.text({infected:'Infected',suspicious:'Suspicious',review:'Review',clean:'Clean','stored-only':'Stored only',approved:'Approved','not-scanned':'Not scanned'}[dbsFilter]||dbsFilter));
  if(fw?.value)active.push(fw.options[fw.selectedIndex]?.text||fw.value);
  if(!active.length)return vtEsc(vtI18n.text('No matching WordPress sites'));
  return vtEsc(vtI18n.format('No matching WordPress sites with the filter {filters}.',{filters:active.join(' + ')}))+' <button type="button" class="vt-btn sm" onclick="vtDbsClearFilters()">'+vtEsc(vtI18n.text('Clear filters'))+'</button>';
}
window.vtDbsClearFilters=function(){dbsFilter='all';const fw=document.getElementById('vt-dbs-framework-filter');if(fw)fw.value='';dbsRender();};
// A rebuild of the table must not move what the user is looking at: keep the top visible row in place
function dbsScrollParent(el){for(let n=el?.parentElement;n&&n!==document.body;n=n.parentElement){const o=getComputedStyle(n).overflowY;if((o==='auto'||o==='scroll')&&n.scrollHeight>n.clientHeight)return n;}return null;}
function dbsScrollAnchor(box){
  if(!box||!box.isConnected||box.getClientRects().length===0)return null;
  if(dbsPin){const pin=dbsPin;dbsPin=null;const row=[...box.querySelectorAll('tr[data-dbs-domain]')].find(r=>r.dataset.dbsDomain===pin);if(row)return {box,key:'s:'+pin,top:row.getBoundingClientRect().top,height:box.offsetHeight};}
  for(const row of box.querySelectorAll('tr[data-dbs-domain],tr[data-dbs-detail]')){const r=row.getBoundingClientRect();if(r.bottom>0)return {box,key:row.dataset.dbsDomain?'s:'+row.dataset.dbsDomain:'d:'+row.dataset.dbsDetail,top:r.top,height:box.offsetHeight};}
  return null;
}
// Experiment: an opened site moves to the top of the table; the rows above it are hidden until it closes
function dbsApplyFocus(box){
  if(!dbsFocus)return;
  const row=dbsExpanded.has(dbsFocus)&&[...box.querySelectorAll('tr[data-dbs-domain]')].find(r=>r.dataset.dbsDomain===dbsFocus);
  if(!row){dbsFocus=null;return;}
  const detail=row.nextElementSibling?.dataset?.dbsDetail===dbsFocus?row.nextElementSibling:null;
  for(const r of box.children)if(r!==row&&r!==detail)r.classList.add('vt-dbs-above');
}
function dbsScrollRestore(a){
  if(!a)return;const box=a.box;
  // Hold the old height briefly so the page cannot shrink while panels refill
  box.style.minHeight=a.height+'px';clearTimeout(box._vtMinH);box._vtMinH=setTimeout(()=>{box.style.minHeight='';},1500);
  const row=[...box.querySelectorAll('tr[data-dbs-domain],tr[data-dbs-detail]')].find(r=>(r.dataset.dbsDomain?'s:'+r.dataset.dbsDomain:'d:'+r.dataset.dbsDetail)===a.key);if(!row)return;
  const delta=row.getBoundingClientRect().top-a.top;if(Math.abs(delta)<1)return;
  const sc=dbsScrollParent(box);if(sc)sc.scrollTop+=delta;else window.scrollBy(0,delta);
}
let dbsListPromise=null,dbsListLoadedAt=0;
window.vtDbsLoad=function(){
  if(dbsListPromise)return dbsListPromise;
  if(dbsListLoadedAt&&Date.now()-dbsListLoadedAt<30000){dbsRender();return Promise.resolve();}
  const complete=typeof vtPageLoadStart==='function'?vtPageLoadStart(vtI18n.text('Loading database inventory…')):()=>{};
  dbsListError='';
  const rows=document.getElementById('vt-dbs-rows');if(rows&&!dbsSites.length)rows.innerHTML='<tr><td colspan="5"><span class="vt-spin"></span> '+vtEsc(vtI18n.text('Loading…'))+'</td></tr>';
  dbsListPromise=(async()=>{
    try{const data=await vtFetch('?action=db-content-scans');if(data.error||!Array.isArray(data.sites))throw new Error(data.error||vtI18n.text('Request failed'));if(data.database_applications)databaseApplications=data.database_applications;dbsThreatStatus=data.threathosts||null;dbsThreatStatusRender();dbsSites=data.sites;dbsWpSites=new Set(data.sites.map(s=>s.domain));dbsSummary={};for(const s of dbsSites)if(s.result)dbsSummary[s.domain]=s.result;dbsListLoadedAt=Date.now();}
    catch(e){dbsListError=e.message||vtI18n.text('Request failed');}
    finally{dbsListPromise=null;dbsUpdateBadges();dbsRender();complete();}
  })();
  return dbsListPromise;
};
const dbsArrowTurns=new Map();
function dbsArrowTurn(key,wasOpen){dbsArrowTurns.set(key,{from:wasOpen?90:0,to:wasOpen?0:90,at:Date.now()});}
function dbsAnimateArrows(){
  const reduced=window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
  document.querySelectorAll('.vt-dbs-disclosure[data-arrow-key]').forEach(node=>{
    const key=node.dataset.arrowKey,turn=dbsArrowTurns.get(key);if(!turn)return;
    const elapsed=Date.now()-turn.at;if(reduced||elapsed>=200||!node.animate){dbsArrowTurns.delete(key);return;}
    const from=turn.from+(turn.to-turn.from)*Math.max(0,elapsed)/200;
    const animation=node.animate([{transform:'rotate('+from+'deg)'},{transform:'rotate('+turn.to+'deg)'}],{duration:200-Math.max(0,elapsed),easing:'ease-out'});
    animation.onfinish=()=>{if(dbsArrowTurns.get(key)===turn)dbsArrowTurns.delete(key);};
  });
}
function dbsRender(){
  const box=document.getElementById('vt-dbs-rows');if(!box)return;
  frameworkFilterOptions('vt-dbs-framework-filter',dbsSites.map(frameworkDatabaseForSite));
  const filterCounts=dbsFilterCounts(),filterLabels={all:'All',infected:'Infected',suspicious:'Suspicious',review:'Review',clean:'Clean','stored-only':'Stored only',approved:'Approved','not-scanned':'Not scanned'};
  document.querySelectorAll('[data-dbs-filter]').forEach(b=>{const key=b.dataset.dbsFilter;b.classList.toggle('active',key===dbsFilter);b.textContent=vtI18n.text(filterLabels[key]||key)+' ('+Number(filterCounts[key]||0).toLocaleString(vtI18n.language)+')';});

  const all=document.getElementById('vt-dbs-all'),stop=document.getElementById('vt-dbs-stop');if(all)all.disabled=dbsBatchBusy||!!dbsListError;if(stop)stop.style.display=dbsBatchBusy?'':'none';
  document.querySelectorAll('[data-dbs-scan]').forEach(b=>b.disabled=dbsBatchBusy||!filterCounts[b.dataset.dbsScan]);
  dbsRenderProgress();
  const collapse=document.getElementById('vt-dbs-collapse');if(collapse)collapse.checked=dbsCollapse;const collapseWrap=document.getElementById('vt-dbs-collapse-wrap');if(collapseWrap)collapseWrap.hidden=dbsGroup==='none';
  document.querySelectorAll('#vt-dbs-view [data-mode]').forEach(b=>b.classList.toggle('on',b.dataset.mode===(dbsGroup==='none'?'sort':'group')));
  const error=document.getElementById('vt-dbs-error');if(error){error.textContent=dbsListError;error.style.display=dbsListError?'':'none';}
  const anchor=dbsScrollAnchor(box);
  box.innerHTML=dbsGroupRows(dbsVisible(),s=>{
    const d=s.domain,r=dbsSummary[d],busy=dbsPending.get(d),open=dbsExpanded.has(d),counts=r?.counts||{};
    const disconnected=s.orphan?'<strong class="vt-domain-name">'+vtDomainHTML(s.origin||s.subscription||s.db)+'</strong><div><code>'+vtEsc(s.db)+' · '+vtEsc(s.prefix)+'*</code></div><strong class="vt-dbs-disconnected">'+vtEsc(vtI18n.text('Not connected to a website'))+'</strong><div class="hint">'+vtEsc(vtI18n.text('Subscription'))+': '+vtEsc(s.subscription||s.owner||'')+'</div>':null;
    const cells=[
      '<div class="vt-dbs-site-identity"><span class="vt-dbs-disclosure" data-arrow-key="'+vtEsc('s:'+d)+'" aria-hidden="true" style="transform:rotate('+(open?90:0)+'deg)"></span>'+frameworkIndicator(frameworkDatabaseForSite(s),false)+'<div>'+(disconnected||'<strong class="vt-domain-name">'+vtDomainHTML(d)+'</strong>')+'</div></div>',
      dbsVerdict(r)+(dbsOnlineComments(r)?dbsCriticalPill(r):''),
      r?dbsCategoryHTML(r):'—',r?.ts?vtEsc(dbsDate(r.ts)):'—',
      '<div class="vt-dbs-actions"><button type="button" class="vt-btn" data-domain="'+vtEsc(d)+'" onclick="vtDbsScan(this.dataset.domain)" '+(busy||s.scan_supported===false?'disabled':'')+'>'+(busy?'<span class="vt-spin"></span> '+vtEsc(vtI18n.text(busy==='public'?'Checking public pages…':busy==='running'?'Scanning…':'Queued')):vtEsc(vtI18n.text('Scan')))+'</button><button type="button" class="vt-btn ghost" data-domain="'+vtEsc(d)+'" onclick="vtDbsDetails(this.dataset.domain)" aria-expanded="'+open+'">'+vtEsc(vtI18n.text('Details'))+'</button></div>'
    ];
    return '<tr data-dbs-domain="'+vtEsc(d)+'" data-status="'+dbsDetailTone(r)+'" class="vt-dbs-site-row'+(open?' vt-dbs-open':'')+(dbsOnlineComments(r)?' vt-dbs-urgent':'')+'" tabindex="0" aria-expanded="'+open+'" aria-controls="'+vtEsc(dbsPanelId(d))+'" onclick="vtDbsRowToggle(event,this.dataset.dbsDomain)" onkeydown="vtDbsRowToggle(event,this.dataset.dbsDomain)">'
      +(dbsSiteProgress.has(d)?dbsProgressCells(d,cells):cells.map(x=>'<td>'+x+'</td>').join(''))+'</tr>'
      +(open?'<tr class="vt-dbs-detail-row" data-dbs-detail="'+vtEsc(d)+'"><td colspan="5"><div id="'+vtEsc(dbsPanelId(d))+'" class="vt-dbs-detail" data-status="'+dbsDetailTone(r)+'">'+dbsResultBody(d)+'</div></td></tr>':'');
  })||'<tr><td colspan="5" class="hint">'+dbsEmptyHTML()+'</td></tr>';
  dbsApplyFocus(box);
  dbsScrollRestore(anchor);
  dbsAnimateArrows();
}
function dbsMonitorUpdate(domain,p){
  if(typeof dbJobs==='undefined')return;
  if(!dbJobs.includes(p))dbJobs.push(p);
  p.domain=domain;p.database=true;p.id='database-'+p.job;p.startedAt=p.startedAt||Date.now();
  if(['complete','partial','error'].includes(p.phase))p.endedAt=p.endedAt||Date.now();
  if(['complete','partial'].includes(p.phase)&&typeof vtFindAlert==='function')vtFindAlert('db',domain,(Number(p.counts?.high)||0)+(Number(p.counts?.medium)||0),p.job||p.id);
  dbsRefreshDashboardBadges();
  if(typeof renderQueue==='function')renderQueue();
}
function dbsMonitorJobHTML(p){
  return '<div class="vt-q-item vt-q-database" data-queue-id="'+vtEsc(p.id)+'"><div class="vt-q-main"><div class="vt-q-dom">'+vtEsc(dbsTargetLabel(p.domain))+' <span class="vt-q-kind">'+vtEsc(vtI18n.text('Database scan'))+'</span></div>'+dbsSiteProgressHTML(p.domain,p)+'<div class="hint">'+vtEsc(vtI18n.text('Findings'))+': '+Number(p.findings||0)+(p.counts?' · '+['high','medium','low'].map(k=>vtEsc(vtI18n.text({high:'High',medium:'Medium',low:'Low'}[k]))+': '+Number(p.counts[k]||0)).join(' · '):'')+' · '+vtEsc(vtI18n.text('Elapsed'))+': '+Math.max(0,Math.round(((p.endedAt||Date.now())-p.startedAt)/1000))+'s</div></div></div>';
}
function dbsMonitorBatchHTML(){
  if(!dbsProgress||!dbsBatchBusy)return '';
  const p=dbsProgress;return '<div class="vt-q-item" data-queue-id="database-batch"><div class="vt-q-main"><strong>'+vtEsc(vtI18n.text('Database scan batch'))+'</strong><div>'+Number(p.done)+' / '+Number(p.total)+' · '+vtEsc(vtI18n.text('Errors'))+': '+Number(p.errors||0)+'</div><small>'+vtEsc(p.domain?dbsTargetLabel(p.domain):'')+'</small></div></div>';
}
function dbsSlimProgressHTML(domain){
  const p=dbsSiteProgress.get(domain);if(!p)return '';
  const pct=['complete','partial','error'].includes(p.phase)?100:p.phase==='public'?60+(p.publicTotal?Math.min(1,p.publicDone/p.publicTotal)*38:10):p.phase==='metadata'?58:p.phase==='database'?(p.dbTotal?Math.min(1,p.dbDone/p.dbTotal)*55:15):0;
  return '<div data-dbs-progress-domain="'+vtEsc(domain)+'" class="vt-dbs-slim" role="progressbar" aria-label="'+vtEsc(vtI18n.text('Database scan'))+'" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'+Math.round(pct)+'" title="'+vtEsc(p.phase)+'"><span class="'+(p.running?'busy':'')+'" style="width:'+pct+'%;'+(p.phase==='error'?'background:#b91c1c':'')+'"></span></div>';
}
// Progress polling must not rebuild large findings tables or reset inputs/scroll position.
function dbsPatchProgress(domain){
  if(document.visibilityState==='hidden')return;
  const p=dbsSiteProgress.get(domain);if(!p)return;
  const pct=['complete','partial','error'].includes(p.phase)?100:p.phase==='public'?60+(p.publicTotal?Math.min(1,p.publicDone/p.publicTotal)*38:10):p.phase==='metadata'?58:p.phase==='database'?(p.dbTotal?Math.min(1,p.dbDone/p.dbTotal)*55:15):0;
  document.querySelectorAll('[data-dbs-progress-domain]').forEach(node=>{
    if(node.dataset.dbsProgressDomain!==domain||node.getClientRects?.().length===0)return;
    node.setAttribute('aria-valuenow',String(Math.round(pct)));node.title=p.phase;
    const fill=node.firstElementChild;if(fill)fill.style.width=pct+'%';
  });
}
window.vtDbsToggleMenu=function(event,filter){
  event.stopPropagation();const menu=document.getElementById('vt-fmenu-dbs-'+filter),open=menu?.classList.contains('open');
  document.querySelectorAll('.vt-fmenu.open').forEach(x=>x.classList.remove('open'));
  document.querySelectorAll('[data-dbs-menu]').forEach(x=>x.setAttribute('aria-expanded','false'));
  if(menu&&!open){menu.classList.add('open');event.currentTarget?.setAttribute('aria-expanded','true');}
};
window.vtDbsCategoryScan=function(filter){document.querySelectorAll('.vt-fmenu.open').forEach(x=>x.classList.remove('open'));document.querySelectorAll('[data-dbs-menu]').forEach(x=>x.setAttribute('aria-expanded','false'));return vtDbsBatch(filter);};

function dbsProgressCells(domain,cells){return '<td colspan="5" class="vt-dbs-url-cell"><div class="vt-dbs-url-summary">'+cells.map(x=>'<div>'+x+'</div>').join('')+'</div><div class="vt-dbs-progress-row vt-dbs-url-progress">'+dbsSlimProgressHTML(domain)+'</div></td>';}
function dbsResultBody(domain){
  const target=dbsSites.find(s=>s.domain===domain);
  if(target?.scan_supported===false)return '<strong>'+vtEsc(vtI18n.text('Orphaned database'))+'</strong><p><code>'+vtEsc(target.db)+'</code></p><p>'+vtEsc(vtI18n.text('Application recognition only; the native content scanner supports WordPress databases.'))+'</p>'+(target.plesk_url?'<a class="vt-btn" href="'+vtEsc(target.plesk_url)+'" target="_top">'+vtEsc(vtI18n.text('Open in Plesk'))+'</a>':'');
if(dbsLoading.has(domain))return '<span class="vt-spin"></span> '+vtEsc(vtI18n.text('Loading…'));
  const result=dbsResults[domain],body=dbsFindingsHTML(result,domain);
  return !result?.ok&&target?.db?'<div class="vt-dbs-result-overview"><div>'+body+'</div>'+dbsDatabaseInfoHTML({...result,db:result?.db||target.db,prefix:result?.prefix||target.prefix})+'</div>':body;
}
function dbsDate(ts){if(!Number.isFinite(Number(ts))||!ts)return '—';const date=new Date(Number(ts)*1000);if(!Number.isFinite(date.getTime()))return '—';const parts=new Intl.DateTimeFormat(vtI18n.language,{day:'numeric',month:'short',year:'2-digit'}).formatToParts(date),get=type=>parts.find(p=>p.type===type)?.value||'';return get('day')+' '+get('month').replace(/\.$/,'').toLocaleLowerCase(vtI18n.language)+' '+get('year');}
function dbsPanelId(domain){return 'vt-dbs-detail-'+encodeURIComponent(domain);}
function dbsDetailTone(r){const value=dbsEffectiveVerdict(r);return value==='infected'?'infected':value==='suspicious'?'suspicious':['clean','approved'].includes(value)?'clean':'neutral';}
window.vtDbsRowToggle=function(event,domain){
  if(event.target.closest?.('button,a,input,select,textarea,label,summary'))return;
  if(event.type==='keydown'){if(!['Enter',' '].includes(event.key))return;event.preventDefault();}
  return vtDbsDetails(domain);
};
function dbsUnfocus(domain){if(dbsFocus===domain){dbsFocus=null;dbsPin=domain;}}
function dbsFocusIntoView(domain){const row=[...document.querySelectorAll('#vt-dbs-rows tr[data-dbs-domain]')].find(r=>r.dataset.dbsDomain===domain);if(row&&row.getBoundingClientRect().top<0)row.scrollIntoView({block:'start'});}
window.vtDbsDetails=async function(domain){
  const old=dbsDetailMotion.get(domain);if(old){old.cancel();if(old.dbsClosing)dbsExpanded.delete(domain);dbsDetailMotion.delete(domain);}
  const open=dbsExpanded.has(domain),reduced=window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
  dbsArrowTurn('s:'+domain,open);
  if(open){const panel=document.getElementById(dbsPanelId(domain));if(panel?.animate&&!reduced){const animation=panel.animate([{height:panel.scrollHeight+'px',opacity:1,overflow:'hidden'},{height:'0px',opacity:0,overflow:'hidden',paddingTop:'0px',paddingBottom:'0px'}],{duration:180,easing:'ease-out'});animation.dbsClosing=true;dbsDetailMotion.set(domain,animation);animation.onfinish=()=>{dbsDetailMotion.delete(domain);dbsExpanded.delete(domain);dbsUnfocus(domain);dbsRender();};}else{dbsExpanded.delete(domain);dbsUnfocus(domain);dbsRender();}vtRouteSync();return;}
  for(const other of [...dbsExpanded])if(other!==domain){const m=dbsDetailMotion.get(other);if(m){m.cancel();dbsDetailMotion.delete(other);}dbsExpanded.delete(other);}
  dbsExpanded.add(domain);dbsFocus=domain;dbsRender();vtRouteSync();dbsFocusIntoView(domain);await dbsFetchResult(domain);if(!dbsExpanded.has(domain))return;const panel=document.getElementById(dbsPanelId(domain));if(panel?.animate&&!reduced){const animation=panel.animate([{height:'0px',opacity:0,overflow:'hidden',paddingTop:'0px',paddingBottom:'0px'},{height:panel.scrollHeight+'px',opacity:1,overflow:'hidden'}],{duration:240,easing:'cubic-bezier(.2,.7,.2,1)'});dbsDetailMotion.set(domain,animation);animation.onfinish=()=>{if(dbsDetailMotion.get(domain)===animation)dbsDetailMotion.delete(domain);animation.cancel();};}
};
async function dbsFetchResult(domain){
  if(dbsSites.find(s=>s.domain===domain)?.scan_supported===false)return;
  if(dbsLoading.has(domain)||Object.prototype.hasOwnProperty.call(dbsResults,domain))return;
  dbsLoading.add(domain);dbsRender();
  try{const data=await vtFetch('?action=db-content-result&domain='+encodeURIComponent(domain));if(data.error)throw new Error(data.error);dbsResults[domain]=data.result||null;if(data.result){dbsSummary[domain]=data.result;dbsUpdateBadges();}}
  catch(e){dbsResults[domain]={ok:false,error:e.message||vtI18n.text('Request failed')};}
  finally{dbsLoading.delete(domain);dbsRender();if(fsOpen[domain]==='vt')vtFsRefresh(domain);}
}
window.vtDbsScan=function(domain){return dbsQueueWork(domain);};
function dbsApplyProgress(p,state){
  p.phase=state.phase||p.phase;if(state.rows!==undefined)p.rows=state.rows;if(state.pages!==undefined)p.pages=state.pages;
  if(p.phase==='database'){p.table=state.table||'';p.dbDone=state.done||0;p.dbTotal=state.total||0;}
  if(p.phase==='public'){p.publicDone=state.done||0;p.publicTotal=state.total||0;}
}
async function dbsPollProgress(domain,p){
  if(!p.running)return;
  try{const data=await vtFetch('?action=db-content-progress&domain='+encodeURIComponent(domain)+'&progress_id='+p.job);if(p.running&&dbsSiteProgress.get(domain)===p&&data.progress){dbsApplyProgress(p,data.progress);dbsMonitorUpdate(domain,p);dbsPatchProgress(domain);}}catch{}
  if(p.running&&typeof setTimeout==='function')p.timer=setTimeout(()=>dbsPollProgress(domain,p),900);
}
function dbsQueueWork(domain){
  if(dbsSites.find(s=>s.domain===domain)?.scan_supported===false)return Promise.resolve();
  if(dbsPending.has(domain))return dbsPending.get(domain+'|promise')||Promise.resolve();
  const p={phase:'queued',rows:0,pages:0,dbDone:0,dbTotal:0,publicDone:0,publicTotal:0,running:false,job:Date.now().toString(16).padStart(16,'0')+Math.random().toString(16).slice(2).padEnd(16,'0')};
  dbsSiteProgress.set(domain,p);dbsPending.set(domain,'queued');dbsMonitorUpdate(domain,p);if(!dbsBatchBusy&&typeof vtQueueAutoOpen==='function')vtQueueAutoOpen();dbsRender();if(fsOpen[domain]==='vt')vtFsRefresh(domain);
  const task=dbsChain.then(async()=>{
    dbsPending.set(domain,'running');p.running=true;p.phase='database';dbsMonitorUpdate(domain,p);if(!dbsBatchBusy)dbsProgress=null;dbsRender();if(fsOpen[domain]==='vt')vtFsRefresh(domain);
    if(typeof setTimeout==='function')p.timer=setTimeout(()=>dbsPollProgress(domain,p),400);
    let r;
    try{r=await vtPostAct('db-content-scan',{domain,progress_id:p.job});if(!r||(!r.ok&&!r.error))throw new Error(vtI18n.text('Request failed'));}
    catch(e){r={ok:false,verdict:'error',ts:Date.now()/1000,error:e.message||vtI18n.text('Request failed')};}
    p.running=false;if(p.timer&&typeof clearTimeout==='function')clearTimeout(p.timer);
    p.phase=r.ok?(r.public_error?'partial':'complete'):'error';p.error=r.public_error||r.error||'';p.rows=Object.values(r.checked||{}).reduce((a,b)=>a+Number(b||0),0);p.pages=Number(r.public_pages_checked||0);p.findings=(r.findings||[]).length;p.limited=!!r.limited;p.counts=r.pending_counts||r.counts||{};dbsMonitorUpdate(domain,p);
    if(!r.ok)r={...r,verdict:'error'};
    dbsResults[domain]=r;dbsSummary[domain]=r;delete siteHist[domain];
    if(!r.ok)vtToast(r.error||vtI18n.text('Request failed'),'error');
    if(dbsProgress){dbsProgress.done++;if(!r.ok||r.public_error)dbsProgress.errors++;}
    return r;
  }).finally(()=>{if(typeof setTimeout==='function')p.hideTimer=setTimeout(()=>{if(dbsSiteProgress.get(domain)!==p||p.running)return;dbsSiteProgress.delete(domain);dbsRender();if(fsOpen[domain]==='vt')vtFsRefresh(domain);},2000);p.running=false;if(p.timer&&typeof clearTimeout==='function')clearTimeout(p.timer);dbsPending.delete(domain);dbsPending.delete(domain+'|promise');dbsUpdateBadges();dbsRender();if(fsOpen[domain]==='vt')vtFsRefresh(domain);else updateRow(domain,results[domain]||null);});
  dbsPending.set(domain+'|promise',task);dbsChain=task.catch(()=>{});return task;
};
function dbsStageBar(label,description,state,done,total){
  const complete=state==='complete',active=state==='active',pct=complete?100:total?Math.min(100,Math.round(done/total*100)):0;
  return '<div class="vt-dbs-stage"><div class="vt-dbs-progress-head"><strong>'+vtEsc(vtI18n.text(label))+'</strong><span>'+vtEsc(vtI18n.text(complete?'Completed':active?'In progress':state==='skipped'?'Not checked':state==='error'?'Error':'Waiting'))+(active&&total?' · '+done+' / '+total:'')+'</span></div><div class="vt-dbs-progress-track'+(active?' busy':'')+'" role="progressbar" aria-label="'+vtEsc(vtI18n.text(label))+'" aria-valuemin="0" aria-valuemax="100"'+(active&&!total?'':' aria-valuenow="'+pct+'"')+'><div class="vt-dbs-progress-fill" style="width:'+(active&&!total?'35':pct)+'%"></div></div><p class="hint">'+vtEsc(description)+'</p></div>';
}
function dbsSiteProgressHTML(domain,progress=null){
  const p=progress||dbsSiteProgress.get(domain);if(!p)return '';const afterDb=['metadata','public','complete','partial'].includes(p.phase),finished=['complete','partial','error'].includes(p.phase);
  const dbDescription=afterDb?vtI18n.format('{count} database rows checked',{count:p.rows}):p.phase==='queued'?vtI18n.text('Waiting for the previous site to finish'):vtI18n.format('Reading {table} · {count} rows checked',{table:vtI18n.text(p.table||'WordPress tables'),count:p.rows});
  const disconnected=dbsSites.some(s=>s.domain===domain&&s.orphan);const onlineDescription=disconnected?vtI18n.text('Database content only; online exposure is not checked.'):p.phase==='partial'?vtI18n.text('Public check failed; database results kept'):p.phase==='error'?vtI18n.text('Not started because the database check failed'):p.phase==='complete'?vtI18n.format('{count} public pages checked; unmatched or untested findings remain explicit',{count:p.pages}):p.phase==='public'?vtI18n.format('Matching findings against public HTML · {count} pages checked (up to 6)',{count:p.pages}):p.phase==='metadata'?vtI18n.text('Checking publication status and preparing public page checks'):vtI18n.text('Automatically starts after the database check; drafts and private entries are separated');
  return '<section class="vt-dbs-progress" aria-label="'+vtEsc(domain)+'"><div class="vt-dbs-progress-head"><strong>'+vtEsc(dbsTargetLabel(domain))+'</strong><span>'+vtEsc(vtI18n.text(p.phase==='complete'?(disconnected?'Database scan completed':'Database and online scan completed'):p.phase==='partial'?'Database checked; online check needs attention':p.phase==='error'?'Scan failed':p.phase==='queued'?'Queued':'Database and online scan'))+'</span></div>'+dbsStageBar('1. Database content',dbDescription,afterDb?'complete':p.phase==='error'?'error':p.phase==='queued'?'waiting':'active',p.dbDone,p.dbTotal)+dbsStageBar('2. Online exposure',onlineDescription,disconnected?'skipped':p.phase==='complete'?'complete':p.phase==='partial'?'error':['public','metadata'].includes(p.phase)?'active':'waiting',p.publicDone,p.publicTotal)+(p.error?'<p class="bad">'+vtEsc(dbsText(p.error))+'</p>':'')+(finished&&p.limited?'<p class="hint">'+vtEsc(vtI18n.text('Limited scan: review the notes; this is not a full clean bill of health.'))+'</p>':'')+'</section>';
}
window.vtDbsBatch=async function(category=null){
  if(dbsBatchBusy)return;const shown=(category?dbsMatchingSites().filter(s=>category==='all'||dbsEffectiveVerdict(dbsSummary[s.domain])===category):dbsVisible().filter(s=>!dbsGroupHidden(s))).filter(s=>s.scan_supported!==false).map(s=>s.domain);dbsBatchBusy=true;dbsStop=false;dbsProgress={mode:'scan',total:shown.length,done:0,errors:0,domain:'',started:Date.now()};
  if(typeof vtQueueAutoOpen==='function')vtQueueAutoOpen();
  try{for(let i=0;i<shown.length;i++){if(dbsStop)break;dbsProgress.domain=shown[i];dbsStatus=vtI18n.format('Scanning {index} of {total}: {domain}',{index:i+1,total:shown.length,domain:shown[i]});dbsRender();if(typeof renderQueue==='function')renderQueue();await vtDbsScan(shown[i]);}}
  finally{dbsBatchBusy=false;const completed=dbsProgress;if(typeof setTimeout==='function')setTimeout(()=>{if(!dbsBatchBusy&&dbsProgress===completed){dbsProgress=null;dbsRender();}},2000);if(dbsProgress)dbsProgress.stopped=dbsStop;dbsStatus=vtI18n.text(dbsStop?'Stopped after the current scan':'Database scans completed');dbsRender();if(typeof renderQueue==='function')renderQueue();}
};
function dbsRenderProgress(){const el=document.getElementById('vt-dbs-progress');if(el)el.hidden=true;}

function dbsText(message){
  const text=String(message||'');
  const allow=text.match(/^Allowlist overrides (urlhaus|threatfox) listing for (.+)$/);if(allow)return vtI18n.format('Allowlist overrides {source} listing for {host}',{source:allow[1]==='threatfox'?'ThreatFox':'URLhaus',host:allow[2]});
  const http=text.match(/^abuse.ch returned HTTP (\d+)$/);if(http)return vtI18n.format('abuse.ch returned HTTP {code}',{code:http[1]});
  if(text.startsWith('Database scan failed: '))return vtI18n.format('Database scan failed: {error}',{error:vtI18n.text(text.slice(22))});
  const parts=text.match(/^([a-zA-Z0-9_]+): (.*)$/);
  return parts?vtI18n.format('Table {table}: {note}',{table:parts[1],note:vtI18n.text(parts[2])}):vtI18n.text(text);
}
function dbsCommentStatus(f,disconnected=false){
  if(!/_comments$/.test(f.table||''))return '';
  const value=String(f.source?.comment_approved??''),labels={'1':'Approved in WordPress','0':'Waiting for approval',spam:'Spam',trash:'Trashed','post-trashed':'Trashed with post'};
  const label=disconnected&&value==='1'?'Approved in stored data':labels[value]||'Status unavailable',tone=value==='1'?'good':value==='spam'?'bad':'';
  return '<span class="vt-sh-pill '+tone+'" title="'+vtEsc(vtI18n.text('WordPress comment status. Public-page verification is shown separately.'))+'">'+vtEsc(vtI18n.text(label))+'</span> ';
}
function dbsPreviewText(value){
  let text=String(value||'');
  text=text.replace(/<style\b[^>]*>[\s\S]*?(?:<\/style\s*>|$)/gi,'');
  text=text.replace(/<[a-z][^>]*(?:>|$)/gi,tag=>tag.replace(/\sstyle\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>"']+)/gi,'').replace(/\sstyle\s*=\s*(?:"[^"]*$|'[^']*$)/gi,''));
  const css='(?:font(?:-[a-z-]+)?|margin(?:-[a-z-]+)?|padding(?:-[a-z-]+)?|background(?:-[a-z-]+)?|border(?:-[a-z-]+)?|color|line-height|text-[a-z-]+|display|visibility|position|left|right|top|bottom|width|height|overflow|float|clear|white-space|vertical-align|opacity|box-shadow)';
  text=text.replace(new RegExp('^(?:\\s*'+css+'\\s*:[^;<>]*(?:;|$))+','i'),'');
  return text.trim();
}
function dbsExcerptHTML(f){
  const text=dbsPreviewText(f.excerpt),terms=new Map();
  for(const word of f.keywords||[])if(typeof word==='string'&&word.length>=3&&word.length<=80)terms.set(word.toLowerCase(),{kind:'word',label:vtI18n.text('Matched keyword')});
  if((f.sigs||[]).includes('spam-words'))for(const m of text.matchAll(/(?<![\p{L}\p{M}\p{N}_])(?:casino|slot gacor|viagra|cialis|payday loan|porn|escort|replica watches)(?![\p{L}\p{M}\p{N}_])/giu))terms.set(m[0].toLowerCase(),{kind:'word',label:vtI18n.text('Matched keyword')});
  for(const item of dbsListedEntries(f.listed))terms.set(item.host.toLowerCase(),{kind:'host',label:item.source==='threatfox'?'ThreatFox':'URLhaus'});
  if((f.sigs||[]).includes('fromcharcode'))terms.set('string.fromcharcode',{kind:'code',label:vtI18n.text('Matched signature')});
  if(!terms.size)return vtEsc(text);
  const escape=s=>s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&'),rx=new RegExp([...terms.keys()].sort((a,b)=>b.length-a.length).map(escape).join('|'),'gi');let out='',at=0;
  for(const m of text.matchAll(rx)){const item=terms.get(m[0].toLowerCase()),before=Array.from(text.slice(0,m.index)).pop()||'',after=Array.from(text.slice(m.index+m[0].length))[0]||'';
    if(item.kind==='word'&&(/[\p{L}\p{M}\p{N}_]/u.test(before)||/[\p{L}\p{M}\p{N}_]/u.test(after)))continue;
    if(item.kind==='host'&&(/[\w.-]/.test(before)||/[\w.-]/.test(after)))continue;
    out+=vtEsc(text.slice(at,m.index))+'<mark class="vt-dbs-hit" title="'+vtEsc(item.label)+'">'+vtEsc(m[0])+'</mark>';at=m.index+m[0].length;
  }
  return out+vtEsc(text.slice(at));
}

function dbsSourceDates(f){
  const source=f.source||{},comment=/_comments$/.test(f.table||''),items=comment?[['Created','comment_date']]:[['Created','post_date'],['Modified','post_modified']];let h='';
  for(const [label,key] of items){const utc=source[key+'_gmt'],local=source[key],valid=value=>typeof value==='string'&&/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(value)&&!value.startsWith('0000-');
    if(valid(utc)){const date=new Date(utc.replace(' ','T')+'Z');if(!Number.isNaN(date.getTime()))h+='<div class="hint">'+vtEsc(vtI18n.text(label))+': <time datetime="'+vtEsc(date.toISOString())+'" title="'+vtEsc(utc+' UTC')+'">'+vtEsc(date.toLocaleString(vtI18n.language))+'</time></div>';}
    else if(valid(local))h+='<div class="hint">'+vtEsc(vtI18n.text(label))+': '+vtEsc(local)+' · '+vtEsc(vtI18n.text('Site time'))+'</div>';
  }
  return h;
}
function dbsFindingSourceHTML(r,f,domain,base,edit){
  const kind=/_comments$/.test(f.table||'')?'comment':/_posts$/.test(f.table||'')?'post':/_postmeta$/.test(f.table||'')?'meta':/_options$/.test(f.table||'')?'option':'record';
  const type=f.source?.post_type,labels={comment:'WordPress comment',post:type==='page'?'WordPress page':type==='post'?'WordPress post':type==='reply'?'Forum reply (bbPress)':type==='flamingo_inbound'?'Contact form submission (Flamingo)':'WordPress record',meta:type==='flamingo_inbound'?'Contact form metadata (Flamingo)':'WordPress post metadata',option:'WordPress setting',record:'Database record'};
  let h='<strong>'+vtEsc(vtI18n.text(labels[kind]))+' · '+vtEsc(vtI18n.text('Record ID'))+': '+Number(f.id||0)+'</strong>';
  if(f.source?.post_title)h+='<div title="'+vtEsc(f.source.post_title)+'">'+vtEsc(dbsSummaryText(f.source.post_title,70))+'</div>';
  if(f.source?.option_name)h+='<div><code>'+vtEsc(f.source.option_name)+'</code></div>';
  h+='<div class="hint">'+vtEsc(vtI18n.text('Database / table'))+': <code title="'+vtEsc((r.db?r.db+'.':'')+(f.table||''))+'">'+vtEsc((r.db?r.db+'.':'')+(f.table||''))+'</code><br>'+vtEsc(vtI18n.text('Field'))+': <code>'+vtEsc(f.field||'')+'</code></div>';
  if(kind==='meta'&&Number(f.source?.post_id)>0)h+='<div>'+vtEsc(vtI18n.text('Parent post/page ID'))+': '+Number(f.source.post_id)+'</div>';
  h+=dbsSourceDates(f);
  if(edit)h+='<a href="'+vtEsc(base+edit)+'" target="_blank" rel="noopener">'+vtEsc(vtI18n.text('Edit in WordPress'))+' ↗</a>';
  const primary=f.table===r.prefix+'posts'||f.table===r.prefix+'postmeta'||f.table===r.prefix+'comments',id=kind==='post'?Number(f.id):Number(f.source?.post_id);
  if(!r.orphan&&primary&&id>0&&['publish','inherit'].includes(f.source?.post_status)&&!Number(f.source?.protected)){
    const page=base.replace(/wp-admin\/$/,'')+'?p='+id+(kind==='comment'?'#comment-'+Number(f.id):'');
    h+=' <a href="'+vtEsc(page)+'" target="_blank" rel="noopener">'+vtEsc(vtI18n.text('View on site'))+' ↗</a>';
  }
  return '<div class="vt-dbs-source">'+h+'</div>';
}

function dbsSummaryText(value,max){const chars=Array.from(String(value||'').replace(/\s+/g,' ').trim());return chars.length>max?chars.slice(0,max-1).join('')+'…':chars.join('');}
function dbsVisibleFindings(r,domain){const query=(dbsFindingQueries.get(domain)||'').trim().toLowerCase();return (r?.findings||[]).filter(f=>!query||[f.id,f.ref,f.table,f.field,f.excerpt,...(f.sigs||[]).map(id=>DBS_SIGS[id]||id),...(f.hosts||[]),...Object.values(f.source||{})].join(' ').toLowerCase().includes(query));}
window.vtDbsFindingSearch=function(input){
  const domain=input.dataset.domain,start=input.selectionStart,end=input.selectionEnd,host=input.closest('[data-dbs-finding-scope]');dbsFindingQueries.set(domain,input.value);if(!host)return;
  const parent=host.parentNode,index=Array.from(parent.children).indexOf(host);host.outerHTML=dbsFindingsHTML(dbsResults[domain],domain);const next=parent.children[index]?.querySelector('[data-dbs-finding-search]');next?.focus?.({preventScroll:true});try{next?.setSelectionRange(start,end);}catch{}dbsSyncCommentSelection(domain);
};
function dbApplicationInfo(db,prefix,report={}){
  const application=databaseApplications.find(item=>item.database===db)?.application;
  const exact=(application?.installations||[]).find(item=>String(item.prefix??'')===String(prefix??''))||(String(application?.prefix??'')===String(prefix??'')?application:null);
  return {name:exact?.framework_name||'WordPress',id:exact?.framework_id||'wordpress',version:report.wordpress_version||exact?.framework_version||null,schema:report.wordpress_schema_version??exact?.wordpress_schema_version??null};
}
// Database information: how the space is used (pages, posts, comments online/offline, media, settings, binary, other)
const DBS_STORAGE=[['pages','Pages','#257de0'],['posts','Posts','#f47230'],['forum_online','Forum posts online','#00b894'],['forum_offline','Forum posts offline','#9a6a1f'],['comments_online','Comments online','#f2a600'],['comments_offline','Comments offline','#ee7fac'],['settings','Settings & metadata','#008a17'],['plugins','Plugin data','#6a4ce2'],['logs','Logs & statistics','#ec4647'],['other','Other data','#9c9c9c']];
const dbsStorageSeen=new Set();
// Plain-language names for the largest parts of a slice
const DBS_STORAGE_PARTS={revision:'Revisions (old versions of pages and posts)',flamingo_inbound:'Contact form messages (Flamingo)',flamingo_contact:'Contact form addresses (Flamingo)',attachment:'Media library records',customize_changeset:'Customizer drafts',oembed_cache:'Embed cache',wp_global_styles:'Theme styles',wp_template:'Theme templates',nav_menu_item:'Menu items',product:'Products',product_variation:'Product variations',shop_order:'Orders',shop_order_placehold:'Orders'};
function dbsStoragePart(n){
  let m=n.match(/^post type (.+)$/);if(m)return DBS_STORAGE_PARTS[m[1]]?vtI18n.text(DBS_STORAGE_PARTS[m[1]]):vtI18n.text('post type')+' '+m[1];
  m=n.match(/^installation (.+)$/);if(m)return vtI18n.format('Another WordPress installation ({prefix})',{prefix:m[1]});
  return n;
}
function dbsStorageHTML(c,key){
  const src=c?.slices;if(!src)return '';
  // Results saved before the finer split: media belonged to other content, binary tables to plugin data
  const slices={...src};const fold=(from,to)=>{if(!slices[from])return;slices[to]={bytes:Number(slices[to]?.bytes||0)+Number(slices[from].bytes||0),rows:Number(slices[to]?.rows||0)+Number(slices[from].rows||0),top:slices[to]?.top};delete slices[from];};
  fold('media','other');fold('binary','plugins');fold('forum','forum_online');
  const total=DBS_STORAGE.reduce((n,[k])=>n+Number(slices[k]?.bytes||0),0);if(total<=0)return '';
  // Animate once per database: later re-renders (polling, filters) must not replay it
  const animate=!dbsStorageSeen.has(key);dbsStorageSeen.add(key);
  // Each slice is a ring segment (a circle stroke with a dash), so it can sweep open clockwise from 0 to its angle
  const rm=44,C=2*Math.PI*rm,gap=0.9,sweep=900;
  let start=0,clock=0,paths='',legend='',i=0;
  for(const [k,label,colour] of DBS_STORAGE){
    const b=Number(slices[k]?.bytes||0);if(b<=0)continue;
    const share=b/total,pct=share*100,rows=Number(slices[k]?.rows||0),name=vtI18n.text(label);
    const parts=(slices[k]?.top||[]).filter(x=>Number(x[1])>0).map(([n,v])=>'· '+dbsStoragePart(String(n))+': '+vtBytes(Number(v)));
    if(k==='plugins'&&Number(src.plugins?.binary||0)>0)parts.push('· '+vtI18n.format('of which binary data: {size}',{size:vtBytes(Number(src.plugins.binary))}));
    const tip=name+': '+vtBytes(b)+' ('+(pct<1?'<1':Math.round(pct))+'%)'+(rows?' · '+vtI18n.format('{count} records',{count:rows.toLocaleString(vtI18n.language)}):'')+(parts.length?'\n'+parts.join('\n'):'');
    const len=Math.max(0.6,share*C-(share<0.9999?gap:0)),mid=(start+share/2)*2*Math.PI-Math.PI/2;
    // Hover: 4px outwards along the middle of the slice
    const out='--dx:'+(4/1.7*Math.cos(mid)).toFixed(2)+'px;--dy:'+(4/1.7*Math.sin(mid)).toFixed(2)+'px;';
    const dur=Math.max(140,Math.round(share*sweep));
    const anim=animate?'--len:'+len.toFixed(2)+';animation-duration:'+dur+'ms;animation-delay:'+clock+'ms;':'';
    paths+='<circle cx="60" cy="60" r="'+rm+'" fill="none" stroke="'+colour+'" data-k="'+k+'" transform="rotate('+(start*360-90).toFixed(3)+' 60 60)" style="'+out+anim+'stroke-dasharray:'+len.toFixed(2)+' '+C.toFixed(2)+'"><title>'+vtEsc(tip)+'</title></circle>';
    legend+='<li data-k="'+k+'" title="'+vtEsc(tip)+'"'+(animate?' style="animation-delay:'+clock+'ms"':'')+'><i style="background:'+colour+'"></i><span>'+vtEsc(name)+'</span><b>'+(pct<1?'&lt;1':Math.round(pct))+'%</b><em>'+vtEsc(vtBytes(b))+'</em></li>';
    start+=share;clock+=dur;i++;
  }
  return '<div class="vt-dbs-storage'+(animate?' vt-anim':'')+'"><strong>'+vtEsc(vtI18n.text('How the data is stored'))+'</strong><div class="vt-dbs-storage-in"><svg viewBox="0 0 120 120" role="img" aria-label="'+vtEsc(vtI18n.text('How the data is stored'))+'">'+paths+'<text x="60" y="58" text-anchor="middle">'+vtEsc(vtBytes(total))+'</text><text x="60" y="71" text-anchor="middle" class="sub">'+vtEsc(vtI18n.text('total'))+'</text></svg><ul>'+legend+'</ul></div></div>';
}
function dbsDatabaseInfoHTML(r){
  const application=dbApplicationInfo(r.db,r.prefix,r);
  const versionInfo='<dt>'+vtEsc(vtI18n.text('Application'))+'</dt><dd>'+vtEsc(application.name)+'</dd>'+(application.version?'<dt>'+vtEsc(vtI18n.text('Installed version'))+'</dt><dd>'+vtEsc(application.version)+'</dd>':application.id==='wordpress'?'<dt>'+vtEsc(vtI18n.text('Installed version'))+'</dt><dd>'+vtEsc(vtI18n.text('Unknown'))+'</dd>':'')+(application.schema!==null?'<dt>'+vtEsc(vtI18n.text('Database schema version'))+'</dt><dd>'+vtEsc(application.schema)+'</dd>':'');
  const info=r.database_info||{},number=v=>Number.isFinite(Number(v))&&v!==null&&v!==undefined?Number(v).toLocaleString(vtI18n.language):'—';
  const checked=Object.values(r.checked||{}).reduce((sum,n)=>sum+Number(n||0),0);
  const url=databaseApplications.find(item=>item.database===r.db)?.plesk_url||'',manage=/^\/(?:admin\/subscription\/login\/id\/|smb\/database\/list\/domainId\/)[1-9]\d*(?:\?|$)/.test(url)?'<a class="vt-row-btn vt-dbs-plesk" href="'+vtEsc(url)+'" target="_top">'+vtEsc(vtI18n.text('Open in Plesk'))+' ↗</a>':'';
  return '<aside class="vt-dbs-database-info"><strong>'+vtEsc(vtI18n.text('Database information'))+'</strong><dl><dt>'+vtEsc(vtI18n.text('Database'))+'</dt><dd><code>'+vtEsc(r.db||'—')+'</code></dd><dt>'+vtEsc(vtI18n.text('Table prefix'))+'</dt><dd><code>'+vtEsc(r.prefix||'—')+'</code></dd>'+versionInfo+'<dt>'+vtEsc(vtI18n.text('Tables'))+'</dt><dd>'+number(info.tables)+'</dd><dt>'+vtEsc(vtI18n.text('Rows (estimated)'))+'</dt><dd>'+number(info.rows_estimate)+'</dd><dt>'+vtEsc(vtI18n.text('Database size'))+'</dt><dd>'+(info.size_bytes===undefined?'—':vtEsc(vtBytes(info.size_bytes)))+'</dd><dt>'+vtEsc(vtI18n.text('Rows scanned'))+'</dt><dd>'+number(checked)+'</dd></dl><small>'+vtEsc(vtI18n.text('Whole database; row totals are metadata estimates.'))+'</small>'+(manage?'<div class="vt-dbs-database-action">'+manage+'</div>':'')+''+dbsStorageHTML(info.composition,(r.db||'')+'|'+(r.prefix||''))+'</aside>';
}
const dbsCommentCleanJobs=new Map(),dbsFormCleanBusy=new Set();
function dbsCommentCleanHTML(r,domain){
  if(r.orphan||!r.ok)return '';
  const active=dbsCommentCleanJobs.get(domain);
  const hasComments=(r.findings||[]).some(f=>f.table===r.prefix+'comments'&&!['trash','post-trashed'].includes(String(f.source?.comment_approved)));
  const hasReplies=(r.findings||[]).some(f=>f.table===r.prefix+'posts'&&f.source?.post_type==='reply'&&f.source?.post_status!=='trash');
  if(!active&&!hasComments&&!hasReplies)return '';
  return '<div class="vt-dbs-clean-comments"><button type="button" class="vt-btn primary vt-scan-action" data-domain="'+vtEsc(domain)+'" data-scope="spam" onclick="vtDbsCleanComments(this)" '+(active?'disabled aria-busy="true"':'')+(hasComments||active?'':' hidden')+'>'+vtEsc(vtI18n.text('Clean comments'))+'</button> <button type="button" class="vt-btn vt-rescan" data-domain="'+vtEsc(domain)+'" data-scope="findings" onclick="vtDbsCleanComments(this)" '+(active?'disabled':'')+' title="'+vtEsc(vtI18n.text('Goes through the whole comments table, not only the findings listed here.'))+'">'+vtEsc(vtI18n.text('Trash all comment findings'))+'</button> <button type="button" class="vt-btn ghost" data-domain="'+vtEsc(domain)+'" data-comment-clean-stop onclick="vtDbsStopCleanComments(this)" '+(active?'':'hidden')+'>'+vtEsc(vtI18n.text('Stop'))+'</button><p class="hint">'+vtEsc(vtI18n.text('Clean comments trashes WordPress spam and clear spam wording with at least three external links. Trash all comment findings trashes every comment and forum reply this scan flags, also beyond the 200 listed. Both go to the WordPress Trash with a backup; scanner-approved comments are skipped.'))+'</p><div class="vt-dbs-clean-prog" data-comment-clean-prog="'+vtEsc(domain)+'" '+(active?'':'hidden')+'><div class="vt-dbs-clean-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'+Math.round(active?.pct||0)+'"><span style="width:'+(active?.pct||0).toFixed(1)+'%"></span></div><b>'+Math.round(active?.pct||0)+'%</b></div><div role="status" data-comment-clean-status="'+vtEsc(domain)+'">'+vtEsc(active?.text||'')+'</div></div>';
}
window.vtDbsStopCleanComments=function(button){const state=dbsCommentCleanJobs.get(button.dataset.domain);if(state)state.stop=true;button.disabled=true;};
window.vtDbsCleanComments=async function(button){
  const domain=button.dataset.domain;if(dbsCommentCleanJobs.has(domain)||dbsTrashChains.has(domain))return;
  const scope=button.dataset.scope==='findings'?'findings':'spam';
  const state={stop:false,checked:0,trashed:0,skipped:0,cursor:0,ceiling:0};dbsCommentCleanJobs.set(domain,state);
  const box=button.closest?.('.vt-dbs-clean-comments');button.disabled=true;box?.querySelectorAll('[data-scope]').forEach(b=>b.disabled=true);button.setAttribute('aria-busy','true');const stop=box?.querySelector('[data-comment-clean-stop]')||button.nextElementSibling;if(stop)stop.hidden=false;
  const job=addFsJob(domain,'comment-clean');job.label=vtI18n.text(scope==='findings'?'Trash all comment findings':'Clean comments');job.indet=true;
  let error='';
  const progress=()=>{
    const replies=state.phase==='reply-batch',text=(replies?vtI18n.text('Forum replies')+' · ':'')+vtI18n.format('Comments checked: {checked}; trashed: {trashed}; skipped: {skipped}',state);
    job.msg=(dbsResults[domain]?.db||'')+' · '+(dbsResults[domain]?.prefix||'')+(replies?'posts':'comments')+' · '+text;
    if(state.ceiling){job.indet=false;job.pct=Math.min(99,100*state.cursor/state.ceiling);}renderQueue();
    state.text=text;state.pct=state.ceiling?Math.min(100,100*state.cursor/state.ceiling):0;
    document.querySelectorAll('[data-comment-clean-status]').forEach(node=>{if(node.dataset.commentCleanStatus===domain)node.textContent=text;});
    document.querySelectorAll('[data-comment-clean-prog]').forEach(node=>{if(node.dataset.commentCleanProg!==domain)return;node.hidden=false;const bar=node.querySelector('[role=progressbar]'),fill=node.querySelector('span'),label=node.querySelector('b');if(fill)fill.style.width=state.pct.toFixed(1)+'%';if(bar)bar.setAttribute('aria-valuenow',String(Math.round(state.pct)));if(label)label.textContent=state.ceiling?Math.round(state.pct)+'%':'…';});
  };
  progress();
  const phases=scope==='findings'?['comment-batch','reply-batch']:['comment-batch'];
  try{
    for(const stage of phases){
    if(state.stop)break;
    state.cursor=0;state.ceiling=0;state.phase=stage;progress();
    while(!state.stop){
      const prepared=await vtPostAct('db-content-cleanup',stage==='reply-batch'?{domain,stage,operation:'trash',cursor:state.cursor,ceiling:state.ceiling}:{domain,stage,scope,cursor:state.cursor,ceiling:state.ceiling});
      if(!prepared.preview)throw new Error(prepared.error||vtI18n.text('Request failed'));
      const page=prepared.preview;state.checked+=page.checked;state.skipped+=page.skipped;state.cursor=page.cursor;state.ceiling=page.ceiling;progress();
      if(state.stop)break;
      if(page.items.length){
        const data=await vtPostAct('db-content-cleanup',{domain,stage:'apply',operation:'trash',token:page.token,ids:page.items.map(x=>x.id).join(',')});
        state.trashed+=(data.changed||[]).length;if(data.result){dbsResults[domain]=data.result;dbsSummary[domain]=data.result;}progress();
        if(data.error)throw new Error(data.error);
      }
      if(page.done)break;
      await new Promise(resolve=>setTimeout(resolve,30));
    }
    }
  }catch(e){error=e.message;}
  finally{
    const outcome=error?'failed':state.stop?'stopped':'done';
    try{const logged=await vtPostAct('db-content-cleanup',{domain,stage:'comment-clean-status',outcome,checked:state.checked,trashed:state.trashed,skipped:state.skipped});if(logged.error&&!error)error=logged.error;}catch(e){if(!error)error=e.message;}
    progress();updateFsJob(domain,'comment-clean',error?'failed':'done',null,job.msg+' · '+(error||vtI18n.text(state.stop?'Stopped':'Complete')));
    dbsCommentCleanJobs.delete(domain);dbsUpdateBadges();dbsRender();if(fsOpen[domain]==='vt')vtFsRefresh(domain);
    vtToast(error||job.msg,error?'error':undefined);if(state.trashed)vtDbsScan(domain);
  }
};
function dbsFormSpamIds(r,domain){
  if(!r?.ok||r.orphan)return [];
  const allowed=dbsBulkSelectableKeys(r,domain),ids=new Set();
  for(const f of dbsVisibleFindings(r,domain))if(f.source?.post_type==='flamingo_inbound'&&((f.sigs||[]).includes('spam-words')||f.source?.post_status==='flamingo-spam')){const key=dbsSelectableKey(r,f);if(typeof key==='string'&&key.startsWith('post:')&&allowed.has(key))ids.add(Number(key.slice(5)));}
  return [...ids];
}
function dbsFormSpamCleanHTML(r,domain){
  const ids=dbsFormSpamIds(r,domain),busy=dbsFormCleanBusy.has(domain);if(!ids.length&&!busy)return '';
  return '<div class="vt-dbs-clean-forms"><button type="button" class="vt-btn primary vt-scan-action" data-domain="'+vtEsc(domain)+'" onclick="vtDbsCleanForms(this)" '+(busy?'disabled aria-busy="true"':'')+'>'+(busy?'<span class="vt-spin"></span> ':'')+vtEsc(vtI18n.format('Clean form spam ({count})',{count:ids.length}))+'</button><p class="hint">'+vtEsc(vtI18n.text('Moves the detected Flamingo spam submissions to Trash. These are form messages, not WordPress comments.'))+'</p></div>';
}
window.vtDbsCleanForms=async function(button){
  const domain=button.dataset.domain,ids=dbsFormSpamIds(dbsResults[domain],domain);if(!ids.length||button.disabled||dbsTrashChains.has(domain)||dbsFormCleanBusy.has(domain))return;
  dbsFormCleanBusy.add(domain);button.disabled=true;button.dataset.dbsQuiet='1';button.dataset.dbsAutomatic='1';const job=addFsJob(domain,'form-spam-clean');job.label=vtI18n.text('Clean form spam');job.pct=0;
  let done=0,trashed=0,error='';
  try{
    for(const id of ids){
      if(!dbsFormSpamIds(dbsResults[domain],domain).includes(id)){done++;continue;}
      job.msg=(dbsResults[domain]?.db||'')+' · '+vtI18n.format('Form submissions: {done} / {total}; trashed: {count}',{done,total:ids.length,count:trashed})+' · #'+id;renderQueue();
      const outcome=await dbsTrashNow(button,domain,[id],'post');trashed+=Number(outcome?.changed||0);done++;job.pct=Math.round(100*done/ids.length);
      if(outcome?.error)throw new Error(outcome.error);
    }
  }catch(e){error=e.message;}
  finally{
    const text=vtI18n.format('Form submissions: {done} / {total}; trashed: {count}',{done,total:ids.length,count:trashed});
    updateFsJob(domain,'form-spam-clean',error?'failed':'done',null,text+(error?' · '+error:''));button.disabled=false;delete button.dataset.dbsQuiet;delete button.dataset.dbsAutomatic;dbsFormCleanBusy.delete(domain);dbsRender();if(fsOpen[domain]==='vt')vtFsRefresh(domain);vtToast(error||text,error?'error':undefined);
    if(trashed)vtDbsScan(domain);
  }
};
function dbsFindingsHTML(r,domain){
  if(!r)return '<p class="hint">'+vtEsc(vtI18n.text('Not scanned. Click Scan to read the database.'))+'</p>';
  if(!r.ok)return '<p class="bad">'+vtEsc(dbsText(r.error||'Request failed'))+'</p>';
  const visibleFindings=dbsVisibleFindings(r,domain),selected=dbsCommentSelection(domain),eligible=new Set(visibleFindings.map(f=>dbsSelectableKey(r,f)).filter(k=>k!==null));for(const id of selected)if(!eligible.has(id))selected.delete(id);
  const c=r.counts||{},checked=r.checked||{};
  let h='<div class="vt-dbs-result-overview"><div>'+ (r.orphan?'<p class="vt-dbs-disconnected">'+vtEsc(vtI18n.text('Not connected to a website'))+' · '+vtEsc(vtI18n.text('Database content only; online exposure is not checked.'))+'</p>':'')+dbsCriticalBanner(r)+'<div class="vt-dbs-result-head">'+dbsVerdict(r)+' <strong>'+vtEsc(vtI18n.text('High / Medium / Low'))+': '+[c.high||0,c.medium||0,c.low||0].join(' / ')+'</strong></div>'
    +dbsCategoryHTML(r)+'<p class="hint">'+vtEsc(vtI18n.text('Signals for review, not proof of infection. Scanning does not change content. Trash runs only when selected.'))+'</p>'
    +'<div><strong>siteurl:</strong> <code>'+vtEsc(r.siteurl||'')+'</code> · <strong>home:</strong> <code>'+vtEsc(r.home||'')+'</code></div>'
    +'<p class="hint">'+vtEsc(vtI18n.text('Database rows checked'))+': '+Object.entries(checked).map(([k,v])=>vtEsc(k)+': '+Number(v||0)).join(' · ')+' · '+Number(r.secs||0)+'s</p>';
  h+=dbsCommentCleanHTML(r,domain)+dbsFormSpamCleanHTML(r,domain);
  h+='<div class="vt-dbs-finding-search"><input type="search" class="vt-search" data-dbs-finding-search data-domain="'+vtEsc(domain)+'" placeholder="'+vtEsc(vtI18n.text('Search findings'))+'" aria-label="'+vtEsc(vtI18n.text('Search findings'))+'" value="'+vtEsc(dbsFindingQueries.get(domain)||'')+'" oninput="vtDbsFindingSearch(this)"><span role="status">'+vtEsc(vtI18n.format('Matching records: {matched} / {total}',{matched:visibleFindings.length,total:(r.findings||[]).length}))+'</span></div>';
  const cleanupCandidates=visibleFindings.some(f=>dbsSelectableKey(r,f)!==null),bulkKeys=dbsBulkSelectableKeys(r,domain),allSelected=bulkKeys.size>0&&[...bulkKeys].every(k=>selected.has(k));
  const bulkHTML=cleanupCandidates?'<div class="vt-dbs-comment-bulk"><label><input type="checkbox" data-dbs-select-all data-domain="'+vtEsc(domain)+'" onchange="vtDbsSelectAllComments(this)" '+(allSelected?'checked':'')+'> '+vtEsc(vtI18n.text('Select all findings'))+'</label> <button type="button" class="vt-btn danger vt-dbs-trash" title="'+vtEsc(vtI18n.text('Trash selected records'))+'" data-dbs-trash-selected data-domain="'+vtEsc(domain)+'" onclick="vtDbsTrashSelected(this)" '+(dbsSelectedTrashCount(domain)?'':'disabled')+'>'+vtEsc(vtI18n.text('TRASH'))+' ('+dbsSelectedTrashCount(domain)+')</button> <button type="button" class="vt-btn primary vt-dbs-action" data-dbs-approve-selected data-domain="'+vtEsc(domain)+'" title="'+vtEsc(vtI18n.text('Approve selected findings'))+'" onclick="vtDbsApproveSelected(this)" '+(dbsSelectedApprovable(domain).length?'':'disabled')+'>'+vtEsc(vtI18n.text('Approve'))+'</button></div>':'';h+=bulkHTML;
  if(r.cleanup)h+='<p class="hint">'+vtEsc(vtI18n.text(r.cleanup.kind==='post'?'Last post cleanup':'Last comment cleanup'))+': '+Number(r.cleanup.changed)+' · '+vtEsc(r.cleanup.operation)+' · '+vtEsc(r.cleanup.backup||'')+'. '+vtEsc(vtI18n.text('Purge any page cache and rescan to verify.'))+'</p>';
  if(r.public_error)h+='<p class="bad">'+vtEsc(dbsText(r.public_error))+'</p>';
  if(r.public_checked_at)h+='<p class="hint">'+vtEsc(vtI18n.text('Public HTML last checked'))+': '+vtEsc(new Date(r.public_checked_at*1000).toLocaleString(vtI18n.language))+' · '+Number(r.public_pages_checked||0)+' '+vtEsc(vtI18n.text('pages checked'))+'</p>';
  // Real gaps (time limit, unreadable table) make a scan limited; long values, the 200-finding cap and allowlist overrides are information
  const notes=Array.isArray(r.notes)?r.notes:Object.values(r.notes||{}),info=n=>/: long values truncated$|^Finding list capped|^Allowlist overrides /.test(String(n));
  const gaps=notes.filter(n=>!info(n)),truncated=notes.map(n=>String(n).match(/^(.+): long values truncated$/)?.[1]).filter(Boolean),other=notes.filter(n=>info(n)&&!/: long values truncated$/.test(String(n)));
  if(gaps.length)h+='<div class="vt-dbs-limited"><strong>'+vtEsc(vtI18n.text('Limited scan: this is not a full clean bill of health.'))+'</strong><ul>'+gaps.map(n=>'<li>'+vtEsc(dbsText(n))+'</li>').join('')+'</ul></div>';
  if(truncated.length||other.length)h+='<div class="vt-dbs-notes"><strong>'+vtEsc(vtI18n.text('Notes'))+'</strong><ul>'+(truncated.length?'<li>'+vtEsc(vtI18n.format('Values longer than 64 KB were checked in their first 64 KB only: {tables}',{tables:truncated.join(', ')}))+'</li>':'')+other.map(n=>'<li>'+vtEsc(dbsText(n))+'</li>').join('')+'</ul></div>';
  h+='</div>'+dbsDatabaseInfoHTML(r)+'</div>';
  if(visibleFindings.length){
    h+='<div class="vt-tbl-wrap"><table class="vt-fs-tbl vt-dbs-findings"><thead><tr><th class="vt-dbs-checkcell vt-dbs-first"><span class="vt-dbs-first-in">'+(cleanupCandidates?'<input type="checkbox" data-dbs-select-all data-domain="'+vtEsc(domain)+'" aria-label="'+vtEsc(vtI18n.text('Select all findings'))+'" title="'+vtEsc(vtI18n.text('Select all findings'))+'" onchange="vtDbsSelectAllComments(this)" '+(allSelected?'checked':'')+'>':'')+'<span>'+vtEsc(vtI18n.text('Finding'))+'</span></span></th>'+['Where','Excerpt','Public / approval'].map(t=>'<th>'+vtEsc(vtI18n.text(t))+'</th>').join('')+'</tr></thead><tbody>';
    for(const f of visibleFindings){
      // Only link the primary installation; a multisite row ID may refer to another blog.
      let edit='';if(!r.orphan&&f.table===r.prefix+'posts'&&Number.isInteger(f.id)&&f.id>0)edit='post.php?post='+f.id+'&action=edit';else if(!r.orphan&&f.table===r.prefix+'options')edit='options.php';
      if(!r.orphan&&f.table===r.prefix+'comments'&&Number.isInteger(f.id)&&f.id>0)edit='comment.php?action=editcomment&c='+f.id;if(!r.orphan&&f.table===r.prefix+'postmeta'&&Number(f.source?.post_id)>0)edit='post.php?post='+Number(f.source.post_id)+'&action=edit';
      let base='https://'+domain+'/wp-admin/';try{const u=new URL(r.siteurl);if(u.hostname.replace(/^www\./,'')===domain.replace(/^www\./,''))base='https://'+domain+u.pathname.replace(/\/$/,'')+'/wp-admin/';}catch{}
      const findingRow='<tr data-dbs-severity="'+vtEsc(f.sev||'review')+'"><td class="vt-dbs-checkcell vt-dbs-first"><div class="vt-dbs-first-in">'+dbsCommentCheckbox(r,f,domain)+'<div class="vt-dbs-first-body"><span class="vt-dbs-sev '+(dbsOnlineComments({findings:[f]})?'urgent':vtEsc(f.sev||'review'))+'">'+vtEsc(vtI18n.text(dbsOnlineComments({findings:[f]})?'Urgent: harmful comments online':{high:'High',medium:'Medium',low:'Low'}[f.sev]||'Review'))+'</span>'
        +((f.sigs||[]).length||f.listed?'<div class="vt-dbs-sigs">'+(f.sigs||[]).map(id=>vtEsc(vtI18n.text(DBS_SIGS[id]||id))).join('<br>')+dbsListedReasonsHTML(f.listed)+'</div>':'')
        +((f.hosts||[]).length?'<div class="vt-dbs-hosts">'+(f.hosts||[]).map(host=>'<span>'+vtEsc(host)+dbsListedBadge(host,dbsListedTuple(f.listed,host))+'</span>').join('')+'</div>':'')+'</div></div></td><td>'+dbsFindingSourceHTML(r,f,domain,base,edit)+'</td><td><code class="vt-dbs-excerpt">'+dbsExcerptHTML(f)+'</code>'+(f.decoded_emails?.length?'<div class="hint">'+vtEsc(vtI18n.text('Decoded email'))+': <code>'+f.decoded_emails.map(vtEsc).join(', ')+'</code></div>':'')+'</td><td class="vt-dbs-record-actions">'+dbsCommentStatus(f,r.orphan)+dbsPublicBadge(f,domain)+(f.source?'<p class="hint">'+vtEsc([f.source.post_type,f.source.post_status].filter(Boolean).join(' · '))+'</p>':'')+(f.approved?'<p class="good">'+vtEsc(vtI18n.text('Finding approved'))+(f.approval?' · '+vtEsc(f.approval.by||'')+' · '+vtEsc(new Date(f.approval.ts*1000).toLocaleString(vtI18n.language)):'')+'</p>':'')+(!r.orphan&&f.key&&f.can_approve?'<button type="button" class="vt-btn ghost vt-dbs-action" title="'+vtEsc(vtI18n.text(f.approved?'Undo approval':'Approve'))+'" data-domain="'+vtEsc(domain)+'" data-key="'+vtEsc(f.key)+'" data-fingerprint="'+vtEsc(f.fingerprint)+'" data-approved="'+(f.approved?'0':'1')+'" onclick="vtDbsApprove(this)">'+vtEsc(vtI18n.text(f.approved?'Revert':'Approve'))+'</button>':'')+(!r.orphan&&((f.table===r.prefix+'posts'&&Number.isInteger(f.id)&&f.id>0)||(f.table===r.prefix+'postmeta'&&Number(f.source?.post_id)>0))&&['post','page','reply','flamingo_inbound'].includes(f.source?.post_type)?' <button type="button" class="vt-btn danger vt-dbs-trash" data-domain="'+vtEsc(domain)+'" title="'+vtEsc(vtI18n.text(f.source?.post_type==='flamingo_inbound'?'Trash form submission':'Trash whole post/page'))+'" data-post-id="'+Number(f.table===r.prefix+'postmeta'?f.source.post_id:f.id)+'" onclick="vtDbsPostTrash(this)" '+(f.source?.post_status==='trash'?'disabled':'')+'>'+vtEsc(vtI18n.text('TRASH'))+'</button>':'')+(!r.orphan&&f.table===r.prefix+'options'&&Number.isInteger(f.id)&&f.id>0?' <button type="button" class="vt-btn danger vt-dbs-trash" data-domain="'+vtEsc(domain)+'" data-option-id="'+f.id+'" title="'+vtEsc(vtI18n.text('Delete entire setting; a private backup is saved. Plugin or theme behaviour may change.'))+'" onclick="vtDbsOptionDelete(this)">'+vtEsc(vtI18n.text('DELETE'))+'</button>':'')+(!r.orphan&&f.table===r.prefix+'comments'&&Number.isInteger(f.id)&&f.id>0&&String(f.source?.comment_approved)==='1'?' <button type="button" class="vt-btn vt-rescan" data-domain="'+vtEsc(domain)+'" title="'+vtEsc(vtI18n.text('Take this comment offline; it stays in WordPress as Pending'))+'" data-comment-id="'+Number(f.id)+'" onclick="vtDbsCommentUnapprove(this)">'+vtEsc(vtI18n.text('UNAPPROVE'))+'</button>':'')+(!r.orphan&&f.table===r.prefix+'comments'&&Number.isInteger(f.id)&&f.id>0?' <button type="button" class="vt-btn danger vt-dbs-trash" data-domain="'+vtEsc(domain)+'" title="'+vtEsc(vtI18n.text('Trash comment'))+'" data-comment-id="'+Number(f.id)+'" onclick="vtDbsCommentTrash(this)" '+(['trash','post-trashed'].includes(String(f.source?.comment_approved))?'disabled':'')+'>'+vtEsc(vtI18n.text('TRASH'))+'</button>':'')+'</td></tr>';
      if(f.approved){
        h+='<tr class="vt-dbs-approved-row"><td class="vt-dbs-checkcell">'+dbsCommentCheckbox(r,f,domain)+'</td><td colspan="3"><details class="vt-dbs-approved-comment"><summary><strong>✓ '+vtEsc(vtI18n.text('Finding approved'))+'</strong><span>'+vtEsc(dbsSummaryText(f.source?.post_title||f.ref||'#'+Number(f.id||0),60))+'</span>'+dbsCommentStatus(f,r.orphan)+'<span class="vt-dbs-approved-excerpt">'+vtEsc(dbsSummaryText(dbsPreviewText(f.excerpt),100))+'</span><span class="vt-dbs-approved-more">'+vtEsc(vtI18n.text('Details'))+'</span></summary><div class="vt-dbs-approved-body"><table class="vt-fs-tbl"><tbody>'+findingRow+'</tbody></table></div></details></td></tr>';
      }else h+=findingRow;
    }
    h+='</tbody></table></div>';h+=bulkHTML;
  }
  if(r.hosts?.length)h+='<h4>'+vtEsc(vtI18n.text('External script and iframe hosts'))+'</h4><div class="vt-dbs-hosts">'+r.hosts.map(x=>'<span class="'+(x.allowed?'':'bad')+'"><code>'+vtEsc(x.host)+'</code>'+dbsListedBadge(x.host,x.listed)+(x.allowed&&x.listed?.length?' <small>'+vtEsc(vtI18n.text('Allowlist wins'))+'</small>':'')+' × '+Number(x.count||0)+'</span>').join('')+'</div>';
  return '<div data-dbs-finding-scope data-domain="'+vtEsc(domain)+'">'+h+'</div>';
}
// The existing serial database queue and ownership-checked endpoint serve every account role.
function dbsScanWithSite(domain){
  if(typeof nativeScanWithSite==='function')nativeScanWithSite(domain);
  if(!dbsEnabled||relSet.has(domain)||extSet.has(domain)||(!dbsWpSites.has(domain)&&!dbsSummary[domain]))return;
  if(dbsPending.has(domain)||dbsBackgroundJobs.has(domain))return;
  return dbsQueueWork(domain);
}
function dbScanCollHTML(domain){
  if(!dbsEnabled||relSet.has(domain)||extSet.has(domain)||(!dbsWpSites.has(domain)&&!dbsSummary[domain]))return '';
  const busy=dbsPending.get(domain),r=dbsSummary[domain],counts=r?.pending_counts||r?.counts||{},n=(counts.high||0)+(counts.medium||0);
  return '<details class="vt-collapsible vt-dbs-coll" data-domain="'+vtEsc(domain)+'" '+(dbsCollOpen[domain]?'open':'')+' ontoggle="vtDbsCollToggle(this.dataset.domain,this.open)"><summary>'+vtEsc(vtI18n.text('Database Scanner'))+vtReviewCount(n)+'</summary><section class="vt-sc-widget"><header class="vt-sc-panel-head"><h4>'+vtEsc(vtI18n.text('Database scan'))+'</h4><button type="button" class="vt-btn '+(r?'vt-rescan':'primary')+' vt-scan-action" aria-busy="'+!!busy+'" data-domain="'+vtEsc(domain)+'" onclick="vtDbsScan(this.dataset.domain)" '+(busy?'disabled':'')+'>'+(busy?'<span class="vt-spin"></span> '+vtEsc(vtI18n.text(busy==='public'?'Checking public pages…':busy==='running'?'Scanning…':'Queued')):vtEsc(vtI18n.text(r?'RESCAN':'Scan')))+'</button></header><div class="vt-sc-result">'+dbsResultBody(domain)+'</div></section></details>';
}
window.vtDbsCollToggle=function(domain,open){dbsCollOpen[domain]=open;if(open)dbsFetchResult(domain);};

function vtThreatDownloadsHTML(s){
  if(!s)return '<p class="hint">'+vtEsc(vtI18n.text('No download status available.'))+'</p>';
  const date=n=>n?vtEsc(new Date(Number(n)*1000).toLocaleString(vtI18n.language)):'—';
  const count=n=>Number.isFinite(n)?Number(n).toLocaleString(vtI18n.language):'—';
  const bytes=n=>Number.isFinite(n)?(n>=1048576?(n/1048576).toFixed(2)+' MiB':n>=1024?(n/1024).toFixed(1)+' KiB':n+' B'):'—';
  const field=(label,value)=>'<div><strong>'+vtEsc(vtI18n.text(label))+'</strong><br>'+value+'</div>';
  return '<h4>'+vtEsc(vtI18n.text('abuse.ch downloads on this server'))+'</h4><p class="hint">'+vtEsc(vtI18n.text('The key enables URLhaus access and optional ThreatFox access. These downloads contain threat indicators, not malware files or antivirus signatures.'))+'</p>'
    +'<div class="vt-dbs-hosts">'+field('Last successful download',date(s.updated))+field('Last attempt',date(s.attempted))+field('Next eligible update',date(s.next_attempt>3600?s.next_attempt:0))+field('Domains used for matching',count(s.count))+field('Local cache size',bytes(s.cache_bytes))+'</div>'
    +'<p class="hint">'+vtEsc(vtI18n.text('Version / snapshot ID (SHA-256)'))+': <code title="'+vtEsc(s.snapshot||'')+'">'+vtEsc(s.snapshot?s.snapshot.slice(0,16):'—')+'</code> · '+vtEsc(vtI18n.text('Live feeds, identified here by download time and content checksum.'))+'</p>'
    +'<div class="vt-tbl-wrap"><table class="vt-fs-tbl"><thead><tr>'+['Feed','Status','Downloaded records','Retained records','Unique domains','IP indicators','Download size'].map(x=>'<th>'+vtEsc(vtI18n.text(x))+'</th>').join('')+'</tr></thead><tbody>'
    +['urlhaus','threatfox'].map(key=>{const f=s.feeds?.[key]||{};return '<tr><td><strong>'+(key==='urlhaus'?'URLhaus':'ThreatFox')+'</strong> · '+vtEsc(f.format||'')+'<br><small>'+vtEsc(vtI18n.text(f.scope||''))+'</small>'+(f.sha256?'<br><code title="'+vtEsc(f.sha256)+'">'+vtEsc(f.sha256.slice(0,16))+'</code>':'')+'</td><td>'+vtEsc(vtI18n.text(f.enabled?'Enabled':'Disabled'))+'</td><td>'+count(f.records)+'</td><td>'+count(f.selected_records)+'</td><td>'+count(f.domains)+'</td><td>'+count(f.ips)+'</td><td>'+bytes(f.download_bytes)+'</td></tr>';}).join('')+'</tbody></table></div>'
    +'<p class="hint">'+vtEsc(vtI18n.text('Downloads are checked hourly. Missing size and record details appear after the next successful download. Feed counts can overlap; only domains are used for matching.'))+'</p>'
    +(s.error?'<p class="bad">'+vtEsc(s.error)+' · '+vtEsc(vtI18n.text('Previous successful download kept.'))+'</p>':'');
}
function vtThreatDownloadsRender(status){const el=document.getElementById('vt-abusech-downloads');if(el)el.innerHTML=vtThreatDownloadsHTML(status);}
window.vtThreatStatusRefresh=async function(button){
  button.disabled=true;const r=await vtFetch('?action=threat-hosts-status');button.disabled=false;
  if(r.status)vtThreatDownloadsRender(r.status);else vtToast(r.error||vtI18n.text('Request failed'),'error');
};

window.vtThreatKeyTest=async function(button){
  const status=document.getElementById('vt-abusech-test');button.disabled=true;status.textContent=vtI18n.text('Testing…');
  try{const data=await vtPostAct('threat-hosts-test',{key:document.getElementById('vt-abusech-key').value.trim()});status.textContent=data.ok?'OK':dbsText(data.error||'Request failed');status.className=data.ok?'good':'bad';}catch(e){status.textContent=vtI18n.text('Request failed');status.className='bad';}finally{button.disabled=false;}
};
function dbsThreatStatusRender(){const el=document.getElementById('vt-dbs-threat-status'),s=dbsThreatStatus;if(!el||!s)return;
  el.textContent=vtI18n.text('Malicious-host list')+': '+(!s.enabled?vtI18n.text('not configured — add an abuse.ch key in Settings'):s.error?dbsText(s.error)+(s.updated?' · '+vtI18n.text('Previous list kept'):''):s.updated?vtI18n.format('{count} hosts, updated {time} ({source})',{count:Number(s.count||0).toLocaleString(vtI18n.language),time:new Date(s.updated*1000).toLocaleTimeString(vtI18n.language,{hour:'2-digit',minute:'2-digit'}),source:s.source?.includes('threatfox')?'URLhaus + ThreatFox':'URLhaus'}):vtI18n.text('Waiting for the scheduled refresh'));
}
// Plesk can provide legacy enumerable Array helpers: never enumerate an empty JSON list as metadata.
function dbsListedEntries(value){
  if(!value||typeof value!=='object'||Array.isArray(value))return [];
  const entries=[];for(const host in value){if(!Object.prototype.hasOwnProperty.call(value,host))continue;const m=value[host];
    if(!m||typeof m!=='object'||Array.isArray(m)||!['urlhaus','threatfox'].includes(m.source)||typeof m.threat!=='string'||!m.threat.trim()||typeof m.first_seen!=='string'||!m.first_seen.trim())continue;
    entries.push({host,source:m.source,threat:m.threat,first_seen:m.first_seen});
  }return entries;
}
function dbsListedTuple(value,host){const m=dbsListedEntries(value).find(m=>m.host===host);return m?[m.source,m.threat,m.first_seen]:[];}
function dbsListedReasonsHTML(value){const seen=new Set();return dbsListedEntries(value).filter(m=>{const key=JSON.stringify([m.source,m.threat,m.first_seen]);if(seen.has(key))return false;seen.add(key);return true;}).map(m=>'<p class="hint">'+vtEsc(vtI18n.format('Listed by {source}: {threat} since {date}',{source:m.source==='threatfox'?'ThreatFox':'URLhaus',threat:m.threat,date:m.first_seen}))+'</p>').join('');}
function dbsListedBadge(host,listed){if(!Array.isArray(listed)||!['urlhaus','threatfox'].includes(listed[0])||typeof listed[1]!=='string'||!listed[1].trim()||typeof listed[2]!=='string'||!listed[2].trim())return '';const fox=listed[0]==='threatfox';return ' <a class="vt-dbs-listed" href="'+(fox?'https://threatfox.abuse.ch/browse.php?search=':'https://urlhaus.abuse.ch/browse.php?search=')+vtEsc(encodeURIComponent(host))+'" target="_blank" rel="noopener" title="'+vtEsc(String(listed[1]||'')+' · '+String(listed[2]||''))+'">'+(fox?'ThreatFox':'URLhaus')+'</a>';}
function dbsCategoryHTML(r){
  const groups=r?.categories||{},labels={keywords:'Keywords',scripts:'Scripts',links:'Links to review',phishing:'Phishing signals'};
  return '<div class="vt-dbs-categories">'+Object.entries(labels).map(([key,label])=>{const c=groups[key]||{},n=Number(c.total||0),unknown=Number(c.unknown||0),assessed=c.assessed??(key!=='phishing'||(r?.model_version||1)>=2),online=!assessed||unknown===n&&n>0?'—':Number(c.online||0);return '<div class="vt-dbs-category'+(c.online_unapproved?' bad':'')+'" title="'+vtEsc(assessed?vtI18n.format('{count} not checked or inconclusive',{count:unknown}):vtI18n.text('Rescan to include phishing-form checks'))+'"><span>'+vtEsc(vtI18n.text(label))+'</span><strong>'+(assessed?n:'—')+'</strong><span>'+vtEsc(vtI18n.text('Online'))+'</span><strong>'+online+(unknown&&online!=='—'?' ?':'')+'</strong>'+(c.approved?'<small class="good">'+vtEsc(vtI18n.text('Approved'))+' '+Number(c.approved)+'</small>':'')+'</div>';}).join('')+'</div>';
}
function dbsOwner(s){return s.owner_info||{c:s.owner||'',cl:s.owner||'',rl:'',r:'',ct:'client'};}
function dbsCustomerKey(s){const o=dbsOwner(s);return (o.rl||'-')+'|'+(o.cl||o.c||'');}
function dbsIsClosed(key){if((document.getElementById('vt-dbs-search')?.value||'').trim())return false;return dbsClosed.has(key)||(dbsCollapse&&key.startsWith('c:')&&!dbsManual.has(key));}
window.vtDbsCollapse=function(on){dbsCollapse=!!on;dbsManual.clear();dbsClosed.clear();dbsGroup='client';try{localStorage.setItem('vt_dbs_collapsed',on?'1':'0');localStorage.setItem('vt_dbs_group','client');}catch{}dbsRender();};
function dbsGroupHidden(s){return dbsGroup!=='none'&&(dbsIsClosed('r:'+(dbsOwner(s).rl||'-'))||dbsGroup==='client'&&dbsIsClosed('c:'+dbsCustomerKey(s)));}
window.vtDbsGroup=function(value){dbsGroup=value==='none'?'none':'client';try{localStorage.setItem('vt_dbs_group',value);}catch{}dbsRender();};
window.vtDbsGroupToggle=function(key){dbsArrowTurn('g:'+key,!dbsIsClosed(key));if(dbsIsClosed(key))dbsClosed.delete(key);else dbsClosed.add(key);dbsManual.add(key);dbsRender();};
window.vtDbsSort=function(key){if(dbsSort===key)dbsDirection*=-1;else{dbsSort=key;dbsDirection=key==='last'?-1:1;}dbsRender();};
function dbsGroupRows(items,row){
  if(dbsGroup==='none')return items.map(row).join('');
  const groups=new Map();for(const s of items){const o=dbsOwner(s),rk=o.rl||'-';if(!groups.has(rk))groups.set(rk,{owner:o,sites:[]});groups.get(rk).sites.push(s);}
  let h='';const header=(key,label,sites,kind)=>{const urgent=sites.filter(s=>dbsOnlineComments(dbsSummary[s.domain])>0).length,flagged=sites.filter(s=>['infected','suspicious'].includes(dbsEffectiveVerdict(dbsSummary[s.domain]))).length;return '<tr class="'+kind+'"><td colspan="5"><button type="button" class="vt-dbs-group-toggle" data-key="'+vtEsc(key)+'" onclick="vtDbsGroupToggle(this.dataset.key)" aria-expanded="'+!dbsIsClosed(key)+'">'+'<span class="vt-dbs-disclosure" data-arrow-key="'+vtEsc('g:'+key)+'" aria-hidden="true"></span>'+vtEsc(label)+' <span class="hint">('+sites.length+')</span>'+(flagged?' <span class="bad vt-dbs-group-flagged">· '+vtEsc(vtI18n.format('{count} flagged',{count:flagged}))+'</span>':'')+(urgent?' <span class="vt-dbs-group-alert" title="'+vtEsc(vtI18n.text('Harmful comments confirmed online'))+'">⚠ '+vtEsc(vtI18n.format('Urgent sites: {count}',{count:urgent}))+'</span>':'')+'</button></td></tr>';};
  for(const [rk,g] of [...groups].sort((a,b)=>(a[1].owner.r||'').localeCompare(b[1].owner.r||''))){const key='r:'+rk;h+=header(key,g.owner.r||vtI18n.text('Customers of the administrator'),g.sites,'vt-grp-r');if(dbsIsClosed(key))continue;const cs=new Map();for(const s of g.sites){const ck=dbsCustomerKey(s);if(!cs.has(ck))cs.set(ck,[]);cs.get(ck).push(s);}for(const [ck,sites] of [...cs].sort((a,b)=>(dbsOwner(a[1][0]).c||'').localeCompare(dbsOwner(b[1][0]).c||''))){const key='c:'+ck;h+=header(key,dbsOwner(sites[0]).c||vtI18n.text('Customer'),sites,'vt-grp-c');if(!dbsIsClosed(key))h+=sites.map(row).join('');}}
  return h;
}
function dbsPublicBadge(f,domain){const p=f.public||{};if(f.approved&&(!p.state||p.state==='not_checked'))return '';const labels={online:'Online',not_public:'Not normally public',not_observed:'Not observed',unknown:'Inconclusive',not_checked:'Not checked'};const label=vtI18n.text(labels[p.state]||'Not checked'),title=vtEsc(vtI18n.text(p.reason||'Public pages have not been checked'));let h='<span class="vt-sh-pill '+(p.state==='online'?(f.approved?'good':'bad'):'')+'" title="'+title+'">'+vtEsc(label)+'</span>';if(p.url&&/^https?:\/\//i.test(p.url)){try{const u=new URL(p.url);if(!u.username&&!u.password&&u.hostname.replace(/^www\./,'')===domain.replace(/^www\./,''))h='<a href="'+vtEsc(u.href)+'" target="_blank" rel="noopener">'+h+' ↗</a>';}catch{}}if(p.checked_at)h+='<small class="hint"> '+vtEsc(new Date(p.checked_at*1000).toLocaleString(vtI18n.language))+'</small>';return h;}
window.vtDbsApprove=async function(button){
  const domain=button.dataset.domain;button.disabled=true;
  const data=await vtPostAct('db-content-approve',{domain,key:button.dataset.key,fingerprint:button.dataset.fingerprint,approved:button.dataset.approved});
  if(data.result){dbsResults[domain]=data.result;dbsSummary[domain]=data.result;dbsUpdateBadges();dbsRender();if(fsOpen[domain]==='vt')vtFsRefresh(domain);}else{vtToast(data.error||vtI18n.text('Request failed'),'error');button.disabled=false;}
};
function dbsSelectableKey(r,f){
  if(r.orphan||!Number.isInteger(f.id)||f.id<1)return null;
  if(f.table===r.prefix+'comments'&&!['trash','post-trashed'].includes(String(f.source?.comment_approved)))return f.id;
  if(f.table===r.prefix+'posts'&&f.source?.post_type==='reply'&&f.source?.post_status!=='trash')return 'reply:'+f.id;
  if(f.source?.post_type==='flamingo_inbound'&&f.source?.post_status!=='trash'){const id=f.table===r.prefix+'posts'?f.id:f.table===r.prefix+'postmeta'?Number(f.source?.post_id):0;if(Number.isInteger(id)&&id>0)return 'post:'+id;}
  if(f.key&&f.fingerprint&&f.can_approve)return 'finding:'+f.key;
  return null;
}
function dbsSelectionValue(value){return /^\d+$/.test(value)?Number(value):value;}
function dbsBulkSelectableKeys(r,domain){
  const approved=new Set((r?.findings||[]).filter(f=>f.approved).map(f=>dbsSelectableKey(r,f)).filter(k=>k!==null));
  return new Set(dbsVisibleFindings(r,domain).filter(f=>!f.approved).map(f=>dbsSelectableKey(r,f)).filter(k=>k!==null&&!approved.has(k)));
}
function dbsSelectedApprovable(domain){const r=dbsResults[domain],selected=dbsCommentSelection(domain);return (r?.findings||[]).filter(f=>!f.approved&&f.can_approve&&f.key&&f.fingerprint&&selected.has(dbsSelectableKey(r,f)));}
function dbsSelectedTrashCount(domain){return [...dbsCommentSelection(domain)].filter(k=>typeof k==='number'||k.startsWith('reply:')||k.startsWith('post:')).length;}
function dbsCommentSelection(domain){if(!dbsSelectedComments.has(domain))dbsSelectedComments.set(domain,new Set());return dbsSelectedComments.get(domain);}
function dbsCommentCheckbox(r,f,domain){
  const key=dbsSelectableKey(r,f);if(key===null)return '';
  return '<label class="vt-dbs-select-label" onclick="event.stopPropagation()"><input type="checkbox" class="vt-dbs-comment-select" data-dbs-comment="'+key+'" data-domain="'+vtEsc(domain)+'" aria-label="'+vtEsc(vtI18n.text('Select finding'))+' '+f.id+'" onclick="event.stopPropagation()" onchange="vtDbsCommentSelect(this)" '+(dbsCommentSelection(domain).has(key)?'checked':'')+'></label>';
}
function dbsSyncCommentSelection(domain){
  const selected=dbsCommentSelection(domain),r=dbsResults[domain],available=new Set(dbsVisibleFindings(r,domain).map(f=>dbsSelectableKey(r,f)).filter(k=>k!==null)),bulkAvailable=dbsBulkSelectableKeys(r,domain);
  for(const key of selected)if(!available.has(key))selected.delete(key);
  document.querySelectorAll('[data-dbs-comment]').forEach(x=>{if(x.dataset.domain===domain){const key=dbsSelectionValue(x.dataset.dbsComment);x.checked=selected.has(key);}});
  document.querySelectorAll('[data-dbs-select-all]').forEach(x=>{if(x.dataset.domain===domain){x.checked=bulkAvailable.size>0&&[...bulkAvailable].every(k=>selected.has(k));x.indeterminate=selected.size>0&&!x.checked;}});
  document.querySelectorAll('[data-dbs-approve-selected]').forEach(x=>{if(x.dataset.domain===domain)x.disabled=!dbsSelectedApprovable(domain).length;});
  document.querySelectorAll('[data-dbs-trash-selected]').forEach(x=>{if(x.dataset.domain===domain){const count=dbsSelectedTrashCount(domain);x.disabled=!count;x.textContent=vtI18n.text('TRASH')+' ('+count+')';}});
}
window.vtDbsApproveSelected=async function(button){
  const domain=button.dataset.domain,selectedKeys=[...dbsCommentSelection(domain)],findings=dbsSelectedApprovable(domain).slice(0,200);if(!findings.length)return;
  button.disabled=true;
  try{const items=Object.fromEntries(findings.map(f=>[f.key,f.fingerprint])),data=await vtPostAct('db-content-approve',{domain,items:JSON.stringify(items),approved:'1'});
    if(!data.result)throw new Error(data.error||vtI18n.text('Request failed'));
    for(const key of selectedKeys)dbsCommentSelection(domain).delete(key);
    dbsResults[domain]=data.result;dbsSummary[domain]=data.result;dbsUpdateBadges();dbsRender();if(fsOpen[domain]==='vt')vtFsRefresh(domain);
    vtToast(vtI18n.format('Findings approved: {count}',{count:data.approved??findings.length}));
  }catch(e){vtToast(e.message,'error');}
  finally{button.disabled=false;dbsSyncCommentSelection(domain);}
};
window.vtDbsCommentSelect=function(input){const selected=dbsCommentSelection(input.dataset.domain),key=dbsSelectionValue(input.dataset.dbsComment);if(input.checked)selected.add(key);else selected.delete(key);dbsSyncCommentSelection(input.dataset.domain);};
window.vtDbsSelectAllComments=function(input){const domain=input.dataset.domain,selected=dbsCommentSelection(domain),r=dbsResults[domain];selected.clear();if(input.checked)for(const key of dbsBulkSelectableKeys(r,domain))selected.add(key);dbsSyncCommentSelection(domain);};
function dbsTrashExpected(domain,ids,kind){const out={},r=dbsResults[domain];for(const id of ids){const f=(r?.findings||[]).find(f=>(kind==='option'?(f.id===id&&f.table===r.prefix+'options'):(kind==='post'?((f.id===id&&f.table===r.prefix+'posts')||(Number(f.source?.post_id)===id&&f.table===r.prefix+'postmeta')):(f.id===id&&f.table===r.prefix+'comments')))&&f.key&&f.fingerprint);if(f)out[f.key]=f.fingerprint;}return out;}
window.vtDbsOptionDelete=button=>dbsTrashNow(button,button.dataset.domain,[Number(button.dataset.optionId)],'option');
window.vtDbsCommentTrash=button=>dbsTrashNow(button,button.dataset.domain,[Number(button.dataset.commentId)],'comment');
// Unapprove: WordPress "hold" takes an approved comment offline without deleting it (Approve in WordPress restores it)
window.vtDbsCommentUnapprove=button=>dbsTrashNow(button,button.dataset.domain,[Number(button.dataset.commentId)],'comment','unapprove');
window.vtDbsPostTrash=button=>dbsTrashNow(button,button.dataset.domain,[Number(button.dataset.postId)],'post');
window.vtDbsTrashSelected=async function(button){
  const domain=button.dataset.domain,keys=[...dbsCommentSelection(domain)],comments=keys.filter(k=>typeof k==='number'),replies=[...new Set(keys.filter(k=>typeof k==='string'&&(k.startsWith('reply:')||k.startsWith('post:'))).map(k=>Number(k.slice(k.indexOf(':')+1))))];
  if(comments.length)await dbsTrashNow(button,domain,comments,'comment');
  if(replies.length)await dbsTrashNow(button,domain,replies,'post');
};
function dbsTrashNow(button,domain,ids,kind,op){
  button.disabled=true;const before=dbsTrashChains.get(domain)||Promise.resolve(),task=before.catch(()=>{}).then(()=>dbsTrashRun(button,domain,ids,kind,op));dbsTrashChains.set(domain,task);task.finally(()=>{if(dbsTrashChains.get(domain)===task)dbsTrashChains.delete(domain);});return task;
}
async function dbsTrashRun(button,domain,ids,kind,op){
  const operation=kind==='option'?'delete-option':(op==='unapprove'?'unapprove':'trash');
  if(!ids.length)return {changed:0,error:''};button.disabled=true;let changed=0,error='';
  try{
    for(let i=0,chunk=kind==='post'?1:100;i<ids.length;i+=chunk){
      const part=ids.slice(i,i+chunk),params={domain,stage:'preview',operation,direct:'1',expected:JSON.stringify(dbsTrashExpected(domain,part,kind))};
      if(button.dataset?.dbsAutomatic==='1')params.automatic='1';
      if(kind==='option')params.option_id=part[0];else if(kind==='post')params.post_id=part[0];else params.comment_ids=part.join(',');
      const prepared=await vtPostAct('db-content-cleanup',params);
      if(!prepared.preview)throw new Error(prepared.error||vtI18n.text('Request failed'));
      if(!prepared.preview.items.length)throw new Error(vtI18n.text('No eligible items selected'));
      const data=await vtPostAct('db-content-cleanup',{domain,stage:'apply',operation,token:prepared.preview.token,ids:prepared.preview.items.map(x=>x.id).join(',')});
      const done=data.changed||[];changed+=done.length;for(const id of done){if(kind==='post'){dbsCommentSelection(domain).delete('reply:'+Number(id));dbsCommentSelection(domain).delete('post:'+Number(id));}else dbsCommentSelection(domain).delete(Number(id));}
      if(data.result){dbsResults[domain]=data.result;dbsSummary[domain]=data.result;}
      if(data.error)throw new Error(data.error);
    }
  }catch(e){error=e.message;}
  finally{dbsUpdateBadges();dbsRender();if(fsOpen[domain]==='vt')vtFsRefresh(domain);button.disabled=false;dbsSyncCommentSelection(domain);}
  if(!button.dataset?.dbsQuiet){if(error)vtToast(error,'error');else vtToast(vtI18n.format(kind==='option'?'Settings deleted: {count}':(operation==='unapprove'?'Unapproved: {count}':'Moved to Trash: {count}'),{count:changed}));}
  return {changed,error};
}

window.vtDbsPublic=window.vtDbsScan;

function fsGet(d,id){return scans[d]?.[id]||null;}
function fsBusy(d,id){return ['running','queued'].includes(fsGet(d,id)?.status);}
function fsName(id){if(id==='native')return vtI18n.text('Stingy File scanner');return scanners.find(x=>x.id===id)?.name||id;}
/** Small mark on a site's Details button: a file scan is running, or found infected files */
function fsMarkHTML(domain){
  if(!scanners.length) return '';
  if(scanners.some(sc=>fsBusy(domain,sc.id))) return ' <span class="vt-spin"></span>';
  const n=scanners.filter(sc=>sc.id!=='imunify').reduce((t,sc)=>{const r=fsGet(domain,sc.id);return t+(r?.status==='done'?(r.infected||0):0);},0);
  return n?vtI18n.literal(' <span class="vt-fs-n" title="Infected files found by the file scanners">')+n+'</span>':'';
}
function fsToolsHTML(domain){
  if(!scanners.length||relSet.has(domain)||extSet.has(domain)) return '';
  const off=scanners.find(sc=>sc.disabled);
  return vtI18n.literal('<div class="vt-fs-tools"><span>Check the files on the server <span class="hint">(for further investigation; starts only when you click)</span></span>')+fsBarHTML(domain)
    +(off?'<span class="hint">'+vtEsc(off.message||'')+'</span>':'')+'</div>';
}
function scanActionHTML(handler,busy,label){
  const again=['Scan again','Refresh findings','Resume'].includes(label);if(label==='Scan again')label='RESCAN';
  return '<button type="button" class="vt-btn '+(again?'vt-rescan':'primary')+' vt-scan-action" aria-busy="'+!!busy+'" '+(busy?'disabled ':'')+'onclick="'+handler+'">'+(busy?'<span class="vt-spin" aria-hidden="true"></span> ':'')+vtEsc(vtI18n.text(busy?'Scanning…':label))+'</button>';
}
function fsScannerWidgetHTML(domain,sc){
  const e=vtEsca(domain),id=sc.id,r=fsGet(domain,id);
  let control=sc.disabled?'<span class="hint">'+vtEsc(sc.message||'')+'</span>'+(sc.can_enable&&scIsAdmin?' <button type="button" class="vt-btn sm" onclick="vtEnableSiteScanner(\''+e+'\',\''+id+'\')">'+vtEsc(vtI18n.text('Enable scanner'))+'</button>':''):scanActionHTML('vtFsScan(\''+e+'\',\''+id+'\')',fsBusy(domain,id),sc.instant?'Refresh findings':r?'Scan again':'Start scan');
  if(id==='native'&&r?.resume_available&&!fsBusy(domain,id))control+=scanActionHTML('vtFsScan(\''+e+'\',\'native\',false,true)',false,'Resume');
  if(!sc.instant&&fsBusy(domain,id))control+='<button type="button" class="vt-btn ghost" onclick="vtFsStop(\''+e+'\',\''+id+'\',this)">'+vtEsc(vtI18n.text('Stop'))+'</button>';
  return '<section class="vt-sc-widget" data-scanner="'+vtEsc(id)+'"><header class="vt-sc-panel-head"><h4>'+vtBrandIco(id)+vtEsc(vtI18n.text(sc.label||sc.name||'File scanner'))+(id==='native'?wpReviewPill(r?.review_count||0):'')+'</h4><div class="vt-sc-widget-controls">'+control+'</div></header><div data-scanner-result class="vt-sc-result'+(r&&['running','queued'].includes(r.status)?' busy':'')+'">'+(sc.disabled?'':fsResultHTML(domain,id,true))+'</div></section>';
}
function fsScanCollHTML(domain){
  if(relSet.has(domain)||extSet.has(domain))return '';
  const e=vtEsca(domain),isOpen=!!fsScanCollOpen[domain],native=scanners.find(sc=>sc.id==='native');
  return '<details class="vt-collapsible"'+(isOpen?' open':'')+' ontoggle="vtFsScanCollToggle(this,\''+e+'\')"><summary>'+vtEsc(vtI18n.text('File Scanner'))+vtReviewCount(scanners.reduce((n,sc)=>n+Number(fsGet(domain,sc.id)?.infected||0)+(sc.id==='native'?Number(fsGet(domain,sc.id)?.review_count||0):0),0)+(wpReviewSummary[domain]?.count||wpReviewCount(wpReviewResults[domain])))+'</summary><div class="vt-sc-widgets"><div class="vt-sc-native-column">'+wpReviewHTML(domain)+(native?fsScannerWidgetHTML(domain,native):'')+'</div>'+scanners.filter(sc=>sc.id!=='native').map(sc=>fsScannerWidgetHTML(domain,sc)).join('')+'</div></details>';
}

function fsBarHTML(domain){
  if(!scanners.length) return '';
  const e=vtEsca(domain);
  return '<span class="vt-scanbar">'+scanners.map(sc=>{
    if(sc.disabled) return '<button type="button" class="vt-sbtn" disabled title="'+vtEsc(sc.message||'')+'">'+vtEsc(sc.label||vtI18n.literal('Scan'))+'</button>';
    const r=fsGet(domain,sc.id);
    let mark='';
    if(fsBusy(domain,sc.id)) mark='<span class="vt-spin"></span>';
    else if(r?.status==='done') mark=r.infected?'<span class="n">'+r.infected+'</span>':'<span class="ok">✓</span>';
    else if(r) mark='<span style="color:var(--red)">!</span>';
    const open=fsOpen[domain]===sc.id;
    return '<button type="button" class="vt-sbtn'+(open?' open':'')+'" title="'+(sc.instant?'Show the results of Imunify\'s own scans of this site':'Scan the files of this site with '+vtEsc(sc.name))+'" onclick="vtFsClick(\''+e+'\',\''+sc.id+'\')">'+vtBrandIco(sc.id,'vt-brand-ico-btn')+vtEsc(sc.label||sc.name)+mark+'</button>';
  }).join('')+'</span>';
}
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
window.vtPnStyleUi=function(sel){ sel.dataset.v=sel.value; };
window.vtPanelTest=async function(btn,kind){
  btn.disabled=true;
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  const category=document.querySelector('.vt-pn-style[data-k="'+kind+'"]')?.value||'';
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
const wpReviewResults={},wpReviewBusy=new Set(),wpReviewProgress={},wpReviewSummary={},wpReviewSeenJobs=new Set();
function wpReviewCount(r){return r?.pending_count??Math.max(0,(r?.audit?.findings?.length||0)+(Number(r?.core?.counts?.changed)||0)+(Number(r?.core?.counts?.missing)||0)-[...(r?.audit?.findings||[]),...(r?.core?.findings||[])].filter(f=>f.approved).length);}
function wpReviewPill(n){return n?'<span class="vt-review-circle" title="'+vtEsc(vtI18n.text('Review'))+'">'+Number(n)+'</span>':'';}
function wpReviewSnapshot(r){return {count:wpReviewCount(r),state:r?.audit?.state==='not_applicable'?'not_applicable':wpReviewCount(r)?'suspicious':r?.audit?.state==='complete'&&r?.core?.state==='complete'?'clean':'review',checked_at:Number(r?.checked_at||r?.core?.checked_at||r?.audit?.checked_at)||0};}
function wpReviewConfirmed(domain,r){
  if(!r||typeof scans==='undefined'||typeof fsFull==='undefined')return false;
  const files=new Set([...(r.audit?.findings||[]),...(r.core?.findings||[])].map(f=>f.file)),at=Number(r.checked_at||r.core?.checked_at||r.audit?.checked_at)||0;
  return Object.entries(scans[domain]||{}).some(([id,av])=>av.status==='done'&&Number(av.infected)>0&&at&&Number(av.finished)>=at-300&&(fsFull[domain+'|'+id]?.found||[]).some(f=>files.has(f.file)&&!f.handled&&f.signature&&!/(?:^|[.:/])(?:heur|heuristic|heuristics|pua|pup)(?:[.:/]|$)/i.test(f.signature)&&(typeof faHandledOf!=='function'||!faHandledOf(domain,f.file))));
}
function wpReviewRowBadge(domain){
  const r=wpReviewResults[domain],saved=r?wpReviewSnapshot(r):wpReviewSummary[domain],busy=wpReviewBusy.has(domain);
  if(saved?.state==='not_applicable'||(!saved&&!busy&&(typeof dbsWpSites==='undefined'||!dbsWpSites.has(domain))))return '';
  const n=Number(saved?.count)||0,state=busy?'unchecked':wpReviewConfirmed(domain,r)?'infected':n?'suspicious':saved?.state==='clean'?'clean':'unchecked';
  const label=busy?'Scanning…':!saved?'Not scanned':{infected:'Infected',suspicious:'Suspicious',clean:'Clean',unchecked:'Partial coverage'}[state];
  const dot={infected:'dot-r',suspicious:'dot-y',clean:'dot-g'}[state];
  return '<button class="vt-dbs-dashboard" type="button" title="'+vtEsc(vtI18n.text('WordPress file review'))+'" onclick="event.stopPropagation();vtWhyClick(\''+vtEsca(domain)+'\')"><b>WordPress</b><span class="vt-badge '+state+'">'+(busy?'<span class="vt-spin"></span>':dot?'<span class="vt-dot '+dot+'"></span>':'')+vtEsc(vtI18n.text(label))+'</span>'+vtReviewCount(n)+'</button>';
}
function wpReviewProgressHTML(domain){
  const p=wpReviewProgress[domain]||{},pct=p.total?Math.min(100,Math.round(p.done/p.total*100)):null;
  return '<p>'+vtEsc(vtI18n.text(p.phase||'Checking WordPress files…'))+(p.total?' · '+Number(p.done)+' / '+Number(p.total):'')+'</p>'+(pct===null?'<div class="vt-fs-bar"></div>':'<div class="vt-fs-prog" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'+pct+'"><div style="width:'+pct+'%"></div></div>');
}
function wpReviewHTML(domain){
  if(wpReviewResults[domain]?.audit?.state==='not_applicable'||wpReviewSummary[domain]?.state==='not_applicable')return '';
  if(typeof dbsWpSites!=='undefined'&&!dbsWpSites.has(domain)&&!wpReviewResults[domain]&&!wpReviewSummary[domain]&&!(typeof websiteFrameworks!=='undefined'&&websiteFrameworks[domain]?.framework_id==='wordpress'))return '';
  const busy=wpReviewBusy.has(domain),r=wpReviewResults[domain],n=wpReviewCount(r)||wpReviewSummary[domain]?.count||0;
  let h='<section class="vt-wp-panel"><header><img src="'+vtEsc(FRAMEWORK_ASSET_BASE)+'/images/wordpress-shield.svg" width="32" height="36" alt=""><strong>'+vtEsc(vtI18n.text('WordPress file review'))+'</strong>'+wpReviewPill(n)+scanActionHTML('vtWpReview(\''+vtEsca(domain)+'\')',busy,r||wpReviewSummary[domain]?'Scan again':'Scan')+'</header><div data-wp-progress="'+vtEsc(domain)+'">'+(busy?wpReviewProgressHTML(domain):'')+'</div>';
  if(r?.audit?.state==='not_applicable')h+='<p>'+vtEsc(vtI18n.text('No conventional WordPress installation was found at this document root.'))+'</p>';
  return h+(r?wpPersistenceHTML(r.audit,domain)+wpCoreIntegrityHTML(r.core,domain):'<div class="vt-wp-audit"><strong>'+vtEsc(vtI18n.text('WordPress startup and uploads check'))+'</strong><p class="hint">'+vtEsc(vtI18n.text(busy?'Scanning…':'Not scanned'))+'</p></div><div class="vt-wp-audit"><strong>'+vtEsc(vtI18n.text('WordPress core integrity'))+'</strong><p class="hint">'+vtEsc(vtI18n.text(busy?'Scanning…':'Not scanned'))+'</p></div>')+'</section>';
}
async function wpReviewLoad(domain){
  if(wpReviewBusy.has(domain)||wpReviewResults[domain])return;
  const r=await vtPostAct('wordpress-review',{domain,op:'status'}).catch(()=>null);
  if(r?.job&&['running','queued'].includes(r.job.state))vtWpReview(domain,r.job);
  if(r?.result){wpReviewResults[domain]=r.result;wpReviewSummary[domain]=wpReviewSnapshot(r.result);vtFsRefresh(domain);}
}
window.vtWpReview=async function(domain,existing=null){
  if(wpReviewBusy.has(domain))return;
  wpReviewBusy.add(domain);delete wpReviewProgress[domain];
  const job=addFsJob(domain,'wordpress-review');job.label=vtI18n.text('WordPress files and integrity scan');job.indet=true;
  if(existing?.source==='cron')job.label+=' · CRON';
  job.msg=vtI18n.text('Checking WordPress files…');renderQueue();vtFsRefresh(domain);
  let polling=false,expectedJob=null,expectedCreated=0,resolveJob,rejectJob;
  const completion=new Promise((resolve,reject)=>{resolveJob=resolve;rejectJob=reject;});
  const timer=setInterval(async()=>{
    if(polling||!wpReviewBusy.has(domain))return;polling=true;
    try{const r=await vtPostAct('wordpress-review',{domain,op:'status'});const p=r?.progress;
      if(expectedJob&&r?.error)rejectJob(new Error(vtI18n.text(r.error)));
      if(expectedJob&&r?.job&&r.job.job!==expectedJob){expectedJob=r.job.job;expectedCreated=Number(r.job.created)||expectedCreated;wpReviewSeenJobs.add(expectedJob);}
      if(expectedJob&&!r?.job){if(r?.result?.ok&&Number(r.result.checked_at)>=expectedCreated)resolveJob(r.result);else if(Date.now()/1000-expectedCreated>600)rejectJob(new Error(vtI18n.text('WordPress review unavailable')));}
      if(expectedJob&&r?.job?.job===expectedJob){
        if(r.job.state==='done'&&r.result?.ok)resolveJob(r.result);
        else if(r.job.state==='failed')rejectJob(new Error(vtI18n.text('WordPress review unavailable')));
        if(r.job.state==='queued'){job.state='queued';job.msg=vtI18n.text('Queued');renderQueue();}
      }
      if(p?.state==='running'&&r?.job?.state!=='queued'){
        wpReviewProgress[domain]=p;job.state='running';job.progress=p;job.indet=!p.total;job.pct=p.total?Math.round(p.done/p.total*100):null;
        job.msg=vtI18n.text(p.phase)+(p.total?' · '+p.done+' / '+p.total:'');renderQueue();
        if(!document.hidden)document.querySelectorAll('[data-wp-progress]').forEach(el=>{if(el.dataset.wpProgress===domain)el.innerHTML=wpReviewProgressHTML(domain);});
      }
    }catch{}finally{polling=false;}
  },1000);
  try{
    let r=existing?{ok:true,job:existing}:await vtPostAct('wordpress-review',{domain},30000);
    if(r?.job){expectedJob=r.job.job;expectedCreated=Number(r.job.created)||Math.floor(Date.now()/1000);wpReviewSeenJobs.add(expectedJob);r=await completion;}
    if(!r?.ok)throw new Error(r?.error||vtI18n.text('Request failed'));
    wpReviewResults[domain]=r;const n=wpReviewCount(r);wpReviewSummary[domain]=wpReviewSnapshot(r);job.reviewCount=n;job.stats=vtI18n.format('{files} files checked · {core} core files compared',{files:Number(r.audit?.files)||0,core:(Number(r.core?.counts?.matched)||0)+(Number(r.core?.counts?.changed)||0)});
    updateFsJob(domain,'wordpress-review','done',null,vtI18n.text('WordPress file review complete')+(n?' · '+vtI18n.text('Review')+': '+n:''));
  }catch(e){updateFsJob(domain,'wordpress-review','failed',null,e.message);vtToast(e.message,'error');}
  finally{clearInterval(timer);wpReviewBusy.delete(domain);vtFsRefresh(domain);}
};
function wpReviewSyncSummaries(list){
  for(const [domain,s] of Object.entries(list||{})){
    if(wpReviewBusy.has(domain)||Number(s.checked_at)<Number(wpReviewSummary[domain]?.checked_at||0)||(Number(s.checked_at)===Number(wpReviewSummary[domain]?.checked_at||0)&&Number(s.count)===Number(wpReviewSummary[domain]?.count)&&s.state===wpReviewSummary[domain]?.state))continue;
    wpReviewSummary[domain]=s;delete wpReviewResults[domain];vtFsRefresh(domain);
    if(typeof fsOpen!=='undefined'&&fsOpen[domain]==='vt')wpReviewLoad(domain);
  }
}
function wpReviewSyncJobs(list){
  for(const j of list||[]){
    if(!['queued','running','done','failed'].includes(j.state)||wpReviewSeenJobs.has(j.job)||wpReviewBusy.has(j.domain))continue;
    wpReviewSeenJobs.add(j.job);vtWpReview(j.domain,j);
  }
}
const wpCoreRepairBusy=new Set();
window.vtWpCoreRepair=async function(domain){
  if(!scIsAdmin||wpCoreRepairBusy.has(domain))return;
  wpCoreRepairBusy.add(domain);vtFsRefresh(domain);
  let modal=null;
  try{
    const plan=await vtPostAct('wordpress-core-repair',{domain,op:'plan'},180000);
    if(!plan?.ok)throw new Error(vtI18n.text(plan?.error||'Core restoration unavailable'));
    modal=document.createElement('dialog');modal.className='vt-core-repair-dialog';let applying=false;
    const title=document.createElement('h3');title.textContent=vtI18n.format('Restore WordPress {version} ({locale})',{version:plan.version,locale:plan.locale});modal.append(title);
    const note=document.createElement('p');note.textContent=vtI18n.text('Original core files are backed up first. Plugins, themes, uploads and wp-config.php are excluded.');modal.append(note);
    const limit=document.createElement('p');limit.textContent=vtI18n.text('Select up to 100 core files.');modal.append(limit);
    const list=document.createElement('div'),choices=[];modal.append(list);
    for(const [i,f] of (plan.files||[]).entries()){
      const label=document.createElement('label'),input=document.createElement('input'),name=document.createElement('code');input.type='checkbox';input.checked=i<100;input.value=f.file;name.textContent=f.file;label.append(input,name);list.append(label);choices.push(input);
    }
    const result=document.createElement('p');result.setAttribute('role','status');modal.append(result);
    const footer=document.createElement('footer'),cancel=document.createElement('button'),apply=document.createElement('button');cancel.type=apply.type='button';cancel.className='vt-btn ghost';apply.className='vt-btn primary vt-scan-action';cancel.textContent=vtI18n.text('Cancel');apply.textContent=vtI18n.text('Restore selected files');footer.append(cancel,apply);modal.append(footer);
    const validate=()=>{const n=choices.filter(x=>x.checked).length;apply.disabled=applying||n<1||n>100;};for(const input of choices)input.onchange=validate;validate();
    cancel.onclick=()=>modal.close();modal.addEventListener('cancel',e=>{if(applying)e.preventDefault();});
    modal.addEventListener('close',()=>{wpCoreRepairBusy.delete(domain);modal.remove();vtFsRefresh(domain);},{once:true});document.body.append(modal);modal.showModal();
    apply.onclick=async()=>{
      if(applying)return;applying=true;validate();cancel.disabled=true;for(const c of choices)c.disabled=true;
      apply.setAttribute('aria-busy','true');apply.innerHTML='<span class="vt-spin" aria-hidden="true"></span> '+vtEsc(vtI18n.text('Restoring official core files…'));
      const job=addFsJob(domain,'wordpress-core-restore');job.label=vtI18n.text('Restoring official core files…');job.indet=true;renderQueue();
      try{
        const r=await vtPostAct('wordpress-core-repair',{domain,op:'apply',token:plan.token,files:JSON.stringify(choices.filter(x=>x.checked).map(x=>x.value))},180000);
        if(!r?.ok){result.textContent=vtI18n.text(r?.error||'Core restoration unavailable')+(r?.backup?' '+vtI18n.format('Backup: {backup}',{backup:r.backup}):'')+(r?.rollback_complete===false?' '+vtI18n.text('Automatic rollback incomplete. Keep the backup and check the site.'):'');updateFsJob(domain,'wordpress-core-restore','failed',null,result.textContent);}
        else{result.textContent=vtI18n.format('{count} core files restored. Backup: {backup}.',{count:r.restored,backup:r.backup});updateFsJob(domain,'wordpress-core-restore','done',null,result.textContent);vtWpReview(domain,r.job||null);}
      }catch(e){result.textContent=e.message;updateFsJob(domain,'wordpress-core-restore','failed',null,e.message);}
      finally{applying=false;apply.disabled=true;apply.removeAttribute('aria-busy');apply.textContent=vtI18n.text('Restore selected files');cancel.disabled=false;cancel.textContent=vtI18n.text('Close');}
    };
  }catch(e){if(!modal){wpCoreRepairBusy.delete(domain);vtFsRefresh(domain);}vtToast(e.message,'error');}
};
// Uploads only: a media or upload file with PHP in it has no legitimate use; startup and core files stay manual
function wpQuarantineButton(domain,f){
  if(!domain||f.approved||f.native||typeof scIsAdmin==='undefined'||!scIsAdmin||!/^[a-f0-9]{64}$/.test(f.sha256||'')||!/^wp-content\/uploads\//.test(f.file||''))return '';
  return ' <button type="button" class="vt-btn sm danger" data-domain="'+vtEsc(domain)+'" data-file="'+vtEsc(f.file)+'" data-sha="'+vtEsc(f.sha256)+'" title="'+vtEsc(vtI18n.text('Remove this file from the website? A private quarantine copy is kept so you can restore it. Removing a legitimate file can affect the site.'))+'" onclick="event.stopPropagation();vtWpQuarantine(this)">'+vtEsc(vtI18n.text('Quarantine'))+'</button>';
}
window.vtWpQuarantine=async function(button){
  if(button.dataset.busy)return;
  if(!button.dataset.armed){button.dataset.armed='1';button.textContent=vtI18n.text('Confirm quarantine');setTimeout(()=>{if(button.isConnected&&!button.dataset.busy){delete button.dataset.armed;button.textContent=vtI18n.text('Quarantine');}},5000);return;}
  button.dataset.busy='1';button.disabled=true;const domain=button.dataset.domain;
  const data=await faPost({op:'quarantine',domain,file:button.dataset.file,expected:button.dataset.sha}).catch(()=>null);
  if(data?.ok){if(data.handled)handled[domain]=data.handled;vtToast(vtI18n.text('File removed from the website. Restore is available under quarantined files.'),'success');vtLoadSiteHist(domain);vtWpReview(domain);}
  else{vtToast(vtI18n.text(data?.error||'Request failed'),'error');delete button.dataset.busy;delete button.dataset.armed;button.disabled=false;button.textContent=vtI18n.text('Quarantine');}
};
function wpApprovalButton(domain,f){
  if(!f.approval_key)return '';
  return '<button type="button" class="vt-btn sm" data-domain="'+vtEsc(domain)+'" data-key="'+vtEsc(f.approval_key)+'" data-approved="'+(f.approved?'0':'1')+'" onclick="event.stopPropagation();'+(f.native?'vtNativeApprove':'vtWpApprove')+'(this)">'+vtEsc(vtI18n.text(f.approved?'Undo approval':'Approve'))+'</button>';
}
window.vtWpApprove=async function(button){
  button.disabled=true;const domain=button.dataset.domain;
  try{const r=await vtPostAct('wordpress-review',{domain,op:'approve',key:button.dataset.key,approved:button.dataset.approved});if(!r?.result?.ok)throw new Error(r?.error||vtI18n.text('Could not save'));wpPreviewDismiss();wpReviewResults[domain]=r.result;wpReviewSummary[domain]=wpReviewSnapshot(r.result);vtFsRefresh(domain);}catch(e){button.disabled=false;vtToast(e.message,'error');}
};
const nativeSeenJobs=new Set();
function nativeSyncJobs(list){
  list=list||[];
  nativeQueueOrder=list.filter(j=>j.state==='queued').map(j=>j.domain);
  const label=item=>vtI18n.text('Stingy File scanner')+(item.source==='cron'?' · CRON':'');
  const listed=new Set(list.filter(j=>['queued','running'].includes(j.state)).map(j=>j.domain));
  // Waiting and running scans come from the server's queue, wherever they were started (a site, Tools → Virus scanner, CRON)
  for(const item of list){
    if(!['queued','running'].includes(item.state))continue;
    let job=getFsJob(item.domain,'native');
    if(!job){job=addFsJob(item.domain,'native');job.state=item.state;}
    job.label=label(item);job.queueJob=item.job;
    if(item.state==='running'){if(job.state!=='running'){job.state='running';job.startedAt=(item.started||0)*1000||Date.now();}vtFsPoll(item.domain,'native');}
    else if(job.state!=='queued'&&!fsPolling.has(item.domain+'|native'))job.state='queued';
  }
  // Removed from the queue (Stop, or removed elsewhere) while it still waited here
  for(const j of fsJobs)if(j.scanner==='native'&&j.state==='queued'&&!j.endedAt&&!listed.has(j.domain)&&j.queueJob){j.state='cancelled';j.endedAt=Date.now();}
  // Finished jobs: show the result once
  for(const item of list){
    if(['queued','running'].includes(item.state)||nativeSeenJobs.has(item.job)||fsGet(item.domain,'native')?.scan_id===item.job)continue;
    nativeSeenJobs.add(item.job);
    if(fsPolling.has(item.domain+'|native'))continue; // its poll reports the result
    const open=getFsJob(item.domain,'native');if(!open&&Date.now()-(item.started||item.created||0)*1000>3600000)continue; // old history: not worth a request
    (async()=>{
      const r=await vtFetch('?action=file-result&scanner=native&domain='+encodeURIComponent(item.domain)).catch(()=>null);if(!r?.result)return;
      (scans[item.domain]=scans[item.domain]||{}).native=r.result;
      let job=getFsJob(item.domain,'native');if(!job)job=addFsJob(item.domain,'native');job.label=label(item);
      if(['running','queued'].includes(r.result.status)){updateFsJob(item.domain,'native',r.result.status,null,'',r.result);vtFsPoll(item.domain,'native');}
      else{fsFull[item.domain+'|native']=r.result;updateFsJob(item.domain,'native',r.result.status==='done'?'done':r.result.status==='stopped'?'cancelled':'failed',r.result,vtI18n.text(r.result.message||''),null);}
      vtFsRefresh(item.domain);
    })();
  }
  if(listed.size)startServerQueuePoll();
  renderQueue();
}
function nativeScanWithSite(domain){
  if(relSet.has(domain)||extSet.has(domain)||!scanners.some(sc=>sc.id==='native')||fsBusy(domain,'native'))return;
  vtFsScan(domain,'native',true).catch(()=>{});
}
function nativeInfectedPill(domain){
  const r=fsGet(domain,'native'),n=Number(r?.review_count)||0;if(!n)return '';
  return '<div><button type="button" class="vt-fs-badge" onclick="event.stopPropagation();vtFsClick(\''+vtEsca(domain)+'\',\'native\')" title="'+vtEsc(vtI18n.text('Stingy File scanner'))+'">'+vtEsc(n)+' '+vtEsc(vtI18n.text('Infected files'))+'</button></div>';
}
function nativeDashboardBadge(domain){
  const r=fsGet(domain,'native');if(!r||relSet.has(domain)||extSet.has(domain))return '';
  const n=Number(r.review_count)||0,busy=fsBusy(domain,'native'),state=n?'infected':busy?'unchecked':r.status==='done'&&r.native_state==='complete'?'clean':'unchecked';
  return '<button type="button" class="vt-dbs-dashboard" onclick="event.stopPropagation();vtFsClick(\''+vtEsca(domain)+'\',\'native\')"><b>'+vtEsc(vtI18n.text('Infected files'))+'</b><span class="vt-badge '+state+'">'+(busy?'<span class="vt-spin"></span>':'')+vtEsc(vtI18n.text(n?'Infected':busy?'Scanning…':state==='clean'?'Clean':r.status==='stopped'?'Scan stopped by user':'Partial coverage'))+'</span>'+vtReviewCount(n)+'</button>';
}
window.vtNativeApprove=async function(button){
  button.disabled=true;const domain=button.dataset.domain;
  try{const r=await vtPostAct('file-native-approve',{domain,scanner:'native',key:button.dataset.key,approved:button.dataset.approved});if(!r?.ok)throw new Error(r?.error||vtI18n.text('Could not save'));wpPreviewDismiss();(scans[domain]=scans[domain]||{}).native=r.result;fsFull[domain+'|native']=r.result;vtFsRefresh(domain);}catch(e){button.disabled=false;vtToast(e.message,'error');}
};
function vtFileSize(n){n=Number(n)||0;return n<1024?n+' B':(n/1024).toLocaleString(vtI18n.language,{maximumFractionDigits:n<10240?1:0})+' KB';}
const NATIVE_RULE_LABEL={'abusech-reference':'abuse.ch-listed script destination','encoded-php-execution':'Encoded PHP execution','image-cloaked-php':'PHP code hidden behind an image header','image-as-php':'Image or downloaded page saved as a PHP file (no PHP code)','maldet-hash':'Known malware file (Maldet)','maldet-hex':'Maldet signature match','clamav-hash':'Known malware file (ClamAV hash database)','encoded-hidden-iframe':'Encoded hidden iframe'};
// Move the file to quarantine (restorable); next to CLEAN for repairable injections
function nativeQuarantineButton(domain,f){
  if(f.approved||typeof scIsAdmin==='undefined'||!scIsAdmin||f.handled||f.action)return ''; // every finding: quarantine is restorable
  return ' <button type="button" class="vt-btn sm danger" data-domain="'+vtEsc(domain)+'" data-file="'+vtEsc(f.file)+'" title="'+vtEsc(vtI18n.text('Remove this file from the website? A private quarantine copy is kept so you can restore it. Removing a legitimate file can affect the site.'))+'" onclick="event.stopPropagation();vtNativeQuarantine(this)">'+vtEsc(vtI18n.text('Quarantine'))+'</button>';
}
window.vtNativeQuarantine=async function(button){
  if(button.dataset.busy)return;
  if(!button.dataset.armed){button.dataset.armed='1';button.textContent=vtI18n.text('Confirm quarantine');setTimeout(()=>{if(button.isConnected&&!button.dataset.busy){delete button.dataset.armed;button.textContent=vtI18n.text('Quarantine');}},5000);return;}
  button.dataset.busy='1';button.disabled=true;const domain=button.dataset.domain;wpPreviewDismiss();
  const data=await faPost({op:'quarantine',domain,file:button.dataset.file}).catch(()=>null);
  if(data?.ok){if(data.handled)handled[domain]=data.handled;vtToast(vtI18n.text('File removed from the website. Restore is available under quarantined files.'),'success');vtLoadSiteHist(domain);await vtFsScan(domain,'native',true);}
  else{vtToast(vtI18n.text(data?.error||'Request failed'),'error');delete button.dataset.busy;delete button.dataset.armed;button.disabled=false;button.textContent=vtI18n.text('Quarantine');}
};
function nativeCleanButton(domain,f){
  if(f.approved||!f.repairable||!/\.php[0-9]?$/i.test(f.file||''))return '';
  return ' <button type="button" class="vt-btn sm primary" data-domain="'+vtEsc(domain)+'" data-file="'+vtEsc(f.file)+'" onclick="event.stopPropagation();vtNativeClean(this)">'+vtEsc(vtI18n.text('CLEAN'))+'</button>';
}
window.vtNativeClean=async function(button){
  const domain=button.dataset.domain;button.disabled=true;button.setAttribute('aria-busy','true');button.innerHTML='<span class="vt-spin"></span> '+vtEsc(vtI18n.text('Cleaning…'));wpPreviewDismiss();
  try{const r=await vtPostAct('file-native-clean',{domain,scanner:'native',file:button.dataset.file});if(!r?.ok)throw new Error(vtI18n.text(r?.error||'File cleaning unavailable'));vtToast(vtI18n.text('File cleaned; backup saved. Rescanning…'),'success');await vtFsScan(domain,'native',true);}
  catch(e){button.disabled=false;button.removeAttribute('aria-busy');button.textContent=vtI18n.text('CLEAN');vtToast(e.message,'error');}
};
function wpPreviewRowAttrs(domain,f){
  return domain&&f.sha256?' onmouseenter="vtWpPreviewHover(this.querySelector(\'code[data-file]\'))" onmouseleave="vtWpPreviewLeave()"':'';
}
function wpPreviewButton(domain,f,label=null){
  const code='<code class="vt-wp-audit-hash'+(label===null?'':' vt-wp-preview-file')+'"'+(domain&&f.sha256?' tabindex="0" aria-haspopup="dialog" data-domain="'+vtEsc(domain)+'" data-file="'+vtEsc(f.file||'')+'"'+(f.native?' data-scanner="native"':'')+' onfocus="vtWpPreviewHover(this,true)" onblur="vtWpPreviewLeave()" onmousedown="event.preventDefault()" onclick="vtWpPreview(this)"':'')+'>'+vtEsc(label===null?(f.sha256||'—'):label)+'</code>';
  return code;
}
let wpPreviewTimer=null,wpPreviewCloseTimer=null,wpPreviewDialog=null,wpPreviewGeneration=0,wpPreviewTarget='';
function wpPreviewPosition(modal,code){
  const row=code.closest?.('tr'),r=(row||code).getBoundingClientRect?.();if(!r)return;
  const gap=18,margin=16,maxWidth=Math.min(560,window.innerWidth-40),height=modal.getBoundingClientRect().height;
  const right=window.innerWidth-r.right-gap-margin,left=r.left-gap-margin;
  let side='right',width=maxWidth,x,y,limit='75vh';
  if(right>=Math.min(280,maxWidth)){width=Math.min(maxWidth,right);x=r.right+gap;}
  else if(left>=Math.min(280,maxWidth)){side='left';width=Math.min(maxWidth,left);x=r.left-gap-width;}
  else{side='below';x=Math.max(margin,Math.min(r.left||margin,window.innerWidth-width-margin));}
  if(side==='below'){
    const bottom=r.bottom??r.top+r.height,below=window.innerHeight-bottom-gap-12,above=r.top-gap-12;
    const space=Math.max(40,Math.max(below,above));limit=space+'px';
    y=below>=above?bottom+gap:Math.max(12,r.top-gap-Math.min(height,space));
  }else y=Math.max(12,Math.min(r.top,window.innerHeight-height-12));
  modal.setAttribute?.('data-side',side);modal.style.width=width+'px';modal.style.left=x+'px';modal.style.top=y+'px';modal.style.setProperty('--wp-preview-max-height',limit);
  modal.style.setProperty('--wp-arrow-y',Math.max(20,Math.min(height-20,r.top+r.height/2-y))+'px');
}

function wpPreviewDismiss(){
  clearTimeout(wpPreviewTimer);clearTimeout(wpPreviewCloseTimer);wpPreviewGeneration++;wpPreviewTarget='';
  if(wpPreviewDialog){wpPreviewDialog.close();wpPreviewDialog.remove();wpPreviewDialog=null;}
}
document.addEventListener('click',e=>{if(wpPreviewDialog&&!wpPreviewDialog.contains(e.target)&&e.target.closest?.('tr button,tr a,.vt-fa-row button'))wpPreviewDismiss();},true);
setInterval(()=>{if(wpPreviewDialog&&wpPreviewTarget&&![...document.querySelectorAll('code[data-file]')].some(c=>c.dataset.domain+'|'+c.dataset.file===wpPreviewTarget))wpPreviewDismiss();},500);
window.vtWpPreviewLeave=function(){clearTimeout(wpPreviewTimer);clearTimeout(wpPreviewCloseTimer);wpPreviewCloseTimer=setTimeout(wpPreviewDismiss,600);};
window.vtWpPreviewHover=function(code,immediate=false){
  clearTimeout(wpPreviewTimer);clearTimeout(wpPreviewCloseTimer);
  if(wpPreviewDialog&&wpPreviewTarget===code.dataset.domain+'|'+code.dataset.file)return;
  wpPreviewTimer=setTimeout(()=>vtWpPreview(code),immediate?0:250);
};
window.vtWpPreview=async function(code){
  clearTimeout(wpPreviewTimer);clearTimeout(wpPreviewCloseTimer);
  const target=code.dataset.domain+'|'+code.dataset.file;
  if(wpPreviewDialog&&wpPreviewTarget===target)return;
  wpPreviewDismiss();wpPreviewTarget=target;const generation=wpPreviewGeneration;
  const modal=document.createElement('dialog');modal.className='vt-wp-preview';wpPreviewDialog=modal;const content=document.createElement('div');content.className='vt-wp-preview-content';modal.append(content);
  const head=document.createElement('h3');head.textContent=code.dataset.file;content.append(head);
  const note=document.createElement('p');note.textContent=vtI18n.text('Safe preview: website code is never executed.');content.append(note);
  const body=document.createElement('div');body.textContent=vtI18n.text('Loading…');content.append(body);
  const close=document.createElement('button');close.type='button';close.className='vt-btn';close.textContent=vtI18n.text('Close');close.onclick=wpPreviewDismiss;content.append(close);
  modal.onmouseenter=()=>clearTimeout(wpPreviewCloseTimer);modal.onmouseleave=()=>vtWpPreviewLeave();
  modal.onfocusin=()=>clearTimeout(wpPreviewCloseTimer);modal.onfocusout=()=>vtWpPreviewLeave();
  const escape=e=>{if(e.key==='Escape')wpPreviewDismiss();};document.addEventListener('keydown',escape);
  modal.addEventListener('close',()=>document.removeEventListener('keydown',escape),{once:true});
  document.body.append(modal);modal.show();wpPreviewPosition(modal,code);
  try{
    const r=await vtPostAct(code.dataset.scanner==='native'?'file-preview':'wordpress-review',{domain:code.dataset.domain,scanner:code.dataset.scanner,op:'preview',file:code.dataset.file});
    if(generation!==wpPreviewGeneration)return;
    if(!r?.ok)throw new Error(vtI18n.text(r?.error||'Preview unavailable'));
    body.textContent='';
    if(r.decoded){const heading=document.createElement('strong');heading.textContent=vtI18n.text('Decoded payload');const decoded=document.createElement('pre');decoded.textContent=r.decoded;body.append(heading,decoded);}
    const markers=Array.isArray(r.markers)?r.markers:[];
    const picture=r.image&&/^data:image\/(png|jpeg|gif|webp);base64,[A-Za-z0-9+/=]+$/.test(r.image);
    const imageView=document.createElement('div'),textView=document.createElement('div');imageView.id='wp-preview-image-'+generation;textView.id='wp-preview-text-'+generation;imageView.setAttribute('role','tabpanel');textView.setAttribute('role','tabpanel');
    if(picture){const img=document.createElement('img');img.src=r.image;img.alt=r.file;img.onload=()=>{if(generation===wpPreviewGeneration)wpPreviewPosition(modal,code);};imageView.append(img);}
    if(r.image_error){const warning=document.createElement('p');warning.textContent=vtI18n.text(r.image_error);imageView.append(warning);}
    if(r.configuration_preview){const info=document.createElement('p');info.textContent=vtI18n.text('Configuration preview: only startup directives and script filenames are shown. Other values and directories are hidden.');textView.append(info);}
    if(markers.length){
      const explain=document.createElement('p');explain.textContent=vtI18n.text('A PHP marker alone is not proof of executable code. Random compressed image bytes can contain the same sequence.');textView.append(explain);
      for(const m of markers){
        const label=document.createElement('p');label.textContent=vtI18n.format('Marker at byte {offset} (counting from zero)',{offset:Number(m.offset)});textView.append(label);
        const pre=document.createElement('pre'),mark=document.createElement('mark');mark.textContent=m.marker||'';
        pre.append(document.createTextNode(m.before||''),mark,document.createTextNode(m.after||''));textView.append(pre);
      }
    }
    if(typeof r.text==='string'){const pre=document.createElement('pre');pre.textContent=r.configuration_preview?r.text.replaceAll('[hidden]','['+vtI18n.text('Hidden')+']'):r.text;textView.append(pre);}
    if(picture||r.image_error){
      const tabs=document.createElement('div');tabs.className='vt-wp-preview-tabs';tabs.setAttribute('role','tablist');
      const imageTab=document.createElement('button'),textTab=document.createElement('button');
      const select=showImage=>{imageView.hidden=!showImage;textView.hidden=showImage;imageTab.setAttribute('aria-selected',String(showImage));textTab.setAttribute('aria-selected',String(!showImage));imageTab.tabIndex=showImage?0:-1;textTab.tabIndex=showImage?-1:0;wpPreviewPosition(modal,code);};
      for(const [button,label,showImage] of [[imageTab,'Image',true],[textTab,'Text / markers',false]]){button.type='button';button.className='vt-btn ghost';button.textContent=vtI18n.text(label);button.setAttribute('role','tab');button.id=(showImage?'wp-image-tab-':'wp-text-tab-')+generation;button.setAttribute('aria-controls',showImage?imageView.id:textView.id);(showImage?imageView:textView).setAttribute('aria-labelledby',button.id);button.onclick=()=>select(showImage);button.onkeydown=e=>{if(['ArrowLeft','ArrowRight','Home','End'].includes(e.key)){e.preventDefault();const choose=e.key==='Home'?true:e.key==='End'?false:!showImage;select(choose);(choose?imageTab:textTab).focus();}};tabs.append(button);}
      body.append(tabs,imageView,textView);select(!!picture);
    }else body.append(textView);
    if(scIsAdmin&&code.dataset.scanner!=='native'){
      const actions=document.createElement('div'),remove=document.createElement('button');actions.className='vt-wp-preview-actions';remove.type='button';remove.className='vt-btn danger';remove.textContent=vtI18n.text('Delete file');actions.append(remove);content.append(actions);
      if(!r.delete_allowed||!/^[a-f0-9]{64}$/.test(r.sha256||'')){
        remove.disabled=true;remove.title=vtI18n.text('Core and startup files cannot be deleted here. Use core restoration or review them manually.');
      }else{
        let pinned=false,busy=false;modal.onmouseleave=()=>{if(!pinned)vtWpPreviewLeave();};modal.onfocusout=()=>{if(!pinned)vtWpPreviewLeave();};
        remove.onclick=()=>{
          if(busy)return;pinned=true;clearTimeout(wpPreviewCloseTimer);remove.hidden=true;
          const note=document.createElement('p'),confirm=document.createElement('button'),cancel=document.createElement('button');
          note.textContent=vtI18n.text('Remove this file from the website? A private quarantine copy is kept so you can restore it. Removing a legitimate file can affect the site.');
          confirm.type=cancel.type='button';confirm.className='vt-btn danger';cancel.className='vt-btn';confirm.textContent=vtI18n.text('Delete file');cancel.textContent=vtI18n.text('Cancel');actions.append(note,confirm,cancel);
          cancel.onclick=()=>{note.remove();confirm.remove();cancel.remove();remove.hidden=false;pinned=false;};
          confirm.onclick=async()=>{
            if(busy)return;busy=true;confirm.disabled=true;cancel.disabled=true;close.disabled=true;
            const data=await faPost({op:'quarantine',domain:code.dataset.domain,file:code.dataset.file,expected:r.sha256});
            if(data.ok){if(data.handled)handled[code.dataset.domain]=data.handled;wpPreviewDismiss();vtToast(vtI18n.text('File removed from the website. Restore is available under quarantined files.'));vtLoadSiteHist(code.dataset.domain);vtWpReview(code.dataset.domain);}
            else{note.textContent=vtI18n.text(data.error||'Request failed');busy=false;confirm.disabled=false;cancel.disabled=false;close.disabled=false;}
          };
          wpPreviewPosition(modal,code);
        };
      }
    }
    wpPreviewPosition(modal,code);

  }catch(e){if(generation===wpPreviewGeneration)body.textContent=e.message;}
};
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
  h+=extNoteHTML(domain)+faHandledHTML(domain);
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
        +'<li>'+vtI18n.text("<strong>Clean the site first.</strong> Use the file scanner section above to find infected files. Update WordPress, plugins and themes, remove plugins you don't use, change all passwords (admin, FTP/SFTP, database, hosting) and remove admin users you don't know. Otherwise the site is infected again soon and the vendors list it again.")+'</li>'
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
  h+='</details>'+fsScanCollHTML(domain)+dbScanCollHTML(domain);
  const rid2=rid(domain);
  h+='<details class="vt-collapsible"'+(logSecOpen[domain]===true?' open':'')+' ontoggle="vtLogSecToggle(this,\''+e+'\')">'
    +vtI18n.literal('<summary>Access log security scan')
    +' <span style="font-weight:400;color:var(--muted)" id="vtls-sum-'+rid2+'">'+vtReviewCount(vtLogSecReviewCount(logSecData[domain]))+'</span>'
    +'</summary>'
    +'<div id="vtls-'+rid2+'">'+vtLogSecHTML(domain)+'</div>'
    +'</details>';
  h+=vtWpUsersHTML(domain);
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
  if(!relSet.has(tr.dataset.domain)) vtWhyClick(tr.dataset.domain);
});
window.vtWhyClick=function(domain){
  wpReviewLoad(domain);
  if(fsOpen[domain]==='vt'){vtFsClose(domain);return;}
  logSecOpen[domain]=false;
  vtDashCloseOthers(domain);
  fsOpen[domain]='vt';vtFocusState().dash=domain;vtRouteSite=domain;vtRouteSync(); fsSlidePending.add(domain); vtFsRefresh(domain); vtFocusSet('dash',domain); vtLoadSiteHist(domain); vtAvastLive(domain); vtGsbLive(domain); vtFaLoad(domain);
  if(scSeesAccounts) vtWpUsersLoad(domain);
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
      if(el){el.innerHTML=vtSiteHistHTML(domain);vtGeoFill(el);}
      if(fsOpen[domain]==='vt')vtFsRefresh(domain);
    }
  });siteHistPending.set(domain,task);return task;
};
let avChecking={};
/** Google Safe Browsing as its own vendor row in the details: official API, checked live and every night */
let gsbChecking={};
// ── Access log security stats (logsec) ───────────────────────────────────
const logSecData={}, logSecOpen={}, logSecListOpen={},logSecProgress={},logSecPeriods=new Map();
const logSecMeterSeen=new WeakSet();
function vtLogSecProgressBody(domain){
  const j=logSecProgress[domain],p=j?.progress||{phase:'discover',percent:0};
  const labels={discover:'Finding access log files',logs:'Reading access log files',firewall:'Checking firewall status',mail:'Checking mail activity',records:'Reading stored security records',wordfence:'Checking Wordfence login records',comments:'Counting stored comments and spam',whmcs:'Checking WHMCS login records',complete:'Completed',error:'Error'};
  const pct=Math.max(0,Math.min(100,Number(p.percent)||0)),num=n=>Number(n||0).toLocaleString(vtI18n.language),meta=[];
  if(p.period_seconds||j?.period)meta.push(vtLogPeriodLabel(p.period_seconds||j.period));
  if(p.bytes&&!p.bytes_total)meta.push((Number(p.bytes)/1048576).toFixed(1)+' MB');
  if(p.sites_total)meta.push(vtI18n.format('Websites: {done} / {total}',{done:num(p.sites_done),total:num(p.sites_total)}));
  if(p.files_total)meta.push(vtI18n.format('Log files: {done} / {total}',{done:num(p.files_done),total:num(p.files_total)}));
  if(p.lines!==undefined)meta.push(vtI18n.format('Lines read: {count}',{count:num(p.lines)}));
  if(p.requests!==undefined)meta.push(vtI18n.format('Requests in selected period: {count}',{count:num(p.requests)}));
  if(p.failed!==undefined)meta.push(vtI18n.format('Failed-login signals: {count}',{count:num(p.failed)}));
  if(p.bytes_total)meta.push((Number(p.bytes||0)/1048576).toFixed(1)+' / '+(Number(p.bytes_total)/1048576).toFixed(1)+' MB');
  const site=p.domain||(j?.logsummary?'':domain),framework=p.framework||(websiteFrameworks[site]?.framework_name)||vtI18n.text('Unknown');
  const context=site?'<div class="vt-dbs-progress-meta"><strong>'+vtEsc(site)+'</strong> · '+vtEsc(framework)+'</div>':'';
  return context+'<div class="vt-dbs-progress-head"><strong>'+vtEsc(vtI18n.text(labels[p.phase]||labels.discover))+'</strong><span>'+Math.round(pct)+'%</span></div><div class="vt-dbs-progress-track" role="progressbar" aria-label="'+vtEsc(vtI18n.text('Access log security scan'))+'" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'+Math.round(pct)+'"><div class="vt-dbs-progress-fill" style="width:'+pct+'%"></div></div>'+(p.file?'<div class="hint"><code>'+vtEsc(p.file)+'</code></div>':'')+'<div class="vt-dbs-progress-meta">'+meta.map(vtEsc).join(' · ')+'</div><p class="hint">'+vtEsc(vtI18n.text(p.measurement==='files'?'Stage progress is based on completed log files. Login signals are not confirmed attacks.':'Stage progress; log reading is measured by bytes. Login signals are not confirmed attacks.'))+'</p>';
}
function vtLogSecProgressHTML(domain){return '<div class="vt-dbs-progress" data-ls-progress-domain="'+vtEsc(domain)+'">'+vtLogSecProgressBody(domain)+'</div>';}
async function vtPollLogSecProgress(j){
  if(j.endedAt||logSecProgress[j.domain]!==j)return;
  if(document.visibilityState!=='hidden'&&(logSecOpen[j.domain]||!queueDismissed)){
    try{const r=await vtFetch(j.logsummary?'?action=log-summary-progress&progress_id='+j.job:'?action=site-log-sec-progress&domain='+encodeURIComponent(j.domain)+'&progress_id='+j.job);if(!j.endedAt&&logSecProgress[j.domain]===j&&r.progress){
      j.progress=r.progress;
      if(document.visibilityState!=='hidden')document.querySelectorAll('[data-ls-progress-domain]').forEach(node=>{if(node.dataset.lsProgressDomain!==j.domain)return;if(node.closest('#vt-queue')?queueDismissed:!logSecOpen[j.domain])return;node.innerHTML=vtLogSecProgressBody(j.domain);});
    }}catch{}
  }
  if(!j.endedAt&&logSecProgress[j.domain]===j)j.progressTimer=setTimeout(()=>vtPollLogSecProgress(j),1000);
}

window.vtLogSecListToggle=function(el,domain,list){if(el.isConnected===false)return;(logSecListOpen[domain]??={})[list]=el.open;};
// Needle-only hover: one spring per instrument, no persistent animation loop when settled.
let vtGaugeActive=null;
const vtGaugeStates=new WeakMap();
function vtGaugePoint(svg,event){
  const matrix=svg.getScreenCTM?.();if(!matrix)return null;
  const point=svg.createSVGPoint();point.x=event.clientX;point.y=event.clientY;
  try{return point.matrixTransform(matrix.inverse());}catch{return null;}
}
function vtGaugeInside(state,point){
  if(!point)return false;
  const a=state.angle*Math.PI/180,dx=point.x-110,dy=point.y-110;
  const x=dx*Math.cos(a)+dy*Math.sin(a),y=-dx*Math.sin(a)+dy*Math.cos(a);
  return state.side==='front'?x>=-91&&x<=-8&&Math.abs(y)<=12:x>=8&&x<=42&&Math.abs(y)<=13;
}
function vtGaugeAngle(point,side,current){
  let angle=Math.atan2(point.y-110,point.x-110)*180/Math.PI+(side==='front'?180:0);
  angle+=Math.round((current-angle)/360)*360;
  return Math.max(-45,Math.min(225,angle));
}
function vtGaugePaint(state){state.needle.style.transform='rotate('+state.angle+'deg)';}
function vtGaugeEndReturn(state,now){
  const motion=state.endReturn;if(motion.at===null)motion.at=now;
  const t=(now-motion.at)/1000,inward=state.rest===-45?1:-1;
  if(t<0.42){const u=t/0.42;state.angle=motion.from+(state.rest-motion.from)*u*u;return false;}
  let after=t-0.42;
  for(const [duration,scale]of [[0.24,1],[0.18,0.32],[0.14,0.09]]){
    if(after<duration){const u=after/duration;state.angle=state.rest+inward*motion.bounce*scale*4*u*(1-u);return false;}after-=duration;
  }
  state.angle=state.rest;state.velocity=0;state.endReturn=null;state.time=null;return true;
}
function vtGaugeSpring(state){
  if(state.frame)return;
  const frame=now=>{
    state.frame=0;
    if(!state.needle.isConnected||document.visibilityState==='hidden'){
      if(vtGaugeActive===state)vtGaugeActive=null;
      state.angle=state.rest;state.velocity=0;state.following=false;vtGaugePaint(state);return;
    }
    if(!state.following&&state.endReturn){const done=vtGaugeEndReturn(state,now);vtGaugePaint(state);if(!done)state.frame=requestAnimationFrame(frame);return;}
    let elapsed=Math.min(1/30,Math.max(1/240,(now-(state.time??now-16))/1000));state.time=now;
    const target=state.following?state.target:state.rest,k=state.following?900:150,damping=state.following?52:9;
    while(elapsed>0){const dt=Math.min(elapsed,1/120);state.velocity+=((target-state.angle)*k-state.velocity*damping)*dt;state.angle+=state.velocity*dt;elapsed-=dt;
      if(state.angle < -45||state.angle > 225){state.angle=Math.max(-45,Math.min(225,state.angle));state.velocity*=-0.2;}}
    vtGaugePaint(state);
    if(state.following&&!vtGaugeInside(state,state.point)){vtGaugeReturn();return;}
    if(Math.abs(target-state.angle)<0.025&&Math.abs(state.velocity)<0.08){state.angle=target;state.velocity=0;state.time=null;vtGaugePaint(state);return;}
    state.frame=requestAnimationFrame(frame);
  };
  state.frame=requestAnimationFrame(frame);
}
window.vtGaugeReturn=function(){
  const state=vtGaugeActive;vtGaugeActive=null;if(!state)return;
  state.following=false;state.time=null;
  state.endReturn=(state.rest===-45||state.rest===225)&&Math.abs(state.angle-state.rest)>0.05?{at:null,from:state.angle,bounce:Math.max(4,Math.min(12,Math.abs(state.angle-state.rest)*0.18))}:null;
  if(window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches){if(state.frame)cancelAnimationFrame(state.frame);state.frame=0;state.angle=state.rest;state.velocity=0;vtGaugePaint(state);return;}
  vtGaugeSpring(state);
};
window.vtGaugeFollow=function(event){
  if(event.pointerType&&event.pointerType!=='mouse')return;
  if(document.visibilityState==='hidden')return;
  let state=vtGaugeActive;
  if(state){
    const point=vtGaugePoint(state.svg,event);
    if(!vtGaugeInside(state,point)){vtGaugeReturn();return;}
    state.point=point;state.target=vtGaugeAngle(point,state.side,state.angle);
  }else{
    const hit=event.target.closest?.('[data-gauge-side]'),needle=hit?.closest('.vt-ls-needle-motion'),svg=needle?.ownerSVGElement;
    if(!svg||!needle)return;
    const reduced=window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
    if(needle.dataset.gaugeReady!=='1'&&!reduced){
      const animations=needle.getAnimations?.();if(!animations||animations.some(a=>a.playState!=='finished'))return;
    }
    const rest=parseFloat(needle.style.getPropertyValue('--needle-end'));if(!Number.isFinite(rest))return;
    state=vtGaugeStates.get(needle);
    if(!state){state={svg,needle,rest,angle:rest,velocity:0,frame:0,time:null};vtGaugeStates.set(needle,state);}
    state.side=hit.dataset.gaugeSide;const point=vtGaugePoint(svg,event);if(!vtGaugeInside(state,point))return;
    needle.dataset.gaugeReady='1';needle.style.animation='none';state.point=point;state.target=vtGaugeAngle(point,state.side,state.angle);state.following=true;state.endReturn=null;state.time=null;vtGaugeActive=state;
  }
  if(window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches){state.angle=state.target;state.velocity=0;vtGaugePaint(state);}else vtGaugeSpring(state);
};
document.addEventListener('animationend',event=>{if(event.target.matches?.('.vt-ls-needle-motion')&&event.animationName.startsWith('vtLs'))event.target.dataset.gaugeReady='1';});
document.addEventListener('pointerover',vtGaugeFollow);
document.addEventListener('pointermove',vtGaugeFollow);
document.addEventListener('pointerout',event=>{
  const state=vtGaugeActive;if(state&&(!state.svg.contains(event.relatedTarget)||!vtGaugeInside(state,vtGaugePoint(state.svg,event))))vtGaugeReturn();
});
document.addEventListener('pointercancel',()=>vtGaugeReturn());
document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden')vtGaugeReturn();});
window.addEventListener('blur',()=>vtGaugeReturn());
function vtLsMeter(value,total,gaugeLabel,meterSub=null,dailyLogins=false,animate=true){
  if(dailyLogins) total=44;
  const available=value!=null&&total!=null&&Number.isFinite(Number(value))&&Number.isFinite(Number(total))&&Number(total)>0;
  const rawPct=available?Math.max(0,Number(value)/Number(total)*100):0;
  const pct=Math.min(rawPct,100), cx=110,cy=110,ro=73,ri=64;
  const interactive=available||(value!=null&&total!=null&&Number(value)===0&&Number(total)===0);
  const needleEnd=-45+pct*2.7, zero=interactive&&pct===0;
  const bounce=zero?6:Math.min(7,pct*2.7*.08);
  // At either end stop, accelerate into the stop and rebound inward.
  const openingAnimation=pct===0||pct===100?'vtLsNeedleEndStop':'vtLsEaseOutElastic';
  const needleStyle=interactive?` class="vt-ls-needle vt-ls-needle-motion" data-gauge-ready="${animate?0:1}" style="--needle-animation:${openingAnimation};--needle-easing:linear;--needle-duration:${pct===0||pct===100?.95:2.3}s;--needle-rebound:${zero?1:-1};--needle-start:${zero?225:-45}deg;--needle-end:${needleEnd}deg;--needle-over:${zero?-45:Math.min(225,needleEnd+bounce)}deg;--needle-under:${zero?-45+bounce:Math.max(-45,needleEnd-bounce*.5)}deg;--needle-settle:${zero?-45:Math.min(225,needleEnd+bounce*.2)}deg;${animate?'':'animation:none;'}"`:' class="vt-ls-needle"';
  const uid='ls'+Math.random().toString(36).slice(2);
  const high=dailyLogins?Number(value)>10:rawPct>=25, elevated=dailyLogins?Number(value)>0:rawPct>=10;
  const amberAt=dailyLogins?100/44:10, redAt=25;
  const color=!available?'#6b7280':high?'#dc2626':elevated?'#d97706':'#16a34a';
  const angle=p=>225-p/100*270;
  const point=(r,a)=>{const rad=a*Math.PI/180;return[cx+r*Math.cos(rad),cy-r*Math.sin(rad)];};
  const f=n=>n.toFixed(2);
  const sector=(from,to)=>{
    const large=(to-from)*2.7>180?1:0;
    const [x1,y1]=point(ro,angle(from)),[x2,y2]=point(ro,angle(to));
    const [x3,y3]=point(ri,angle(to)),[x4,y4]=point(ri,angle(from));
    return `M${f(x1)},${f(y1)} A${ro},${ro} 0 ${large},1 ${f(x2)},${f(y2)} L${f(x3)},${f(y3)} A${ri},${ri} 0 ${large},0 ${f(x4)},${f(y4)} Z`;
  };
  let ticks='';
  for(let p=0;p<=100;p+=2){
    const major=p%10===0,[x1,y1]=point(76,angle(p)),[x2,y2]=point(major?85:81,angle(p));
    ticks+=`<line x1="${f(x1)}" y1="${f(y1)}" x2="${f(x2)}" y2="${f(y2)}" stroke="#1a1d23" stroke-width="${major?1.8:0.8}"/>`;
    if(p%50===0){const[x,y]=point(92,angle(p));ticks+=`<text x="${f(x)}" y="${f(y+5)}" text-anchor="middle" font-size="16" fill="#4b5563">${dailyLogins?(p===100?'44+':p*44/100):p+'%'}</text>`;}
  }
  const reading=available?(dailyLogins?Number(value).toLocaleString(vtI18n.language):rawPct.toFixed(1)+'%'):'—';
  const state=!available?vtI18n.literal('No comparison data'):high?vtI18n.literal('High'):elevated?vtI18n.literal('Elevated'):vtI18n.literal('Low');
  return `<div class="vt-ls-meter-wrap"><svg viewBox="0 0 220 220" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="${vtEsc(gaugeLabel+': '+reading+' — '+state)}">`
    +`<defs><linearGradient id="${uid}rim" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6b7280"/><stop offset="0.2" stop-color="#ffffff"/><stop offset="0.48" stop-color="#c6cbd0"/><stop offset="0.7" stop-color="#ffffff"/><stop offset="1" stop-color="#6b7280"/></linearGradient></defs>`
    +`<circle cx="110" cy="110" r="106" fill="url(#${uid}rim)" stroke="#9ca3af" stroke-width="1"/><circle cx="110" cy="110" r="101" fill="#292d32"/><circle cx="110" cy="110" r="98" fill="#ffffff" stroke="#d1d5db" stroke-width="1"/>`
    +`<path d="${sector(0,amberAt)}" fill="#16a34a"/><path d="${sector(amberAt,redAt)}" fill="#eab308"/><path d="${sector(redAt,100)}" fill="#dc2626"/>`
    +ticks
    // One rigid pointer: a long tapered needle and the rounded counterweight from the reference gauge.
    +`<g${needleStyle} transform="rotate(${f(-45+pct*2.7)} ${cx} ${cy})" fill="#1a1d23" stroke="#ffffff" stroke-width="0.9" stroke-linejoin="round">`
    +`<polygon class="vt-ls-pointer-tip" points="${cx-84},${cy} ${cx-8},${cy-3.5} ${cx+3},${cy-3.5} ${cx+3},${cy+3.5} ${cx-8},${cy+3.5}"/>`
    +`<path class="vt-ls-counterweight" d="M${cx},${cy-4} L${cx+27},${cy-6} Q${cx+34},${cy-6} ${cx+34},${cy} Q${cx+34},${cy+6} ${cx+27},${cy+6} L${cx},${cy+4} Z"/>`
    +(interactive?`<path class="vt-ls-needle-hit" data-gauge-side="front" d="M${cx-83},${cy} H${cx-18}"/><path class="vt-ls-needle-hit" data-gauge-side="rear" d="M${cx+18},${cy} H${cx+32}"/>`:'')+`</g>`
    +`<circle cx="${cx}" cy="${cy}" r="8" fill="#292d32" stroke="#aeb4ba" stroke-width="1.5"/>`
    +`<circle cx="${cx}" cy="${cy}" r="5.5" fill="url(#${uid}rim)" stroke="#55534c" stroke-width="0.8"/><circle cx="${cx}" cy="${cy}" r="1.5" fill="#9b875c"/>`
    +`</svg><div class="vt-ls-meter-title">${vtEsc(gaugeLabel)}</div>`
    +`<div class="vt-ls-meter-reading" style="color:${color}">${reading}<small>${state}</small></div>`
    +(meterSub?'<div class="vt-ls-meter-sub">'+vtEsc(meterSub)+'</div>':'')+'</div>';
}
function vtLogSecSpamAlert(d){return Number(d?.comment_spam?.marked_spam_24h||0)>0||Number(d?.database_content?.online_comment_alerts||0)>0;}
function vtLogSecReviewCount(d){return d&&d!=='loading'&&!d.error?(Number(d.failed_logins)>10?1:0)+(vtLogSecSpamAlert(d)?1:0):0;}
function vtLogSecHTML(domain){
  const d=logSecData[domain];
  const toolbar='<div class="vt-ls-rescan">'+(d?._at?'<span class="hint">'+vtEsc(vtI18n.format('Scanned at {time}',{time:new Date(d._at).toLocaleTimeString(vtI18n.language,{hour:'2-digit',minute:'2-digit'})}))+'</span>':'')+scanActionHTML('vtLogSecRetry(\''+vtEsca(domain)+'\')',d==='loading',d&&d!=='loading'?'Rescan logs':'Scan')+'</div>';
  if(!d) return toolbar+vtI18n.literal('<span class="hint">Open to scan the access log for the last 24 hours…</span>');
  if(d==='loading') return toolbar+vtLogSecProgressHTML(domain);
  if(d.error) return toolbar+'<span style="color:var(--red)">'+vtEsc(d.error)+'</span>';
  const periodLabel=(d.period_seconds||86400)===86400?vtI18n.text('Last 24h'):vtLogPeriodLabel(d.period_seconds);
  const animateMeters=!logSecMeterSeen.has(d);logSecMeterSeen.add(d);
  const count=n=>n==null?'—':Number(n).toLocaleString(vtI18n.language);
  const redirects=d.login_redirects??d.success_logins??0, loginIps=d.login_ips??d.unique_ips??0;
  const userBadge=u=>'<span><b>'+vtEsc(u.user)+'</b><small>×'+count(u.count)+'</small></span>';
  const userCloud=list=>{
    const max=Math.max(1,...list.map(u=>Number(u.count)||0));
    return '<div class="vt-ls-cloud">'+list.map(u=>{const r=Math.sqrt((Number(u.count)||0)/max);
      return '<span style="font-size:'+(12+Math.round(r*18))+'px;opacity:'+(0.55+r*0.45).toFixed(2)+'" title="'+vtEsc(vtI18n.format('{name}: {count} attempts',{name:u.user,count:count(u.count)}))+'">'+vtEsc(u.user)+'<small>'+count(u.count)+'</small></span>';}).join('')+'</div>';
  };
  // Keep useful trust/provider labels without labeling every other attacker.
  const trustedOnly=ip=>{const b=vtTrustBadge(ip);return /vt-trust (ok|cloudflare)/.test(b)?b:'';};
  const badge=(n,label,tip='')=>'<span class="vt-ls-stat"'+(tip?' title="'+vtEsc(tip)+'"':'')+'><b>'+count(n)+'</b>'+label+'</span>';
  const level=(n,total)=>n!=null&&total>0?(n/total>=.25?2:n/total>=.1?1:0):0;
  const loginLevel=d.failed_logins>10?2:d.failed_logins>0?1:0, commentLevel=level(d.comments_added_24h,d.comments_total);
  const tone=n=>n===2?' danger':n===1?' warn':'';
  const warning=(title,text,attention,severity)=>'<div class="vt-ls-alert'+tone(severity)+'" role="status"><div class="vt-ls-alert-heading"><svg class="vt-ls-warning-shield" viewBox="0 0 32 36" aria-hidden="true" focusable="false"><path d="M16 2 29 7v10c0 8-6 13-13 17C9 30 3 25 3 17V7Z" fill="#fbbf24" stroke="#fff" stroke-width="2"/><path d="M16 10v10" stroke="#78350f" stroke-width="3" stroke-linecap="round"/><circle cx="16" cy="25" r="1.8" fill="#78350f"/></svg><strong>'+vtEsc(vtI18n.text(title))+'</strong></div><small>'+vtEsc(vtI18n.text(text))+'</small>'+vtReviewCount(attention)+'<span class="vt-ls-alert-period">'+vtEsc(periodLabel)+'</span></div>';
  const loginRisk=Math.max(loginLevel,d.botnet_possible?2:0);
  let h=toolbar+'<div class="vt-ls-cards">';
  h+='<section class="vt-ls-card'+tone(Math.max(loginLevel,d.botnet_possible?2:0))+'"><h4>'+vtEsc(vtI18n.text('Login activity'))+vtReviewCount(Number(d.failed_logins)>10?1:0)+' <span class="vt-ls-period">'+vtEsc(periodLabel)+'</span></h4>'
    +(loginRisk?warning('Login activity needs a look','Check the failed requests and source IPs below. Busy bots do not always mean someone got in.',Number(d.failed_logins)>10?1:0,loginRisk):'')
    +'<div class="vt-ls-key"><div><div class="vt-ls-val">'+count(d.failed_logins)+vtI18n.literal('</div><strong>Suspected failed login requests</strong>')+'<div class="vt-ls-val vt-ls-secondary">'+count(d.visitors_24h)+'</div><strong>'+vtEsc(vtI18n.text('Estimated visitors'))+'</strong></div>'
    +vtLsMeter(d.failed_logins,null,vtI18n.text((d.period_seconds||86400)===86400?'Failed login requests per day':'Failed login requests'),null,true,animateMeters)+'</div>'
    +'<div class="vt-ls-traffic"><div><b>'+count(d.total_requests)+'</b><span>'+vtEsc(vtI18n.text('Total requests'))+'</span></div></div>'
    +'<p class="hint">'+vtEsc(vtI18n.text('Visitors are counted by distinct IP addresses; requests include bots and repeat visits.'))+'</p>'
    +vtI18n.literal('<p>These requests came from <strong>')+count(d.unique_ips)+vtI18n.literal('</strong> different IP addresses.</p>')
    +vtI18n.literal('<p class="hint">Access-log responses suggest a failed login. They do not confirm that a password was rejected.</p>')
    +'<p class="vt-ls-risk-text">'+(d.botnet_possible?vtI18n.literal('Possible distributed login activity. Review the source IPs below.'):vtI18n.literal('No distributed login pattern was detected.'))+'</p>';
  if(d.top_ips?.length){
    h+='<details class="vt-ls-ipbox"'+(logSecListOpen[domain]?.ips?' open':'')+' ontoggle="vtLogSecListToggle(this,\''+vtEsca(domain)+'\',\'ips\')"><summary>Top '+Math.min(d.top_ips.length,10)+vtI18n.literal(' IPs · failed requests <span class="vt-ls-period">Last 24h</span></summary>').replace(/(<span class="vt-ls-period">)[^<]*(<\/span>)/,'$1'+vtEsc(periodLabel)+'$2')
      +'<table><thead><tr><th>'+vtEsc(vtI18n.text('IP address'))+'</th><th class="vt-ls-attempts">'+vtEsc(vtI18n.text('Attempts'))+'</th>'+(scIsAdmin?'<th class="vt-ls-ip-actions">'+vtEsc(vtI18n.text('Actions'))+'</th>':'')+'</tr></thead><tbody>';
    const bans=d.ban_status;
    d.top_ips.slice(0,10).forEach(({ip,count,users})=>{
      const ban=bans?.ips?.[ip],tip=ban?(ban.chains.length?'DROP/REJECT rule in '+ban.chains.join(', '):'')+(ban.jails?.length?(ban.chains.length?' · ':'')+'Fail2ban: '+ban.jails.join(', '):'')+'. The ban may apply only to certain services or ports.':'';
      h+='<tr><td><span class="vt-ls-ip-address">'+vtEsc(ip)+'</span><span class="vt-ls-ip-meta">'+vtGeoSpan(ip)+vtTrustBadge(ip)+'</span>'
        +(users?.length?'<span class="vt-ls-user-badges">'+users.map(userBadge).join('')+'</span>':'')
        +(ipBan.bans[ip]?'<span class="vt-ls-ban mine" title="'+vtEsc(vtI18n.format('Banned with the Ban button by {by}, {date}',{by:ipBan.bans[ip].by||'?',date:new Date((ipBan.bans[ip].at||0)*1000).toLocaleString(vtI18n.language)}))+'">'+vtEsc(vtI18n.format('Banned ({tool})',{tool:(IPBAN_TOOLS[ipBan.bans[ip].tool]||ipBan.bans[ip].tool)+(ipBan.bans[ip].jail==='plesk-one-week-ban'?', '+vtI18n.text('1 week'):ipBan.bans[ip].jail==='plesk-permanent-ban'?', '+vtI18n.text('permanent'):'')}))+'</span>'
          :ban?'<span class="vt-ls-ban" title="'+vtEsc(tip)+'">'+vtEsc(vtI18n.text(ban.state==='fail2ban'?'Banned (Fail2ban)':'Banned (rule found)'))+'</span>':'')
        +'</td><td class="vt-ls-attempts">'+Number(count).toLocaleString(vtI18n.language)+'</td>'
        +(scIsAdmin?'<td class="vt-ls-ip-actions">'+vtIpBanBtn(domain,ip,(ban?.jails||[]).some(j=>IPBAN_JAILS.includes(j)))+'</td>':'')+'</tr>';
    });
    h+='</tbody></table><p class="hint vt-ls-ban-note">'+vtEsc(vtI18n.text(!bans||bans.iptables_present===null?'Ban status unavailable':!bans.iptables_present?'iptables not detected; any displayed bans come from Fail2ban.':!bans.checked?'iptables detected, but its rules could not be read.':'Current exact-IP iptables rules only. Other firewall methods may also block an IP.'))+'</p>'
      +(scIsAdmin&&ipBan.loaded?'<p class="hint vt-ls-ban-tool">'+(ipBan.tool?vtEsc(vtI18n.format('Ban blocks an address on the whole server with {tool}.',{tool:(IPBAN_TOOLS[ipBan.tool]||ipBan.tool)+(ipBan.jail==='plesk-one-week-ban'?' ('+vtI18n.text('1 week')+')':'')})):'<strong>'+vtEsc(vtI18n.text('No Ban button:'))+'</strong> '+vtEsc(vtI18n.text(ipBan.hint||'No firewall tool found')))+'</p>':'')+'</details>';
  }
  const wf=d.wordfence_logins;
  if(wf?.available){
    h+='<details class="vt-ls-users"'+(logSecListOpen[domain]?.users?' open':'')+' ontoggle="vtLogSecListToggle(this,\''+vtEsca(domain)+'\',\'users\')"><summary>'+vtEsc(vtI18n.text('Attempted usernames · Wordfence'))+' <span class="vt-ls-period">'+vtEsc(periodLabel)+'</span></summary>';
    h+='<p class="hint">'+vtEsc(vtI18n.text('Retained failed-login records from Wordfence, separate from access-log estimates.'))+'</p>';
    if(wf.top_users?.length) h+=userCloud(wf.top_users);
    else h+='<p class="hint">'+vtEsc(vtI18n.text('Wordfence has no retained failed-login usernames for the selected period.'))+'</p>';
    if(wf.top_ips?.length) h+='<div class="vt-ls-wf-ips">'+wf.top_ips.map(ip=>'<div class="vt-ls-comment"><strong>'+vtEsc(ip.ip)+'</strong>'+vtGeoSpan(ip.ip)+trustedOnly(ip.ip)+'<div class="vt-ls-user-badges">'+ip.users.map(userBadge).join('')+'</div></div>').join('')+'</div>'
      +(geoLookup?'':'<p class="hint">'+vtEsc(vtI18n.text('Countries of IP addresses: switch on the IP lookup in Settings → Trusted admin IPs.'))+'</p>');
    if(wf.limited) h+='<p class="hint">'+vtEsc(vtI18n.text('Latest 2,000 Wordfence failures sampled; displayed counts may be incomplete.'))+'</p>';
    h+='</details>';
  }
  // WHMCS: the failed logins it recorded itself (last 30 days)
  const wh=d.whmcs_logins;
  if(wh?.available){
    h+='<details class="vt-ls-users"'+(logSecListOpen[domain]?.whmcs?' open':'')+' ontoggle="vtLogSecListToggle(this,\''+vtEsca(domain)+'\',\'whmcs\')"><summary>'+vtEsc(vtI18n.format('Failed logins · WHMCS ({count})',{count:count(wh.checked)}))+' <span class="vt-ls-period">'+vtEsc(vtI18n.format('Last {days} days',{days:wh.days}))+'</span></summary>';
    h+='<p class="hint">'+vtEsc(vtI18n.text('Recorded by WHMCS itself. A failed WHMCS login is answered with a redirect, like a successful one, so the access log cannot tell them apart. WHMCS records failed admin logins; failed client logins with an unknown e-mail address are not recorded.'))+'</p>';
    if(!wh.checked) h+='<p class="hint">'+vtEsc(vtI18n.format('WHMCS recorded no failed logins in the last {days} days.',{days:wh.days}))+'</p>';
    else{
      h+='<p>'+vtEsc(vtI18n.format('{admin} on the admin login, {client} on the client area · latest {date}',{admin:count(wh.admin),client:count(wh.client),date:wh.last?new Date(wh.last*1000).toLocaleString(vtI18n.language):'—'}))+'</p>';
      if(wh.top_users?.length) h+=userCloud(wh.top_users);
      if(wh.top_ips?.length) h+='<div class="vt-ls-wf-ips">'+wh.top_ips.map(ip=>'<div class="vt-ls-comment"><strong>'+vtEsc(ip.ip)+'</strong>'+vtGeoSpan(ip.ip)+trustedOnly(ip.ip)
        +(scIsAdmin?vtIpBanBtn(domain,ip.ip,false):'')+' <span class="hint">×'+count(ip.count)+'</span>'
        +(ip.users?.length?'<div class="vt-ls-user-badges">'+ip.users.map(userBadge).join('')+'</div>':'')+'</div>').join('')+'</div>';
      if(wh.limited) h+='<p class="hint">'+vtEsc(vtI18n.text('Latest 2,000 WHMCS failures sampled; displayed counts may be incomplete.'))+'</p>';
    }
    h+='</details>';
  }
  const cms=d.cms_logins;
  if(cms){
    h+='<details class="vt-ls-users"'+(logSecListOpen[domain]?.cms?' open':'')+' ontoggle="vtLogSecListToggle(this,\''+vtEsca(domain)+'\',\'cms\')"><summary>'+vtEsc(vtI18n.format('Failed logins · {cms} ({count})',{cms:cms.cms,count:count(cms.checked)}))+' <span class="vt-ls-period">'+vtEsc(vtI18n.text('Last 24 hours'))+'</span></summary>';
    if(!cms.available)h+='<p class="hint">'+vtEsc(vtI18n.text('Stored CMS activity log unavailable; older versions or disabled logging may have no records.'))+'</p>';
    else{
      h+='<p class="hint">'+vtEsc(vtI18n.text('Only retained CMS failures are shown; unknown usernames may not be recorded.'))+' '+vtEsc(vtI18n.text('Activity source'))+': <code>'+vtEsc(cms.source)+'</code></p>';
      if(cms.top_users?.length)h+=userCloud(cms.top_users);
      if(cms.top_ips?.length)h+=cms.top_ips.map(ip=>'<div class="vt-ls-comment"><strong>'+vtEsc(ip.ip)+'</strong>'+vtGeoSpan(ip.ip)+trustedOnly(ip.ip)+' · '+count(ip.count)+(ip.users?.length?'<div class="vt-ls-user-badges">'+ip.users.map(userBadge).join('')+'</div>':'')+'</div>').join('');
      if(cms.retained?.checked>cms.checked){
        h+='<details><summary>'+vtEsc(vtI18n.format('Retained failed-login history ({count})',{count:count(cms.retained.checked)}))+'</summary>';
        if(cms.retained.top_users?.length)h+=userCloud(cms.retained.top_users);
        if(cms.retained.top_ips?.length)h+=cms.retained.top_ips.map(ip=>'<div class="vt-ls-comment"><strong>'+vtEsc(ip.ip)+'</strong>'+vtGeoSpan(ip.ip)+trustedOnly(ip.ip)+' · '+count(ip.count)+(ip.users?.length?'<div class="vt-ls-user-badges">'+ip.users.map(userBadge).join('')+'</div>':'')+'</div>').join('');
        h+='</details>';
      }
      if(cms.limited)h+='<p class="hint">'+vtEsc(vtI18n.text('Latest 2,000 activity records sampled; counts and history may be incomplete.'))+'</p>';
    }
    h+='</details>';
  }
  if(!wf?.available&&!wh?.available&&!cms?.available&&d.top_users?.length){
    h+='<details class="vt-ls-users"'+(logSecListOpen[domain]?.users?' open':'')+' ontoggle="vtLogSecListToggle(this,\''+vtEsca(domain)+'\',\'users\')"><summary>'+vtEsc(vtI18n.text('Attempted usernames'))+' <span class="vt-ls-period">'+vtEsc(periodLabel)+'</span></summary>'
      +userCloud(d.top_users)
      +'<p class="hint">'+vtEsc(vtI18n.text('Only usernames present in HTTP Basic Auth or login URL parameters can be shown. Standard access logs omit submitted form fields. Passwords are never displayed.'))+'</p></details>';
  }
  h+='</section>';
  h+='<section class="vt-ls-card vt-ls-comments-card'+tone(Math.max(commentLevel,vtLogSecSpamAlert(d)?2:0))+vtI18n.literal('"><h4>WordPress comments <span class="vt-ls-period">Last 24 hours</span></h4>').replace(/(<span class="vt-ls-period">)[^<]*(<\/span>)/,'$1'+vtEsc(periodLabel)+'$2')
    +(vtLogSecSpamAlert(d)?warning('Comment spam needs a look','Review the comments below. Trash obvious spam and keep the replies you recognise.',1,2):commentLevel?warning('More comments than usual','Take a quick look at the new replies below. A busy conversation is not automatically spam.',0,commentLevel):'')
    +'<div class="vt-ls-key"><div><div class="vt-ls-val">'+count(d.comments_added_24h)+'</div><strong>'+vtEsc(vtI18n.text((d.period_seconds||86400)===86400?'New comments in the last 24 hours':'New comments in selected period'))+'</strong><div class="vt-ls-val vt-ls-secondary">'+count(d.comments_total)+'</div><strong>'+vtEsc(vtI18n.text('Total comments'))+'</strong></div>'
    +vtLsMeter(d.comments_added_24h,d.comments_total,vtI18n.literal('New comments / all comments'),null,false,animateMeters)+'</div>';
  h+='<p><strong>'+vtEsc(vtI18n.text('All-time comment totals'))+'</strong></p><div class="vt-ls-traffic vt-ls-comment-status">'
    +[[d.comments_by_status?.approved,'Approved'],[d.comments_by_status?.pending,'Awaiting moderation'],[d.comments_by_status?.spam,'Spam']].map(([n,label],i)=>'<div class="'+['approved','pending','spam'][i]+'"><b>'+count(n)+'</b><span>'+vtEsc(vtI18n.text(label))+'</span></div>').join('')+'</div>'
    +'<p class="hint">'+vtEsc(vtI18n.text('Total includes comments in the trash and other statuses.'))+'</p>';
  const spam=d.comment_spam;
  h+='<details class="vt-ls-comments"'+(logSecListOpen[domain]?.comments?' open':'')+' ontoggle="vtLogSecListToggle(this,\''+vtEsca(domain)+'\',\'comments\')"><summary>'+vtEsc(vtI18n.text('View comments'))+vtI18n.literal(' <span class="vt-ls-period">Last 24 hours</span>').replace(/(<span class="vt-ls-period">)[^<]*(<\/span>)/,'$1'+vtEsc(periodLabel)+'$2')+'</summary>';
  if(!spam||spam.error||!Array.isArray(spam.recent_comments)) h+='<p class="hint">'+vtEsc(vtI18n.text('Recent comments unavailable'))+'</p>';
  else if(!spam.recent_comments.length) h+='<p class="hint">'+vtEsc(vtI18n.text('No comments were added in the selected period.'))+'</p>';
  else{
    h+='<p class="hint">'+vtEsc(vtI18n.text('Latest 10 comments, including those awaiting moderation or marked as spam.'))+'</p>';
    const moderation={'1':'Approved','0':'Awaiting moderation',spam:'Spam',trash:'Trash'};
    h+=spam.recent_comments.map(c=>'<div class="vt-ls-comment"><strong>'+vtEsc(vtI18n.format('Comment #{id}',{id:c.id}))+'</strong> · '+vtEsc(c.date)+' UTC'
      +'<div>'+vtEsc(c.author||vtI18n.text('Anonymous'))+' · '+vtEsc(vtI18n.text(moderation[c.status]||'Other status'))+'</div>'
      +'<div>'+vtEsc(c.excerpt)+'</div></div>').join('');
  }
  h+='</details>';
  h+='<div class="vt-ls-spam"><strong>'+vtEsc(vtI18n.text('Spam overview'))+vtReviewCount(vtLogSecSpamAlert(d)?1:0)+'</strong><div class="vt-ls-traffic"><div><b>'+count(spam?.marked_spam_total??d.comments_by_status?.spam)+'</b><span>'+vtEsc(vtI18n.text('Total spam'))+'</span></div><div><b>'+count(spam?.marked_spam_24h)+'</b><span>'+vtEsc(vtI18n.text('Spam in selected period'))+'</span></div></div><p class="hint">'+vtEsc(vtI18n.text('WordPress spam status; the period count uses comment creation time.'))+'</p>';
  if(spam?.error)h+='<p class="hint">'+vtEsc(vtI18n.text(spam.error))+'</p>';
  const deep=d.database_content;
  h+='<p>'+vtEsc(vtI18n.text('Deep database scan'))+': '+(deep?dbsVerdict(deep)+' · '+vtEsc(new Date(deep.ts*1000).toLocaleString(vtI18n.language)):vtEsc(vtI18n.text('Not scanned')))+'</p>';
  if(deep)h+='<p>'+vtEsc(vtI18n.format('Flagged database records: {count}',{count:(deep.pending_counts?.high??deep.counts?.high??0)+(deep.pending_counts?.medium??deep.counts?.medium??0)}))+'</p>';
  h+='<a class="vt-btn ghost" href="#/tools/dbscan/'+encodeURIComponent(domain)+'">'+vtEsc(vtI18n.text('Open detailed database findings'))+'</a> <button type="button" class="vt-btn" data-domain="'+vtEsc(domain)+'" onclick="vtDbsOpenTarget(this.dataset.domain,true)">'+vtEsc(vtI18n.text('Scan database content'))+'</button>';
  h+='</div></section>';
  h+='<div class="vt-ls-side">';
  h+=vtI18n.literal('<section class="vt-ls-card"><h4>Access log <span class="vt-ls-period">Last 24 hours</span></h4><dl class="vt-ls-counts">').replace(/(<span class="vt-ls-period">)[^<]*(<\/span>)/,'$1'+vtEsc(periodLabel)+'$2')
    +vtI18n.literal('<div><dt>Comment submission attempts</dt><dd>')+count(d.comment_attempts??0)+'</dd></div>'
    +vtI18n.literal('<div><dt>Login requests that redirected</dt><dd>')+count(redirects)+'</dd></div>'
    +vtI18n.literal('<div><dt>IP addresses on login paths</dt><dd>')+count(loginIps)+'</dd></div>'
    +vtI18n.literal('<div><dt>Estimated visitor IP addresses</dt><dd>')+count(d.visitors_24h)+'</dd></div></dl>'
    +vtI18n.literal('<p class="hint">A login redirect does not prove a successful login or identify an administrator.</p></section>');
  const mail=d.mail_activity;
  h+='<section class="vt-ls-card"><h4>'+vtEsc(vtI18n.text('Email activity'))+' <span class="vt-ls-period">'+vtEsc(vtI18n.text('Last 24 hours'))+'</span></h4>';
  if(!mail?.available)h+='<p class="hint">'+vtEsc(vtI18n.text('Mail activity unavailable: no readable supported Postfix log records.'))+'</p>';
  else{
    const mailCount=n=>(mail.limited?'≥ ':'')+count(n);
    h+='<div class="vt-ls-traffic"><div><b>'+mailCount(mail.queued)+'</b><span>'+vtEsc(vtI18n.text('Messages queued using this sender domain'))+'</span></div><div><b>'+mailCount(mail.smtp_handoffs)+'</b><span>'+vtEsc(vtI18n.text('Messages with an SMTP handoff recorded'))+'</span></div></div>'
      +'<p class="hint">'+vtEsc(vtI18n.text('Sender-domain counts can include mailboxes, not just this website. SMTP handoff does not prove inbox delivery. External mail services may leave no local record.'))+'</p>';
    if(mail.limited)h+='<p class="hint">'+vtEsc(vtI18n.text('Partial log coverage: these are minimum observed counts.'))+'</p>';
  }
  h+='</section></div></div>';
  return h;
}
// Top IPs: ban an address in Plesk's permanent fail2ban jail, or take it out again (administrator)
const IPBAN_NATIVE_JAILS=<?= json_encode(array_map(static fn($d)=>$d['name'],VtBanJails::DEFINITIONS),JSON_UNESCAPED_SLASHES) ?>;
const IPBAN_TOOLS={imunify:'Imunify360',fail2ban:'Fail2ban',csf:'CSF',firewalld:'firewalld',pleskfw:'Plesk Firewall',iptables:'iptables'};
// Settings → IP blocking: which methods this server has (asked once), and what the chosen one does
let banAvail=null, banInfo={why:{},jails:[],bans:{}};
let banSetPromise=null;
function vtBanSetLoad(){
  if(banSetPromise)return banSetPromise;
  banSetPromise=(async()=>{
    try{
      const r=await vtPostAct('ip-ban',{op:'status'},180000);
      if(r.error){vtToast(r.error,'error');return r;}
      banAvail=Array.isArray(r.available)?r.available:[];
      banInfo={why:r.why&&typeof r.why==='object'?r.why:{},jails:Array.isArray(r.jails)?r.jails:[],bans:r.bans&&typeof r.bans==='object'&&!Array.isArray(r.bans)?r.bans:{}};
      vtBanSetUi();vtBanListDraw();return r;
    }finally{banSetPromise=null;}
  })();
  return banSetPromise;
}
window.vtBanMethodsRefresh=async function(button){
  if(!scIsAdmin)return;button.disabled=true;
  const status=document.getElementById('vt-ban-method-status');if(status)status.textContent=vtI18n.text('Checking blocking methods…');
  try{const r=await vtBanSetLoad();if(status)status.textContent=r?.error||vtI18n.text('Blocking methods checked');}finally{button.disabled=false;}
};
window.vtBanJailsSetup=async function(button){
  if(!scIsAdmin)return;
  const box=document.getElementById('vt-ban-jails-result');button.disabled=true;
  box.textContent=vtI18n.text('Checking jails and updating existing StingyScan blocks…');
  try{
    const r=await vtPostAct('ip-ban',{op:'jails-setup'},300000);
    if(!r.ok||!r.ready){box.textContent=r.error||vtI18n.text('Fail2ban jail setup failed');vtToast(box.textContent,'error');return;}
    box.innerHTML=(r.jails||[]).map(j=>'<div><strong>'+vtEsc(j.name)+'</strong> · '+vtEsc(vtI18n.text(IPBAN_PERIODS[j.period]||j.period))+' · '+vtEsc(j.actual_seconds<0?'∞':String(j.actual_seconds)+' s')+' ✓ · '+vtEsc(vtI18n.format('{count} blocked IP addresses',{count:j.banned_count===null||j.banned_count===undefined?'—':Number(j.banned_count).toLocaleString(vtI18n.language)}))+'</div>').join('')+'<p>'+vtEsc(vtI18n.format('Moved {migrated} existing blocks; {remaining} remaining. Original expiry times are preserved.',{migrated:r.migrated||0,remaining:r.remaining||0}))+'</p>';
    vtToast(vtI18n.text('StingyScan jail durations verified'),'ok');ipBan.loaded=false;await vtBanSetLoad();
  }finally{button.disabled=false;}
};
const IPBAN_WHY={not_installed:'Not installed',no_firewall:'Installed without its firewall (no IP lists)',off:'Installed, but switched off',
  jails_off:'On, but the jails plesk-one-week-ban and plesk-permanent-ban are both off',not_running:'Installed, but not running'};
const IPBAN_PERIODS={day:'1 day',week:'1 week',month:'30 days',permanent:'Permanent'};
window.vtBanSetUi=function(){
  const sel=document.getElementById('vt-s-ban-method'), note=document.getElementById('vt-ban-set-note');
  if(!sel||!note) return;
  if(banAvail) [...sel.options].forEach(o=>{ if(o.value==='auto') return; const has=banAvail.includes(o.value);
    o.disabled=!has&&o.value!==sel.value; o.textContent=o.textContent.replace(/ \(.*not on this server.*\)$/,'')+(has?'':' ('+vtI18n.text('not on this server')+')'); });
  const m=sel.value, eff=m==='auto'?(banAvail||[])[0]||'':m, per=document.getElementById('vt-s-ban-period').value;
  const fail2banOptions=document.getElementById('vt-ban-fail2ban-options');if(fail2banOptions)fail2banOptions.hidden=eff!=='fail2ban';
  const fail2banRow=document.getElementById('vt-banm-fail2ban')?.closest?.('tr');if(fail2banRow)fail2banRow.hidden=eff!=='fail2ban';
  // Explanation table: which methods this server has, and which one the Ban button uses now
  for(const k of Object.keys(IPBAN_TOOLS)){
    const td=document.getElementById('vt-banm-'+k); if(!td||banAvail===null) continue;
    const has=banAvail.includes(k);
    td.innerHTML=has
      ?'<span class="vt-badge clean">'+vtEsc(vtI18n.text('Available'))+'</span>'+(k===eff?' <span class="vt-badge pending">'+vtEsc(vtI18n.text('In use'))+'</span>':'')
        +(k==='fail2ban'&&banInfo.jails.length?'<div class="vt-ban-sub">'+vtEsc(vtI18n.text('Active jails:'))+' '+banInfo.jails.map(vtEsc).join(', ')+'</div>':'')
      :'<span class="vt-badge gone">'+vtEsc(vtI18n.text(IPBAN_WHY[banInfo.why[k]]||'Not available'))+'</span>';
  }
  // What the chosen method and length do together
  let len='';
  if(eff==='fail2ban'){
    const native=IPBAN_NATIVE_JAILS[per];
    const wk=banInfo.jails.includes('plesk-one-week-ban'), pm=banInfo.jails.includes('plesk-permanent-ban');
    len=native&&banInfo.jails.includes(native)?(per==='permanent'?vtI18n.format('Jail {jail}: permanent until unbanned.',{jail:native}):vtI18n.format('Jail {jail}: Fail2ban enforces {length}.',{jail:native,length:vtI18n.text(IPBAN_PERIODS[per])})):per==='week'?(wk?'Jail plesk-one-week-ban: fail2ban lifts the ban itself after a week.':'Jail plesk-permanent-ban (plesk-one-week-ban is off): Stingy Scanner lifts the ban after a week.')
      :per==='permanent'?(pm?'Jail plesk-permanent-ban: the address stays banned until you unban it.':'plesk-permanent-ban is off, so the ban goes in plesk-one-week-ban and ends after a week. Switch the jail on under Tools & Settings → IP Address Banning → Jails.')
      :per==='month'?(pm?'Jail plesk-permanent-ban; Stingy Scanner lifts the ban after 30 days.':'plesk-permanent-ban is off, so the ban goes in plesk-one-week-ban and ends after a week.')
      :wk?'Jail plesk-one-week-ban; Stingy Scanner lifts the ban after a day.':'Jail plesk-permanent-ban; Stingy Scanner lifts the ban after a day.';
  } else if(eff){
    len=per==='permanent'?'The address stays banned until you unban it.':vtI18n.format('Stingy Scanner lifts the ban after {length}.',{length:vtI18n.text(IPBAN_PERIODS[per]).toLowerCase()});
  }
  const say={fail2ban:'All bans are also listed, and can be lifted, under Tools & Settings → IP Address Banning. Kept after a reboot.',
    firewalld:'The address is added to the firewalld zone "drop", in the running firewall and in its saved configuration. Kept after a reboot.',
    pleskfw:'All banned addresses are kept in one deny rule, "Stingy Scanner bans", in the Plesk Firewall (Tools & Settings → Firewall). Every ban or unban applies the firewall again, which can take a minute.',
    iptables:'The address is dropped in the iptables chain STINGYSCAN. iptables keeps no rules after a reboot: Stingy Scanner keeps the list and puts missing rules back every 5 minutes.',
    imunify:'The address goes on Imunify360\'s block list. Kept after a reboot.',csf:'The address is denied in CSF (csf -d, /etc/csf/csf.deny). Kept after a reboot.'};
  note.innerHTML=banAvail===null?'<span class="vt-spin"></span>'
    :!eff?'<strong>'+vtEsc(vtI18n.text('No method is available:'))+'</strong> '+vtEsc(vtI18n.text('Switch on Tools & Settings → IP Address Banning (Fail2Ban), start firewalld, or install the Plesk Firewall, Imunify360 or CSF'))
    :(m==='auto'?vtEsc(vtI18n.format('Now: {tool}.',{tool:IPBAN_TOOLS[eff]||eff}))+' ':'')+vtEsc(vtI18n.text(len))+' '+vtEsc(vtI18n.text(say[eff]||''))
      +(banAvail.includes(eff)?'':' <strong>'+vtEsc(vtI18n.text('This method is not on this server: the Ban button will not work until you choose another one.'))+'</strong>');
};
// Settings → Banned addresses: every ban made with the Ban button, when it ends, and Unban
// Every website the address tried to log in on (most attempts first), or the site the Ban button was pressed on
function vtBanSites(b){
  const s=b.sites&&typeof b.sites==='object'&&!Array.isArray(b.sites)?Object.entries(b.sites):[];
  if(!s.length) return b.site?vtEsc(b.site)+(b.sites_at?'':'<div class="vt-ban-sub">'+vtEsc(vtI18n.text('looking up other sites…'))+'</div>'):'<span class="hint">—</span>';
  const line=([d,n])=>'<div>'+vtEsc(d)+(+n>0?' <span class="vt-ban-sub" style="display:inline">×'+(+n)+'</span>':'')+'</div>';
  // At most 3 lines; the rest folds open
  if(s.length<=3) return '<div class="vt-ban-sites">'+s.map(line).join('')+'</div>';
  return '<div class="vt-ban-sites">'+s.slice(0,2).map(line).join('')
    +'<details><summary>'+vtEsc(vtI18n.format('+{count} more sites',{count:s.length-2}))+'</summary>'+s.slice(2).map(line).join('')+'</details></div>';
}
let banListSort={key:'at',dir:-1},banListLimit=200;
function vtBanAttempts(b){
  if(!('attempts' in b)&&!b.sites)return null;
  return Math.max(0,Number(b.attempts)||0,Object.values(b.sites||{}).reduce((n,v)=>n+(Number(v)||0),0));
}
function vtBanCompare(a,b,key){
  if(key==='ip'){
    const aa=vtIpBytes(a[0]),bb=vtIpBytes(b[0]);
    if(aa&&bb){if(aa.length!==bb.length)return aa.length-bb.length;for(let i=0;i<aa.length;i++)if(aa[i]!==bb[i])return aa[i]-bb[i];return 0;}
    return a[0].localeCompare(b[0]);
  }
  const value=entry=>key==='attempts'?(vtBanAttempts(entry[1])??-1):key==='until'?('until' in entry[1]?(Number(entry[1].until)||Number.MAX_SAFE_INTEGER):-1):(Number(entry[1].at)||0);
  return value(a)-value(b);
}
function vtBanListRows(bans,query=''){
  const q=query.trim().toLowerCase(),bytes=q?vtIpBytes(q):null;
  return Object.entries(bans).filter(([ip,b])=>{
    if(!b||typeof b!=='object'||Array.isArray(b))return false;
    if(!q)return true;
    if(!bytes){
      const sites=b.sites&&typeof b.sites==='object'&&!Array.isArray(b.sites)?Object.keys(b.sites):[];
      return [ip,typeof b.site==='string'?b.site:'',...sites].some(value=>value.toLowerCase().includes(q));
    }
    const address=vtIpBytes(ip);
    return !!address&&address.length===bytes.length&&address.every((v,i)=>v===bytes[i]);
  });
}
window.vtBanListSearch=function(){banListLimit=200;vtBanListDraw();};
window.vtBanListMore=function(){banListLimit+=200;vtBanListDraw();};
window.vtBanListSort=function(key){
  if(!['ip','attempts','at','until'].includes(key))return;
  banListSort={key,dir:banListSort.key===key?-banListSort.dir:key==='ip'?1:-1};vtBanListDraw();
};
function vtBanListDraw(){
  if(!scIsAdmin||currentTool!=='bannedips')return;
  const box=document.getElementById('vt-banlist'); if(!box) return;
  const query=document.getElementById('vt-ban-search')?.value||'';
  const rows=vtBanListRows(banInfo.bans,query).sort((a,b)=>banListSort.dir*vtBanCompare(a,b,banListSort.key)||vtBanCompare(a,b,'ip'));
  const count=document.getElementById('vt-ban-search-count');if(count)count.textContent=vtI18n.format('{count} of {total} addresses',{count:rows.length,total:Object.keys(banInfo.bans).length});
  if(!rows.length){ box.innerHTML='<span class="hint">'+vtEsc(vtI18n.text(query?'No matching IP addresses.':'No addresses are banned with the Ban button.'))+'</span>'; return; }
  const th=(key,label)=>'<th aria-sort="'+(banListSort.key===key?(banListSort.dir===1?'ascending':'descending'):'none')+'"><button type="button" class="vt-lsc-sort" onclick="vtBanListSort(\''+key+'\')">'+vtEsc(vtI18n.text(label))+(banListSort.key===key?(banListSort.dir===1?' ▲':' ▼'):'')+'</button></th>';
  box.innerHTML='<div class="hint" style="margin-bottom:6px">'+vtEsc(vtI18n.format('Showing {shown} of {total} addresses',{shown:Math.min(banListLimit,rows.length),total:rows.length}))+'</div><div class="vt-tbl-wrap vt-ban-tbl-wrap vt-ban-scroll"><table class="vt-ban-tbl"><thead><tr>'+th('ip','IP address')+th('attempts','Attempts')+'<th>'+vtEsc(vtI18n.text('Seen on'))+'</th><th>'+vtEsc(vtI18n.text('Method'))+'</th>'+th('at','Start date')+th('until','End date')+'<th>'+vtEsc(vtI18n.text('Duration'))+'</th></tr></thead><tbody>'
    +rows.slice(0,banListLimit).map(([ip,b])=>{
      const until=+b.until||0, known='until' in b, attempts=vtBanAttempts(b);
      const ends=!known?vtI18n.text('Set by the tool'):!until?vtI18n.text('Permanent'):fmtDT(until)+' · '+vtI18n.text(b.lift==='tool'?'lifted by the tool':'lifted by Stingy Scanner');
      const geo=b.cc?'<span class="vt-geoip" title="'+vtEsc(b.country||b.cc)+'">'+vtGeoFlag(b.cc)+' '+vtEsc(b.country||b.cc)+'</span>':(geoLookup?vtGeoSpan(ip):'');
      const options=['day','week',...(b.period==='month'?['month']:[]),'permanent'].map(period=>'<option value="'+period+'"'+(b.period===period?' selected':'')+(period==='permanent'&&b.tool==='fail2ban'&&b.jail!=='plesk-permanent-ban'&&!banInfo.jails.includes('plesk-permanent-ban')&&!banInfo.jails.includes(IPBAN_NATIVE_JAILS.permanent)?' disabled':'')+'>'+vtEsc(vtI18n.text(IPBAN_PERIODS[period]))+'</option>').join('');
      return '<tr><td><code>'+vtEsc(ip)+'</code><div class="vt-ban-sub">'+geo+'</div></td><td title="'+vtEsc(vtI18n.text('Known failed login attempts across retained logs; preserved after log rotation'))+'">'+(attempts===null?'—':attempts.toLocaleString(vtI18n.language))+'</td><td>'+vtBanSites(b)+'</td><td>'+vtEsc(IPBAN_TOOLS[b.tool]||b.tool||'?')+(b.jail?'<div class="vt-ban-sub">'+vtEsc(b.jail)+'</div>':'')+'</td><td>'+vtEsc(fmtDT(+b.at||0))+(b.by?'<div class="vt-ban-sub">'+vtEsc(b.by)+'</div>':'')+'</td><td>'+vtEsc(ends)+'</td><td><select aria-label="'+vtEsc(vtI18n.text('Ban duration'))+'" data-ip="'+vtEsc(ip)+'" onchange="vtBanListPeriod(this,this.dataset.ip)"><option value="" disabled'+(!b.period?' selected':'')+'>'+vtEsc(vtI18n.text('Change duration'))+'</option>'+options+'</select><div class="vt-ban-sub">'+vtEsc(vtI18n.text('New duration starts now'))+'</div><div style="margin-top:6px"><button type="button" class="vt-btn ghost" onclick="vtBanListUnban(this,\''+vtEsca(ip)+'\')">'+vtEsc(vtI18n.text('Unban'))+'</button></div></td></tr>';
    }).join('')+'</tbody></table></div>'+(rows.length>banListLimit?'<button type="button" class="vt-btn ghost" style="margin-top:8px" onclick="vtBanListMore()">'+vtEsc(vtI18n.text('Show more'))+'</button>':'')+(geoLookup?'':'<div class="hint" style="margin-top:6px">'+vtEsc(vtI18n.text('Switch on «Show country flag for admin IP addresses» under Trusted admin IPs to see the country of each address.'))+'</div>');
  vtBanGeoFill(box);
}
window.vtBanListPeriod=async function(select,ip){
  const period=select.value;select.disabled=true;
  try{
    const r=await vtPostAct('ip-ban',{op:'period',ip,period});
    if(!r.ok){vtToast(r.error||vtI18n.text('Could not change the ban'),'error');return;}
    if(r.bans&&typeof r.bans==='object'&&!Array.isArray(r.bans)){banInfo.bans=r.bans;ipBan.bans=r.bans;}
    vtToast(vtI18n.text('Ban duration updated'),'ok');
  }finally{vtBanListDraw();}
};
// Countries looked up for bans that have none are saved with the ban, so the list does not look them up again
let banGeoBusy=false;
async function vtBanGeoFill(box){
  if(!geoLookup||banGeoBusy) return;
  banGeoBusy=true;
  try{
    await vtGeoFill(box);
    const found={};
    for(const [ip,b] of Object.entries(banInfo.bans)){ const g=geoCache[ip]; if(b&&!b.cc&&g&&g.cc) found[ip]=[g.cc,g.name||g.cc]; }
    if(Object.keys(found).length){
      const r=await vtPostAct('ip-ban',{op:'geo',geo:JSON.stringify(found)});
      if(r.ok&&r.bans&&typeof r.bans==='object'&&!Array.isArray(r.bans)){ banInfo.bans=r.bans; ipBan.bans=r.bans; }
    }
  }finally{ banGeoBusy=false; }
}
window.vtBanListUnban=async function(btn,ip){
  btn.disabled=true; btn.innerHTML='<span class="vt-spin"></span>';
  const r=await vtPostAct('ip-ban',{ip,op:'unban'});
  if(!r.ok){ vtToast(r.error||vtI18n.literal('Could not change the ban'),'error'); btn.disabled=false; btn.textContent=vtI18n.text('Unban'); return; }
  if(r.bans&&typeof r.bans==='object'&&!Array.isArray(r.bans)){ banInfo.bans=r.bans; ipBan.bans=r.bans; }
  vtBanListDraw();
  vtToast(vtI18n.format('{ip} is no longer banned',{ip}),'ok');
};
const IPBAN_JAILS=[...Object.values(IPBAN_NATIVE_JAILS),'plesk-one-week-ban','plesk-permanent-ban']; // the Plesk jails the button bans in, or undoes
const ipBan={loaded:false,loading:false,tool:'',hint:'',bans:{}};
// Once per page: which firewall tool bans (Imunify360, Plesk fail2ban, CSF, or none); then the open scans are drawn again
async function vtIpBanStatus(){
  if(ipBan.loaded||ipBan.loading||!scIsAdmin) return;
  ipBan.loading=true;
  const r=await vtPostAct('ip-ban',{op:'status'});
  Object.assign(ipBan,{loaded:true,loading:false,tool:r.tool||'',jail:r.jail||'',hint:r.hint||'',bans:r.bans&&typeof r.bans==='object'&&!Array.isArray(r.bans)?r.bans:{}});
  for(const domain of Object.keys(logSecData)){
    if(logSecData[domain]&&typeof logSecData[domain]==='object') vtLsPaint(domain);
  }
}
function vtIpBanBtn(domain,ip,banned){
  if(!ipBan.loaded){ vtIpBanStatus(); return ''; }
  banned=banned||!!ipBan.bans[ip];
  // Still banning or unbanning (also after the panel was drawn again): a busy button until the firewall answers
  if(ipBanBusy.has(ip)) return '<button type="button" class="vt-btn primary vt-ls-banbtn busy" disabled title="'+vtEsc(vtI18n.text(ipBanBusy.get(ip)==='ban'?'Banning…':'Unbanning…'))+'"><span class="vt-spin"></span> '+vtEsc(vtI18n.text(ipBanBusy.get(ip)==='ban'?'Banning…':'Unbanning…'))+'</button>';
  if(!ipBan.tool&&!banned) return ''; // no tool: no Ban button (the note under the list says what to switch on)
  const a='\''+vtEsca(domain)+'\',\''+vtEsca(ip)+'\'';
  return banned
    ?'<button type="button" class="vt-btn ghost vt-ls-banbtn off" onclick="vtIpBan(this,'+a+',\'unban\')" title="'+vtEsc(vtI18n.format('Remove the ban ({tool})',{tool:IPBAN_TOOLS[ipBan.bans[ip]?.tool||'fail2ban']}))+'">'+vtEsc(vtI18n.text('Unban'))+'</button>'
    :'<button type="button" class="vt-btn primary vt-ls-banbtn" onclick="vtIpBan(this,'+a+',\'ban\')" title="'+vtEsc(vtI18n.format('Block this address on the whole server: all sites, mail, FTP and SSH ({tool}).',{tool:IPBAN_TOOLS[ipBan.tool]||ipBan.tool}))+'">'+vtEsc(vtI18n.text('Ban'))+'</button>';
}
const ipBanBusy=new Map(); // ip → 'ban' | 'unban' while the firewall is being changed
window.vtIpBan=async function(btn,domain,ip,op){
  if(ipBanBusy.has(ip)) return;
  // Banning asks for a second click; unbanning does not
  if(op==='ban'&&!btn.dataset.armed){
    btn.dataset.armed='1'; btn.classList.add('armed'); btn.textContent=vtI18n.text('Click again to ban');
    setTimeout(()=>{ if(btn.isConnected&&btn.dataset.armed){ delete btn.dataset.armed; btn.classList.remove('armed'); btn.textContent=vtI18n.text('Ban'); } },4000);
    return;
  }
  delete btn.dataset.armed; btn.classList.remove('armed'); // the 4-second reset of the first click must not touch a busy button
  ipBanBusy.set(ip,op);
  btn.disabled=true; btn.classList.add('busy'); btn.innerHTML='<span class="vt-spin"></span> '+vtEsc(vtI18n.text(op==='ban'?'Banning…':'Unbanning…'));
  const g=geoCache[ip]||null;
  let r;
  try{ r=await vtPostAct('ip-ban',Object.assign({ip,op,domain},op==='ban'&&g&&g.cc?{cc:g.cc,country:g.name||g.cc}:{})); }
  finally{ ipBanBusy.delete(ip); }
  if(!r.ok){
    vtToast(r.error||vtI18n.literal('Could not change the ban'),'error');
    // Draw the button again where it is shown now (the panel may have been drawn again meanwhile)
    if(btn.isConnected){ btn.disabled=false; btn.classList.remove('busy'); btn.textContent=vtI18n.text(op==='ban'?'Ban':'Unban'); }
    for(const dm of Object.keys(logSecData)) if(logSecData[dm]&&typeof logSecData[dm]==='object') vtLsPaint(dm);
    return;
  }
  if(r.bans&&typeof r.bans==='object'&&!Array.isArray(r.bans)){ ipBan.bans=r.bans; banInfo.bans=r.bans; vtBanListDraw(); }
  // Show it at once in the list; the next scan reads the firewall again
  const d=logSecData[domain];
  if(d&&typeof d==='object'){
    const bs=d.ban_status=d.ban_status||{ips:{}}; bs.ips=bs.ips||{};
    const cur=bs.ips[ip]||{state:'fail2ban',chains:[],jails:[]};
    cur.jails=(cur.jails||[]).filter(j=>!IPBAN_JAILS.includes(j));
    if(r.banned&&r.tool==='fail2ban') cur.jails.push(r.jail||'plesk-one-week-ban');
    if(cur.jails.length||cur.chains?.length) bs.ips[ip]=cur; else delete bs.ips[ip];
  }
  // Every panel that shows this address (dashboard and Log file scanner) gets its Ban / Unban button back
  for(const dm of Object.keys(logSecData)) if(logSecData[dm]&&typeof logSecData[dm]==='object') vtLsPaint(dm);
  vtToast(r.banned?vtI18n.format('{ip} is banned on the whole server ({tool})',{ip,tool:IPBAN_TOOLS[r.tool]||r.tool}):vtI18n.format('{ip} is no longer banned',{ip}),'ok');
};
// A site's access log scan is shown in its dashboard panel and in Tools → Log file scanner: draw it in both
function vtLsPaint(domain,geo=true){
  const els=[document.getElementById('vtls-'+rid(domain)),...[...document.querySelectorAll('[data-ls-tool]')].filter(e=>e.dataset.lsTool===domain)];
  for(const el of els) if(el){ el.innerHTML=vtLogSecHTML(domain); if(geo) vtGeoFill(el); }
  if(typeof vtLscRowCounts==='function') vtLscRowCounts(domain);
}
// ── Tools → Log file scanner ──────────────────────────────────
let lscPeriod=86400,lscBulkBusy=false,lscBanThreshold=5;
const lscBulk=new Map();
function vtLogPeriodLabel(period){return vtI18n.text(({3600:'Last hour',86400:'1 day',172800:'2 days',604800:'1 week'})[period]||'1 day');}
window.vtLscPeriodChange=function(value){
  if(lscBusy||lscBulkBusy)return;
  lscPeriod=Number(value);lsc=null;lscOpen.clear();lscBulk.clear();vtLscLoad(false);
};
function vtBulkBanJobHTML(j){
  const state=j.bulkState,pct=state.total?Math.min(100,100*state.done/state.total):0;
  return '<div data-queue-id="'+vtEsc(j.id)+'" class="vt-q-item vt-q-fs '+j.state+'"><div class="vt-q-icon">'+(j.endedAt?(j.state==='failed'?'✕':'✓'):'<span class="vt-spin"></span>')+'</div><div class="vt-q-main"><div class="vt-q-dom">'+vtEsc(j.domain)+' <span class="vt-q-kind">'+vtEsc(vtI18n.text('Bulk IP blocking'))+'</span></div><div class="vt-q-msg">'+vtEsc(vtI18n.format('Banning {done}/{total}',{done:state.done,total:state.total}))+' · '+vtEsc(vtI18n.format('Banned {banned}; skipped/failed {failed}',{banned:state.banned,failed:state.failed}))+'</div><div class="vt-dbs-progress-track" role="progressbar" aria-label="'+vtEsc(vtI18n.text('Bulk IP blocking'))+'" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'+Math.round(pct)+'"><div class="vt-dbs-progress-fill" style="width:'+pct+'%"></div></div><div class="hint">'+Math.round(pct)+'%'+(state.currentIp?' · <code>'+vtEsc(state.currentIp)+'</code>':'')+'</div>'+(state.paused?'<div class="hint">'+vtEsc(vtI18n.text('Paused'))+': '+vtEsc(state.lastError)+'</div>':'')+'</div></div>';
}
function vtLscBulkPaint(domain,state,force=false){
  if(!force&&Date.now()-(state.paintedAt||0)<300)return;state.paintedAt=Date.now();
  if(currentTool==='logscan'&&document.visibilityState!=='hidden')document.querySelectorAll('[data-lsc-bulk-status]').forEach(node=>{if(node.dataset.lscBulkStatus===domain)node.innerHTML=vtLscBanHTML(domain,{});});
  if(!queueDismissed&&document.visibilityState!=='hidden'){
    const node=document.querySelector('[data-queue-id="'+state.monitor.id+'"]');if(node)node.outerHTML=vtBulkBanJobHTML(state.monitor);
  }
}
function vtLscBanHTML(domain,site){
  if(!scIsAdmin)return '';
  const state=lscBulk.get(domain+'|'+lscPeriod);
  const n=Object.entries(site.failed_ips||{}).filter(([ip,count])=>Number(count)>lscBanThreshold&&!ipBan.bans?.[ip]).length;
  const label=(state?.ready?vtI18n.format('Confirm ban ({count})',{count:state.list.length}):'BAN '+(state?.busy?state.total:n))+" IP's";
  const progress=state?.busy?'<div class="vt-lsc-bulk-progress" role="status" aria-live="polite"><strong>'+vtEsc(vtI18n.format('Banning {done}/{total}',{done:state.done,total:state.total}))+' · '+Math.round(100*state.done/Math.max(1,state.total))+'%</strong><div>'+vtEsc(vtI18n.format('Banned {banned}; skipped/failed {failed}',{banned:state.banned,failed:state.failed}))+'</div></div>':'';
  const tooltip=vtI18n.format('Only IP addresses with more than {count} failed logins in the selected period.',{count:(state?.busy||state?.ready)?(state.threshold??lscBanThreshold):lscBanThreshold});
  return '<button type="button" class="vt-btn primary" title="'+vtEsc(tooltip)+'" data-domain="'+vtEsc(domain)+'" onkeydown="event.stopPropagation()" onclick="event.stopPropagation();vtLscBanAll(this.dataset.domain)" '+(state?.busy||lscBusy||lscBulkBusy||(!n&&!state?.ready)?'disabled':'')+'>'+vtEsc(label)+'</button>'+progress+(state?.finished?'<div class="vt-lsc-bulk-progress" role="status">'+vtEsc(vtI18n.format('Banned {banned}; skipped/failed {failed}',{banned:state.banned,failed:state.failed}))+'</div>':'');
}
window.vtLscBanAll=async function(domain){
  if(!scIsAdmin||lscBulkBusy||lscBusy)return;
  const key=domain+'|'+lscPeriod;let state=lscBulk.get(key);
  if(!state?.ready){
    const r=await vtPostAct('log-ban-candidates',{domain,period:String(lscPeriod)});
    if(r.error){vtToast(r.error,'error');return;}
    lscBanThreshold=Number(r.threshold??lscBanThreshold);
    if(!r.candidates?.length){vtLscRender();vtToast(vtI18n.text('No eligible addresses to ban.'),'info');return;}
    state={ready:true,threshold:lscBanThreshold,list:r.candidates,period:lscPeriod,done:0,banned:0,failed:0,at:r.at};lscBulk.set(key,state);vtLscRender();return;
  }
  state.ready=false;state.busy=true;state.total=state.list.length;state.paused=false;state.lastError='';lscBulkBusy=true;
  const monitor={id:'ban-'+(++jobSeq),logsec:true,bulkban:true,domain,state:'running',startedAt:Date.now(),endedAt:null,bulkState:state};
  state.monitor=monitor;logSecJobs.push(monitor);startQTicker();renderQueue();vtLscBulkPaint(domain,state,true);
  const periodInput=document.getElementById('vt-lsc-period');if(periodInput)periodInput.disabled=true;
  const scan=document.getElementById('vt-lsc-scan');if(scan)scan.disabled=true;
  try{
    for(const entry of state.list){
      state.currentIp=entry.ip;ipBanBusy.set(entry.ip,'ban');vtLscBulkPaint(domain,state);
      let r;try{r=await vtPostAct('ip-ban',{op:'ban',domain,ip:entry.ip,log_period:String(state.period),bulk:'1'},90000);}catch(e){r={error:e.message};}finally{ipBanBusy.delete(entry.ip);}
      if(r?.ok&&r.banned){state.banned++;if(r.bans){ipBan.bans=r.bans;banInfo.bans=r.bans;}else if(r.ban){ipBan.bans[entry.ip]=r.ban;banInfo.bans[entry.ip]=r.ban;}}else state.failed++;
      state.done++;if(r?.network_error){state.paused=true;state.lastError=r.error;vtLscBulkPaint(domain,state,true);break;}vtLscBulkPaint(domain,state);
    }
  }finally{
    state.busy=false;state.finished=true;state.currentIp='';monitor.endedAt=Date.now();monitor.state=state.failed?'failed':'done';lscBulkBusy=false;vtLscBulkPaint(domain,state,true);renderQueue();if(periodInput)periodInput.disabled=false;if(scan)scan.disabled=false;
    vtLscRender();vtBanListDraw();
    vtToast(state.paused?state.lastError:vtI18n.format('Banned {banned}; skipped/failed {failed}',{banned:state.banned,failed:state.failed}),state.failed?'warn':'success');
  }
};
let lsc=null, lscBusy=false, lscOpen=new Set(), lscSort={key:'failed',dir:-1};
window.vtLscLoad=async function(refresh){
  if(lscBusy||lscBulkBusy) return; lscBusy=true;lscBulk.clear();
  const periodInput=document.getElementById('vt-lsc-period');if(periodInput)periodInput.disabled=true;
  const btn=document.getElementById('vt-lsc-scan');
  if(btn){ btn.setAttribute('aria-busy','true'); btn.disabled=true; btn.innerHTML='<span class="vt-spin"></span> '+vtEsc(vtI18n.text('Reading the access logs…')); }
  if(refresh) document.getElementById('vt-lsc-sub').textContent=vtI18n.text('Reading the access logs of every website; this takes up to a minute…');
  const overview=vtI18n.text('Access log overview');
  const monitor={id:'ls-'+(++jobSeq),logsec:true,logsummary:true,period:lscPeriod,domain:overview,state:'running',startedAt:Date.now(),endedAt:null,result:null,job:Date.now().toString(16).padStart(16,'0')+Math.random().toString(16).slice(2).padEnd(16,'0'),progress:{phase:'discover',percent:0}};
  logSecJobs.push(monitor);logSecProgress[overview]=monitor;startQTicker();renderQueue();monitor.progressTimer=setTimeout(()=>vtPollLogSecProgress(monitor),500);
  try{
    const r=refresh?await vtPostAct('log-summary',{refresh:'1',period:String(lscPeriod),progress_id:monitor.job}):await vtFetch('?action=log-summary&period='+lscPeriod+'&progress_id='+monitor.job).catch(e=>({error:vtRequestError(e)}));
    if(r&&r.sites&&typeof r.sites==='object'&&!Array.isArray(r.sites)){
      lsc=r;monitor.state='done';monitor.result={failed_logins:Object.values(r.sites).reduce((n,x)=>n+(Number(x.failed)||0),0),unique_ips:Object.values(r.sites).reduce((n,x)=>n+(Number(x.ips)||0),0)};
      monitor.msg=vtI18n.format('{count} websites · read {time}',{count:Object.keys(r.sites).length,time:fmtDT(r.at)});
    }
    else if(!lsc) lsc={error:r?.error||vtI18n.literal('The access logs could not be read')};
    else vtToast(r?.error||vtI18n.literal('The access logs could not be read'),'error');
  }finally{
    monitor.endedAt=Date.now();if(monitor.state==='running')monitor.state='failed';if(monitor.progressTimer)clearTimeout(monitor.progressTimer);renderQueue();
    lscBusy=false;if(periodInput)periodInput.disabled=false;
    if(btn){ btn.removeAttribute('aria-busy'); btn.disabled=false; btn.textContent=vtI18n.text('Scan now'); }
    vtLscRender();
  }
};
// A detailed scan of a site is newer than the overview: show its numbers in the row
function vtLscRowCounts(domain){
  const d=logSecData[domain]; if(!lsc?.sites?.[domain]||!d||typeof d!=='object'||d.error) return;
  if((d.period_seconds||86400)!==(lsc.period_seconds||86400))return;
  const s=lsc.sites[domain]; s.failed=+d.failed_logins||0; s.comments=+d.comment_attempts||0; s.ips=+d.unique_ips||0; s.botnet=!!d.botnet_possible;
  const row=document.querySelector('#vt-lsc-list tr[data-lsc="'+CSS.escape(domain)+'"]');
  if(row){ row.querySelector('.vt-lsc-f').innerHTML=vtLscNum(s.failed,s.failed>10?'danger':s.failed>0?'warn':''); row.querySelector('.vt-lsc-c').innerHTML=vtLscNum(s.comments,s.comments>0?'warn':''); row.querySelector('.vt-lsc-i').textContent=Number(s.ips).toLocaleString(vtI18n.language); }
}
function vtLscNum(n,tone){ return '<span class="vt-lsc-num'+(tone?' '+tone:'')+'">'+Number(n||0).toLocaleString(vtI18n.language)+'</span>'; }
window.vtLscSortBy=function(key){ lscSort=lscSort.key===key?{key,dir:-lscSort.dir}:{key,dir:key==='domain'?1:-1}; vtLscRender(); };
window.vtLscRender=function(){
  const box=document.getElementById('vt-lsc-list'), sub=document.getElementById('vt-lsc-sub'); if(!box) return;
  if(!lsc){ box.innerHTML='<span class="hint">'+vtEsc(vtI18n.text('Loading…'))+'</span>'; return; }
  if(lsc.error){ box.innerHTML='<span style="color:var(--red)">'+vtEsc(lsc.error)+'</span>'; return; }
  const all=Object.entries(lsc.sites), attacked=all.filter(([,s])=>s.botnet).length;
  for(const id of ['vttb-logscan','vtnb-logscan']){ const el=document.getElementById(id); if(el){ el.textContent=attacked; el.style.display=attacked?'':'none'; el.title=vtI18n.text('Websites with possible botnet activity'); } }
  if(sub&&!lscBusy) sub.textContent=vtI18n.format('{count} websites · read {time}',{count:all.length,time:fmtDT(lsc.at)});
  const q=(document.getElementById('vt-lsc-search')?.value||'').trim().toLowerCase();
  const active=document.getElementById('vt-lsc-active')?.checked;
  let rows=all.filter(([d,s])=>(!q||d.includes(q))&&(!active||s.failed>0||s.comments>0||lscOpen.has(d)));
  const k=lscSort.key, dir=lscSort.dir;
  rows.sort((a,b)=>k==='domain'?dir*a[0].localeCompare(b[0]):(dir*((a[1][k]||0)-(b[1][k]||0))||a[0].localeCompare(b[0])));
  const th=(key,label)=>'<th><button type="button" class="vt-lsc-sort" onclick="vtLscSortBy(\''+key+'\')">'+vtEsc(vtI18n.text(label))+(lscSort.key===key?(lscSort.dir>0?' ▲':' ▼'):'')+'</button></th>';
  if(!rows.length){ box.innerHTML='<span class="hint">'+vtEsc(vtI18n.text(q?'No website matches the search.':'No failed logins or comment posts in the selected period.'))+'</span>'; return; }
  box.innerHTML='<div class="vt-tbl-wrap"><table class="vt-lsc-tbl"><thead><tr>'+th('domain','Website')+th('failed',vtI18n.text('Failed logins')+' · '+vtLogPeriodLabel(lscPeriod))+th('comments',vtI18n.text('Comment posts')+' · '+vtLogPeriodLabel(lscPeriod))+th('ips','Attacking addresses')+(scIsAdmin?'<th>'+vtEsc(vtI18n.text('Actions'))+'</th>':'')+'</tr></thead><tbody>'
    +rows.map(([d,s])=>{
      const open=lscOpen.has(d);
      return '<tr class="vt-lsc-row'+(open?' open':'')+'" data-lsc="'+vtEsc(d)+'" tabindex="0" onclick="vtLscToggle(this.dataset.lsc)" onkeydown="if(event.key===\'Enter\')vtLscToggle(this.dataset.lsc)">'
        +'<td><span class="vt-lsc-caret">'+(open?'▾':'▸')+'</span> <b>'+vtEsc(d)+'</b>'+(s.botnet?' <span class="vt-sh-pill bad" title="'+vtEsc(vtI18n.text('At least 5 addresses and 10 failed logins in the selected period'))+'">'+vtEsc(vtI18n.text('possible botnet'))+'</span>':'')+'</td>'
        +'<td class="vt-lsc-f">'+vtLscNum(s.failed,s.failed>10?'danger':s.failed>0?'warn':'')+'</td>'
        +'<td class="vt-lsc-c">'+vtLscNum(s.comments,s.comments>0?'warn':'')+'</td>'
        +'<td class="vt-lsc-i">'+Number(s.ips||0).toLocaleString(vtI18n.language)+'</td>'+(scIsAdmin?'<td><div data-lsc-bulk-status="'+vtEsc(d)+'">'+vtLscBanHTML(d,s)+'</div></td>':'')+'</tr>'
        +(open?'<tr class="vt-lsc-panel"><td colspan="'+(scIsAdmin?5:4)+'"><div class="vt-fs" data-ls-tool="'+vtEsc(d)+'">'+vtLogSecHTML(d)+'</div></td></tr>':'');
    }).join('')+'</tbody></table></div>';
  vtGeoFill(box);
  vtFocusApply('lsc');
};
window.vtLscToggle=function(domain){
  const reduced=window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
  if(lscOpen.has(domain)){
    const panel=document.querySelector('#vt-lsc-list tr[data-lsc="'+CSS.escape(domain)+'"] + tr.vt-lsc-panel > td > div');
    const done=()=>vtFocusRelease('lsc',domain,()=>{lscOpen.delete(domain);vtLscRender();});
    if(panel?.animate&&!reduced){const a=panel.animate([{height:panel.scrollHeight+'px',opacity:1,overflow:'hidden'},{height:'0px',opacity:0,overflow:'hidden'}],{duration:170,easing:'ease-out'});a.onfinish=done;}else done();
    return;
  }
  lscOpen.clear(); lscOpen.add(domain); vtLscRender(); vtFocusSet('lsc',domain);
  {const panel=document.querySelector('#vt-lsc-list tr[data-lsc="'+CSS.escape(domain)+'"] + tr.vt-lsc-panel > td > div');
   if(panel?.animate&&!reduced){const a=panel.animate([{height:'0px',opacity:0,overflow:'hidden',transform:'translateY(-6px)'},{height:panel.scrollHeight+'px',opacity:1,overflow:'hidden',transform:'translateY(0)'}],{duration:230,easing:'cubic-bezier(.2,.7,.2,1)'});a.onfinish=()=>a.cancel();}}
  if(!logSecData[domain]||(logSecData[domain].period_seconds||86400)!==lscPeriod) vtLogSecToggle({open:true,logPeriod:lscPeriod},domain);
  else { logSecOpen[domain]=true; vtLsPaint(domain); }
};
window.vtLogSecRetry=function(domain){ delete logSecData[domain]; vtLogSecToggle({open:true,logPeriod:currentTool==='logscan'?lscPeriod:86400},domain); };
window.vtLogSecToggle=async function(det,domain){
  if(det.isConnected===false) return;
  const period=Number(det.logPeriod||(currentTool==='logscan'?lscPeriod:86400));
  if((logSecPeriods.get(domain)||logSecData[domain]?.period_seconds||86400)!==period)delete logSecData[domain];logSecPeriods.set(domain,period);
  const wasOpen=logSecOpen[domain]===true;logSecOpen[domain]=det.open;
  if(!det.open||logSecData[domain]==='loading') return;
  if(logSecData[domain]){
    // An intentional reopen gets the opening sweep; remounted open details do not.
    if(!wasOpen&&typeof logSecData[domain]==='object')logSecMeterSeen.delete(logSecData[domain]);
    vtLsPaint(domain);
    return;
  }
  delete logSecProgress[domain];logSecData[domain]='loading';
  const rid2=rid(domain);
  vtLsPaint(domain,false);
  // Create a Scan Monitor job for this log scan
  const lsj={id:'ls-'+(++jobSeq),logsec:true,period,domain,state:'running',startedAt:Date.now(),endedAt:null,result:null,msg:'',job:Date.now().toString(16).padStart(16,'0')+Math.random().toString(16).slice(2).padEnd(16,'0'),progress:{phase:'discover',percent:0}};
  logSecProgress[domain]=lsj;
  logSecJobs=logSecJobs.filter(x=>x.domain!==domain||x.endedAt);
  logSecJobs.push(lsj); startQTicker(); renderQueue();
  lsj.progressTimer=setTimeout(()=>vtPollLogSecProgress(lsj),700);
  const r=await vtFetch('?action=site-log-sec&domain='+encodeURIComponent(domain)+'&progress_id='+lsj.job+'&period='+period).catch(e=>({error:vtRequestError(e)}));
  if(r&&!r.error) r._at=Date.now(); // shown next to Rescan logs
  if(logSecPeriods.get(domain)===period)logSecData[domain]=r;
  lsj.state=r&&!r.error?'done':'failed';
  lsj.result=r&&!r.error?r:null;
  lsj.endedAt=Date.now();if(lsj.progressTimer)clearTimeout(lsj.progressTimer);
  renderQueue();
  vtLsPaint(domain);
  const sum=document.getElementById('vtls-sum-'+rid2);
  if(sum&&r&&!r.error&&logSecPeriods.get(domain)===period) sum.innerHTML=vtReviewCount(vtLogSecReviewCount(r))+Number(r.failed_logins||0)+' failed login'+(r.failed_logins===1?'':'s')+(r.botnet_possible?' · possible botnet activity':'');
};
// ── IP-to-country (ipwho.is, HTTPS, free, no key) ────────────────────────
let geoLookup=false; // enabled via Settings → Trusted admin IPs
let trustedIpSet=new Set(); // IPs that are known-safe (from trusted_ips + trusted_resolved)
// Cloudflare published proxy ranges: https://www.cloudflare.com/ips/ (verified 2026-12-01).
function vtIpBytes(ip){
  if(typeof ip!=='string') return null;
  ip=ip.toLowerCase();
  const v4=value=>{const parts=value.split('.');return parts.length===4&&parts.every(p=>/^\d{1,3}$/.test(p)&&Number(p)<=255)?parts.map(Number):null;};
  if(!ip.includes(':')) return v4(ip);
  if(ip.includes('.')){
    const i=ip.lastIndexOf(':'), tail=v4(ip.slice(i+1));if(!tail) return null;
    ip=ip.slice(0,i+1)+((tail[0]<<8)|tail[1]).toString(16)+':'+((tail[2]<<8)|tail[3]).toString(16);
  }
  const halves=ip.split('::');if(halves.length>2) return null;
  const left=halves[0]?halves[0].split(':'):[], right=halves.length===2&&halves[1]?halves[1].split(':'):[];
  if(!left.concat(right).every(p=>/^[0-9a-f]{1,4}$/.test(p))) return null;
  const missing=8-left.length-right.length;
  if(halves.length===1?missing!==0:missing<1) return null;
  const words=left.concat(Array(missing).fill('0'),right).map(p=>parseInt(p,16));
  const bytes=words.flatMap(n=>[n>>8,n&255]);
  // IPv4-mapped IPv6 addresses use the same provider classification.
  return bytes.slice(0,10).every(n=>n===0)&&bytes[10]===255&&bytes[11]===255?bytes.slice(12):bytes;
}
function vtCloudflareIp(ip){
  const bytes=vtIpBytes(ip);if(!bytes) return false;
  const ranges=bytes.length===4?
    ['173.245.48.0/20','103.21.244.0/22','103.22.200.0/22','103.31.4.0/22','141.101.64.0/18','108.162.192.0/18','190.93.240.0/20','188.114.96.0/20','197.234.240.0/22','198.41.128.0/17','162.158.0.0/15','104.16.0.0/13','104.24.0.0/14','172.64.0.0/13','131.0.72.0/22']:
    ['2400:cb00::/32','2606:4700::/32','2803:f800::/32','2405:b500::/32','2405:8100::/32','2a06:98c0::/29','2c0f:f248::/32'];
  return ranges.some(range=>{const [base,prefix]=range.split('/'), network=vtIpBytes(base);let bits=Number(prefix);
    return network.every((n,i)=>{const take=Math.min(8,Math.max(0,bits));bits-=take;return !take||(bytes[i]>>(8-take))===(n>>(8-take));});});
}
function vtTrustBadge(ip){
  if(vtCloudflareIp(ip)) return '<span class="vt-trust cloudflare" title="Cloudflare proxy IP; visitor trust is separate">Cloudflare</span>';
  if(!ip||trustedIpSet.size===0) return '';
  if(trustedIpSet.has(ip)||trustedIpSet.has(ip.toLowerCase()))
    return '<span class="vt-trust ok" title="Trusted IP address">trusted</span>';
  return vtI18n.literal('<span class="vt-trust warn" title="Not in the trusted IP list">not trusted</span>');
}
const geoCache={};
const geoPending={};
function vtGeoIp(ip){
  if(geoPending[ip]) return geoPending[ip];
  return geoPending[ip]=vtGeoIpLookup(ip).finally(()=>{delete geoPending[ip];});
}
async function vtGeoIpLookup(ip){
  if(!geoLookup||!ip) return null;
  if(/^(127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/.test(ip)) return null;
  if(ip in geoCache) return geoCache[ip];
  geoCache[ip]=null;
  const job={id:++geoSeq,ip,state:'running',startedAt:Date.now(),endedAt:null,result:null};
  geoJobs.push(job);
  renderQueue();
  try{
    const r=await fetch('https://ipwho.is/'+encodeURIComponent(ip)).then(r=>r.json());
    if(r.success&&r.country_code){ const geo={cc:r.country_code,name:r.country}; geoCache[ip]=geo; job.result=geo; }
    job.state='done';
  }catch(e){ job.state='failed'; }
  job.endedAt=Date.now();
  renderQueue();
  return geoCache[ip];
}
function vtGeoFlag(cc){
  if(!/^[a-z]{2}$/i.test(cc||'')) return '';
  // An image, not a flag emoji: Windows has no flag emoji and shows the two letters instead
  return '<img class="vt-geoflag" src="https://cdn.ipwhois.io/flags/'+cc.toLowerCase()+'.svg" alt="'+vtEsc(cc.toUpperCase())+'" onerror="this.replaceWith(this.alt)">';
}
function vtGeoSpan(ip){
  if(!geoLookup||!ip) return '';
  const geo=geoCache[ip];
  if(geo) return '<span class="vt-geoip" title="'+vtEsc(geo.name)+'"> '+vtGeoFlag(geo.cc)+' '+vtEsc(geo.name)+'</span>';
  return '<span class="vt-geoip" data-geoip="'+vtEsc(ip)+'"></span>';
}
async function vtGeoFill(root){
  if(!geoLookup) return;
  const spans=[...(root||document).querySelectorAll('.vt-geoip[data-geoip]:not([data-geo-done])')];
  for(const span of spans){
    span.dataset.geoDone='1';
    const geo=await vtGeoIp(span.dataset.geoip);
    if(geo) { span.innerHTML=' '+vtGeoFlag(geo.cc)+' '+vtEsc(geo.name); span.title=geo.name; }
  }
}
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
  let r;
  for(;;){
    r=await vtFetch('?action=gsb-live&domain='+encodeURIComponent(domain)+(force?'&force=1':'')).catch(()=>null);
    if(r?.result?.state!=='rate_limited') break;
    gsbChecking[domain]='waiting'; if(fsOpen[domain]==='vt') vtFsRefresh(domain);
    await delay(Math.max(1,r.result.retry_after||60)*1000);
    if(fsOpen[domain]!=='vt'){delete gsbChecking[domain];return;}
    gsbChecking[domain]=true;
  }
  delete gsbChecking[domain];
  gsb.results=gsb.results||{};
  if(r?.result) gsb.results[domain]=r.result;
  else gsb.results[domain]={checked_at:Math.floor(Date.now()/1000),state:'failed',threats:[],error:r?.error||vtI18n.literal('Network error')};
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
/** Ask Avast and/or AVG now, one after the other (force = also when a result of the last 5 minutes exists) */
window.vtAvastLive=async function(domain,force){
  for(const pr of (avast.products||[])){
    const k=domain+'|'+pr.id;
    if(avChecking[k]) continue;
    avChecking[k]=true; if(fsOpen[domain]==='vt') vtFsRefresh(domain);
    let r;
    for(;;){
      r=await vtFetch('?action=avast-live&domain='+encodeURIComponent(domain)+'&product='+pr.id+(force?'&force=1':'')).catch(()=>null);
      if(r?.result?.state!=='rate_limited') break;
      avChecking[k]='waiting'; if(fsOpen[domain]==='vt') vtFsRefresh(domain);
      await delay(Math.max(1,r.result.retry_after||60)*1000);
      if(fsOpen[domain]!=='vt'){delete avChecking[k];return;}
      avChecking[k]=true;
    }
    delete avChecking[k];
    const res=avast.results=avast.results||{}; res[domain]=res[domain]||{};
    if(r?.result){res[domain][pr.id]=r.result; if(r.result.state==='ok') histSites.add(domain);}
    else res[domain][pr.id]={url:'https://'+domain+'/',checked_at:Math.floor(Date.now()/1000),http:0,state:'failed',findings:[],error:r?.error||vtI18n.literal('Network error')};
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
// ── Clean (Imunify) and quarantine, administrator only ─────────
// Clean: Imunify removes the malicious code and keeps the original (Undo puts it back).
// Quarantine: the file moves to a root-only folder on the server (Restore puts it back exactly).
// Every action is one click plus a confirmation; a scan never cleans anything by itself.
let fileact={admin:false,imunify:false}, handled={}, faState={}, faNote={}, faBulk={};
function faKey(d,f){return d+'|'+f;}
function faFile(domain,id,i){return fsFull[domain+'|'+id]?.found?.[i]?.file;}
function faHandledOf(domain,file){return (handled[domain]||[]).find(h=>h.file===file);}
async function faPost(params){
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  return fetch(BASE+'?action=file-act',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},body:new URLSearchParams(params)})
    .then(r=>r.json()).catch(()=>({error:vtI18n.literal('Network error')}));
}
window.vtFaLoad=async function(domain){
  if(!fileact.admin) return;
  const r=await vtFetch('?action=file-handled&domain='+encodeURIComponent(domain)).catch(()=>null);
  if(r&&Array.isArray(r.handled)){handled[domain]=r.handled; vtFsRefresh(domain);}
};
function faCellHTML(domain,id,i,f){
  const e=vtEsca(domain), hd=faHandledOf(domain,f.file), st=faState[faKey(domain,f.file)];
  const a=(fn,label)=>'<a onclick="'+fn+'(\''+e+'\',\''+id+'\','+i+')">'+label+'</a>';
  if(st?.busy) return '<span class="vt-spin"></span> '+vtEsc(st.busy);
  if(!hd&&f.action==='deleted') return vtI18n.literal('<span class="vt-fa-done">Deleted from quarantine</span>');
  if(!hd&&f.action) return '<span class="vt-fa-done">'+(f.action==='cleaned'?'Cleaned':vtI18n.literal('In quarantine'))+'</span>';
  if(hd){const j=handled[domain].indexOf(hd);
    return hd.action==='cleaned'?vtI18n.literal('<span class="vt-fa-done">Cleaned by Imunify</span> · <a onclick="vtFaAskH(\'')+e+'\','+j+vtI18n.literal(')">Undo</a>')
                                :vtI18n.literal('<span class="vt-fa-done">In quarantine</span> · <a onclick="vtFaAskH(\'')+e+'\','+j+vtI18n.literal(')">Restore</a>');}
  return (fileact.imunify?a('vtFaClean',vtI18n.literal('Clean'))+' · ':'')+a('vtFaQuar',vtI18n.literal('Quarantine'));
}
// A long path that stays readable: folders muted and breakable after each slash, the file name bold
function vtPathHTML(path){
  const p=String(path||''),i=p.lastIndexOf('/'),dir=i>=0?p.slice(0,i+1):'',name=i>=0?p.slice(i+1):p;
  return '<code class="vt-path" title="'+vtEsc(p)+'">'+(dir?'<span class="vt-path-dir">'+dir.split('/').map(vtEsc).join('/<wbr>')+'</span>':'')+'<span class="vt-path-name">'+vtEsc(name)+'</span></code>';
}
function faDiffHTML(diff){
  return '<pre class="vt-fa-diff">'+diff.split('\n').filter(l=>!/^(---|\+\+\+) ?$/.test(l)).map(l=>{
    const c=l.startsWith('-')?'del':l.startsWith('+')?'add':l.startsWith('@@')?'hunk':'';
    return '<span'+(c?' class="'+c+'"':'')+'>'+vtEsc(l)+'</span>';}).join('\n')+'</pre>';
}
/** Does the cleanup remove the whole file? (only removed lines, nothing kept or added) */
function faWhole(diff){
  const body=String(diff||'').split('\n').filter(l=>l!==''&&!/^(---|\+\+\+|@@)/.test(l));
  return body.length>0&&body.every(l=>l.startsWith('-'));
}
function faPanelHTML(domain,id,i,f){
  const st=faState[faKey(domain,f.file)]; if(!st||st.busy) return '';
  const e=vtEsca(domain), b=(fn,label,cls)=>'<button type="button" class="vt-btn '+(cls||'ghost')+'" onclick="'+fn+'(\''+e+'\',\''+id+'\','+i+')">'+label+'</button>';
  let h;
  if(st.stage==='diff'){
    h='<strong>What Imunify will change</strong>'+(st.type?' <span class="hint">('+vtEsc(st.type)+')</span>':'')+faDiffHTML(st.diff||'')
     +'<div class="vt-fa-q">Lines marked <span class="del">−</span> are removed'+(faWhole(st.diff)?' (here: everything, so the file will be empty)':'')
     +vtI18n.literal('. Imunify keeps the original, so <strong>Undo</strong> puts it back. Check the site afterwards.</div>')
     +b('vtFaCleanGo',vtI18n.literal('Clean this file'),'primary')+' '+b('vtFaCancel',vtI18n.literal('Cancel'));
  }else if(st.stage==='confirmQ'){
    h='<div class="vt-fa-q"><strong>Move this file to quarantine?</strong> It is removed from the site and kept in a folder only root can open. '
     +vtI18n.literal('<strong>Restore</strong> puts it back exactly (same place, permissions and date). If the site needs this file, the site may break until you restore it.</div>')
     +b('vtFaQuarGo','Move to quarantine','primary')+' '+b('vtFaCancel',vtI18n.literal('Cancel'));
  }else{
    h='<div class="vt-fa-q'+(st.ok?' ok':' err')+'">'+vtEsc(st.msg||'')+'</div>'+b('vtFaCancel','OK');
  }
  return '<tr class="vt-fa-row"><td colspan="2">'+h+'</td></tr>';
}
function faSet(domain,file,s){const k=faKey(domain,file); if(s) faState[k]=s; else delete faState[k]; vtFsRefresh(domain);}
window.vtFaCancel=function(domain,id,i){faSet(domain,faFile(domain,id,i),null);};
window.vtFaQuar=function(domain,id,i){faSet(domain,faFile(domain,id,i),{stage:'confirmQ'});};
window.vtFaClean=async function(domain,id,i){
  const file=faFile(domain,id,i); if(!file) return;
  faSet(domain,file,{busy:vtI18n.literal('Checking with Imunify…')});
  let r=await faPost({op:'check',domain,file});
  if(r.pending) return faSet(domain,file,{msg:vtI18n.literal('Imunify is busy with another scan. Try again in a minute.')});
  if(r.error||r.item?.status!=='found') return faSet(domain,file,{msg:r.error||r.note||vtI18n.literal('Imunify does not recognise this file as malware, so it cannot clean it. Check the file yourself, or use Quarantine.')});
  faSet(domain,file,{busy:'Loading what Imunify will change…'});
  r=await faPost({op:'diff',domain,file});
  faSet(domain,file,r.error?{msg:r.error}:{stage:'diff',diff:r.diff||'',type:r.item?.type||'',size:r.size});
};
window.vtFaCleanGo=async function(domain,id,i){
  const file=faFile(domain,id,i); if(!file) return;
  faSet(domain,file,{busy:vtI18n.literal('Imunify is cleaning…')});
  const r=await faPost({op:'clean',domain,file});
  if(r.handled) handled[domain]=r.handled;
  if(r.ok) faReloadResults(domain);
  faSet(domain,file,r.ok?{ok:true,msg:(String(r.status||'').startsWith('cleanup_removed')?'Imunify removed the malicious content; the file is now empty.':vtI18n.literal('Imunify cleaned the file.'))+' Undo puts the original back. Check the site, then scan again.'}:{msg:r.error||vtI18n.literal('Cleaning failed')});
};
window.vtFaQuarGo=async function(domain,id,i){
  const file=faFile(domain,id,i); if(!file) return;
  faSet(domain,file,{busy:'Moving to quarantine…'});
  const r=await faPost({op:'quarantine',domain,file});
  if(r.handled) handled[domain]=r.handled;
  if(r.ok) faReloadResults(domain);
  faSet(domain,file,r.ok?{ok:true,msg:'The file is in quarantine'+(fileact.qdays>0?' (deleted automatically after '+fileact.qdays+' days)':'')+'. Restore puts it back. Check the site, then scan again.'}:{msg:r.error||vtI18n.literal('Could not move the file')});
};
// Undo a cleanup / restore from quarantine: puts the infected file back, so it asks first
window.vtFaAskH=function(domain,j){const hd=handled[domain]?.[j]; if(!hd) return; faNote[domain]={ask:j,file:hd.file,action:hd.action}; vtFsRefresh(domain);};
window.vtFaNoteClose=function(domain){delete faNote[domain]; vtFsRefresh(domain);};
window.vtFaAskD=function(domain,j){const hd=handled[domain]?.[j]; if(!hd) return; faNote[domain]={ask:j,file:hd.file,action:'qdelete'}; vtFsRefresh(domain);};
window.vtFaGoH=async function(domain,j,del){
  const hd=handled[domain]?.[j]; if(!hd) return;
  faNote[domain]={busy:del?'Deleting…':hd.action==='cleaned'?vtI18n.literal('Imunify is restoring the original…'):'Putting the file back…'}; vtFsRefresh(domain);
  const r=await faPost(del?{op:'qdelete',domain,qid:hd.qid}:hd.action==='cleaned'?{op:'restore',domain,file:hd.file}:{op:'unquarantine',domain,qid:hd.qid});
  if(r.handled) handled[domain]=r.handled;
  delete faState[faKey(domain,hd.file)];
  faNote[domain]=r.ok?{ok:true,msg:hd.file+(del?': deleted for good.':hd.action==='cleaned'?': Imunify put the original back.':': the file is back in place.')+(r.note?' '+r.note:'')}:{msg:r.error||vtI18n.literal('Failed')};
  vtFsRefresh(domain); faReloadResults(domain);
};
/** After cleaning, quarantine or restore: fetch the stored scan results again, so the infected counts follow */
async function faReloadResults(domain){
  for(const id of Object.keys(scans[domain]||{})){
    const r=await vtFetch('?action=file-result&scanner='+id+'&domain='+encodeURIComponent(domain)).catch(()=>null);
    if(!r?.result) continue;
    scans[domain][id]=r.result; if(fsFull[domain+'|'+id]) fsFull[domain+'|'+id]=r.result;
  }
  vtFsRefresh(domain);
}
function faNoteHTML(domain){
  const n=faNote[domain]; if(!n) return '';
  const e=vtEsca(domain);
  if(n.busy) return '<div class="vt-fa-q"><span class="vt-spin"></span> '+vtEsc(n.busy)+'</div>';
  if(n.ask!==undefined&&n.action==='qdelete') return vtI18n.literal('<div class="vt-fa-q err"><strong>Delete <code>')+vtEsc(n.file)+'</code> from quarantine for good?</strong> '
    +vtI18n.literal('It cannot be restored afterwards.</div><button type="button" class="vt-btn danger" onclick="vtFaGoH(\'')+e+'\','+n.ask+vtI18n.literal(',1)">Delete permanently</button> ')
    +'<button type="button" class="vt-btn ghost" onclick="vtFaNoteClose(\''+e+vtI18n.literal('\')">Cancel</button>');
  if(n.ask!==undefined) return '<div class="vt-fa-q"><strong>'+(n.action==='cleaned'?'Undo the cleanup of':vtI18n.literal('Restore'))+' <code>'+vtEsc(n.file)+'</code>?</strong> '
    +'This puts the infected file back on the site.</div><button type="button" class="vt-btn primary" onclick="vtFaGoH(\''+e+'\','+n.ask+')">'+(n.action==='cleaned'?vtI18n.literal('Undo cleanup'):'Restore file')+'</button> '
    +'<button type="button" class="vt-btn ghost" onclick="vtFaNoteClose(\''+e+vtI18n.literal('\')">Cancel</button>');
  return '<div class="vt-fa-q '+(n.ok?'ok':'err')+'">'+vtEsc(n.msg||'')+' <a onclick="vtFaNoteClose(\''+e+'\')">OK</a></div>';
}
/** Cleaned and quarantined files of a site, with Undo / Restore */
function faHandledHTML(domain){
  if(!fileact.admin) return '';
  const list=handled[domain]||[], e=vtEsca(domain);
  if(!list.length&&!faNote[domain]) return '';
  let h=vtI18n.literal('<div class="vt-fa-handled"><div class="vt-tr-title" style="margin-top:12px">Cleaned and quarantined files</div>')+faNoteHTML(domain);
  if(list.length) h+='<div class="vt-flist" role="list">'
    +list.map((hd,j)=>'<div role="listitem" class="vt-flist-item"><div class="vt-flist-main">'+vtPathHTML(hd.file)+'<div class="vt-flist-what">'+(hd.action==='cleaned'?vtI18n.literal('Cleaned by Imunify'):vtI18n.literal('In quarantine'))
      +' · '+vtAgo(hd.at)+(hd.by?' · by '+vtEsc(hd.by):'')
      +(hd.action==='quarantined'&&fileact.qdays>0?' · <span class="hint">deleted automatically on '+new Date((hd.at+fileact.qdays*86400)*1000).toLocaleDateString(vtI18n.language)+'</span>':'')
      +'</div></div><div class="vt-flist-acts"><a onclick="vtFaAskH(\''+e+'\','+j+')">'+(hd.action==='cleaned'?vtI18n.literal('Undo'):vtI18n.literal('Restore'))+'</a>'
      +(hd.action==='quarantined'?' · <a class="vt-fa-del" onclick="vtFaAskD(\''+e+'\','+j+vtI18n.literal(')">Delete</a>'):'')+'</div></div>').join('')+'</div>';
  return h+'</div>';
}
// Clean all / quarantine all files in a result, one by one
function faBulkHTML(domain,id,found){
  if(!fileact.admin) return '';
  const e=vtEsca(domain), b=faBulk[domain];
  const open=found.filter(f=>!faHandledOf(domain,f.file)&&!f.handled).length;
  if(b?.busy) return '<div class="vt-fa-bulk"><span class="vt-spin"></span> '+vtEsc(b.busy)+'</div>';
  if(b?.msg) return '<div class="vt-fa-bulk"><span class="vt-fa-q '+(b.ok?'ok':'err')+'">'+vtEsc(b.msg)+'</span> <a onclick="vtFaBulkClose(\''+e+'\')">OK</a></div>';
  if(b?.ask) return '<div class="vt-fa-bulk"><span class="vt-fa-q"><strong>'+(b.ask==='clean'?'Let Imunify clean':'Move to quarantine')+' all '+open+' file'+(open===1?'':'s')+'?</strong> '
    +(b.ask==='clean'?'Files Imunify does not recognise are skipped. Imunify keeps every original (Undo).':'Each file can be restored (Restore).')+' Check the site afterwards.</span> '
    +'<button type="button" class="vt-btn primary" onclick="vtFaBulkGo(\''+e+'\',\''+id+'\')">'+(b.ask==='clean'?vtI18n.literal('Clean all'):vtI18n.literal('Quarantine all'))+'</button> '
    +'<button type="button" class="vt-btn ghost" onclick="vtFaBulkClose(\''+e+vtI18n.literal('\')">Cancel</button></div>');
  if(open<2) return '';
  return '<div class="vt-fa-bulk">'+(fileact.imunify?'<a onclick="vtFaBulkAsk(\''+e+vtI18n.literal('\',\'clean\')">Clean all with Imunify</a> · '):'')
    +'<a onclick="vtFaBulkAsk(\''+e+vtI18n.literal('\',\'quar\')">Quarantine all</a></div>');
}
window.vtFaBulkAsk=function(domain,what){faBulk[domain]={ask:what}; vtFsRefresh(domain);};
window.vtFaBulkClose=function(domain){delete faBulk[domain]; vtFsRefresh(domain);};
window.vtFaBulkGo=async function(domain,id){
  const what=faBulk[domain]?.ask, found=fsFull[domain+'|'+id]?.found||[];
  const todo=found.filter(f=>!faHandledOf(domain,f.file)&&!f.handled).map(f=>f.file);
  let done=0, skipped=0; const fails=[];
  for(let n=0;n<todo.length;n++){
    const file=todo[n];
    faBulk[domain]={busy:(what==='clean'?'Cleaning':'Moving')+' '+(n+1)+' of '+todo.length+': '+file}; vtFsRefresh(domain);
    let r;
    if(what==='clean'){
      const c=await faPost({op:'check',domain,file});
      if(c.item?.status!=='found'){skipped++; continue;}
      r=await faPost({op:'clean',domain,file});
    }else r=await faPost({op:'quarantine',domain,file});
    if(r.handled) handled[domain]=r.handled;
    if(r.ok) done++; else fails.push(file+': '+(r.error||'failed'));
  }
  faReloadResults(domain);
  faBulk[domain]={ok:!fails.length,msg:(what==='clean'?'Cleaned ':'Quarantined ')+done+' of '+todo.length+'.'
    +(skipped?' '+skipped+' not recognised by Imunify (use Quarantine for those).':'')
    +(fails.length?' Not done: '+fails.join(' · ')+'.':'')+' Check the site, then scan again.'};
  vtFsRefresh(domain);
};
function fsRowHTML(domain,st){
  const id=fsOpen[domain]; if(!id) return '';
  if(id==='vt') return vtWhyRowHTML(domain,st);
  return '<tr class="vt-fs-row" id="vtfs-'+rid(domain)+'" data-domain="'+vtEsc(domain)+'" data-status="'+st+'"><td colspan="5"><div class="vt-fs">'+fsToolsHTML(domain)+fsResultHTML(domain,id,false)+'</div></td></tr>';
}
// Generated plugin cache files the review removed itself (WPML Twig cache): one line, no list
function wpCacheCleanedHTML(report){
  const c=report?.cache_cleaned;if(!c||!(c.deleted||c.quarantined||c.failed))return '';
  const parts=[c.deleted?vtI18n.format('{count} deleted',{count:c.deleted}):'',c.quarantined?vtI18n.format('{count} quarantined',{count:c.quarantined}):'',c.failed?vtI18n.format('{count} could not be removed (listed below)',{count:c.failed}):''].filter(Boolean).join(' · ');
  return '<div class="vt-cache-box">🧹 '+vtEsc(vtI18n.format('Generated plugin cache removed automatically ({providers}): {parts}',{providers:(c.providers||[]).join(', ')||'cache',parts}))+(c.at?' · '+vtEsc(vtAgo(c.at)):'')+'</div>';
}
function wpPersistenceHTML(report,domain=''){
  if(!report||report.state==='not_applicable'||!['complete','partial'].includes(report.state))return '';
  const cleaned=wpCacheCleanedHTML(report);if(cleaned&&!(report.findings||[]).length)return cleaned;
  const rules={executable_upload:'PHP-like filename in uploads',php_in_media:'PHP marker in a media file',mu_plugin:'Automatically loaded must-use plugin',dropin:'WordPress drop-in file',startup_setting:'Active PHP startup setting',php_handler:'PHP handler in .htaccess'};
  const gaps={root_unavailable:'Website root could not be checked',symlink_skipped:'Symbolic links were skipped',outside_root:'Paths outside the website were skipped',unreadable:'Some files or folders were unreadable',unsupported_file:'Unsupported file type was skipped',file_too_large:'Some files exceed the read limit',file_changed:'A file changed while being checked',limit_reached:'The scan budget was reached',findings_limited:'The observation list was limited',depth_limited:'Some folders exceed the depth limit',custom_paths_not_checked:'Custom WordPress content paths were not checked',checker_unavailable:'The startup checker was unavailable'};
  const findings=Array.isArray(report.findings)?report.findings:[],coverage=Array.isArray(report.coverage)?report.coverage:[];
  let h='<details class="vt-wp-audit" data-wp-review-kind="startup" data-domain="'+vtEsc(domain)+'"><summary>'+wpReviewPill(findings.filter(f=>!f.approved).length)+vtEsc(vtI18n.text('WordPress startup and uploads check'))+' · '+vtEsc(vtI18n.format('Review observations: {count}',{count:findings.filter(f=>!f.approved).length}))+(report.state==='partial'?' · '+vtEsc(vtI18n.text('Partial coverage')):'')+'</summary>';
  h+='<p class="hint">'+vtEsc(vtI18n.text('Read-only observations, not confirmed malware. Startup plugins and PHP settings can be legitimate. No files were changed.'))+'</p>';
  if(report.recognised)h+='<p class="hint">'+vtEsc(vtI18n.text('Recognised plugin data (excluded from review count)'))+': '+Object.entries(report.recognised).map(([name,n])=>vtEsc(name)+' ('+Number(n)+')').join(' · ')+'</p>';
  if(report.checked_at)h+='<p class="hint">'+vtEsc(fmtDT(Number(report.checked_at)))+'</p>';
  if(coverage.length)h+='<ul>'+coverage.map(code=>'<li>'+vtEsc(vtI18n.text(gaps[code]||'Partial coverage'))+'</li>').join('')+'</ul>';
  if(!findings.length)h+='<p>'+vtEsc(vtI18n.text(report.state==='partial'?'Incomplete checks must not be interpreted as clean.':'No observations in the checked locations. This is not a guarantee that the site is clean.'))+'</p>';
  else h+='<div class="vt-wp-audit-table"><table class="vt-fs-tbl"><thead><tr><th>'+vtEsc(vtI18n.text('File'))+'</th><th>'+vtEsc(vtI18n.text('Review'))+'</th></tr></thead><tbody>'+findings.map(f=>'<tr'+wpPreviewRowAttrs(domain,f)+(f.approved?' class="vt-wp-approved"':'')+'><td>'+wpPreviewButton(domain,f,f.file||'')+(f.size!=null?' <span class="vt-nat-size">'+vtEsc(vtFileSize(f.size))+'</span>':'')+'<div class="vt-wp-why">'+[...new Set([f.rule,...(f.observations||[]).map(o=>o.rule)])].map(rule=>vtEsc(vtI18n.text(rules[rule]||'Review'))).join(' · ')+'</div></td><td class="vt-wp-acts">'+wpApprovalButton(domain,f)+wpQuarantineButton(domain,f)+'</td></tr>').join('')+'</tbody></table></div>';
  return cleaned+h+'</details>';
}
function wpCoreIntegrityHTML(report,domain=''){
  if(!report||!['complete','partial'].includes(report.state))return '';
  const t=k=>vtEsc(vtI18n.text(k)),counts=report.counts||{},findings=Array.isArray(report.findings)?report.findings:[];
  const gaps={release_unknown:'The WordPress release could not be identified.',reference_unavailable:'Official WordPress checksums were unavailable.',checker_unavailable:'The startup checker was unavailable',root_unavailable:'Website root could not be checked',symlink_skipped:'Symbolic links were skipped',unreadable:'Some files or folders were unreadable',file_changed:'A file changed while being checked',file_too_large:'Some files exceed the read limit',limit_reached:'The scan budget was reached',findings_limited:'The observation list was limited'};
  const labels={changed:'Core file differs from the official checksum',missing:'Core file is missing',unavailable:'Core file could not be checked'};
  let h='<details class="vt-wp-audit" data-wp-review-kind="core" data-domain="'+vtEsc(domain)+'"'+((Number(counts.changed)||0)+(Number(counts.missing)||0)?' open':'')+'><summary>'+wpReviewPill(Math.max(0,(Number(counts.changed)||0)+(Number(counts.missing)||0)-findings.filter(f=>f.approved).length))+t('WordPress core integrity')+(report.state==='partial'?' · '+t('Partial coverage'):'')+'</summary><p class="hint">'+t('Only files listed in the official core manifest are compared. Differences require review; they are not proof of malware.')+'</p>';
  if(domain&&typeof scIsAdmin!=='undefined'&&scIsAdmin&&findings.some(f=>['changed','missing'].includes(f.state)))h+='<div class="vt-core-repair-control">'+scanActionHTML('vtWpCoreRepair(\''+vtEsca(domain)+'\')',wpCoreRepairBusy.has(domain),'Restore official core files')+'</div>';
  if(report.version)h+='<p>'+vtEsc(vtI18n.format('Compared with WordPress {version} ({locale})',{version:report.version,locale:report.locale||'—'}))+'</p>';
  if(report.reference_at)h+='<p class="hint">'+vtEsc(vtI18n.format('Reference fetched: {date}',{date:fmtDT(Number(report.reference_at))}))+'</p>';
  h+='<p>'+['matched','changed','missing','unavailable'].map((key,i)=>vtEsc(vtI18n.format(['Files matching official checksums: {count}','Changed core files: {count}','Missing core files: {count}','Core files not checked: {count}'][i],{count:Number(counts[key])||0}))).join(' · ')+'</p>';
  if(report.coverage?.length)h+='<ul>'+report.coverage.map(code=>'<li>'+t(gaps[code]||'Partial coverage')+'</li>').join('')+'</ul>';
  if(findings.length)h+='<div class="vt-wp-audit-table"><table class="vt-fs-tbl"><thead><tr><th>'+t('File')+'</th><th>'+t('Review')+'</th></tr></thead><tbody>'+findings.map(f=>'<tr'+wpPreviewRowAttrs(domain,f)+(f.approved?' class="vt-wp-approved"':'')+'><td>'+wpPreviewButton(domain,f,f.file||'')+'</td><td>'+wpApprovalButton(domain,f)+' '+t(labels[f.state]||'Review')+'</td></tr>').join('')+'</tbody></table></div>';
  return h+'</details>';
}
function nativeScanSummary(r){
  const number=new Intl.NumberFormat(vtI18n.language,{maximumFractionDigits:1}),date=r.finished?new Date(r.finished*1000).toLocaleDateString(vtI18n.language,{weekday:'long',day:'numeric',month:'short',year:'numeric'}):'—';
  const seconds=Number.isFinite(Number(r.secs))?Math.max(0,Number(r.secs)):r.finished&&r.started?Math.max(0,r.finished-r.started):0;
  return vtI18n.format('{date} · {count} Source files checked - {size} MB - {seconds} sec.',{date,count:Number(r.files)||0,size:number.format((Number(r.bytes)||0)/1048576),seconds:number.format(seconds)});
}
// ── Cache malware: what was found in cache folders and what automatic remediation did ──
const CACHE_STATUS={detected:['unchecked','Cache malware detected'],deleted:['clean','Cache malware automatically deleted'],quarantined:['clean','Cache malware automatically quarantined'],review:['suspicious','Cache malware awaiting review'],failed:['infected','Cache remediation failed']};
const CACHE_REASON={mode_off:'Automatic remediation is off',not_confirmed:'Heuristic or unconfirmed detection',protected_file:'Protected file',protected_folder:'Protected folder',backup_file:'Backup file',provider_not_verified:'Cache plugin not verified on disk',unknown_cache:'Unrecognised cache folder',detection_only:'Detection only for this cache',not_a_generated_cache_file:'Not a generated cache file of this plugin',recurring_limit:'Removed repeatedly; stopped to avoid an endless loop',batch_limit:'Waiting for the next scan (batch limit)',retry_limit:'Earlier attempts failed',unsafe_path:'Unsafe path'};
function cacheRemediationHTML(domain,r){
  // Cache malware is handled automatically: one line with what was removed, never a table.
  // Anything that could not be removed automatically stays in the normal findings list.
  const sum=r?.cache_remediation||{},gone=(sum.deleted||0)+(sum.quarantined||0),failed=sum.failed||0;
  if(!gone&&!failed&&!r?.cache_recurring)return '';
  const t=x=>vtEsc(vtI18n.text(x));
  let h='<div class="vt-cache-box">';
  if(r.cache_recurring)h+='<div class="vt-cache-warn" role="alert"><b>'+t('Recurring cache malware')+'</b> '+t('Malware has reappeared in regenerated cache files. The original source of the infection may still be present in the website files or database.')+' '+t('Scan the website files and the database.')+'</div>';
  const parts=[];
  if(sum.deleted)parts.push(vtI18n.format('{count} deleted',{count:sum.deleted}));
  if(sum.quarantined)parts.push(vtI18n.format('{count} quarantined',{count:sum.quarantined}));
  if(failed)parts.push(vtI18n.format('{count} could not be removed (listed below)',{count:failed}));
  if(parts.length)h+='<div class="vt-cache-line">🧹 <b>'+t('Cache malware removed automatically')+':</b> '+vtEsc(parts.join(' · '))+(sum.quarantined?' <span class="hint">'+t('Quarantined files can be restored under Cleaned and quarantined files.')+'</span>':'')+'</div>';
  return h+'</div>';
}
function nativeResultHTML(domain,r){
  const n=Number(r.review_count)||0,partial=r.native_state!=='complete',cacheOnly=!n&&((r.cache_remediation?.deleted||0)+(r.cache_remediation?.quarantined||0)>0||r.cache_recurring);
  let h='<p><span class="vt-badge '+(n?'suspicious':cacheOnly?'suspicious':partial?'unchecked':'clean')+'">'+vtEsc(vtI18n.text(n?'Suspicious':cacheOnly?(r.cache_recurring?'Recurring cache malware':'Cache cleaned; source not verified'):r.status==='running'?'Scanning…':partial?'Partial coverage':'Clean'))+'</span> '+vtEsc(vtI18n.format('Review observations: {count}',{count:n}))+'</p><p class="hint vt-native-scan-summary">'+vtEsc(nativeScanSummary(r))+'</p>';
  if(r.coverage?.length)h+='<p class="hint">'+vtEsc(vtI18n.text('Partial coverage'))+': '+r.coverage.map(x=>vtEsc(vtI18n.text({limit_reached:'The scan budget was reached',file_too_large:'Some files exceed the read limit',unreadable:'Some files or folders were unreadable',symlink_skipped:'Symbolic links were skipped',depth_limited:'Some folders exceed the depth limit',findings_limited:'The observation list was limited'}[x]||'Partial coverage'))).join(' · ')+'</p>';
  if(r.found?.length)h+='<div class="vt-wp-audit-table vt-nat-find-wrap"><table class="vt-fs-tbl vt-nat-find"><thead><tr><th>'+vtEsc(vtI18n.text('File'))+'</th><th>'+vtEsc(vtI18n.text('Review'))+'</th></tr></thead><tbody>'+r.found.map(f=>{f={...f,native:true};
    const what=NATIVE_RULE_LABEL[f.rule]||'Encoded hidden iframe',sev=f.severity==='medium'?'warn':'bad';
    const meta=[f.size!=null?'<span class="vt-nat-size">'+vtEsc(vtFileSize(f.size))+'</span>':'',f.signature?'<span class="vt-nat-sig">'+vtEsc(f.signature)+'</span>':'',(f.decode_chain||[]).length?'<span class="hint">'+vtEsc(f.decode_chain.join(' → '))+'</span>':'',f.host?'<span class="vt-nat-sig">'+vtEsc(f.host)+(f.listed?' · abuse.ch / '+vtEsc(f.listed.source||'URLhaus'):'')+'</span>':''].filter(Boolean).join(' ');
    return '<tr'+wpPreviewRowAttrs(domain,f)+(f.approved?' class="vt-wp-approved"':'')+'><td>'+wpPreviewButton(domain,f,f.file)+'<div class="vt-nat-what '+sev+'">'+vtEsc(vtI18n.text(what))+'</div>'+(meta?'<div class="vt-nat-meta">'+meta+'</div>':'')+'</td><td class="vt-nat-acts">'+wpApprovalButton(domain,f)+nativeCleanButton(domain,f)+nativeQuarantineButton(domain,f)+'</td></tr>';}).join('')+'</tbody></table></div>';
  if(n&&!r.found)h+='<p class="hint">'+vtEsc(vtI18n.text('Loading…'))+'</p>';
  return cacheRemediationHTML(domain,r)+h+vtIgnoredNote(r);
}
function fsResultHTML(domain,id,inline=false){
  const r=fsGet(domain,id), full=fsFull[domain+'|'+id], name=vtEsc(fsGet(domain,id)?.name||fsName(id)), e=vtEsca(domain);
  const close=inline?'':'<a onclick="vtWhyClick(\''+e+'\')">&larr; Details</a> · <a onclick="vtFsClose(\''+e+vtI18n.literal('\')">Close</a>');
  let h;
  if(id==='native'&&r?.status==='done')return nativeResultHTML(domain,full||r);
  if(!r&&inline) return vtI18n.literal('<div class="hint">No saved result. ')+(scanners.find(sc=>sc.id===id)?.instant?vtI18n.literal('Refresh to read this scanner’s existing findings.'):vtI18n.literal('Start a scan to check this site’s files.'))+'</div>';
  if(!r){
    h='<div class="vt-fs-head"><span class="vt-spin"></span> <strong>'+name+'</strong> starting…<span class="sp"></span>'+close+'</div><div class="vt-fs-bar"></div>';
  }else if(r.status==='queued'){
    h='<div class="vt-fs-head"><strong>'+name+'</strong> waiting: another scan is running on the server; this one starts right after it.<span class="sp"></span>'+close+'</div><div class="vt-fs-bar wait"></div>';
  }else if(r.status==='running'){
    const pr=fsProgress(r);
    h='<div class="vt-fs-head"><span class="vt-spin"></span> <strong>'+name+'</strong> '+(r.phase?vtEsc(vtI18n.text(r.phase)):'is scanning the files in <code>'+vtEsc(r.root||'')+'</code>')+' · started '+vtAgo(r.started)+'<span class="sp"></span>'+close+'</div>'
     +(pr?'<div class="vt-fs-prog" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'+pr.pct+'"><div style="width:'+pr.pct+'%"></div></div>'
          +'<div class="vt-fs-note"><strong>'+pr.pct+'%</strong>'+(pr.files?' · '+pr.files:'')+(pr.left?' · '+pr.left:'')+'</div>'
        :'<div class="vt-fs-bar"></div>')
     +'<div class="vt-fs-note">You can leave this page; the scan keeps running.</div>';
  }else if(r.status==='done'){
    const inst=scanners.find(x=>x.id===id)?.instant;
    const again='<a onclick="vtFsScan(\''+e+'\',\''+id+'\')">'+(inst?vtI18n.literal('Refresh'):vtI18n.literal('Scan again'))+'</a>';
    h='<div class="vt-fs-head"><strong>'+name+'</strong>'
     +(r.infected?'<span class="bad">'+r.infected+' infected file'+(r.infected===1?'':'s')+'</span>':vtI18n.literal('<span class="good">no infected files</span>'))
     +'<span>in '+(r.files||0).toLocaleString(vtI18n.language)+' files · '+vtAgo(r.finished)+(r.errors?' · '+r.errors+' file(s) could not be read':'')+'</span>'
     +'<span class="sp"></span>'+(inline?'':again+' · '+close)+'</div>';
    const found=full?.found;
    if(r.note) h+='<div class="vt-fs-note">'+vtEsc(r.note)+'</div>';
    h+=cacheRemediationHTML(domain,full||r)+vtIgnoredNote(full||r);
    if((r.infected||r.listed)&&!found) h+=vtI18n.literal('<div class="vt-fs-note"><span class="vt-spin"></span> Loading the file list…</div>');
    if(found&&found.length){
      const act=fileact.admin;
      h+=faBulkHTML(domain,id,found)
        +'<div class="vt-flist" role="list"><div class="vt-flist-head">'+vtI18n.literal('File (in <code>')+vtEsc(r.root||'')+'</code>)</div>'
        +found.map((f,i)=>f.cache&&f.handled?'':'<div role="listitem" class="vt-flist-item'+(f.handled||f.action||(act&&faHandledOf(domain,f.file))?' handled':'')+'"><div class="vt-flist-main">'+vtPathHTML(f.file)+'<div class="vt-nat-meta"><span class="vt-nat-sig bad">'+vtEsc(f.signature)+'</span></div></div>'
          +(act?'<div class="vt-flist-acts">'+(f.handled?'':faCellHTML(domain,id,i,f))+'</div>'+faPanelHTML(domain,id,i,f).replace(/^<tr class="vt-fa-row"><td colspan="2">/,'<div class="vt-fa-row vt-flist-panel">').replace(/<\/td><\/tr>$/,'</div>'):'')+'</div>').join('')+'</div>';
      if((r.listed||r.infected)>found.length) h+='<div class="vt-fs-note">Showing the first '+found.length+' of '+(r.listed||r.infected)+'.</div>';
      h+='<div class="vt-fs-note">'+(act
          ?vtI18n.literal('<strong>Clean</strong> lets Imunify remove the malicious code; it keeps the original, so <strong>Undo</strong> puts it back. ')
           +vtI18n.literal('<strong>Quarantine</strong> moves the file to a folder only root can open; <strong>Restore</strong> puts it back. Nothing happens without your click. ')
           +'Check each file first, check the site afterwards, then scan again. '
          :(inst?'':'Nothing was changed or removed. ')+'Check each file, clean or delete it (or restore a backup), then scan again. ')
        +'Signatures starting with <code>PUA.</code> or <code>Heuristics.</code> are often false alarms.</div>';
    }
    h+=faHandledHTML(domain);
  }else{
    h='<div class="vt-fs-head"><strong>'+name+'</strong><span class="'+(r.status==='stopped'?'hint':'bad')+'">'+vtEsc(vtI18n.text(r.message||r.status))+'</span><span class="sp"></span>'
     +'<a onclick="vtFsScan(\''+e+'\',\''+id+vtI18n.literal('\')">Try again</a> · ')+close+'</div>';
  }
  if(r?.images_excluded)h+='<p class="hint">'+vtEsc(vtI18n.text('PNG, JPEG and GIF images are excluded from this scan.'))+'</p>';
  if(id==='native'&&r?.status==='running'&&r.found?.length)h+=nativeResultHTML(domain,{...r,files:r.done});
  if(r?.current_file)h+='<p class="hint vt-native-current-file"><code>'+vtEsc(r.current_file)+'</code></p>';
  return h;
}
/** Progress of a running file scan: {pct, files, left} or null when the scanner does not report it */
function fsProgress(r){
  const total=+r.total||0, done=Math.min(+r.done||0,total);
  if(!total) return null;
  const pct=Math.min(99,Math.floor(done/total*100));
  const imu=String(r.phase||'').startsWith('Imunify');   // Imunify reports a percentage, not files
  const files=imu?'':done.toLocaleString(vtI18n.language)+' of '+total.toLocaleString(vtI18n.language)+' files';
  // Time left from the speed so far, once there is enough to go on
  const el=Date.now()/1000-(+r.started||0);
  let left='';
  if(done>0&&el>=6&&done/total>=0.03){
    const s=Math.max(0,Math.round((total-done)*el/done));
    left=s<60?'less than a minute left':s<5400?'about '+Math.round(s/60)+' min left':'about '+(s/3600).toFixed(1)+' h left';
  }
  return {pct,files,left};
}
function vtFsProgressRefresh(domain,id){
  const pane=document.getElementById('vtfs-'+rid(domain));
  const widget=Array.from(pane?.querySelectorAll('[data-scanner]')||[]).find(el=>el.dataset.scanner===id);
  const output=widget?.querySelector('[data-scanner-result]');
  if(!output){vtFsRefresh(domain);return;}
  output.classList.add('busy');
  output.innerHTML=fsResultHTML(domain,id,true);
}
function vtFsRefresh(domain){updateRow(domain,results[domain]||null);if(typeof vtVsPaintDetail==='function')vtVsPaintDetail(domain);}
window.vtFsRefresh=vtFsRefresh;
// ── Focused site: one open panel at a time, the other site rows hidden; closing keeps the clicked row still ──
function vtFocusCfg(screen){
  if(screen==='dash')return {body:()=>document.getElementById('vt-tbody'),row:d=>document.getElementById('vtr-'+rid(d)),keep:d=>[document.getElementById('vtfs-'+rid(d))]};
  if(screen==='vs')return {body:()=>document.querySelector('#vt-vs-list .vt-vs-tbl tbody'),row:d=>[...document.querySelectorAll('#vt-vs-list tr[data-vs]')].find(r=>r.dataset.vs===d),keep:(d,row)=>[row?.nextElementSibling?.classList.contains('vt-vs-panel')?row.nextElementSibling:null]};
  if(screen==='lsc')return {body:()=>document.querySelector('#vt-lsc-list .vt-lsc-tbl tbody'),row:d=>[...document.querySelectorAll('#vt-lsc-list tr[data-lsc]')].find(r=>r.dataset.lsc===d),keep:(d,row)=>[row?.nextElementSibling?.classList.contains('vt-lsc-panel')?row.nextElementSibling:null]};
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
  logSecOpen[domain]=false;
  delete fsOpen[domain];fsSlidePending.delete(domain);
  if(vtRouteSite===domain){vtRouteSite=null;vtRouteSync();}
  const panel=document.getElementById('vtfs-'+rid(domain))?.querySelector('.vt-fs');
  if(!panel?.animate||window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches){vtFocusRelease('dash',domain,()=>vtFsRefresh(domain));return;}
  const animation=panel.animate([{height:panel.scrollHeight+'px',opacity:1,overflow:'hidden'},{height:'0px',opacity:0,overflow:'hidden'}],{duration:170,easing:'ease-out'});
  animation.onfinish=()=>vtFocusRelease('dash',domain,()=>vtFsRefresh(domain));
};
function vtDashCloseOthers(domain){for(const d of Object.keys(fsOpen))if(d!==domain){delete fsOpen[d];logSecOpen[d]=false;fsSlidePending.delete(d);vtFsRefresh(d);}}
window.vtFsClick=function(domain,id){
  if(fsOpen[domain]!=='vt'){vtDashCloseOthers(domain);vtFocusState().dash=domain;fsSlidePending.add(domain);}
  fsOpen[domain]='vt';fsScanCollOpen[domain]=true;vtFaLoad(domain);vtFsRefresh(domain);
  vtFsLoadWidgets(domain);
};

async function vtFsLoad(domain,id){
  const r=await vtFetch('?action=file-result&scanner='+id+'&domain='+encodeURIComponent(domain)).catch(()=>null);
  if(!r?.result) return;
  (scans[domain]=scans[domain]||{})[id]=r.result; fsFull[domain+'|'+id]=r.result; vtFsRefresh(domain);
}
window.vtFsStop=async function(domain,id,button){
  button.disabled=true;
  try{const r=await vtPostAct('file-scan-stop',{domain,scanner:id});if(!r?.ok)throw new Error(r?.error||vtI18n.text('Scan could not be stopped'));if(r.result){(scans[domain]=scans[domain]||{})[id]=r.result;fsFull[domain+'|'+id]=r.result;}updateFsJob(domain,id,'cancelled',null,vtI18n.text('Scan stopped by user'),null);vtFsRefresh(domain);}
  catch(e){button.disabled=false;vtToast(e.message,'error');}
};
window.vtFsScan=async function(domain,id,background=false,resume=false){
  if(fsBusy(domain,id)) return;
  if(!background){fsOpen[domain]='vt';fsScanCollOpen[domain]=true;}delete fsFull[domain+'|'+id];
  (scans[domain]=scans[domain]||{})[id]={status:'running',started:Date.now()/1000};
  addFsJob(domain,id);
  vtFsRefresh(domain);
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  const res=await fetch(BASE+'?action=file-scan',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},body:new URLSearchParams({domain,scanner:id,resume:resume?'1':'0'})})
    .then(r=>r.json()).catch(()=>({error:vtI18n.literal('Network error')}));
  if(res.error){
    vtToast(vtI18n.text(res.error),'error');
    updateFsJob(domain,id,'failed',null,res.error);
    if(res.result&&!['running','queued'].includes(res.result.status)) scans[domain][id]=res.result; else scans[domain][id]={status:'failed',message:res.error};
    vtFsRefresh(domain); return;
  }
  if(res.result){
    scans[domain][id]=res.result;
    if(res.result.status==='queued') updateFsJob(domain,id,'queued',null,'');
  }
  vtFsRefresh(domain); vtFsPoll(domain,id);
};
const fsPolling=new Set();
async function vtFsPoll(domain,id){
  const key=domain+'|'+id;
  if(fsPolling.has(key)) return;
  fsPolling.add(key);
  try{
    for(;;){
      await delay(scans[domain]?.[id]?.status==='running'?3000:5000);
      const r=await vtFetch('?action=file-result&scanner='+id+'&domain='+encodeURIComponent(domain)).catch(()=>null);
      if(!r?.result) continue;
      const prev=scans[domain]?.[id]?.status,prevDone=scans[domain]?.[id]?.done,prevFile=scans[domain]?.[id]?.current_file,prevPhase=scans[domain]?.[id]?.phase,prevTotal=scans[domain]?.[id]?.total;
      if(!wpReviewBusy.has(domain)){
        const p=r.result;
        if(p.status==='running'&&['WordPress startup and uploads check','Checking official WordPress core checksums'].includes(p.phase)){
          let review=getFsJob(domain,'wordpress-review');if(!review){review=addFsJob(domain,'wordpress-review');review.label=vtI18n.text('WordPress files and integrity scan');}
          review.progress=p;review.indet=!p.total;review.pct=p.total?Math.round(p.done/p.total*100):null;review.msg=vtI18n.text(p.phase)+(p.total?' · '+p.done+' / '+p.total:'');renderQueue();
        }
        if(id!=='native'&&p.status==='done'&&p.wordpress_core?.state){
          const review={audit:p.wordpress_audit,core:p.wordpress_core};wpReviewResults[domain]=review;wpReviewSummary[domain]=wpReviewSnapshot(review);
          let task=getFsJob(domain,'wordpress-review');if(!task){task=addFsJob(domain,'wordpress-review');task.label=vtI18n.text('WordPress files and integrity scan');}if(task){task.reviewCount=wpReviewCount(review);updateFsJob(domain,'wordpress-review','done',null,vtI18n.text('WordPress file review complete'));}
        }
        if(['error','timeout','failed'].includes(p.status)&&getFsJob(domain,'wordpress-review'))updateFsJob(domain,'wordpress-review','failed',null,p.message||vtI18n.text('Request failed'));
      }

      (scans[domain]=scans[domain]||{})[id]=r.result;
      if(r.result.status==='running') updateFsJob(domain,id,'running',null,'',r.result);
      else if(r.result.status==='queued') updateFsJob(domain,id,'queued',null,'',null);
      else if(r.result.status==='done') updateFsJob(domain,id,'done',r.result,'',null);
      else updateFsJob(domain,id,r.result.status==='stopped'?'cancelled':'failed',null,vtI18n.text(r.result.message||r.result.status||'Error'),null);
      if(['running','queued'].includes(r.result.status)){ if(prev!==r.result.status) vtFsRefresh(domain); else if(prevDone!==r.result.done||prevFile!==r.result.current_file||prevPhase!==r.result.phase||prevTotal!==r.result.total)vtFsProgressRefresh(domain,id); continue; }
      fsFull[key]=r.result; vtFsRefresh(domain);
      if(fsOpen[domain]!==id){ // panel closed meanwhile: tell the user
        // Only a finding is worth a notification; a clean result shows in the Scan Monitor and the site's panel
        if(r.result.status==='done'&&id==='native'){if(r.result.review_count)vtToast(vtI18n.text('Stingy File scanner')+' '+domain+': '+vtI18n.format('Review observations: {count}',{count:r.result.review_count}),'warn');}
        else if(r.result.status==='done'&&r.result.infected) vtToast(fsName(id)+' '+domain+': '+r.result.infected+' infected file(s) found','error');
        else vtToast(fsName(id)+' '+domain+': '+(r.result.message||r.result.status),'error');
      }
      break;
    }
  }finally{fsPolling.delete(key);}
}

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

// ── WordPress rogue admin user detection ─────────────────────
let wpUsersData={}; // {domain: 'loading' | {users, error, wp_path} | null}
const wpUsersDeleted=new Set(); // confirmed deletions; also filter late, in-flight account responses
let wpUsersPwd={}; // {domain+'|'+id: newPassword} — temporary after reset
let wpUsersOpen={}; // {domain: bool} — tracks open/closed state across re-renders
let histOpen={};        // {domain: bool} — history collapsible state
let stepsOpen={};       // {domain: bool} — cleanup steps collapsible state
let fsScanCollOpen={};    // {domain: bool} — file scanner collapsible state
let wpUserAct={};         // {'domain|id': 'loading'|{logins,posts,stream}|{error}} — activity cache
let wpUserActOpen={};     // {'domain|id': bool} — activity row open state

window.vtHistToggle=function(el,domain){if(el.isConnected===false)return;const wasOpen=histOpen[domain];histOpen[domain]=el.open;if(el.open&&!wasOpen)vtLoadSiteHist(domain);};
window.vtStepsToggle=function(el,domain){stepsOpen[domain]=el.open;};
const fsWidgetsLoading=new Set();
async function vtFsLoadWidgets(domain){
  if(fsWidgetsLoading.has(domain)) return;
  fsWidgetsLoading.add(domain);
  try{await Promise.all(scanners.filter(sc=>sc.id&&!sc.disabled).map(async sc=>{
    await vtFsLoad(domain,sc.id);
    if(fsBusy(domain,sc.id)) vtFsPoll(domain,sc.id);
  }));}finally{fsWidgetsLoading.delete(domain);}
}
// ── Tools → Virus scanner: the Stingy anti-virus Scanner on many websites at once ──
let vsData=null,vsFilter='all',vsSort={key:'st',dir:1},vsOpen=new Set(),vsSel=new Set(),vsTimer=null,vsLast={};
function vsCat(x){if(['running','queued'].includes(x.st))return 'busy';if(x.n>0)return 'infected';if(x.st==='done')return 'clean';return 'none';}
function vsRank(x){return {infected:0,busy:1,none:2,clean:3}[vsCat(x)];}
async function vtVsLoad(){
  const r=await vtFetch('?action=native-overview').catch(()=>null);
  if(!r?.ok){const el=document.getElementById('vt-vs-list');if(el&&!vsData)el.innerHTML='<span class="hint">'+vtEsc(r?.error||vtI18n.text('Request failed'))+'</span>';return;}
  const prev=vsLast;vsLast={};
  for(const x of r.sites){vsLast[x.d]=x.st+'|'+x.fin+'|'+x.n;
    // A finished scan of an open website: load its full result so the panel shows the files
    if(vsOpen.has(x.d)&&prev[x.d]&&prev[x.d]!==vsLast[x.d]){vtFsLoad(x.d,'native');}
    if(x.st==='done'&&x.n>0&&prev[x.d]&&prev[x.d].split('|')[0]!=='done'&&typeof vtFindAlert==='function')vtFindAlert('native',x.d,x.n,x.fin);
  }
  vsData=r;vtVsRender();vtVsSchedule();
}
function vtVsSchedule(){
  clearTimeout(vsTimer);
  const busy=(vsData?.sites||[]).some(x=>['running','queued'].includes(x.st));
  vsTimer=setTimeout(()=>{if(currentTool==='virus'&&document.visibilityState!=='hidden')vtVsLoad();else vtVsSchedule();},busy?3000:20000);
}
const VS_IO=[1,2,5,10,20,50,100,0];
function vtVsIoShow(i){const o=document.getElementById('vt-vs-io-out');if(o)o.textContent=VS_IO[i]?VS_IO[i]+' MB/s':vtI18n.text('Unlimited');}
window.vtVsIoShow=vtVsIoShow;
window.vtVsTuneIo=i=>vtVsTune('io',VS_IO[Number(i)]??0);
function vtVsCpuShow(v){const o=document.getElementById('vt-vs-cpu-out');if(o)o.textContent=v+'%';}
window.vtVsCpuShow=vtVsCpuShow;
window.vtVsTune=async function(key,value){
  const r=await vtPostAct('native-tune',{[key]:value}).catch(()=>null);
  if(!r?.ok){vtToast(r?.error||vtI18n.text('Could not save'),'error');return;}
  vsData&&(vsData.cpu=r.cpu,vsData.io=r.io,vsData.concurrency=r.concurrency);
  if(key==='io'){vtToast(r.io?vtI18n.format('Disk read per scan: {mb} MB/s · applies to scans that start next',{mb:r.io}):vtI18n.text('Disk read per scan: unlimited'),'success');return;}
  vtToast(key==='cpu'?vtI18n.format('CPU per scan: {pct}% · applies to scans that start next',{pct:r.cpu}):vtI18n.format('Scans at the same time: {count}',{count:r.concurrency}),'success');
};
window.vtVsFilter=function(f){vsFilter=f;document.querySelectorAll('#vt-vs-filters .vt-fbtn').forEach(b=>b.classList.toggle('active',b.dataset.vsf===f));vtVsRender();};
window.vtVsSortBy=function(key){vsSort=vsSort.key===key?{key,dir:-vsSort.dir}:{key,dir:key==='d'?1:-1};if(key==='st')vsSort.dir=vsSort.key===key&&vsSort.dir===-1?-1:vsSort.dir;vtVsRender();};
function vsShown(){
  const q=(document.getElementById('vt-vs-search')?.value||'').trim().toLowerCase();
  return (vsData?.sites||[]).filter(x=>(vsFilter==='all'||vsCat(x)===vsFilter)&&(!q||x.d.includes(q)));
}
function vsStatusHTML(x){
  const c=vsCat(x);
  if(c==='busy'){
    if(x.st==='queued')return '<span class="vt-vs-st busy">'+vtEsc(vtI18n.text('Queued'))+'</span>';
    const pct=x.total?Math.min(100,Math.round(x.done*100/x.total)):0;
    return '<span class="vt-vs-st busy"><span class="vt-spin"></span> '+vtEsc(vtI18n.text('Scanning'))+(x.total?' '+pct+'%':'')+'</span>'+(x.total?'<span class="vt-vs-prog"><i style="width:'+pct+'%"></i></span>':'')
      +(x.cur?'<span class="vt-vs-cur" title="'+vtEsc(x.cur)+'">'+vtEsc(x.cur)+'</span>':'');
  }
  if(c==='infected')return '<span class="vt-vs-st infected">⚠ '+vtEsc(vtI18n.text('Infected'))+'</span>';
  if(c==='clean')return x.state&&x.state!=='complete'?'<span class="vt-vs-st partial" title="'+vtEsc(vtI18n.text('Not every file could be checked within the limits'))+'">'+vtEsc(vtI18n.text('Clean · partial'))+'</span>':'<span class="vt-vs-st clean">✓ '+vtEsc(vtI18n.text('Clean'))+'</span>';
  if(x.st==='stopped')return '<span class="vt-vs-st partial">'+vtEsc(vtI18n.text(x.resume?'Paused':'Stopped'))+'</span>';
  if(x.st==='error'||x.st==='failed')return '<span class="vt-vs-st error" title="'+vtEsc(x.msg||'')+'">'+vtEsc(vtI18n.text('Error'))+'</span>';
  return '<span class="vt-vs-st none">'+vtEsc(vtI18n.text('Not scanned'))+'</span>';
}
function vtVsRender(){
  const el=document.getElementById('vt-vs-list');if(!el||!vsData)return;
  const all=vsData.sites||[],cnt={all:all.length,infected:0,clean:0,none:0,busy:0};for(const x of all)cnt[vsCat(x)]++;
  for(const k in cnt){const c=document.getElementById('vt-vs-c-'+k);if(c)c.textContent=cnt[k];}
  for(const id of ['vttb-virus','vtnb-virus']){const b=document.getElementById(id);if(b){b.textContent=cnt.infected;b.style.display=cnt.infected?'':'none';}}
  // State, buttons, CPU
  const running=all.filter(x=>x.st==='running').length,queued=all.filter(x=>x.st==='queued').length,paused=!!vsData.paused;
  const st=document.getElementById('vt-vs-state');
  if(st)st.innerHTML=(paused?'<span class="vt-vs-pill pause"><i></i>'+vtEsc(vtI18n.text('Paused'))+'</span>':running||queued?'<span class="vt-vs-pill run"><i></i>'+vtEsc(vtI18n.text('Scanning'))+'</span>':'<span class="vt-vs-pill idle"><i></i>'+vtEsc(vtI18n.text('Idle'))+'</span>')
    +'<span>'+vtEsc(vtI18n.format('{running} running · {queued} waiting',{running,queued}))+'</span>';
  const btn=(id,on)=>{const b=document.getElementById(id);if(b)b.disabled=!on;};
  btn('vt-vs-pause',!paused&&(running||queued));btn('vt-vs-continue',paused);btn('vt-vs-stop',paused||running||queued);
  const cpu=document.getElementById('vt-vs-cpu');if(cpu&&document.activeElement!==cpu){cpu.value=vsData.cpu||100;vtVsCpuShow(cpu.value);}
  const io=document.getElementById('vt-vs-io');if(io&&document.activeElement!==io){const i=VS_IO.indexOf(Number(vsData.io||0));io.value=String(i<0?7:i);vtVsIoShow(io.value);}
  const conc=document.getElementById('vt-vs-conc');if(conc&&document.activeElement!==conc)conc.value=String(vsData.concurrency||1);
  // Rows
  const k=vsSort.key,dir=vsSort.dir;
  const rows=vsShown().sort((a,b)=>{let v=0;
    if(k==='d')v=a.d.localeCompare(b.d);else if(k==='st')v=vsRank(a)-vsRank(b);else if(k==='n')v=a.n-b.n;else if(k==='files')v=(a.files||a.done)-(b.files||b.done);else if(k==='fin')v=a.fin-b.fin;
    return (v||a.d.localeCompare(b.d))*(k==='d'||k==='st'?dir:dir);});
  for(const d of [...vsSel])if(!all.some(x=>x.d===d))vsSel.delete(d);
  const sc=document.getElementById('vt-vs-selcnt');if(sc)sc.textContent=vsSel.size?'('+vsSel.size+')':'';btn('vt-vs-scan-sel',vsSel.size>0);
  const head=(key,label)=>'<th><button type="button" class="vt-lsc-sort" onclick="vtVsSortBy(\''+key+'\')">'+vtEsc(vtI18n.text(label))+(k===key?(dir>0?' ▲':' ▼'):'')+'</button></th>';
  const allSel=rows.length&&rows.every(x=>vsSel.has(x.d));
  el.innerHTML=rows.length?'<table class="vt-tbl vt-vs-tbl"><thead><tr><th style="width:28px"><input type="checkbox" aria-label="'+vtEsc(vtI18n.text('Select all shown'))+'" '+(allSel?'checked ':'')+'onclick="event.stopPropagation();vtVsSelAll(this.checked)"></th>'
    +head('d','Website')+head('st','Status')+head('n','Findings')+head('files','Files checked')+head('fin','Last scan')+'</tr></thead><tbody>'
    +rows.map(x=>{const e=vtEsca(x.d),open=vsOpen.has(x.d);
      return '<tr class="vt-vs-row'+(open?' open':'')+'" data-vs="'+vtEsc(x.d)+'" onclick="vtVsToggle(\''+e+'\')"><td onclick="event.stopPropagation()"><input type="checkbox" '+(vsSel.has(x.d)?'checked ':'')+'aria-label="'+vtEsc(x.d)+'" onchange="vtVsSel(\''+e+'\',this.checked)"></td>'
        +'<td><span class="vt-lsc-caret">'+(open?'▾':'▸')+'</span> <span class="vt-vs-dom">'+vtEsc(x.d)+'</span></td><td>'+vsStatusHTML(x)+'</td>'
        +'<td><span class="vt-vs-n'+(x.n?' bad':'')+'">'+(x.st||x.n?x.n:'–')+'</span></td>'
        +'<td class="vt-vs-num">'+(x.st==='running'&&x.total?Number(x.done).toLocaleString(vtI18n.language)+' / '+Number(x.total).toLocaleString(vtI18n.language):x.files?Number(x.files).toLocaleString(vtI18n.language):'–')+'</td>'
        +'<td class="vt-vs-num" title="'+(x.fin?vtEsc(fmtDT(x.fin)):'')+'">'+(x.fin?vtEsc(vtAgo(x.fin)):'–')+'</td></tr>'
        +(open?'<tr class="vt-vs-panel"><td colspan="6"><div class="vt-vs-detail" id="vtvs-'+rid(x.d)+'">'+vsDetailHTML(x.d)+'</div></td></tr>':'');}).join('')+'</tbody></table>'
    :'<p class="hint" style="padding:14px 0">'+vtEsc(vtI18n.text('No website matches the search.'))+'</p>';
  vtFocusApply('vs');
}
window.vtVsRender=vtVsRender;
// The file scanner section of a website, files only (like under the site on the dashboard)
function vsDetailHTML(domain){
  const list=(typeof scanners!=='undefined'?scanners:[]).filter(sc=>sc.id);
  const native=list.find(sc=>sc.id==='native');
  // Stingy File scanner on the left; ClamAV/Maldet, Imunify and the others stacked on the right
  const others=list.filter(sc=>sc.id!=='native').map(sc=>fsScannerWidgetHTML(domain,sc)).join('');
  return '<div class="vt-vs-widgets"><div class="vt-vs-wcol">'+(native?fsScannerWidgetHTML(domain,native):'')+'</div>'+(others?'<div class="vt-vs-wcol">'+others+'</div>':'')+'</div>';
}
function vtVsPaintDetail(domain){
  if(!vsOpen.has(domain))return;const box=document.getElementById('vtvs-'+rid(domain));if(box)box.innerHTML=vsDetailHTML(domain);
}
window.vtVsToggle=function(domain){
  if(vsOpen.has(domain)){
    const box=document.getElementById('vtvs-'+rid(domain));
    const done=()=>vtFocusRelease('vs',domain,()=>{vsOpen.delete(domain);vtVsRender();});
    if(box?.animate&&!window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches){const a=box.animate([{height:box.scrollHeight+'px',opacity:1,overflow:'hidden'},{height:'0px',opacity:0,overflow:'hidden'}],{duration:170,easing:'ease-out'});a.onfinish=done;}else done();
    return;
  }
  vsOpen.clear();vsOpen.add(domain);vtVsRender();vtFocusSet('vs',domain);
  const box=document.getElementById('vtvs-'+rid(domain));
  if(box?.animate&&!window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches){const a=box.animate([{height:'0px',opacity:0,overflow:'hidden',transform:'translateY(-6px)'},{height:box.scrollHeight+'px',opacity:1,overflow:'hidden',transform:'translateY(0)'}],{duration:230,easing:'cubic-bezier(.2,.7,.2,1)'});a.onfinish=()=>a.cancel();}
  vtFsLoadWidgets(domain).then(()=>vtVsPaintDetail(domain));
};
window.vtVsSel=function(domain,on){if(on)vsSel.add(domain);else vsSel.delete(domain);vtVsRender();};
window.vtVsSelAll=function(on){for(const x of vsShown()){if(on)vsSel.add(x.d);else vsSel.delete(x.d);}vtVsRender();};
async function vsScan(domains){
  domains=domains.filter(d=>{const x=(vsData?.sites||[]).find(s=>s.d===d);return x&&!['running','queued'].includes(x.st);});
  if(!domains.length){vtToast(vtI18n.text('These websites are already being scanned'),'info');return;}
  let started=0;
  for(let i=0;i<domains.length;i+=50){
    const r=await vtPostAct('native-scan-many',{domains:domains.slice(i,i+50).join(',')}).catch(()=>null);
    if(!r?.ok){vtToast(r?.error||vtI18n.text('Request failed'),'error');break;}started+=r.started||0;
  }
  vsSel.clear();if(started)vtToast(vtI18n.format('{count} websites queued for the malware scan',{count:started}),'success');
  if(typeof vtQueueAutoOpen==='function')vtQueueAutoOpen();
  vtPollServerQueue();await vtVsLoad();
}
window.vtVsScanSelected=()=>vsScan([...vsSel]);
window.vtVsScanShown=()=>vsScan(vsShown().map(x=>x.d));
window.vtVsControl=async function(op){
  const ids={pause:'vt-vs-pause',continue:'vt-vs-continue',stop:'vt-vs-stop'},b=document.getElementById(ids[op]);if(b)b.disabled=true;
  const r=await vtPostAct('native-control',{op}).catch(()=>null);
  if(!r?.ok)vtToast(r?.error||vtI18n.text('Request failed'),'error');
  vtPollServerQueue();
  if(r?.ok)vtToast(vtI18n.text(op==='pause'?'Malware scan paused':op==='continue'?'Malware scan continues':'Malware scan stopped'),'success');
  await vtVsLoad();
};
window.vtEnableSiteScanner=async function(domain,id){await vtToggleScanner(id,true);vtFsRefresh(domain);};
window.vtFsScanAll=async function(domain){
  vtWpReview(domain);
  for(const sc of scanners.filter(sc=>sc.id&&!sc.disabled)){
    if(!fsBusy(domain,sc.id)) await vtFsScan(domain,sc.id);
  }
};
window.vtFsScanCollToggle=function(el,domain){
  if(el.isConnected===false) return;
  const wasOpen=fsScanCollOpen[domain];fsScanCollOpen[domain]=el.open;
  if(el.open&&!wasOpen) vtFsLoadWidgets(domain);
};
window.vtWpUsersToggle=function(el,domain){
  if(el.isConnected===false) return;
  wpUsersOpen[domain]=el.open;
  if(el.open) vtWpUsersLoad(domain);
};

function vtWpUsersRefresh(domain){
  if(fsOpen[domain]==='vt'){
    updateRow(domain,results[domain]||null);
    const row=document.getElementById('vtfs-'+rid(domain));
    if(row) vtGeoFill(row);
  }
}

window.vtWpUsersLoad=(...a)=>vtWpUsersLoad(...a);
window.vtAdminClick=function(domain){
  if(fsOpen[domain]!=='vt'){ fsOpen[domain]='vt'; vtFsRefresh(domain); vtLoadSiteHist(domain); vtAvastLive(domain); vtGsbLive(domain); vtFaLoad(domain); }
  wpUsersOpen[domain]=true;
  vtWpUsersLoad(domain);
  updateRow(domain,results[domain]||null);
  setTimeout(()=>{ const el=document.getElementById('vtwu-'+rid(domain)); if(el) el.scrollIntoView({behavior:'smooth',block:'nearest'}); },200);
};
async function vtWpUsersLoad(domain,force){
  if(!scSeesAccounts||extSet.has(domain)) return;
  if(wpUsersData[domain]==='loading') return;
  if(!force&&wpUsersData[domain]) return;
  wpUsersData[domain]='loading'; vtWpUsersRefresh(domain);
  const r=await vtFetch('?action=wp-users&domain='+encodeURIComponent(domain)).catch(e=>({error:vtRequestError(e),users:[]}));
  if(Array.isArray(r?.users)) r.users=r.users.filter(u=>!wpUsersDeleted.has(domain+'|'+Number(u.id)));
  wpUsersData[domain]=r||{error:vtI18n.literal('Request failed'),users:[]};
  vtWpUsersRefresh(domain);
}

let wpUserDelArm={};       // {'domain|id': timer}: Delete clicked once, waiting for the second click
window.vtWpUserAction=async function(domain,userId,act){
  if(act==='delete'){
    const k=domain+'|'+userId, b=document.querySelector('[data-wu-act="delete-'+userId+'"]');
    if(!wpUserDelArm[k]){
      if(b) b.textContent=vtI18n.literal('Click again to delete');
      wpUserDelArm[k]=setTimeout(()=>{delete wpUserDelArm[k];if(b&&b.isConnected) b.textContent=vtI18n.literal('Delete');},4000);
      return;
    }
    clearTimeout(wpUserDelArm[k]); delete wpUserDelArm[k];
  }
  const fpToken=document.getElementById('forgery_protection_token')?.content||'';
  // Disable both buttons on this row while the request is in flight
  document.querySelectorAll('[data-wu-act^="delete-'+userId+'"],[data-wu-act^="reset-'+userId+'"]')
    .forEach(b=>{b.disabled=true;});
  const btn=document.querySelector('[data-wu-act="'+act+'-'+userId+'"]');
  if(btn) btn.textContent=act==='delete'?'Deleting…':'Resetting…';
  const r=await fetch(BASE+'?action=wp-user-action',{method:'POST',headers:{'X-Forgery-Protection-Token':fpToken},
    body:new URLSearchParams({domain,user_id:userId,act})}).then(x=>x.json()).catch(()=>({error:vtI18n.literal('Network error')}));
  if(!r?.ok){
    vtToast(r?.error||vtI18n.literal('Request failed'),'error');
    document.querySelectorAll('[data-wu-act^="delete-'+userId+'"],[data-wu-act^="reset-'+userId+'"]')
      .forEach(b=>{b.disabled=false;});
    if(btn) btn.textContent=act==='delete'?vtI18n.literal('Delete'):vtI18n.literal('Reset pwd');
    return;
  }
  if(r.new_password) wpUsersPwd[domain+'|'+userId]=r.new_password;
  const previous=wpUsersData[domain];
  const d=(previous&&typeof previous==='object')?previous:{};
  if(act==='delete'){
    const key=domain+'|'+Number(userId);wpUsersDeleted.add(key);
    delete wpUserAct[key];delete wpUserActOpen[key];delete wpUsersPwd[key];
  }
  d.users=(Array.isArray(r.users)?r.users:(d.users||[])).filter(u=>!wpUsersDeleted.has(domain+'|'+Number(u.id)));
  if(r.can_delete!==undefined) d.can_delete=!!r.can_delete;
  wpUsersData[domain]=d;
  vtToast(act==='delete'?vtI18n.literal('User deleted'):'Password reset — copy the new password now','ok');
  vtWpUsersRefresh(domain);
};

window.vtWpUserActToggle=async function(domain,userId){
  const key=domain+'|'+userId;
  wpUserActOpen[key]=!wpUserActOpen[key];
  if(wpUserActOpen[key]&&!wpUserAct[key]){
    wpUserAct[key]='loading';
    vtWpUsersRefresh(domain);
    const r=await vtFetch('?action=wp-user-activity&domain='+encodeURIComponent(domain)+'&user_id='+userId).catch(()=>null);
    wpUserAct[key]=r&&r.ok?r:{error:(r&&r.error)||vtI18n.literal('Failed to load')};
  }
  vtWpUsersRefresh(domain);
};

function vtActDate(ts){
  if(!ts) return '—';
  const d=new Date(ts*1000), p=x=>String(x).padStart(2,'0');
  return d.getFullYear()+'-'+p(d.getMonth()+1)+'-'+p(d.getDate())+' '+p(d.getHours())+':'+p(d.getMinutes());
}
// Log of an admin account of another system (Craft, Magento, PrestaShop, OpenCart, TYPO3, phpBB, MediaWiki, …)
window.vtCmsActToggle=async function(domain,login){
  const key=domain+'|cms:'+login;
  wpUserActOpen[key]=!wpUserActOpen[key];
  if(wpUserActOpen[key]&&!wpUserAct[key]){
    wpUserAct[key]='loading'; vtWpUsersRefresh(domain);
    const r=await vtFetch('?action=cms-user-activity&domain='+encodeURIComponent(domain)+'&login='+encodeURIComponent(login)).catch(()=>null);
    wpUserAct[key]=r&&r.ok?r:{error:(r&&r.error)||vtI18n.literal('Failed to load')};
  }
  vtWpUsersRefresh(domain);
};
function vtCmsActHTML(domain,login){
  const d=wpUserAct[domain+'|cms:'+login];
  let h='<div style="padding:6px 8px 10px;font-size:12px">';
  if(!d||d==='loading') return h+'<span class="vt-spin"></span> '+vtEsc(vtI18n.text('Loading activity…'))+'</div>';
  if(d.error) return h+'<span style="color:var(--red)">'+vtEsc(d.error)+'</span></div>';
  const a=d.activity||{}, ipHtml=ip=>ip?vtEsc(ip)+vtGeoSpan(ip)+vtTrustBadge(ip):'<span class="hint">'+vtEsc(vtI18n.text('IP not recorded'))+'</span>';
  const row=(label,val)=>'<div class="vt-sh-row"><div class="vt-sh-time" style="min-width:150px">'+vtEsc(vtI18n.text(label))+'</div><div class="vt-sh-text">'+val+'</div></div>';
  h+='<div style="font-weight:600;margin-bottom:4px">'+vtEsc(vtI18n.format('Account in {cms}',{cms:d.cms||'?'}))+'</div>';
  if(a.audit_available===false)h+='<p class="hint">'+vtEsc(vtI18n.text('Stored CMS activity log unavailable; older versions or disabled logging may have no records.'))+'</p>';
  if(a.audit_source)h+=row('Activity source','<code>'+vtEsc(a.audit_source)+'</code>');
  if(a.audit_sampled)h+='<p class="hint">'+vtEsc(vtI18n.text('Latest 2,000 activity records sampled; counts and history may be incomplete.'))+'</p>';
  if(d.cms==='Craft CMS'||d.cms==='Craft')h+='<p class="hint">'+vtEsc(vtI18n.text('Native revision history; this is not a complete audit trail.'))+'</p>';
  h+=row('Created',a.created?vtEsc(vtActDate(a.created)):'—');
  h+=row('Last login',a.last_login?vtEsc(vtActDate(a.last_login)):'<span class="hint">'+vtEsc(vtI18n.text('not recorded'))+'</span>');
  h+=row('Last IP address',ipHtml(a.last_ip||''));
  if(a.last_attempt_ip)h+=row('Last login attempt IP',ipHtml(a.last_attempt_ip));
  if(a.logins) h+=row('Logins in total',vtEsc(String(a.logins)));
  if(a.failed_logins) h+=row('Failed logins',vtEsc(String(a.failed_logins))+(a.last_failed?' · '+vtEsc(vtI18n.format('latest {date}',{date:vtActDate(a.last_failed)})):''));
  if(a.posts!=null) h+=row('Actions recorded',vtEsc(String(a.posts))+(a.last_edit?' · '+vtEsc(vtI18n.format('latest {date}',{date:vtActDate(a.last_edit)})):''));
  if(d.urls?.login) h+=row('Logs in at','<a href="'+vtEsc(d.urls.login)+'" target="_blank" rel="noopener">'+vtEsc(d.urls.login)+'</a>');
  const acts=Array.isArray(d.actions)?d.actions:[];
  h+='<div style="font-weight:600;margin:8px 0 4px">'+vtEsc(vtI18n.text('Latest actions'))+'</div>';
  if(!acts.length) h+='<div class="hint">'+vtEsc(vtI18n.text('This system keeps no log of actions for this account, or there are none.'))+'</div>';
  else h+=acts.map(x=>'<div class="vt-sh-row"><div class="vt-sh-time">'+vtEsc(vtActDate(x.ts))+'</div><div class="vt-sh-text">'+vtEsc(vtI18n.text(x.text))+(x.record_id?' · #'+Number(x.record_id):'')+'</div><div class="vt-act-ip">'+(x.ip?ipHtml(x.ip):'')+'</div></div>').join('');
  return h+'</div>';
}
function vtWpUserActHTML(domain,userId){
  const key=domain+'|'+userId, d=wpUserAct[key];
  let h='<div style="padding:6px 8px 10px;font-size:12px">';
  if(!d||d==='loading'){return h+vtI18n.literal('<span class="vt-spin"></span> Loading activity…</div>');}
  if(d.error){return h+'<span style="color:var(--red)">'+vtEsc(d.error)+'</span></div>';}

  // Stream plugin entries (most detailed — covers logins, edits, password changes)
  if(d.stream&&d.stream.length){
    h+=vtI18n.literal('<div style="font-weight:600;margin-bottom:4px">Activity log <span class="hint" style="font-weight:400">(Stream plugin)</span></div>');
    h+=d.stream.map(e=>{
      const dt=vtActDate(e.ts);
      const icon=e.action==='login'?'🔑':e.action==='password_reset'||e.action==='updated'&&e.type==='users'?'🔒':e.action==='created'?'➕':e.action==='deleted'?'🗑️':'✏️';
      const label=vtEsc(e.summary||e.action+' '+e.context);
      const ip=e.ip?vtEsc(e.ip)+vtGeoSpan(e.ip)+vtTrustBadge(e.ip):vtI18n.literal('<span class="hint">IP not recorded</span>');
      return '<div class="vt-sh-row"><div class="vt-sh-time">'+vtEsc(dt)+'</div><div class="vt-sh-text">'+icon+' '+label+'</div><div class="vt-act-ip">'+ip+'</div></div>';
    }).join('');
  }
  {
    const history=d.login_history||[], entries=history.length?history:(d.logins||[]);
    h+='<div style="font-weight:600;margin:8px 0 4px">'+(history.length?vtI18n.literal('Recorded login history'):vtI18n.literal('Saved WordPress sessions'))+'</div>';
    if(!entries.length){
      h+=vtI18n.literal('<div class="hint" style="padding:3px 0">No saved sessions or recorded login events found. ')
        +'WordPress removes session tokens after logout or session cleanup; this does not mean the account has never logged in.</div>';
      if(d.stream_status==='missing') h+=vtI18n.literal('<div class="hint">No Stream audit log is available for this site. Past logins cannot be reconstructed from session tokens.</div>');
      if(d.stream_status==='unavailable') h+=vtI18n.literal('<div class="hint">The Stream audit log could not be read.</div>');
    }else{
      const ipMap={};
      entries.forEach(l=>{
        const k=l.ip||'—';
        if(!ipMap[k]) ipMap[k]={ip:l.ip||'',count:0,last:0};
        ipMap[k].count++;
        if(l.ts>ipMap[k].last) ipMap[k].last=l.ts;
      });
      const topIps=Object.values(ipMap).sort((a,b)=>b.last-a.last).slice(0,10);
      const thS='text-align:left;padding:4px 8px;font-size:12px;border-bottom:1px solid var(--border)';
      const tdS='padding:4px 8px;font-size:12px';
      h+='<table style="margin-top:4px;width:100%;border-collapse:collapse">'
        +'<thead><tr><th style="'+thS+vtI18n.literal('">Last recorded login</th><th style="')+thS+vtI18n.literal('">IP address</th>')
        +'<th style="'+thS+';text-align:right">'+(history.length?vtI18n.literal('Logins'):vtI18n.literal('Sessions'))+'</th></tr></thead><tbody>';
      topIps.forEach(({ip,count,last})=>{
        const dt=vtActDate(last);
        h+='<tr><td style="'+tdS+';color:var(--muted)">'+vtEsc(dt)+'</td>'
          +'<td style="'+tdS+'">'+(ip?vtEsc(ip)+vtGeoSpan(ip)+vtTrustBadge(ip):vtI18n.literal('<span class="hint">IP not recorded</span>'))+'</td><td style="'+tdS+';text-align:right">'+count+'</td></tr>';
      });
      h+='</tbody></table><div class="hint" style="margin-top:4px">'+(history.length?'Up to 50 recorded Stream login events; newest IPs first.':vtI18n.literal('Retained session tokens only, not a permanent login history. Logout and session cleanup can remove these records.'))+'</div>';
    }
  }

  // Posts/pages
  if(d.posts&&d.posts.length){
    h+=vtI18n.literal('<div style="font-weight:600;margin:8px 0 4px">Recent content activity</div>');
    h+=d.posts.map(p=>{
      const isEdited=p.created!==p.modified;
      const dt=p.ts?vtActDate(p.ts):p.modified.substring(0,16).replace('T',' ');
      return '<div class="vt-sh-row"><div class="vt-sh-time">'+vtEsc(dt)+'</div><div class="vt-sh-text">'+(isEdited?'✏️ Edited':'📝 Created')+' <strong>'+vtEsc(p.title||'(no title)')+'</strong> <span class="hint">'+vtEsc(p.type)+' · '+vtEsc(p.status)+vtI18n.literal('</span></div><div class="vt-act-ip hint">IP not recorded</div></div>');
    }).join('');
  } else if(!d.stream||!d.stream.length){
    h+='<div class="hint" style="margin-top:6px">No post or page activity found for this user.</div>';
  }

  h+='</div>';
  return h;
}

// Strong signals (a change in admin rights, a breach, a new account) make an account "to review"; the rest are hints
const WU_HINTS=new Set(['suspicious_name','free_email','foreign_email','aw_cross']);
function wuStrong(f){return f.code.startsWith('aw_')?(f.strong!==false&&f.code!=='aw_cross'):!WU_HINTS.has(f.code);}
function wuSuspect(u){return (u.flags||[]).some(wuStrong);}
function wuPillCls(f){
  if(f.code==='hibp_breach') return 'bad';
  if(f.code.startsWith('aw_')) return f.strong===false?(f.approved?'info':'hintpill'):'bad';
  return f.code==='new_account'?'warn':'hintpill';
}
function vtWpUsersHTML(domain){
  if(!scSeesAccounts||extSet.has(domain)) return '';
  const data=wpUsersData[domain];
  const e=vtEsca(domain);
  const isOpen=wpUsersOpen[domain]===true;

  // Build the summary label
  let tail='';
  if(data==='loading') tail=' <span class="vt-spin" style="margin-left:4px"></span>';
  else if(data&&!data.error){
    const users=(data.users||[]).filter(u=>!u.watch?.trusted);
    const nSus=users.filter(wuSuspect).length;
    if(nSus) tail=' '+vtReviewCount(nSus);
    else if(users.length) tail=' <span class="hint">· '+users.length+' admin'+(users.length===1?'':'s')+', no flags</span>';
    else tail=' <span class="hint">· '+vtEsc(vtI18n.text('No suspicious admins found.'))+'</span>';
  }else if(data&&data.error) tail=' <span style="color:var(--red);font-size:11px">· error</span>';

  let inner='';
  if(!data){
    inner='<div class="vt-fs-note hint" style="padding:6px 0">Opens on first click.</div>';
  }else if(data==='loading'){
    inner=vtI18n.literal('<div class="vt-fs-note"><span class="vt-spin"></span> Checking admin accounts…</div>');
  }else if(data.error){
    inner='<div class="vt-fs-note"><span style="color:var(--red)">'+vtEsc(data.error)+'</span>'+(data.disabled?'':' · <a onclick="vtWpUsersLoad(\''+e+vtI18n.literal('\',true)">Retry</a>'))+'</div>';
  }else{
    const users=(data.users||[]).filter(u=>!u.watch?.trusted);
    const isCmsOnly=!!(data.cms_only);
    if(!users.length){
      inner+=vtI18n.literal('<div class="vt-fs-note">No suspicious admins found. Trusted accounts are excluded using Settings.</div>');
    }else{
      const nSus=users.filter(wuSuspect).length;
      if(nSus) inner+='<div class="vt-fs-note" style="color:var(--red);font-weight:600">'+nSus+' account'+(nSus===1?'':'s')+' to review — hover a badge for the reason. Red = a breach; grey = only a hint.</div>';
      inner+=vtI18n.literal('<table class="vt-wu-tbl"><thead><tr><th>Username</th><th>Email</th>')+(isCmsOnly?'<th>CMS</th>':vtI18n.literal('<th>Since</th>'))+vtI18n.literal('<th>Flags <span class="hint" style="text-transform:none;font-weight:400">(hover for detail)</span></th><th style="text-align:right">Actions</th></tr></thead><tbody>');
      const shieldSVG='<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-6px;margin-right:4px"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>';
      const canDelete=!!(wpUsersData[domain]&&wpUsersData[domain].can_delete);
      for(const u of users){
        const flags=u.flags||[];
        const isSus=wuSuspect(u);
        const hasBreach=flags.some(f=>f.code==='hibp_breach');
        const pwd=wpUsersPwd[domain+'|'+u.id];
        const w=u.watch||{};
        const sinceTxt=w.since?'admin since '+new Date(w.since*1000).toLocaleDateString(vtI18n.language):w.baseline?'admin since before '+new Date(w.baseline*1000).toLocaleDateString(vtI18n.language)+' (first scan)':'';
        const flagsHTML=(flags.length
          ? flags.map(f=>'<span class="vt-wu-pill '+wuPillCls(f)+'" title="'+vtEsc(f.detail)+'">'+(f.code==='hibp_breach'?shieldSVG:'')+vtEsc(f.label)+'</span>'
              +(f.event&&f.strong?' <a class="vt-wu-approve" onclick="vtAwApprove(\''+vtEsca(f.event)+'\')" title="You or the site owner made this change">Approve</a>':'')).join('')
          : '<span style="color:var(--green);font-size:11px">✓ clean</span>')
          +(w.trusted?' <span class="vt-wu-pill hintpill" title="This address is on the Trusted admin addresses list in Settings">trusted</span>':'')
          +(sinceTxt?'<div class="hint" style="font-size:11px;margin-top:2px">'+vtEsc(sinceTxt)+(w.via&&w.via!=='role administrator'?' · '+vtEsc(w.via):'')+'</div>':'');
        const otherAdmin=(data.users||[]).find(x=>x.id!==u.id);
        const delTitle=otherAdmin?'Posts and pages are reassigned to '+otherAdmin.login:'No other admin — posts will be unassigned. Consider resetting the password instead.';
        const isWp=!isCmsOnly&&u.id!==0;
        const actKey=isWp?domain+'|'+u.id:domain+'|cms:'+u.login, actIsOpen=!!wpUserActOpen[actKey];
        const actHTML='<div class="vt-wu-actions">'
          +(!isWp&&u.cms?'<button type="button" class="vt-btn ghost" style="font-size:11px;padding:2px 8px" title="'+vtEsc(vtI18n.text('Last login, IP address and the latest actions of this account'))+'" data-login="'+vtEsc(u.login)+'" onclick="vtCmsActToggle(\''+e+'\',this.dataset.login)">'+(actIsOpen?'▼':'▶')+' '+vtEsc(vtI18n.text('Log'))+'</button>':'')
          +(isWp?'<button type="button" class="vt-btn ghost" style="font-size:11px;padding:2px 8px" title="Show login and content activity for this user" onclick="vtWpUserActToggle(\''+e+'\','+u.id+')">'+(actIsOpen?'▼':'▶')+vtI18n.literal(' Log</button>'):'')
          +(isWp&&canDelete?'<button type="button" class="vt-btn danger" style="font-size:11px;padding:2px 8px" title="'+vtEsc(delTitle)+' Click twice to confirm." data-wu-act="delete-'+u.id+'" onclick="vtWpUserAction(\''+e+'\','+u.id+vtI18n.literal(',\'delete\')">Delete</button>'):'')
          +(hasBreach&&u.email
            ?'<button type="button" class="vt-btn danger" style="font-size:11px;padding:2px 8px" title="Pwned address: warn this administrator by e-mail, or reset the password in an emergency (opens the Fix panel)" onclick="vtWpFix(\''+vtEsca(u.email)+'\')">🛠 Fix</button>'
            :(isWp?'<button type="button" class="vt-btn ghost" style="font-size:11px;padding:2px 8px" title="Generates a strong random password — copy it immediately" data-wu-act="reset-'+u.id+'" onclick="vtWpUserAction(\''+e+'\','+u.id+vtI18n.literal(',\'reset\')">Reset pwd</button>'):''))
          +'</div>';
        const login=vtEsc(u.login)+(u.display&&u.display!==u.login?' <span class="hint">'+vtEsc(u.display)+'</span>':'');
        const regDate=u.registered?u.registered.substring(0,10):'—';
        inner+='<tr'+(isSus?' style="background:rgba(239,68,68,.04)"':'')+'>'
          +'<td><strong>'+(hasBreach?'<span style="color:#dc2626;vertical-align:middle">'+shieldSVG+'</span> ':'')+login+'</strong></td>'
          +'<td style="color:'+(hasBreach?'#dc2626':'var(--muted)')+'">'+vtEsc(u.email)+'</td>'
          +(isCmsOnly?'<td><span class="vt-pw-cms">'+vtEsc(u.cms||vtI18n.literal('Unknown'))+'</span></td>':'<td>'+vtEsc(regDate)+'</td>')
          +'<td class="wrap">'+flagsHTML+'</td>'
          +'<td>'+actHTML+'</td>'
          +'</tr>';
        if(isWp&&actIsOpen) inner+='<tr><td colspan="5" style="padding:0;border-bottom:1px solid var(--border)">'+vtWpUserActHTML(domain,u.id)+'</td></tr>';
        if(!isWp&&actIsOpen) inner+='<tr><td colspan="5" style="padding:0;border-bottom:1px solid var(--border)">'+vtCmsActHTML(domain,u.login)+'</td></tr>';
        if(isWp&&pwd) inner+='<tr><td colspan="5"><div class="vt-wu-new-pass">New password: <strong>'+vtEsc(pwd)+'</strong> — copy now, shown only once.</div></td></tr>';
      }
      inner+='</tbody></table>';
      if(isCmsOnly){
        inner+='<div class="vt-fs-note" style="margin-top:6px">'+vtI18n.text('Admin accounts from the site\'s own database (Joomla, Drupal, Craft, Magento, PrestaShop, OpenCart, TYPO3, phpBB, MediaWiki and others). <strong>Log</strong> shows the last login, the IP address and the latest actions the system keeps. <strong>Red</strong> shield = e-mail address in a known data breach: use 🛠 Fix to warn the administrator.')+'</div>';
      }else{
        inner+='<div class="vt-fs-note" style="margin-top:6px">Hover a badge for the full reason. <strong>Red</strong> badges are strong signals: admin rights that appeared or changed since the scan before, or a breached address. '
          +'<strong>Grey</strong> badges are only hints (a generic name, a free or unrelated e-mail domain): many real admins have them. '+(canDelete?vtI18n.literal('Hover <strong>Delete</strong> to see where posts are reassigned. '):vtI18n.literal('The <strong>Delete</strong> button can be switched on in Settings → WordPress admin accounts. '))
          +vtI18n.literal('<strong>🛠 Fix</strong> (pwned address) warns the administrator or resets the password in an emergency; <strong>Reset pwd</strong> generates a strong random password — copy it immediately.</div>');
      }
    }
  }
  const panelTitle=(data?.cms_only)?'Admin accounts':vtI18n.literal('WordPress admin accounts');
  return '<details class="vt-wu-collapsible" id="vtwu-'+rid(domain)+'"'+(isOpen?' open':'')+' ontoggle="vtWpUsersToggle(this,\''+e+'\')">'
    +'<summary>'+panelTitle+tail+' <a onclick="event.stopPropagation();vtWpUsersLoad(\''+e+'\',true)" title="Reload" style="margin-left:auto;font-weight:400;font-size:11px;color:var(--blue)">↺</a></summary>'
    +inner
    +'</details>';
}

// ── Admin changes: admin rights compared with the last scan, see VtAdminWatch ──
let aw=null, awSearch='', awFilter='all', awExplain={};
async function vtAwLoad(){
  const r=await vtFetch('?action=admin-watch').catch(()=>null);
  if(!r||r.error) return;
  aw=r; vtAwRender();
}
function awTime(ts){return ts?new Date(ts*1000).toLocaleString(vtI18n.language,{day:'numeric',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'}):'—';}
function awEventHTML(ev,grouped){
  const id=vtEsca(ev.id),open=ev.approved?'':' open';
  const ex=awExplain[ev.id];
  let h='<div class="vt-aw-ev'+open+(ev.type==='removed'?' info':'')+'">'
    +'<div class="vt-aw-head"><strong>'+vtEsc(ev.label)+'</strong>'
    +(grouped?'':' on <a onclick="vtAwSite(\''+vtEsca(ev.host)+'\')">'+vtEsc(ev.host)+'</a>')
    +(ev.cms&&ev.cms!=='WordPress'?' <span class="vt-pw-cms">'+vtEsc(ev.cms)+'</span>':'')
    +'<span class="vt-aw-when">'+awTime(ev.from)+'&ndash;'+awTime(ev.to)+'</span></div>'
    +'<div class="vt-aw-body">'
    +(ev.login?'Account <strong>'+vtEsc(ev.login)+'</strong> &lt;'+vtEsc(ev.email)+'&gt;':'')
    +(ev.detail?(ev.login?' · ':'')+vtEsc(ev.detail):'')
    +(ev.prev?' · <span class="hint">before: '+vtEsc(ev.prev)+'</span>':'')
    +(ev.registered&&ev.type==='promoted'?' · <span class="hint">account created '+awTime(ev.registered)+'</span>':'')
    +'</div><div class="vt-aw-act">'
    +(ev.approved?'<span class="vt-aw-ok">✓ approved'+(ev.approved.by==='trusted list'?' (trusted address)':' by '+vtEsc(ev.approved.by))+' '+awTime(ev.approved.at)+'</span>'
      :(ev.type!=='removed'?'<button type="button" class="vt-btn" onclick="vtAwApprove(\''+id+'\')" title="You or the site owner made this change">Approve</button>':''))
    +' <button type="button" class="vt-btn ghost" onclick="vtAwExplain(\''+id+'\')">'+(ex?vtI18n.literal('Hide explanation'):'Explain')+'</button>'
    +'</div>';
  if(ex) h+='<div class="vt-aw-explain">'+awExplainHTML(ex,ev)+'</div>';
  return h+'</div>';
}
function awExplainHTML(x,ev){
  if(x==='loading') return '<span class="vt-spin"></span> Reading the access logs and the audit log…';
  if(x.error) return '<span style="color:var(--red)">'+vtEsc(x.error)+'</span>';
  const t=ts=>new Date(ts*1000).toLocaleString(vtI18n.language);
  let h='<div class="hint">Everything between '+t(x.from-300)+' and '+t(x.to+60)+' (the change happened in this period).</div>';
  h+='<div class="vt-aw-sub">Requests that can change accounts <span class="hint">(access logs of '+vtEsc(ev.host)+')</span></div>';
  if(x.log_error) h+='<div class="hint">'+vtEsc(x.log_error)+'</div>';
  else if(!x.log.length) h+='<div class="hint">None found. The change may have been made directly in the database, through FTP/SSH (a script), or the logs of that period are already rotated.</div>';
  else h+=vtI18n.literal('<table class="vt-fs-tbl vt-aw-tbl"><thead><tr><th>Time</th><th>IP address</th><th>Request</th><th>Status</th></tr></thead><tbody>')
    +x.log.map(l=>'<tr><td>'+vtEsc(t(l.t))+'</td><td>'+vtEsc(l.ip)+vtGeoSpan(l.ip)+vtTrustBadge(l.ip)+'</td><td title="'+vtEsc(l.ua)+'">'+vtEsc(l.req)+'</td><td>'+l.status+'</td></tr>').join('')+'</tbody></table>';
  if(!String(ev.key||'').startsWith('cms:')){
    h+=vtI18n.literal('<div class="vt-aw-sub">WordPress audit log <span class="hint">(Stream plugin)</span></div>');
    h+=x.stream_missing?'<div class="hint">The Stream plugin is not installed on this site. With it, WordPress itself records who changed which account.</div>'
      :!x.stream.length?'<div class="hint">No user changes recorded in this period.</div>'
      :x.stream.map(s=>'<div class="vt-sh-row"><div class="vt-sh-time">'+vtEsc(t(s.t))+'</div><div class="vt-sh-text">'+vtEsc(s.summary||s.action)+(s.ip?' <span class="hint">from '+vtEsc(s.ip)+vtGeoSpan(s.ip)+vtTrustBadge(s.ip)+'</span>':'')+'</div></div>').join('');
    if(ev.uid){
      h+='<div class="vt-aw-sub">Logins of this account <span class="hint">(sessions that are still stored)</span></div>';
      h+=!x.logins.length?'<div class="hint">No stored sessions.</div>'
        :x.logins.slice(0,8).map(s=>'<div class="vt-sh-row"><div class="vt-sh-time">'+vtEsc(t(s.t))+'</div><div class="vt-sh-text">🔑 Login'+(s.ip?' from '+vtEsc(s.ip)+vtGeoSpan(s.ip)+vtTrustBadge(s.ip):'')+(s.ua?' <span class="hint">'+vtEsc(s.ua)+'</span>':'')+'</div></div>').join('');
    }
  }
  return h;
}
// The search box is drawn again on every keystroke: keep the cursor in it
window.vtAwSetSearch=function(v){
  awSearch=v; vtAwRender();
  const i=document.querySelector('#vt-aw-box .vt-aw-search'); if(i){i.focus(); i.setSelectionRange(v.length,v.length);}
};
window.vtAwSetFilter=function(v){awFilter=v; vtAwRender();};
function vtAwRender(){
  const box=document.getElementById('vt-aw-box');
  if(!aw){
    if(box) box.style.display='none';
    const al=document.getElementById('vt-aw-alert'); if(al) al.style.display='none';
    const ab=document.getElementById('vttb-adminwatch'); if(ab) ab.style.display='none';
    const anb=document.getElementById('vtnb-adminwatch'); if(anb) anb.style.display='none';
    document.getElementById('vtcard-adminwatch')?.classList.remove('alert');
    vtToolsBadge(); return;
  }
  const evs=aw.events||[], open=evs.filter(e=>!e.approved&&e.type!=='removed'), cross=Object.entries(aw.cross||{});
  // Dashboard alert and tool card badge
  const alertEl=document.getElementById('vt-aw-alert'),alertTxt=document.getElementById('vt-aw-alert-text');
  if(alertEl&&alertTxt){
    if(open.length){alertTxt.textContent=open.length+' admin change'+(open.length===1?'':'s')+' to review';alertEl.style.display='flex';}
    else alertEl.style.display='none';
  }
  const awBadge=document.getElementById('vttb-adminwatch'),awCard=document.getElementById('vtcard-adminwatch');
  const awNavBadge=document.getElementById('vtnb-adminwatch');
  if(awBadge){awBadge.textContent=open.length;awBadge.style.display=open.length?'':'none';}
  if(awNavBadge){awNavBadge.textContent=open.length;awNavBadge.style.display=open.length?'':'none';}
  if(awCard) awCard.classList.toggle('alert',open.length>0);
  vtToolsBadge();
  if(currentTool!=='adminwatch')return;
  if(!evs.length&&!cross.length){if(box) box.style.display='none';return;}
  box.style.display='';
  // Apply search + status filters
  const q=(awSearch||'').toLowerCase().trim();
  let shown=q?evs.filter(e=>(e.host||'').toLowerCase().includes(q)||(e.login||'').toLowerCase().includes(q)||(e.email||'').toLowerCase().includes(q)||(e.detail||'').toLowerCase().includes(q)):evs;
  if(awFilter==='pending') shown=shown.filter(e=>!e.approved&&e.type!=='removed');
  else if(awFilter==='approved') shown=shown.filter(e=>e.approved||e.type==='removed');
  // Group by domain, domains with pending changes first
  const groups={};
  shown.forEach(e=>{if(!groups[e.host])groups[e.host]={host:e.host,evs:[]};groups[e.host].evs.push(e);});
  const sorted=Object.values(groups).sort((a,b)=>
    b.evs.filter(e=>!e.approved&&e.type!=='removed').length-a.evs.filter(e=>!e.approved&&e.type!=='removed').length
  );
  // Toolbar
  let h='<div class="vt-aw-toolbar">'
    +'<input class="vt-aw-search" type="search" placeholder="Search domain, account\u2026" value="'+vtEsc(awSearch)+'" oninput="vtAwSetSearch(this.value)">'
    +'<div style="display:flex;gap:4px">'
    +['all','pending','approved'].map(v=>'<button type="button" class="vt-btn'+(awFilter===v?' active':' ghost')+'" style="font-size:12px;padding:3px 8px" onclick="vtAwSetFilter(\''+v+'\')">'+v.charAt(0).toUpperCase()+v.slice(1)+'</button>').join('')
    +'</div>'
    +(aw.can_scan?'<button type="button" class="vt-btn vt-rescan" onclick="vtAwScan(this)"'+(window.vtAwBusy?' disabled':'')+'>'+vtEsc(vtI18n.text(window.vtAwBusy?'Scanning…':'Scan now'))+'</button>':'')
    +vtI18n.literal('<span class="hint" style="margin-left:auto">Last scan: ')+awTime(aw.last)+'</span>'
    +'</div><div id="vt-aw-prog-box">'+vtAwProgressHTML()+'</div>';
  // Summary line
  if(open.length) h+='<div class="vt-aw-summary"><strong>'+open.length+' change'+(open.length===1?' needs':'s need')+' review</strong> on '
    +[...new Set(open.map(e=>e.host))].length+' site'+([...new Set(open.map(e=>e.host))].length===1?'':'s')
    +'. Approve what you or the site owner did; investigate anything unexpected.</div>';
  else if(evs.length) h+=vtI18n.literal('<div class="vt-aw-summary" style="color:var(--green,#16a34a)">All ')+evs.length+' recorded change'+(evs.length===1?'':'s')+' approved \u2014 no pending issues.</div>';
  // Domain groups
  if(sorted.length){
    sorted.forEach(g=>{
      const pend=g.evs.filter(e=>!e.approved&&e.type!=='removed').length;
      h+='<div class="vt-aw-domain-group">'
        +'<div class="vt-aw-domain-header"><a onclick="vtAwSite(\''+vtEsca(g.host)+'\')">'+vtEsc(g.host)+'</a>'
        +(pend?'<span class="vt-aw-domain-pend">'+pend+' to review</span>':'')
        +'</div>'
        +g.evs.map(e=>awEventHTML(e,true)).join('')
        +'</div>';
    });
  } else if(q){
    h+='<div class="hint" style="padding:16px 0">No results for \u201c'+vtEsc(q)+'\u201d.</div>';
  }
  // Cross-site admins (admin only, not filtered)
  if(cross.length&&!q){
    h+='<div class="vt-aw-sub" style="margin-top:16px">Same address, admin on sites of different customers'
      +' <span class="hint">(normal for a web agency or maintainer: add to Trusted admin addresses in Settings)</span></div>'
      +'<table class="vt-fs-tbl vt-aw-tbl vt-aw-cross"><colgroup><col style="width:300px"><col></colgroup><tbody>'
      +cross.map(([em,l])=>'<tr><td><strong>'+vtEsc(em)+'</strong></td><td>'+l.map(x=>vtEsc(x.host)+(x.owner?' <span class="hint">('+vtEsc(x.owner)+')</span>':'')).join(', ')+'</td></tr>').join('')
      +'</tbody></table>';
  }
  box.innerHTML=h;
  vtGeoFill(box);
}
window.vtAwSite=function(host){
  const s=document.getElementById('vt-search'); if(s){s.value=host; s.dispatchEvent(new Event('input'));}
  vtShowTab('dashboard'); document.getElementById('vt-tbody')?.scrollIntoView({behavior:'smooth',block:'start'});
};
window.vtAwApprove=async function(id){
  const r=await vtPostAct('admin-watch-approve',{id});
  if(!r.ok){vtToast(r.error||vtI18n.literal('Failed'),'error'); return;}
  vtToast(vtI18n.literal('Change approved'),'ok'); await vtAwLoad();
  for(const d in wpUsersData) if(wpUsersData[d]&&wpUsersData[d]!=='loading') vtWpUsersLoad(d,true);
};
window.vtAwExplain=async function(id){
  if(awExplain[id]){delete awExplain[id]; vtAwRender(); return;}
  awExplain[id]='loading'; vtAwRender();
  const r=await vtFetch('?action=admin-watch-explain&id='+encodeURIComponent(id)).catch(()=>({error:vtI18n.literal('Request failed')}));
  awExplain[id]=r; vtAwRender();
};
window.vtAwProgress=null;
function vtAwProgressHTML(){
  if(!window.vtAwBusy)return '';
  const p=window.vtAwProgress,pct=p&&p.total?Math.min(100,Math.round(p.done/p.total*100)):0;
  return '<div class="vt-aw-prog"><div class="vt-aw-prog-bar'+(p?'':' indet')+'" role="progressbar" aria-valuemin="0" aria-valuemax="100"'+(p?' aria-valuenow="'+pct+'"':'')+'><i style="'+(p?'width:'+Math.max(2,pct)+'%':'')+'"></i></div>'
    +'<div class="vt-aw-prog-text">'+(p?'<strong>'+pct+'%</strong> · '+vtEsc(vtI18n.format('{done} of {total}',{done:p.done,total:p.total}))+(p.host?' · '+vtEsc(vtI18n.text('Now'))+': <code>'+vtEsc(p.host)+'</code>':''):vtEsc(vtI18n.text('Scanning…')))+'</div></div>';
}
function vtAwProgressPaint(){const box=document.getElementById('vt-aw-prog-box');if(box)box.innerHTML=vtAwProgressHTML();}
window.vtAwScan=async function(btn){
  window.vtAwBusy=true;window.vtAwProgress=null;vtAwProgressPaint();
  const poll=setInterval(async()=>{try{const r=await vtPostAct('admin-watch-progress',{});if(window.vtAwBusy&&r?.progress){window.vtAwProgress=r.progress;vtAwProgressPaint();}}catch{}},700);
  try{return await vtAwScanRun(btn);}finally{clearInterval(poll);window.vtAwBusy=false;window.vtAwProgress=null;vtAwProgressPaint();}
};
async function vtAwScanRun(btn){
  btn.disabled=true; btn.textContent='Scanning…';
  const r=await vtPostAct('admin-watch-scan',{});
  vtToast(r.ok?(r.new?r.new+' change'+(r.new===1?'':'s')+' found':'No changes since the last scan'):(r.error||vtI18n.literal('Failed')),r.ok?'info':'error');
  await vtAwLoad();
}
// ── Tools: a thin overall progress bar at the bottom of a tool card while that tool scans ──
// Overall = finished jobs of the current run plus the part done of the running ones, over all jobs seen in this run.
const vtToolRun={};
function vtToolActive(){
  const st=(n,d)=>d>0?Math.max(0,Math.min(1,n/d)):0;
  const out={};
  try{out.reputation=[...jobs.filter(j=>ACTIVE.has(j.state)).map(j=>({id:'vt|'+j.domain,f:j.state==='queued'?0:.5})),...serverQueue.map(d=>({id:'vt|'+d,f:0}))];}catch{}
  try{out.virus=fsJobs.filter(j=>j.scanner==='native'&&['running','queued'].includes(j.state)).map(j=>{const r=fsGet(j.domain,'native');return {id:'fs|'+j.domain,f:j.state==='running'&&r?.status==='running'?st(+r.done||0,+r.total||0):0};});}catch{}
  try{out.dbscan=dbJobs.filter(j=>!j.endedAt).map(j=>({id:'db|'+(j.job||j.id),f:j.phase==='public'?.8+.2*st(j.publicDone,j.publicTotal):j.phase==='database'?.8*st(j.dbDone,j.dbTotal):0}));}catch{}
  try{out.logscan=logSecJobs.filter(j=>!j.endedAt).map(j=>({id:'log|'+j.id,f:j.bulkban?st(j.bulkState?.done||0,j.bulkState?.total||0):0}));}catch{}
  out.adminwatch=window.vtAwBusy?[{id:'aw',f:window.vtAwProgress?.total?window.vtAwProgress.done/window.vtAwProgress.total:0}]:[];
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
// Fix a pwned admin address from a site's admin list: the same panel as in Pwned Admins
window.vtWpFix=async function(email){
  vtShowTab('tools'); vtToolSelect('pwned');
  vtPwFixOpen(email);
};

// Restore the user's monitor visibility even before scans or dashboard data arrive.
renderQueue();
// Update discovery must survive slow or failing dashboard/settings initialization.
vtCheckUpdate(scIsAdmin);
setInterval(()=>{if(document.visibilityState!=='hidden') vtCheckUpdate();},60000);
vtApplyRoute();
vtStartApp();
})();
</script>
