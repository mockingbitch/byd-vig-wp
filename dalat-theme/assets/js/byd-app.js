/* BYD App — tương tác native (thay byd-sync.js + byd-extra.js runtime).
   Dữ liệu: window.BYD_APP (in từ inc/byd-app.php). KHÔNG đụng byd-sync.js. */
(function () {
  'use strict';
  var A = window.BYD_APP || {};
  var CARS = A.cars || [];
  var byId = {}; CARS.forEach(function (c) { byId[c.id] = c; });
  var REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- helpers ---------- */
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function el(tag, attrs, kids) {
    var n = document.createElement(tag);
    if (attrs) Object.keys(attrs).forEach(function (k) {
      if (attrs[k] == null) return;
      if (k === 'class') n.className = attrs[k];
      else if (k === 'html') n.innerHTML = attrs[k];
      else if (k === 'text') n.textContent = attrs[k];
      else n.setAttribute(k, attrs[k]);
    });
    (kids || []).forEach(function (c) { if (c != null) n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return n;
  }
  var ICONS = {
    zap: '<path d="M4 14a1 1 0 0 1-.8-1.6l9.4-10.8a.5.5 0 0 1 .9.4L11 10h8a1 1 0 0 1 .8 1.6l-9.4 10.8a.5.5 0 0 1-.9-.4L13 14z"/>',
    route: '<circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/>',
    users: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
    banknote: '<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
    calculator: '<rect width="16" height="20" x="4" y="2" rx="2"/><line x1="8" x2="16" y1="6" y2="6"/><line x1="8" x2="8" y1="14" y2="18"/><line x1="12" x2="12" y1="14" y2="18"/><line x1="16" x2="16" y1="14" y2="18"/>',
    car: '<path d="M19 17h2l.6-4.4a2 2 0 0 0-.4-1.5L18 7a2 2 0 0 0-1.6-.8H7.6A2 2 0 0 0 6 7l-3.2 4.1a2 2 0 0 0-.4 1.5L3 17h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
    share: '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" x2="15.4" y1="10.5" y2="6.5"/><line x1="8.6" x2="15.4" y1="13.5" y2="17.5"/>',
    phone: '<path d="M13.8 16.6a1 1 0 0 0 1.2-.3l.4-.5a2 2 0 0 1 1.6-.8h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.5.4a1 1 0 0 0-.3 1.2 14 14 0 0 0 6.4 6.4"/>',
    x: '<path d="M18 6 6 18M6 6l12 12"/>',
    'chevron-down': '<path d="m6 9 6 6 6-6"/>',
    'chevron-up': '<path d="m18 15-6-6-6 6"/>',
    tag: '<path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.8 8.8a2 2 0 0 0 2.8 0l6.8-6.8a2 2 0 0 0 0-2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
    message: '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
    gauge: '<path d="m12 14 4-4"/><path d="M3.3 7A10 10 0 1 0 21 12H12V3a10 10 0 0 0-8.7 4"/>'
  };
  function ic(name) {
    var s = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    s.setAttribute('class', 'ic'); s.setAttribute('viewBox', '0 0 24 24'); s.setAttribute('fill', 'none');
    s.setAttribute('stroke', 'currentColor'); s.setAttribute('stroke-width', '1.5');
    s.setAttribute('stroke-linecap', 'round'); s.setAttribute('stroke-linejoin', 'round'); s.setAttribute('aria-hidden', 'true');
    s.innerHTML = ICONS[name] || '';
    return s;
  }
  function img(file) { return (A.imgBase || '') + String(file).replace(/\.png$/i, '.webp'); }
  function tr(n) {
    if (n == null) return '—';
    if (n >= 1000) return (n / 1000).toFixed(3).replace(/\.?0+$/, '').replace('.', ',') + ' tỷ';
    return Math.round(n).toLocaleString('vi-VN') + ' triệu';
  }
  function carName(c) { return 'BYD ' + c.name.replace(/\b\w+/g, function (w) { return w.charAt(0) + w.slice(1).toLowerCase(); }); }
  function scrollTo(sel) { var t = typeof sel === 'string' ? $(sel) : sel; if (t) t.scrollIntoView({ behavior: REDUCED ? 'auto' : 'smooth', block: 'start' }); }

  /* Vùng thông báo ẩn cho trình đọc màn hình (role=status): lọc xe, thêm/bỏ so sánh, bản đồ… */
  var sayEl = null, sayT = null;
  function say(msg) {
    if (!sayEl) { sayEl = el('div', { class: 'sr-only', role: 'status', 'aria-live': 'polite' }); document.body.appendChild(sayEl); }
    clearTimeout(sayT); sayEl.textContent = '';
    sayT = setTimeout(function () { sayEl.textContent = msg; }, 60);
  }

  /* ================= FILTER ================= */
  function initFilter() {
    var pills = $$('.pill'); if (!pills.length) return;
    var cards = $$('#car-grid .car-card');
    function apply(g, push) {
      pills.forEach(function (p) {
        var on = p.getAttribute('data-filter') === g;
        p.classList.toggle('is-active', on); p.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      cards.forEach(function (c) { c.hidden = !(g === 'all' || c.getAttribute('data-group') === g); });
      if (push) say('Đang hiện ' + cards.filter(function (c) { return !c.hidden; }).length + ' xe');
      if (push && 'replaceState' in history) {
        var h = g === 'all' ? '#gia-ban' : '#gia-ban?loai=' + g;
        history.replaceState(null, '', location.pathname + location.search + h);
      }
    }
    pills.forEach(function (p) { p.addEventListener('click', function () { apply(p.getAttribute('data-filter'), true); }); });
    var m = (location.hash || '').match(/loai=([a-z]+)/);
    if (m && pills.some(function (p) { return p.getAttribute('data-filter') === m[1]; })) apply(m[1], false);
  }

  /* ================= LOAN ================= */
  function initLoan() {
    var sel = $('#loan-car'); if (!sel) return;
    var L = A.loan || {};
    var downEl = $('#loan-down'), terms = $$('.seg-btn');
    var out = { monthly: $('#loan-monthly'), sub: $('#loan-sub'), bar: $('#loan-bar-i'), down: $('#loan-down-amt'), loan: $('#loan-amt'), img: $('#loan-car-img'), downLbl: $('#loan-down-lbl') };
    var term = L.default_term || 7;
    var live = $('#loan-live'), liveT = null;
    function setTerm(b, focus) { term = +b.getAttribute('data-term'); terms.forEach(function (x) { var on = x === b; x.setAttribute('aria-checked', on ? 'true' : 'false'); x.tabIndex = on ? 0 : -1; }); if (focus) b.focus(); }
    terms.forEach(function (b) { if (+b.getAttribute('data-term') === term) setTerm(b); });

    function calc() {
      var c = byId[sel.value] || CARS[0]; if (!c) return;
      var price = c.price_from, down = Math.round(price * (+downEl.value) / 100), loan = price - down;
      var r = (L.rate_pct_year || 8.5) / 100 / 12, n = term * 12;
      var m = r ? loan * r / (1 - Math.pow(1 + r, -n)) : loan / n;
      out.downLbl.textContent = downEl.value + '%';
      out.monthly.textContent = m.toFixed(1).replace('.', ',');
      out.sub.textContent = 'Khoản vay ' + tr(loan) + ' · ' + n + ' tháng';
      out.down.textContent = tr(down); out.loan.textContent = tr(loan);
      out.bar.style.width = downEl.value + '%';
      downEl.setAttribute('aria-valuetext', downEl.value + '%, ' + tr(down));
      if (live && calc.ready) { clearTimeout(liveT); liveT = setTimeout(function () { live.textContent = carName(c) + ': trả hàng tháng khoảng ' + out.monthly.textContent + ' triệu, trả trước ' + tr(down) + ', vay ' + tr(loan) + ' trong ' + n + ' tháng'; }, 700); }
      if (out.img.getAttribute('data-id') !== c.id) {
        out.img.src = img(c.img); out.img.alt = carName(c); out.img.setAttribute('data-id', c.id);
      }
    }
    sel.addEventListener('change', calc);
    downEl.addEventListener('input', calc);
    terms.forEach(function (b) {
      b.addEventListener('click', function () { setTerm(b); calc(); });
      b.addEventListener('keydown', function (e) {
        var i = terms.indexOf(b), d = (e.key === 'ArrowRight' || e.key === 'ArrowDown') ? 1 : (e.key === 'ArrowLeft' || e.key === 'ArrowUp') ? -1 : 0;
        if (!d) return;
        e.preventDefault(); setTerm(terms[(i + d + terms.length) % terms.length], true); calc();
      });
    });
    calc(); calc.ready = true;
  }

  /* ================= MODAL framework + focus trap ================= */
  var overlay = null, lastFocus = null, currentDeep = null;
  function openModal(node, cls, labelId) {
    closeModal();
    lastFocus = document.activeElement;
    overlay = el('div', { class: 'bx-overlay' + (cls ? ' ' + cls : '') });
    var box = el('div', { class: 'bx-modal', role: 'dialog', 'aria-modal': 'true' }, [
      (function () { var b = el('button', { type: 'button', class: 'bx-close', 'aria-label': 'Đóng' }, [ic('x')]); b.addEventListener('click', closeModal); return b; })(),
      node
    ]);
    if (labelId) box.setAttribute('aria-labelledby', labelId);
    overlay.appendChild(box);
    overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) closeModal(); });
    document.body.appendChild(overlay);
    /* Nền phía sau thành inert: trình đọc màn hình không đi lạc ra ngoài hộp thoại */
    $$('body > *').forEach(function (n) { if (n !== overlay && n !== sayEl && n !== toastEl && !n.inert && n.tagName !== 'SCRIPT') { n.inert = true; n.setAttribute('data-bx-inert', ''); } });
    document.body.classList.add('bx-noscroll');
    requestAnimationFrame(function () { overlay.classList.add('is-open'); });
    document.addEventListener('keydown', onKey);
    var f = box.querySelector('.bx-close'); if (f) f.focus();
  }
  function closeModal() {
    if (!overlay) return;
    if (currentDeep) { currentDeep = null; if (parseHash()) setHash(''); }
    document.removeEventListener('keydown', onKey);
    var o = overlay; overlay = null;
    o.classList.remove('is-open');
    $$('[data-bx-inert]').forEach(function (n) { n.inert = false; n.removeAttribute('data-bx-inert'); });
    document.body.classList.remove('bx-noscroll');
    setTimeout(function () { if (o.parentNode) o.parentNode.removeChild(o); }, 220);
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  function onKey(e) {
    if (e.key === 'Escape') { closeModal(); return; }
    if (e.key !== 'Tab' || !overlay) return;
    var f = $$('a[href],button:not([disabled]),input,select,textarea,[tabindex]:not([tabindex="-1"])', overlay)
      .filter(function (n) { return n.offsetParent !== null; });
    if (!f.length) return;
    var first = f[0], last = f[f.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  }

  /* ================= GARAGE (chi tiết xe) ================= */
  function openGarage(id, silent) {
    var c = byId[id]; if (!c) return;
    var specs = [];
    if (c.powertrain) specs.push(['zap', 'Hệ truyền động', c.powertrain]);
    if (c.range_km) specs.push(['route', 'Tầm vận hành', c.range_km]);
    if (c.seats) specs.push(['users', 'Số chỗ', c.seats + ' chỗ']);
    if (c.down_15) specs.push(['banknote', 'Trả trước 15%', tr(c.down_15)]);
    (c.offers || []).forEach(function (o) { specs.push(['tag', o[0], o[1]]); });

    var nameEl = el('h3', { class: 'bx-g-name', id: 'bxg-' + c.id, text: carName(c) });
    var body = el('div', { class: 'bx-garage' }, [
      el('div', { class: 'bx-g-media' }, [el('img', { src: img(c.img), alt: carName(c) })]),
      el('div', {}, [
        el('span', { class: 'bx-g-type', text: c.segment || c.powertrain || '' }),
        nameEl,
        c.list_price ? el('p', { class: 'bx-g-old', text: 'Niêm yết ' + c.list_price }) : null,
        el('p', { class: 'bx-g-price', text: (c.price_prefix ? c.price_prefix + ' ' : '') + c.price_label }),
        (c.versions && c.versions.length) ? el('div', { class: 'bx-g-vers' }, c.versions.map(function (v) { return el('span', { text: v }); })) : null,
        el('dl', { class: 'bx-g-specs' }, specs.reduce(function (a, s) { a.push(el('dt', {}, [ic(s[0]), s[1]]), el('dd', { text: s[2] })); return a; }, [])),
        el('div', { class: 'bx-g-actions' }, [
          mkBtn('btn btn-cta', null, 'Nhận báo giá', function () { closeModal(); quote(c.id, 'Nhận báo giá'); }),
          mkBtn('btn btn-ghost', 'calculator', 'Tính trả góp', function () { closeModal(); pickLoan(c.id); scrollTo('#bs-loan'); }),
          mkBtn('btn btn-ghost', 'car', 'Lái thử', function () { closeModal(); quote(c.id, MODE_DRIVE); }),
          mkBtn('btn btn-ghost', 'share', 'Chia sẻ', function () { shareLink('xe=' + c.id); })
        ])
      ])
    ]);
    openModal(body, 'bx-garage-ov', nameEl.id);
    currentDeep = { type: 'xe' };
    if (!silent) setHash('xe=' + encodeURIComponent(id));
  }
  function mkBtn(cls, icon, label, fn) {
    var b = el('button', { type: 'button', class: cls }, [icon ? ic(icon) : null, label]);
    b.addEventListener('click', fn); return b;
  }

  /* ================= COMPARE ================= */
  var compare = [], tray = null, MAXCMP = 3, STORE = 'byd-cmp';
  var trayMin = false;
  /* Không lưu lựa chọn qua các lần tải trang: khay chỉ hiện khi khách chủ động chọn xe
     (hoặc vào bằng link chia sẻ so sánh). Dọn khoá cũ của bản trước. */
  function loadCmp() { try { localStorage.removeItem(STORE); } catch (e) {} }
  function saveCmp() {}
  function syncChecks() { $$('.cc-compare-in').forEach(function (cb) { cb.checked = compare.indexOf(cb.getAttribute('data-cmp')) !== -1; }); }
  function addCmp(id) {
    if (compare.indexOf(id) === -1) {
      if (compare.length >= MAXCMP) { toast('Tối đa ' + MAXCMP + ' xe'); syncChecks(); return false; }
      compare.push(id);
      say('Đã thêm ' + carName(byId[id]) + ' vào so sánh, đang chọn ' + compare.length + ' trên ' + MAXCMP + ' xe');
    }
    saveCmp(); renderTray(); syncChecks(); return true;
  }
  function rmCmp(id) { if (byId[id] && compare.indexOf(id) !== -1) say('Đã bỏ ' + carName(byId[id]) + ' khỏi so sánh'); compare = compare.filter(function (x) { return x !== id; }); saveCmp(); renderTray(); syncChecks(); }
  function renderTray() {
    if (!tray) { tray = el('div', { class: 'bx-tray' }); document.body.appendChild(tray); }
    tray.innerHTML = '';
    var on = compare.length > 0;
    if (!on) trayMin = false;
    tray.classList.toggle('is-on', on);
    tray.classList.toggle('is-min', on && trayMin);
    document.body.classList.toggle('has-tray', on && !trayMin);
    if (!on) return;
    tray.setAttribute('role', 'region'); tray.setAttribute('aria-label', 'Xe đang chọn để so sánh');
    if (trayMin) {
      var open = el('button', { type: 'button', class: 'bx-tray-open', 'aria-expanded': 'false' }, [ic('gauge'), 'So sánh (' + compare.length + ')', ic('chevron-up')]);
      open.addEventListener('click', function () { trayMin = false; renderTray(); var g = $('.bx-tray-go', tray); if (g) g.focus(); });
      tray.appendChild(open);
      return;
    }
    tray.appendChild(el('span', { class: 'bx-tray-lbl' }, [ic('gauge'), 'So sánh']));
    compare.forEach(function (id) {
      var chip = el('span', { class: 'bx-chip' }, [carName(byId[id]).replace(/^BYD /, ''), (function () { var b = el('button', { type: 'button', 'aria-label': 'Bỏ ' + carName(byId[id]) + ' khỏi so sánh', text: '×' }); b.addEventListener('click', function () { rmCmp(id); }); return b; })()]);
      tray.appendChild(chip);
    });
    var go = el('button', { type: 'button', class: 'btn btn-cta btn-sm bx-tray-go' + (compare.length < 2 ? ' is-dim' : '') }, ['So sánh (' + compare.length + ')']);
    go.addEventListener('click', function () { if (compare.length >= 2) openCompare(); else toast('Chọn ít nhất 2 xe'); });
    tray.appendChild(go);
    var min = el('button', { type: 'button', class: 'bx-tray-clear', 'aria-label': 'Thu gọn thanh so sánh', title: 'Thu gọn' }, [ic('chevron-down')]);
    min.addEventListener('click', function () { trayMin = true; renderTray(); var o = $('.bx-tray-open', tray); if (o) o.focus(); });
    tray.appendChild(min);
    var clr = el('button', { type: 'button', class: 'bx-tray-clear', 'aria-label': 'Bỏ chọn tất cả', title: 'Bỏ chọn tất cả' }, [ic('x')]);
    clr.addEventListener('click', function () { compare = []; saveCmp(); renderTray(); syncChecks(); });
    tray.appendChild(clr);
  }
  function openCompare(silent) {
    var cars = compare.map(function (id) { return byId[id]; }).filter(Boolean);
    if (cars.length < 2) return;
    var rows = [
      ['Giá từ', function (c) { return c.price_label; }],
      ['Số chỗ', function (c) { return c.seats ? c.seats + ' chỗ' : '—'; }],
      ['Hệ truyền động', function (c) { return c.powertrain || '—'; }],
      ['Tầm vận hành', function (c) { return c.range_km || '—'; }],
      ['Trả trước 15%', function (c) { return c.down_15 ? tr(c.down_15) : '—'; }],
      ['Phiên bản', function (c) { return (c.versions && c.versions.length) ? c.versions.join(' · ') : '—'; }],
      ['Ưu đãi', function (c) { return c.highlight || '—'; }]
    ];
    var table = el('table', { class: 'bx-cmp-table' });
    var thead = el('tr', {}, [el('td', { text: '' })].concat(cars.map(function (c) {
      return el('th', { scope: 'col' }, [el('img', { class: 'bx-cmp-photo', src: img(c.img), alt: '' }), el('b', { text: carName(c) })]);
    })));
    table.appendChild(thead);
    rows.forEach(function (r) {
      var vals = cars.map(r[1]);
      if (vals.every(function (v) { return v === '—'; })) return; // không hiện hàng rỗng
      var same = vals.every(function (v) { return v === vals[0]; });
      var trEl = el('tr', same ? { class: 'bx-cmp-same' } : {}, [el('th', { class: 'bx-cmp-k', scope: 'row', text: r[0] })].concat(vals.map(function (v) { return v === '—' ? el('td', {}, [el('span', { 'aria-hidden': 'true', text: '—' }), el('span', { class: 'sr-only', text: 'Không có' })]) : el('td', { text: v }); })));
      table.appendChild(trEl);
    });
    table.appendChild(el('tr', {}, [el('td', { text: '' })].concat(cars.map(function (c) {
      var td = el('td'); td.appendChild((function () { var bt = mkBtn('btn btn-ghost btn-sm', 'car', 'Lái thử', function () { closeModal(); quote(c.id, MODE_DRIVE); }); bt.setAttribute('aria-label', 'Lái thử ' + carName(c)); return bt; })()); return td;
    }))));
    var cmpQ = cars.map(function (c) { return encodeURIComponent(c.id); }).join(',');
    var diffToggle = el('label', { class: 'bx-cmp-diff-lbl' }, [(function () { var cb = el('input', { type: 'checkbox' }); cb.addEventListener('change', function () { scroll.classList.toggle('bx-cmp-diff', cb.checked); }); return cb; })(), ' Chỉ hiện điểm khác nhau']);
    var shareB = mkBtn('btn btn-ghost btn-sm', 'share', 'Chia sẻ', function () { shareLink('so-sanh=' + cmpQ); });
    var head = el('div', { class: 'bx-cmp-head' }, [el('h3', { id: 'bxcmp-title', text: 'So sánh xe BYD' }), diffToggle, shareB]);
    var scroll = el('div', { class: 'bx-cmp-scroll' }, [table]);
    openModal(el('div', { class: 'bx-cmp' }, [head, scroll]), 'bx-cmp-ov', 'bxcmp-title');
    currentDeep = { type: 'cmp' };
    if (!silent) setHash('so-sanh=' + cmpQ);
  }

  /* ================= FORM prefill + validate ================= */
  var MODE_DRIVE = 'Lái thử tại nhà';
  function setDeal(text) {
    var hid = $('#sc_deal'), box = $('#deal-pick'), txt = $('#deal-pick-txt');
    if (!hid || !box) return;
    hid.value = text || ''; box.hidden = !text; if (txt) txt.textContent = text || '';
  }
  function setMode(mode) {
    var radios = $$('input[name="sc_mode"]'), hit = null;
    radios.forEach(function (r) { if (r.value === mode) hit = r; });
    if (!hit && /lái thử/i.test(mode)) hit = radios.filter(function (r) { return /nhà/i.test(r.value); })[0] || radios[0];
    if (hit) { hit.checked = true; flash(hit.parentNode); }
  }
  function quote(id, mode, deal) {
    var c = byId[id];
    var carSel = $('#sc_car');
    if (c && carSel) {
      for (var i = 0; i < carSel.options.length; i++) { if (carSel.options[i].getAttribute('data-id') === c.id) { carSel.selectedIndex = i; flash(carSel); break; } }
    }
    if (mode) setMode(mode);
    if (deal !== undefined) setDeal(deal);
    scrollTo('#form');
    var ph = $('#sc_phone'); if (ph) setTimeout(function () { ph.focus(); }, REDUCED ? 0 : 500);
  }
  function pickLoan(id) { var sel = $('#loan-car'); if (sel && byId[id]) { sel.value = id; sel.dispatchEvent(new Event('change')); } }
  function flash(el2) { el2.style.transition = 'box-shadow .2s'; el2.style.boxShadow = '0 0 0 3px var(--c-accent-soft)'; setTimeout(function () { el2.style.boxShadow = ''; }, 900); }
  function initForm() {
    var form = $('.contact-form'); if (!form) return;
    var phone = $('#sc_phone'), hint = $('#sc_phone_hint');
    var re = /^0[35789][0-9]{8}$/;
    var HINT = hint ? hint.textContent : '';
    function validPhone() { return re.test((phone.value || '').trim()); }
    /* Dòng hướng dẫn trung tính; chỉ chuyển sang trạng thái lỗi khi khách đã nhập sai. */
    function mark(bad) {
      if (!hint) return;
      hint.classList.toggle('is-err', bad);
      hint.textContent = bad ? 'Số chưa đúng. ' + HINT : HINT;
      if (bad) phone.setAttribute('aria-invalid', 'true'); else phone.removeAttribute('aria-invalid');
    }
    if (phone) {
      phone.addEventListener('input', function () { if (validPhone() || !phone.value) mark(false); });
      phone.addEventListener('blur', function () { mark(!!phone.value && !validPhone()); });
    }
    var dx = $('#deal-pick-x'); if (dx) dx.addEventListener('click', function () { setDeal(''); });
    form.addEventListener('submit', function (e) {
      if (phone && !validPhone()) { e.preventDefault(); mark(true); phone.focus(); return; }
      form.classList.add('is-sending');
    });
  }

  /* ================= toast + share ================= */
  var toastEl = null, toastT = null;
  function toast(msg) {
    if (!toastEl) { toastEl = el('div', { class: 'bx-toast', role: 'status' }); document.body.appendChild(toastEl); }
    toastEl.textContent = msg; toastEl.classList.add('is-on');
    clearTimeout(toastT); toastT = setTimeout(function () { toastEl.classList.remove('is-on'); }, 2200);
  }
  function shareLink(q) {
    var url = location.origin + location.pathname + '?' + q;
    var done = function () { toast('Đã sao chép link chia sẻ'); };
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(url).then(done, function () { fallbackCopy(url, done); });
    else fallbackCopy(url, done);
  }
  function fallbackCopy(text, cb) {
    try { var ta = el('textarea', { readonly: '' }); ta.value = text; ta.style.cssText = 'position:fixed;left:-9999px'; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); cb(); }
    catch (e) { toast('Link: ' + text); }
  }

  /* ================= deep-link (hash + query) ================= */
  function matchTarget(raw) {
    var m;
    if ((m = raw.match(/(?:^|[?&#])xe=([^&#]+)/))) return { type: 'xe', val: decodeURIComponent(m[1]) };
    if ((m = raw.match(/(?:^|[?&#])so-sanh=([^&#]+)/))) return { type: 'cmp', val: decodeURIComponent(m[1]) };
    return null;
  }
  function parseHash() { return matchTarget((location.hash || '').replace(/^#/, '')); }
  function parseQuery() { return matchTarget(location.search || ''); }
  function setHash(frag) { if (!history.replaceState) return; var base = location.pathname + location.search; try { history.replaceState(null, '', frag ? base + '#' + frag : base); } catch (e) {} }
  function openTarget(p, silent) {
    if (p.type === 'xe') { if (byId[p.val]) { openGarage(p.val, silent); return true; } return false; }
    var ids = p.val.split(',').map(function (s) { return s.trim(); }).filter(function (id) { return byId[id]; });
    ids = ids.filter(function (id, i) { return ids.indexOf(id) === i; }).slice(0, MAXCMP);
    if (ids.length) { compare = ids; saveCmp(); renderTray(); syncChecks(); }
    if (ids.length >= 2) { openCompare(silent); return true; }
    return false;
  }
  function applyHash() { var p = parseHash(); if (!p) { if (currentDeep) closeModal(); return; } if (!openTarget(p, false) && currentDeep) closeModal(); }
  function initDeep() {
    var p = parseHash(); if (p) { openTarget(p, false); } else { var q = parseQuery(); if (q) openTarget(q, true); }
    window.addEventListener('hashchange', function () { if (parseHash() || currentDeep) applyHash(); });
  }

  /* ================= nav + map + fixed bars ================= */
  function initNav() {
    var toggle = $('.nav-toggle'), menu = $('.nav-menu');
    if (toggle && menu) {
      toggle.addEventListener('click', function () {
        var open = menu.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Đóng menu' : 'Mở menu');
      });
      $$('a', menu).forEach(function (a) { a.addEventListener('click', function () { menu.classList.remove('is-open'); toggle.setAttribute('aria-expanded', 'false'); }); });
    }
    var links = $$('.nav-menu a[href^="#"]');
    if ('IntersectionObserver' in window && links.length) {
      var spy = new IntersectionObserver(function (es) {
        es.forEach(function (en) { if (en.isIntersecting) links.forEach(function (a) { var on = a.getAttribute('href') === '#' + en.target.id; a.classList.toggle('is-current', on); if (on) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); }); });
      }, { rootMargin: '-45% 0px -50% 0px' });
      links.forEach(function (a) { var t = $(a.getAttribute('href')); if (t) spy.observe(t); });
    }
  }
  function initMap() {
    var card = $('.map-card'); if (!card) return;
    var btn = $('.map-load', card), src = card.getAttribute('data-embed'); if (!btn || !src) return;
    btn.addEventListener('click', function () {
      if ($('.map-frame', card)) return;
      var ok = false;
      var frame = el('iframe', { class: 'map-frame', src: src, title: 'Bản đồ showroom BYD VIG Đà Lạt', referrerpolicy: 'no-referrer-when-downgrade' });
      frame.addEventListener('load', function () { ok = true; card.classList.add('is-map'); btn.hidden = true; say('Đã tải bản đồ'); });
      card.appendChild(frame);
      btn.disabled = true; btn.textContent = 'Đang tải bản đồ…';
      setTimeout(function () {
        if (ok) return;
        frame.remove(); btn.disabled = false; btn.textContent = 'Xem bản đồ';
        toast('Chưa tải được bản đồ, bạn bấm Chỉ đường nhé');
      }, 8000);
    });
  }
  function initFixedBars() {
    var ph = (A.consultant && A.consultant.phone) || '', pd = (A.consultant && A.consultant.phone_display) || ph, zalo = (A.consultant && A.consultant.zalo) || '';
    if (ph) {
      var bar = el('div', { class: 'mobile-bar' }, [
        (function () { var a = el('a', { class: 'btn btn-cta', href: 'tel:' + ph }, [ic('phone'), ' Gọi']); return a; })(),
        (function () { var a = el('a', { class: 'btn btn-ghost', href: zalo || ('tel:' + ph), target: zalo ? '_blank' : null, rel: 'noopener' }, [ic('message'), ' Zalo']); return a; })()
      ]);
      var host = $('.site-footer') || document.body; /* trong landmark footer, vẫn position: fixed */
      host.appendChild(bar);
      var fab = el('a', { class: 'call-fab', href: 'tel:' + ph, 'aria-label': 'Gọi ' + pd }, [ic('phone'), ' Gọi ' + pd]);
      host.appendChild(fab);
    }
  }

  /* ================= theme switcher (giữ 2 giao diện, không cánh hoa) ================= */
  function initSwitcher() {
    if (!A.skinSwitch) return; // bản cho khách: không có nút đổi giao diện
    var navInner = $('.nav-inner'); if (!navInner) return;
    function isDalat() { return document.body.classList.contains('theme-dalat'); }
    var btn = el('button', { type: 'button', class: 'skin-btn', 'aria-pressed': isDalat() ? 'true' : 'false', title: 'Đổi giao diện' });
    function label() { btn.innerHTML = ''; btn.appendChild(ic('tag')); btn.appendChild(el('span', { text: isDalat() ? 'Đà Lạt' : 'Cổ điển' })); btn.setAttribute('aria-pressed', isDalat() ? 'true' : 'false'); btn.setAttribute('aria-label', 'Giao diện: ' + (isDalat() ? 'Đà Lạt' : 'Cổ điển') + '. Nhấn để đổi.'); }
    label();
    btn.addEventListener('click', function () {
      var toDalat = !isDalat();
      document.body.classList.toggle('theme-dalat', toDalat);
      try { localStorage.setItem('byd-skin', toDalat ? 'dalat' : 'classic'); } catch (e) {}
      label();
    });
    var toggle = $('.nav-toggle', navInner);
    navInner.insertBefore(btn, toggle || null);
  }

  /* ================= bindings ================= */
  function bind() {
    document.addEventListener('click', function (e) {
      var t = e.target.closest ? e.target.closest('[data-car],[data-quote-mode],.deal-cta,.cc-detail') : null;
      if (!t) return;
      if (t.classList.contains('cc-detail')) { openGarage(t.getAttribute('data-car')); return; }
      if (t.classList.contains('cc-quote')) { quote(t.getAttribute('data-car'), 'Nhận báo giá'); return; }
      if (t.classList.contains('deal-cta')) { quote(t.getAttribute('data-car') || null, t.getAttribute('data-quote-mode'), t.getAttribute('data-deal') || ''); return; }
      if (t.hasAttribute('data-quote-mode')) { quote(t.getAttribute('data-car') || (t.id === 'loan-quote' && $('#loan-car') ? $('#loan-car').value : null), t.getAttribute('data-quote-mode')); return; }
    });
    document.addEventListener('change', function (e) {
      var cb = e.target.closest ? e.target.closest('.cc-compare-in') : null;
      if (!cb) return;
      var id = cb.getAttribute('data-cmp');
      if (cb.checked) { if (!addCmp(id)) cb.checked = false; } else rmCmp(id);
    });
  }

  function init() {
    loadCmp();
    initFilter(); initLoan(); initForm(); initNav(); initMap(); initFixedBars(); initSwitcher(); bind();
    renderTray(); syncChecks(); initDeep();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
