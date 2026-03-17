<?php
// api/housing_action.php
require_once __DIR__ . '/../../includes/auth_session.php';
require_once __DIR__ . '/../../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $status = 'error';
    $message = 'เกิดข้อผิดพลาด';

    try {
        // ==========================================
        // 1. CHECK-IN (เข้าพัก)
        // ==========================================
        if (isset($_POST['action']) && $_POST['action'] == 'checkin') {
            
            // [แก้ไข] รับค่าจาก fname1 (ตามที่ตั้งใน HTML)
            $p_fname  = $_POST['fname'];        // ผู้เข้าพักที่ 1
            $p_fname1 = isset($_POST['fname1']) ? $_POST['fname1'] : ''; // ผู้เข้าพักที่ 2

            // เช็คชื่อซ้ำ: (ตรงกับ fname หรือ fname1) และ (ยังไม่ออก หรือ วันออกยังมาไม่ถึง)
            $sqlCheck = "SELECT room_number, fname, fname1 FROM tbl_homef 
                         WHERE (fname = :check_name OR fname1 = :check_name) 
                         AND (tdate IS NULL OR tdate > CURDATE())";
            
            $stmtCheck = $conn_kkdoc->prepare($sqlCheck);

            // --- A. ตรวจสอบคนแรก ---
            $stmtCheck->execute([':check_name' => $p_fname]);
            if ($stmtCheck->rowCount() > 0) {
                $row = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                $msg = "คุณ " . $p_fname . " มีการจองอยู่แล้วที่ห้อง " . $row['room_number'];
                header("Location: ../housing_dashboard.php?status=error&msg=" . urlencode($msg));
                exit();
            }

            // --- B. ตรวจสอบคนที่สอง (ถ้ามี) ---
            if (!empty($p_fname1)) {
                $stmtCheck->execute([':check_name' => $p_fname1]);
                if ($stmtCheck->rowCount() > 0) {
                    $row = $stmtCheck->fetch(PDO::FETCH_ASSOC);
                    $msg = "คุณ " . $p_fname1 . " มีการจองอยู่แล้วที่ห้อง " . $row['room_number'];
                    header("Location: ../housing_dashboard.php?status=error&msg=" . urlencode($msg));
                    exit();
                }
            }

            // บันทึกข้อมูล
            $sql = "INSERT INTO tbl_homef (build, room_number, user_stamp, fname, fname1, phone, sdate, date_stamp, note) 
                    VALUES (:build, :room_number, :user_stamp, :fname, :fname1, :phone, :sdate, NOW(), :note)";
            
            $stmt = $conn_kkdoc->prepare($sql);
            $stmt->execute([
                ':build'       => $_POST['build_id'],
                ':room_number' => $_POST['room_number'],
                ':user_stamp'  => $_SESSION['first_name'] ?? 'system',
                ':fname'       => $p_fname,
                ':fname1'      => $p_fname1, // เก็บชื่อคนที่ 2 ลง column fname1
                ':phone'       => $_POST['phone'],
                ':sdate'       => $_POST['sdate'],
                ':note'        => $_POST['note']
            ]);
            
            $status = 'success'; 
            $message = 'บันทึกเข้าพักเรียบร้อย';

        // ==========================================
        // 2. CHECK-OUT (แจ้งออก)
        // ==========================================
        } elseif (isset($_POST['action']) && $_POST['action'] == 'checkout') {
             
             $sql = "UPDATE tbl_homef SET tdate = :tdate WHERE h_id = :h_id";
             $stmt = $conn_kkdoc->prepare($sql);
             $stmt->execute([':tdate' => $_POST['checkout_date'], ':h_id' => $_POST['h_id']]);
             
             $status = 'success'; 
             $message = 'แจ้งออกเรียบร้อย';

        // ==========================================
        // 3. DELETE (ลบข้อมูล - กรณีจองผิด)
        // ==========================================
        } elseif (isset($_POST['action']) && $_POST['action'] == 'delete') {
            
            $h_id = $_POST['h_id'];

            // ใช้ DELETE เพื่อลบแถวออกจากฐานข้อมูลถาวร
            $sql = "DELETE FROM tbl_homef WHERE h_id = :h_id";
            $stmt = $conn_kkdoc->prepare($sql);
            
            try {
                $stmt->execute([':h_id' => $h_id]);
                
                $status = 'success';
                $message = 'ลบข้อมูลการจองเรียบร้อยแล้ว';
            } catch (PDOException $e) {
                $status = 'error';
                $message = 'ลบข้อมูลไม่สำเร็จ: ' . $e->getMessage();
            }

        // ==========================================
        // 4. MAINTENANCE (แจ้งซ่อม)
        // ==========================================
        } elseif (isset($_POST['action']) && $_POST['action'] == 'maintenance') {
            
            $sql = "INSERT INTO tbl_homef (build, room_number, user_id, user_stamp, fname, sdate, date_stamp) 
                    VALUES (:build, :room_number, 'MAINTENANCE', :user_stamp, :note, NOW(), NOW())";
            
            $stmt = $conn_kkdoc->prepare($sql);
            $stmt->execute([
                ':build'       => $_POST['build_id'],
                ':room_number' => $_POST['room_number'],
                ':user_stamp'  => $_SESSION['first_name'] ?? 'system',
                ':note'        => $_POST['note']
            ]);

            $status = 'success';
            $message = 'ตั้งสถานะเป็นปิดปรับปรุงเรียบร้อยแล้ว';

        // ==========================================
        // 5. FINISH MAINTENANCE (ซ่อมเสร็จ)
        // ==========================================
        } elseif (isset($_POST['action']) && $_POST['action'] == 'finish_maintenance') {
            
            // อัปเดตวันออกเป็นเมื่อวาน เพื่อให้ห้องว่างวันนี้
            $yesterday = date('Y-m-d', strtotime("-1 days"));
            $sql = "UPDATE tbl_homef SET tdate = :tdate WHERE h_id = :h_id";
            
            $stmt = $conn_kkdoc->prepare($sql);
            $stmt->execute([
                ':tdate' => $yesterday, 
                ':h_id'  => $_POST['h_id']
            ]);

            $status = 'success';
            $message = 'เปิดใช้งานห้องพักเรียบร้อยแล้ว';
        }

    } catch (PDOException $e) {
        $status = 'error';
        $message = 'Database Error: ' . $e->getMessage();
    }

    // Redirect กลับหน้า Dashboard
    header("Location: ../housing_dashboard.php?status=$status&msg=" . urlencode($message));
    exit();
}
?>