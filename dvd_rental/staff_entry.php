<?php
// staff_entry.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';
 
if (!isset($_SESSION['staff_id'])) {
    header('Location: staff_login.php');
    exit();
}
 
$message = '';
$new_id = null;
 
if (isset($_POST['register'])) {
    $name = $_POST['name'];
    $address = $_POST['address'];
    $tel = $_POST['tel'];
    $pw = $_POST['pw'];
 
    // 登録処理
    $sql = "INSERT INTO member (name, address, tel, pw, join_date, expiry_date, p) VALUES (:name, :address, :tel, :pw, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 0)";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->bindValue(':address', $address, PDO::PARAM_STR);
    $stmt->bindValue(':tel', $tel, PDO::PARAM_STR);
    $stmt->bindValue(':pw', $pw, PDO::PARAM_STR);
    
    if ($stmt->execute()) {
        $new_id = $pdo->lastInsertId();
        $message = "会員登録が完了しました。";
    } else {
        $message = "エラーが発生しました。";
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>新規会員登録</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="top-bar" style="background-color: #0056b3;">
        <a href="staff_index.php" class="app-name">DVD管理システム</a>
        <div class="user-info">
            <span class="user-name">Staff: <?php echo htmlspecialchars($_SESSION['staff_name'], ENT_QUOTES); ?></span>
            <a href="staff_logout.php" class="btn-logout">ログアウト</a>
        </div>
    </div>
 
    <h1>新規会員登録</h1>
    <a href="staff_index.php">メニューに戻る</a>
    <hr>
 
    <?php if ($new_id): ?>
        <div class="box" style="background-color:#d4edda; border-color:#c3e6cb; text-align:center;">
            <h2 style="color:#155724; background:none; border:none;">登録完了！</h2>
            <p style="font-size:1.5em;">会員番号: <strong><?php echo $new_id; ?></strong></p>
            <p>この番号をカードに記入してください。</p>
        </div>
    <?php endif; ?>
 
    <div class="box">
        <form action="" method="post">
            <label>氏名:</label>
            <input type="text" name="name" required>
            
            <label>住所:</label>
            <input type="text" name="address" required>
            
            <label>電話番号:</label>
            <input type="text" name="tel" required>
            
            <label>パスワード (Web用):</label>
            <input type="text" name="pw" required>
            
            <br><br>
            <input type="submit" name="register" value="登録する">
        </form>
    </div>
</body>
</html>