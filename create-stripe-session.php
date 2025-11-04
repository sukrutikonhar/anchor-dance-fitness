<?php
/**
 * Create Stripe Checkout Session
 * Handles payment session creation for Anchor Dance & Fitness
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set content type
header('Content-Type: application/json');

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    // Include configuration
    require_once 'config.php';
    
    // Initialize Stripe (if not using autoloader)
    if (!class_exists('Stripe\Stripe')) {
        // Simple Stripe initialization without Composer
        // You can use cURL instead of Stripe PHP SDK
        $stripe_secret_key = STRIPE_SECRET_KEY;
    }
    
    // Get request data
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception('Invalid JSON data');
    }
    
    // Validate required fields
    $required_fields = ['amount', 'currency', 'customer_email', 'customer_name', 'class_type'];
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }
    
    // Use amount as final price (no additional VAT)
    $totalAmount = $data['amount'] / 100; // Convert from paise to rupees
    $totalAmountInPaise = $data['amount']; // Amount in paise
    
    // Prepare session data
    $session_data = [
        'payment_method_types' => ['card'],
        'line_items' => [[
            'price_data' => [
                'currency' => $data['currency'],
                'product_data' => [
                    'name' => $data['class_type'],
                    'description' => 'Dance & Fitness Class Registration',
                    'images' => [], // You can add class images here
                ],
                'unit_amount' => $totalAmountInPaise, // Final amount in paise
            ],
            'quantity' => 1,
        ]],
        'mode' => 'payment',
        'success_url' => WEBSITE_URL . 'payment-success.php?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => WEBSITE_URL . 'payment-cancelled.php',
        'customer_email' => $data['customer_email'],
        'metadata' => [
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'] ?? '',
            'class_type' => $data['class_type'],
            'class_value' => $data['class_value'] ?? '',
            'total_amount' => $totalAmount,
        ],
        'billing_address_collection' => 'auto',
        'shipping_address_collection' => [
            'allowed_countries' => ['IN'], // India only
        ],
        'payment_intent_data' => [
            'metadata' => [
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'] ?? '',
                'class_type' => $data['class_type'],
                'class_value' => $data['class_value'] ?? '',
            ],
        ],
    ];
    
    // Create Stripe session using cURL (alternative to PHP SDK)
    $session = createStripeSession($session_data, $stripe_secret_key);
    
    if (!$session || !isset($session['id'])) {
        throw new Exception('Failed to create Stripe session');
    }
    
    // Log payment attempt to database (optional)
    logPaymentAttempt($data, $session['id']);
    
    // Return success response
    echo json_encode([
        'success' => true,
        'session_id' => $session['id'],
        'url' => $session['url'] ?? null
    ]);
    
} catch (Exception $e) {
    error_log("Stripe session creation error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}

/**
 * Create Stripe session using cURL
 */
function createStripeSession($session_data, $secret_key) {
    $ch = curl_init();
    
    curl_setopt_array($ch, [
        CURLOPT_URL => 'https://api.stripe.com/v1/checkout/sessions',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($session_data),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $secret_key,
            'Content-Type: application/x-www-form-urlencoded',
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    
    curl_close($ch);
    
    if ($curl_error) {
        throw new Exception("cURL error: $curl_error");
    }
    
    if ($http_code !== 200) {
        $error_data = json_decode($response, true);
        $error_message = $error_data['error']['message'] ?? 'Unknown Stripe API error';
        throw new Exception("Stripe API error ($http_code): $error_message");
    }
    
    return json_decode($response, true);
}

/**
 * Log payment attempt to database
 */
function logPaymentAttempt($data, $session_id) {
    try {
        // Include database configuration
        require_once 'config.php';
        
        // Create database connection
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        
        // Insert payment record
        $sql = "INSERT INTO payments (
            stripe_session_id, customer_name, customer_email, customer_phone,
            class_type, class_value, amount, vat_amount, total_amount, currency, payment_status
        ) VALUES (
            :session_id, :customer_name, :customer_email, :customer_phone,
            :class_type, :class_value, :amount, :vat_amount, :total_amount, :currency, 'pending'
        )";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':session_id' => $session_id,
            ':customer_name' => $data['customer_name'],
            ':customer_email' => $data['customer_email'],
            ':customer_phone' => $data['customer_phone'] ?? null,
            ':class_type' => $data['class_type'],
            ':class_value' => $data['class_value'] ?? '',
            ':amount' => ($data['class_price'] ?? 0),
            ':vat_amount' => ($data['vat_amount'] ?? 0),
            ':total_amount' => ($data['total_amount'] ?? 0),
            ':currency' => $data['currency'] ?? 'INR',
        ]);
        
        error_log("Payment attempt logged successfully for session: $session_id");
        
    } catch (Exception $e) {
        error_log("Database logging error: " . $e->getMessage());
        // Don't throw error here as payment session was created successfully
    }
}

/**
 * Send email notification (optional)
 */
function sendEmailNotification($data, $session_id) {
    try {
        $to = $data['customer_email'];
        $subject = 'Payment Confirmation - Anchor Dance & Fitness';
        
        $message = "
        <html>
        <head>
            <title>Payment Confirmation</title>
        </head>
        <body>
            <h2>Payment Confirmation</h2>
            <p>Dear " . htmlspecialchars($data['customer_name']) . ",</p>
            <p>Thank you for registering for <strong>" . htmlspecialchars($data['class_type']) . "</strong>.</p>
            <p>Your payment session has been created successfully.</p>
            <p>Session ID: $session_id</p>
            <p>Total Amount: ₹" . number_format($data['total_amount'], 2) . "</p>
            <p>Best regards,<br>Anchor Dance & Fitness Team</p>
        </body>
        </html>
        ";
        
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: Anchor Dance & Fitness <info@anchorsports.se>',
        ];
        
        mail($to, $subject, $message, implode("\r\n", $headers));
        
    } catch (Exception $e) {
        error_log("Email notification error: " . $e->getMessage());
    }
}
?>
