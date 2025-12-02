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

// Sales Reports
// Total Sales
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_sales, COUNT(*) as total_orders FROM orders");
$stmt->execute();
$sales_overview = $stmt->fetch() ?: ['total_sales' => 0, 'total_orders' => 0];

// Sales Today
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_sales, COUNT(*) as total_orders FROM orders WHERE DATE(created_at) = CURDATE()");
$stmt->execute();
$sales_today = $stmt->fetch() ?: ['total_sales' => 0, 'total_orders' => 0];

// Sales This Week
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_sales, COUNT(*) as total_orders FROM orders WHERE YEARWEEK(created_at) = YEARWEEK(CURDATE())");
$stmt->execute();
$sales_week = $stmt->fetch() ?: ['total_sales' => 0, 'total_orders' => 0];

// Sales This Month
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_sales, COUNT(*) as total_orders FROM orders WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())");
$stmt->execute();
$sales_month = $stmt->fetch() ?: ['total_sales' => 0, 'total_orders' => 0];

// Sales This Year
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_sales, COUNT(*) as total_orders FROM orders WHERE YEAR(created_at) = YEAR(CURDATE())");
$stmt->execute();
$sales_year = $stmt->fetch() ?: ['total_sales' => 0, 'total_orders' => 0];

// Top Selling Books
$stmt = $pdo->prepare("
    SELECT b.id, b.title, b.author, COALESCE(SUM(oi.quantity), 0) as total_sold, COALESCE(SUM(oi.quantity * oi.price), 0) as total_revenue
    FROM order_items oi
    JOIN books b ON oi.book_id = b.id
    GROUP BY b.id, b.title, b.author
    ORDER BY total_sold DESC
    LIMIT 10
");
$stmt->execute();
$top_books = $stmt->fetchAll();

// Sales by Status
$stmt = $pdo->prepare("
    SELECT status, COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total
    FROM orders
    GROUP BY status
    ORDER BY count DESC
");
$stmt->execute();
$sales_by_status = $stmt->fetchAll();

// Monthly Sales Trend (Last 6 months)
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COALESCE(SUM(total_amount), 0) as total_sales,
        COUNT(*) as order_count
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
");
$stmt->execute();
$monthly_trend = $stmt->fetchAll();

// User Reports
// Total Users
$stmt = $pdo->prepare("SELECT COUNT(*) as total_users FROM users");
$stmt->execute();
$total_users_result = $stmt->fetch();
$total_users = $total_users_result ? $total_users_result['total_users'] : 0;

// Active Users
$stmt = $pdo->prepare("SELECT COUNT(*) as active_users FROM users WHERE is_active = 1");
$stmt->execute();
$active_users_result = $stmt->fetch();
$active_users = $active_users_result ? $active_users_result['active_users'] : 0;

// New Users Today
$stmt = $pdo->prepare("SELECT COUNT(*) as new_users FROM users WHERE DATE(created_at) = CURDATE()");
$stmt->execute();
$new_users_today_result = $stmt->fetch();
$new_users_today = $new_users_today_result ?: ['new_users' => 0];

// New Users This Week
$stmt = $pdo->prepare("SELECT COUNT(*) as new_users FROM users WHERE YEARWEEK(created_at) = YEARWEEK(CURDATE())");
$stmt->execute();
$new_users_week_result = $stmt->fetch();
$new_users_week = $new_users_week_result ?: ['new_users' => 0];

// New Users This Month
$stmt = $pdo->prepare("SELECT COUNT(*) as new_users FROM users WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())");
$stmt->execute();
$new_users_month_result = $stmt->fetch();
$new_users_month = $new_users_month_result ?: ['new_users' => 0];

// Users with Orders
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT user_id) as users_with_orders FROM orders");
$stmt->execute();
$users_with_orders_result = $stmt->fetch();
$users_with_orders = $users_with_orders_result ? $users_with_orders_result['users_with_orders'] : 0;

// Top Customers (by order value)
$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.email, COUNT(o.id) as order_count, COALESCE(SUM(o.total_amount), 0) as total_spent
    FROM users u
    JOIN orders o ON u.id = o.user_id
    GROUP BY u.id, u.name, u.email
    ORDER BY total_spent DESC
    LIMIT 10
");
$stmt->execute();
$top_customers = $stmt->fetchAll();

// User Registration Trend (Last 6 months)
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as user_count
    FROM users
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
");
$stmt->execute();
$user_trend = $stmt->fetchAll();
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-chart-bar"></i> Reports & Analytics</h2>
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

    <!-- Sales Reports Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5><i class="fas fa-rupee-sign"></i> Sales Reports</h5>
                </div>
                <div class="card-body">
                    <!-- Sales Overview Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <h6>Total Sales</h6>
                                    <h4>Rs. <?php echo number_format($sales_overview['total_sales'] ?? 0, 2); ?></h4>
                                    <small><?php echo $sales_overview['total_orders'] ?? 0; ?> Orders</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <h6>Today</h6>
                                    <h4>Rs. <?php echo number_format($sales_today['total_sales'] ?? 0, 2); ?></h4>
                                    <small><?php echo $sales_today['total_orders'] ?? 0; ?> Orders</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body">
                                    <h6>This Week</h6>
                                    <h4>Rs. <?php echo number_format($sales_week['total_sales'] ?? 0, 2); ?></h4>
                                    <small><?php echo $sales_week['total_orders'] ?? 0; ?> Orders</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-danger text-white">
                                <div class="card-body">
                                    <h6>This Month</h6>
                                    <h4>Rs. <?php echo number_format($sales_month['total_sales'] ?? 0, 2); ?></h4>
                                    <small><?php echo $sales_month['total_orders'] ?? 0; ?> Orders</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sales by Status -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6><i class="fas fa-list"></i> Sales by Order Status</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Status</th>
                                            <th>Orders</th>
                                            <th>Total Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($sales_by_status as $status): ?>
                                            <tr>
                                                <td><span class="badge bg-secondary"><?php echo ucfirst($status['status']); ?></span></td>
                                                <td><?php echo $status['count']; ?></td>
                                                <td>Rs. <?php echo number_format($status['total'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="fas fa-calendar"></i> Monthly Sales Trend (Last 6 Months)</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Month</th>
                                            <th>Orders</th>
                                            <th>Total Sales</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($monthly_trend as $trend): ?>
                                            <tr>
                                                <td><?php echo date('M Y', strtotime($trend['month'] . '-01')); ?></td>
                                                <td><?php echo $trend['order_count']; ?></td>
                                                <td>Rs. <?php echo number_format($trend['total_sales'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($monthly_trend)): ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted">No data available</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Top Selling Books -->
                    <div class="row">
                        <div class="col-12">
                            <h6><i class="fas fa-trophy"></i> Top Selling Books</h6>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Rank</th>
                                            <th>Book Title</th>
                                            <th>Author</th>
                                            <th>Units Sold</th>
                                            <th>Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($top_books)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">No sales data available</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php $rank = 1; ?>
                                            <?php foreach ($top_books as $book): ?>
                                                <tr>
                                                    <td>
                                                        <?php if ($rank == 1): ?>
                                                            <span class="badge bg-warning text-dark">#<?php echo $rank; ?></span>
                                                        <?php elseif ($rank == 2): ?>
                                                            <span class="badge bg-secondary">#<?php echo $rank; ?></span>
                                                        <?php elseif ($rank == 3): ?>
                                                            <span class="badge bg-info">#<?php echo $rank; ?></span>
                                                        <?php else: ?>
                                                            #<?php echo $rank; ?>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                                                    <td><?php echo htmlspecialchars($book['author']); ?></td>
                                                    <td><?php echo $book['total_sold']; ?></td>
                                                    <td>Rs. <?php echo number_format($book['total_revenue'], 2); ?></td>
                                                </tr>
                                                <?php $rank++; ?>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- User Reports Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5><i class="fas fa-users"></i> User Reports</h5>
                </div>
                <div class="card-body">
                    <!-- User Overview Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <h6>Total Users</h6>
                                    <h4><?php echo $total_users; ?></h4>
                                    <small>Registered</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <h6>Active Users</h6>
                                    <h4><?php echo $active_users; ?></h4>
                                    <small>Currently Active</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body">
                                    <h6>Users with Orders</h6>
                                    <h4><?php echo $users_with_orders; ?></h4>
                                    <small>Made Purchases</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-danger text-white">
                                <div class="card-body">
                                    <h6>This Month</h6>
                                    <h4><?php echo $new_users_month['new_users']; ?></h4>
                                    <small>New Registrations</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- New Users by Period -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body text-center">
                                    <h6>New Users Today</h6>
                                    <h3 class="text-primary"><?php echo $new_users_today['new_users']; ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body text-center">
                                    <h6>New Users This Week</h6>
                                    <h3 class="text-info"><?php echo $new_users_week['new_users']; ?></h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body text-center">
                                    <h6>New Users This Month</h6>
                                    <h3 class="text-success"><?php echo $new_users_month['new_users']; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- User Registration Trend -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6><i class="fas fa-chart-line"></i> User Registration Trend (Last 6 Months)</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Month</th>
                                            <th>New Users</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($user_trend as $trend): ?>
                                            <tr>
                                                <td><?php echo date('M Y', strtotime($trend['month'] . '-01')); ?></td>
                                                <td><?php echo $trend['user_count']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($user_trend)): ?>
                                            <tr>
                                                <td colspan="2" class="text-center text-muted">No data available</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="fas fa-star"></i> Top Customers (By Purchase Value)</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped">
                                    <thead>
                                        <tr>
                                            <th>Customer</th>
                                            <th>Email</th>
                                            <th>Orders</th>
                                            <th>Total Spent</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($top_customers)): ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">No customer data available</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($top_customers as $customer): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($customer['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                                    <td><?php echo $customer['order_count']; ?></td>
                                                    <td>Rs. <?php echo number_format($customer['total_spent'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

