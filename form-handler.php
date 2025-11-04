<?php
// ===== ANCHOR DANCE & FITNESS - FORM HANDLER =====
// Handles contact form submissions and sends emails

// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set content type
header('Content-Type: application/json');

// Check if form was submitted via POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Function to sanitize input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Function to validate phone number
function validatePhone($phone) {
    $phone = preg_replace('/[^0-9+\-\(\)\s]/', '', $phone);
    return strlen($phone) >= 10;
}

// Get form data - Support both contact form and modal form formats
$name = sanitizeInput($_POST['name'] ?? '');
$firstName = sanitizeInput($_POST['firstName'] ?? '');
$lastName = sanitizeInput($_POST['lastName'] ?? '');
$email = sanitizeInput($_POST['email'] ?? '');
$phone = sanitizeInput($_POST['phone'] ?? '');
$subject = sanitizeInput($_POST['subject'] ?? '');
$interest = sanitizeInput($_POST['interest'] ?? '');
$classType = sanitizeInput($_POST['classType'] ?? '');
$location = sanitizeInput($_POST['location'] ?? '');
$message = sanitizeInput($_POST['message'] ?? '');
$newsletter = isset($_POST['newsletter']) ? 'Yes' : 'No';
$consent = sanitizeInput($_POST['consent'] ?? '');

// Handle different form formats
if (!empty($name) && empty($firstName) && empty($lastName)) {
    // Modal form format - split full name
    $nameParts = explode(' ', $name, 2);
    $firstName = $nameParts[0];
    $lastName = isset($nameParts[1]) ? $nameParts[1] : '';
}

// Use interest as subject if subject is empty (modal form)
if (empty($subject) && !empty($interest)) {
    $subject = ucfirst($interest);
}

// Validation
$errors = [];

if (empty($firstName) || strlen($firstName) < 2) {
    $errors[] = 'First name is required and must be at least 2 characters long.';
}

if (empty($lastName) || strlen($lastName) < 2) {
    $errors[] = 'Last name is required and must be at least 2 characters long.';
}

if (empty($email) || !validateEmail($email)) {
    $errors[] = 'Please enter a valid email address.';
}

if (!empty($phone) && !validatePhone($phone)) {
    $errors[] = 'Please enter a valid phone number.';
}

if (empty($subject)) {
    $errors[] = 'Please select a subject.';
}

if (empty($message) || strlen($message) < 10) {
    $errors[] = 'Message is required and must be at least 10 characters long.';
}

// If there are validation errors, return them
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// Email configuration - Multiple recipients
$recipients = [
    'sukruti.konhar@acumant.com',       // Primary business email
    'info@anchordance.com',             // Class inquiries
    'support@anchordance.com',          // General support
    'info@anchorsports.se'              // Additional contact
];
$from = $email;
$replyTo = $email;
$subjectLine = 'New Contact Form Submission: ' . $subject;

// Email content
$emailBody = "
<html>
<head>
    <title>New Contact Form Submission</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #eb3434 0%, #f74b96 100%); color: white; padding: 20px; text-align: center; }
        .content { background: #f9f9f9; padding: 20px; }
        .field { margin-bottom: 15px; }
        .label { font-weight: bold; color: #eb3434; }
        .value { margin-top: 5px; }
        .footer { background: #333; color: white; padding: 15px; text-align: center; font-size: 12px; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h2>New Contact Form Submission</h2>
            <p>Anchor Dance & Fitness Website</p>
        </div>
        <div class='content'>
            <div class='field'>
                <div class='label'>Name:</div>
                <div class='value'>{$firstName} {$lastName}</div>
            </div>
            <div class='field'>
                <div class='label'>Email:</div>
                <div class='value'>{$email}</div>
            </div>
            <div class='field'>
                <div class='label'>Phone:</div>
                <div class='value'>" . ($phone ?: 'Not provided') . "</div>
            </div>
            <div class='field'>
                <div class='label'>Subject:</div>
                <div class='value'>{$subject}</div>
            </div>" . 
            (!empty($location) ? "
            <div class='field'>
                <div class='label'>Location:</div>
                <div class='value'>{$location}</div>
            </div>" : "") .
            (!empty($interest) ? "
            <div class='field'>
                <div class='label'>Area of Interest:</div>
                <div class='value'>{$interest}</div>
            </div>" : "") .
            (!empty($classType) ? "
            <div class='field'>
                <div class='label'>Class Type:</div>
                <div class='value'>{$classType}</div>
            </div>" : "") . "
            <div class='field'>
                <div class='label'>Newsletter Subscription:</div>
                <div class='value'>{$newsletter}</div>
            </div>" .
            (!empty($consent) ? "
            <div class='field'>
                <div class='label'>GDPR Consent:</div>
                <div class='value'>{$consent}</div>
            </div>" : "") . "
            <div class='field'>
                <div class='label'>Message:</div>
                <div class='value'>" . nl2br($message ?: 'No message provided') . "</div>
            </div>
        </div>
        <div class='footer'>
            <p>This email was sent from the Anchor Dance & Fitness contact form on " . date('Y-m-d H:i:s') . "</p>
        </div>
    </div>
</body>
</html>
";

 // Email headers
 $headers = [
     'MIME-Version: 1.0',
     'Content-type: text/html; charset=UTF-8',
     'From: Anchor Dance & Fitness <info@anchordance.com>',
     'Reply-To: ' . $replyTo,
     'X-Mailer: PHP/' . phpversion()
 ];

// Send email to multiple recipients
$mailSent = true; // Track overall success
$mailResults = [];
foreach ($recipients as $recipient) {
    $individualMailResult = mail($recipient, $subjectLine, $emailBody, implode("\r\n", $headers));
    $mailResults[$recipient] = $individualMailResult;
    if (!$individualMailResult) {
        $mailSent = false; // If any email fails, mark as failed
        error_log("Failed to send email to: " . $recipient);
    } else {
        error_log("Successfully sent email to: " . $recipient);
    }
}

// Auto-reply to customer
$customerSubject = 'Thank you for contacting Anchor Dance & Fitness!';
$customerBody = "
<html>
<head>
    <title>Thank You for Contacting Us</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #eb3434 0%, #f74b96 100%); color: white; padding: 20px; text-align: center; }
        .content { background: #f9f9f9; padding: 20px; }
        .footer { background: #333; color: white; padding: 15px; text-align: center; font-size: 12px; }
        .btn { display: inline-block; background: linear-gradient(135deg, #eb3434 0%, #f74b96 100%); color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h2>Thank You, {$firstName}!</h2>
            <p>We've received your message and will get back to you soon.</p>
        </div>
        <div class='content'>
            <p>Dear {$firstName},</p>
            <p>Thank you for reaching out to Anchor Dance & Fitness! We're excited to hear from you and will respond to your inquiry within 24 hours.</p>
            <p><strong>Your inquiry details:</strong></p>
            <ul>
                <li><strong>Subject:</strong> {$subject}</li>
                <li><strong>Submitted:</strong> " . date('F j, Y \a\t g:i A') . "</li>
            </ul>
            <p>While you wait, feel free to explore our website to learn more about our classes, instructors, and community.</p>
            <div style='text-align: center; margin: 30px 0;'>
                <a href='https://anchordancefitness.com' class='btn'>Visit Our Website</a>
                <a href='https://anchordancefitness.com/classes' class='btn'>View Classes</a>
            </div>
            <p>If you have any urgent questions, please don't hesitate to call us at (555) 123-4567.</p>
            <p>Best regards,<br>The Anchor Dance & Fitness Team</p>
        </div>
        <div class='footer'>
            <p>Anchor Dance & Fitness | 123 Dance Street, Anytown, State 12345 | (555) 123-4567</p>
        </div>
    </div>
</body>
</html>
";

 $customerHeaders = [
     'MIME-Version: 1.0',
     'Content-type: text/html; charset=UTF-8',
     'From: Anchor Dance & Fitness <info@anchordance.com>',
     'X-Mailer: PHP/' . phpversion()
 ];

// Send auto-reply to customer
mail($email, $customerSubject, $customerBody, implode("\r\n", $customerHeaders));

// Log the submission (optional)
$logEntry = date('Y-m-d H:i:s') . " - {$firstName} {$lastName} ({$email}) - {$subject}";
if (!empty($location)) $logEntry .= " - Location: {$location}";
if (!empty($interest)) $logEntry .= " - Interest: {$interest}";
if (!empty($classType)) $logEntry .= " - Class: {$classType}";
$logEntry .= "\n";
file_put_contents('contact_submissions.log', $logEntry, FILE_APPEND | LOCK_EX);

// Return success response
if ($mailSent) {
    echo json_encode([
        'success' => true, 
        'message' => 'Thank you for your message! We will get back to you within 24 hours.'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'Sorry, there was an error sending your message. Please try again or call us directly.'
    ]);
}
?>
