<?php
// manager_setting.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';

// 店長認証
if (!isset($_SESSION['manager_auth'])) { header('Location: manager_login.php'); exit(); }

$message = '';
$current_rate = 1; // 初期値

// --------------------------------------------------
// 保存処理
// --------------------------------------------------
if (isset($_POST['update_setting'])) {
    $new_rate = (int)$_POST['point_rate'];
    
    // 不正な値（マイナスなど）を防ぐ
    if ($new_rate < 0) $new_rate = 0;
    if ($new_rate > 100) $new_rate = 100;

    try {
        $stmt = $pdo->prepare("UPDATE settings SET value = :val WHERE name = 'point_rate'");
        $stmt->bindValue(':val', $new_rate, PDO::PARAM_INT);
        $stmt->execute();
        
        // ログ記録
        writeStaffLog($pdo, $_SESSION['staff_id'], "SETTING_CHANGE", "ポイント率を {$new_rate}% に変更");
        
        $message = "設定を変更しました。現在の還元率は <strong>{$new_rate}%</strong> です。";
    } catch (Exception $e) {
        $message = "エラーが発生しました: " . $e->getMessage();
    }
}

// --------------------------------------------------
// 現在の設定値を取得
// --------------------------------------------------
$stmt = $pdo->query("SELECT value FROM settings WHERE name = 'point_rate'");
$res = $stmt->fetch();
if ($res) {
    $current_rate = (int)$res['value'];
}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>キャンペーン設定</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="top-bar" style="background-color: #222;">
        <div class="app-name" style="color:#d9534f;">店舗設定</div>
        <div class="user-info"><a href="manager_index.php" class="btn-logout">戻る</a></div>
    </div>

    <div class="container" style="max-width:600px;">
        <h1>ポイント・キャンペーン設定</h1>
        
        <div class="box" style="text-align:center; padding:40px;">
            <p>現在のポイント還元率</p>
            <div style="font-size:4em; font-weight:bold; color:#d9534f; margin:10px 0;">
                <?php echo $current_rate; ?><span style="font-size:0.5em;">%</span>
            </div>
            <p style="color:#666;">(100円につき <?php echo $current_rate; ?> ポイント付与)</p>

            <hr>

            <?php if ($message): ?>
                <p style="color:green; background:#e8f5e9; padding:10px;"><?php echo $message; ?></p>
            <?php endif; ?>

            <form action="" method="post" style="margin-top:20px;">
                <label style="font-weight:bold;">変更後の還元率 (%):</label>
                <input type="number" name="point_rate" value="<?php echo $current_rate; ?>" min="0" max="100" style="width:80px; font-size:1.5em; text-align:center;"> %
                
                <br><br>
                
                <div style="margin-bottom:20px;">
                    <button type="button" onclick="setRate(1)">通常 (1%)</button>
                    <button type="button" onclick="setRate(3)">3倍 (3%)</button>
                    <button type="button" onclick="setRate(5)">5倍 (5%)</button>
                    <button type="button" onclick="setRate(10)">特別 (10%)</button>
                </div>

                <input type="submit" name="update_setting" value="設定を保存する" style="background:#d9534f; padding:10px 30px; font-size:1.2em;">
            </form>
        </div>
    </div>

    <script>
    function setRate(val) {
        document.querySelector('input[name="point_rate"]').value = val;
    }
    </script>
</body>
</html>