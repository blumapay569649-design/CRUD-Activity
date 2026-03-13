<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();

$message = '';

$id = (int)$_GET['id'];
// storage context passed from dashboard
$context_storage = isset($_GET['storage_id']) ? (int)$_GET['storage_id'] : 0;
$product = getProductById($id);

// ensure product belongs to a storage owned by user
if (!$product) {
    header('Location: dashboard.php');
    exit();
}
$user_id = $_SESSION['user_id'];
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT id FROM storages WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $product['storage_id'], $user_id);
$stmt->execute();
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) {
    // not authorized
    header('Location: dashboard.php');
    exit();
}
$stmt->close();
$conn->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $description = sanitize($_POST['description']);
    $quantity = (int)$_POST['quantity'];
    $price = (float)$_POST['price'];
    $category_id = (int)$_POST['category_id'];
    $storage_id = (int)$_POST['storage_id'];

    // Validation
    if (empty($name) || $quantity < 0 || $price < 0) {
        $message = 'Please fill all required fields with valid values.';
    } else {
        // ensure storage belongs to current user
        $userStorages = getAllStorages($_SESSION['user_id']);
        $validStorage = false;
        foreach ($userStorages as $s) {
            if ($s['id'] == $storage_id) {
                $validStorage = true;
                break;
            }
        }
        // ensure category belongs to current user
        $userCats = getAllCategories($_SESSION['user_id']);
        $validCategory = false;
        foreach ($userCats as $c) {
            if ($c['id'] == $category_id) {
                $validCategory = true;
                break;
            }
        }
        if (!$validStorage) {
            $message = 'Invalid storage selection.';
        } elseif (!$validCategory) {
            $message = 'Invalid category selection.';
        } else {
            $conn = getDBConnection();
            $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, quantity = ?, price = ?, category_id = ?, storage_id = ? WHERE id = ?");
            $stmt->bind_param("ssidiii", $name, $description, $quantity, $price, $category_id, $storage_id, $id);
            
            if ($stmt->execute()) {
                $message = 'Product updated successfully.';
                $product = getProductById($id); // Refresh data
                // redirect back to storage inventory if one is selected
                if ($storage_id) {
                    header('Location: dashboard.php?storage_id=' . intval($storage_id) . '&message=' . urlencode($message));
                    exit();
                }
            } else {
                $message = 'Failed to update product.';
            }
            $stmt->close();
            $conn->close();
        }
    }
}

$categories = getAllCategories($_SESSION['user_id']);
$storages = getAllStorages($_SESSION['user_id']);
?>

<?php include 'includes/header.php'; ?>
    <h1>Edit Product</h1>
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>
    <form method="POST" action="edit_product.php?id=<?php echo $id; ?>">
        <div class="mb-3">
            <label for="name" class="form-label">Product Name</label>
            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($product['description']); ?></textarea>
        </div>
        <div class="mb-3">
            <label for="quantity" class="form-label">Quantity</label>
            <input type="number" class="form-control" id="quantity" name="quantity" min="0" value="<?php echo $product['quantity']; ?>" required>
        </div>
        <div class="mb-3">
            <label for="price" class="form-label">Price</label>
            <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" value="<?php echo $product['price']; ?>" required>
        </div>
        <div class="mb-3">
            <label for="category_id" class="form-label">Category</label>
            <select class="form-control" id="category_id" name="category_id" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" <?php if ($category['id'] == $product['category_id']) echo 'selected'; ?>><?php echo htmlspecialchars($category['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="storage_id" class="form-label">Storage</label>
            <select class="form-control" id="storage_id" name="storage_id" required>
                <option value="">Select Storage</option>
                <?php foreach ($storages as $storage): ?>
                    <option value="<?php echo $storage['id']; ?>" <?php if ($storage['id'] == $product['storage_id']) echo 'selected'; ?>><?php echo htmlspecialchars($storage['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Update Product</button>
        <a href="dashboard.php<?php if ($context_storage) echo '?storage_id=' . $context_storage; ?>" class="btn btn-secondary">Cancel</a>
    </form>
<?php include 'includes/footer.php'; ?>
