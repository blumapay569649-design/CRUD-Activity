<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();

$message = '';

// handle new storage or category creation, or category deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];

    if (isset($_POST['storage_name'])) {
        $name = sanitize($_POST['storage_name']);
        $location = sanitize($_POST['storage_location']);

        if (empty($name)) {
            $message = 'Storage name is required.';
        } else {
            $conn = getDBConnection();
            $stmt = $conn->prepare("INSERT INTO storages (name, location, user_id) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $name, $location, $user_id);
            if ($stmt->execute()) {
                $message = 'Storage added successfully.';
            } else {
                $message = 'Failed to add storage.';
            }
            $stmt->close();
            $conn->close();
        }
    } elseif (isset($_POST['category_name'])) {
        $catName = sanitize($_POST['category_name']);
        if (empty($catName)) {
            $message = 'Category name is required.';
        } else {
            $conn = getDBConnection();
            $stmt = $conn->prepare("INSERT INTO categories (name, user_id) VALUES (?, ?)");
            $stmt->bind_param("si", $catName, $user_id);
            if ($stmt->execute()) {
                $message = 'Category added successfully.';
            } else {
                $message = 'Failed to add category.';
            }
            $stmt->close();
            $conn->close();
        }
    } elseif (isset($_POST['delete_category_id'])) {
        $cat_id = (int)$_POST['delete_category_id'];
        // verify category belongs to user before deleting
        $conn = getDBConnection();
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $cat_id, $user_id);
        if ($stmt->execute()) {
            $message = 'Category deleted successfully.';
        } else {
            $message = 'Failed to delete category.';
        }
        $stmt->close();
        $conn->close();
    }
}

$storage_id = isset($_GET['storage_id']) ? (int)$_GET['storage_id'] : 0;
if ($storage_id) {
    $user_id = $_SESSION['user_id'];
    $products = getProductsByStorage($storage_id, $user_id);
    // get storage name for header (ensure it belongs to user)
    $storageInfo = null;
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT name FROM storages WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $storage_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $storageInfo = $row;
    }
    $stmt->close();
    $conn->close();
} else {
    $storages = getAllStorages($_SESSION['user_id']);
    $categories = getAllCategories($_SESSION['user_id']);
}
?>

<?php include 'includes/header.php'; ?>
    <?php if ($storage_id): ?>
        <h1>Inventory for &quot;<?php echo htmlspecialchars($storageInfo['name']); ?>&quot;</h1>
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <a href="dashboard.php" class="btn btn-secondary mb-3">&larr; Back to Storages</a>
        <a href="add_product.php?storage_id=<?php echo $storage_id; ?>" class="btn btn-primary mb-3">Add New Product</a>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Category</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?php echo $product['id']; ?></td>
                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                            <td><?php echo htmlspecialchars(substr($product['description'], 0, 50)); ?></td>
                            <td><?php echo $product['quantity']; ?></td>
                            <td>$<?php echo number_format($product['price'], 2); ?></td>
                            <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                            <td>
                                <a href="edit_product.php?id=<?php echo $product['id']; ?>&storage_id=<?php echo $storage_id; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="delete_product.php?id=<?php echo $product['id']; ?>&storage_id=<?php echo $storage_id; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">No products found for this storage.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php else: ?>
        <h1>Storages</h1>
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="POST" action="dashboard.php" class="mb-4">
            <div class="row g-2">
                <div class="col-md-5">
                    <input type="text" name="storage_name" class="form-control" placeholder="New storage name" required>
                </div>
                <div class="col-md-5">
                    <input type="text" name="storage_location" class="form-control" placeholder="Location (optional)">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Add Storage</button>
                </div>
            </div>
        </form>
        <h2>User Categories</h2>
        <form method="POST" action="dashboard.php" class="mb-4">
            <div class="row g-2">
                <div class="col-md-10">
                    <input type="text" name="category_name" class="form-control" placeholder="New category name" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Add Category</button>
                </div>
            </div>
        </form>
        <table class="table table-striped mb-5">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($categories) > 0): ?>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><?php echo $category['id']; ?></td>
                            <td><?php echo htmlspecialchars($category['name']); ?></td>
                            <td>
                                <form method="POST" action="dashboard.php" style="display:inline;">
                                    <input type="hidden" name="delete_category_id" value="<?php echo $category['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this category?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3" class="text-center">No categories defined.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Location</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($storages) > 0): ?>
                    <?php foreach ($storages as $storage): ?>
                        <tr>
                            <td><?php echo $storage['id']; ?></td>
                            <td><a href="dashboard.php?storage_id=<?php echo $storage['id']; ?>"><?php echo htmlspecialchars($storage['name']); ?></a></td>
                            <td><?php echo htmlspecialchars($storage['location']); ?></td>
                            <td>
                                <!-- future: maybe edit/delete storage -->
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center">No storages defined.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php include 'includes/footer.php'; ?>
