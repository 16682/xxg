<?php
/**
 * 兑换VIP接口
 */

require_once 'config.php';

$data = getPostData();
$user_id = $data['user_id'] ?? 0;
$package_id = $data['package_id'] ?? $data['package'] ?? 0; // 支持新的package_id和旧的package参数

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
    
    // 获取套餐信息
    $cost_points = 0;
    $days = 0;
    $package_name = '';
    
    // 优先从vip_packages表获取
    if ($package_id > 0) {
        $stmt = $db->prepare("SELECT * FROM vip_packages WHERE id = ? AND is_enabled = 1");
        $stmt->execute([$package_id]);
        $package = $stmt->fetch();
        
        if ($package) {
            $cost_points = (int)$package['points'];
            $days = (int)$package['days'];
            $package_name = $package['name'];
        }
    }
    
    // 兼容旧版本（1-月卡 2-季卡 3-年卡）
    if ($days == 0 && $package_id > 0 && $package_id <= 3) {
        $config_keys = [1 => 'vip_month_points', 2 => 'vip_season_points', 3 => 'vip_year_points'];
        $days_map = [1 => 30, 2 => 90, 3 => 365];
        $name_map = [1 => '月卡', 2 => '季卡', 3 => '年卡'];
        
        $config_key = $config_keys[$package_id] ?? 'vip_month_points';
        $days = $days_map[$package_id] ?? 30;
        $package_name = $name_map[$package_id] ?? '月卡';
        
        $stmt = $db->prepare("SELECT config_value FROM system_config WHERE config_key = ?");
        $stmt->execute([$config_key]);
        $result = $stmt->fetch();
        $cost_points = $result ? (int)$result['config_value'] : 200;
    }
    
    if ($days == 0) {
        apiResponse(400, '无效的套餐');
    }
    
    // 检查积分是否足够
    if ($user['points'] < $cost_points) {
        apiResponse(400, '积分不足', ['need' => $cost_points, 'have' => (int)$user['points']]);
    }
    
    // 计算到期时间
    $current_expire = $user['is_vip'] && strtotime($user['vip_expire_date']) > time() 
        ? $user['vip_expire_date'] 
        : date('Y-m-d H:i:s');
    
    $new_expire = date('Y-m-d H:i:s', strtotime($current_expire) + ($days * 86400));
    
    // 扣除积分并开通VIP
    $stmt = $db->prepare("UPDATE users SET points = points - ?, is_vip = 1, vip_expire_date = ? WHERE id = ?");
    $stmt->execute([$cost_points, $new_expire, $user_id]);
    
    // 获取新余额
    $stmt = $db->prepare("SELECT points FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $new_balance = $stmt->fetch()['points'];
    
    // 记录积分日志
    $stmt = $db->prepare("INSERT INTO points_log (user_id, type, points, balance, description) VALUES (?, 'vip', ?, ?, ?)");
    $stmt->execute([$user_id, -$cost_points, $new_balance, "兑换VIP{$package_name}({$days}天)"]);
    
    apiResponse(200, '兑换成功', [
        'cost_points' => $cost_points,
        'new_balance' => (int)$new_balance,
        'vip_expire_date' => $new_expire,
        'days' => $days,
        'package_name' => $package_name
    ]);
    
} catch (Exception $e) {
    apiResponse(500, '服务器错误: ' . $e->getMessage());
}
?>
