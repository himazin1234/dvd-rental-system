<?php
// member_review.php
session_name('dvd_member');
session_start();
require_once 'db_connect.php';
 
// ログインしてない場合はログイン画面へ
if (!isset($_SESSION['member_id'])) {
    header('Location: member_login.php');
    exit();
}
 
$dvd_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$member_id = $_SESSION['member_id'];
$message = '';
$error = '';
 
// ---------------------------------------------------------
// 1. 投稿・更新処理
// ---------------------------------------------------------
if (isset($_POST['submit_review'])) {
    $rating = (int)$_POST['rating'];
    $comment = $_POST['comment'];
 
    if ($comment === '') {
        $error = "コメントを入力してください。";
    } else {
        try {
            // REPLACE INTO を使うと、「あれば更新、なければ新規登録」を自動でやってくれます
            $sql = "REPLACE INTO review (member_id, dvd_id, rating, comment, created_at)
                    VALUES (:mid, :did, :rate, :cmt, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':mid' => $member_id,
                ':did' => $dvd_id,
                ':rate' => $rating,
                ':cmt' => $comment
            ]);
            $message = "レビューを保存しました！";
        } catch (Exception $e) {
            $error = "エラー: " . $e->getMessage();
        }
    }
}
 
// ---------------------------------------------------------
// 2. 自分の過去のレビューを取得 (編集用)
// ---------------------------------------------------------
$my_review = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM review WHERE member_id = :mid AND dvd_id = :did");
    $stmt->execute([':mid' => $member_id, ':did' => $dvd_id]);
    $my_review = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
 
// フォームの初期値を設定 (投稿済みならその内容、未投稿ならデフォルト)
$form_rating = $my_review ? $my_review['rating'] : 3;
$form_comment = $my_review ? $my_review['comment'] : '';
$btn_text = $my_review ? "レビューを更新する" : "レビューを投稿する";
 
 
// ---------------------------------------------------------
// 3. DVD情報と平均点を取得
// ---------------------------------------------------------
$dvd = null;
$avg_rate = 0;
try {
    $stmt = $pdo->prepare("SELECT * FROM dvd WHERE dvd_id = :id");
    $stmt->execute([':id' => $dvd_id]);
    $dvd = $stmt->fetch();
 
    if (!$dvd) die("DVDが見つかりません。");
 
    $stmt = $pdo->prepare("SELECT AVG(rating) FROM review WHERE dvd_id = :id");
    $stmt->execute([':id' => $dvd_id]);
    $avg_rate = round($stmt->fetchColumn(), 1);
 
} catch (Exception $e) {
    die("データ取得エラー");
}
 
// ---------------------------------------------------------
// 4. みんなのレビュー一覧を取得
// ---------------------------------------------------------
$reviews = [];
try {
    // 名前(m.name)は取得しない、または取得しても表示に使わない
    $sql_rev = "SELECT * FROM review WHERE dvd_id = :id ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql_rev);
    $stmt->execute([':id' => $dvd_id]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
 
function showStar($rating) {
    $star = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
    return "<span style='color:#ff9800; font-size:1.2em;'>{$star}</span>";
}
?>
 
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($dvd['title'], ENT_QUOTES); ?> のレビュー</title>
    <style>
        body { font-family: sans-serif; background: #f4f6f9; padding: 20px; color: #333; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .back-link { display: inline-block; margin-bottom: 15px; text-decoration: none; color: #666; }
        
        h1 { margin-top: 0; color: #333; border-bottom: 2px solid #ff9800; padding-bottom: 10px; }
        .avg-score { font-size: 1.5rem; font-weight: bold; color: #e65100; margin-bottom: 20px; }
 
        .post-form { background: #fff8e1; padding: 20px; border-radius: 8px; border: 1px dashed #ff9800; margin-bottom: 30px; }
        textarea { width: 100%; height: 80px; margin-top: 10px; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;}
        select { padding: 8px; font-size: 1rem; }
        .btn-submit { background: #ff9800; color: white; border: none; padding: 10px 20px; font-weight: bold; cursor: pointer; border-radius: 4px; margin-top: 10px; }
        .btn-submit:hover { background: #e65100; }
 
        .review-item { border-bottom: 1px solid #eee; padding: 15px 0; }
        .review-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px; }
        .reviewer-name { font-weight: bold; color: #555; }
        .review-date { font-size: 0.85rem; color: #999; }
        .review-body { line-height: 1.5; white-space: pre-wrap; }
        
        .msg-success { background: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; border-radius: 4px; }
        
        /* 自分のレビューを目立たせる */
        .my-review-bg { background-color: #e3f2fd; padding: 15px; border-radius: 5px; border: 1px solid #90caf9; }
    </style>
</head>
<body>
    <div class="container">
        <a href="member_index.php" class="back-link">← 検索一覧に戻る</a>
 
        <h1><?php echo htmlspecialchars($dvd['title'], ENT_QUOTES); ?></h1>
        
        <div class="avg-score">
            みんなの評価: <?php echo showStar(round($avg_rate)); ?> <?php echo $avg_rate; ?>点
            <span style="font-size:0.6em; color:#666; font-weight:normal;">(<?php echo count($reviews); ?>件の口コミ)</span>
        </div>
 
        <?php if ($message): ?>
            <div class="msg-success"><?php echo htmlspecialchars($message, ENT_QUOTES); ?></div>
        <?php endif; ?>
 
        <div class="post-form">
            <h3><?php echo $my_review ? "あなたの感想を編集する" : "あなたの感想を投稿する"; ?></h3>
            <form action="" method="post">
                <label>評価:</label>
                <select name="rating">
                    <option value="5" <?php if($form_rating==5) echo 'selected'; ?>>★★★★★ (最高！)</option>
                    <option value="4" <?php if($form_rating==4) echo 'selected'; ?>>★★★★ (面白い)</option>
                    <option value="3" <?php if($form_rating==3) echo 'selected'; ?>>★★★ (普通)</option>
                    <option value="2" <?php if($form_rating==2) echo 'selected'; ?>>★★ (いまいち)</option>
                    <option value="1" <?php if($form_rating==1) echo 'selected'; ?>>★ (面白くない)</option>
                </select>
                <textarea name="comment" placeholder="感想を入力してください..." required><?php echo htmlspecialchars($form_comment, ENT_QUOTES); ?></textarea>
                
                <button type="submit" name="submit_review" class="btn-submit"><?php echo $btn_text; ?></button>
            </form>
        </div>
 
        <h3>みんなのレビュー</h3>
        <?php if (count($reviews) == 0): ?>
            <p>まだレビューはありません。一番乗りで投稿しよう！</p>
        <?php else: ?>
            <?php foreach($reviews as $r): ?>
                <?php
                    // 自分の投稿かどうか判定
                    $is_mine = ($r['member_id'] == $member_id);
                    $display_name = $is_mine ? "あなた" : "匿名会員";
                    $bg_class = $is_mine ? "my-review-bg" : "";
                ?>
                <div class="review-item <?php echo $bg_class; ?>">
                    <div class="review-header">
                        <div>
                            <span class="reviewer-name"><?php echo $display_name; ?></span> さん
                            <?php echo showStar($r['rating']); ?>
                        </div>
                        <span class="review-date"><?php echo date('Y/m/d H:i', strtotime($r['created_at'])); ?></span>
                    </div>
                    <div class="review-body"><?php echo nl2br(htmlspecialchars($r['comment'], ENT_QUOTES)); ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>