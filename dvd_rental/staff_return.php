<?php
// staff_return.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';

// ログインチェック
if (!isset($_SESSION['staff_id'])) {
    header('Location: staff_login.php');
    exit();
}

// ▼▼ 設定: 延滞金（1日あたり） ▼▼
$late_fee_per_day = 330; 
// ▲▲▲▲▲▲▲▲▲▲▲▲▲▲▲▲▲▲▲▲▲

$message = '';
$msg_type = '';
$return_result = null; // 返却完了時の詳細データ
$member_rentals = [];  // 会員検索時のリスト
$target_member_id = '';

// =========================================================
// 処理1: 返却実行 (バーコード または 手動リストから)
// =========================================================
if (isset($_POST['return_dvd'])) {
    $dvd_id = $_POST['dvd_id'];

    try {
        $pdo->beginTransaction();

        // 1. 現在貸出中の情報を取得（期限など確認のため）
        $sql_check = "
            SELECT r.*, d.title, m.name as member_name, m.id as member_id
            FROM rental r
            JOIN dvd d ON r.dvd_id = d.dvd_id
            JOIN sales s ON r.sales_id = s.sales_id
            JOIN member m ON s.member_id = m.id
            WHERE r.dvd_id = :did AND r.return_date IS NULL
        ";
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->bindValue(':did', $dvd_id, PDO::PARAM_INT);
        $stmt_check->execute();
        $rental_data = $stmt_check->fetch();

        if ($rental_data) {
            // 2. 延滞計算
            $due_date = new DateTime($rental_data['due_date']);
            $today = new DateTime();
            $diff = $today->diff($due_date);
            $is_late = ($today > $due_date); // 期限を過ぎているか
            
            $late_days = 0;
            $late_fee = 0;

            if ($is_late) {
                $late_days = $diff->days;
                $late_fee = $late_days * $late_fee_per_day;
            }

            // 3. 返却日を記録
            $sql_update = "UPDATE rental SET return_date = CURDATE() WHERE rent_id = :rid";
            $stmt_upd = $pdo->prepare($sql_update);
            $stmt_upd->bindValue(':rid', $rental_data['rent_id'], PDO::PARAM_INT);
            $stmt_upd->execute();

            // 4. 延滞金があれば売上計上 (区分:3 = 延滞金)
            if ($late_fee > 0) {
                $sql_sales = "INSERT INTO sales (type, member_id, sales_date, amount) VALUES (3, :mid, NOW(), :amount)";
                $stmt_sales = $pdo->prepare($sql_sales);
                $stmt_sales->bindValue(':mid', $rental_data['member_id'], PDO::PARAM_INT);
                $stmt_sales->bindValue(':amount', $late_fee, PDO::PARAM_INT);
                $stmt_sales->execute();
            }

            $pdo->commit();

            // 5. 結果表示用のデータ作成
            $return_result = [
                'title' => $rental_data['title'],
                'dvd_id' => $dvd_id,
                'member_name' => $rental_data['member_name'],
                'due_date' => $rental_data['due_date'],
                'late_days' => $late_days,
                'late_fee' => $late_fee
            ];
            
            $message = "返却処理が完了しました。";
            $msg_type = 'success';

        } else {
            // 貸出データが見つからない
            $pdo->rollBack();
            $message = "エラー: ID {$dvd_id} は現在貸出中ではありません。";
            $msg_type = 'error';
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "システムエラー: " . $e->getMessage();
        $msg_type = 'error';
    }
}

// =========================================================
// 処理2: 会員ID検索（手動返却用）
// =========================================================
// 返却処理後に再度リストを表示するために、return_dvd時も検索IDがあれば再検索する
if (isset($_GET['search_member']) || (isset($_POST['return_dvd']) && !empty($_POST['keep_member_id']))) {
    
    $target_member_id = isset($_GET['member_id']) ? $_GET['member_id'] : $_POST['keep_member_id'];

    if ($target_member_id !== '') {
        $sql_list = "
            SELECT r.dvd_id, d.title, r.rent_date, r.due_date
            FROM rental r
            JOIN dvd d ON r.dvd_id = d.dvd_id
            JOIN sales s ON r.sales_id = s.sales_id
            WHERE s.member_id = :mid AND r.return_date IS NULL
            ORDER BY r.due_date ASC
        ";
        $stmt_list = $pdo->prepare($sql_list);
        $stmt_list->bindValue(':mid', $target_member_id, PDO::PARAM_INT);
        $stmt_list->execute();
        $member_rentals = $stmt_list->fetchAll();
        
        if (count($member_rentals) === 0 && empty($return_result)) {
            $message = "会員ID: {$target_member_id} の貸出中データはありません。";
            $msg_type = 'error';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>返却処理</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .layout-grid {
            display: flex;
            gap: 20px;
        }
        .left-panel { flex: 1; }
        .right-panel { flex: 1; }

        .scan-box {
            background-color: #e3f2fd;
            border: 2px solid #2196f3;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .scan-box input[type="text"] {
            font-size: 24px;
            width: 80%;
            padding: 10px;
            text-align: center;
        }
        
        /* 返却結果の詳細表示エリア */
        .result-detail {
            background-color: #fff;
            border: 2px solid #28a745;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            animation: fadeIn 0.5s;
        }
        .result-title {
            font-size: 1.4em;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }
        .late-alert {
            background-color: #dc3545;
            color: white;
            padding: 10px;
            border-radius: 4px;
            font-weight: bold;
            margin-top: 10px;
            text-align: center;
            font-size: 1.2em;
        }
        .safe-alert {
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 4px;
            margin-top: 10px;
            text-align: center;
        }
        
        /* マニュアル返却リスト */
        .manual-list-item {
            background: #fff;
            border: 1px solid #ddd;
            padding: 10px;
            margin-bottom: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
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

    <div class="container" style="max-width: 1000px;">
        <h1>DVD返却処理</h1>
        <a href="staff_index.php">メニューに戻る</a>
        <hr>

        <?php if ($message): ?>
            <div class="<?php echo ($msg_type === 'success') ? 'msg-success' : 'msg-error'; ?>">
                <?php echo htmlspecialchars($message, ENT_QUOTES); ?>
            </div>
        <?php endif; ?>

        <div class="layout-grid">
            
            <div class="left-panel">
                
                <div class="scan-box">
                    <label style="font-weight:bold; color:#0056b3; display:block; margin-bottom:10px;">
                        ▼ バーコードをスキャン (自動返却)
                    </label>
                    <form action="" method="post">
                        <input type="text" name="dvd_id" placeholder="ID読取" autofocus autocomplete="off">
                        <input type="hidden" name="return_dvd" value="1">
                        <input type="hidden" name="keep_member_id" value="<?php echo htmlspecialchars($target_member_id, ENT_QUOTES); ?>">
                    </form>
                    <p style="font-size:12px; color:#666;">※読み込むと即座に返却処理されます</p>
                </div>

                <div class="box">
                    <h3>バーコードが読めない場合</h3>
                    <p>会員番号から貸出中の商品を探せます。</p>
                    <form action="" method="get" style="display:flex; gap:10px;">
                        <input type="text" name="member_id" placeholder="会員IDを入力" value="<?php echo htmlspecialchars($target_member_id, ENT_QUOTES); ?>" style="width:150px;">
                        <input type="submit" name="search_member" value="リスト表示" style="margin:0;">
                    </form>
                </div>

                <?php if (!empty($member_rentals)): ?>
                    <div style="margin-top:20px;">
                        <h4>会員ID: <?php echo htmlspecialchars($target_member_id, ENT_QUOTES); ?> の貸出リスト</h4>
                        <?php foreach ($member_rentals as $item): ?>
                            <?php 
                                // 期限切れチェック用
                                $due = new DateTime($item['due_date']);
                                $today = new DateTime();
                                $is_late_list = ($today > $due);
                            ?>
                            <div class="manual-list-item" style="<?php echo $is_late_list ? 'border-left:5px solid red;' : 'border-left:5px solid green;'; ?>">
                                <div>
                                    <strong><?php echo htmlspecialchars($item['title'], ENT_QUOTES); ?></strong>
                                    <br>
                                    <span style="font-size:0.85em; color:#666;">
                                        ID: <?php echo $item['dvd_id']; ?> / 期限: <?php echo $item['due_date']; ?>
                                    </span>
                                </div>
                                <form action="" method="post" style="margin:0;">
                                    <input type="hidden" name="dvd_id" value="<?php echo $item['dvd_id']; ?>">
                                    <input type="hidden" name="return_dvd" value="1">
                                    <input type="hidden" name="keep_member_id" value="<?php echo htmlspecialchars($target_member_id, ENT_QUOTES); ?>">
                                    <input type="submit" value="返却" style="padding:5px 15px; background:#6c757d;">
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="right-panel">
                <h3>処理結果・詳細</h3>
                
                <?php if ($return_result): ?>
                    <div class="result-detail">
                        <div class="result-title">『<?php echo htmlspecialchars($return_result['title'], ENT_QUOTES); ?>』</div>
                        
                        <table style="width:100%; font-size:1.1em;">
                            <tr>
                                <th style="text-align:left; color:#666;">DVD ID</th>
                                <td style="text-align:right; font-weight:bold;"><?php echo $return_result['dvd_id']; ?></td>
                            </tr>
                            <tr>
                                <th style="text-align:left; color:#666;">会員名</th>
                                <td style="text-align:right;"><?php echo htmlspecialchars($return_result['member_name'], ENT_QUOTES); ?> 様</td>
                            </tr>
                            <tr>
                                <th style="text-align:left; color:#666;">返却期限</th>
                                <td style="text-align:right;"><?php echo $return_result['due_date']; ?></td>
                            </tr>
                        </table>

                        <hr>

                        <?php if ($return_result['late_fee'] > 0): ?>
                            <div class="late-alert">
                                ? 延滞しています！<br>
                                <?php echo $return_result['late_days']; ?>日遅れ<br>
                                延滞金: \<?php echo number_format($return_result['late_fee']); ?>
                            </div>
                            <p style="text-align:center; color:#d9534f; margin-top:5px;">※延滞金を請求してください</p>
                        <?php else: ?>
                            <div class="safe-alert">
                                ◎ 期限内返却です<br>
                                延滞金はありません
                            </div>
                        <?php endif; ?>

                    </div>
                <?php else: ?>
                    <div style="background:#f8f9fa; padding:40px; text-align:center; color:#999; border-radius:8px;">
                        ここに返却した商品の<br>詳細が表示されます
                    </div>
                <?php endif; ?>

            </div>

        </div>
    </div>
</body>
</html>