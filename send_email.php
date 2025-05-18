<?php
// Ingiza maktaba za PHPMailer
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Anzisha PHP Mailer
$mail = new PHPMailer(true);

try {
    // Seva ya SMTP
    $mail->isSMTP();                                      // Set SMTP
    $mail->Host = 'smtp.gmail.com';                         // Seva ya SMTP ya Gmail
    $mail->SMTPAuth = true;                                // Uthibitishaji wa SMTP
    $mail->Username = 'your-email@gmail.com';              // Barua pepe yako ya Gmail
    $mail->Password = 'your-email-password';               // Nenosiri la akaunti yako ya Gmail
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;    // TLS Encryption
    $mail->Port = 587;                                     // Port ya SMTP (587 kwa TLS)

    // Anzisha anwani za mtumaji na mpokeaji
    $mail->setFrom('your-email@gmail.com', 'Jina lako');    // Barua pepe ya mtumaji
    $mail->addAddress('recipient@example.com', 'Mpokeaji'); // Barua pepe ya mpokeaji

    // Body ya barua pepe
    $mail->isHTML(true);
    $mail->Subject = 'Mada ya Barua Pepe';
    $mail->Body    = 'Habari! Hii ni barua pepe ya mfano. <b>Ujumbe muhimu!</b>';

    // Tuma barua pepe
    $mail->send();
    echo 'Barua pepe imetumwa kwa mafanikio!';
} catch (Exception $e) {
    echo "Imeshindwa kutuma barua pepe. Mailer Error: {$mail->ErrorInfo}";
}
?>
