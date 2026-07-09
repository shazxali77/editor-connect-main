// ============================================================
// EditorConnect — Main JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    // ── Auto-dismiss alerts after 5 seconds ──
    document.querySelectorAll('.alert.fade.show').forEach(function (el) {
        setTimeout(function () {
            var bsAlert = bootstrap.Alert.getOrCreateInstance(el);
            if (bsAlert) bsAlert.close();
        }, 5000);
    });

    // ── Role selector on register page ──
    const roleCards = document.querySelectorAll('.role-card');
    const roleInput = document.getElementById('role-input');
    roleCards.forEach(function (card) {
        card.addEventListener('click', function () {
            roleCards.forEach(c => c.classList.remove('selected'));
            card.classList.add('selected');
            if (roleInput) roleInput.value = card.dataset.role;
        });
    });

    // ── AJAX Editor Search ──
    const searchForm = document.getElementById('editor-search-form');
    if (searchForm) {
        const searchInput  = document.getElementById('search-query');
        const skillFilter  = document.getElementById('filter-skill');
        const expFilter    = document.getElementById('filter-exp');
        const resultsDiv   = document.getElementById('search-results');
        const loadingDiv   = document.getElementById('ajax-loading');

        let debounceTimer;

        function doSearch() {
            const query = searchInput ? searchInput.value : '';
            const skill = skillFilter ? skillFilter.value : '';
            const exp   = expFilter   ? expFilter.value   : '';

            if (loadingDiv) loadingDiv.style.display = 'block';
            if (resultsDiv) resultsDiv.style.opacity = '0.4';

            const params = new URLSearchParams({ q: query, skill: skill, exp: exp });

            fetch('ajax/search_editors.php?' + params.toString())
                .then(r => r.text())
                .then(html => {
                    if (resultsDiv) {
                        resultsDiv.innerHTML = html;
                        resultsDiv.style.opacity = '1';
                    }
                    if (loadingDiv) loadingDiv.style.display = 'none';
                })
                .catch(() => {
                    if (loadingDiv) loadingDiv.style.display = 'none';
                    if (resultsDiv) resultsDiv.style.opacity = '1';
                });
        }

        // Live search with debounce
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(doSearch, 400);
            });
        }
        if (skillFilter) skillFilter.addEventListener('change', doSearch);
        if (expFilter)   expFilter.addEventListener('change', doSearch);

        // Prevent default form submission
        searchForm.addEventListener('submit', function (e) {
            e.preventDefault();
            doSearch();
        });
    }

    // ── Portfolio image preview ──
    const portfolioFileInput = document.getElementById('portfolio-file');
    const portfolioPreview   = document.getElementById('portfolio-preview');
    if (portfolioFileInput && portfolioPreview) {
        portfolioFileInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = e => {
                    portfolioPreview.src  = e.target.result;
                    portfolioPreview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // ── Avatar preview ──
    const avatarInput   = document.getElementById('avatar-input');
    const avatarPreview = document.getElementById('avatar-preview');
    if (avatarInput && avatarPreview) {
        avatarInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = e => { avatarPreview.src = e.target.result; };
                reader.readAsDataURL(file);
            }
        });
    }

    // ── Confirm delete dialogs ──
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const msg = el.dataset.confirm || 'Are you sure you want to delete this?';
            if (!confirm(msg)) e.preventDefault();
        });
    });

    // ── Star rating widget ──
    const starContainers = document.querySelectorAll('.star-input');
    starContainers.forEach(function (container) {
        const stars = container.querySelectorAll('[data-star]');
        const input = container.querySelector('input[type="hidden"]');
        stars.forEach(function (star, idx) {
            star.addEventListener('mouseenter', () => highlightStars(stars, idx));
            star.addEventListener('mouseleave', () => setStars(stars, input ? parseInt(input.value) || 0 : 0));
            star.addEventListener('click', () => {
                if (input) input.value = idx + 1;
                setStars(stars, idx + 1);
            });
        });
    });

    function highlightStars(stars, upTo) {
        stars.forEach((s, i) => s.style.color = i <= upTo ? '#f5a623' : '#333');
    }
    function setStars(stars, count) {
        stars.forEach((s, i) => s.style.color = i < count ? '#f5a623' : '#333');
    }

    // ── Tooltip init ──
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el);
    });

    // ── Smooth scroll for anchor links ──
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
});
