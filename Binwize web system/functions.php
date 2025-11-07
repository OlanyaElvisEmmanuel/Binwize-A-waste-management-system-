<?php
class Functions {

    private $db_server = "localhost";
    private $db_username = "root";
    private $db_password = "";
    private $db_name = "binwize";
    public $conn;

    function __construct() {
        $this->conn = new mysqli($this->db_server, $this->db_username, $this->db_password, $this->db_name);
        if ($this->conn->connect_error) {
            error_log("Database connection failed: " . $this->conn->connect_error);
            throw new Exception("Database connection failed: " . $this->conn->connect_error);
        }
    }

    
    /// ================= AREAS =================
    function createArea($name, $description, $CreatedBy, $UpdatedBy){
        $sql = "INSERT INTO `areas`(`name`, `description`, `created_by`, `updated_by`) 
                VALUES ('$name', '$description', '$CreatedBy', '$UpdatedBy')";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not inserted";
    }

    function updateArea($area_id, $name, $description, $UpdatedBy){
        $sql = "UPDATE `areas` SET `name`='$name', `description`='$description', 
                `updated_by`='$UpdatedBy', `updated_on`=NOW() WHERE `area_id`=$area_id";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not updated";
    }

    function deleteArea($area_id){
        $sql = "DELETE FROM `areas` WHERE area_id=$area_id";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not deleted";
    }
    
    /// ================= USERS =================
    function register($name, $email, $password, $role, $phone, $area_id, $CreatedBy, $UpdatedBy){
        $sql = "INSERT INTO `users`(`name`, `email`, `password`, `role`, `phone`, `area_id`, `created_by`, `updated_by`) 
                VALUES ('$name', '$email', '$password', '$role', '$phone', '$area_id', '$CreatedBy', '$UpdatedBy')";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not inserted";
    }
    function createUser($name, $email, $password, $role, $phone, $area_id, $CreatedBy, $UpdatedBy){
        $sql = "INSERT INTO `users`(`name`, `email`, `password`, `role`, `phone`, `area_id`, `created_by`, `updated_by`) 
                VALUES ('$name', '$email', '$password', '$role', '$phone', '$area_id', '$CreatedBy', '$UpdatedBy')";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not inserted";
    }

    function updateUser($user_id, $name, $email, $password, $role, $phone, $area_id, $UpdatedBy){
        // Build update SQL dynamically based on whether password is provided
        if (!empty($password) && $password !== '') {
            $sql = "UPDATE `users` SET `name`='$name', `email`='$email', `password`='$password', 
                    `role`='$role', `phone`='$phone'";
            
            // Handle area_id - set to NULL if empty string
            if ($area_id !== '' && $area_id !== null) {
                $sql .= ", `area_id`='$area_id'";
            } else {
                $sql .= ", `area_id`=NULL";
            }
            
            $sql .= ", `updated_by`='$UpdatedBy', `updated_on`=NOW() WHERE `user_id`=$user_id";
        } else {
            $sql = "UPDATE `users` SET `name`='$name', `email`='$email', 
                    `role`='$role', `phone`='$phone'";
            
            // Handle area_id - set to NULL if empty string
            if ($area_id !== '' && $area_id !== null) {
                $sql .= ", `area_id`='$area_id'";
            } else {
                $sql .= ", `area_id`=NULL";
            }
            
            $sql .= ", `updated_by`='$UpdatedBy', `updated_on`=NOW() WHERE `user_id`=$user_id";
        }
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not updated";
    }

    function deleteUser($user_id){
        // Validate user_id
        if (empty($user_id) || $user_id === null) {
            return "Error: user_id is required";
        }
        
        // Escape user_id to prevent SQL injection
        $escapedUserId = $this->conn->real_escape_string($user_id);
        
        // Check if user exists
        $checkSql = "SELECT user_id FROM users WHERE user_id='$escapedUserId'";
        $checkQuery = $this->conn->query($checkSql);
        if (!$checkQuery || $checkQuery->num_rows === 0) {
            return "Error: User not found";
        }
        
        // Check for related records that would prevent deletion
        $relatedRecords = [];
        
        // Check reports
        $reportsSql = "SELECT COUNT(*) as count FROM reports WHERE user_id='$escapedUserId'";
        $reportsQuery = $this->conn->query($reportsSql);
        if ($reportsQuery) {
            $reportsRow = $reportsQuery->fetch_assoc();
            if ($reportsRow['count'] > 0) {
                $relatedRecords[] = "reports ({$reportsRow['count']})";
            }
        }
        
        // Check notifications
        $notifSql = "SELECT COUNT(*) as count FROM notifications WHERE user_id='$escapedUserId'";
        $notifQuery = $this->conn->query($notifSql);
        if ($notifQuery) {
            $notifRow = $notifQuery->fetch_assoc();
            if ($notifRow['count'] > 0) {
                $relatedRecords[] = "notifications ({$notifRow['count']})";
            }
        }
        
        // Check officer_tasks (as officer)
        $tasksSql = "SELECT COUNT(*) as count FROM officer_tasks WHERE officer_id='$escapedUserId'";
        $tasksQuery = $this->conn->query($tasksSql);
        if ($tasksQuery) {
            $tasksRow = $tasksQuery->fetch_assoc();
            if ($tasksRow['count'] > 0) {
                $relatedRecords[] = "assigned tasks ({$tasksRow['count']})";
            }
        }
        
        // Check reports (as assigned officer)
        $assignedReportsSql = "SELECT COUNT(*) as count FROM reports WHERE assigned_officer_id='$escapedUserId'";
        $assignedReportsQuery = $this->conn->query($assignedReportsSql);
        if ($assignedReportsQuery) {
            $assignedReportsRow = $assignedReportsQuery->fetch_assoc();
            if ($assignedReportsRow['count'] > 0) {
                $relatedRecords[] = "assigned reports ({$assignedReportsRow['count']})";
            }
        }
        
        // If there are related records, return error
        if (!empty($relatedRecords)) {
            return "Error: Cannot delete user. This user has related records: " . implode(", ", $relatedRecords) . ". Please remove or reassign related data first.";
        }
        
        // Try to delete user
        // Note: We've already checked for related records above, so this should work
        // But we'll still handle any unexpected errors
        $sql = "DELETE FROM `users` WHERE user_id='$escapedUserId'";
        $query = $this->conn->query($sql);
        
        if (!$query) {
            $error = $this->conn->error;
            error_log("deleteUser SQL Error: " . $error . " | SQL: " . $sql);
            
            // Check if it's a foreign key constraint error
            if (strpos($error, 'foreign key constraint') !== false || 
                strpos($error, 'Cannot delete') !== false || 
                strpos($error, 'Cannot delete or update') !== false) {
                return "Error: Cannot delete user. This user has related records. Please remove or reassign related data first.";
            }
            
            return "Error: " . $error;
        }
        
        return "successfully";
    }

    /// ================= LOGIN / LOGOUT / RESET =================
    function login($email, $password){
        $escapedEmail = $this->conn->real_escape_string($email);
        $escapedPassword = $this->conn->real_escape_string($password);
        $sql = "SELECT u.user_id, u.name, u.email, u.role, u.phone, u.area_id, a.name as area_name, a.description as area_description 
                FROM users u 
                LEFT JOIN areas a ON u.area_id = a.area_id 
                WHERE u.email='$escapedEmail' AND u.password='$escapedPassword'";
        $query = $this->conn->query($sql);
        if ($query && $query->num_rows > 0) {
            $user = $query->fetch_assoc();
            session_start();
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            return $user;
        } else {
            return null;
        }
    }

    function logout(){
        session_start();
        session_unset();
        session_destroy();
        return "logout successful";
    }

    function resetPassword($email, $new_password){
        $sql = "UPDATE users SET password='$new_password', updated_on=NOW() WHERE email='$email'";
        $query = $this->conn->query($sql);
        return $query ? "password updated successfully" : "error updating password";
    }

    /// ================= REPORTS =================
    function createReport($user_id, $area_id, $description, $photo, $status, $assigned_officer_id, $CreatedBy, $UpdatedBy){
        // Validate required fields
        if (empty($user_id) || $user_id === null) {
            return "Error: user_id is required";
        }
        if (empty($area_id) || $area_id === null) {
            return "Error: area_id is required";
        }
        if (empty($CreatedBy) || $CreatedBy === null) {
            return "Error: CreatedBy is required";
        }
        if (empty($UpdatedBy) || $UpdatedBy === null) {
            return "Error: UpdatedBy is required";
        }
        
        // Escape SQL values to prevent injection and handle special characters
        $user_id = $this->conn->real_escape_string($user_id);
        $area_id = $this->conn->real_escape_string($area_id);
        $description = $this->conn->real_escape_string($description ?? '');
        $status = $this->conn->real_escape_string($status ?? 'Pending');
        $CreatedBy = $this->conn->real_escape_string($CreatedBy);
        $UpdatedBy = $this->conn->real_escape_string($UpdatedBy);
        
        // Handle photo - truncate if too long, but ensure we don't break base64 encoding
        $photo = $photo ?? '';
        if (strlen($photo) > 1000000) { // Limit to ~750KB original image (~1MB base64)
            // Remove data URI prefix if present to get just base64
            $base64Data = $photo;
            if (strpos($photo, 'base64,') !== false) {
                $base64Data = substr($photo, strpos($photo, 'base64,') + 7);
            }
            
            // Truncate to nearest multiple of 4 to preserve base64 padding
            $maxLength = 1000000;
            $truncatedLength = $maxLength - ($maxLength % 4);
            $base64Data = substr($base64Data, 0, $truncatedLength);
            
            // Reconstruct with proper prefix
            if (strpos($photo, 'data:image') !== false) {
                $prefix = substr($photo, 0, strpos($photo, 'base64,') + 7);
                $photo = $prefix . $base64Data;
            } else {
                $photo = $base64Data;
            }
            
            error_log("Photo truncated from " . strlen($photo ?? '') . " to " . strlen($photo) . " bytes");
        }
        $photo = $this->conn->real_escape_string($photo);
        
        // Ensure nullable FK assigned_officer_id is inserted as NULL when not provided
        $assignedValue = ($assigned_officer_id !== null && $assigned_officer_id !== '') ? "'" . $this->conn->real_escape_string($assigned_officer_id) . "'" : "NULL";
        
        $sql = "INSERT INTO `reports`(`user_id`, `area_id`, `description`, `photo`, `status`, `assigned_officer_id`, `created_by`, `updated_by`) 
                VALUES ('$user_id', '$area_id', '$description', '$photo', '$status', $assignedValue, '$CreatedBy', '$UpdatedBy')";
        $query = $this->conn->query($sql);
        if (!$query) {
            $error = $this->conn->error;
            error_log("createReport SQL Error: " . $error . " | SQL: " . $sql);
            return "Error: " . $error;
        }

        // Get the inserted report ID
        $reportId = $this->conn->insert_id;
        
        // If an officer was assigned at creation time, create the corresponding officer task
        if ($assigned_officer_id !== null && $assigned_officer_id !== '') {
            $escapedOfficerId = $this->conn->real_escape_string($assigned_officer_id);
            // Insert task as Pending; if a task already exists for this report, update it
            $taskSql = "INSERT INTO `officer_tasks`(`report_id`, `officer_id`, `status`, `created_by`, `updated_by`) 
                        VALUES ($reportId, '$escapedOfficerId', 'Pending', '$CreatedBy', '$UpdatedBy')
                        ON DUPLICATE KEY UPDATE `officer_id`=VALUES(`officer_id`), `status`='Pending', `updated_by`=VALUES(`updated_by`), `updated_on`=NOW()";
            $taskQuery = $this->conn->query($taskSql);
            if (!$taskQuery) {
                error_log("createReport: Failed to create officer task: " . $this->conn->error);
            }
        }

        // Create admin notifications for the new report
        // Since user_id cannot be NULL, we'll create notifications for all admin users
        // Note: If notification creation fails, we still return success since the report was created
        try {
            $message = "New report submitted: #$reportId";
            $escapedMessage = $this->conn->real_escape_string($message);
            
            // Get all admin users
            $adminSql = "SELECT user_id FROM users WHERE role='admin'";
            $adminQuery = $this->conn->query($adminSql);
            
            if ($adminQuery && $adminQuery->num_rows > 0) {
                while ($admin = $adminQuery->fetch_assoc()) {
                    $adminUserId = $this->conn->real_escape_string($admin['user_id']);
                    $notifSql = "INSERT INTO `notifications`(`user_id`, `message`, `is_read`, `created_by`, `updated_by`) 
                                 VALUES ('$adminUserId', '$escapedMessage', 0, '$CreatedBy', '$UpdatedBy')";
                    $notifQuery = $this->conn->query($notifSql);
                    if (!$notifQuery) {
                        error_log("createReport: Failed to create notification for admin {$adminUserId}: " . $this->conn->error);
                    }
                }
            }
        } catch (Exception $e) {
            error_log("createReport: Exception creating notifications: " . $e->getMessage());
            // Don't fail the whole operation if notification fails
        }

        return "successfully";
    }

    function updateReport($report_id, $description, $status, $assigned_officer_id, $UpdatedBy){
        $assignedValue = ($assigned_officer_id !== null && $assigned_officer_id !== '') ? "'$assigned_officer_id'" : "NULL";
        $sql = "UPDATE `reports` SET `description`='$description', `status`='$status', 
                `assigned_officer_id`=$assignedValue, `updated_by`='$UpdatedBy', `updated_on`=NOW() 
                WHERE `report_id`=$report_id";
        $query = $this->conn->query($sql);
        if (!$query) {
            return "not updated";
        }

        // When assigning an officer, ensure an officer_tasks row exists and is synced
        if ($assigned_officer_id !== null && $assigned_officer_id !== '') {
            $taskSql = "INSERT INTO `officer_tasks`(`report_id`, `officer_id`, `status`, `created_by`, `updated_by`) 
                        VALUES ($report_id, '$assigned_officer_id', '$status', '$UpdatedBy', '$UpdatedBy')
                        ON DUPLICATE KEY UPDATE `officer_id`=VALUES(`officer_id`), `status`=VALUES(`status`), `updated_by`=VALUES(`updated_by`), `updated_on`=NOW()";
            $this->conn->query($taskSql);

            // Create a notification for the assigned officer
            try {
                $reportInfoSql = "SELECT r.description, a.name as area_name 
                                  FROM reports r 
                                  LEFT JOIN areas a ON r.area_id = a.area_id 
                                  WHERE r.report_id = $report_id";
                $reportInfo = $this->conn->query($reportInfoSql);
                $descriptionText = '';
                $areaName = '';
                if ($reportInfo && $reportInfo->num_rows > 0) {
                    $infoRow = $reportInfo->fetch_assoc();
                    $descriptionText = $infoRow['description'] ?? '';
                    $areaName = $infoRow['area_name'] ?? '';
                }

                $summary = trim($descriptionText) !== '' ? $descriptionText : "Report #{$report_id}";
                if ($areaName !== '') {
                    $summary .= " ({$areaName})";
                }
                $message = $this->conn->real_escape_string("You have been assigned a new task: {$summary}");

                $notifSql = "INSERT INTO `notifications`(`user_id`, `message`, `is_read`, `created_by`, `updated_by`) 
                             VALUES ('$assigned_officer_id', '$message', 0, '$UpdatedBy', '$UpdatedBy')";
                $this->conn->query($notifSql);
            } catch (Exception $e) {
                error_log("updateReport: Failed to create officer notification: " . $e->getMessage());
            }
        }

        return "successfully";
    }

    function deleteReport($report_id){
        $sql = "DELETE FROM `reports` WHERE report_id=$report_id";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not deleted";
    }

    /// ================= OFFICER TASKS =================
    function createOfficerTask($report_id, $officer_id, $status, $photo_after, $CreatedBy, $UpdatedBy){
        $sql = "INSERT INTO `officer_tasks`(`report_id`, `officer_id`, `status`, `photo_after`, `created_by`, `updated_by`) 
                VALUES ('$report_id', '$officer_id', '$status', '$photo_after', '$CreatedBy', '$UpdatedBy')";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not inserted";
    }

    function updateOfficerTask($task_id, $status, $photo_after, $UpdatedBy){
        // Update officer task row
        $escapedStatus = $this->conn->real_escape_string($status ?? '');
        $escapedPhoto = $this->conn->real_escape_string($photo_after ?? '');
        $escapedUpdatedBy = $this->conn->real_escape_string($UpdatedBy ?? '');

        $sql = "UPDATE `officer_tasks` SET `status`='$escapedStatus', `photo_after`='$escapedPhoto', 
                `updated_by`='$escapedUpdatedBy', `updated_on`=NOW() WHERE `task_id`=$task_id";
        $query = $this->conn->query($sql);
        if (!$query) {
            return "not updated";
        }

        // Sync the related report status when the officer submits updates
        try {
            $taskInfoSql = "SELECT report_id, officer_id FROM officer_tasks WHERE task_id=$task_id";
            $taskInfo = $this->conn->query($taskInfoSql);
            if ($taskInfo && $taskInfo->num_rows > 0) {
                $taskRow = $taskInfo->fetch_assoc();
                $reportId = $taskRow['report_id'];
                $officerId = $taskRow['officer_id'];

                $reportStatus = ($escapedStatus === 'Collected') ? 'Collected' : $escapedStatus;
                $reportStatus = $this->conn->real_escape_string($reportStatus);

                $reportSql = "UPDATE `reports` 
                              SET `status`='$reportStatus', `updated_by`='$escapedUpdatedBy', `updated_on`=NOW()
                              WHERE report_id=$reportId";
                $this->conn->query($reportSql);

                // Notify resident about the update
                $notifMessage = '';
                if ($reportStatus === 'Collected') {
                    $notifMessage = "Your waste report #{$reportId} has been collected.";
                } elseif ($reportStatus === 'In Progress') {
                    $notifMessage = "Officer is working on your waste report #{$reportId}.";
                }

                if ($notifMessage !== '') {
                    $notifMessageEscaped = $this->conn->real_escape_string($notifMessage);
                    $residentSql = "SELECT user_id FROM reports WHERE report_id=$reportId";
                    $residentResult = $this->conn->query($residentSql);
                    if ($residentResult && $residentResult->num_rows > 0) {
                        $resident = $residentResult->fetch_assoc();
                        $residentId = $resident['user_id'];
                        $insertNotif = "INSERT INTO `notifications`(`user_id`,`message`,`is_read`,`created_by`,`updated_by`)
                                        VALUES ('$residentId', '$notifMessageEscaped', 0, '$officerId', '$officerId')";
                        $this->conn->query($insertNotif);
                    }
                }
            }
        } catch (Exception $e) {
            error_log("updateOfficerTask: Failed to sync report status: " . $e->getMessage());
        }

        return "successfully";
    }

    function deleteOfficerTask($task_id){
        $sql = "DELETE FROM `officer_tasks` WHERE task_id=$task_id";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not deleted";
    }

    /// ================= SCHEDULES =================
    function createSchedule($area_id, $officer_id, $collection_day, $time_slot, $CreatedBy, $UpdatedBy){
        $sql = "INSERT INTO `schedules`(`area_id`, `officer_id`, `collection_day`, `time_slot`, `created_by`, `updated_by`) 
                VALUES ('$area_id', '$officer_id', '$collection_day', '$time_slot', '$CreatedBy', '$UpdatedBy')";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not inserted";
    }

    function updateSchedule($schedule_id, $collection_day, $time_slot, $UpdatedBy){
        $sql = "UPDATE `schedules` SET `collection_day`='$collection_day', `time_slot`='$time_slot', 
                `updated_by`='$UpdatedBy', `updated_on`=NOW() WHERE `schedule_id`=$schedule_id";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not updated";
    }

    function deleteSchedule($schedule_id){
        $sql = "DELETE FROM `schedules` WHERE schedule_id=$schedule_id";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not deleted";
    }

    /// ================= NOTIFICATIONS =================
    function createNotification($user_id, $message, $is_read, $CreatedBy, $UpdatedBy){
        $sql = "INSERT INTO `notifications`(`user_id`, `message`, `is_read`, `created_by`, `updated_by`) 
                VALUES ('$user_id', '$message', '$is_read', '$CreatedBy', '$UpdatedBy')";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not inserted";
    }

    function updateNotification($notification_id, $message, $is_read, $UpdatedBy){
        $sql = "UPDATE `notifications` SET `message`='$message', `is_read`='$is_read', 
                `updated_by`='$UpdatedBy', `updated_on`=NOW() WHERE `notification_id`=$notification_id";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not updated";
    }

    function deleteNotification($notification_id){
        $sql = "DELETE FROM `notifications` WHERE notification_id=$notification_id";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not deleted";
    }

    /// ================= RATINGS =================
    function createRating($report_id, $user_id, $stars, $feedback, $CreatedBy, $UpdatedBy){
        $sql = "INSERT INTO `ratings`(`report_id`, `user_id`, `stars`, `feedback`, `created_by`, `updated_by`) 
                VALUES ('$report_id', '$user_id', '$stars', '$feedback', '$CreatedBy', '$UpdatedBy')";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not inserted";
    }

    function updateRating($rating_id, $stars, $feedback, $UpdatedBy){
        $sql = "UPDATE `ratings` SET `stars`='$stars', `feedback`='$feedback', 
                `updated_by`='$UpdatedBy', `updated_on`=NOW() WHERE `rating_id`=$rating_id";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not updated";
    }

    function deleteRating($rating_id){
        $sql = "DELETE FROM `ratings` WHERE rating_id=$rating_id";
        $query = $this->conn->query($sql);
        return $query ? "successfully" : "not deleted";
    }

    /// ================= GET/RETRIEVE FUNCTIONS =================
    
    // Get all areas
    function getAllAreas(){
        $sql = "SELECT * FROM areas ORDER BY name ASC";
        $query = $this->conn->query($sql);
        $areas = [];
        while($row = $query->fetch_assoc()){
            $areas[] = $row;
        }
        return $areas;
    }

    // Get area by ID
    function getAreaById($area_id){
        $sql = "SELECT * FROM areas WHERE area_id=$area_id";
        $query = $this->conn->query($sql);
        return $query->fetch_assoc();
    }

    // Get all users
    function getAllUsers(){
        $sql = "SELECT u.*, a.name as area_name FROM users u LEFT JOIN areas a ON u.area_id = a.area_id ORDER BY u.name ASC";
        $query = $this->conn->query($sql);
        $users = [];
        while($row = $query->fetch_assoc()){
            $users[] = $row;
        }
        return $users;
    }

    // Get user by ID
    function getUserById($user_id){
        $escapedUserId = $this->conn->real_escape_string($user_id);
        $sql = "SELECT u.*, a.name as area_name, a.description as area_description FROM users u LEFT JOIN areas a ON u.area_id = a.area_id WHERE u.user_id='$escapedUserId'";
        $query = $this->conn->query($sql);
        if ($query) {
            return $query->fetch_assoc();
        }
        return null;
    }

    // Get users by role
    function getUsersByRole($role){
        $sql = "SELECT u.*, a.name as area_name FROM users u LEFT JOIN areas a ON u.area_id = a.area_id WHERE u.role='$role' ORDER BY u.name ASC";
        $query = $this->conn->query($sql);
        $users = [];
        while($row = $query->fetch_assoc()){
            $users[] = $row;
        }
        return $users;
    }

    // Get all reports
    function getAllReports(){
        $sql = "SELECT r.*, u.name as user_name, u.email as user_email, u.phone as user_phone, a.name as area_name, o.name as officer_name 
                FROM reports r 
                LEFT JOIN users u ON r.user_id = u.user_id 
                LEFT JOIN areas a ON r.area_id = a.area_id 
                LEFT JOIN users o ON r.assigned_officer_id = o.user_id 
                ORDER BY r.created_on DESC";
        $query = $this->conn->query($sql);
        $reports = [];
        while($row = $query->fetch_assoc()){
            $reports[] = $row;
        }
        return $reports;
    }

    // Get reports by user ID
    function getReportsByUserId($user_id){
        $sql = "SELECT r.*, u.name as user_name, a.name as area_name, o.name as officer_name 
                FROM reports r 
                LEFT JOIN users u ON r.user_id = u.user_id 
                LEFT JOIN areas a ON r.area_id = a.area_id 
                LEFT JOIN users o ON r.assigned_officer_id = o.user_id 
                WHERE r.user_id=$user_id 
                ORDER BY r.created_on DESC";
        $query = $this->conn->query($sql);
        $reports = [];
        while($row = $query->fetch_assoc()){
            $reports[] = $row;
        }
        return $reports;
    }

    // Get reports by status
    function getReportsByStatus($status){
        $sql = "SELECT r.*, u.name as user_name, a.name as area_name, o.name as officer_name 
                FROM reports r 
                LEFT JOIN users u ON r.user_id = u.user_id 
                LEFT JOIN areas a ON r.area_id = a.area_id 
                LEFT JOIN users o ON r.assigned_officer_id = o.user_id 
                WHERE r.status='$status' 
                ORDER BY r.created_on DESC";
        $query = $this->conn->query($sql);
        $reports = [];
        while($row = $query->fetch_assoc()){
            $reports[] = $row;
        }
        return $reports;
    }

    // Get report by ID
    function getReportById($report_id){
        $sql = "SELECT r.*, u.name as user_name, a.name as area_name, o.name as officer_name 
                FROM reports r 
                LEFT JOIN users u ON r.user_id = u.user_id 
                LEFT JOIN areas a ON r.area_id = a.area_id 
                LEFT JOIN users o ON r.assigned_officer_id = o.user_id 
                WHERE r.report_id=$report_id";
        $query = $this->conn->query($sql);
        return $query->fetch_assoc();
    }

    // Get all officer tasks
    function getAllOfficerTasks(){
        $sql = "SELECT ot.*, r.description as report_description, u.name as officer_name, 
                       r.user_id as reporter_id, ru.name as reporter_name, a.name as area_name
                FROM officer_tasks ot 
                LEFT JOIN reports r ON ot.report_id = r.report_id 
                LEFT JOIN users u ON ot.officer_id = u.user_id 
                LEFT JOIN users ru ON r.user_id = ru.user_id 
                LEFT JOIN areas a ON r.area_id = a.area_id 
                ORDER BY ot.created_on DESC";
        $query = $this->conn->query($sql);
        $tasks = [];
        while($row = $query->fetch_assoc()){
            $tasks[] = $row;
        }
        return $tasks;
    }

    // Get officer tasks by officer ID
    function getOfficerTasksByOfficerId($officer_id){
        $sql = "SELECT ot.*, r.description as report_description, u.name as officer_name, 
                       r.user_id as reporter_id, ru.name as reporter_name, a.name as area_name
                FROM officer_tasks ot 
                LEFT JOIN reports r ON ot.report_id = r.report_id 
                LEFT JOIN users u ON ot.officer_id = u.user_id 
                LEFT JOIN users ru ON r.user_id = ru.user_id 
                LEFT JOIN areas a ON r.area_id = a.area_id 
                WHERE ot.officer_id=$officer_id 
                ORDER BY ot.created_on DESC";
        $query = $this->conn->query($sql);
        $tasks = [];
        while($row = $query->fetch_assoc()){
            $tasks[] = $row;
        }
        return $tasks;
    }

    // Get officer tasks by status
    function getOfficerTasksByStatus($status){
        $sql = "SELECT ot.*, r.description as report_description, u.name as officer_name, 
                       r.user_id as reporter_id, ru.name as reporter_name, a.name as area_name
                FROM officer_tasks ot 
                LEFT JOIN reports r ON ot.report_id = r.report_id 
                LEFT JOIN users u ON ot.officer_id = u.user_id 
                LEFT JOIN users ru ON r.user_id = ru.user_id 
                LEFT JOIN areas a ON r.area_id = a.area_id 
                WHERE ot.status='$status' 
                ORDER BY ot.created_on DESC";
        $query = $this->conn->query($sql);
        $tasks = [];
        while($row = $query->fetch_assoc()){
            $tasks[] = $row;
        }
        return $tasks;
    }

    // Get all schedules
    function getAllSchedules(){
        $sql = "SELECT s.*, a.name as area_name, u.name as officer_name 
                FROM schedules s 
                LEFT JOIN areas a ON s.area_id = a.area_id 
                LEFT JOIN users u ON s.officer_id = u.user_id 
                ORDER BY s.collection_day, s.time_slot";
        $query = $this->conn->query($sql);
        $schedules = [];
        while($row = $query->fetch_assoc()){
            $schedules[] = $row;
        }
        return $schedules;
    }

    // Get schedules by officer ID
    function getSchedulesByOfficerId($officer_id){
        $sql = "SELECT s.*, a.name as area_name, u.name as officer_name 
                FROM schedules s 
                LEFT JOIN areas a ON s.area_id = a.area_id 
                LEFT JOIN users u ON s.officer_id = u.user_id 
                WHERE s.officer_id=$officer_id 
                ORDER BY s.collection_day, s.time_slot";
        $query = $this->conn->query($sql);
        $schedules = [];
        while($row = $query->fetch_assoc()){
            $schedules[] = $row;
        }
        return $schedules;
    }

    // Get schedules by area ID
    function getSchedulesByAreaId($area_id){
        $sql = "SELECT s.*, a.name as area_name, u.name as officer_name 
                FROM schedules s 
                LEFT JOIN areas a ON s.area_id = a.area_id 
                LEFT JOIN users u ON s.officer_id = u.user_id 
                WHERE s.area_id=$area_id 
                ORDER BY s.collection_day, s.time_slot";
        $query = $this->conn->query($sql);
        $schedules = [];
        while($row = $query->fetch_assoc()){
            $schedules[] = $row;
        }
        return $schedules;
    }

    // Get all notifications
    function getAllNotifications(){
        $sql = "SELECT n.*, u.name as user_name 
                FROM notifications n 
                LEFT JOIN users u ON n.user_id = u.user_id 
                ORDER BY n.created_on DESC";
        $query = $this->conn->query($sql);
        $notifications = [];
        while($row = $query->fetch_assoc()){
            $notifications[] = $row;
        }
        return $notifications;
    }

    // Get notifications by user ID
    function getNotificationsByUserId($user_id){
        $escapedUserId = $this->conn->real_escape_string($user_id);
        $sql = "SELECT n.*, u.name as user_name 
                FROM notifications n 
                LEFT JOIN users u ON n.user_id = u.user_id 
                WHERE n.user_id='$escapedUserId' 
                ORDER BY n.created_on DESC";
        $query = $this->conn->query($sql);
        $notifications = [];
        if ($query) {
            while($row = $query->fetch_assoc()){
                $notifications[] = $row;
            }
        }
        return $notifications;
    }

    // Get unread notifications by user ID
    function getUnreadNotificationsByUserId($user_id){
        $sql = "SELECT n.*, u.name as user_name 
                FROM notifications n 
                LEFT JOIN users u ON n.user_id = u.user_id 
                WHERE n.user_id=$user_id AND n.is_read=0 
                ORDER BY n.created_on DESC";
        $query = $this->conn->query($sql);
        $notifications = [];
        while($row = $query->fetch_assoc()){
            $notifications[] = $row;
        }
        return $notifications;
    }

    // Get all ratings
    function getAllRatings(){
        $sql = "SELECT rt.*, r.description as report_description, u.name as user_name, a.name as area_name
                FROM ratings rt 
                LEFT JOIN reports r ON rt.report_id = r.report_id 
                LEFT JOIN users u ON rt.user_id = u.user_id 
                LEFT JOIN areas a ON r.area_id = a.area_id 
                ORDER BY rt.created_on DESC";
        $query = $this->conn->query($sql);
        $ratings = [];
        while($row = $query->fetch_assoc()){
            $ratings[] = $row;
        }
        return $ratings;
    }

    // Get ratings by report ID
    function getRatingsByReportId($report_id){
        $sql = "SELECT rt.*, r.description as report_description, u.name as user_name, a.name as area_name
                FROM ratings rt 
                LEFT JOIN reports r ON rt.report_id = r.report_id 
                LEFT JOIN users u ON rt.user_id = u.user_id 
                LEFT JOIN areas a ON r.area_id = a.area_id 
                WHERE rt.report_id=$report_id 
                ORDER BY rt.created_on DESC";
        $query = $this->conn->query($sql);
        $ratings = [];
        while($row = $query->fetch_assoc()){
            $ratings[] = $row;
        }
        return $ratings;
    }

    // Get ratings by user ID
    function getRatingsByUserId($user_id){
        $sql = "SELECT rt.*, r.description as report_description, u.name as user_name, a.name as area_name
                FROM ratings rt 
                LEFT JOIN reports r ON rt.report_id = r.report_id 
                LEFT JOIN users u ON rt.user_id = u.user_id 
                LEFT JOIN areas a ON r.area_id = a.area_id 
                WHERE rt.user_id=$user_id 
                ORDER BY rt.created_on DESC";
        $query = $this->conn->query($sql);
        $ratings = [];
        while($row = $query->fetch_assoc()){
            $ratings[] = $row;
        }
        return $ratings;
    }

    // ================= DASHBOARD FUNCTIONS =================
    
    // Get admin dashboard data
    function getAdminDashboard(){
        $dashboardData = [];
        
        // Get total reports count
        $sql = "SELECT COUNT(*) as total_reports FROM reports";
        $result = $this->conn->query($sql);
        $dashboardData['total_reports'] = $result ? $result->fetch_assoc()['total_reports'] : 0;
        
        // Get pending reports count
        $sql = "SELECT COUNT(*) as pending_reports FROM reports WHERE status = 'Pending'";
        $result = $this->conn->query($sql);
        $dashboardData['pending_reports'] = $result ? $result->fetch_assoc()['pending_reports'] : 0;
        
        // Get total users count
        $sql = "SELECT COUNT(*) as total_users FROM users";
        $result = $this->conn->query($sql);
        $dashboardData['total_users'] = $result ? $result->fetch_assoc()['total_users'] : 0;
        
        // Get active officers count
        $sql = "SELECT COUNT(*) as active_officers FROM users WHERE role = 'officer'";
        $result = $this->conn->query($sql);
        $dashboardData['active_officers'] = $result ? $result->fetch_assoc()['active_officers'] : 0;
        
        // Get recent activity (latest reports with user info)
        $sql = "SELECT r.report_id, r.description, r.status, r.created_on, 
                       u.name, u.email, a.name as area_name
                FROM reports r 
                JOIN users u ON r.user_id = u.user_id 
                LEFT JOIN areas a ON u.area_id = a.area_id 
                ORDER BY r.created_on DESC 
                LIMIT 10";
        $result = $this->conn->query($sql);
        
        $recent_activity = [];
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $recent_activity[] = [
                    'id' => $row['report_id'],
                    'name' => $row['name'],
                    'area' => $row['area_name'] ?: 'Unknown Area',
                    'status' => $row['status'],
                    'description' => $row['description'],
                    'avatar' => '👤', // Default avatar
                    'created_on' => $row['created_on']
                ];
            }
        }
        $dashboardData['recent_activity'] = $recent_activity;
        
        // Get additional statistics - count both 'Completed' and 'Collected' as completed
        $sql = "SELECT COUNT(*) as completed_reports FROM reports WHERE status IN ('Completed', 'Collected')";
        $result = $this->conn->query($sql);
        $dashboardData['completed_reports'] = $result ? $result->fetch_assoc()['completed_reports'] : 0;
        
        $sql = "SELECT COUNT(*) as in_progress_reports FROM reports WHERE status = 'In Progress'";
        $result = $this->conn->query($sql);
        $dashboardData['in_progress_reports'] = $result ? $result->fetch_assoc()['in_progress_reports'] : 0;
        
        // Get users by role
        $sql = "SELECT role, COUNT(*) as count FROM users GROUP BY role";
        $result = $this->conn->query($sql);
        $users_by_role = [];
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $users_by_role[$row['role']] = $row['count'];
            }
        }
        $dashboardData['users_by_role'] = $users_by_role;

        // Ratings summary for the entire platform
        $sql = "SELECT AVG(stars) as avg_rating, COUNT(*) as rating_count FROM ratings";
        $result = $this->conn->query($sql);
        $avgRating = 0;
        $ratingCount = 0;
        if ($result) {
            $row = $result->fetch_assoc();
            if ($row) {
                $ratingCount = (int)($row['rating_count'] ?? 0);
                $avgRating = isset($row['avg_rating']) && $row['avg_rating'] !== null
                    ? round((float)$row['avg_rating'], 1)
                    : 0;
            }
        }
        $dashboardData['rating_summary'] = [
            'average' => $avgRating,
            'count' => $ratingCount,
        ];

        // Latest ratings with officer and resident context
        $sql = "SELECT r.rating_id, r.stars, r.feedback, r.created_on,
                       rep.report_id, rep.description,
                       officer.user_id as officer_id, officer.name as officer_name,
                       resident.user_id as resident_id, resident.name as resident_name
                FROM ratings r
                JOIN reports rep ON r.report_id = rep.report_id
                LEFT JOIN users officer ON rep.assigned_officer_id = officer.user_id
                LEFT JOIN users resident ON r.user_id = resident.user_id
                ORDER BY r.created_on DESC
                LIMIT 5";
        $result = $this->conn->query($sql);
        $recentRatings = [];
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $recentRatings[] = [
                    'rating_id' => $row['rating_id'],
                    'stars' => (int)$row['stars'],
                    'feedback' => $row['feedback'],
                    'created_on' => $row['created_on'],
                    'report_id' => $row['report_id'],
                    'report_description' => $row['description'],
                    'officer_id' => $row['officer_id'],
                    'officer_name' => $row['officer_name'],
                    'resident_id' => $row['resident_id'],
                    'resident_name' => $row['resident_name'],
                ];
            }
        }
        $dashboardData['recent_ratings'] = $recentRatings;
        
        return $dashboardData;
    }
    
    // Get officer dashboard data
    function getOfficerDashboard($officer_id){
        $dashboardData = [];
        
        // Get officer's assigned reports
        $sql = "SELECT COUNT(*) as assigned_reports FROM reports WHERE assigned_officer_id = $officer_id";
        $result = $this->conn->query($sql);
        $dashboardData['assigned_reports'] = $result ? $result->fetch_assoc()['assigned_reports'] : 0;
        
        // Get officer's pending reports
        $sql = "SELECT COUNT(*) as pending_reports FROM reports WHERE assigned_officer_id = $officer_id AND status = 'Pending'";
        $result = $this->conn->query($sql);
        $dashboardData['pending_reports'] = $result ? $result->fetch_assoc()['pending_reports'] : 0;
        
        // Get officer's completed reports
        $sql = "SELECT COUNT(*) as completed_reports FROM reports WHERE assigned_officer_id = $officer_id AND status = 'Completed'";
        $result = $this->conn->query($sql);
        $dashboardData['completed_reports'] = $result ? $result->fetch_assoc()['completed_reports'] : 0;
        
        // Get officer's recent tasks
        $sql = "SELECT r.report_id, r.description, r.status, r.created_on, 
                       u.name, u.email, a.name as area_name
                FROM reports r 
                JOIN users u ON r.user_id = u.user_id 
                LEFT JOIN areas a ON u.area_id = a.area_id 
                WHERE r.assigned_officer_id = $officer_id 
                ORDER BY r.created_on DESC 
                LIMIT 10";
        $result = $this->conn->query($sql);
        
        $recent_tasks = [];
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $recent_tasks[] = [
                    'id' => $row['report_id'],
                    'name' => $row['name'],
                    'area' => $row['area_name'] ?: 'Unknown Area',
                    'status' => $row['status'],
                    'description' => $row['description'],
                    'avatar' => '👤', // Default avatar
                    'created_on' => $row['created_on']
                ];
            }
        }
        $dashboardData['recent_tasks'] = $recent_tasks;

        // Ratings summary for the officer
        $sql = "SELECT AVG(r.stars) as avg_rating, COUNT(*) as rating_count
                FROM ratings r
                INNER JOIN reports rep ON r.report_id = rep.report_id
                WHERE rep.assigned_officer_id = $officer_id";
        $result = $this->conn->query($sql);
        $avgRating = 0;
        $ratingCount = 0;
        if ($result) {
            $row = $result->fetch_assoc();
            if ($row) {
                $ratingCount = (int)($row['rating_count'] ?? 0);
                $avgRating = isset($row['avg_rating']) && $row['avg_rating'] !== null
                    ? round((float)$row['avg_rating'], 1)
                    : 0;
            }
        }
        $dashboardData['rating_summary'] = [
            'average' => $avgRating,
            'count' => $ratingCount,
        ];

        // Recent ratings for the officer
        $sql = "SELECT r.rating_id, r.stars, r.feedback, r.created_on,
                       rep.report_id, rep.description,
                       resident.user_id as resident_id, resident.name as resident_name
                FROM ratings r
                INNER JOIN reports rep ON r.report_id = rep.report_id
                LEFT JOIN users resident ON r.user_id = resident.user_id
                WHERE rep.assigned_officer_id = $officer_id
                ORDER BY r.created_on DESC
                LIMIT 5";
        $result = $this->conn->query($sql);
        $recentRatings = [];
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $recentRatings[] = [
                    'rating_id' => $row['rating_id'],
                    'stars' => (int)$row['stars'],
                    'feedback' => $row['feedback'],
                    'created_on' => $row['created_on'],
                    'report_id' => $row['report_id'],
                    'report_description' => $row['description'],
                    'resident_id' => $row['resident_id'],
                    'resident_name' => $row['resident_name'],
                ];
            }
        }
        $dashboardData['recent_ratings'] = $recentRatings;
        
        return $dashboardData;
    }
    
    // Get resident dashboard data
    function getResidentDashboard($user_id){
        $dashboardData = [];
        
        // Get resident's reports
        $sql = "SELECT COUNT(*) as total_reports FROM reports WHERE user_id = $user_id";
        $result = $this->conn->query($sql);
        $dashboardData['total_reports'] = $result ? $result->fetch_assoc()['total_reports'] : 0;
        
        // Get resident's pending reports
        $sql = "SELECT COUNT(*) as pending_reports FROM reports WHERE user_id = $user_id AND status = 'Pending'";
        $result = $this->conn->query($sql);
        $dashboardData['pending_reports'] = $result ? $result->fetch_assoc()['pending_reports'] : 0;
        
        // Get resident's completed reports
        $sql = "SELECT COUNT(*) as completed_reports FROM reports WHERE user_id = $user_id AND status = 'Completed'";
        $result = $this->conn->query($sql);
        $dashboardData['completed_reports'] = $result ? $result->fetch_assoc()['completed_reports'] : 0;
        
        // Get resident's in progress reports
        $sql = "SELECT COUNT(*) as in_progress_reports FROM reports WHERE user_id = $user_id AND status = 'In Progress'";
        $result = $this->conn->query($sql);
        $dashboardData['in_progress_reports'] = $result ? $result->fetch_assoc()['in_progress_reports'] : 0;
        
        // Get average rating for resident's reports
        $sql = "SELECT AVG(stars) as avg_rating FROM ratings r 
                JOIN reports rep ON r.report_id = rep.report_id 
                WHERE rep.user_id = $user_id";
        $result = $this->conn->query($sql);
        if ($result) {
            $avgRow = $result->fetch_assoc();
            $avgVal = isset($avgRow['avg_rating']) ? $avgRow['avg_rating'] : null;
            $dashboardData['avg_rating'] = ($avgVal !== null) ? round((float)$avgVal, 1) : 0;
        } else {
            $dashboardData['avg_rating'] = 0;
        }
        
        // Get resident's recent reports
        $sql = "SELECT r.report_id, r.description, r.status, r.created_on, 
                       a.name as area_name
                FROM reports r 
                LEFT JOIN areas a ON r.area_id = a.area_id 
                WHERE r.user_id = $user_id 
                ORDER BY r.created_on DESC 
                LIMIT 10";
        $result = $this->conn->query($sql);
        
        $recent_reports = [];
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $recent_reports[] = [
                    'id' => $row['report_id'],
                    'description' => $row['description'],
                    'area' => $row['area_name'] ?: 'Unknown Area',
                    'status' => $row['status'],
                    'created_on' => $row['created_on']
                ];
            }
        }
        $dashboardData['recent_reports'] = $recent_reports;
        
        return $dashboardData;
    }

} 

$test= new Functions();

?>
