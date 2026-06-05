<?php
// $page_title must be set before including this file
// $active_page must be set ('dashboard', 'produits', 'mouvements', 'categories')
require_once __DIR__ . '/functions.php';
$alert_count = count_alertes($pdo);
$active_page = $active_page ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? APP_NAME); ?> – <?php echo APP_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <style>
/* ================================================================
   CSS VARIABLES — thème clair / sombre
================================================================ */
:root {
    --bg:            #f0f4f8;
    --bg2:           #e8eef5;
    --card:          #ffffff;
    --card2:         #f8fafc;
    --sidebar-bg:    #0c2340;
    --sidebar-text:  rgba(255,255,255,.75);
    --sidebar-hover: rgba(255,255,255,.08);
    --sidebar-active:#1d6ab8;
    --sidebar-accent:#3b9eff;
    --topbar:        #ffffff;
    --text:          #1e293b;
    --text2:         #64748b;
    --text3:         #94a3b8;
    --border:        #e2e8f0;
    --border2:       #cbd5e1;
    --primary:       #005a9c;
    --primary-h:     #004480;
    --primary-light: #dbeafe;
    --success:       #16a34a;
    --success-bg:    #dcfce7;
    --warning:       #d97706;
    --warning-bg:    #fef3c7;
    --danger:        #dc2626;
    --danger-bg:     #fee2e2;
    --info:          #0891b2;
    --info-bg:       #cffafe;
    --shadow-sm:     0 1px 3px rgba(0,0,0,.08);
    --shadow:        0 4px 16px rgba(0,0,0,.10);
    --shadow-lg:     0 8px 30px rgba(0,0,0,.14);
    --radius:        12px;
    --radius-sm:     8px;
    --sidebar-w:     240px;
    --topbar-h:      64px;
    --transition:    .25s ease;
}
[data-theme="dark"] {
    --bg:            #0b1120;
    --bg2:           #0f172a;
    --card:          #1e293b;
    --card2:         #273346;
    --sidebar-bg:    #060d1a;
    --sidebar-text:  rgba(255,255,255,.65);
    --sidebar-hover: rgba(255,255,255,.06);
    --sidebar-active:#1d4ed8;
    --sidebar-accent:#60a5fa;
    --topbar:        #1e293b;
    --text:          #f1f5f9;
    --text2:         #94a3b8;
    --text3:         #64748b;
    --border:        #334155;
    --border2:       #475569;
    --primary:       #3b82f6;
    --primary-h:     #2563eb;
    --primary-light: #1e3a5f;
    --success:       #22c55e;
    --success-bg:    #14532d;
    --warning:       #f59e0b;
    --warning-bg:    #451a03;
    --danger:        #ef4444;
    --danger-bg:     #450a0a;
    --info:          #22d3ee;
    --info-bg:       #0c4a6e;
    --shadow-sm:     0 1px 3px rgba(0,0,0,.3);
    --shadow:        0 4px 16px rgba(0,0,0,.35);
    --shadow-lg:     0 8px 30px rgba(0,0,0,.5);
}

/* ================================================================
   RESET & BASE
================================================================ */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { height: 100%; }
body {
    font-family: 'Inter', system-ui, sans-serif;
    font-size: 14px;
    line-height: 1.6;
    color: var(--text);
    background: var(--bg);
    min-height: 100vh;
    display: flex;
    transition: background var(--transition), color var(--transition);
}
a { color: var(--primary); text-decoration: none; }
a:hover { text-decoration: underline; }
button, input, select, textarea {
    font-family: inherit;
    font-size: inherit;
}
img { max-width: 100%; }

/* ================================================================
   LAYOUT SKELETON
================================================================ */
.sidebar {
    position: fixed;
    top: 0; left: 0;
    width: var(--sidebar-w);
    height: 100vh;
    background: var(--sidebar-bg);
    display: flex;
    flex-direction: column;
    z-index: 100;
    transition: width var(--transition), background var(--transition);
    overflow: hidden;
}
.main-wrapper {
    margin-left: var(--sidebar-w);
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    transition: margin-left var(--transition);
}
.topbar {
    position: sticky;
    top: 0;
    height: var(--topbar-h);
    background: var(--topbar);
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 24px;
    z-index: 50;
    gap: 16px;
    box-shadow: var(--shadow-sm);
    transition: background var(--transition), border-color var(--transition);
}
.main-content {
    flex: 1;
    padding: 28px 28px 40px;
}

/* ================================================================
   SIDEBAR
================================================================ */
.sidebar-logo {
    padding: 20px 20px 16px;
    border-bottom: 1px solid rgba(255,255,255,.08);
}
.sidebar-logo img {
    width: 120px;
    filter: brightness(0) invert(1);
    opacity: .9;
}
.sidebar-logo .app-name {
    color: #fff;
    font-size: 14px;
    font-weight: 700;
    margin-top: 10px;
    letter-spacing: .3px;
}
.sidebar-logo .app-version {
    color: var(--sidebar-text);
    font-size: 11px;
}
.sidebar-nav {
    flex: 1;
    padding: 12px 8px;
    overflow-y: auto;
}
.nav-section {
    margin-bottom: 4px;
}
.nav-section-title {
    color: rgba(255,255,255,.35);
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    padding: 12px 12px 6px;
}
.nav-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: var(--radius-sm);
    color: var(--sidebar-text);
    font-weight: 500;
    font-size: 13.5px;
    transition: all .18s;
    margin-bottom: 2px;
    position: relative;
}
.nav-link:hover {
    background: var(--sidebar-hover);
    color: #fff;
    text-decoration: none;
}
.nav-link.active {
    background: var(--sidebar-active);
    color: #fff;
}
.nav-link .nav-icon { font-size: 16px; width: 20px; text-align: center; }
.nav-badge {
    margin-left: auto;
    background: var(--danger);
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 99px;
    min-width: 20px;
    text-align: center;
    animation: pulse-badge 2s infinite;
}
@keyframes pulse-badge {
    0%, 100% { opacity: 1; }
    50% { opacity: .7; }
}
.sidebar-footer {
    padding: 16px;
    border-top: 1px solid rgba(255,255,255,.08);
}
.user-card {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 10px;
    border-radius: var(--radius-sm);
    background: rgba(255,255,255,.06);
    cursor: default;
}
.user-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--sidebar-accent), #0284c7);
    color: #fff;
    font-weight: 700;
    font-size: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.user-info { min-width: 0; }
.user-name {
    color: #fff;
    font-size: 12.5px;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.user-service {
    color: var(--sidebar-text);
    font-size: 11px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.logout-btn {
    display: flex;
    align-items: center;
    gap: 6px;
    width: 100%;
    padding: 8px 10px;
    margin-top: 8px;
    background: rgba(239,68,68,.15);
    border: 1px solid rgba(239,68,68,.25);
    border-radius: var(--radius-sm);
    color: #fca5a5;
    font-size: 12.5px;
    font-weight: 500;
    cursor: pointer;
    transition: all .18s;
    text-decoration: none;
}
.logout-btn:hover {
    background: rgba(239,68,68,.28);
    color: #fff;
    text-decoration: none;
}

/* ================================================================
   TOPBAR
================================================================ */
.topbar-left {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1;
}
.page-title {
    font-size: 17px;
    font-weight: 700;
    color: var(--text);
}
.topbar-search {
    position: relative;
    max-width: 280px;
    flex: 1;
}
.topbar-search input {
    width: 100%;
    padding: 9px 12px 9px 36px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--bg);
    color: var(--text);
    font-size: 13px;
    transition: all .2s;
    outline: none;
}
.topbar-search input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px var(--primary-light);
}
.topbar-search::before {
    content: '🔍';
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 13px;
    pointer-events: none;
}
.topbar-right {
    display: flex;
    align-items: center;
    gap: 10px;
}
.theme-btn {
    width: 38px;
    height: 38px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--card);
    cursor: pointer;
    font-size: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all .2s;
    color: var(--text);
}
.theme-btn:hover {
    background: var(--bg2);
    border-color: var(--border2);
}
.alert-bell {
    position: relative;
    width: 38px;
    height: 38px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--card);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    cursor: pointer;
    transition: all .2s;
    text-decoration: none;
    color: var(--text);
}
.alert-bell:hover {
    background: var(--bg2);
    text-decoration: none;
}
.alert-bell .badge {
    position: absolute;
    top: -4px;
    right: -4px;
    background: var(--danger);
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* ================================================================
   CARTES & COMPOSANTS
================================================================ */
.card {
    background: var(--card);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    border: 1px solid var(--border);
    transition: background var(--transition), border-color var(--transition);
}
.card-header {
    padding: 18px 22px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.card-title {
    font-size: 15px;
    font-weight: 700;
    color: var(--text);
    display: flex;
    align-items: center;
    gap: 8px;
}
.card-body { padding: 22px; }
.card-footer {
    padding: 14px 22px;
    border-top: 1px solid var(--border);
    background: var(--card2);
    border-radius: 0 0 var(--radius) var(--radius);
}

/* Stat cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.stat-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: var(--shadow-sm);
    transition: all var(--transition);
}
.stat-card:hover { box-shadow: var(--shadow); transform: translateY(-2px); }
.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
}
.stat-body .stat-value {
    font-size: 26px;
    font-weight: 700;
    color: var(--text);
    line-height: 1;
}
.stat-body .stat-label {
    font-size: 12px;
    color: var(--text2);
    margin-top: 4px;
}

/* Badges stock */
.badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 99px;
    font-size: 11.5px;
    font-weight: 600;
    white-space: nowrap;
}
.badge-ok       { background: var(--success-bg); color: var(--success); }
.badge-warning  { background: var(--warning-bg); color: var(--warning); }
.badge-alerte   { background: var(--danger-bg);  color: var(--danger); }
.badge-rupture  { background: #1a1a1a; color: #fff; }
[data-theme="dark"] .badge-rupture { background: #27272a; }

/* Badges mouvement */
.mov-in  { color: var(--success); font-weight: 600; }
.mov-out { color: var(--danger);  font-weight: 600; }
.mov-adj { color: var(--warning); font-weight: 600; }

/* ================================================================
   TABLEAUX
================================================================ */
.table-responsive {
    overflow-x: auto;
    border-radius: var(--radius);
}
table.data-table {
    width: 100%;
    border-collapse: collapse;
}
.data-table thead tr {
    background: var(--bg2);
}
.data-table th {
    padding: 11px 14px;
    text-align: left;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: var(--text2);
    white-space: nowrap;
    border-bottom: 1px solid var(--border);
}
.data-table td {
    padding: 12px 14px;
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
}
.data-table tbody tr {
    transition: background .15s;
}
.data-table tbody tr:hover { background: var(--bg2); }
.data-table tbody tr:last-child td { border-bottom: none; }

/* Quantité inline */
.qty-control {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.qty-btn {
    width: 28px;
    height: 28px;
    border: 1px solid var(--border);
    border-radius: 6px;
    background: var(--card);
    color: var(--text);
    cursor: pointer;
    font-size: 15px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all .15s;
    line-height: 1;
}
.qty-btn:hover { background: var(--primary); color: #fff; border-color: var(--primary); }
.qty-value {
    min-width: 40px;
    text-align: center;
    font-weight: 700;
    font-size: 15px;
    color: var(--text);
}

/* ================================================================
   BOUTONS
================================================================ */
.btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 16px;
    border-radius: var(--radius-sm);
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    border: 1px solid transparent;
    transition: all .18s;
    white-space: nowrap;
    text-decoration: none;
}
.btn:hover { text-decoration: none; }
.btn-sm { padding: 5px 10px; font-size: 12px; }
.btn-primary   { background: var(--primary);  color: #fff; border-color: var(--primary); }
.btn-primary:hover { background: var(--primary-h); border-color: var(--primary-h); }
.btn-success   { background: var(--success);  color: #fff; border-color: var(--success); }
.btn-danger    { background: var(--danger);   color: #fff; border-color: var(--danger); }
.btn-danger:hover { background: #b91c1c; }
.btn-secondary {
    background: var(--card);
    color: var(--text);
    border-color: var(--border);
}
.btn-secondary:hover { background: var(--bg2); border-color: var(--border2); }
.btn-ghost {
    background: transparent;
    color: var(--text2);
    border-color: transparent;
}
.btn-ghost:hover { background: var(--bg2); color: var(--text); }
.btn-icon {
    width: 32px; height: 32px;
    padding: 0;
    border-radius: 6px;
    justify-content: center;
    font-size: 15px;
}

/* ================================================================
   FORMULAIRES
================================================================ */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.form-grid.cols-3 { grid-template-columns: 1fr 1fr 1fr; }
.form-group { display: flex; flex-direction: column; gap: 5px; }
.form-group.full { grid-column: 1 / -1; }
label {
    font-size: 12.5px;
    font-weight: 600;
    color: var(--text2);
    text-transform: uppercase;
    letter-spacing: .4px;
}
input[type="text"],
input[type="number"],
input[type="email"],
select,
textarea {
    padding: 10px 13px;
    border: 1.5px solid var(--border);
    border-radius: var(--radius-sm);
    background: var(--card);
    color: var(--text);
    transition: all .2s;
    outline: none;
    font-size: 14px;
}
input:focus, select:focus, textarea:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px var(--primary-light);
}
textarea { resize: vertical; min-height: 90px; }
select option { background: var(--card); }
.form-hint { font-size: 11.5px; color: var(--text3); margin-top: 3px; }

/* ================================================================
   FILTRES / TOOLBAR
================================================================ */
.toolbar {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}
.filter-select {
    padding: 8px 12px;
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    background: var(--card);
    color: var(--text);
    font-size: 13px;
    outline: none;
    cursor: pointer;
}
.filter-select:focus { border-color: var(--primary); }
.search-box {
    position: relative;
    flex: 1;
    min-width: 200px;
    max-width: 360px;
}
.search-box input {
    width: 100%;
    padding: 8px 12px 8px 34px;
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    background: var(--card);
    color: var(--text);
    font-size: 13px;
    outline: none;
}
.search-box input:focus { border-color: var(--primary); }
.search-box::before {
    content: '🔍';
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 12px;
    pointer-events: none;
}

/* ================================================================
   ALERTES & MESSAGES
================================================================ */
.alert-box {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 14px 18px;
    border-radius: var(--radius-sm);
    margin-bottom: 18px;
    border: 1px solid;
    font-size: 13.5px;
}
.alert-danger  { background: var(--danger-bg);  border-color: var(--danger);  color: var(--danger); }
.alert-warning { background: var(--warning-bg); border-color: var(--warning); color: var(--warning); }
.alert-success { background: var(--success-bg); border-color: var(--success); color: var(--success); }
.alert-info    { background: var(--info-bg);    border-color: var(--info);    color: var(--info); }
.alert-icon { font-size: 18px; flex-shrink: 0; }

/* ================================================================
   MODAL
================================================================ */
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.55);
    z-index: 200;
    align-items: center;
    justify-content: center;
    padding: 20px;
    backdrop-filter: blur(2px);
}
.modal-overlay.open { display: flex; }
.modal {
    background: var(--card);
    border-radius: 16px;
    box-shadow: var(--shadow-lg);
    width: 100%;
    max-width: 440px;
    animation: modal-in .22s ease;
    border: 1px solid var(--border);
}
@keyframes modal-in {
    from { opacity: 0; transform: scale(.95) translateY(-10px); }
    to   { opacity: 1; transform: scale(1) translateY(0); }
}
.modal-header {
    padding: 20px 22px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.modal-title { font-size: 16px; font-weight: 700; color: var(--text); }
.modal-close {
    width: 30px; height: 30px;
    border: none;
    background: var(--bg2);
    border-radius: 6px;
    cursor: pointer;
    font-size: 16px;
    color: var(--text2);
    display: flex; align-items: center; justify-content: center;
    transition: .15s;
}
.modal-close:hover { background: var(--danger-bg); color: var(--danger); }
.modal-body { padding: 22px; }
.modal-footer {
    padding: 16px 22px;
    border-top: 1px solid var(--border);
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

/* ================================================================
   UTILITAIRES
================================================================ */
.flex { display: flex; }
.flex-center { display: flex; align-items: center; justify-content: center; }
.gap-2 { gap: 8px; }
.gap-3 { gap: 12px; }
.mt-1 { margin-top: 6px; }
.mt-2 { margin-top: 12px; }
.mt-3 { margin-top: 20px; }
.mb-3 { margin-bottom: 20px; }
.text-muted { color: var(--text2); }
.text-sm { font-size: 12px; }
.text-right { text-align: right; }
.font-mono { font-family: 'Courier New', monospace; font-size: 13px; }
.section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
    flex-wrap: wrap;
    gap: 12px;
}
.section-title {
    font-size: 18px;
    font-weight: 700;
    color: var(--text);
}
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--text2);
}
.empty-state .empty-icon { font-size: 48px; margin-bottom: 12px; }
.empty-state .empty-title { font-size: 16px; font-weight: 600; color: var(--text); }
.empty-state .empty-sub { font-size: 13px; margin-top: 6px; }

/* ================================================================
   TOAST NOTIFICATIONS
================================================================ */
.toast-container {
    position: fixed;
    bottom: 24px;
    right: 24px;
    z-index: 500;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.toast {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 13px 18px;
    border-radius: 10px;
    box-shadow: var(--shadow-lg);
    font-size: 13.5px;
    font-weight: 500;
    min-width: 260px;
    max-width: 380px;
    animation: toast-in .3s ease;
    border: 1px solid;
}
@keyframes toast-in {
    from { opacity: 0; transform: translateX(40px); }
    to   { opacity: 1; transform: translateX(0); }
}
.toast-success { background: var(--success-bg); color: var(--success); border-color: var(--success); }
.toast-error   { background: var(--danger-bg);  color: var(--danger);  border-color: var(--danger); }
.toast-info    { background: var(--info-bg);    color: var(--info);    border-color: var(--info); }

/* ================================================================
   RESPONSIVE
================================================================ */
@media (max-width: 768px) {
    :root { --sidebar-w: 0px; }
    .sidebar { transform: translateX(-240px); width: 240px; }
    .sidebar.mobile-open { transform: translateX(0); width: 240px; }
    .main-wrapper { margin-left: 0; }
    .form-grid { grid-template-columns: 1fr; }
    .stats-grid { grid-template-columns: 1fr 1fr; }
    .main-content { padding: 16px; }
    .menu-toggle { display: flex !important; }
}
.menu-toggle {
    display: none;
    width: 38px;
    height: 38px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--card);
    cursor: pointer;
    font-size: 20px;
    align-items: center;
    justify-content: center;
    color: var(--text);
}

/* Color categories */
.cat-dot {
    width: 10px; height: 10px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <img src="SSO/img/logo.png" alt="Logo" onerror="this.style.display='none'">
        <div class="app-name">📦 <?php echo APP_NAME; ?></div>
        <div class="app-version">v<?php echo APP_VERSION; ?></div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">
            <div class="nav-section-title">Navigation</div>
            <a href="index.php" class="nav-link <?php echo $active_page === 'dashboard' ? 'active' : ''; ?>">
                <span class="nav-icon">📊</span> Tableau de bord
                <?php if($alert_count > 0): ?>
                    <span class="nav-badge"><?php echo $alert_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="produits.php" class="nav-link <?php echo $active_page === 'produits' ? 'active' : ''; ?>">
                <span class="nav-icon">📦</span> Produits
            </a>
            <a href="mouvements.php" class="nav-link <?php echo $active_page === 'mouvements' ? 'active' : ''; ?>">
                <span class="nav-icon">📋</span> Historique
            </a>
            <a href="categories.php" class="nav-link <?php echo $active_page === 'categories' ? 'active' : ''; ?>">
                <span class="nav-icon">🏷️</span> Catégories
            </a>
        </div>
        <div class="nav-section">
            <div class="nav-section-title">Outils</div>
            <a href="produits.php?filter=alerte" class="nav-link <?php echo isset($_GET['filter']) && $_GET['filter']==='alerte' ? 'active' : ''; ?>">
                <span class="nav-icon">🔴</span> Stock faible
                <?php if($alert_count > 0): ?>
                    <span class="nav-badge"><?php echo $alert_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="export.php" class="nav-link">
                <span class="nav-icon">📥</span> Export CSV
            </a>
        </div>
        <div class="nav-section">
            <div class="nav-section-title">Administration</div>
            <a href="admin_users.php" class="nav-link <?php echo $active_page === 'admin_users' ? 'active' : ''; ?>">
                <span class="nav-icon">👥</span> Utilisateurs
                <?php
                // Badge si des utilisateurs sont en attente d'autorisation
                if (!isset($pdo)) require_once __DIR__ . '/db.php';
                $pending = $pdo->query("SELECT COUNT(*) FROM users WHERE autorise = 0")->fetchColumn();
                if ($pending > 0): ?>
                    <span class="nav-badge" style="background:#dc2626;"><?php echo $pending; ?></span>
                <?php endif; ?>
            </a>
        </div>
    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?php echo htmlspecialchars($user_initials); ?></div>
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($user_full); ?></div>
                <div class="user-service"><?php echo htmlspecialchars($user_service); ?></div>
            </div>
        </div>
        <a href="SSO/logoutSSO.php" class="logout-btn">
            <span>🚪</span> Déconnexion
        </a>
    </div>
</aside>

<!-- MAIN WRAPPER -->
<div class="main-wrapper">
    <!-- TOPBAR -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" onclick="toggleSidebar()" title="Menu">☰</button>
            <span class="page-title"><?php echo htmlspecialchars($page_title ?? ''); ?></span>
        </div>
        <div class="topbar-right">
            <?php if($alert_count > 0): ?>
            <a href="produits.php?filter=alerte" class="alert-bell" title="<?php echo $alert_count; ?> produit(s) en stock faible">
                🔔 <span class="badge"><?php echo $alert_count; ?></span>
            </a>
            <?php endif; ?>
            <button class="theme-btn" id="themeBtn" onclick="toggleTheme()" title="Thème clair/sombre">🌙</button>
        </div>
    </header>

    <!-- PAGE CONTENT -->
    <main class="main-content">
