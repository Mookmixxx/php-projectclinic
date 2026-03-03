<?php
session_start();
include 'db.php';

if(isset($_POST['register'])){

    $first = trim($_POST['first_name']);
    $last  = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];

    if(empty($first) || empty($last) || empty($phone) || empty($password)){
        $msg = "กรุณากรอกข้อมูลให้ครบ";
    } else {

        // เข้ารหัสรหัสผ่าน
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        /* ======================
           เช็คเบอร์ซ้ำ (ปลอดภัย)
        ====================== */
        $check = $conn->prepare("SELECT patient_id FROM patients WHERE phone=?");
        $check->bind_param("s", $phone);
        $check->execute();
        $check->store_result();

        if($check->num_rows > 0){
            $msg = "เบอร์นี้ถูกใช้แล้ว";
        } else {

            /* ======================
               INSERT แบบปลอดภัย
            ====================== */
            $stmt = $conn->prepare("
                INSERT INTO patients(first_name,last_name,phone,password)
                VALUES(?,?,?,?)
            ");

            $stmt->bind_param("ssss", $first, $last, $phone, $hashedPassword);

            if($stmt->execute()){
                $success = "สมัครสมาชิกสำเร็จ กรุณาเข้าสู่ระบบ";
            } else {
                $msg = "สมัครไม่สำเร็จ";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>สมัครสมาชิก - กระวนกระวายคลินิก</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

<h2>สมัครสมาชิก</h2>

<?php 
if(isset($msg)) echo "<p class='error'>$msg</p>";
if(isset($success)) echo "<p class='success'>$success</p>";
?>

<form method="post">

<div class="input-group">
<input type="text" name="first_name" placeholder="ชื่อ" required>
</div>

<div class="input-group">
<input type="text" name="last_name" placeholder="นามสกุล" required>
</div>

<div class="input-group">
<input type="text" name="phone" placeholder="เบอร์โทร" required pattern="[0-9]{10}">
</div>

<div class="input-group">
<input type="password" name="password" id="password" placeholder="รหัสผ่าน" required minlength="6">
<span class="toggle-password" onclick="togglePass()">ดูรหัสผ่าน</span>
</div>

<button type="submit" name="register">สมัครสมาชิก</button>

</form>

<br>
<center>
<a href="login.php">มีบัญชีแล้ว? เข้าสู่ระบบ</a>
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