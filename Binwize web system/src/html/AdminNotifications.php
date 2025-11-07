<?php
require __DIR__ . '/includes/auth.php';
require_admin_login();

require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/helpers.php';

$currentPage = 'notifications';
$admin = current_admin();
$adminId = (int)$admin['user_id'];
$message = null;

// Handle mark as read (for admin's own notifications)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'mark_read' && isset($_POST['notification_id'])) {
        $notifId = (int)$_POST['notification_id'];
        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1, updated_on = NOW() WHERE notification_id = ? AND user_id = ?');
        $stmt->bind_param('ii', $notifId, $adminId);
        if ($stmt->execute()) {
            $message = 'Notification marked as read.';
        }
        $stmt->close();
    } elseif ($_POST['action'] === 'mark_all_read') {
        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1, updated_on = NOW() WHERE user_id = ? AND is_read = 0');
        $stmt->bind_param('i', $adminId);
        if ($stmt->execute()) {
            $message = 'All your notifications marked as read.';
        }
        $stmt->close();
    }
}

$totalNotifications = fetch_scalar($conn, 'SELECT COUNT(*) AS count FROM notifications', 'count');
$unreadNotifications = fetch_scalar($conn, 'SELECT COUNT(*) AS count FROM notifications WHERE is_read = 0', 'count');
$recent24h = fetch_scalar($conn, 'SELECT COUNT(*) AS count FROM notifications WHERE created_on >= DATE_SUB(NOW(), INTERVAL 1 DAY)', 'count');
$myUnread = fetch_scalar($conn, 'SELECT COUNT(*) AS count FROM notifications WHERE user_id = ' . $adminId . ' AND is_read = 0', 'count');

$notifications = [];
$notificationsSql = "SELECT n.notification_id, n.message, n.is_read, n.created_on, n.updated_on,
                            u.user_id, u.name AS user_name, u.role
                     FROM notifications n
                     LEFT JOIN users u ON n.user_id = u.user_id
                     ORDER BY n.created_on DESC
                     LIMIT 40";
$notifResult = $conn->query($notificationsSql);
if ($notifResult && $notifResult->num_rows > 0) {
    while ($row = $notifResult->fetch_assoc()) {
        $notifications[] = $row;
    }
}

$conn->close();

?><!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BinWize • Notifications Center</title>
  <link rel="shortcut icon" type="image/png" href="../assets/images/logos/favicon.png" />
  <link rel="stylesheet" href="../assets/css/styles.min.css" />
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="body-wrapper">
      <?php include __DIR__ . '/includes/topbar.php'; ?>

      <div class="container-fluid py-4">
        <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between mb-4">
          <div>
            <h3 class="fw-semibold mb-1">System Notifications</h3>
            <p class="text-muted mb-0">Monitor unread alerts across admins, officers, and residents.</p>
          </div>
          <form method="post" class="mt-3 mt-sm-0">
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="btn btn-outline-secondary"><i class="ti ti-mail-opened me-2"></i>Mark my notifications as read</button>
          </form>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>

        <div class="row g-3 mb-4">
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Total Notifications</span>
                <h4 class="fw-bold mt-2 mb-0"><?php echo number_format($totalNotifications); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Unread (All Users)</span>
                <h4 class="fw-bold mt-2 mb-0 text-warning"><?php echo number_format($unreadNotifications); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Unread (You)</span>
                <h4 class="fw-bold mt-2 mb-0 text-info"><?php echo number_format($myUnread); ?></h4>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm">
              <div class="card-body">
                <span class="text-uppercase small text-muted fw-semibold">Last 24 Hours</span>
                <h4 class="fw-bold mt-2 mb-0 text-success"><?php echo number_format($recent24h); ?></h4>
              </div>
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm">
          <div class="card-body">
            <div class="d-flex flex-column flex-lg-row gap-3 align-items-start align-items-lg-center justify-content-between mb-3">
              <div>
                <h5 class="card-title fw-semibold mb-1">Recent Activity</h5>
                <p class="text-muted mb-0">Last 40 notifications system-wide.</p>
              </div>
              <div class="d-flex flex-column flex-sm-row gap-3 w-100 w-sm-auto">
                <div class="input-group">
                  <span class="input-group-text bg-white"><i class="ti ti-search"></i></span>
                  <input type="text" class="form-control" placeholder="Search notifications" disabled>
                </div>
                <select class="form-select" disabled>
                  <option selected>Filter by role</option>
                </select>
              </div>
            </div>
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead>
                  <tr>
                    <th scope="col">Status</th>
                    <th scope="col">Message</th>
                    <th scope="col">Recipient</th>
                    <th scope="col">Role</th>
                    <th scope="col">Created</th>
                    <th scope="col">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($notifications)): ?>
                    <tr>
                      <td colspan="6" class="text-center text-muted py-5">No notifications recorded.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($notifications as $notification): ?>
                      <tr>
                        <td>
                          <?php if ((int)$notification['is_read'] === 1): ?>
                            <span class="badge bg-success">Read</span>
                          <?php else: ?>
                            <span class="badge bg-warning text-dark">Unread</span>
                          <?php endif; ?>
                        </td>
                        <td style="max-width: 400px;">
                          <span class="d-block fw-semibold">#<?php echo htmlspecialchars($notification['notification_id']); ?></span>
                          <span class="text-muted small"><?php echo htmlspecialchars($notification['message']); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($notification['user_name'] ?? 'Unknown user'); ?></td>
                        <td class="text-uppercase small fw-semibold text-muted"><?php echo htmlspecialchars($notification['role'] ?? ''); ?></td>
                        <td><?php echo format_datetime($notification['created_on']); ?></td>
                        <td>
                          <?php if ((int)$notification['user_id'] === $adminId && (int)$notification['is_read'] === 0): ?>
                            <form method="post" class="d-inline">
                              <input type="hidden" name="action" value="mark_read">
                              <input type="hidden" name="notification_id" value="<?php echo $notification['notification_id']; ?>">
                              <button type="submit" class="btn btn-sm btn-outline-primary">Mark as read</button>
                            </form>
                          <?php elseif ((int)$notification['user_id'] === $adminId): ?>
                            <span class="text-muted small">Your notification</span>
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
            <div class="text-muted small mt-3">You can mark your own notifications as read. Other users' notifications are shown for monitoring purposes.</div>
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

