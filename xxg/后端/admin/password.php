<?php
/**
 * 修改管理员密码
 */
require_once 'config/config.php';
checkLogin();

$db = getDBConnection();
$message = '';
$messageType = '';

// 获取当前管理员配置
$adminConfigFile = __DIR__ . '/config/admin.php';

// 如果admin.php不存在，创建默认配置
if (!file_exists($adminConfigFile)) {
    $defaultConfig = "<?php\n// 管理员账号配置\nreturn [\n    'username' => 'admin',\n    'password' => 'admin123'\n];\n";
    file_put_contents($adminConfigFile, $defaultConfig);
}

// 读取当前配置
$adminConfig = include($adminConfigFile);
$currentUsername = $adminConfig['username'] ?? ADMIN_USERNAME;

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'change_password') {
        $oldPassword = $_POST['old_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // 验证旧密码
        $currentPassword = $adminConfig['password'] ?? ADMIN_PASSWORD;
        
        if ($oldPassword !== $currentPassword) {
            $message = '原密码错误';
            $messageType = 'error';
        } elseif (strlen($newPassword) < 6) {
            $message = '新密码长度不能少于6位';
            $messageType = 'error';
        } elseif ($newPassword !== $confirmPassword) {
            $message = '两次输入的新密码不一致';
            $messageType = 'error';
        } else {
            // 更新密码
            $adminConfig['password'] = $newPassword;
            $configContent = "<?php\n// 管理员账号配置\nreturn [\n    'username' => '" . addslashes($adminConfig['username']) . "',\n    'password' => '" . addslashes($newPassword) . "'\n];\n";
            
            if (file_put_contents($adminConfigFile, $configContent)) {
                $message = '密码修改成功';
                $messageType = 'success';
                logAdminAction('修改密码', '管理员修改了登录密码');
            } else {
                $message = '密码修改失败，请检查文件权限';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'change_username') {
        $newUsername = trim($_POST['new_username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // 验证密码
        $currentPassword = $adminConfig['password'] ?? ADMIN_PASSWORD;
        
        if ($password !== $currentPassword) {
            $message = '密码验证失败';
            $messageType = 'error';
        } elseif (empty($newUsername)) {
            $message = '用户名不能为空';
            $messageType = 'error';
        } elseif (strlen($newUsername) < 3) {
            $message = '用户名长度不能少于3位';
            $messageType = 'error';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $newUsername)) {
            $message = '用户名只能包含字母、数字和下划线';
            $messageType = 'error';
        } else {
            // 更新用户名
            $oldUsername = $adminConfig['username'];
            $adminConfig['username'] = $newUsername;
            $configContent = "<?php\n// 管理员账号配置\nreturn [\n    'username' => '" . addslashes($newUsername) . "',\n    'password' => '" . addslashes($adminConfig['password']) . "'\n];\n";
            
            if (file_put_contents($adminConfigFile, $configContent)) {
                $_SESSION['admin_username'] = $newUsername;
                $currentUsername = $newUsername;
                $message = '用户名修改成功';
                $messageType = 'success';
                logAdminAction('修改用户名', "用户名从 {$oldUsername} 修改为 {$newUsername}");
            } else {
                $message = '用户名修改失败，请检查文件权限';
                $messageType = 'error';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="page-header">
    <h2>账号设置</h2>
    <p class="page-desc">修改管理员账号和密码</p>
</div>

<?php if ($message): ?>
<div class="alert alert-<?php echo $messageType; ?>">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<div class="settings-grid">
    <!-- 修改用户名 -->
    <div class="card">
        <div class="card-header">
            <h3>👤 修改用户名</h3>
        </div>
        <div class="card-body">
            <form method="POST" class="settings-form">
                <input type="hidden" name="action" value="change_username">
                
                <div class="form-group">
                    <label>当前用户名</label>
                    <input type="text" value="<?php echo htmlspecialchars($currentUsername); ?>" disabled class="form-control">
                </div>
                
                <div class="form-group">
                    <label>新用户名</label>
                    <input type="text" name="new_username" required class="form-control" placeholder="请输入新用户名" minlength="3">
                    <small class="form-hint">只能包含字母、数字和下划线，至少3位</small>
                </div>
                
                <div class="form-group">
                    <label>验证密码</label>
                    <input type="password" name="password" required class="form-control" placeholder="请输入当前密码确认身份">
                </div>
                
                <button type="submit" class="btn btn-primary">保存用户名</button>
            </form>
        </div>
    </div>
    
    <!-- 修改密码 -->
    <div class="card">
        <div class="card-header">
            <h3>🔐 修改密码</h3>
        </div>
        <div class="card-body">
            <form method="POST" class="settings-form" id="passwordForm">
                <input type="hidden" name="action" value="change_password">
                
                <div class="form-group">
                    <label>原密码</label>
                    <input type="password" name="old_password" required class="form-control" placeholder="请输入原密码">
                </div>
                
                <div class="form-group">
                    <label>新密码</label>
                    <input type="password" name="new_password" id="newPassword" required class="form-control" placeholder="请输入新密码" minlength="6">
                    <small class="form-hint">密码长度至少6位</small>
                </div>
                
                <div class="form-group">
                    <label>确认新密码</label>
                    <input type="password" name="confirm_password" id="confirmPassword" required class="form-control" placeholder="请再次输入新密码">
                </div>
                
                <button type="submit" class="btn btn-primary">保存密码</button>
            </form>
        </div>
    </div>
</div>

<style>
.settings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 24px;
}

.settings-form .form-group {
    margin-bottom: 20px;
}

.settings-form label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
}

.settings-form .form-control {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.3s;
}

.settings-form .form-control:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.settings-form .form-control:disabled {
    background: #f5f5f5;
    color: #999;
}

.form-hint {
    display: block;
    margin-top: 6px;
    font-size: 12px;
    color: #999;
}

.alert {
    padding: 14px 20px;
    border-radius: 8px;
    margin-bottom: 24px;
    font-size: 14px;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.page-desc {
    color: #666;
    font-size: 14px;
    margin-top: 8px;
}
</style>

<script>
document.getElementById('passwordForm').addEventListener('submit', function(e) {
    var newPwd = document.getElementById('newPassword').value;
    var confirmPwd = document.getElementById('confirmPassword').value;
    
    if (newPwd !== confirmPwd) {
        e.preventDefault();
        alert('两次输入的新密码不一致');
        return false;
    }
    
    if (newPwd.length < 6) {
        e.preventDefault();
        alert('新密码长度不能少于6位');
        return false;
    }
});
</script>

<?php include 'includes/footer.php'; ?>
