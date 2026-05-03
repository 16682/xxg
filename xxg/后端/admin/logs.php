<?php
require_once 'config/config.php';
checkLogin();

$db = getDBConnection();

// 获取日志列表
$page = $_GET['page'] ?? 1;
$limit = 50;
$offset = ($page - 1) * $limit;

$stmt = $db->query("SELECT COUNT(*) as count FROM admin_log");
$total = $stmt->fetch()['count'];
$total_pages = ceil($total / $limit);

$stmt = $db->query("SELECT * FROM admin_log ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
$logs = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
    <h2>📝 操作日志</h2>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>管理员</th>
                    <th>操作</th>
                    <th>详情</th>
                    <th>IP地址</th>
                    <th>操作时间</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?php echo $log['id']; ?></td>
                    <td><?php echo htmlspecialchars($log['admin_name']); ?></td>
                    <td><?php echo htmlspecialchars($log['action']); ?></td>
                    <td><?php echo htmlspecialchars($log['details'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($log['ip']); ?></td>
                    <td><?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?php echo $i; ?>" 
           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
