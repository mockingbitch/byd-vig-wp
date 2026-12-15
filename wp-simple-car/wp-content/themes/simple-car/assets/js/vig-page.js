/* Trang chi tiết xe (giao diện VIG): bộ ảnh (1 ảnh lớn + dải ảnh nhỏ) và bảng thông số xổ xuống.
   Không có JS: bộ ảnh là lưới ảnh nhỏ bấm mở ảnh lớn, bảng thông số vẫn mở/đóng được (thẻ <details>). */
(function () {
  'use strict';
  var REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function make(tag, attrs) {
    var n = document.createElement(tag);
    for (var k in attrs) { if (attrs[k] != null) n.setAttribute(k, attrs[k]); }
    return n;
  }

  /* ---- Bộ ảnh ---- */
  function gallery(box) {
    var links = [].slice.call(box.querySelectorAll('a'));
    if (!links.length) return;
    var items = links.map(function (a) {
      var im = a.querySelector('img');
      return { big: a.getAttribute('href'), thumb: im ? im.getAttribute('src') : a.getAttribute('href'), alt: im ? (im.getAttribute('alt') || '') : '' };
    });
    var head = box.parentNode.querySelector('.cd-h');
    var label = head ? head.textContent.trim() : 'Bộ ảnh';
    var cur = 0;

    var main = make('div', { class: 'cd-gal-main' });
    /* khung ảnh lớn theo tỉ lệ ảnh đầu tiên của bộ (như trang mẫu: 16:9 hoặc 3:2 tuỳ bộ ảnh) */
    var w0 = +links[0].getAttribute('data-w'), h0 = +links[0].getAttribute('data-h');
    var ar = box.getAttribute('data-ar'); /* tỉ lệ khung của bộ ảnh ở trang mẫu */
    if (ar) main.style.aspectRatio = ar; else if (w0 > 0 && h0 > 0) main.style.aspectRatio = w0 + ' / ' + h0;
    var img = make('img', { src: items[0].big, alt: items[0].alt, decoding: 'async' });
    var prev = make('button', { type: 'button', class: 'cd-gal-nav is-prev', 'aria-label': 'Ảnh trước' });
    var next = make('button', { type: 'button', class: 'cd-gal-nav is-next', 'aria-label': 'Ảnh sau' });
    main.appendChild(img); main.appendChild(prev); main.appendChild(next);

    var strip = make('div', { class: 'cd-gal-thumbs' });
    var thumbs = items.map(function (it, i) {
      var b = make('button', { type: 'button', class: 'cd-gal-thumb', 'aria-label': 'Ảnh ' + (i + 1) + ' / ' + items.length + (it.alt ? ': ' + it.alt : ''), 'aria-current': i === 0 ? 'true' : 'false' });
      b.appendChild(make('img', { src: it.thumb, alt: '', loading: 'lazy', decoding: 'async', width: 64, height: 64 }));
      b.addEventListener('click', function () { show(i); });
      strip.appendChild(b);
      return b;
    });

    function show(i) {
      i = (i + items.length) % items.length;
      if (i === cur) return;
      cur = i;
      img.classList.remove('is-in');
      img.src = items[i].big; img.alt = items[i].alt;
      if (!REDUCED) { void img.offsetWidth; img.classList.add('is-in'); }
      thumbs.forEach(function (t, k) { t.setAttribute('aria-current', k === i ? 'true' : 'false'); });
      // đưa ảnh nhỏ đang chọn vào giữa dải (chỉ cuộn dải ảnh, không cuộn trang)
      var t = thumbs[i];
      strip.scrollLeft = Math.max(0, t.offsetLeft - (strip.clientWidth - t.offsetWidth) / 2);
    }
    prev.addEventListener('click', function () { show(cur - 1); });
    next.addEventListener('click', function () { show(cur + 1); });
    main.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { show(cur - 1); e.preventDefault(); }
      if (e.key === 'ArrowRight') { show(cur + 1); e.preventDefault(); }
    });
    // vuốt ngang trên ảnh lớn
    var x0 = null;
    main.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    main.addEventListener('touchend', function (e) {
      if (x0 == null) return;
      var dx = e.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) > 40) show(cur + (dx < 0 ? 1 : -1));
    }, { passive: true });

    while (box.firstChild) box.removeChild(box.firstChild);
    box.setAttribute('role', 'group');
    box.setAttribute('aria-label', label);
    box.appendChild(main); box.appendChild(strip);
    box.classList.add('is-ready');
  }

  /* ---- Bảng thông số: mở một mục thì đóng mục khác cùng nhóm (như trang mẫu) ---- */
  function accordion(acc) {
    var all = [].slice.call(acc.children).filter(function (n) { return n.tagName === 'DETAILS'; });
    all.forEach(function (d) {
      d.addEventListener('toggle', function () {
        if (!d.open) return;
        all.forEach(function (o) { if (o !== d) o.open = false; });
      });
    });
  }

  function init() {
    [].slice.call(document.querySelectorAll('.cd-gal[data-gal]')).forEach(gallery);
    [].slice.call(document.querySelectorAll('.cd-acc')).forEach(accordion);
    /* Lưới thẻ trượt ngang: cho phép dùng bàn phím để cuộn */
    [].slice.call(document.querySelectorAll('.cd-grid')).forEach(function (g) { if (g.scrollWidth > g.clientWidth + 4) { g.setAttribute('tabindex', '0'); g.setAttribute('role', 'group'); g.setAttribute('aria-label', 'Danh sách, cuộn ngang để xem thêm'); } });
    /* Video giới thiệu: tự phát (tắt tiếng) khi không bật "giảm chuyển động"; luôn có thanh điều khiển để dừng */
    if (!REDUCED) [].slice.call(document.querySelectorAll('.cd-video video')).forEach(function (v) { var pr = v.play(); if (pr && pr.catch) pr.catch(function () {}); });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
