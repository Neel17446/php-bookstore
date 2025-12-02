<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: index.php?page=orders');
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = $_GET['id'];

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, u.name as user_name, u.email as user_email, u.phone as user_phone
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    $_SESSION['message'] = 'Order not found.';
    $_SESSION['message_type'] = 'danger';
    header('Location: index.php?page=orders');
    exit;
}

// Only show receipt for delivered orders
if ($order['status'] != 'delivered') {
    $_SESSION['message'] = 'Receipt is only available for delivered orders.';
    $_SESSION['message_type'] = 'warning';
    header('Location: index.php?page=orders');
    exit;
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, b.title, b.author, b.image
    FROM order_items oi
    JOIN books b ON oi.book_id = b.id
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();
?>

<style>
    @media print {
        .no-print {
            display: none !important;
        }
        body {
            background: white;
        }
        .container {
            max-width: 100%;
        }
        nav, footer {
            display: none !important;
        }
    }
    .receipt-header {
        border-bottom: 3px solid #007bff;
        padding-bottom: 20px;
        margin-bottom: 30px;
    }
    .receipt-footer {
        border-top: 2px solid #dee2e6;
        padding-top: 20px;
        margin-top: 30px;
    }
</style>
<div class="container mt-4 mb-4">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <!-- Receipt Header -->
                        <div class="receipt-header text-center">
                            <h1 class="text-primary mb-2">
                                <i class="fas fa-book"></i> BookStore
                            </h1>
                            <p class="text-muted mb-0">Your One-Stop Destination for Amazing Books</p>
                            <p class="text-muted mb-0">123 Book Street, Library City</p>
                            <p class="text-muted mb-0">Phone: +1 (555) 123-4567 | Email: info@bookstore.com</p>
                        </div>

                        <!-- Receipt Title -->
                        <div class="text-center mb-4">
                            <h2 class="text-dark">ORDER RECEIPT</h2>
                            <p class="text-muted">Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></p>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5 class="text-primary">Bill To:</h5>
                                <p class="mb-1">
                                    <strong><?php echo htmlspecialchars($order['user_name']); ?></strong><br>
                                    <?php echo htmlspecialchars($order['user_email']); ?><br>
                                    <?php if (!empty($order['user_phone'])): ?>
                                        <?php echo htmlspecialchars($order['user_phone']); ?><br>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <h5 class="text-primary">Ship To:</h5>
                                <p class="mb-1">
                                    <?php echo htmlspecialchars($order['shipping_street']); ?><br>
                                    <?php echo htmlspecialchars($order['shipping_city']); ?>, 
                                    <?php echo htmlspecialchars($order['shipping_state']); ?> 
                                    <?php echo htmlspecialchars($order['shipping_zip']); ?>
                                </p>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <p class="mb-1">
                                    <strong>Order Date:</strong> <?php echo date('F d, Y', strtotime($order['created_at'])); ?><br>
                                    <strong>Order Time:</strong> <?php echo date('h:i A', strtotime($order['created_at'])); ?>
                                </p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <p class="mb-1">
                                    <strong>Delivery Date:</strong> <?php echo date('F d, Y', strtotime($order['updated_at'])); ?><br>
                                    <strong>Status:</strong> <span class="badge bg-success">Delivered</span>
                                </p>
                            </div>
                        </div>

                        <hr>

                        <!-- Order Items -->
                        <h5 class="text-primary mb-3">Order Description:</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 5%;">#</th>
                                        <th style="width: 50%;">Item Description</th>
                                        <th style="width: 15%;" class="text-center">Quantity</th>
                                        <th style="width: 15%;" class="text-end">Unit Price</th>
                                        <th style="width: 15%;" class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $item_number = 1;
                                    foreach ($order_items as $item): 
                                    ?>
                                        <tr>
                                            <td><?php echo $item_number++; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($item['title']); ?></strong><br>
                                                <small class="text-muted">by <?php echo htmlspecialchars($item['author']); ?></small>
                                            </td>
                                            <td class="text-center"><?php echo $item['quantity']; ?></td>
                                            <td class="text-end">Rs. <?php echo number_format($item['price'], 2); ?></td>
                                            <td class="text-end"><strong>Rs. <?php echo number_format($item['quantity'] * $item['price'], 2); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="4" class="text-end"><strong>Subtotal:</strong></td>
                                        <td class="text-end"><strong>Rs. <?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-end"><strong>Shipping:</strong></td>
                                        <td class="text-end"><strong>FREE</strong></td>
                                    </tr>
                                    <tr class="table-primary">
                                        <td colspan="4" class="text-end"><strong>Total Amount:</strong></td>
                                        <td class="text-end"><strong class="fs-5">Rs. <?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <hr>

                        <!-- Payment Information -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5 class="text-primary">Payment Information:</h5>
                                <p class="mb-1">
                                    <strong>Payment Method:</strong> <?php echo strtoupper($order['payment_method']); ?> (Cash on Delivery)<br>
                                    <strong>Payment Status:</strong> <span class="badge bg-success">Paid</span>
                                </p>
                            </div>
                        </div>

                        <!-- Receipt Footer -->
                        <div class="receipt-footer text-center">
                            <p class="text-muted mb-2">
                                <strong>Thank you for your purchase!</strong>
                            </p>
                            <p class="text-muted mb-0 small">
                                This is a computer-generated receipt. No signature required.<br>
                                For any queries, please contact us at info@bookstore.com
                            </p>
                        </div>

                        <!-- Action Buttons -->
                        <div class="text-center mt-4 no-print">
                            <button onclick="window.print()" class="btn btn-primary me-2">
                                <i class="fas fa-print"></i> Print Receipt
                            </button>
                            <a href="index.php?page=orders" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Orders
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

