<?php
/**
 * Subscription Success Page
 * Handles successful subscription completion
 */

require_once 'config.php';
require_once 'database.php';

$session_id = $_GET['session_id'] ?? '';

if (empty($session_id)) {
    header('Location: subscription-payment.html');
    exit;
}

// Get session details from Stripe
$sessionData = null;
$subscriptionData = null;

try {
    require_once 'vendor/autoload.php';
    \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);
    
    $session = \Stripe\Checkout\Session::retrieve($session_id);
    
    if ($session->mode === 'subscription' && $session->subscription) {
        $subscription = \Stripe\Subscription::retrieve($session->subscription);
        
        $sessionData = $session;
        $subscriptionData = $subscription;
        
        // Save subscription to database
        saveSubscriptionToDatabase($session, $subscription);
    }
} catch (Exception $e) {
    error_log("Subscription success page error: " . $e->getMessage());
}

function saveSubscriptionToDatabase($session, $subscription) {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Get package ID from metadata
        $packageId = $session->metadata->package_id ?? null;
        
        if (!$packageId) return;
        
        // Check if subscription already exists
        $checkStmt = $conn->prepare("SELECT id FROM subscriptions WHERE stripe_subscription_id = :sub_id");
        $checkStmt->execute([':sub_id' => $subscription->id]);
        
        if ($checkStmt->fetch()) {
            return; // Already saved
        }
        
        // Insert subscription
        $stmt = $conn->prepare("
            INSERT INTO subscriptions (
                stripe_subscription_id,
                stripe_customer_id,
                customer_name,
                customer_email,
                customer_phone,
                package_id,
                class_type,
                plan_type,
                billing_period,
                amount,
                currency,
                status,
                current_period_start,
                current_period_end
            ) VALUES (
                :stripe_subscription_id,
                :stripe_customer_id,
                :customer_name,
                :customer_email,
                :customer_phone,
                :package_id,
                :class_type,
                :plan_type,
                :billing_period,
                :amount,
                :currency,
                :status,
                :current_period_start,
                :current_period_end
            )
        ");
        
        $stmt->execute([
            ':stripe_subscription_id' => $subscription->id,
            ':stripe_customer_id' => $subscription->customer,
            ':customer_name' => $session->metadata->customer_name ?? '',
            ':customer_email' => $session->customer_email,
            ':customer_phone' => $session->metadata->customer_phone ?? null,
            ':package_id' => $packageId,
            ':class_type' => $session->metadata->class_type ?? '',
            ':plan_type' => $session->metadata->plan_type ?? '',
            ':billing_period' => $session->metadata->billing_period ?? 'monthly',
            ':amount' => $subscription->items->data[0]->price->unit_amount / 100,
            ':currency' => strtoupper($subscription->currency),
            ':status' => $subscription->status,
            ':current_period_start' => date('Y-m-d H:i:s', $subscription->current_period_start),
            ':current_period_end' => date('Y-m-d H:i:s', $subscription->current_period_end)
        ]);
        
    } catch (Exception $e) {
        error_log("Save subscription error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Successful - Anchor Dance & Fitness</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .success-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            overflow: hidden;
            max-width: 600px;
            width: 100%;
        }
        
        .success-header {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 50px 30px;
            text-align: center;
        }
        
        .success-icon {
            font-size: 80px;
            margin-bottom: 20px;
            animation: scaleIn 0.5s ease-out;
        }
        
        @keyframes scaleIn {
            from {
                transform: scale(0);
            }
            to {
                transform: scale(1);
            }
        }
        
        .success-header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .success-body {
            padding: 40px 30px;
        }
        
        .subscription-details {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 25px;
            margin: 25px 0;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e1e5e9;
        }
        
        .detail-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .detail-label {
            font-weight: 600;
            color: #666;
        }
        
        .detail-value {
            color: #333;
            font-weight: 500;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #ea3835, #f89b46);
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            margin: 10px;
        }
        
        .btn-secondary {
            background: #6c757d;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            margin: 10px;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-header">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Subscription Activated!</h1>
            <p>Welcome to Anchor Dance & Fitness</p>
        </div>
        
        <div class="success-body">
            <h2>Thank You for Subscribing!</h2>
            <p>Your subscription has been successfully activated. You will receive a confirmation email shortly with all the details.</p>
            
            <?php if ($subscriptionData): ?>
            <div class="subscription-details">
                <h4 class="mb-3"><i class="fas fa-info-circle me-2"></i>Subscription Details</h4>
                <div class="detail-row">
                    <span class="detail-label">Class:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($sessionData->metadata->class_type ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Plan:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($sessionData->metadata->plan_type ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Billing Period:</span>
                    <span class="detail-value"><?php echo ucfirst($sessionData->metadata->billing_period ?? 'monthly'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Amount:</span>
                    <span class="detail-value">
                        <?php echo number_format($subscriptionData->items->data[0]->price->unit_amount / 100, 2); ?> 
                        <?php echo strtoupper($subscriptionData->currency); ?>
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Next Billing Date:</span>
                    <span class="detail-value"><?php echo date('F j, Y', $subscriptionData->current_period_end); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Status:</span>
                    <span class="detail-value">
                        <span class="badge bg-success">Active</span>
                    </span>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="alert alert-info">
                <i class="fas fa-envelope me-2"></i>
                <strong>What's Next?</strong> Check your email for:
                <ul class="mb-0 mt-2">
                    <li>Class schedule and access details</li>
                    <li>Payment receipt</li>
                    <li>Subscription management link</li>
                </ul>
            </div>
            
            <div class="text-center mt-4">
                <a href="subscription-payment.html" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Subscribe to Another Class
                </a>
                <a href="mailto:info@anchorsports.se" class="btn btn-secondary">
                    <i class="fas fa-envelope me-2"></i>Contact Us
                </a>
            </div>
        </div>
    </div>
</body>
</html>

