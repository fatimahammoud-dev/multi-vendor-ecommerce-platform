<?php
ob_start();

ini_set('display_errors', 1);
error_reporting(E_ALL);

include('../config/db.php');

date_default_timezone_set('Asia/Beirut');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';
require __DIR__ . '/PHPMailer/src/Exception.php';

$email = $_POST['email'];

$stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows > 0) {

    $token = bin2hex(random_bytes(50));
    $expiry = date("Y-m-d H:i:s", strtotime("+30 minutes"));

    $stmt = $conn->prepare("UPDATE users SET reset_token=?, reset_expiry=? WHERE email=?");
    $stmt->bind_param("sss", $token, $expiry, $email);
    $stmt->execute();

    $link = "http://localhost/ecommerce/auth/reset_password.php?token=$token";

    $mail = new PHPMailer(true);

    try {

        // ✅ أهم سطر كان ناقص
        $mail->isSMTP();

        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        $mail->Username = 'sigmasmarttech@gmail.com';
        $mail->Password = 'your-gmail-app-password'; // ❗ بدون مسافات

        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        // (اختياري للتجربة)
        $mail->SMTPDebug = 0;

        $mail->setFrom('sigmasmarttech@gmail.com', 'sigmasmarttech');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "Reset Password";
        $mail->Body = "
<div style='background:#f4f6f8;padding:40px;font-family:Arial;'>

  <div style='max-width:600px;margin:auto;background:#fff;border-radius:12px;overflow:hidden;'>

    <div style='background:#0f0f0f;color:#fff;padding:25px;text-align:center;'>
      <h2 style='margin:0;'>Sigma SmartTech</h2>
    </div>

    <div style='padding:30px;text-align:center;'>

      <h2>Reset Your Password 🔐</h2>

      <p style='color:#555;line-height:1.6;'>
        Sigma SmartTech received a request to reset your password.<br>
        Click the button below to continue.
      </p>

      <a href='$link' style='display:inline-block;margin-top:20px;
      padding:14px 28px;
      background:linear-gradient(135deg,#ff8c42,#ff6a00);
      color:#fff;
      text-decoration:none;
      border-radius:8px;
      font-weight:bold;'>
      Reset Password
      </a>

      <p style='margin-top:20px;font-size:13px;color:#999;'>
        This link expires in 30 minutes
      </p>

    </div>

  </div>

</div>
";

        $mail->send();

    } catch (Exception $e) {
        echo "Mailer Error: " . $mail->ErrorInfo; // 👈 لتشوف الخطأ إذا صار
    }
}

// redirect مثل forgot
header("Location: forgot_password.php?success=1");
exit;