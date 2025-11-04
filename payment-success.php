<?php
/**
 * Payment Success Page
 * Handles successful payment completion
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

$session_id = $_GET['session_id'] ?? '';

if (empty($session_id)) {
    header('Location: payment-cancelled.php');
    exit;
}

// Verify payment with Stripe
$payment_data = verifyPaymentWithStripe($session_id);

if (!$payment_data) {
    header('Location: payment-cancelled.php');
    exit;
}

// Update database with successful payment
updatePaymentStatus($session_id, 'paid', $payment_data);

// Send confirmation email
sendPaymentConfirmationEmail($payment_data);

/**
 * Verify payment with Stripe
 */
function verifyPaymentWithStripe($session_id) {
    try {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => "https://api.stripe.com/v1/checkout/sessions/$session_id",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . STRIPE_SECRET_KEY,
            ],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        
        curl_close($ch);
        
        if ($curl_error) {
            error_log("cURL error: $curl_error");
            return false;
        }
        
        if ($http_code !== 200) {
            error_log("Stripe API error: $http_code");
            return false;
        }
        
        $session = json_decode($response, true);
        
        if ($session['payment_status'] === 'paid') {
            return $session;
        }
        
        return false;
        
    } catch (Exception $e) {
        error_log("Payment verification error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update payment status in database
 */
function updatePaymentStatus($session_id, $status, $payment_data) {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        
        $sql = "UPDATE payments SET 
                payment_status = :status,
                stripe_payment_intent_id = :payment_intent_id,
                payment_method = 'card'
                WHERE stripe_session_id = :session_id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':status' => $status,
            ':payment_intent_id' => $payment_data['payment_intent'] ?? null,
            ':session_id' => $session_id
        ]);
        
        error_log("Payment status updated successfully for session: $session_id");
        
    } catch (Exception $e) {
        error_log("Database update error: " . $e->getMessage());
    }
}

/**
 * Send payment confirmation email
 */
function sendPaymentConfirmationEmail($payment_data) {
    try {
        $customer_email = $payment_data['customer_email'] ?? '';
        $customer_name = $payment_data['metadata']['customer_name'] ?? 'Customer';
        $class_type = $payment_data['metadata']['class_type'] ?? 'Class';
        $amount = $payment_data['amount_total'] / 100; // Convert from paise
        
        $subject = 'Payment Confirmation - Anchor Dance & Fitness';
        
        $message = "
        <html>
        <head>
            <title>Payment Confirmation</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #ea3835, #f89b46); color: white; padding: 20px; text-align: center; }
                .content { background: #f9f9f9; padding: 20px; }
                .footer { background: #333; color: white; padding: 15px; text-align: center; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Payment Confirmation</h2>
                    <p>Anchor Dance & Fitness</p>
                </div>
                <div class='content'>
                    <p>Dear " . htmlspecialchars($customer_name) . ",</p>
                    <p>Thank you for your payment! Your registration for <strong>" . htmlspecialchars($class_type) . "</strong> has been confirmed.</p>
                    
                    <div style='background: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>
                        <h4>Payment Details:</h4>
                        <p><strong>Class:</strong> " . htmlspecialchars($class_type) . "</p>
                        <p><strong>Amount Paid:</strong> SEK" . number_format($amount, 2) . "</p>
                        <p><strong>Date:</strong> " . date('F j, Y \a\t g:i A') . "</p>
                    </div>
                    
                    <p>You will receive a separate email with class schedule and location details shortly.</p>
                    <p>If you have any questions, please don't hesitate to contact us.</p>
                    <p>Best regards,<br>The Anchor Dance & Fitness Team</p>
                </div>
                <div class='footer'>
                    <p>Anchor Dance & Fitness | info@anchorsports.se</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: Anchor Dance & Fitness <info@anchorsports.se>',
            'X-Mailer: PHP/' . phpversion()
        ];
        
        mail($customer_email, $subject, $message, implode("\r\n", $headers));
        
    } catch (Exception $e) {
        error_log("Email notification error: " . $e->getMessage());
    }
}

// Extract data for display
$customer_name = $payment_data['metadata']['customer_name'] ?? 'Customer';
$customer_email = $payment_data['customer_email'] ?? '';
$class_type = $payment_data['metadata']['class_type'] ?? 'Class';
$amount = $payment_data['amount_total'] / 100; // Convert from paise
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - Anchor Dance & Fitness</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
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
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
            text-align: center;
        }
        
        .success-header {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 40px 30px;
        }
        
        .success-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        .success-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 700;
        }
        
        .success-header p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .success-body {
            padding: 40px 30px;
        }
        
        .payment-details {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 25px;
            margin: 25px 0;
            text-align: left;
        }
        
        .payment-details h3 {
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #e1e5e9;
        }
        
        .detail-row:last-child {
            border-bottom: none;
            font-weight: 700;
            color: #28a745;
            font-size: 18px;
        }
        
        .btn {
            display: inline-block;
            padding: 15px 30px;
            background: linear-gradient(135deg, #ea3835, #f89b46);
            color: white;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            margin: 10px;
            transition: all 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(234, 56, 53, 0.3);
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-header">
            <div class="success-icon">✅</div>
            <h1>Payment Successful!</h1>
            <p>Thank you for your registration</p>
        </div>
        
        <div class="success-body">
            <h2>Welcome to Anchor Dance & Fitness!</h2>
            
            <div class="payment-details">
                <h3>Registration Details</h3>
                <div class="detail-row">
                    <span>Name:</span>
                    <span><?php echo htmlspecialchars($customer_name); ?></span>
                </div>
                <div class="detail-row">
                    <span>Email:</span>
                    <span><?php echo htmlspecialchars($customer_email); ?></span>
                </div>
                <div class="detail-row">
                    <span>Class:</span>
                    <span><?php echo htmlspecialchars($class_type); ?></span>
                </div>
                <div class="detail-row">
                    <span>Amount Paid:</span>
                    <span>SEK<?php echo number_format($amount, 2); ?></span>
                </div>
            </div>
            
            <p style="color: #666; margin-bottom: 30px;">
                You will receive a confirmation email with class details and schedule information shortly.
            </p>
            
            <div>
                <a href="payment.html" class="btn">Book Another Class</a>
                <a href="mailto:info@anchorsports.se" class="btn btn-secondary">Contact Us</a>
            </div>
        </div>
    </div>
</body>
</html>