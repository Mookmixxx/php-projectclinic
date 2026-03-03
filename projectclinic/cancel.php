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

if(isset($_POST['appointment_id'])){

    $appointment_id = intval($_POST['appointment_id']);
    $patient_id = $_SESSION['patient_id'];

    /* =========================
       ลบเฉพาะนัดของตัวเอง
    ========================== */
    $stmt = $conn->prepare("
        DELETE FROM appointments 
        WHERE appointment_id=? 
        AND patient_id=?
    ");

    $stmt->bind_param("ii", $appointment_id, $patient_id);

    if($stmt->execute()){
        header("Location: dashboard.php");
        exit();
    } else {
        echo "ยกเลิกไม่สำเร็จ";
    }

    $stmt->close();

} else {
    header("Location: dashboard.php");
    exit();
}
?>