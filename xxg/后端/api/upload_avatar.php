<?php
/**
 * 头像上传接口
 */

// 允许跨域
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

// API响应函数
function apiResponse($code, $message, $data = null) {
    echo json_encode([
        'code' => $code,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 调试信息
error_log('upload_avatar.php - FILES: ' . print_r($_FILES, true));

// 检查是否有文件上传
if (!isset($_FILES['avatar'])) {
    apiResponse(400, '未收到文件，请检查上传参数');
}

if ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => '文件超过服务器限制',
        UPLOAD_ERR_FORM_SIZE => '文件超过表单限制',
        UPLOAD_ERR_PARTIAL => '文件只上传了一部分',
        UPLOAD_ERR_NO_FILE => '没有文件被上传',
        UPLOAD_ERR_NO_TMP_DIR => '服务器临时目录不存在',
        UPLOAD_ERR_CANT_WRITE => '文件写入失败',
        UPLOAD_ERR_EXTENSION => '上传被扩展阻止'
    ];
    $errorCode = $_FILES['avatar']['error'];
    $errorMsg = $errorMessages[$errorCode] ?? '未知错误: ' . $errorCode;
    apiResponse(400, '上传失败: ' . $errorMsg);
}

$file = $_FILES['avatar'];

// 检查文件大小（最大2MB）
if ($file['size'] > 2 * 1024 * 1024) {
    apiResponse(400, '图片大小不能超过2MB');
}

// 检查文件类型
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
if (function_exists('finfo_open')) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
} else {
    $mimeType = $file['type'];
}

if (!in_array($mimeType, $allowedTypes)) {
    apiResponse(400, '只支持 JPG、PNG、GIF、WEBP 格式的图片');
}

// 生成文件名
$extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
$ext = $extMap[$mimeType] ?? 'jpg';
$filename = 'avatar_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;

// 上传目录
$uploadDir = __DIR__ . '/uploads/avatars/';
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        apiResponse(500, '创建上传目录失败');
    }
}

// 检查目录是否可写
if (!is_writable($uploadDir)) {
    apiResponse(500, '上传目录不可写');
}

$targetPath = $uploadDir . $filename;

// 移动文件
if (move_uploaded_file($file['tmp_name'], $targetPath)) {
    // 返回可访问的URL
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $avatarUrl = $protocol . '://' . $host . '/api/uploads/avatars/' . $filename;
    
    apiResponse(200, '上传成功', [
        'url' => $avatarUrl
    ]);
} else {
    apiResponse(500, '文件保存失败');
}
?>
