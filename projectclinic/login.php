<?php
session_start();
include 'db.php';

/* =========================
   LOGIN PROCESS (PATIENT)
========================= */
if(isset($_POST['login'])){

    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);

    if(empty($phone) || empty($password)){
        $msg = "กรุณากรอกข้อมูลให้ครบ";
    } else {

        $stmt = $conn->prepare("SELECT * FROM patients WHERE phone=? LIMIT 1");
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows === 1){

            $row = $result->fetch_assoc();

            if(password_verify($password, $row['password'])){

                // ล้าง session เดิมก่อน
                session_regenerate_id(true);

                $_SESSION['patient_id'] = $row['patient_id'];
                $_SESSION['name'] = $row['first_name']." ".$row['last_name'];
                $_SESSION['role'] = "patient";

                header("Location: dashboard.php");
                exit();

            } else {
                $msg = "รหัสผ่านไม่ถูกต้อง";
            }

        } else {
            $msg = "ไม่พบผู้ใช้งาน";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>เข้าสู่ระบบ - กระวนกระวายคลินิก</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

<h1>Clinic System</h1>
<h2>เข้าสู่ระบบผู้ป่วย</h2>

<?php if(isset($msg)) echo "<div class='error'>$msg</div>"; ?>

<form method="post">

<div class="input-group">
<label>เบอร์โทร</label>
<input type="text" name="phone" required pattern="[0-9]{10}">
</div>

<div class="input-group">
<label>รหัสผ่าน</label>
<input type="password" name="password" id="password" required>
<span class="toggle-password" onclick="togglePass()">ดูรหัสผ่าน</span>
</div>

<button type="submit" name="login">เข้าสู่ระบบ</button>

</form>

<br>

<center>
<a href="register.php">ยังไม่มีบัญชี? สมัครสมาชิก</a>
<br><br>
<a href="login_doctors.php"> เข้าสู่ระบบสำหรับหมอ</a>
</center>

</div>

<script>
function togglePass(){
    let pass = document.getElementById("password");
    pass.type = (pass.type === "password") ? "text" : "password";
}
</script>

</body>
</html>