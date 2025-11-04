<?php
/**
 * Admin Page - Payment Details
 * View detailed information for a single payment
 */

session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin-view-payments.php');
    exit;
}

require_once 'config.php';
require_once 'database.php';

$payment_id = $_GET['id'] ?? 0;

$db = new Database();
$conn = $db->getConnection();

// Get payment details
$stmt = $conn->prepare("SELECT * FROM payments WHERE id = :id");
$stmt->execute([':id' => $payment_id]);
$payment = $stmt->fetch();

if (!$payment) {
    header('Location: admin-view-payments.php');
    exit;
}

// Get payment logs
$logs_stmt = $conn->prepare("SELECT * FROM payment_logs WHERE stripe_session_id = :session_id ORDER BY created_at DESC");
$logs_stmt->execute([':session_id' => $payment['stripe_session_id']]);
$logs = $logs_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Details #<?php echo $payment['id']; ?></title>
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
        .detail-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .status-badge {
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }
        .status-pending { background-color: #ffc107; color: #000; }
        .status-paid { background-color: #28a745; color: #fff; }
        .status-failed { background-color: #dc3545; color: #fff; }
        .status-cancelled { background-color: #6c757d; color: #fff; }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            color: #666;
        }
        .info-value {
            color: #333;
        }
        .log-entry {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 5px;
        }
        .log-time {
            font-size: 12px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1><i class="fas fa-file-invoice me-2"></i>Payment Details</h1>
                    <p class="mb-0">Order #<?php echo $payment['id']; ?></p>
                </div>
                <a href="admin-view-payments.php" class="btn btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Back to List
                </a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <!-- Customer Information -->
            <div class="col-md-6">
                <div class="detail-card">
                    <h4 class="mb-4"><i class="fas fa-user me-2"></i>Customer Information</h4>
                    <div class="info-row">
                        <span class="info-label">Name:</span>
                        <span class="info-value"><?php echo htmlspecialchars($payment['customer_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span class="info-value">
                            <a href="mailto:<?php echo htmlspecialchars($payment['customer_email']); ?>">
                                <?php echo htmlspecialchars($payment['customer_email']); ?>
                            </a>
                        </span>
                    </div>
                    <?php if ($payment['customer_phone']): ?>
                    <div class="info-row">
                        <span class="info-label">Phone:</span>
                        <span class="info-value">
                            <a href="tel:<?php echo htmlspecialchars($payment['customer_phone']); ?>">
                                <?php echo htmlspecialchars($payment['customer_phone']); ?>
                            </a>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Payment Status -->
            <div class="col-md-6">
                <div class="detail-card">
                    <h4 class="mb-4"><i class="fas fa-info-circle me-2"></i>Payment Status</h4>
                    <div class="info-row">
                        <span class="info-label">Status:</span>
                        <span class="status-badge status-<?php echo $payment['payment_status']; ?>">
                            <?php echo $payment['payment_status']; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Payment Method:</span>
                        <span class="info-value">
                            <?php echo $payment['payment_method'] ? ucfirst($payment['payment_method']) : 'N/A'; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Currency:</span>
                        <span class="info-value"><?php echo strtoupper($payment['currency']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Class Information -->
            <div class="col-md-6">
                <div class="detail-card">
                    <h4 class="mb-4"><i class="fas fa-dumbbell me-2"></i>Class Information</h4>
                    <div class="info-row">
                        <span class="info-label">Class Type:</span>
                        <span class="info-value"><?php echo htmlspecialchars($payment['class_type']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Class Value:</span>
                        <span class="info-value"><?php echo htmlspecialchars($payment['class_value']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Payment Details -->
            <div class="col-md-6">
                <div class="detail-card">
                    <h4 class="mb-4"><i class="fas fa-money-bill me-2"></i>Payment Breakdown</h4>
                    <div class="info-row">
                        <span class="info-label">Base Amount:</span>
                        <span class="info-value">₹<?php echo number_format($payment['amount'], 2); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">VAT (6%):</span>
                        <span class="info-value">₹<?php echo number_format($payment['vat_amount'], 2); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Total Amount:</span>
                        <span class="info-value">
                            <strong style="font-size: 20px; color: #28a745;">
                                ₹<?php echo number_format($payment['total_amount'], 2); ?>
                            </strong>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Stripe Information -->
            <div class="col-md-12">
                <div class="detail-card">
                    <h4 class="mb-4"><i class="fab fa-stripe me-2"></i>Stripe Information</h4>
                    <div class="info-row">
                        <span class="info-label">Session ID:</span>
                        <span class="info-value">
                            <code><?php echo htmlspecialchars($payment['stripe_session_id']); ?></code>
                            <a href="https://dashboard.stripe.com/test/payments/<?php echo htmlspecialchars($payment['stripe_session_id']); ?>" 
                               target="_blank" class="btn btn-sm btn-outline-primary ms-2">
                                <i class="fas fa-external-link-alt"></i> View in Stripe
                            </a>
                        </span>
                    </div>
                    <?php if ($payment['stripe_payment_intent_id']): ?>
                    <div class="info-row">
                        <span class="info-label">Payment Intent ID:</span>
                        <span class="info-value">
                            <code><?php echo htmlspecialchars($payment['stripe_payment_intent_id']); ?></code>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Timestamps -->
            <div class="col-md-12">
                <div class="detail-card">
                    <h4 class="mb-4"><i class="fas fa-clock me-2"></i>Timeline</h4>
                    <div class="info-row">
                        <span class="info-label">Created At:</span>
                        <span class="info-value">
                            <?php echo date('F j, Y \a\t g:i A', strtotime($payment['created_at'])); ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Last Updated:</span>
                        <span class="info-value">
                            <?php echo date('F j, Y \a\t g:i A', strtotime($payment['updated_at'])); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Event Logs -->
            <div class="col-md-12">
                <div class="detail-card">
                    <h4 class="mb-4"><i class="fas fa-history me-2"></i>Event History</h4>
                    <?php if (empty($logs)): ?>
                        <p class="text-muted">No event logs available</p>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                        <div class="log-entry">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong><?php echo htmlspecialchars($log['event_type']); ?></strong>
                                    <div class="log-time">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo date('F j, Y \a\t g:i:s A', strtotime($log['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                            <?php if ($log['event_data']): ?>
                            <div class="mt-2">
                                <small class="text-muted">Data:</small>
                                <pre class="bg-white p-2 mt-1" style="font-size: 12px; max-height: 200px; overflow: auto;"><?php 
                                    $data = json_decode($log['event_data'], true);
                                    echo htmlspecialchars(json_encode($data, JSON_PRETTY_PRINT));
                                ?></pre>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions -->
            <div class="col-md-12">
                <div class="detail-card">
                    <h4 class="mb-4"><i class="fas fa-cog me-2"></i>Actions</h4>
                    <div class="btn-group" role="group">
                        <a href="mailto:<?php echo htmlspecialchars($payment['customer_email']); ?>?subject=Regarding Your Payment (Order #<?php echo $payment['id']; ?>)" 
                           class="btn btn-primary">
                            <i class="fas fa-envelope me-2"></i>Email Customer
                        </a>
                        <button onclick="window.print()" class="btn btn-secondary">
                            <i class="fas fa-print me-2"></i>Print Receipt
                        </button>
                        <a href="admin-view-payments.php" class="btn btn-outline-secondary">
                            <i class="fas fa-list me-2"></i>View All Payments
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Print styles
        window.addEventListener('beforeprint', function() {
            document.querySelector('.header').style.background = '#667eea';
        });
    </script>
</body>
</html>

