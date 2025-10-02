<?php
include 'db.php';
session_start();

header('Content-Type: application/json');

if(!isset($_SESSION['user_id'])){
    echo json_encode(['success'=>false,'message'=>'請先登入']);
    exit;
}

$user_id = $_SESSION['user_id'];
$exhibition_id = intval($_POST['exhibition_id']);

// 檢查是否已經收藏
$stmt = $conn->prepare("SELECT id FROM favorites WHERE user_id = ? AND exhibition_id = ?");
$stmt->bind_param("ii", $user_id, $exhibition_id);
$stmt->execute();
$stmt->store_result();

if($stmt->num_rows > 0){
    // 已收藏 -> 取消收藏
    $stmt->close();
    $del = $conn->prepare("DELETE FROM favorites WHERE user_id=? AND exhibition_id=?");
    $del->bind_param("ii", $user_id, $exhibition_id);
    $del->execute();
    echo json_encode(['success'=>true,'action'=>'remove']);
} else {
    // 尚未收藏 -> 加入收藏
    $stmt->close();
    $ins = $conn->prepare("INSERT INTO favorites(user_id,exhibition_id) VALUES(?,?)");
    $ins->bind_param("ii", $user_id, $exhibition_id);
    $ins->execute();
    echo json_encode(['success'=>true,'action'=>'add']);
}
?>
