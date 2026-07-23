<style>
    html,
    body {
        max-width: 100%;
        overflow-x: clip;
    }

    .app-main {
        width: 100%;
        min-width: 0;
    }

    .table-responsive {
        width: 100%;
        min-width: 0;
        max-width: 100%;
        overflow-x: auto;
        contain: inline-size;
        overscroll-behavior-inline: contain;
        -webkit-overflow-scrolling: touch;
    }

    .table-responsive table {
        margin: 0;
    }

    .assessment-report-table-wrap.table-responsive .assessment-report-table {
        min-width: 620px;
    }

    .toolbar-responsive,
    .mobile-stack {
        display: flex;
        flex-wrap: wrap;
        gap: .75rem;
    }

    .form-grid,
    .card-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1rem;
    }

    .app-drawer-overlay {
        display: none;
    }

    .app-modal-panel {
        max-width: calc(100vw - 2rem);
    }

    @media (max-width: 767px) {
        .app-sidebar {
            display: flex !important;
            width: min(82vw, 18rem) !important;
            max-width: calc(100vw - 3rem);
            transform: translateX(-105%);
            transition: transform .2s ease;
            will-change: transform;
        }

        .app-sidebar.is-open {
            transform: translateX(0);
        }

        .app-drawer-overlay {
            position: fixed;
            inset: 0;
            z-index: 40;
            display: block;
            border: 0;
            background: rgba(15, 23, 42, .48);
            opacity: 0;
            pointer-events: none;
            transition: opacity .2s ease;
        }

        .app-drawer-overlay.is-open {
            opacity: 1;
            pointer-events: auto;
        }

        body.drawer-open {
            overflow: hidden;
        }

        .app-topbar {
            min-height: 60px;
            gap: .5rem;
            padding: .5rem .75rem !important;
        }

        .app-topbar-title {
            min-width: 0;
            overflow-wrap: anywhere;
            font-size: .875rem;
            line-height: 1.25rem;
        }

        .toolbar-responsive,
        .mobile-stack {
            flex-direction: column;
            align-items: stretch;
        }

        .toolbar-responsive > *,
        .mobile-stack > * {
            min-width: 0;
            max-width: 100%;
        }

        .form-grid,
        .card-grid {
            grid-template-columns: minmax(0, 1fr) !important;
        }

        .mobile-full {
            width: 100%;
        }

        .app-modal {
            padding: .75rem !important;
        }

        .app-modal-panel {
            max-width: calc(100vw - 1.5rem) !important;
            max-height: calc(100dvh - 1.5rem) !important;
            margin-top: .75rem !important;
            margin-bottom: .75rem !important;
            overflow-y: auto;
        }

        .app-modal-footer {
            position: sticky;
            bottom: 0;
            z-index: 1;
            margin-right: -1.25rem;
            margin-bottom: -1.25rem;
            margin-left: -1.25rem;
            padding: .875rem 1.25rem 1.25rem;
            border-top: 1px solid #e5e7eb;
            background: #fff;
        }
    }

    @media (min-width: 768px) {
        .app-sidebar {
            transform: none !important;
        }
    }
</style>
