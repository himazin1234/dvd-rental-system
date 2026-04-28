<?php
// manager_login.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';
 
$message = '';
 
if (isset($_POST['login'])) {
    $id = $_POST['staff_id'];
    $pass = $_POST['password'];
 
    // 権限(role)が 5(共同責任者) 以上かチェック
    $sql = "SELECT * FROM staff WHERE staff_id = :id AND role >= 5";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $staff = $stmt->fetch();
 
    // パスワード照合
    if ($staff && $staff['password'] === $pass) {
        // 認証成功：セッションに管理者フラグを立てる
        $_SESSION['manager_auth'] = true;
        $_SESSION['staff_id'] = $staff['staff_id'];
        $_SESSION['staff_name'] = $staff['name'];
        $_SESSION['staff_role'] = $staff['role'];
        
        // ログ記録
        writeStaffLog($pdo, $staff['staff_id'], 'MANAGER_LOGIN', '管理画面にログイン');
        
        header('Location: manager_index.php');
        exit();
    } else {
        $message = '認証失敗：権限がないか、パスワードが違います。';
        writeStaffLog($pdo, $id, 'LOGIN_FAIL', '管理画面へのログイン失敗');
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>管理者ログイン</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-mode" style="background-color:#222;">
    <div class="login-wrapper" style="border-top: 5px solid #d9534f;">
        <h2 style="color:#d9534f;">管理者専用ログイン</h2>
        <p>店長・共同責任者のみアクセス可能です</p>
        
        <?php if ($message): ?>
            <p class="error-msg"><?php echo htmlspecialchars($message, ENT_QUOTES); ?></p>
        <?php endif; ?>
 
        <form action="" method="post">
            <label>管理者ID (Staff ID)</label>
            <input type="text" name="staff_id" required placeholder="ID" autofocus>
            
            <label>パスワード</label>
            <input type="password" name="password" required placeholder="Pass">
            
            <input type="submit" name="login" value="管理画面へ" style="background-color:#d9534f;">
        </form>
        <a href="staff_index.php" class="login-back-link" style="color:#fff;">一般メニューに戻る</a>
    </div>
</body>
</html>