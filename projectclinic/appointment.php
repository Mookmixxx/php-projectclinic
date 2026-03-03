<?php
session_start();
include 'db.php';

if(!isset($_SESSION['doctor_id'])){
    header("Location: login_doctors.php");
    exit();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* =========================
   ดึงรายการนัด
========================= */
$sql = "SELECT a.*, 
        p.first_name, 
        p.last_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.patient_id
        ORDER BY a.appointment_date DESC";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>ตารางนัดคนไข้</title>

<style>
body{
    font-family: Arial, sans-serif;
    background:#e9f2f7;
}

.container{
    width: 95%;
    max-width: 1400px;
    margin: 40px auto;
    background:#fff;
    padding:40px;
    border-radius:20px;
    box-shadow:0 5px 15px rgba(0,0,0,0.1);
}

h2{
    color:#0a7db8;
    margin-bottom:25px;
}

table{
    width:100%;
    border-collapse: collapse;
    font-size:18px;
}

th{
    background:#4db6d6;
    color:white;
    padding:18px;
    text-align:center;
}

td{
    padding:18px;
    text-align:center;
    background:#f8fbfd;
}

tr:nth-child(even) td{
    background:#eef6fa;
}

.badge{
    padding:8px 14px;
    border-radius:8px;
    color:white;
    font-weight:bold;
}

.wait{ background:orange; }
.done{ background:blue; }
.paid{ background:green; }

.btn{
    padding:8px 14px;
    border-radius:8px;
    text-decoration:none;
    color:white;
    font-weight:bold;
}

.btn-check{ background:#1976d2; }
.btn-pay{ background:#2e7d32; }
.btn-view{ background:#555; }
</style>
</head>

<body>

<div class="container">

<h2>ตารางนัดคนไข้</h2>

<?php if(isset($_GET['paid'])): ?>
<p style="color:green;font-weight:bold;">✔ ชำระเงินเรียบร้อยแล้ว</p>
<?php endif; ?>

<table>
<tr>
    <th>รหัส</th>
    <th>ชื่อคนไข้</th>
    <th>วันที่นัด</th>
    <th>อาการ</th>
    <th>สถานะ</th>
    <th>จัดการ</th>
</tr>

<?php while($row = mysqli_fetch_assoc($result)): 

    $status = trim($row['status'] ?? 'รอตรวจ');
    if($status == '') $status = 'รอตรวจ';
?>

<tr>
    <td><?= $row['appointment_id'] ?></td>

    <td>
        <?= htmlspecialchars($row['first_name']." ".$row['last_name']) ?>
    </td>

    <td><?= $row['appointment_date'] ?></td>

    <td><?= htmlspecialchars($row['symptoms'] ?? '-') ?></td>

    <!-- ===== สถานะ ===== -->
    <td>
        <?php if($status === 'รอตรวจ'): ?>
            <span class="badge wait">รอตรวจ</span>

        <?php elseif($status === 'ตรวจแล้ว'): ?>
            <span class="badge done">ตรวจแล้ว</span>

        <?php elseif($status === 'ชำระแล้ว'): ?>
            <span class="badge paid">ชำระแล้ว</span>

        <?php else: ?>
            <span class="badge wait">รอตรวจ</span>
        <?php endif; ?>
    </td>

    <!-- ===== จัดการ ===== -->
    <td>

        <?php if($status === 'รอตรวจ'): ?>

            <a class="btn btn-check"
               href="check.php?appointment_id=<?= $row['appointment_id'] ?>">
               ตรวจรักษา
            </a>

        <?php elseif($status === 'ตรวจแล้ว'): ?>

            <a class="btn btn-pay"
               href="payment.php?appointment_id=<?= $row['appointment_id'] ?>">
               ชำระเงิน
            </a>
            |
            <a class="btn btn-view"
               href="view_history.php?appointment_id=<?= $row['appointment_id'] ?>">
               ดูประวัติ
            </a>

        <?php elseif($status === 'ชำระแล้ว'): ?>

            <span style="color:green;font-weight:bold;">เสร็จสิ้น</span>
            |
            <a class="btn btn-view"
               href="view_history.php?appointment_id=<?= $row['appointment_id'] ?>">
               ดูประวัติ
            </a>

        <?php else: ?>

            <span style="color:red;">สถานะผิดพลาด</span>

        <?php endif; ?>

    </td>

</tr>

<?php endwhile; ?>

</table>

<br><br>
<a href="dashboard.php">← กลับ Dashboard</a>

</div>

</body>
</html>