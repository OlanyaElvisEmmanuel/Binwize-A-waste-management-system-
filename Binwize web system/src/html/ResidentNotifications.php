<?php
require __DIR__ . '/includes/auth.php';
require_resident_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'notifications';
$resident = current_resident();
$residentId = (int)$resident['user_id'];
$message = null;

// Handle mark as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'mark_read' && isset($_POST['notification_id'])) {
        $notifId = (int)$_POST['notification_id'];
        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1, updated_on = NOW() WHERE notification_id = ? AND user_id = ?');
        $stmt->bind_param('ii', $notifId, $residentId);
        if ($stmt->execute()) {
            $message = 'Notification marked as read.';
        }
        $stmt->close();
    } elseif ($_POST['action'] === 'mark_all_read') {
        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1, updated_on = NOW() WHERE user_id = ? AND is_read = 0');
        $stmt->bind_param('i', $residentId);
        if ($stmt->execute()) {
            $message = 'All notifications marked as read.';
        }
        $stmt->close();
    }
}

$total = fetch_scalar($conn, 'SELECT COUNT(*) AS count FROM notifications WHERE user_id = ' . $residentId, 'count');
$unread = fetch_scalar($conn, 'SELECT COUNT(*) AS count FROM notifications WHERE user_id = ' . $residentId . ' AND is_read = 0', 'count');

$notifications = [];
$sql = "SELECT notification_id, message, is_read, created_on, updated_on
        FROM notifications
        WHERE user_id = $residentId
        ORDER BY created_on DESC
        LIMIT 50";
$res = $conn->query($sql);
if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $notifications[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • Notifications</title>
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
            <h3 class="fw-semibold mb-1">Notifications</h3>
            <p class="text-muted mb-0">You have <?php echo number_format($unread); ?> unread of <?php echo number_format($total); ?> total</p>
          </div>
          <form method="post" class="mt-3 mt-sm-0">
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="btn btn-outline-secondary"><i class="ti ti-mail-opened me-2"></i>Mark all as read</button>
          </form>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>

        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">Status</th>
                    <th scope="col">Message</th>
                    <th scope="col">Created</th>
                    <th scope="col">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($notifications)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-5">No notifications yet.</td></tr>
                  <?php else: ?>
                    <?php foreach ($notifications as $n): ?>
                      <tr>
                        <td>
                          <?php if ((int)$n['is_read'] === 1): ?>
                            <span class="badge bg-success">Read</span>
                          <?php else: ?>
                            <span class="badge bg-warning text-dark">Unread</span>
                          <?php endif; ?>
                        </td>
                        <td style="max-width: 500px;">
                          <span class="text-muted small"><?php echo htmlspecialchars($n['message']); ?></span>
                        </td>
                        <td><?php echo format_datetime($n['created_on']); ?></td>
                        <td>
                          <?php if ((int)$n['is_read'] === 0): ?>
                            <form method="post" class="d-inline">
                              <input type="hidden" name="action" value="mark_read">
                              <input type="hidden" name="notification_id" value="<?php echo $n['notification_id']; ?>">
                              <button type="submit" class="btn btn-sm btn-outline-primary">Mark as read</button>
                            </form>
                          <?php else: ?>
                            <span class="text-muted small">—</span>
                          <?php endif; ?>
                        </td>
                      </tr>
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

