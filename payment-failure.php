<?php
/**
 * Payment Failure Page
 * Handles failed or cancelled payments
 */

require_once 'config.php';
require_once 'database.php';

$error_message = $_GET['error'] ?? 'Payment was not completed successfully.';
$session_id = $_GET['session_id'] ?? '';

// Update payment status to cancelled/failed if session ID is provided
if (!empty($session_id)) {
    try {
        $db = new Database();
        $db->updatePaymentStatus($session_id, 'cancelled');
        $db->logPaymentEvent($session_id, 'payment_cancelled', [
            'reason' => 'user_cancelled',
            'error_message' => $error_message
        ]);
    } catch (Exception $e) {
        error_log("Failed to update payment status: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed - Anchor Dance & Fitness</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .failure-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .failure-header {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .failure-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        .failure-body {
            padding: 2rem;
        }
        .btn-custom {
            background: linear-gradient(135deg, #ea3835, #f89b46);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(234, 56, 53, 0.4);
            color: white;
        }
        .btn-outline-custom {
            border: 2px solid #ea3835;
            color: #ea3835;
            padding: 10px 28px;
            border-radius: 50px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        .btn-outline-custom:hover {
            background: #ea3835;
            color: white;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="failure-card">
                    <div class="failure-header">
                        <i class="fas fa-times-circle failure-icon"></i>
                        <h2 class="mb-0">Payment Failed</h2>
                        <p class="mb-0">We're sorry, but something went wrong</p>
                    </div>
                    <div class="failure-body text-center">
                        <h4 class="mb-3">Don't worry, you can try again!</h4>
                        <div class="alert alert-danger">
                            <h6><i class="fas fa-exclamation-triangle me-2"></i>What happened?</h6>
                            <p class="mb-0"><?php echo htmlspecialchars($error_message); ?></p>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-lightbulb me-2"></i>Common Solutions</h6>
                            <ul class="list-unstyled mb-0 text-start">
                                <li><i class="fas fa-check text-success me-2"></i>Check your card details</li>
                                <li><i class="fas fa-check text-success me-2"></i>Ensure sufficient funds</li>
                                <li><i class="fas fa-check text-success me-2"></i>Try a different payment method</li>
                                <li><i class="fas fa-check text-success me-2"></i>Contact your bank if needed</li>
                            </ul>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="payment.html" class="btn btn-custom">
                                <i class="fas fa-redo me-2"></i>Try Again
                            </a>
                            <a href="index.html" class="btn btn-outline-custom">
                                <i class="fas fa-home me-2"></i>Return to Home
                            </a>
                            <a href="mailto:info@anchorsports.se" class="btn btn-outline-primary">
                                <i class="fas fa-envelope me-2"></i>Contact Support
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
