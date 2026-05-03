<?php
// 测试API是否可访问
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

echo json_encode([
    'code' => 200,
    'message' => 'API服务正常',
    'data' => [
        'time' => date('Y-m-d H:i:s'),
        'path' => __FILE__
    ]
], JSON_UNESCAPED_UNICODE);
?>
