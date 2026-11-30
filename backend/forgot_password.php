<?php
session_start();
require_once 'db_connect.php';
require_once 'mailer.php';

$step = 1;
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // STEP 1: Find email and send a 6-digit reset code
    if (isset($_POST['send_code'])) {
        $email = $_POST['email'];

        $check = $conn->prepare("SELECT user_id, full_name FROM USERS WHERE email = ?");
        $check->execute([$email]);
        $user = $check->fetch();

        if ($user) {
            $reset_code = rand(100000, 999999);
            $_SESSION['reset_code']  = $reset_code;
            $_SESSION['reset_email'] = $email;

            $html = "<h2>Zelance Password Reset</h2><p>Hi " . htmlspecialchars($user['full_name']) . ", your reset code is: <b>$reset_code</b></p>";
            sendEmail($email, "Zelance Password Reset Code", $html);

            $step = 2;
            $message = "We sent a 6-digit reset code to " . $email . " (check Gmail or sent_emails.log).";
        } else {
            $message = "No account found with that email.";
        }
    }

    // STEP 2: Verify code and update password_hash in USERS
    if (isset($_POST['reset_password'])) {
        $step         = 2;
        $code         = $_POST['reset_code'];
        $new_password = $_POST['new_password'];

        if (isset($_SESSION['reset_code']) && $code == $_SESSION['reset_code']) {
            $email    = $_SESSION['reset_email'];
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("UPDATE USERS SET password_hash = ? WHERE email = ?");
            $stmt->execute([$new_hash, $email]);

            unset($_SESSION['reset_code'], $_SESSION['reset_email']);

            header("Location: ../frondend/02_Login_Role.html");
            exit;
        } else {
            $message = "Wrong reset code! Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Password - Zelance</title>
  <link rel="stylesheet" href="../frondend/css/zelance.css">
</head>
<body class="center-layout">

  <main class="login-wrapper">
    <div class="header-row">
      <h1 class="login-title">Reset Password</h1>
    </div>

    <?php if ($message != ""): ?>
      <p class="login-subtext"><?php echo htmlspecialchars($message); ?></p>
    <?php else: ?>
      <p class="login-subtext">Enter your email to receive a 6-digit reset code.</p>
    <?php endif; ?>

    <?php if ($step == 1): ?>
      <form method="post" action="forgot_password.php">
        <div class="form-group">
          <label for="email" class="field-label">Account Email</label>
          <div class="input-box">
            <input type="email" id="email" name="email" required>
          </div>
        </div>
        <button type="submit" name="send_code" class="btn-login-submit btn-block">Send Reset Code &rarr;</button>
      </form>
    <?php else: ?>
      <form method="post" action="forgot_password.php">
        <div class="form-group">
          <label for="reset_code" class="field-label">6-Digit Reset Code</label>
          <div class="input-box">
            <input type="text" id="reset_code" name="reset_code" maxlength="6" required>
          </div>
        </div>
        <div class="form-group">
          <label for="new_password" class="field-label">New Password</label>
          <div class="input-box">
            <input type="password" id="new_password" name="new_password" required>
          </div>
        </div>
        <button type="submit" name="reset_password" class="btn-login-submit btn-block">Save New Password &rarr;</button>
      </form>
    <?php endif; ?>

    <p class="auth-footer-prompt">
      Remembered it? <a href="../frondend/02_Login_Role.html" class="register-link">Back to Log In</a>
    </p>
  </main>

</body>
</html>