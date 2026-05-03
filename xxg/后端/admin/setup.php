<?php
/**
 * 一键安装向导
 * 微信步数修改小程序 - 后台管理系统
 */

// 防止重复安装
$lockFile = __DIR__ . '/install.lock';
$isInstalled = file_exists($lockFile);

// 处理安装请求
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'test_db':
                // 测试数据库连接
                header('Content-Type: application/json');
                try {
                    $dsn = "mysql:host={$_POST['db_host']};charset=utf8mb4";
                    $pdo = new PDO($dsn, $_POST['db_user'], $_POST['db_pass']);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    
                    // 检查数据库是否存在
                    $dbName = $_POST['db_name'];
                    $stmt = $pdo->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$dbName'");
                    $dbExists = $stmt->fetch() ? true : false;
                    
                    echo json_encode(['success' => true, 'db_exists' => $dbExists]);
                } catch (PDOException $e) {
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                exit;
                
            case 'install':
                // 执行安装
                header('Content-Type: application/json');
                try {
                    $dbHost = $_POST['db_host'];
                    $dbName = $_POST['db_name'];
                    $dbUser = $_POST['db_user'];
                    $dbPass = $_POST['db_pass'];
                    $adminUser = $_POST['admin_user'];
                    $adminPass = $_POST['admin_pass'];

                    // 连接MySQL
                    $dsn = "mysql:host=$dbHost;charset=utf8mb4";
                    $pdo = new PDO($dsn, $dbUser, $dbPass);
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    
                    // 创建数据库（如果不存在）
                    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
                    $pdo->exec("USE `$dbName`");
                    
                    // 读取并执行SQL
                    $sqlFile = __DIR__ . '/sql/complete_install.sql';
                    if (!file_exists($sqlFile)) {
                        throw new Exception('SQL文件不存在');
                    }
                    
                    $sql = file_get_contents($sqlFile);
                    $sql = preg_replace('/--.*$/m', '', $sql);
                    $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);
                    
                    $statements = array_filter(array_map('trim', explode(';', $sql)));
                    $tableCount = 0;
                    
                    foreach ($statements as $statement) {
                        if (empty($statement) || stripos($statement, 'SET ') === 0) continue;
                        $pdo->exec($statement);
                        if (stripos($statement, 'CREATE TABLE') !== false) {
                            $tableCount++;
                        }
                    }
                    
                    // 写入数据库配置文件
                    $configContent = "<?php
/**
 * 数据库配置文件
 * 由安装程序自动生成
 */

define('DB_HOST', '$dbHost');
define('DB_NAME', '$dbName');
define('DB_USER', '$dbUser');
define('DB_PASS', '$dbPass');
define('DB_CHARSET', 'utf8mb4');

function getDBConnection() {
    try {
        \$dsn = \"mysql:host=\" . DB_HOST . \";dbname=\" . DB_NAME . \";charset=\" . DB_CHARSET;
        \$options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        return new PDO(\$dsn, DB_USER, DB_PASS, \$options);
    } catch (PDOException \$e) {
        die(\"数据库连接失败: \" . \$e->getMessage());
    }
}
?>";
                    file_put_contents(__DIR__ . '/config/database.php', $configContent);

                    // 写入系统配置文件
                    $sysConfigContent = "<?php
/**
 * 系统配置文件
 * 由安装程序自动生成
 */

date_default_timezone_set('Asia/Shanghai');
session_start();

define('SITE_NAME', '微信步数修改管理后台');
define('ADMIN_PATH', '/admin');
define('UPLOAD_PATH', '../uploads/');
define('ADMIN_USERNAME', '$adminUser');
define('ADMIN_PASSWORD', '$adminPass');

require_once 'database.php';

function checkLogin() {
    if (!isset(\$_SESSION['admin_logged_in']) || \$_SESSION['admin_logged_in'] !== true) {
        header('Location: login.php');
        exit;
    }
}

function jsonResponse(\$success, \$message, \$data = null) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => \$success, 'message' => \$message, 'data' => \$data], JSON_UNESCAPED_UNICODE);
    exit;
}
?>";
                    file_put_contents(__DIR__ . '/config/config.php', $sysConfigContent);
                    
                    // 写入API配置文件
                    $apiConfigContent = "<?php
/**
 * API配置文件
 * 由安装程序自动生成
 */

// 允许跨域
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if (\$_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

date_default_timezone_set('Asia/Shanghai');

// 数据库配置
define('DB_HOST', '$dbHost');
define('DB_NAME', '$dbName');
define('DB_USER', '$dbUser');
define('DB_PASS', '$dbPass');
define('DB_CHARSET', 'utf8mb4');

// 创建数据库连接
function getDBConnection() {
    try {
        \$dsn = \"mysql:host=\" . DB_HOST . \";dbname=\" . DB_NAME . \";charset=\" . DB_CHARSET;
        \$options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        return new PDO(\$dsn, DB_USER, DB_PASS, \$options);
    } catch (PDOException \$e) {
        apiResponse(500, '数据库连接失败: ' . \$e->getMessage());
    }
}

// API响应函数
function apiResponse(\$code, \$message, \$data = null) {
    echo json_encode([
        'code' => \$code,
        'message' => \$message,
        'data' => \$data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 获取POST数据
function getPostData() {
    \$data = file_get_contents('php://input');
    return json_decode(\$data, true) ?? \$_POST;
}

// 生成唯一邀请码
function generateInviteCode() {
    return strtoupper(substr(md5(uniqid()), 0, 8));
}

// 检查用户状态
function checkUserStatus(\$user) {
    if (!\$user) {
        apiResponse(404, '用户不存在');
    }
    
    if (\$user['status'] == 0) {
        apiResponse(403, '账户已被禁用，请联系管理员');
    }
    
    return true;
}
?>";
                    file_put_contents(__DIR__ . '/../api/config.php', $apiConfigContent);
                    
                    // 创建安装锁定文件
                    file_put_contents($lockFile, date('Y-m-d H:i:s'));
                    
                    echo json_encode(['success' => true, 'tables' => $tableCount]);
                } catch (Exception $e) {
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>系统安装向导 - 微信步数修改小程序</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 600px;
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 40px 30px;
            text-align: center;
        }
        .header h1 { font-size: 28px; margin-bottom: 10px; }
        .header p { opacity: 0.9; font-size: 14px; }
        .content { padding: 40px 30px; }
        .steps {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
            gap: 10px;
        }
        .step-item {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #999;
            position: relative;
        }
        .step-item.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
        }
        .step-item.done {
            background: #28a745;
            color: #fff;
        }
        .step-item:not(:last-child)::after {
            content: '';
            position: absolute;
            left: 45px;
            top: 50%;
            width: 30px;
            height: 2px;
            background: #e9ecef;
        }
        .step-item.done:not(:last-child)::after { background: #28a745; }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .form-row { display: flex; gap: 15px; }
        .form-row .form-group { flex: 1; }
        .btn {
            display: inline-block;
            padding: 14px 30px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4); }
        .btn-secondary { background: #e9ecef; color: #666; }
        .btn-block { width: 100%; }
        .btn:disabled { opacity: 0.6; cursor: not-allowed; }
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-warning { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        .alert-info { background: #e7f3ff; color: #0c5460; border: 1px solid #bee5eb; }
        .check-list { list-style: none; margin: 20px 0; }
        .check-list li {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .check-list li:last-child { border-bottom: none; }
        .check-icon { font-size: 18px; }
        .check-icon.success { color: #28a745; }
        .check-icon.error { color: #dc3545; }
        .installed-box {
            text-align: center;
            padding: 40px 20px;
        }
        .installed-icon { font-size: 80px; margin-bottom: 20px; }
        .installed-box h2 { color: #28a745; margin-bottom: 15px; }
        .installed-box p { color: #666; margin-bottom: 30px; }
        .btn-group { display: flex; gap: 15px; justify-content: center; }
        .loading { display: none; text-align: center; padding: 20px; }
        .loading.show { display: block; }
        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #e9ecef;
            border-top-color: #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        .hint { font-size: 12px; color: #999; margin-top: 5px; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>👟 微信步数修改小程序</h1>
        <p>后台管理系统安装向导</p>
    </div>
    <div class="content">
        <?php if ($isInstalled): ?>
        <!-- 已安装 -->
        <div class="installed-box">
            <div class="installed-icon">✅</div>
            <h2>系统已安装</h2>
            <p>检测到系统已经安装完成，如需重新安装请删除 install.lock 文件</p>
            <div class="btn-group">
                <a href="login.php" class="btn btn-primary">进入后台</a>
                <a href="../" class="btn btn-secondary">返回首页</a>
            </div>
        </div>
        <?php else: ?>
        <!-- 安装步骤 -->
        <div class="steps">
            <div class="step-item" id="step1">1</div>
            <div class="step-item" id="step2">2</div>
            <div class="step-item" id="step3">3</div>
        </div>

        <!-- 步骤1：环境检测 -->
        <div id="panel1" class="step-panel">
            <div class="section-title">📋 环境检测</div>
            <ul class="check-list">
                <li>
                    <span class="check-icon <?php echo version_compare(PHP_VERSION, '7.0.0', '>=') ? 'success' : 'error'; ?>">
                        <?php echo version_compare(PHP_VERSION, '7.0.0', '>=') ? '✓' : '✗'; ?>
                    </span>
                    <span>PHP版本 >= 7.0 (当前: <?php echo PHP_VERSION; ?>)</span>
                </li>
                <li>
                    <span class="check-icon <?php echo extension_loaded('pdo_mysql') ? 'success' : 'error'; ?>">
                        <?php echo extension_loaded('pdo_mysql') ? '✓' : '✗'; ?>
                    </span>
                    <span>PDO MySQL 扩展</span>
                </li>
                <li>
                    <span class="check-icon <?php echo extension_loaded('json') ? 'success' : 'error'; ?>">
                        <?php echo extension_loaded('json') ? '✓' : '✗'; ?>
                    </span>
                    <span>JSON 扩展</span>
                </li>
                <li>
                    <span class="check-icon <?php echo extension_loaded('openssl') ? 'success' : 'error'; ?>">
                        <?php echo extension_loaded('openssl') ? '✓' : '✗'; ?>
                    </span>
                    <span>OpenSSL 扩展</span>
                </li>
                <li>
                    <span class="check-icon <?php echo is_writable(__DIR__ . '/config') ? 'success' : 'error'; ?>">
                        <?php echo is_writable(__DIR__ . '/config') ? '✓' : '✗'; ?>
                    </span>
                    <span>config 目录可写</span>
                </li>
                <li>
                    <span class="check-icon <?php echo is_writable(__DIR__ . '/../api') ? 'success' : 'error'; ?>">
                        <?php echo is_writable(__DIR__ . '/../api') ? '✓' : '✗'; ?>
                    </span>
                    <span>api 目录可写</span>
                </li>
            </ul>
            <?php
            $envOk = version_compare(PHP_VERSION, '7.0.0', '>=') 
                && extension_loaded('pdo_mysql') 
                && extension_loaded('json')
                && is_writable(__DIR__ . '/config');
            ?>
            <?php if (!$envOk): ?>
            <div class="alert alert-error">环境检测未通过，请先解决上述问题</div>
            <?php endif; ?>
            <button class="btn btn-primary btn-block" onclick="goStep(2)" <?php echo $envOk ? '' : 'disabled'; ?>>
                下一步：配置数据库
            </button>
        </div>

        <!-- 步骤2：数据库配置 -->
        <div id="panel2" class="step-panel" style="display:none;">
            <div class="section-title">🗄️ 数据库配置</div>
            <div class="form-row">
                <div class="form-group">
                    <label>数据库主机</label>
                    <input type="text" id="db_host" value="localhost" placeholder="localhost">
                </div>
                <div class="form-group">
                    <label>数据库名称</label>
                    <input type="text" id="db_name" value="bushu" placeholder="bushu">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>数据库用户名</label>
                    <input type="text" id="db_user" value="root" placeholder="root">
                </div>
                <div class="form-group">
                    <label>数据库密码</label>
                    <input type="password" id="db_pass" placeholder="数据库密码">
                </div>
            </div>
            <div class="hint">💡 如果数据库不存在，系统将自动创建</div>
            <div id="db_test_result"></div>
            <div style="display:flex; gap:15px; margin-top:20px;">
                <button class="btn btn-secondary" onclick="goStep(1)">上一步</button>
                <button class="btn btn-primary" style="flex:1;" onclick="testDB()">测试连接</button>
            </div>
        </div>

        <!-- 步骤3：管理员配置 -->
        <div id="panel3" class="step-panel" style="display:none;">
            <div class="section-title">👤 管理员配置</div>
            <div class="form-group">
                <label>管理员用户名</label>
                <input type="text" id="admin_user" value="admin" placeholder="admin">
            </div>
            <div class="form-group">
                <label>管理员密码</label>
                <input type="password" id="admin_pass" value="admin123" placeholder="admin123">
                <div class="hint">⚠️ 请设置一个安全的密码，安装后可在配置文件中修改</div>
            </div>
            <div class="alert alert-info">
                <strong>📌 安装说明：</strong><br>
                1. 系统将创建12个数据表<br>
                2. 自动生成数据库配置文件<br>
                3. 自动生成API配置文件<br>
                4. 插入默认配置数据
            </div>
            <div style="display:flex; gap:15px; margin-top:20px;">
                <button class="btn btn-secondary" onclick="goStep(2)">上一步</button>
                <button class="btn btn-primary" style="flex:1;" onclick="doInstall()" id="installBtn">🚀 开始安装</button>
            </div>
        </div>

        <!-- 安装中 -->
        <div id="installing" class="loading">
            <div class="spinner"></div>
            <p>正在安装，请稍候...</p>
        </div>

        <!-- 安装完成 -->
        <div id="panel4" class="step-panel" style="display:none;">
            <div class="installed-box">
                <div class="installed-icon">🎉</div>
                <h2>安装成功！</h2>
                <p id="install_summary">系统已安装完成</p>
                <div class="alert alert-warning">
                    <strong>⚠️ 安全提示：</strong><br>
                    请删除 setup.php 文件以确保系统安全
                </div>
                <div class="btn-group">
                    <a href="login.php" class="btn btn-primary">进入后台</a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
let currentStep = 1;

function goStep(step) {
    document.querySelectorAll('.step-panel').forEach(p => p.style.display = 'none');
    document.getElementById('panel' + step).style.display = 'block';
    
    for (let i = 1; i <= 3; i++) {
        const el = document.getElementById('step' + i);
        el.classList.remove('active', 'done');
        if (i < step) el.classList.add('done');
        else if (i === step) el.classList.add('active');
    }
    currentStep = step;
}

function testDB() {
    const data = new FormData();
    data.append('action', 'test_db');
    data.append('db_host', document.getElementById('db_host').value);
    data.append('db_name', document.getElementById('db_name').value);
    data.append('db_user', document.getElementById('db_user').value);
    data.append('db_pass', document.getElementById('db_pass').value);
    
    const resultDiv = document.getElementById('db_test_result');
    resultDiv.innerHTML = '<div class="alert alert-info">正在测试连接...</div>';
    
    fetch('setup.php', { method: 'POST', body: data })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            const msg = res.db_exists 
                ? '✅ 连接成功！数据库已存在，将覆盖现有数据表' 
                : '✅ 连接成功！数据库不存在，将自动创建';
            resultDiv.innerHTML = '<div class="alert alert-success">' + msg + '</div>';
            setTimeout(() => goStep(3), 1000);
        } else {
            resultDiv.innerHTML = '<div class="alert alert-error">❌ 连接失败: ' + res.message + '</div>';
        }
    })
    .catch(e => {
        resultDiv.innerHTML = '<div class="alert alert-error">❌ 请求失败: ' + e.message + '</div>';
    });
}

function doInstall() {
    const btn = document.getElementById('installBtn');
    btn.disabled = true;
    
    document.querySelectorAll('.step-panel').forEach(p => p.style.display = 'none');
    document.getElementById('installing').classList.add('show');
    
    const data = new FormData();
    data.append('action', 'install');
    data.append('db_host', document.getElementById('db_host').value);
    data.append('db_name', document.getElementById('db_name').value);
    data.append('db_user', document.getElementById('db_user').value);
    data.append('db_pass', document.getElementById('db_pass').value);
    data.append('admin_user', document.getElementById('admin_user').value);
    data.append('admin_pass', document.getElementById('admin_pass').value);
    
    fetch('setup.php', { method: 'POST', body: data })
    .then(r => r.json())
    .then(res => {
        document.getElementById('installing').classList.remove('show');
        if (res.success) {
            document.getElementById('install_summary').innerHTML = 
                '成功创建 <strong>' + res.tables + '</strong> 个数据表<br>' +
                '管理员账号: <strong>' + document.getElementById('admin_user').value + '</strong>';
            document.getElementById('panel4').style.display = 'block';
            document.querySelectorAll('.step-item').forEach(el => el.classList.add('done'));
        } else {
            alert('安装失败: ' + res.message);
            goStep(3);
            btn.disabled = false;
        }
    })
    .catch(e => {
        document.getElementById('installing').classList.remove('show');
        alert('安装失败: ' + e.message);
        goStep(3);
        btn.disabled = false;
    });
}

// 初始化
goStep(1);
</script>
</body>
</html>
