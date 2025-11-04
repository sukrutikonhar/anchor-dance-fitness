<?php
/**
 * Stripe Webhook Handler for Anchor Dance & Fitness
 * This handles Stripe events to keep payment status in sync
 */

require_once 'vendor/autoload.php';
require_once 'config.php';
require_once 'database.php';

// Set your Stripe secret key
\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

// Get the webhook endpoint secret from config
$endpoint_secret = STRIPE_WEBHOOK_SECRET;

// Get the request body
$payload = @file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
$event = null;

try {
    // Verify the webhook signature
    $event = \Stripe\Webhook::constructEvent(
        $payload, $sig_header, $endpoint_secret
    );
} catch(\UnexpectedValueException $e) {
    // Invalid payload
    http_response_code(400);
    exit();
} catch(\Stripe\Exception\SignatureVerificationException $e) {
    // Invalid signature
    http_response_code(400);
    exit();
}

// Handle the event
$db = new Database();

switch ($event->type) {
    case 'checkout.session.completed':
        $session = $event->data->object;
        
        // Update payment status to paid
        $db->updatePaymentStatus(
            $session->id, 
            'paid', 
            $session->payment_intent,
            'card'
        );
        
        // Log the event
        $db->logPaymentEvent($session->id, 'checkout_session_completed', [
            'payment_intent' => $session->payment_intent,
            'amount_total' => $session->amount_total,
            'currency' => $session->currency
        ]);
        
        error_log("Checkout session completed: " . $session->id);
        break;
        
    case 'payment_intent.succeeded':
        $payment_intent = $event->data->object;
        
        // Find the payment by payment intent ID
        $conn = $db->getConnection();
        $stmt = $conn->prepare("SELECT * FROM payments WHERE stripe_payment_intent_id = ?");
        $stmt->execute([$payment_intent->id]);
        $payment = $stmt->fetch();
        
        if ($payment) {
            $db->updatePaymentStatus($payment['stripe_session_id'], 'paid', $payment_intent->id, 'card');
            $db->logPaymentEvent($payment['stripe_session_id'], 'payment_intent_succeeded', [
                'payment_intent' => $payment_intent->id,
                'amount' => $payment_intent->amount,
                'currency' => $payment_intent->currency
            ]);
        }
        
        error_log("Payment intent succeeded: " . $payment_intent->id);
        break;
        
    case 'payment_intent.payment_failed':
        $payment_intent = $event->data->object;
        
        // Find the payment by payment intent ID
        $conn = $db->getConnection();
        $stmt = $conn->prepare("SELECT * FROM payments WHERE stripe_payment_intent_id = ?");
        $stmt->execute([$payment_intent->id]);
        $payment = $stmt->fetch();
        
        if ($payment) {
            $db->updatePaymentStatus($payment['stripe_session_id'], 'failed');
            $db->logPaymentEvent($payment['stripe_session_id'], 'payment_intent_failed', [
                'payment_intent' => $payment_intent->id,
                'last_payment_error' => $payment_intent->last_payment_error
            ]);
        }
        
        error_log("Payment intent failed: " . $payment_intent->id);
        break;
        
    case 'checkout.session.expired':
        $session = $event->data->object;
        
        // Update payment status to cancelled
        $db->updatePaymentStatus($session->id, 'cancelled');
        $db->logPaymentEvent($session->id, 'checkout_session_expired', []);
        
        error_log("Checkout session expired: " . $session->id);
        break;
        
    // ========== SUBSCRIPTION EVENTS ==========
    
    case 'customer.subscription.created':
        $subscription = $event->data->object;
        handleSubscriptionCreated($db, $subscription);
        break;
        
    case 'customer.subscription.updated':
        $subscription = $event->data->object;
        handleSubscriptionUpdated($db, $subscription);
        break;
        
    case 'customer.subscription.deleted':
        $subscription = $event->data->object;
        handleSubscriptionDeleted($db, $subscription);
        break;
        
    case 'invoice.paid':
        $invoice = $event->data->object;
        handleInvoicePaid($db, $invoice);
        break;
        
    case 'invoice.payment_failed':
        $invoice = $event->data->object;
        handleInvoicePaymentFailed($db, $invoice);
        break;
        
    default:
        // Unexpected event type
        error_log("Unhandled event type: " . $event->type);
}

// ========== SUBSCRIPTION HANDLER FUNCTIONS ==========

function handleSubscriptionCreated($db, $subscription) {
    try {
        $conn = $db->getConnection();
        
        // Check if subscription already exists
        $stmt = $conn->prepare("SELECT id FROM subscriptions WHERE stripe_subscription_id = :sub_id");
        $stmt->execute([':sub_id' => $subscription->id]);
        
        if ($stmt->fetch()) {
            error_log("Subscription already exists: " . $subscription->id);
            return;
        }
        
        // Get package_id from metadata
        $packageId = $subscription->metadata->package_id ?? null;
        
        if (!$packageId) {
            error_log("No package_id in subscription metadata");
            return;
        }
        
        // Get customer details from Stripe
        try {
            $customer = \Stripe\Customer::retrieve($subscription->customer);
            $customerEmail = $customer->email ?? '';
            $customerName = $customer->name ?? '';
            $customerPhone = $customer->metadata->phone ?? '';
        } catch (Exception $e) {
            $customerEmail = '';
            $customerName = '';
            $customerPhone = '';
            error_log("Could not retrieve customer: " . $e->getMessage());
        }
        
        // Determine billing period from metadata
        $billingPeriod = $subscription->metadata->billing_period ?? 'monthly';
        
        // Insert subscription
        $insertStmt = $conn->prepare("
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
        
        $insertStmt->execute([
            ':stripe_subscription_id' => $subscription->id,
            ':stripe_customer_id' => $subscription->customer,
            ':customer_name' => $customerName,
            ':customer_email' => $customerEmail,
            ':customer_phone' => $customerPhone,
            ':package_id' => $packageId,
            ':class_type' => $subscription->metadata->class_type ?? '',
            ':plan_type' => $subscription->metadata->plan_type ?? '',
            ':billing_period' => $billingPeriod,
            ':amount' => $subscription->items->data[0]->price->unit_amount / 100,
            ':currency' => strtoupper($subscription->currency),
            ':status' => $subscription->status,
            ':current_period_start' => date('Y-m-d H:i:s', $subscription->current_period_start),
            ':current_period_end' => date('Y-m-d H:i:s', $subscription->current_period_end)
        ]);
        
        error_log("Subscription created: " . $subscription->id);
        
    } catch (Exception $e) {
        error_log("Error handling subscription created: " . $e->getMessage());
    }
}

function handleSubscriptionUpdated($db, $subscription) {
    try {
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("
            UPDATE subscriptions SET
                status = :status,
                current_period_start = :current_period_start,
                current_period_end = :current_period_end,
                cancel_at_period_end = :cancel_at_period_end,
                canceled_at = :canceled_at
            WHERE stripe_subscription_id = :stripe_subscription_id
        ");
        
        $stmt->execute([
            ':status' => $subscription->status,
            ':current_period_start' => date('Y-m-d H:i:s', $subscription->current_period_start),
            ':current_period_end' => date('Y-m-d H:i:s', $subscription->current_period_end),
            ':cancel_at_period_end' => $subscription->cancel_at_period_end ? 1 : 0,
            ':canceled_at' => $subscription->canceled_at ? date('Y-m-d H:i:s', $subscription->canceled_at) : null,
            ':stripe_subscription_id' => $subscription->id
        ]);
        
        error_log("Subscription updated: " . $subscription->id);
        
    } catch (Exception $e) {
        error_log("Error handling subscription updated: " . $e->getMessage());
    }
}

function handleSubscriptionDeleted($db, $subscription) {
    try {
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("
            UPDATE subscriptions SET
                status = 'canceled',
                canceled_at = NOW()
            WHERE stripe_subscription_id = :stripe_subscription_id
        ");
        
        $stmt->execute([':stripe_subscription_id' => $subscription->id]);
        
        error_log("Subscription deleted: " . $subscription->id);
        
    } catch (Exception $e) {
        error_log("Error handling subscription deleted: " . $e->getMessage());
    }
}

function handleInvoicePaid($db, $invoice) {
    try {
        if (!$invoice->subscription) {
            return; // Not a subscription invoice
        }
        
        $conn = $db->getConnection();
        
        // Get subscription ID from database
        $stmt = $conn->prepare("SELECT id FROM subscriptions WHERE stripe_subscription_id = :sub_id");
        $stmt->execute([':sub_id' => $invoice->subscription]);
        $subscription = $stmt->fetch();
        
        if (!$subscription) {
            error_log("Subscription not found for invoice: " . $invoice->id);
            return;
        }
        
        // Log payment
        $insertStmt = $conn->prepare("
            INSERT INTO subscription_payments (
                subscription_id,
                stripe_invoice_id,
                stripe_payment_intent_id,
                amount,
                currency,
                status,
                billing_period_start,
                billing_period_end,
                paid_at
            ) VALUES (
                :subscription_id,
                :stripe_invoice_id,
                :stripe_payment_intent_id,
                :amount,
                :currency,
                :status,
                :billing_period_start,
                :billing_period_end,
                :paid_at
            )
        ");
        
        $insertStmt->execute([
            ':subscription_id' => $subscription['id'],
            ':stripe_invoice_id' => $invoice->id,
            ':stripe_payment_intent_id' => $invoice->payment_intent,
            ':amount' => $invoice->amount_paid / 100,
            ':currency' => strtoupper($invoice->currency),
            ':status' => 'paid',
            ':billing_period_start' => date('Y-m-d H:i:s', $invoice->period_start),
            ':billing_period_end' => date('Y-m-d H:i:s', $invoice->period_end),
            ':paid_at' => date('Y-m-d H:i:s', $invoice->status_transitions->paid_at)
        ]);
        
        error_log("Invoice paid: " . $invoice->id);
        
    } catch (Exception $e) {
        error_log("Error handling invoice paid: " . $e->getMessage());
    }
}

function handleInvoicePaymentFailed($db, $invoice) {
    try {
        if (!$invoice->subscription) {
            return;
        }
        
        $conn = $db->getConnection();
        
        // Update subscription status
        $stmt = $conn->prepare("
            UPDATE subscriptions SET
                status = 'past_due'
            WHERE stripe_subscription_id = :stripe_subscription_id
        ");
        
        $stmt->execute([':stripe_subscription_id' => $invoice->subscription]);
        
        error_log("Invoice payment failed: " . $invoice->id);
        
    } catch (Exception $e) {
        error_log("Error handling invoice payment failed: " . $e->getMessage());
    }
}

http_response_code(200);
echo json_encode(['received' => true]);
?>
