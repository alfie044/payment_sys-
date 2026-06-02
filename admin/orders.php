<?php
require_once __DIR__ . '/../includes/header.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $orderStatus = trim($_POST['order_status'] ?? 'Pending');
    $paymentStatus = trim($_POST['payment_status'] ?? 'Pending');

    $stmt = $conn->prepare("UPDATE orders SET order_status = ?, payment_status = ? WHERE id = ?");
    $stmt->bind_param('ssi', $orderStatus, $paymentStatus, $orderId);
    $stmt->execute();

    $stmt = $conn->prepare("UPDATE payments SET payment_status = ? WHERE order_id = ?");
    $stmt->bind_param('si', $paymentStatus, $orderId);
    $stmt->execute();

    header('Location: orders.php');
    exit;
}

$orders = $conn->query("
    SELECT o.*, u.name AS customer_name, u.email AS customer_email
    FROM orders o
    LEFT JOIN users u ON u.id = o.user_id
    ORDER BY o.id DESC
");
?>
<h2 class="h4 mb-3">Manage Orders</h2>
<div class="card card-soft p-3 p-md-4">
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr><th>Order #</th><th>Customer</th><th>Total</th><th>Order Status</th><th>Payment Status</th><th>Update</th></tr>
      </thead>
      <tbody>
      <?php while ($o = $orders->fetch_assoc()): ?>
        <tr>
          <form method="post">
            <td>#<?= (int)$o['id'] ?></td>
            <td><?= e($o['customer_name'] ?? 'N/A') ?><br><small class="text-muted"><?= e($o['customer_email'] ?? '') ?></small></td>
            <td>₱<?= number_format((float)$o['total_amount'], 2) ?></td>
            <td>
              <select name="order_status" class="form-select form-select-sm">
                <?php foreach (['Pending','Processing','Shipped','Completed','Cancelled'] as $status): ?>
                  <option value="<?= e($status) ?>" <?= $o['order_status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
            <td>
              <select name="payment_status" class="form-select form-select-sm">
                <?php foreach (['Pending','Paid','Rejected'] as $status): ?>
                  <option value="<?= e($status) ?>" <?= $o['payment_status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
            <td>
              <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
              <button class="btn btn-brand btn-sm" name="update_order" value="1">Save</button>
            </td>
          </form>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
