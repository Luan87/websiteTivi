<?php
/**
 * Hàm dùng chung cho cả trang khách và trang quản lý.
 */

require_once __DIR__ . '/../config/db.php';

/**
 * Khởi tạo session cho giỏ hàng.
 *
 * Ba thứ phải đặt TRƯỚC session_start(), nếu không giỏ hàng sẽ "tự trống":
 *
 * 1. `save_path` RIÊNG. Mặc định PHP lưu session vào thư mục dùng chung
 *    (ở MAMP là /Applications/MAMP/tmp/php). phpMyAdmin và mọi app PHP khác
 *    cùng dùng thư mục đó, nên bộ dọn rác session của chúng xoá luôn file
 *    session của web này — khách thêm hàng xong, quay lại thấy giỏ trống.
 *
 * 2. `gc_maxlifetime` dài hơn. Mặc định chỉ 1440 giây = 24 phút. Khách xem
 *    hàng, đi làm việc khác 25 phút rồi quay lại là mất giỏ. Đặt 3 giờ.
 *
 * 3. `session.name` riêng để cookie không lẫn với app khác chạy cùng localhost
 *    (cookie phân biệt theo host+path, mà localhost thì mọi app dùng chung host).
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    $thu_muc_session = __DIR__ . '/../tmp/session';
    if (!is_dir($thu_muc_session)) {
        @mkdir($thu_muc_session, 0777, true);
    }
    // Chỉ đổi save_path khi thư mục thật sự ghi được, tránh trường hợp không
    // tạo được thư mục rồi session hỏng hoàn toàn.
    if (is_dir($thu_muc_session) && is_writable($thu_muc_session)) {
        session_save_path($thu_muc_session);
    }

    ini_set('session.gc_maxlifetime', '10800');   // 3 giờ
    ini_set('session.cookie_lifetime', '0');      // cookie mất khi đóng trình duyệt
    session_name('TIVISHOP_SID');
    session_start();
}

// ---------------------------------------------------------------------
// Hiển thị
// ---------------------------------------------------------------------

/**
 * In text ra HTML an toàn (chống XSS).
 *
 * Mọi giá trị lấy từ CSDL hay từ $_GET/$_POST đều phải qua hàm này trước khi in.
 * Không có nó, một sản phẩm tên `<script>...</script>` do admin nhập vào sẽ chạy
 * script đó trên máy mọi khách xem trang.
 */
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

/** Định dạng tiền VND: 12591000 -> "12.591.000 đ" */
function tien(int $vnd): string
{
    return number_format($vnd, 0, ',', '.') . ' đ';
}

/**
 * Giá thực khách phải trả sau khi trừ phần trăm giảm.
 *
 * Dùng intdiv để kết quả luôn là số nguyên đồng. Nếu để phép chia thường,
 * 13990000 * 90 / 100 ra float và cộng dồn nhiều dòng sẽ lệch vài đồng so với
 * tổng in trên hóa đơn.
 */
function gia_sau_giam(int $gia, int $giam_gia): int
{
    if ($giam_gia <= 0) {
        return $gia;
    }
    if ($giam_gia >= 100) {
        return 0;
    }
    return intdiv($gia * (100 - $giam_gia), 100);
}

// ---------------------------------------------------------------------
// Điều hướng & thông báo
// ---------------------------------------------------------------------

/**
 * Nhắn một câu cho trang kế tiếp rồi chuyển trang.
 *
 * Dùng redirect sau khi ghi CSDL (mẫu POST-Redirect-GET) để khách bấm F5 không
 * gửi lại form và tạo thêm một hóa đơn trùng.
 */
function chuyen_trang(string $url, string $thong_bao = '', string $loai = 'success'): void
{
    if ($thong_bao !== '') {
        $_SESSION['flash'] = ['msg' => $thong_bao, 'loai' => $loai];
    }
    header('Location: ' . $url);
    exit;
}

/** Lấy thông báo ra và xóa khỏi session, để nó chỉ hiện đúng một lần. */
function lay_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// ---------------------------------------------------------------------
// Giỏ hàng — lưu trong session, dạng [san_pham_id => so_luong]
//
// Chỉ lưu id và số lượng, KHÔNG lưu giá. Giá luôn đọc lại từ CSDL khi hiển thị
// và khi đặt hàng, nên khách không thể sửa giá bằng cách can thiệp session/cookie.
// ---------------------------------------------------------------------

function gio_hang(): array
{
    return $_SESSION['gio_hang'] ?? [];
}

function them_vao_gio(int $san_pham_id, int $so_luong = 1): void
{
    if ($so_luong < 1) {
        return;
    }
    $gio = gio_hang();
    $gio[$san_pham_id] = ($gio[$san_pham_id] ?? 0) + $so_luong;
    $_SESSION['gio_hang'] = $gio;
}

function cap_nhat_gio(int $san_pham_id, int $so_luong): void
{
    $gio = gio_hang();
    if ($so_luong < 1) {
        unset($gio[$san_pham_id]);
    } else {
        $gio[$san_pham_id] = $so_luong;
    }
    $_SESSION['gio_hang'] = $gio;
}

function xoa_khoi_gio(int $san_pham_id): void
{
    $gio = gio_hang();
    unset($gio[$san_pham_id]);
    $_SESSION['gio_hang'] = $gio;
}

function xoa_sach_gio(): void
{
    unset($_SESSION['gio_hang']);
}

/** Tổng số cái trong giỏ, để in lên icon giỏ hàng ở header. */
function so_luong_trong_gio(): int
{
    return array_sum(gio_hang());
}

/**
 * Đọc chi tiết giỏ hàng từ CSDL.
 *
 * Trả về mảng dòng, mỗi dòng có đủ thông tin sản phẩm + so_luong + thanh_tien,
 * kèm tổng tiền. Một truy vấn `IN (...)` cho cả giỏ thay vì truy vấn từng sản
 * phẩm trong vòng lặp.
 */
function chi_tiet_gio_hang(): array
{
    $gio = gio_hang();
    if (!$gio) {
        return ['dong' => [], 'tong_tien' => 0];
    }

    $ids = array_map('intval', array_keys($gio));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $sql = "SELECT id, ma_sp, ten_sp, thuong_hieu, kich_thuoc, gia, giam_gia, so_luong_ton, hinh_anh
            FROM san_pham
            WHERE id IN ($placeholders)";
    $stmt = db()->prepare($sql);
    $stmt->execute($ids);

    $dong = [];
    $tong_tien = 0;
    foreach ($stmt->fetchAll() as $sp) {
        $so_luong  = (int) $gio[$sp['id']];
        $don_gia   = gia_sau_giam((int) $sp['gia'], (int) $sp['giam_gia']);
        $thanh_tien = $don_gia * $so_luong;

        $sp['so_luong']   = $so_luong;
        $sp['don_gia']    = $don_gia;
        $sp['thanh_tien'] = $thanh_tien;
        $dong[] = $sp;

        $tong_tien += $thanh_tien;
    }

    return ['dong' => $dong, 'tong_tien' => $tong_tien];
}

// ---------------------------------------------------------------------
// Mã hóa đơn
// ---------------------------------------------------------------------

/**
 * Sinh mã hóa đơn dạng HD + yyyymmdd + số thứ tự trong ngày, vd HD20260827003.
 *
 * Đếm số hóa đơn đã có trong ngày rồi +1. Với bài tập một người dùng thì đủ;
 * hệ thống thật nhiều người đặt cùng lúc phải dùng bảng sequence hoặc cột
 * AUTO_INCREMENT để tránh hai đơn ăn cùng một số.
 */
function sinh_ma_hoa_don(): string
{
    $ngay = date('Ymd');
    $stmt = db()->prepare('SELECT COUNT(*) FROM hoa_don WHERE DATE(ngay_dat) = CURDATE()');
    $stmt->execute();
    $stt = (int) $stmt->fetchColumn() + 1;

    return sprintf('HD%s%03d', $ngay, $stt);
}

/** Nhãn tiếng Việt cho trạng thái đơn. */
function nhan_trang_thai(string $trang_thai): string
{
    return [
        'CHO_XU_LY'    => 'Chờ xử lý',
        'DA_XAC_NHAN'  => 'Đã xác nhận',
        'DA_GIAO'      => 'Đã giao',
        'DA_HUY'       => 'Đã hủy',
    ][$trang_thai] ?? $trang_thai;
}

/** Đường dẫn ảnh sản phẩm, có ảnh thay thế khi thiếu file. */
function anh_san_pham(?string $hinh_anh, string $base = ''): string
{
    if ($hinh_anh && is_file(__DIR__ . '/../assets/img/' . $hinh_anh)) {
        return $base . 'assets/img/' . $hinh_anh;
    }
    return $base . 'assets/img/no-image.svg';
}
