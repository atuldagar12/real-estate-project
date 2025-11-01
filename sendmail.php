<?php
// Enable error reporting for debugging (disable in production)
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

// Start session for logging (optional, can be removed if not needed)
session_start();

// Include PHPMailer
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Initialize response array
$response = ['status' => 'error', 'message' => 'An error occurred.'];

// Log received POST data for debugging
error_log("Received POST data: " . print_r($_POST, true), 3, 'email_errors.log');

// Check if the request is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $name = filter_var($_POST['name'] ?? '', FILTER_SANITIZE_STRING);
    $country_code = filter_var($_POST['country_code'] ?? '', FILTER_SANITIZE_STRING);
    $mobile = filter_var($_POST['mobile'] ?? '', FILTER_SANITIZE_STRING);
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $honeypot = filter_var($_POST['honeypot'] ?? '', FILTER_SANITIZE_STRING);
    $agree = isset($_POST['agree']) ? 'Yes' : 'No';
    $project_name = filter_var($_POST['project_name'] ?? '', FILTER_SANITIZE_STRING);
    $tracking = filter_var($_POST['tracking'] ?? '', FILTER_SANITIZE_STRING);
    $userid = filter_var($_POST['userid'] ?? '', FILTER_SANITIZE_STRING);
    $source = filter_var($_POST['source'] ?? '', FILTER_SANITIZE_STRING);
    $sub_source = filter_var($_POST['sub_source'] ?? '', FILTER_SANITIZE_STRING);
    $campaign_name = filter_var($_POST['campaign_name'] ?? '', FILTER_SANITIZE_STRING);

    // Validate required fields
    if (empty($name) || empty($country_code) || empty($mobile) || $agree !== 'Yes') {
        $response['message'] = 'Please fill all required fields.';
        error_log("Validation failed: Missing required fields (name, country_code, mobile, or agree)", 3, 'email_errors.log');
        echo json_encode($response);
        exit;
    }

    // Validate honeypot (should be empty)
    if (!empty($honeypot)) {
        $response['message'] = 'Spam detected.';
        error_log("Validation failed: Spam detected (honeypot filled)", 3, 'email_errors.log');
        echo json_encode($response);
        exit;
    }

    // Validate email (if provided)
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Invalid email address.';
        error_log("Validation failed: Invalid email address ($email)", 3, 'email_errors.log');
        echo json_encode($response);
        exit;
    }

    // Validate phone number based on country code
    $phoneRegex = $country_code === '+91' ? '/^\d{10}$/' : ($country_code === '+1' ? '/^\d{10}$/' : ($country_code === '+971' ? '/^\d{9}$/' : '/^\d{10,12}$/'));
    if (!preg_match($phoneRegex, $mobile)) {
        $response['message'] = 'Invalid phone number for selected country code.';
        error_log("Validation failed: Invalid phone number ($mobile) for country code ($country_code)", 3, 'email_errors.log');
        echo json_encode($response);
        exit;
    }

    // Configure PHPMailer
    $mail = new PHPMailer(true);
    try {
        // Hostinger SMTP settings
        $mail->SMTPDebug = 0; // Set to 0 in production
        $mail->isSMTP();
        $mail->Host = 'smtp.hostinger.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'talk@digitaldriver.in';
        $mail->Password = 'Ddriver@123'; // Replace with your actual Hostinger email password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Recipients
        $mail->setFrom('talk@digitaldriver.in', 'VTP Monarque Contact');
        $mail->addAddress('talk@digitaldriver.in'); // Recipient email
        if (!empty($email)) {
            $mail->addReplyTo($email, $name);
        }

        // Content
        $mail->CharSet = 'UTF-8';
        $mail->isHTML(true);
        $mail->Subject = 'New Form Submission - VTP Monarque Hinjewadi Ph-1 Pune';
        $mail->Body = "
            <h2>New Form Submission</h2>
            <p><strong>Name:</strong> $name</p>
            <p><strong>Phone:</strong> $country_code $mobile</p>
            <p><strong>Email:</strong> " . ($email ?: 'Not provided') . "</p>
            <p><strong>Project Name:</strong> $project_name</p>
            <p><strong>Tracking:</strong> $tracking</p>
            <p><strong>User ID:</strong> $userid</p>
            <p><strong>Source:</strong> $source</p>
            <p><strong>Sub Source:</strong> $sub_source</p>
            <p><strong>Campaign Name:</strong> $campaign_name</p>
            <p><strong>Consent:</strong> $agree</p>
            <p><strong>Timestamp:</strong> " . date('Y-m-d H:i:s') . "</p>";
        $mail->AltBody = "Name: $name\nPhone: $country_code $mobile\nEmail: " . ($email ?: 'Not provided') . 
                         "\nProject Name: $project_name\nTracking: $tracking\nUser ID: $userid\nSource: $source\n" .
                         "Sub Source: $sub_source\nCampaign Name: $campaign_name\nConsent: $agree\nTimestamp: " . date('Y-m-d H:i:s');

        // Send email
        $mail->send();
        $response['status'] = 'success';
        $response['message'] = 'Form submitted successfully!';
        error_log("Email sent successfully for $name ($country_code $mobile)", 3, 'email_errors.log');
    } catch (Exception $e) {
        $response['message'] = 'Failed to send email: ' . $mail->ErrorInfo;
        error_log("Email sending failed: {$mail->ErrorInfo}", 3, 'email_errors.log');
    }
} else {
    $response['message'] = 'Invalid request method.';
    error_log("Invalid request method: {$_SERVER['REQUEST_METHOD']}", 3, 'email_errors.log');
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
exit;
?>