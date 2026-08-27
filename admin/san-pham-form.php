<?php
/**
 * THÊM / SỬA SẢN PHẨM — một file dùng cho cả hai.
 *
 * Không có `id` trên URL  -> chế độ THÊM (INSERT).
 * Có `id`                 -> chế độ SỬA  (UPDATE).
 *
 * Gộp lại vì hai việc dùng chung toàn bộ phần validate và toàn bộ layout form;
 * tách hai file sẽ phải sửa hai chỗ mỗi lần thêm một trường.
 */
require_once __DIR__ . '/../includes/functions.php';

$base = '../';
$id   = (int) ($_GET['id'] ?? 0);
$sua  = $id > 0;

// Giá trị mặc định cho chế độ thêm
$sp = [
    'ma_sp' => '', 'ten_sp' => '', 'thuong_hieu' => '', 'kich_thuoc' => '',
    'do_phan_giai' => 'Full HD', 'gia' => '', 'giam_gia' => 0,
    'so_luong_ton' => 0, 'hinh_anh' => '', 'mo_ta' => '', 'trang_thai' => 1,
];

if ($sua) {
    $stmt = db()->prepare('SELECT * FROM san_pham WHERE id = ?');
    $stmt->execute([$id]);
    $ban_ghi = $stmt->fetch();
    if (!$ban_ghi) {
        chuyen_trang('san-pham.php', 'Không tìm thấy sản phẩm cần sửa.', 'error');
    }
    $sp = $ban_ghi;
}

$loi = [];

// =====================================================================
// XỬ LÝ LƯU
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Giữ lại đúng những gì người dùng vừa nhập để form không bị trắng khi có lỗi
    $sp = array_merge($sp, [
        'ma_sp'        => trim($_POST['ma_sp'] ?? ''),
        'ten_sp'       => trim($_POST['ten_sp'] ?? ''),
        'thuong_hieu'  => trim($_POST['thuong_hieu'] ?? ''),
        'kich_thuoc'   => trim($_POST['kich_thuoc'] ?? ''),
        'do_phan_giai' => trim($_POST['do_phan_giai'] ?? ''),
        'gia'          => trim($_POST['gia'] ?? ''),
        'giam_gia'     => trim($_POST['giam_gia'] ?? '0'),
        'so_luong_ton' => trim($_POST['so_luong_ton'] ?? '0'),
        'hinh_anh'     => trim($_POST['hinh_anh'] ?? ''),
        'mo_ta'        => trim($_POST['mo_ta'] ?? ''),
        'trang_thai'   => isset($_POST['trang_thai']) ? 1 : 0,
    ]);

    // --- Validate ------------------------------------------------------
    if ($sp['ma_sp'] === '')       $loi['ma_sp'] = 'Nhập mã sản phẩm.';
    if ($sp['ten_sp'] === '')      $loi['ten_sp'] = 'Nhập tên sản phẩm.';
    if ($sp['thuong_hieu'] === '') $loi['thuong_hieu'] = 'Nhập thương hiệu.';

    if (!ctype_digit((string) $sp['kich_thuoc']) || (int) $sp['kich_thuoc'] < 10) {
        $loi['kich_thuoc'] = 'Kích thước phải là số nguyên từ 10 inch trở lên.';
    }
    // Giá: chỉ nhận số nguyên. Người dùng hay nhập "13.990.000" nên bỏ dấu chấm
    // và khoảng trắng trước khi kiểm tra.
    $gia_sach = preg_replace('/[.\s,]/', '', (string) $sp['gia']);
    if (!ctype_digit($gia_sach) || (int) $gia_sach <= 0) {
        $loi['gia'] = 'Giá phải là số nguyên dương (đơn vị đồng).';
    } else {
        $sp['gia'] = (int) $gia_sach;
    }
    if (!ctype_digit((string) $sp['giam_gia']) || (int) $sp['giam_gia'] > 100) {
        $loi['giam_gia'] = 'Giảm giá là số từ 0 đến 100.';
    }
    if (!ctype_digit((string) $sp['so_luong_ton'])) {
        $loi['so_luong_ton'] = 'Số lượng tồn phải là số nguyên không âm.';
    }

    // Mã sản phẩm phải không trùng. Kiểm tra ở PHP để báo lỗi tử tế cho người
    // dùng, nhưng ràng buộc UNIQUE trong CSDL vẫn là chốt cuối cùng.
    if (!isset($loi['ma_sp'])) {
        $sql  = 'SELECT id FROM san_pham WHERE ma_sp = ?' . ($sua ? ' AND id <> ?' : '');
        $args = $sua ? [$sp['ma_sp'], $id] : [$sp['ma_sp']];
        $stmt = db()->prepare($sql);
        $stmt->execute($args);
        if ($stmt->fetch()) {
            $loi['ma_sp'] = 'Mã "' . $sp['ma_sp'] . '" đã được dùng cho sản phẩm khác.';
        }
    }

    // --- Lưu -----------------------------------------------------------
    if (!$loi) {
        try {
            if ($sua) {
                $stmt = db()->prepare(
                    'UPDATE san_pham
                        SET ma_sp = ?, ten_sp = ?, thuong_hieu = ?, kich_thuoc = ?,
                            do_phan_giai = ?, gia = ?, giam_gia = ?, so_luong_ton = ?,
                            hinh_anh = ?, mo_ta = ?, trang_thai = ?
                      WHERE id = ?'
                );
                $stmt->execute([
                    $sp['ma_sp'], $sp['ten_sp'], $sp['thuong_hieu'], (int) $sp['kich_thuoc'],
                    $sp['do_phan_giai'], (int) $sp['gia'], (int) $sp['giam_gia'],
                    (int) $sp['so_luong_ton'], $sp['hinh_anh'] ?: null,
                    $sp['mo_ta'] ?: null, (int) $sp['trang_thai'], $id,
                ]);
                chuyen_trang('san-pham.php', 'Đã cập nhật sản phẩm "' . $sp['ten_sp'] . '".');
            }

            $stmt = db()->prepare(
                'INSERT INTO san_pham
                    (ma_sp, ten_sp, thuong_hieu, kich_thuoc, do_phan_giai,
                     gia, giam_gia, so_luong_ton, hinh_anh, mo_ta, trang_thai)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $sp['ma_sp'], $sp['ten_sp'], $sp['thuong_hieu'], (int) $sp['kich_thuoc'],
                $sp['do_phan_giai'], (int) $sp['gia'], (int) $sp['giam_gia'],
                (int) $sp['so_luong_ton'], $sp['hinh_anh'] ?: null,
                $sp['mo_ta'] ?: null, (int) $sp['trang_thai'],
            ]);
            chuyen_trang('san-pham.php', 'Đã thêm sản phẩm "' . $sp['ten_sp'] . '".');

        } catch (PDOException $e) {
            error_log('Luu san pham that bai: ' . $e->getMessage());
            $loi['chung'] = 'Không lưu được sản phẩm. Vui lòng thử lại.';
        }
    }
}

$tieu_de = ($sua ? 'Sửa' : 'Thêm') . ' sản phẩm — TiviShop';
require __DIR__ . '/../includes/header.php';
?>

<div class="admin-head">
    <h1 class="page-title"><?= $sua ? 'Sửa sản phẩm' : 'Thêm sản phẩm' ?></h1>
    <a class="btn btn-ghost" href="san-pham.php">← Về danh sách</a>
</div>

<?php if (isset($loi['chung'])): ?>
    <div class="alert alert-error"><?= e($loi['chung']) ?></div>
<?php endif; ?>

<form method="post" class="product-form"
      action="san-pham-form.php<?= $sua ? '?id=' . $id : '' ?>">

    <div class="form-row">
        <label>Mã sản phẩm <span class="req">*</span>
            <input type="text" name="ma_sp" maxlength="20" required
                   value="<?= e((string) $sp['ma_sp']) ?>">
            <?php if (isset($loi['ma_sp'])): ?><span class="field-err"><?= e($loi['ma_sp']) ?></span><?php endif; ?>
        </label>

        <label>Thương hiệu <span class="req">*</span>
            <input type="text" name="thuong_hieu" maxlength="50" required
                   list="ds-thuong-hieu" value="<?= e((string) $sp['thuong_hieu']) ?>">
            <datalist id="ds-thuong-hieu">
                <option>Samsung</option><option>LG</option><option>Sony</option>
                <option>TCL</option><option>Casper</option>
            </datalist>
            <?php if (isset($loi['thuong_hieu'])): ?><span class="field-err"><?= e($loi['thuong_hieu']) ?></span><?php endif; ?>
        </label>
    </div>

    <label>Tên sản phẩm <span class="req">*</span>
        <input type="text" name="ten_sp" maxlength="200" required
               value="<?= e((string) $sp['ten_sp']) ?>">
        <?php if (isset($loi['ten_sp'])): ?><span class="field-err"><?= e($loi['ten_sp']) ?></span><?php endif; ?>
    </label>

    <div class="form-row">
        <label>Kích thước (inch) <span class="req">*</span>
            <input type="number" name="kich_thuoc" min="10" max="120" required
                   value="<?= e((string) $sp['kich_thuoc']) ?>">
            <?php if (isset($loi['kich_thuoc'])): ?><span class="field-err"><?= e($loi['kich_thuoc']) ?></span><?php endif; ?>
        </label>

        <label>Độ phân giải <span class="req">*</span>
            <select name="do_phan_giai" required>
                <?php foreach (['HD', 'Full HD', '4K', '8K'] as $dpg): ?>
                    <option value="<?= $dpg ?>" <?= $sp['do_phan_giai'] === $dpg ? 'selected' : '' ?>>
                        <?= $dpg ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>

    <div class="form-row">
        <label>Giá niêm yết (đồng) <span class="req">*</span>
            <input type="text" name="gia" required placeholder="13990000"
                   value="<?= e((string) $sp['gia']) ?>">
            <?php if (isset($loi['gia'])): ?><span class="field-err"><?= e($loi['gia']) ?></span>
            <?php else: ?><span class="field-hint">Nhập số nguyên, có thể gõ dấu chấm.</span><?php endif; ?>
        </label>

        <label>Giảm giá (%)
            <input type="number" name="giam_gia" min="0" max="100"
                   value="<?= e((string) $sp['giam_gia']) ?>">
            <?php if (isset($loi['giam_gia'])): ?><span class="field-err"><?= e($loi['giam_gia']) ?></span><?php endif; ?>
        </label>

        <label>Số lượng tồn
            <input type="number" name="so_luong_ton" min="0"
                   value="<?= e((string) $sp['so_luong_ton']) ?>">
            <?php if (isset($loi['so_luong_ton'])): ?><span class="field-err"><?= e($loi['so_luong_ton']) ?></span><?php endif; ?>
        </label>
    </div>

    <label>Tên file hình ảnh
        <input type="text" name="hinh_anh" maxlength="255" placeholder="tv001.jpg"
               value="<?= e((string) $sp['hinh_anh']) ?>">
        <span class="field-hint">Copy file ảnh vào thư mục <code>assets/img/</code> rồi ghi tên file ở đây.</span>
    </label>

    <label>Mô tả
        <textarea name="mo_ta" rows="4"><?= e((string) $sp['mo_ta']) ?></textarea>
    </label>

    <label class="checkbox">
        <input type="checkbox" name="trang_thai" value="1"
               <?= (int) $sp['trang_thai'] === 1 ? 'checked' : '' ?>>
        Đang bán (bỏ tick để ẩn khỏi trang chủ)
    </label>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-lg">
            <?= $sua ? 'Lưu thay đổi' : 'Thêm sản phẩm' ?>
        </button>
        <a class="btn btn-ghost" href="san-pham.php">Hủy</a>
    </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
