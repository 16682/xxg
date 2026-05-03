<?php
/**
 * 卡密兑换接口
 */

require_once 'config.php';

$data = getPostData();
$user_id = $data['user_id'] ?? 0;
$card_no = trim($data['card_no'] ?? '');

if (empty($user_id) || empty($card_no)) {
    apiResponse(400, '请输入卡密');
}

// 统一转大写
$card_no = strtoupper($card_no);

try {
    $db = getDBConnection();
    
    // 获取用户信息
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    checkUserStatus($user);
    
    // 查询卡密
    $stmt = $db->prepare("SELECT * FROM cards WHERE card_no = ?");
    $stmt->execute([$card_no]);
    $card = $stmt->fetch();
    
    if (!$card) {
        apiResponse(400, '卡密不存在');
    }
    
    if ($card['status'] == 1) {
        apiResponse(400, '该卡密已被使用');
    }
    
    if ($card['status'] == 2) {
        apiResponse(400, '该卡密已过期');
    }
    
    // 检查是否过期
    if ($card['expire_at'] && strtotime($card['expire_at']) < time()) {
        // 更新卡密状态为已过期
        $stmt = $db->prepare("UPDATE cards SET status = 2 WHERE id = ?");
        $stmt->execute([$card['id']]);
        apiResponse(400, '该卡密已过期');
    }
    
    // 开始事务
    $db->beginTransaction();
    
    try {
        $card_type = $card['card_type'];
        $value = (int)$card['value'];
        $result_msg = '';
        $result_data = [];
        
        if ($card_type === 'points') {
            // 积分卡：增加积分
            $stmt = $db->prepare("UPDATE users SET points = points + ?, total_points = total_points + ? WHERE id = ?");
            $stmt->execute([$value, $value, $user_id]);
            
            // 获取新余额
            $stmt = $db->prepare("SELECT points FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $new_balance = $stmt->fetch()['points'];
            
            // 记录积分日志
            $stmt = $db->prepare("INSERT INTO points_log (user_id, type, points, balance, description) VALUES (?, 'card', ?, ?, ?)");
            $stmt->execute([$user_id, $value, $new_balance, "卡密兑换积分"]);
            
            $result_msg = "成功兑换 {$value} 积分";
            $result_data = [
                'type' => 'points',
                'value' => $value,
                'new_balance' => (int)$new_balance
            ];
            
        } elseif ($card_type === 'vip') {
            // VIP卡：增加VIP天数
            $current_expire = $user['is_vip'] && strtotime($user['vip_expire_date']) > time() 
                ? $user['vip_expire_date'] 
                : date('Y-m-d H:i:s');
            
            $new_expire = date('Y-m-d H:i:s', strtotime($current_expire) + ($value * 86400));
            
            $stmt = $db->prepare("UPDATE users SET is_vip = 1, vip_expire_date = ? WHERE id = ?");
            $stmt->execute([$new_expire, $user_id]);
            
            // 记录积分日志（记录VIP兑换）
            $stmt = $db->prepare("SELECT points FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $balance = $stmt->fetch()['points'];
            
            $stmt = $db->prepare("INSERT INTO points_log (user_id, type, points, balance, description) VALUES (?, 'card', 0, ?, ?)");
            $stmt->execute([$user_id, $balance, "卡密兑换VIP {$value}天"]);
            
            $result_msg = "成功兑换 VIP {$value} 天";
            $result_data = [
                'type' => 'vip',
                'value' => $value,
                'vip_expire_date' => $new_expire
            ];
        }
        
        // 更新卡密状态
        $stmt = $db->prepare("UPDATE cards SET status = 1, user_id = ?, used_at = NOW() WHERE id = ?");
        $stmt->execute([$user_id, $card['id']]);
        
        $db->commit();
        
        apiResponse(200, $result_msg, $result_data);
        
    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    apiResponse(500, '服务器错误: ' . $e->getMessage());
}
?>
