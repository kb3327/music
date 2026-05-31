<?php
// send_mail.php
// Make sure PHP has OpenSSL enabled for TLS (extension=openssl)

// Load Composer autoload (if you used composer)
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function respond($ok, $message) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        // AJAX request -> JSON
        header('Content-Type: application/json');
        echo json_encode(['success' => $ok, 'message' => $message]);
    } else {
        // Normal form submit -> redirect back with a simple message (you can improve UI)
        if ($ok) {
            header('Location: index.html?sent=1');
        } else {
            header('Location: index.html?error=' . urlencode($message));
        }
    }
    exit;
}

// Basic validation
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request method.');
}

$name    = trim($_POST['contactName'] ?? '');
$email   = trim($_POST['contactEmail'] ?? '');
$phone   = trim($_POST['contactNumber'] ?? '');
$message = trim($_POST['contactMessage'] ?? '');

if (empty($name) || empty($email)) {
    respond(false, 'Name and Email are required.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Invalid email address.');
}

// Load SMTP credentials from a separate config file (recommended)
if (!file_exists(__DIR__ . '/mail_config.php')) {
    respond(false, 'Mail configuration missing.');
}
require __DIR__ . '/mail_config.php';
// Expected variables from mail_config.php: $smtp_host, $smtp_port, $smtp_user, $smtp_pass, $from_email, $from_name, $to_email

$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->isSMTP();
    $mail->Host       = $smtp_host;       // e.g. 'smtp.gmail.com' or 'mail.yourdomain.com'
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtp_user;       // full SMTP username (often email)
    $mail->Password   = $smtp_pass;       // SMTP password or app password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // or PHPMailer::ENCRYPTION_SMTPS for SSL
    $mail->Port       = $smtp_port;       // e.g. 587 for STARTTLS, 465 for SMTPS

    // Recipients
    $mail->setFrom($from_email, $from_name);         // eg. info@staphocused.com
    $mail->addAddress($to_email);                    // where contact form should go (info@staphocused.com)
    $mail->addReplyTo($email, $name);                // reply-to user's email

    // Content
    $mail->isHTML(true);
    $mail->Subject = "New Survey / Contact: " . $name;
    $body  = "<h2>New Contact / Survey Submission</h2>";
    $body .= "<p><strong>Name:</strong> " . htmlspecialchars($name) . "</p>";
    $body .= "<p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>";
    if (!empty($phone)) { $body .= "<p><strong>Phone:</strong> " . htmlspecialchars($phone) . "</p>"; }
    $body .= "<p><strong>Message:</strong><br>" . nl2br(htmlspecialchars($message)) . "</p>";
    $body .= "<hr><p>Sent from: " . ($_SERVER['HTTP_HOST'] ?? 'unknown host') . "</p>";

    $mail->Body = $body;
    $mail->AltBody = "New contact submission\nName: $name\nEmail: $email\nPhone: $phone\nMessage:\n$message";

    $mail->send();
    respond(true, 'Message sent successfully.');
} catch (Exception $e) {
    // DON'T show $mail->ErrorInfo to public in production; log it instead
    error_log("Mail error: " . $mail->ErrorInfo);
    respond(false, 'Mailer Error: ' . $mail->ErrorInfo);
}
