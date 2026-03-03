<?php
session_start();
include 'db.php';

/* =========================
   ตรวจสอบการเข้าสู่ระบบ
========================= */
if(!isset($_SESSION['patient_id'])){
    header("Location: login.php");
    exit();
}

$patient_id = $_SESSION['patient_id'];

/* =========================
   ดึงข้อมูลสมาชิก
========================= */
$stmt = $conn->prepare("SELECT * FROM patients WHERE patient_id=?");
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    echo "ไม่พบข้อมูลสมาชิก";
    exit();
}

$row = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Profile - Clinic</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

<h2>ข้อมูลสมาชิก</h2>

<table>
<tr>
<th>รหัสสมาชิก</th>
<td><?= htmlspecialchars($row['patient_id']); ?></td>
</tr>

<tr>
<th>ชื่อ</th>
<td><?= htmlspecialchars($row['first_name']." ".$row['last_name']); ?></td>
</tr>

<tr>
<th>เพศ</th>
<td><?= htmlspecialchars($row['gender'] ?? '-'); ?></td>
</tr>

<tr>
<th>วันเกิด</th>
<td><?= htmlspecialchars($row['birth_date'] ?? '-'); ?></td>
</tr>

<tr>
<th>เบอร์โทร</th>
<td><?= htmlspecialchars($row['phone']); ?></td>
</tr>
</table>

<br>

<center>
<a href="dashboard.php" class="btn-secondary">⬅ กลับหน้าหลัก</a>
<a href="logout.php" class="logout-btn">ออกจากระบบ</a>
</center>

</div>

</body>
</html>