<?php
// staff_member_edit.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';
 
// ログインチェック
if (!isset($_SESSION['staff_id'])) {
    header('Location: staff_login.php');
    exit();
}
 

$renewal_fee = 220;

 
$message = '';
$msg_type = ''; // success or error
$member = null;
 
// 検索・処理対象のID
$target_id = isset($_REQUEST['target_id']) ? $_REQUEST['target_id'] : '';
 
// --------------------------------------------------
// 1. 情報更新 ＆ パスワードリセット処理 (カラム名 pw 修正版)
// --------------------------------------------------
if (isset($_POST['update_info'])) {
    $name    = $_POST['name'];
    $address = $_POST['address'];
    $tel     = $_POST['tel'];
    $new_pw  = $_POST['new_password']; // 空なら変更しない
 
    if ($name === '') {
        $message = "エラー: お名前は必須です。";
        $msg_type = 'error';
    } else {
        try {
            $pdo->beginTransaction();
 
            if ($new_pw !== '') {
                // ▼▼▼ 修正：カラム名を pw に変更 (暗号化なし) ▼▼▼
                $sql = "UPDATE member SET name=:nm, address=:ad, tel=:tel, pw=:pw WHERE id=:id";
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(':pw', $new_pw, PDO::PARAM_STR);
            } else {
                // パスワード変更なし
                $sql = "UPDATE member SET name=:nm, address=:ad, tel=:tel WHERE id=:id";
                $stmt = $pdo->prepare($sql);
            }
 
            $stmt->bindValue(':nm', $name, PDO::PARAM_STR);
            $stmt->bindValue(':ad', $address, PDO::PARAM_STR);
            $stmt->bindValue(':tel', $tel, PDO::PARAM_STR);
            $stmt->bindValue(':id', $target_id, PDO::PARAM_INT);
            $stmt->execute();
 
            $pdo->commit();
            $message = "会員情報を更新しました！" . ($new_pw !== '' ? " (パスワードもリセットしました)" : "");
            $msg_type = 'success';
 
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "更新エラー: " . $e->getMessage();
            $msg_type = 'error';
        }
    }
}
 
// --------------------------------------------------
// 2. 更新（1年延長 ＋ 売上計上）処理
// --------------------------------------------------
if (isset($_POST['renew'])) {
    try {
        $pdo->beginTransaction();
 
        $stmt = $pdo->prepare("SELECT expiry_date FROM member WHERE id = :id");
        $stmt->bindValue(':id', $target_id, PDO::PARAM_INT);
        $stmt->execute();
        $current = $stmt->fetch();
 
        if ($current) {
            $current_date = new DateTime($current['expiry_date']);
            $today = new DateTime();
 
            if ($current_date < $today) {
                $new_date = $today->modify('+1 year')->format('Y-m-d');
            } else {
                $new_date = $current_date->modify('+1 year')->format('Y-m-d');
            }
 
            $sql_upd = "UPDATE member SET expiry_date = :new_date WHERE id = :id";
            $stmt_upd = $pdo->prepare($sql_upd);
            $stmt_upd->bindValue(':new_date', $new_date, PDO::PARAM_STR);
            $stmt_upd->bindValue(':id', $target_id, PDO::PARAM_INT);
            $stmt_upd->execute();
 
            $sql_sales = "INSERT INTO sales (type, member_id, sales_date, amount) VALUES (2, :mid, NOW(), :amount)";
            $stmt_sales = $pdo->prepare($sql_sales);
            $stmt_sales->bindValue(':mid', $target_id, PDO::PARAM_INT);
            $stmt_sales->bindValue(':amount', $renewal_fee, PDO::PARAM_INT);
            $stmt_sales->execute();
 
            $pdo->commit();
            $message = "更新完了！ 期限: {$new_date} (更新費 \{$renewal_fee} を売上計上しました)";
            $msg_type = 'success';
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "エラーが発生しました: " . $e->getMessage();
        $msg_type = 'error';
    }
}
 
// --------------------------------------------------
// 3. 退会（論理削除）処理
// --------------------------------------------------
if (isset($_POST['delete'])) {
    // 安全装置：貸出中のDVDがないかチェック
    $sql_check = "
        SELECT COUNT(*) FROM rental r
        JOIN sales s ON r.sales_id = s.sales_id
        WHERE s.member_id = :id AND r.return_date IS NULL
    ";
    $stmt_check = $pdo->prepare($sql_check);
    $stmt_check->bindValue(':id', $target_id, PDO::PARAM_INT);
    $stmt_check->execute();
    $rental_count = $stmt_check->fetchColumn();
 
    if ($rental_count > 0) {
        $message = "エラー：未返却のDVDがあるため退会できません。（残り {$rental_count} 本）";
        $msg_type = 'error';
    } else {
        // ▼▼▼ 修正：ここも pw に変更 ▼▼▼
        $sql_soft_delete = "
            UPDATE member
            SET name = CONCAT(name, '(退会済)'),
                pw = '',
                tel = '',
                expiry_date = '1000-01-01'
            WHERE id = :id
        ";
        $stmt_del = $pdo->prepare($sql_soft_delete);
        $stmt_del->bindValue(':id', $target_id, PDO::PARAM_INT);
        
        if ($stmt_del->execute()) {
            $message = "会員番号 {$target_id} の退会処理が完了しました。";
            $msg_type = 'success';
            $target_id = ''; // フォームクリア
        } else {
            $message = "退会処理に失敗しました。";
            $msg_type = 'error';
        }
    }
}
 
// --------------------------------------------------
// 4. 会員データの表示（検索）
// --------------------------------------------------
if ($target_id !== '') {
    $stmt = $pdo->prepare("SELECT * FROM member WHERE id = :id");
    $stmt->bindValue(':id', $target_id, PDO::PARAM_INT);
    $stmt->execute();
    $member = $stmt->fetch();
    
    if (!$member && empty($message)) {
        $message = "会員番号 {$target_id} は見つかりません。";
        $msg_type = 'error';
    }
    // すでに退会済みの人を表示した場合の注意書き
    if ($member && strpos($member['name'], '(退会済)') !== false) {
        $message = "※この会員は既に退会済みです。";
        $msg_type = 'error';
        $member = null; // 操作させない
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>会員管理 (編集・更新・退会)</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .container { display:block; max-width:800px; margin:30px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h1 { color: #0056b3; border-bottom: 2px solid #0056b3; padding-bottom: 10px; }
        
        /* メッセージ */
        .msg-success { color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb; padding:15px; margin-bottom:20px; border-radius:4px;}
        .msg-error { color: #721c24; background-color: #f8d7da; border: 1px solid #f5c6cb; padding:15px; margin-bottom:20px; border-radius:4px;}
 
        /* カードレイアウト */
        .action-box { display: flex; gap: 20px; margin-top: 30px; }
        .card-manage { flex: 1; padding: 20px; border-radius: 8px; text-align: center; }
        
        /* 編集フォーム */
        .edit-section { background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #ddd; margin-top: 20px; }
        .form-group { margin-bottom: 15px; text-align: left; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; color: #555; }
        .form-group input[type="text"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 16px; }
        
        /* パスワードエリア */
        .pw-area { background: #fff3cd; padding: 10px; border: 1px solid #ffeeba; border-radius: 4px; }
        .pw-note { font-size: 0.85rem; color: #856404; margin-top: 5px; }
 
        /* ボタン */
        .btn-update { background-color: #007bff; color: white; padding: 12px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; width: 100%; font-size: 1.1em; }
        .btn-update:hover { background-color: #0056b3; }
        
        .card-renew { background-color: #e8f5e9; border: 2px solid #a5d6a7; }
        .btn-renew { background-color: #28a745; color: white; padding: 10px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-weight: bold; font-size: 1.1em; }
        
        .card-delete { background-color: #ffebee; border: 2px solid #ef9a9a; }
        .btn-delete { background-color: #dc3545; color: white; padding: 10px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-weight: bold; font-size: 1.1em; }
        
        .price-tag { font-size: 1.5em; color: #2e7d32; font-weight: bold; margin: 10px 0; display: block; }
    </style>
</head>
<body>
       <div class="top-bar" style="background-color: #0056b3;">
        <a href="staff_index.php" class="app-name">DVD管理システム</a>
        <div class="user-info">
            <span class="user-name">Staff: <?php echo htmlspecialchars($_SESSION['staff_name'], ENT_QUOTES); ?></span>
            <a href="staff_logout.php" class="btn-logout">ログアウト</a>
        </div>
    </div>
 
    <div class="container">
        <h1>会員管理 (編集・更新・退会)</h1>
        <a href="staff_index.php">メニューに戻る</a>
        <hr>
 
        <?php if ($message): ?>
            <div class="<?php echo ($msg_type === 'success') ? 'msg-success' : 'msg-error'; ?>">
                <?php echo htmlspecialchars($message, ENT_QUOTES); ?>
            </div>
        <?php endif; ?>
 
        <div class="box">
            <h3>対象の会員を検索</h3>
            <form action="" method="get">
                <label>会員番号 (ID):</label>
                <div style="display:flex; gap:10px;">
                    <input type="text" name="target_id" value="<?php echo htmlspecialchars($target_id, ENT_QUOTES); ?>" placeholder="IDを入力" required autofocus style="margin:0; width:200px; padding:10px;">
                    <input type="submit" value="呼び出し" style="margin:0; padding:10px 20px; cursor:pointer;">
                </div>
            </form>
        </div>
 
        <?php if ($member): ?>
        <div style="margin-top:30px;">
            <h2 style="border-left:5px solid #0056b3; padding-left:15px; margin-bottom:5px;">
                <?php echo htmlspecialchars($member['name'], ENT_QUOTES); ?> 様
            </h2>
            <p>ID: <?php echo $member['id']; ?> / ポイント: <strong><?php echo number_format($member['p']); ?> pt</strong> / 有効期限: <?php echo htmlspecialchars($member['expiry_date'], ENT_QUOTES); ?></p>
            
            <div class="edit-section">
                <h3 style="margin-top:0; border-bottom:1px solid #ccc; padding-bottom:5px;">登録情報の修正・PWリセット</h3>
                <form action="" method="post">
                    <input type="hidden" name="target_id" value="<?php echo $member['id']; ?>">
                    
                    <div style="display:flex; gap:20px;">
                        <div style="flex:1;">
                            <div class="form-group">
                                <label>お名前</label>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($member['name'], ENT_QUOTES); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>ご住所</label>
                                <input type="text" name="address" value="<?php echo htmlspecialchars($member['address'] ?? '', ENT_QUOTES); ?>">
                            </div>
                            <div class="form-group">
                                <label>電話番号</label>
                                <input type="text" name="tel" value="<?php echo htmlspecialchars($member['tel'], ENT_QUOTES); ?>">
                            </div>
                        </div>
                        
                        <div style="flex:1;">
                            <div class="form-group pw-area">
                                <label>パスワードリセット</label>
                                <input type="text" name="new_password" placeholder="変更する場合のみ入力 (例: 1234)">
                                <div class="pw-note">
                                    ※空欄のままなら変更されません。
                                </div>
                            </div>
                        </div>
                    </div>
 
                    <input type="submit" name="update_info" value="情報を更新する" class="btn-update">
                </form>
            </div>
 
            <div class="action-box">
                <div class="card-manage card-renew">
                    <h3 style="margin-top:0; color:#2e7d32;">期限更新 (1年)</h3>
                    <p>更新費を受領して期限を延長します。</p>
                    <span class="price-tag">\<?php echo number_format($renewal_fee); ?></span>
                    <form action="" method="post" onsubmit="return confirm('更新費 \<?php echo $renewal_fee; ?> を受け取り、有効期限を更新しますか？');">
                        <input type="hidden" name="target_id" value="<?php echo $member['id']; ?>">
                        <input type="submit" name="renew" value="更新料を受領して延長" class="btn-renew">
                    </form>
                </div>
 
                <div class="card-manage card-delete">
                    <h3 style="margin-top:0; color:#c62828;">退会処理</h3>
                    <p>この会員を無効化します。<br></p>
                    <br>
                    <form action="" method="post" onsubmit="return confirm('本当に退会処理してよろしいですか？\nこの操作を行うと、会員証は無効になります。');">
                        <input type="hidden" name="target_id" value="<?php echo $member['id']; ?>">
                        <input type="submit" name="delete" value="退会を実行" class="btn-delete">
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>
 
    </div>
</body>
</html>

