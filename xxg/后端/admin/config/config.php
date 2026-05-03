<?php
/**
 * 系统配置文件
 */

// 时区设置
date_default_timezone_set('Asia/Shanghai');

// 会话设置
session_start();

// 系统配置
define('SITE_NAME', '微信步数修改管理后台');
define('ADMIN_PATH', '/admin');
define('UPLOAD_PATH', '../uploads/');

// 管理员账号（默认）
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'admin123'); // 建议使用密码哈希

// 引入数据库配置
require_once 'database.php';

// 检查登录状态
function checkLogin() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: login.php');
        exit;
    }
}

// 返回JSON响应
function jsonResponse($success, $message, $data = null) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 记录管理员操作日志
function logAdminAction($action, $details = '') {
    try {
        $db = getDBConnection();
        $admin_name = $_SESSION['admin_username'] ?? 'admin';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        
        $stmt = $db->prepare("INSERT INTO admin_log (admin_name, action, details, ip) VALUES (?, ?, ?, ?)");
        $stmt->execute([$admin_name, $action, $details, $ip]);
    } catch (Exception $e) {
        // 日志记录失败不影响主流程
        error_log('Admin log error: ' . $e->getMessage());
    }
}
?>
