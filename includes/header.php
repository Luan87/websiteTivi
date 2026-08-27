<?php
/**
 * Đầu trang dùng chung.
 *
 * Trang gọi vào có thể đặt trước 2 biến:
 *   $tieu_de   — title của trang
 *   $base      — tiền tố đường dẫn ('' cho trang gốc, '../' cho trang trong admin/)
 */
require_once __DIR__ . '/functions.php';

$tieu_de = $tieu_de ?? 'TiviShop — Cửa hàng tivi';
$base    = $base ?? '';
$flash   = lay_flash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tieu_de) ?></title>
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="<?= $base ?>index.php">Tivi<span>Shop</span></a>

        <nav class="main-nav">
            <a href="<?= $base ?>index.php">Trang chủ</a>
            <a href="<?= $base ?>admin/san-pham.php">Quản lý sản phẩm</a>
        </nav>

        <a class="cart-link" href="<?= $base ?>cart.php">
            Giỏ hàng
            <?php $sl = so_luong_trong_gio(); ?>
            <span class="cart-badge<?= $sl === 0 ? ' empty' : '' ?>"><?= $sl ?></span>
        </a>
    </div>
</header>

<main class="container">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['loai']) ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>
