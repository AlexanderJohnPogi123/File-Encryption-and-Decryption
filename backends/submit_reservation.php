<?php
session_start();
require_once 'config.php';
require '../vendor/autoload.php'; // For PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$conn = get_db_connection();

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = $_POST['fullname'];
    $gender   = $_POST['gender'];
    $email    = $_POST['email'];
    $phone    = $_POST['phone'];
    $property = $_POST['property_page'];
    $location = $_POST['location'];
    $stats    = $_POST['stats'] ?? '';
    $date     = $_POST['date'];
    $time     = $_POST['time'];
    $meeting_type = $_POST['meeting_type'];
    $status = 'Pending';

    // Insert reservation into DB
    $stmt = $conn->prepare("
        INSERT INTO reservations (fullname, gender, email, phone, property, location, stats, date, time, meeting_type, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "sssssssssss",
        $fullname,
        $gender,
        $email,
        $phone,
        $property,
        $location,
        $stats,
        $date,
        $time,
        $meeting_type,
        $status
    );

    if($stmt->execute()) {
        // ✅ Send email to all agents
        $agents = $conn->query("SELECT gmail FROM agents");
        $messageBody = "New appointment booked:\n\n"
                     . "Name: $fullname\n"
                     . "Email: $email\n"
                     . "Phone: $phone\n"
                     . "Property: $property\n"
                     . "Location: $location\n"
                     . "Residency Status: $stats\n"
                     . "Date: $date\n"
                     . "Time: $time\n"
                     . "Meeting Type: $meeting_type\n\n"
                     . "Please check the admin dashboard for details.";

        while($agent = $agents->fetch_assoc()) {
            $agentEmail = $agent['gmail'];
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'itph934@gmail.com'; // <-- Replace with your company Gmail
                $mail->Password = 'bjhg rpeh ywaw eofo'; // <-- Replace with your app password
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                $mail->setFrom('itph934@gmail.com', 'ITPH Notifications');
                $mail->addAddress($agentEmail);
                $mail->Subject = 'New Appointment Booked';
                $mail->Body    = $messageBody;

                $mail->send();
            } catch (Exception $e) {
                error_log("Email to $agentEmail failed: " . $mail->ErrorInfo);
            }
        }

        header("Location: ../user_side/account.php?msg=Reservation successful!");
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>