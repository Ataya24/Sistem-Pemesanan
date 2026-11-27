/* ============================================================
   TEKNOPRO · PROJECT FORM
   Item table, live money summary (DPP / PPN / total — B4 & B5)
   and the customer autocomplete used by add_project / edit_project.
   Progressive enhancement: the page still submits correctly without JS.
   ============================================================ */
(function () {
    'use strict';

    function qs(sel, root) { return (root || document).querySelector(sel); }
    function qsa(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

    function num(value) {
        var raw = String(value == null ? '' : value).replace(/[^\d.,-]/g, '');
        // Indonesian format: "." thousands, "," decimals.
        raw = raw.replace(/\./g, '').replace(',', '.');
        var n = parseFloat(raw);
        return isNaN(n) ? 0 : n;
    }

    function rp(n) {
        return 'Rp ' + (Math.round(n * 100) / 100).toLocaleString('id-ID', {
            minimumFractionDigits: 0, maximumFractionDigits: 2
        });
    }

    var tbody;
    var rateInput;
    var tplIndex = 0;

    /* ---------- item rows ---------- */
    function rowTemplate() {
        var tpl = qs('#itemRowTemplate');
        if (!tpl) { return null; }
        var html = tpl.innerHTML.replace(/__IDX__/g, String(tplIndex++));
        var wrap = document.createElement('tbody');
        wrap.innerHTML = html;
        return wrap.firstElementChild;
    }

    function recountRows() {
        if (!tbody) { return; }
        qsa('tr', tbody).forEach(function (row, i) {
            var cell = qs('[data-row-no]', row);
            if (cell) { cell.textContent = String(i + 1); }
        });
    }

    function bindRow(row) {
        var qty = qs('[data-item-qty]', row);
        var price = qs('[data-item-price]', row);
        var amount = qs('[data-item-amount]', row);
        var remove = qs('[data-item-remove]', row);

        function recalc() {
            var total = num(qty && qty.value) * num(price && price.value);
            if (amount) {
                var formatted = total ? total.toLocaleString('id-ID') : '0';
                if ('value' in amount && (amount.tagName === 'INPUT' || amount.tagName === 'TEXTAREA')) {
                    amount.value = formatted;
                } else {
                    amount.textContent = formatted;
                }
            }
            row.setAttribute('data-amount', String(total));
            recalcSummary();
        }

        [qty, price].forEach(function (el) {
            if (!el) { return; }
            el.addEventListener('input', recalc);
            el.addEventListener('change', recalc);
        });

        if (remove) {
            remove.addEventListener('click', function () {
                var ask = 'Hapus baris item ini?';
                var doIt = function () {
                    row.remove();
                    recountRows();
                    if (!qsa('tr', tbody).length) { addRow(); }
                    recalcSummary();
                };
                if (typeof window.TP_confirm === 'function') {
                    window.TP_confirm(ask, {
                        title: 'Hapus item', tone: 'danger', ok: 'Ya, hapus',
                        onConfirm: doIt
                    });
                } else {
                    doIt();
                }
            });
        }

        recalc();
    }

    function addRow() {
        var row = rowTemplate();
        if (!row || !tbody) { return; }
        tbody.appendChild(row);
        bindRow(row);
        recountRows();
        var first = qs('input[type=text]', row);
        if (first) { first.focus(); }
    }

    /* ---------- money summary (B4 + B5) ---------- */
    function recalcSummary() {
        if (!tbody) { return; }

        // Sum the parts. The API value wins when present, because the
        // server acknowledges with the stored figure after a round trip.
        var subtotal = 0;
        qsa('tr', tbody).forEach(function (row) {
            subtotal += parseFloat(row.getAttribute('data-amount') || '0') || 0;
        });

        var parsedRate = rateInput ? parseFloat(String(rateInput.value || '').replace(',', '.')) : NaN;
        var rate = isNaN(parsedRate) ? 11 : parsedRate;

        var ppn = Math.round(subtotal * rate) / 100;
        var total = Math.round((subtotal + ppn) * 100) / 100;
        var dp = Math.round(total * 0.9 * 100) / 100;
        var settlement = Math.round((total - dp) * 100) / 100;

        setText('[data-sum-subtotal]', rp(subtotal));
        setText('[data-sum-rate]', rate);
        setText('[data-sum-ppn]', rp(ppn));
        setText('[data-sum-total]', rp(total));
        setText('[data-sum-dp]', rp(dp));
        setText('[data-sum-settlement]', rp(settlement));

        var hidden = qs('#itemsPayload');
        if (hidden) {
            var payload = [];
            qsa('tr', tbody).forEach(function (row) {
                var name = qs('[data-item-name]', row);
                var qty = qs('[data-item-qty]', row);
                var unit = qs('[data-item-unit]', row);
                var price = qs('[data-item-price]', row);
                if (!name || !name.value.trim()) { return; }
                payload.push({
                    part_name: name.value.trim(),
                    quantity: num(qty && qty.value) || 1,
                    unit: (unit && unit.value.trim()) || 'PCS',
                    unit_price: num(price && price.value)
                });
            });
            hidden.value = JSON.stringify(payload);
        }
    }

    function setText(sel, value) {
        qsa(sel).forEach(function (el) { el.textContent = value; });
    }

    /* ---------- customer autocomplete ---------- */
    function initCustomerPicker() {
        var box = qs('[data-customer-picker]');
        if (!box) { return; }

        var input = qs('input[type=text]', box);
        var hidden = qs('input[type=hidden]', box);
        var list = qs('.ac__list', box);
        var source = [];
        try {
            source = JSON.parse(qs('[data-customer-source]').textContent || '[]');
        } catch (err) { source = []; }

        if (!input || !list) { return; }

        var active = -1;

        function render(matches) {
            list.innerHTML = '';
            if (!matches.length) {
                list.hidden = true;
                return;
            }
            matches.forEach(function (c, i) {
                var item = document.createElement('button');
                item.type = 'button';
                item.className = 'ac__item' + (i === active ? ' is-active' : '');
                item.innerHTML = '<span class="ac__name"></span><span class="ac__meta"></span>';
                qs('.ac__name', item).textContent = c.name;
                qs('.ac__meta', item).textContent = c.meta || '';
                item.addEventListener('click', function () { pick(c); });
                list.appendChild(item);
            });
            list.hidden = false;
        }

        function matchesFor(query) {
            var q = query.trim().toLowerCase();
            if (!q) { return source.slice(0, 8); }
            return source.filter(function (c) {
                return (c.name || '').toLowerCase().indexOf(q) !== -1
                    || (c.code || '').toLowerCase().indexOf(q) !== -1;
            }).slice(0, 8);
        }

        function pick(c) {
            input.value = c.name + (c.code ? ' · ' + c.code : '');
            hidden.value = c.id;
            list.hidden = true;
            var note = qs('[data-customer-note]', box);
            if (note) {
                note.textContent = c.meta || '';
                note.hidden = !c.meta;
            }
        }

        input.addEventListener('focus', function () {
            if (hidden.value) { return; }
            render(matchesFor(input.value));
        });
        input.addEventListener('input', function () {
            hidden.value = '';
            active = -1;
            render(matchesFor(input.value));
        });
        input.addEventListener('keydown', function (e) {
            var items = qsa('.ac__item', list);
            if (!items.length || list.hidden) { return; }
            if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, items.length - 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); }
            else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); items[active].click(); return; }
            else if (e.key === 'Escape') { list.hidden = true; return; }
            else { return; }
            items.forEach(function (it, i) { it.classList.toggle('is-active', i === active); });
        });

        document.addEventListener('click', function (e) {
            if (!box.contains(e.target)) { list.hidden = true; }
        });
    }

    /* ---------- boot ---------- */
    document.addEventListener('DOMContentLoaded', function () {
        tbody = qs('#itemsBody');
        rateInput = qs('#ppn_rate');

        if (tbody) {
            qsa('tr', tbody).forEach(bindRow);
            recountRows();

            var addBtn = qs('[data-item-add]');
            if (addBtn) { addBtn.addEventListener('click', function () { addRow(); }); }

            if (rateInput) {
                rateInput.addEventListener('input', recalcSummary);
                rateInput.addEventListener('change', recalcSummary);
            }

            var form = tbody.closest('form');
            if (form) {
                form.addEventListener('submit', function (e) {
                    recalcSummary();
                    var payload = qs('#itemsPayload');
                    var parsed = [];
                    try { parsed = JSON.parse((payload && payload.value) || '[]'); } catch (err) { parsed = []; }
                    if (!parsed.length) {
                        e.preventDefault();
                        if (typeof window.TP_toast === 'function') {
                            window.TP_toast('Tambahkan minimal satu item sebelum menyimpan.', 'danger');
                        }
                    }
                });
            }

            recalcSummary();
        }

        initCustomerPicker();
    });
})();
