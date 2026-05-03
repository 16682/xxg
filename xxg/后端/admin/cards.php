<?php
require_once 'config/config.php';
checkLogin();

$db = getDBConnection();

// 处理操作
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'generate') {
        $card_type = $_POST['card_type'] ?? 'points';
        $value = (int)($_POST['value'] ?? 100);
        $count = min((int)($_POST['count'] ?? 1), 500); // 最多500张
        $expire_days = (int)($_POST['expire_days'] ?? 0);
        $prefix = strtoupper(trim($_POST['prefix'] ?? ''));
        
        if ($value <= 0) {
            jsonResponse(false, '价值必须大于0');
        }
        
        if ($count <= 0) {
            jsonResponse(false, '数量必须大于0');
        }
        
        try {
            // 检查remark字段是否存在
            $columns = $db->query("SHOW COLUMNS FROM cards LIKE 'remark'")->fetch();
            $hasRemark = !empty($columns);
            
            if ($hasRemark) {
                $stmt = $db->prepare("INSERT INTO cards (card_no, card_type, value, expire_at, remark) VALUES (?, ?, ?, ?, ?)");
            } else {
                $stmt = $db->prepare("INSERT INTO cards (card_no, card_type, value, expire_at) VALUES (?, ?, ?, ?)");
            }
            
            $generated = [];
            for ($i = 0; $i < $count; $i++) {
                $card_no = $prefix . strtoupper(substr(md5(uniqid() . mt_rand()), 0, 16 - strlen($prefix)));
                $expire_at = $expire_days > 0 ? date('Y-m-d H:i:s', strtotime("+$expire_days days")) : null;
                
                if ($hasRemark) {
                    $remark = "批量生成 " . date('Y-m-d H:i');
                    $stmt->execute([$card_no, $card_type, $value, $expire_at, $remark]);
                } else {
                    $stmt->execute([$card_no, $card_type, $value, $expire_at]);
                }
                $generated[] = $card_no;
            }
            
            // 记录操作日志
            logAdminAction('生成卡密', "类型:{$card_type}, 价值:{$value}, 数量:{$count}");
            
            jsonResponse(true, "成功生成 $count 张卡密", ['cards' => $generated]);
        } catch (Exception $e) {
            jsonResponse(false, '生成失败: ' . $e->getMessage());
        }
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'];
        $stmt = $db->prepare("DELETE FROM cards WHERE id = ? AND status = 0");
        $stmt->execute([$id]);
        
        logAdminAction('删除卡密', "ID: $id");
        jsonResponse(true, '删除成功');
    }
    
    if ($action === 'batch_delete') {
        $ids = $_POST['ids'] ?? '';
        if (!empty($ids)) {
            $id_arr = array_filter(explode(',', $ids), 'is_numeric');
            if (!empty($id_arr)) {
                $placeholders = implode(',', array_fill(0, count($id_arr), '?'));
                $stmt = $db->prepare("DELETE FROM cards WHERE id IN ($placeholders) AND status = 0");
                $stmt->execute($id_arr);
                $deleted = $stmt->rowCount();
                
                logAdminAction('批量删除卡密', "删除 $deleted 张");
                jsonResponse(true, "成功删除 $deleted 张卡密");
            }
        }
        jsonResponse(false, '请选择要删除的卡密');
    }
    
    if ($action === 'export') {
        $filter = $_POST['filter'] ?? 'unused';
        $where = '';
        if ($filter === 'unused') {
            $where = " WHERE status = 0";
        } elseif ($filter === 'used') {
            $where = " WHERE status = 1";
        }
        
        $stmt = $db->query("SELECT card_no, card_type, value, status, expire_at, created_at FROM cards $where ORDER BY created_at DESC");
        $cards = $stmt->fetchAll();
        
        logAdminAction('导出卡密', "筛选: $filter, 数量: " . count($cards));
        jsonResponse(true, '导出成功', ['cards' => $cards]);
    }
}

// 获取卡密列表
$page = $_GET['page'] ?? 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$card_type_filter = $_GET['card_type'] ?? '';

$where = ' WHERE 1=1';
if ($filter === 'unused') {
    $where .= " AND status = 0";
} elseif ($filter === 'used') {
    $where .= " AND status = 1";
} elseif ($filter === 'expired') {
    $where .= " AND status = 2";
}

if (!empty($search)) {
    $search_safe = $db->quote("%$search%");
    $where .= " AND (card_no LIKE $search_safe OR remark LIKE $search_safe)";
}

if (!empty($card_type_filter)) {
    $where .= " AND card_type = " . $db->quote($card_type_filter);
}

$stmt = $db->query("SELECT COUNT(*) as count FROM cards $where");
$total = $stmt->fetch()['count'];
$total_pages = ceil($total / $limit);

$stmt = $db->query("SELECT c.*, u.nickname FROM cards c LEFT JOIN users u ON c.user_id = u.id $where ORDER BY c.created_at DESC LIMIT $limit OFFSET $offset");
$cards = $stmt->fetchAll();

// 统计数据
$stmt = $db->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as unused,
    SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as used,
    SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as expired,
    SUM(CASE WHEN card_type = 'points' AND status = 0 THEN 1 ELSE 0 END) as points_unused,
    SUM(CASE WHEN card_type = 'vip' AND status = 0 THEN 1 ELSE 0 END) as vip_unused
FROM cards");
$stats = $stmt->fetch();

include 'includes/header.php';
?>

<div class="page-header">
    <h2>🎫 卡密管理</h2>
    <div class="header-actions">
        <button class="btn" onclick="exportCards()">📥 导出卡密</button>
        <button class="btn btn-primary" onclick="showGenerateModal()">➕ 生成卡密</button>
    </div>
</div>

<!-- 统计卡片 -->
<div class="stats-row">
    <div class="stat-card">
        <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
        <div class="stat-label">总卡密数</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color: #28a745;"><?php echo number_format($stats['unused']); ?></div>
        <div class="stat-label">未使用</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color: #6c757d;"><?php echo number_format($stats['used']); ?></div>
        <div class="stat-label">已使用</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color: #dc3545;"><?php echo number_format($stats['expired']); ?></div>
        <div class="stat-label">已过期</div>
    </div>
</div>

<!-- 搜索和筛选 -->
<div class="filter-bar">
    <form method="GET" class="search-form">
        <input type="text" name="search" placeholder="搜索卡号或备注..." value="<?php echo htmlspecialchars($search); ?>">
        <select name="card_type">
            <option value="">全部类型</option>
            <option value="points" <?php echo $card_type_filter === 'points' ? 'selected' : ''; ?>>积分卡</option>
            <option value="vip" <?php echo $card_type_filter === 'vip' ? 'selected' : ''; ?>>VIP卡</option>
        </select>
        <input type="hidden" name="filter" value="<?php echo $filter; ?>">
        <button type="submit" class="btn btn-primary">搜索</button>
        <?php if (!empty($search) || !empty($card_type_filter)): ?>
        <a href="?filter=<?php echo $filter; ?>" class="btn">清除</a>
        <?php endif; ?>
    </form>
</div>

<div class="filter-tabs">
    <a href="?filter=all<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($card_type_filter) ? '&card_type=' . urlencode($card_type_filter) : ''; ?>" class="tab <?php echo $filter === 'all' ? 'active' : ''; ?>">全部 (<?php echo $stats['total']; ?>)</a>
    <a href="?filter=unused<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($card_type_filter) ? '&card_type=' . urlencode($card_type_filter) : ''; ?>" class="tab <?php echo $filter === 'unused' ? 'active' : ''; ?>">未使用 (<?php echo $stats['unused']; ?>)</a>
    <a href="?filter=used<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($card_type_filter) ? '&card_type=' . urlencode($card_type_filter) : ''; ?>" class="tab <?php echo $filter === 'used' ? 'active' : ''; ?>">已使用 (<?php echo $stats['used']; ?>)</a>
    <a href="?filter=expired<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($card_type_filter) ? '&card_type=' . urlencode($card_type_filter) : ''; ?>" class="tab <?php echo $filter === 'expired' ? 'active' : ''; ?>">已过期 (<?php echo $stats['expired']; ?>)</a>
</div>

<div class="content-card">
    <div class="table-actions" style="margin-bottom: 16px;">
        <label style="display: flex; align-items: center; gap: 8px;">
            <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
            <span>全选</span>
        </label>
        <button class="btn btn-sm btn-danger" onclick="batchDelete()" style="margin-left: 16px;">批量删除</button>
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th width="40"><input type="checkbox" id="selectAllHead" onchange="toggleSelectAll()"></th>
                    <th>ID</th>
                    <th>卡号</th>
                    <th>类型</th>
                    <th>价值</th>
                    <th>状态</th>
                    <th>使用用户</th>
                    <th>使用时间</th>
                    <th>过期时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cards as $card): ?>
                <tr>
                    <td>
                        <?php if ($card['status'] == 0): ?>
                        <input type="checkbox" class="card-checkbox" value="<?php echo $card['id']; ?>">
                        <?php endif; ?>
                    </td>
                    <td><?php echo $card['id']; ?></td>
                    <td>
                        <code class="card-code" onclick="copyCard('<?php echo $card['card_no']; ?>')" title="点击复制"><?php echo $card['card_no']; ?></code>
                    </td>
                    <td>
                        <?php if ($card['card_type'] === 'points'): ?>
                        <span class="badge badge-info">积分卡</span>
                        <?php else: ?>
                        <span class="badge badge-vip">VIP卡</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($card['card_type'] === 'points'): ?>
                        <strong><?php echo number_format($card['value']); ?></strong> 积分
                        <?php else: ?>
                        <strong><?php echo $card['value']; ?></strong> 天
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($card['status'] == 0): ?>
                        <span class="badge badge-success">未使用</span>
                        <?php elseif ($card['status'] == 1): ?>
                        <span class="badge">已使用</span>
                        <?php else: ?>
                        <span class="badge badge-danger">已过期</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $card['nickname'] ?? '-'; ?></td>
                    <td><?php echo $card['used_at'] ? date('Y-m-d H:i', strtotime($card['used_at'])) : '-'; ?></td>
                    <td><?php echo $card['expire_at'] ? date('Y-m-d', strtotime($card['expire_at'])) : '永久'; ?></td>
                    <td>
                        <?php if ($card['status'] == 0): ?>
                        <button class="btn btn-sm" onclick="copyCard('<?php echo $card['card_no']; ?>')">复制</button>
                        <button class="btn btn-sm btn-danger" onclick="deleteCard(<?php echo $card['id']; ?>)">删除</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?php echo $i; ?>&filter=<?php echo $filter; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($card_type_filter) ? '&card_type=' . urlencode($card_type_filter) : ''; ?>" class="<?php echo $page == $i ? 'active' : ''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<!-- 生成卡密模态框 -->
<div id="generateModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>生成卡密</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST" onsubmit="return generateCards(event)">
            <input type="hidden" name="action" value="generate">
            <div class="form-group">
                <label>卡密类型</label>
                <select name="card_type" required>
                    <option value="points">积分卡</option>
                    <option value="vip">VIP卡</option>
                </select>
            </div>
            <div class="form-group">
                <label>价值（积分数量或VIP天数）</label>
                <input type="number" name="value" required min="1">
            </div>
            <div class="form-group">
                <label>生成数量（最多500张）</label>
                <input type="number" name="count" required min="1" max="500" value="10">
            </div>
            <div class="form-group">
                <label>卡号前缀（可选，如VIP、PT等）</label>
                <input type="text" name="prefix" maxlength="4" placeholder="留空则无前缀">
            </div>
            <div class="form-group">
                <label>有效期（天，0为永久）</label>
                <input type="number" name="expire_days" value="0" min="0">
            </div>
            <div class="form-actions">
                <button type="button" class="btn" onclick="closeModal()">取消</button>
                <button type="submit" class="btn btn-primary">生成</button>
            </div>
        </form>
    </div>
</div>

<!-- 导出结果模态框 -->
<div id="exportModal" class="modal">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3>📥 导出卡密</h3>
            <span class="close" onclick="closeExportModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div class="export-options" style="margin-bottom: 16px;">
                <label>导出范围：</label>
                <select id="exportFilter">
                    <option value="unused">未使用</option>
                    <option value="all">全部</option>
                    <option value="used">已使用</option>
                </select>
                <button class="btn btn-primary" onclick="doExport()">导出</button>
            </div>
            <div id="exportResult" style="display: none;">
                <div style="margin-bottom: 12px;">
                    <span id="exportCount"></span>
                    <button class="btn btn-sm" onclick="copyExportText()">复制全部</button>
                    <button class="btn btn-sm" onclick="downloadExport()">下载TXT</button>
                </div>
                <textarea id="exportText" style="width: 100%; height: 300px; font-family: monospace; font-size: 12px;"></textarea>
            </div>
        </div>
    </div>
</div>

<script>
let exportedCards = [];

function showGenerateModal() {
    document.getElementById('generateModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('generateModal').style.display = 'none';
}

function generateCards(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    
    fetch('cards.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(text => {
        console.log('Response:', text);
        try {
            const data = JSON.parse(text);
            if (data.success) {
                // 显示生成的卡密
                if (data.data && data.data.cards && data.data.cards.length > 0) {
                    const cardList = data.data.cards.join('\n');
                    if (confirm(`成功生成 ${data.data.cards.length} 张卡密！\n\n是否复制到剪贴板？`)) {
                        copyToClipboard(cardList);
                    }
                } else {
                    alert(data.message);
                }
                closeModal();
                location.reload();
            } else {
                alert(data.message || '生成失败');
            }
        } catch (err) {
            console.error('JSON解析错误:', err);
            alert('服务器返回格式错误，请查看控制台');
        }
    })
    .catch(err => {
        console.error('请求错误:', err);
        alert('请求失败: ' + err.message);
    });
    
    return false;
}

function deleteCard(id) {
    if (!confirm('确定要删除这张卡密吗？')) return;
    
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);
    
    fetch('cards.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if (data.success) location.reload();
    });
}

function copyCard(cardNo) {
    copyToClipboard(cardNo);
    alert('已复制: ' + cardNo);
}

function copyToClipboard(text) {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand('copy');
    document.body.removeChild(textarea);
}

// 全选功能
function toggleSelectAll() {
    const checkboxes = document.querySelectorAll('.card-checkbox');
    const selectAll = document.getElementById('selectAll');
    const selectAllHead = document.getElementById('selectAllHead');
    const checked = selectAll ? selectAll.checked : selectAllHead.checked;
    
    checkboxes.forEach(cb => cb.checked = checked);
    if (selectAll) selectAll.checked = checked;
    if (selectAllHead) selectAllHead.checked = checked;
}

// 批量删除
function batchDelete() {
    const checkboxes = document.querySelectorAll('.card-checkbox:checked');
    if (checkboxes.length === 0) {
        alert('请选择要删除的卡密');
        return;
    }
    
    if (!confirm(`确定要删除选中的 ${checkboxes.length} 张卡密吗？`)) return;
    
    const ids = Array.from(checkboxes).map(cb => cb.value).join(',');
    
    const formData = new FormData();
    formData.append('action', 'batch_delete');
    formData.append('ids', ids);
    
    fetch('cards.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if (data.success) location.reload();
    });
}

// 导出功能
function exportCards() {
    document.getElementById('exportModal').style.display = 'flex';
    document.getElementById('exportResult').style.display = 'none';
}

function closeExportModal() {
    document.getElementById('exportModal').style.display = 'none';
}

function doExport() {
    const filter = document.getElementById('exportFilter').value;
    
    const formData = new FormData();
    formData.append('action', 'export');
    formData.append('filter', filter);
    
    fetch('cards.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success && data.data.cards) {
            exportedCards = data.data.cards;
            const lines = exportedCards.map(c => {
                const type = c.card_type === 'points' ? '积分' : 'VIP';
                const value = c.card_type === 'points' ? c.value + '积分' : c.value + '天';
                return `${c.card_no}\t${type}\t${value}`;
            });
            
            document.getElementById('exportText').value = lines.join('\n');
            document.getElementById('exportCount').textContent = `共 ${exportedCards.length} 张卡密`;
            document.getElementById('exportResult').style.display = 'block';
        } else {
            alert('导出失败');
        }
    });
}

function copyExportText() {
    const textarea = document.getElementById('exportText');
    textarea.select();
    document.execCommand('copy');
    alert('已复制到剪贴板');
}

function downloadExport() {
    const text = document.getElementById('exportText').value;
    const blob = new Blob([text], { type: 'text/plain' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = '卡密导出_' + new Date().toISOString().slice(0, 10) + '.txt';
    a.click();
    URL.revokeObjectURL(url);
}
</script>

<?php include 'includes/footer.php'; ?>
