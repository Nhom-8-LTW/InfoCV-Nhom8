// ===== Giữ nguyên chỗ đang đứng sau khi gửi form / bấm tab, lọc (trang tải lại) =====
// Lưu vị trí của khối vừa thao tác (phần tử có id gần nhất) => tải lại xong đặt đúng chỗ đó NGAY LẬP TỨC,
// không bị về đầu trang rồi chạy xuống. Bỏ phần #... trên địa chỉ để trình duyệt không tự nhảy tới.
(function () {
  var KEY = 'infocv_giu_cho';
  var luu = function (el) {
    var moc = el.closest('[id]:not(main):not(body)');
    try {
      sessionStorage.setItem(KEY, JSON.stringify({ path: location.pathname, y: window.scrollY, t: Date.now(),
        id: moc ? moc.id : null, top: moc ? moc.getBoundingClientRect().top : null }));
    } catch (e) {}
  };
  window.addEventListener('submit', function (e) {   // gắn ở window => chạy sau các xử lý khác, biết form có bị huỷ không
    var f = e.target;
    if (e.defaultPrevented || f.hasAttribute('data-no-keep') || f.hasAttribute('data-filter') || f.hasAttribute('data-autosubmit')) return;
    var dich = new URL(f.getAttribute('action') || location.href, location.href);
    // Form GET sang trang khác (vd: ô tìm kiếm) là chuyển trang => không giữ chỗ. Form POST luôn quay lại trang này.
    if ((f.method || 'get').toLowerCase() === 'get' && dich.pathname !== location.pathname) return;
    luu(f);
  });
  document.addEventListener('click', function (e) {
    var a = e.target.closest('.tabs a, .seg a, .rv-bars a, a[data-keep]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
    if (new URL(a.href, location.href).pathname === location.pathname) luu(a);
  });
  var s = null;
  try { s = JSON.parse(sessionStorage.getItem(KEY) || 'null'); sessionStorage.removeItem(KEY); } catch (e) {}
  if (s && s.path === location.pathname && Date.now() - s.t < 30000) {
    if (location.hash) history.replaceState(null, '', location.pathname + location.search);
    var tu_cuon = false;
    ['wheel', 'touchmove', 'keydown', 'mousedown'].forEach(function (ev) { window.addEventListener(ev, function () { tu_cuon = true; }, { once: true, passive: true }); });
    var dat = function () {
      if (tu_cuon) return;
      var el = s.id && document.getElementById(s.id);
      var y = el && s.top !== null ? window.scrollY + el.getBoundingClientRect().top - s.top : s.y;
      window.scrollTo(0, Math.max(0, y));
    };
    dat();
    requestAnimationFrame(dat);
    window.addEventListener('load', function () { dat(); setTimeout(dat, 120); });   // ảnh / font tải xong làm lệch => đặt lại
  }
  // Sau khi tải xong mới bật cuộn mượt
  window.addEventListener('load', function () { setTimeout(function () { document.documentElement.classList.add('ready'); }, 300); });
})();

// ===== Thông báo nổi: tự ẩn sau 6 giây (thông báo có liên kết thì giữ lại tới khi bấm ✕) =====
document.querySelectorAll('.toast').forEach(function (t, i) {
  var dong = function () { t.classList.add('hide'); setTimeout(function () { t.remove(); }, 260); };
  t.querySelector('.toast-x').addEventListener('click', dong);
  if (!t.hasAttribute('data-sticky')) {
    var hen = setTimeout(dong, 6000 + i * 800);
    t.addEventListener('mouseenter', function () { clearTimeout(hen); });
    t.addEventListener('mouseleave', function () { hen = setTimeout(dong, 2500); });
  }
});

// InfoCV – JavaScript dùng chung
document.addEventListener('click', function (e) {
  // Mở/đóng menu (data-toggle="#id")
  var t = e.target.closest('[data-toggle]');
  if (t) {
    var el = document.querySelector(t.getAttribute('data-toggle'));
    // mở menu này thì đóng các menu xổ xuống khác (chuông / tài khoản)
    document.querySelectorAll('.dropdown-menu.open').forEach(function (m) { if (m !== el) { m.classList.remove('open'); var b = document.querySelector('[data-toggle="#' + m.id + '"]'); if (b) b.setAttribute('aria-expanded', 'false'); } });
    if (el) { el.classList.toggle('open'); t.setAttribute('aria-expanded', el.classList.contains('open')); }
    e.stopPropagation();
    return;
  }
  document.querySelectorAll('.dropdown-menu.open').forEach(function (m) { if (!m.contains(e.target)) m.classList.remove('open'); });

  // Hỏi xác nhận trước khi xoá (data-confirm)
  var c = e.target.closest('[data-confirm]');
  if (c && !window.confirm(c.getAttribute('data-confirm'))) e.preventDefault();
});

// Kiểm tra form phía trình duyệt: mật khẩu nhập lại khớp
document.querySelectorAll('form[data-check-password]').forEach(function (f) {
  f.addEventListener('submit', function (e) {
    var a = f.querySelector('[name=mat_khau]'), b = f.querySelector('[name=mat_khau2]');
    if (a && b && a.value !== b.value) { e.preventDefault(); b.setCustomValidity('Mật khẩu nhập lại không khớp'); b.reportValidity(); }
  });
  var b = f.querySelector('[name=mat_khau2]');
  if (b) b.addEventListener('input', function () { b.setCustomValidity(''); });
});

// Bộ lọc: tự gửi khi đổi lựa chọn
document.querySelectorAll('form[data-autosubmit] select, form[data-autosubmit] input[type=radio], form[data-autosubmit] input[type=checkbox]').forEach(function (el) {
  el.addEventListener('change', function () {
    // Chọn mức lương có sẵn => xoá khoảng lương tự nhập
    if (el.name === 'luong') el.form.querySelectorAll('[name=luong_tu],[name=luong_den]').forEach(function (i) { i.value = ''; });
    var list = document.querySelector('.job-list'); if (list) list.classList.add('is-loading');
    el.form.requestSubmit ? el.form.requestSubmit() : el.form.submit();
  });
});

// Bộ lọc việc làm: chọn bao nhiêu tuỳ ý, chỉ lọc khi bấm "Áp dụng bộ lọc"
document.querySelectorAll('form[data-filter]').forEach(function (f) {
  var btn = f.querySelector('[data-fp-apply]');
  var mark = function () { if (btn) { btn.classList.add('dirty'); btn.textContent = 'Áp dụng bộ lọc'; } };
  f.addEventListener('change', function (e) {
    var el = e.target;
    if (el.name === 'luong') f.querySelectorAll('[name=luong_tu],[name=luong_den]').forEach(function (i) { i.value = ''; });   // chọn mức có sẵn => bỏ khoảng tự nhập
    if (el.name === 'luong_tu' || el.name === 'luong_den') { var r = f.querySelector('[name=luong][value=""]'); if (r) r.checked = true; }
    mark();
  });
  f.addEventListener('input', function (e) { if (e.target.type === 'number') mark(); });
  f.addEventListener('submit', function () { var list = document.querySelector('.job-list'); if (list) list.classList.add('is-loading'); });
});

// Kiểm tra dung lượng tệp trước khi tải lên
document.querySelectorAll('input[type=file][data-max]').forEach(function (inp) {
  inp.addEventListener('change', function () {
    var max = +inp.getAttribute('data-max');
    if (inp.files[0] && inp.files[0].size > max) {
      alert('Tệp quá lớn. Dung lượng tối đa: ' + Math.round(max / 1024) + ' KB');
      inp.value = '';
    }
  });
});

// Nút quay lại đầu trang: hiện khi cuộn xuống quá 400px
(function () {
  var btn = document.getElementById('toTop');
  if (!btn) return;
  var toggle = function () { btn.classList.toggle('show', window.scrollY > 400); };
  window.addEventListener('scroll', toggle, { passive: true });
  toggle();
  btn.addEventListener('click', function () {
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
    var main = document.getElementById('main');
    if (main) { main.setAttribute('tabindex', '-1'); main.focus({ preventScroll: true }); }
  });
})();

// Bộ lọc việc làm: "Xem thêm / Thu gọn" ngành nghề
document.querySelectorAll('[data-more]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var box = document.querySelector(btn.getAttribute('data-more'));
    var open = box.classList.toggle('expanded');
    btn.textContent = btn.getAttribute(open ? 'data-text-less' : 'data-text-more');
  });
});

// Giữ nguyên vị trí cuộn của trang + của bộ lọc sau khi lọc (trang tải lại) => cảm giác mượt
(function () {
  var form = document.getElementById('filterForm');
  if (!form) return;
  var KEY = 'infocv_loc_cuon';
  try {
    var saved = JSON.parse(sessionStorage.getItem(KEY) || 'null');
    if (saved && saved.path === location.pathname) { window.scrollTo(0, saved.win); form.scrollTop = saved.panel; }
    sessionStorage.removeItem(KEY);
  } catch (e) {}
  document.querySelectorAll('form[data-autosubmit], form[data-filter]').forEach(function (f) {
    f.addEventListener('submit', function () {
      try { sessionStorage.setItem(KEY, JSON.stringify({ path: location.pathname, win: window.scrollY, panel: form.scrollTop })); } catch (e) {}
    });
  });
  // Bộ lọc trên điện thoại: bấm nền mờ / phím Esc để đóng
  var panel = document.getElementById('filterPanel');
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') panel.classList.remove('open'); });
  document.addEventListener('click', function (e) {
    if (panel.classList.contains('open') && !panel.contains(e.target) && !e.target.closest('.fp-open')) panel.classList.remove('open');
  });
})();

// Không gửi các ô lọc để trống => địa chỉ trang gọn (viec-lam.php?nganh[]=1 thay vì ...&dia_diem=&cong_ty=&...)
document.querySelectorAll('form[data-autosubmit], form[data-filter], form.search-box').forEach(function (f) {
  f.addEventListener('submit', function () {
    f.querySelectorAll('input, select').forEach(function (el) {
      if (!el.name || el.disabled) return;
      if ((el.type === 'radio' || el.type === 'checkbox') ? false : el.value === '') el.disabled = true;
    });
    f.querySelectorAll('input[type=radio]:checked').forEach(function (el) { if (el.value === '') el.disabled = true; });
    // Bấm Back quay lại trang: bật lại các ô đã tắt
    setTimeout(function () { f.querySelectorAll('[disabled]').forEach(function (el) { if (!el.hasAttribute('data-keep-disabled')) el.disabled = false; }); }, 0);
  });
});

// =====================================================================
//  GIAO DIỆN MỚI (v5) – hiệu ứng trang chủ
// =====================================================================
var GIAM_CHUYEN_DONG = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
var fmt = function (n) { return Number(n).toLocaleString('vi-VN'); };

// Header: đổ bóng + thu gọn khi cuộn
(function () {
  var h = document.querySelector('.site-header');
  if (!h) return;
  var f = function () { h.classList.toggle('scrolled', window.scrollY > 10); };
  window.addEventListener('scroll', f, { passive: true }); f();
})();

// Số đếm tăng dần (data-count) khi phần tử xuất hiện trên màn hình
function demTang(el) {
  var to = +el.getAttribute('data-count'), t0 = null, dur = 1400;
  if (GIAM_CHUYEN_DONG || to === 0) { el.textContent = fmt(to); return; }
  var step = function (t) {
    if (!t0) t0 = t;
    var p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3);
    el.textContent = fmt(Math.round(to * e));
    if (p < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}

// Xuất hiện khi cuộn (.reveal), lệch thời gian cho các phần tử trong .stagger
(function () {
  document.querySelectorAll('.stagger').forEach(function (g) {
    Array.prototype.forEach.call(g.querySelectorAll(':scope > .reveal'), function (el, i) { el.style.setProperty('--d', (i % 8) * 0.07 + 's'); });
  });
  var items = document.querySelectorAll('.reveal, [data-count], .hot-list');
  if (!('IntersectionObserver' in window)) { items.forEach(function (el) { el.classList.add('in'); if (el.hasAttribute('data-count')) demTang(el); }); return; }
  var io = new IntersectionObserver(function (es) {
    es.forEach(function (en) {
      if (!en.isIntersecting) return;
      en.target.classList.add('in');
      if (en.target.hasAttribute('data-count')) demTang(en.target);
      io.unobserve(en.target);
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  items.forEach(function (el) { io.observe(el); });
})();

// Tiêu đề hero: tên ngành nghề đổi lần lượt
(function () {
  var el = document.querySelector('.hx-rotate');
  if (!el || GIAM_CHUYEN_DONG) return;
  var words = []; try { words = JSON.parse(el.getAttribute('data-words')); } catch (e) {}
  if (words.length < 2) return;
  var i = 0;
  setInterval(function () {
    el.classList.add('out');
    setTimeout(function () { i = (i + 1) % words.length; el.textContent = words[i]; el.classList.remove('out'); }, 350);
  }, 2600);
})();

// Banner quảng cáo trượt: tự chuyển, có nút trước/sau, chấm có thanh tiến trình, vuốt trên điện thoại, dừng khi rê chuột
document.querySelectorAll('[data-slider]').forEach(function (box) {
  var slides = box.querySelectorAll('.ad-slide'), dots = box.querySelectorAll('.ad-dots button');
  if (slides.length < 2) return;
  var ms = +box.getAttribute('data-interval') || 5000, i = 0, timer;
  box.style.setProperty('--dur', ms + 'ms');
  var show = function (n) {
    i = (n + slides.length) % slides.length;
    slides.forEach(function (s, k) { s.classList.toggle('active', k === i); s.setAttribute('aria-hidden', k !== i); s.tabIndex = k === i ? 0 : -1; });
    dots.forEach(function (d, k) { d.classList.remove('active'); if (k === i) { void d.offsetWidth; d.classList.add('active'); } });
  };
  var play = function () { clearInterval(timer); if (!GIAM_CHUYEN_DONG) timer = setInterval(function () { show(i + 1); }, ms); box.classList.remove('paused'); };
  var stop = function () { clearInterval(timer); box.classList.add('paused'); };
  dots.forEach(function (d, k) { d.addEventListener('click', function () { show(k); play(); }); });
  var prev = box.querySelector('.ad-nav.prev'), next = box.querySelector('.ad-nav.next');
  if (prev) prev.addEventListener('click', function () { show(i - 1); play(); });
  if (next) next.addEventListener('click', function () { show(i + 1); play(); });
  box.addEventListener('mouseenter', stop); box.addEventListener('mouseleave', play);
  box.addEventListener('focusin', stop); box.addEventListener('focusout', play);
  var x0 = null;
  box.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
  box.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) { show(i + (dx < 0 ? 1 : -1)); play(); } x0 = null; });
  document.addEventListener('visibilitychange', function () { document.hidden ? stop() : play(); });
  show(0); play();
});

// Thẻ nhà tuyển dụng nổi bật: nghiêng 3D + vệt sáng theo con trỏ chuột
(function () {
  if (GIAM_CHUYEN_DONG || !window.matchMedia('(hover: hover)').matches) return;
  document.querySelectorAll('[data-tilt]').forEach(function (c) {
    c.addEventListener('mousemove', function (e) {
      var r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      c.style.transform = 'translateY(-6px) rotateX(' + ((0.5 - y) * 8).toFixed(2) + 'deg) rotateY(' + ((x - 0.5) * 10).toFixed(2) + 'deg)';
      c.style.setProperty('--mx', (x * 100) + '%'); c.style.setProperty('--my', (y * 100) + '%');
    });
    c.addEventListener('mouseleave', function () { c.style.transform = ''; });
  });
})();

// Bảng xếp hạng: chuyển nhóm + vòng tròn đếm ngược tới lần tính lại kế tiếp (mỗi giờ)
(function () {
  document.querySelectorAll('[data-st]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var k = btn.getAttribute('data-st');
      document.querySelectorAll('[data-st]').forEach(function (b) { b.classList.toggle('active', b === btn); b.setAttribute('aria-selected', b === btn); });
      document.querySelectorAll('[data-st-list]').forEach(function (l) { l.hidden = l.getAttribute('data-st-list') !== k; if (!l.hidden) { l.classList.remove('in'); void l.offsetWidth; l.classList.add('in'); } });
      document.querySelectorAll('[data-st-show]').forEach(function (l) { l.hidden = l.getAttribute('data-st-show') !== k; });
    });
  });
  var box = document.querySelector('.hot-timer');
  if (!box) return;
  var end = Date.now() + (+box.getAttribute('data-seconds')) * 1000;
  var out = box.querySelector('[data-t=mmss]'), ring = box.querySelector('.t-fg');
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var tick = function () {
    var s = Math.max(0, Math.round((end - Date.now()) / 1000));
    out.textContent = pad(Math.floor(s / 60)) + ':' + pad(s % 60);
    ring.style.setProperty('--off', (100 - s / 36).toFixed(2));   // 3600 giây = cả vòng
    if (s === 0) { clearInterval(iv); setTimeout(function () { location.reload(); }, 1500); }
  };
  var iv = setInterval(tick, 1000); tick();
})();

// InfoCV hôm nay: vẽ biểu đồ lượt truy cập (theo giờ / theo ngày) bằng SVG
var veBieuDo = (function () {
  var box = document.getElementById('visitChart');
  if (!box) return function () {};
  var mode = 'gio', W = 560, H = 230, L = 34, R = 10, T = 18, B = 30;
  var esc = function (s) { return String(s).replace(/[<>&"]/g, function (c) { return { '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[c]; }); };
  var tranTren = function (m) { m = Math.max(1, m); var b = Math.pow(10, Math.floor(Math.log10(m))), s = [1, 2, 2.5, 5, 10]; for (var k = 0; k < s.length; k++) if (s[k] * b >= m) return s[k] * b; return 10 * b; };
  var luoi = function (max) {
    var h = '';
    for (var k = 0; k <= 4; k++) { var y = T + (H - T - B) * k / 4; h += '<line class="gl" x1="' + L + '" x2="' + (W - R) + '" y1="' + y + '" y2="' + y + '"/><text class="yl" x="' + (L - 6) + '" y="' + (y + 4) + '">' + Math.round(max * (4 - k) / 4) + '</text>'; }
    return h;
  };
  var ve = function () {
    var svg = '<svg viewBox="0 0 ' + W + ' ' + H + '"><defs><linearGradient id="barG" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FDBA74"/><stop offset="1" stop-color="#F97316" stop-opacity=".55"/></linearGradient></defs>';
    if (mode === 'gio') {
      var g = JSON.parse(box.getAttribute('data-gio')), now = new Date().getHours(), max = tranTren(Math.max.apply(null, g));
      var bw = (W - L - R) / 24;
      svg += luoi(max);
      g.forEach(function (v, k) {
        var h = (H - T - B) * v / max, x = L + k * bw + 2, y = H - B - h;
        svg += '<rect class="bar' + (k === now ? ' now' : '') + '" style="--i:' + k + '" x="' + x.toFixed(1) + '" y="' + y.toFixed(1) + '" width="' + (bw - 4).toFixed(1) + '" height="' + Math.max(h, v ? 2 : 0).toFixed(1) + '" rx="3"><title>' + k + 'h – ' + (k + 1) + 'h: ' + v + ' lượt</title></rect>';
        if (v && h > 14) svg += '<text class="vl" x="' + (x + (bw - 4) / 2).toFixed(1) + '" y="' + (y - 4).toFixed(1) + '">' + v + '</text>';
        if (k % 3 === 0) svg += '<text class="xl" x="' + (x + (bw - 4) / 2).toFixed(1) + '" y="' + (H - B + 16) + '">' + k + 'h</text>';
      });
    } else {
      var d = JSON.parse(box.getAttribute('data-ngay')), keys = Object.keys(d), vals = keys.map(function (k) { return d[k]; });
      var max2 = tranTren(Math.max.apply(null, vals)), n = keys.length, dx = n > 1 ? (W - L - R - 20) / (n - 1) : 0;
      var pts = vals.map(function (v, k) { return [L + 10 + (n > 1 ? k * dx : (W - L - R) / 2), T + (H - T - B) * (1 - v / max2)]; });
      svg += luoi(max2);
      if (n > 1) {
        var p = pts.map(function (q) { return q[0].toFixed(1) + ',' + q[1].toFixed(1); }).join(' ');
        svg += '<polygon class="ar" points="' + pts[0][0].toFixed(1) + ',' + (H - B) + ' ' + p + ' ' + pts[n - 1][0].toFixed(1) + ',' + (H - B) + '"/><polyline class="ln" points="' + p + '"/>';
      }
      pts.forEach(function (q, k) {
        var nd = keys[k].split('-'), nhan = nd[2] + '/' + nd[1];
        svg += '<circle class="dt" cx="' + q[0].toFixed(1) + '" cy="' + q[1].toFixed(1) + '" r="4"><title>' + esc(nhan) + ': ' + vals[k] + ' lượt</title></circle>';
        if (n <= 8 || k % 2 === (n - 1) % 2) svg += '<text class="xl" x="' + q[0].toFixed(1) + '" y="' + (H - B + 16) + '">' + nhan + '</text>';
        if (n <= 8) svg += '<text class="vl" x="' + q[0].toFixed(1) + '" y="' + (q[1] - 9).toFixed(1) + '">' + vals[k] + '</text>';
      });
    }
    box.innerHTML = svg + '</svg>';
  };
  document.querySelectorAll('[data-chart]').forEach(function (b) {
    b.addEventListener('click', function () {
      mode = b.getAttribute('data-chart');
      document.querySelectorAll('[data-chart]').forEach(function (x) { x.classList.toggle('active', x === b); x.setAttribute('aria-selected', x === b); });
      ve();
    });
  });
  ve();
  return function (gio, homNay) {
    box.setAttribute('data-gio', JSON.stringify(gio));
    try { var d = JSON.parse(box.getAttribute('data-ngay')), k = Object.keys(d); if (k.length) { d[k[k.length - 1]] = homNay; box.setAttribute('data-ngay', JSON.stringify(d)); } } catch (e) {}
    ve();
  };
})();

// Số liệu truy cập THẬT: hỏi máy chủ mỗi 15 giây, số nào thay đổi thì nháy màu
(function () {
  var boxes = document.querySelectorAll('[data-live-stats]');
  if (!boxes.length) return;
  var apiEl = document.querySelector('[data-api]');
  var api = apiEl ? apiEl.getAttribute('data-api') : window.INFOCV_BASE + '/thong-ke-truy-cap.php';
  var cu = null;
  var capNhat = function () {
    if (document.hidden) return;
    fetch(api, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
      boxes.forEach(function (b) {
        b.querySelectorAll('[data-k]').forEach(function (el) {
          var k = el.getAttribute('data-k'); if (!(k in d)) return;
          var moi = k === 'cap_nhat' ? d[k] : fmt(d[k]);
          if (el.textContent !== moi) { el.textContent = moi; if (k !== 'cap_nhat') { el.classList.add('bump'); setTimeout(function () { el.classList.remove('bump'); }, 1200); } }
        });
      });
      var gioMoi = JSON.stringify(d.gio);
      if (cu !== gioMoi) { if (cu !== null) veBieuDo(d.gio, d.hom_nay); cu = gioMoi; }
    }).catch(function () {});
  };
  setInterval(capNhat, 15000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) capNhat(); });
})();

// ===== Trang chủ: Nhà tuyển dụng nổi bật – băng trượt (nút ‹ ›, chấm trang, kéo chuột / vuốt) =====
(function () {
  var box = document.querySelector('[data-ntd-slider]');
  if (!box) return;
  var prev = document.querySelector('[data-ntd-prev]'), next = document.querySelector('[data-ntd-next]');
  var dotsBox = document.querySelector('[data-ntd-dots]'), cur = document.querySelector('[data-ntd-cur]'), total = document.querySelector('[data-ntd-total]');
  var cards = box.children;
  var perView = function () { return Math.max(1, Math.round(box.clientWidth / cards[0].getBoundingClientRect().width)); };
  var pages = function () { return Math.max(1, Math.ceil(cards.length / perView())); };
  var step = function () { return cards.length > 1 ? cards[1].offsetLeft - cards[0].offsetLeft : box.clientWidth; };
  var page = function () { return box.scrollLeft + box.clientWidth >= box.scrollWidth - 4 ? pages() - 1 : Math.round(box.scrollLeft / (step() * perView())); };
  var go = function (p) { box.scrollTo({ left: Math.max(0, p) * step() * perView() }); };
  var buildDots = function () {
    if (!dotsBox) return;
    dotsBox.innerHTML = '';
    for (var i = 0; i < pages(); i++) {
      var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Trang ' + (i + 1));
      b.addEventListener('click', go.bind(null, i)); dotsBox.appendChild(b);
    }
  };
  var update = function () {
    var p = page(), n = pages();
    if (prev) prev.disabled = box.scrollLeft <= 2;
    if (next) next.disabled = box.scrollLeft + box.clientWidth >= box.scrollWidth - 4;
    if (cur) cur.textContent = p + 1; if (total) total.textContent = n;
    if (dotsBox) [].forEach.call(dotsBox.children, function (d, i) { d.classList.toggle('active', i === p); });
  };
  if (prev) prev.addEventListener('click', function () { go(page() - 1); });
  if (next) next.addEventListener('click', function () { go(page() + 1); });
  box.addEventListener('scroll', function () { window.requestAnimationFrame(update); }, { passive: true });
  box.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') { e.preventDefault(); go(page() + 1); } if (e.key === 'ArrowLeft') { e.preventDefault(); go(page() - 1); } });
  window.addEventListener('resize', function () { buildDots(); update(); });
  // Kéo bằng chuột trên máy tính (điện thoại vuốt tự nhiên nhờ cuộn ngang)
  var down = false, moved = false, x0 = 0, s0 = 0;
  box.addEventListener('pointerdown', function (e) { if (e.pointerType !== 'mouse') return; down = true; moved = false; x0 = e.clientX; s0 = box.scrollLeft; });
  window.addEventListener('pointermove', function (e) {
    if (!down) return;
    if (!moved && Math.abs(e.clientX - x0) > 6) { moved = true; box.classList.add('dragging'); }
    if (moved) box.scrollLeft = s0 - (e.clientX - x0);
  });
  window.addEventListener('pointerup', function () {
    if (!down) return; down = false;
    if (moved) { box.classList.remove('dragging'); var w = step(); box.scrollTo({ left: Math.round(box.scrollLeft / w) * w }); }
  });
  box.addEventListener('click', function (e) { if (moved) { e.preventDefault(); moved = false; } }, true);
  box.addEventListener('dragstart', function (e) { e.preventDefault(); });
  buildDots(); update();
})();
