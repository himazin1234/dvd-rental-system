<?php
// setup_ranking.php
// ランキング表示用のテストデータを自動作成するプログラム
require_once 'db_connect.php';
 
echo "<h1>ランキング用データ作成ツール</h1>";
 
try {
    // 1. 今登録されているDVDのIDを適当に3つ取得する
    $sql = "SELECT dvd_id, title FROM dvd LIMIT 3";
    $stmt = $pdo->query($sql);
    $dvds = $stmt->fetchAll(PDO::FETCH_ASSOC);
 
    if (count($dvds) < 3) {
        echo "<p style='color:red;'>エラー: DVDが3本以上登録されていません。先にDVDを増やしてください。</p>";
        exit;
    }
 
    // 2. 会員ID:1 (なければ適当なID) を確保
    $member_id = 1;
 
    // 3. データを登録していく
    echo "<ul>";
    
    // --- 1位にするDVD (id: 0番目のやつ) ---
    // 3回借りられたことにする + 現在貸出中(赤バッジ)にする
    $target = $dvds[0];
    echo "<li>1位候補: <strong>{$target['title']}</strong> (ID: {$target['dvd_id']}) ... ";
    
    // 売上作成
    $stmt = $pdo->prepare("INSERT INTO sales (member_id, amount, sales_date) VALUES (:mid, 1000, NOW())");
    $stmt->bindValue(':mid', $member_id, PDO::PARAM_INT);
    $stmt->execute();
    $sid = $pdo->lastInsertId();
 
    // 貸出データ (過去2回 + 現在1回)
    $sql_rent = "INSERT INTO rental (sales_id, dvd_id, rent_date, due_date, return_date) VALUES (?, ?, NOW(), NOW(), NOW())";
    $stm = $pdo->prepare($sql_rent);
    $stm->execute([$sid, $target['dvd_id']]); // 1回目
    $stm->execute([$sid, $target['dvd_id']]); // 2回目
 
    // ★現在貸出中データ (return_date = NULL)
    $sql_active = "INSERT INTO rental (sales_id, dvd_id, rent_date, due_date, return_date) VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY), NULL)";
    $stm = $pdo->prepare($sql_active);
    $stm->execute([$sid, $target['dvd_id']]);
    echo "履歴3件追加 (貸出中設定あり) OK</li>";
 
 
    // --- 2位にするDVD (id: 1番目のやつ) ---
    // 2回借りられたことにする (返却済み)
    $target = $dvds[1];
    echo "<li>2位候補: <strong>{$target['title']}</strong> (ID: {$target['dvd_id']}) ... ";
    
    $stm = $pdo->prepare($sql_rent); // 返却済み用
    $stm->execute([$sid, $target['dvd_id']]);
    $stm->execute([$sid, $target['dvd_id']]);
    echo "履歴2件追加 OK</li>";
 
 
    // --- 3位にするDVD (id: 2番目のやつ) ---
    // 1回借りられたことにする (返却済み)
    $target = $dvds[2];
    echo "<li>3位候補: <strong>{$target['title']}</strong> (ID: {$target['dvd_id']}) ... ";
    
    $stm->execute([$sid, $target['dvd_id']]);
    echo "履歴1件追加 OK</li>";
 
    echo "</ul>";
    echo "<h2 style='color:green;'>★登録完了しました！</h2>";
    echo "<p><a href='member_index.php'>会員検索画面に戻ってランキングを確認する</a></p>";
 
} catch (Exception $e) {
    echo "<p style='color:red;'>エラーが発生しました: " . $e->getMessage() . "</p>";
}
?>