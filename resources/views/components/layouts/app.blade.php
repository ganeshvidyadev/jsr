<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>{{ $title ?? 'Operations Portal | JSR Aviation' }}</title>
    <style>
        :root {
            --bg-canvas: #f8fafc;
            --bg-surface: #ffffff;
            --bg-muted: #f1f5f9;
            --bg-subtle: #f8fafc;
            --border-light: #e2e8f0;
            --border-strong: #cbd5e1;
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --brand-primary: #1e40af;
            --brand-blue: #2563eb;
            --brand-subtle: #eff6ff;
            --brand-accent: #b48c36;
            --radius-md: 10px;
            --radius-lg: 14px;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.07), 0 2px 4px -2px rgb(0 0 0 / 0.05);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg-canvas);
            color: var(--text-primary);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        a { color: var(--brand-blue); text-decoration: none; }
        a:hover { text-decoration: underline; }
        :focus-visible { outline: 2px solid var(--brand-blue); outline-offset: 2px; }

        /* Layout Grid */
        .shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 270px minmax(0, 1fr);
            transition: grid-template-columns 0.2s ease;
        }
        .shell.sidebar-collapsed {
            grid-template-columns: 0px minmax(0, 1fr);
        }

        /* Sidebar */
        .sidebar {
            background: var(--bg-surface);
            border-right: 1px solid var(--border-light);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }
        .shell.sidebar-collapsed .sidebar {
            opacity: 0;
            pointer-events: none;
            border-right: none;
        }
        .sidebar-toggle-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background: var(--bg-surface);
            border: 1px solid var(--border-strong);
            color: var(--text-secondary);
            border-radius: 8px;
            padding: 6px 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            line-height: 1;
            flex-shrink: 0;
        }
        .sidebar-toggle-btn:hover {
            background: var(--bg-muted);
            color: var(--text-primary);
        }
        .sidebar-open-bar {
            display: none;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }
        .shell.sidebar-collapsed .sidebar-open-bar {
            display: flex;
        }
        .sidebar-header {
            padding: 24px 20px 20px;
            border-bottom: 1px solid var(--border-light);
        }
        .brand-link {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--text-primary);
        }
        .brand-logo {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            background: var(--brand-primary);
            color: #ffffff;
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 17px;
            letter-spacing: -0.02em;
            flex-shrink: 0;
        }
        .brand-title {
            font-weight: 700;
            font-size: 15px;
            letter-spacing: -0.01em;
            line-height: 1.2;
        }
        .brand-subtitle {
            font-size: 11px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.06em;
            font-weight: 600;
        }

        /* Sidebar Navigation */
        .nav-section {
            padding: 16px 12px 6px;
        }
        .nav-heading {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-weight: 700;
            color: var(--text-muted);
            padding: 0 12px 8px;
        }
        .nav {
            display: grid;
            gap: 4px;
        }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            border-radius: var(--radius-md);
            color: var(--text-secondary);
            font-size: 13.5px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .nav-link:hover {
            background: var(--bg-muted);
            color: var(--text-primary);
            text-decoration: none;
        }
        .nav-link.active,
        .nav-link[aria-current="page"] {
            background: var(--brand-subtle);
            color: var(--brand-primary);
            font-weight: 600;
        }
        .nav-icon {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            opacity: 0.85;
        }

        /* Sidebar Footer / User Profile */
        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid var(--border-light);
            background: var(--bg-subtle);
        }
        .user-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .user-info {
            min-width: 0;
        }
        .user-name {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .user-role {
            font-size: 11px;
            color: var(--brand-primary);
            font-weight: 600;
            text-transform: capitalize;
        }
        .signout-btn {
            background: transparent;
            border: 1px solid var(--border-strong);
            color: var(--text-secondary);
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .signout-btn:hover {
            background: #fee2e2;
            border-color: #fca5a5;
            color: #991b1b;
        }

        /* Content Area */
        .content {
            padding: 32px 40px;
            min-width: 0;
        }

        /* Topbar Header */
        .topbar {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border-light);
        }
        .topbar-title h1 {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -0.03em;
            margin: 0;
            color: var(--text-primary);
        }
        .topbar-title .muted {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 4px;
        }
        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* Card Component */
        .card {
            background: var(--bg-surface);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-lg);
            padding: 24px;
            box-shadow: var(--shadow-sm);
        }
        .card + .card {
            margin-top: 24px;
        }
        .card h2 {
            font-size: 17px;
            font-weight: 600;
            letter-spacing: -0.015em;
            margin: 0 0 16px;
            color: var(--text-primary);
        }
        .card p.muted, .muted {
            color: var(--text-muted);
            font-size: 13.5px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-lg);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--brand-primary);
        }
        .stat-label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            margin-bottom: 8px;
        }
        .stat-value {
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -0.03em;
            color: var(--text-primary);
            line-height: 1.1;
        }
        .stat-context {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 6px;
        }

        /* Buttons */
        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 1px solid transparent;
            border-radius: 8px;
            padding: 9px 16px;
            background: var(--brand-primary);
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s ease;
            box-shadow: var(--shadow-sm);
        }
        .button:hover {
            background: #1d3680;
            text-decoration: none;
        }
        .button-secondary {
            background: #ffffff;
            border: 1px solid var(--border-strong);
            color: var(--text-secondary);
        }
        .button-secondary:hover {
            background: var(--bg-muted);
            color: var(--text-primary);
        }
        .button-subtle {
            background: var(--brand-subtle);
            border: 1px solid #bfdbfe;
            color: var(--brand-primary);
        }
        .button-subtle:hover {
            background: #dbeafe;
        }
        .button-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        /* Forms and Inputs */
        .form-grid, .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        .full-width { grid-column: 1 / -1; }
        label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
        }
        input, select, textarea {
            font: inherit;
            font-size: 13.5px;
            padding: 10px 14px;
            border: 1px solid var(--border-strong);
            border-radius: 8px;
            background: #ffffff;
            color: var(--text-primary);
            width: 100%;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--brand-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        textarea {
            min-height: 100px;
            resize: vertical;
        }

        /* Filters Bar */
        .filters {
            display: flex;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 20px;
            padding: 16px 20px;
            background: var(--bg-muted);
            border-radius: var(--radius-md);
            border: 1px solid var(--border-light);
        }
        .filters > div {
            min-width: 180px;
        }
        .filters label {
            margin-bottom: 5px;
            font-size: 12px;
            color: var(--text-muted);
        }
        .filters input, .filters select {
            background: #ffffff;
        }

        /* Tables */
        .table-scroll {
            overflow-x: auto;
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
            margin-top: 16px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
            text-align: left;
        }
        th {
            background: var(--bg-muted);
            color: var(--text-secondary);
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-light);
            white-space: nowrap;
        }
        td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border-light);
            color: var(--text-primary);
            vertical-align: middle;
        }
        tr:last-child td {
            border-bottom: none;
        }
        tr:hover td {
            background: #f8fafc;
        }

        /* Status Badges */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: 0.02em;
            white-space: nowrap;
            text-transform: capitalize;
        }
        .badge-success {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .badge-warning {
            background: #fffbeb;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        .badge-danger {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .badge-info {
            background: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }
        .badge-neutral {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        /* Alerts & Callouts */
        .alert {
            padding: 14px 18px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            font-size: 13.5px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }
        .alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .alert-info {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
        }

        /* Empty state */
        .empty-state {
            padding: 48px 24px;
            text-align: center;
        }
        .empty-state-icon {
            font-size: 36px;
            color: var(--text-muted);
            margin-bottom: 12px;
        }
        .empty-state h3 {
            font-size: 16px;
            font-weight: 600;
            margin: 0 0 6px;
        }
        .empty-state p {
            color: var(--text-muted);
            font-size: 13px;
            max-width: 400px;
            margin: 0 auto 16px;
        }

        /* Details / Summary */
        details {
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
            padding: 14px 18px;
            background: var(--bg-surface);
            margin-top: 12px;
        }
        summary {
            font-weight: 600;
            cursor: pointer;
            color: var(--text-primary);
        }

        dd { margin: 6px 0 0; overflow-wrap: anywhere; }
        .preserve-lines { white-space: pre-wrap; overflow-wrap: anywhere; }


        /* Shared utilities */
        .small { font-size: 12px; }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        .button-danger { background: #dc2626; border-color: #dc2626; color: #ffffff; }
        .button-danger:hover { background: #b91c1c; color: #ffffff; }
        .badge-primary { background: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe; }
        .card-flush { padding: 0; overflow: hidden; }
        .card-flush > .table-scroll { margin-top: 0; border: none; border-radius: 0; }
        .card-flush > .filters-inline { margin: 0; border: none; border-radius: 0; background: var(--bg-surface); }
        .card-flush > .filters-inline + .table-scroll, .card-flush > .filters-inline + .empty-state, .card-flush > .filters-inline + .alert { border-top: 1px solid var(--border-light); }
        .card-footer { padding: 14px 20px; border-top: 1px solid var(--border-light); background: var(--bg-surface); }
        .card:not(.card-flush) > .card-footer { margin: 20px -24px -24px; border-radius: 0 0 var(--radius-lg) var(--radius-lg); }
        .split-grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 24px; align-items: start; }
        .split-grid > .card + .card { margin-top: 0; }

        /* Communication */
        .nav-count { margin-left: auto; min-width: 20px; padding: 1px 7px; border-radius: 999px; background: var(--brand-primary); color: #ffffff; font-size: 11px; font-weight: 700; text-align: center; }
        .tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--border-light); margin-bottom: 20px; overflow-x: auto; overflow-y: hidden; }
        .tab { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; color: var(--text-secondary); text-decoration: none; font-weight: 600; font-size: 13.5px; border-bottom: 2px solid transparent; margin-bottom: -1px; white-space: nowrap; }
        .tab:hover { color: var(--text-primary); }
        .tab.active { color: var(--brand-primary); border-bottom-color: var(--brand-primary); }
        .tab .nav-count { margin-left: 0; }
        .mail-link { color: inherit; text-decoration: none; }
        .mail-link:hover { color: var(--brand-blue); text-decoration: underline; }
        .mail-table tr.is-unread td { background: #f8fbff; }
        .mail-table tr.is-unread .mail-link { font-weight: 700; }
        .unread-dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; background: var(--brand-blue); }
        .mail-head { display: flex; justify-content: space-between; gap: 20px; flex-wrap: wrap; padding-bottom: 18px; border-bottom: 1px solid var(--border-light); line-height: 1.7; }
        .mail-actions { display: flex; gap: 8px; align-items: flex-start; flex-wrap: wrap; }
        .mail-body { padding-top: 20px; font-size: 14px; line-height: 1.65; }
        .mail-frame { width: 100%; min-height: 240px; border: 1px solid var(--border-light); border-radius: var(--radius-md); background: #ffffff; }
        .nav-count-muted { background: var(--bg-muted); color: var(--text-secondary); }
        .account-switcher select { min-width: 220px; padding: 7px 12px; border: 1px solid var(--border-strong); border-radius: 8px; background: #fff; font-size: 13px; font-weight: 600; color: var(--text-primary); }
        .star-btn { background: transparent; border: none; padding: 2px 4px; cursor: pointer; font-size: 17px; line-height: 1; color: #94a3b8; transition: color 0.15s ease, transform 0.15s ease; }
        .star-btn:hover { color: #d97706; transform: scale(1.1); }
        .star-btn.is-starred { color: #f59e0b; }
        .mail-bulk-bar { display: none; align-items: center; gap: 8px; flex-wrap: wrap; padding: 10px 20px; background: var(--brand-subtle); border-bottom: 1px solid #bfdbfe; font-size: 13px; }
        .mail-bulk-bar.is-visible { display: flex; }
        .mail-labels { display: inline-flex; gap: 4px; flex-wrap: wrap; vertical-align: middle; margin-left: 6px; }
        .mail-label-chip { font-size: 10.5px; padding: 1px 7px; border-radius: 999px; font-weight: 600; }
        .mail-thread-count { display: inline-block; margin-left: 6px; padding: 0 6px; border-radius: 999px; background: var(--bg-muted); color: var(--text-secondary); font-size: 11px; font-weight: 700; }
        .mail-attachments { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; padding-top: 12px; border-top: 1px dashed var(--border-light); }
        .attachment-chip { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1px solid var(--border-strong); border-radius: 8px; background: var(--bg-subtle); color: var(--text-primary); font-size: 12.5px; font-weight: 500; text-decoration: none; }
        .attachment-chip:hover { border-color: var(--brand-blue); background: var(--brand-subtle); text-decoration: none; }
        .thread-card { border: 1px solid var(--border-light); border-radius: var(--radius-lg); background: #fff; margin-bottom: 14px; overflow: hidden; }
        .thread-card.is-active { border-color: #93c5fd; box-shadow: var(--shadow-sm); }
        .thread-card-header { display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; padding: 16px 20px; background: #f8fafc; border-bottom: 1px solid var(--border-light); }
        .thread-card-body { padding: 18px 20px; }
        .quick-reply-card { border: 1px solid var(--border-strong); border-radius: var(--radius-lg); background: #fff; padding: 18px 20px; margin-top: 16px; }
        .mail-row-actions { display: flex; align-items: center; gap: 6px; justify-content: flex-end; white-space: nowrap; }
        .choice-group { border: none; padding: 0; margin: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .choice-group legend { font-size: 13px; font-weight: 600; color: var(--text-secondary); margin-bottom: 8px; }
        .choice { display: flex; gap: 12px; align-items: flex-start; padding: 14px 16px; border: 1px solid var(--border-strong); border-radius: var(--radius-md); cursor: pointer; margin: 0; font-weight: 400; }
        .choice:has(input:checked) { border-color: var(--brand-blue); background: var(--brand-subtle); }
        .choice:has(input:disabled) { opacity: 0.55; cursor: not-allowed; }
        .choice input { width: auto; margin-top: 3px; }
        .choice strong { display: block; color: var(--text-primary); }
        .choice small { display: block; color: var(--text-muted); margin-top: 2px; line-height: 1.45; }

        @media (max-width: 900px) {
            .shell,
            .shell.sidebar-collapsed { grid-template-columns: 1fr; }
            .sidebar {
                height: auto;
                position: static;
                border-right: none;
                border-bottom: 1px solid var(--border-light);
            }
            .shell.sidebar-collapsed .sidebar {
                display: none;
            }
            .sidebar-open-bar { display: flex; }
            .content { padding: 24px 20px; }
            .form-grid, .detail-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr; }
            .split-grid, .choice-group { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="shell" id="app-shell">
    <aside class="sidebar" id="app-sidebar">
        <div>
            <div class="sidebar-header" style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                <a href="{{ route('dashboard') }}" class="brand-link" style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                    <img src="{{ asset('images/logo-transparent.png') }}" alt="JSR Aviation" style="height: 38px; width: auto; max-width: 100px; object-fit: contain;">
                    <div>
                        <div class="brand-title" style="font-weight: 800; font-size: 15px; color: var(--text-primary);">JSR AVIATION</div>
                        <div class="brand-subtitle" style="font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em;">Operations Portal</div>
                    </div>
                </a>
                <button type="button" class="sidebar-toggle-btn" id="sidebar-collapse-btn" aria-label="Collapse sidebar" aria-expanded="true" title="Hide sidebar">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
                </button>
            </div>

            <nav class="nav-section" aria-label="Main navigation">
                <div class="nav-heading">Overview</div>
                <div class="nav">
                    @can('dashboard.view')
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        Dashboard
                    </a>
                    @endcan
                </div>

                <div class="nav-heading" style="margin-top: 14px;">Charter Operations</div>
                <div class="nav">
                    @if(auth()->user()?->can('charter-requests.manage') || auth()->user()?->isVendor() || auth()->user()?->isAdmin() || auth()->user()?->isSuperAdmin() || auth()->user()?->isSales())
                    <a href="{{ route('admin.flights.index') }}" class="nav-link {{ (request()->routeIs('admin.flights.*') && !request()->routeIs('admin.flights.setup')) || request()->routeIs('admin.package-bookings.*') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        Bookings
                    </a>
                    @endif
                    @role('operator')
                    <a href="{{ route('operator.flights.index') }}" class="nav-link {{ request()->routeIs('operator.flights.*') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Assigned Flight Requests
                    </a>
                    @endrole
                    @if(auth()->user()?->isCustomer())
                    <a href="{{ route('flights.index') }}" class="nav-link {{ request()->routeIs('flights.index') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        My Flight Requests
                    </a>
                    @endif
                </div>

                <div class="nav-heading" style="margin-top: 14px;">Marketplace Masters</div>
                <div class="nav">
                    @can('operators.manage')
                    <a href="{{ route('admin.operators.index') }}" class="nav-link {{ request()->routeIs('admin.operators.*') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        Operators
                    </a>
                    @endcan
                    @can('aircraft.manage')
                    <a href="{{ route('admin.aircraft.index') }}" class="nav-link {{ request()->routeIs('admin.aircraft.*') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
                        Aircraft Fleet
                    </a>
                    @endcan
                    @if(auth()->user()?->isVendor() || auth()->user()?->isAdmin() || auth()->user()?->isSuperAdmin() || auth()->user()?->isSales())
                    <a href="{{ route('admin.packages.index') }}" class="nav-link {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        Helicopter Packages
                    </a>
                    @endif
                    @can('locations.manage')
                    <a href="{{ route('admin.locations.index') }}" class="nav-link {{ request()->routeIs('admin.locations.*') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Airports & Helipads
                    </a>
                    @endcan
                    @can('customers.manage')
                    <a href="{{ route('admin.customers.index') }}" class="nav-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        Customers
                    </a>
                    @endcan
                </div>

                @can('communications.manage')
                @php $unreadMailCount = \App\Models\CommunicationMessage::query()->inbound()->notTrashed()->where('is_archived', false)->where('is_read', false)->count(); @endphp
                <div class="nav-heading" style="margin-top: 14px;">Communication</div>
                <div class="nav">
                    <a href="{{ route('admin.communications.inbox') }}" class="nav-link {{ request()->routeIs('admin.communications.inbox', 'admin.communications.show') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                        Inbox
                        @if($unreadMailCount > 0)
                            <span class="nav-count" aria-label="{{ $unreadMailCount }} unread">{{ $unreadMailCount > 99 ? '99+' : $unreadMailCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.communications.sent') }}" class="nav-link {{ request()->routeIs('admin.communications.sent') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        Sent Mail
                    </a>
                    <a href="{{ route('admin.communications.create') }}" class="nav-link {{ request()->routeIs('admin.communications.create') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        Compose
                    </a>
                    <a href="{{ route('admin.communications.templates.index') }}" class="nav-link {{ request()->routeIs('admin.communications.templates.*') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>
                        Templates
                    </a>
                    <a href="{{ route('admin.communications.workflows') }}" class="nav-link {{ request()->routeIs('admin.communications.workflows') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Booking Workflows
                    </a>
                </div>
                @endcan

                <div class="nav-heading" style="margin-top: 14px;">Administration</div>
                <div class="nav">
                    @if(auth()->user()?->isSuperAdmin() || auth()->user()?->isAdmin())
                    <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        User Accounts
                    </a>
                    @endif
                    @if(auth()->user()?->isSuperAdmin())
                    <a href="{{ route('admin.margins.edit') }}" class="nav-link {{ request()->routeIs('admin.margins.*') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Profit Margins (Super Admin)
                    </a>
                    @endif
                    @can('pricing.override')
                    <a href="{{ route('admin.flights.setup') }}" class="nav-link {{ request()->routeIs('admin.flights.setup') ? 'active' : '' }}">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Quotation Settings
                    </a>
                    @endcan
                    <a href="{{ url('/') }}" class="nav-link" target="_blank" rel="noopener">
                        <svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        Customer Website ↗
                    </a>
                </div>
            </nav>
        </div>

        <div class="sidebar-footer">
            <div class="user-card">
                <div class="user-info">
                    <div class="user-name">{{ auth()->user()?->name ?? 'User' }}</div>
                    <div class="user-role">{{ auth()->user()?->roles->pluck('name')->first() ?? 'Staff' }}</div>
                </div>
                @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="signout-btn" type="submit" title="Sign out of operations portal">Sign out</button>
                </form>
                @endauth
            </div>
        </div>
    </aside>

    <main class="content">
        <div class="sidebar-open-bar">
            <button type="button" class="sidebar-toggle-btn" id="sidebar-expand-btn" aria-label="Toggle sidebar" aria-expanded="false">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <span>Menu</span>
            </button>
        </div>
        {{ $slot }}
    </main>
</div>

<script>
    (() => {
        const shell = document.getElementById('app-shell');
        const collapseBtn = document.getElementById('sidebar-collapse-btn');
        const expandBtn = document.getElementById('sidebar-expand-btn');
        const storageKey = 'jsr_sidebar_collapsed';

        const applyState = (collapsed) => {
            shell.classList.toggle('sidebar-collapsed', collapsed);
            if (collapseBtn) collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            if (expandBtn) expandBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        };

        try {
            if (localStorage.getItem(storageKey) === '1') {
                applyState(true);
            }
        } catch (e) {}

        const toggle = () => {
            const next = !shell.classList.contains('sidebar-collapsed');
            applyState(next);
            try {
                localStorage.setItem(storageKey, next ? '1' : '0');
            } catch (e) {}
        };

        collapseBtn?.addEventListener('click', toggle);
        expandBtn?.addEventListener('click', toggle);
    })();
</script>
@stack('scripts')
</body>
</html>
