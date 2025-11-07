<?php
require __DIR__ . '/includes/auth.php';
require_resident_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'profile';
$resident = current_resident();
$residentId = (int)$resident['user_id'];
$message = null;
$error = null;

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $areaId = !empty($_POST['area_id']) ? (int)$_POST['area_id'] : null;

        if ($name !== '' && $email !== '') {
            if ($password !== '') {
                $stmt = $conn->prepare('UPDATE users SET name = ?, email = ?, password = ?, phone = ?, area_id = ?, updated_by = ?, updated_on = NOW() WHERE user_id = ?');
                $stmt->bind_param('ssssiii', $name, $email, $password, $phone, $areaId, $residentId, $residentId);
            } else {
                $stmt = $conn->prepare('UPDATE users SET name = ?, email = ?, phone = ?, area_id = ?, updated_by = ?, updated_on = NOW() WHERE user_id = ?');
                $stmt->bind_param('sssiii', $name, $email, $phone, $areaId, $residentId, $residentId);
            }
            
            if ($stmt->execute()) {
                // Update session
                login_resident([
                    'user_id' => $residentId,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'area_id' => $areaId,
                ]);
                $message = 'Profile updated successfully.';
            } else {
                $error = 'Failed to update profile.';
            }
            $stmt->close();
        } else {
            $error = 'Name and email are required.';
        }
    } elseif ($_POST['action'] === 'delete') {
        // Check if user has reports
        $checkStmt = $conn->prepare('SELECT COUNT(*) AS count FROM reports WHERE user_id = ?');
        $checkStmt->bind_param('i', $residentId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $row = $result->fetch_assoc();
        $checkStmt->close();
        
        if ($row['count'] > 0) {
            $error = 'Cannot delete account with existing reports.';
        } else {
            $stmt = $conn->prepare('DELETE FROM users WHERE user_id = ?');
            $stmt->bind_param('i', $residentId);
            if ($stmt->execute()) {
                $stmt->close();
                $conn->close();
                logout_resident();
                header('Location: ResidentLogin.php?deleted=1');
                exit();
            } else {
                $error = 'Failed to delete account.';
            }
            $stmt->close();
        }
    }
}

// Reload user data
$userStmt = $conn->prepare('SELECT u.name, u.email, u.phone, u.area_id, a.name AS area_name FROM users u LEFT JOIN areas a ON u.area_id = a.area_id WHERE u.user_id = ?');
$userStmt->bind_param('i', $residentId);
$userStmt->execute();
$userResult = $userStmt->get_result();
$userData = $userResult ? $userResult->fetch_assoc() : null;
$userStmt->close();

// Load areas for selection
$areas = [];
$areasRes = $conn->query('SELECT area_id, name FROM areas ORDER BY name');
if ($areasRes && $areasRes->num_rows > 0) {
    while ($row = $areasRes->fetch_assoc()) {
        $areas[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • My Profile</title>
  <link rel="shortcut icon" type="image/png" href="../assets/images/logos/favicon.png" />
  <link rel="stylesheet" href="../assets/css/styles.min.css" />
</head>
<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php include __DIR__ . '/includes/resident_sidebar.php'; ?>
    <div class="body-wrapper">
      <?php include __DIR__ . '/includes/resident_topbar.php'; ?>

      <div class="container-fluid py-4">
        <h3 class="fw-semibold mb-4">My Profile</h3>

        <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <div class="row g-4">
          <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <div class="d-flex align-items-center mb-4">
                  <img src="../assets/images/profile/user-1.jpg" alt="Avatar" width="64" height="64" class="rounded-circle me-3">
                  <div>
                    <h5 class="mb-0"><?php echo htmlspecialchars($userData['name'] ?? $resident['name']); ?></h5>
                    <div class="text-muted small"><?php echo htmlspecialchars($userData['email'] ?? $resident['email']); ?></div>
                  </div>
                </div>
                <form method="post">
                  <input type="hidden" name="action" value="update">
                  <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($userData['name'] ?? $resident['name']); ?>" required>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($userData['email'] ?? $resident['email']); ?>" required>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($userData['phone'] ?? $resident['phone'] ?? ''); ?>">
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Password (leave blank to keep current)</label>
                    <input type="password" name="password" class="form-control" placeholder="Enter new password">
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Area</label>
                    <select name="area_id" class="form-select">
                      <option value="">Unassigned</option>
                      <?php foreach ($areas as $area): ?>
                        <option value="<?php echo $area['area_id']; ?>" <?php echo ($userData['area_id'] ?? $resident['area_id']) == $area['area_id'] ? 'selected' : ''; ?>>
                          <?php echo htmlspecialchars($area['name']); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                  </div>
                </form>
              </div>
            </div>

            <div class="card border-0 shadow-sm mt-4 border-danger">
              <div class="card-body">
                <h5 class="text-danger mb-3">Danger Zone</h5>
                <p class="text-muted small mb-3">Deleting your account will permanently remove all your data. This action cannot be undone.</p>
                <form method="post" onsubmit="return confirm('Are you sure you want to delete your account? This cannot be undone.');">
                  <input type="hidden" name="action" value="delete">
                  <button type="submit" class="btn btn-outline-danger">Delete Account</button>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="../assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="../assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/js/sidebarmenu.js"></script>
  <script src="../assets/js/app.min.js"></script>
  </body>
  </html>

