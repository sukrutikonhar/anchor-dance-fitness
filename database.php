<?php
/**
 * Database connection and utility class for Anchor Dance & Fitness
 */

class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $conn;

    public function __construct() {
        $this->host = DB_HOST;
        $this->db_name = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
    }

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $exception) {
            error_log("Connection error: " . $exception->getMessage());
            throw new Exception("Database connection failed");
        }

        return $this->conn;
    }

    /**
     * Log payment record to database
     */
    public function logPayment($data) {
        try {
            $conn = $this->getConnection();
            
            $sql = "INSERT INTO payments (
                stripe_session_id, customer_name, customer_email, customer_phone,packageType,
                class_type, class_value, amount, vat_amount, total_amount, currency, payment_status
            ) VALUES (
                :session_id, :customer_name, :customer_email, :customer_phone,:packageType,
                :class_type, :class_value, :amount, :vat_amount, :total_amount, :currency, :status
            )";
            
            $stmt = $conn->prepare($sql);
            $result = $stmt->execute([
                ':session_id' => $data['session_id'],
                ':customer_name' => $data['customer_name'],
                ':customer_email' => $data['customer_email'],
                ':customer_phone' => $data['customer_phone'] ?? null,
                ':packageType' => $data['packageType'],
                ':class_type' => $data['class_type'],
                ':class_value' => $data['class_value'],
                ':amount' => $data['amount'],
                ':vat_amount' => $data['vat_amount'],
                ':total_amount' => $data['total_amount'],
                ':currency' => $data['currency'] ?? 'INR',
                ':status' => $data['status'] ?? 'pending'
            ]);
            
            return $conn->lastInsertId();
        } catch(Exception $e) {
            error_log("Payment logging error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update payment status
     */
    public function updatePaymentStatus($session_id, $status, $payment_intent_id = null, $payment_method = null) {
        try {
            $conn = $this->getConnection();
            
            $sql = "UPDATE payments SET 
                payment_status = :status,
                stripe_payment_intent_id = :payment_intent_id,
                payment_method = :payment_method
                WHERE stripe_session_id = :session_id";
            
            $stmt = $conn->prepare($sql);
            return $stmt->execute([
                ':status' => $status,
                ':payment_intent_id' => $payment_intent_id,
                ':payment_method' => $payment_method,
                ':session_id' => $session_id
            ]);
        } catch(Exception $e) {
            error_log("Payment status update error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get payment by session ID
     */
    public function getPaymentBySessionId($session_id) {
        try {
            $conn = $this->getConnection();
            
            $sql = "SELECT * FROM payments WHERE stripe_session_id = :session_id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':session_id' => $session_id]);
            
            return $stmt->fetch();
        } catch(Exception $e) {
            error_log("Get payment error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Log payment event
     */
    public function logPaymentEvent($session_id, $event_type, $event_data, $payment_id = null) {
        try {
            $conn = $this->getConnection();
            
            $sql = "INSERT INTO payment_logs (payment_id, stripe_session_id, event_type, event_data) 
                    VALUES (:payment_id, :session_id, :event_type, :event_data)";
            
            $stmt = $conn->prepare($sql);
            return $stmt->execute([
                ':payment_id' => $payment_id,
                ':session_id' => $session_id,
                ':event_type' => $event_type,
                ':event_data' => json_encode($event_data)
            ]);
        } catch(Exception $e) {
            error_log("Payment event logging error: " . $e->getMessage());
            return false;
        }
    }
}
?>
