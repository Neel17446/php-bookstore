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
        $pdo->beginTransaction();
        
        // Get order items
        $stmt = $pdo->prepare("
            SELECT oi.*, b.stock, b.title
            FROM order_items oi
            JOIN books b ON oi.book_id = b.id
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$order_id]);
        $order_items = $stmt->fetchAll();
        
        // Check if all items have enough stock
        $insufficient_stock = [];
        foreach ($order_items as $item) {
            if ($item['stock'] < $item['quantity']) {
                $insufficient_stock[] = $item['title'] . ' (Available: ' . $item['stock'] . ', Required: ' . $item['quantity'] . ')';
            }
        }
        
        if (!empty($insufficient_stock)) {
            $pdo->rollBack();
            $_SESSION['message'] = 'Cannot accept order. Insufficient stock for: ' . implode(', ', $insufficient_stock);
            $_SESSION['message_type'] = 'danger';
            header('Location: ../index.php?page=admin-orders');
            exit;
        }
        
        // Update stock for each item
        foreach ($order_items as $item) {
            $stmt = $pdo->prepare("UPDATE books SET stock = stock - ? WHERE id = ?");
            $stmt->execute([$item['quantity'], $item['book_id']]);
        }
        
        // Update order status to delivered and payment status to paid
        $stmt = $pdo->prepare("
            UPDATE orders 
            SET status = 'delivered', 
                payment_status = 'paid',
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt->execute([$order_id]);
        
        $pdo->commit();
        
        $_SESSION['message'] = 'Order #' . str_pad($order_id, 6, '0', STR_PAD_LEFT) . ' has been accepted and marked as delivered!';
        $_SESSION['message_type'] = 'success';
        header('Location: ../index.php?page=admin-orders');
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['message'] = 'Error accepting order. Please try again.';
        $_SESSION['message_type'] = 'danger';
        header('Location: ../index.php?page=admin-orders');
    }
} else {
    header('Location: ../index.php?page=admin-orders');
}
?>

