<?php
// member_mypage.php
session_name('dvd_member');
session_start();
require_once 'db_connect.php';
 
// ログインチェック
if (!isset($_SESSION['member_id'])) {
    header('Location: member_login.php');
    exit();
}
 
$member_id = $_SESSION['member_id'];
$message = '';
$error = '';
 
// ---------------------------------------------------------
// 1. プロフィール更新処理 (NEW!)
// ---------------------------------------------------------
if (isset($_POST['update_profile'])) {
    $new_name    = $_POST['name'];
    $new_address = $_POST['address'];
    $new_tel     = $_POST['tel'];
    // ※パスワード変更もここに入れることは可能ですが、今回は住所・電話のみ
 
    if ($new_name === '' || $new_address === '' || $new_tel === '') {
        $error = "すべての項目を入力してください。";
    } else {
        try {
            $sql = "UPDATE member SET name = :nm, address = :addr, tel = :tel WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nm'   => $new_name,
                ':addr' => $new_address,
                ':tel'  => $new_tel,
                ':id'   => $member_id
            ]);
 
            // セッションの名前情報も更新
            $_SESSION['member_name'] = $new_name;
            $message = "会員情報を更新しました！";
        } catch (Exception $e) {
            $error = "更新エラー: " . $e->getMessage();
        }
    }
}
 
// ---------------------------------------------------------
// 2. お気に入り解除処理
// ---------------------------------------------------------
if (isset($_GET['del_fav'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM favorite WHERE member_id = :mid AND dvd_id = :did");
        $stmt->execute([':mid' => $member_id, ':did' => $_GET['del_fav']]);
        header('Location: member_mypage.php');
        exit();
    } catch (Exception $e) {}
}
 
// ---------------------------------------------------------
// 3. データ取得 (会員情報・お気に入り・履歴)
// ---------------------------------------------------------
$member_data = null;
$fav_list = [];
$history_list = [];
 
try {
    // A. 会員情報取得 (NEW!)
    $stmt = $pdo->prepare("SELECT * FROM member WHERE id = :id");
    $stmt->execute([':id' => $member_id]);
    $member_data = $stmt->fetch();
 
    // B. お気に入りリスト
    $sql_fav = "
        SELECT f.created_at as fav_date, d.*, c.cat_name
        FROM favorite f
        JOIN dvd d ON f.dvd_id = d.dvd_id
        LEFT JOIN category c ON d.cat_id = c.cat_id
        WHERE f.member_id = :id
        ORDER BY f.created_at DESC
    ";
    $stmt = $pdo->prepare($sql_fav);
    $stmt->execute([':id' => $member_id]);
    $fav_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
 
    // C. 貸出履歴
    $sql_hist = "
        SELECT r.rent_date, r.return_date, d.title
        FROM rental r
        JOIN sales s ON r.sales_id = s.sales_id
        JOIN dvd d ON r.dvd_id = d.dvd_id
        WHERE s.member_id = :id
        ORDER BY r.rent_date DESC
        LIMIT 5
    ";
    $stmt = $pdo->prepare($sql_hist);
    $stmt->execute([':id' => $member_id]);
    $history_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
 
} catch (Exception $e) {
    $error = "エラー: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>マイページ | DVDレンタル</title>
    <style>
        body { font-family: "Helvetica Neue", Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 0; color: #333; }
        .container { max-width: 800px; margin: 30px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        
        h1 { border-bottom: 2px solid #ff9800; padding-bottom: 10px; color: #e65100; display: flex; justify-content: space-between; align-items: center; }
        .btn-back { display: inline-block; text-decoration: none; background: #666; color: white; padding: 8px 15px; border-radius: 4px; font-size: 0.9rem; }
        
        .msg-success { background: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; border-radius: 4px; }
        .msg-error { background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 20px; border-radius: 4px; }
 
        /* プロフィール編集エリア */
        .profile-box { background: #fff8e1; padding: 20px; border-radius: 8px; margin-bottom: 30px; border: 1px solid #ffe0b2; }
        .profile-header { font-weight: bold; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; cursor: pointer; }
        .profile-form { display: none; margin-top: 15px; border-top: 1px dashed #ccc; padding-top: 15px; }
        
        .form-group { margin-bottom: 10px; }
        .form-group label { display: block; font-size: 0.9rem; margin-bottom: 3px; color: #666; }
        .form-group input { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn-update { background: #ff9800; color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; }
 
        h2 { font-size: 1.1rem; margin-top: 30px; background: #eee; padding: 8px; border-left: 5px solid #ff9800; }
 
        /* リスト系スタイル */
        .fav-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; }
        .fav-item { border: 1px solid #ddd; border-radius: 6px; padding: 10px; background: white; position: relative; }
        .fav-title { font-weight: bold; font-size: 0.95rem; margin-bottom: 5px; display: block; }
        .fav-cat { font-size: 0.8rem; color: #777; background: #f0f0f0; padding: 2px 5px; border-radius: 3px; }
        .btn-del-fav { position: absolute; top: 5px; right: 5px; color: #999; text-decoration: none; font-size: 1.2rem; line-height: 1; }
        .btn-del-fav:hover { color: red; }
 
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { border-bottom: 1px solid #eee; padding: 8px; text-align: left; }
        th { background: #fafafa; }
    </style>
    <script>
        function toggleProfile() {
            var form = document.getElementById('profileForm');
            var icon = document.getElementById('toggleIcon');
            if (form.style.display === 'block') {
                form.style.display = 'none';
                icon.textContent = '▼';
            } else {
                form.style.display = 'block';
                icon.textContent = '▲';
            }
        }
    </script>
</head>
<body>
    <div class="container">
        <h1>
            マイページ
            <a href="member_index.php" class="btn-back">検索画面に戻る</a>
        </h1>
 
        <?php if ($message): ?>
            <div class="msg-success"><?php echo htmlspecialchars($message, ENT_QUOTES); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="msg-error"><?php echo htmlspecialchars($error, ENT_QUOTES); ?></div>
        <?php endif; ?>
 
        <div class="profile-box">
            <div class="profile-header" onclick="toggleProfile()">
                <span>
                    <strong><?php echo htmlspecialchars($member_data['name'], ENT_QUOTES); ?></strong> 様の情報
                    (保有ポイント: <?php echo number_format($member_data['p']); ?> pt)
                </span>
                <span id="toggleIcon" style="color:#e65100;">▼ 編集する</span>
            </div>
            
            <div id="profileForm" class="profile-form">
                <form action="" method="post">
                    <div class="form-group">
                        <label>お名前</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($member_data['name'], ENT_QUOTES); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>ご住所</label>
                        <input type="text" name="address" value="<?php echo htmlspecialchars($member_data['address'], ENT_QUOTES); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>電話番号</label>
                        <input type="text" name="tel" value="<?php echo htmlspecialchars($member_data['tel'], ENT_QUOTES); ?>" required>
                    </div>
                    <button type="submit" name="update_profile" class="btn-update">変更内容を保存</button>
                </form>
            </div>
        </div>
 
        <h2>お気に入りリスト</h2>
        <?php if (empty($fav_list)): ?>
            <p>お気に入りに登録された作品はありません。</p>
        <?php else: ?>
            <div class="fav-grid">
                <?php foreach ($fav_list as $fav): ?>
                    <div class="fav-item">
                        <a href="?del_fav=<?php echo $fav['dvd_id']; ?>" class="btn-del-fav" title="解除" onclick="return confirm('削除しますか？');">×</a>
                        <span class="fav-title"><?php echo htmlspecialchars($fav['title'], ENT_QUOTES); ?></span>
                        <span class="fav-cat"><?php echo htmlspecialchars($fav['cat_name'], ENT_QUOTES); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
 
        <h2>最近の貸出履歴 (5件)</h2>
        <?php if (empty($history_list)): ?>
            <p>履歴はありません。</p>
        <?php else: ?>
            <table>
                <tr><th>タイトル</th><th>貸出日</th><th>返却状況</th></tr>
                <?php foreach ($history_list as $h): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($h['title'], ENT_QUOTES); ?></td>
                        <td><?php echo $h['rent_date']; ?></td>
                        <td>
                            <?php if ($h['return_date']): ?>
                                <span style="color:green;">返却済</span> (<?php echo $h['return_date']; ?>)
                            <?php else: ?>
                                <span style="color:red; font-weight:bold;">貸出中</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</body>
</html