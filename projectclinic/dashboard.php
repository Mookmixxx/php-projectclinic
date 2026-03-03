<?php
session_start();
include 'db.php';

if(!isset($_SESSION['patient_id'])){
    header("Location: login.php");
    exit();
}

$patient_id = $_SESSION['patient_id'];
$success = "";
$error = "";

/* ================= UPDATE HEALTH INFO ================= */
if(isset($_POST['update_health'])){

    $condition = trim($_POST['medical_condition'] ?? '');
    $allergy = trim($_POST['drug_allergy'] ?? '');

    $stmt = $conn->prepare("UPDATE patients 
                            SET medical_condition=?,
                                drug_allergy=?
                            WHERE patient_id=?");
    $stmt->bind_param("ssi", $condition, $allergy, $patient_id);

    if($stmt->execute()){
        $success = "บันทึกข้อมูลสุขภาพเรียบร้อย";
    }else{
        $error = "บันทึกไม่สำเร็จ";
    }

    $stmt->close();
}

/* ================= BOOK APPOINTMENT ================= */
if(isset($_POST['book'])){

    $doctor_id = intval($_POST['doctor_id'] ?? 0);
    $date = $_POST['appointment_date'] ?? '';
    $symptoms = trim($_POST['symptoms'] ?? '');

    if($doctor_id == 0 || empty($date) || empty($symptoms)){
        $error = "กรอกข้อมูลให้ครบ";
    }else{

        // เพิ่มนัด = สถานะรอตรวจอัตโนมัติ
        $stmt = $conn->prepare("INSERT INTO appointments
                                (patient_id,doctor_id,appointment_date,symptoms,status)
                                VALUES(?,?,?,?, 'รอตรวจ')");
        $stmt->bind_param("iiss", $patient_id, $doctor_id, $date, $symptoms);

        if($stmt->execute()){
            $success = "จองนัดหมายสำเร็จ";
        }else{
            $error = "จองไม่สำเร็จ";
        }

        $stmt->close();
    }
}

/* ================= FIX EMPTY STATUS IN DB ================= */
$conn->query("UPDATE appointments 
              SET status='รอตรวจ' 
              WHERE status='' OR status IS NULL");

/* ================= GET PATIENT DATA ================= */
$stmt = $conn->prepare("SELECT * FROM patients WHERE patient_id=?");
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

/* ================= GET DOCTORS ================= */
$doctors = $conn->query("SELECT * FROM doctors");

/* ================= GET MY APPOINTMENTS ================= */
$stmt = $conn->prepare("
    SELECT a.*, d.first_name, d.last_name, d.specialty
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.doctor_id
    WHERE a.patient_id=?
    ORDER BY a.appointment_date DESC
");
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$appointments = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Dashboard - คลินิก</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

<h1>คลินิก</h1>
<h2>แดชบอร์ดคนไข้</h2>

<p style="text-align:center;">
สวัสดีคุณ <b><?php echo htmlspecialchars($_SESSION['name']); ?></b>
</p>

<?php
if($success) echo "<div class='success'>$success</div>";
if($error) echo "<div class='error'>$error</div>";
?>

<hr>

<!-- HEALTH INFO -->
<h2>ข้อมูลสุขภาพ</h2>

<form method="post">

<label>โรคประจำตัว</label>
<input type="text" name="medical_condition"
value="<?php echo htmlspecialchars($row['medical_condition'] ?? ''); ?>">

<label>แพ้ยา</label>
<input type="text" name="drug_allergy"
value="<?php echo htmlspecialchars($row['drug_allergy'] ?? ''); ?>">

<button name="update_health">บันทึกข้อมูล</button>
</form>

<hr>

<!-- BOOK -->
<h2>จองนัดหมาย</h2>

<form method="post">

<label>เลือกหมอ</label>
<select name="doctor_id" required>
<option value="">-- เลือกหมอ --</option>
<?php while($doc = $doctors->fetch_assoc()) { ?>
<option value="<?php echo $doc['doctor_id']; ?>">
<?php echo $doc['first_name']." ".$doc['last_name']; ?>
(<?php echo $doc['specialty']; ?>)
</option>
<?php } ?>
</select>

<label>อาการที่มาพบแพทย์</label>
<textarea name="symptoms" required></textarea>

<label>วันและเวลานัดหมาย</label>
<input type="datetime-local" name="appointment_date" required>

<button name="book">จองนัดหมาย</button>
</form>

<hr>

<!-- MY APPOINTMENTS -->
<h2>รายการนัดของฉัน</h2>

<div class="table-wrapper">
<table>
<tr>
<th>หมอ</th>
<th>ประเภท</th>
<th>อาการ</th>
<th>วันที่นัด</th>
<th>สถานะ</th>
</tr>

<?php while($app = $appointments->fetch_assoc()){ 

$status = trim($app['status'] ?? 'รอตรวจ');
if($status == '') $status = 'รอตรวจ';

?>
<tr>
<td><?php echo $app['first_name']." ".$app['last_name']; ?></td>
<td><?php echo $app['specialty']; ?></td>
<td><?php echo htmlspecialchars($app['symptoms']); ?></td>
<td><?php echo $app['appointment_date']; ?></td>
<td>

<?php
if($status=="รอตรวจ"){
    echo "<span class='badge badge-wait'>รอตรวจ</span>";
}elseif($status=="ตรวจแล้ว"){
    echo "<span class='badge badge-check'>ตรวจแล้ว</span>";
}elseif($status=="ชำระแล้ว"){
    echo "<span class='badge badge-paid'>ชำระแล้ว</span>";
}else{
    echo "<span class='badge badge-wait'>รอตรวจ</span>";
}
?>

</td>
</tr>
<?php } ?>

</table>
</div>

<br>
<center>
<a class="btn-link" href="logout.php">ออกจากระบบ</a>
</center>

</div>

</body>
</html>