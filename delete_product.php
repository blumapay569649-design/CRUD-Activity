<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
requireLogin();

$message = '';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    // determine storage in case we need to return there
    $storage_id = 0;
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT p.storage_id FROM products p " .
                          "JOIN storages s ON p.storage_id = s.id " .
                          "WHERE p.id = ? AND s.user_id = ?");
    $user_id = $_SESSION['user_id'];
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $storage_id = $row['storage_id'];
    } else {
        // product not found or not owned by user
        header('Location: dashboard.php');
        exit();
    }
    $stmt->close();
    
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $message = 'Product deleted successfully.';
    } else {
        $message = 'Failed to delete product.';
    }
    $stmt->close();
    $conn->close();
}

$redirect = 'dashboard.php';
if (!empty($storage_id)) {
    $redirect .= '?storage_id=' . intval($storage_id) . '&message=' . urlencode($message);
} else {
    $redirect .= '?message=' . urlencode($message);
}
header('Location: ' . $redirect);
exit();
?>
