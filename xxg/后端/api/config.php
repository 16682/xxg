<?php
/**
 * API配置文件
 */

// 允许跨域
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

date_default_timezone_set('Asia/Shanghai');

// 数据库配置
define('DB_HOST', 'localhost');
define('DB_NAME', 'step_app');
define('DB_USER', 'root');
define('DB_PASS', '');  // 请填写数据库密码
define('DB_CHARSET', 'utf8mb4');

// 创建数据库连接
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        apiResponse(500, "数据库连接失败: " . $e->getMessage());
    }
}

// API响应函数
function apiResponse($code, $message, $data = null) {
    echo json_encode([
        'code' => $code,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 获取POST数据
function getPostData() {
    $data = file_get_contents('php://input');
    return json_decode($data, true) ?? $_POST;
}

// 生成唯一邀请码
function generateInviteCode() {
    return strtoupper(substr(md5(uniqid()), 0, 8));
}

// 检查用户状态
function checkUserStatus($user) {
    if (!$user) {
        apiResponse(404, '用户不存在');
    }
    
    if ($user['status'] == 0) {
        apiResponse(403, '账户已被禁用，请联系管理员');
    }
    
    return true;
}
?>
