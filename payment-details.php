<?php
/**
 * Payment Details Page
 * Shows detailed information about a specific payment
 */

require_once 'config.php';
require_once 'database.php';

// Simple authentication check
session_start();
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    header('Location: admin-payments.php');
    exit;
}

$payment_id = $_GET['id'] ?? 0;

if (!$payment_id) {
    header('Location: admin-payments.php');
    exit;
}

$db = new Database();
$conn = $db->getConnection();

// Get payment details
$stmt = $conn->prepare("SELECT * FROM payments WHERE id = ?");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch();

if (!$payment) {
    header('Location: admin-payments.php');
    exit;
}

// Get payment logs
$logsStmt = $conn->prepare("
    SELECT * FROM payment_logs 
    WHERE payment_id = ? 
    ORDER BY created_at DESC
");
$logsStmt->execute([$payment_id]);
$logs = $logsStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Details - Anchor Dance & Fitness</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        pre.small {
  white-space: pre-wrap;
  word-wrap: break-word;
  font-family: monospace;
  background-color: #f8f9fa;
  padding: 10px;
  border-radius: 6px;
  border: 1px solid #ddd;
}
        </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <span class="navbar-brand">Payment Details</span>
            <a href="admin-payments.php" class="btn btn-outline-light">
                <i class="fas fa-arrow-left"></i> Back to Payments
            </a>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8">
                <!-- Payment Information -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Payment Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Payment ID:</strong></td>
                                        <td><?php echo $payment['id']; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Stripe Session ID:</strong></td>
                                        <td><code><?php echo $payment['stripe_session_id']; ?></code></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Customer Name:</strong></td>
                                        <td><?php echo htmlspecialchars($payment['customer_name']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td><?php echo htmlspecialchars($payment['customer_email']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Phone:</strong></td>
                                        <td><?php echo $payment['customer_phone'] ?: 'Not provided'; ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Class Type:</strong></td>
                                        <td><?php echo htmlspecialchars($payment['class_type']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Class Value:</strong></td>
                                        <td><?php echo htmlspecialchars($payment['class_value']); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Amount:</strong></td>
                                        <td>SEK<?php echo number_format($payment['amount'], 2); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Total Amount:</strong></td>
                                        <td><strong>SEK<?php echo number_format($payment['total_amount'], 2); ?></strong></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $payment['payment_status'] === 'paid' ? 'success' : 
                                                    ($payment['payment_status'] === 'failed' ? 'danger' : 'warning'); 
                                            ?>">
                                                <?php echo ucfirst($payment['payment_status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Payment Method:</strong></td>
                                        <td><?php echo $payment['payment_method'] ?: 'Not specified'; ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Currency:</strong></td>
                                        <td><?php echo strtoupper($payment['currency']); ?></td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Created:</strong></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($payment['created_at'])); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Updated:</strong></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($payment['updated_at'])); ?></td>
                                    </tr>
                                    <?php if ($payment['stripe_payment_intent_id']): ?>
                                    <tr>
                                        <td><strong>Payment Intent ID:</strong></td>
                                        <td><code><?php echo $payment['stripe_payment_intent_id']; ?></code></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Logs -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Payment Events</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($logs)): ?>
                            <p class="text-muted">No events recorded for this payment.</p>
                        <?php else: ?>
                            <div class="timeline">
                                <?php foreach ($logs as $log): ?>
                                <div class="timeline-item mb-3">
                                    <div class="d-flex">
                                        <div class="flex-shrink-0">
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                                 style="width: 40px; height: 40px;">
                                                <i class="fas fa-<?php 
                                                    echo $log['event_type'] === 'payment_success' ? 'check' : 
                                                        ($log['event_type'] === 'payment_failed' ? 'times' : 'info'); 
                                                ?>"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-1"><?php echo ucwords(str_replace('_', ' ', $log['event_type'])); ?></h6>
                                            <p class="text-muted mb-1"><?php echo date('M j, Y g:i A', strtotime($log['created_at'])); ?></p>
                                            <?php if ($log['event_data']): ?>
                                                <pre class="small text-muted">
                                                <?= htmlspecialchars(json_encode(json_decode($log['event_data'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); ?>
                                                </pre>

                                                
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <!-- Quick Actions -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="mailto:<?php echo $payment['customer_email']; ?>" class="btn btn-outline-primary">
                                <i class="fas fa-envelope"></i> Email Customer
                            </a>
                            <button class="btn btn-outline-info" onclick="copyToClipboard('<?php echo $payment['stripe_session_id']; ?>')">
                                <i class="fas fa-copy"></i> Copy Session ID
                            </button>
                            <?php if ($payment['stripe_payment_intent_id']): ?>
                            <button class="btn btn-outline-secondary" onclick="copyToClipboard('<?php echo $payment['stripe_payment_intent_id']; ?>')">
                                <i class="fas fa-copy"></i> Copy Payment Intent ID
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Payment Summary -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Payment Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Class Fee:</span>
                            <span>SEK<?php echo number_format($payment['amount'], 2); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <strong>Total:</strong>
                            <strong>SEK<?php echo number_format($payment['total_amount'], 2); ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                alert('Copied to clipboard!');
            });
        }
    </script>
</body>
</html>
