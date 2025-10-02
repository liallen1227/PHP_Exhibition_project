<?php
include 'db.php';
session_start();

// 取得搜尋條件
$search = isset($_GET['search']) ? $_GET['search'] : '';
$location_filter = isset($_GET['location']) ? $_GET['location'] : '';

// 分頁設定
$limit = 20; // 每頁顯示 20 筆
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// 建立 SQL 條件
$where = [];
$params = [];
$types = '';

if ($search) {
    $where[] = "ev_name LIKE ?";
    $params[] = "%$search%";
    $types .= 's';
}
if ($location_filter) {
    $where[] = "county LIKE ? OR address LIKE ?";
    $params[] = "%$location_filter%";
    $params[] = "%$location_filter%";
    $types .= 'ss';
}

// 取得總筆數
$count_sql = "SELECT COUNT(*) FROM exhibitions";
if ($where) {
    $count_sql .= " WHERE " . implode(" AND ", $where);
}
$count_stmt = $conn->prepare($count_sql);
if ($where) $count_stmt->bind_param($types, ...$params);
$count_stmt->execute();
$count_stmt->bind_result($total);
$count_stmt->fetch();
$count_stmt->close();

$total_pages = ceil($total / $limit);

// 查詢資料
$sql = "SELECT * FROM exhibitions";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY s_time ASC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="UTF-8">
    <title>展覽推薦系統</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .card { border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: all 0.3s ease; }
        .card:hover { transform: translateY(-5px); box-shadow: 0 8px 12px rgba(0,0,0,0.15); }
        .card-body { display: flex; flex-direction: column; justify-content: space-between; }
        
        .favorite-icon { position: absolute; top:10px; left:10px; font-size:24px; color:#ccc; cursor:pointer; transition:color 0.3s; z-index:10; }
        .favorite-icon.active { color:red; }
        
        .search-box { margin: 20px 0; background-color: #ffffff; padding: 20px; border-radius: 12px; }
    </style>
</head>
<body>

<!-- 導覽列 -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="#">展覽推薦系統</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
            <?php if(isset($_SESSION['user_id'])): ?>
                <li class="nav-item">
                    <a class="nav-link" href="profile.php">
                        Hi, <?php echo htmlspecialchars($_SESSION['username']); ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="favorites.php">收藏</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-danger" href="logout.php">登出</a>
                </li>
            <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link" href="login.php">登入</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link btn btn-primary text-white ms-2" href="register.php">註冊</a>
                </li>
            <?php endif; ?>
        </ul>
    </div>
  </div>
</nav>

<div class="container">

    <!-- 搜尋區塊 -->
    <div class="card search-box">
        <div class="card-body">
            <h4 class="card-title mb-3">搜尋展覽</h4>
            <form method="get" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">名稱</label>
                    <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">地點</label>
                    <input type="text" class="form-control" name="location" value="<?php echo htmlspecialchars($location_filter); ?>">
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary">搜尋</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 展覽清單 -->
    <div class="row g-4 mt-3">
        <?php while($row = $result->fetch_assoc()): 
            $img_url = !empty($row['pic_url']) ? $row['pic_url'] : 'images/default.jpg';

            // 檢查該展覽是否已收藏
            $is_favorite = false;
            if (isset($_SESSION['user_id'])) {
                $fav_stmt = $conn->prepare("SELECT 1 FROM favorites WHERE user_id = ? AND exhibition_id = ?");
                $fav_stmt->bind_param("ii", $_SESSION['user_id'], $row['id']);
                $fav_stmt->execute();
                $fav_stmt->store_result();
                $is_favorite = $fav_stmt->num_rows > 0;
                $fav_stmt->close();
            }
        ?>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <div class="card h-100 position-relative">

                <!-- 愛心符號 -->
                <?php if(isset($_SESSION['user_id'])): ?>
                    <span class="favorite-icon <?php echo $is_favorite ? 'active' : ''; ?>" 
                        data-id="<?php echo $row['id']; ?>">&#10084;</span>
                <?php endif; ?>

                <img src="<?php echo htmlspecialchars($img_url); ?>" class="card-img-top" alt="展覽圖">
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($row['ev_name']); ?></h5>
                    <p class="card-text">
                        <strong>地區：</strong><?php echo htmlspecialchars($row['county']); ?><br>
                        <strong>地址：</strong><?php echo htmlspecialchars($row['address']); ?><br>
                        <strong>開始：</strong><?php echo htmlspecialchars($row['s_time']); ?><br>
                        <strong>結束：</strong><?php echo htmlspecialchars($row['e_time']); ?>
                    </p>
                    <a href="exhibition.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary mt-auto">查看詳情</a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <!-- 分頁 -->
    <nav aria-label="Page navigation" class="mt-4">
        <ul class="pagination justify-content-center">

            <?php 
            $window = ($page <= 10) ? 10 : 3; 
            $start = max(1, $page - floor($window/2));
            $end = min($total_pages, $start + $window - 1);
            $start = max(1, $end - $window + 1);

            if($page > 1): ?>
                <li class="page-item"><a class="page-link" href="?search=<?php echo urlencode($search); ?>&location=<?php echo urlencode($location_filter); ?>&page=<?php echo $page-1; ?>">&laquo;</a></li>
            <?php endif; ?>

            <?php for($i = $start; $i <= $end; $i++): ?>
                <li class="page-item <?php if($i==$page) echo 'active'; ?>">
                    <a class="page-link" href="?search=<?php echo urlencode($search); ?>&location=<?php echo urlencode($location_filter); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>

            <?php if($page < $total_pages): ?>
                <li class="page-item"><a class="page-link" href="?search=<?php echo urlencode($search); ?>&location=<?php echo urlencode($location_filter); ?>&page=<?php echo $page+1; ?>">&raquo;</a></li>
            <?php endif; ?>

            <li class="page-item disabled"><a class="page-link">共 <?php echo $total_pages; ?> 頁</a></li>
        </ul>
    </nav>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll(".favorite-icon").forEach(icon => {
    icon.addEventListener("click", function() {
        let exhibitionId = this.getAttribute("data-id");
        let iconElem = this;

        fetch("toggle_favorite.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "exhibition_id=" + exhibitionId
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                iconElem.classList.toggle("active");
            } else {
                alert(data.message || "請先登入！");
            }
        });
    });
});
</script>
</body>
</html>
