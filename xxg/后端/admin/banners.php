<?php
require_once 'config/config.php';
checkLogin();

$db = getDBConnection();

// 处理POST请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $stmt = $db->prepare("INSERT INTO banners (title, image_url, link_type, link_url, sort_order) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['title'],
            $_POST['image_url'],
            $_POST['link_type'],
            $_POST['link_url'],
            $_POST['sort_order'] ?: 0
        ]);
        jsonResponse(true, '添加成功');
    }
    
    if ($action === 'update') {
        $stmt = $db->prepare("UPDATE banners SET title=?, image_url=?, link_type=?, link_url=?, sort_order=? WHERE id=?");
        $stmt->execute([
            $_POST['title'],
            $_POST['image_url'],
            $_POST['link_type'],
            $_POST['link_url'],
            $_POST['sort_order'] ?: 0,
            $_POST['id']
        ]);
        jsonResponse(true, '更新成功');
    }
    
    if ($action === 'toggle') {
        $stmt = $db->prepare("UPDATE banners SET is_enabled = 1 - is_enabled WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        jsonResponse(true, '状态更新成功');
    }
    
    if ($action === 'delete') {
        $stmt = $db->prepare("DELETE FROM banners WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        jsonResponse(true, '删除成功');
    }
}

// 获取轮播图列表
$stmt = $db->query("SELECT * FROM banners ORDER BY sort_order ASC, id ASC");
$banners = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-header">
    <h2>🖼️ 轮播图管理</h2>
    <div class="header-actions">
        <button class="btn btn-primary" onclick="showAddModal()">+ 添加轮播图</button>
    </div>
</div>

<div class="content-card">
    <?php if (empty($banners)): ?>
    <div class="empty-state">
        <div class="empty-icon">🖼️</div>
        <p>暂无轮播图</p>
        <button class="btn btn-primary" onclick="showAddModal()">添加第一张轮播图</button>
    </div>
    <?php else: ?>
    <div class="banner-list">
        <?php foreach ($banners as $banner): ?>
        <div class="banner-item <?php echo !$banner['is_enabled'] ? 'disabled' : ''; ?>">
            <div class="banner-preview">
                <img src="<?php echo htmlspecialchars($banner['image_url']); ?>" alt="">
                <?php if (!$banner['is_enabled']): ?>
                <div class="disabled-mask">已禁用</div>
                <?php endif; ?>
            </div>
            <div class="banner-info">
                <div class="banner-title"><?php echo htmlspecialchars($banner['title'] ?: '无标题'); ?></div>
                <div class="banner-meta">
                    <span class="meta-item">排序: <?php echo $banner['sort_order']; ?></span>
                    <span class="meta-item">
                        链接: <?php 
                        echo $banner['link_type'] == 'none' ? '无' : 
                             ($banner['link_type'] == 'page' ? '页面' : '外链'); 
                        ?>
                    </span>
                </div>
                <div class="banner-url" title="<?php echo htmlspecialchars($banner['image_url']); ?>">
                    <?php echo htmlspecialchars(mb_substr($banner['image_url'], 0, 50)) . (mb_strlen($banner['image_url']) > 50 ? '...' : ''); ?>
                </div>
            </div>
            <div class="banner-actions">
                <button class="btn btn-sm" onclick='editBanner(<?php echo json_encode($banner); ?>)'>编辑</button>
                <button class="btn btn-sm" onclick="toggleBanner(<?php echo $banner['id']; ?>)">
                    <?php echo $banner['is_enabled'] ? '禁用' : '启用'; ?>
                </button>
                <button class="btn btn-sm btn-danger" onclick="deleteBanner(<?php echo $banner['id']; ?>)">删除</button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- 添加/编辑模态框 -->
<div id="bannerModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">添加轮播图</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form id="bannerForm" onsubmit="return saveBanner(event)">
            <input type="hidden" name="id" id="banner_id">
            <input type="hidden" name="action" id="banner_action" value="add">
            
            <div class="form-group">
                <label>标题（可选）</label>
                <input type="text" name="title" id="banner_title" placeholder="轮播图标题">
            </div>
            
            <div class="form-group">
                <label>图片地址 *</label>
                <input type="text" name="image_url" id="banner_image" placeholder="https://example.com/image.jpg" required>
                <small class="form-text">建议尺寸：750x300像素，支持jpg/png格式</small>
            </div>
            
            <div class="form-row">
                <div class="form-group half">
                    <label>链接类型</label>
                    <select name="link_type" id="banner_link_type" onchange="toggleLinkInput()">
                        <option value="none">无链接</option>
                        <option value="page">小程序页面</option>
                        <option value="url">外部链接</option>
                    </select>
                </div>
                <div class="form-group half">
                    <label>排序</label>
                    <input type="number" name="sort_order" id="banner_sort" value="0" placeholder="越小越靠前">
                </div>
            </div>
            
            <div class="form-group" id="linkUrlGroup" style="display: none;">
                <label>链接地址</label>
                <input type="text" name="link_url" id="banner_link_url" placeholder="/pages/vip/vip 或 https://...">
            </div>
            
            <div class="form-group">
                <label>预览</label>
                <div class="preview-box" id="previewBox">
                    <span class="preview-placeholder">输入图片地址后预览</span>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn" onclick="closeModal()">取消</button>
                <button type="submit" class="btn btn-primary">保存</button>
            </div>
        </form>
    </div>
</div>

<style>
.banner-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.banner-item {
    display: flex;
    align-items: center;
    padding: 16px;
    background: #f8f9fa;
    border-radius: 12px;
    gap: 20px;
}

.banner-item.disabled {
    opacity: 0.6;
}

.banner-preview {
    width: 200px;
    height: 80px;
    border-radius: 8px;
    overflow: hidden;
    flex-shrink: 0;
    position: relative;
    background: #e9ecef;
}

.banner-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.disabled-mask {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.5);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
}

.banner-info {
    flex: 1;
    min-width: 0;
}

.banner-title {
    font-size: 16px;
    font-weight: bold;
    color: #333;
    margin-bottom: 8px;
}

.banner-meta {
    display: flex;
    gap: 16px;
    margin-bottom: 6px;
}

.meta-item {
    font-size: 13px;
    color: #666;
}

.banner-url {
    font-size: 12px;
    color: #999;
    word-break: break-all;
}

.banner-actions {
    display: flex;
    gap: 8px;
    flex-shrink: 0;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #999;
}

.empty-icon {
    font-size: 64px;
    margin-bottom: 16px;
}

.form-row {
    display: flex;
    gap: 16px;
}

.form-group.half {
    flex: 1;
}

.preview-box {
    width: 100%;
    height: 120px;
    border: 2px dashed #ddd;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background: #f8f9fa;
}

.preview-box img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

.preview-placeholder {
    color: #999;
    font-size: 14px;
}

.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: #fff;
    border-radius: 12px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 20px;
    border-bottom: 1px solid #eee;
}

.modal-header h3 {
    margin: 0;
}

.close {
    font-size: 24px;
    cursor: pointer;
    color: #999;
}

.modal form {
    padding: 20px;
}

.form-text {
    display: block;
    margin-top: 4px;
    font-size: 12px;
    color: #888;
}
</style>

<script>
// 图片预览
document.getElementById('banner_image').addEventListener('input', function() {
    const url = this.value;
    const previewBox = document.getElementById('previewBox');
    if (url) {
        previewBox.innerHTML = '<img src="' + url + '" onerror="this.parentElement.innerHTML=\'<span class=preview-placeholder>图片加载失败</span>\'">';
    } else {
        previewBox.innerHTML = '<span class="preview-placeholder">输入图片地址后预览</span>';
    }
});

function toggleLinkInput() {
    const linkType = document.getElementById('banner_link_type').value;
    document.getElementById('linkUrlGroup').style.display = linkType === 'none' ? 'none' : 'block';
}

function showAddModal() {
    document.getElementById('modalTitle').textContent = '添加轮播图';
    document.getElementById('banner_action').value = 'add';
    document.getElementById('bannerForm').reset();
    document.getElementById('banner_id').value = '';
    document.getElementById('previewBox').innerHTML = '<span class="preview-placeholder">输入图片地址后预览</span>';
    document.getElementById('linkUrlGroup').style.display = 'none';
    document.getElementById('bannerModal').style.display = 'flex';
}

function editBanner(banner) {
    document.getElementById('modalTitle').textContent = '编辑轮播图';
    document.getElementById('banner_action').value = 'update';
    document.getElementById('banner_id').value = banner.id;
    document.getElementById('banner_title').value = banner.title || '';
    document.getElementById('banner_image').value = banner.image_url;
    document.getElementById('banner_link_type').value = banner.link_type;
    document.getElementById('banner_link_url').value = banner.link_url || '';
    document.getElementById('banner_sort').value = banner.sort_order;
    
    // 预览
    document.getElementById('previewBox').innerHTML = '<img src="' + banner.image_url + '">';
    
    // 链接输入框
    toggleLinkInput();
    
    document.getElementById('bannerModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('bannerModal').style.display = 'none';
}

function saveBanner(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    
    fetch('banners.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if (data.success) location.reload();
    });
    return false;
}

function toggleBanner(id) {
    const formData = new FormData();
    formData.append('action', 'toggle');
    formData.append('id', id);
    
    fetch('banners.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => { if (data.success) location.reload(); });
}

function deleteBanner(id) {
    if (!confirm('确定要删除这张轮播图吗？')) return;
    
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', id);
    
    fetch('banners.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => { if (data.success) location.reload(); });
}
</script>

<?php include 'includes/footer.php'; ?>
