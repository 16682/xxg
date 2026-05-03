<?php
require_once 'config/config.php';
checkLogin();

$db = getDBConnection();

// 获取统计数据
$stats = [];

// 总用户数
$stmt = $db->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = $stmt->fetch()['count'];

// 今日新增用户
$stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()");
$stats['today_users'] = $stmt->fetch()['count'];

// VIP用户数
$stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE is_vip = 1 AND vip_expire_date > NOW()");
$stats['vip_users'] = $stmt->fetch()['count'];

// 今日签到数
$stmt = $db->query("SELECT COUNT(*) as count FROM sign_log WHERE sign_date = CURDATE()");
$stats['today_signs'] = $stmt->fetch()['count'];

// 今日修改次数
$stmt = $db->query("SELECT COUNT(*) as count FROM modify_log WHERE DATE(created_at) = CURDATE()");
$stats['today_modifies'] = $stmt->fetch()['count'];

// 总积分发放
$stmt = $db->query("SELECT SUM(total_points) as total FROM users");
$stats['total_points'] = $stmt->fetch()['total'] ?? 0;

// 未使用卡密数
$stmt = $db->query("SELECT COUNT(*) as count FROM cards WHERE status = 0");
$stats['unused_cards'] = $stmt->fetch()['count'];

// 获取最近用户
$stmt = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 10");
$recent_users = $stmt->fetchAll();

// 获取最近操作日志
$stmt = $db->query("SELECT * FROM admin_log ORDER BY created_at DESC LIMIT 10");
$recent_logs = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="dashboard">
    <h2>📊 数据概览</h2>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">👥</div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                <div class="stat-label">总用户数</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">📈</div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['today_users']); ?></div>
                <div class="stat-label">今日新增</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">👑</div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['vip_users']); ?></div>
                <div class="stat-label">VIP用户</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">✅</div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['today_signs']); ?></div>
                <div class="stat-label">今日签到</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">👟</div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['today_modifies']); ?></div>
                <div class="stat-label">今日修改</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #fbc2eb 0%, #a6c1ee 100%);">💰</div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['total_points']); ?></div>
                <div class="stat-label">总积分发放</div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #fdcbf1 0%, #e6dee9 100%);">🎫</div>
            <div class="stat-info">
                <div class="stat-value"><?php echo number_format($stats['unused_cards']); ?></div>
                <div class="stat-label">未使用卡密</div>
            </div>
        </div>
    </div>
    
    <div class="content-grid">
        <div class="content-card">
            <h3>最近注册用户</h3>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>昵称</th>
                            <th>积分</th>
                            <th>VIP</th>
                            <th>注册时间</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td>
                                <?php if ($user['avatar']): ?>
                                <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="" style="width: 24px; height: 24px; border-radius: 50%; vertical-align: middle; margin-right: 8px;">
                                <?php endif; ?>
                                <?php echo htmlspecialchars($user['nickname'] ?? '未设置'); ?>
                            </td>
                            <td><?php echo number_format($user['points']); ?></td>
                            <td><?php echo $user['is_vip'] ? '<span class="badge badge-vip">VIP</span>' : '<span class="badge">普通</span>'; ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="content-card">
            <h3>最近操作日志</h3>
            <div class="log-list">
                <?php foreach ($recent_logs as $log): ?>
                <div class="log-item">
                    <div class="log-time"><?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?></div>
                    <div class="log-content">
                        <strong><?php echo htmlspecialchars($log['admin_name']); ?></strong>
                        <?php echo htmlspecialchars($log['action']); ?>
                        <?php if ($log['details']): ?>
                        <span class="log-details"><?php echo htmlspecialchars($log['details']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
