<?php
session_start();
include 'db.php';

// 未登入導向登入頁
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// 取得使用者資料
$stmt = $conn->prepare("SELECT username, email FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($username, $email);
$stmt->fetch();
$stmt->close();

// 如果有提交表單
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $new_username = trim($_POST['username']);
    $new_email = trim($_POST['email']);

    // 簡單驗證
    if(empty($new_username) || empty($new_email)){
        $message = "使用者名稱與信箱不可為空";
    } elseif(!filter_var($new_email, FILTER_VALIDATE_EMAIL)){
        $message = "請輸入有效的信箱";
    } else {
        // 更新資料庫
        $update = $conn->prepare("UPDATE users SET username=?, email=? WHERE id=?");
        $update->bind_param("ssi", $new_username, $new_email, $user_id);
        if($update->execute()){
            // 同步更新 Session
            $_SESSION['username'] = $new_username;
            // 更新成功後跳回首頁
            header("Location: index.php");
            exit;
        } else {
            $message = "更新失敗，請稍後再試";
        }
        $update->close();
    }
}
?>

<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="UTF-8">
    <title>個人資料</title>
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
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link active" href="profile.php">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></a></li>
            <li class="nav-item"><a class="nav-link" href="favorites.php">收藏</a></li>
            <li class="nav-item"><a class="nav-link text-danger" href="logout.php">登出</a></li>
        </ul>
    </div>
  </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card p-4">
                <h3 class="mb-3">編輯個人資料</h3>

                <?php if(isset($message) && $message): ?>
                    <div class="alert alert-danger"><?php echo $message; ?></div>
                <?php endif; ?>

                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">使用者名稱</label>
                        <input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">信箱</label>
                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">更新資料</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
