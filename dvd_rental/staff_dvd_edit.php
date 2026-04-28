<?php
// staff_dvd_edit.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';
 
// ログインチェック
if (!isset($_SESSION['staff_id'])) {
    header('Location: staff_login.php');
    exit();
}
 
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';
 
// ---------------------------------------------------------
// 1. 更新処理 (POST送信時)
// ---------------------------------------------------------
if (isset($_POST['update'])) {
    $dvd_id   = $_POST['dvd_id'];
    $title    = $_POST['title'];
    $cat_id   = $_POST['cat_id'];
    $director = $_POST['director'];
    $lead     = $_POST['lead_actor']; // ここ注意
    $synopsis = $_POST['synopsis'];
    $arrival  = $_POST['arrival_date'];
    $release  = $_POST['release_date'];
 
    if ($title === '') {
        $error = "タイトルは必須です。";
    } else {
        try {
            // release_date が空なら NULL にする
            if ($release === '') $release = null;
 
            $sql = "UPDATE dvd SET
                    title = :title,
                    cat_id = :cat_id,
                    director = :director,
                    lead_actor = :lead,
                    synopsis = :synopsis,
                    arrival_date = :arrival,
                    release_date = :release
                    WHERE dvd_id = :id";
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':title', $title, PDO::PARAM_STR);
            $stmt->bindValue(':cat_id', $cat_id, PDO::PARAM_INT);
            $stmt->bindValue(':director', $director, PDO::PARAM_STR);
            $stmt->bindValue(':lead', $lead, PDO::PARAM_STR);
            $stmt->bindValue(':synopsis', $synopsis, PDO::PARAM_STR);
            $stmt->bindValue(':arrival', $arrival, PDO::PARAM_STR);
            $stmt->bindValue(':release', $release, $release ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':id', $dvd_id, PDO::PARAM_INT);
            
            $stmt->execute();
            $message = "情報を更新しました！";
 
        } catch (Exception $e) {
            $error = "更新エラー: " . $e->getMessage();
        }
    }
    // 更新後にIDを維持
    $id = $dvd_id;
}
 
// ---------------------------------------------------------
// 2. データ取得
// ---------------------------------------------------------
$dvd = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM dvd WHERE dvd_id = :id");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $dvd = $stmt->fetch();
} catch (Exception $e) {
    $error = "データ取得エラー: " . $e->getMessage();
}
 
// カテゴリ一覧
$categories = [];
try {
    $stmt = $pdo->query("SELECT * FROM category ORDER BY cat_id ASC");
    $categories = $stmt->fetchAll();
} catch (Exception $e) {}
 
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>DVD情報編集</title>
    <style>
        body { background-color: #f4f6f9; font-family: sans-serif; }
        .container { max-width: 700px; margin: 30px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        h1 { color: #0056b3; border-bottom: 2px solid #0056b3; padding-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: bold; margin-bottom: 8px; color: #333; }
        input[type="text"], input[type="date"], select, textarea { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 16px; }
        textarea { height: 120px; resize: vertical; }
        
        .btn-update { background-color: #007bff; color: white; padding: 15px; border: none; border-radius: 4px; font-size: 18px; cursor: pointer; width: 100%; font-weight: bold; }
        .btn-update:hover { background-color: #0056b3; }
        .btn-back { display:inline-block; margin-bottom:20px; text-decoration:none; color:#555; }
        
        .msg-success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .msg-error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <a href="staff_inquiry.php?mode=dvd_search" class="btn-back">← 検索画面に戻る</a>
        <h1>DVD情報の編集</h1>
 
        <?php if ($message): ?>
            <div class="msg-success"><?php echo htmlspecialchars($message, ENT_QUOTES); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="msg-error"><?php echo htmlspecialchars($error, ENT_QUOTES); ?></div>
        <?php endif; ?>
 
        <?php if ($dvd): ?>
            <form action="" method="post">
                <input type="hidden" name="dvd_id" value="<?php echo $dvd['dvd_id']; ?>">
                
                <div class="form-group">
                    <label>タイトル</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($dvd['title'], ENT_QUOTES); ?>" required>
                </div>
 
                <div class="form-group">
                    <label>カテゴリ</label>
                    <select name="cat_id">
                        <?php foreach($categories as $cat): ?>
                            <option value="<?php echo $cat['cat_id']; ?>" <?php echo ($dvd['cat_id'] == $cat['cat_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['cat_name'], ENT_QUOTES); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
 
                <div style="display: flex; gap: 20px;">
                    <div class="form-group" style="flex:1;">
                        <label>監督</label>
                        <input type="text" name="director" value="<?php echo htmlspecialchars($dvd['director'] ?? '', ENT_QUOTES); ?>">
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>主演</label>
                        <input type="text" name="lead_actor" value="<?php echo htmlspecialchars($dvd['lead_actor'] ?? '', ENT_QUOTES); ?>">
                    </div>
                </div>
 
                <div style="display: flex; gap: 20px;">
                    <div class="form-group" style="flex:1;">
                        <label>入荷日</label>
                        <input type="date" name="arrival_date" value="<?php echo $dvd['arrival_date']; ?>">
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>発売日</label>
                        <input type="date" name="release_date" value="<?php echo $dvd['release_date'] ?? ''; ?>">
                    </div>
                </div>
 
                <div class="form-group">
                    <label>あらすじ</label>
                    <textarea name="synopsis"><?php echo htmlspecialchars($dvd['synopsis'] ?? '', ENT_QUOTES); ?></textarea>
                </div>
 
                <button type="submit" name="update" class="btn-update">更新内容を保存</button>
            </form>
        <?php else: ?>
            <p>データが見つかりませんでした。</p>
        <?php endif; ?>
    </div>
</body>
</html>