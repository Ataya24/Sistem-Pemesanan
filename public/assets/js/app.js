/* ============================================================
   TEKNOPRO · APP BEHAVIOUR
   Progressive enhancement only — every page works without JS.
   Replaces the browser alert()/confirm() dialogs (PRD B6).
   ============================================================ */
(function () {
    'use strict';

    /* ---------- helpers ---------- */
    function qs(sel, root) { return (root || document).querySelector(sel); }
    function qsa(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
    function reducedMotion() {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    /* ---------- top hairline navigation progress bar ---------- */
    var navBar = null;
    var navTimer = null;

    function getNavBar() {
        if (navBar) { return navBar; }
        navBar = document.createElement('div');
        navBar.className = 'nav-progress';
        navBar.setAttribute('aria-hidden', 'true');
        document.body.appendChild(navBar);
        return navBar;
    }

    function startNavProgress() {
        if (reducedMotion()) { return; }
        var bar = getNavBar();
        clearTimeout(navTimer);
        bar.classList.add('is-active');
        bar.style.transform = 'scaleX(0.18)';
        requestAnimationFrame(function () {
            bar.style.transform = 'scaleX(0.72)';
        });
        navTimer = setTimeout(function () {
            bar.style.transform = 'scaleX(0.9)';
        }, 450);
    }

    function resetNavProgress() {
        clearTimeout(navTimer);
        if (!navBar) { return; }
        navBar.classList.remove('is-active');
        navBar.style.transform = 'scaleX(0)';
    }

    function initSeamlessNavigation() {
        var page = qs('.page') || qs('.auth__card');
        if (page && !reducedMotion()) {
            page.classList.add('is-entering');
            setTimeout(function () { page.classList.remove('is-entering'); }, 220);
        }

        document.addEventListener('click', function (e) {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
            var link = e.target.closest('a[href]');
            if (!link) { return; }
            if (link.target && link.target !== '_self') { return; }
            if (link.hasAttribute('download') || link.hasAttribute('data-confirm') || link.hasAttribute('data-no-progress')) { return; }
            var href = link.getAttribute('href') || '';
            if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0 || href.indexOf('mailto:') === 0) { return; }
            try {
                var url = new URL(link.href, window.location.href);
                if (url.origin !== window.location.origin) { return; }
                if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) { return; }
            } catch (err) { return; }
            startNavProgress();
        });

        window.addEventListener('pageshow', function () {
            resetNavProgress();
            qsa('button[data-tp-loading="1"]').forEach(function (btn) {
                btn.disabled = false;
                btn.removeAttribute('data-tp-loading');
                if (btn.dataset.originalHtml) {
                    btn.innerHTML = btn.dataset.originalHtml;
                }
            });
        });
    }

    /* ---------- subtle submit loading feedback ---------- */
    function initSubmitFeedback() {
        document.addEventListener('submit', function (e) {
            if (e.defaultPrevented) { return; }
            var form = e.target;
            if (!form || form.hasAttribute('data-no-loading')) { return; }
            var method = (form.getAttribute('method') || 'get').toLowerCase();
            if (method === 'get') {
                startNavProgress();
                return;
            }
            startNavProgress();
            var btn = (e.submitter && e.submitter.matches('button[type="submit"]:not([data-no-loading])'))
                ? e.submitter
                : qs('button[type="submit"]:not([data-no-loading])', form);
            if (btn && !btn.disabled) {
                btn.dataset.tpLoading = '1';
                btn.dataset.originalHtml = btn.innerHTML;
                btn.disabled = true;
            }
        });
    }

    /* ---------- toasts ---------- */
    var toastStack = qs('#toastStack');

    function removeSmoothly(el) {
        if (!el || !el.parentNode) { return; }
        if (reducedMotion()) { el.remove(); return; }
        el.classList.add('is-leaving');
        var anims = typeof el.getAnimations === 'function' ? el.getAnimations() : [];
        if (anims.length > 0 && window.Promise) {
            Promise.race([
                Promise.all(anims.map(function (a) { return a.finished.catch(function () {}); })),
                new Promise(function (r) { setTimeout(r, 220); })
            ]).then(function () { el.remove(); });
        } else {
            setTimeout(function () { el.remove(); }, 180);
        }
    }

    function toast(message, tone) {
        if (!toastStack) { return; }
        var el = document.createElement('div');
        el.className = 'toast toast--' + (tone || 'info');
        el.setAttribute('role', 'status');
        el.innerHTML = '<svg class="toast__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
            + 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            + (tone === 'danger' ? '<path d="M18 6 6 18M6 6l12 12"/>' : '<path d="M5 12.5 10 17.5 19 7"/>')
            + '</svg><span></span>';
        el.querySelector('span').textContent = message;
        toastStack.appendChild(el);
        setTimeout(function () { removeSmoothly(el); }, 4200);
    }
    window.TP_toast = toast;

    /* ---------- flash messages ---------- */
    function initFlash() {
        qsa('[data-flash]').forEach(function (el) {
            var close = qs('[data-dismiss]', el);
            function dismiss() {
                el.style.transition = 'opacity .18s, transform .18s';
                el.style.opacity = '0';
                el.style.transform = 'translateY(-4px)';
                setTimeout(function () { el.remove(); }, 200);
            }
            if (close) { close.addEventListener('click', dismiss); }
            setTimeout(dismiss, 8000);
        });
    }

    /* ---------- sidebar (mobile drawer) ---------- */
    function initSidebar() {
        var sidebar = qs('#sidebar');
        var scrim = qs('.scrim');
        if (!sidebar) { return; }

        function open() {
            sidebar.classList.add('is-open');
            if (scrim) { scrim.classList.add('is-open'); }
            document.body.style.overflow = 'hidden';
        }
        function close() {
            sidebar.classList.remove('is-open');
            if (scrim) { scrim.classList.remove('is-open'); }
            document.body.style.overflow = '';
        }

        qsa('[data-sidebar-toggle]').forEach(function (b) { b.addEventListener('click', open); });
        qsa('[data-sidebar-close]').forEach(function (b) { b.addEventListener('click', close); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });
    }

    /* ---------- generic dropdowns (bell, profile, "..." menus) ---------- */
    function initDropdowns() {
        var groups = [
            { root: '[data-bell]', trigger: '[data-bell-trigger]', cls: 'is-open' },
            { root: '[data-profile]', trigger: '[data-profile-trigger]', cls: 'is-open' },
            { root: '[data-menu]', trigger: '.menu__trigger', cls: 'is-open' }
        ];

        function positionMenu(root) {
            var trigger = qs('.menu__trigger', root);
            var panel = qs('.menu__panel', root);
            if (!trigger || !panel) { return; }

            /* The panel is still display:none at this point (it is revealed by the
               `is-open` class on the root), so measuring it here would return a
               0x0 box and place it nowhere. Float it first, then measure. */
            panel.classList.add('is-floating');

            var triggerRect = trigger.getBoundingClientRect();
            var panelRect = panel.getBoundingClientRect();
            var width = panelRect.width;
            var height = panelRect.height;

            /* right-align the panel with the trigger, then keep it on screen */
            var left = triggerRect.right - width;
            left = Math.max(8, Math.min(left, window.innerWidth - width - 8));

            var top = triggerRect.bottom + 6;
            /* flip above the trigger when there is not enough room below */
            if (top + height > window.innerHeight - 8 && triggerRect.top - height - 6 >= 8) {
                top = triggerRect.top - height - 6;
            }
            top = Math.max(8, Math.min(top, window.innerHeight - height - 8));

            panel.style.left = left + 'px';
            panel.style.top = top + 'px';
        }

        function resetMenu(root) {
            var panel = qs('.menu__panel', root);
            if (!panel) { return; }
            panel.classList.remove('is-floating');
            panel.style.left = '';
            panel.style.top = '';
        }

        function closeAll(except) {
            groups.forEach(function (g) {
                qsa(g.root).forEach(function (root) {
                    if (root === except) { return; }
                    root.classList.remove(g.cls);
                    if (g.root === '[data-menu]') { resetMenu(root); }
                    var t = qs(g.trigger, root);
                    if (t) { t.setAttribute('aria-expanded', 'false'); }
                });
            });
        }

        groups.forEach(function (g) {
            qsa(g.root).forEach(function (root) {
                var trigger = qs(g.trigger, root);
                if (!trigger) { return; }
                trigger.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var willOpen = !root.classList.contains(g.cls);
                    closeAll(root);
                    root.classList.toggle(g.cls, willOpen);
                    trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                    if (willOpen && g.root === '[data-menu]') { positionMenu(root); }
                });
            });
        });

        document.addEventListener('click', function () { closeAll(null); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { closeAll(null); }
        });
        /* A floating menu is fixed-positioned, so it would drift away from its
           trigger while the page or the table scrolls. Close floating row menus
           on external scroll, but never close dropdowns when scrolling inside them. */
        window.addEventListener('scroll', function (e) {
            if (e.target && e.target.closest && e.target.closest('.notif-panel, .profile__panel, .menu__panel')) {
                return;
            }
            qsa('[data-menu]').forEach(function (root) {
                root.classList.remove('is-open');
                resetMenu(root);
                var t = qs('.menu__trigger', root);
                if (t) { t.setAttribute('aria-expanded', 'false'); }
            });
        }, true);
        window.addEventListener('resize', function () { closeAll(null); });
        qsa('.menu__panel, .notif-panel, .profile__panel').forEach(function (p) {
            p.addEventListener('click', function (e) { e.stopPropagation(); });
        });
    }

    /* ---------- confirm modal (replaces confirm()) ---------- */
    function initConfirm() {
        var modal = qs('#confirmModal');
        if (!modal) { return; }

        var titleEl = qs('#confirmTitle');
        var textEl = qs('#confirmText');
        var okBtn = qs('[data-modal-confirm]');
        var pending = null;
        var lastTrigger = null;
        var closeTimer = null;

        function open(message, opts) {
            opts = opts || {};
            clearTimeout(closeTimer);
            lastTrigger = document.activeElement;
            if (titleEl) { titleEl.textContent = opts.title || 'Konfirmasi'; }
            if (textEl) { textEl.textContent = message; }
            if (okBtn) {
                okBtn.textContent = opts.ok || 'Ya, lanjutkan';
                okBtn.className = 'btn ' + (opts.tone === 'danger' ? 'btn--danger' : 'btn--primary');
            }
            modal.classList.remove('is-closing');
            modal.classList.add('is-open');
            if (typeof opts.onConfirm === 'function') {
                pending = opts.onConfirm;
            }
            if (okBtn) { okBtn.focus(); }
        }
        function close() {
            pending = null;
            if (reducedMotion()) {
                modal.classList.remove('is-open', 'is-closing');
                if (lastTrigger && typeof lastTrigger.focus === 'function') { lastTrigger.focus(); }
                return;
            }
            modal.classList.add('is-closing');
            clearTimeout(closeTimer);
            closeTimer = setTimeout(function () {
                modal.classList.remove('is-open', 'is-closing');
                if (lastTrigger && typeof lastTrigger.focus === 'function') { lastTrigger.focus(); }
            }, 180);
        }

        qsa('[data-modal-cancel]').forEach(function (b) { b.addEventListener('click', close); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) { close(); }
        });
        if (okBtn) {
            okBtn.addEventListener('click', function () {
                var action = pending;
                close();
                if (action) { action(); }
            });
        }

        window.TP_confirm = open;

        // Forms/links carrying data-confirm route through the modal.
        document.addEventListener('click', function (e) {
            var el = e.target.closest('[data-confirm]');
            if (!el) { return; }
            e.preventDefault();
            var message = el.getAttribute('data-confirm');
            var danger = el.classList.contains('is-danger') || el.dataset.tone === 'danger';
            if (el.tagName === 'FORM') {
                open(message, { tone: 'danger', ok: 'Ya, hapus' });
                pending = function () { el.removeAttribute('data-confirm'); el.submit(); };
            } else if (el.tagName === 'A') {
                var target = el.getAttribute('target');
                open(message, { tone: danger ? 'danger' : 'primary', ok: el.dataset.ok || 'Lanjutkan' });
                pending = function () {
                    if (target) { window.open(el.href, target); } else { window.location.href = el.href; }
                };
            } else {
                open(message, { tone: danger ? 'danger' : 'primary' });
                pending = function () { el.removeAttribute('data-confirm'); el.click(); };
            }
        });

        // Submit-guard on forms (so pressing Enter in a field also asks).
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (form && form.hasAttribute('data-confirm') && !form.dataset.confirmed) {
                e.preventDefault();
                var message = form.getAttribute('data-confirm');
                open(message, { tone: 'danger', ok: 'Ya, hapus' });
                pending = function () { form.dataset.confirmed = '1'; form.submit(); };
            }
        });
    }

    /* ---------- password visibility toggle ---------- */
    function initPasswordToggles() {
        qsa('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = qs('#' + btn.getAttribute('data-toggle-password'));
                if (!input) { return; }
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                btn.innerHTML = show
                    ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px"><path d="M3 3l18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M6.7 6.9C4.4 8.3 2.5 12 2.5 12s3.5 5.5 9.5 5.5c1.5 0 2.8-.35 4-1"/><path d="M17.6 15.2c1.5-1.1 2.6-2.5 3.4-3.2 0 0-3.5-5.5-9.5-5.5-.7 0-1.4.08-2 .24"/></svg>'
                    : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" style="width:18px;height:18px"><path d="M2.5 12S6 6.5 12 6.5S21.5 12 21.5 12S18 17.5 12 17.5S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/></svg>';
            });
        });
    }

    /* ---------- password strength meter ---------- */
    function scorePassword(value) {
        var score = 0;
        if (!value) { return 0; }
        if (value.length >= 8) { score++; }
        if (value.length >= 12) { score++; }
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) { score++; }
        if (/\d/.test(value) && /[^A-Za-z0-9]/.test(value)) { score++; }
        return Math.min(score, 4);
    }

    function initPasswordMeter() {
        qsa('[data-pw-meter]').forEach(function (input) {
            var target = qs('#' + input.getAttribute('data-pw-meter'));
            if (!target) { return; }
            var bars = qsa('.pw-meter__bar', target);
            var label = qs('.pw-meter__label', target);
            var words = ['Sangat lemah', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'];

            function update() {
                var score = scorePassword(input.value);
                var tone = score <= 1 ? 'weak' : (score === 2 ? 'fair' : (score === 3 ? 'good' : 'strong'));
                bars.forEach(function (bar, i) {
                    bar.className = 'pw-meter__bar' + (i < score ? ' is-on-' + tone : '');
                });
                if (label) { label.textContent = input.value ? words[score] : 'Gunakan minimal 8 karakter, kombinasi huruf dan angka.'; }
            }
            input.addEventListener('input', update);
            update();
        });
    }

    /* ---------- number inputs: live formatting of currency fields ---------- */
    function initCurrencyInputs() {
        qsa('[data-currency]').forEach(function (input) {
            function format() {
                var raw = input.value.replace(/[^\d]/g, '');
                input.value = raw ? Number(raw).toLocaleString('id-ID') : '';
            }
            input.addEventListener('input', format);
            format();
        });
    }

    /* ---------- copy to clipboard ---------- */
    function initCopy() {
        qsa('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var text = btn.getAttribute('data-copy');
                if (!text) { return; }
                var done = function () { toast('Disalin ke clipboard.', 'success'); };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(done, function () {});
                } else {
                    var t = document.createElement('textarea');
                    t.value = text;
                    document.body.appendChild(t);
                    t.select();
                    try { document.execCommand('copy'); done(); } catch (err) {}
                    t.remove();
                }
            });
        });
    }

    /* ---------- dropzone file inputs ---------- */
    function initDropzones() {
        qsa('[data-dropzone]').forEach(function (zone) {
            var input = qs('input[type=file]', zone);
            var nameEl = qs('.dropzone__file', zone);
            if (!input) { return; }

            input.addEventListener('click', function (e) { e.stopPropagation(); });
            zone.addEventListener('click', function (e) {
                if (e.target !== input) { input.click(); }
            });
            ['dragenter', 'dragover'].forEach(function (evt) {
                zone.addEventListener(evt, function (e) { e.preventDefault(); zone.classList.add('is-drag'); });
            });
            ['dragleave', 'drop'].forEach(function (evt) {
                zone.addEventListener(evt, function (e) { e.preventDefault(); zone.classList.remove('is-drag'); });
            });
            zone.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    input.dispatchEvent(new Event('change'));
                }
            });
            input.addEventListener('change', function () {
                if (!nameEl) { return; }
                var f = input.files && input.files[0];
                if (!f) { nameEl.textContent = ''; return; }
                var max = parseInt(input.getAttribute('data-max-bytes') || '0', 10);
                if (max && f.size > max) {
                    nameEl.textContent = 'Ukuran file melebihi batas.';
                    nameEl.style.color = 'var(--danger)';
                    input.value = '';
                    return;
                }
                nameEl.style.color = '';
                nameEl.textContent = f.name + ' · ' + (f.size / 1024).toFixed(0) + ' KB';
            });
        });
    }

    /* ---------- tabs ---------- */
    function initTabs() {
        qsa('[data-tabs]').forEach(function (group) {
            var tabs = qsa('[data-tab]', group);
            var panels = qsa('[data-tab-panel]', group.parentNode);

            function activate(name, push) {
                tabs.forEach(function (t) {
                    var on = t.getAttribute('data-tab') === name;
                    t.classList.toggle('is-active', on);
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                panels.forEach(function (p) {
                    p.hidden = p.getAttribute('data-tab-panel') !== name;
                });
                if (push && history.replaceState) {
                    history.replaceState(null, '', '#' + name);
                }
            }

            tabs.forEach(function (t) {
                t.addEventListener('click', function () { activate(t.getAttribute('data-tab'), true); });
            });

            var initial = (location.hash || '').replace('#', '');
            var valid = tabs.some(function (t) { return t.getAttribute('data-tab') === initial; });
            activate(valid ? initial : tabs[0] && tabs[0].getAttribute('data-tab'), false);
        });
    }

    /* ---------- auto-submit filter selects ---------- */
    function initAutoSubmit() {
        qsa('[data-autosubmit]').forEach(function (el) {
            el.addEventListener('change', function () {
                if (el.form) { el.form.submit(); }
            });
        });
    }

    /* ---------- calm enterprise load (IBM Motion 1: no decorative reveal) ---------- */
    function initReveal() {
        /* Intentionally instant: hover/focus transitions handle micro-feedback. */
    }

    document.addEventListener('DOMContentLoaded', function () {
        initSeamlessNavigation();
        initSubmitFeedback();
        initFlash();
        initSidebar();
        initDropdowns();
        initConfirm();
        initPasswordToggles();
        initPasswordMeter();
        initCurrencyInputs();
        initCopy();
        initDropzones();
        initTabs();
        initAutoSubmit();
        initReveal();
    });
})();
