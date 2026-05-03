<?php
/**
 * 观看广告接口
 */

require_once 'config.php';

$data = getPostData();
$user_id = $data['user_id'] ?? 0;

if (empty($user_id)) {
    apiResponse(400, '缺少必要参数');
}

try {
    $db = getDBConnection();
    
    // 获取用户信息
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    checkUserStatus($user);
    
    // 获取配置
    $stmt = $db->query("SELECT config_key, config_value FROM system_config WHERE config_key IN ('ad_points', 'ad_daily_limit')");
    $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $ad_points = (int)($configs['ad_points'] ?? 20);
    $ad_daily_limit = (int)($configs['ad_daily_limit'] ?? 3);
    
    // 检查今日观看次数
    $today = date('Y-m-d');
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM points_log WHERE user_id = ? AND type = 'ad' AND DATE(created_at) = ?");
    $stmt->execute([$user_id, $today]);
    $today_count = (int)$stmt->fetch()['count'];
    
    if ($today_count >= $ad_daily_limit) {
        apiResponse(400, '今日观看次数已达上限', ['today_count' => $today_count, 'limit' => $ad_daily_limit]);
    }
    
    // 增加积分
    $stmt = $db->prepare("UPDATE users SET points = points + ? WHERE id = ?");
    $stmt->execute([$ad_points, $user_id]);
    
    // 获取新余额
    $stmt = $db->prepare("SELECT points FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $new_balance = (int)$stmt->fetch()['points'];
    
    // 记录积分日志
    $stmt = $db->prepare("INSERT INTO points_log (user_id, type, points, balance, description) VALUES (?, 'ad', ?, ?, ?)");
    $stmt->execute([$user_id, $ad_points, $new_balance, "观看广告"]);
    
    apiResponse(200, '观看成功', [
        'points_earned' => $ad_points,
        'new_balance' => $new_balance,
        'today_count' => $today_count + 1,
        'limit' => $ad_daily_limit
    ]);
    
} catch (Exception $e) {
    apiResponse(500, '服务器错误: ' . $e->getMessage());
}
?>
