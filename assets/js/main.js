(function () {
    const header = document.getElementById('site-header');
    const toggle = document.getElementById('nav-toggle');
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

    if (toggle) {
        toggle.addEventListener('click', function () {
            document.body.classList.toggle('nav-open');
        });
    }

    window.addEventListener('scroll', function () {
        if (header) header.classList.toggle('is-scrolled', window.scrollY > 12);
        if (toTop) toTop.classList.toggle('show', window.scrollY > 600);
    });

    if (toTop) {
        toTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    if (lightbox) {
        const img = lightbox.querySelector('img');
        document.querySelectorAll('[data-lightbox]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                img.src = a.getAttribute('href');
                img.alt = a.getAttribute('data-lightbox') || '';
                lightbox.classList.add('open');
            });
        });
        const lightboxClose = document.getElementById('lightbox-close');
        if (lightboxClose) {
            lightboxClose.addEventListener('click', function () {
                lightbox.classList.remove('open');
            });
        }
        lightbox.addEventListener('click', function (e) {
            if (e.target === lightbox) lightbox.classList.remove('open');
        });
    }
})();
