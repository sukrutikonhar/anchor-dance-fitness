<?php
/**
 * Admin - View Subscriptions
 * Dashboard to manage customer subscriptions
 */

session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin-view-payments.php');
    exit;
}

require_once 'config.php';
require_once 'database.php';

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$class_filter = $_GET['class'] ?? 'all';

$db = new Database();
$conn = $db->getConnection();

// Build query
$where = [];
$params = [];

if ($status_filter !== 'all') {
    $where[] = "s.status = :status";
    $params[':status'] = $status_filter;
}

if ($class_filter !== 'all') {
    $where[] = "s.class_type = :class_type";
    $params[':class_type'] = $class_filter;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get subscriptions
$sql = "
    SELECT 
        s.*,
        sp.plan_type as package_plan,
        sp.classes_per_week,
        sp.is_online,
        DATEDIFF(s.current_period_end, CURDATE()) as days_until_renewal
    FROM subscriptions s
    LEFT JOIN subscription_packages sp ON s.package_id = sp.id
    {$whereClause}
    ORDER BY s.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$subscriptions = $stmt->fetchAll();

// Get statistics
$stats_sql = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN status = 'canceled' THEN 1 ELSE 0 END) as canceled,
        SUM(CASE WHEN status = 'past_due' THEN 1 ELSE 0 END) as past_due,
        SUM(CASE WHEN status = 'active' THEN amount ELSE 0 END) as monthly_revenue
    FROM subscriptions
";
$stats = $conn->query($stats_sql)->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscriptions - Admin</title>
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
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .stats-label {
            color: #666;
            font-size: 0.9rem;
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
        .status-active { background-color: #28a745; color: #fff; }
        .status-canceled { background-color: #6c757d; color: #fff; }
        .status-past_due { background-color: #ffc107; color: #000; }
        .status-incomplete { background-color: #dc3545; color: #fff; }
        .renewal-soon { color: #dc3545; font-weight: 600; }
        .renewal-ok { color: #28a745; }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="fas fa-sync-alt me-2"></i>Subscriptions Management</h1>
                    <p class="mb-0">Anchor Dance & Fitness - Admin Panel</p>
                </div>
                <div>
                    <a href="admin-view-payments.php" class="btn btn-light me-2">
                        <i class="fas fa-receipt me-2"></i>Payments
                    </a>
                    <a href="?logout=1" class="btn btn-outline-light">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number text-primary"><?php echo $stats['total']; ?></div>
                    <div class="stats-label">Total Subscriptions</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number text-success"><?php echo $stats['active']; ?></div>
                    <div class="stats-label">Active</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number text-warning"><?php echo $stats['past_due']; ?></div>
                    <div class="stats-label">Past Due</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-number text-info"><?php echo number_format($stats['monthly_revenue'], 2); ?> SEK</div>
                    <div class="stats-label">Active Revenue</div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="table-container mb-3">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="past_due" <?php echo $status_filter === 'past_due' ? 'selected' : ''; ?>>Past Due</option>
                        <option value="canceled" <?php echo $status_filter === 'canceled' ? 'selected' : ''; ?>>Canceled</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Class Type</label>
                    <select name="class" class="form-select">
                        <option value="all">All Classes</option>
                        <option value="Yoga" <?php echo $class_filter === 'Yoga' ? 'selected' : ''; ?>>Yoga</option>
                        <option value="Zumba" <?php echo $class_filter === 'Zumba' ? 'selected' : ''; ?>>Zumba</option>
                        <option value="Bollywood" <?php echo $class_filter === 'Bollywood' ? 'selected' : ''; ?>>Bollywood</option>
                        <option value="Kathak & Semi-Classical" <?php echo $class_filter === 'Kathak & Semi-Classical' ? 'selected' : ''; ?>>Kathak & Semi-Classical</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter me-2"></i>Apply Filters
                    </button>
                </div>
            </form>
        </div>

        <!-- Subscriptions Table -->
        <div class="table-container">
            <h4 class="mb-4">
                <i class="fas fa-list me-2"></i>Subscriptions 
                <span class="badge bg-primary"><?php echo count($subscriptions); ?></span>
            </h4>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Class</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Period</th>
                            <th>Next Billing</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subscriptions)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No subscriptions found</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($subscriptions as $sub): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($sub['customer_name']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($sub['customer_email']); ?></small>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($sub['class_type']); ?></strong><br>
                                <small class="text-muted">
                                    <?php echo $sub['is_online'] ? '<i class="fas fa-video"></i> Online' : '<i class="fas fa-building"></i> In-Studio'; ?>
                                </small>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($sub['plan_type']); ?><br>
                                <small class="text-muted"><?php echo ucfirst($sub['billing_period']); ?></small>
                            </td>
                            <td>
                                <strong><?php echo number_format($sub['amount'], 2); ?> <?php echo $sub['currency']; ?></strong><br>
                                <small class="text-muted">per period</small>
                            </td>
                            <td>
                                <small>
                                    <?php echo date('M j, Y', strtotime($sub['current_period_start'])); ?><br>
                                    to <?php echo date('M j, Y', strtotime($sub['current_period_end'])); ?>
                                </small>
                            </td>
                            <td>
                                <?php 
                                $days = $sub['days_until_renewal'];
                                $renewalClass = $days <= 7 ? 'renewal-soon' : 'renewal-ok';
                                ?>
                                <span class="<?php echo $renewalClass; ?>">
                                    <?php 
                                    if ($sub['status'] === 'active') {
                                        if ($days < 0) {
                                            echo 'Overdue';
                                        } elseif ($days == 0) {
                                            echo 'Today';
                                        } else {
                                            echo "in {$days} day" . ($days != 1 ? 's' : '');
                                        }
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $sub['status']; ?>">
                                    <?php echo str_replace('_', ' ', $sub['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="https://dashboard.stripe.com/subscriptions/<?php echo htmlspecialchars($sub['stripe_subscription_id']); ?>" 
                                   target="_blank" class="btn btn-sm btn-outline-primary" title="View in Stripe">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

