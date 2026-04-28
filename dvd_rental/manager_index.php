<?php
// manager_index.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';

// 店長認証チェック（URL直打ち防止）
if (!isset($_SESSION['manager_auth']) || $_SESSION['manager_auth'] !== true) {
    header('Location: manager_login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>店舗管理コンソール</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .admin-card { background: #fff; padding: 20px; border-radius: 8px; border-left: 5px solid #333; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .admin-card h3 { margin-top: 0; color: #333; }
        .btn-admin { display: inline-block; padding: 10px 20px; background: #333; color: #fff; text-decoration: none; border-radius: 4px; }
        .btn-admin:hover { background: #555; }
    </style>
</head>
<body style="background-color:#eee;">
    <div class="top-bar" style="background-color: #222;">
        <div class="app-name" style="color:#d9534f;">店舗管理コンソール</div>
        <div class="user-info">
            <span class="user-name"><?php echo htmlspecialchars($_SESSION['staff_name'], ENT_QUOTES); ?></span>
            <a href="staff_index.php" class="btn-logout">通常業務へ</a>
            <a href="staff_logout.php" class="btn-logout" style="background:#d9534f;">完全ログアウト</a>
        </div>
    </div>

    <div class="container" style="display:block;">
        <h1>管理メニュー</h1>
        
        <div class="dashboard-grid">
            <div class="admin-card">
                <h3>スタッフ管理・権限設定</h3>
                <p>店員アカウントの作成、権限（何ができるか）の設定、削除を行います。</p>
                <a href="manager_staff_list.php" class="btn-admin">スタッフ管理へ</a>
            </div>

            <div class="admin-card">
                <h3> 監視ログ・ログイン履歴</h3>
                <p>「誰が」「いつ」「何をしたか」の全記録を確認します。</p>
                <a href="manager_log.php" class="btn-admin">ログを確認</a>
            </div>

            <div class="admin-card">
                <h3>ポイント設定</h3>
                <p>セール時などに、ポイント還元率（%）を変更します。</p>
                <a href="manager_setting.php" class="btn-admin">設定変更へ</a>
            </div>
       
            </div>
        </div>
    </div>
</body>
</html>