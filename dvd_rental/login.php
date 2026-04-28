<?php
// login.php
session_name('dvd_member');
session_start();
require_once 'db_connect.php';
 
$message = '';
 
if (isset($_POST['login'])) {
    $id = $_POST['member_id'];
    $pw = $_POST['password'];
 
    $sql = "SELECT * FROM member WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $member = $stmt->fetch();
 
    if ($member && $member['pw'] === $pw) {
        $_SESSION['member_id'] = $member['id'];
        $_SESSION['member_name'] = $member['name'];
        header('Location: member_index.php');
        exit();
    } else {
        $message = '会員番号またはパスワードが違います。';
    }
}
?>
 
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ログイン - DVDレンタル</title>
    <link rel="stylesheet" href="css/style.css">
    </head>
<body class="login-mode">
 
    <div class="login-wrapper">
        <h2>会員ログイン</h2>
        <p>会員番号とパスワードを入力してください</p>
        
        <?php if ($message): ?>
            <p class="error-msg"><?php echo htmlspecialchars($message, ENT_QUOTES); ?></p>
        <?php endif; ?>
 
        <form action="" method="post">
            <label>会員番号 (ID)</label>
            <input type="text" name="member_id" required placeholder="例: 1">
            
            <label>パスワード</label>
            <input type="password" name="password" required>
            
            <input type="submit" name="login" value="ログイン">
        </form>
 
        <a href="member_index.php" class="login-back-link">会員トップに戻る</a>
    </div>
 
</body>
</html>