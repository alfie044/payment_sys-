<?php
require_once __DIR__ . '/includes/header.php';
require_login();

$cart = $_SESSION['cart'] ?? [];
if (!$cart) {
    header('Location: cart.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipping_name = trim($_POST['shipping_name'] ?? '');
    $shipping_phone = trim($_POST['shipping_phone'] ?? '');
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? 'Manual');
    $reference_no = trim($_POST['reference_no'] ?? '');

    if ($shipping_name === '' || $shipping_phone === '' || $shipping_address === '') {
        $error = 'Please complete the shipping details.';
    } else {
        $ids = array_keys($cart);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types = str_repeat('i', count($ids));
        $stmt = $conn->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $res = $stmt->get_result();

        $products = [];
        $total = 0.0;
        while ($row = $res->fetch_assoc()) {
            $row['qty'] = (int)$cart[(int)$row['id']];
            $row['subtotal'] = $row['qty'] * (float)$row['price'];
            $total += $row['subtotal'];
            $products[] = $row;
        }

        $proof_path = null;
        if (!empty($_FILES['payment_proof']['name'])) {
            $proof_path = upload_proof($_FILES['payment_proof']);
        }

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, shipping_name, shipping_phone, shipping_address, payment_method, order_status, payment_status, reference_no, proof_file) VALUES (?, ?, ?, ?, ?, ?, 'Pending', 'Pending', ?, ?)");
            $userId = (int)$_SESSION['user']['id'];
            $stmt->bind_param('idssssss', $userId, $total, $shipping_name, $shipping_phone, $shipping_address, $payment_method, $reference_no, $proof_path);
            $stmt->execute();
            $orderId = $stmt->insert_id;

            $stmtItem = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity, total) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtProd = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

            foreach ($products as $p) {
                $stmtItem->bind_param('iisdid', $orderId, $p['id'], $p['name'], $p['price'], $p['qty'], $p['subtotal']);
                $stmtItem->execute();
                $qty = (int)$p['qty'];
                $pid = (int)$p['id'];
                $stmtProd->bind_param('ii', $qty, $pid);
                $stmtProd->execute();
            }

            $stmt = $conn->prepare("INSERT INTO payments (order_id, reference_no, amount, proof_file, payment_status) VALUES (?, ?, ?, ?, 'Pending')");
            $stmt->bind_param('isds', $orderId, $reference_no, $total, $proof_path);
            $stmt->execute();

            $conn->commit();
            unset($_SESSION['cart']);
            $success = "Order placed successfully. Your order number is #$orderId.";
        } catch (Throwable $ex) {
            $conn->rollback();
            $error = 'Failed to place order.';
        }
    }
}
?>
<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card card-soft p-4">
      <h2 class="h4 mb-3">Checkout</h2>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?> <a href="orders.php">View Orders</a></div><?php endif; ?>

      <?php if (!$success): ?>
      <form method="post" enctype="multipart/form-data" class="row g-3">
        <div class="col-md-6"><label class="form-label">Full Name</label><input name="shipping_name" class="form-control" value="<?= e($_SESSION['user']['name']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">Phone</label><input name="shipping_phone" class="form-control" required></div>
        <div class="col-12"><label class="form-label">Address</label><textarea name="shipping_address" class="form-control" rows="3" required></textarea></div>
        <div class="col-md-6">
          <label class="form-label">Payment Method</label>
          <select name="payment_method" class="form-select">
            <option>Manual</option>
            <option>GCash</option>
            <option>Bank Transfer</option>
            <option>COD</option>
          </select>
        </div>
        <div class="col-md-6"><label class="form-label">Reference Number</label><input name="reference_no" class="form-control" placeholder="Optional for COD"></div>
        <div class="col-12"><label class="form-label">Payment Proof</label><input type="file" name="payment_proof" class="form-control"><div class="form-text">Accepted: JPG, PNG, WEBP, PDF</div></div>
        <div class="col-12 text-end"><button class="btn btn-brand btn-lg">Place Order</button></div>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
