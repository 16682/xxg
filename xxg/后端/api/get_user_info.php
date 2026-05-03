<?php
/**
 * 获取用户信息接口
 */

require_once 'config.php';

$data = getPostData();
$user_id = $data['user_id'] ?? '';

if (empty($user_id)) {
    apiResponse(400, '缺少必要参数');
}

try {
    $db = getDBConnection();
    
    // 查询用户信息
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    checkUserStatus($user);
    
    // 检查VIP是否过期
    if ($user['is_vip'] && strtotime($user['vip_expire_date']) < time()) {
        $stmt = $db->prepare("UPDATE users SET is_vip = 0 WHERE id = ?");
        $stmt->execute([$user_id]);
        $user['is_vip'] = 0;
    }
    
    // 返回用户信息
    apiResponse(200, '获取成功', [
        'id' => $user['id'],
        'nickname' => $user['nickname'],
        'avatar' => $user['avatar'],
        'phone' => $user['phone'],
        'points' => (int)$user['points'],
        'total_points' => (int)$user['total_points'],
        'is_vip' => (bool)$user['is_vip'],
        'vip_expire_date' => $user['vip_expire_date'],
        'invite_code' => $user['invite_code'],
        'invite_count' => (int)$user['invite_count']
    ]);
    
} catch (Exception $e) {
    apiResponse(500, '服务器错误: ' . $e->getMessage());
}
?>
