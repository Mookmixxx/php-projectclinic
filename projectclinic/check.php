<?php
session_start();
include 'db.php';

if(!isset($_SESSION['doctor_id'])){
    header("Location: login_doctors.php");
    exit();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$appointment_id = $_GET['appointment_id'] ?? $_POST['appointment_id'] ?? 0;
$appointment_id = intval($appointment_id);

if ($appointment_id <= 0) {
    die("ไม่พบรหัสนัดหมาย");
}

/* =========================
   บันทึกการรักษา
========================= */
if (isset($_POST['save'])) {

    $treatment_detail = trim($_POST['treatment_detail']);
    $diagnosis = trim($_POST['diagnosis']);
    $medicine_ids = $_POST['medicine_id'] ?? [];
    $qtys = $_POST['qty'] ?? [];

    if ($treatment_detail == "" || $diagnosis == "") {
        $_SESSION['error'] = "กรุณากรอกผลตรวจและวินิจฉัย";
        header("Location: check.php?appointment_id=".$appointment_id);
        exit();
    }

    try {

        mysqli_begin_transaction($conn);

        $check = mysqli_query(
            $conn,
            "SELECT treatment_id FROM treatments 
             WHERE appointment_id = $appointment_id"
        );

        if (mysqli_num_rows($check) > 0) {
            throw new Exception("นัดหมายนี้ถูกบันทึกแล้ว");
        }

        /* บันทึก treatment */
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO treatments 
             (appointment_id, diagnosis, treatment_detail) 
             VALUES (?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "iss",
            $appointment_id,
            $diagnosis,
            $treatment_detail
        );

        mysqli_stmt_execute($stmt);

        $treatment_id = mysqli_insert_id($conn);

        /* วนลูปจ่ายยา */
        for ($i = 0; $i < count($medicine_ids); $i++) {

            $medicine_id = intval($medicine_ids[$i]);
            $qty = intval($qtys[$i]);

            if ($medicine_id <= 0 || $qty <= 0) continue;

            $result_med = mysqli_query(
                $conn,
                "SELECT stock, price 
                 FROM medicines 
                 WHERE medicine_id = $medicine_id 
                 FOR UPDATE"
            );

            $medicine = mysqli_fetch_assoc($result_med);

            if (!$medicine) {
                throw new Exception("ไม่พบยาในระบบ");
            }

            if ($medicine['stock'] < $qty) {
                throw new Exception("ยาในคลังไม่พอ");
            }

            $price = $medicine['price'];
            $total_price = $price * $qty;

            $stmt2 = mysqli_prepare(
                $conn,
                "INSERT INTO prescriptions 
                (treatment_id, medicine_id, quantity, price, total_price) 
                VALUES (?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt2,
                "iiidd",
                $treatment_id,
                $medicine_id,
                $qty,
                $price,
                $total_price
            );

            mysqli_stmt_execute($stmt2);

            mysqli_query(
                $conn,
                "UPDATE medicines 
                 SET stock = stock - $qty 
                 WHERE medicine_id = $medicine_id"
            );
        }

        /* อัปเดตสถานะ */
        mysqli_query(
            $conn,
            "UPDATE appointments 
             SET status = 'ตรวจแล้ว' 
             WHERE appointment_id = $appointment_id"
        );

        mysqli_commit($conn);

        header("Location: appointment.php?updated=1");
        exit();

    } catch (Exception $e) {

        mysqli_rollback($conn);
        $_SESSION['error'] = $e->getMessage();
        header("Location: check.php?appointment_id=".$appointment_id);
        exit();
    }
}

/* =========================
   ดึงข้อมูลนัดหมาย
========================= */
$sql = "SELECT a.*, p.first_name, p.last_name,
        p.birth_date, p.drug_allergy, p.medical_condition
        FROM appointments a
        JOIN patients p ON a.patient_id = p.patient_id
        WHERE a.appointment_id = $appointment_id";

$result = mysqli_query($conn, $sql);
$apm = mysqli_fetch_assoc($result);

if (!$apm) {
    die("ไม่พบข้อมูลนัดหมาย");
}

$medicines = mysqli_query(
    $conn,
    "SELECT * FROM medicines ORDER BY medicine_name"
);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>ตรวจรักษา</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

<h2>ตรวจรักษาคนไข้</h2>

<div class="card">
    <h3>ข้อมูลคนไข้</h3>
    <p>
    <strong>ชื่อ:</strong>
    <?= htmlspecialchars($apm['first_name']." ".$apm['last_name']) ?><br>

    <strong>อาการ:</strong>
    <?= htmlspecialchars($apm['symptoms'] ?? '-') ?><br>

    <strong>แพ้ยา:</strong>
    <span class="danger">
        <?= htmlspecialchars($apm['drug_allergy'] ?? '-') ?>
    </span>
    </p>
</div>

<br>

<div class="card">
<form method="post">
<input type="hidden" name="appointment_id" value="<?= $appointment_id ?>">

<label>ผลตรวจ:</label><br>
<textarea name="treatment_detail" class="input-area"></textarea>
<br><br>

<label>วินิจฉัย:</label><br>
<input type="text" name="diagnosis" class="input-text">
<br><br>

<label>ยา:</label>
<select name="medicine_id[]" class="input-select">
<?php while($m = mysqli_fetch_assoc($medicines)){ ?>
<option value="<?= $m['medicine_id'] ?>">
<?= $m['medicine_name'] ?> (คงเหลือ <?= $m['stock'] ?>)
</option>
<?php } ?>
</select>

<label>จำนวน:</label>
<input type="number" name="qty[]" value="1" min="1" class="input-small">

<br><br>
<button type="submit" name="save" class="btn-primary">บันทึกการรักษา</button>

</form>
</div>

<br>
<a class="btn-secondary" href="appointment.php"> กลับ</a>

</div>

</body>
</html>