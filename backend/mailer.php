<?php
// mailer.php - Sends emails via Gmail SMTP (or saves to sent_emails.log if offline)

function sendEmail($to, $subject, $messageHtml) {
    // 1. If mail_config.php is missing (e.g. lecturer's PC), save to log instead
    if (!file_exists(__DIR__ . '/mail_config.php')) {
        file_put_contents(__DIR__ . '/sent_emails.log', "To: $to | $subject | $messageHtml\n", FILE_APPEND);
        return false;
    }

    include __DIR__ . '/mail_config.php';
    $gmailPass = str_replace(' ', '', $gmailPass);

    // 2. Connect to Gmail SMTP server on Port 587
    $socket = @stream_socket_client("tcp://smtp.gmail.com:587", $errno, $errstr, 15);
    if (!$socket) {
        file_put_contents(__DIR__ . '/sent_emails.log', "OFFLINE To: $to | $subject | $messageHtml\n", FILE_APPEND);
        return false;
    }

    $read = function() use ($socket) {
        $resp = '';
        while ($line = fgets($socket, 515)) {
            $resp .= $line;
            if (substr($line, 3, 1) == ' ') break;
        }
        return $resp;
    };

    $send = function($cmd) use ($socket, $read) {
        fputs($socket, $cmd . "\r\n");
        return $read();
    };

    // 3. Handshake + STARTTLS encryption
    $read();
    $send("EHLO localhost");
    $send("STARTTLS");
    if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        fclose($socket);
        file_put_contents(__DIR__ . '/sent_emails.log', "TLS FAILED To: $to | $subject | $messageHtml\n", FILE_APPEND);
        return false;
    }
    $send("EHLO localhost");

    // 4. Log in with Gmail + App Password
    $send("AUTH LOGIN");
    $send(base64_encode($gmailUser));
    $auth = $send(base64_encode($gmailPass));
    if (strpos($auth, '235') === false) {
        fclose($socket);
        file_put_contents(__DIR__ . '/sent_emails.log', "AUTH FAILED To: $to | $subject\n", FILE_APPEND);
        return false;
    }

    // 5. Send the email
    $send("MAIL FROM: <$gmailUser>");
    $send("RCPT TO: <$to>");
    $send("DATA");

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: Zelance <$gmailUser>\r\n";
    $headers .= "To: <$to>\r\n";
    $headers .= "Subject: $subject\r\n";

    $result = $send($headers . "\r\n" . $messageHtml . "\r\n.");
    $send("QUIT");
    fclose($socket);

    return strpos($result, '250') !== false;
}
?>
