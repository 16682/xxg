<?php
require_once 'config/config.php';
checkLogin();

$db = getDBConnection();

// 处理POST请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save_config';
    
    // 保存积分配置
    if ($action === 'save_config') {
        $configs = $_POST['config'] ?? [];
        $stmt = $db->prepare("INSERT INTO system_config (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = ?");
        foreach ($configs as $key => $value) {
            $stmt->execute([$key, $value, $value]);
        }
        $stmt = $db->prepare("INSERT INTO admin_log (admin_name, action, ip) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['admin_username'], '更新运营配置', $_SERVER['REMOTE_ADDR']]);
        $success = '配置保存成功';
    }
    
    // VIP套餐操作
    if ($action === 'add_package') {
        $stmt = $db->prepare("INSERT INTO vip_packages (name, days, points, icon, description, is_recommended, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['name'],
            $_POST['days'],
            $_POST['points'],
            $_POST['icon'] ?: '👑',
            $_POST['description'],
            isset($_POST['is_recommended']) ? 1 : 0,
            $_POST['sort_order'] ?: 0
        ]);
        jsonResponse(true, '套餐添加成功');
    }
    
    if ($action === 'update_package') {
        $stmt = $db->prepare("UPDATE vip_packages SET name=?, days=?, points=?, icon=?, description=?, is_recommended=?, sort_order=? WHERE id=?");
        $stmt->execute([
            $_POST['name'],
            $_POST['days'],
            $_POST['points'],
            $_POST['icon'] ?: '👑',
            $_POST['description'],
            isset($_POST['is_recommended']) ? 1 : 0,
            $_POST['sort_order'] ?: 0,
            $_POST['id']
        ]);
        jsonResponse(true, '套餐更新成功');
    }
    
    if ($action === 'toggle_package') {
        $stmt = $db->prepare("UPDATE vip_packages SET is_enabled = 1 - is_enabled WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        jsonResponse(true, '状态更新成功');
    }
    
    if ($action === 'delete_package') {
        $stmt = $db->prepare("DELETE FROM vip_packages WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        jsonResponse(true, '删除成功');
    }
    
    // 广告操作
    if ($action === 'add_ad') {
        $stmt = $db->prepare("INSERT INTO ad_config (ad_type, ad_unit_id, ad_name, is_enabled) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_POST['ad_type'], $_POST['ad_unit_id'], $_POST['ad_name'], isset($_POST['is_enabled']) ? 1 : 0]);
        jsonResponse(true, '添加成功');
    }
    
    if ($action === 'toggle_ad') {
        $stmt = $db->prepare("UPDATE ad_config SET is_enabled = 1 - is_enabled WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        jsonResponse(true, '状态更新成功');
    }
    
    if ($action === 'delete_ad') {
        $stmt = $db->prepare("DELETE FROM ad_config WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        jsonResponse(true, '删除成功');
    }
}

// 获取配置
$stmt = $db->query("SELECT config_key, config_value FROM system_config ORDER BY id");
$configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// 获取VIP套餐
$stmt = $db->query("SELECT * FROM vip_packages ORDER BY sort_order ASC, id ASC");
$packages = $stmt->fetchAll();

// 获取广告配置
$stmt = $db->query("SELECT * FROM ad_config ORDER BY created_at DESC");
$ads = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
    <h2>💰 运营配置</h2>
    <p class="page-desc">积分规则、VIP套餐、广告位管理</p>
</div>

<?php if (isset($success)): ?>
<div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<!-- Tab导航 -->
<div class="tab-nav">
    <button class="tab-btn active" onclick="switchTab('points')">🎁 积分配置</button>
    <button class="tab-btn" onclick="switchTab('vip')">👑 VIP套餐</button>
    <button class="tab-btn" onclick="switchTab('ads')">📺 广告管理</button>
</div>

<!-- 积分配置 -->
<form method="POST" id="configForm">
    <input type="hidden" name="action" value="save_config">
    <div class="tab-content active" id="tab-points">
        <div class="content-card">
            <div class="card-header"><h3>📝 注册与签到</h3></div>
            <div class="form-row">
                <div class="form-group third">
                    <label>注册赠送积分</label>
                    <input type="number" name="config[register_points]" value="<?php echo $configs['register_points'] ?? 100; ?>">
                </div>
                <div class="form-group third">
                    <label>每日签到积分</label>
                    <input type="number" name="config[sign_points]" value="<?php echo $configs['sign_points'] ?? 20; ?>">
                </div>
                <div class="form-group third">
                    <label>首次修改奖励</label>
                    <input type="number" name="config[first_modify_points]" value="<?php echo $configs['first_modify_points'] ?? 30; ?>">
                </div>
            </div>
        </div>
        
        <div class="content-card">
            <div class="card-header"><h3>📢 推广奖励</h3></div>
            <div class="form-row">
                <div class="form-group third">
                    <label>邀请好友积分</label>
                    <input type="number" name="config[invite_points]" value="<?php echo $configs['invite_points'] ?? 50; ?>">
                </div>
                <div class="form-group third">
                    <label>分享小程序积分</label>
                    <input type="number" name="config[share_points]" value="<?php echo $configs['share_points'] ?? 10; ?>">
                </div>
                <div class="form-group third">
                    <label>每日分享上限</label>
                    <input type="number" name="config[share_daily_limit]" value="<?php echo $configs['share_daily_limit'] ?? 3; ?>">
                </div>
            </div>
        </div>
        
        <div class="content-card">
            <div class="card-header"><h3>🎬 广告奖励</h3></div>
            <div class="form-row">
                <div class="form-group half">
                    <label>观看广告积分</label>
                    <input type="number" name="config[ad_points]" value="<?php echo $configs['ad_points'] ?? 20; ?>">
                </div>
                <div class="form-group half">
                    <label>每日观看上限</label>
                    <input type="number" name="config[ad_daily_limit]" value="<?php echo $configs['ad_daily_limit'] ?? 3; ?>">
                </div>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-lg">💾 保存配置</button>
        </div>
    </div>
</form>

<!-- VIP套餐管理 -->
<div class="tab-content" id="tab-vip">
    <div class="content-card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h3>👑 VIP套餐管理</h3>
            <button type="button" class="btn btn-primary btn-sm" onclick="showPackageModal()">+ 添加套餐</button>
        </div>
        
        <?php if (empty($packages)): ?>
        <div class="empty-state">
            <div class="empty-icon">👑</div>
            <p>暂无VIP套餐</p>
            <button type="button" class="btn btn-primary" onclick="showPackageModal()">添加第一个套餐</button>
        </div>
        <?php else: ?>
        <div class="package-list">
            <?php foreach ($packages as $pkg): ?>
            <div class="package-card <?php echo $pkg['is_recommended'] ? 'recommended' : ''; ?> <?php echo !$pkg['is_enabled'] ? 'disabled' : ''; ?>">
                <?php if ($pkg['is_recommended']): ?>
                <div class="pkg-badge">推荐</div>
                <?php endif; ?>
                <?php if (!$pkg['is_enabled']): ?>
                <div class="pkg-badge disabled">已禁用</div>
                <?php endif; ?>
                <div class="pkg-icon"><?php echo $pkg['icon']; ?></div>
                <div class="pkg-name"><?php echo htmlspecialchars($pkg['name']); ?></div>
                <div class="pkg-days"><?php echo $pkg['days']; ?>天</div>
                <div class="pkg-points"><?php echo number_format($pkg['points']); ?> 积分</div>
                <div class="pkg-desc"><?php echo htmlspecialchars($pkg['description']); ?></div>
                <div class="pkg-actions">
                    <button class="btn btn-sm" onclick='editPackage(<?php echo json_encode($pkg); ?>)'>编辑</button>
                    <button class="btn btn-sm" onclick="togglePackage(<?php echo $pkg['id']; ?>)">
                        <?php echo $pkg['is_enabled'] ? '禁用' : '启用'; ?>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="deletePackage(<?php echo $pkg['id']; ?>)">删除</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="content-card">
        <div class="card-header"><h3>✨ VIP特权说明</h3></div>
        <div class="vip-benefits">
            <div class="benefit-item"><span class="benefit-icon">🆓</span><span>修改步数免费</span></div>
            <div class="benefit-item"><span class="benefit-icon">⏰</span><span>定时自动执行</span></div>
            <div class="benefit-item"><span class="benefit-icon">📱</span><span>多账号管理</span></div>
            <div class="benefit-item"><span class="benefit-icon">👑</span><span>专属VIP标识</span></div>
        </div>
    </div>
</div>

<!-- 广告管理 -->
<div class="tab-content" id="tab-ads">
    <div class="content-card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h3>📺 广告位管理</h3>
            <button type="button" class="btn btn-primary btn-sm" onclick="showAdModal()">+ 添加广告位</button>
        </div>
        
        <?php if (empty($ads)): ?>
        <div class="empty-state">
            <div class="empty-icon">📺</div>
            <p>暂无广告配置</p>
        </div>
        <?php else: ?>
        <div class="ad-list">
            <?php foreach ($ads as $ad): ?>
            <div class="ad-item">
                <div class="ad-info">
                    <div class="ad-type"><?php echo ['rewarded'=>'🎁激励视频','banner'=>'🏷️横幅','video'=>'🎬视频','interstitial'=>'📱插屏'][$ad['ad_type']] ?? $ad['ad_type']; ?></div>
                    <div class="ad-name"><?php echo htmlspecialchars($ad['ad_name']); ?></div>
                    <code><?php echo htmlspecialchars($ad['ad_unit_id']); ?></code>
                </div>
                <div class="ad-actions">
                    <span class="badge <?php echo $ad['is_enabled'] ? 'badge-success' : ''; ?>"><?php echo $ad['is_enabled'] ? '启用' : '禁用'; ?></span>
                    <button class="btn btn-sm" onclick="toggleAd(<?php echo $ad['id']; ?>)"><?php echo $ad['is_enabled'] ? '禁用' : '启用'; ?></button>
                    <button class="btn btn-sm btn-danger" onclick="deleteAd(<?php echo $ad['id']; ?>)">删除</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- VIP套餐模态框 -->
<div id="packageModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="packageModalTitle">添加VIP套餐</h3>
            <span class="close" onclick="closePackageModal()">&times;</span>
        </div>
        <form id="packageForm" onsubmit="return savePackage(event)">
            <input type="hidden" name="id" id="pkg_id">
            <input type="hidden" name="action" id="pkg_action" value="add_package">
            <div class="form-row">
                <div class="form-group half">
                    <label>套餐名称 *</label>
                    <input type="text" name="name" id="pkg_name" placeholder="如：月卡、季卡" required>
                </div>
                <div class="form-group half">
                    <label>图标</label>
                    <input type="text" name="icon" id="pkg_icon" placeholder="如：👑📅🏆" maxlength="10">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group half">
                    <label>有效天数 *</label>
                    <input type="number" name="days" id="pkg_days" placeholder="30" required min="1">
                </div>
                <div class="form-group half">
                    <label>所需积分 *</label>
                    <input type="number" name="points" id="pkg_points" placeholder="200" required min="0">
                </div>
            </div>
            <div class="form-group">
                <label>套餐描述</label>
                <input type="text" name="description" id="pkg_desc" placeholder="如：体验VIP特权">
            </div>
            <div class="form-row">
                <div class="form-group half">
                    <label>排序（越小越前）</label>
                    <input type="number" name="sort_order" id="pkg_sort" value="0">
                </div>
                <div class="form-group half" style="display: flex; align-items: center; padding-top: 25px;">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_recommended" id="pkg_recommended">
                        <span>设为推荐套餐</span>
                    </label>
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn" onclick="closePackageModal()">取消</button>
                <button type="submit" class="btn btn-primary">保存</button>
            </div>
        </form>
    </div>
</div>

<!-- 广告模态框 -->
<div id="adModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>添加广告位</h3>
            <span class="close" onclick="closeAdModal()">&times;</span>
        </div>
        <form onsubmit="return addAd(event)">
            <div class="form-group">
                <label>广告名称</label>
                <input type="text" name="ad_name" placeholder="如：首页横幅广告" required>
            </div>
            <div class="form-group">
                <label>广告类型</label>
                <select name="ad_type" required>
                    <option value="rewarded">🎁 激励视频广告（推荐）</option>
                    <option value="banner">🏷️ 横幅广告</option>
                    <option value="video">🎬 视频广告</option>
                    <option value="interstitial">📱 插屏广告</option>
                </select>
                <small style="color:#888;font-size:12px;">激励视频广告：用户看完广告才能获得积分奖励</small>
            </div>
            <div class="form-group">
                <label>广告位ID</label>
                <input type="text" name="ad_unit_id" placeholder="从微信公众平台获取" required>
            </div>
            <div class="form-group">
                <label class="checkbox-label"><input type="checkbox" name="is_enabled" checked><span>启用</span></label>
            </div>
            <div class="form-actions">
                <button type="button" class="btn" onclick="closeAdModal()">取消</button>
                <button type="submit" class="btn btn-primary">添加</button>
            </div>
        </form>
    </div>
</div>

<style>
.page-desc { color: #666; font-size: 14px; margin-top: 5px; }
.tab-nav { display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 10px; }
.tab-btn { padding: 10px 20px; border: none; background: none; font-size: 14px; cursor: pointer; border-radius: 8px 8px 0 0; color: #666; }
.tab-btn:hover { background: #f5f5f5; }
.tab-btn.active { background: #7B8CDE; color: #fff; }
.tab-content { display: none; }
.tab-content.active { display: block; }
.card-header { margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #eee; }
.card-header h3 { margin: 0; font-size: 16px; }
.form-row { display: flex; gap: 20px; margin-bottom: 15px; }
.form-group.half, .form-group.third { flex: 1; }
.alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; }
.alert-success { background: #d4edda; color: #155724; }

/* VIP套餐卡片 */
.package-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; }
.package-card { padding: 20px; border: 2px solid #e0e0e0; border-radius: 15px; text-align: center; position: relative; transition: all 0.3s; }
.package-card:hover { border-color: #7B8CDE; transform: translateY(-3px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
.package-card.recommended { border-color: #7B8CDE; background: linear-gradient(135deg, #f8f9ff 0%, #fff 100%); }
.package-card.disabled { opacity: 0.6; }
.pkg-badge { position: absolute; top: -10px; right: 15px; background: #7B8CDE; color: #fff; padding: 3px 10px; border-radius: 10px; font-size: 12px; }
.pkg-badge.disabled { background: #999; }
.pkg-icon { font-size: 40px; margin-bottom: 10px; }
.pkg-name { font-size: 18px; font-weight: bold; color: #333; }
.pkg-days { font-size: 14px; color: #7B8CDE; margin: 5px 0; }
.pkg-points { font-size: 20px; font-weight: bold; color: #ff6b6b; margin: 10px 0; }
.pkg-desc { font-size: 12px; color: #888; margin-bottom: 15px; min-height: 18px; }
.pkg-actions { display: flex; gap: 5px; justify-content: center; flex-wrap: wrap; }

/* VIP特权 */
.vip-benefits { display: flex; gap: 15px; flex-wrap: wrap; }
.benefit-item { flex: 1; min-width: 150px; padding: 15px; background: #f8f9fa; border-radius: 10px; display: flex; align-items: center; gap: 10px; }
.benefit-icon { font-size: 24px; }

/* 广告列表 */
.ad-list { display: flex; flex-direction: column; gap: 10px; }
.ad-item { display: flex; justify-content: space-between; align-items: center; padding: 15px; background: #f8f9fa; border-radius: 10px; }
.ad-type { font-size: 13px; color: #666; }
.ad-name { font-weight: bold; margin: 5px 0; }
.ad-actions { display: flex; align-items: center; gap: 10px; }

.empty-state { text-align: center; padding: 50px 20px; color: #999; }
.empty-icon { font-size: 48px; margin-bottom: 15px; }
.checkbox-label { display: flex; align-items: center; gap: 8px; cursor: pointer; }
.btn-lg { padding: 12px 30px; font-size: 16px; }
.btn-sm { padding: 5px 10px; font-size: 12px; }
.form-actions { margin-top: 20px; text-align: center; }

.modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000; }
.modal-content { background: #fff; border-radius: 10px; width: 90%; max-width: 500px; }
.modal-header { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; border-bottom: 1px solid #eee; }
.modal-header h3 { margin: 0; }
.close { font-size: 24px; cursor: pointer; color: #999; }
.modal form { padding: 20px; }
</style>

<script>
function switchTab(tabName) {
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.getElementById('tab-' + tabName).classList.add('active');
}

// VIP套餐
function showPackageModal() {
    document.getElementById('packageModalTitle').textContent = '添加VIP套餐';
    document.getElementById('pkg_action').value = 'add_package';
    document.getElementById('packageForm').reset();
    document.getElementById('pkg_id').value = '';
    document.getElementById('packageModal').style.display = 'flex';
}

function editPackage(pkg) {
    document.getElementById('packageModalTitle').textContent = '编辑VIP套餐';
    document.getElementById('pkg_action').value = 'update_package';
    document.getElementById('pkg_id').value = pkg.id;
    document.getElementById('pkg_name').value = pkg.name;
    document.getElementById('pkg_icon').value = pkg.icon;
    document.getElementById('pkg_days').value = pkg.days;
    document.getElementById('pkg_points').value = pkg.points;
    document.getElementById('pkg_desc').value = pkg.description || '';
    document.getElementById('pkg_sort').value = pkg.sort_order;
    document.getElementById('pkg_recommended').checked = pkg.is_recommended == 1;
    document.getElementById('packageModal').style.display = 'flex';
}

function closePackageModal() { document.getElementById('packageModal').style.display = 'none'; }

function savePackage(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    fetch('operation.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => { alert(data.message); if (data.success) location.reload(); });
    return false;
}

function togglePackage(id) {
    if (!confirm('确定要切换套餐状态吗？')) return;
    const formData = new FormData();
    formData.append('action', 'toggle_package');
    formData.append('id', id);
    fetch('operation.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => { if (data.success) location.reload(); });
}

function deletePackage(id) {
    if (!confirm('确定要删除这个套餐吗？')) return;
    const formData = new FormData();
    formData.append('action', 'delete_package');
    formData.append('id', id);
    fetch('operation.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => { if (data.success) location.reload(); });
}

// 广告
function showAdModal() { document.getElementById('adModal').style.display = 'flex'; }
function closeAdModal() { document.getElementById('adModal').style.display = 'none'; }

function addAd(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('action', 'add_ad');
    fetch('operation.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => { alert(data.message); if (data.success) location.reload(); });
    return false;
}

function toggleAd(id) {
    const formData = new FormData();
    formData.append('action', 'toggle_ad');
    formData.append('id', id);
    fetch('operation.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => { if (data.success) location.reload(); });
}

function deleteAd(id) {
    if (!confirm('确定删除？')) return;
    const formData = new FormData();
    formData.append('action', 'delete_ad');
    formData.append('id', id);
    fetch('operation.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => { if (data.success) location.reload(); });
}
</script>

<?php include 'includes/footer.php'; ?>
