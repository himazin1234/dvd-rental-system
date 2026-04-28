<?php
// index.php
// 店員用のセッションを確認して、ログイン状態を取得します
session_name('dvd_staff');
session_start();
 
$staff_login = isset($_SESSION['staff_id']);
$staff_name = isset($_SESSION['staff_name']) ? $_SESSION['staff_name'] : '';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>メニュー</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="top-bar" style="background-color: <?php echo $staff_login ? '#0056b3' : '#333'; ?>;">
        <div class="app-name">DVDレンタル管理</div>
        <div class="user-info">
            <?php if ($staff_login): ?>
                <span class="user-name">Staff: <?php echo htmlspecialchars($staff_name, ENT_QUOTES); ?> さん</span>
                <a href="staff_logout.php" class="btn-logout">ログアウト</a>
            <?php else: ?>
                <span style="font-size:12px; color:#ccc;">ゲスト状態</span>
            <?php endif; ?>
        </div>
    </div>
 
    <div class="container" style="display:block;">
        <h1>メインメニュー</h1>
 
        <div class="menu-box">
            <h2>店員用メニュー（管理）</h2>
            <ul>
                <li><a href="staff_rental_cart.php">貸出レジ（検索・カート）</a></li>
                <li><a href="staff_return.php">返却処理を行う</a></li>
                <li><a href="staff_inquiry.php">照会・検索機能</a></li>
                <li><a href="staff_entry.php">新規会員登録</a></li>
            </ul>
        </div>
 
        <div class="menu-box">
            <h2>会員用メニュー（Web）</h2>
            <ul>
                <li><a href="login.php">会員ログイン / マイページ</a></li>
            </ul>
        </div>
 
        
    </div>
</body>
</html>