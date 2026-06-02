<?php
require_once __DIR__ . '/../includes/header.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $image = trim($_POST['image'] ?? 'https://via.placeholder.com/800x600?text=Product');

    if ($name !== '' && $price > 0) {
        $stmt = $conn->prepare("INSERT INTO products (name, description, price, image, stock) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('ssdsi', $name, $description, $price, $image, $stock);
        $stmt->execute();
    }
    header('Location: products.php');
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: products.php');
    exit;
}

$products = $conn->query("SELECT * FROM products ORDER BY id DESC");
?>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="card card-soft p-4">
      <h2 class="h5 mb-3">Add Product</h2>
      <form method="post" class="row g-3">
        <div class="col-12"><label class="form-label">Name</label><input name="name" class="form-control" required></div>
        <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
        <div class="col-md-6"><label class="form-label">Price</label><input type="number" step="0.01" name="price" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Stock</label><input type="number" name="stock" class="form-control" value="0"></div>
        <div class="col-12"><label class="form-label">Image URL</label><input name="image" class="form-control" value="https://via.placeholder.com/800x600?text=Product"></div>
        <div class="col-12"><button class="btn btn-brand" name="save_product" value="1">Save Product</button></div>
      </form>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card card-soft p-4">
      <h2 class="h5 mb-3">Product List</h2>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead><tr><th>ID</th><th>Name</th><th>Price</th><th>Stock</th><th></th></tr></thead>
          <tbody>
          <?php while ($p = $products->fetch_assoc()): ?>
            <tr>
              <td><?= (int)$p['id'] ?></td>
              <td><?= e($p['name']) ?></td>
              <td>₱<?= number_format((float)$p['price'], 2) ?></td>
              <td><?= (int)$p['stock'] ?></td>
              <td><a class="btn btn-outline-danger btn-sm" href="?delete=<?= (int)$p['id'] ?>" onclick="return confirm('Delete this product?')">Delete</a></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
