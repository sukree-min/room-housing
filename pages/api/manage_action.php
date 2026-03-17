<?php
// api/manage_action.php
require_once __DIR__ . '/../../includes/auth_session.php';
require_once __DIR__ . '/../../includes/config.php';

requireRole(['1', '3', '4']); 

if ($_SERVER['REQUEST_METHOD'] == 'POST' || isset($_GET['action'])) {
    
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $status = 'error';
    $message = 'เกิดข้อผิดพลาด';
    
    // ตั้งค่ากลับไปหน้าไหน
    $redirect_to = '../housing_dashboard.php';

    try {
        // ==========================================
        // 1. ADD BUILDING (เพิ่มอาคาร)
        // ==========================================
        if ($action == 'add_building') {
            $redirect_to = '../manage_building.php';
            
            $build_id = $_POST['build_id'];
            $build_type = $_POST['build_type'];
            $build_img = '';
            
            // อัพโหลดรูปภาพถ้ามี
            if (isset($_FILES['build_img']) && $_FILES['build_img']['error'] == UPLOAD_ERR_OK) {
                // ... ถ้าจะทำให้สมบูรณ์ควรตรวจสอบประเภทไฟล์ด้วย (แต่สำหรับงานนี้ อัพแบบง่ายไปก่อน)
                $target_dir = "../images/";
                if(!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
                
                $fileName = time() . '_' . basename($_FILES["build_img"]["name"]);
                $target_file = $target_dir . $fileName;
                
                if (move_uploaded_file($_FILES["build_img"]["tmp_name"], $target_file)) {
                    $build_img = $fileName;
                }
            }

            $sql = "INSERT INTO tbl_build (build_id, build_type, build_img) VALUES (:id, :type, :img)";
            $stmt = $conn_kkdoc->prepare($sql);
            $stmt->execute([
                ':id' => $build_id,
                ':type' => $build_type,
                ':img' => $build_img
            ]);
            
            $status = 'success';
            $message = 'เพิ่มอาคารเรียบร้อยแล้ว';

        // ==========================================
        // 2. DELETE BUILDING (ลบอาคาร)
        // ==========================================
        } elseif ($action == 'delete_building') {
            $redirect_to = '../manage_building.php';
            $id = $_GET['id'];
            
            $sql = "DELETE FROM tbl_build WHERE b_id = :id";
            $stmt = $conn_kkdoc->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            $status = 'success';
            $message = 'ลบข้อมูลอาคารเรียบร้อยแล้ว';

        // ==========================================
        // 3. ADD ROOM (เพิ่มห้องพัก)
        // ==========================================
        } elseif ($action == 'add_room') {
            $redirect_to = '../manage_room.php';
            
            $build_id = $_POST['build_id'];
            $room_number = $_POST['room_number'];
            
            // ตรวจสอบห้องซ้ำ
            $checkSql = "SELECT * FROM tbl_room_build WHERE build_id = :b_id AND room_number = :r_num";
            $stmtCheck = $conn_kkdoc->prepare($checkSql);
            $stmtCheck->execute([':b_id' => $build_id, ':r_num' => $room_number]);
            
            if($stmtCheck->rowCount() > 0) {
                $status = 'error';
                $message = 'ห้องพักนี้มีอยู่ในระบบแล้ว';
            } else {
                $sql = "INSERT INTO tbl_room_build (build_id, room_number) VALUES (:b_id, :r_num)";
                $stmt = $conn_kkdoc->prepare($sql);
                $stmt->execute([
                    ':b_id' => $build_id,
                    ':r_num' => $room_number
                ]);
                
                $status = 'success';
                $message = 'เพิ่มห้องพักเรียบร้อยแล้ว';
            }

        // ==========================================
        // 4. DELETE ROOM (ลบห้องพัก)
        // ==========================================
        } elseif ($action == 'delete_room') {
            $redirect_to = '../manage_room.php';
            $id = $_GET['id'];
            
            $sql = "DELETE FROM tbl_room_build WHERE r_id = :id";
            $stmt = $conn_kkdoc->prepare($sql);
            $stmt->execute([':id' => $id]);
            
            $status = 'success';
            $message = 'ลบข้อมูลห้องพักเรียบร้อยแล้ว';

        // ==========================================
        // 5. EDIT BUILDING (แก้ไขอาคาร)
        // ==========================================
        } elseif ($action == 'edit_building') {
            $redirect_to = '../manage_building.php';
            
            $b_id = $_POST['b_id'];
            $build_id = $_POST['build_id'];
            $build_type = $_POST['build_type'];
            
            // อัพโหลดรูปภาพถ้ามี
            if (isset($_FILES['build_img']) && $_FILES['build_img']['error'] == UPLOAD_ERR_OK) {
                $target_dir = "../images/";
                if(!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
                
                $fileName = time() . '_' . basename($_FILES["build_img"]["name"]);
                $target_file = $target_dir . $fileName;
                
                if (move_uploaded_file($_FILES["build_img"]["tmp_name"], $target_file)) {
                    $sql = "UPDATE tbl_build SET build_id = :id, build_type = :type, build_img = :img WHERE b_id = :b_id";
                    $stmt = $conn_kkdoc->prepare($sql);
                    $stmt->execute([
                        ':id' => $build_id,
                        ':type' => $build_type,
                        ':img' => $fileName,
                        ':b_id' => $b_id
                    ]);
                }
            } else {
                // ไม่มีรูปภาพใหม่ อัพเดตแค่ข้อมูล
                $sql = "UPDATE tbl_build SET build_id = :id, build_type = :type WHERE b_id = :b_id";
                $stmt = $conn_kkdoc->prepare($sql);
                $stmt->execute([
                    ':id' => $build_id,
                    ':type' => $build_type,
                    ':b_id' => $b_id
                ]);
            }
            
            $status = 'success';
            $message = 'แก้ไขข้อมูลอาคารเรียบร้อยแล้ว';

        // ==========================================
        // 6. EDIT ROOM (แก้ไขห้องพัก)
        // ==========================================
        } elseif ($action == 'edit_room') {
            $redirect_to = '../manage_room.php';
            
            $r_id = $_POST['r_id'];
            $build_id = $_POST['build_id'];
            $room_number = $_POST['room_number'];
            
            // ตรวจสอบห้องซ้ำ (นอกจากห้องตัวเอง)
            $checkSql = "SELECT * FROM tbl_room_build WHERE build_id = :b_id AND room_number = :r_num AND r_id != :r_id";
            $stmtCheck = $conn_kkdoc->prepare($checkSql);
            $stmtCheck->execute([':b_id' => $build_id, ':r_num' => $room_number, ':r_id' => $r_id]);
            
            if($stmtCheck->rowCount() > 0) {
                $status = 'error';
                $message = 'ไม่สามารถแก้ไขได้ เนื่องจากห้องพักนี้มีอยู่ในอาคารนี้แล้ว';
            } else {
                $sql = "UPDATE tbl_room_build SET build_id = :b_id, room_number = :r_num WHERE r_id = :r_id";
                $stmt = $conn_kkdoc->prepare($sql);
                $stmt->execute([
                    ':b_id' => $build_id,
                    ':r_num' => $room_number,
                    ':r_id' => $r_id
                ]);
                
                $status = 'success';
                $message = 'แก้ไขข้อมูลห้องพักเรียบร้อยแล้ว';
            }
        }

    } catch (PDOException $e) {
        $status = 'error';
        $message = 'Database Error: ' . $e->getMessage();
    }

    header("Location: {$redirect_to}?status={$status}&msg=" . urlencode($message));
    exit();
}
?>
