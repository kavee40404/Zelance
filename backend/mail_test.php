<?php
require_once 'mailer.php';

$toEmail = 'test@example.com';
if (file_exists(__DIR__ . '/mail_config.php')) {
    include __DIR__ . '/mail_config.php';
    $toEmail = $gmailUser;
}

$sent = sendEmail($toEmail, 'Zelance Mailer Test', '<h2>It works! Your Zelance email test succeeded.</h2><p>Demo code: <b>123456</b></p>');

if ($sent) {
    echo "Real email sent to " . htmlspecialchars($toEmail) . "! Check your Gmail inbox.";
} else {
    echo "Saved to backend/sent_emails.log (check your mail_config.php or internet).";
}
?>
