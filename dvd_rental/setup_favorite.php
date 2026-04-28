<?php
// setup_favorite.php
// お気に入り機能に必要なテーブルを自動作成するプログラム
require_once 'db_connect.php';
 
echo "<h2>?? お気に入り機能 セットアップ</h2>";
 
try {
    // favorite テーブルを作成
    $sql = "CREATE TABLE IF NOT EXISTS favorite (
        fav_id INT AUTO_INCREMENT PRIMARY KEY,
        member_id INT NOT NULL,
        dvd_id INT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(member_id, dvd_id)
    )";
    $pdo->exec($sql);
    
    echo "<h3 style='color:green;'>? 成功しました！</h3>";
    echo "<p>データベースに「favorite（お気に入り）」テーブルを作成しました。</p>";
    echo "<p>これで「? お気に入り」ボタンを作る準備が整いました。</p>";
 
} catch (Exception $e) {
    echo "<h3 style='color:red;'>?? エラー</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
?>