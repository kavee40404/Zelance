<?php
/*
Hello Miss,

We didn't upload our real Gmail address and App Password to GitHub since this
repo is public (they stay hidden in mail_config.php on our PC via .gitignore).

If you want to test real emails coming to your inbox:
1. Make a copy of this file in the backend folder and name it: mail_config.php
2. Put your own Gmail and a 16-letter Google App Password below
   (Google Account -> Security -> 2-Step Verification -> App passwords).
3. Make sure OpenSSL is turned on in php.ini (it's already on in XAMPP).

If you don't want to set up Gmail right now, that's totally fine too --
the site won't crash. Any verification or password reset codes will just be
saved inside a text file called backend/sent_emails.log so you can check them there.
*/

$gmailUser = 'your-email@gmail.com';
$gmailPass = 'your-16-char-app-password';
?>

