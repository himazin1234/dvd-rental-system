<?php
// staff_index.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';
 
// ログイン状態の確認
$is_login = isset($_SESSION['staff_id']);
$staff_name = isset($_SESSION['staff_name']) ? $_SESSION['staff_name'] : '';
 
// --------------------------------------------------
// ▼▼ 権限チェックの準備 ▼▼
// --------------------------------------------------
$current_perms = [];
$my_role = 0;
 
if ($is_login) {
    // ログインしているなら、DBから最新の権限情報を取得
    $stmt = $pdo->prepare("SELECT permissions, role FROM staff WHERE staff_id = :id");
    $stmt->bindValue(':id', $_SESSION['staff_id'], PDO::PARAM_INT);
    $stmt->execute();
    $me = $stmt->fetch();
    
    if ($me) {
        $my_role = $me['role'];
        // "rental,return" みたいな文字を、配列 ["rental", "return"] に分解
        if (!empty($me['permissions'])) {
            $current_perms = explode(',', $me['permissions']);
        }
    }
}
 
// 権限があるかチェックする関数
function can($action) {
    global $current_perms, $my_role;
    // 店長(9)や責任者(5)は無敵（なんでもOK）
    if ($my_role >= 5) return true;
    // 一般店員は許可リストに入っているか確認
    return in_array($action, $current_perms);
}
// --------------------------------------------------
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>店舗管理システム</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="top-bar" style="background-color: #0056b3;">
        <div class="app-name">DVD管理システム</div>
        <div class="user-info">
            <?php if ($is_login): ?>
                <span class="user-name">Staff: <?php echo htmlspecialchars($staff_name, ENT_QUOTES); ?></span>
                <a href="staff_logout.php" class="btn-logout">ログアウト</a>
            <?php else: ?>
                <span class="user-name" style="color:#ddd; margin-right:10px;">未ログイン</span>
                <a href="staff_login.php" class="btn-login-header">ログインする</a>
            <?php endif; ?>
        </div>
    </div>
 
    <div class="container" style="display:block;">
        <h1>業務メニュー</h1>
        
        <?php if (!$is_login): ?>
            <p style="color:#d9534f; background:#fff; padding:15px; border-left:5px solid #d9534f;">
                ※機能を利用するにはログインしてください。
            </p>
        <?php else: ?>
            <p>担当業務を選択してください。</p>
        <?php endif; ?>
 
        <div class="dashboard-grid">
            
            <?php if ($is_login && can('rental')): ?>
            <div class="dashboard-item">
                <h3>貸出レジ</h3>
                <p>商品のスキャン、貸出処理を行います。</p>
                <a href="staff_rental_cart.php" class="btn-link">レジを開く</a>
            </div>
            <?php endif; ?>
 
            <?php if ($is_login && can('return')): ?>
            <div class="dashboard-item">
                <h3>返却処理</h3>
                <p>返却受付と延滞金の計算を行います。</p>
                <a href="staff_return.php" class="btn-link">返却画面へ</a>
            </div>
            <?php endif; ?>
 
            <?php if ($is_login && can('inquiry')): ?>
            <div class="dashboard-item">
                <h3>照会・検索</h3>
                <p>貸出状況や延滞リストを確認します。</p>
                <a href="staff_inquiry.php" class="btn-link">照会画面へ</a>
            </div>
            <?php endif; ?>
 
            <?php if ($is_login && can('entry')): ?>
            <div class="dashboard-item">
                <h3>新規会員登録</h3>
                <p>新しい会員の登録とカード発行を行います。</p>
                <a href="staff_entry.php" class="btn-link">登録画面へ</a>
            </div>
            <?php endif; ?>
 
            <?php if ($is_login && can('member_edit')): ?>
            <div class="dashboard-item">
                <h3>会員管理・更新</h3>
                <p>有効期限更新や退会処理を行います。</p>
                <a href="staff_member_edit.php" class="btn-link" style="background-color:#6c757d;">会員管理へ</a>
            </div>
            <?php endif; ?>
 
            <?php if ($is_login && can('arrival')): ?>
            <div class="dashboard-item">
                <h3>商品入荷</h3>
                <p>DVD登録とID発行を行います。</p>
                <a href="staff_arrival.php" class="btn-link" style="background-color:#17a2b8;">入荷画面へ</a>
            </div>
            <?php endif; ?>
 
            <?php if ($is_login && $my_role >= 5): ?>
            <div class="dashboard-item">
                <h3>管理・統計</h3>
                <p>売上集計やデータ分析を表示します。</p>
                <a href="staff_management.php" class="btn-link" style="background-color:#343a40;">統計画面へ</a>
            </div>
            <?php endif; ?>
 
            <?php if ($is_login && $my_role >= 5): ?>
            <div class="dashboard-item" style="border: 2px solid #d9534f; background-color:#fff5f5;">
                <h3 style="color:#d9534f;">店長専用ページ</h3>
                <p>スタッフ権限管理やログ監視を行います。</p>
                <a href="manager_login.php" class="btn-link" style="background-color:#d9534f;">管理者ログイン</a>
            </div>
            <?php endif; ?>
            
        </div>
    </div>
</body>
</html>