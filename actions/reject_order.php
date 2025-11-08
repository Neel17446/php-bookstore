<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in as admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../index.php?page=admin');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    
    try {
        // Update order status to cancelled
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'cancelled',
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([$order_id]);
        
        $_SESSION['message'] = 'Order #' . str_pad($order_id, 6, '0', STR_PAD_LEFT) . ' has been rejected and cancelled.';
        $_SESSION['message_type'] = 'warning';
        header('Location: ../index.php?page=admin-orders');
        
    } catch (Exception $e) {
        $_SESSION['message'] = 'Error rejecting order. Please try again.';
        $_SESSION['message_type'] = 'danger';
        header('Location: ../index.php?page=admin-orders');
    }
} else {
    header('Location: ../index.php?page=admin-orders');
}
?>

