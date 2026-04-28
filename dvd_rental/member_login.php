<?php
// member_login.php
session_name('dvd_member');
session_start();
require_once 'db_connect.php';
 
$message = '';
 
if (isset($_POST['login'])) {
    $id = $_POST['id'];
    $pass = $_POST['password']; // 入力されたパスワード
 
    try {
        // IDで会員を検索
        $stmt = $pdo->prepare("SELECT * FROM member WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $member = $stmt->fetch();
 
        // ▼▼ 修正箇所: データベースの 'pw' カラムと比較します ▼▼
        if ($member && $member['pw'] === $pass) {
            // ログイン成功
            session_regenerate_id(true);
            $_SESSION['member_id'] = $member['id'];
            $_SESSION['member_name'] = $member['name'];
            
            // トップページへ移動
            header('Location: member_index.php');
            exit();
        } else {
            $message = "ID または パスワードが間違っています。";
        }
    } catch (Exception $e) {
        $message = "エラーが発生しました: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>会員ログイン</title>
    <style>
        body { font-family: sans-serif; background-color: #f4f4f4; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); width: 100%; max-width: 350px; text-align: center; }
        .login-box h2 { margin-top: 0; color: #ff9800; }
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; font-size: 0.9em; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 16px; }
        .btn-submit { width: 100%; padding: 12px; background-color: #ff9800; color: white; border: none; border-radius: 4px; font-size: 16px; font-weight: bold; cursor: pointer; }
        .btn-submit:hover { background-color: #e68900; }
        .error { color: red; font-size: 0.9em; margin-bottom: 15px; }
        .back-link { display: block; margin-top: 20px; color: #777; text-decoration: none; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>会員ログイン</h2>
        
        <?php if ($message): ?>
            <div class="error"><?php echo htmlspecialchars($message, ENT_QUOTES); ?></div>
        <?php endif; ?>
 
        <form action="" method="post">
            <div class="form-group">
                <label>会員カード番号 (ID)</label>
                <input type="text" name="id" placeholder="例: 1" required>
            </div>
            <div class="form-group">
                <label>パスワード</label>
                <input type="password" name="password" placeholder="パスワード" required>
            </div>
            <input type="submit" name="login" value="ログイン" class="btn-submit">
        </form>
 
        <a href="member_index.php" class="back-link">検索画面に戻る</a>
    </div>
</body>
</html>