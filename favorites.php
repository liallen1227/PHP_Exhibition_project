<?php
include 'db.php';
session_start();

// 未登入導向登入頁
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// 取得使用者收藏
$sql = "SELECT e.* FROM exhibitions e
        INNER JOIN favorites f ON e.id = f.exhibition_id
        WHERE f.user_id = ?
        ORDER BY f.id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="UTF-8">
    <title>我的收藏</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .card { border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: all 0.3s ease; }
        .card:hover { transform: translateY(-5px); box-shadow: 0 8px 12px rgba(0,0,0,0.15); }
        .card-img-top { max-height: 250px; object-fit: cover; border-top-left-radius: 12px; border-top-right-radius: 12px; }
        .remove-fav-btn { transition: all 0.3s ease; }
        .remove-fav-btn:hover { opacity: 0.8; }
    </style>
</head>
<body>

<!-- 導覽列 -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="index.php">展覽推薦系統</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
          <li class="nav-item">
              <a class="nav-link" href="profile.php">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></a>
          </li>
          <li class="nav-item">
              <a class="nav-link active" href="favorites.php">收藏</a>
          </li>
          <li class="nav-item">
              <a class="nav-link text-danger" href="logout.php">登出</a>
          </li>
      </ul>
    </div>
  </div>
</nav>

<div class="container my-4">
    <h3>我的收藏</h3>
    <div class="row g-4 mt-3">
        <?php if($result->num_rows === 0): ?>
            <p>你尚未收藏任何展覽。</p>
        <?php else: ?>
            <?php while($row = $result->fetch_assoc()): 
                $img_url = !empty($row['pic_url']) ? $row['pic_url'] : 'images/default.jpg';
            ?>
            <div class="col-sm-6 col-md-4 col-lg-3">
                <div class="card h-100 position-relative">
                    <span class="favorite-icon active" data-id="<?php echo $row['id']; ?>">&#10084;</span>
                    <img src="<?php echo htmlspecialchars($img_url); ?>" class="card-img-top" alt="展覽圖">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo htmlspecialchars($row['ev_name']); ?></h5>
                        <p class="card-text">
                            <strong>地區：</strong><?php echo htmlspecialchars($row['county']); ?><br>
                            <strong>地址：</strong><?php echo htmlspecialchars($row['address']); ?><br>
                            <strong>開始：</strong> <?php echo htmlspecialchars($row['s_time']); ?><br>
                            <strong>結束：</strong> <?php echo htmlspecialchars($row['e_time']); ?><br>
                        </p>
                        <div class="mt-auto">
                            <a href="exhibition.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-sm mb-2 w-100">查看詳情</a>
                            <button class="btn btn-danger btn-sm w-100 remove-fav-btn" data-id="<?php echo $row['id']; ?>">取消收藏</button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function(){
    $('.remove-fav-btn').click(function(){
        const btn = $(this);
        const exhibitionId = btn.data('id');

        $.post('toggle_favorite.php', {exhibition_id: exhibitionId}, function(data){
            if(data.success){
                // 從畫面移除卡片
                btn.closest('.col-sm-6').fadeOut(300, function(){ $(this).remove(); });
            } else {
                alert(data.message || '取消收藏失敗');
            }
        }, 'json').fail(function(){
            alert('請求失敗');
        });
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
