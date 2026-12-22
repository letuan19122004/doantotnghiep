        </div>
    </main>
</div>
<script>
(function () {
    const btn = document.getElementById('admin-menu-btn');
    const sidebar = document.getElementById('admin-sidebar');
    if (btn && sidebar) {
        btn.addEventListener('click', () => document.body.classList.toggle('admin-nav-open'));
        document.addEventListener('click', (e) => {
            if (document.body.classList.contains('admin-nav-open')
                && !sidebar.contains(e.target) && e.target !== btn) {
                document.body.classList.remove('admin-nav-open');
            }
        });
    }
})();
</script>
</body>
</html>
