<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';

$error = null;

if (current_resident()) {
    header('Location: ResidentDashboard.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } else {
        $stmt = $conn->prepare("SELECT user_id, name, email, password, phone, area_id FROM users WHERE email = ? AND role = 'resident' LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;
            if ($user && ($user['password'] === $password || password_verify($password, $user['password']))) {
                login_resident([
                    'user_id' => $user['user_id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'phone' => $user['phone'],
                    'area_id' => $user['area_id'],
                ]);
                $stmt->close();
                $conn->close();
                header('Location: ResidentDashboard.php');
                exit();
            }
            if ($stmt) { $stmt->close(); }
            $error = 'Invalid email or password.';
        } else {
            $error = 'Unable to prepare login statement.';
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
  <title>BinWize Resident Login</title>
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
                <img src="../assets/images/logos/dark-logo.svg" width="160" alt="BinWize" class="mb-3">
                <h4 class="fw-semibold">Resident Portal</h4>
                <p class="text-muted mb-0">Sign in to submit and track reports.</p>
              </div>
              <?php if ($error): ?>
                <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
              <?php endif; ?>
              <form method="post" novalidate>
                <div class="mb-3">
                  <label for="email" class="form-label">Email address</label>
                  <input type="email" name="email" id="email" class="form-control form-control-lg" placeholder="resident@binwize.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required autofocus>
                </div>
                <div class="mb-4">
                  <label for="password" class="form-label">Password</label>
                  <input type="password" name="password" id="password" class="form-control form-control-lg" placeholder="Enter your password" required>
                </div>
                <div class="d-grid mb-3">
                  <button type="submit" class="btn btn-success py-3 fw-semibold">Sign In</button>
                </div>
                <div class="text-center">
                  <p class="mb-0">Don't have an account? <a href="ResidentRegister.php" class="text-primary fw-bold">Register here</a></p>
                </div>
              </form>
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

