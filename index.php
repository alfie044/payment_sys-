<?php
require_once __DIR__ . '/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $productId = (int)($_POST['product_id'] ?? 0);
    if ($productId > 0) {
        $stmt = $conn->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $_SESSION['cart'][$productId] = ($_SESSION['cart'][$productId] ?? 0) + 1;
            $_SESSION['flash'] = 'Item added to cart.';
        }
    }
    header('Location: index.php');
    exit;
}

$products = $conn->query("SELECT * FROM products ORDER BY id DESC");
?>
<div class="hero p-4 p-md-5 mb-4">
  <div class="row align-items-center g-4">
    <div class="col-md-8">
      <h1 class="display-6 fw-bold mb-3">Payment System</h1>
      <p class="mb-0 fs-5">A complete PHP + MySQL cart, checkout, and manual payment system with admin management.</p>
    </div>
    <div class="col-md-4 text-md-end">
      <a href="cart.php" class="btn btn-light btn-lg me-2">View Cart</a>
      <a href="checkout.php" class="btn btn-outline-light btn-lg">Checkout</a>
    </div>
  </div>
</div>

<?php if (!empty($_SESSION['flash'])): ?>
  <div class="alert alert-success"><?= e((string)$_SESSION['flash']) ?></div>
  <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h2 class="h4 m-0">Products</h2>
  <span class="text-muted"><?= (int)$products->num_rows ?> item(s)</span>
</div>

<div class="row g-4">
<?php while ($p = $products->fetch_assoc()): ?>
  <div class="col-sm-6 col-lg-4">
    <div class="card card-soft h-100">
      <img src="<?= e($p['image']) ?>" class="product-img w-100" alt="<?= e($p['name']) ?>">
      <div class="card-body d-flex flex-column">
        <h5 class="card-title mb-1"><?= e($p['name']) ?></h5>
        <p class="text-muted small flex-grow-1"><?= e($p['description']) ?></p>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <strong>₱<?= number_format((float)$p['price'], 2) ?></strong>
          <span class="badge text-bg-primary">Stock: <?= (int)$p['stock'] ?></span>
        </div>
        <form method="post" class="mt-auto">
          <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <button type="submit" name="add_to_cart" class="btn btn-brand w-100">Add to Cart</button>
        </form>
      </div>
    </div>
  </div>
<?php endwhile; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
