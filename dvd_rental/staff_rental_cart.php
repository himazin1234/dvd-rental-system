<?php
// staff_rental_cart.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';

// ログインチェック
if (!isset($_SESSION['staff_id'])) {
    header('Location: staff_login.php');
    exit();
}

// カートの初期化
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = '';
$msg_type = '';

// ▼ 設定: 1泊2日のレンタル料金
$price_per_item = 350; 

// ▼ 設定: ポイント還元率 (データベースから取得)
$point_rate_percent = 1; // 初期値 1%

try {
    // settingsテーブルから 'point_rate' を探す
    $stmt_set = $pdo->query("SELECT value FROM settings WHERE name = 'point_rate'");
    $res_set = $stmt_set->fetch();
    if ($res_set) {
        $point_rate_percent = (int)$res_set['value'];
    }
} catch (Exception $e) {
    // テーブルが無い場合などは初期値(1%)のまま進む
}

// 計算用に小数に変換 (例: 5% → 0.05)
$point_rate = $point_rate_percent / 100;


// ---------------------------------------------------------
// 1. カートに追加 (商品スキャン)
// ---------------------------------------------------------
if (isset($_POST['add_cart'])) {
    $dvd_id = $_POST['dvd_id'];

    // DVDが存在するか確認
    $stmt = $pdo->prepare("SELECT * FROM dvd WHERE dvd_id = :id");
    $stmt->bindValue(':id', $dvd_id, PDO::PARAM_INT);
    $stmt->execute();
    $dvd = $stmt->fetch();

    if ($dvd) {
        // 重複チェック
        if (isset($_SESSION['cart'][$dvd_id])) {
            $message = "その商品は既にカートに入っています。";
            $msg_type = 'error';
        } else {
            // 現在貸出中でないかチェック
            $stmt_r = $pdo->prepare("SELECT * FROM rental WHERE dvd_id = :id AND return_date IS NULL");
            $stmt_r->bindValue(':id', $dvd_id, PDO::PARAM_INT);
            $stmt_r->execute();
            if ($stmt_r->fetch()) {
                $message = "エラー：その商品は現在「貸出中」になっています。";
                $msg_type = 'error';
            } else {
                // カートに追加
                $_SESSION['cart'][$dvd_id] = [
                    'title' => $dvd['title'],
                    'price' => $price_per_item
                ];
                $message = "カートに追加しました: " . htmlspecialchars($dvd['title']);
                $msg_type = 'success';
            }
        }
    } else {
        $message = "エラー：DVD ID {$dvd_id} は登録されていません。";
        $msg_type = 'error';
    }
}

// ---------------------------------------------------------
// 2. カートから削除
// ---------------------------------------------------------
if (isset($_GET['remove'])) {
    $id = $_GET['remove'];
    unset($_SESSION['cart'][$id]);
    header('Location: staff_rental_cart.php');
    exit();
}

// ---------------------------------------------------------
// 3. カートを空にする
// ---------------------------------------------------------
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header('Location: staff_rental_cart.php');
    exit();
}

// ---------------------------------------------------------
// 4. 貸出確定処理
// ---------------------------------------------------------
if (isset($_POST['checkout'])) {
    $member_id = $_POST['member_id'];
    $cart_items = $_SESSION['cart'];
    $total_qty = count($cart_items);

    if ($total_qty == 0) {
        $message = "カートが空です。商品をスキャンしてください。";
        $msg_type = 'error';
    } else {
        // 会員チェック
        $stmt_m = $pdo->prepare("SELECT * FROM member WHERE id = :id");
        $stmt_m->bindValue(':id', $member_id, PDO::PARAM_INT);
        $stmt_m->execute();
        $member = $stmt_m->fetch();

        if (!$member) {
            $message = "会員ID {$member_id} は存在しません。";
            $msg_type = 'error';
        } else {
            // 退会済み・期限切れチェック
            $today_date = date('Y-m-d');
            
            // 名前に(退会済)が含まれているか、期限切れの場合
            if (strpos($member['name'], '(退会済)') !== false || $member['expiry_date'] < $today_date) {
                $message = "エラー：この会員カードは有効期限切れ、または退会済みです。貸出できません。";
                $msg_type = 'error';
            } else {
                // --- 貸出処理実行 ---
                try {
                    $pdo->beginTransaction();

                    // 1. 合計金額とポイント計算
                    $total_amount = $total_qty * $price_per_item;
                    $points_to_add = floor($total_amount * $point_rate); 

                    // 2. 売上テーブル(sales)に登録
                    $sql_sales = "INSERT INTO sales (type, member_id, sales_date, amount) VALUES (1, :mid, NOW(), :amount)";
                    $stmt_s = $pdo->prepare($sql_sales);
                    $stmt_s->bindValue(':mid', $member_id, PDO::PARAM_INT);
                    $stmt_s->bindValue(':amount', $total_amount, PDO::PARAM_INT);
                    $stmt_s->execute();
                    $sales_id = $pdo->lastInsertId();

                    // 3. 貸出テーブル(rental)に商品ごとに登録 (返却期限:7日後)
                    $due_date = date('Y-m-d', strtotime('+7 days'));
                    $sql_rental = "INSERT INTO rental (dvd_id, sales_id, rent_date, due_date) VALUES (:did, :sid, CURDATE(), :due)";
                    $stmt_r = $pdo->prepare($sql_rental);

                    foreach ($cart_items as $dvd_id => $item) {
                        $stmt_r->bindValue(':did', $dvd_id, PDO::PARAM_INT);
                        $stmt_r->bindValue(':sid', $sales_id, PDO::PARAM_INT);
                        $stmt_r->bindValue(':due', $due_date, PDO::PARAM_STR);
                        $stmt_r->execute();
                    }

                    // 4. ポイント付与
                    if ($points_to_add > 0) {
                        $sql_pt = "UPDATE member SET p = p + :pt WHERE id = :mid";
                        $stmt_pt = $pdo->prepare($sql_pt);
                        $stmt_pt->bindValue(':pt', $points_to_add, PDO::PARAM_INT);
                        $stmt_pt->bindValue(':mid', $member_id, PDO::PARAM_INT);
                        $stmt_pt->execute();
                    }

                    $pdo->commit();
                    
                    $_SESSION['cart'] = [];
                    $message = "貸出処理が完了しました！ (合計: \{$total_amount} / 付与pt: {$points_to_add})";
                    $msg_type = 'success';

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $message = "システムエラーが発生しました: " . $e->getMessage();
                    $msg_type = 'error';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>貸出レジ</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .layout-grid { display: flex; gap: 20px; }
        .left-col { flex: 1; }
        .right-col { flex: 1; }
        .cart-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .cart-table th, .cart-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .cart-table th { background-color: #f2f2f2; }
        .total-box {
            background-color: #fff3cd;
            border: 2px solid #ffecb5;
            padding: 15px;
            font-size: 1.5em;
            text-align: right;
            font-weight: bold;
            margin-top: 20px;
        }
        .scan-form input[type=text] { font-size: 1.2em; padding: 5px; width: 60%; }
        .msg-success { color: #155724; background-color: #d4edda; border: 1px solid #c3e6cb; padding:15px; margin-bottom:20px;}
        .msg-error { color: #721c24; background-color: #f8d7da; border: 1px solid #f5c6cb; padding:15px; margin-bottom:20px;}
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
        <h1>貸出レジ</h1>
        <a href="staff_index.php">メニューに戻る</a>
        <hr>

        <?php if ($message): ?>
            <div class="<?php echo ($msg_type === 'success') ? 'msg-success' : 'msg-error'; ?>">
                <?php echo htmlspecialchars($message, ENT_QUOTES); ?>
            </div>
        <?php endif; ?>

        <div class="layout-grid">
            
            <div class="left-col box">
                <h3>1. 商品スキャン</h3>
                <p>DVDのバーコードを読み取ってください</p>
                <form action="" method="post" class="scan-form">
                    <input type="text" name="dvd_id" placeholder="DVD ID" required autofocus autocomplete="off">
                    <input type="submit" name="add_cart" value="カートに入れる">
                </form>
            </div>

            <div class="right-col box">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <h3>2. カートの中身</h3>
                    <a href="?clear=1" style="font-size:0.9em; color:red;">[カートを空にする]</a>
                </div>

                <table class="cart-table">
                    <tr>
                        <th>ID</th>
                        <th>タイトル</th>
                        <th>価格</th>
                        <th>操作</th>
                    </tr>
                    <?php 
                    $total = 0;
                    if (!empty($_SESSION['cart'])): 
                        foreach ($_SESSION['cart'] as $id => $item):
                            $total += $item['price'];
                    ?>
                        <tr>
                            <td><?php echo $id; ?></td>
                            <td><?php echo htmlspecialchars($item['title'], ENT_QUOTES); ?></td>
                            <td>\<?php echo number_format($item['price']); ?></td>
                            <td><a href="?remove=<?php echo $id; ?>" style="color:red;">削除</a></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="4">カートは空です</td></tr>
                    <?php endif; ?>
                </table>

                <div class="total-box">
                    合計: \<?php echo number_format($total); ?>
                    <span style="font-size:0.5em; display:block; color:#666;">
                        (還元率: <?php echo $point_rate_percent; ?>% / 付与: <?php echo floor($total * $point_rate); ?> pt)
                    </span>
                </div>

                <hr>
                
                <h3>3. 貸出実行</h3>
                <form action="" method="post">
                    <label>会員カード番号 (ID):</label>
                    <input type="text" name="member_id" placeholder="会員IDを入力" required style="font-size:1.5em; width:100%;">
                    <br><br>
                    <input type="submit" name="checkout" value="貸出を確定する" 
                           style="width:100%; padding:15px; font-size:1.2em; background-color:#28a745; font-weight:bold;">
                </form>
            </div>

        </div>
    </div>
</body>
</html>