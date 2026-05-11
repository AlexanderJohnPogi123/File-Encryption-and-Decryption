<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/src/SMTP.php';
require_once __DIR__ . '/../vendor/phpmailer/src/Exception.php';

function sendNotificationEmail($toEmail, $toName, $property){
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'itph934@gmail.com.com';       // admin Gmail
        $mail->Password   = 'vhtn ijur lgan euja';          // Gmail App password
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('itph934@gmail.com', 'Admin - Your System Name');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = 'Reservation Completed';
        $mail->Body    = "Hi <b>$toName</b>,<br><br>"
                       . "Your reservation for <b>$property</b> has been marked as <b>Done</b>.<br><br>"
                       . "Thank you for using our service.<br><br>Best regards,<br>Admin";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}