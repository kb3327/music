<?php
// Include the mail configuration
require __DIR__ . '/mail_config.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Create a new PHPMailer instance
$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->SMTPDebug = 2;                      // Enable verbose debug output
    $mail->isSMTP();                           
    $mail->Host       = $smtp_host;
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtp_user;
    $mail->Password   = $smtp_pass;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $smtp_port;

    // Recipients
    $mail->setFrom($from_email, $from_name);
    $mail->addAddress($to_email);

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Test Email from Website';
    $mail->Body    = 'This is a test email to verify if the mail system is working. <br><br>If you receive this, it means the mail system is working correctly!';
    $mail->AltBody = 'This is a test email to verify if the mail system is working.';

    $mail->send();
    echo '<div style="color: green; padding: 20px; border: 1px solid green; margin: 20px;">
            <h2>✓ Success!</h2>
            <p>Test message has been sent successfully.</p>
            <p>Check the following email addresses:</p>
            <ul>
                <li>From: '.$from_email.'</li>
                <li>To: '.$to_email.'</li>
            </ul>
          </div>';

} catch (Exception $e) {
    echo '<div style="color: red; padding: 20px; border: 1px solid red; margin: 20px;">
            <h2>❌ Error</h2>
            <p>Message could not be sent.</p>
            <p>Mailer Error: '.$mail->ErrorInfo.'</p>
          </div>';
}
?>