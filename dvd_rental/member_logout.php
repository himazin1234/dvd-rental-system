<?php
// member_logout.php
session_name('dvd_member');
session_start();
$_SESSION = [];
session_destroy();
header('Location: member_index.php');
exit();
?>