<?php
/**
 * 邀请好友接口
 */

require_once 'config.php';

$data = getPostData();
$action = $data['action'] ?? 'invite';

try {
    $db = getDBConnection();
    
    // 获取邀请信息
    if ($action === 'get_invite_info') {
        $user_id = $data['user_id'] ?? 0;
        
        if (empty($user_id)) {
            apiResponse(400, '缺少用户ID');
        }
        
        // 获取用户信息
        $stmt = $db->prepare("SELECT id, invite_code, invite_count FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            apiResponse(404, '用户不存在');
        }
        
        // 如果没有邀请码，生成一个
        $inviteCode = $user['invite_code'];
        if (empty($inviteCode)) {
            $inviteCode = 'INV' . str_pad($user_id, 6, '0', STR_PAD_LEFT);
            $stmt = $db->prepare("UPDATE users SET invite_code = ? WHERE id = ?");
            $stmt->execute([$inviteCode, $user_id]);
        }
        
        // 获取邀请积分配置
        $stmt = $db->prepare("SELECT config_value FROM system_config WHERE config_key = 'invite_points'");
        $stmt->execute();
        $row = $stmt->fetch();
        $invite_points = $row ? (int)$row['config_value'] : 50;
        
        // 获取邀请获得的总积分
        $stmt = $db->prepare("SELECT COALESCE(SUM(points), 0) as total FROM points_log WHERE user_id = ? AND type = 'invite'");
        $stmt->execute([$user_id]);
        $total_earned = (int)$stmt->fetch()['total'];
        
        // 获取邀请的用户列表
        $stmt = $db->prepare("SELECT id, nickname, avatar, created_at FROM users WHERE inviter_id = ? ORDER BY created_at DESC LIMIT 50");
        $stmt->execute([$user_id]);
        $inviteList = $stmt->fetchAll();
        
        // 格式化时间和默认头像
        foreach ($inviteList as &$item) {
            $item['created_at'] = date('Y-m-d H:i', strtotime($item['created_at']));
            if (empty($item['avatar'])) {
                $item['avatar'] = 'https://mmbiz.qpic.cn/mmbiz/icTdbqWNOwNRna42FI242Lcia07jQodd2FJGIYQfG0LAJGFxM4FbnQP6yfMxBgJ0F3YRqJCJ1aPAK2dQagdusBZg/0';
            }
        }
        
        apiResponse(200, '获取成功', [
            'invite_code' => $inviteCode,
            'invite_count' => (int)$user['invite_count'],
            'total_earned' => $total_earned,
            'invite_points' => $invite_points,
            'invite_list' => $inviteList
        ]);
    }
    
    // 处理邀请绑定
    $inviter_id = $data['inviter_id'] ?? 0;
    $invitee_openid = $data['invitee_openid'] ?? '';

    if (empty($inviter_id) || empty($invitee_openid)) {
        apiResponse(400, '缺少必要参数');
    }
    
    // 获取邀请人信息
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$inviter_id]);
    $inviter = $stmt->fetch();
    
    checkUserStatus($inviter);
    
    // 检查被邀请人是否存在
    $stmt = $db->prepare("SELECT * FROM users WHERE openid = ?");
    $stmt->execute([$invitee_openid]);
    $invitee = $stmt->fetch();
    
    if (!$invitee) {
        apiResponse(404, '被邀请人不存在');
    }
    
    // 检查是否已经邀请过
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM points_log WHERE user_id = ? AND type = 'invite' AND description LIKE ?");
    $stmt->execute([$inviter_id, "%{$invitee['nickname']}%"]);
    $already_invited = (int)$stmt->fetch()['count'] > 0;
    
    if ($already_invited) {
        apiResponse(400, '该好友已被邀请过');
    }
    
    // 获取配置
    $stmt = $db->prepare("SELECT config_value FROM system_config WHERE config_key = 'invite_points'");
    $stmt->execute();
    $row = $stmt->fetch();
    $invite_points = $row ? (int)$row['config_value'] : 50;
    
    // 增加邀请人积分
    $stmt = $db->prepare("UPDATE users SET points = points + ?, invite_count = invite_count + 1 WHERE id = ?");
    $stmt->execute([$invite_points, $inviter_id]);
    
    // 获取新余额
    $stmt = $db->prepare("SELECT points FROM users WHERE id = ?");
    $stmt->execute([$inviter_id]);
    $new_balance = (int)$stmt->fetch()['points'];
    
    // 记录积分日志
    $stmt = $db->prepare("INSERT INTO points_log (user_id, type, points, balance, description) VALUES (?, 'invite', ?, ?, ?)");
    $stmt->execute([$inviter_id, $invite_points, $new_balance, "邀请好友：{$invitee['nickname']}"]);
    
    apiResponse(200, '邀请成功', [
        'points_earned' => $invite_points,
        'new_balance' => $new_balance,
        'invitee_name' => $invitee['nickname']
    ]);
    
} catch (Exception $e) {
    apiResponse(500, '服务器错误: ' . $e->getMessage());
}
?>
