<?php
/**
 * Export Payments to CSV
 * Simple CSV export for payment records
 */

session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    die('Unauthorized access');
}

require_once 'config.php';
require_once 'database.php';

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

$db = new Database();
$conn = $db->getConnection();

// Build query with filters
$where_clauses = [];
$params = [];

if ($status_filter !== 'all') {
    $where_clauses[] = "payment_status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($search)) {
    $where_clauses[] = "(customer_name LIKE :search OR customer_email LIKE :search OR customer_phone LIKE :search OR stripe_session_id LIKE :search)";
    $params[':search'] = "%$search%";
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Get payments
$sql = "SELECT * FROM payments $where_sql ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=payments_export_' . date('Y-m-d_H-i-s') . '.csv');

// Create file pointer
$output = fopen('php://output', 'w');

// Add BOM for UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Add headers
fputcsv($output, [
    'ID',
    'Session ID',
    'Payment Intent ID',
    'Customer Name',
    'Customer Email',
    'Customer Phone',
    'Class Type',
    'Class Value',
    'Base Amount',
    'VAT Amount',
    'Total Amount',
    'Currency',
    'Payment Status',
    'Payment Method',
    'Created At',
    'Updated At'
]);

// Add data rows
foreach ($payments as $payment) {
    fputcsv($output, [
        $payment['id'],
        $payment['stripe_session_id'],
        $payment['stripe_payment_intent_id'] ?? '',
        $payment['customer_name'],
        $payment['customer_email'],
        $payment['customer_phone'] ?? '',
        $payment['class_type'],
        $payment['class_value'],
        $payment['amount'],
        $payment['vat_amount'],
        $payment['total_amount'],
        $payment['currency'],
        $payment['payment_status'],
        $payment['payment_method'] ?? '',
        $payment['created_at'],
        $payment['updated_at']
    ]);
}

fclose($output);
exit;
?>

