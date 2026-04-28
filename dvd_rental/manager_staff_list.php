<?php
// manager_staff_list.php
session_name('dvd_staff');
session_start();
require_once 'db_connect.php';

// 認証チェック
if (!isset($_SESSION['manager_auth'])) { header('Location: manager_login.php'); exit(); }

$message = '';
$msg_type = ''; // success or error
$my_role = $_SESSION['staff_role']; // 自分の権限 (9:店長, 5:責任者)
$my_id = $_SESSION['staff_id'];

// =========================================================
// 1. 削除処理
// =========================================================
if (isset($_POST['delete_staff'])) {
    $target_id = $_POST['target_id'];

    // 削除対象の情報を取得
    $stmt_check = $pdo->prepare("SELECT * FROM staff WHERE staff_id = :id");
    $stmt_check->bindValue(':id', $target_id, PDO::PARAM_INT);
    $stmt_check->execute();
    $target = $stmt_check->fetch();

    if (!$target) {
        $message = "エラー：対象のスタッフが見つかりません。";
        $msg_type = 'error';
    } elseif ($target_id == $my_id) {
        $message = "エラー：自分自身のアカウントは削除できません。";
        $msg_type = 'error';
    } elseif ($target['role'] == 9) {
        // ★追加ガード: 店長はいかなる場合も削除不可（先に権限委譲が必要）
        $message = "エラー：店長アカウントは削除できません。先に別のスタッフへ店長権限を移してください。";
        $msg_type = 'error';
    } elseif ($my_role <= $target['role']) {
        $message = "エラー：権限不足です。同格または上位のスタッフは削除できません。";
        $msg_type = 'error';
    } else {
        try {
            $sql_del = "DELETE FROM staff WHERE staff_id = :id";
            $stmt_del = $pdo->prepare($sql_del);
            $stmt_del->bindValue(':id', $target_id, PDO::PARAM_INT);
            $stmt_del->execute();

            writeStaffLog($pdo, $my_id, "STAFF_DELETE", "削除実行: {$target['name']} (ID:{$target_id})");
            $message = "スタッフ「{$target['name']}」を削除しました。";
            $msg_type = 'success';
        } catch (Exception $e) {
            $message = "削除エラー：データベース制約により削除できません（ログ等に関連があります）。";
            $msg_type = 'error';
        }
    }
}

// =========================================================
// 2. 登録・更新処理
// =========================================================
if (isset($_POST['save_staff'])) {
    $name = $_POST['name'];
    $input_role = (int)$_POST['role'];
    $pass = $_POST['password'];
    $perms = isset($_POST['perms']) ? implode(',', $_POST['perms']) : '';
    $edit_id = $_POST['edit_id'];

    $allow_action = true;

    // セキュリティチェック1: 共同責任者が勝手に店長を作ろうとしたらNG
    if ($my_role < 9 && $input_role == 9) {
        $message = "エラー：あなたには「店長」権限を設定・譲渡する権限がありません。";
        $msg_type = 'error';
        $allow_action = false;
    }

    if ($allow_action && !empty($edit_id)) {
        // 編集対象の現在の情報を取得
        $stmt_check = $pdo->prepare("SELECT role FROM staff WHERE staff_id = :id");
        $stmt_check->bindValue(':id', $edit_id, PDO::PARAM_INT);
        $stmt_check->execute();
        $target = $stmt_check->fetch();

        // セキュリティチェック2: 相手が店長の場合のガード
        if ($target && $target['role'] == 9) {
            // A. 自分が店長未満なら、店長を編集すること自体NG
            if ($my_role < 9) {
                $message = "エラー：権限不足です。店長の情報を変更できるのは店長のみです。";
                $msg_type = 'error';
                $allow_action = false;
            }
            // B. ★追加ガード: 店長を「店長以外」に降格させようとしたらNG
            elseif ($input_role != 9) {
                $message = "エラー：店長を直接降格させることはできません。<br>別のスタッフを「店長」に任命してください（自動的に交代します）。";
                $msg_type = 'error';
                $allow_action = false;
            }
        }
    }

    if ($allow_action) {
        try {
            $pdo->beginTransaction();

            // 店長権限の譲渡処理（新しい店長が誕生する場合）
            if ($input_role == 9) {
                // 既存の店長を全員「共同責任者(5)」に降格
                $pdo->query("UPDATE staff SET role = 5 WHERE role = 9");
                $message = "【権限譲渡】店長権限を移動しました。<br>";
            }

            if (!empty($edit_id)) {
                // 更新
                $log_action = "STAFF_UPDATE";
                if (!empty($pass)) {
                    $sql = "UPDATE staff SET name=:name, role=:role, permissions=:perms, password=:pass WHERE staff_id=:id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindValue(':pass', $pass, PDO::PARAM_STR);
                } else {
                    $sql = "UPDATE staff SET name=:name, role=:role, permissions=:perms WHERE staff_id=:id";
                    $stmt = $pdo->prepare($sql);
                }
                $stmt->bindValue(':id', $edit_id, PDO::PARAM_INT);
            } else {
                // 新規
                $sql = "INSERT INTO staff (name, role, permissions, password) VALUES (:name, :role, :perms, :pass)";
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(':pass', $pass, PDO::PARAM_STR);
                $log_action = "STAFF_CREATE";
            }

            $stmt->bindValue(':name', $name, PDO::PARAM_STR);
            $stmt->bindValue(':role', $input_role, PDO::PARAM_INT);
            $stmt->bindValue(':perms', $perms, PDO::PARAM_STR);
            $stmt->execute();

            $id_for_log = !empty($edit_id) ? $edit_id : $pdo->lastInsertId();
            writeStaffLog($pdo, $my_id, $log_action, "対象ID: {$id_for_log} / Role: {$input_role}");
            
            $pdo->commit();
            $message .= "スタッフ情報を保存しました。";
            $msg_type = 'success';
            
            // もし自分が権限を手放した場合（自分が店長じゃなくなった場合）
            if ($input_role == 9 && $edit_id != $my_id) {
                 $_SESSION['staff_role'] = 5; 
                 $my_role = 5; 
            }

        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "エラー：保存に失敗しました。" . $e->getMessage();
            $msg_type = 'error';
        }
    }
}

// 一覧取得
$staff_list = $pdo->query("SELECT * FROM staff ORDER BY role DESC, staff_id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>スタッフ管理</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .msg-success { color: green; font-weight: bold; background: #e8f5e9; padding: 10px; border: 1px solid green; }
        .msg-error { color: red; font-weight: bold; background: #ffebee; padding: 10px; border: 1px solid red; }
        .btn-del { background-color: #dc3545; color: white; border: none; padding: 5px 10px; cursor: pointer; border-radius: 4px; }
        .btn-del:hover { background-color: #c82333; }
        .btn-del:disabled { background-color: #ccc; cursor: not-allowed; }
    </style>
</head>
<body>
    <div class="top-bar" style="background-color: #222;">
        <div class="app-name" style="color:#d9534f;">スタッフ管理</div>
        <div class="user-info"><a href="manager_index.php" class="btn-logout">戻る</a></div>
    </div>

    <div class="container">
        
        <div class="box" style="flex:1; margin-right:20px;">
            <h3>スタッフ登録 / 編集</h3>
            <?php if ($message): ?>
                <div class="<?php echo $msg_type; ?>"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <form action="" method="post" onsubmit="return checkTransfer();">
                <input type="hidden" name="edit_id" id="edit_id" value="">
                <input type="hidden" id="my_id" value="<?php echo $my_id; ?>">
                
                <label>氏名:</label>
                <input type="text" name="name" id="name" required>

                <label>パスワード (新規は必須):</label>
                <input type="text" name="password" placeholder="変更時のみ入力">

                <label>役職:</label>
                <select name="role" id="role" style="width:100%; padding:10px; margin-bottom:15px;">
                    <option value="0">一般店員</option>
                    <option value="5">共同責任者</option>
                    <?php if ($my_role == 9): ?>
                        <option value="9">★店長 (権限を譲渡)</option>
                    <?php endif; ?>
                </select>

                <label>許可する操作 (一般店員のみ):</label>
                <div style="background:#f9f9f9; padding:10px; border:1px solid #ccc;">
                    <label><input type="checkbox" name="perms[]" value="rental" checked> 貸出レジ</label><br>
                    <label><input type="checkbox" name="perms[]" value="return" checked> 返却処理</label><br>
                    <label><input type="checkbox" name="perms[]" value="inquiry" checked> 照会・検索</label><br>
                    <label><input type="checkbox" name="perms[]" value="entry"> 新規会員登録</label><br>
                    <label><input type="checkbox" name="perms[]" value="member_edit"> 会員管理・更新</label><br>
                    <label><input type="checkbox" name="perms[]" value="arrival"> 商品入荷</label>
                </div>
                <br>
                <input type="submit" name="save_staff" value="保存する" style="background:#0056b3;">
                <button type="button" onclick="location.reload();" style="background:#999; font-size:12px;">リセット</button>
            </form>
        </div>

        <div class="box" style="flex:2;">
            <h3>スタッフ一覧</h3>
            <table style="font-size:0.9em;">
                <tr><th>ID</th><th>役職</th><th>氏名</th><th>編集</th><th>削除</th></tr>
                <?php foreach($staff_list as $st): ?>
                <tr>
                    <td><?php echo $st['staff_id']; ?></td>
                    <td>
                        <?php 
                        if ($st['role'] == 9) echo '<span style="color:red; font-weight:bold;">★店長</span>';
                        elseif ($st['role'] == 5) echo '<span style="color:blue; font-weight:bold;">●責任者</span>';
                        else echo '一般';
                        ?>
                    </td>
                    <td><?php echo htmlspecialchars($st['name']); ?></td>
                    
                    <td>
                        <?php 
                        // 自分より上の権限(9)は編集できない
                        if ($st['role'] == 9 && $my_role != 9) {
                            echo '<span style="color:#ccc;">不可</span>';
                        } else {
                            $json = json_encode($st, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                            echo "<button onclick='editStaff($json)'>編集</button>";
                        }
                        ?>
                    </td>

                    <td>
                        <?php
                        // 削除ルール: 自分自身NG かつ 自分より格上(または同格)はNG
                        // つまり「自分の役職 > 相手の役職」なら削除OK
                        $can_delete = ($st['staff_id'] != $my_id) && ($my_role > $st['role']);
                        
                        if ($can_delete) {
                        ?>
                            <form action="" method="post" onsubmit="return confirm('本当に「<?php echo htmlspecialchars($st['name']); ?>」を削除しますか？\nこの操作は取り消せません。');" style="margin:0;">
                                <input type="hidden" name="target_id" value="<?php echo $st['staff_id']; ?>">
                                <input type="submit" name="delete_staff" value="削除" class="btn-del">
                            </form>
                        <?php
                        } else {
                            echo '<span style="color:#ccc;">-</span>';
                        }
                        ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <script>
    function editStaff(data) {
        document.getElementById('edit_id').value = data.staff_id;
        document.getElementById('name').value = data.name;
        
        let roleSelect = document.getElementById('role');
        let optionExists = false;
        // セレクトボックスにその役職があるか確認（店長権限がないと店長選択肢がないため）
        for(let i=0; i<roleSelect.options.length; i++){
            if(roleSelect.options[i].value == data.role) optionExists = true;
        }

        if(optionExists) {
            roleSelect.value = data.role;
        } else if (data.role == 9) {
            // 店長データを編集しようとしているが、プルダウンに9がない場合（＝自分も店長なので編集権はあるが、プルダウンの仕様上）
            // この場合、役職変更はできないようにするが、名前などの編集は許可する等の制御も可能ですが
            // 今回はシンプルに、店長が自分を編集する際はプルダウンに9が出ているので問題ありません。
            // 万が一のケース
        } else {
            alert("このユーザーの役職を編集する権限がありません。");
            return; 
        }
        alert(data.name + ' さんの情報をセットしました。');
    }

    function checkTransfer() {
        let role = document.getElementById('role').value;
        let edit_id = document.getElementById('edit_id').value;
        let my_id = document.getElementById('my_id').value;

        if (role == 9 && edit_id != my_id) {
            return confirm("【警告】\n店長権限を他の人に譲渡しようとしています。\n\n実行すると、現在の店長（あなた）は「共同責任者」に降格します。\nよろしいですか？");
        }
        return true;
    }
    </script>
</body>
</html>