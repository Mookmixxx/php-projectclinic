<?php
session_start();

/* ================= CONNECT DB ================= */
$conn = mysqli_connect("localhost", "root", "", "clinic");
mysqli_set_charset($conn, "utf8mb4");

if (!$conn) {
    die("เชื่อมต่อฐานข้อมูลไม่ได้");
}

/* ================= รับ appointment_id ================= */
$appointment_id = $_GET['appointment_id'] ?? $_POST['appointment_id'] ?? 0;
$appointment_id = intval($appointment_id);

if ($appointment_id <= 0) {
    die("ไม่พบรหัสนัดหมาย");
}

/* ================= ดึงค่ายารวม ================= */
$sql_total = "
SELECT IFNULL(SUM(total_price),0) AS medicine_total
FROM prescriptions p
JOIN treatments t ON p.treatment_id = t.treatment_id
WHERE t.appointment_id = $appointment_id
";

$result_total = mysqli_query($conn, $sql_total);
$data_total = mysqli_fetch_assoc($result_total);
$medicine_total = floatval($data_total['medicine_total']);

/* ================= เมื่อกดชำระเงิน ================= */
if (isset($_POST['pay'])) {

    $service_fee = floatval($_POST['service_fee']);
    $grand_total = $medicine_total + $service_fee;

    mysqli_query($conn, "
        INSERT INTO payments
        (appointment_id, medicine_total, service_fee, grand_total)
        VALUES
        ($appointment_id, $medicine_total, $service_fee, $grand_total)
    ");

    mysqli_query($conn, "
        UPDATE appointments
        SET status = 'ชำระแล้ว'
        WHERE appointment_id = $appointment_id
    ");

    $_SESSION['success'] = "ชำระเงินเรียบร้อย ยอดรวม " . number_format($grand_total,2) . " บาท";

    header("Location: appointment.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ชำระเงิน</title>

<style>
body {
    font-family: 'Sarabun', sans-serif;
    background: linear-gradient(135deg, #e3f2fd, #f4f6f9);
    margin: 0;
}

.container {
    width: 420px;
    margin: 80px auto;
    background: white;
    padding: 35px;
    border-radius: 18px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    text-align: center;
}

h2 {
    color: #1565c0;
    margin-bottom: 25px;
}

.success {
    background: #e8f5e9;
    color: #2e7d32;
    padding: 10px;
    border-radius: 8px;
    margin-bottom: 15px;
    font-weight: bold;
}

.form-group {
    margin: 18px 0;
    text-align: left;
}

label {
    font-weight: bold;
    display: block;
    margin-bottom: 6px;
}

input {
    width: 100%;
    padding: 10px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 14px;
}

input:focus {
    outline: none;
    border-color: #42a5f5;
    box-shadow: 0 0 5px rgba(66,165,245,0.4);
}

hr {
    margin: 25px 0;
}

.total-box {
    font-size: 20px;
    font-weight: bold;
    color: #0d47a1;
    margin-bottom: 20px;
}

button {
    background: #1e88e5;
    color: white;
    padding: 10px 25px;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-size: 15px;
    transition: 0.3s;
}

button:hover {
    background: #1565c0;
    transform: scale(1.05);
}

.back-link {
    display: inline-block;
    margin-top: 20px;
    color: #6a1b9a;
    text-decoration: none;
    font-weight: bold;
}

.back-link:hover {
    text-decoration: underline;
}
</style>

<script>
function calculateTotal() {
    let medicine = <?= $medicine_total ?>;
    let service = parseFloat(document.getElementById("service_fee").value) || 0;
    let total = medicine + service;

    document.getElementById("grand_total").innerHTML =
        "รวมทั้งหมด: " + total.toFixed(2) + " บาท";
}
</script>

</head>
<body>

<div class="container">

<h2>สรุปค่าใช้จ่าย</h2>

<?php
if (isset($_SESSION['success'])) {
    echo "<div class='success'>";
    echo $_SESSION['success'];
    echo "</div>";
    unset($_SESSION['success']);
}
?>

<form method="post">

<input type="hidden" name="appointment_id" value="<?= $appointment_id ?>">

<div class="form-group">
<label>ค่ายารวม</label>
<input type="text" value="<?= number_format($medicine_total,2) ?>" readonly>
</div>

<div class="form-group">
<label>ค่าตรวจ</label>
<input type="number" id="service_fee" name="service_fee"
step="0.01" required oninput="calculateTotal()">
</div>

<hr>

<div class="total-box" id="grand_total">
รวมทั้งหมด: <?= number_format($medicine_total,2) ?> บาท
</div>

<button type="submit" name="pay">
ยืนยันชำระเงิน
</button>

</form>

<a href="appointment.php" class="back-link">
← กลับหน้าตารางนัด
</a>

</div>

</body>
</html>