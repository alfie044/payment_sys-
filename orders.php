<?php
require_once __DIR__ . '/includes/header.php';
require_login();

$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
$userId = (int)$_SESSION['user']['id'];
$stmt->bind_param('i', $userId);
$stmt->execute();
$orders = $stmt->get_result();
?>
<h2 class="h4 mb-3">My Orders</h2>
<div class="card card-soft p-3 p-md-4">
  <div class="table-responsive">
    <table class="table align-middle">
      <thead><tr><th>Order #</th><th>Total</th><th>Status</th><th>Payment</th><th>Reference</th><th>Date</th></tr></thead>
      <tbody>
      <?php while ($o = $orders->fetch_assoc()): ?>
        <tr>
          <td>#<?= (int)$o['id'] ?></td>
          <td>₱<?= number_format((float)$o['total_amount'], 2) ?></td>
          <td><span class="badge text-bg-warning"><?= e($o['order_status']) ?></span></td>
          <td><span class="badge text-bg-info"><?= e($o['payment_status']) ?></span></td>
          <td><?= e((string)$o['reference_no']) ?></td>
          <td><?= e($o['created_at']) ?></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
