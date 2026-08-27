<?php
/**
 * TRANG GIỎ HÀNG — xem, sửa số lượng, xóa dòng, và đặt hàng.
 *
 * Cùng một file xử lý cả 4 hành động POST (them / cap_nhat / xoa / dat_hang) rồi
 * luôn redirect về chính nó. Nhờ vậy khách bấm F5 sau khi đặt hàng sẽ chỉ tải
 * lại trang GET, không gửi lại form và không tạo hóa đơn trùng
 * (mẫu POST-Redirect-GET).
 */
require_once __DIR__ . '/includes/functions.php';

// =====================================================================
// XỬ LÝ POST
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanh_dong = $_POST['hanh_dong'] ?? '';

    // --- Thêm 1 sản phẩm vào giỏ (bấm từ trang chủ) -------------------
    if ($hanh_dong === 'them') {
        $id = (int) ($_POST['san_pham_id'] ?? 0);

        // Kiểm tra sản phẩm có thật, đang bán và còn hàng. Không tin id do
        // client gửi lên: khách có thể sửa hidden input thành id bất kỳ.
        $stmt = db()->prepare('SELECT ten_sp, so_luong_ton FROM san_pham WHERE id = ? AND trang_thai = 1');
        $stmt->execute([$id]);
        $sp = $stmt->fetch();

        if (!$sp) {
            chuyen_trang('index.php', 'Sản phẩm không tồn tại hoặc đã ngừng bán.', 'error');
        }
        if ((int) $sp['so_luong_ton'] < 1) {
            chuyen_trang('index.php', 'Sản phẩm "' . $sp['ten_sp'] . '" đã hết hàng.', 'error');
        }

        them_vao_gio($id);

        // Ở LẠI trang chủ, KHÔNG nhảy sang cart.php.
        // Trang giỏ hàng có sẵn form "Thông tin nhận hàng" ngay dưới bảng, nên
        // nhảy sang đó ngay sau khi thêm làm khách tưởng hệ thống đã báo đặt
        // hàng thành công rồi mới đòi điền thông tin — ngược thứ tự. Các trang
        // bán hàng thật đều giữ khách ở danh sách để chọn tiếp, chỉ tăng số
        // trên icon giỏ; khách tự bấm "Giỏ hàng" khi muốn thanh toán.
        chuyen_trang(
            'index.php',
            'Đã thêm "' . $sp['ten_sp'] . '" vào giỏ hàng. Bấm "Giỏ hàng" ở trên để đặt hàng.'
        );
    }

    // --- Sửa số lượng nhiều dòng cùng lúc -----------------------------
    if ($hanh_dong === 'cap_nhat') {
        $so_luong_moi = $_POST['so_luong'] ?? [];
        foreach ($so_luong_moi as $id => $sl) {
            cap_nhat_gio((int) $id, (int) $sl);
        }
        chuyen_trang('cart.php', 'Đã cập nhật giỏ hàng.');
    }

    // --- Xóa 1 dòng ---------------------------------------------------
    if ($hanh_dong === 'xoa') {
        xoa_khoi_gio((int) ($_POST['san_pham_id'] ?? 0));
        chuyen_trang('cart.php', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }

    // --- Đặt hàng: ghi hoa_don + chi_tiet_don_hang --------------------
    if ($hanh_dong === 'dat_hang') {
        $ho_ten     = trim($_POST['ho_ten'] ?? '');
        $dien_thoai = trim($_POST['dien_thoai'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $dia_chi    = trim($_POST['dia_chi'] ?? '');
        $ghi_chu    = trim($_POST['ghi_chu'] ?? '');

        $gio = chi_tiet_gio_hang();

        // Kiểm tra phía server, không dựa vào `required` của HTML: người dùng có
        // thể bỏ qua validate của trình duyệt.
        $loi = [];
        if ($ho_ten === '')                                  $loi[] = 'Vui lòng nhập họ tên.';
        if (!preg_match('/^0\d{9}$/', $dien_thoai))          $loi[] = 'Số điện thoại phải gồm 10 số và bắt đầu bằng 0.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $loi[] = 'Email không đúng định dạng.';
        if ($dia_chi === '')                                 $loi[] = 'Vui lòng nhập địa chỉ nhận hàng.';
        if (!$gio['dong'])                                   $loi[] = 'Giỏ hàng đang trống.';

        // Chốt lại tồn kho ngay trước khi ghi: sản phẩm có thể đã bán hết trong
        // lúc khách còn đang điền form.
        foreach ($gio['dong'] as $dong) {
            if ($dong['so_luong'] > (int) $dong['so_luong_ton']) {
                $loi[] = sprintf(
                    '"%s" chỉ còn %d sản phẩm, bạn đang đặt %d.',
                    $dong['ten_sp'], (int) $dong['so_luong_ton'], $dong['so_luong']
                );
            }
        }

        if ($loi) {
            chuyen_trang('cart.php', implode(' ', $loi), 'error');
        }

        $pdo = db();
        try {
            // Transaction: hóa đơn, các dòng chi tiết và việc trừ kho phải cùng
            // thành công hoặc cùng không có gì. Nếu ghi được hóa đơn rồi lỗi ở
            // dòng chi tiết, CSDL sẽ có một hóa đơn rỗng không ai xử lý được.
            $pdo->beginTransaction();

            $ma_hd = sinh_ma_hoa_don();

            $stmt = $pdo->prepare(
                'INSERT INTO hoa_don (ma_hd, ho_ten, dien_thoai, email, dia_chi, ghi_chu, tong_tien)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$ma_hd, $ho_ten, $dien_thoai, $email ?: null, $dia_chi, $ghi_chu ?: null, $gio['tong_tien']]);
            $hoa_don_id = (int) $pdo->lastInsertId();

            $stmt_ct = $pdo->prepare(
                'INSERT INTO chi_tiet_don_hang (hoa_don_id, san_pham_id, so_luong, don_gia, thanh_tien)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt_kho = $pdo->prepare(
                'UPDATE san_pham SET so_luong_ton = so_luong_ton - ? WHERE id = ? AND so_luong_ton >= ?'
            );

            foreach ($gio['dong'] as $dong) {
                // don_gia lưu giá TẠI THỜI ĐIỂM ĐẶT, không phải tham chiếu tới
                // san_pham.gia — xem ghi chú trong tivi_db.sql.
                $stmt_ct->execute([
                    $hoa_don_id, (int) $dong['id'], $dong['so_luong'],
                    $dong['don_gia'], $dong['thanh_tien'],
                ]);

                // Điều kiện `so_luong_ton >= ?` ngay trong UPDATE khiến tồn kho
                // không bao giờ âm, kể cả khi hai người đặt cùng lúc.
                $stmt_kho->execute([$dong['so_luong'], (int) $dong['id'], $dong['so_luong']]);
                if ($stmt_kho->rowCount() === 0) {
                    throw new RuntimeException('Sản phẩm "' . $dong['ten_sp'] . '" vừa hết hàng.');
                }
            }

            $pdo->commit();
            xoa_sach_gio();
            chuyen_trang('cart.php?ma_hd=' . urlencode($ma_hd),
                'Đặt hàng thành công! Mã đơn của bạn là ' . $ma_hd . '.');

        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('Dat hang that bai: ' . $e->getMessage());
            chuyen_trang('cart.php', 'Đặt hàng không thành công: ' . $e->getMessage(), 'error');
        }
    }

    chuyen_trang('cart.php');
}

// =====================================================================
// HIỂN THỊ
// =====================================================================
$gio     = chi_tiet_gio_hang();
$ma_hd   = trim($_GET['ma_hd'] ?? '');
$tieu_de = 'Giỏ hàng — TiviShop';
require __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Giỏ hàng</h1>

<?php if ($ma_hd !== ''): ?>
    <div class="order-success">
        <h2>Cảm ơn bạn đã đặt hàng</h2>
        <p>Mã đơn hàng: <strong><?= e($ma_hd) ?></strong></p>
        <p class="muted">Chúng tôi sẽ gọi xác nhận trong 24 giờ. Vui lòng lưu mã đơn để tra cứu.</p>
        <a class="btn btn-primary" href="index.php">Tiếp tục mua hàng</a>
    </div>
<?php endif; ?>

<?php if (!$gio['dong']): ?>
    <?php if ($ma_hd === ''): ?>
        <div class="empty-state">
            <p>Giỏ hàng của bạn đang trống.</p>
            <a class="btn btn-primary" href="index.php">Xem sản phẩm</a>
        </div>
    <?php endif; ?>
<?php else: ?>

    <form method="post" action="cart.php">
        <input type="hidden" name="hanh_dong" value="cap_nhat">
        <table class="cart-table">
            <thead>
                <tr>
                    <th colspan="2">Sản phẩm</th>
                    <th class="right">Đơn giá</th>
                    <th class="center">Số lượng</th>
                    <th class="right">Thành tiền</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($gio['dong'] as $dong): ?>
                <tr>
                    <td class="cart-thumb">
                        <img src="<?= e(anh_san_pham($dong['hinh_anh'])) ?>" alt="<?= e($dong['ten_sp']) ?>">
                    </td>
                    <td>
                        <strong><?= e($dong['ten_sp']) ?></strong>
                        <p class="muted"><?= e($dong['ma_sp']) ?> · <?= e($dong['thuong_hieu']) ?> · <?= (int) $dong['kich_thuoc'] ?>"</p>
                    </td>
                    <td class="right">
                        <?= tien($dong['don_gia']) ?>
                        <?php if ((int) $dong['giam_gia'] > 0): ?>
                            <br><del class="muted"><?= tien((int) $dong['gia']) ?></del>
                        <?php endif; ?>
                    </td>
                    <td class="center">
                        <input class="qty-input" type="number" min="1"
                               max="<?= (int) $dong['so_luong_ton'] ?>"
                               name="so_luong[<?= (int) $dong['id'] ?>]"
                               value="<?= $dong['so_luong'] ?>">
                        <?php if ($dong['so_luong'] > (int) $dong['so_luong_ton']): ?>
                            <p class="warn">Chỉ còn <?= (int) $dong['so_luong_ton'] ?></p>
                        <?php endif; ?>
                    </td>
                    <td class="right"><strong><?= tien($dong['thanh_tien']) ?></strong></td>
                    <td class="center">
                        <button type="submit" form="xoa-<?= (int) $dong['id'] ?>"
                                class="btn-icon" title="Xóa">&times;</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="right">Tổng cộng</td>
                    <td class="right total"><?= tien($gio['tong_tien']) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <div class="cart-actions">
            <a class="btn btn-ghost" href="index.php">← Tiếp tục mua hàng</a>
            <button type="submit" class="btn btn-secondary">Cập nhật giỏ hàng</button>
        </div>
    </form>

    <?php /* Form xóa để ngoài form cập nhật: form HTML không lồng nhau được. */ ?>
    <?php foreach ($gio['dong'] as $dong): ?>
        <form id="xoa-<?= (int) $dong['id'] ?>" method="post" action="cart.php" class="hidden-form">
            <input type="hidden" name="hanh_dong" value="xoa">
            <input type="hidden" name="san_pham_id" value="<?= (int) $dong['id'] ?>">
        </form>
    <?php endforeach; ?>

    <section class="checkout">
        <h2>Thông tin nhận hàng</h2>
        <form method="post" action="cart.php" class="checkout-form">
            <input type="hidden" name="hanh_dong" value="dat_hang">

            <div class="form-row">
                <label>Họ tên <span class="req">*</span>
                    <input type="text" name="ho_ten" required maxlength="100">
                </label>
                <label>Số điện thoại <span class="req">*</span>
                    <input type="tel" name="dien_thoai" required pattern="0[0-9]{9}"
                           placeholder="0912345678">
                </label>
            </div>

            <label>Email
                <input type="email" name="email" maxlength="100" placeholder="không bắt buộc">
            </label>

            <label>Địa chỉ nhận hàng <span class="req">*</span>
                <input type="text" name="dia_chi" required maxlength="255">
            </label>

            <label>Ghi chú
                <textarea name="ghi_chu" rows="3" placeholder="Thời gian giao, hướng dẫn tìm địa chỉ…"></textarea>
            </label>

            <div class="checkout-summary">
                <span>Tổng thanh toán</span>
                <strong><?= tien($gio['tong_tien']) ?></strong>
            </div>

            <button type="submit" class="btn btn-primary btn-lg">Đặt hàng</button>
        </form>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
