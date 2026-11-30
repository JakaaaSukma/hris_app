<style>
    :root {
        --color-page-bg: #f6f7f9;
        --color-page-text: #0f172a;
        --color-sidebar-bg: #ffffff;
        --color-sidebar-border: #dfe4ee;
        --color-header-bg: #ffffff;
        --color-header-border: #dfe4ee;
        --color-card-bg: #ffffff;
        --color-card-border: #dfe4ee;
        --color-subcard-bg: #eef1f6;
        --color-subcard-border: #cbd5e1;
        --color-input-bg: #ffffff;
        --color-input-border: #cbd5e1;
        --color-text-primary: #0f172a;
        --color-text-secondary: #334155;
        --color-text-muted: #475569;
        --color-table-header-bg: #f1f5f9;
        --color-table-row-hover: #f8fafc;
        --color-table-divider: #e2e8f0;
        --accent-primary: #dc2626;
        --surface-shadow: 0 1px 3px rgba(15, 23, 42, 0.05), 0 8px 24px -8px rgba(15, 23, 42, 0.06);
    }
    html.dark {
        --color-page-bg: #0B0D11;
        --color-page-text: #f1f5f9;
        --color-sidebar-bg: #121620;
        --color-sidebar-border: #252B38;
        --color-header-bg: #121620;
        --color-header-border: #252B38;
        --color-card-bg: #161A23;
        --color-card-border: #252B38;
        --color-subcard-bg: #1C212C;
        --color-subcard-border: #2E3647;
        --color-input-bg: #0F131B;
        --color-input-border: #2E3647;
        --color-text-primary: #f8fafc;
        --color-text-secondary: #cbd5e1;
        --color-text-muted: #94a3b8;
        --color-table-header-bg: #121620;
        --color-table-row-hover: #1D222E;
        --color-table-divider: #252B38;
        --accent-primary: #e11d48;
        --surface-shadow: 0 1px 2px rgba(0, 0, 0, 0.35), 0 10px 28px -12px rgba(0, 0, 0, 0.55);
    }

    [x-cloak] { display: none !important; }
    .material-symbols-outlined {
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        display: inline-block;
        vertical-align: middle;
        line-height: 1;
    }

    /* Core Surfaces & Tokens (Immune to stale Vite bundles) */
    body {
        background-color: var(--color-page-bg);
        color: var(--color-page-text);
    }
    aside[aria-label="Navigasi Utama"] {
        background-color: var(--color-sidebar-bg);
        border-color: var(--color-sidebar-border);
    }
    header.app-topbar {
        position: sticky !important;
        top: 0 !important;
        z-index: 40 !important;
        background-color: var(--color-header-bg);
        border-bottom: 1px solid var(--color-header-border);
    }
    main#main-content {
        background-color: var(--color-page-bg);
    }
    #global-nav-search {
        background-color: var(--color-subcard-bg);
        border-color: var(--color-card-border);
        color: var(--color-text-primary);
    }
    .app-notif-dropdown {
        background-color: var(--color-card-bg);
        border-color: var(--color-card-border);
    }
    .app-notif-chrome,
    .app-notif-icon,
    .app-topbar-pill {
        background-color: var(--color-subcard-bg);
        border-color: var(--color-card-border);
    }
    .app-notif-list > * + * {
        border-color: var(--color-table-divider);
    }
    .app-topbar-btn {
        border-color: var(--color-card-border);
    }
    .editorial-surface,
    .glass-card {
        background-color: var(--color-card-bg);
        border: 1px solid var(--color-card-border);
        box-shadow: var(--surface-shadow);
    }

    /* Token utility fallbacks when older Vite CSS is cached on host */
    .bg-\[var\(--color-page-bg\)\] { background-color: var(--color-page-bg); }
    .bg-\[var\(--color-header-bg\)\] { background-color: var(--color-header-bg); }
    .bg-\[var\(--color-sidebar-bg\)\] { background-color: var(--color-sidebar-bg); }
    .bg-\[var\(--color-card-bg\)\] { background-color: var(--color-card-bg); }
    .bg-\[var\(--color-subcard-bg\)\] { background-color: var(--color-subcard-bg); }
    .text-\[var\(--color-page-text\)\] { color: var(--color-page-text); }
    .text-\[var\(--color-text-primary\)\] { color: var(--color-text-primary); }
    .text-\[var\(--color-text-secondary\)\] { color: var(--color-text-secondary); }
    .text-\[var\(--color-text-muted\)\] { color: var(--color-text-muted); }
    .border-\[var\(--color-card-border\)\] { border-color: var(--color-card-border); }
    .border-\[var\(--color-header-border\)\] { border-color: var(--color-header-border); }
    .border-\[var\(--color-sidebar-border\)\] { border-color: var(--color-sidebar-border); }
    .border-\[var\(--color-input-border\)\] { border-color: var(--color-input-border); }
    .divide-\[var\(--color-table-divider\)\] > :not([hidden]) ~ :not([hidden]) { border-color: var(--color-table-divider); }
    .border-l-4 { border-left-width: 4px; }
    .border-l-rose-600 { border-left-color: #e11d48; }
    .max-w-6xl { max-width: 72rem; }
    .min-h-\[44px\] { min-height: 44px; }
    .min-w-\[44px\] { min-width: 44px; }
    .min-h-\[46px\] { min-height: 46px; }
    .bg-rose-600\/10 { background-color: rgba(225, 29, 72, 0.1); }
    .bg-rose-600\/15 { background-color: rgba(225, 29, 72, 0.15); }
    .border-rose-500\/25 { border-color: rgba(244, 63, 94, 0.25); }
    .tracking-\[0\.6em\] { letter-spacing: 0.6em; }
    .p-7 { padding: 1.75rem; }
    .left-3\.5 { left: 0.875rem; }
    .top-3 { top: 0.75rem; }
    .size-\[0\.55em\] { width: 0.55em; height: 0.55em; flex-shrink: 0; }
    .ml-\[0\.3em\] { margin-left: 0.3em; }
    .ml-\[0\.6em\] { margin-left: 0.6em; }

    @media (min-width: 640px) {
        .sm\:p-8 { padding: 2rem; }
        .sm\:p-9 { padding: 2.25rem; }
        .sm\:p-10 { padding: 2.5rem; }
        .sm\:p-12 { padding: 3rem; }
    }

    @media (min-width: 1024px) {
        .lg\:grid-cols-12 { grid-template-columns: repeat(12, minmax(0, 1fr)); }
        .lg\:col-span-4 { grid-column: span 4 / span 4; }
        .lg\:col-span-5 { grid-column: span 5 / span 5; }
        .lg\:col-span-6 { grid-column: span 6 / span 6; }
        .lg\:col-span-7 { grid-column: span 7 / span 7; }
        .lg\:col-span-8 { grid-column: span 8 / span 8; }
        .lg\:border-b-0 { border-bottom-width: 0; }
        .lg\:border-r { border-right-width: 1px; }
        .lg\:p-16 { padding: 4rem; }
    }
</style>
