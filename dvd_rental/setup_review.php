<?php
// setup_review.php
// レビュー機能に必要なテーブルを作成するプログラム
require_once 'db_connect.php';
 
echo "<h2>?? レビュー機能 セットアップ</h2>";
 
try {
    // review テーブルを作成
    // rating: 1?5の星の数
    // comment: 感想本文
    $sql = "CREATE TABLE IF NOT EXISTS review (
        review_id INT AUTO_INCREMENT PRIMARY KEY,
        member_id INT NOT NULL,
        dvd_id INT NOT NULL,
        rating INT NOT NULL DEFAULT 3,
        comment TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(member_id, dvd_id) -- 1人1回まで
    )";
    $pdo->exec($sql);
    
    echo "<h3 style='color:green;'>? 成功しました！</h3>";
    echo "<p>データベースに「review（レビュー）」テーブルを作成しました。</p>";
 
} catch (Exception $e) {
    echo "<h3 style='color:red;'>?? エラー</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
 