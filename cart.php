<?php
require_once __DIR__ . '/includes/header.php';

if (isset($_GET['remove'])) {
    $remove = (int)$_GET['remove'];
    unset($_SESSION['cart'][$remove]);
    header('Location: cart.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['qty'] ?? [] as $id => $qty) {
        $id = (int)$id;
        $qty = max(0, (int)$qty);
        if ($qty <= 0) {
            unset($_SESSION['cart'][$id]);
        } else {
            $_SESSION['cart'][$id] = $qty;
        }
    }
    header('Location: cart.php');
    exit;
}

$cart = $_SESSION['cart'] ?? [];
$items = [];
$total = 0.0;

if ($cart) {
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $stmt = $conn->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $row['qty'] = (int)$cart[(int)$row['id']];
        $row['subtotal'] = $row['qty'] * (float)$row['price'];
        $total += $row['subtotal'];
        $items[] = $row;
    }
}
?>
<h2 class="h4 mb-3">Your Cart</h2>
<div class="card card-soft p-3 p-md-4">
<?php if (!$items): ?>
  <div class="alert alert-info mb-0">Your cart is empty.</div>
<?php else: ?>
  <form method="post">
    <div class="table-responsive">
      <table class="table align-middle">
        <thead><tr><th>Product</th><th width="120">Qty</th><th>Price</th><th>Subtotal</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td>
              <div class="fw-semibold"><?= e($item['name']) ?></div>
              <div class="small text-muted"><?= e($item['description']) ?></div>
            </td>
            <td><input type="number" min="1" name="qty[<?= (int)$item['id'] ?>]" value="<?= (int)$item['qty'] ?>" class="form-control"></td>
            <td>₱<?= number_format((float)$item['price'], 2) ?></td>
            <td>₱<?= number_format((float)$item['subtotal'], 2) ?></td>
            <td><a class="btn btn-outline-danger btn-sm" href="cart.php?remove=<?= (int)$item['id'] ?>">Remove</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mt-3">
      <button class="btn btn-outline-primary" name="update_cart" value="1">Update Cart</button>
      <div class="text-end">
        <div class="fs-5 fw-bold">Total: ₱<?= number_format($total, 2) ?></div>
        <a href="checkout.php" class="btn btn-brand mt-2">Proceed to Checkout</a>
      </div>
    </div>
  </form>
<?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
