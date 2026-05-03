<?php
require_once 'config/config.php';
checkLogin();

$db = getDBConnection();

// 获取积分记录列表
$page = $_GET['page'] ?? 1;
$limit = 30;
$offset = ($page - 1) * $limit;

$search = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';
$user_filter = $_GET['user_id'] ?? '';

$where = ' WHERE 1=1';
$params = [];

if ($search) {
    $where .= " AND (u.nickname LIKE ? OR u.id = ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = $search;
    $params[] = "%$search%";
}
if ($type_filter) {
    $where .= " AND p.type = ?";
    $params[] = $type_filter;
}
if ($user_filter) {
    $where .= " AND p.user_id = ?";
    $params[] = $user_filter;
}

// 统计总数
$stmt = $db->prepare("SELECT COUNT(*) as count FROM points_log p LEFT JOIN users u ON p.user_id = u.id $where");
$stmt->execute($params);
$total = $stmt->fetch()['count'];
$total_pages = ceil($total / $limit);

// 获取记录
$sql = "SELECT p.*, u.nickname, u.avatar 
        FROM points_log p 
        LEFT JOIN users u ON p.user_id = u.id 
        $where 
        ORDER BY p.created_at DESC 
        LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// 统计数据
$stmt = $db->query("SELECT 
    SUM(CASE WHEN points > 0 THEN points ELSE 0 END) as total_earned,
    SUM(CASE WHEN points < 0 THEN ABS(points) ELSE 0 END) as total_spent,
    COUNT(*) as total_records
    FROM points_log");
$stats = $stmt->fetch();

// 今日统计
$stmt = $db->query("SELECT 
    SUM(CASE WHEN points > 0 THEN points ELSE 0 END) as today_earned,
    SUM(CASE WHEN points < 0 THEN ABS(points) ELSE 0 END) as today_spent
    FROM points_log WHERE DATE(created_at) = CURDATE()");
$today_stats = $stmt->fetch();

// 类型映射
$typeMap = [
    'register' => ['name' => '注册赠送', 'color' => 'success', 'icon' => '🎁'],
    'sign' => ['name' => '每日签到', 'color' => 'primary', 'icon' => '✅'],
    'ad' => ['name' => '观看广告', 'color' => 'info', 'icon' => '📺'],
    'invite' => ['name' => '邀请好友', 'color' => 'warning', 'icon' => '👥'],
    'share' => ['name' => '分享奖励', 'color' => 'info', 'icon' => '📤'],
    'modify' => ['name' => '修改步数', 'color' => 'danger', 'icon' => '👟'],
    'vip' => ['name' => '兑换VIP', 'color' => 'danger', 'icon' => '👑'],
    'card' => ['name' => '卡密兑换', 'color' => 'success', 'icon' => '🎫'],
    'admin_adjust' => ['name' => '管理员调整', 'color' => 'secondary', 'icon' => '⚙️'],
    'first_modify' => ['name' => '首次修改', 'color' => 'success', 'icon' => '🎉'],
];

include 'includes/header.php';
?>

<div class="page-header">
    <h2>💰 积分记录</h2>
    <div class="header-actions">
        <form method="GET" class="search-form">
            <input type="text" name="search" placeholder="搜索用户ID/昵称/描述" value="<?php echo htmlspecialchars($search); ?>">
            <select name="type">
                <option value="">全部类型</option>
                <?php foreach ($typeMap as $key => $info): ?>
                <option value="<?php echo $key; ?>" <?php echo $type_filter === $key ? 'selected' : ''; ?>>
                    <?php echo $info['icon'] . ' ' . $info['name']; ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">搜索</button>
            <?php if ($search || $type_filter): ?>
            <a href="points_log.php" class="btn">清除筛选</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-content">
            <div class="stat-value"><?php echo number_format($stats['total_records'] ?? 0); ?></div>
            <div class="stat-label">总记录数</div>
        </div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon">📈</div>
        <div class="stat-content">
            <div class="stat-value"><?php echo number_format($stats['total_earned'] ?? 0); ?></div>
            <div class="stat-label">累计发放积分</div>
        </div>
    </div>
    <div class="stat-card danger">
        <div class="stat-icon">📉</div>
        <div class="stat-content">
            <div class="stat-value"><?php echo number_format($stats['total_spent'] ?? 0); ?></div>
            <div class="stat-label">累计消耗积分</div>
        </div>
    </div>
    <div class="stat-card warning">
        <div class="stat-icon">📅</div>
        <div class="stat-content">
            <div class="stat-value">+<?php echo number_format($today_stats['today_earned'] ?? 0); ?> / -<?php echo number_format($today_stats['today_spent'] ?? 0); ?></div>
            <div class="stat-label">今日发放/消耗</div>
        </div>
    </div>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>用户</th>
                    <th>类型</th>
                    <th>积分变动</th>
                    <th>变动后余额</th>
                    <th>描述</th>
                    <th>时间</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px; color: #999;">暂无积分记录</td>
                </tr>
                <?php else: ?>
                <?php foreach ($logs as $log): ?>
                <?php 
                $typeInfo = $typeMap[$log['type']] ?? ['name' => $log['type'], 'color' => 'secondary', 'icon' => '📝'];
                ?>
                <tr>
                    <td><?php echo $log['id']; ?></td>
                    <td>
                        <div class="user-info-mini">
                            <?php if ($log['avatar']): ?>
                            <img src="<?php echo htmlspecialchars($log['avatar']); ?>" class="mini-avatar">
                            <?php endif; ?>
                            <div>
                                <div><?php echo htmlspecialchars($log['nickname'] ?? '未知用户'); ?></div>
                                <div class="text-muted">ID: <?php echo $log['user_id']; ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge badge-<?php echo $typeInfo['color']; ?>">
                            <?php echo $typeInfo['icon'] . ' ' . $typeInfo['name']; ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($log['points'] > 0): ?>
                        <span class="points-change positive">+<?php echo number_format($log['points']); ?></span>
                        <?php else: ?>
                        <span class="points-change negative"><?php echo number_format($log['points']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="balance"><?php echo number_format($log['balance']); ?></span>
                    </td>
                    <td>
                        <span class="description"><?php echo htmlspecialchars($log['description'] ?? '-'); ?></span>
                    </td>
                    <td>
                        <div class="time-info">
                            <div><?php echo date('Y-m-d', strtotime($log['created_at'])); ?></div>
                            <div class="text-muted"><?php echo date('H:i:s', strtotime($log['created_at'])); ?></div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="?page=1&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type_filter); ?>" class="page-link">首页</a>
        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type_filter); ?>" class="page-link">上一页</a>
        <?php endif; ?>
        
        <?php 
        $start = max(1, $page - 2);
        $end = min($total_pages, $page + 2);
        for ($i = $start; $i <= $end; $i++): 
        ?>
        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type_filter); ?>" 
           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
        
        <?php if ($page < $total_pages): ?>
        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type_filter); ?>" class="page-link">下一页</a>
        <a href="?page=<?php echo $total_pages; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($type_filter); ?>" class="page-link">末页</a>
        <?php endif; ?>
        
        <span class="page-info">共 <?php echo $total; ?> 条记录，第 <?php echo $page; ?>/<?php echo $total_pages; ?> 页</span>
    </div>
    <?php endif; ?>
</div>

<style>
.stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 20px;
}

.stat-card {
    background: #fff;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    display: flex;
    align-items: center;
    gap: 15px;
}

.stat-card.success { border-left: 4px solid #52c41a; }
.stat-card.danger { border-left: 4px solid #ff4d4f; }
.stat-card.warning { border-left: 4px solid #faad14; }

.stat-icon {
    font-size: 32px;
}

.stat-content {
    flex: 1;
}

.stat-value {
    font-size: 24px;
    font-weight: bold;
    color: #333;
}

.stat-label {
    color: #666;
    font-size: 13px;
    margin-top: 4px;
}

.user-info-mini {
    display: flex;
    align-items: center;
    gap: 10px;
}

.mini-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
}

.points-change {
    font-weight: bold;
    font-size: 15px;
}

.points-change.positive {
    color: #52c41a;
}

.points-change.negative {
    color: #ff4d4f;
}

.balance {
    color: #666;
    font-family: monospace;
}

.description {
    color: #666;
    font-size: 13px;
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    display: inline-block;
}

.time-info {
    font-size: 13px;
}

.search-form {
    display: flex;
    gap: 10px;
    align-items: center;
}

.search-form select {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    min-width: 140px;
}

.page-info {
    margin-left: 15px;
    color: #666;
    font-size: 13px;
}

@media (max-width: 1200px) {
    .stats-row {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .stats-row {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
