<?php
/**
 * TRANG CHỦ — danh sách tivi đang bán, có tìm kiếm + lọc thương hiệu + sắp xếp.
 *
 * Toàn bộ điều kiện lọc được ghép vào MỘT câu SQL với tham số ràng buộc, thay vì
 * lấy hết sản phẩm về PHP rồi filter bằng vòng lặp — cách đó chậm và sai khi
 * bảng lớn.
 */
require_once __DIR__ . '/includes/functions.php';

$tu_khoa     = trim($_GET['q'] ?? '');
$thuong_hieu = trim($_GET['brand'] ?? '');
$sap_xep     = $_GET['sort'] ?? '';

// --- Dựng câu WHERE động ------------------------------------------------
$dieu_kien = ['trang_thai = 1'];
$tham_so   = [];

if ($tu_khoa !== '') {
    $dieu_kien[] = '(ten_sp LIKE ? OR ma_sp LIKE ?)';
    $tham_so[]   = '%' . $tu_khoa . '%';
    $tham_so[]   = '%' . $tu_khoa . '%';
}

if ($thuong_hieu !== '') {
    $dieu_kien[] = 'thuong_hieu = ?';
    $tham_so[]   = $thuong_hieu;
}

// Chỉ nhận đúng 3 giá trị sắp xếp cho phép. Không bao giờ nhét $_GET['sort']
// thẳng vào ORDER BY: ORDER BY không thể dùng placeholder, nên ghép chuỗi ở đây
// là một lỗ SQL Injection.
$order_by = match ($sap_xep) {
    'gia_tang'  => 'gia ASC',
    'gia_giam'  => 'gia DESC',
    'ten'       => 'ten_sp ASC',
    default     => 'id DESC',
};

$sql = 'SELECT id, ma_sp, ten_sp, thuong_hieu, kich_thuoc, do_phan_giai,
               gia, giam_gia, so_luong_ton, hinh_anh, mo_ta
        FROM san_pham
        WHERE ' . implode(' AND ', $dieu_kien) . '
        ORDER BY ' . $order_by;

$stmt = db()->prepare($sql);
$stmt->execute($tham_so);
$danh_sach = $stmt->fetchAll();

// Danh sách thương hiệu cho dropdown lọc
$ds_thuong_hieu = db()
    ->query('SELECT DISTINCT thuong_hieu FROM san_pham WHERE trang_thai = 1 ORDER BY thuong_hieu')
    ->fetchAll(PDO::FETCH_COLUMN);

$tieu_de = 'TiviShop — Trang chủ';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <h1>Tivi chính hãng, giá tốt</h1>
    <p>Samsung · LG · Sony · TCL · Casper — bảo hành 24 tháng, giao hàng toàn quốc</p>
</section>

<form class="filter-bar" method="get" action="index.php">
    <input type="text" name="q" placeholder="Tìm theo tên hoặc mã sản phẩm…"
           value="<?= e($tu_khoa) ?>">

    <select name="brand">
        <option value="">Tất cả thương hiệu</option>
        <?php foreach ($ds_thuong_hieu as $th): ?>
            <option value="<?= e($th) ?>" <?= $th === $thuong_hieu ? 'selected' : '' ?>>
                <?= e($th) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="sort">
        <option value="">Mới nhất</option>
        <option value="gia_tang" <?= $sap_xep === 'gia_tang' ? 'selected' : '' ?>>Giá thấp → cao</option>
        <option value="gia_giam" <?= $sap_xep === 'gia_giam' ? 'selected' : '' ?>>Giá cao → thấp</option>
        <option value="ten"      <?= $sap_xep === 'ten'      ? 'selected' : '' ?>>Tên A → Z</option>
    </select>

    <button type="submit" class="btn btn-primary">Tìm</button>
    <?php if ($tu_khoa !== '' || $thuong_hieu !== '' || $sap_xep !== ''): ?>
        <a class="btn btn-ghost" href="index.php">Xóa lọc</a>
    <?php endif; ?>
</form>

<p class="result-count">Tìm thấy <strong><?= count($danh_sach) ?></strong> sản phẩm</p>

<?php if (!$danh_sach): ?>
    <div class="empty-state">
        <p>Không có sản phẩm nào khớp điều kiện tìm kiếm.</p>
        <a class="btn btn-primary" href="index.php">Xem tất cả sản phẩm</a>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($danh_sach as $sp):
            $gia_ban  = gia_sau_giam((int) $sp['gia'], (int) $sp['giam_gia']);
            $con_hang = (int) $sp['so_luong_ton'] > 0;
        ?>
            <article class="product-card">
                <?php if ((int) $sp['giam_gia'] > 0): ?>
                    <span class="badge-sale">-<?= (int) $sp['giam_gia'] ?>%</span>
                <?php endif; ?>

                <img class="product-img" src="<?= e(anh_san_pham($sp['hinh_anh'])) ?>"
                     alt="<?= e($sp['ten_sp']) ?>">

                <div class="product-body">
                    <p class="product-brand"><?= e($sp['thuong_hieu']) ?> · <?= (int) $sp['kich_thuoc'] ?>" · <?= e($sp['do_phan_giai']) ?></p>
                    <h3 class="product-name"><?= e($sp['ten_sp']) ?></h3>

                    <p class="product-price">
                        <strong><?= tien($gia_ban) ?></strong>
                        <?php if ((int) $sp['giam_gia'] > 0): ?>
                            <del><?= tien((int) $sp['gia']) ?></del>
                        <?php endif; ?>
                    </p>

                    <p class="product-stock <?= $con_hang ? '' : 'out' ?>">
                        <?= $con_hang ? 'Còn ' . (int) $sp['so_luong_ton'] . ' sản phẩm' : 'Tạm hết hàng' ?>
                    </p>

                    <?php if ($con_hang): ?>
                        <form method="post" action="cart.php">
                            <input type="hidden" name="hanh_dong" value="them">
                            <input type="hidden" name="san_pham_id" value="<?= (int) $sp['id'] ?>">
                            <button type="submit" class="btn btn-primary btn-block">Thêm vào giỏ</button>
                        </form>
                    <?php else: ?>
                        <button class="btn btn-disabled btn-block" disabled>Hết hàng</button>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
