<?php
session_start();
include 'db.php';

if(isset($_POST['register'])){

    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $specialty  = trim($_POST['specialty']);
    $phone      = trim($_POST['phone']);
    $password   = trim($_POST['password']);

    
    if(empty($first_name) || empty($last_name) || empty($specialty) || empty($phone) || empty($password)){
        echo "กรุณากรอกข้อมูลให้ครบ";
        exit();
    }

    
    $check = $conn->prepare("SELECT doctor_id FROM doctors WHERE phone=?");
    $check->bind_param("s",$phone);
    $check->execute();
    $result = $check->get_result();

    if($result->num_rows > 0){
        echo "เบอร์โทรนี้ถูกใช้แล้ว";
        exit();
    }


    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    
    $stmt = $conn->prepare("INSERT INTO doctors 
        (first_name, last_name, specialty, phone, password) 
        VALUES (?,?,?,?,?)");

    $stmt->bind_param("sssss",
        $first_name,
        $last_name,
        $specialty,
        $phone,
        $hashed_password
    );

    if($stmt->execute()){
        echo "สมัครหมอสำเร็จ <br>";
        echo "<a href='login_doctor.php'>ไปหน้าเข้าสู่ระบบ</a>";
    }else{
        echo "เกิดข้อผิดพลาดในการสมัคร";
    }
}
?>

<h2>สมัครหมอ</h2>
<form method="post">
    ชื่อ: <input type="text" name="first_name" required><br><br>
    นามสกุล: <input type="text" name="last_name" required><br><br>
    ความเชี่ยวชาญ: <input type="text" name="specialty" required><br><br>
    เบอร์โทร: <input type="text" name="phone" required><br><br>
    รหัสผ่าน: <input type="password" name="password" required><br><br>

    <button type="submit" name="register">สมัคร</button>
</form>