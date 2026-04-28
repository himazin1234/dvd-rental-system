<?php
// db_connect.php
$host = 'localhost';
$dbname = 'dvd_rental'; // 作成したDB名
$user = 'root';         // MySQLユーザー名
$pass = '';             // MySQLパスワード
 
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    // エラー時に例外を投げる設定
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // デフォルトのフェッチモードを連想配列に設定
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo '接続失敗: ' . $e->getMessage();
    exit();
}

    
    function writeStaffLog($pdo, $staff_id, $type, $detail) {
        try {
            $sql = "INSERT INTO staff_log (staff_id, action_type, detail, ip_address, created_at) VALUES (:sid, :type, :detail, :ip, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':sid', $staff_id, PDO::PARAM_INT);
            $stmt->bindValue(':type', $type, PDO::PARAM_STR);
            $stmt->bindValue(':detail', $detail, PDO::PARAM_STR);
            $stmt->bindValue(':ip', $_SERVER['REMOTE_ADDR'], PDO::PARAM_STR);
            $stmt->execute();
        } catch (Exception $e) {
            // エラー無視
        }
    }
    
    
 
?>  
