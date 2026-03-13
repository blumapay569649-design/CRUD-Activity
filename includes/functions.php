<?php
session_start();

// Redirect to login if not logged in
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
}

// Sanitize input
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Get user by username
function getUserByUsername($username) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, username, password, email, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $user;
}

// Get all products (including category and storage names)
function getAllProducts() {
    $conn = getDBConnection();
    $sql = "SELECT p.*, c.name as category_name, s.name as storage_name " .
           "FROM products p " .
           "LEFT JOIN categories c ON p.category_id = c.id " .
           "LEFT JOIN storages s ON p.storage_id = s.id " .
           "ORDER BY p.id DESC";
    $result = $conn->query($sql);
    $products = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }
    $conn->close();
    return $products;
}

// Get products by storage ID, ensuring storage belongs to user
function getProductsByStorage($storage_id, $user_id) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name, s.name as storage_name " .
                         "FROM products p " .
                         "LEFT JOIN categories c ON p.category_id = c.id " .
                         "LEFT JOIN storages s ON p.storage_id = s.id " .
                         "WHERE p.storage_id = ? AND s.user_id = ? " .
                         "ORDER BY p.id DESC");
    $stmt->bind_param("ii", $storage_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $products = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }
    $stmt->close();
    $conn->close();
    return $products;
}

// Get product by ID (with category and storage names)
function getProductById($id) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT p.*, c.name as category_name, s.name as storage_name " .
                         "FROM products p " .
                         "LEFT JOIN categories c ON p.category_id = c.id " .
                         "LEFT JOIN storages s ON p.storage_id = s.id " .
                         "WHERE p.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    return $product;
}

// Get all categories owned by a specific user
function getAllCategories($user_id) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM categories WHERE user_id = ? ORDER BY name");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $categories = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
    }
    $stmt->close();
    $conn->close();
    return $categories;
}

// Get all storages owned by a specific user
function getAllStorages($user_id) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM storages WHERE user_id = ? ORDER BY name");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $storages = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $storages[] = $row;
        }
    }
    $stmt->close();
    $conn->close();
    return $storages;
}
?>
