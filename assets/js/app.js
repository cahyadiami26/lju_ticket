/* LJU IT Helpdesk — vanilla JS (v2) */
document.addEventListener('DOMContentLoaded', function () {

    /* ---------- Sidebar mobile ---------- */
    var toggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            var open = sidebar.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
            if (window.innerWidth > 860) return;
            if (!sidebar.classList.contains('open')) return;
            if (sidebar.contains(e.target) || toggle.contains(e.target)) return;
            sidebar.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
        });
    }

    /* ---------- Drawer Daftar Isi (TOC) ---------- */
    var toc = document.getElementById('docToc');
    var tocOpen = document.getElementById('docTocOpen') || document.getElementById('docFab');
    var tocClose = document.getElementById('docTocClose');
    var backdrop = document.getElementById('docTocBackdrop');

    function openToc() {
        if (!toc) return;
        toc.classList.add('open');
        if (backdrop) backdrop.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
    function closeToc() {
        if (!toc) return;
        toc.classList.remove('open');
        if (backdrop) backdrop.classList.remove('show');
        document.body.style.overflow = '';
    }
    if (tocOpen) {
        tocOpen.addEventListener('click', function (e) {
            e.preventDefault();
            openToc();
        });
    }
    if (tocClose) tocClose.addEventListener('click', closeToc);
    if (backdrop) backdrop.addEventListener('click', closeToc);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeToc();
    });
    // Tutup drawer setelah memilih bagian (mobile)
    if (toc) {
        toc.querySelectorAll('.doc-toc-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth <= 980) {
                    closeToc();
                }
            });
        });
    }

    /* ---------- Sorot TOC aktif + progress saat scroll ---------- */
    var links = toc ? Array.prototype.slice.call(toc.querySelectorAll('.doc-toc-link')) : [];
    var sections = links.map(function (l) {
        var id = l.getAttribute('data-anchor');
        return id ? document.getElementById(id) : null;
    }).filter(Boolean);
    var progress = document.getElementById('docProgress');

    function onScroll() {
        if (!sections.length) return;
        var scrollY = window.scrollY || window.pageYOffset;
        var offset = 120;
        var currentIndex = -1;
        for (var i = 0; i < sections.length; i++) {
            if (sections[i].getBoundingClientRect().top + scrollY - offset <= scrollY) {
                currentIndex = i;
            }
        }
        links.forEach(function (l) { l.classList.remove('active'); });
        if (currentIndex >= 0 && links[currentIndex]) {
            links[currentIndex].classList.add('active');
            // jaga tautan aktif tetap terlihat di dalam panel TOC
            var link = links[currentIndex];
            var list = link.parentNode;
            if (list.scrollHeight > list.clientHeight) {
                var top = link.offsetTop;
                if (top < list.scrollTop || top > list.scrollTop + list.clientHeight - 40) {
                    list.scrollTop = top - list.clientHeight / 2;
                }
            }
        }
        if (progress) {
            var doc = document.documentElement;
            var max = doc.scrollHeight - window.innerHeight;
            var pct = max > 0 ? Math.min(100, Math.max(0, (scrollY / max) * 100)) : 0;
            progress.style.width = pct.toFixed(1) + '%';
        }
    }
    if (sections.length) {
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    /* ---------- Tombol cetak ---------- */
    var printBtn = document.getElementById('docPrint');
    if (printBtn) {
        printBtn.addEventListener('click', function () { window.print(); });
    }

    /* ---------- Shortcut Ctrl/Cmd + K → pencarian ---------- */
    var searchInput = document.getElementById('topbarSearch');
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        }
    });

    /* ---------- Konfirmasi aksi destruktif ---------- */
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!window.confirm(el.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    /* ---------- Auto-hilangkan alert setelah 8 detik ---------- */
    document.querySelectorAll('.alert-success[data-auto-hide]').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity .4s';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 420);
        }, 8000);
    });
});
