<?php
// staff_login.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';
 
$message = '';
 
if (isset($_POST['login'])) {
    $id = $_POST['staff_id'];
 
    // IDが存在するか確認
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE staff_id = :id");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $staff = $stmt->fetch();
 
    if ($staff) {
        // ログイン成功
        $_SESSION['staff_id'] = $staff['staff_id'];
        $_SESSION['staff_name'] = $staff['name'];
        header('Location: staff_index.php');
        exit();
    } else {
        $message = 'その店員IDは見つかりません。';
    }
}
?>
 
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>店員ログイン</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-mode staff-mode">
 
    <div class="login-wrapper">
        <h2>従業員専用ログイン</h2>
        <p>業務開始用IDを入力してください</p>
        
        <?php if ($message): ?>
            <p class="error-msg"><?php echo htmlspecialchars($message, ENT_QUOTES); ?></p>
        <?php endif; ?>
 
        <form action="" method="post">
            <label>店員ID</label>
            <input type="text" name="staff_id" required placeholder="例: 1" autofocus>
            
            <input type="submit" name="login" value="業務開始">
        </form>
 
        <a href="staff_index.php" class="login-back-link">最初のメニューに戻る</a>
    </div>
 
</body>
</html>