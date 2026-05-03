<?php
require_once 'config/config.php';
checkLogin();

$db = getDBConnection();

// 处理保存配置
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $configs = $_POST['config'] ?? [];
    
    $stmt = $db->prepare("INSERT INTO system_config (config_key, config_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE config_value = ?");
    
    foreach ($configs as $key => $value) {
        $stmt->execute([$key, $value, $value]);
    }
    
    // 记录日志
    $stmt = $db->prepare("INSERT INTO admin_log (admin_name, action, ip) VALUES (?, ?, ?)");
    $stmt->execute([$_SESSION['admin_username'], '更新系统配置', $_SERVER['REMOTE_ADDR']]);
    
    $success = '配置保存成功';
}

// 获取所有配置
$stmt = $db->query("SELECT config_key, config_value FROM system_config ORDER BY id");
$configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

include 'includes/header.php';
?>

<div class="page-header">
    <h2>⚙️ 系统配置</h2>
    <p class="page-desc">微信小程序核心配置、API接口、审核模式等</p>
</div>

<?php if (isset($success)): ?>
<div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<form method="POST">
    <!-- 微信小程序配置 -->
    <div class="content-card">
        <div class="card-header">
            <h3>🔐 微信小程序配置</h3>
        </div>
        <div class="alert alert-info">
            <strong>📌 配置说明：</strong>
            请在 <a href="https://mp.weixin.qq.com/" target="_blank">微信公众平台</a> → 开发 → 开发管理 → 开发设置 中获取。
            配置后用户登录将使用微信官方openid，清理缓存后重新登录不会变成新用户。
        </div>
        
        <div class="form-row">
            <div class="form-group half">
                <label>AppID (小程序ID)</label>
                <input type="text" name="config[wx_appid]" value="<?php echo htmlspecialchars($configs['wx_appid'] ?? ''); ?>" placeholder="wx1234567890abcdef">
            </div>
            <div class="form-group half">
                <label>AppSecret (小程序密钥)</label>
                <div class="input-group">
                    <input type="password" name="config[wx_secret]" value="<?php echo htmlspecialchars($configs['wx_secret'] ?? ''); ?>" placeholder="请输入AppSecret" id="wx_secret_input">
                    <button type="button" class="btn-icon" onclick="togglePassword('wx_secret_input')">👁️</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 步数修改API配置 -->
    <div class="content-card">
        <div class="card-header">
            <h3>🔧 步数修改API配置</h3>
        </div>
        
        <div class="form-row">
            <div class="form-group half">
                <label>API地址</label>
                <input type="text" name="config[step_api_url]" value="<?php echo htmlspecialchars($configs['step_api_url'] ?? 'https://api.5k4.cn/api/zeep'); ?>">
                <small class="form-text">第三方步数修改API的地址</small>
            </div>
            <div class="form-group half">
                <label>API密钥</label>
                <div class="input-group">
                    <input type="password" name="config[step_api_key]" value="<?php echo htmlspecialchars($configs['step_api_key'] ?? ''); ?>" id="api_key_input">
                    <button type="button" class="btn-icon" onclick="togglePassword('api_key_input')">👁️</button>
                </div>
                <small class="form-text">长期免费秘钥：2e1ea3f60e06d0c5</small>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group half">
                <label>普通用户消耗积分</label>
                <input type="number" name="config[modify_cost_normal]" value="<?php echo $configs['modify_cost_normal'] ?? 10; ?>">
            </div>
            <div class="form-group half">
                <label>VIP用户消耗积分</label>
                <input type="number" name="config[modify_cost_vip]" value="<?php echo $configs['modify_cost_vip'] ?? 0; ?>">
            </div>
        </div>
    </div>

    <!-- 分享配置 -->
    <div class="content-card">
        <div class="card-header">
            <h3>📤 分享配置</h3>
        </div>
        <div class="alert alert-info">
            <strong>📌 说明：</strong>
            配置小程序分享给好友时显示的标题和图片。分享图建议尺寸：5:4 比例，如 500x400 像素。
        </div>
        
        <div class="form-group">
            <label>分享标题</label>
            <input type="text" name="config[share_title]" value="<?php echo htmlspecialchars($configs['share_title'] ?? '运动记录助手 - 轻松管理每日步数'); ?>" placeholder="分享给好友时显示的标题">
        </div>
        
        <div class="form-group">
            <label>分享图片URL</label>
            <input type="text" name="config[share_image]" value="<?php echo htmlspecialchars($configs['share_image'] ?? ''); ?>" placeholder="https://example.com/share.jpg（留空使用默认截图）" id="share_image_input">
            <small class="form-text">建议尺寸 500x400 像素，支持 jpg/png 格式，留空则使用页面截图</small>
        </div>
        
        <div class="form-group" id="share_preview_box" style="display: <?php echo !empty($configs['share_image']) ? 'block' : 'none'; ?>;">
            <label>图片预览</label>
            <div class="share-preview">
                <img id="share_preview_img" src="<?php echo htmlspecialchars($configs['share_image'] ?? ''); ?>" onerror="this.parentElement.innerHTML='<span class=preview-error>图片加载失败</span>'">
            </div>
        </div>
    </div>

    <!-- 公告配置 -->
    <div class="content-card">
        <div class="card-header">
            <h3>📢 公告配置</h3>
        </div>
        <div class="alert alert-info">
            <strong>📌 说明：</strong>
            配置首页滚动公告内容，最多3条，留空则不显示该条公告。
        </div>
        
        <div class="form-group">
            <label>公告1</label>
            <input type="text" name="config[notice_1]" value="<?php echo htmlspecialchars($configs['notice_1'] ?? '欢迎使用运动记录助手，每日签到可获得积分~'); ?>" placeholder="第一条公告内容">
        </div>
        
        <div class="form-group">
            <label>公告2</label>
            <input type="text" name="config[notice_2]" value="<?php echo htmlspecialchars($configs['notice_2'] ?? '开通VIP会员，享受免费修改、自动任务等特权'); ?>" placeholder="第二条公告内容">
        </div>
        
        <div class="form-group">
            <label>公告3</label>
            <input type="text" name="config[notice_3]" value="<?php echo htmlspecialchars($configs['notice_3'] ?? '邀请好友注册，双方均可获得积分奖励'); ?>" placeholder="第三条公告内容">
        </div>
    </div>

    <!-- 使用教程配置 -->
    <div class="content-card">
        <div class="card-header">
            <h3>📖 使用教程</h3>
        </div>
        <div class="alert alert-info">
            <strong>📌 说明：</strong>
            配置使用教程的公众号文章链接，用户点击后可复制链接查看教程。留空则不显示教程入口。
        </div>
        
        <div class="form-group">
            <label>教程文章链接</label>
            <input type="text" name="config[tutorial_url]" value="<?php echo htmlspecialchars($configs['tutorial_url'] ?? ''); ?>" placeholder="https://mp.weixin.qq.com/s/xxxxx">
            <small class="form-text">请填写微信公众号文章链接，如：https://mp.weixin.qq.com/s/xxxxx</small>
        </div>
    </div>

    <!-- 骗审模式 -->
    <div class="content-card">
        <div class="card-header">
            <h3>🔒 骗审模式</h3>
        </div>
        <div class="alert alert-warning">
            <strong>⚠️ 重要说明：</strong>
            开启后前端将隐藏所有VIP相关功能，用于通过平台审核。<strong>审核通过后请立即关闭！</strong>
        </div>
        
        <div class="form-group">
            <label>骗审模式状态</label>
            <div class="switch-group">
                <label class="switch-option <?php echo ($configs['review_mode'] ?? '0') == '0' ? 'active' : ''; ?>">
                    <input type="radio" name="config[review_mode]" value="0" <?php echo ($configs['review_mode'] ?? '0') == '0' ? 'checked' : ''; ?>>
                    <span class="switch-label">🟢 关闭</span>
                    <span class="switch-desc">正常显示所有功能</span>
                </label>
                <label class="switch-option <?php echo ($configs['review_mode'] ?? '0') == '1' ? 'active' : ''; ?>">
                    <input type="radio" name="config[review_mode]" value="1" <?php echo ($configs['review_mode'] ?? '0') == '1' ? 'checked' : ''; ?>>
                    <span class="switch-label">🔴 开启</span>
                    <span class="switch-desc">隐藏VIP功能</span>
                </label>
            </div>
        </div>
    </div>
    
    <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-lg">💾 保存配置</button>
    </div>
</form>

<style>
.page-desc {
    color: #666;
    font-size: 14px;
    margin-top: 5px;
}

.card-header {
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.card-header h3 {
    margin: 0;
    font-size: 16px;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 15px;
}

.form-group.half {
    flex: 1;
}

.input-group {
    display: flex;
    gap: 8px;
}

.input-group input {
    flex: 1;
}

.btn-icon {
    padding: 8px 12px;
    background: #f5f5f5;
    border: 1px solid #ddd;
    border-radius: 6px;
    cursor: pointer;
}

.btn-icon:hover {
    background: #e8e8e8;
}

.switch-group {
    display: flex;
    gap: 15px;
}

.switch-option {
    flex: 1;
    padding: 15px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.2s;
    text-align: center;
}

.switch-option:hover {
    border-color: #7B8CDE;
}

.switch-option.active {
    border-color: #7B8CDE;
    background: #f8f9ff;
}

.switch-option input {
    display: none;
}

.switch-label {
    display: block;
    font-size: 16px;
    font-weight: bold;
    margin-bottom: 5px;
}

.switch-desc {
    font-size: 12px;
    color: #666;
}

.alert {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-warning {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.alert-info {
    background: #e8f4fd;
    color: #0c5460;
    border: 1px solid #bee5eb;
}

.alert-info a {
    color: #0c5460;
    font-weight: bold;
}

.form-text {
    display: block;
    margin-top: 4px;
    font-size: 12px;
    color: #888;
}

.share-preview {
    width: 250px;
    height: 200px;
    border: 2px dashed #ddd;
    border-radius: 8px;
    overflow: hidden;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
}

.share-preview img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

.preview-error {
    color: #999;
    font-size: 14px;
}

.btn-lg {
    padding: 12px 30px;
    font-size: 16px;
}

.form-actions {
    margin-top: 20px;
    text-align: center;
}
</style>

<script>
function togglePassword(inputId) {
    var input = document.getElementById(inputId);
    input.type = input.type === 'password' ? 'text' : 'password';
}

// 切换开关样式
document.querySelectorAll('.switch-option input').forEach(function(input) {
    input.addEventListener('change', function() {
        document.querySelectorAll('.switch-option').forEach(function(opt) {
            opt.classList.remove('active');
        });
        this.closest('.switch-option').classList.add('active');
    });
});

// 分享图片预览
document.getElementById('share_image_input').addEventListener('input', function() {
    var url = this.value;
    var previewBox = document.getElementById('share_preview_box');
    var previewImg = document.getElementById('share_preview_img');
    
    if (url) {
        previewBox.style.display = 'block';
        previewImg.src = url;
        previewImg.onerror = function() {
            this.parentElement.innerHTML = '<span class="preview-error">图片加载失败</span>';
        };
    } else {
        previewBox.style.display = 'none';
    }
});
</script>

<?php include 'includes/footer.php'; ?>
