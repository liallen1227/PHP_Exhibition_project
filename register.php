<?php
include 'db.php';
session_start();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    if ($username && $password && $password_confirm) {
        if ($password !== $password_confirm) {
            $message = "密碼與確認密碼不一致。";
        } else {
            // 檢查帳號是否已存在
            $stmt = $conn->prepare("SELECT id FROM users WHERE username=?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $message = "此帳號已被使用。";
            } else {
                // 新增使用者
                $stmt_insert = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt_insert->bind_param("ss", $username, $hashed_password);
                if ($stmt_insert->execute()) {
                    // 註冊成功，自動登入
                    $_SESSION['user_id'] = $stmt_insert->insert_id;
                    $_SESSION['username'] = $username;  // 存帳號
                    header("Location: index.php");      // 導回首頁
                    exit;
                } else {
                    $message = "註冊失敗，請稍後再試。";
                }
                $stmt_insert->close();
            }
            $stmt->close();
        }
    } else {
        $message = "請填寫完整的帳號與密碼。";
    }
}
?>

<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="UTF-8">
    <title>註冊 - 展覽推薦系統</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .card { border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-top: 50px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="index.php">展覽推薦系統</a>
    <div class="ms-auto">
        <a href="login.php" class="btn btn-outline-light">Login</a>
    </div>
  </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card p-4">
                <h3 class="mb-3">註冊帳號</h3>

                <?php if ($message): ?>
                    <div class="alert alert-info"><?php echo $message; ?></div>
                <?php endif; ?>

                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">帳號</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">密碼</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">確認密碼</label>
                        <input type="password" name="password_confirm" class="form-control" required>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">註冊</button>
                    </div>
                </form>

                <p class="mt-3 text-center">
                    已有帳號？ <a href="login.php">登入</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
