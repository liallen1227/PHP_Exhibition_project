<?php
include 'db.php';
session_start();

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit;
}

$exhibition_id = intval($_GET['id']);

// 取得展覽資料
$stmt = $conn->prepare("SELECT * FROM exhibitions WHERE id = ?");
$stmt->bind_param("i", $exhibition_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows === 0){
    echo "展覽不存在";
    exit;
}

$row = $result->fetch_assoc();

// 檢查是否已收藏
$is_favorite = false;
if(isset($_SESSION['user_id'])){
    $fav_stmt = $conn->prepare("SELECT 1 FROM favorites WHERE user_id = ? AND exhibition_id = ?");
    $fav_stmt->bind_param("ii", $_SESSION['user_id'], $exhibition_id);
    $fav_stmt->execute();
    $fav_stmt->store_result();
    $is_favorite = $fav_stmt->num_rows > 0;
    $fav_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="zh-Hant">
<head>
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($row['ev_name']); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
.card { border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-top:20px; }
.card-img-top { border-top-left-radius:12px; border-top-right-radius:12px; max-height:400px; object-fit:cover; }
.favorite-icon { font-size:24px; color:#ccc; cursor:pointer; transition:color 0.3s; }
.favorite-icon.active { color:red; }
</style>
</head>
<body>

<div class="container my-4">
    <div class="card position-relative">
        <?php if(isset($_SESSION['user_id'])): ?>
            <span class="favorite-icon <?php echo $is_favorite ? 'active' : ''; ?>" data-id="<?php echo $row['id']; ?>">&#10084;</span>
        <?php endif; ?>
        <img src="<?php echo htmlspecialchars($row['pic_url'] ?: 'images/default.jpg'); ?>" class="card-img-top" alt="展覽圖">
        <div class="card-body">
            <h3><?php echo htmlspecialchars($row['ev_name']); ?></h3>
            <p>
                <strong>地區：</strong><?php echo htmlspecialchars($row['county']); ?><br>
                <strong>地址：</strong><?php echo htmlspecialchars($row['address']); ?><br>
                <strong>開始：</strong> <?php echo htmlspecialchars($row['s_time']); ?><br>
                <strong>結束：</strong> <?php echo htmlspecialchars($row['e_time']); ?><br>
            </p>
            <a href="<?php echo htmlspecialchars($row['accu_url']); ?>" class="btn btn-outline-primary" target="_blank">官方頁面</a>
            <a href="index.php" class="btn btn-secondary">回列表</a>
        </div>
    </div>
</div>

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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
