<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PHP Payment System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: linear-gradient(180deg, #f8fbff 0%, #eef4ff 100%); min-height: 100vh; }
    .navbar { background: rgba(255,255,255,.92); backdrop-filter: blur(10px); box-shadow: 0 8px 30px rgba(15,23,42,.08); }
    .brand { background:#2b59ff; color:#fff; border-radius:999px; padding:.2rem .7rem; font-weight:700; }
    .card-soft { border:0; border-radius:22px; box-shadow:0 14px 36px rgba(15,23,42,.08); overflow:hidden; }
    .hero { background: linear-gradient(135deg, #2b59ff, #5b8cff); color:#fff; border-radius: 24px; box-shadow: 0 18px 45px rgba(43,89,255,.22); }
    .product-img { height:220px; object-fit:cover; background:#e8ecff; }
    .btn-brand { background:#2b59ff; color:#fff; border:0; }
    .btn-brand:hover { background:#2044c4; color:#fff; }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg sticky-top">
  <div class="container py-2">
    <a class="navbar-brand fw-bold" href="/payment_system_v1/index.php"><span class="brand">PAY</span> System</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link" href="/payment_system_v1/index.php">Products</a></li>
        <li class="nav-item"><a class="nav-link" href="/payment_system_v1/cart.php">Cart (<?= cart_count() ?>)</a></li>
        <?php if (is_logged_in()): ?>
          <li class="nav-item"><a class="nav-link" href="/payment_system_v1/orders.php">My Orders</a></li>
          <?php if (is_admin()): ?>
            <li class="nav-item"><a class="nav-link" href="/payment_system_v1/admin/index.php">Admin</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="btn btn-outline-danger btn-sm ms-lg-2" href="/payment_system_v1/logout.php">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="btn btn-outline-primary btn-sm ms-lg-2" href="/payment_system_v1/login.php">Login</a></li>
          <li class="nav-item"><a class="btn btn-brand btn-sm ms-lg-2" href="/payment_system_v1/register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4">
