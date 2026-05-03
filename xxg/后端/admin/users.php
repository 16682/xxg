<?php
require_once 'config/config.php';
checkLogin();

$db = getDBConnection();

// 处理操作
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_points') {
        $user_id = $_POST['user_id'];
        $points = $_POST['points'];
        
        $stmt = $db->prepare("UPDATE users SET points = points + ? WHERE id = ?");
        $stmt->execute([$points, $user_id]);
        
        // 记录积分日志
        $stmt = $db->prepare("SELECT points FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $new_balance = $stmt->fetch()['points'];
        
        $stmt = $db->prepare("INSERT INTO points_log (user_id, type, points, balance, description) VALUES (?, 'admin_adjust', ?, ?, '管理员调整')");
        $stmt->execute([$user_id, $points, $new_balance]);
        
        jsonResponse(true, '积分更新成功');
    }
    
    if ($action === 'toggle_status') {
        $user_id = $_POST['user_id'];
        $stmt = $db->prepare("UPDATE users SET status = 1 - status WHERE id = ?");
        $stmt->execute([$user_id]);
        
        jsonResponse(true, '状态更新成功');
    }
    
    if ($action === 'set_vip') {
        $user_id = $_POST['user_id'];
        $days = intval($_POST['days']);
        
        if ($days <= 0) {
            jsonResponse(false, '天数必须大于0');
        }
        
        // 获取当前用户信息
        $stmt = $db->prepare("SELECT is_vip, vip_expire_date FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        // 计算新的到期时间
        if ($user['is_vip'] && strtotime($user['vip_expire_date']) > time()) {
            // 如果已是VIP且未过期，在原有基础上增加天数
            $expire_date = date('Y-m-d H:i:s', strtotime($user['vip_expire_date'] . " +{$days} days"));
        } else {
            // 如果不是VIP或已过期，从现在开始计算
            $expire_date = date('Y-m-d H:i:s', strtotime("+{$days} days"));
        }
        
        // 更新VIP状态
        $stmt = $db->prepare("UPDATE users SET is_vip = 1, vip_expire_date = ? WHERE id = ?");
        $stmt->execute([$expire_date, $user_id]);
        
        // 记录操作日志
        $stmt = $db->prepare("INSERT INTO admin_log (admin_id, action, details) VALUES (?, 'set_vip', ?)");
        $stmt->execute([$_SESSION['admin_id'], "为用户ID:{$user_id}开通{$days}天VIP，到期时间:{$expire_date}"]);
        
        jsonResponse(true, "VIP开通成功，到期时间：" . date('Y-m-d', strtotime($expire_date)));
    }
    
    if ($action === 'cancel_vip') {
        $user_id = $_POST['user_id'];
        
        // 取消VIP
        $stmt = $db->prepare("UPDATE users SET is_vip = 0, vip_expire_date = NULL WHERE id = ?");
        $stmt->execute([$user_id]);
        
        // 记录操作日志
        $stmt = $db->prepare("INSERT INTO admin_log (admin_id, action, details) VALUES (?, 'cancel_vip', ?)");
        $stmt->execute([$_SESSION['admin_id'], "取消用户ID:{$user_id}的VIP"]);
        
        jsonResponse(true, 'VIP已取消');
    }
}

// 获取用户列表
$page = $_GET['page'] ?? 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$search = $_GET['search'] ?? '';
$where = '';
if ($search) {
    $where = " WHERE nickname LIKE '%$search%' OR phone LIKE '%$search%' OR id = '$search'";
}

$stmt = $db->query("SELECT COUNT(*) as count FROM users $where");
$total = $stmt->fetch()['count'];
$total_pages = ceil($total / $limit);

$stmt = $db->query("SELECT * FROM users $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$users = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
    <h2>👥 用户管理</h2>
    <div class="header-actions">
        <form method="GET" class="search-form">
            <input type="text" name="search" placeholder="搜索用户ID/昵称/手机号" value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit">搜索</button>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>用户信息</th>
                    <th>积分</th>
                    <th>VIP状态</th>
                    <th>邀请人数</th>
                    <th>注册时间</th>
                    <th>状态</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                <tr>
                    <td><?php echo $user['id']; ?></td>
                    <td>
                        <div class="user-info">
                            <?php if ($user['avatar']): ?>
                            <img src="<?php echo htmlspecialchars($user['avatar']); ?>" alt="" class="user-avatar">
                            <?php endif; ?>
                            <div>
                                <div class="user-nickname"><?php echo htmlspecialchars($user['nickname'] ?? '未设置'); ?></div>
                                <div class="user-phone"><?php echo htmlspecialchars($user['phone'] ?? '未绑定'); ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="points-info">
                            <div>当前：<?php echo number_format($user['points']); ?></div>
                            <div class="text-muted">累计：<?php echo number_format($user['total_points']); ?></div>
                        </div>
                    </td>
                    <td>
                        <?php if ($user['is_vip'] && strtotime($user['vip_expire_date']) > time()): ?>
                        <span class="badge badge-vip">VIP</span>
                        <div class="text-muted"><?php echo date('Y-m-d', strtotime($user['vip_expire_date'])); ?></div>
                        <?php else: ?>
                        <span class="badge">普通</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $user['invite_count']; ?>人</td>
                    <td><?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?></td>
                    <td>
                        <?php if ($user['status']): ?>
                        <span class="badge badge-success">正常</span>
                        <?php else: ?>
                        <span class="badge badge-danger">禁用</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <button class="btn btn-sm" onclick="editPoints(<?php echo $user['id']; ?>, <?php echo $user['points']; ?>)">调整积分</button>
                        <?php if ($user['is_vip'] && strtotime($user['vip_expire_date']) > time()): ?>
                        <button class="btn btn-sm btn-warning" onclick="setVip(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['nickname']); ?>')">续费VIP</button>
                        <button class="btn btn-sm btn-danger" onclick="cancelVip(<?php echo $user['id']; ?>)">取消VIP</button>
                        <?php else: ?>
                        <button class="btn btn-sm btn-success" onclick="setVip(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['nickname']); ?>')">开通VIP</button>
                        <?php endif; ?>
                        <button class="btn btn-sm" onclick="toggleStatus(<?php echo $user['id']; ?>)">
                            <?php echo $user['status'] ? '禁用' : '启用'; ?>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" 
           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<script>
function editPoints(userId, currentPoints) {
    const points = prompt('请输入要增加的积分（负数为减少）：', '0');
    if (points === null) return;
    
    const formData = new FormData();
    formData.append('action', 'update_points');
    formData.append('user_id', userId);
    formData.append('points', points);
    
    fetch('users.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if (data.success) location.reload();
    });
}

function setVip(userId, nickname) {
    const days = prompt(`为用户"${nickname}"开通VIP\n\n请输入天数：\n30 = 月卡\n90 = 季卡\n365 = 年卡`, '30');
    if (days === null) return;
    
    const daysNum = parseInt(days);
    if (isNaN(daysNum) || daysNum <= 0) {
        alert('请输入有效的天数');
        return;
    }
    
    if (!confirm(`确定为用户"${nickname}"开通${daysNum}天VIP吗？`)) return;
    
    const formData = new FormData();
    formData.append('action', 'set_vip');
    formData.append('user_id', userId);
    formData.append('days', daysNum);
    
    fetch('users.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if (data.success) location.reload();
    });
}

function cancelVip(userId) {
    if (!confirm('确定要取消该用户的VIP吗？')) return;
    
    const formData = new FormData();
    formData.append('action', 'cancel_vip');
    formData.append('user_id', userId);
    
    fetch('users.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if (data.success) location.reload();
    });
}

function toggleStatus(userId) {
    if (!confirm('确定要切换用户状态吗？')) return;
    
    const formData = new FormData();
    formData.append('action', 'toggle_status');
    formData.append('user_id', userId);
    
    fetch('users.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if (data.success) location.reload();
    });
}
</script>

<?php include 'includes/footer.php'; ?>
