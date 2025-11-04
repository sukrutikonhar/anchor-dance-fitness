<?php
/**
 * Get Subscription Packages
 * Returns available subscription packages grouped by class type
 */

require_once 'config.php';
require_once 'database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get filter parameters
    $classType = $_GET['class_type'] ?? null;
    $billingPeriod = $_GET['billing_period'] ?? null;
    
    $where = ['is_active = 1'];
    $params = [];
    
    if ($classType) {
        $where[] = 'class_type = :class_type';
        $params[':class_type'] = $classType;
    }
    
    if ($billingPeriod) {
        $where[] = 'billing_period = :billing_period';
        $params[':billing_period'] = $billingPeriod;
    }
    
    $whereClause = implode(' AND ', $where);
    
    $stmt = $conn->prepare("
        SELECT 
            id,
            class_type,
            plan_type,
            billing_period,
            price,
            currency,
            classes_per_week,
            is_online
        FROM subscription_packages 
        WHERE {$whereClause}
        ORDER BY 
            FIELD(class_type, 'Yoga', 'Zumba', 'Bollywood', 'Kathak & Semi-Classical'),
            is_online DESC,
            classes_per_week,
            FIELD(billing_period, 'monthly', 'quarterly', 'half_yearly')
    ");
    
    $stmt->execute($params);
    $packages = $stmt->fetchAll();
    
    // Group packages by class type
    $groupedPackages = [];
    foreach ($packages as $package) {
        $classType = $package['class_type'];
        if (!isset($groupedPackages[$classType])) {
            $groupedPackages[$classType] = [];
        }
        
        // Use price as final amount (no additional VAT)
        $totalPrice = floatval($package['price']);
        
        $package['total_price'] = $totalPrice;
        
        $groupedPackages[$classType][] = $package;
    }
    
    echo json_encode([
        'success' => true,
        'packages' => $groupedPackages,
        'total_count' => count($packages)
    ]);
    
} catch (Exception $e) {
    error_log("Get packages error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch packages'
    ]);
}
?>

