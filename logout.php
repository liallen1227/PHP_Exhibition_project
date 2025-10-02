<?php
session_start();
session_unset();   // 清除所有 session
session_destroy(); // 銷毀 session
header("Location: index.php"); // 登出後回首頁
exit;
?>