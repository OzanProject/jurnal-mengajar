{{-- Custom CSS variables + Dynamic School Favicon & Adaptive Light/Dark Theme Polish --}}

@if (config('adminlte.school_favicon_url'))
    <link rel="icon" href="{{ config('adminlte.school_favicon_url') }}">
    <link rel="shortcut icon" href="{{ config('adminlte.school_favicon_url') }}">
    <link rel="apple-touch-icon" href="{{ config('adminlte.school_favicon_url') }}">
@endif

@php
    $cssVarsSanitize = function ($cfg) {
        $vars = [];

        if (! is_array($cfg)) {
            return $vars;
        }

        foreach ($cfg as $name => $value) {
            $name = is_string($name) ? trim($name) : '';
            $value = is_scalar($value) ? trim((string) $value) : '';

            if (! preg_match('/^--[a-zA-Z0-9_-]+$/', $name)) {
                continue;
            }

            if ($value === '' || preg_match('/[;{}<>\\\\]|\/\*|@import|expression\s*\(/i', $value)) {
                continue;
            }

            $vars[$name] = $value;
        }

        return $vars;
    };

    $cssVars = $cssVarsSanitize(config('adminlte.css_variables', []));
    $cssVarsSidebar = $cssVarsSanitize(config('adminlte.css_variables_sidebar', []));

    $cssVarsScope = config('adminlte.css_variables_scope', ':root');
    $cssVarsScope = in_array($cssVarsScope, [':root', 'body'], true)
        ? $cssVarsScope
        : ':root';

    $cssVarsSidebarScope = '[data-bs-theme] .app-sidebar, [data-bs-theme].app-sidebar, .app-sidebar';
@endphp

<style>
    @if(! empty($cssVars))
        {{ $cssVarsScope }} {
            @foreach($cssVars as $cssVarName => $cssVarValue)
                {{ $cssVarName }}: {{ $cssVarValue }};
            @endforeach
        }
    @endif

    @if(! empty($cssVarsSidebar))
        {{ $cssVarsSidebarScope }} {
            @foreach($cssVarsSidebar as $cssVarName => $cssVarValue)
                {{ $cssVarName }}: {{ $cssVarValue }};
            @endforeach
        }
    @endif

    /* Smooth transitions when toggling Light <-> Dark mode */
    body,
    .app-header,
    .app-sidebar,
    .app-main,
    .card,
    .info-box,
    .modal-content,
    .table {
        transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
    }

    /* Adaptive table header & footer across Light and Dark themes */
    .card {
        border-radius: 0.65rem;
    }

    .card-header {
        background-color: transparent;
        padding-top: 0.7rem;
        padding-bottom: 0.7rem;
    }

    .card-header .card-title {
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: 0;
        float: none;
    }

    .info-box {
        border-radius: 0.65rem;
        margin-bottom: 0;
        min-height: 78px;
    }

    .info-box .info-box-icon {
        border-radius: 0.5rem;
    }

    .form-label {
        margin-bottom: 0.3rem;
    }

    .table thead th {
        background-color: var(--bs-tertiary-bg);
        color: var(--bs-emphasis-color);
        border-bottom-color: var(--bs-border-color);
        font-weight: 600;
        font-size: 0.85rem;
        letter-spacing: 0.01em;
    }

    .table tfoot td,
    .table tfoot th {
        background-color: var(--bs-tertiary-bg);
        color: var(--bs-emphasis-color);
        border-top: 2px solid var(--bs-border-color);
    }

    /* Softer unfilled-row highlight in Dark Mode */
    [data-bs-theme="dark"] .table-warning,
    [data-bs-theme="dark"] .table-warning > td,
    [data-bs-theme="dark"] .table-warning > th {
        --bs-table-bg: rgba(255, 193, 7, 0.14);
        --bs-table-color: var(--bs-body-color);
        background-color: rgba(255, 193, 7, 0.14) !important;
        color: var(--bs-body-color) !important;
    }

    /* Defensive dark-mode overrides for any legacy Bootstrap light utility */
    [data-bs-theme="dark"] .table-light,
    [data-bs-theme="dark"] .table-light > th,
    [data-bs-theme="dark"] .table-light > td {
        --bs-table-bg: var(--bs-tertiary-bg);
        --bs-table-color: var(--bs-emphasis-color);
        background-color: var(--bs-tertiary-bg) !important;
        color: var(--bs-emphasis-color) !important;
    }

    [data-bs-theme="dark"] .info-box,
    [data-bs-theme="dark"] .card {
        border-color: rgba(255, 255, 255, 0.08);
    }

    [data-bs-theme="dark"] .app-sidebar {
        border-right: 1px solid rgba(255, 255, 255, 0.08);
    }

    [data-bs-theme="light"] .app-sidebar {
        border-right: 1px solid rgba(0, 0, 0, 0.07);
    }

    /* Semantic adaptive pills for classrooms & neutral tags */
    .badge-rombel {
        background-color: var(--bs-primary-bg-subtle);
        color: var(--bs-primary-text-emphasis);
        border: 1px solid var(--bs-primary-border-subtle);
        font-weight: 600;
    }

    .badge-neutral {
        background-color: var(--bs-secondary-bg);
        color: var(--bs-body-color);
        border: 1px solid var(--bs-border-color);
        font-weight: 500;
    }

    /* Crisp proportional school logo across Sidebar, Preloader, and Login/Auth pages */
    .sidebar-brand .brand-link .brand-image {
        width: 34px;
        height: 34px;
        max-height: 34px;
        object-fit: contain;
        background-color: rgba(255, 255, 255, 0.94);
        padding: 2px;
        opacity: 1 !important;
    }

    .sidebar-brand .brand-link .brand-text {
        font-size: 0.95rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .login-logo a,
    .register-logo a {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
        line-height: 1.25;
        font-size: 1.35rem;
        color: var(--bs-emphasis-color);
    }

    .school-auth-logo {
        width: 72px;
        height: 72px;
        object-fit: contain;
        background-color: rgba(255, 255, 255, 0.95);
        padding: 5px;
        border-radius: 14px;
        border: 1px solid var(--bs-border-color);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
    }

    #adminlte-preloader img {
        object-fit: contain;
        background-color: rgba(255, 255, 255, 0.95);
        padding: 6px;
        border-radius: 16px !important;
        border: 1px solid var(--bs-border-color);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
    }

    .modal-content {
        border: 1px solid var(--bs-border-color);
        border-radius: 0.75rem;
    }

    .modal-header {
        border-bottom-color: var(--bs-border-color);
    }

    .modal-footer {
        border-top-color: var(--bs-border-color);
    }

    /* Adaptive Bulk Checkbox Action Bar (Light & Dark Mode) */
    .bulk-action-bar {
        background-color: var(--bs-primary-bg-subtle);
        color: var(--bs-primary-text-emphasis);
        border-bottom: 1px solid var(--bs-primary-border-subtle);
        padding: 0.6rem 1rem;
    }

    .table tbody tr.bulk-selected-row > td {
        background-color: var(--bs-primary-bg-subtle) !important;
    }
</style>

<script>
    document.addEventListener('show.bs.modal', function (event) {
        if (event.target && event.target.parentElement !== document.body) {
            document.body.appendChild(event.target);
        }
    });

    /**
     * Global Reusable Bulk Checkbox Selection Engine
     * Usage:
     * - Select-all checkbox:  data-bulk-all="scope"
     * - Row checkboxes:       data-bulk-item="scope" value="ID"
     * - Action bar container: data-bulk-bar="scope" (starts with class d-none)
     * - Selected count badge: data-bulk-count="scope"
     * - Clear button:         data-bulk-clear="scope"
     * - Standalone bulk form: data-bulk-form="scope" with data-bulk-field="ids[]" (default ids[])
     * - Action trigger btn:   data-bulk-trigger="scope" data-bulk-action="delete" data-bulk-confirm="..."
     */
    document.addEventListener('DOMContentLoaded', function () {
        const scopes = new Set();
        document.querySelectorAll('[data-bulk-item], [data-bulk-all]').forEach(function (el) {
            const scope = el.dataset.bulkItem || el.dataset.bulkAll;
            if (scope) {
                scopes.add(scope);
            }
        });

        scopes.forEach(function (scope) {
            const masterCheckbox = document.querySelector('[data-bulk-all="' + scope + '"]');
            const bar = document.querySelector('[data-bulk-bar="' + scope + '"]');
            const countEls = document.querySelectorAll('[data-bulk-count="' + scope + '"]');
            const clearBtns = document.querySelectorAll('[data-bulk-clear="' + scope + '"]');
            let lastClickedIndex = null;

            function getItems() {
                return Array.from(document.querySelectorAll('[data-bulk-item="' + scope + '"]'));
            }

            function getSelectedIds() {
                return getItems().filter(function (cb) { return cb.checked; }).map(function (cb) { return cb.value; });
            }

            function syncUi() {
                const items = getItems();
                const selected = items.filter(function (cb) { return cb.checked; });
                const count = selected.length;

                items.forEach(function (cb) {
                    const row = cb.closest('tr');
                    if (row) {
                        const rowHasSelected = row.querySelector('[data-bulk-item="' + scope + '"]:checked') !== null;
                        row.classList.toggle('bulk-selected-row', rowHasSelected);
                    }
                });

                countEls.forEach(function (el) {
                    el.textContent = String(count);
                });

                if (bar) {
                    bar.classList.toggle('d-none', count === 0);
                }

                if (masterCheckbox) {
                    masterCheckbox.disabled = items.length === 0;
                    masterCheckbox.checked = items.length > 0 && count === items.length;
                    masterCheckbox.indeterminate = count > 0 && count < items.length;
                }
            }

            if (masterCheckbox) {
                masterCheckbox.addEventListener('change', function () {
                    const checked = masterCheckbox.checked;
                    getItems().forEach(function (cb) {
                        cb.checked = checked;
                    });
                    syncUi();
                });
            }

            getItems().forEach(function (cb, idx) {
                cb.addEventListener('click', function (e) {
                    const items = getItems();
                    if (e.shiftKey && lastClickedIndex !== null && lastClickedIndex !== idx) {
                        const start = Math.min(lastClickedIndex, idx);
                        const end = Math.max(lastClickedIndex, idx);
                        for (let i = start; i <= end; i++) {
                            items[i].checked = cb.checked;
                        }
                    }
                    lastClickedIndex = idx;
                    syncUi();
                });
            });

            clearBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    getItems().forEach(function (cb) { cb.checked = false; });
                    lastClickedIndex = null;
                    syncUi();
                });
            });

            document.querySelectorAll('[data-bulk-form="' + scope + '"]').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    const ids = getSelectedIds();
                    if (ids.length === 0) {
                        e.preventDefault();
                        alert('Pilih minimal satu data terlebih dahulu.');
                        return;
                    }

                    const fieldName = form.dataset.bulkField || 'ids[]';
                    form.querySelectorAll('input[data-bulk-generated="1"]').forEach(function (old) {
                        old.remove();
                    });

                    ids.forEach(function (id) {
                        const hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = fieldName;
                        hidden.value = id;
                        hidden.dataset.bulkGenerated = '1';
                        form.appendChild(hidden);
                    });
                });
            });

            document.querySelectorAll('[data-bulk-trigger="' + scope + '"]').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    const ids = getSelectedIds();
                    if (ids.length === 0) {
                        e.preventDefault();
                        alert('Pilih minimal satu data terlebih dahulu.');
                        return;
                    }

                    const confirmTpl = btn.dataset.bulkConfirm || '';
                    if (confirmTpl) {
                        const message = confirmTpl.replace(':count', String(ids.length));
                        if (!confirm(message)) {
                            e.preventDefault();
                            return;
                        }
                    }

                    const form = btn.closest('form');
                    if (form && btn.dataset.bulkAction) {
                        const actionInput = form.querySelector('input[name="action"]');
                        if (actionInput) {
                            actionInput.value = btn.dataset.bulkAction;
                        }
                    }
                });
            });

            syncUi();
        });
    });
</script>
