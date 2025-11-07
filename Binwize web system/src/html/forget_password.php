<?php
require __DIR__ . '/includes/db.php';

$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';

    if ($email === '' || $new_password === '') {
        $error = 'Email and new password are required.';
    } else {
        // Check if user exists
        $stmt = $conn->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;

            if ($user) {
                // Hash the new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                // Update password
                $update_stmt = $conn->prepare('UPDATE users SET password = ? WHERE email = ?');
                if ($update_stmt) {
                    $update_stmt->bind_param('ss', $hashed_password, $email);
                    if ($update_stmt->execute()) {
                        $message = 'Password has been reset successfully. You can now log in with your new password.';
                    } else {
                        $error = 'Failed to reset password. Please try again.';
                    }
                    $update_stmt->close();
                } else {
                    $error = 'Unable to prepare update statement.';
                }
            } else {
                $error = 'No account found with that email address.';
            }
            $stmt->close();
        } else {
            $error = 'Unable to prepare statement.';
        }
    }
}

if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}

?><!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize - Forgot Password</title>
  <link rel="shortcut icon" type="image/png" href="../assets/images/logos/favicon.png" />
  <link rel="stylesheet" href="../assets/css/styles.min.css" />
</head>

<body>
  <div class="page-wrapper min-vh-100 d-flex align-items-center justify-content-center bg-light">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5 col-xl-4">
          <div class="card shadow-lg border-0">
            <div class="card-body p-5">
              <div class="text-center mb-4">
                <img src="../assets/images/logos/dark-logo.svg" width="180" alt="BinWize logo" class="mb-3">
                <h4 class="fw-semibold">Reset Password</h4>
                <p class="text-muted mb-0">Enter your email and new password to reset.</p>
              </div>

              <?php if ($error): ?>
                <div class="alert alert-danger" role="alert">
                  <?php echo htmlspecialchars($error); ?>
                </div>
              <?php endif; ?>

              <?php if ($message): ?>
                <div class="alert alert-success" role="alert">
                  <?php echo htmlspecialchars($message); ?>
                </div>
              <?php endif; ?>

              <form method="post" novalidate>
                <div class="mb-3">
                  <label for="email" class="form-label">Email address</label>
                  <input type="email" name="email" id="email" class="form-control form-control-lg" placeholder="your@email.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required autofocus>
                </div>
                <div class="mb-4">
                  <label for="new_password" class="form-label">New Password</label>
                  <input type="password" name="new_password" id="new_password" class="form-control form-control-lg" placeholder="Enter new password" required>
                </div>
                <div class="d-grid mb-3">
                  <button type="submit" class="btn btn-success py-3 fw-semibold">Reset Password</button>
                </div>
              </form>

              <div class="text-center">
                <a href="login.php" class="text-decoration-none">Back to Login</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="../assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="../assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
