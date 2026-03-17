<?php
// api/housing_action.php
require_once __DIR__ . '/../../includes/auth_session.php';
require_once __DIR__ . '/../../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $status = 'error';
    $message = 'เกิดข้อผิดพลาดที่ไม่ทราบสาเหตุ';

    try {
        if (isset($_POST['action']) && $_POST['action'] == 'checkin') {
            // ==========================================
            // 🟢 ส่วนบันทึกเข้าพัก (Check-in)
            // ==========================================
            
            $fname = $_POST['fname'];
            $room_number = $_POST['room_number'];
            $sdate = $_POST['sdate'];

            // --- 1. เช็คว่าชื่อนี้ กำลังเข้าพักอยู่หรือไม่? (Prevent Duplicate) ---
            // เงื่อนไข: ค้นหาชื่อนี้ ที่ tdate ยังเป็น NULL (ยังไม่ออก) หรือ tdate ยังไม่ถึงวันนี้
            $checkSql = "SELECT room_number, build FROM tbl_homef 
                         WHERE fname = :fname 
                         AND (tdate IS NULL OR tdate >= :today)";
            
            $checkStmt = $conn_kkdoc->prepare($checkSql);
            $checkStmt->execute([
                ':fname' => $fname,
                ':today' => date('Y-m-d')
            ]);
            
            if ($checkStmt->rowCount() > 0) {
                // เจอข้อมูลซ้ำ!
                $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
                $status = 'error';
                $message = "คุณ $fname \nกำลังเข้าพักอยู่ที่ห้อง " . $existing['room_number'] . " ครับ\n(ไม่สามารถจองซ้ำได้)";
                
                // ส่งกลับทันที ไม่บันทึกซ้ำ
                header("Location: ../housing_dashboard.php?status=$status&msg=" . urlencode($message));
                exit();
            }

            // --- 2. ถ้าไม่ซ้ำ ก็บันทึกตามปกติ ---
            $sql = "INSERT INTO tbl_homef (build, room_number, user_stamp, fname, phone, sdate, date_stamp) 
                    VALUES (:build, :room_number, :user_stamp, :fname, :phone, :sdate, NOW())";
            
            $stmt = $conn_kkdoc->prepare($sql);
            $stmt->execute([
                ':build'       => $_POST['build_id'],
                ':room_number' => $room_number,
                ':user_stamp'  => $_SESSION['first_name'] ?? 'system',
                ':fname'       => $fname,
                ':phone'       => $_POST['phone'],
                ':sdate'       => $sdate
            ]);

            $status = 'success';
            $message = 'บันทึกเข้าพักเรียบร้อยแล้ว';

        } elseif (isset($_POST['action']) && $_POST['action'] == 'checkout') {
            // ==========================================
            // 🔴 ส่วนแจ้งย้ายออก (Check-out)
            // ==========================================
            
            // เมื่ออัปเดต tdate ระบบ Dashboard จะตรวจสอบเองอัตโนมัติ 
            // ว่าถ้าวันนี้ > tdate ห้องจะกลายเป็นสีเขียว (ว่าง)
            $sql = "UPDATE tbl_homef SET tdate = :tdate WHERE h_id = :h_id";
            
            $stmt = $conn_kkdoc->prepare($sql);
            $stmt->execute([
                ':tdate' => $_POST['checkout_date'],
                ':h_id'  => $_POST['h_id']
            ]);

            $status = 'success';
            $message = 'บันทึกแจ้งออกเรียบร้อยแล้ว ห้องจะว่างหลังจากวันที่ระบุ';
        }

    } catch (PDOException $e) {
        $status = 'error';
        $message = 'Database Error: ' . $e->getMessage();
    }

    header("Location: ../housing_dashboard.php?status=$status&msg=" . urlencode($message));
    exit();
} else {
    header("Location: ../housing_dashboard.php");
    exit();
}
?>