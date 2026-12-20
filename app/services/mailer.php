<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../vendor/autoload.php';

function sendPasswordResetEmail(string $recipientEmail, string $resetLink): bool
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = getenv('SMTP_HOST');
        $mail->SMTPAuth = true;
        $mail->Username = getenv('SMTP_USER');
        $mail->Password = getenv('SMTP_PASS');
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int) (getenv('SMTP_PORT') ?: 587);

        $mail->CharSet = 'UTF-8';
        $mail->setFrom(
            getenv('SMTP_USER'),
            getenv('SMTP_FROM_NAME') ?: 'He thong quan ly ho so'
        );

        $mail->addAddress($recipientEmail);
        $mail->isHTML(true);
        $mail->Subject = 'Yêu cầu đặt lại mật khẩu';

        $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');

        $mail->Body = '
            <h2>Yêu cầu đặt lại mật khẩu</h2>
            <p>Hệ thống nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.</p>
            <p>Vui lòng nhấn vào liên kết bên dưới để tạo mật khẩu mới:</p>
            <p><a href="' . $safeLink . '">Đặt lại mật khẩu</a></p>
            <p>Liên kết chỉ có hiệu lực trong 30 phút và chỉ được sử dụng một lần.</p>
            <p>Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email.</p>
        ';

        $mail->AltBody = "Đặt lại mật khẩu tại: " . $resetLink;

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log('Password reset email error: ' . $mail->ErrorInfo);
        return false;
    }
}
