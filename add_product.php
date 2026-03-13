<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();

$message = '';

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
        if (!$validStorage) {
            $message = 'Invalid storage selection.';
        } else {
            $conn = getDBConnection();
            $stmt = $conn->prepare("INSERT INTO products (name, description, quantity, price, category_id, storage_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssidii", $name, $description, $quantity, $price, $category_id, $storage_id);
            
            if ($stmt->execute()) {
                $message = 'Product added successfully.';
                // redirect back to storage inventory if applicable
                if ($storage_id) {
                    header('Location: dashboard.php?storage_id=' . intval($storage_id) . '&message=' . urlencode($message));
                    exit();
                }
            } else {
                $message = 'Failed to add product.';
            }
            $stmt->close();
            $conn->close();
        }
    }
}

$categories = getAllCategories($_SESSION['user_id']);
$storages = getAllStorages($_SESSION['user_id']);
$selected_storage = isset($_GET['storage_id']) ? (int)$_GET['storage_id'] : 0;
?>

<?php include 'includes/header.php'; ?>
    <h1>Add New Product</h1>
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>
    <form method="POST" action="add_product.php">
        <div class="mb-3">
            <label for="name" class="form-label">Product Name</label>
            <input type="text" class="form-control" id="name" name="name" required>
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
        </div>
        <div class="mb-3">
            <label for="quantity" class="form-label">Quantity</label>
            <input type="number" class="form-control" id="quantity" name="quantity" min="0" required>
        </div>
        <div class="mb-3">
            <label for="price" class="form-label">Price</label>
            <input type="number" class="form-control" id="price" name="price" step="0.01" min="0" required>
        </div>
        <div class="mb-3">
            <label for="category_id" class="form-label">Category</label>
            <select class="form-control" id="category_id" name="category_id" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="storage_id" class="form-label">Storage</label>
            <select class="form-control" id="storage_id" name="storage_id" required>
                <option value="">Select Storage</option>
                <?php foreach ($storages as $storage): ?>
                    <option value="<?php echo $storage['id']; ?>" <?php if ($selected_storage && $selected_storage == $storage['id']) echo 'selected'; ?>><?php echo htmlspecialchars($storage['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Add Product</button>
        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
    </form>
<?php include 'includes/footer.php'; ?>
