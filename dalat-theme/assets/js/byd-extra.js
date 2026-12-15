/* BYD Extra — Chi tiết xe (Garage) + So sánh + hỗ trợ form.
   Đọc dữ liệu từ data/byd-sync.json (qua window.BYD_SYNC), KHÔNG sửa byd-sync.
   Gắn nút vào các thẻ .bs-car (có data-id) do byd-sync dựng. */
(function () {
  'use strict';

  var CFG = window.BYD_SYNC || {};
  var D = null, byId = {}, compare = [];
  var MAXCMP = 3;
  var currentDeep = null; // {type:'xe'|'cmp'} — modal mở qua deep-link hash

  /* ---------- helpers ---------- */
  function el(tag, attrs, kids) {
    var n = document.createElement(tag);
    if (attrs) Object.keys(attrs).forEach(function (k) {
      if (k === 'class') n.className = attrs[k];
      else if (k === 'html') n.innerHTML = attrs[k];
      else if (k === 'text') n.textContent = attrs[k];
      else n.setAttribute(k, attrs[k]);
    });
    (kids || []).forEach(function (c) { if (c != null) n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return n;
  }
  function ic(name) { return el('i', { class: 'fa ' + name, 'aria-hidden': 'true' }); }
  function img(file) { return (CFG.imgBase || (D && D.meta && D.meta.img_base_remote) || '') + file; }
  function tr(n) { return (n >= 1000) ? (n / 1000).toFixed(3).replace(/\.?0+$/, '') + ' tỷ' : n + ' tr'; }
  function esc(s) { return String(s == null ? '' : s); }

  /* ---------- nạp dữ liệu ---------- */
  function load() {
    var url = CFG.jsonUrl;
    if (!url) return;
    fetch(url, { cache: 'no-cache' }).then(function (r) { return r.json(); }).then(function (data) {
      D = data;
      (D.cars || []).forEach(function (c) { byId[c.id] = c; });
      watchCards();
      hookForm();
      initDeep();
      window.addEventListener('hashchange', applyHash);
    }).catch(function () {});
  }

  /* ---------- gắn nút vào thẻ xe ---------- */
  function enhanceCard(card) {
    if (card.__bx) return;
    var id = card.getAttribute('data-id');
    var c = byId[id];
    if (!c) return;
    card.__bx = 1;

    var actions = card.querySelector('.bs-actions');
    if (actions) {
      var det = el('button', { type: 'button', class: 'btn btn--sm bx-detail' }, [ic('fa-info-circle'), ' Chi tiết']);
      det.addEventListener('click', function (e) { e.preventDefault(); openGarage(id); });
      actions.insertBefore(det, actions.firstChild);

      var cmp = el('button', { type: 'button', class: 'bx-cmp-add', title: 'Thêm vào so sánh', 'aria-label': 'Thêm vào so sánh' }, [ic('fa-exchange')]);
      cmp.addEventListener('click', function (e) { e.preventDefault(); addCompare(id); });
      actions.appendChild(cmp);
    }
    var ph = card.querySelector('.bs-photo'), h = card.querySelector('h4');
    [ph, h].forEach(function (n) {
      if (!n) return;
      n.classList.add('bx-clickable');
      n.addEventListener('click', function () { openGarage(id); });
    });
  }

  function watchCards() {
    var grid = document.querySelector('#gia-ban .bs-car-grid, #gia-ban .car-grid');
    function scan() { document.querySelectorAll('#gia-ban .bs-car[data-id]').forEach(enhanceCard); }
    scan();
    var host = grid || document.getElementById('gia-ban') || document.body;
    if ('MutationObserver' in window) {
      new MutationObserver(scan).observe(host, { childList: true, subtree: true });
    } else {
      var t = setInterval(scan, 500);
      setTimeout(function () { clearInterval(t); }, 6000);
    }
  }

  /* ---------- Modal khung chung ---------- */
  var overlay = null;
  function openModal(node, cls) {
    closeModal();
    overlay = el('div', { class: 'bx-overlay' + (cls ? ' ' + cls : '') });
    var box = el('div', { class: 'bx-modal', role: 'dialog', 'aria-modal': 'true' }, [
      el('button', { type: 'button', class: 'bx-close', 'aria-label': 'Đóng' }, [ic('fa-times')]),
      node
    ]);
    overlay.appendChild(box);
    overlay.addEventListener('click', function (e) { if (e.target === overlay) closeModal(); });
    box.querySelector('.bx-close').addEventListener('click', closeModal);
    document.body.appendChild(overlay);
    document.body.classList.add('bx-noscroll');
    requestAnimationFrame(function () { overlay.classList.add('is-open'); });
    document.addEventListener('keydown', onEsc);
  }
  function closeModal() {
    if (!overlay) return;
    if (currentDeep) { currentDeep = null; if (parseHash()) setHash(''); }
    document.removeEventListener('keydown', onEsc);
    var o = overlay; overlay = null;
    o.classList.remove('is-open');
    document.body.classList.remove('bx-noscroll');
    setTimeout(function () { if (o.parentNode) o.parentNode.removeChild(o); }, 250);
  }
  function onEsc(e) { if (e.key === 'Escape') closeModal(); }

  /* ---------- Chi tiết xe (Garage) ---------- */
  function openGarage(id, silent) {
    var c = byId[id]; if (!c) return;
    var specs = [];
    if (c.type) specs.push(['fa-bolt', 'Loại', c.type]);
    if (c.range) specs.push(['fa-road', 'Phạm vi', c.range]);
    specs.push(['fa-money', 'Trả trước ~15%', tr(c.down_payment) + ' VNĐ']);
    (c.extras || []).forEach(function (x) { specs.push(['fa-angle-right', x[0], x[1]]); });

    var body = el('div', { class: 'bx-garage' }, [
      el('div', { class: 'bx-g-media' }, [
        c.badge ? el('span', { class: 'bs-badge', text: c.badge }) : null,
        el('img', { src: img(c.img), alt: 'BYD ' + c.name, class: 'bx-g-photo' })
      ]),
      el('div', { class: 'bx-g-info' }, [
        el('span', { class: 'bx-g-type', text: c.type || '' }),
        el('h3', { class: 'bx-g-name', text: 'BYD ' + c.name }),
        c.old_label ? el('p', { class: 'bx-g-old', text: c.old_label }) : null,
        el('p', { class: 'bx-g-price' }, [c.price_prefix ? el('small', { text: c.price_prefix + ' ' }) : null, document.createTextNode(c.price_label)]),
        (c.versions && c.versions.length) ? el('div', { class: 'bx-g-vers' }, c.versions.map(function (v) { return el('span', { text: v }); })) : null,
        el('dl', { class: 'bx-g-specs' }, specs.reduce(function (a, s) {
          a.push(el('dt', null, [ic(s[0]), ' ' + s[1]]), el('dd', { text: s[2] })); return a;
        }, [])),
        el('div', { class: 'bx-g-actions' }, [
          el('a', { href: '#bs-loan', class: 'btn btn--sm' }, [ic('fa-calculator'), ' Tính trả góp']),
          el('a', { href: '#form', class: 'btn btn--sm bx-g-test' }, [ic('fa-car'), ' Đăng ký lái thử']),
          el('button', { type: 'button', class: 'btn btn--sm bs-btn-ghost-dark bx-g-cmp' }, [ic('fa-exchange'), ' So sánh']),
          el('button', { type: 'button', class: 'btn btn--sm bs-btn-ghost-dark bx-g-share' }, [ic('fa-share-alt'), ' Chia sẻ']),
          D && D.consultant ? el('a', { href: 'tel:' + D.consultant.phone, class: 'btn btn--sm bs-btn-ghost-dark' }, [ic('fa-phone'), ' Gọi tư vấn']) : null
        ])
      ])
    ]);
    openModal(body, 'bx-garage-ov');
    currentDeep = { type: 'xe', id: id };
    if (!silent) setHash('xe=' + encodeURIComponent(id));

    body.querySelector('a[href="#bs-loan"]').addEventListener('click', function (e) { e.preventDefault(); closeModal(); scrollTo('#bs-loan'); });
    body.querySelector('.bx-g-test').addEventListener('click', function (e) { e.preventDefault(); closeModal(); setFormCar(c); scrollTo('#form'); });
    body.querySelector('.bx-g-cmp').addEventListener('click', function () { addCompare(id); });
    body.querySelector('.bx-g-share').addEventListener('click', function () { shareLink('xe=' + encodeURIComponent(id)); });
  }

  /* ---------- So sánh ---------- */
  var tray = null;
  function addCompare(id) {
    if (compare.indexOf(id) === -1) {
      if (compare.length >= MAXCMP) { toast('Chỉ so sánh tối đa ' + MAXCMP + ' xe'); return; }
      compare.push(id);
    }
    renderTray();
    toast('Đã thêm "' + byId[id].name + '" để so sánh');
  }
  function removeCompare(id) { compare = compare.filter(function (x) { return x !== id; }); renderTray(); }

  function renderTray() {
    if (!tray) {
      tray = el('div', { class: 'bx-tray' });
      document.body.appendChild(tray);
    }
    tray.innerHTML = '';
    if (!compare.length) { tray.classList.remove('is-on'); return; }
    tray.classList.add('is-on');
    tray.appendChild(el('span', { class: 'bx-tray-lbl' }, [ic('fa-exchange'), ' So sánh:']));
    compare.forEach(function (id) {
      var c = byId[id];
      var chip = el('span', { class: 'bx-chip' }, [document.createTextNode(c.name), el('button', { type: 'button', 'aria-label': 'Bỏ', text: '×' })]);
      chip.querySelector('button').addEventListener('click', function () { removeCompare(id); });
      tray.appendChild(chip);
    });
    var go = el('button', { type: 'button', class: 'btn btn--sm bx-tray-go' + (compare.length < 2 ? ' is-dim' : '') }, ['So sánh (' + compare.length + ')']);
    go.addEventListener('click', function () { if (compare.length >= 2) openCompare(); else toast('Chọn ít nhất 2 xe'); });
    tray.appendChild(go);
    var clr = el('button', { type: 'button', class: 'bx-tray-clear', 'aria-label': 'Xoá hết' }, [ic('fa-times')]);
    clr.addEventListener('click', function () { compare = []; renderTray(); });
    tray.appendChild(clr);
  }

  function openCompare(silent) {
    var cars = compare.map(function (id) { return byId[id]; }).filter(Boolean);
    var rows = [
      ['Giá', function (c) { return c.price_label; }],
      ['Loại', function (c) { return c.type || '—'; }],
      ['Phạm vi', function (c) { return c.range || '—'; }],
      ['Trả trước ~15%', function (c) { return tr(c.down_payment) + ' VNĐ'; }],
      ['Phiên bản', function (c) { return (c.versions && c.versions.length) ? c.versions.join(' · ') : '—'; }],
      ['Ưu đãi nổi bật', function (c) { return c.highlight || (c.extras && c.extras[0] ? c.extras[0].join(': ') : '—'); }]
    ];
    var table = el('table', { class: 'bx-cmp-table' });
    var thead = el('tr', null, [el('th', { text: '' })].concat(cars.map(function (c) {
      return el('th', null, [
        el('img', { src: img(c.img), alt: c.name, class: 'bx-cmp-photo' }),
        el('b', { text: 'BYD ' + c.name })
      ]);
    })));
    table.appendChild(thead);
    rows.forEach(function (r) {
      table.appendChild(el('tr', null, [el('td', { class: 'bx-cmp-k', text: r[0] })].concat(cars.map(function (c) {
        return el('td', { text: r[1](c) });
      }))));
    });
    table.appendChild(el('tr', null, [el('td', { text: '' })].concat(cars.map(function (c) {
      var a = el('a', { href: '#form', class: 'btn btn--sm' }, [ic('fa-car'), ' Lái thử']);
      a.addEventListener('click', function (e) { e.preventDefault(); closeModal(); setFormCar(c); scrollTo('#form'); });
      return el('td', null, [a]);
    }))));
    var cmpQ = cars.map(function (c) { return encodeURIComponent(c.id); }).join(',');
    var shareBtn = el('button', { type: 'button', class: 'btn btn--sm bs-btn-ghost-dark bx-cmp-share' }, [ic('fa-share-alt'), ' Chia sẻ']);
    shareBtn.addEventListener('click', function () { shareLink('so-sanh=' + cmpQ); });
    var head = el('div', { class: 'bx-cmp-head' }, [el('h3', { text: 'So sánh xe BYD' }), shareBtn]);
    var wrap = el('div', { class: 'bx-cmp' }, [head, el('div', { class: 'bx-cmp-scroll' }, [table])]);
    openModal(wrap, 'bx-cmp-ov');
    currentDeep = { type: 'cmp' };
    if (!silent) setHash('so-sanh=' + cmpQ);
  }

  /* ---------- Deep-link: hash (#xe=/#so-sanh=) + query (?xe=/?so-sanh=, cho OG) ---------- */
  function matchTarget(raw) {
    var m;
    if ((m = raw.match(/(?:^|[?&#])xe=([^&#]+)/))) return { type: 'xe', val: decodeURIComponent(m[1]) };
    if ((m = raw.match(/(?:^|[?&#])so-sanh=([^&#]+)/))) return { type: 'cmp', val: decodeURIComponent(m[1]) };
    return null;
  }
  function parseHash() { return matchTarget((location.hash || '').replace(/^#/, '')); }
  function parseQuery() { return matchTarget(location.search || ''); }
  function setHash(frag) {
    if (!window.history || !history.replaceState) return;
    var base = location.pathname + location.search;
    try { history.replaceState(null, '', frag ? base + '#' + frag : base); } catch (e) {}
  }
  function openTarget(p, silent) {
    if (p.type === 'xe') {
      if (byId[p.val]) { openGarage(p.val, silent); return true; }
      return false;
    }
    var ids = p.val.split(',').map(function (s) { return s.trim(); })
      .filter(function (id) { return byId[id]; });
    ids = ids.filter(function (id, i) { return ids.indexOf(id) === i; }).slice(0, MAXCMP);
    if (ids.length) { compare = ids; renderTray(); }
    if (ids.length >= 2) { openCompare(silent); return true; }
    return false;
  }
  function applyHash() { // chỉ cho sự kiện hashchange (đọc hash)
    var p = parseHash();
    if (!p) { if (currentDeep) closeModal(); return; }
    if (!openTarget(p, false) && currentDeep) closeModal();
  }
  function initDeep() { // khi tải trang: hash ưu tiên; nếu không có thì đọc ?query (link chia sẻ/OG)
    var p = parseHash();
    if (p) { openTarget(p, false); return; }
    var q = parseQuery();
    if (q) openTarget(q, true); // silent: giữ nguyên ?query, không ghi hash
  }

  /* ---------- Chia sẻ: sao chép link ?xe= / ?so-sanh= (server render OG đúng) ---------- */
  function shareLink(q) {
    var url = location.origin + location.pathname + '?' + q;
    var done = function () { toast('Đã sao chép link chia sẻ'); };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(done, function () { fallbackCopy(url, done); });
    } else {
      fallbackCopy(url, done);
    }
  }
  function fallbackCopy(text, cb) {
    try {
      var ta = document.createElement('textarea');
      ta.value = text; ta.setAttribute('readonly', '');
      ta.style.position = 'fixed'; ta.style.left = '-9999px';
      document.body.appendChild(ta); ta.select();
      document.execCommand('copy'); document.body.removeChild(ta); cb();
    } catch (e) { toast('Link: ' + text); }
  }

  /* ---------- Form: chọn xe + nhắc nhẹ ---------- */
  var formEls = {};
  function hookForm() {
    var form = document.querySelector('.contact-form');
    if (!form) return;
    formEls.form = form;
    formEls.car = form.querySelector('[name="sc_car"]');
    formEls.phone = form.querySelector('[name="sc_phone"]');
    // chọn select xuất hiện muộn (byd-sync chèn) → thử lại vài lần
    if (!formEls.car) {
      var tries = 0, t = setInterval(function () {
        formEls.car = form.querySelector('[name="sc_car"]');
        if (formEls.car || ++tries > 12) clearInterval(t);
      }, 400);
    }
  }
  function setFormCar(c) {
    var sel = formEls.car || document.querySelector('.contact-form [name="sc_car"]');
    if (!sel) return;
    var want = c.name.toUpperCase();
    for (var i = 0; i < sel.options.length; i++) {
      if ((sel.options[i].textContent || '').toUpperCase().indexOf(want) !== -1) {
        sel.value = sel.options[i].value;
        sel.dispatchEvent(new Event('change', { bubbles: true }));
        sel.classList.add('bs-flash');
        setTimeout(function () { sel.classList.remove('bs-flash'); }, 1200);
        break;
      }
    }
  }

  /* ---------- toast ---------- */
  var toastEl = null, toastT = null;
  function toast(msg) {
    if (!toastEl) { toastEl = el('div', { class: 'bx-toast' }); document.body.appendChild(toastEl); }
    toastEl.textContent = msg;
    toastEl.classList.add('is-on');
    clearTimeout(toastT);
    toastT = setTimeout(function () { toastEl.classList.remove('is-on'); }, 2200);
  }

  function scrollTo(sel) {
    var t = document.querySelector(sel);
    if (t) t.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', load);
  else load();
})();
