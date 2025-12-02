<?php
// Check if user is logged in as admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // Clear any regular user session if they try to access admin
    if (isset($_SESSION['user_id'])) {
        $_SESSION['message'] = 'You must login as admin to access this page.';
        $_SESSION['message_type'] = 'warning';
    }
    header('Location: index.php?page=admin');
    exit;
}

// Get pending orders
$stmt = $pdo->prepare("
    SELECT o.*, u.name as user_name, u.email as user_email,
           GROUP_CONCAT(CONCAT(oi.quantity, 'x ', b.title) SEPARATOR ', ') as items_summary
    FROM orders o
    JOIN users u ON o.user_id = u.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN books b ON oi.book_id = b.id
    WHERE o.status = 'pending'
    GROUP BY o.id
    ORDER BY o.created_at ASC
");
$stmt->execute();
$pending_orders = $stmt->fetchAll();

// Get order details for display
function getOrderItems($pdo, $order_id) {
    $stmt = $pdo->prepare("
        SELECT oi.*, b.title, b.author, b.image
        FROM order_items oi
        JOIN books b ON oi.book_id = b.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    return $stmt->fetchAll();
}
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-shopping-cart"></i> Order Requests</h2>
                <div>
                    <a href="index.php?page=admin-dashboard" class="btn btn-outline-secondary">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="actions/admin_logout.php" class="btn btn-outline-danger">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($pending_orders)): ?>
        <div class="row">
            <div class="col-12">
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle"></i> No pending order requests at the moment.
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($pending_orders as $order): ?>
                <?php $order_items = getOrderItems($pdo, $order['id']); ?>
                <div class="col-12 mb-4">
                    <div class="card border-warning">
                        <div class="card-header bg-warning text-dark">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="mb-0">
                                        <i class="fas fa-clock"></i> Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?>
                                    </h5>
                                    <small>Requested on <?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-warning text-dark">Pending Approval</span>
                                    <br>
                                    <strong class="fs-5">Rs. <?php echo number_format($order['total_amount'], 2); ?></strong>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6><i class="fas fa-user"></i> Customer Information</h6>
                                    <p class="mb-1">
                                        <strong>Name:</strong> <?php echo htmlspecialchars($order['user_name']); ?><br>
                                        <strong>Email:</strong> <?php echo htmlspecialchars($order['user_email']); ?>
                                    </p>
                                    
                                    <h6 class="mt-3"><i class="fas fa-map-marker-alt"></i> Shipping Address</h6>
                                    <p class="mb-1">
                                        <?php echo htmlspecialchars($order['shipping_street']); ?><br>
                                        <?php echo htmlspecialchars($order['shipping_city']); ?>, 
                                        <?php echo htmlspecialchars($order['shipping_state']); ?> 
                                        <?php echo htmlspecialchars($order['shipping_zip']); ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <h6><i class="fas fa-box"></i> Order Items</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Item</th>
                                                    <th>Quantity</th>
                                                    <th>Price</th>
                                                    <th>Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($order_items as $item): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <?php if (!empty($item['image'])): ?>
                                                                    <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                                                         class="img-thumbnail me-2" 
                                                                         style="width: 40px; height: 40px; object-fit: cover;" 
                                                                         alt="<?php echo htmlspecialchars($item['title']); ?>">
                                                                <?php endif; ?>
                                                                <div>
                                                                    <strong><?php echo htmlspecialchars($item['title']); ?></strong><br>
                                                                    <small class="text-muted">by <?php echo htmlspecialchars($item['author']); ?></small>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td><?php echo $item['quantity']; ?></td>
                                                        <td>Rs. <?php echo number_format($item['price'], 2); ?></td>
                                                        <td>Rs. <?php echo number_format($item['quantity'] * $item['price'], 2); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <th colspan="3" class="text-end">Total:</th>
                                                    <th>Rs. <?php echo number_format($order['total_amount'], 2); ?></th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-danger" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#rejectModal<?php echo $order['id']; ?>">
                                    <i class="fas fa-times"></i> Reject Order
                                </button>
                                <button type="button" class="btn btn-success"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#acceptModal<?php echo $order['id']; ?>">
                                    <i class="fas fa-check"></i> Accept Order
                                </button>
                            </div>
                            
                            <!-- Accept Order Modal -->
                            <div class="modal fade" id="acceptModal<?php echo $order['id']; ?>" tabindex="-1" aria-labelledby="acceptModalLabel<?php echo $order['id']; ?>" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header bg-success text-white">
                                            <h5 class="modal-title" id="acceptModalLabel<?php echo $order['id']; ?>">
                                                <i class="fas fa-check-circle"></i> Accept Order
                                            </h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>Are you sure you want to accept this order?</p>
                                            <div class="alert alert-info">
                                                <i class="fas fa-info-circle"></i> <strong>Note:</strong> Accepting this order will:
                                                <ul class="mb-0 mt-2">
                                                    <li>Update the order status to <strong>Delivered</strong></li>
                                                    <li>Update payment status to <strong>Paid</strong></li>
                                                    <li>Deduct stock quantities from inventory</li>
                                                </ul>
                                            </div>
                                            <p class="mb-0"><strong>Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></strong></p>
                                            <p class="mb-0">Customer: <strong><?php echo htmlspecialchars($order['user_name']); ?></strong></p>
                                            <p class="mb-0">Total Amount: <strong>Rs. <?php echo number_format($order['total_amount'], 2); ?></strong></p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                            <form method="POST" action="actions/accept_order.php" style="display: inline;">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <button type="submit" class="btn btn-success">
                                                    <i class="fas fa-check"></i> Yes, Accept Order
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Reject Order Modal -->
                            <div class="modal fade" id="rejectModal<?php echo $order['id']; ?>" tabindex="-1" aria-labelledby="rejectModalLabel<?php echo $order['id']; ?>" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header bg-danger text-white">
                                            <h5 class="modal-title" id="rejectModalLabel<?php echo $order['id']; ?>">
                                                <i class="fas fa-times-circle"></i> Reject Order
                                            </h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>Are you sure you want to reject this order?</p>
                                            <div class="alert alert-warning">
                                                <i class="fas fa-exclamation-triangle"></i> <strong>Warning:</strong> This action cannot be undone!
                                                <ul class="mb-0 mt-2">
                                                    <li>The order status will be changed to <strong>Cancelled</strong></li>
                                                    <li>The order will be removed from the customer's order list</li>
                                                    <li>Stock quantities will <strong>NOT</strong> be updated</li>
                                                </ul>
                                            </div>
                                            <p class="mb-0"><strong>Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></strong></p>
                                            <p class="mb-0">Customer: <strong><?php echo htmlspecialchars($order['user_name']); ?></strong></p>
                                            <p class="mb-0">Total Amount: <strong>Rs. <?php echo number_format($order['total_amount'], 2); ?></strong></p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                            <form method="POST" action="actions/reject_order.php" style="display: inline;">
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <button type="submit" class="btn btn-danger">
                                                    <i class="fas fa-times"></i> Yes, Reject Order
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

