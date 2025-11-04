<?php
/**
 * Database Setup Script for Subscription Tables
 * Run this file ONCE to create all subscription tables
 */

require_once 'config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Setup</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; }
        .success { color: #28a745; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px; margin: 10px 0; }
        .error { color: #dc3545; padding: 10px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 5px; margin: 10px 0; }
        .info { color: #0c5460; padding: 10px; background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 5px; margin: 10px 0; }
        .step { margin: 20px 0; padding: 15px; background: #f8f9fa; border-left: 4px solid #007bff; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Subscription Database Setup</h1>
        <div class="info">
            <strong>यह script चलाने से पहले:</strong><br>
            ✅ Config.php में database credentials सही हैं<br>
            ✅ Database "<?php echo DB_NAME; ?>" exist करता है<br>
            ✅ आपके पास database create/modify करने की permission है
        </div>

<?php

try {
    // Connect to database
    echo "<div class='step'><strong>Step 1:</strong> Connecting to database...</div>";
    
    $conn = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    echo "<div class='success'>✅ Database connected successfully!</div>";
    
    // Check if tables already exist
    echo "<div class='step'><strong>Step 2:</strong> Checking existing tables...</div>";
    
    $tables = ['subscription_packages', 'subscriptions', 'subscription_payments'];
    $existingTables = [];
    
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->rowCount() > 0) {
            $existingTables[] = $table;
        }
    }
    
    if (!empty($existingTables)) {
        echo "<div class='info'>⚠️ Following tables already exist: " . implode(', ', $existingTables) . "</div>";
        echo "<div class='info'>These tables will be skipped. If you want to recreate them, please drop them first.</div>";
    }
    
    // Create subscription_packages table
    if (!in_array('subscription_packages', $existingTables)) {
        echo "<div class='step'><strong>Step 3:</strong> Creating subscription_packages table...</div>";
        
        $sql = "CREATE TABLE `subscription_packages` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `class_type` varchar(100) NOT NULL COMMENT 'Yoga, Zumba, Bollywood, Kathak',
            `plan_type` varchar(100) NOT NULL COMMENT 'Online-weekly-one, In-Studio-weekly-three, etc',
            `billing_period` enum('monthly','quarterly','half_yearly') NOT NULL,
            `price` decimal(10,2) NOT NULL COMMENT 'Price in SEK',
            `currency` varchar(3) DEFAULT 'SEK',
            `stripe_price_id` varchar(255) DEFAULT NULL COMMENT 'Stripe Price ID for recurring billing',
            `stripe_product_id` varchar(255) DEFAULT NULL COMMENT 'Stripe Product ID',
            `classes_per_week` int(11) DEFAULT 1,
            `is_online` tinyint(1) DEFAULT 1,
            `is_active` tinyint(1) DEFAULT 1,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `class_type` (`class_type`),
            KEY `billing_period` (`billing_period`),
            KEY `is_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $conn->exec($sql);
        echo "<div class='success'>✅ subscription_packages table created!</div>";
    }
    
    // Create subscriptions table
    if (!in_array('subscriptions', $existingTables)) {
        echo "<div class='step'><strong>Step 4:</strong> Creating subscriptions table...</div>";
        
        $sql = "CREATE TABLE `subscriptions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `stripe_subscription_id` varchar(255) NOT NULL,
            `stripe_customer_id` varchar(255) NOT NULL,
            `customer_name` varchar(255) NOT NULL,
            `customer_email` varchar(255) NOT NULL,
            `customer_phone` varchar(20) DEFAULT NULL,
            `package_id` int(11) NOT NULL COMMENT 'References subscription_packages.id',
            `class_type` varchar(100) NOT NULL,
            `plan_type` varchar(100) NOT NULL,
            `billing_period` enum('monthly','quarterly','half_yearly') NOT NULL,
            `amount` decimal(10,2) NOT NULL COMMENT 'Subscription amount per billing period',
            `currency` varchar(3) DEFAULT 'SEK',
            `status` enum('active','past_due','canceled','incomplete','trialing','unpaid') DEFAULT 'incomplete',
            `current_period_start` datetime DEFAULT NULL,
            `current_period_end` datetime DEFAULT NULL,
            `cancel_at_period_end` tinyint(1) DEFAULT 0,
            `canceled_at` datetime DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `stripe_subscription_id` (`stripe_subscription_id`),
            KEY `stripe_customer_id` (`stripe_customer_id`),
            KEY `customer_email` (`customer_email`),
            KEY `status` (`status`),
            KEY `package_id` (`package_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $conn->exec($sql);
        echo "<div class='success'>✅ subscriptions table created!</div>";
    }
    
    // Create subscription_payments table
    if (!in_array('subscription_payments', $existingTables)) {
        echo "<div class='step'><strong>Step 5:</strong> Creating subscription_payments table...</div>";
        
        $sql = "CREATE TABLE `subscription_payments` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `subscription_id` int(11) NOT NULL,
            `stripe_invoice_id` varchar(255) DEFAULT NULL,
            `stripe_payment_intent_id` varchar(255) DEFAULT NULL,
            `amount` decimal(10,2) NOT NULL,
            `currency` varchar(3) DEFAULT 'SEK',
            `status` enum('paid','pending','failed','refunded') DEFAULT 'pending',
            `billing_period_start` datetime DEFAULT NULL,
            `billing_period_end` datetime DEFAULT NULL,
            `paid_at` datetime DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `subscription_id` (`subscription_id`),
            KEY `stripe_invoice_id` (`stripe_invoice_id`),
            KEY `status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $conn->exec($sql);
        echo "<div class='success'>✅ subscription_payments table created!</div>";
    }
    
    // Insert sample packages data
    echo "<div class='step'><strong>Step 6:</strong> Inserting subscription packages...</div>";
    
    $checkData = $conn->query("SELECT COUNT(*) as count FROM subscription_packages")->fetch();
    
    if ($checkData['count'] == 0) {
        // YOGA PACKAGES
        $packages = [
            // Yoga
            ['Yoga', 'Online - weekly one class', 'monthly', 200, 1, 1],
            ['Yoga', 'Online - weekly one class', 'quarterly', 550, 1, 1],
            ['Yoga', 'Online - weekly one class', 'half_yearly', 1050, 1, 1],
            ['Yoga', 'Online - weekly three classes', 'monthly', 500, 3, 1],
            ['Yoga', 'Online - weekly three classes', 'quarterly', 1350, 3, 1],
            ['Yoga', 'Online - weekly three classes', 'half_yearly', 2500, 3, 1],
            ['Yoga', 'In-Studio - weekly one class', 'monthly', 500, 1, 0],
            ['Yoga', 'In-Studio - weekly one class', 'quarterly', 1350, 1, 0],
            ['Yoga', 'In-Studio - weekly one class', 'half_yearly', 2500, 1, 0],
            ['Yoga', 'In-Studio - weekly three classes', 'monthly', 800, 3, 0],
            ['Yoga', 'In-Studio - weekly three classes', 'quarterly', 2250, 3, 0],
            ['Yoga', 'In-Studio - weekly three classes', 'half_yearly', 4000, 3, 0],
            
            // Zumba
            ['Zumba', 'Online - weekly one class', 'monthly', 200, 1, 1],
            ['Zumba', 'Online - weekly one class', 'quarterly', 550, 1, 1],
            ['Zumba', 'Online - weekly one class', 'half_yearly', 1050, 1, 1],
            ['Zumba', 'Online - weekly three classes', 'monthly', 500, 3, 1],
            ['Zumba', 'Online - weekly three classes', 'quarterly', 1350, 3, 1],
            ['Zumba', 'Online - weekly three classes', 'half_yearly', 2500, 3, 1],
            ['Zumba', 'In-Studio - weekly one class', 'monthly', 500, 1, 0],
            ['Zumba', 'In-Studio - weekly one class', 'quarterly', 1350, 1, 0],
            ['Zumba', 'In-Studio - weekly one class', 'half_yearly', 2500, 1, 0],
            ['Zumba', 'In-Studio - weekly three classes', 'monthly', 800, 3, 0],
            ['Zumba', 'In-Studio - weekly three classes', 'quarterly', 2250, 3, 0],
            ['Zumba', 'In-Studio - weekly three classes', 'half_yearly', 4000, 3, 0],
            
            // Bollywood
            ['Bollywood', 'Online - weekly one class', 'monthly', 200, 1, 1],
            ['Bollywood', 'Online - weekly one class', 'quarterly', 550, 1, 1],
            ['Bollywood', 'Online - weekly one class', 'half_yearly', 1050, 1, 1],
            ['Bollywood', 'In-Studio - weekly one class', 'monthly', 550, 1, 0],
            ['Bollywood', 'In-Studio - weekly one class', 'quarterly', 1500, 1, 0],
            ['Bollywood', 'In-Studio - weekly one class', 'half_yearly', 2800, 1, 0],
            
            // Kathak
            ['Kathak & Semi-Classical', 'Online - weekly one class', 'monthly', 200, 1, 1],
            ['Kathak & Semi-Classical', 'Online - weekly one class', 'quarterly', 550, 1, 1],
            ['Kathak & Semi-Classical', 'Online - weekly one class', 'half_yearly', 1050, 1, 1],
            ['Kathak & Semi-Classical', 'In-Studio - weekly one class', 'monthly', 550, 1, 0],
            ['Kathak & Semi-Classical', 'In-Studio - weekly one class', 'quarterly', 1500, 1, 0],
            ['Kathak & Semi-Classical', 'In-Studio - weekly one class', 'half_yearly', 2800, 1, 0],
        ];
        
        $stmt = $conn->prepare("INSERT INTO subscription_packages 
            (class_type, plan_type, billing_period, price, classes_per_week, is_online) 
            VALUES (?, ?, ?, ?, ?, ?)");
        
        $insertCount = 0;
        foreach ($packages as $package) {
            $stmt->execute($package);
            $insertCount++;
        }
        
        echo "<div class='success'>✅ Inserted $insertCount subscription packages!</div>";
    } else {
        echo "<div class='info'>ℹ️ Packages already exist. Skipping insert.</div>";
    }
    
    // Show summary
    echo "<div class='step'><strong>Summary:</strong></div>";
    
    $stats = $conn->query("SELECT COUNT(*) as total FROM subscription_packages")->fetch();
    echo "<div class='success'><strong>Total Subscription Packages:</strong> {$stats['total']}</div>";
    
    $byType = $conn->query("SELECT class_type, COUNT(*) as count FROM subscription_packages GROUP BY class_type")->fetchAll();
    echo "<div class='info'><strong>Packages by Class Type:</strong><br>";
    foreach ($byType as $row) {
        echo "• {$row['class_type']}: {$row['count']}<br>";
    }
    echo "</div>";
    
    echo "<div class='success' style='font-size: 18px; margin-top: 30px;'>
        <strong>🎉 Setup Complete!</strong><br><br>
        अब आप subscription payments accept कर सकते हैं!<br>
        Payment form को test करें: <a href='payment.html'>payment.html</a>
    </div>";
    
    echo "<div class='info' style='margin-top: 20px;'>
        <strong>⚠️ Important:</strong><br>
        1. इस file को delete कर दें या secure location पर move कर दें<br>
        2. Stripe webhook setup करना न भूलें<br>
        3. Config.php में webhook secret add करें
    </div>";
    
} catch (PDOException $e) {
    echo "<div class='error'><strong>❌ Database Error:</strong><br>" . $e->getMessage() . "</div>";
    echo "<div class='info'><strong>Debug Info:</strong><br>";
    echo "Host: " . DB_HOST . "<br>";
    echo "Database: " . DB_NAME . "<br>";
    echo "User: " . DB_USER . "<br>";
    echo "</div>";
} catch (Exception $e) {
    echo "<div class='error'><strong>❌ Error:</strong><br>" . $e->getMessage() . "</div>";
}

?>

    </div>
</body>
</html>

