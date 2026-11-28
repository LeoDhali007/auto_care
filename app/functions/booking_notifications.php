<?php
declare(strict_types=1);

function send_admin_booking_email(array $booking): void
{
    $host = env_value('AUTOCARE_SMTP_HOST');
    $user = env_value('AUTOCARE_SMTP_USER');
    $password = env_value('AUTOCARE_SMTP_PASS');
    $from = env_value('AUTOCARE_SMTP_FROM', $user);
    $port = (int) env_value('AUTOCARE_SMTP_PORT', '587');

    // Booking notifications go only to the configured business inbox.
    if ($host === '' || $user === '' || $password === '' || $from === '' || !filter_var(GARAGE_EMAIL, FILTER_VALIDATE_EMAIL)) {
        return;
    }

    $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        return;
    }
    require_once $autoload;
    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
        return;
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $user;
        $mail->Password = $password;
        $mail->Port = $port;
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->setFrom($from, APP_NAME);
        $mail->addAddress(GARAGE_EMAIL);
        $mail->Subject = 'New service booking #' . $booking['id'];
        $mail->Body = "New booking received.\nCustomer: {$booking['customer']}\nPhone: {$booking['phone']}\nVehicle: {$booking['registration_snapshot']}\nService: {$booking['service_name_snapshot']}\nAppointment: {$booking['appointment_date']}\nDescription: {$booking['problem_description']}";
        $mail->send();
    } catch (Throwable $exception) {
        error_log('AutoCare admin booking notification failed: ' . $exception->getMessage());
    }
}
