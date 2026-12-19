// Menu public : recherche, catégorie active, panier et envoi WhatsApp.
const $ = (s) => document.querySelector(s);

/* ---------- Recherche ---------- */
const q = $('#q');
if (q) {
    const norm = (s) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    q.addEventListener('input', () => {
        const term = norm(q.value.trim());
        let any = false;
        document.querySelectorAll('[data-section]').forEach((sec) => {
            let visible = 0;
            sec.querySelectorAll('[data-search]').forEach((el) => {
                const ok = !term || norm(el.dataset.search).includes(term);
                el.hidden = !ok;
                if (ok) visible++;
            });
            sec.hidden = visible === 0;
            if (visible) any = true;
        });
        $('#noresults').hidden = any;
    });
}

/* ---------- Catégorie active ---------- */
const cats = $('#cats');
if (cats && 'IntersectionObserver' in window) {
    const links = new Map([...cats.querySelectorAll('a')].map((a) => [a.dataset.cat, a]));
    const spy = new IntersectionObserver((entries) => {
        entries.forEach((en) => {
            if (!en.isIntersecting) return;
            links.forEach((a) => a.classList.remove('on'));
            const a = links.get(en.target.id);
            if (a) {
                a.classList.add('on');
                a.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' });
            }
        });
    }, { rootMargin: '-130px 0px -65% 0px' });
    document.querySelectorAll('.cat').forEach((s) => spy.observe(s));
}

/* ---------- Panier ---------- */
const dataEl = $('#menu-data');
if (dataEl) {
    const D = JSON.parse(dataEl.textContent);
    const fmt = (n) => n.toLocaleString('fr-FR').replace(/\s/g, '\u00A0') + ' ' + D.currency;
    let cart = {};
    try { cart = JSON.parse(localStorage.getItem(D.key) || '{}'); } catch { cart = {}; }
    // retire les plats qui ne sont plus disponibles
    Object.keys(cart).forEach((id) => { if (!D.items[id]) delete cart[id]; });

    const bar = $('#cartbar'), sheet = $('#sheet'), lines = $('#lines'), send = $('#send'), err = $('#err');
    const pick = $('#tablepick');
    // table choisie pendant cette visite (si le client n'a pas scanné le QR d'une table)
    if (pick) {
        const saved = sessionStorage.getItem(D.tableKey);
        if (saved && [...pick.options].some((o) => o.value === saved)) pick.value = saved;
        pick.addEventListener('change', () => { sessionStorage.setItem(D.tableKey, pick.value); pick.classList.remove('invalid'); err.hidden = true; });
    }
    const showError = (msg) => { err.textContent = msg; err.hidden = false; };
    const total = () => Object.entries(cart).reduce((s, [id, n]) => s + D.items[id].price * n, 0);
    const count = () => Object.values(cart).reduce((s, n) => s + n, 0);

    function save() {
        localStorage.setItem(D.key, JSON.stringify(cart));
        render();
    }

    function render() {
        const c = count();
        bar.hidden = c === 0;
        $('#cartcount').textContent = c;
        $('#carttotal').textContent = fmt(total());
        $('#sheettotal').textContent = fmt(total());
        lines.replaceChildren(...Object.entries(cart).map(([id, n]) => {
            const li = document.createElement('li');
            const name = document.createElement('span');
            name.className = 'n';
            name.textContent = D.items[id].name;
            const price = document.createElement('small');
            price.textContent = fmt(D.items[id].price * n);
            name.append(price);
            const qty = document.createElement('span');
            qty.className = 'qty';
            qty.innerHTML = `<button type="button" data-dec="${id}" aria-label="${D.i18n.dec}">−</button><span>${n}</span><button type="button" data-inc="${id}" aria-label="${D.i18n.inc}">+</button>`;
            li.append(name, qty);
            return li;
        }));
        if (c === 0 && sheet.open) sheet.close();
    }

    document.addEventListener('click', (e) => {
        const add = e.target.closest('[data-add]');
        if (add) {
            const id = add.dataset.add;
            cart[id] = Math.min(50, (cart[id] || 0) + 1);
            save();
            add.classList.remove('added');
            void add.offsetWidth;
            add.classList.add('added');
            if (navigator.vibrate) navigator.vibrate(15);
            return;
        }
        const inc = e.target.closest('[data-inc]'), dec = e.target.closest('[data-dec]');
        if (inc) { cart[inc.dataset.inc] = Math.min(50, cart[inc.dataset.inc] + 1); save(); }
        if (dec) { const id = dec.dataset.dec; cart[id] -= 1; if (cart[id] <= 0) delete cart[id]; save(); }
        if (e.target.closest('[data-close]')) sheet.close();
    });

    bar.addEventListener('click', () => { err.hidden = true; sheet.showModal(); });
    sheet.addEventListener('click', (e) => { if (e.target === sheet) sheet.close(); });

    send.addEventListener('click', async () => {
        err.hidden = true;
        const table = D.table || (pick ? pick.value : null);
        if (pick && !table) {
            pick.classList.add('invalid');
            pick.focus();
            showError(D.i18n.tableRequired);
            return;
        }
        send.disabled = true;
        send.querySelector('span').textContent = D.i18n.sending;
        try {
            const res = await fetch(D.orderUrl + '?lang=' + D.lang, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': D.csrf },
                body: JSON.stringify({
                    lines: Object.entries(cart).map(([id, qty]) => ({ id: Number(id), qty })),
                    note: $('#note').value.trim() || null,
                    t: table,
                }),
            });
            const json = await res.json();
            if (!res.ok || !json.url) throw new Error(json.message || D.i18n.error);
            cart = {};
            save();
            $('#note').value = '';
            window.location.href = json.url;
        } catch (ex) {
            showError(ex.message && ex.message !== 'Failed to fetch' ? ex.message : D.i18n.error);
        } finally {
            send.disabled = false;
            send.querySelector('span').textContent = D.i18n.send;
        }
    });

    render();
}
