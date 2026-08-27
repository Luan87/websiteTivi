<?php
/**
 * TRANG CHẨN ĐOÁN — mở đầu tiên sau khi cài MAMP để biết còn thiếu gì.
 *
 * Kiểm 5 việc theo đúng thứ tự phụ thuộc: phiên bản PHP -> driver PDO ->
 * kết nối MySQL -> có database -> có đủ 3 bảng và dữ liệu. Mỗi mục sai đều nói
 * rõ phải sửa ở đâu, thay vì để bạn đoán từ một trang trắng.
 *
 * Xóa file này trước khi nộp bài cũng được — nó chỉ dùng lúc dựng môi trường.
 * Nhưng chụp ảnh trang này khi tất cả đã xanh thì dùng được cho phần "kết quả
 * chạy chương trình" trong báo cáo.
 */

// Bật hiện lỗi vì đây đúng là trang để soi lỗi.
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/config/db.php';

$ket_qua = [];

// --- 1. Phiên bản PHP --------------------------------------------------
$ket_qua[] = [
    'ten'   => 'Phiên bản PHP',
    'ok'    => PHP_VERSION_ID >= 80000,
    'gia_tri' => PHP_VERSION,
    'sua'   => 'Code dùng cú pháp match và ?: của PHP 8. MAMP: vào MAMP > Preferences > PHP, '
             . 'chọn phiên bản 8.x rồi bấm OK để khởi động lại.',
];

// --- 2. Driver PDO MySQL ----------------------------------------------
$co_pdo = extension_loaded('pdo_mysql');
$ket_qua[] = [
    'ten'   => 'Driver pdo_mysql',
    'ok'    => $co_pdo,
    'gia_tri' => $co_pdo ? 'đã bật' : 'CHƯA bật',
    'sua'   => 'Mở php.ini (MAMP > File > Edit Template > PHP) và bỏ dấu ; ở dòng extension=pdo_mysql.',
];

// --- 3. Kết nối MySQL --------------------------------------------------
$pdo = null;
$loi_ket_noi = '';
if ($co_pdo) {
    try {
        $pdo = db(true);   // true = ném exception ra để in chi tiết ở đây
    } catch (PDOException $e) {
        $loi_ket_noi = $e->getMessage();
    }
}
$ket_qua[] = [
    'ten'   => 'Kết nối MySQL (' . DB_HOST . ', user ' . DB_USER . ')',
    'ok'    => $pdo !== null,
    'gia_tri' => $pdo !== null ? 'thành công' : $loi_ket_noi,
    'sua'   => 'Mở MAMP xem đèn MySQL Server đã xanh chưa. Nếu lỗi "Connection refused", '
             . "sửa config/db.php: DB_HOST = 'localhost:8889'. Nếu lỗi "
             . '"Access denied", MAMP dùng user root / mật khẩu root.',
];

// --- 4. Database tivi_db ----------------------------------------------
$co_db = false;
if ($pdo) {
    try {
        $pdo->query('SELECT 1');
        $co_db = true;
    } catch (PDOException $e) {
        $loi_ket_noi = $e->getMessage();
    }
}
$ket_qua[] = [
    'ten'   => 'Database ' . DB_NAME,
    'ok'    => $co_db,
    'gia_tri' => $co_db ? 'đã có' : 'chưa có',
    'sua'   => 'Mở http://localhost:8888/phpMyAdmin > tab Import > chọn file '
             . 'database/tivi_db.sql > bấm Import.',
];

// --- 5. Ba bảng + dữ liệu --------------------------------------------
$bang_can = ['san_pham', 'hoa_don', 'chi_tiet_don_hang'];
$bang_thieu = [];
$so_dong = [];
if ($co_db) {
    foreach ($bang_can as $bang) {
        try {
            // Tên bảng không thể truyền qua placeholder, nhưng đây là mảng cứng
            // do lập trình viên khai, không phải input người dùng -> an toàn.
            $so_dong[$bang] = (int) $pdo->query("SELECT COUNT(*) FROM `$bang`")->fetchColumn();
        } catch (PDOException $e) {
            $bang_thieu[] = $bang;
        }
    }
}
$ket_qua[] = [
    'ten'   => 'Ba bảng dữ liệu',
    'ok'    => $co_db && !$bang_thieu,
    'gia_tri' => $bang_thieu
        ? 'thiếu: ' . implode(', ', $bang_thieu)
        : implode(' · ', array_map(
            fn($b) => $b . ': ' . ($so_dong[$b] ?? 0) . ' dòng',
            array_keys($so_dong)
          )),
    'sua'   => 'Import lại database/tivi_db.sql — file này tự DROP rồi tạo lại nên chạy lại được.',
];

$tat_ca_ok = array_reduce($ket_qua, fn($mang, $m) => $mang && $m['ok'], true);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kiểm tra môi trường — TiviShop</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .check-table { width: 100%; border-collapse: collapse; background: #fff;
                       border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.12); }
        .check-table th, .check-table td { padding: 13px 15px; border-top: 1px solid #e0e0e0;
                                           text-align: left; vertical-align: top; }
        .check-table th { background: #f5f5f5; border-top: 0; font-size: 13px;
                          text-transform: uppercase; color: #616161; }
        .st { font-weight: 700; white-space: nowrap; }
        .st-ok   { color: #2e7d32; }
        .st-fail { color: #d32f2f; }
        .fix { color: #616161; font-size: 13px; margin: 6px 0 0; }
        code { background: #f5f5f5; padding: 1px 5px; border-radius: 3px; font-size: 13px; }
    </style>
</head>
<body>
<main class="container">
    <h1 class="page-title">Kiểm tra môi trường</h1>

    <?php if ($tat_ca_ok): ?>
        <div class="alert alert-success">
            <strong>Mọi thứ đã sẵn sàng.</strong>
            Mở <a href="index.php">trang chủ</a> hoặc <a href="cart.php">giỏ hàng</a> để bắt đầu.
        </div>
    <?php else: ?>
        <div class="alert alert-error">
            Còn mục chưa đạt. Sửa <strong>từ trên xuống</strong> — mục dưới phụ thuộc mục trên,
            nên sửa xong mục đầu tiên bị đỏ rồi tải lại trang này.
        </div>
    <?php endif; ?>

    <table class="check-table">
        <thead>
            <tr><th style="width:70px">Kết quả</th><th>Mục kiểm tra</th><th>Giá trị</th></tr>
        </thead>
        <tbody>
        <?php foreach ($ket_qua as $m): ?>
            <tr>
                <td class="st <?= $m['ok'] ? 'st-ok' : 'st-fail' ?>">
                    <?= $m['ok'] ? '✓ ĐẠT' : '✗ LỖI' ?>
                </td>
                <td><strong><?= htmlspecialchars($m['ten'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td>
                    <?= htmlspecialchars((string) $m['gia_tri'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if (!$m['ok']): ?>
                        <p class="fix"><strong>Cách sửa:</strong>
                            <?= htmlspecialchars($m['sua'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p class="muted" style="margin-top:18px">
        Đường dẫn file này: <code><?= htmlspecialchars(__FILE__, ENT_QUOTES, 'UTF-8') ?></code><br>
        Document root: <code><?= htmlspecialchars($_SERVER['DOCUMENT_ROOT'] ?? '?', ENT_QUOTES, 'UTF-8') ?></code>
    </p>
</main>
</body>
</html>
