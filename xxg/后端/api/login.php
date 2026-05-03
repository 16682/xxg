<?php
/**
 * 用户登录/注册接口
 */

require_once 'config.php';

// 从数据库获取微信配置
function getWxConfig() {
    $db = getDBConnection();
    $stmt = $db->query("SELECT config_key, config_value FROM system_config WHERE config_key IN ('wx_appid', 'wx_secret')");
    $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    return [
        'appid' => $configs['wx_appid'] ?? '',
        'secret' => $configs['wx_secret'] ?? ''
    ];
}

// 通过code获取openid
function getOpenidByCode($code) {
    $wxConfig = getWxConfig();
    
    if (empty($wxConfig['appid']) || empty($wxConfig['secret'])) {
        return null; // 未配置微信参数
    }
    
    $url = "https://api.weixin.qq.com/sns/jscode2session?appid=" . $wxConfig['appid'] . "&secret=" . $wxConfig['secret'] . "&js_code=" . $code . "&grant_type=authorization_code";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        $result = json_decode($response, true);
        if (isset($result['openid'])) {
            return $result['openid'];
        }
    }
    
    return null;
}

$data = getPostData();
$code = $data['code'] ?? '';
$openid = $data['openid'] ?? ''; // 兼容旧版本
$nickname = $data['nickname'] ?? '';
$avatar = $data['avatar'] ?? '';
$inviter_id = $data['inviter_id'] ?? 0;

// 如果有code，通过code获取openid
if (!empty($code)) {
    $openid = getOpenidByCode($code);
    if (!$openid) {
        apiResponse(400, '微信登录失败，请重试');
    }
}

if (empty($openid)) {
    apiResponse(400, '缺少必要参数');
}

try {
    $db = getDBConnection();
    
    // 查询用户是否存在
    $stmt = $db->prepare("SELECT * FROM users WHERE openid = ?");
    $stmt->execute([$openid]);
    $user = $stmt->fetch();
    
    if ($user) {
        // 检查用户状态
        checkUserStatus($user);
        
        // 用户已存在，更新登录时间和信息
        $stmt = $db->prepare("UPDATE users SET nickname = ?, avatar = ?, last_login = NOW() WHERE openid = ?");
        $stmt->execute([$nickname, $avatar, $openid]);
        
        // 重新获取用户信息
        $stmt = $db->prepare("SELECT * FROM users WHERE openid = ?");
        $stmt->execute([$openid]);
        $user = $stmt->fetch();
        
        $is_new = false;
        
    } else {
        // 新用户注册
        $invite_code = generateInviteCode();
        
        // 获取注册赠送积分
        $stmt = $db->query("SELECT config_value FROM system_config WHERE config_key = 'register_points'");
        $register_points = $stmt->fetch()['config_value'] ?? 100;
        
        // 处理邀请人ID
        $actual_inviter_id = ($inviter_id > 0) ? $inviter_id : null;
        
        $stmt = $db->prepare("INSERT INTO users (openid, nickname, avatar, points, total_points, invite_code, inviter_id, created_at, last_login) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([$openid, $nickname, $avatar, $register_points, $register_points, $invite_code, $actual_inviter_id]);
        
        $user_id = $db->lastInsertId();
        
        // 记录积分日志
        $stmt = $db->prepare("INSERT INTO points_log (user_id, type, points, balance, description) VALUES (?, 'register', ?, ?, '注册赠送')");
        $stmt->execute([$user_id, $register_points, $register_points]);
        
        // 处理邀请奖励
        if ($inviter_id > 0) {
            // 获取邀请人信息
            $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$inviter_id]);
            $inviter = $stmt->fetch();
            
            if ($inviter) {
                // 获取邀请奖励积分
                $stmt = $db->query("SELECT config_value FROM system_config WHERE config_key = 'invite_points'");
                $invite_points = $stmt->fetch()['config_value'] ?? 50;
                
                // 给邀请人增加积分
                $stmt = $db->prepare("UPDATE users SET points = points + ?, invite_count = invite_count + 1 WHERE id = ?");
                $stmt->execute([$invite_points, $inviter_id]);
                
                // 获取邀请人新余额
                $stmt = $db->prepare("SELECT points FROM users WHERE id = ?");
                $stmt->execute([$inviter_id]);
                $inviter_balance = $stmt->fetch()['points'];
                
                // 记录邀请人积分日志
                $stmt = $db->prepare("INSERT INTO points_log (user_id, type, points, balance, description) VALUES (?, 'invite', ?, ?, ?)");
                $stmt->execute([$inviter_id, $invite_points, $inviter_balance, "邀请好友：{$nickname}"]);
            }
        }
        
        // 重新获取用户信息
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        $is_new = true;
    }
    
    // 检查VIP是否过期
    if ($user['is_vip'] && strtotime($user['vip_expire_date']) < time()) {
        $stmt = $db->prepare("UPDATE users SET is_vip = 0 WHERE id = ?");
        $stmt->execute([$user['id']]);
        $user['is_vip'] = 0;
    }
    
    // 返回用户信息
    apiResponse(200, '登录成功', [
        'id' => $user['id'],
        'nickname' => $user['nickname'],
        'avatar' => $user['avatar'],
        'phone' => $user['phone'],
        'points' => (int)$user['points'],
        'total_points' => (int)$user['total_points'],
        'is_vip' => (bool)$user['is_vip'],
        'vip_expire_date' => $user['vip_expire_date'],
        'invite_code' => $user['invite_code'],
        'invite_count' => (int)$user['invite_count'],
        'is_new' => $is_new
    ]);
    
} catch (Exception $e) {
    apiResponse(500, '服务器错误: ' . $e->getMessage());
}
?>
