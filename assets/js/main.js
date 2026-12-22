(function () {
    const header = document.getElementById('site-header');
    const toggle = document.getElementById('nav-toggle');
    const navClose = document.getElementById('nav-close');
    const navBackdrop = document.getElementById('nav-backdrop');
    const mainNav = document.getElementById('main-nav');
    const toTop = document.getElementById('to-top');
    const announce = document.getElementById('announce-bar');
    const announceClose = document.getElementById('announce-close');
    const lightbox = document.getElementById('lightbox');

    if (sessionStorage.getItem('spa_announce_closed') && announce) {
        announce.style.display = 'none';
    }
    if (announceClose) {
        announceClose.addEventListener('click', function () {
            announce.style.display = 'none';
            sessionStorage.setItem('spa_announce_closed', '1');
        });
    }

    function setNavOpen(open) {
        document.body.classList.toggle('nav-open', open);
        if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (navBackdrop) navBackdrop.setAttribute('aria-hidden', open ? 'false' : 'true');
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            setNavOpen(!document.body.classList.contains('nav-open'));
        });
    }
    if (navClose) {
        navClose.addEventListener('click', function () { setNavOpen(false); });
    }
    if (navBackdrop) {
        navBackdrop.addEventListener('click', function () { setNavOpen(false); });
    }
    if (mainNav) {
        mainNav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (document.body.classList.contains('nav-open')) {
                    setNavOpen(false);
                }
            });
        });
        mainNav.querySelectorAll('.sub-toggle').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                const parent = btn.closest('.has-sub');
                if (!parent) return;
                const willOpen = !parent.classList.contains('is-open');
                mainNav.querySelectorAll('.has-sub.is-open').forEach(function (other) {
                    if (other !== parent) {
                        other.classList.remove('is-open');
                        const otherBtn = other.querySelector('.sub-toggle');
                        if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
                    }
                });
                parent.classList.toggle('is-open', willOpen);
                btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });
        });
    }

    document.addEventListener('click', function (e) {
        if (!mainNav || mainNav.contains(e.target)) return;
        mainNav.querySelectorAll('.has-sub.is-open').forEach(function (item) {
            item.classList.remove('is-open');
            const btn = item.querySelector('.sub-toggle');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        });
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 860 && document.body.classList.contains('nav-open')) {
            setNavOpen(false);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (document.body.classList.contains('nav-open')) setNavOpen(false);
            if (lightbox && lightbox.classList.contains('open')) {
                lightbox.classList.remove('open');
                document.body.classList.remove('modal-open');
            }
        }
    });

    window.addEventListener('scroll', function () {
        if (header) header.classList.toggle('is-scrolled', window.scrollY > 12);
        if (toTop) toTop.classList.toggle('show', window.scrollY > 600);
    }, { passive: true });

    if (toTop) {
        toTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    if (lightbox) {
        const img = lightbox.querySelector('img');
        function closeLightbox() {
            lightbox.classList.remove('open');
            document.body.classList.remove('modal-open');
        }
        document.querySelectorAll('[data-lightbox]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                img.src = a.getAttribute('href');
                img.alt = a.getAttribute('data-lightbox') || '';
                lightbox.classList.add('open');
                document.body.classList.add('modal-open');
            });
        });
        const lightboxClose = document.getElementById('lightbox-close');
        if (lightboxClose) {
            lightboxClose.addEventListener('click', closeLightbox);
        }
        lightbox.addEventListener('click', function (e) {
            if (e.target === lightbox) closeLightbox();
        });
    }
})();
