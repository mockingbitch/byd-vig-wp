/* Theme Switch — nút chuyển giao diện "Cổ điển" <-> "Đà Lạt"
   Lựa chọn lưu ở localStorage['byd-skin'] = 'dalat' | 'classic'.
   Việc áp class sớm (tránh chớp) do script inline ở đầu <body> đảm nhiệm;
   file này dựng nút, xử lý bấm + các hiệu ứng chuyển cảnh và cánh hoa dã quỳ. */
(function () {
  'use strict';

  var KEY = 'byd-skin';
  var body = document.body;
  var REDUCED = window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function isDalat() { return body.classList.contains('theme-dalat'); }
  function save(v) { try { localStorage.setItem(KEY, v); } catch (e) {} }

  /* ---------- Hiệu ứng loang màu từ vị trí nút khi đổi giao diện ---------- */
  function wipe(originX, originY, toDalat) {
    if (REDUCED) return;
    var w = window.innerWidth, h = window.innerHeight;
    // bán kính đủ phủ hết màn hình từ điểm bấm
    var r = Math.hypot(Math.max(originX, w - originX), Math.max(originY, h - originY));
    var el = document.createElement('div');
    el.className = 'skin-wipe';
    el.style.left = originX + 'px';
    el.style.top = originY + 'px';
    el.style.width = el.style.height = (r * 2) + 'px';
    // màu = tông nền của giao diện đích
    el.style.background = toDalat
      ? 'radial-gradient(circle, rgba(238,241,236,.96), rgba(181,70,47,.35))'
      : 'radial-gradient(circle, rgba(20,20,20,.96), rgba(229,45,39,.4))';
    body.appendChild(el);
    el.addEventListener('animationend', function () { el.remove(); });
    setTimeout(function () { if (el.parentNode) el.remove(); }, 900);
  }

  /* ---------- Cánh hoa dã quỳ bay (chỉ giao diện Đà Lạt) ---------- */
  var petalTimer = null;
  function hero() { return document.querySelector('.hero'); }

  function spawnPetal(h) {
    var p = document.createElement('span');
    p.className = 'dl-petal';
    var size = 9 + Math.random() * 9;
    p.style.left = (Math.random() * 100) + '%';
    p.style.width = p.style.height = size.toFixed(1) + 'px';
    var dur = 7 + Math.random() * 6;
    p.style.animationDuration = dur.toFixed(2) + 's';
    p.style.setProperty('--fall', (h.offsetHeight + 60) + 'px');
    p.style.setProperty('--drift', (Math.random() * 120 - 30).toFixed(0) + 'px');
    p.style.opacity = (0.55 + Math.random() * 0.4).toFixed(2);
    h.appendChild(p);
    setTimeout(function () { p.remove(); }, dur * 1000 + 200);
  }

  function startPetals() {
    if (REDUCED || petalTimer) return;
    var h = hero();
    if (!h) return;
    // vài cánh ban đầu rải sẵn, sau đó nhỏ giọt đều
    for (var i = 0; i < 4; i++) spawnPetal(h);
    petalTimer = setInterval(function () {
      if (!isDalat()) return;             // tạm dừng nếu đang ở Cổ điển
      if (document.hidden) return;        // tiết kiệm khi tab ẩn
      if (h.querySelectorAll('.dl-petal').length < 12) spawnPetal(h);
    }, 1400);
  }
  function stopPetals() {
    if (petalTimer) { clearInterval(petalTimer); petalTimer = null; }
    var h = hero();
    if (h) h.querySelectorAll('.dl-petal').forEach(function (p) { p.remove(); });
  }
  function syncPetals() { if (isDalat()) startPetals(); else stopPetals(); }

  /* ---------- Nút chuyển giao diện ---------- */
  function render(btn) {
    var dalat = isDalat();
    btn.querySelector('.ts-now').textContent = dalat ? 'Đà Lạt' : 'Cổ điển';
    btn.setAttribute('aria-pressed', dalat ? 'true' : 'false');
    btn.title = dalat ? 'Đang dùng giao diện Đà Lạt — bấm để về Cổ điển'
                      : 'Đang dùng giao diện Cổ điển — bấm để chuyển sang Đà Lạt';
  }

  function build() {
    if (document.querySelector('.theme-switch')) return;

    var btn = document.createElement('button');
    btn.className = 'theme-switch';
    btn.type = 'button';
    btn.setAttribute('aria-label', 'Chuyển giao diện');
    btn.innerHTML =
      '<span class="ts-dot" aria-hidden="true"></span>' +
      '<span class="ts-label"><small>Giao diện</small><b class="ts-now"></b></span>';

    btn.addEventListener('click', function () {
      var toDalat = !isDalat();
      var rect = btn.getBoundingClientRect();
      wipe(rect.left + rect.width / 2, rect.top + rect.height / 2, toDalat);

      // bật cross-fade màu chỉ trong lúc đổi
      body.classList.add('skin-anim');
      body.classList.toggle('theme-dalat', toDalat);
      save(toDalat ? 'dalat' : 'classic');
      render(btn);
      syncPetals();
      document.dispatchEvent(new CustomEvent('byd-skin:change', { detail: { dalat: toDalat } }));

      clearTimeout(btn.__t);
      btn.__t = setTimeout(function () { body.classList.remove('skin-anim'); }, 650);
    });

    render(btn);
    body.appendChild(btn);
    syncPetals();
  }

  // tạm dừng cánh hoa khi chuyển tab, chạy lại khi quay về
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) syncPetals();
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', build);
  } else {
    build();
  }
})();
