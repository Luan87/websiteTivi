<?php
/**
 * QUẢN LÝ SẢN PHẨM — danh sách + xóa.
 *
 * Thêm/sửa nằm ở `san-pham-form.php`. Xóa xử lý tại đây vì nó chỉ cần 1 id và
 * không có form nhập liệu.
 */
require_once __DIR__ . '/../includes/functions.php';

$base = '../';

// --- Xóa ---------------------------------------------------------------
// Chỉ nhận POST, không nhận GET: nếu để xóa bằng link GET thì mọi thứ tự động
// tải URL (trình duyệt prefetch, bot quét trang) đều có thể xóa mất sản phẩm.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['hanh_dong'] ?? '') === 'xoa') {
    $id = (int) ($_POST['id'] ?? 0);

    $stmt = db()->prepare('SELECT ten_sp FROM san_pham WHERE id = ?');
    $stmt->execute([$id]);
    $sp = $stmt->fetch();

    if (!$sp) {
        chuyen_trang('san-pham.php', 'Không tìm thấy sản phẩm cần xóa.', 'error');
    }

    // Sản phẩm đã nằm trong hóa đơn thì KHÔNG xóa cứng — khóa ngoại
    // chi_tiet_don_hang.san_pham_id sẽ chặn, và kể cả bỏ khóa ngoại thì hóa đơn
    // cũ cũng mất tên sản phẩm. Chuyển sang ẩn (trang_thai = 0) để lịch sử đơn
    // hàng còn nguyên.
    $stmt = db()->prepare('SELECT COUNT(*) FROM chi_tiet_don_hang WHERE san_pham_id = ?');
    $stmt->execute([$id]);
    $da_ban = (int) $stmt->fetchColumn();

    if ($da_ban > 0) {
        db()->prepare('UPDATE san_pham SET trang_thai = 0 WHERE id = ?')->execute([$id]);
        chuyen_trang('san-pham.php',
            'Sản phẩm "' . $sp['ten_sp'] . '" đã có trong ' . $da_ban .
            ' đơn hàng nên được ẩn khỏi trang bán, không xóa khỏi CSDL.', 'info');
    }

    db()->prepare('DELETE FROM san_pham WHERE id = ?')->execute([$id]);
    chuyen_trang('san-pham.php', 'Đã xóa sản phẩm "' . $sp['ten_sp'] . '".');
}

// --- Danh sách ---------------------------------------------------------
$tu_khoa   = trim($_GET['q'] ?? '');
$dieu_kien = [];
$tham_so   = [];

if ($tu_khoa !== '') {
    $dieu_kien[] = '(ten_sp LIKE ? OR ma_sp LIKE ? OR thuong_hieu LIKE ?)';
    $tham_so     = ['%' . $tu_khoa . '%', '%' . $tu_khoa . '%', '%' . $tu_khoa . '%'];
}

$where = $dieu_kien ? 'WHERE ' . implode(' AND ', $dieu_kien) : '';
$stmt  = db()->prepare("SELECT * FROM san_pham $where ORDER BY id DESC");
$stmt->execute($tham_so);
$danh_sach = $stmt->fetchAll();

$tieu_de = 'Quản lý sản phẩm — TiviShop';
require __DIR__ . '/../includes/header.php';
?>

<div class="admin-head">
    <h1 class="page-title">Quản lý sản phẩm</h1>
    <a class="btn btn-primary" href="san-pham-form.php">+ Thêm sản phẩm</a>
</div>

<form class="filter-bar" method="get" action="san-pham.php">
    <input type="text" name="q" placeholder="Tìm theo tên, mã hoặc thương hiệu…" value="<?= e($tu_khoa) ?>">
    <button type="submit" class="btn btn-primary">Tìm</button>
    <?php if ($tu_khoa !== ''): ?>
        <a class="btn btn-ghost" href="san-pham.php">Xóa lọc</a>
    <?php endif; ?>
</form>

<p class="result-count">Tổng <strong><?= count($danh_sach) ?></strong> sản phẩm</p>

<?php if (!$danh_sach): ?>
    <div class="empty-state"><p>Chưa có sản phẩm nào.</p></div>
<?php else: ?>
    <table class="admin-table">
        <thead>
            <tr>
                <th>Mã</th>
                <th colspan="2">Sản phẩm</th>
                <th>Thông số</th>
                <th class="right">Giá</th>
                <th class="center">Giảm</th>
                <th class="center">Tồn</th>
                <th class="center">Trạng thái</th>
                <th class="center">Thao tác</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($danh_sach as $sp): ?>
            <tr>
                <td><code><?= e($sp['ma_sp']) ?></code></td>
                <td class="cart-thumb">
                    <img src="<?= e(anh_san_pham($sp['hinh_anh'], $base)) ?>" alt="">
                </td>
                <td><?= e($sp['ten_sp']) ?></td>
                <td class="muted">
                    <?= e($sp['thuong_hieu']) ?><br>
                    <?= (int) $sp['kich_thuoc'] ?>" · <?= e($sp['do_phan_giai']) ?>
                </td>
                <td class="right"><?= tien((int) $sp['gia']) ?></td>
                <td class="center"><?= (int) $sp['giam_gia'] ?>%</td>
                <td class="center <?= (int) $sp['so_luong_ton'] === 0 ? 'warn' : '' ?>">
                    <?= (int) $sp['so_luong_ton'] ?>
                </td>
                <td class="center">
                    <?php if ((int) $sp['trang_thai'] === 1): ?>
                        <span class="tag tag-on">Đang bán</span>
                    <?php else: ?>
                        <span class="tag tag-off">Đã ẩn</span>
                    <?php endif; ?>
                </td>
                <td class="center nowrap">
                    <a class="btn btn-sm btn-secondary"
                       href="san-pham-form.php?id=<?= (int) $sp['id'] ?>">Sửa</a>
                    <form method="post" action="san-pham.php" class="inline-form"
                          onsubmit="return confirm('Xóa sản phẩm &quot;<?= e($sp['ten_sp']) ?>&quot;?');">
                        <input type="hidden" name="hanh_dong" value="xoa">
                        <input type="hidden" name="id" value="<?= (int) $sp['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
