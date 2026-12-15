/*!
 * BYD Sync – render dữ liệu byd-sync.json vào theme Simple Car
 * Cấu hình (in ra từ functions.php):
 *   window.BYD_SYNC = { jsonUrl: '.../data/byd-sync.json', imgBase: '.../assets/images/byd/' }
 * Hoặc truyền thẳng dữ liệu: window.BYD_SYNC = { data: {...} }
 */
(function () {
  'use strict';

  var CFG = window.BYD_SYNC || {};
  var REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var D; // data

  /* ---------- helpers ---------- */
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function h(tag, attrs, kids) {
    var e = document.createElement(tag);
    if (attrs) for (var k in attrs) {
      if (attrs[k] == null || attrs[k] === false) continue;
      if (k === 'class') e.className = attrs[k];
      else if (k === 'text') e.textContent = attrs[k];
      else if (k === 'style') e.style.cssText = attrs[k];
      else if (k.indexOf('on') === 0) e.addEventListener(k.slice(2), attrs[k]);
      else e.setAttribute(k, attrs[k]);
    }
    (kids || []).forEach(function (c) {
      if (c == null || c === false) return;
      e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
    });
    return e;
  }
  function icon(name) { return h('i', { class: 'fa ' + name, 'aria-hidden': 'true' }); }
  function img(file) {
    if (!file) return '';
    if (/^https?:|^\//.test(file)) return file;
    return (CFG.imgBase || D.meta.img_base_remote) + file;
  }
  function carById(id) { return D.cars.filter(function (c) { return c.id === id; })[0]; }
  function tr(n) { // triệu -> chuỗi hiển thị
    if (n >= 1000) return (n / 1000).toFixed(3).replace('.', ',') + ' tỷ';
    return Math.round(n).toLocaleString('vi-VN') + ' tr';
  }
  function scrollToEl(el) {
    if (!el) return;
    var nav = $('.site-nav');
    var off = nav ? nav.offsetHeight + 12 : 0;
    window.scrollTo({ top: el.getBoundingClientRect().top + window.pageYOffset - off, behavior: REDUCED ? 'auto' : 'smooth' });
  }
  function tween(from, to, ms, step) {
    if (REDUCED) { step(to); return; }
    var t0 = performance.now();
    (function f(now) {
      var p = Math.min(1, (now - t0) / ms), e = 1 - Math.pow(1 - p, 3);
      step(from + (to - from) * e);
      if (p < 1) requestAnimationFrame(f);
    })(t0);
  }

  /* ---------- reveal on scroll (stagger) ---------- */
  var io = ('IntersectionObserver' in window) && !REDUCED ? new IntersectionObserver(function (es) {
    es.forEach(function (en) {
      if (!en.isIntersecting) return;
      var el = en.target;
      el.classList.add('is-in');
      if (el.__onIn) el.__onIn();
      io.unobserve(el);
    });
  }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' }) : null;

  function reveal(el, i, onIn) {
    el.classList.add('bs-reveal');
    el.style.setProperty('--d', ((i || 0) * 80) + 'ms');
    el.__onIn = onIn;
    if (io) io.observe(el); else { el.classList.add('is-in'); if (onIn) onIn(); }
  }

  /* ---------- HERO ---------- */
  function renderHero() {
    var hero = $('.hero'); if (!hero) return;
    var s1 = $('.hero-sub-1', hero), t = $('.hero-title', hero), s2 = $('.hero-sub-2', hero);
    if (s1) s1.textContent = D.hero.eyebrow;
    if (t) {
      t.textContent = '';
      D.hero.title.split(' ').forEach(function (w, i) {
        t.appendChild(h('span', { class: 'bs-word', style: '--d:' + (i * 90) + 'ms', text: w }));
        t.appendChild(document.createTextNode(' '));
      });
    }
    if (s2) s2.textContent = D.hero.subtitle;
    var box = $('.container', hero);
    if (box && !$('.bs-chips', box)) {
      var chips = h('div', { class: 'bs-chips' }, D.hero.chips.map(function (c, i) {
        return h('span', { class: 'bs-chip', style: '--d:' + (400 + i * 120) + 'ms' }, [icon('fa-check'), ' ' + c]);
      }));
      var cta = h('div', { class: 'bs-hero-cta' }, [
        h('a', { href: '#gia-ban', class: 'btn bs-btn-glow' }, ['Xem bảng giá']),
        h('a', { href: 'tel:' + D.consultant.phone, class: 'btn bs-btn-ghost' }, [icon('fa-phone'), ' ' + D.consultant.phone_display])
      ]);
      var carsImg = $('.hero-cars', box);
      box.insertBefore(chips, carsImg || null);
      box.insertBefore(cta, carsImg || null);
    }
    hero.classList.add('bs-hero-ready');
    // parallax ảnh xe
    var cars = $('.hero-cars', hero);
    if (cars && !REDUCED) {
      var ticking = false;
      window.addEventListener('scroll', function () {
        if (ticking) return; ticking = true;
        requestAnimationFrame(function () {
          var y = Math.min(window.pageYOffset, 600);
          cars.style.transform = 'translate3d(0,' + (y * 0.18) + 'px,0) scale(' + (1 + y / 6000) + ')';
          ticking = false;
        });
      }, { passive: true });
    }
  }

  /* ---------- NHÓM XE (thay khối "Chọn mẫu xe theo thương hiệu") ---------- */
  var state = { group: 'all', loanCar: null };

  function renderGroups() {
    var grid = $('.brand-grid'); if (!grid) return;
    var sec = grid.closest('section');
    var title = $('.sec-title', sec), lead = $('.lead', sec);
    if (title) title.textContent = 'Chọn dòng xe BYD';
    if (lead) lead.textContent = 'Xe điện, Super Hybrid hay MPV gia đình – chọn nhóm để lọc nhanh bảng giá tháng ' + D.meta.price_month + '.';
    grid.innerHTML = '';
    D.groups.forEach(function (g, i) {
      var count = g.id === 'all' ? D.cars.length : D.cars.filter(function (c) { return c.group === g.id; }).length;
      var card = h('button', { type: 'button', class: 'brand-card bs-group', 'data-group': g.id, onclick: function () { setGroup(g.id); scrollToEl($('#gia-ban')); } }, [
        h('img', { src: img(g.img), alt: g.label, loading: 'lazy' }),
        h('h4', { text: g.label }),
        h('span', { class: 'bs-count', text: count + ' mẫu xe' })
      ]);
      grid.appendChild(card);
      reveal(card, i);
    });
  }

  /* ---------- BẢNG GIÁ (#gia-ban) ---------- */
  function carCard(c) {
    var specs = [
      ['fa-bolt', c.type],
      ['fa-road', c.range],
      ['fa-money', 'Trả trước 15% ≈ ' + tr(c.down_payment)]
    ];
    var priceNum = h('span', { class: 'bs-num', text: c.price_label });
    var card = h('article', { class: 'car-card bs-car', 'data-group': c.group, 'data-id': c.id }, [
      c.badge ? h('span', { class: 'bs-badge', text: c.badge }) : null,
      h('h4', { text: c.name }),
      h('div', { class: 'bs-photo' }, [h('img', { class: 'car-photo', src: img(c.img), alt: 'BYD ' + c.name, loading: 'lazy' })]),
      h('div', { class: 'car-body' }, [
        h('p', { class: 'bs-old', text: c.old_label }),
        h('ul', { class: 'car-specs' }, specs.map(function (s) { return h('li', null, [icon(s[0]), ' ' + s[1]]); })),
        c.versions.length ? h('div', { class: 'bs-vers' }, c.versions.map(function (v) { return h('span', { text: v }); })) : null,
        h('p', { class: 'car-price' }, [c.price_prefix ? h('small', { text: c.price_prefix + ' ' }) : null, priceNum]),
        c.extras.length ? h('details', { class: 'bs-more' }, [
          h('summary', null, ['Chi tiết & ưu đãi ', icon('fa-angle-down')]),
          h('dl', null, c.extras.reduce(function (a, x) { a.push(h('dt', { text: x[0] }), h('dd', { text: x[1] })); return a; }, []))
        ]) : null,
        h('div', { class: 'bs-actions' }, [
          h('a', { href: '#bs-loan', class: 'btn btn--sm bs-btn-ghost-dark', onclick: function (e) { e.preventDefault(); setLoanCar(c.id); scrollToEl($('#bs-loan')); } }, [icon('fa-calculator'), ' Trả góp']),
          h('a', { href: '#form', class: 'btn btn--sm', onclick: function (e) { e.preventDefault(); pickFormCar(c.id); scrollToEl($('#form')); } }, ['Liên hệ mua'])
        ])
      ])
    ]);
    // tilt nhẹ theo chuột
    if (!REDUCED && window.matchMedia('(hover:hover)').matches) {
      card.addEventListener('mousemove', function (e) {
        var r = card.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
        card.style.setProperty('--rx', (-y * 5) + 'deg'); card.style.setProperty('--ry', (x * 6) + 'deg');
        card.style.setProperty('--mx', (x + .5) * 100 + '%'); card.style.setProperty('--my', (y + .5) * 100 + '%');
      });
      card.addEventListener('mouseleave', function () { card.style.setProperty('--rx', '0deg'); card.style.setProperty('--ry', '0deg'); });
    }
    card.__count = function () {
      var to = c.price_min, isTy = to >= 1000;
      if (c.price_max !== c.price_min || isTy) return; // khoảng giá: giữ nguyên nhãn
      tween(0, to, 1100, function (v) { priceNum.textContent = Math.round(v) + ' tr'; });
    };
    return card;
  }

  function renderPrices() {
    var sec = $('#gia-ban'); if (!sec) return;
    var box = $('.container', sec);
    box.innerHTML = '';
    box.appendChild(h('h2', { class: 'sec-title', text: 'Bảng giá xe BYD' }));
    box.appendChild(h('div', { class: 'divider-star' }, [icon('fa-star')]));
    box.appendChild(h('p', { class: 'lead text-center bs-month' }, [h('span', { class: 'bs-pill', text: 'Tháng ' + D.meta.price_month }), ' Trả trước từ 15% · Tặng sạc cầm tay + V2L']));

    var tabs = h('div', { class: 'bs-tabs', role: 'tablist' }, D.groups.map(function (g) {
      return h('button', { type: 'button', role: 'tab', class: 'bs-tab', 'data-group': g.id, onclick: function () { setGroup(g.id); } }, [g.label]);
    }));
    tabs.appendChild(h('span', { class: 'bs-tab-ink' }));
    box.appendChild(tabs);

    var grid = h('div', { class: 'car-grid bs-car-grid' });
    D.cars.forEach(function (c, i) {
      var card = carCard(c);
      grid.appendChild(card);
      reveal(card, i % 3, card.__count);
    });
    box.appendChild(grid);
    box.appendChild(h('p', { class: 'bs-note', text: D.meta.price_note }));
    setGroup(state.group, true);
  }

  function setGroup(g, silent) {
    state.group = g;
    $$('.bs-tab').forEach(function (t) {
      var on = t.getAttribute('data-group') === g;
      t.classList.toggle('is-active', on); t.setAttribute('aria-selected', on);
      if (on) {
        var ink = $('.bs-tab-ink');
        if (ink) { ink.style.width = t.offsetWidth + 'px'; ink.style.transform = 'translateX(' + t.offsetLeft + 'px)'; }
      }
    });
    $$('.bs-group').forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-group') === g); });
    var shown = 0;
    $$('.bs-car').forEach(function (card) {
      var on = g === 'all' || card.getAttribute('data-group') === g;
      if (on) {
        card.hidden = false;
        card.classList.remove('bs-out');
        if (!silent && !REDUCED) { card.classList.remove('bs-pop'); void card.offsetWidth; card.style.setProperty('--d', (shown * 70) + 'ms'); card.classList.add('bs-pop'); }
        shown++;
      } else {
        card.classList.add('bs-out');
        card.hidden = true;
      }
    });
  }

  /* ---------- ƯU ĐIỂM (.features) ---------- */
  function renderFeatures() {
    var sec = $('.features'); if (!sec) return;
    var t = $('.sec-title', sec), l = $('.lead', sec);
    if (t) t.textContent = 'Vì sao chọn ' + D.dealer.name;
    if (l) l.textContent = 'Tư vấn tận tâm tại Đà Lạt – giá hãng, ưu đãi rõ ràng, lái thử ngay hôm nay.';
    $$('.feature-item', sec).forEach(function (it, i) {
      var f = D.features[i]; if (!f) { it.remove(); return; }
      var h3 = $('h3', it), p = $('p', it);
      if (h3) h3.textContent = f.title; if (p) p.textContent = f.text;
      reveal(it, i);
    });
  }

  /* ---------- LÁI THỬ (#bao-hanh) ---------- */
  function renderTestDrive() {
    var sec = $('#bao-hanh'); if (!sec) return;
    var ev = D.test_drive.event;
    var t = $('.sec-title', sec), l = $('.lead', sec), cols = $('.check-cols', sec);
    if (t) t.textContent = 'Sự kiện lái thử ' + ev.label;
    if (l) {
      l.textContent = '';
      l.appendChild(document.createTextNode(ev.weekday + ' · ' + ev.time_label + ' tại '));
      l.appendChild(h('strong', { text: ev.venue }));
      l.appendChild(document.createTextNode(', ' + ev.address + '.'));
    }
    if (cols) {
      cols.innerHTML = '';
      var cars = D.test_drive.cars.map(carById).filter(Boolean);
      cols.appendChild(h('ul', null, cars.map(function (c) { return h('li', null, [icon('fa-check-circle'), ' ' + c.name]); })));
      cols.appendChild(h('ul', null, D.test_drive.modes.map(function (m) { return h('li', null, [icon('fa-check-circle'), ' ' + m]); })));
      var cd = h('div', { class: 'bs-countdown' });
      cols.parentNode.insertBefore(cd, cols.nextSibling);
      cols.parentNode.insertBefore(h('a', { href: '#form', class: 'btn bs-btn-glow', onclick: function (e) { e.preventDefault(); pickFormMode(0); scrollToEl($('#form')); } }, ['Đăng ký lái thử']), cd.nextSibling);
      tickCountdown(cd, ev);
    }
    var pic = $('.commit-img img', sec);
    if (pic) { pic.src = img(carById('sealion6').img); pic.alt = 'BYD Sealion 6'; }
    $$('.commit > *', sec).forEach(function (el, i) { reveal(el, i); });
  }

  function tickCountdown(box, ev) {
    var start = new Date(ev.date + 'T' + ev.start + ':00+07:00').getTime();
    var end = new Date(ev.date + 'T' + ev.end + ':00+07:00').getTime();
    function upd() {
      var now = Date.now();
      box.innerHTML = '';
      if (now >= end) {
        box.appendChild(h('p', { class: 'bs-cd-msg', text: 'Sự kiện ' + ev.label + ' đã kết thúc – vẫn có thể đặt lái thử tại showroom hoặc tại nhà.' }));
        return;
      }
      if (now >= start) {
        box.appendChild(h('p', { class: 'bs-cd-msg is-live' }, [h('span', { class: 'bs-dot' }), ' Đang diễn ra – đến ngay ' + ev.venue + '!']));
        setTimeout(upd, 30000); return;
      }
      var s = Math.floor((start - now) / 1000), parts = [[Math.floor(s / 86400), 'ngày'], [Math.floor(s % 86400 / 3600), 'giờ'], [Math.floor(s % 3600 / 60), 'phút'], [s % 60, 'giây']];
      parts.forEach(function (p) { box.appendChild(h('div', { class: 'bs-cd-cell' }, [h('b', { text: String(p[0]).padStart(2, '0') }), h('span', { text: p[1] })])); });
      setTimeout(upd, 1000);
    }
    upd();
  }

  /* ---------- ƯU ĐÃI (thay "Bảng giá dịch vụ") ---------- */
  function renderDeals() {
    var grid = $('.price-grid'); if (!grid) return;
    var sec = grid.closest('section');
    sec.id = sec.id || 'uu-dai';
    var t = $('.sec-title', sec), l = $('.lead', sec);
    if (t) t.textContent = 'Ưu đãi tháng ' + D.meta.price_month.split('/')[0];
    if (l) l.textContent = 'Ưu đãi cuối năm tại ' + D.dealer.name;
    grid.innerHTML = '';
    grid.classList.add('bs-deals');
    D.deals.forEach(function (d, i) {
      var card = h('div', { class: 'price-card bs-deal' + (d.featured ? ' is-featured' : '') }, [
        d.featured ? h('span', { class: 'ribbon', text: 'Hot' }) : null,
        h('p', { class: 'price-sub', text: d.car }),
        h('h5', { text: d.title }),
        h('p', { class: 'price-amount' }, [h('span', { class: 'bs-deal-val', text: d.value }), ' ', h('small', { text: d.unit })]),
        h('p', { class: 'bs-deal-text', text: d.text }),
        h('a', { href: '#form', class: 'btn', onclick: function (e) { e.preventDefault(); scrollToEl($('#form')); } }, ['Nhận ưu đãi'])
      ]);
      grid.appendChild(card);
      reveal(card, i);
    });
    var note = h('p', { class: 'bs-note', text: '* ' + D.meta.deal_note });
    grid.parentNode.insertBefore(note, grid.nextSibling);
    return sec;
  }

  /* ---------- TRẢ GÓP (section mới) ---------- */
  var loanEls = {};
  function renderLoan(after) {
    if ($('#bs-loan')) return;
    var L = D.loan;
    state.loanCar = L.default_car; state.down = L.down_pct; state.term = L.default_term;
    var sel = h('div', { class: 'bs-chips-select' }, D.cars.map(function (c) {
      return h('button', { type: 'button', class: 'bs-opt', 'data-id': c.id, onclick: function () { setLoanCar(c.id); } }, [c.name]);
    }));
    var range = h('input', { type: 'range', min: L.down_pct_min, max: L.down_pct_max, step: 5, value: L.down_pct, class: 'bs-range', 'aria-label': 'Tỉ lệ trả trước', oninput: function (e) { state.down = +e.target.value; calc(); } });
    var terms = h('div', { class: 'bs-seg' }, L.terms_years.map(function (y) {
      return h('button', { type: 'button', class: 'bs-opt', 'data-y': y, onclick: function () { state.term = y; calc(); } }, [y + ' năm']);
    }));
    loanEls = {
      price: h('b'), downLbl: h('b'), range: range, sel: sel, terms: terms,
      monthly: h('span', { class: 'bs-monthly', text: '0' }), sub: h('p', { class: 'bs-loan-sub' }),
      bar: h('div', { class: 'bs-bar' }, [h('i')]), down: h('b'), loan: h('b'), carImg: h('img', { alt: '' })
    };
    var sec = h('section', { class: 'section bs-loan-sec', id: 'bs-loan' }, [h('div', { class: 'container' }, [
      h('h2', { class: 'sec-title', text: 'Dự tính trả góp' }),
      h('div', { class: 'divider-star' }, [icon('fa-star')]),
      h('div', { class: 'bs-loan' }, [
        h('div', { class: 'bs-loan-form' }, [
          h('label', { text: 'Xe đang chọn' }), sel,
          h('p', { class: 'bs-row' }, ['Giá ', loanEls.price]),
          h('label', null, ['Trả trước: ', loanEls.downLbl]), range,
          h('label', { text: 'Thời gian vay' }), terms,
          h('p', { class: 'bs-row' }, ['Lãi suất (minh họa): ', h('b', { text: String(L.rate_pct_year).replace('.', ',') + ' %/năm' })])
        ]),
        h('div', { class: 'bs-loan-out' }, [
          loanEls.carImg,
          h('p', { class: 'bs-k', text: 'Trả hàng tháng dự kiến' }),
          h('p', { class: 'bs-big' }, ['≈ ', loanEls.monthly, h('small', { text: ' triệu' })]),
          loanEls.sub, loanEls.bar,
          h('div', { class: 'bs-split' }, [h('div', null, [h('span', { text: 'Trả trước' }), loanEls.down]), h('div', null, [h('span', { text: 'Vay' }), loanEls.loan])]),
          h('a', { href: '#form', class: 'btn btn--block bs-btn-glow', onclick: function (e) { e.preventDefault(); pickFormCar(state.loanCar, true); scrollToEl($('#form')); } }, ['Nhận tư vấn trả góp'])
        ])
      ]),
      h('p', { class: 'bs-note', text: '* ' + D.meta.loan_note })
    ])]);
    after.parentNode.insertBefore(sec, after.nextSibling);
    $$('.bs-loan > *', sec).forEach(function (el, i) { reveal(el, i); });
    calc();
  }

  function setLoanCar(id) { state.loanCar = id; calc(); }

  var lastMonthly = 0;
  function calc() {
    if (!loanEls.range) return;
    var c = carById(state.loanCar), L = D.loan;
    var price = c.price_min, down = price * state.down / 100, loan = price - down;
    var r = L.rate_pct_year / 100 / 12, n = state.term * 12;
    var m = r ? loan * r / (1 - Math.pow(1 + r, -n)) : loan / n;
    loanEls.price.textContent = tr(price) + (c.price_max !== c.price_min ? ' (bản thấp nhất)' : '');
    loanEls.downLbl.textContent = state.down + '%';
    loanEls.range.style.setProperty('--p', ((state.down - L.down_pct_min) / (L.down_pct_max - L.down_pct_min) * 100) + '%');
    loanEls.down.textContent = tr(down); loanEls.loan.textContent = tr(loan);
    loanEls.sub.textContent = 'Khoản vay ' + tr(loan).replace(' tr', ' triệu') + ' · ' + n + ' tháng';
    loanEls.bar.firstChild.style.width = state.down + '%';
    if (loanEls.carImg.getAttribute('data-id') !== c.id) {
      loanEls.carImg.classList.remove('bs-drive'); void loanEls.carImg.offsetWidth;
      loanEls.carImg.src = img(c.img); loanEls.carImg.alt = 'BYD ' + c.name; loanEls.carImg.setAttribute('data-id', c.id);
      loanEls.carImg.classList.add('bs-drive');
    }
    $$('.bs-opt', loanEls.sel).forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-id') === c.id); });
    $$('.bs-opt', loanEls.terms).forEach(function (b) { b.classList.toggle('is-active', +b.getAttribute('data-y') === state.term); });
    var from = lastMonthly; lastMonthly = m;
    tween(from, m, 600, function (v) { loanEls.monthly.textContent = v.toFixed(1).replace('.', ','); });
  }

  /* ---------- ĐỐI TÁC -> KẾT NỐI ---------- */
  function renderSocial() {
    var logos = $('.partner-logos'); if (!logos) return;
    var sec = logos.closest('section'), t = $('.sec-title', sec), sub = $('.partners h3', sec);
    if (t) t.textContent = 'Kết nối';
    if (sub) sub.textContent = 'Theo dõi ' + D.dealer.name;
    logos.innerHTML = '';
    D.dealer.social.forEach(function (s, i) {
      var a = h('a', { href: s.url, target: '_blank', rel: 'noopener', class: 'bs-social', style: '--c:' + s.color }, [icon(s.icon), ' ' + s.name]);
      logos.appendChild(a); reveal(a, i);
    });
    var w = h('a', { href: D.dealer.website, target: '_blank', rel: 'noopener', class: 'bs-social', style: '--c:#e52d27' }, [icon('fa-globe'), ' ' + D.dealer.website.replace(/^https?:\/\//, '')]);
    logos.appendChild(w); reveal(w, D.dealer.social.length);
  }

  /* ---------- FOOTER + FORM ---------- */
  var formEls = {};
  function renderFooter() {
    var f = $('#lien-he'); if (!f) return;
    var col = $('.footer-grid > div', f);
    if (col) {
      var h3 = $('h3', col), p = $('p', col);
      if (h3) h3.textContent = 'Showroom ' + D.dealer.name;
      if (p) {
        p.innerHTML = '';
        [
          ['fa-map-marker', D.dealer.address, 'https://www.google.com/maps/search/' + encodeURIComponent(D.dealer.map_query)],
          ['fa-phone', 'Hotline ' + D.dealer.hotline_display + ' (' + D.consultant.name + ')', 'tel:' + D.dealer.hotline],
          ['fa-wrench', 'Kinh doanh & Dịch vụ: ' + D.dealer.service_phone, 'tel:' + D.dealer.service_phone.replace(/\s/g, '')],
          ['fa-globe', D.dealer.website.replace(/^https?:\/\//, ''), D.dealer.website]
        ].forEach(function (r) {
          p.appendChild(h('a', { class: 'bs-foot-line', href: r[2], target: /^http/.test(r[2]) ? '_blank' : null, rel: 'noopener' }, [icon(r[0]), ' ' + r[1]]));
        });
      }
    }
    var form = $('.contact-form', f); if (!form) return;
    var fh = $('#form h3'); if (fh) fh.textContent = 'Đăng ký lái thử / báo giá';
    if (!$('.bs-field-car', form)) {
      var carSel = h('select', { name: 'sc_car', class: 'bs-select', 'aria-label': 'Xe quan tâm' },
        [h('option', { value: '', text: '— Xe quan tâm —' })].concat(D.cars.map(function (c) { return h('option', { value: c.name, text: c.name + ' · ' + (c.price_prefix ? c.price_prefix + ' ' : '') + c.price_label }); })));
      var modeSel = h('select', { name: 'sc_mode', class: 'bs-select', 'aria-label': 'Hình thức' },
        [h('option', { value: '', text: '— Hình thức —' })].concat(D.test_drive.modes.concat(['Tư vấn trả góp', 'Nhận báo giá']).map(function (m) { return h('option', { value: m, text: m }); })));
      var phone = $('[name="sc_phone"]', form), after = phone ? phone.closest('.field') : null;
      var row = h('div', { class: 'field bs-field-car' }, [carSel, modeSel]);
      form.insertBefore(row, after ? after.nextElementSibling : $('.field', form));
      formEls = { car: carSel, mode: modeSel };
      // ghép lựa chọn vào nội dung để handler PHP cũ (sc_message) vẫn nhận được
      form.addEventListener('submit', function () {
        var msg = $('[name="sc_message"]', form); if (!msg) return;
        var pre = [];
        if (carSel.value) pre.push('Xe: ' + carSel.value);
        if (modeSel.value) pre.push('Hình thức: ' + modeSel.value);
        if (pre.length && msg.value.indexOf(pre[0]) !== 0) msg.value = pre.join(' | ') + (msg.value ? '\n' + msg.value : '');
      }, true);
      form.parentNode.appendChild(h('div', { class: 'bs-quick' }, [
        h('a', { href: 'tel:' + D.consultant.phone, class: 'btn bs-btn-ghost' }, [icon('fa-phone'), ' Gọi ' + D.consultant.phone_display]),
        h('a', { href: D.consultant.zalo, target: '_blank', rel: 'noopener', class: 'btn bs-btn-ghost' }, [icon('fa-comment'), ' Nhắn Zalo'])
      ]));
    }
    var fb = $('.footer-bottom', f);
    if (fb) fb.textContent = '© 2026 ' + D.dealer.name + ' · Tư vấn viên ' + D.consultant.name + ' · ' + D.consultant.phone_display + ' · Dữ liệu cập nhật ' + D.meta.synced_at.split('-').reverse().join('/');
  }

  function pickFormCar(id, loan) {
    var c = carById(id); if (!c || !formEls.car) return;
    formEls.car.value = c.name;
    if (loan) formEls.mode.value = 'Tư vấn trả góp';
    flash(formEls.car);
  }
  function pickFormMode(i) { if (formEls.mode) { formEls.mode.value = D.test_drive.modes[i]; flash(formEls.mode); } }
  function flash(el) { el.classList.remove('bs-flash'); void el.offsetWidth; el.classList.add('bs-flash'); }

  /* ---------- MENU + NÚT GỌI NỔI ---------- */
  function renderNav() {
    var map = { '#bao-hanh': 'Lái thử' };
    $$('.nav-menu a').forEach(function (a) { var k = a.getAttribute('href'); if (map[k]) a.textContent = map[k]; });
    var menu = $('.nav-menu');
    if (menu && !$('a[href="#bs-loan"]', menu)) {
      var li = h('li', { class: 'menu-item' }, [h('a', { href: '#bs-loan', text: 'Trả góp' })]);
      var priceLi = $('a[href="#gia-ban"]', menu); priceLi = priceLi && priceLi.parentNode;
      menu.insertBefore(li, priceLi ? priceLi.nextSibling : null);
    }
    // active menu theo vị trí cuộn
    var links = $$('.nav-menu a[href^="#"]');
    if ('IntersectionObserver' in window) {
      var spy = new IntersectionObserver(function (es) {
        es.forEach(function (en) {
          if (!en.isIntersecting) return;
          links.forEach(function (a) { a.classList.toggle('bs-current', a.getAttribute('href') === '#' + en.target.id); });
        });
      }, { rootMargin: '-45% 0px -50% 0px' });
      links.forEach(function (a) { var t = $(a.getAttribute('href')); if (t) spy.observe(t); });
    }
    if (!$('.bs-fab')) document.body.appendChild(h('a', { class: 'bs-fab', href: 'tel:' + D.consultant.phone, 'aria-label': 'Gọi ' + D.consultant.name }, [icon('fa-phone'), h('span', { text: D.consultant.phone_display })]));
    // nav đổi nền khi cuộn
    var nav = $('.site-nav');
    if (nav) window.addEventListener('scroll', function () { nav.classList.toggle('bs-scrolled', window.pageYOffset > 40); }, { passive: true });
  }

  /* ---------- ripple cho mọi nút ---------- */
  function ripple() {
    if (REDUCED) return;
    document.addEventListener('pointerdown', function (e) {
      var b = e.target.closest && e.target.closest('.btn, .bs-tab, .bs-opt, .bs-group');
      if (!b) return;
      var r = b.getBoundingClientRect(), s = h('span', { class: 'bs-ripple' });
      s.style.left = (e.clientX - r.left) + 'px'; s.style.top = (e.clientY - r.top) + 'px';
      b.appendChild(s); setTimeout(function () { s.remove(); }, 650);
    });
  }

  /* ---------- reveal cho tiêu đề section ---------- */
  function revealTitles() {
    $$('.sec-title, .divider-star, .divider-line, .section > .container > .lead').forEach(function (el) { if (!el.closest('.hero')) reveal(el, 0); });
  }

  /* ---------- boot ---------- */
  function run(data) {
    D = data;
    document.documentElement.classList.add('bs-on');
    renderHero(); renderNav(); renderGroups(); renderPrices(); renderFeatures();
    renderTestDrive(); var deals = renderDeals(); if (deals) renderLoan(deals);
    renderSocial(); renderFooter(); revealTitles(); ripple();
    window.addEventListener('resize', function () { setGroup(state.group, true); });
    document.dispatchEvent(new CustomEvent('byd-sync:ready', { detail: D }));
  }

  function boot() {
    if (CFG.data) return run(CFG.data);
    if (!CFG.jsonUrl) return console.warn('[byd-sync] thiếu BYD_SYNC.jsonUrl');
    fetch(CFG.jsonUrl, { cache: 'no-cache' }).then(function (r) { return r.json(); }).then(run)
      .catch(function (e) { console.error('[byd-sync] không tải được JSON', e); });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
