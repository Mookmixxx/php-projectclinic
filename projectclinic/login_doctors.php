<?php
session_start();
include 'db.php';

if(isset($_POST['login'])){

    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT * FROM doctors WHERE phone=?");
    $stmt->bind_param("s", $phone);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0){

        $row = $result->fetch_assoc();

        if(password_verify($password, $row['password'])){

            $_SESSION['doctor_id'] = $row['doctor_id'];
            $_SESSION['doctor_name'] = $row['first_name']." ".$row['last_name'];

            // ✅ ไปหน้าตารางนัดของหมอ
            header("Location: appointment.php");
            exit();

        } else {
            $error = "รหัสผ่านไม่ถูกต้อง";
        }

    } else {
        $error = "ไม่พบข้อมูลหมอ";
    }

    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>เข้าสู่ระบบหมอ</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
<h1>Clinic System</h1>
<h2>เข้าสู่ระบบหมอ</h2>

<?php if(isset($error)) echo "<div class='error'>$error</div>"; ?>

<form method="post">
<label>เบอร์โทร</label>
<input type="text" name="phone" required pattern="[0-9]{10}">

<label>รหัสผ่าน</label>
<input type="password" name="password" required>

<button name="login">เข้าสู่ระบบ</button>
</form>

<br>
<center>
<a href="login.php"> กลับหน้าเข้าสู่ระบบผู้ป่วย</a>
</center>

</div>
</body>
</html>