<?php
// staff_logout.php
 
// 1. 店員用のセッションを指定
session_name('dvd_staff');
 
// 2. セッション再開
session_start();
 
// 3. セッションを空にする
$_SESSION = [];
 
// 4. クッキーも削除（より安全にする場合）
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 42000, '/');
}
 
// 5. セッション破壊
session_destroy();
 
// 6. 店員用メニュー（未ログイン状態）へ戻る
header('Location: staff_index.php');
exit();
?>