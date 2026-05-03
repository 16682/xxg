<?php
/**
 * 获取任务状态接口
 */

require_once 'config.php';

$user_id = $_GET['user_id'] ?? 0;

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
    
    $today = date('Y-m-d');
    
    // 检查今日签到状态
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM sign_log WHERE user_id = ? AND DATE(sign_date) = ?");
    $stmt->execute([$user_id, $today]);
    $has_signed = (int)$stmt->fetch()['count'] > 0;
    
    // 获取连续签到天数
    $stmt = $db->prepare("SELECT COUNT(DISTINCT DATE(sign_date)) as days FROM sign_log WHERE user_id = ? AND sign_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt->execute([$user_id]);
    $sign_days = (int)$stmt->fetch()['days'];
    
    // 检查今日观看广告次数
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM points_log WHERE user_id = ? AND type = 'ad' AND DATE(created_at) = ?");
    $stmt->execute([$user_id, $today]);
    $ad_watch_count = (int)$stmt->fetch()['count'];
    
    // 检查今日分享次数
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM points_log WHERE user_id = ? AND type = 'share' AND DATE(created_at) = ?");
    $stmt->execute([$user_id, $today]);
    $share_count = (int)$stmt->fetch()['count'];
    
    // 获取分享次数限制配置
    $stmt = $db->prepare("SELECT config_value FROM system_config WHERE config_key = 'share_daily_limit'");
    $stmt->execute();
    $share_limit_result = $stmt->fetch();
    $share_daily_limit = $share_limit_result ? (int)$share_limit_result['config_value'] : 3;
    
    // 检查是否首次修改步数
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM modify_log WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $has_first_modify = (int)$stmt->fetch()['count'] > 0;
    
    // 获取邀请人数
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM points_log WHERE user_id = ? AND type = 'invite'");
    $stmt->execute([$user_id]);
    $invite_count = (int)$stmt->fetch()['count'];
    
    // 获取今日获得积分
    $stmt = $db->prepare("SELECT COALESCE(SUM(points), 0) as total FROM points_log WHERE user_id = ? AND points > 0 AND DATE(created_at) = ?");
    $stmt->execute([$user_id, $today]);
    $today_earned = (int)$stmt->fetch()['total'];
    
    // 获取配置
    $stmt = $db->query("SELECT config_key, config_value FROM system_config");
    $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    apiResponse(200, '获取成功', [
        'has_signed' => $has_signed,
        'sign_days' => $sign_days,
        'ad_watch_count' => $ad_watch_count,
        'ad_daily_limit' => (int)($configs['ad_daily_limit'] ?? 3),
        'share_count' => $share_count,
        'share_daily_limit' => $share_daily_limit,
        'has_first_modify' => $has_first_modify,
        'invite_count' => $invite_count,
        'today_earned' => $today_earned,
        'points' => (int)$user['points'],
        'rewards' => [
            'sign_points' => (int)($configs['sign_points'] ?? 20),
            'ad_points' => (int)($configs['ad_points'] ?? 20),
            'invite_points' => (int)($configs['invite_points'] ?? 50),
            'share_points' => (int)($configs['share_points'] ?? 10),
            'first_modify_points' => (int)($configs['first_modify_points'] ?? 30),
            'register_points' => (int)($configs['register_points'] ?? 100)
        ]
    ]);
    
} catch (Exception $e) {
    apiResponse(500, '服务器错误: ' . $e->getMessage());
}
?>
