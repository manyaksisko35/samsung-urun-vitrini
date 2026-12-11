/* Samsung Ürün Vitrini — favoriler ve son filtre (localStorage) */
(function () {
    'use strict';

    var FAV_KEY = 'ss_favorites';
    var FILTER_KEY = 'ss_last_filter';
    var FILTER_FIELDS = ['q', 'category', 'min', 'max', 'sort'];

    // localStorage gizli pencerede veya engelliyse hata verebilir.
    function load(key, fallback) {
        try {
            var raw = localStorage.getItem(key);
            return raw ? JSON.parse(raw) : fallback;
        } catch (e) {
            return fallback;
        }
    }
    function store(key, value) {
        try {
            if (value === null) localStorage.removeItem(key);
            else localStorage.setItem(key, JSON.stringify(value));
        } catch (e) { /* yoksay */ }
    }

    // ---------------- Favoriler ----------------
    function getFavs() {
        var list = load(FAV_KEY, []);
        return Array.isArray(list) ? list.map(Number) : [];
    }
    function isFav(id) { return getFavs().indexOf(id) !== -1; }
    function toggleFav(id) {
        var favs = getFavs();
        var i = favs.indexOf(id);
        if (i === -1) favs.push(id); else favs.splice(i, 1);
        store(FAV_KEY, favs);
        return i === -1;
    }

    function paintFavButtons() {
        document.querySelectorAll('[data-fav]').forEach(function (btn) {
            var on = isFav(Number(btn.getAttribute('data-fav')));
            btn.classList.toggle('is-fav', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            var label = on ? 'Favorilerden çıkar' : 'Favorilere ekle';
            btn.title = label;
            btn.setAttribute('aria-label', label);
            if (btn.hasAttribute('data-fav-label')) btn.textContent = '♥ ' + label;
        });
        var badge = document.getElementById('fav-count');
        if (badge) badge.textContent = String(getFavs().length);
    }

    function renderFavoritesPage() {
        var grid = document.getElementById('fav-grid');
        if (!grid) return;
        var favs = getFavs();
        var shown = 0;
        grid.querySelectorAll('.fav-item').forEach(function (item) {
            var on = favs.indexOf(Number(item.getAttribute('data-product-id'))) !== -1;
            item.hidden = !on;
            if (on) shown++;
        });
        document.getElementById('fav-empty').hidden = shown > 0;
        document.getElementById('fav-clear').hidden = shown === 0;
    }

    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest('[data-fav]');
        if (btn) {
            ev.preventDefault();
            toggleFav(Number(btn.getAttribute('data-fav')));
            paintFavButtons();
            renderFavoritesPage();
            return;
        }
        if (ev.target.id === 'fav-clear' && confirm('Tüm favoriler silinsin mi?')) {
            store(FAV_KEY, []);
            paintFavButtons();
            renderFavoritesPage();
        }
    });

    // ---------------- Son kullanılan filtre ----------------
    var CATEGORY_LABELS = {};
    var SORT_LABELS = {};

    function readFilterFromUrl() {
        var params = new URLSearchParams(window.location.search);
        var f = {};
        FILTER_FIELDS.forEach(function (k) {
            var v = (params.get(k) || '').trim();
            if (v !== '' && !(k === 'sort' && v === 'newest')) f[k] = v;
        });
        return f;
    }

    function describeFilter(f) {
        var parts = [];
        if (f.q) parts.push('"' + f.q + '"');
        if (f.category) parts.push(CATEGORY_LABELS[f.category] || f.category);
        if (f.min || f.max) parts.push((f.min || '0') + ' – ' + (f.max || '∞') + ' ₺');
        if (f.sort) parts.push(SORT_LABELS[f.sort] || f.sort);
        return parts.join(', ');
    }

    function initFilters() {
        var form = document.getElementById('filter-form');
        if (!form) return;

        form.querySelectorAll('#category option').forEach(function (o) { CATEGORY_LABELS[o.value] = o.textContent; });
        form.querySelectorAll('#sort option').forEach(function (o) { SORT_LABELS[o.value] = o.textContent; });

        var params = new URLSearchParams(window.location.search);
        var current = readFilterFromUrl();

        if (params.has('reset')) {
            store(FILTER_KEY, null);
        } else if (Object.keys(current).length) {
            // URL'de filtre varsa (form ya da menü linki) son filtre olarak kaydet.
            store(FILTER_KEY, current);
        } else {
            // Filtresiz açıldıysa son filtreyi hatırlat.
            var saved = load(FILTER_KEY, null);
            if (saved && typeof saved === 'object' && Object.keys(saved).length) {
                var box = document.getElementById('last-filter');
                document.getElementById('last-filter-text').textContent = describeFilter(saved);
                document.getElementById('last-filter-apply').href = 'index.php?' + new URLSearchParams(saved).toString();
                document.getElementById('last-filter-clear').addEventListener('click', function () {
                    store(FILTER_KEY, null);
                    box.hidden = true;
                });
                box.hidden = false;
            }
        }

        // Kategori ve sıralama değişince formu hemen gönder.
        ['category', 'sort'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.addEventListener('change', function () { form.requestSubmit ? form.requestSubmit() : form.submit(); });
        });

        // Boş alanları URL'ye ekleme.
        form.addEventListener('submit', function () {
            form.querySelectorAll('input, select').forEach(function (el) {
                if (el.name && el.value.trim() === '') el.disabled = true;
            });
        });
    }

    // ---------------- Yönetim paneli: silme onayı ----------------
    document.addEventListener('submit', function (ev) {
        var msg = ev.target.getAttribute('data-confirm');
        if (msg && !confirm(msg)) ev.preventDefault();
    });

    // ---------------- Tema: mobil menü, kaydırma çubuğu, başlık açılışı ----------------
    function initMenu() {
        var btn = document.getElementById('menu-toggle');
        var nav = document.getElementById('main-nav');
        if (!btn || !nav) return;
        btn.addEventListener('click', function () {
            var open = !nav.classList.contains('open');
            nav.classList.toggle('open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    function initScrollProgress() {
        var bar = document.getElementById('scroll-progress');
        if (!bar) return;
        var raf = 0;
        function update() {
            raf = 0;
            var max = document.documentElement.scrollHeight - window.innerHeight;
            bar.style.setProperty('--p', max > 0 ? String(Math.min(1, window.scrollY / max)) : '0');
        }
        function onScroll() { if (!raf) raf = requestAnimationFrame(update); }
        update();
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll);
    }

    function initReveal() {
        if (!('IntersectionObserver' in window)) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        var titles = document.querySelectorAll('h2.title');
        if (!titles.length) return;
        document.documentElement.classList.add('reveal-ready');
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) {
                    en.target.setAttribute('data-in', '1');
                    io.unobserve(en.target);
                }
            });
        }, { rootMargin: '0px 0px -15% 0px' });
        titles.forEach(function (t) { io.observe(t); });
    }

    // Cam kartlar imlecin altında aydınlanır (CSS .card::after --mx / --my okur).
    function initSpotlight() {
        if (!window.matchMedia('(hover: hover)').matches) return;
        document.addEventListener('pointermove', function (ev) {
            var card = ev.target.closest && ev.target.closest('.card');
            if (!card) return;
            var r = card.getBoundingClientRect();
            card.style.setProperty('--mx', (ev.clientX - r.left) + 'px');
            card.style.setProperty('--my', (ev.clientY - r.top) + 'px');
        }, { passive: true });
    }

    initMenu();
    initScrollProgress();
    initReveal();
    initSpotlight();

    // Geri tuşuyla dönüldüğünde (bfcache) devre dışı kalan alanları aç, favorileri tazele.
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('#filter-form [disabled]').forEach(function (el) { el.disabled = false; });
        paintFavButtons();
        renderFavoritesPage();
    });

    paintFavButtons();
    renderFavoritesPage();
    initFilters();
})();
