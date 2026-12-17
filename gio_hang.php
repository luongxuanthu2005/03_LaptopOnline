<?php
require_once __DIR__ . '/includes/store.php';

function cart_products(PDO $pdo, array $cart): array
{
    $ids = array_values(array_filter(array_map('intval', array_keys($cart))));
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT * FROM laptop WHERE ma_laptop IN ($placeholders)");
    $st->execute($ids);
    $rows = [];
    foreach ($st->fetchAll() as $row) {
        $row['cart_quantity'] = (int) ($cart[$row['ma_laptop']] ?? 0);
        $rows[(int) $row['ma_laptop']] = $row;
    }
    return $rows;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart)) {
        $cart = [];
    }
    $pdo = db();

    if ($action === 'them') {
        $id = (int) ($_POST['ma_laptop'] ?? 0);
        $rawQuantity = $_POST['so_luong'] ?? 1;
        $quantity = filter_var(is_scalar($rawQuantity) ? $rawQuantity : null, FILTER_VALIDATE_INT);
        $st = $pdo->prepare('SELECT so_luong FROM laptop WHERE ma_laptop = ?');
        $st->execute([$id]);
        $stock = $st->fetchColumn();
        if ($stock === false || $stock < 1) {
            flash('Sản phẩm hiện không có sẵn.', 'err');
        } elseif ($quantity === false || $quantity < 1 || $quantity > 99) {
            flash('Số lượng không hợp lệ.', 'err');
        } elseif (($cart[$id] ?? 0) + $quantity > (int) $stock) {
            flash('Số lượng trong giỏ vượt quá tồn kho hiện tại.', 'err');
        } else {
            $cart[$id] = ($cart[$id] ?? 0) + $quantity;
            $_SESSION['cart'] = $cart;
            flash('Đã thêm sản phẩm vào giỏ hàng.');
        }
        redirect('gio_hang.php');
    }

    if ($action === 'cap_nhat') {
        $items = $_POST['so_luong'] ?? [];
        if (is_array($items)) {
            $products = cart_products($pdo, $cart);
            foreach ($items as $rawId => $rawQuantity) {
                $id = (int) $rawId;
                $quantity = filter_var(is_scalar($rawQuantity) ? $rawQuantity : null, FILTER_VALIDATE_INT);
                if (!isset($products[$id])) {
                    continue;
                }
                if ($quantity === 0) {
                    unset($cart[$id]);
                } elseif ($quantity !== false && $quantity > 0 && $quantity <= 99 && $quantity <= (int) $products[$id]['so_luong']) {
                    $cart[$id] = $quantity;
                }
            }
        }
        $_SESSION['cart'] = $cart;
        flash('Đã cập nhật giỏ hàng.');
        redirect('gio_hang.php');
    }

    if ($action === 'xoa') {
        unset($cart[(int) ($_POST['ma_laptop'] ?? 0)]);
        $_SESSION['cart'] = $cart;
        flash('Đã xóa sản phẩm khỏi giỏ hàng.');
        redirect('gio_hang.php');
    }

    if ($action === 'dat_hang') {
        require_login();
        if (!$cart) {
            flash('Giỏ hàng đang trống.', 'err');
            redirect('gio_hang.php');
        }
        try {
            $pdo->beginTransaction();
            $products = cart_products($pdo, $cart);
            if (count($products) !== count($cart)) {
                throw new RuntimeException('Một số sản phẩm không còn trong cửa hàng. Hãy kiểm tra lại giỏ hàng.');
            }
            foreach ($products as $product) {
                if ($product['cart_quantity'] < 1 || $product['cart_quantity'] > (int) $product['so_luong']) {
                    throw new RuntimeException('Tồn kho đã thay đổi. Hãy cập nhật số lượng trước khi đặt hàng.');
                }
            }
            $st = $pdo->prepare(
                "INSERT INTO gio_hang (ten_dang_nhap, trang_thai) VALUES (?, 'cho_duyet')"
            );
            $st->execute([current_user()['ten_dang_nhap']]);
            $orderId = (int) $pdo->lastInsertId();
            $line = $pdo->prepare(
                'INSERT INTO chi_tiet_gio_hang (ma_gio_hang, ma_laptop, so_luong, don_gia) VALUES (?, ?, ?, ?)'
            );
            foreach ($products as $product) {
                $line->execute([$orderId, $product['ma_laptop'], $product['cart_quantity'], $product['gia_ban']]);
            }
            $pdo->commit();
            $_SESSION['cart'] = [];
            flash("Đã ghi nhận đơn hàng #$orderId. Cửa hàng sẽ xác nhận đơn của bạn.");
            redirect('lich_su.php');
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash($ex->getMessage(), 'err');
            redirect('gio_hang.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($ex->getMessage());
            flash('Chưa thể tạo đơn hàng. Vui lòng thử lại.', 'err');
            redirect('gio_hang.php');
        }
    }
    flash('Thao tác không hợp lệ.', 'err');
    redirect('gio_hang.php');
}

$cart = $_SESSION['cart'] ?? [];
$products = cart_products(db(), is_array($cart) ? $cart : []);
$total = 0;
foreach ($products as $product) {
    $total += $product['cart_quantity'] * (float) $product['gia_ban'];
}
store_header('Giỏ hàng');
?>
<section class="section cart-page">
  <div class="section-heading"><div><span class="eyebrow">Sẵn sàng cho lựa chọn của bạn</span><h1>Giỏ hàng</h1></div><a class="text-link" href="index.php#san-pham">← Tiếp tục xem laptop</a></div>
  <?php if (!$products): ?>
    <div class="empty-state"><span aria-hidden="true">🛒</span><h2>Giỏ hàng đang trống</h2><p>Khám phá các mẫu laptop và thêm sản phẩm bạn quan tâm.</p><a class="button button-primary" href="index.php#san-pham">Khám phá sản phẩm</a></div>
  <?php else: ?>
    <div class="cart-layout">
      <form class="cart-items" method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="cap_nhat">
        <?php foreach ($products as $product): ?>
        <article class="cart-item">
          <a class="cart-photo" href="chi_tiet.php?id=<?= (int) $product['ma_laptop'] ?>"><img src="<?= e(store_image($product['hinh_anh'], $product['ma_loai'])) ?>" alt="<?= e($product['ten_laptop']) ?>"></a>
          <div class="cart-item-info"><span class="product-category"><?= e($product['hang_san_xuat']) ?></span><h2><a href="chi_tiet.php?id=<?= (int) $product['ma_laptop'] ?>"><?= e($product['ten_laptop']) ?></a></h2><p><?= money($product['gia_ban']) ?> / sản phẩm</p><small><?= (int) $product['so_luong'] ?> sản phẩm trong kho</small></div>
          <label class="cart-quantity">Số lượng<input type="number" name="so_luong[<?= (int) $product['ma_laptop'] ?>]" min="0" max="<?= (int) $product['so_luong'] ?>" value="<?= (int) $product['cart_quantity'] ?>"></label>
          <strong class="cart-line-total"><?= money($product['cart_quantity'] * (float) $product['gia_ban']) ?></strong>
          <button class="remove-button" type="submit" form="remove-<?= (int) $product['ma_laptop'] ?>" aria-label="Xóa <?= e($product['ten_laptop']) ?>">×</button>
        </article>
        <?php endforeach; ?>
        <button class="button button-outline" type="submit">Cập nhật giỏ hàng</button>
      </form>
      <aside class="order-summary"><h2>Tóm tắt đơn hàng</h2><div class="summary-row"><span>Sản phẩm</span><span><?= array_sum(array_column($products, 'cart_quantity')) ?></span></div><div class="summary-row"><span>Tạm tính</span><strong><?= money($total) ?></strong></div><p>Đơn hàng sẽ chờ cửa hàng xác nhận. Tồn kho được kiểm tra lại khi đặt hàng và khi xử lý.</p>
        <?php if (current_user()): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="dat_hang"><button class="button button-primary button-wide" type="submit">Đặt hàng <span aria-hidden="true">→</span></button></form><?php else: ?><a class="button button-primary button-wide" href="dang_nhap.php?next=gio_hang.php">Đăng nhập để đặt hàng</a><?php endif; ?>
      </aside>
    </div>
    <?php foreach ($products as $product): ?><form id="remove-<?= (int) $product['ma_laptop'] ?>" method="post" hidden><?= csrf_field() ?><input name="action" value="xoa"><input name="ma_laptop" value="<?= (int) $product['ma_laptop'] ?>"></form><?php endforeach; ?>
  <?php endif; ?>
</section>
<?php store_footer(); ?>
