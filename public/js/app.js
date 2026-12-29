/* MAX HEALTH CARE — application scripts (vanilla JS, CSP-safe: no inline handlers) */
(function () {
    'use strict';

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const debounce = (fn, ms) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

    /* ---------------- Toasts ---------------- */
    function toast(message, type = 'success') {
        let box = $('#toastBox');
        if (!box) {
            box = document.createElement('div');
            box.id = 'toastBox';
            box.className = 'toast-container position-fixed top-0 end-0 p-3';
            document.body.appendChild(box);
        }
        const icons = { success: 'bi-check-circle-fill', danger: 'bi-exclamation-octagon-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
        const el = document.createElement('div');
        el.className = `toast align-items-center text-bg-${type === 'warning' ? 'warning' : type} border-0`;
        el.setAttribute('role', type === 'danger' ? 'alert' : 'status');
        el.setAttribute('aria-live', 'polite');
        el.innerHTML = `<div class="d-flex"><div class="toast-body"><i class="bi ${icons[type] || icons.info} me-2"></i>${esc(message)}</div>
            <button type="button" class="btn-close ${type === 'warning' ? '' : 'btn-close-white'} me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>`;
        box.appendChild(el);
        const t = new bootstrap.Toast(el, { delay: type === 'danger' ? 7000 : 3500 });
        el.addEventListener('hidden.bs.toast', () => el.remove());
        t.show();
    }
    window.mhcToast = toast;
    $$('[data-flash]').forEach((el) => toast(el.dataset.flash, el.dataset.type || 'success'));

    /* ---------------- JSON fetch helper ---------------- */
    async function api(url, method = 'GET', body = null) {
        const opts = { method, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf } };
        if (body !== null) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(body);
        }
        const res = await fetch(url, opts);
        let data = {};
        try { data = await res.json(); } catch (e) { /* non-JSON */ }
        if (res.status === 401 || res.status === 419) {
            toast(data.message || 'Your session has expired. Please sign in again.', 'danger');
            setTimeout(() => window.location.reload(), 1500);
            throw new Error('session');
        }
        if (!res.ok) {
            const msg = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Something went wrong. Please try again.');
            const err = new Error(msg);
            err.data = data;
            throw err;
        }
        return data;
    }
    window.mhcApi = api;

    /* ---------------- Page loader + double-submit protection ---------------- */
    const loader = document.createElement('div');
    loader.className = 'page-loader';
    document.body.appendChild(loader);
    document.addEventListener('submit', (e) => {
        const form = e.target;
        // Forms handled in the page (add to cart) never navigate: no page loader, no button swap here.
        if (e.defaultPrevented || form.dataset.ajax !== undefined || form.dataset.cartForm !== undefined || form.target === '_blank') return;
        if (form.dataset.submitting === '1') { e.preventDefault(); return; }
        form.dataset.submitting = '1';
        loader.classList.add('active');
        const btn = e.submitter || $('[type="submit"]', form);
        if (btn && form.method.toLowerCase() === 'post' && !btn.dataset.noSpinner) {
            btn.disabled = true;
            btn.dataset.originalHtml = btn.innerHTML;
            btn.innerHTML = `<span class="spinner-border me-1" aria-hidden="true"></span>${btn.textContent.trim()}`;
            if (btn.name) {
                const h = document.createElement('input');
                h.type = 'hidden'; h.name = btn.name; h.value = btn.value;
                form.appendChild(h);
            }
        }
        // Re-enable if the browser navigates back (bfcache)
        window.addEventListener('pageshow', () => {
            form.dataset.submitting = '';
            loader.classList.remove('active');
            if (btn && btn.dataset.originalHtml) { btn.disabled = false; btn.innerHTML = btn.dataset.originalHtml; }
        }, { once: true });
    });

    /* ---------------- Confirmation modal ---------------- */
    const confirmModalEl = $('#confirmModal');
    let pendingConfirm = null;
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!form.dataset.confirm || form.dataset.confirmed === '1' || !confirmModalEl) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        pendingConfirm = { form, submitter: e.submitter };
        $('#confirmModalTitle').textContent = form.dataset.confirmTitle || 'Please confirm';
        $('#confirmModalBody').textContent = form.dataset.confirm;
        const ok = $('#confirmModalOk');
        ok.className = 'btn ' + (form.dataset.confirmClass || 'btn-primary');
        ok.textContent = form.dataset.confirmButton || 'Confirm';
        bootstrap.Modal.getOrCreateInstance(confirmModalEl).show();
    }, true);
    $('#confirmModalOk')?.addEventListener('click', () => {
        if (!pendingConfirm) return;
        const { form, submitter } = pendingConfirm;
        form.dataset.confirmed = '1';
        bootstrap.Modal.getInstance(confirmModalEl).hide();
        if (form.requestSubmit) form.requestSubmit(submitter || undefined); else form.submit();
        setTimeout(() => { form.dataset.confirmed = ''; }, 500);
        pendingConfirm = null;
    });

    /* ---------------- Password visibility + generator ---------------- */
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-toggle-password]');
        if (!btn) return;
        const input = document.getElementById(btn.dataset.togglePassword);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        $('i', btn).className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-generate-password]');
        if (!btn) return;
        const input = document.getElementById(btn.dataset.generatePassword);
        const sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789', '@#$%&*!?'];
        const all = sets.join('');
        const rand = (n) => { const a = new Uint32Array(1); crypto.getRandomValues(a); return a[0] % n; };
        let pw = sets.map((s) => s[rand(s.length)]);
        while (pw.length < 12) pw.push(all[rand(all.length)]);
        for (let i = pw.length - 1; i > 0; i--) { const j = rand(i + 1); [pw[i], pw[j]] = [pw[j], pw[i]]; }
        input.value = pw.join('');
        input.type = 'text';
        input.dispatchEvent(new Event('input'));
    });
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-copy]');
        if (!btn) return;
        const input = document.getElementById(btn.dataset.copy);
        if (input && navigator.clipboard) navigator.clipboard.writeText(input.value).then(() => toast('Copied to clipboard.', 'info'));
    });

    /* ---------------- Admin sidebar ---------------- */
    $('[data-sidebar-toggle]')?.addEventListener('click', () => {
        if (window.innerWidth < 992) document.body.classList.toggle('sidebar-open');
        else {
            document.body.classList.toggle('sidebar-collapsed');
            try { localStorage.setItem('mhcSidebar', document.body.classList.contains('sidebar-collapsed') ? '0' : '1'); } catch (e) { /* ignore */ }
        }
    });
    $('.sidebar-backdrop')?.addEventListener('click', () => document.body.classList.remove('sidebar-open'));
    try { if (localStorage.getItem('mhcSidebar') === '0' && window.innerWidth >= 992 && $('.admin-sidebar')) document.body.classList.add('sidebar-collapsed'); } catch (e) { /* ignore */ }

    /* ---------------- Auto-submit filters, select-all, misc ---------------- */
    $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit()));
    $$('[data-select-all]').forEach((master) => {
        const name = master.dataset.selectAll;
        const boxes = () => $$(`input[type="checkbox"][name="${name}"]`);
        const sync = () => {
            const n = boxes().filter((b) => b.checked).length;
            $$(`[data-selected-count="${name}"]`).forEach((el) => { el.textContent = n; });
            $$(`[data-requires-selection="${name}"]`).forEach((el) => { el.disabled = n === 0; });
        };
        master.addEventListener('change', () => { boxes().forEach((b) => { b.checked = master.checked; }); sync(); });
        document.addEventListener('change', (e) => { if (e.target.name === name) sync(); });
        sync();
    });
    // Bulk action forms collect checkbox values that live outside the form
    $$('form[data-bulk-form]').forEach((form) => form.addEventListener('submit', () => {
        $$('input[data-bulk-copy]', form).forEach((i) => i.remove());
        $$(`input[name="${form.dataset.bulkForm}"]:checked`).forEach((b) => {
            const h = document.createElement('input');
            h.type = 'hidden'; h.name = 'ids[]'; h.value = b.value; h.dataset.bulkCopy = '1';
            form.appendChild(h);
        });
    }));
    // Show/hide dependent fields: data-show-when="fieldName=value1,value2"
    $$('[data-show-when]').forEach((el) => {
        const [field, values] = el.dataset.showWhen.split('=');
        const allowed = values.split(',');
        const inputs = $$(`[name="${field}"]`);
        const update = () => {
            const current = inputs.find((i) => (i.type === 'checkbox' || i.type === 'radio') ? i.checked : true);
            let val = current ? (current.type === 'checkbox' ? (current.checked ? '1' : '0') : current.value) : '0';
            const visible = allowed.includes(val);
            el.classList.toggle('d-none', !visible);
            $$('input,select,textarea', el).forEach((i) => { i.disabled = !visible; });
        };
        inputs.forEach((i) => i.addEventListener('change', update));
        update();
    });
    // Live preview of an announcement as retailers will see it
    $$('[data-announce-form]').forEach((form) => {
        const defaults = { title: 'Announcement title', message: 'Your message appears here.' };
        const render = () => {
            $$('[data-preview-source]', form).forEach((src) => {
                const key = src.dataset.previewSource;
                const target = $(`[data-preview="${key}"]`, form);
                if (key === 'icon') { if (target) target.className = `bi ${src.value}`; return; }
                if (target) target.textContent = src.value.trim() || defaults[key];
                const count = $(`[data-preview-count="${key}"]`, form);
                if (count) count.textContent = src.value.length;
            });
        };
        form.addEventListener('input', render);
        form.addEventListener('change', render);
        render();
    });
    $$('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));
    $$('[data-history-back]').forEach((b) => b.addEventListener('click', (e) => { if (history.length > 1) { e.preventDefault(); history.back(); } }));

    /* ---------------- Share / print PDF via authorised session ---------------- */
    $$('[data-share-pdf]').forEach((btn) => btn.addEventListener('click', async () => {
        const url = btn.dataset.sharePdf;
        const name = btn.dataset.filename || 'order.pdf';
        try {
            const res = await fetch(url, { credentials: 'same-origin' });
            if (!res.ok) throw new Error();
            const blob = await res.blob();
            const file = new File([blob], name, { type: 'application/pdf' });
            if (navigator.canShare && navigator.canShare({ files: [file] })) {
                await navigator.share({ files: [file], title: name });
            } else {
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob); a.download = name; a.click();
                setTimeout(() => URL.revokeObjectURL(a.href), 2000);
                toast('Sharing is not supported on this device. The PDF has been downloaded instead.', 'info');
            }
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            toast('Could not prepare the PDF. Please try again.', 'danger');
        }
    }));
    $$('[data-print-pdf]').forEach((btn) => btn.addEventListener('click', () => {
        const frame = document.createElement('iframe');
        frame.style.position = 'fixed'; frame.style.width = '0'; frame.style.height = '0'; frame.style.border = '0';
        frame.src = btn.dataset.printPdf;
        frame.onload = () => { try { frame.contentWindow.focus(); frame.contentWindow.print(); } catch (e) { window.open(btn.dataset.printPdf, '_blank'); } };
        document.body.appendChild(frame);
        setTimeout(() => frame.remove(), 60000);
    }));

    /* ---------------- Charts ---------------- */
    if (window.Chart) {
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.color = '#6b7280';
        const palette = ['#123D87', '#E31E24', '#19A463', '#F59E0B', '#0EA5E9', '#8B5CF6', '#EC4899', '#14B8A6', '#64748B', '#A16207'];
        $$('canvas[data-chart]').forEach((canvas) => {
            const cfg = JSON.parse(canvas.dataset.chart);
            const type = cfg.type || 'bar';
            const round = type === 'doughnut' || type === 'pie';
            new Chart(canvas, {
                type,
                data: {
                    labels: cfg.labels,
                    datasets: [{
                        label: cfg.label || '',
                        data: cfg.data,
                        backgroundColor: round ? palette : (cfg.color || '#123D87'),
                        borderColor: type === 'line' ? (cfg.color || '#123D87') : '#fff',
                        borderWidth: round ? 2 : (type === 'line' ? 2 : 0),
                        tension: .3,
                        fill: type === 'line' ? { target: 'origin', above: 'rgba(18,61,135,.08)' } : false,
                        borderRadius: type === 'bar' ? 4 : 0,
                        maxBarThickness: 28,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: cfg.horizontal ? 'y' : 'x',
                    plugins: { legend: { display: round, position: 'bottom', labels: { boxWidth: 12 } } },
                    scales: round ? {} : {
                        x: { grid: { display: false }, ticks: { autoSkip: true, maxRotation: 0, callback: function (v) { const l = this.getLabelForValue(v); return typeof l === 'string' && l.length > 18 ? l.slice(0, 17) + '…' : l; } } },
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef0f3' } },
                    },
                },
            });
        });
    }

    /* =================================================================
       Retailer ordering
       ================================================================= */
    function setCartBadge(count) {
        $$('[data-cart-count]').forEach((el) => {
            el.textContent = count;
            el.classList.toggle('d-none', !count);
        });
        const bar = $('.cart-bar');
        if (bar) {
            bar.classList.toggle('show', count > 0);
            const c = $('[data-cart-bar-count]', bar);
            if (c) c.textContent = count;
        }
    }
    function updateSummary(data) {
        setCartBadge(data.count);
        $$('[data-cart-units]').forEach((el) => { el.textContent = data.by_unit && data.by_unit.length ? data.by_unit.join(', ') : '—'; });
        $$('[data-cart-total]').forEach((el) => { el.textContent = data.total || '—'; });
        $$('[data-cart-types]').forEach((el) => { el.textContent = data.count; });
        const submit = $('[data-checkout-btn]');
        if (submit) {
            submit.classList.toggle('disabled', !!data.has_errors || !data.count);
            submit.setAttribute('aria-disabled', (!!data.has_errors || !data.count) ? 'true' : 'false');
        }
        $$('[data-cart-error-note]').forEach((el) => el.classList.toggle('d-none', !data.has_errors));
    }

    // Quantity steppers
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-qty-step]');
        if (!btn) return;
        const input = btn.closest('.qty-group').querySelector('input');
        const step = parseInt(btn.dataset.qtyStep, 10);
        const min = parseInt(input.min || '0', 10);
        const max = input.max ? parseInt(input.max, 10) : Infinity;
        let v = (parseInt(input.value, 10) || 0) + step;
        if (step < 0 && v < min) v = input.dataset.allowZero ? 0 : min;
        v = Math.max(input.dataset.allowZero ? 0 : min, Math.min(max, v));
        input.value = v;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    // Clamp typed quantities to the input's max (min is enforced on submit / by the server)
    document.addEventListener('input', (e) => {
        const input = e.target;
        if (!input.matches('.qty-group input[type="number"]') || !input.max) return;
        const max = parseInt(input.max, 10);
        if ((parseInt(input.value, 10) || 0) > max) {
            input.value = max;
            toast(`Maximum quantity is ${max}.`, 'warning');
        }
    }, true);

    // Add to cart (list rows, cards, product page, quick order)
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('form[data-cart-form]');
        if (!form) return;
        e.preventDefault();
        const qtyInput = $('input[name="quantity"]', form);
        const qty = parseInt(qtyInput.value, 10);
        if (!qty || qty < 1) { qtyInput.focus(); toast('Enter a quantity.', 'warning'); return; }
        const btn = $('[type="submit"]', form);
        btn.disabled = true;
        const html = btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border" aria-hidden="true"></span><span class="visually-hidden">Adding…</span>';
        try {
            const data = await api(form.action, 'POST', { product_id: form.dataset.productId, quantity: qty });
            updateSummary(data);
            toast(data.message, 'success');
            const tag = $(`[data-in-cart="${form.dataset.productId}"]`);
            if (tag) { tag.textContent = `In cart: ${data.product_quantity}`; tag.classList.remove('d-none'); }
            form.dispatchEvent(new CustomEvent('mhc:added', { bubbles: true, detail: data }));
        } catch (err) {
            if (err.message !== 'session') toast(err.message, 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = html;
        }
    });
    // Enter key in qty submits its form
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches('form[data-cart-form] input[name="quantity"]')) {
            e.preventDefault();
            e.target.form.requestSubmit();
        }
    });

    // Cart page: live quantity updates
    const cartTable = $('[data-cart-page]');
    if (cartTable) {
        const send = debounce(async (row, input) => {
            const qty = parseInt(input.value, 10);
            if (isNaN(qty) || qty < 0) return;
            row.classList.add('opacity-50');
            try {
                const data = await api(row.dataset.updateUrl, 'PATCH', { quantity: qty });
                if (qty === 0) { row.remove(); if (!data.count) window.location.reload(); }
                const line = data.lines[row.dataset.productId];
                if (line) {
                    const err = $('[data-line-error]', row);
                    if (err) { err.textContent = line.error || ''; err.classList.toggle('d-none', !line.error); }
                    const free = $('[data-line-free]', row);
                    if (free) { free.textContent = line.free_qty ? `+ ${line.free_qty} free` : ''; }
                    const amount = $('[data-line-amount]', row);
                    if (amount) amount.textContent = line.amount || '—';
                    input.dataset.last = line.quantity;
                }
                updateSummary(data);
            } catch (err) {
                if (err.message === 'session') return;
                toast(err.message, 'danger');
                if (input.dataset.last) input.value = input.dataset.last;
            } finally {
                row.classList.remove('opacity-50');
            }
        }, 450);
        cartTable.addEventListener('change', (e) => {
            if (!e.target.matches('input[data-cart-qty]')) return;
            send(e.target.closest('[data-cart-row]'), e.target);
        });
        cartTable.addEventListener('input', (e) => {
            if (e.target.matches('input[data-cart-qty]')) send(e.target.closest('[data-cart-row]'), e.target);
        });
        $$('[data-cart-qty]').forEach((i) => { i.dataset.last = i.value; });
        const remarks = $('#cartRemarks');
        if (remarks) {
            remarks.addEventListener('input', debounce(() => {
                api(remarks.dataset.url, 'PATCH', { remarks: remarks.value }).catch((err) => toast(err.message, 'danger'));
            }, 800));
        }
    }
    $('[data-checkout-btn]')?.addEventListener('click', (e) => {
        if (e.currentTarget.classList.contains('disabled')) {
            e.preventDefault();
            toast('Please fix the highlighted items in your cart before reviewing the order.', 'warning');
        }
    });

    /* ---------------- Live product search ---------------- */
    $$('[data-live-search]').forEach((input) => {
        const wrap = input.closest('.position-relative');
        const box = document.createElement('div');
        box.className = 'live-results d-none';
        box.setAttribute('role', 'listbox');
        box.id = input.id + 'Results';
        input.setAttribute('aria-controls', box.id);
        input.setAttribute('aria-autocomplete', 'list');
        wrap.appendChild(box);
        let active = -1;
        let controller = null;

        const render = (items, q) => {
            active = -1;
            if (!items.length) {
                box.innerHTML = `<div class="p-3 text-muted small">No products match “${esc(q)}”.</div>`;
            } else {
                box.innerHTML = items.map((p, i) => {
                    const img = p.image ? `<img src="${esc(p.image)}" class="thumb" alt="">` : '<span class="thumb thumb-placeholder"><i class="bi bi-capsule"></i></span>';
                    return `<a class="result" role="option" id="${box.id}-${i}" href="${esc(p.url)}" data-index="${i}">${img}
                        <span class="min-w-0 flex-grow-1"><span class="d-block fw-semibold text-truncate">${esc(p.name)} ${p.strength ? '<span class="text-muted fw-normal">' + esc(p.strength) + '</span>' : ''}</span>
                        <span class="d-block small text-muted text-truncate">${esc(p.company)} · ${esc(p.pack)} · per ${esc(p.unit)}${p.price ? ` · <strong class="text-body">${esc(p.price)}</strong>` : ''}</span></span>
                        <span class="avail ${p.in_stock ? 'avail-in_stock' : 'avail-out_of_stock'} text-nowrap">${esc(p.availability)}</span></a>`;
                }).join('') + `<a class="result justify-content-center small fw-semibold text-primary" href="${esc(input.form.action)}?q=${encodeURIComponent(q)}">See all results</a>`;
            }
            box.classList.remove('d-none');
            input.setAttribute('aria-expanded', 'true');
        };
        const search = debounce(async () => {
            const q = input.value.trim();
            if (q.length < 2) { box.classList.add('d-none'); return; }
            if (controller) controller.abort();
            controller = new AbortController();
            try {
                const res = await fetch(`${input.dataset.liveSearch}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal: controller.signal });
                if (res.ok) render(await res.json(), q);
            } catch (e) { /* aborted */ }
        }, 250);
        input.addEventListener('input', search);
        input.addEventListener('keydown', (e) => {
            const links = $$('a.result[data-index]', box);
            if (!links.length || box.classList.contains('d-none')) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                active = (active + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
                links.forEach((l, i) => l.classList.toggle('active', i === active));
                input.setAttribute('aria-activedescendant', links[active].id);
            } else if (e.key === 'Enter' && active >= 0) {
                e.preventDefault();
                window.location = links[active].href;
            } else if (e.key === 'Escape') {
                box.classList.add('d-none');
            }
        });
        document.addEventListener('click', (e) => { if (!wrap.contains(e.target)) box.classList.add('d-none'); });
    });

    /* ---------------- Quick order ---------------- */
    const quick = $('[data-quick-order]');
    if (quick) {
        const input = $('#quickSearch');
        const results = $('#quickResults');
        const addUrl = quick.dataset.addUrl;
        const run = debounce(async () => {
            const q = input.value.trim();
            if (q.length < 2) { results.innerHTML = '<div class="empty-state py-4"><i class="bi bi-search"></i>Type at least 2 characters of a product, generic name or code.</div>'; return; }
            try {
                const items = await api(`${quick.dataset.searchUrl}?q=${encodeURIComponent(q)}`);
                if (!items.length) { results.innerHTML = `<div class="empty-state py-4"><i class="bi bi-emoji-neutral"></i>No products match “${esc(q)}”.</div>`; return; }
                results.innerHTML = items.map((p) => `
                    <div class="product-row">
                        ${p.image ? `<img src="${esc(p.image)}" class="thumb" alt="">` : '<span class="thumb thumb-placeholder"><i class="bi bi-capsule"></i></span>'}
                        <div class="min-w-0"><a class="name d-block text-truncate" href="${esc(p.url)}">${esc(p.name)} ${p.strength ? esc(p.strength) : ''}</a>
                            <div class="meta text-truncate">${esc(p.company)} · ${esc(p.pack)} · per ${esc(p.unit)}${p.price ? ` · <strong class="text-body">${esc(p.price)}</strong>` : ''} · <span class="avail ${p.in_stock ? 'avail-in_stock' : 'avail-out_of_stock'}">${esc(p.availability)}</span></div></div>
                        <form class="order-control" data-cart-form data-product-id="${p.id}" action="${esc(addUrl)}" method="post">
                            <div class="input-group input-group-sm qty-group">
                                <button class="btn btn-outline-secondary" type="button" data-qty-step="-1" aria-label="Decrease">−</button>
                                <input type="number" class="form-control" name="quantity" value="${p.min}" min="${p.min}" ${p.max ? `max="${p.max}"` : ''} inputmode="numeric" aria-label="Quantity" ${p.in_stock ? '' : 'disabled'}>
                                <button class="btn btn-outline-secondary" type="button" data-qty-step="1" aria-label="Increase">+</button>
                            </div>
                            <button class="btn btn-sm btn-primary" type="submit" ${p.in_stock ? '' : 'disabled'} aria-label="Add to cart"><i class="bi bi-cart-plus"></i></button>
                        </form>
                    </div>`).join('');
            } catch (e) { if (e.message !== 'session') toast(e.message, 'danger'); }
        }, 250);
        input.addEventListener('input', run);
        quick.addEventListener('mhc:added', () => { input.select(); });
        run();
    }

    /* ---------------- Image preview on file inputs ---------------- */
    $$('input[type="file"][data-preview]').forEach((input) => input.addEventListener('change', () => {
        const img = document.getElementById(input.dataset.preview);
        const f = input.files[0];
        if (img && f && f.type.startsWith('image/')) { img.src = URL.createObjectURL(f); img.classList.remove('d-none'); }
    }));
})();
