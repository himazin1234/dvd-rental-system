<?php
// staff_management.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';
 
// ログインチェック
if (!isset($_SESSION['staff_id'])) {
    header('Location: staff_login.php');
    exit();
}
 
// モード判定（デフォルトはカテゴリ一覧）
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'category';
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$results = [];
 
// ---------------------------------------------------------
// (1) カテゴリ一覧を表示
// ---------------------------------------------------------
if ($mode === 'category') {
    try {
        $sql = "SELECT * FROM category ORDER BY cat_id ASC";
        $stmt = $pdo->query($sql);
        $results = $stmt->fetchAll();
    } catch (Exception $e) {
        $results = [];
    }
}
 
// ---------------------------------------------------------
// (2) 会員の一覧を表示
// ---------------------------------------------------------
if ($mode === 'member_list') {
    $sql = "SELECT * FROM member ORDER BY id ASC";
    $stmt = $pdo->query($sql);
    $results = $stmt->fetchAll();
}
 
// ---------------------------------------------------------
// (3) DVD検索（カテゴリ名結合・あらすじ取得）
// ---------------------------------------------------------
if ($mode === 'dvd_search') {
    $keyword = isset($_GET['keyword']) ? $_GET['keyword'] : '';
    
    // DVDテーブルとカテゴリテーブルを結合して、カテゴリ名(cat_name)を取ってくるSQL
    $base_sql = "
        SELECT d.*, c.cat_name
        FROM dvd d
        LEFT JOIN category c ON d.cat_id = c.cat_id
    ";
 
    if ($keyword !== '') {
        if ($keyword === '*') {
            // 全件表示
            $sql = $base_sql . " ORDER BY d.dvd_id ASC";
            $stmt = $pdo->query($sql);
        } else {
            // タイトルで部分一致検索
            $sql = $base_sql . " WHERE d.title LIKE :kw ORDER BY d.dvd_id ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':kw', '%' . $keyword . '%', PDO::PARAM_STR);
            $stmt->execute();
        }
        $results = $stmt->fetchAll();
    }
}
 
// ---------------------------------------------------------
// (4) 貸出中の一覧
// ---------------------------------------------------------
if ($mode === 'renting_list') {
    $sql = "
        SELECT d.title, m.name, m.tel, r.rent_date, r.due_date
        FROM rental r
        JOIN dvd d ON r.dvd_id = d.dvd_id
        JOIN sales s ON r.sales_id = s.sales_id
        JOIN member m ON s.member_id = m.id
        WHERE r.return_date IS NULL
        ORDER BY r.due_date ASC
    ";
    $stmt = $pdo->query($sql);
    $results = $stmt->fetchAll();
}
 
// ---------------------------------------------------------
// (5) 貸出ランキング
// ---------------------------------------------------------
if ($mode === 'ranking_rent') {
    $sql = "
        SELECT d.title, COUNT(*) as cnt
        FROM rental r
        JOIN dvd d ON r.dvd_id = d.dvd_id
        WHERE YEAR(r.rent_date) = :year
        GROUP BY r.dvd_id
        ORDER BY cnt DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':year', $year, PDO::PARAM_INT);
    $stmt->execute();
    $results = $stmt->fetchAll();
}
 
// ---------------------------------------------------------
// (6) 売上ランキング
// ---------------------------------------------------------
if ($mode === 'ranking_sales') {
    $sql = "
        SELECT m.name, SUM(s.amount) as total
        FROM sales s
        JOIN member m ON s.member_id = m.id
        WHERE YEAR(s.sales_date) = :year
        GROUP BY s.member_id
        ORDER BY total DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':year', $year, PDO::PARAM_INT);
    $stmt->execute();
    $results = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>管理・統計レポート</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .nav-tabs { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #ddd; padding-bottom: 10px; }
        .nav-tabs a { text-decoration: none; padding: 10px 15px; background-color: #f8f9fa; border: 1px solid #ddd; border-radius: 4px; color: #555; font-size: 0.9em; }
        .nav-tabs a.active { background-color: #0056b3; color: #fff; border-color: #0056b3; }
        .nav-tabs a:hover { background-color: #e2e6ea; }
        
        /* あらすじ用のスタイル */
        .synopsis-cell {
            font-size: 0.85em;
            color: #555;
            max-width: 300px;
            white-space: normal;
        }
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
 
    <div class="container" style="display:block; max-width: 1200px;">
        <h1>管理・統計レポート</h1>
        <a href="staff_index.php">メニューに戻る</a>
        <br><br>
 
        <div class="nav-tabs">
            <a href="?mode=category" class="<?php echo $mode=='category'?'active':''; ?>">(1) カテゴリ一覧</a>
            <a href="?mode=member_list" class="<?php echo $mode=='member_list'?'active':''; ?>">(2) 会員一覧</a>
            <a href="?mode=dvd_search" class="<?php echo $mode=='dvd_search'?'active':''; ?>">(3) DVD検索</a>
            <a href="?mode=renting_list" class="<?php echo $mode=='renting_list'?'active':''; ?>">(4) 貸出中一覧</a>
            <a href="?mode=ranking_rent" class="<?php echo $mode=='ranking_rent'?'active':''; ?>">(5) 貸出ランキング</a>
            <a href="?mode=ranking_sales" class="<?php echo $mode=='ranking_sales'?'active':''; ?>">(6) 売上ランキング</a>
        </div>
                <div class="box">
            
            <?php if ($mode === 'category'): ?>
                <h3>カテゴリマスタ一覧</h3>
                <?php if(empty($results)): ?>
                    <p>カテゴリが登録されていません。</p>
                <?php else: ?>
                    <table>
                        <tr><th>ID</th><th>カテゴリ名</th></tr>
                        <?php foreach($results as $row): ?>
                            <tr>
                                <td><?php echo $row['cat_id']; ?></td>
                                <td><?php echo htmlspecialchars($row['cat_name'], ENT_QUOTES); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            <?php endif; ?>
 
            <?php if ($mode === 'member_list'): ?>
                <h3>全会員一覧</h3>
                <table>
                    <tr><th>ID</th><th>氏名</th><th>電話番号</th><th>ポイント</th></tr>
                    <?php foreach($results as $row): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['name'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['tel'], ENT_QUOTES); ?></td>
                            <td><?php echo $row['p']; ?> pt</td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
 
            <?php if ($mode === 'dvd_search'): ?>
                <h3>DVDタイトル検索</h3>
                <p>※「*」を入力すると全件表示します</p>
                <form action="" method="get">
                    <input type="hidden" name="mode" value="dvd_search">
                    <input type="text" name="keyword" placeholder="タイトルを入力..." value="<?php echo isset($_GET['keyword']) ? htmlspecialchars($_GET['keyword'], ENT_QUOTES) : ''; ?>">
                    <input type="submit" value="表示">
                </form>
                <hr>
                <?php if (isset($_GET['keyword'])): ?>
                    <?php if (empty($results)): ?>
                        <p>該当するDVDは見つかりませんでした。</p>
                    <?php else: ?>
                        <table>
                            <tr>
                                <th>ID</th>
                                <th>タイトル</th>
                                <th>カテゴリ</th>
                                <th>あらすじ</th>
                                <th>入荷/発売日</th>
                            </tr>
                            <?php foreach($results as $row): ?>
                                <tr>
                                    <td><?php echo $row['dvd_id']; ?></td>
                                    <td style="font-weight:bold;"><?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?></td>
                                    <td><?php echo htmlspecialchars($row['cat_name'] ?? '(未設定)', ENT_QUOTES); ?></td>
                                    <td class="synopsis-cell">
                                        <?php echo nl2br(htmlspecialchars($row['synopsis'] ?? '', ENT_QUOTES)); ?>
                                    </td>
                                    <td>
                                      <?php echo htmlspecialchars($row['release_date'] ?? $row['arrival_date'] ?? '-', ENT_QUOTES); ?>
                                    </td>
                                    <td>
                                    <a href="staff_dvd_edit.php?id=<?php echo $row['dvd_id']; ?>" style="background:#007bff; color:fff; padding:5px 10px; text-decoration:none; border-radius:4px; font-size:0.8em; color:white;">編集</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
 
            <?php if ($mode === 'renting_list'): ?>
                <h3>現在貸出中のリスト</h3>
                <table>
                    <tr><th>タイトル</th><th>会員名</th><th>電話番号</th><th>貸出日</th><th>返却期限</th></tr>
                    <?php foreach($results as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['name'], ENT_QUOTES); ?></td>
                            <td><?php echo htmlspecialchars($row['tel'], ENT_QUOTES); ?></td>
                            <td><?php echo $row['rent_date']; ?></td>
                            <td style="color:red;"><?php echo $row['due_date']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
 
            <?php if ($mode === 'ranking_rent'): ?>
                <h3>DVD貸出回数ランキング</h3>
                <form action="" method="get">
                    <input type="hidden" name="mode" value="ranking_rent">
                    <label>対象年:</label>
                    <input type="number" name="year" value="<?php echo $year; ?>" style="width:80px;"> 年
                    <input type="submit" value="集計">
                </form>
                <hr>
                <table>
                    <tr><th>順位</th><th>タイトル</th><th>貸出回数</th></tr>
                    <?php $i=1; foreach($results as $row): ?>
                        <tr>
                            <td><?php echo $i++; ?>位</td>
                            <td><?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?></td>
                            <td><strong><?php echo $row['cnt']; ?></strong> 回</td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
 
            <?php if ($mode === 'ranking_sales'): ?>
                <h3>会員別 売上ランキング</h3>
                <form action="" method="get">
                    <input type="hidden" name="mode" value="ranking_sales">
                    <label>対象年:</label>
                    <input type="number" name="year" value="<?php echo $year; ?>" style="width:80px;"> 年
                    <input type="submit" value="集計">
                </form>
                <hr>
                <table>
                    <tr><th>順位</th><th>会員名</th><th>合計利用額</th></tr>
                    <?php $i=1; foreach($results as $row): ?>
                        <tr>
                            <td><?php echo $i++; ?>位</td>
                            <td><?php echo htmlspecialchars($row['name'], ENT_QUOTES); ?></td>
                            <td><strong>\<?php echo number_format($row['total']); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
 
        </div>
    </div>
</body>
</html>