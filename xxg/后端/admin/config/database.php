<?php
/**
 * 数据库配置文件
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'step_app');  // 数据库名称
define('DB_USER', 'root');
define('DB_PASS', '');  // 请填写数据库密码
define('DB_CHARSET', 'utf8mb4');

// 创建数据库连接
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        die("数据库连接失败: " . $e->getMessage());
    }
}
?>
