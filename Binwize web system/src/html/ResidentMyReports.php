<?php
require __DIR__ . '/includes/auth.php';
require_resident_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'reports';
$resident = current_resident();
$residentId = (int)$resident['user_id'];
$message = null;
$error = null;

// Handle rating submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'rate') {
    $reportId = (int)($_POST['report_id'] ?? 0);
    $stars = (int)($_POST['stars'] ?? 0);
    $feedback = trim($_POST['feedback'] ?? '');
    
    if ($reportId > 0 && $stars >= 1 && $stars <= 5) {
        // Check if report belongs to resident and is completed/collected
        $checkStmt = $conn->prepare('SELECT report_id FROM reports WHERE report_id = ? AND user_id = ? AND status IN ("Completed", "Collected")');
        $checkStmt->bind_param('ii', $reportId, $residentId);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            // Check if rating already exists
            $existStmt = $conn->prepare('SELECT rating_id FROM ratings WHERE report_id = ? AND user_id = ?');
            $existStmt->bind_param('ii', $reportId, $residentId);
            $existStmt->execute();
            $existResult = $existStmt->get_result();
            
            if ($existResult->num_rows > 0) {
                // Update existing rating
                $updateStmt = $conn->prepare('UPDATE ratings SET stars = ?, feedback = ?, updated_on = NOW() WHERE report_id = ? AND user_id = ?');
                $updateStmt->bind_param('isii', $stars, $feedback, $reportId, $residentId);
                if ($updateStmt->execute()) {
                    $message = 'Rating updated successfully.';
                } else {
                    $error = 'Failed to update rating.';
                }
                $updateStmt->close();
            } else {
                // Insert new rating
                $insertStmt = $conn->prepare('INSERT INTO ratings (report_id, user_id, stars, feedback, created_by, updated_by) VALUES (?, ?, ?, ?, ?, ?)');
                $insertStmt->bind_param('iiisii', $reportId, $residentId, $stars, $feedback, $residentId, $residentId);
                if ($insertStmt->execute()) {
                    $message = 'Rating submitted successfully.';
                } else {
                    $error = 'Failed to submit rating.';
                }
                $insertStmt->close();
            }
            $existStmt->close();
        } else {
            $error = 'Invalid report or report is not completed yet.';
        }
        $checkStmt->close();
    } else {
        $error = 'Invalid rating data.';
    }
}

$reports = [];
$sql = "SELECT r.report_id, r.description, r.status, r.created_on, r.updated_on,
               a.name AS area_name, u2.name AS officer_name,
               (SELECT stars FROM ratings WHERE ratings.report_id = r.report_id AND ratings.user_id = r.user_id LIMIT 1) AS user_rating,
               (SELECT feedback FROM ratings WHERE ratings.report_id = r.report_id AND ratings.user_id = r.user_id LIMIT 1) AS user_feedback
        FROM reports r
        LEFT JOIN areas a ON r.area_id = a.area_id
        LEFT JOIN users u2 ON r.assigned_officer_id = u2.user_id
        WHERE r.user_id = $residentId
        ORDER BY r.created_on DESC
        LIMIT 50";
$res = $conn->query($sql);
if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $reports[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • My Reports</title>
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
        <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between mb-4">
          <div>
            <h3 class="fw-semibold mb-1">My Reports</h3>
            <p class="text-muted mb-0">All submissions in your area</p>
          </div>
          <a href="ResidentSubmitReport.php" class="btn btn-success mt-3 mt-sm-0"><i class="ti ti-report me-2"></i>Submit Report</a>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">Report</th>
                    <th scope="col">Area</th>
                    <th scope="col">Officer</th>
                    <th scope="col">Status</th>
                    <th scope="col">Rating</th>
                    <th scope="col">Submitted</th>
                    <th scope="col">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($reports)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">You have no reports yet.</td></tr>
                  <?php else: ?>
                    <?php foreach ($reports as $r): ?>
                      <tr>
                        <td>
                          <span class="fw-semibold">#<?php echo htmlspecialchars($r['report_id']); ?></span>
                          <div class="text-muted small"><?php echo htmlspecialchars($r['description'] ?? ''); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars($r['area_name'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($r['officer_name'] ?? 'Not assigned'); ?></td>
                        <td><?php echo format_status_badge($r['status']); ?></td>
                        <td>
                          <?php if ($r['status'] === 'Collected' || $r['status'] === 'Completed'): ?>
                            <?php if ($r['user_rating']): ?>
                              <div class="text-warning">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                  <i class="ti ti-star<?php echo $i <= (int)$r['user_rating'] ? '-filled' : ''; ?>"></i>
                                <?php endfor; ?>
                              </div>
                              <?php if ($r['user_feedback']): ?>
                                <div class="text-muted small mt-1"><?php echo htmlspecialchars($r['user_feedback']); ?></div>
                              <?php endif; ?>
                            <?php else: ?>
                              <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#rateModal<?php echo $r['report_id']; ?>">Rate</button>
                            <?php endif; ?>
                          <?php else: ?>
                            <span class="text-muted small">—</span>
                          <?php endif; ?>
                        </td>
                        <td><?php echo format_datetime($r['created_on']); ?></td>
                        <td>
                          <?php if (($r['status'] === 'Collected' || $r['status'] === 'Completed') && $r['user_rating']): ?>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#rateModal<?php echo $r['report_id']; ?>">Update Rating</button>
                          <?php elseif ($r['status'] === 'Collected' || $r['status'] === 'Completed'): ?>
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#rateModal<?php echo $r['report_id']; ?>">Rate Now</button>
                          <?php else: ?>
                            <span class="text-muted small">—</span>
                          <?php endif; ?>
                        </td>
                      </tr>

                      <!-- Rating Modal -->
                      <div class="modal fade" id="rateModal<?php echo $r['report_id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                          <div class="modal-content">
                            <div class="modal-header">
                              <h5 class="modal-title">Rate Report #<?php echo htmlspecialchars($r['report_id']); ?></h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="post">
                              <div class="modal-body">
                                <input type="hidden" name="action" value="rate">
                                <input type="hidden" name="report_id" value="<?php echo $r['report_id']; ?>">
                                <div class="mb-3">
                                  <label class="form-label">Rating (1-5 stars)</label>
                                  <select name="stars" class="form-select" required>
                                    <option value="1" <?php echo $r['user_rating'] == 1 ? 'selected' : ''; ?>>1 Star</option>
                                    <option value="2" <?php echo $r['user_rating'] == 2 ? 'selected' : ''; ?>>2 Stars</option>
                                    <option value="3" <?php echo $r['user_rating'] == 3 ? 'selected' : ''; ?>>3 Stars</option>
                                    <option value="4" <?php echo $r['user_rating'] == 4 ? 'selected' : ''; ?>>4 Stars</option>
                                    <option value="5" <?php echo $r['user_rating'] == 5 ? 'selected' : ''; ?>>5 Stars</option>
                                  </select>
                                </div>
                                <div class="mb-3">
                                  <label class="form-label">Feedback (Optional)</label>
                                  <textarea name="feedback" rows="3" class="form-control" placeholder="Share your experience..."><?php echo htmlspecialchars($r['user_feedback'] ?? ''); ?></textarea>
                                </div>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-warning">Submit Rating</button>
                              </div>
                            </form>
                          </div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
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

