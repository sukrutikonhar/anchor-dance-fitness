<?php
/**
 * Create Stripe Subscription
 * Handles subscription creation for Anchor Dance & Fitness
 */

require_once 'vendor/autoload.php';
require_once 'config.php';
require_once 'database.php';

// Set Stripe API key
\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

header('Content-Type: application/json');

try {
    // Get the request body
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    // Validate required fields
    if (!isset($data['package_id']) || !isset($data['customer_email']) || !isset($data['customer_name'])) {
        throw new Exception('Missing required fields');
    }

    // Get package details from database
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM subscription_packages WHERE id = :package_id AND is_active = 1");
    $stmt->execute([':package_id' => $data['package_id']]);
    $package = $stmt->fetch();
    
    if (!$package) {
        throw new Exception('Invalid package selected');
    }

    // Use package price as final amount (no additional VAT)
    $totalAmount = $package['price'];

    // Determine billing interval for Stripe
    $interval = 'month';
    $intervalCount = 1;
    
    switch ($package['billing_period']) {
        case 'monthly':
            $interval = 'month';
            $intervalCount = 1;
            break;
        case 'quarterly':
            $interval = 'month';
            $intervalCount = 3;
            break;
        case 'half_yearly':
            $interval = 'month';
            $intervalCount = 6;
            break;
    }

    // Create or get Stripe customer
    $customerData = [
        'email' => $data['customer_email'],
        'name' => $data['customer_name'],
        'metadata' => [
            'phone' => $data['customer_phone'] ?? '',
        ]
    ];

    // Check if customer exists
    $customers = \Stripe\Customer::all([
        'email' => $data['customer_email'],
        'limit' => 1
    ]);

    if (count($customers->data) > 0) {
        $customer = $customers->data[0];
    } else {
        $customer = \Stripe\Customer::create($customerData);
    }

    // Create or get Stripe Product and Price
    $productName = "{$package['class_type']} - {$package['plan_type']} ({$package['billing_period']})";
    
    // Check if we have stored Stripe IDs
    if (empty($package['stripe_product_id']) || empty($package['stripe_price_id'])) {
        // Create Stripe Product
        $product = \Stripe\Product::create([
            'name' => $productName,
            'description' => "Dance & Fitness Subscription - {$package['classes_per_week']} class(es) per week",
            'metadata' => [
                'class_type' => $package['class_type'],
                'plan_type' => $package['plan_type'],
                'billing_period' => $package['billing_period'],
                'package_id' => $package['id']
            ]
        ]);

        // Create Stripe Price (recurring)
        $price = \Stripe\Price::create([
            'product' => $product->id,
            'unit_amount' => round($totalAmount * 100), // Amount in öre (SEK cents)
            'currency' => strtolower($package['currency']),
            'recurring' => [
                'interval' => $interval,
                'interval_count' => $intervalCount,
            ],
            'metadata' => [
                'package_id' => $package['id'],
                'total_amount' => $totalAmount
            ]
        ]);

        // Save Stripe IDs to database
        $updateStmt = $conn->prepare("UPDATE subscription_packages SET stripe_product_id = :product_id, stripe_price_id = :price_id WHERE id = :package_id");
        $updateStmt->execute([
            ':product_id' => $product->id,
            ':price_id' => $price->id,
            ':package_id' => $package['id']
        ]);

        $stripePriceId = $price->id;
    } else {
        $stripePriceId = $package['stripe_price_id'];
    }

    // Create Stripe Checkout Session for Subscription
    $session = \Stripe\Checkout\Session::create([
        'customer' => $customer->id,
        'payment_method_types' => ['card'],
        'line_items' => [[
            'price' => $stripePriceId,
            'quantity' => 1,
        ]],
        'mode' => 'subscription',
        'allow_promotion_codes'=> true,
        'success_url' => WEBSITE_URL . '/subscription-success.php?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => WEBSITE_URL . '/subscription-cancelled.php?session_id={CHECKOUT_SESSION_ID}',
        'metadata' => [
            'package_id' => $package['id'],
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'] ?? '',
            'class_type' => $package['class_type'],
            'plan_type' => $package['plan_type'],
            'billing_period' => $package['billing_period'],
        ],
        'subscription_data' => [
            'metadata' => [
                'package_id' => $package['id'],
                'class_type' => $package['class_type'],
                'plan_type' => $package['plan_type'],
                'billing_period' => $package['billing_period'],
            ],
        ],
    ]);

    // Log subscription attempt to database
    $logStmt = $conn->prepare("
        INSERT INTO payment_logs (stripe_session_id, event_type, event_data) 
        VALUES (:session_id, :event_type, :event_data)
    ");
    $logStmt->execute([
        ':session_id' => $session->id,
        ':event_type' => 'subscription_session_created',
        ':event_data' => json_encode([
            'package_id' => $package['id'],
            'customer_email' => $data['customer_email'],
            'amount' => $totalAmount,
            'billing_period' => $package['billing_period']
        ])
    ]);

    // Return the session ID
    echo json_encode([
        'success' => true,
        'session_id' => $session->id,
        'package_details' => [
            'class_type' => $package['class_type'],
            'plan_type' => $package['plan_type'],
            'billing_period' => $package['billing_period'],
            'amount' => $totalAmount,
            'currency' => $package['currency']
        ]
    ]);

} catch (Exception $e) {
    error_log("Subscription creation error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>

