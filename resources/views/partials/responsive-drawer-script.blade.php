<script>
    (() => {
        const menuButton = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');

        if (!menuButton || !sidebar || !overlay) return;

        const setDrawerOpen = (open) => {
            sidebar.classList.toggle('is-open', open);
            overlay.classList.toggle('is-open', open);
            document.body.classList.toggle('drawer-open', open);
            menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
            overlay.setAttribute('aria-hidden', open ? 'false' : 'true');
        };

        menuButton.addEventListener('click', () => setDrawerOpen(!sidebar.classList.contains('is-open')));
        overlay.addEventListener('click', () => setDrawerOpen(false));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') setDrawerOpen(false);
        });
        sidebar.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 768) setDrawerOpen(false);
            });
        });
        window.matchMedia('(min-width: 768px)').addEventListener('change', (event) => {
            if (event.matches) setDrawerOpen(false);
        });
    })();
</script>
