<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h1>👟 管理后台</h1>
            </div>
            <nav class="sidebar-nav">
                <a href="index.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📊</span>
                    <span class="nav-text">数据概览</span>
                </a>
                <a href="users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">👥</span>
                    <span class="nav-text">用户管理</span>
                </a>
                <a href="points_log.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'points_log.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">💰</span>
                    <span class="nav-text">积分记录</span>
                </a>
                <a href="cards.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'cards.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">🎫</span>
                    <span class="nav-text">卡密管理</span>
                </a>
                <a href="auto_tasks.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'auto_tasks.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">⏰</span>
                    <span class="nav-text">定时任务</span>
                </a>
                <a href="banners.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'banners.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">🖼️</span>
                    <span class="nav-text">轮播图</span>
                </a>
                <a href="operation.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'operation.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">🎯</span>
                    <span class="nav-text">运营配置</span>
                </a>
                <a href="config.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'config.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">⚙️</span>
                    <span class="nav-text">系统配置</span>
                </a>
                <a href="password.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'password.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">🔐</span>
                    <span class="nav-text">账号设置</span>
                </a>
                <a href="logs.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'logs.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📝</span>
                    <span class="nav-text">操作日志</span>
                </a>
                <a href="logout.php" class="nav-item">
                    <span class="nav-icon">🚪</span>
                    <span class="nav-text">退出登录</span>
                </a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <h2><?php echo basename($_SERVER['PHP_SELF'], '.php'); ?></h2>
                </div>
                <div class="header-right">
                    <span class="admin-info">👤 <?php echo $_SESSION['admin_username']; ?></span>
                </div>
            </header>
            
            <div class="content-wrapper">
