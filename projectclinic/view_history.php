<?php
include 'db.php';

$appointment_id = $_GET['appointment_id'] ?? 0;
$appointment_id = intval($appointment_id);

if($appointment_id <= 0){
    die("ไม่พบรหัสนัดหมาย");
}

$sql = "
SELECT 
    a.appointment_id,
    a.appointment_date,
    a.symptoms,
    a.status,

    p.first_name AS patient_fname,
    p.last_name  AS patient_lname,

    d.first_name AS doctor_fname,
    d.last_name  AS doctor_lname,

    t.diagnosis,
    t.treatment_detail

FROM appointments a
JOIN patients p ON a.patient_id = p.patient_id
JOIN doctors d ON a.doctor_id = d.doctor_id
LEFT JOIN treatments t ON a.appointment_id = t.appointment_id
WHERE a.appointment_id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $appointment_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if(!$data){
    die("ไม่พบข้อมูล");
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>รายละเอียดการตรวจ</title>
<style>
body{font-family:Arial;background:#f4f6f9;}
.box{
    width:600px;
    margin:40px auto;
    background:white;
    padding:20px;
    border-radius:8px;
    box-shadow:0 0 10px rgba(0,0,0,0.1);
}
h2{text-align:center;}
p{margin:8px 0;}
.label{font-weight:bold;}
.btn{
    display:inline-block;
    margin-top:15px;
    padding:6px 12px;
    background:#2c3e50;
    color:white;
    text-decoration:none;
    border-radius:5px;
}
</style>
</head>
<body>

<div class="box">

<h2>รายละเอียดการตรวจ</h2>

<p><span class="label">รหัสนัด:</span>
<?= $data['appointment_id'] ?>
</p>

<p><span class="label">ชื่อคนไข้:</span>
<?= htmlspecialchars($data['patient_fname']." ".$data['patient_lname']) ?>
</p>

<p><span class="label">หมอ:</span>
<?= htmlspecialchars($data['doctor_fname']." ".$data['doctor_lname']) ?>
</p>

<p><span class="label">วันที่นัด:</span>
<?= $data['appointment_date'] ?>
</p>

<p><span class="label">อาการ:</span>
<?= htmlspecialchars($data['symptoms'] ?? '-') ?>
</p>

<p><span class="label">วินิจฉัย:</span>
<?= htmlspecialchars($data['diagnosis'] ?? '-') ?>
</p>

<p><span class="label">รายละเอียดการรักษา:</span>
<?= htmlspecialchars($data['treatment_detail'] ?? '-') ?>
</p>

<p><span class="label">สถานะ:</span>
<?= $data['status'] ?>
</p>

<a class="btn" href="appointment.php">⬅ กลับ</a>

</div>

</body>
</html>