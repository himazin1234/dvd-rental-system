<?php
// member_index.php
session_name('dvd_member');
session_start();
require_once 'db_connect.php';
 
// エラー表示
ini_set('display_errors', 1);
error_reporting(E_ALL);
 
// ---------------------------------------------------------
// 0. お気に入り登録・解除処理
// ---------------------------------------------------------
if (isset($_GET['toggle_fav']) && isset($_SESSION['member_id'])) {
    $target_dvd_id = (int)$_GET['toggle_fav'];
    $member_id = $_SESSION['member_id'];
    try {
        $stmt = $pdo->prepare("SELECT fav_id FROM favorite WHERE member_id = :mid AND dvd_id = :did");
        $stmt->execute([':mid' => $member_id, ':did' => $target_dvd_id]);
        if ($stmt->fetch()) {
            $del = $pdo->prepare("DELETE FROM favorite WHERE member_id = :mid AND dvd_id = :did");
            $del->execute([':mid' => $member_id, ':did' => $target_dvd_id]);
        } else {
            $ins = $pdo->prepare("INSERT INTO favorite (member_id, dvd_id) VALUES (:mid, :did)");
            $ins->execute([':mid' => $member_id, ':did' => $target_dvd_id]);
        }
        $redirect_url = 'member_index.php';
        header('Location: ' . $redirect_url);
        exit();
    } catch (Exception $e) {}
}
 
// ---------------------------------------------------------
// 1. ユーザー情報・カテゴリ一覧取得
// ---------------------------------------------------------
$current_points = 0;
$my_favs = [];
$categories = [];
 
try {
    if (isset($_SESSION['member_id'])) {
        $stmt_p = $pdo->prepare("SELECT p FROM member WHERE id = :id");
        $stmt_p->execute([':id' => $_SESSION['member_id']]);
        $row_p = $stmt_p->fetch();
        if ($row_p) $current_points = $row_p['p'];
 
        $stmt_f = $pdo->prepare("SELECT dvd_id FROM favorite WHERE member_id = :id");
        $stmt_f->execute([':id' => $_SESSION['member_id']]);
        $my_favs = $stmt_f->fetchAll(PDO::FETCH_COLUMN);
    }
    $categories = $pdo->query("SELECT * FROM category ORDER BY cat_id ASC")->fetchAll();
} catch (Exception $e) {}
 
// ---------------------------------------------------------
// 2. 人気ランキング取得 (TOP3)
// ---------------------------------------------------------
$ranking_data = [];
try {
    $sql_rank = "
        SELECT d.*, c.cat_name, COUNT(*) as rent_cnt,
        (SELECT COUNT(*) FROM rental r2 WHERE r2.dvd_id = d.dvd_id AND r2.return_date IS NULL) as renting_count,
        (SELECT AVG(rating) FROM review rv WHERE rv.dvd_id = d.dvd_id) as avg_rate
        FROM rental r
        JOIN dvd d ON r.dvd_id = d.dvd_id
        LEFT JOIN category c ON d.cat_id = c.cat_id
        WHERE r.rent_date >= DATE_SUB(CURDATE(), INTERVAL 100 YEAR)
        GROUP BY d.dvd_id
        ORDER BY rent_cnt DESC
        LIMIT 3
    ";
    $ranking_data = $pdo->query($sql_rank)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
 
// ---------------------------------------------------------
// 3. 検索・絞り込みロジック
// ---------------------------------------------------------
$keyword = isset($_GET['keyword']) ? $_GET['keyword'] : '';
$cat_id  = isset($_GET['cat_id']) ? (int)$_GET['cat_id'] : 0;
$results = [];
 
try {
    $base_sql = "
        SELECT d.*, c.cat_name,
        (SELECT COUNT(*) FROM rental r WHERE r.dvd_id = d.dvd_id AND r.return_date IS NULL) as renting_count,
        (SELECT AVG(rating) FROM review rv WHERE rv.dvd_id = d.dvd_id) as avg_rate
        FROM dvd d
        LEFT JOIN category c ON d.cat_id = c.cat_id
    ";
 
    if ($keyword !== '') {
        $sql = $base_sql . " WHERE d.title LIKE :kw OR d.synopsis LIKE :kw ORDER BY d.dvd_id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':kw', '%' . $keyword . '%', PDO::PARAM_STR);
        $stmt->execute();
        $results = $stmt->fetchAll();
 
    } else if ($cat_id > 0) {
        $sql = $base_sql . " WHERE d.cat_id = :cid ORDER BY d.dvd_id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':cid', $cat_id, PDO::PARAM_INT);
        $stmt->execute();
        $results = $stmt->fetchAll();
 
    } else {
        $sql = $base_sql . " ORDER BY d.dvd_id DESC LIMIT 10";
        $results = $pdo->query($sql)->fetchAll();
    }
} catch (Exception $e) {
    $error = "データ取得エラー: " . $e->getMessage();
}
 
function showStarCompact($rate) {
    if (!$rate) return '<span style="color:#ccc; font-size:0.8rem;">(未評価)</span>';
    return '<span style="color:#ff9800;">★' . round($rate, 1) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DVDレンタル | 会員検索</title>
    <style>
        body { font-family: "Helvetica Neue", Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; color: #333; }
        
        header {
            background-color: #ff9800; color: white; padding: 10px 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex; justify-content: space-between; align-items: center;
        }
        header h1 { margin: 0; font-size: 1.1rem; }
        
        .btn-login { background-color: white; color: #ff9800; text-decoration: none; padding: 8px 15px; border-radius: 4px; font-weight: bold; font-size: 0.9rem; }
        .btn-logout { background-color: #d84315; color: white; text-decoration: none; padding: 8px 15px; border-radius: 4px; font-weight: bold; font-size: 0.9rem; margin-left: 10px; }
 
        .container { max-width: 800px; margin: 0 auto; padding: 15px; }
 
        /* ランキング */
        .ranking-section { margin-bottom: 30px; border: 2px dashed #ff9800; padding: 15px; border-radius: 8px; background: #fff8e1; }
        .ranking-title { font-size: 1.2rem; font-weight: bold; color: #e65100; border-bottom: 2px solid #e65100; padding-bottom: 5px; margin-bottom: 15px; }
        .rank-card {
            background: #fff; padding: 15px; border-radius: 8px; margin-bottom: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 15px;
            border: 1px solid #eee; position: relative;
        }
        .rank-badge { width: 40px; height: 40px; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-weight: bold; color: white; font-size: 1.2rem; flex-shrink: 0; }
        .rank-1 { background: #ffd700; box-shadow: 0 0 5px #ffd700; }
        .rank-2 { background: #c0c0c0; }
        .rank-3 { background: #cd7f32; }
        
        /* カテゴリ検索 */
        .cat-filter { display: flex; gap: 10px; overflow-x: auto; padding-bottom: 10px; margin-bottom: 15px; white-space: nowrap; }
        .cat-tag {
            display: inline-block; padding: 8px 15px; border-radius: 20px; text-decoration: none;
            font-size: 0.9rem; border: 1px solid #ccc; background: white; color: #555; transition: 0.2s;
        }
        .cat-tag:hover { background: #eee; }
        .cat-tag.active { background: #333; color: white; border-color: #333; }
 
        /* 検索ボックス */
        .search-box { background: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); text-align: center; }
        .search-box input[type="text"] { width: 70%; padding: 10px; font-size: 16px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .search-box input[type="submit"] { width: 25%; padding: 10px; font-size: 16px; background-color: #ff9800; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        
        /* DVDカード */
        .dvd-list { display: flex; flex-direction: column; gap: 15px; }
        .dvd-card { background: white; border-radius: 8px; padding: 15px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-left: 5px solid #ff9800; position: relative; }
        
        .dvd-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 5px; gap:10px; padding-right: 40px; }
        .title-group { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .dvd-title { font-size: 1.1rem; font-weight: bold; color: #333; margin: 0; }
        
        .status-badge { font-size: 0.8rem; padding: 3px 8px; border-radius: 4px; color: white; font-weight: bold; white-space: nowrap; }
        .status-ok { background-color: #28a745; }
        .status-ng { background-color: #dc3545; }
        .dvd-cat { font-size: 0.8rem; background: #eee; padding: 2px 6px; border-radius: 4px; color: #555; white-space: nowrap; }
        .dvd-info { font-size: 0.85rem; color: #777; margin-bottom: 10px; }
 
        /* ▼▼ 追加：あらすじ用のスタイル ▼▼ */
        .dvd-synopsis {
            font-size: 0.9rem; color: #444; background: #fafafa; padding: 10px; 
            border-radius: 4px; margin-bottom: 10px; line-height: 1.4;
        }
 
        /* お気に入り・レビューボタン */
        .fav-btn { text-decoration: none; position: absolute; top: 15px; right: 15px; line-height: 1; transition: transform 0.2s; display: inline-block; }
        .fav-btn:hover { transform: scale(1.2); }
        .fav-on { color: #e91e63; font-size: 1.8rem; }
        .fav-off { color: #ccc; font-size: 1.5rem; }
 
        .btn-review {
            display: inline-block; background: #03a9f4; color: white; text-decoration: none;
            padding: 8px 12px; border-radius: 4px; font-size: 0.9rem; font-weight: bold; margin-right: 10px;
        }
        .btn-review:hover { background: #0288d1; }
    </style>
</head>
 <body>
    <header>
        <h1>DVD会員検索</h1>
        <div>
            <?php if (isset($_SESSION['member_id'])): ?>
                <span style="font-size:0.8rem; margin-right:10px;">
                    ようこそ <?php echo htmlspecialchars($_SESSION['member_name'], ENT_QUOTES); ?> さん
                    (<strong><?php echo number_format($current_points); ?></strong> pt)
                </span>
                <a href="member_mypage.php" class="btn-login" style="margin-right:5px;">マイページ</a>
                <a href="member_logout.php" class="btn-logout">ログアウト</a>
            <?php else: ?>
                <a href="member_login.php" class="btn-login">会員ログイン</a>
            <?php endif; ?>
        </div>
    </header>
    <div class="container">
        
        <?php if (!empty($ranking_data)): ?>
            <div class="ranking-section">
                <h2 class="ranking-title">先月の人気ランキング TOP3</h2>
                <?php $rank = 1; foreach ($ranking_data as $row): ?>
                    <?php
                        $is_rented = ($row['renting_count'] > 0);
                        $rank_class = ($rank == 1) ? 'rank-1' : (($rank == 2) ? 'rank-2' : 'rank-3');
                    ?>
                    <div class="rank-card">
                        <div class="rank-badge <?php echo $rank_class; ?>"><?php echo $rank; ?></div>
                        <div style="flex-grow:1;">
                            <div class="title-group">
                                <strong style="font-size:1.1em;"><?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?></strong>
                                <?php echo showStarCompact($row['avg_rate']); ?>
                            </div>
                            <div style="font-size:0.85em; color:#666;">
                                月間貸出: <?php echo $row['rent_cnt']; ?>回
                            </div>
                        </div>
                        <a href="member_review.php?id=<?php echo $row['dvd_id']; ?>" class="btn-review">詳細・口コミ</a>
                    </div>
                <?php $rank++; endforeach; ?>
            </div>
        <?php endif; ?>
 
        <div class="cat-filter">
            <a href="member_index.php" class="cat-tag <?php echo ($cat_id == 0 && $keyword == '') ? 'active' : ''; ?>">すべて</a>
            <?php foreach($categories as $c): ?>
                <a href="?cat_id=<?php echo $c['cat_id']; ?>" class="cat-tag <?php echo ($cat_id == $c['cat_id']) ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($c['cat_name'], ENT_QUOTES); ?>
                </a>
            <?php endforeach; ?>
        </div>
 
        <div class="search-box">
            <form action="" method="get">
                <input type="text" name="keyword" placeholder="作品名、キーワード..." value="<?php echo htmlspecialchars($keyword, ENT_QUOTES); ?>">
                <input type="submit" value="検索">
            </form>
        </div>
 
        <h3 style="border-bottom:2px solid #ddd; padding-bottom:5px; margin-bottom:15px; font-size:1rem;">
            <?php
                if ($keyword !== '') echo "「{$keyword}」の検索結果";
                elseif ($cat_id > 0) echo "カテゴリ絞り込み結果";
                else echo "新着・おすすめ作品";
            ?>
        </h3>
 
        <div class="dvd-list">
            <?php if (empty($results)): ?>
                <p style="text-align:center; color:#777;">作品が見つかりません。</p>
            <?php else: ?>
                <?php foreach($results as $row): ?>
                    <?php
                        $is_rented = ($row['renting_count'] > 0);
                        $is_fav = in_array($row['dvd_id'], $my_favs);
                    ?>
                    <div class="dvd-card">
                        
                        <?php if (isset($_SESSION['member_id'])): ?>
                            <a href="?toggle_fav=<?php echo $row['dvd_id']; ?>" class="fav-btn <?php echo $is_fav ? 'fav-on' : 'fav-off'; ?>">
                                <?php echo $is_fav ? '&#9829;' : '&#9825;'; ?>
                            </a>
                        <?php endif; ?>
 
                        <div class="dvd-header">
                            <div class="title-group">
                                <?php if ($is_rented): ?>
                                    <span class="status-badge status-ng">× 貸出中</span>
                                <?php else: ?>
                                    <span class="status-badge status-ok">○ 貸出可</span>
                                <?php endif; ?>
                                <h2 class="dvd-title"><?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?></h2>
                            </div>
                            <span class="dvd-cat"><?php echo htmlspecialchars($row['cat_name'] ?? 'その他', ENT_QUOTES); ?></span>
                        </div>
                        
                        <div class="dvd-info">
                            <?php echo showStarCompact($row['avg_rate']); ?> /
                            監督: <?php echo htmlspecialchars($row['director'] ?? '-', ENT_QUOTES); ?> /
                            主演: <?php echo htmlspecialchars($row['lead_actor'] ?? '-', ENT_QUOTES); ?>
                        </div>
 
                        <?php if (!empty($row['synopsis'])): ?>
                            <div class="dvd-synopsis">
                                <?php echo nl2br(htmlspecialchars($row['synopsis'], ENT_QUOTES)); ?>
                            </div>
                        <?php endif; ?>
 
                        <div style="margin-top:10px;">
                            <a href="member_review.php?id=<?php echo $row['dvd_id']; ?>" class="btn-review">詳細・口コミ</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>