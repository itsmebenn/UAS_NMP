(function () {
    'use strict';

    // Theme toggle with localStorage persistence
    var themeBtn = document.getElementById('themeToggleBtn');
    function syncThemeButton() {
        var current = document.documentElement.getAttribute('data-theme') || 'light';
        if (themeBtn) {
            themeBtn.setAttribute('aria-pressed', current === 'dark' ? 'true' : 'false');
            themeBtn.setAttribute('title', current === 'dark' ? 'Beralih ke tema terang' : 'Beralih ke tema gelap');
        }
    }
    syncThemeButton();

    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var current = document.documentElement.getAttribute('data-theme') || 'light';
            var next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            try {
                localStorage.setItem('omnishelf_theme', next);
            } catch (err) {}
            syncThemeButton();
        });
    }

    // Dismissible flash alerts
    document.querySelectorAll('[data-dismiss-alert]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var alertEl = btn.closest('.alert');
            if (alertEl) {
                alertEl.remove();
            }
        });
    });

    // Accessible mobile drawer
    var mobileMenuBtn = document.getElementById('mobileMenuBtn');
    var mobileDrawer = document.getElementById('mobileDrawer');
    function setDrawerOpen(open) {
        if (!mobileDrawer || !mobileMenuBtn) return;
        mobileDrawer.hidden = !open;
        mobileMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.style.overflow = open ? 'hidden' : '';
        if (open) {
            var closeBtn = mobileDrawer.querySelector('[data-close-drawer]');
            if (closeBtn) closeBtn.focus();
        } else {
            mobileMenuBtn.focus();
        }
    }

    if (mobileMenuBtn && mobileDrawer) {
        mobileMenuBtn.addEventListener('click', function () {
            setDrawerOpen(mobileDrawer.hidden);
        });
        mobileDrawer.querySelectorAll('[data-close-drawer]').forEach(function (el) {
            el.addEventListener('click', function () {
                setDrawerOpen(false);
            });
        });
    }

    // Generic accessible modals (open via data-open-modal="id", close via data-close-modal or Escape)
    var lastModalTrigger = null;
    function openModal(modalId, trigger) {
        var modal = document.getElementById(modalId);
        if (!modal) return;
        lastModalTrigger = trigger || document.activeElement;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        var firstInput = modal.querySelector('input:not([type="hidden"]), textarea, select, button');
        if (firstInput) firstInput.focus();
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.hidden = true;
        document.body.style.overflow = '';
        if (lastModalTrigger && typeof lastModalTrigger.focus === 'function') {
            lastModalTrigger.focus();
        }
    }

    document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var modalId = btn.getAttribute('data-open-modal');
            var modal = document.getElementById(modalId);
            if (!modal) return;

            // Populate dynamic fields from data-fill-* attributes when editing a row in a shared modal
            Array.prototype.forEach.call(btn.attributes, function (attr) {
                if (attr.name.indexOf('data-fill-') === 0) {
                    var fieldName = attr.name.slice('data-fill-'.length);
                    var target = modal.querySelector('[data-modal-field="' + fieldName + '"]');
                    if (target) {
                        if (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.tagName === 'SELECT') {
                            if (target.type === 'checkbox') {
                                target.checked = (attr.value === '1' || attr.value === 'true');
                            } else {
                                target.value = attr.value;
                            }
                        } else {
                            target.textContent = attr.value;
                        }
                    }
                }
            });

            openModal(modalId, btn);
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeModal(btn.closest('.modal-overlay'));
        });
    });

    document.querySelectorAll('.modal-overlay').forEach(function (overlay) {
        overlay.addEventListener('click', function (ev) {
            if (ev.target === overlay) {
                closeModal(overlay);
            }
        });
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Escape') return;
        if (mobileDrawer && !mobileDrawer.hidden) {
            setDrawerOpen(false);
            return;
        }
        var openOverlays = document.querySelectorAll('.modal-overlay:not([hidden])');
        if (openOverlays.length > 0) {
            closeModal(openOverlays[openOverlays.length - 1]);
        }
    });

    // Banner carousel on Explore page
    document.querySelectorAll('[data-carousel]').forEach(function (carousel) {
        var slides = carousel.querySelectorAll('.banner-slide');
        if (slides.length <= 1) return;
        var index = 0;

        function showSlide(nextIdx) {
            slides[index].classList.remove('is-active');
            index = (nextIdx + slides.length) % slides.length;
            slides[index].classList.add('is-active');
        }

        var prevBtn = carousel.querySelector('[data-carousel-prev]');
        var nextBtn = carousel.querySelector('[data-carousel-next]');
        if (prevBtn) prevBtn.addEventListener('click', function () { showSlide(index - 1); });
        if (nextBtn) nextBtn.addEventListener('click', function () { showSlide(index + 1); });

        carousel.addEventListener('keydown', function (ev) {
            if (ev.key === 'ArrowLeft') showSlide(index - 1);
            if (ev.key === 'ArrowRight') showSlide(index + 1);
        });
    });

    // Dynamic metadata fieldsets on Admin Media Add/Edit form
    var typeSelect = document.querySelector('[data-media-type-select]');
    function syncMetadataPanels() {
        if (!typeSelect) return;
        var val = typeSelect.value;
        document.querySelectorAll('[data-meta-panel]').forEach(function (panel) {
            panel.hidden = (panel.getAttribute('data-meta-panel') !== val);
        });
    }
    if (typeSelect) {
        syncMetadataPanels();
        typeSelect.addEventListener('change', syncMetadataPanels);
    }

    // Confirmation dialog on destructive forms + explicit loading state on form submission
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            var confirmMsg = form.getAttribute('data-confirm');
            if (confirmMsg && !window.confirm(confirmMsg)) {
                ev.preventDefault();
                return;
            }
            var submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.setAttribute('aria-busy', 'true');
                submitBtn.dataset.origText = submitBtn.textContent;
                submitBtn.textContent = 'Memproses...';
                submitBtn.disabled = true;
            }
        });
    });

    window.addEventListener('pageshow', function () {
        document.querySelectorAll('button[type="submit"][aria-busy="true"]').forEach(function (btn) {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            if (btn.dataset.origText) {
                btn.textContent = btn.dataset.origText;
            }
        });
    });
})();
