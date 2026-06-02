<?php
require_once __DIR__ . '/../includes/header.php';
require_admin();

$users = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'] ?? 0;
$products = $conn->query("SELECT COUNT(*) AS c FROM products")->fetch_assoc()['c'] ?? 0;
$orders = $conn->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'] ?? 0;
$payments = $conn->query("SELECT COUNT(*) AS c FROM payments")->fetch_assoc()['c'] ?? 0;
?>
<div class="row g-4">
  <div class="col-md-3"><div class="card card-soft p-4"><div class="text-muted">Users</div><div class="fs-2 fw-bold"><?= (int)$users ?></div></div></div>
  <div class="col-md-3"><div class="card card-soft p-4"><div class="text-muted">Products</div><div class="fs-2 fw-bold"><?= (int)$products ?></div></div></div>
  <div class="col-md-3"><div class="card card-soft p-4"><div class="text-muted">Orders</div><div class="fs-2 fw-bold"><?= (int)$orders ?></div></div></div>
  <div class="col-md-3"><div class="card card-soft p-4"><div class="text-muted">Payments</div><div class="fs-2 fw-bold"><?= (int)$payments ?></div></div></div>
</div>
<div class="mt-4 d-flex gap-2 flex-wrap">
  <a class="btn btn-brand" href="products.php">Manage Products</a>
  <a class="btn btn-outline-primary" href="orders.php">Manage Orders</a>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
