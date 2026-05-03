<?php
/**
 * 获取系统配置接口
 */

require_once 'config.php';

try {
    $db = getDBConnection();
    
    // 获取所有配置
    $stmt = $db->query("SELECT config_key, config_value FROM system_config");
    $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // 转换为整数（除了字符串类型的配置）
    $stringConfigs = ['step_api_url', 'step_api_key', 'ad_unit_id', 'wx_appid', 'wx_secret', 'share_title', 'share_image', 'notice_1', 'notice_2', 'notice_3', 'tutorial_url'];
    foreach ($configs as $key => $value) {
        if (!in_array($key, $stringConfigs)) {
            $configs[$key] = (int)$value;
        }
    }
    
    // 设置默认公告
    if (empty($configs['notice_1'])) {
        $configs['notice_1'] = '欢迎使用运动记录助手，每日签到可获得积分~';
    }
    if (empty($configs['notice_2'])) {
        $configs['notice_2'] = '开通VIP会员，享受免费修改、自动任务等特权';
    }
    if (empty($configs['notice_3'])) {
        $configs['notice_3'] = '邀请好友注册，双方均可获得积分奖励';
    }
    
    // 设置默认分享标题
    if (empty($configs['share_title'])) {
        $configs['share_title'] = '运动记录助手 - 轻松管理每日步数';
    }
    
    // 获取VIP套餐列表
    $stmt = $db->query("SELECT id, name, days, points, icon, description, is_recommended FROM vip_packages WHERE is_enabled = 1 ORDER BY sort_order ASC, id ASC");
    $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($packages as &$pkg) {
        $pkg['id'] = (int)$pkg['id'];
        $pkg['days'] = (int)$pkg['days'];
        $pkg['points'] = (int)$pkg['points'];
        $pkg['is_recommended'] = (bool)$pkg['is_recommended'];
    }
    
    $configs['vip_packages'] = $packages;
    
    // 获取轮播图列表
    $stmt = $db->query("SELECT id, title, image_url, link_type, link_url FROM banners WHERE is_enabled = 1 ORDER BY sort_order ASC, id ASC");
    $banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($banners as &$banner) {
        $banner['id'] = (int)$banner['id'];
    }
    
    $configs['banners'] = $banners;
    
    // 获取激励视频广告ID
    $stmt = $db->query("SELECT ad_unit_id FROM ad_config WHERE ad_type = 'rewarded' AND is_enabled = 1 LIMIT 1");
    $rewardedAd = $stmt->fetch();
    $configs['rewarded_ad_id'] = $rewardedAd ? $rewardedAd['ad_unit_id'] : '';
    
    apiResponse(200, '获取成功', $configs);
    
} catch (Exception $e) {
    apiResponse(500, '服务器错误: ' . $e->getMessage());
}
?>
