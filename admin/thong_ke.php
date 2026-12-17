<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();

$tuan = $pdo->query('SELECT * FROM v_doanh_thu_tuan ORDER BY tuan DESC LIMIT 12')->fetchAll();
$thang = $pdo->query('SELECT * FROM v_doanh_thu_thang ORDER BY nam DESC, thang DESC LIMIT 12')->fetchAll();
$quy = $pdo->query('SELECT * FROM v_doanh_thu_quy ORDER BY nam DESC, quy DESC LIMIT 8')->fetchAll();
$gio = $pdo->query('SELECT * FROM v_ban_chay_theo_gio ORDER BY gio')->fetchAll();
$top5 = $pdo->query('SELECT * FROM v_top5_ban_chay_tuan')->fetchAll();

// Bảng doanh thu có thanh tỉ lệ
function bang_doanh_thu(array $rows, callable $nhan, string $cot): void
{
    $max = max(array_merge([1], array_map(fn($r) => (float) $r['doanh_thu'], $rows)));
    echo '<div class="wrap"><table><thead><tr><th>' . e($cot) . '</th><th class="num">Số đơn</th><th class="num">Doanh thu</th><th style="width:30%"></th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $pc = round($r['doanh_thu'] / $max * 100);
        echo '<tr><td>' . e($nhan($r)) . '</td><td class="num">' . (int) $r['so_don'] . '</td><td class="num">'
           . money($r['doanh_thu']) . '</td><td><div class="hbar"><i style="width:' . $pc . '%"></i></div></td></tr>';
    }
    if (!$rows) {
        echo '<tr><td colspan="4" class="empty">Chưa có giỏ hàng nào được duyệt.</td></tr>';
    }
    echo '</tbody></table></div>';
}

$best = null;
foreach ($gio as $g) {
    if ($best === null || $g['so_san_pham'] > $best['so_san_pham']) {
        $best = $g;
    }
}
$maxGio = $best ? (int) $best['so_san_pham'] : 1;
$maxTop = $top5 ? (int) $top5[0]['so_luong_ban'] : 1;

$title = 'Thống kê';
require __DIR__ . '/includes/header.php';
?>
<h1>Thống kê</h1>
<p style="color:var(--muted);margin-top:-8px">Chỉ tính các giỏ hàng đã được duyệt, theo thời điểm duyệt.</p>

<h2>Doanh thu theo tuần</h2>
<?php bang_doanh_thu($tuan, fn($r) => 'Tuần ' . substr((string) $r['tuan'], 4) . '/' . substr((string) $r['tuan'], 0, 4), 'Tuần'); ?>

<h2>Doanh thu theo tháng</h2>
<?php bang_doanh_thu($thang, fn($r) => 'Tháng ' . $r['thang'] . '/' . $r['nam'], 'Tháng'); ?>

<h2>Doanh thu theo quý</h2>
<?php bang_doanh_thu($quy, fn($r) => 'Quý ' . $r['quy'] . '/' . $r['nam'], 'Quý'); ?>

<h2>Khung giờ bán được nhiều nhất</h2>
<?php if ($best): ?>
  <p>Bán chạy nhất lúc <strong><?= sprintf('%02d:00 – %02d:59', $best['gio'], $best['gio']) ?></strong>
     với <strong><?= (int) $best['so_san_pham'] ?></strong> sản phẩm.</p>
<?php endif; ?>
<div class="wrap">
<table>
  <thead><tr><th>Khung giờ</th><th class="num">Sản phẩm</th><th class="num">Doanh thu</th><th style="width:30%"></th></tr></thead>
  <tbody>
  <?php foreach ($gio as $g): $isBest = $best && $g['gio'] == $best['gio']; ?>
    <tr>
      <td><?= sprintf('%02d:00 – %02d:59', $g['gio'], $g['gio']) ?></td>
      <td class="num"><?= (int) $g['so_san_pham'] ?></td>
      <td class="num"><?= money($g['doanh_thu']) ?></td>
      <td><div class="hbar <?= $isBest ? 'top' : '' ?>"><i style="width:<?= round($g['so_san_pham'] / $maxGio * 100) ?>%"></i></div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$gio): ?><tr><td colspan="4" class="empty">Chưa có dữ liệu bán hàng.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>

<h2>Top 5 sản phẩm bán chạy nhất tuần này</h2>
<div class="wrap">
<table>
  <thead><tr><th>Hạng</th><th>Laptop</th><th class="num">Đã bán</th><th class="num">Doanh thu</th><th style="width:25%"></th></tr></thead>
  <tbody>
  <?php foreach ($top5 as $i => $t): ?>
    <tr>
      <td><?= $i + 1 ?></td>
      <td><?= e($t['ten_laptop']) ?></td>
      <td class="num"><?= (int) $t['so_luong_ban'] ?></td>
      <td class="num"><?= money($t['doanh_thu']) ?></td>
      <td><div class="hbar <?= $i === 0 ? 'top' : '' ?>"><i style="width:<?= round($t['so_luong_ban'] / $maxTop * 100) ?>%"></i></div></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$top5): ?><tr><td colspan="5" class="empty">Tuần này chưa bán được sản phẩm nào.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
