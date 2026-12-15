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
    pause: '<path d="M9 5v14M15 5v14"/>', play: '<path d="m8 5 11 7-11 7z"/>',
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
    'chevron-left': '<path d="m15 18-6-6 6-6"/>', 'chevron-right': '<path d="m9 18 6-6-6-6"/>',
    mail: '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-10 6L2 7"/>',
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
  function initSay() {
    if (sayEl) return;
    sayEl = el('div', { class: 'sr-only', 'aria-live': 'polite', 'aria-atomic': 'true' }); // KHÔNG đặt role=status: Orca sẽ bỏ qua
    document.body.appendChild(sayEl);
  }
  function say(msg) {
    initSay();
    clearTimeout(sayT); sayEl.textContent = '';
    sayT = setTimeout(function () { sayEl.textContent = msg; }, 150);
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
      if (push) popCards(cards);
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
      var mTxt = m.toFixed(1).replace('.', ','); tweenNum(out.monthly, +m.toFixed(1));
      out.sub.textContent = 'Khoản vay ' + tr(loan) + ' · ' + n + ' tháng';
      out.down.textContent = tr(down); out.loan.textContent = tr(loan);
      out.bar.style.width = downEl.value + '%';
      downEl.setAttribute('aria-valuetext', downEl.value + '%, ' + tr(down));
      if (live && calc.ready) { clearTimeout(liveT); liveT = setTimeout(function () { live.textContent = carName(c) + ': trả hàng tháng khoảng ' + mTxt + ' triệu, trả trước ' + tr(down) + ', vay ' + tr(loan) + ' trong ' + n + ' tháng'; }, 700); }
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
  function openModal(node, cls, labelId, descIds) {
    closeModal();
    lastFocus = document.activeElement;
    overlay = el('div', { class: 'bx-overlay' + (cls ? ' ' + cls : '') });
    var box = el('div', { class: 'bx-modal', role: 'dialog', 'aria-modal': 'true' }, [
      (function () { var b = el('button', { type: 'button', class: 'bx-close', 'aria-label': 'Đóng' }, [ic('x')]); b.addEventListener('click', closeModal); return b; })(),
      node
    ]);
    if (labelId) box.setAttribute('aria-labelledby', labelId);
    if (descIds) box.setAttribute('aria-describedby', descIds);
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

    var nameEl = el('h3', { class: 'bx-g-name' }, [el('span', { id: 'bxg-' + c.id, text: carName(c) }), el('span', { class: 'sr-only', text: '. ' })]);
    var body = el('div', { class: 'bx-garage' }, [
      el('div', { class: 'bx-g-media' }, [el('img', { src: img(c.img), alt: carName(c) })]),
      el('div', {}, [
        el('span', { class: 'bx-g-type' }, [c.segment || c.powertrain || '', el('span', { class: 'sr-only', text: '. ' })]),
        nameEl,
        c.list_price ? el('p', { class: 'bx-g-old', id: 'bxg-old-' + c.id, }, ['Niêm yết ' + c.list_price, el('span', { class: 'sr-only', text: '. ' })]) : null,
        el('p', { class: 'bx-g-price', id: 'bxg-price-' + c.id }, [el('span', { class: 'sr-only', text: 'Giá bán: ' }), (c.price_prefix ? c.price_prefix + ' ' : '') + c.price_label, el('span', { class: 'sr-only', text: '. ' })]),
        (c.versions && c.versions.length) ? el('div', { class: 'bx-g-vers' }, c.versions.map(function (v) { return el('span', {}, [v, el('span', { class: 'sr-only', text: '. ' })]); })) : null,
        el('dl', { class: 'bx-g-specs' }, specs.reduce(function (a, s) { a.push(el('dt', {}, [ic(s[0]), s[1], el('span', { class: 'sr-only', text: ': ' })]), el('dd', {}, [String(s[2]), el('span', { class: 'sr-only', text: '. ' })])); return a; }, [])),
        el('div', { class: 'bx-g-actions' }, [
          mkBtn('btn btn-cta', null, 'Nhận báo giá', function () { closeModal(); quote(c.id, 'Nhận báo giá'); }),
          mkBtn('btn btn-ghost', 'calculator', 'Tính trả góp', function () { closeModal(); pickLoan(c.id); scrollTo('#bs-loan'); }),
          mkBtn('btn btn-ghost', 'car', 'Lái thử', function () { closeModal(); quote(c.id, MODE_DRIVE); }),
          mkBtn('btn btn-ghost', 'share', 'Chia sẻ', function () { shareLink('xe=' + c.id); })
        ])
      ])
    ]);
    openModal(body, 'bx-garage-ov', 'bxg-' + c.id, (c.list_price ? 'bxg-old-' + c.id + ' ' : '') + 'bxg-price-' + c.id);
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
    if (text) say('Đã ghi ưu đãi vào form: ' + text);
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
    if (!toastEl) { toastEl = el('div', { class: 'bx-toast', 'aria-hidden': 'true' }); document.body.appendChild(toastEl); }
    toastEl.textContent = msg; toastEl.classList.add('is-on');
    say(msg); /* toast chỉ để nhìn; lời đọc đi qua vùng thông báo có sẵn */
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
    var toggle = $('.nav-toggle'), menus = $$('.nav-menu, .vig-menu');
    function closeMenus() {
      menus.forEach(function (m) { m.classList.remove('is-open'); });
      if (toggle) { toggle.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-label', 'Mở menu'); }
    }
    if (toggle && menus.length) {
      toggle.addEventListener('click', function () {
        var open = !menus[0].classList.contains('is-open');
        menus.forEach(function (m) { m.classList.toggle('is-open', open); });
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Đóng menu' : 'Mở menu');
      });
      menus.forEach(function (m) { $$('a', m).forEach(function (a) { a.addEventListener('click', closeMenus); }); });
    }

    /* Giao diện VIG: bảng lớn "Sản phẩm" / "Dịch vụ". Mở bằng rê chuột (màn rộng), bấm, hoặc Enter/Space; Esc để đóng. */
    var has = $$('.vm-has'), wide = window.matchMedia('(min-width: 1101px)');
    function setMega(h, open) { h.classList.toggle('is-open', open); $('.vm-top', h).setAttribute('aria-expanded', open ? 'true' : 'false'); }
    function closeMegas(except) { has.forEach(function (h) { if (h !== except) setMega(h, false); }); }
    has.forEach(function (h) {
      var top = $('.vm-top', h), t = null, hoverAt = 0;
      top.addEventListener('click', function () {
        if (Date.now() - hoverAt < 400) return; // vừa mở do rê chuột: cú bấm theo sau không đóng lại
        var open = !h.classList.contains('is-open'); closeMegas(h); setMega(h, open);
      });
      h.addEventListener('mouseenter', function () { if (!wide.matches) return; clearTimeout(t); if (!h.classList.contains('is-open')) { hoverAt = Date.now(); closeMegas(h); setMega(h, true); } });
      h.addEventListener('mouseleave', function () { if (!wide.matches) return; t = setTimeout(function () { setMega(h, false); }, 200); });
      h.addEventListener('focusout', function (e) { if (wide.matches && e.relatedTarget && !h.contains(e.relatedTarget)) setMega(h, false); });
      $('.vm-mega', h).addEventListener('click', function (e) {
        if (!e.target.closest('a,button')) return;
        /* đưa focus về nút đang còn nhìn thấy trước khi đóng bảng, để hộp chi tiết xe biết trả focus về đâu */
        var back = wide.matches ? top : toggle; if (back) back.focus({ preventScroll: true });
        setMega(h, false); closeMenus();
      });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape' || overlay) return;
      var o = $('.vm-has.is-open'); if (o) { setMega(o, false); $('.vm-top', o).focus(); }
    });
    document.addEventListener('click', function (e) { if (has.length && !(e.target.closest && e.target.closest('.vm-has'))) closeMegas(); });

    var links = $$('.nav-menu a[href^="#"], .vig-menu > a[href^="#"], .vig-menu [data-spy]');
    function hrefOf(a) { return a.getAttribute('data-spy') || a.getAttribute('href'); }
    if ('IntersectionObserver' in window && links.length) {
      var spy = new IntersectionObserver(function (es) {
        es.forEach(function (en) { if (en.isIntersecting) links.forEach(function (a) { var on = hrefOf(a) === '#' + en.target.id; a.classList.toggle('is-current', on); if (on) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); }); });
      }, { rootMargin: '-45% 0px -50% 0px' });
      var seen = {};
      links.forEach(function (a) { var k = hrefOf(a); if (seen[k]) return; seen[k] = 1; var t = $(k); if (t) spy.observe(t); });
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
        /* Giao diện VIG (theo trang mẫu): 3 ô Gọi điện / Gửi SMS / Zalo; .mb-x và .mb-sms chỉ hiện ở VIG */
        (function () { var a = el('a', { class: 'btn btn-cta', href: 'tel:' + ph }, [ic('phone'), el('span', {}, [' Gọi', el('span', { class: 'mb-x', text: ' điện' })])]); return a; })(),
        (function () { var a = el('a', { class: 'btn btn-ghost mb-sms', href: 'sms:' + ph }, [ic('mail'), el('span', { text: ' Gửi SMS' })]); return a; })(),
        (function () { var a = el('a', { class: 'btn btn-ghost', href: zalo || ('tel:' + ph), target: zalo ? '_blank' : null, rel: 'noopener' }, [ic('message'), el('span', { text: ' Zalo' })]); return a; })()
      ]);
      var host = $('.site-footer') || document.body; /* trong landmark footer, vẫn position: fixed */
      host.appendChild(bar);
      var fab = el('a', { class: 'call-fab', href: 'tel:' + ph, 'aria-label': 'Gọi ' + pd }, [ic('phone'), el('span', { class: 'fab-txt', text: ' Gọi ' + pd })]);
      host.appendChild(fab);
      host.appendChild(el('a', { class: 'sms-fab', href: 'sms:' + ph, 'aria-label': 'Gửi tin nhắn SMS' }, [ic('mail')]));
      if (zalo) host.appendChild(el('a', { class: 'zalo-fab', href: zalo, target: '_blank', rel: 'noopener', 'aria-label': 'Nhắn Zalo' }, [ic('message')]));
      var up = el('button', { type: 'button', class: 'to-top', 'aria-label': 'Lên đầu trang' }, [ic('chevron-up')]);
      up.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: REDUCED ? 'auto' : 'smooth' }); var m = $('#main'); if (m) m.focus({ preventScroll: true }); });
      window.addEventListener('scroll', function () { up.classList.toggle('is-on', window.pageYOffset > 700); }, { passive: true });
      host.appendChild(up);
    }
  }

  /* ================= theme switcher (giữ 2 giao diện, không cánh hoa) ================= */
  function initSwitcher() {
    if (!A.skinSwitch) return; // bản cho khách: không có nút đổi giao diện
    var navInner = $('.nav-inner'); if (!navInner) return;
    var ORDER = ['vig', 'dalat', 'classic'], NAMES = { vig: 'VIG', dalat: 'Đà Lạt', classic: 'Cổ điển' }, bc = document.body.classList;
    function curSkin() { return bc.contains('theme-vig') ? 'vig' : (bc.contains('theme-dalat') ? 'dalat' : 'classic'); }
    var btn = el('button', { type: 'button', class: 'skin-btn', title: 'Đổi giao diện' });
    function label() { var n = NAMES[curSkin()]; btn.innerHTML = ''; btn.appendChild(ic('tag')); btn.appendChild(el('span', { text: n })); btn.setAttribute('aria-label', 'Giao diện: ' + n + '. Nhấn để đổi.'); }
    label();
    btn.addEventListener('click', function () {
      var next = ORDER[(ORDER.indexOf(curSkin()) + 1) % ORDER.length];
      bc.toggle('theme-dalat', next !== 'classic'); bc.toggle('theme-vig', next === 'vig');
      try { localStorage.setItem('byd-skin', next); } catch (e) {}
      label(); say('Đã đổi sang giao diện ' + NAMES[next]);
      document.dispatchEvent(new Event('byd-skin'));
      place(); btn.focus({ preventScroll: true });
    });
    var toggle = $('.nav-toggle', navInner), wideNav = window.matchMedia('(min-width: 1101px)');
    function place() {
      var last = curSkin() === 'vig' && wideNav.matches, had = document.activeElement === btn;
      if (last) { if (navInner.lastElementChild !== btn) navInner.appendChild(btn); }
      else if (btn.nextElementSibling !== toggle) navInner.insertBefore(btn, toggle || null);
      if (had) btn.focus({ preventScroll: true });
    }
    if (wideNav.addEventListener) wideNav.addEventListener('change', place);
    place();
  }

  function isVig() { return document.body.classList.contains('theme-vig'); }
  /* Nút chú thích ở hero: ở giao diện VIG nó là liên kết sang trang chi tiết, ở giao diện khác nó mở hộp chi tiết */
  function capRole() {
    var cap = $('#hero-cap'); if (!cap) return;
    var page = isVig() && A.pages && A.pages[cap.getAttribute('data-car')];
    if (page) { cap.setAttribute('role', 'link'); cap.removeAttribute('aria-haspopup'); cap.setAttribute('data-href', page); }
    else { cap.removeAttribute('role'); cap.setAttribute('aria-haspopup', 'dialog'); }
  }

  /* ================= bindings ================= */
  function bind() {
    document.addEventListener('click', function (e) {
      var t = e.target.closest ? e.target.closest('[data-car],[data-quote-mode],.deal-cta,.cc-detail') : null;
      if (!t) return;
      if (t.classList.contains('cc-detail')) {
        /* Giao diện VIG: xe đã có trang chi tiết thì sang trang đó (như trang mẫu), không mở hộp chi tiết */
        var page = isVig() && A.pages && A.pages[t.getAttribute('data-car')];
        if (page) { window.location.href = page; return; }
        openGarage(t.getAttribute('data-car')); return;
      }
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


  /* ================= CHUYỂN ĐỘNG =================
     Tất cả tắt khi người dùng bật "giảm chuyển động". Không có hiệu ứng tự chạy nào dài quá 5 giây (WCAG 2.2.2). */
  function tweenNum(node, to) {
    var txt = to.toFixed(1).replace('.', ',');
    var from = parseFloat(String(node.textContent).replace(',', '.'));
    if (REDUCED || !calc_ready_flag || isNaN(from) || from === to) { node.textContent = txt; return; }
    var t0 = null, id = (node._tw = (node._tw || 0) + 1);
    node.classList.remove('is-bump'); void node.offsetWidth; node.classList.add('is-bump');
    function step(t) {
      if (node._tw !== id) return;
      if (t0 === null) t0 = t;
      var k = Math.min(1, (t - t0) / 380), e = 1 - Math.pow(1 - k, 3);
      node.textContent = k < 1 ? (from + (to - from) * e).toFixed(1).replace('.', ',') : txt;
      if (k < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  var calc_ready_flag = false;
  function popCards(cards) {
    if (REDUCED) return;
    var i = 0;
    cards.forEach(function (c) {
      if (c.hidden) return;
      c.classList.remove('rv', 'is-in', 'is-pop'); c.style.removeProperty('--rv-d'); void c.offsetWidth;
      c.style.animationDelay = (i++ * 55) + 'ms'; c.classList.add('is-pop');
      c.addEventListener('animationend', function done() { c.classList.remove('is-pop'); c.style.animationDelay = ''; c.removeEventListener('animationend', done); });
    });
  }
  function initMotion() {
    if (REDUCED) return;
    /* 1) Hiện dần khi cuộn tới: chỉ áp cho phần tử đang nằm DƯỚI màn hình, nên không có gì nhấp nháy lúc tải */
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (es) {
        es.forEach(function (e) {
          if (!e.isIntersecting) return;
          var n = e.target; io.unobserve(n); n.classList.add('is-in');
          setTimeout(function () { n.classList.remove('rv', 'rv-left', 'rv-right', 'rv-zoom', 'is-in'); n.style.removeProperty('--rv-d'); }, 1100);
        });
      }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
      var vh = window.innerHeight;
      var groups = [
        ['.section .sec-title, .section .sec-lead, .filter-wrap', '', 0],
        ['#car-grid .car-card', '', 80],
        ['.deal-grid .deal-card', 'rv-zoom', 110],
        ['.loan-form', 'rv-left', 0], ['.loan-out', 'rv-right', 0],
        ['.drive-info', 'rv-left', 0], ['.lead-card', 'rv-right', 0],
        ['.sale-card', 'rv-left', 0], ['.map-card', 'rv-right', 0],
        ['.site-footer .footer-col', '', 90]
      ];
      groups.forEach(function (g) {
        var rowTop = null, k = 0;
        $$(g[0]).forEach(function (n) {
          var r = n.getBoundingClientRect();
          if (r.top < vh * 0.92 || n.hidden) return;         /* đang thấy sẵn → để yên */
          if (rowTop === null || Math.abs(r.top - rowTop) > 8) { rowTop = r.top; k = 0; }
          n.classList.add('rv'); if (g[1]) n.classList.add(g[1]);
          if (g[2]) n.style.setProperty('--rv-d', (k++ * g[2]) + 'ms');
          io.observe(n);
        });
      });
    }
    /* Người dùng bàn phím: ngay lần Tab đầu tiên, hiện hết mọi thứ và bỏ hiệu ứng trượt,
       để phần tử đang focus không bị xê dịch hay nằm dưới thanh nổi giữa chừng. */
    document.addEventListener('keydown', function unveil(e) {
      if (e.key !== 'Tab') return;
      document.removeEventListener('keydown', unveil);
      document.documentElement.classList.add('kbd-nav');
      $$('.rv').forEach(function (n) { n.classList.remove('rv', 'rv-left', 'rv-right', 'rv-zoom', 'is-in'); n.style.removeProperty('--rv-d'); });
    });
    /* 2) Thanh tiến độ cuộn + bóng đổ cho nav.
       KHÔNG làm parallax cho hero: ghi style lúc đang cuộn làm WebKit/Safari kẹt thao tác cuộn mượt tới neo. */
    var bar = el('div', { class: 'scroll-bar', 'aria-hidden': 'true' }); document.body.appendChild(bar);
    var nav = $('.site-nav'), tick = false;
    function onScroll() {
      tick = false; if (window.__noScrollFx) return;
      var y = window.pageYOffset, max = document.documentElement.scrollHeight - window.innerHeight;
      bar.style.transform = 'scaleX(' + (max > 0 ? Math.min(1, y / max) : 0) + ')';
      if (nav) nav.classList.toggle('is-scrolled', y > 12);
    }
    window.addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(onScroll); } }, { passive: true });
    onScroll();
  }

  /* ================= HERO: đổi xe =================
     Bấm ảnh nhỏ để đổi xe. Tự chuyển 4 giây/lần, có nút tạm dừng (WCAG 2.2.2);
     dừng khi rê chuột/focus vào, dừng hẳn khi người dùng tự chọn xe, dùng bàn phím, hoặc bật "giảm chuyển động". */
  function initHeroShow() {
    var box = $('#hero-show'), thumbsBox = $('#hero-thumbs'), cap = $('#hero-cap');
    if (!box || !thumbsBox) return;
    var imgs = $$('.hero-car', box), thumbs = $$('.hero-thumb', thumbsBox), kvs = $$('.hero-kv-img');
    function loadKv(n) { if (n && n.getAttribute('data-src')) { n.srcset = n.getAttribute('data-srcset') || ''; n.src = n.getAttribute('data-src'); n.removeAttribute('data-src'); } }
    function loadAllKv() { if (document.body.classList.contains('theme-vig')) kvs.forEach(loadKv); }
    function tagOf(c) { return [c.segment, c.spec_line].filter(Boolean).join(' · '); }
    if (imgs.length < 2) return;
    thumbsBox.hidden = false;
    var cur = 0, timer = null, stopped = REDUCED, hold = false, visible = true;
    var pauseBtn = el('button', { type: 'button', class: 'hero-pause', 'aria-label': 'Tạm dừng tự đổi xe' }, [ic('pause')]);
    function show(i, announce) {
      i = (i + imgs.length) % imgs.length; if (i === cur) return;
      var prev = imgs[cur], next = imgs[i];
      imgs.forEach(function (n) { n.classList.remove('is-out'); });
      prev.classList.remove('is-on'); prev.classList.add('is-out');
      next.classList.add('is-on');
      if (kvs.length === imgs.length) { if (document.body.classList.contains('theme-vig')) loadKv(kvs[i]); kvs.forEach(function (n, k) { n.classList.toggle('is-on', k === i); }); }
      thumbs.forEach(function (t, k) { t.classList.toggle('is-on', k === i); t.setAttribute('aria-pressed', k === i ? 'true' : 'false'); });
      cur = i; slideTabs(true);
      var c = byId[next.getAttribute('data-id')];
      if (c && cap) {
        var price = (c.price_prefix ? c.price_prefix + ' ' : '') + c.price_label;
        cap.setAttribute('data-car', c.id); capRole();
        $('.hero-cap-name', cap).textContent = carName(c);
        $('.hero-cap-price', cap).textContent = price;
        var tg = $('.hero-cap-tag', cap); if (tg) tg.textContent = thumbs[i].getAttribute('data-tag') || tagOf(c);
        cap.classList.remove('is-swap'); void cap.offsetWidth; cap.classList.add('is-swap');
        if (announce) say(carName(c) + ', ' + price);
      }
    }
    /* Giao diện VIG: danh sách chỉ hiện vài dòng, tự trượt để dòng đang chọn luôn nằm trong khung */
    var win = $('.hero-thumbs-in', thumbsBox);
    function slideTabs(anim) {
      if (!win || !thumbs.length) return;
      var h = thumbs[0].offsetHeight; if (!h || win.scrollHeight <= win.clientHeight + 1) return;
      var vis = Math.max(1, Math.round(win.clientHeight / h));
      var first = Math.max(0, Math.min(cur - (vis > 1 ? 1 : 0), thumbs.length - vis));
      if (win.scrollTo) win.scrollTo({ top: first * h, behavior: anim && !REDUCED ? 'smooth' : 'auto' }); else win.scrollTop = first * h;
    }
    window.addEventListener('resize', function () { slideTabs(false); });
    document.addEventListener('byd-skin', function () { slideTabs(false); capRole(); });
    capRole();
    function tickNext() { if (!stopped && !hold && visible && !document.hidden) show(cur + 1, false); }
    function setStopped(v) {
      stopped = v;
      pauseBtn.textContent = ''; pauseBtn.appendChild(ic(v ? 'play' : 'pause'));
      pauseBtn.setAttribute('aria-label', v ? 'Tiếp tục tự đổi xe' : 'Tạm dừng tự đổi xe');
      clearInterval(timer); timer = null;
      if (!v) timer = setInterval(tickNext, 4000);
    }
    thumbs.forEach(function (t, k) { t.addEventListener('click', function () { setStopped(true); show(k, true); }); });
    pauseBtn.addEventListener('click', function () { setStopped(!stopped); say(stopped ? 'Đã tạm dừng tự đổi xe' : 'Đang tự đổi xe'); });
    thumbsBox.appendChild(pauseBtn);
    [['hero-prev', 'chevron-left', 'Xe trước', -1], ['hero-next', 'chevron-right', 'Xe tiếp theo', 1]].forEach(function (d) {
      var b = el('button', { type: 'button', class: 'hero-step ' + d[0], 'aria-label': d[2] }, [ic(d[1])]);
      b.addEventListener('click', function () { setStopped(true); show(cur + d[3], true); });
      if (d[3] < 0) thumbsBox.insertBefore(b, pauseBtn); else thumbsBox.appendChild(b);
    });
    box.addEventListener('mouseenter', function () { hold = true; });
    box.addEventListener('mouseleave', function () { hold = false; });
    box.addEventListener('focusin', function () { hold = true; });
    box.addEventListener('focusout', function () { hold = false; });
    document.addEventListener('keydown', function onTab(e) { if (e.key === 'Tab') { document.removeEventListener('keydown', onTab); if (!stopped) setStopped(true); } });
    if ('IntersectionObserver' in window) new IntersectionObserver(function (es) { visible = es[0].isIntersecting; }).observe(box);
    setStopped(stopped);
    setTimeout(loadAllKv, 1200); document.addEventListener('byd-skin', loadAllKv);
  }

  /* ================= BĂNG CHUYỀN (giao diện VIG) =================
     Lặp vô hạn, kéo được bằng chuột / tay, tự chạy và có nút tạm dừng (WCAG 2.2.2).
     Dừng khi rê chuột hoặc focus vào; dừng hẳn khi dùng bàn phím hoặc bật "giảm chuyển động". */
  function initCarousels() {
    $$('.vig-carousel').forEach(function (box) {
      var track = $('.vc-track', box); if (!track) return;
      var items = Array.prototype.slice.call(track.children), n = items.length; if (n < 2) return;
      var what = box.getAttribute('data-label') || 'mục';
      function copies() {
        return items.map(function (it, k) {
          var c = it.cloneNode(true);
          c.setAttribute('aria-hidden', 'true'); c.setAttribute('tabindex', '-1'); c.setAttribute('data-copy', k); c.removeAttribute('id');
          return c;
        });
      }
      var before = copies(), after = copies(), first = track.firstChild;
      before.forEach(function (c) { track.insertBefore(c, first); });
      after.forEach(function (c) { track.appendChild(c); });

      var i = n, timer = null, x0 = null, dx = 0, stopped = REDUCED, hold = false, visible = false, dragged = false;
      var center = box.classList.contains('is-center');
      function step() { return items[0].offsetWidth + (parseFloat(getComputedStyle(track).columnGap) || 0); }
      function pos() { return -i * step() + (center ? (box.clientWidth - items[0].offsetWidth) / 2 : 0); }
      function draw(anim) {
        if (!items[0].offsetWidth) return; // giao diện khác: khối đang ẩn
        track.style.transition = anim && !REDUCED ? 'transform .6s ease' : 'none';
        track.style.transform = 'translateX(' + (pos() + dx) + 'px)';
      }
      function wrap() { if (i >= 2 * n) i -= n; else if (i < n) i += n; else return; draw(false); }
      track.addEventListener('transitionend', function (e) { if (e.target === track) wrap(); });
      function go(d) { wrap(); void track.offsetWidth; i += d; draw(true); if (REDUCED) wrap(); }

      var prev = el('button', { type: 'button', class: 'vc-btn', 'aria-label': 'Xem ' + what + ' trước' }, [ic('chevron-left')]);
      var next = el('button', { type: 'button', class: 'vc-btn', 'aria-label': 'Xem ' + what + ' tiếp theo' }, [ic('chevron-right')]);
      var pause = el('button', { type: 'button', class: 'vc-btn vc-pause' });
      function setStopped(v) {
        stopped = v;
        pause.textContent = ''; pause.appendChild(ic(v ? 'play' : 'pause'));
        pause.setAttribute('aria-label', v ? 'Tiếp tục tự chuyển ' + what : 'Tạm dừng tự chuyển ' + what);
        clearInterval(timer); timer = null;
        if (!v) timer = setInterval(function () { if (!hold && visible && x0 === null && !document.hidden) go(1); }, +box.getAttribute('data-delay') || 4000);
      }
      prev.addEventListener('click', function () { setStopped(true); go(-1); });
      next.addEventListener('click', function () { setStopped(true); go(1); });
      pause.addEventListener('click', function () { setStopped(!stopped); say(stopped ? 'Đã tạm dừng' : 'Đang tự chuyển'); });
      box.appendChild(el('div', { class: 'vc-ctrl' }, [prev, pause, next]));

      box.addEventListener('mouseenter', function () { hold = true; });
      box.addEventListener('mouseleave', function () { hold = false; });
      box.addEventListener('focusin', function (e) {
        hold = true;
        var it = e.target.closest ? e.target.closest('.vc-track > *') : null, k = it ? items.indexOf(it) : -1;
        box.scrollLeft = 0; // trình duyệt tự cuộn khung khi focus vào thẻ khuất: trả về 0, tự mình đưa thẻ vào giữa
        if (k !== -1 && (i % n) !== k) { wrap(); i = n + k; draw(true); }
      });
      box.addEventListener('focusout', function () { hold = false; });
      box.addEventListener('scroll', function () { if (box.scrollLeft) box.scrollLeft = 0; });
      document.addEventListener('keydown', function onTab(e) { if (e.key === 'Tab') { document.removeEventListener('keydown', onTab); if (!stopped) setStopped(true); } });

      box.addEventListener('dragstart', function (e) { e.preventDefault(); });
      track.addEventListener('pointerdown', function (e) { if (e.button) return; wrap(); x0 = e.clientX; dx = 0; dragged = false; });
      window.addEventListener('pointermove', function (e) { if (x0 === null) return; dx = e.clientX - x0; if (Math.abs(dx) > 8) dragged = true; draw(false); });
      function end() {
        if (x0 === null) return;
        var d = dx; x0 = null; dx = 0;
        go(Math.abs(d) > 60 ? -(d > 0 ? 1 : -1) * Math.max(1, Math.round(Math.abs(d) / step())) : 0);
      }
      window.addEventListener('pointerup', end); window.addEventListener('pointercancel', end);
      box.addEventListener('click', function (e) {
        if (dragged) { e.preventDefault(); e.stopPropagation(); dragged = false; return; }
        /* bấm vào bản sao (thẻ lặp ở hai đầu): focus thẻ gốc để hộp thoại trả focus về đúng chỗ */
        var c = e.target.closest ? e.target.closest('[data-copy]') : null;
        if (c) { var o = items[+c.getAttribute('data-copy')]; if (o) { i = n + items.indexOf(o); draw(false); o.focus({ preventScroll: true }); } }
      }, true);

      window.addEventListener('resize', function () { draw(false); });
      document.addEventListener('byd-skin', function () { draw(false); });
      if ('IntersectionObserver' in window) new IntersectionObserver(function (es) { visible = es[0].isIntersecting; if (visible) draw(false); }).observe(box); else visible = true;
      draw(false); setStopped(stopped);
    });
  }

  /* ================= VIDEO thương hiệu (giao diện VIG) =================
     Chỉ nạp khi cuộn tới; tự phát không tiếng, có nút tạm dừng; "giảm chuyển động" thì không tự phát. */
  function initVideo() {
    var v = $('.vig-video'), b = $('.vig-video-btn'); if (!v || !b) return;
    var want = !REDUCED, loaded = false;
    function label() { var on = !v.paused; b.textContent = ''; b.appendChild(ic(on ? 'pause' : 'play')); b.setAttribute('aria-label', on ? 'Tạm dừng video' : 'Phát video'); }
    function load() { if (!loaded) { loaded = true; v.src = v.getAttribute('data-src'); } }
    function play() { load(); var p = v.play(); if (p && p.catch) p.catch(function () {}); }
    b.addEventListener('click', function () { if (v.paused) { want = true; play(); } else { want = false; v.pause(); } });
    v.addEventListener('play', label); v.addEventListener('pause', label);
    if ('IntersectionObserver' in window) new IntersectionObserver(function (es) { if (es[0].isIntersecting) { if (want) play(); } else if (!v.paused) v.pause(); }, { threshold: 0.25 }).observe(v);
    label();
  }

  /* Hộp "Đăng ký lái thử" tự mở (giao diện VIG, như trang mẫu): sau data-delay giây, mỗi phiên duyệt một lần.
     Không mở khi khách đang gõ vào ô nhập, đang mở menu hay hộp thoại khác, hoặc vừa gửi form xong. */
  function initPopup() {
    var d = $('#vig-pop'); if (!d || typeof d.showModal !== 'function') return;
    var KEY = 'byd-pop-seen', tries = 0;
    function seen() { try { return sessionStorage.getItem(KEY) === '1'; } catch (e) { return false; } }
    function mark() { try { sessionStorage.setItem(KEY, '1'); } catch (e) {} }
    function busy() {
      var a = document.activeElement, tag = a ? a.tagName : '';
      return /^(INPUT|TEXTAREA|SELECT)$/.test(tag) || !!$('dialog[open]') || document.body.classList.contains('bx-noscroll') || !!$('.vig-menu.is-open, .vm-has.is-open') || document.hidden;
    }
    function open() {
      if (seen() || !isVig()) return;
      if (busy()) { if (++tries < 12) setTimeout(open, 5000); return; }
      mark(); d.showModal(); d.focus(); /* tiêu điểm vào hộp, không tự bật bàn phím trên điện thoại */
    }
    $('.vig-pop-x', d).addEventListener('click', function () { d.close(); });
    d.addEventListener('click', function (e) { if (e.target === d) d.close(); }); /* bấm ra ngoài hộp */
    if (/[?&]lead=/.test(location.search)) { mark(); return; }
    setTimeout(open, (+d.getAttribute('data-delay') || 15) * 1000);
  }

  function init() {
    initSay();
    loadCmp();
    initFilter(); initLoan(); initForm(); initNav(); initMap(); initFixedBars(); initSwitcher(); bind();
    renderTray(); syncChecks(); initDeep();
    initHeroShow(); initCarousels(); initVideo(); calc_ready_flag = true; initMotion(); initPopup();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
