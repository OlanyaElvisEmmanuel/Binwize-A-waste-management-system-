<?php
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/auth.php';

$error = null;
$message = null;

if (current_resident()) {
    header('Location: ResidentDashboard.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $areaId = (int)($_POST['area_id'] ?? 0);

    if ($name === '' || $email === '' || $password === '' || $areaId <= 0) {
        $error = 'All fields are required.';
    } else {
        // Check if email already exists
        $stmt = $conn->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $error = 'Email already registered.';
                $stmt->close();
            } else {
                $stmt->close();
                // Insert new resident
                $stmt = $conn->prepare('INSERT INTO users (name, email, password, role, phone, area_id, created_by, updated_by) VALUES (?, ?, ?, "resident", ?, ?, 1, 1)');
                if ($stmt) {
                    $stmt->bind_param('sssii', $name, $email, $password, $phone, $areaId);
                    if ($stmt->execute()) {
                        $message = 'Registration successful! You can now log in.';
                    } else {
                        $error = 'Registration failed. Please try again.';
                    }
                    $stmt->close();
                } else {
                    $error = 'Unable to prepare registration statement.';
                }
            }
        } else {
            $error = 'Unable to check email availability.';
        }
    }
}

// Load areas for selection
$areas = [];
$aRes = $conn->query('SELECT area_id, name FROM areas ORDER BY name');
if ($aRes && $aRes->num_rows > 0) {
    while ($row = $aRes->fetch_assoc()) {
        $areas[] = $row;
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
  <title>BinWize Resident Registration</title>
  <link rel="shortcut icon" type="image/png" href="../assets/images/logos/favicon.png" />
  <link rel="stylesheet" href="../assets/css/styles.min.css" />
</head>
<body>
  <div class="page-wrapper min-vh-100 d-flex align-items-center justify-content-center bg-light">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6 col-xl-5">
          <div class="card shadow-lg border-0">
            <div class="card-body p-5">
              <div class="text-center mb-4">
                <img src="../assets/images/logos/dark-logo.svg" width="160" alt="BinWize" class="mb-3">
                <h4 class="fw-semibold">Resident Registration</h4>
                <p class="text-muted mb-0">Create your account to report waste issues</p>
              </div>
              <?php if ($error): ?>
                <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
              <?php endif; ?>
              <?php if ($message): ?>
                <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($message); ?></div>
                <div class="text-center mt-3">
                  <a href="ResidentLogin.php" class="btn btn-success">Go to Login</a>
                </div>
              <?php else: ?>
                <form method="post" novalidate>
                  <div class="mb-3">
                    <label for="name" class="form-label">Full Name</label>
                    <input type="text" name="name" id="name" class="form-control form-control-lg" placeholder="John Doe" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required autofocus>
                  </div>
                  <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <input type="email" name="email" id="email" class="form-control form-control-lg" placeholder="resident@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                  </div>
                  <div class="mb-3">
                    <label for="phone" class="form-label">Phone Number</label>
                    <input type="text" name="phone" id="phone" class="form-control form-control-lg" placeholder="+1234567890" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                  </div>
                  <div class="mb-3">
                    <label for="area_id" class="form-label">Service Area</label>
                    <select name="area_id" id="area_id" class="form-select form-select-lg" required>
                      <option value="">Select your area</option>
                      <?php foreach ($areas as $a): ?>
                        <option value="<?php echo (int)$a['area_id']; ?>" <?php echo (isset($_POST['area_id']) && $_POST['area_id'] == $a['area_id']) ? 'selected' : ''; ?>>
                          <?php echo htmlspecialchars($a['name']); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" name="password" id="password" class="form-control form-control-lg" placeholder="Enter your password" required>
                  </div>
                  <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-success py-3 fw-semibold">Register</button>
                  </div>
                  <div class="text-center">
                    <p class="mb-0">Already have an account? <a href="ResidentLogin.php" class="text-primary fw-bold">Sign In</a></p>
                  </div>
                </form>
              <?php endif; ?>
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

