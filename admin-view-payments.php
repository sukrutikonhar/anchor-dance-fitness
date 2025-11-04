<?php
/**
 * Admin Page - View All Payments
 * Simple interface to view payment records from database
 */

// Simple password protection (replace with proper authentication in production)
session_start();
$admin_password = 'admin123'; // Change this password!

if (!isset($_SESSION['admin_logged_in'])) {
    if (isset($_POST['password']) && $_POST['password'] === $admin_password) {
        $_SESSION['admin_logged_in'] = true;
    } else {
        showLoginForm();
        exit;
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin-view-payments.php');
    exit;
}

require_once 'config.php';
require_once 'database.php';

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
$limit = $_GET['limit'] ?? 50;
$offset = $_GET['offset'] ?? 0;

$db = new Database();
$conn = $db->getConnection();

// Build query with filters
$where_clauses = [];
$params = [];

if ($status_filter !== 'all') {
    $where_clauses[] = "payment_status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($search)) {
    $where_clauses[] = "(customer_name LIKE :search OR customer_email LIKE :search OR customer_phone LIKE :search OR stripe_session_id LIKE :search)";
    $params[':search'] = "%$search%";
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM payments $where_sql";
$count_stmt = $conn->prepare($count_sql);
$count_stmt->execute($params);
$total_records = $count_stmt->fetch()['total'];

// Get payments
$sql = "SELECT * FROM payments $where_sql ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
$stmt = $conn->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

$stmt->execute();
$payments = $stmt->fetchAll();

// Calculate totals
$totals_sql = "SELECT 
    payment_status,
    COUNT(*) as count,
    SUM(total_amount) as total
    FROM payments
    GROUP BY payment_status";
$totals_stmt = $conn->query($totals_sql);
$totals = $totals_stmt->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_ASSOC);

function showLoginForm() {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .login-card {
                background: white;
                border-radius: 15px;
                padding: 40px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                max-width: 400px;
                width: 100%;
            }
        </style>
    </head>
    <body>
        <div class="login-card">
            <h2 class="text-center mb-4">🔐 Admin Login</h2>
            <form method="POST">
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>
        </div>
    </body>
    </html>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Records - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-pending { background-color: #ffc107; color: #000; }
        .status-paid { background-color: #28a745; color: #fff; }
        .status-failed { background-color: #dc3545; color: #fff; }
        .status-cancelled { background-color: #6c757d; color: #fff; }
        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="fas fa-receipt me-2"></i>Payment Records</h1>
                    <p class="mb-0">Anchor Dance & Fitness - Admin Panel</p>
                </div>
                <a href="?logout=1" class="btn btn-light">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <h6 class="text-muted mb-2">Total Payments</h6>
                    <h2 class="mb-0"><?php echo $total_records; ?></h2>
                </div>
            </div>
            <?php
            $status_colors = [
                'pending' => 'warning',
                'paid' => 'success',
                'failed' => 'danger',
                'cancelled' => 'secondary'
            ];
            foreach (['pending', 'paid', 'failed', 'cancelled'] as $status):
                $data = $totals[$status][0] ?? ['count' => 0, 'total' => 0];
            ?>
            <div class="col-md-3">
                <div class="stats-card">
                    <h6 class="text-muted mb-2 text-capitalize"><?php echo $status; ?></h6>
                    <h2 class="text-<?php echo $status_colors[$status]; ?> mb-0">
                        <?php echo $data['count']; ?>
                    </h2>
                    <small class="text-muted">₹<?php echo number_format($data['total'], 2); ?></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Filters -->
        <div class="filter-section">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                        <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Search by name, email, phone, or session ID" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Records per page</label>
                    <select name="limit" class="form-select">
                        <option value="25" <?php echo $limit == 25 ? 'selected' : ''; ?>>25</option>
                        <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo $limit == 100 ? 'selected' : ''; ?>>100</option>
                        <option value="500" <?php echo $limit == 500 ? 'selected' : ''; ?>>500</option>
                    </select>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-2"></i>Apply Filters
                    </button>
                    <a href="admin-view-payments.php" class="btn btn-secondary">
                        <i class="fas fa-redo me-2"></i>Reset
                    </a>
                    <a href="export-payments.php?<?php echo http_build_query($_GET); ?>" class="btn btn-success">
                        <i class="fas fa-download me-2"></i>Export to CSV
                    </a>
                </div>
            </form>
        </div>

        <!-- Payments Table -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Class</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No payment records found</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td><?php echo $payment['id']; ?></td>
                            <td>
                                <small>
                                    <?php echo date('d M Y', strtotime($payment['created_at'])); ?><br>
                                    <?php echo date('h:i A', strtotime($payment['created_at'])); ?>
                                </small>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($payment['customer_name']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($payment['customer_email']); ?></small><br>
                                <?php if ($payment['customer_phone']): ?>
                                <small class="text-muted"><?php echo htmlspecialchars($payment['customer_phone']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($payment['class_type']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($payment['class_value']); ?></small>
                            </td>
                            <td>
                                <strong>₹<?php echo number_format($payment['total_amount'], 2); ?></strong><br>
                                <small class="text-muted">
                                    Base: ₹<?php echo number_format($payment['amount'], 2); ?><br>
                                    VAT: ₹<?php echo number_format($payment['vat_amount'], 2); ?>
                                </small>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $payment['payment_status']; ?>">
                                    <?php echo $payment['payment_status']; ?>
                                </span>
                            </td>
                            <td>
                                <a href="admin-payment-details.php?id=<?php echo $payment['id']; ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_records > $limit): ?>
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php
                    $total_pages = ceil($total_records / $limit);
                    $current_page = floor($offset / $limit) + 1;
                    
                    for ($i = 1; $i <= $total_pages; $i++):
                        $page_offset = ($i - 1) * $limit;
                        $query_params = $_GET;
                        $query_params['offset'] = $page_offset;
                    ?>
                    <li class="page-item <?php echo $i === $current_page ? 'active' : ''; ?>">
                        <a class="page-link" href="?<?php echo http_build_query($query_params); ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

