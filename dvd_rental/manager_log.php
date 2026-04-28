<?php
// manager_log.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';
if (!isset($_SESSION['manager_auth'])) { header('Location: manager_login.php'); exit(); }
 
// ログ取得（最新100件）
$sql = "
    SELECT l.*, s.name
    FROM staff_log l
    LEFT JOIN staff s ON l.staff_id = s.staff_id
    ORDER BY l.created_at DESC
    LIMIT 100
";
$logs = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>監視ログ</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="top-bar" style="background-color: #222;">
        <div class="app-name" style="color:#d9534f;">監視ログ・履歴</div>
        <div class="user-info"><a href="manager_index.php" class="btn-logout">戻る</a></div>
    </div>
    
    <div class="container" style="display:block;">
        <h1>システム操作ログ (直近100件)</h1>
        <div class="box">
            <table style="font-size:0.9em;">
                <tr>
                    <th>日時</th>
                    <th>実行者</th>
                    <th>操作タイプ</th>
                    <th>詳細内容</th>
                    <th>IP</th>
                </tr>
                <?php foreach($logs as $log): ?>
                <tr>
                    <td><?php echo $log['created_at']; ?></td>
                    <td><?php echo htmlspecialchars($log['name']); ?> (ID:<?php echo $log['staff_id']; ?>)</td>
                    <td><strong><?php echo htmlspecialchars($log['action_type']); ?></strong></td>
                    <td><?php echo htmlspecialchars($log['detail']); ?></td>
                    <td style="color:#999;"><?php echo $log['ip_address']; ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</body>
</html>