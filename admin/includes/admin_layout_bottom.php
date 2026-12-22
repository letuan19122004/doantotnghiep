        </div>
    </main>
</div>
<script>
(function () {
    const btn = document.getElementById('admin-menu-btn');
    const closeBtn = document.getElementById('admin-close-btn');
    const backdrop = document.getElementById('admin-backdrop');
    const sidebar = document.getElementById('admin-sidebar');
    if (!btn || !sidebar) return;

    function setOpen(open) {
        document.body.classList.toggle('admin-nav-open', open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (backdrop) backdrop.setAttribute('aria-hidden', open ? 'false' : 'true');
    }

    btn.addEventListener('click', () => setOpen(!document.body.classList.contains('admin-nav-open')));
    if (closeBtn) closeBtn.addEventListener('click', () => setOpen(false));
    if (backdrop) backdrop.addEventListener('click', () => setOpen(false));

    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (document.body.classList.contains('admin-nav-open')) setOpen(false);
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && document.body.classList.contains('admin-nav-open')) {
            setOpen(false);
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 1024 && document.body.classList.contains('admin-nav-open')) {
            setOpen(false);
        }
    });
})();
</script>
</body>
</html>
