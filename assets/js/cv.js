// =====================================================================
// InfoCV – CV online
//  1) InfoCV.renderCV(data, {mau, anh}) : dựng HTML của CV (6 bố cục)
//  2) InfoCV.SAMPLES                     : dữ liệu CV mẫu hoàn chỉnh (người hư cấu, ảnh minh hoạ)
//  3) Thư viện mẫu (mau-cv.php)          : vẽ ảnh thu nhỏ, đổi màu, xem lớn
//  4) Trình soạn (tao-cv.php)            : form <-> dữ liệu, xem trước trực tiếp, ảnh đại diện, lưu
// =====================================================================
(function () {
  var BASE = (window.INFOCV_BASE || '');
  var esc = function (s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  };
  var lines = function (s) { return String(s || '').split(/\r?\n/).map(function (x) { return x.replace(/^\s*[-•*+]\s*/, '').trim(); }).filter(Boolean); };
  var ul = function (s) { var l = lines(s); return l.length ? '<ul>' + l.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' : ''; };
  var has = function (it) { return Object.keys(it || {}).some(function (k) { return String(it[k] || '').trim(); }); };
  var list = function (a) { return (a || []).filter(has); };
  var skills = function (s) { return String(s || '').split(/[,;\n]+/).map(function (x) { return x.trim(); }).filter(Boolean); };

  // Ảnh: dữ liệu URL (ảnh tải lên) hoặc ảnh minh hoạ "cv-mau/avatar-N.svg"
  function photoUrl(d, o) {
    if (d.hien_anh === false || d.hien_anh === 0 || d.hien_anh === '0') return '';
    var a = d.anh || '';
    if (/^data:image\/(jpeg|png|webp);base64,/.test(a)) return a;
    if (/^cv-mau\/avatar-\d+\.svg$/.test(a)) return BASE + '/assets/img/' + a;
    return o.anh || '';
  }
  function initials(ten) { var p = String(ten || '').trim().split(/\s+/); return (p[p.length - 1] || '?').charAt(0).toUpperCase(); }
  function photo(d, o, cls) {
    var u = photoUrl(d, o);
    return '<div class="' + cls + '">' + (u ? '<img src="' + esc(u) + '" alt="Ảnh đại diện">' : '<span>' + esc(initials(d.ho_ten)) + '</span>') + '</div>';
  }
  function contacts(d) {
    return [['✉', 'Email', d.email], ['☎', 'Điện thoại', d.sdt], ['🎂', 'Ngày sinh', d.ngay_sinh], ['📍', 'Địa chỉ', d.dia_chi], ['🔗', 'Website', d.lien_ket]]
      .filter(function (x) { return String(x[2] || '').trim(); });
  }
  // Mục có thời gian: kiểu "cột" (thời gian bên trái) hoặc "khối"
  function items(arr, title, sub, style) {
    return list(arr).map(function (it) {
      var time = esc(it.thoi_gian || it.nam || '');
      var head = '<b>' + esc(it[title] || '') + '</b>', s = sub && it[sub] ? '<div class="cv-item-sub">' + esc(it[sub]) + '</div>' : '';
      if (style === 'col') return '<div class="cv-row"><div class="cv-time">' + time + '</div><div>' + head + s + ul(it.mo_ta) + '</div></div>';
      return '<div class="cv-item"><div class="cv-item-head">' + head + '<span>' + time + '</span></div>' + s + ul(it.mo_ta) + '</div>';
    }).join('');
  }
  var sec = function (title, body, cls) { return body ? '<section class="cv-sec' + (cls ? ' ' + cls : '') + '"><h3>' + title + '</h3>' + body + '</section>' : ''; };
  var para = function (s) { return s ? '<p>' + esc(s).replace(/\n/g, '<br>') + '</p>' : ''; };
  var chips = function (s) { var k = skills(s); return k.length ? '<ul class="cv-skills">' + k.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' : ''; };
  var certs = function (a) { var c = list(a); return c.length ? '<ul class="cv-certs">' + c.map(function (x) { return '<li><b>' + esc(x.ten) + '</b>' + (x.nam ? ' <span>(' + esc(x.nam) + ')</span>' : '') + '</li>'; }).join('') + '</ul>' : ''; };
  var nameBlock = function (d) {
    return '<h1' + (d.ho_ten ? '' : ' class="cv-empty"') + '>' + esc(d.ho_ten || 'Họ và tên') + '</h1><div class="cv-role">' + esc(d.vi_tri || 'Vị trí ứng tuyển') + '</div>';
  };
  var EMPTY = '<p class="cv-empty cv-empty-block">Thêm kinh nghiệm, học vấn, dự án ở form bên trái…</p>';

  function renderCV(d, o) {
    d = d || {}; o = o || {};
    var mau = o.mau || 'chuyen-nghiep';
    var ct = contacts(d);

    // ---- Tiêu chuẩn: 1 cột, ảnh vuông góc trái, thời gian cột trái
    if (mau === 'tieu-chuan') {
      var info = ct.map(function (x) { return '<tr><th>' + x[1] + ':</th><td>' + esc(x[2]) + '</td></tr>'; }).join('');
      var body = sec('Mục tiêu nghề nghiệp', para(d.muc_tieu)) + sec('Học vấn', items(d.hoc_van, 'truong', 'nganh', 'col')) +
        sec('Kinh nghiệm làm việc', items(d.kinh_nghiem, 'cong_ty', 'vi_tri', 'col')) + sec('Dự án', items(d.du_an, 'ten', 'vai_tro', 'col')) +
        sec('Hoạt động', items(d.hoat_dong, 'ten', '', 'col')) + sec('Chứng chỉ', certs(d.chung_chi)) + sec('Kỹ năng', chips(d.ky_nang)) +
        sec('Ngoại ngữ', para(d.ngoai_ngu)) + sec('Sở thích', para(d.so_thich));
      return '<header class="tc-head">' + photo(d, o, 'tc-photo') + '<div class="tc-id">' + nameBlock(d) + (info ? '<table class="tc-info">' + info + '</table>' : '') + '</div></header>' +
        '<div class="tc-body">' + (body || EMPTY) + '</div>';
    }
    // ---- Tiêu chuẩn (ít kinh nghiệm): tiêu đề mục ở giữa, ảnh tròn, liên hệ 1 hàng
    if (mau === 'it-kinh-nghiem') {
      var row = ct.map(function (x) { return '<span>' + x[0] + ' ' + esc(x[2]) + '</span>'; }).join('');
      var b2 = sec('Mục tiêu nghề nghiệp', para(d.muc_tieu)) + sec('Học vấn', items(d.hoc_van, 'truong', 'nganh', 'col')) +
        sec('Hoạt động', items(d.hoat_dong, 'ten', '', 'col')) + sec('Kinh nghiệm làm việc', items(d.kinh_nghiem, 'cong_ty', 'vi_tri', 'col')) +
        sec('Dự án', items(d.du_an, 'ten', 'vai_tro', 'col')) + sec('Kỹ năng', chips(d.ky_nang)) + sec('Chứng chỉ', certs(d.chung_chi)) +
        sec('Ngoại ngữ', para(d.ngoai_ngu)) + sec('Sở thích', para(d.so_thich));
      return '<header class="ik-head">' + photo(d, o, 'ik-photo') + '<div>' + nameBlock(d) + (row ? '<div class="ik-contact">' + row + '</div>' : '') + '</div></header>' +
        '<div class="ik-body">' + (b2 || EMPTY) + '</div>';
    }
    // ---- Thanh lịch: ảnh chữ nhật trái, giới thiệu bên phải, hàng 3 cột, kinh nghiệm dạng dòng thời gian
    if (mau === 'thanh-lich') {
      var hv = list(d.hoc_van).map(function (x) { return '<div class="tl-mini"><b>' + esc(x.truong) + '</b><div>' + esc(x.nganh || '') + '</div><small>' + esc(x.thoi_gian || '') + '</small>' + ul(x.mo_ta) + '</div>'; }).join('');
      var cc = list(d.chung_chi).map(function (x) { return '<div class="tl-mini"><small>' + esc(x.nam || '') + '</small><div>' + esc(x.ten) + '</div></div>'; }).join('') + (d.ngoai_ngu ? '<div class="tl-mini"><small>Ngoại ngữ</small><div>' + esc(d.ngoai_ngu) + '</div></div>' : '');
      var tt = ct.map(function (x) { return '<li><i>' + x[0] + '</i>' + esc(x[2]) + '</li>'; }).join('');
      var tline = function (arr, t, s) {
        return list(arr).map(function (it) { return '<div class="tl-tl"><div class="tl-when"><b>' + esc(it.thoi_gian || '') + '</b><span>' + esc(it[t] || '') + '</span></div><div class="tl-what"><b>' + esc(it[s] || it[t] || '') + '</b>' + ul(it.mo_ta) + '</div></div>'; }).join('');
      };
      var b3 = '<div class="tl-cols">' + sec('Thông tin cá nhân', tt ? '<ul class="tl-contact">' + tt + '</ul>' : '') + sec('Học vấn', hv) + sec('Chứng chỉ', cc) + '</div>' +
        sec('Kinh nghiệm làm việc', tline(d.kinh_nghiem, 'cong_ty', 'vi_tri'), 'tl-wide') + sec('Dự án', tline(d.du_an, 'ten', 'vai_tro'), 'tl-wide') +
        sec('Hoạt động', tline(d.hoat_dong, 'ten', 'ten'), 'tl-wide') + sec('Kỹ năng', chips(d.ky_nang), 'tl-wide') + sec('Sở thích', para(d.so_thich), 'tl-wide');
      return '<header class="tl-head">' + photo(d, o, 'tl-photo') + '<div class="tl-intro">' + nameBlock(d) + (d.muc_tieu ? '<p class="tl-sum">' + esc(d.muc_tieu) + '</p>' : '') + '</div></header>' + b3;
    }
    // ---- Chuyên nghiệp / Hiện đại / Tối giản: cột bên (liên hệ, kỹ năng) + cột chính
    var lh = ct.map(function (x) { return '<li>' + x[0] + ' ' + esc(x[2]) + '</li>'; }).join('');
    var side = sec('Liên hệ', lh ? '<ul class="cv-contact">' + lh + '</ul>' : '') + sec('Kỹ năng', chips(d.ky_nang)) + sec('Ngoại ngữ', para(d.ngoai_ngu)) +
      sec('Chứng chỉ', certs(d.chung_chi)) + sec('Sở thích', para(d.so_thich));
    var main = sec('Mục tiêu nghề nghiệp', para(d.muc_tieu)) + sec('Kinh nghiệm làm việc', items(d.kinh_nghiem, 'cong_ty', 'vi_tri')) +
      sec('Học vấn', items(d.hoc_van, 'truong', 'nganh')) + sec('Dự án', items(d.du_an, 'ten', 'vai_tro')) + sec('Hoạt động', items(d.hoat_dong, 'ten', ''));
    return '<header class="cv-head">' + photo(d, o, 'cv-avatar') + '<div>' + nameBlock(d) + '</div></header>' +
      '<div class="cv-body"><aside class="cv-side">' + side + '</aside><div class="cv-main">' + (main || EMPTY) + '</div></div>';
  }

  // ===================== DỮ LIỆU CV MẪU (người hư cấu) =====================
  var SAMPLES = {
    'tieu-chuan': { anh: 'cv-mau/avatar-1.svg', ho_ten: 'Trần Đức Huy', vi_tri: 'Chuyên viên Phát triển Kinh doanh', ngay_sinh: '06/12/1998', email: 'tranduchuy@email.com', sdt: '0901 234 567', lien_ket: 'linkedin.com/in/tranduchuy', dia_chi: 'Quận Cầu Giấy, Hà Nội',
      muc_tieu: 'Với 4 năm kinh nghiệm trong lĩnh vực phát triển kinh doanh B2B, tôi mong muốn đóng góp vào việc mở rộng thị trường và xây dựng quan hệ đối tác bền vững. Mục tiêu trong 2 năm tới là trở thành Trưởng nhóm Phát triển Kinh doanh.',
      hoc_van: [{ truong: 'Trường Đại học Kinh tế', nganh: 'Quản trị Kinh doanh', thoi_gian: '2016 – 2020', mo_ta: 'Xếp loại: Khá – GPA 3.2/4\nGiải Nhì cuộc thi Business Case Competition cấp trường' }],
      kinh_nghiem: [
        { cong_ty: 'Công ty TNHH Phần mềm ABC', vi_tri: 'Chuyên viên Phát triển Kinh doanh', thoi_gian: '03/2022 – Hiện tại', mo_ta: 'Tìm kiếm và phát triển 40+ khách hàng doanh nghiệp mới mỗi năm\nĐàm phán, ký kết hợp đồng giá trị trung bình 300 triệu đồng\nĐạt 120% chỉ tiêu doanh số năm 2024\nPhối hợp đội sản phẩm đề xuất 3 gói dịch vụ mới' },
        { cong_ty: 'Công ty Cổ phần XYZ', vi_tri: 'Nhân viên Kinh doanh', thoi_gian: '07/2020 – 02/2022', mo_ta: 'Chăm sóc 80+ khách hàng hiện hữu, tỷ lệ gia hạn hợp đồng 92%\nLập báo cáo doanh số, phân tích đối thủ hằng tháng\nNhân viên xuất sắc quý 3/2021' }],
      chung_chi: [{ ten: 'Chứng chỉ Kỹ năng bán hàng B2B', nam: '2022' }, { ten: 'IELTS 6.5', nam: '2021' }],
      ky_nang: 'Đàm phán, Thuyết trình, Quản lý khách hàng (CRM), Phân tích thị trường, Excel nâng cao, Tiếng Anh giao tiếp' },
    'it-kinh-nghiem': { anh: 'cv-mau/avatar-2.svg', ho_ten: 'Nguyễn Thu Hà', vi_tri: 'Thực tập sinh Kiểm toán', ngay_sinh: '15/03/2004', email: 'nguyenthuha@email.com', sdt: '0912 345 678', dia_chi: 'Quận 3, TP. Hồ Chí Minh', lien_ket: 'linkedin.com/in/nguyenthuha',
      muc_tieu: 'Sinh viên năm cuối ngành Kiểm toán, tư duy logic, cẩn thận và ham học hỏi. Mong muốn được thực tập tại công ty kiểm toán để áp dụng kiến thức chuyên ngành và rèn luyện kỹ năng thực tế.\nMục tiêu dài hạn: trở thành Kiểm toán viên và đạt chứng chỉ ACCA.',
      hoc_van: [{ truong: 'Trường Đại học Kinh tế TP.HCM', nganh: 'Kế toán – Kiểm toán', thoi_gian: '2022 – 2026', mo_ta: 'GPA 3.5/4\nHọc bổng khuyến khích học tập 3 học kỳ\nTop 10 cuộc thi Olympic Kế toán cấp trường' }],
      hoat_dong: [
        { ten: 'CLB Kế toán – Kiểm toán | Trưởng ban Sự kiện', thoi_gian: '2023 – 2025', mo_ta: 'Tổ chức 4 workshop "Hành trang vào nghề kiểm toán" với 300+ sinh viên tham gia\nKết nối khách mời từ các công ty kiểm toán' },
        { ten: 'Tình nguyện viên Mùa hè xanh', thoi_gian: '2023', mo_ta: 'Hướng dẫn học sinh tiểu học tại Bến Tre' }],
      kinh_nghiem: [{ cong_ty: 'Cửa hàng Sách Phương Nam', vi_tri: 'Nhân viên bán hàng bán thời gian', thoi_gian: '2023 – 2024', mo_ta: 'Tư vấn sách, thanh toán, kiểm kê hàng cuối tháng' }],
      ky_nang: 'Excel (Pivot, VLOOKUP), Phần mềm MISA, Đọc hiểu báo cáo tài chính, Làm việc nhóm, Quản lý thời gian',
      chung_chi: [{ ten: 'Tin học văn phòng MOS Excel', nam: '2024' }], ngoai_ngu: 'Tiếng Anh – TOEIC 750', so_thich: 'Đọc sách, cầu lông' },
    'thanh-lich': { anh: 'cv-mau/avatar-3.svg', ho_ten: 'Lê Ngọc Lan', vi_tri: 'Quản lý cửa hàng', ngay_sinh: '15/01/1995', email: 'lengoclan@email.com', sdt: '0903 456 789', dia_chi: 'Quận 1, TP. Hồ Chí Minh',
      muc_tieu: 'Quản lý cửa hàng với hơn 5 năm kinh nghiệm trong lĩnh vực bán lẻ và dịch vụ. Có kinh nghiệm quản lý đội ngũ 20 nhân viên, tối ưu vận hành và nâng cao trải nghiệm khách hàng. Luôn đặt khách hàng làm trung tâm và hướng đến kết quả kinh doanh bền vững.',
      hoc_van: [{ truong: 'Trường Đại học Kinh tế TP.HCM', nganh: 'Quản trị Kinh doanh', thoi_gian: '2013 – 2017', mo_ta: 'Xếp loại: Giỏi' }],
      chung_chi: [{ ten: 'Chứng chỉ Quản lý bán lẻ', nam: '2022' }, { ten: 'IELTS 6.0', nam: '2021' }], ngoai_ngu: 'Tiếng Anh – IELTS 6.0',
      kinh_nghiem: [
        { cong_ty: 'Chuỗi cà phê The Morning', vi_tri: 'Quản lý cửa hàng', thoi_gian: '01/2022 – Hiện tại', mo_ta: 'Quản lý 20 nhân viên, xếp ca, đào tạo nhân viên mới\nĐạt doanh thu 1,2 tỷ đồng/tháng, tăng 18% so với năm trước\nKiểm soát chi phí, tồn kho; giảm hao hụt nguyên liệu 12%\nXử lý phản hồi khách hàng, điểm hài lòng đạt 4.8/5' },
        { cong_ty: 'Siêu thị Mini Xanh', vi_tri: 'Trưởng ca', thoi_gian: '02/2019 – 12/2021', mo_ta: 'Điều phối 8 nhân viên mỗi ca\nKiểm kê hàng hoá, đặt hàng với nhà cung cấp\nNhân viên xuất sắc năm 2020' }],
      ky_nang: 'Quản lý nhân sự, Lập kế hoạch kinh doanh, Chăm sóc khách hàng, Kiểm soát tồn kho, Giải quyết vấn đề', so_thich: 'Nấu ăn, du lịch' },
    'chuyen-nghiep': { anh: 'cv-mau/avatar-4.svg', ho_ten: 'Hoàng Gia Bảo', vi_tri: 'Kế toán tổng hợp', ngay_sinh: '20/08/1997', email: 'hoanggiabao@email.com', sdt: '0934 567 890', dia_chi: 'Quận Đống Đa, Hà Nội',
      muc_tieu: 'Kế toán tổng hợp với 3 năm kinh nghiệm, thành thạo lập báo cáo tài chính và quyết toán thuế. Mong muốn phát triển lên vị trí Kế toán trưởng trong 3 năm tới.',
      kinh_nghiem: [
        { cong_ty: 'Công ty CP Thương mại Hà Thành', vi_tri: 'Kế toán tổng hợp', thoi_gian: '04/2022 – Hiện tại', mo_ta: 'Lập báo cáo tài chính tháng, quý, năm\nKê khai thuế GTGT, TNDN, TNCN; quyết toán thuế cuối năm\nPhối hợp kiểm toán độc lập, không phát sinh sai sót trọng yếu' },
        { cong_ty: 'Công ty TNHH Vận tải Minh Phát', vi_tri: 'Kế toán công nợ', thoi_gian: '07/2020 – 03/2022', mo_ta: 'Theo dõi công nợ 150+ khách hàng\nGiảm nợ quá hạn 25% sau 6 tháng' }],
      hoc_van: [{ truong: 'Học viện Tài chính', nganh: 'Kế toán doanh nghiệp', thoi_gian: '2015 – 2019', mo_ta: 'Tốt nghiệp loại Khá' }],
      ky_nang: 'MISA, Excel nâng cao, Luật thuế, Chuẩn mực kế toán VN, Cẩn thận', chung_chi: [{ ten: 'Chứng chỉ Kế toán trưởng', nam: '2023' }], ngoai_ngu: 'Tiếng Anh – đọc hiểu tài liệu', so_thich: 'Bóng đá, cờ vua' },
    'hien-dai': { anh: 'cv-mau/avatar-5.svg', ho_ten: 'Đỗ Mai Anh', vi_tri: 'Chuyên viên Marketing', ngay_sinh: '10/10/1999', email: 'domaianh@email.com', sdt: '0945 678 901', dia_chi: 'Quận Hải Châu, Đà Nẵng', lien_ket: 'behance.net/domaianh',
      muc_tieu: 'Chuyên viên Marketing 3 năm kinh nghiệm về nội dung và quảng cáo số. Mong muốn dẫn dắt các chiến dịch tích hợp, góp phần tăng trưởng thương hiệu.',
      kinh_nghiem: [
        { cong_ty: 'Công ty Mỹ phẩm Hoa Sen', vi_tri: 'Chuyên viên Digital Marketing', thoi_gian: '05/2022 – Hiện tại', mo_ta: 'Lên kế hoạch và triển khai quảng cáo Facebook, TikTok với ngân sách 200 triệu/tháng\nTăng 60% lượt theo dõi fanpage sau 1 năm\nPhối hợp KOL cho 6 chiến dịch ra mắt sản phẩm' },
        { cong_ty: 'Agency Sáng Tạo Việt', vi_tri: 'Content Creator', thoi_gian: '08/2021 – 04/2022', mo_ta: 'Viết nội dung cho 5 thương hiệu F&B\nSản xuất 30+ video ngắn mỗi tháng' }],
      hoc_van: [{ truong: 'Trường Đại học Kinh tế Đà Nẵng', nganh: 'Marketing', thoi_gian: '2017 – 2021', mo_ta: 'GPA 3.4/4' }],
      du_an: [{ ten: 'Chiến dịch "Xanh cùng Hoa Sen"', vai_tro: 'Trưởng dự án', thoi_gian: '2024', mo_ta: '1,5 triệu lượt tiếp cận, 12.000 đơn hàng trong 4 tuần' }],
      ky_nang: 'Facebook Ads, TikTok Ads, Google Analytics, Canva, CapCut, Copywriting', chung_chi: [{ ten: 'Google Digital Marketing', nam: '2022' }], ngoai_ngu: 'Tiếng Anh – TOEIC 800', so_thich: 'Chụp ảnh, yoga' },
    'toi-gian': { anh: 'cv-mau/avatar-6.svg', ho_ten: 'Võ Thành Nam', vi_tri: 'Lập trình viên Back-end', ngay_sinh: '02/05/2001', email: 'vothanhnam@email.com', sdt: '0967 890 123', dia_chi: 'TP. Thủ Đức, TP. Hồ Chí Minh', lien_ket: 'github.com/vothanhnam',
      muc_tieu: 'Lập trình viên Back-end 2 năm kinh nghiệm với PHP/Laravel và Node.js. Mong muốn tham gia các hệ thống quy mô lớn, nâng cao kỹ năng thiết kế hệ thống.',
      kinh_nghiem: [{ cong_ty: 'Công ty Công nghệ Sóng Mới', vi_tri: 'Back-end Developer', thoi_gian: '07/2023 – Hiện tại', mo_ta: 'Xây dựng API cho ứng dụng đặt lịch với 50.000 người dùng\nTối ưu truy vấn MySQL, giảm 40% thời gian phản hồi\nViết unit test, triển khai CI/CD với GitHub Actions' }],
      du_an: [{ ten: 'Hệ thống quản lý thư viện', vai_tro: 'Back-end', thoi_gian: '2023', mo_ta: 'Laravel, MySQL, Redis\nPhân quyền, mượn trả sách, thống kê' }],
      hoc_van: [{ truong: 'Trường Đại học Bách khoa', nganh: 'Khoa học Máy tính', thoi_gian: '2019 – 2023', mo_ta: 'GPA 3.3/4' }],
      ky_nang: 'PHP, Laravel, Node.js, MySQL, Redis, Docker, Git, REST API', chung_chi: [{ ten: 'AWS Cloud Practitioner', nam: '2024' }], ngoai_ngu: 'Tiếng Anh – đọc tài liệu kỹ thuật', so_thich: 'Đọc blog công nghệ, chơi guitar' }
  };

  function fitPreview(box, scaleEl, page, maxH) {
    if (!box || !page) return;
    var s = Math.min(1, box.clientWidth / page.offsetWidth);
    scaleEl.style.transform = 'scale(' + s + ')';
    box.style.height = Math.ceil(maxH ? Math.min(maxH, page.offsetHeight * s) : page.offsetHeight * s) + 'px';
  }
  window.InfoCV = { renderCV: renderCV, SAMPLES: SAMPLES, fitPreview: fitPreview };

  // ===================== THƯ VIỆN MẪU (mau-cv.php) =====================
  var gallery = document.querySelectorAll('[data-cv-mini]');
  if (gallery.length) {
    var draw = function (card) {
      var mau = card.getAttribute('data-cv-mini'), color = card.getAttribute('data-color');
      var page = card.querySelector('.cv-page');
      page.className = 'cv-page cv-' + mau; page.style.setProperty('--c', color);
      page.innerHTML = renderCV(SAMPLES[mau], { mau: mau });
      fitPreview(card.querySelector('.cv-mini'), card.querySelector('.cvb-scale'), page, 430);
      var use = card.querySelector('[data-use]');
      if (use) use.href = use.getAttribute('data-use') + '&mau_sac=' + encodeURIComponent(color);
    };
    gallery.forEach(function (card) {
      draw(card);
      card.querySelectorAll('[data-pick]').forEach(function (b) {
        b.addEventListener('click', function () {
          card.setAttribute('data-color', b.getAttribute('data-pick'));
          card.querySelectorAll('[data-pick]').forEach(function (x) { x.classList.toggle('on', x === b); });
          draw(card);
        });
      });
    });
    window.addEventListener('resize', function () { gallery.forEach(draw); });
    if (document.fonts) document.fonts.ready.then(function () { gallery.forEach(draw); });
    // Xem lớn
    var modal = document.getElementById('cvModal');
    document.addEventListener('click', function (e) {
      var v = e.target.closest('[data-view]');
      if (v && modal) {
        var card = v.closest('[data-cv-mini]'), mau = card.getAttribute('data-cv-mini');
        var page = modal.querySelector('.cv-page');
        page.className = 'cv-page cv-' + mau; page.style.setProperty('--c', card.getAttribute('data-color'));
        page.innerHTML = renderCV(SAMPLES[mau], { mau: mau });
        modal.querySelector('[data-modal-use]').href = card.querySelector('[data-use]').href;
        modal.querySelector('[data-modal-title]').textContent = 'Mẫu CV ' + card.querySelector('.cvg-info h3').textContent;
        modal.hidden = false; document.body.style.overflow = 'hidden';
        fitPreview(modal.querySelector('.cvb-preview'), modal.querySelector('.cvb-scale'), page);
      }
      if (e.target.closest('[data-close]') || e.target === modal) { modal.hidden = true; document.body.style.overflow = ''; }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal) { modal.hidden = true; document.body.style.overflow = ''; } });
  }

  // ===================== TRÌNH SOẠN CV (tao-cv.php) =====================
  var form = document.getElementById('cvbForm');
  if (!form) return;
  var init = JSON.parse(document.getElementById('cvbInit').textContent);
  var data = init.data || {};
  if (init.mau_vi_du && SAMPLES[init.mau_vi_du]) {   // "Dùng mẫu này": nạp nội dung mẫu, giữ thông tin cá nhân của người dùng nếu có
    var smp = JSON.parse(JSON.stringify(SAMPLES[init.mau_vi_du]));
    ['ho_ten', 'email', 'sdt', 'ngay_sinh', 'dia_chi'].forEach(function (k) { if (data[k]) smp[k] = data[k]; });
    if (init.anh) delete smp.anh;
    data = smp;
  }
  var page = document.getElementById('cvPage'), box = document.getElementById('cvbPreview'), scaleEl = document.getElementById('cvbScale');
  var LISTS = ['kinh_nghiem', 'hoc_van', 'du_an', 'chung_chi', 'hoat_dong'];
  var anh = data.anh || '', hienAnh = !(data.hien_anh === false || data.hien_anh === 0 || data.hien_anh === '0');

  form.querySelectorAll('[data-f]').forEach(function (el) { el.value = data[el.getAttribute('data-f')] || ''; });
  function addItem(key, val) {
    var tpl = form.querySelector('template[data-tpl="' + key + '"]');
    var node = tpl.content.firstElementChild.cloneNode(true);
    node.querySelectorAll('[data-k]').forEach(function (el) { el.value = (val && val[el.getAttribute('data-k')]) || ''; });
    form.querySelector('[data-list="' + key + '"]').appendChild(node);
    return node;
  }
  LISTS.forEach(function (k) { (data[k] || []).forEach(function (v) { addItem(k, v); }); });

  function collect() {
    var d = { anh: anh, hien_anh: hienAnh };
    form.querySelectorAll('[data-f]').forEach(function (el) { d[el.getAttribute('data-f')] = el.value; });
    LISTS.forEach(function (k) {
      d[k] = [];
      form.querySelectorAll('[data-list="' + k + '"] .cvb-item').forEach(function (it) {
        var o = {}; it.querySelectorAll('[data-k]').forEach(function (el) { o[el.getAttribute('data-k')] = el.value; }); d[k].push(o);
      });
    });
    return d;
  }
  function opts() {
    var m = form.querySelector('[name=mau]:checked');
    return { mau: m ? m.value : 'chuyen-nghiep', color: form.querySelector('[name=mau_sac]').value, anh: init.anh };
  }
  // ---- Ảnh đại diện trên CV
  var photoBox = document.getElementById('cvbPhoto');
  function showPhoto() {
    var u = photoUrl({ anh: anh, hien_anh: hienAnh, ho_ten: '' }, { anh: init.anh });
    photoBox.innerHTML = u ? '<img src="' + esc(u) + '" alt="">' : '<span>' + (hienAnh ? 'Chưa có ảnh' : 'Đang ẩn ảnh') + '</span>';
    form.querySelector('[data-photo-toggle]').checked = hienAnh;
  }
  form.querySelector('[data-photo-file]').addEventListener('change', function (e) {
    var f = e.target.files[0]; if (!f) return;
    if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { alert('Chỉ nhận ảnh JPG, PNG hoặc WebP.'); e.target.value = ''; return; }
    if (f.size > 8 * 1024 * 1024) { alert('Ảnh quá lớn (tối đa 8 MB).'); e.target.value = ''; return; }
    var img = new Image(), rd = new FileReader();
    rd.onload = function () { img.src = rd.result; };
    img.onload = function () {   // cắt vuông ở giữa, thu nhỏ còn 360×360, nén JPEG => vài chục KB
      var s = Math.min(img.width, img.height), c = document.createElement('canvas'); c.width = c.height = 360;
      c.getContext('2d').drawImage(img, (img.width - s) / 2, (img.height - s) / 2, s, s, 0, 0, 360, 360);
      anh = c.toDataURL('image/jpeg', 0.85); hienAnh = true; showPhoto(); update(); e.target.value = '';
    };
    rd.readAsDataURL(f);
  });
  form.addEventListener('click', function (e) {
    if (e.target.closest('[data-photo-remove]')) { anh = ''; if (!init.anh) hienAnh = false; showPhoto(); update(); }
    if (e.target.closest('[data-photo-profile]')) { anh = ''; hienAnh = true; showPhoto(); update(); }
  });
  form.querySelector('[data-photo-toggle]').addEventListener('change', function (e) { hienAnh = e.target.checked; showPhoto(); update(); });

  var timer;
  function update() {
    var o = opts();
    page.className = 'cv-page cv-' + o.mau;
    page.style.setProperty('--c', o.color);
    form.querySelectorAll('.cvb-templates .cv-thumb').forEach(function (t) { t.style.setProperty('--c', o.color); });
    page.innerHTML = renderCV(collect(), o);
    fitPreview(box, scaleEl, page);
  }
  form.addEventListener('input', function (e) { if (e.target.type === 'file') return; clearTimeout(timer); timer = setTimeout(update, 120); });
  form.addEventListener('change', function (e) {
    if (e.target.name === 'mau_sac_chon') form.querySelector('[name=mau_sac]').value = e.target.value;
    if (e.target.name === 'mau_sac') form.querySelectorAll('[name=mau_sac_chon]').forEach(function (r) { r.checked = r.value.toLowerCase() === e.target.value.toLowerCase(); });
    if (e.target.type !== 'file') update();
  });
  form.addEventListener('click', function (e) {
    var add = e.target.closest('[data-add]');
    if (add) { var n = addItem(add.getAttribute('data-add')); var f = n.querySelector('input,textarea'); if (f) f.focus(); update(); }
    var del = e.target.closest('.cvb-del');
    if (del && confirm('Xoá mục này?')) { del.closest('.cvb-item').remove(); update(); }
    var h = e.target.closest('.cvb-sec > h2');
    if (h) h.parentElement.classList.toggle('open');
  });
  form.addEventListener('submit', function () { document.getElementById('cvbData').value = JSON.stringify(collect()); });
  window.addEventListener('resize', function () { fitPreview(box, scaleEl, page); });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { fitPreview(box, scaleEl, page); });
  showPhoto(); update();
})();
