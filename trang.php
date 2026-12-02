<?php
// Trang phụ: giới thiệu, liên hệ, điều khoản, bảo mật, hướng dẫn, dành cho NTD
require 'includes/core.php';
$pages = [
  'gioi-thieu' => ['Giới thiệu InfoCV', '<p>InfoCV là cổng thông tin việc làm kết nối người tìm việc và nhà tuyển dụng. Chúng tôi hướng tới việc trở thành nơi tra cứu việc làm nhanh, chính xác và miễn phí cho ứng viên – đặc biệt là sinh viên mới ra trường.</p><p>Mọi tin tuyển dụng đều được quản trị viên kiểm duyệt trước khi hiển thị để đảm bảo độ tin cậy.</p><p class="muted small">Website được thực hiện bởi Nhóm 8 – lớp 012012103105, môn Lập trình web, Trường ĐH Giao thông Vận tải TP.HCM.</p>'],
  'lien-he' => ['Liên hệ', '<p>Mọi góp ý, thắc mắc vui lòng liên hệ Webmaster:</p><p>📧 Email: <a href="mailto:webmaster@infocv.vn">webmaster@infocv.vn</a><br>☎ Hotline: 028 0000 0000 (8:00 – 17:30, thứ 2 – thứ 6)<br>📍 Địa chỉ: TP. Hồ Chí Minh</p>'],
  'dieu-khoan' => ['Điều khoản sử dụng', '<p>1. Người dùng chịu trách nhiệm về tính chính xác của thông tin đăng tải.</p><p>2. Nghiêm cấm đăng tin tuyển dụng thu phí ứng viên, lừa đảo, nội dung vi phạm pháp luật.</p><p>3. InfoCV có quyền gỡ tin, khoá tài khoản vi phạm mà không cần báo trước.</p><p>4. Nhà tuyển dụng chỉ sử dụng thông tin ứng viên cho mục đích tuyển dụng.</p>'],
  'bao-mat' => ['Chính sách bảo mật', '<p>InfoCV chỉ thu thập thông tin cần thiết cho việc tìm việc và tuyển dụng, tuân thủ Nghị định 13/2023/NĐ-CP về bảo vệ dữ liệu cá nhân.</p><p>• Mật khẩu được băm (bcrypt), không lưu dạng rõ.<br>• Ứng viên tự quyết định hồ sơ ở chế độ công khai hay riêng tư.<br>• CV chỉ được gửi tới nhà tuyển dụng mà ứng viên đã chủ động ứng tuyển.<br>• Bạn có thể yêu cầu xoá tài khoản bất kỳ lúc nào qua trang Liên hệ.</p>'],
  'huong-dan' => ['Hướng dẫn sử dụng', '<h2>Dành cho ứng viên</h2><p>1. Đăng ký tài khoản ứng viên và kích hoạt qua email.<br>2. Cập nhật hồ sơ và tải CV (PDF/DOCX).<br>3. Tìm việc bằng ô tìm kiếm và bộ lọc.<br>4. Bấm <b>Ứng tuyển</b>, chọn CV, viết thư giới thiệu.<br>5. Theo dõi trạng thái tại mục <b>Việc đã ứng tuyển</b>.</p><h2>Dành cho nhà tuyển dụng</h2><p>1. Đăng ký tài khoản nhà tuyển dụng.<br>2. Cập nhật hồ sơ công ty, logo.<br>3. Đăng tin – tin chờ quản trị viên duyệt.<br>4. Xem, lọc hồ sơ ứng viên và cập nhật trạng thái.</p>'],
  'nha-tuyen-dung' => ['Dành cho nhà tuyển dụng', '<p>Đăng tin tuyển dụng miễn phí, tiếp cận hàng nghìn ứng viên chất lượng.</p><p>✔ Đăng tin nhanh, quản lý tin dễ dàng<br>✔ Lọc hồ sơ ứng viên, phản hồi trực tiếp<br>✔ Trang giới thiệu công ty riêng, ứng viên theo dõi và đánh giá</p><p><a class="btn btn-accent" href="' . url('dang-ky.php?vai_tro=nha_tuyen_dung') . '">Đăng ký nhà tuyển dụng</a> <a class="btn btn-outline" href="' . url('dang-nhap.php') . '">Đăng nhập</a></p>'],
];
$pg = $pages[get('p')] ?? null;
if (!$pg) redirect('index.php');
$title = $pg[0];
require 'includes/header.php';
?>
<div class="container section" style="max-width:860px"><div class="card prose"><h1><?= e($pg[0]) ?></h1><?= $pg[1] ?></div></div>
<?php require 'includes/footer.php'; ?>
