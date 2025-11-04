<?php
require_once 'vendor/autoload.php';
require_once 'config.php';
require_once 'database.php';

// Set your Stripe secret key
\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

header('Content-Type: application/json');

try {
    // Get the request body
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    // Validate required fields
    if (!isset($data['amount']) || !isset($data['currency']) || !isset($data['customer_email'])) {
        throw new Exception('Missing required fields');
    }

    // Use amount as final price (no additional VAT)
    $totalAmount = $data['amount'] / 100; // Convert from paise to rupees
    $totalAmountInPaise = $data['amount']; // Amount in paise

    // Create a Stripe Checkout Session
    $session = \Stripe\Checkout\Session::create([
        'payment_method_types' => ['card'],
        'line_items' => [[
            'price_data' => [
                'currency' => $data['currency'],
                'product_data' => [
                    'name' => $data['class_type'],
                    'description' => 'Dance & Fitness Class Registration',
                ],
                'unit_amount' => $totalAmountInPaise, // Final amount in paise
            ],
            'quantity' => 1,
        ]],
        'mode' => 'payment',
        'allow_promotion_codes'=> true,
        'success_url' => WEBSITE_URL . '/payment-success.php?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => WEBSITE_URL . '/payment-failure.php?session_id={CHECKOUT_SESSION_ID}',
        'customer_email' => $data['customer_email'],
        'metadata' => [
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'class_type' => $data['class_type'],
            'class_value' => $data['class_value'],
        ],
    ]);

    // Log payment to database
    $db = new Database();
    $paymentData = [
        'session_id' => $session->id,
        'customer_name' => $data['customer_name'],
        'customer_email' => $data['customer_email'],
        'customer_phone' => $data['customer_phone'] ?? null,
        'packageType' => $data['packageType'],
        'class_type' => $data['class_type'],
        'class_value' => $data['class_value'],
        'amount' => $totalAmount,
        'vat_amount' => 0,
        'total_amount' => $totalAmount,
        'currency' => $data['currency'],
        'status' => 'pending'
    ];
    
    $paymentId = $db->logPayment($paymentData);
    
    // Log the session creation event
    $db->logPaymentEvent($session->id, 'session_created', $data, $paymentId);

    // Return the session ID
    echo json_encode(['client_secret' => $session->id]);

} catch (Exception $e) {
    error_log("Payment intent creation error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
