<?php
// mypage.php
session_name('dvd_member'); // 会員用セッション名
session_start();
require_once 'db_connect.php';
 
// --- ログアウト処理 ---
if (isset($_GET['logout'])) {
    // セッション変数を空にする
    $_SESSION = [];
 
    // クッキーも削除（安全のため）
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 42000, '/');
    }
 
    // セッションを破壊
    session_destroy();
    
    // 会員用トップページ（検索画面）へ戻る
    header('Location: member_index.php');
    exit();
}
 
// --- ログインチェック ---
// ログインしていなければログイン画面へ
if (!isset($_SESSION['member_id'])) {
    header('Location: login.php');
    exit();
}
 
$member_id = $_SESSION['member_id'];
 
// 1. 会員情報を取得
$stmt = $pdo->prepare("SELECT * FROM member WHERE id = :id");
$stmt->bindValue(':id', $member_id, PDO::PARAM_INT);
$stmt->execute();
$member = $stmt->fetch();
 
// 2. 現在レンタル中の商品を取得
// rentalテーブルとdvdテーブルを結合して、返却日がNULLのものを探す
$sql_rental = "
    SELECT dvd.title, rental.due_date
    FROM rental
    JOIN dvd ON rental.dvd_id = dvd.dvd_id
    JOIN sales ON rental.sales_id = sales.sales_id
    WHERE sales.member_id = :mid
    AND rental.return_date IS NULL
    ORDER BY rental.due_date ASC
";
$stmt_r = $pdo->prepare($sql_rental);
$stmt_r->bindValue(':mid', $member_id, PDO::PARAM_INT);
$stmt_r->execute();
$rentals = $stmt_r->fetchAll();
?>
 
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>マイページ</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="top-bar" style="background-color: #333;">
        <div class="app-name">DVDレンタル（会員Web）</div>
        <div class="user-info">
            <span class="user-name">会員: <?php echo htmlspecialchars($member['name'], ENT_QUOTES); ?> 様</span>
            <a href="?logout=true" class="btn-logout">ログアウト</a>
        </div>
    </div>
 
    <div class="container" style="display:block; max-width:800px; margin:0 auto;">
        <h1>マイページ</h1>
 
        <div class="card">
            <h2>会員情報</h2>
            <p>会員番号: <strong><?php echo htmlspecialchars($member['id'], ENT_QUOTES); ?></strong></p>
            <p>現在のポイント: <strong style="color:#e67e22; font-size:1.4em;"><?php echo htmlspecialchars($member['p'], ENT_QUOTES); ?> pt</strong></p>
            <p>有効期限: <?php echo htmlspecialchars($member['expiry_date'], ENT_QUOTES); ?></p>
        </div>
 
        <div class="card">
            <h2>現在レンタル中の商品</h2>
            <?php if (count($rentals) > 0): ?>
                <ul>
                <?php foreach ($rentals as $r): ?>
                    <li style="margin-bottom:10px; border-bottom:1px solid #eee; padding-bottom:5px;">
                        <strong>『<?php echo htmlspecialchars($r['title'], ENT_QUOTES); ?>』</strong>
                        <br>
                        <span style="color:#d9534f; font-size:0.9em;">返却予定日: <?php echo htmlspecialchars($r['due_date'], ENT_QUOTES); ?></span>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>現在レンタルしている商品はありません。</p>
                <a href="member_index.php" style="font-size:0.9em;">→ 作品を探しに行く</a>
            <?php endif; ?>
        </div>
        
        <div style="text-align:right; margin-top:20px;">
            <a href="member_index.php" style="color:#666;">会員トップページへ戻る</a>
        </div>
    </div>
</body>
</html>