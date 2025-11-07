<?php
require __DIR__ . '/includes/auth.php';
require_resident_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'submit';
$resident = current_resident();
$residentId = (int)$resident['user_id'];
$message = null;
$error = null;

// Load areas for selection
$areas = [];
$aRes = $conn->query('SELECT area_id, name FROM areas ORDER BY name');
if ($aRes && $aRes->num_rows > 0) {
    while ($row = $aRes->fetch_assoc()) { $areas[] = $row; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $areaId = (int)($_POST['area_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $photo = trim($_POST['photo'] ?? ''); // Assume base64 text for now

    if ($areaId <= 0 || $description === '') {
        $error = 'Area and description are required.';
    } else {
        // Truncate photo if too long (like backend does)
        if (strlen($photo) > 1000000) {
            $base64Data = $photo;
            if (strpos($photo, 'base64,') !== false) {
                $base64Data = substr($photo, strpos($photo, 'base64,') + 7);
            }
            $maxLength = 1000000;
            $truncatedLength = $maxLength - ($maxLength % 4);
            $base64Data = substr($base64Data, 0, $truncatedLength);
            if (strpos($photo, 'data:image') !== false) {
                $prefix = substr($photo, 0, strpos($photo, 'base64,') + 7);
                $photo = $prefix . $base64Data;
            } else {
                $photo = $base64Data;
            }
        }
        
        $stmt = $conn->prepare('INSERT INTO reports (user_id, area_id, description, photo, status, created_by, updated_by) VALUES (?, ?, ?, ?, "Pending", ?, ?)');
        if ($stmt) {
            $createdBy = $residentId; $updatedBy = $residentId;
            $stmt->bind_param('iissii', $residentId, $areaId, $description, $photo, $createdBy, $updatedBy);
            if ($stmt->execute()) {
                $reportId = $conn->insert_id;
                $stmt->close();
                
                // Create notifications for all admin users (like backend does)
                $adminSql = "SELECT user_id FROM users WHERE role='admin'";
                $adminRes = $conn->query($adminSql);
                if ($adminRes && $adminRes->num_rows > 0) {
                    $messageText = "New report submitted: #$reportId";
                    $notifStmt = $conn->prepare('INSERT INTO notifications (user_id, message, is_read, created_by, updated_by) VALUES (?, ?, 0, ?, ?)');
                    while ($admin = $adminRes->fetch_assoc()) {
                        $notifStmt->bind_param('isii', $admin['user_id'], $messageText, $createdBy, $updatedBy);
                        $notifStmt->execute();
                    }
                    $notifStmt->close();
                }
                
                $message = 'Report submitted successfully. Admin has been notified.';
            } else {
                $error = 'Failed to submit report.';
                $stmt->close();
            }
        } else {
            $error = 'Unable to prepare statement.';
        }
    }
}

$conn->close();

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • Submit Report</title>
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
        <h3 class="fw-semibold mb-4">Submit Waste Report</h3>

        <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <form method="post">
              <div class="mb-3">
                <label class="form-label">Area</label>
                <select name="area_id" class="form-select" required>
                  <option value="">Select area</option>
                  <?php foreach ($areas as $a): ?>
                    <option value="<?php echo (int)$a['area_id']; ?>"><?php echo htmlspecialchars($a['name']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" rows="4" class="form-control" placeholder="Describe the issue" required></textarea>
              </div>
              <div class="mb-3">
                <label class="form-label">Photo (Base64)</label>
                <textarea name="photo" rows="3" class="form-control" placeholder="Optional: paste base64 image" hidden></textarea>
                <div class="form-text">We will switch to file uploads in a later step.</div>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success"><i class="ti ti-report me-2"></i>Submit</button>
                <a href="ResidentMyReports.php" class="btn btn-outline-secondary">Cancel</a>
              </div>
            </form>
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

