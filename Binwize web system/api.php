<?php

// Enable error reporting for debugging (but don't display errors as HTML)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors - we'll handle them in JSON
ini_set('log_errors', 1); // Log errors to error log

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Set exception handler to return JSON
set_exception_handler(function($exception) {
    error_log("Uncaught exception: " . $exception->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Error: ' . $exception->getMessage()
    ]);
    exit;
});

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    require "functions.php";
    $api = new Functions();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to initialize API: ' . $e->getMessage()]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST["action"];

    switch ($action) {

        // ================= AREAS =================
        case 'createArea':
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            $CreatedBy = $_POST['CreatedBy'] ?? null;
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->createArea($name, $description, $CreatedBy, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'updateArea':
            $area_id = $_POST['area_id'];
            $name = $_POST['name'] ?? '';
            $description = $_POST['description'] ?? '';
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->updateArea($area_id, $name, $description, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'deleteArea':
            $area_id = $_POST['area_id'];
            $value = $api->deleteArea($area_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // ================= USERS =================
        case 'createUser':
            $name = $_POST['name'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'resident';
            $phone = $_POST['phone'] ?? '';
            $area_id = $_POST['area_id'] ?? null;
            $CreatedBy = $_POST['CreatedBy'] ?? null;
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->createUser($name, $email, $password, $role, $phone, $area_id, $CreatedBy, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'updateUser':
            $user_id = $_POST['user_id'];
            $name = $_POST['name'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'resident';
            $phone = $_POST['phone'] ?? '';
            $area_id = $_POST['area_id'] ?? null;
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->updateUser($user_id, $name, $email, $password, $role, $phone, $area_id, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'deleteUser':
            try {
                $user_id = $_POST['user_id'] ?? null;
                $value = $api->deleteUser($user_id);
                if (strpos($value, 'Error:') === 0) {
                    echo json_encode(['status' => 'error', 'message' => $value]);
                } else {
                    echo json_encode(['status' => 'success', 'data' => $value]);
                }
            } catch (Exception $e) {
                error_log("deleteUser API Exception: " . $e->getMessage());
                $errorMsg = "Error: Cannot delete user. This user has related records. Please remove or reassign related data first.";
                if (strpos($e->getMessage(), 'foreign key constraint') !== false || strpos($e->getMessage(), 'Cannot delete') !== false) {
                    echo json_encode(['status' => 'error', 'message' => $errorMsg]);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
                }
            }
            break;

        // ================= REPORTS =================
        case 'createReport':
            $user_id = $_POST['user_id'] ?? null;
            $area_id = $_POST['area_id'] ?? null;
            $description = $_POST['description'] ?? '';
            $photo = $_POST['photo'] ?? '';
            $status = $_POST['status'] ?? 'Pending';
            $assigned_officer_id = $_POST['assigned_officer_id'] ?? null;
            $CreatedBy = $_POST['CreatedBy'] ?? null;
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->createReport($user_id, $area_id, $description, $photo, $status, $assigned_officer_id, $CreatedBy, $UpdatedBy);
            if (strpos($value, 'Error:') === 0) {
                echo json_encode(['status' => 'error', 'message' => $value]);
            } else {
                echo json_encode(['status' => 'success', 'data' => $value]);
            }
            break;

        case 'updateReport':
            $report_id = $_POST['report_id'];
            $description = $_POST['description'] ?? '';
            $status = $_POST['status'] ?? '';
            $assigned_officer_id = $_POST['assigned_officer_id'] ?? null;
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->updateReport($report_id, $description, $status, $assigned_officer_id, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'deleteReport':
            $report_id = $_POST['report_id'];
            $value = $api->deleteReport($report_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // ================= OFFICER TASKS =================
        case 'createOfficerTask':
            $report_id = $_POST['report_id'];
            $officer_id = $_POST['officer_id'];
            $status = $_POST['status'] ?? 'In Progress';
            $photo_after = $_POST['photo_after'] ?? '';
            $CreatedBy = $_POST['CreatedBy'] ?? null;
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->createOfficerTask($report_id, $officer_id, $status, $photo_after, $CreatedBy, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'updateOfficerTask':
            $task_id = $_POST['task_id'];
            $status = $_POST['status'] ?? '';
            $photo_after = $_POST['photo_after'] ?? '';
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->updateOfficerTask($task_id, $status, $photo_after, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'deleteOfficerTask':
            $task_id = $_POST['task_id'];
            $value = $api->deleteOfficerTask($task_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // ================= AUTHENTICATION =================
        case 'login':
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $value = $api->login($email, $password);
           if ($value) {
        // user found
        echo json_encode(['status' => 'success', 'data' => $value]);
        } else {
            // invalid credentials
            echo json_encode(['status' => 'error', 'message' => 'Invalid email or password']);
        }
            break;

        case 'logout':
            $value = $api->logout();
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'sendResetCode':
            $email = $_POST['email'] ?? '';
            try {
                $value = $api->sendResetCode($email);
                if ($value) {
                    echo json_encode(['status' => 'success', 'data' => $value]);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Email not found']);
                }
            } catch (Exception $e) {
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            break;

        case 'verifyResetCode':
            $email = $_POST['email'] ?? '';
            $code = $_POST['code'] ?? '';
            try {
                $value = $api->verifyResetCode($email, $code);
                if ($value) {
                    echo json_encode(['status' => 'success', 'data' => 'Code verified']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Invalid or expired code']);
                }
            } catch (Exception $e) {
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            break;

        case 'resetPassword':
            $email = $_POST['email'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $code = $_POST['code'] ?? '';
            try {
                $value = $api->resetPassword($email, $new_password, $code);
                if ($value) {
                    echo json_encode(['status' => 'success', 'data' => 'Password reset successfully']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Failed to reset password']);
                }
            } catch (Exception $e) {
                echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            }
            break;

        // ================= SCHEDULES =================
        case 'createSchedule':
            $area_id = $_POST['area_id'];
            $officer_id = $_POST['officer_id'];
            $collection_day = $_POST['collection_day'] ?? '';
            $time_slot = $_POST['time_slot'] ?? '';
            $CreatedBy = $_POST['CreatedBy'] ?? null;
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->createSchedule($area_id, $officer_id, $collection_day, $time_slot, $CreatedBy, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'updateSchedule':
            $schedule_id = $_POST['schedule_id'];
            $collection_day = $_POST['collection_day'] ?? '';
            $time_slot = $_POST['time_slot'] ?? '';
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->updateSchedule($schedule_id, $collection_day, $time_slot, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'deleteSchedule':
            $schedule_id = $_POST['schedule_id'];
            $value = $api->deleteSchedule($schedule_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // ================= NOTIFICATIONS =================
        case 'createNotification':
            $user_id = $_POST['user_id'];
            $message = $_POST['message'] ?? '';
            $is_read = $_POST['is_read'] ?? 0;
            $CreatedBy = $_POST['CreatedBy'] ?? null;
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->createNotification($user_id, $message, $is_read, $CreatedBy, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'updateNotification':
            $notification_id = $_POST['notification_id'];
            $message = $_POST['message'] ?? '';
            $is_read = $_POST['is_read'] ?? 0;
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->updateNotification($notification_id, $message, $is_read, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'deleteNotification':
            $notification_id = $_POST['notification_id'];
            $value = $api->deleteNotification($notification_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // ================= RATINGS =================
        case 'createRating':
            $report_id = $_POST['report_id'];
            $user_id = $_POST['user_id'];
            $stars = $_POST['stars'] ?? 0;
            $feedback = $_POST['feedback'] ?? '';
            $CreatedBy = $_POST['CreatedBy'] ?? null;
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->createRating($report_id, $user_id, $stars, $feedback, $CreatedBy, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'updateRating':
            $rating_id = $_POST['rating_id'];
            $stars = $_POST['stars'] ?? 0;
            $feedback = $_POST['feedback'] ?? '';
            $UpdatedBy = $_POST['UpdatedBy'] ?? null;
            $value = $api->updateRating($rating_id, $stars, $feedback, $UpdatedBy);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'deleteRating':
            $rating_id = $_POST['rating_id'];
            $value = $api->deleteRating($rating_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // ================= GET/RETRIEVE ENDPOINTS =================
        
        // Areas
        case 'getAllAreas':
            $value = $api->getAllAreas();
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getAreaById':
            $area_id = $_POST['area_id'];
            $value = $api->getAreaById($area_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // Users
        case 'getAllUsers':
            $value = $api->getAllUsers();
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getUserById':
            $user_id = $_POST['user_id'] ?? null;
            $value = $api->getUserById($user_id);
            if ($value) {
                echo json_encode(['status' => 'success', 'data' => $value]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'User not found']);
            }
            break;

        case 'getUsersByRole':
            $role = $_POST['role'];
            $value = $api->getUsersByRole($role);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // Reports
        case 'getAllReports':
            $value = $api->getAllReports();
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getReportsByUserId':
            $user_id = $_POST['user_id'];
            $value = $api->getReportsByUserId($user_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getReportsByStatus':
            $status = $_POST['status'];
            $value = $api->getReportsByStatus($status);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getReportById':
            $report_id = $_POST['report_id'];
            $value = $api->getReportById($report_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // Officer Tasks
        case 'getAllOfficerTasks':
            $value = $api->getAllOfficerTasks();
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getOfficerTasksByOfficerId':
            $officer_id = $_POST['officer_id'];
            $value = $api->getOfficerTasksByOfficerId($officer_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getOfficerTasksByStatus':
            $status = $_POST['status'];
            $value = $api->getOfficerTasksByStatus($status);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // Schedules
        case 'getAllSchedules':
            $value = $api->getAllSchedules();
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getSchedulesByOfficerId':
            $officer_id = $_POST['officer_id'];
            $value = $api->getSchedulesByOfficerId($officer_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getSchedulesByAreaId':
            $area_id = $_POST['area_id'];
            $value = $api->getSchedulesByAreaId($area_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // Notifications
        case 'getAllNotifications':
            $value = $api->getAllNotifications();
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getNotificationsByUserId':
            $user_id = $_POST['user_id'];
            $value = $api->getNotificationsByUserId($user_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getUnreadNotificationsByUserId':
            $user_id = $_POST['user_id'];
            $value = $api->getUnreadNotificationsByUserId($user_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // Ratings
        case 'getAllRatings':
            $value = $api->getAllRatings();
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getRatingsByReportId':
            $report_id = $_POST['report_id'];
            $value = $api->getRatingsByReportId($report_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getRatingsByUserId':
            $user_id = $_POST['user_id'];
            $value = $api->getRatingsByUserId($user_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        // ================= DASHBOARD ENDPOINTS =================
        
        case 'getResidentDashboard':
            $user_id = $_POST['user_id'];
            $value = $api->getResidentDashboard($user_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getOfficerDashboard':
            $officer_id = $_POST['officer_id'];
            $value = $api->getOfficerDashboard($officer_id);
            echo json_encode(['status' => 'success', 'data' => $value]);
            break;

        case 'getAdminDashboard':
            try {
                $value = $api->getAdminDashboard();
                echo json_encode(['status' => 'success', 'data' => $value]);
            } catch (Exception $e) {
                echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            }
            break;

        case 'test':
            echo json_encode(['status' => 'success', 'data' => ['message' => 'API is working!', 'timestamp' => date('Y-m-d H:i:s')]]);
            break;

        // ================= DEFAULT =================
        default:
            echo json_encode(['status' => 'error', 'message' => 'Action not found: ' . $action]);
            break;
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method: ' . $_SERVER["REQUEST_METHOD"]]);
}
