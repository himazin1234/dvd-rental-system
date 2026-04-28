<?php
// staff_inquiry.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';
 
// ログインチェック
if (!isset($_SESSION['staff_id'])) {
    header('Location: staff_login.php');
    exit();
}
 
// モード判定
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'member_search';
$keyword = isset($_GET['keyword']) ? $_GET['keyword'] : '';
$detail_id = isset($_GET['id']) ? $_GET['id'] : 0; // 詳細表示用ID
 
$results = [];
$member_detail = null;     // 会員詳細: 基本情報
$member_renting = [];      // 会員詳細: 貸出中リスト
$member_history = [];      // 会員詳細: 履歴リスト
$risk_members = [];
 
// =========================================================
// [1] 会員検索モード
// =========================================================
if ($mode === 'member_search') {
    if ($keyword !== '') {
        $sql = "SELECT * FROM member
                WHERE id = :id OR name LIKE :kw OR tel LIKE :kw
                ORDER BY id ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id', $keyword, PDO::PARAM_INT);
        $stmt->bindValue(':kw', '%' . $keyword . '%', PDO::PARAM_STR);
        $stmt->execute();
        $results = $stmt->fetchAll();
    }
}
 
// =========================================================
// [1-2] 会員詳細モード (NEW!)
// =========================================================
if ($mode === 'member_detail' && $detail_id) {
    try {
        // A. 基本情報
        $stmt = $pdo->prepare("SELECT * FROM member WHERE id = :id");
        $stmt->bindValue(':id', $detail_id, PDO::PARAM_INT);
        $stmt->execute();
        $member_detail = $stmt->fetch();
 
        // B. 現在貸出中のリスト
        $sql_renting = "
            SELECT r.*, d.title, d.dvd_id
            FROM rental r
            JOIN dvd d ON r.dvd_id = d.dvd_id
            JOIN sales s ON r.sales_id = s.sales_id
            WHERE s.member_id = :id AND r.return_date IS NULL
            ORDER BY r.due_date ASC
        ";
        $stmt = $pdo->prepare($sql_renting);
        $stmt->bindValue(':id', $detail_id, PDO::PARAM_INT);
        $stmt->execute();
        $member_renting = $stmt->fetchAll();
 
        // C. 過去の履歴（最新10件）
        $sql_history = "
            SELECT r.*, d.title
            FROM rental r
            JOIN dvd d ON r.dvd_id = d.dvd_id
            JOIN sales s ON r.sales_id = s.sales_id
            WHERE s.member_id = :id AND r.return_date IS NOT NULL
            ORDER BY r.rent_date DESC LIMIT 10
        ";
        $stmt = $pdo->prepare($sql_history);
        $stmt->bindValue(':id', $detail_id, PDO::PARAM_INT);
        $stmt->execute();
        $member_history = $stmt->fetchAll();
 
    } catch (Exception $e) {
        $error = "詳細取得エラー: " . $e->getMessage();
    }
}
 
// =========================================================
// [2] 在庫検索モード (借りている人の名前も取得!)
// =========================================================
if ($mode === 'dvd_search') {
    if ($keyword !== '') {
        // サブクエリで「現在借りている人の名前」も取ってくる
        $sql = "
            SELECT d.*, c.cat_name,
            (SELECT COUNT(*) FROM rental r WHERE r.dvd_id = d.dvd_id AND r.return_date IS NULL) as is_rented,
            (
                SELECT m.name
                FROM rental r
                JOIN sales s ON r.sales_id = s.sales_id
                JOIN member m ON s.member_id = m.id
                WHERE r.dvd_id = d.dvd_id AND r.return_date IS NULL
                LIMIT 1
            ) as borrower_name
            FROM dvd d
            LEFT JOIN category c ON d.cat_id = c.cat_id
            WHERE d.title LIKE :kw OR d.dvd_id = :id
            ORDER BY d.dvd_id ASC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':kw', '%' . $keyword . '%', PDO::PARAM_STR);
        $stmt->bindValue(':id', $keyword, PDO::PARAM_INT);
        $stmt->execute();
        $results = $stmt->fetchAll();
    }
}
 
// =========================================================
// [3] 要注意リスト
// =========================================================
if ($mode === 'risk_list') {
    // 延滞過多
    $sql_delay = "
        SELECT m.id, m.name, m.tel,
        MAX(DATEDIFF(r.return_date, r.due_date)) as max_delay,
        SUM(DATEDIFF(r.return_date, r.due_date)) as total_delay
        FROM rental r
        JOIN sales s ON r.sales_id = s.sales_id
        JOIN member m ON s.member_id = m.id
        WHERE r.return_date IS NOT NULL
          AND r.return_date > r.due_date
          AND r.due_date >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
        GROUP BY m.id
        HAVING max_delay > 7 OR total_delay > 14
    ";
    try {
        $stmt = $pdo->query($sql_delay);
        $delay_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($delay_users as $u) {
            $risk_members[$u['id']] = ['id'=>$u['id'], 'name'=>$u['name'], 'tel'=>$u['tel'], 'reasons'=>[]];
            if ($u['max_delay'] > 7) $risk_members[$u['id']]['reasons'][] = "一括延滞:{$u['max_delay']}日";
            if ($u['total_delay'] > 14) $risk_members[$u['id']]['reasons'][] = "累積延滞:{$u['total_delay']}日";
        }
    } catch (Exception $e) {}
 
    // 失効過多
    try {
        $sql_churn = "
            SELECT name, birthday, COUNT(*) as cnt, GROUP_CONCAT(id) as ids, GROUP_CONCAT(tel) as tels
            FROM member
            WHERE join_date >= DATE_SUB(CURDATE(), INTERVAL 5 YEAR)
            GROUP BY name, birthday
            HAVING cnt >= 3
        ";
        $stmt = $pdo->query($sql_churn);
        $churn_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($churn_users as $u) {
            $ids = explode(',', $u['ids']);
            $latest_id = max($ids);
            $tel = explode(',', $u['tels'])[0];
            if (!isset($risk_members[$latest_id])) {
                $risk_members[$latest_id] = ['id'=>$latest_id, 'name'=>$u['name'], 'tel'=>$tel, 'reasons'=>[]];
            }
            $risk_members[$latest_id]['reasons'][] = "入会繰り返し:{$u['cnt']}回";
            $risk_members[$latest_id]['note'] = "ID履歴:" . $u['ids'];
        }
    } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>照会・調査システム</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { background-color: #f4f6f9; font-family: "Helvetica Neue", Arial, sans-serif; }
        
        /* 共通スタイル */
        .nav-tabs { display: flex; border-bottom: 2px solid #0056b3; margin-bottom: 0; padding-left: 10px; }
        .nav-tabs a {
            text-decoration: none; padding: 12px 25px;
            background: #e9ecef; color: #555; font-weight: bold;
            border-radius: 8px 8px 0 0; margin-right: 5px; transition: all 0.3s;
        }
        .nav-tabs a:hover { background: #dbe2ef; }
        .nav-tabs a.active { background: #0056b3; color: white; }
        .nav-tabs a.risk-tab.active { background: #dc3545; color: white; border-bottom-color: #dc3545; }
        .nav-tabs a.risk-tab { color: #dc3545; }
        
        .tab-content { border: 1px solid #ddd; border-top: none; padding: 30px; background: white; border-radius: 0 0 8px 8px; }
        .search-area { text-align: center; background: #f8f9fa; padding: 25px; border-radius: 8px; margin-bottom: 25px; }
        .search-input { padding: 10px; width: 300px; font-size: 16px; border: 1px solid #ccc; border-radius: 4px; }
        .search-btn { padding: 10px 25px; background: #0056b3; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
 
        /* テーブル */
        .result-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .result-table th { background: #eee; padding: 12px; border-bottom: 2px solid #ddd; text-align: left; }
        .result-table td { padding: 12px; border-bottom: 1px solid #eee; }
        
        /* 詳細画面用のパネル */
        .detail-panel { border: 1px solid #ccc; border-radius: 8px; padding: 20px; background: #fff; margin-bottom: 20px; }
        .detail-header { border-bottom: 2px solid #0056b3; padding-bottom: 10px; margin-bottom: 15px; color: #0056b3; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
        .info-item label { display: block; font-weight: bold; color: #555; font-size: 0.9em; }
        .info-item span { display: block; font-size: 1.1em; padding: 5px 0; border-bottom: 1px dashed #ddd; }
 
        .badge { padding: 4px 8px; border-radius: 4px; color: white; font-size: 0.85em; font-weight: bold; }
        .bg-green { background: #28a745; }
        .bg-red { background: #dc3545; }
        .bg-blue { background: #007bff; }
        .bg-orange { background: #fd7e14; }
        .bg-purple { background: #6f42c1; }
        .text-red { color: #dc3545; font-weight: bold; }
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
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <h1>照会・調査システム</h1>
            <a href="staff_index.php" style="text-decoration:none; background:#6c757d; color:white; padding:8px 15px; border-radius:4px;">← メニューに戻る</a>
        </div>
 
        <div class="nav-tabs">
            <a href="?mode=member_search" class="<?php echo ($mode==='member_search'||$mode==='member_detail')?'active':''; ?>">会員照会</a>
            <a href="?mode=dvd_search" class="<?php echo $mode==='dvd_search'?'active':''; ?>">在庫照会</a>
            <a href="?mode=risk_list" class="risk-tab <?php echo $mode==='risk_list'?'active':''; ?>">要注意リスト</a>
        </div>
        <div class="tab-content">
            
            <?php if ($mode === 'member_search'): ?>
                <div class="search-area">
                    <form action="" method="get">
                        <input type="hidden" name="mode" value="member_search">
                        <label>会員を検索 (ID, 名前, 電話番号)</label>
                        <input type="text" name="keyword" class="search-input" value="<?php echo htmlspecialchars($keyword, ENT_QUOTES); ?>" placeholder="例: 山田 または 090...">
                        <input type="submit" value="検索" class="search-btn">
                    </form>
                </div>
                
                <?php if ($keyword !== ''): ?>
                    <h3>検索結果</h3>
                    <?php if (empty($results)): ?>
                        <p style="text-align:center;">該当する会員は見つかりませんでした。</p>
                    <?php else: ?>
                        <table class="result-table">
                            <tr><th>ID</th><th>氏名</th><th>電話番号</th><th>状態</th><th>詳細</th></tr>
                            <?php foreach($results as $row): ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td style="font-weight:bold;"><?php echo htmlspecialchars($row['name'], ENT_QUOTES); ?></td>
                                    <td><?php echo htmlspecialchars($row['tel'], ENT_QUOTES); ?></td>
                                    <td>
                                        <?php echo number_format($row['p']); ?> pt
                                        <?php if(strtotime($row['expiry_date']) < time()) echo "<br><span class='text-red'>期限切れ</span>"; ?>
                                    </td>
                                    <td>
                                        <a href="?mode=member_detail&id=<?php echo $row['id']; ?>" class="badge bg-blue" style="text-decoration:none; padding:8px 15px;">
                                            詳細・貸出状況
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
 
            <?php if ($mode === 'member_detail' && $member_detail): ?>
                <div style="margin-bottom:20px;">
                    <a href="?mode=member_search&keyword=<?php echo $member_detail['name']; ?>">≪ 検索に戻る</a>
                </div>
 
                <div class="detail-panel">
                    <h3 class="detail-header">基本情報: <?php echo htmlspecialchars($member_detail['name'], ENT_QUOTES); ?> 様</h3>
                    <div class="info-grid">
                        <div class="info-item"><label>会員ID</label><span><?php echo $member_detail['id']; ?></span></div>
                        <div class="info-item"><label>電話番号</label><span><?php echo htmlspecialchars($member_detail['tel'], ENT_QUOTES); ?></span></div>
                        <div class="info-item"><label>住所</label><span><?php echo htmlspecialchars($member_detail['address'], ENT_QUOTES); ?></span></div>
                        <div class="info-item"><label>ポイント</label><span><?php echo number_format($member_detail['p']); ?> pt</span></div>
                        <div class="info-item"><label>有効期限</label><span><?php echo $member_detail['expiry_date']; ?></span></div>
                    </div>
                </div>
 
                <div class="detail-panel">
                    <h3 class="detail-header" style="color:#d9534f;">現在貸出中のDVD (<?php echo count($member_renting); ?>本)</h3>
                    <?php if (empty($member_renting)): ?>
                        <p>現在借りているDVDはありません。</p>
                    <?php else: ?>
                        <table class="result-table">
                            <tr><th>DVD ID</th><th>タイトル</th><th>貸出日</th><th>返却期限</th></tr>
                            <?php foreach($member_renting as $rent): ?>
                                <tr>
                                    <td><?php echo $rent['dvd_id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($rent['title'], ENT_QUOTES); ?></strong></td>
                                    <td><?php echo $rent['rent_date']; ?></td>
                                    <td class="text-red"><?php echo $rent['due_date']; ?> まで</td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                </div>
 
                <div class="detail-panel">
                    <h3 class="detail-header" style="color:#555;"> 過去の履歴 (最新10件)</h3>
                    <table class="result-table">
                        <tr><th>タイトル</th><th>貸出日</th><th>返却完了日</th></tr>
                        <?php foreach($member_history as $hist): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($hist['title'], ENT_QUOTES); ?></td>
                                <td><?php echo $hist['rent_date']; ?></td>
                                <td><?php echo $hist['return_date']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>
 
            <?php if ($mode === 'dvd_search'): ?>
                <div class="search-area">
                    <form action="" method="get">
                        <input type="hidden" name="mode" value="dvd_search">
                        <label>DVD在庫検索 (タイトルの一部)</label>
                        <input type="text" name="keyword" class="search-input" value="<?php echo htmlspecialchars($keyword, ENT_QUOTES); ?>" placeholder="例: ドラえもん">
                        <input type="submit" value="検索" class="search-btn">
                    </form>
                </div>
 
                <?php if ($keyword !== ''): ?>
                    <h3>検索結果</h3>
                    <table class="result-table">
                        <tr><th>ID</th><th>タイトル</th><th>状態</th><th>借りている会員</th></tr>
                        <?php foreach($results as $row): ?>
                            <tr>
                                <td><?php echo $row['dvd_id']; ?></td>
                                <td style="font-weight:bold;"><?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?></td>
                                <td>
                                    <?php if ($row['is_rented'] > 0): ?>
                                        <span class="badge bg-red">× 貸出中</span>
                                    <?php else: ?>
                                        <span class="badge bg-green">○ 在庫あり</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                        if ($row['is_rented'] > 0 && !empty($row['borrower_name'])) {
                                            echo " " . htmlspecialchars($row['borrower_name'], ENT_QUOTES);
                                        } else {
                                            echo "-";
                                        }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            <?php endif; ?>
 
            <?php if ($mode === 'risk_list'): ?>
                <div style="background:#fff3cd; padding:15px; border-radius:5px; border-left:5px solid #ffc107; margin-bottom:20px;">
                    <strong>抽出条件:</strong>
                    <ul style="margin:5px 0 0 20px;">
                        <li>直近3ヶ月で、一度の延滞が7日超、または合計14日超の会員</li>
                        <li>過去5年以内に、入会を3回以上繰り返している会員 (氏名・誕生日一致)</li>
                    </ul>
                </div>
                <?php if (!empty($risk_members)): ?>
                    <table class="result-table">
                        <tr><th>ID</th><th>氏名</th><th>理由</th></tr>
                        <?php foreach($risk_members as $mem): ?>
                            <tr>
                                <td><?php echo $mem['id']; ?></td>
                                <td style="font-weight:bold; color:#d9534f;"><?php echo htmlspecialchars($mem['name'], ENT_QUOTES); ?></td>
                                <td>
                                    <?php foreach($mem['reasons'] as $r): ?>
                                        <span class="badge bg-orange"><?php echo $r; ?></span>
                                    <?php endforeach; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <p style="text-align:center;">該当者はいません。</p>
                <?php endif; ?>
            <?php endif; ?>
 
        </div>
    </div>
</body>
</html>