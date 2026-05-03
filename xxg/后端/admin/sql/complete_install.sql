-- ============================================
-- 微信步数修改小程序 - 完整数据库安装脚本
-- 版本: 1.0.0
-- 更新时间: 2026-01-05
-- ============================================

-- 设置字符集
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================
-- 1. 用户表
-- ============================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `openid` varchar(100) NOT NULL COMMENT '微信OpenID',
  `nickname` varchar(100) DEFAULT NULL COMMENT '昵称',
  `avatar` varchar(500) DEFAULT NULL COMMENT '头像URL',
  `phone` varchar(20) DEFAULT NULL COMMENT '手机号',
  `points` int(11) DEFAULT 0 COMMENT '当前积分',
  `total_points` int(11) DEFAULT 0 COMMENT '累计获得积分',
  `is_vip` tinyint(1) DEFAULT 0 COMMENT '是否VIP 0-否 1-是',
  `vip_expire_date` datetime DEFAULT NULL COMMENT 'VIP到期时间',
  `invite_code` varchar(20) DEFAULT NULL COMMENT '邀请码',
  `inviter_id` int(11) DEFAULT NULL COMMENT '邀请人ID',
  `invite_count` int(11) DEFAULT 0 COMMENT '邀请人数',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '注册时间',
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `last_login` datetime DEFAULT NULL COMMENT '最后登录时间',
  `status` tinyint(1) DEFAULT 1 COMMENT '状态 0-禁用 1-正常',
  PRIMARY KEY (`id`),
  UNIQUE KEY `openid` (`openid`),
  UNIQUE KEY `invite_code` (`invite_code`),
  KEY `inviter_id` (`inviter_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

-- ============================================
-- 2. 积分记录表
-- ============================================
DROP TABLE IF EXISTS `points_log`;
CREATE TABLE `points_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `type` varchar(20) NOT NULL COMMENT '类型：sign-签到 ad-广告 invite-邀请 modify-修改步数 vip-兑换VIP',
  `points` int(11) NOT NULL COMMENT '积分变动（正数为增加，负数为减少）',
  `balance` int(11) NOT NULL COMMENT '变动后余额',
  `description` varchar(200) DEFAULT NULL COMMENT '描述',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `type` (`type`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='积分记录表';

-- ============================================
-- 3. 签到记录表
-- ============================================
DROP TABLE IF EXISTS `sign_log`;
CREATE TABLE `sign_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `sign_date` date NOT NULL COMMENT '签到日期',
  `continuous_days` int(11) DEFAULT 1 COMMENT '连续签到天数',
  `points` int(11) DEFAULT 0 COMMENT '获得积分',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '签到时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_sign` (`user_id`, `sign_date`),
  KEY `sign_date` (`sign_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='签到记录表';

-- ============================================
-- 4. 步数修改记录表
-- ============================================
DROP TABLE IF EXISTS `modify_log`;
CREATE TABLE `modify_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `account` varchar(100) NOT NULL COMMENT '修改账号',
  `steps` int(11) NOT NULL COMMENT '步数',
  `points_cost` int(11) DEFAULT 0 COMMENT '消耗积分',
  `success` tinyint(1) DEFAULT 0 COMMENT '是否成功 0-失败 1-成功',
  `response` text COMMENT 'API返回结果',
  `ip` varchar(50) DEFAULT NULL COMMENT 'IP地址',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='步数修改记录表';

-- ============================================
-- 5. 卡密表
-- ============================================
DROP TABLE IF EXISTS `cards`;
CREATE TABLE `cards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `card_no` varchar(50) NOT NULL COMMENT '卡号',
  `card_type` varchar(20) NOT NULL COMMENT '卡密类型：points-积分 vip-VIP',
  `value` int(11) NOT NULL COMMENT '价值（积分数量或VIP天数）',
  `status` tinyint(1) DEFAULT 0 COMMENT '状态 0-未使用 1-已使用 2-已过期',
  `user_id` int(11) DEFAULT NULL COMMENT '使用用户ID',
  `used_at` datetime DEFAULT NULL COMMENT '使用时间',
  `expire_at` datetime DEFAULT NULL COMMENT '过期时间',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `remark` varchar(200) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`id`),
  UNIQUE KEY `card_no` (`card_no`),
  KEY `status` (`status`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='卡密表';

-- ============================================
-- 6. 系统配置表
-- ============================================
DROP TABLE IF EXISTS `system_config`;
CREATE TABLE `system_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `config_key` varchar(50) NOT NULL COMMENT '配置键',
  `config_value` text COMMENT '配置值',
  `config_desc` varchar(200) DEFAULT NULL COMMENT '配置描述',
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `config_key` (`config_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统配置表';

-- 插入默认配置
INSERT INTO `system_config` (`config_key`, `config_value`, `config_desc`) VALUES
('sign_points', '20', '每日签到积分'),
('ad_points', '20', '观看广告积分'),
('invite_points', '50', '邀请好友积分'),
('share_points', '10', '分享小程序积分'),
('first_modify_points', '30', '首次修改步数奖励'),
('modify_cost_normal', '10', '普通用户修改步数消耗积分'),
('modify_cost_vip', '0', 'VIP用户修改步数消耗积分'),
('register_points', '100', '注册赠送积分'),
('ad_daily_limit', '3', '每日观看广告次数上限'),
('share_daily_limit', '3', '每日分享次数上限'),
('step_api_url', 'https://api.5k4.cn/api/zeep', '步数修改API地址'),
('step_api_key', '', '步数修改API密钥'),
('review_mode', '0', '骗审模式 0-关闭 1-开启'),
('wx_appid', '', '微信小程序AppID'),
('wx_secret', '', '微信小程序AppSecret'),
('ad_unit_id', '', '广告位ID'),
('share_title', '运动记录助手 - 轻松管理每日步数', '分享标题'),
('share_image', '', '分享图片URL'),
('notice_1', '欢迎使用运动记录助手，每日签到可获得积分~', '公告1'),
('notice_2', '开通VIP会员，享受免费修改、自动任务等特权', '公告2'),
('notice_3', '邀请好友注册，双方均可获得积分奖励', '公告3'),
('tutorial_url', '', '使用教程链接');

-- ============================================
-- 7. VIP套餐表
-- ============================================
DROP TABLE IF EXISTS `vip_packages`;
CREATE TABLE `vip_packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL COMMENT '套餐名称',
  `days` int(11) NOT NULL COMMENT '有效天数',
  `points` int(11) NOT NULL COMMENT '所需积分',
  `icon` varchar(20) DEFAULT '👑' COMMENT '图标',
  `description` varchar(200) DEFAULT NULL COMMENT '套餐描述',
  `is_recommended` tinyint(1) DEFAULT 0 COMMENT '是否推荐',
  `sort_order` int(11) DEFAULT 0 COMMENT '排序（越小越前）',
  `is_enabled` tinyint(1) DEFAULT 1 COMMENT '是否启用',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='VIP套餐表';

-- 插入默认VIP套餐
INSERT INTO `vip_packages` (`name`, `days`, `points`, `icon`, `description`, `is_recommended`, `sort_order`) VALUES
('月卡', 30, 200, '📅', '体验VIP特权', 0, 1),
('季卡', 90, 500, '🗓️', '超值优惠', 0, 2),
('年卡', 365, 1500, '🏆', '最划算选择', 1, 3);

-- ============================================
-- 8. 轮播图表
-- ============================================
DROP TABLE IF EXISTS `banners`;
CREATE TABLE `banners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(100) DEFAULT NULL COMMENT '标题',
  `image_url` varchar(500) NOT NULL COMMENT '图片地址',
  `link_type` varchar(20) DEFAULT 'none' COMMENT '链接类型：none-无 page-页面 url-外链',
  `link_url` varchar(500) DEFAULT NULL COMMENT '链接地址',
  `sort_order` int(11) DEFAULT 0 COMMENT '排序（越小越前）',
  `is_enabled` tinyint(1) DEFAULT 1 COMMENT '是否启用',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='轮播图表';

-- 插入示例轮播图
INSERT INTO `banners` (`title`, `image_url`, `link_type`, `link_url`, `sort_order`) VALUES
('欢迎使用', 'https://picsum.photos/750/300?random=1', 'none', '', 1),
('开通VIP享特权', 'https://picsum.photos/750/300?random=2', 'page', '/pages/vip/vip', 2);

-- ============================================
-- 9. VIP自动任务表
-- ============================================
DROP TABLE IF EXISTS `auto_tasks`;
CREATE TABLE `auto_tasks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `account` varchar(100) NOT NULL COMMENT '账号',
  `password` varchar(255) NOT NULL COMMENT '密码（加密存储）',
  `steps` int(11) NOT NULL DEFAULT 10000 COMMENT '步数',
  `execute_time` time NOT NULL DEFAULT '08:00:00' COMMENT '执行时间',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态 0-禁用 1-启用',
  `last_execute` datetime DEFAULT NULL COMMENT '上次执行时间',
  `last_result` text COMMENT '上次执行结果',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  KEY `execute_time` (`execute_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='VIP自动任务配置表';

-- ============================================
-- 10. 自动任务执行日志表
-- ============================================
DROP TABLE IF EXISTS `auto_task_log`;
CREATE TABLE `auto_task_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `task_id` int(11) NOT NULL COMMENT '任务ID',
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `account` varchar(100) NOT NULL COMMENT '账号',
  `steps` int(11) NOT NULL COMMENT '步数',
  `success` tinyint(1) DEFAULT 0 COMMENT '是否成功 0-失败 1-成功',
  `result` text COMMENT '执行结果',
  `executed_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '执行时间',
  PRIMARY KEY (`id`),
  KEY `task_id` (`task_id`),
  KEY `user_id` (`user_id`),
  KEY `executed_at` (`executed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='自动任务执行日志表';

-- ============================================
-- 11. 广告配置表
-- ============================================
DROP TABLE IF EXISTS `ad_config`;
CREATE TABLE `ad_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ad_type` varchar(20) NOT NULL COMMENT '广告类型：rewarded-激励视频 banner-横幅 video-视频 interstitial-插屏',
  `ad_unit_id` varchar(100) NOT NULL COMMENT '广告位ID',
  `ad_name` varchar(100) DEFAULT NULL COMMENT '广告名称',
  `is_enabled` tinyint(1) DEFAULT 1 COMMENT '是否启用',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='广告配置表';

-- ============================================
-- 12. 管理员操作日志表
-- ============================================
DROP TABLE IF EXISTS `admin_log`;
CREATE TABLE `admin_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_name` varchar(50) DEFAULT NULL COMMENT '管理员名称',
  `action` varchar(100) NOT NULL COMMENT '操作',
  `details` text COMMENT '详情',
  `ip` varchar(50) DEFAULT NULL COMMENT 'IP地址',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '操作时间',
  PRIMARY KEY (`id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='管理员操作日志表';

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- 安装完成
-- ============================================
