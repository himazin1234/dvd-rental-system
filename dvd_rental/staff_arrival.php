<?php
// staff_arrival.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';
 
// ログインチェック
if (!isset($_SESSION['staff_id'])) {
    header('Location: staff_login.php');
    exit();
}
 
$message = '';
$error = '';
 
// ---------------------------------------------------------
// 1. 登録処理
// ---------------------------------------------------------
if (isset($_POST['submit'])) {
    $title    = $_POST['title'];
    $cat_id   = $_POST['cat_id'];
    $director = $_POST['director'];
    $lead     = $_POST['lead'];
    $amount   = (int)$_POST['amount'];
 
    if ($title === '') {
        $error = "タイトルを入力してください。";
    } else {
        try {
            $sql = "INSERT INTO dvd (title, cat_id, director, lead_actor, arrival_date, synopsis)
                    VALUES (:title, :cat_id, :director, :lead, CURDATE(), :synopsis)";
            
            $stmt = $pdo->prepare($sql);
 
            for ($i = 0; $i < $amount; $i++) {
                $stmt->bindValue(':title', $title, PDO::PARAM_STR);
                $stmt->bindValue(':cat_id', $cat_id, PDO::PARAM_INT);
                $stmt->bindValue(':director', $director, PDO::PARAM_STR);
                $stmt->bindValue(':lead', $lead, PDO::PARAM_STR);
                $stmt->bindValue(':synopsis', '（あらすじは未登録です）', PDO::PARAM_STR);
                $stmt->execute();
            }
 
            $message = "「{$title}」を {$amount} 本 入荷登録しました！";
 
        } catch (Exception $e) {
            $error = "エラーが発生しました: " . $e->getMessage();
        }
    }
}
 
// ---------------------------------------------------------
// 2. カテゴリ一覧を取得
// ---------------------------------------------------------
$categories = [];
try {
    $stmt = $pdo->query("SELECT * FROM category ORDER BY cat_id ASC");
    $categories = $stmt->fetchAll();
} catch (Exception $e) {
    $error = "カテゴリエラー: " . $e->getMessage();
}
 
// ---------------------------------------------------------
// 3. 最近入荷したリストを取得
// ---------------------------------------------------------
$recent_dvds = [];
try {
    $sql_recent = "
        SELECT d.*, c.cat_name
        FROM dvd d
        LEFT JOIN category c ON d.cat_id = c.cat_id
        ORDER BY d.dvd_id DESC LIMIT 5
    ";
    $recent_dvds = $pdo->query($sql_recent)->fetchAll();
} catch (Exception $e) {}
 
?>
 
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>商品入荷 | DVD管理</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { background-color: #f4f6f9; font-family: sans-serif; }
        
        /* コンテナの幅を800pxに広げて、窮屈さを解消しました */
        .container {
            max-width: 800px;
            margin: 30px auto;
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
 
        h1 { color: #0056b3; border-bottom: 2px solid #0056b3; padding-bottom: 10px; margin-bottom: 20px; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: bold; margin-bottom: 8px; color: #333; }
        
        /* 入力欄のデザイン */
        input[type="text"], select, input[type="number"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 16px;
        }
        
        /* 登録ボタン */
        .btn-submit {
            background-color: #28a745;
            color: white;
            padding: 15px;
            border: none;
            border-radius: 4px;
            font-size: 18px;
            cursor: pointer;
            width: 100%;
            font-weight: bold;
            margin-top: 10px;
        }
        .btn-submit:hover { background-color: #218838; }
        
        /* メッセージ表示 */
        .msg-success { background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #c3e6cb; }
        .msg-error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #f5c6cb; }
 
        /* リスト部分のデザイン */
        .list-section {
            margin-top: 50px;
            border-top: 2px dashed #ccc; /* 区切り線 */
            padding-top: 20px;
        }
        
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border-bottom: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #f1f1f1; color: #333; white-space: nowrap; }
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
        <h1>商品入荷 (新規登録)</h1>
        <a href="staff_index.php">メニューに戻る</a>
        <br><br>
 
        <?php if ($message): ?>
            <div class="msg-success"><?php echo htmlspecialchars($message, ENT_QUOTES); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="msg-error"><?php echo htmlspecialchars($error, ENT_QUOTES); ?></div>
        <?php endif; ?>
 
        <form action="" method="post">
            <div class="form-group">
                <label>作品タイトル</label>
                <input type="text" name="title" placeholder="例: タイタニック" required>
            </div>
 
            <div class="form-group">
                <label>カテゴリ</label>
                <select name="cat_id">
                    <?php foreach($categories as $cat): ?>
                        <option value="<?php echo $cat['cat_id']; ?>">
                            <?php echo htmlspecialchars($cat['cat_name'], ENT_QUOTES); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
 
            <div class="form-group">
                <label>監督</label>
                <input type="text" name="director" placeholder="例: ジェームズ・キャメロン">
            </div>
 
            <div class="form-group">
                <label>主演</label>
                <input type="text" name="lead" placeholder="例: レオナルド・ディカプリオ">
            </div>
 
            <div class="form-group">
                <label>入荷数 (同じ商品を何本追加しますか？)</label>
                <input type="number" name="amount" value="1" min="1" max="100">
            </div>
 
            <button type="submit" name="submit" class="btn-submit">登録実行</button>
        </form>
 
        <div class="list-section">
            <h3>最近入荷した商品 (直近5件)</h3>
            <table>
                <tr><th>ID</th><th>タイトル</th><th>カテゴリ</th><th>入荷日</th></tr>
                <?php foreach($recent_dvds as $row): ?>
                    <tr>
                        <td><?php echo $row['dvd_id']; ?></td>
                        <td><?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?></td>
                        <td><?php echo htmlspecialchars($row['cat_name'] ?? '-', ENT_QUOTES); ?></td>
                        <td><?php echo $row['arrival_date']; ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</body>
</html>