<?php
// housing_dashboard.php
require_once __DIR__ . '/../includes/auth_session.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/thaidate.php';

requireRole(['1', '3', '4']); 

// 1. ดึงข้อมูลอาคาร
$sql_buildings = "SELECT * FROM tbl_build ORDER BY b_id ASC";
$stmt_b = $conn_kkdoc->prepare($sql_buildings); 
$stmt_b->execute();
$buildings = $stmt_b->fetchAll(PDO::FETCH_ASSOC);

// 2. ดึงข้อมูลสถานะห้องพักปัจจุบัน
$currentDate = date('Y-m-d');
$sql_occupied = "SELECT h.*, b.build_type 
                 FROM tbl_homef h
                 JOIN tbl_build b ON h.build = b.b_id
                 WHERE (h.tdate IS NULL OR h.tdate >= :curdate)";
$stmt_o = $conn_kkdoc->prepare($sql_occupied);
$stmt_o->execute([':curdate' => $currentDate]);
$occupied_raw = $stmt_o->fetchAll(PDO::FETCH_ASSOC);

$occupied_rooms = [];
foreach ($occupied_raw as $occ) {
    $key = $occ['build'] . '-' . $occ['room_number'];
    $occupied_rooms[$key] = $occ;
}

function getRoomsByBuilding($conn_kkdoc, $b_id) {
    $sql = "SELECT * FROM tbl_room_build WHERE build_id = :bid ORDER BY room_number ASC";
    $stmt = $conn_kkdoc->prepare($sql);
    $stmt->execute([':bid' => $b_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$occupied_count = count($occupied_rooms);

// --- ส่วนดึงข้อมูลพนักงานจาก vwEmp ---
$employee_options = [];
try {
    $sqln = "SELECT Name3, Name2 FROM vwEmp ORDER BY Name2 ASC";
    $getResn = $conn_sv2->prepare($sqln);
    $getResn->execute();
    while ($rn = $getResn->fetch(PDO::FETCH_ASSOC)) {
        // Name3 = รหัส, Name2 = ชื่อ
        $employee_options[] = $rn;
    }
} catch (PDOException $e) {
    error_log("Database Error (Employee): " . $e->getMessage());
}
?>

<!doctype html>
<html lang="th">
<head>
    <title>Dashboard หอพัก Housing</title>
        <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <style>
        .room-card { transition: all 0.2s; }
        .room-card:hover { transform: translateY(-2px); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        
        /* Select2 Custom Style */
        .select2-container .select2-selection--single {
            height: 42px;
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
            display: flex;
            align-items: center;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

    <?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="py-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="md:flex md:items-center md:justify-between mb-8">
             <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    <i class="fas fa-building text-indigo-600 mr-2"></i> จัดการห้องพัก (Housing)
                </h2>
            </div>
            <div class="mt-4 flex items-center md:mt-0 md:ml-4 space-x-2">
    
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                    <span class="w-2 h-2 bg-red-500 rounded-full mr-2"></span> ไม่ว่าง (<?= $occupied_count; ?>)
                </span>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                    <span class="w-2 h-2 bg-green-500 rounded-full mr-2"></span> ว่าง
                </span>

                <div class="h-6 w-px bg-gray-300 mx-2"></div>

                <div class="relative" id="dropdownContainer">
                    <button onclick="toggleDropdown()" 
                            class="flex items-center space-x-1 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-1.5 rounded-lg text-sm shadow transition-colors">
                        <i class="fas fa-cog"></i>
                        <span>จัดการข้อมูล</span>
                        <i class="fas fa-chevron-down text-xs ml-1"></i>
                    </button>

                    <div id="adminMenu" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-50 border border-gray-100 ring-1 ring-black ring-opacity-5">
                        <a href="manage_building.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-700">
                            <i class="fas fa-building w-5 text-center mr-1 text-gray-400"></i> เพิ่มอาคาร
                        </a>
                        
                        <a href="manage_room.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-700">
                            <i class="fas fa-door-open w-5 text-center mr-1 text-gray-400"></i> เพิ่มห้องพัก
                        </a>
                        
                        <div class="border-t border-gray-100 my-1"></div>
                        
                        <a href="housing_history.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-700">
                            <i class="fas fa-history w-5 text-center mr-1 text-gray-400"></i> รายงานย้อนหลัง
                        </a>
                    </div>
                </div>

            </div>
        </div>

        <?php foreach ($buildings as $building): ?>
            <?php 
                $rooms = getRoomsByBuilding($conn_kkdoc, $building['b_id']); 
                
                // --- ตั้งค่า Path รูปภาพ ---
                // ถ้ามีชื่อไฟล์ใน DB ให้ใช้รูปนั้น, ถ้าไม่มีให้ใช้รูป Placeholder (รูปตึกฟรีจากเน็ต)
                $imgBase = "images/"; // ⚠️ แก้ไข Path นี้ให้ตรงกับโฟลเดอร์จริงของคุณ
                $imgSrc = "images/hospital.png"; // รูป Default (Icon ตึก)
                
                if (!empty($building['build_img']) && file_exists($imgBase . $building['build_img'])) {
                    $imgSrc = $imgBase . $building['build_img'];
                } elseif (!empty($building['build_img'])) {
                    // กรณีใส่แค่ชื่อไฟล์ แต่ไม่ได้เช็ค file_exists (หรือใช้ path นอก)
                    // $imgSrc = $imgBase . $building['build_img']; 
                    // หรือถ้าเก็บเป็น URL เต็มๆ ก็ใช้ได้เลย
                }
            ?>

            <div class="bg-white shadow-lg rounded-xl mb-10 overflow-hidden border border-gray-100">
                
                <div class="flex flex-col md:flex-row">
                    <div class="md:w-64 h-48 md:h-auto relative bg-gray-200">
                        <img src="<?= $imgSrc; ?>" alt="<?= htmlspecialchars($building['build_type']); ?>" 
                             class="w-full h-full object-cover absolute inset-0 mix-blend-multiply opacity-90 hover:opacity-100 transition-opacity">
                        
                        <div class="absolute bottom-2 left-2 bg-black bg-opacity-60 text-white text-xs px-2 py-1 rounded-md">
                            <i class="fas fa-th-large mr-1"></i> <?= count($rooms); ?> ห้อง
                        </div>
                    </div>

                    <div class="flex-1 p-6">
                        <div class="flex justify-between items-start mb-4 border-b border-gray-100 pb-2">
                            <div>
                                <h3 class="text-xl font-bold text-gray-800">
                                    <?= htmlspecialchars($building['build_type']); ?>
                                </h3>
                                <p class="text-sm text-gray-500">
                                    <i class="fas fa-map-marker-alt mr-1"></i> รหัสอาคาร: <?= $building['build_id']; ?>
                                </p>
                            </div>
                            
                            <div class="text-right text-xs text-gray-500">
                                <?php
                                    // นับยอดห้องว่าง/ไม่ว่าง ของตึกนี้เล่นๆ (Optional)
                                    $b_occupied = 0;
                                    foreach($rooms as $r) {
                                        if(isset($occupied_rooms[$building['b_id'] . '-' . $r['room_number']])) $b_occupied++;
                                    }
                                    $b_free = count($rooms) - $b_occupied;
                                ?>
                                <span class="text-green-600 font-bold"><?= $b_free; ?> ว่าง</span> / 
                                <span class="text-red-500"><?= $b_occupied; ?> ไม่ว่าง</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8 gap-3">
                            <?php foreach ($rooms as $room): ?>
                                <?php 
                                    $checkKey = $building['b_id'] . '-' . $room['room_number'];
                                    $isOccupied = isset($occupied_rooms[$checkKey]);
                                    $bookingData = $isOccupied ? $occupied_rooms[$checkKey] : null;
                                    $isMaintenance = ($isOccupied && $bookingData['user_id'] === 'MAINTENANCE');
                                    $bookingJson = $isOccupied ? htmlspecialchars(json_encode($bookingData), ENT_QUOTES, 'UTF-8') : 'null';
                                    
                                    // กำหนดสีการ์ด
                                    $cardClass = 'bg-white border-2 border-green-100 hover:border-green-400 hover:shadow-md'; 
                                    $textClass = 'text-green-700';
                                    $statusIcon = '';

                                    if ($isMaintenance) {
                                        $cardClass = 'bg-yellow-50 border-2 border-yellow-200 hover:border-yellow-400';
                                        $textClass = 'text-yellow-700';
                                        $statusIcon = '<i class="fas fa-tools absolute top-1 right-1 text-xs text-yellow-500"></i>';
                                    } elseif ($isOccupied) {
                                        $cardClass = 'bg-red-50 border-2 border-red-100 hover:border-red-300';
                                        $textClass = 'text-red-700';
                                        $statusIcon = '<i class="fas fa-user absolute top-1 right-1 text-xs text-red-400"></i>';
                                    }
                                ?>
                                
                                <div onclick='openModal(<?= $building['b_id']; ?>, "<?= $room['room_number']; ?>", <?= $bookingJson; ?>)'
                                     class="group relative cursor-pointer rounded-lg p-2 flex flex-col items-center justify-center text-center h-20 transition-all duration-200 <?= $cardClass; ?>">
                                    
                                    <?= $statusIcon; ?>
                                    
                                    <span class="text-base font-bold <?= $textClass; ?>">
                                        <?= $room['room_number']; ?>
                                    </span>

                                    <?php if ($isMaintenance): ?>
                                        <span class="text-sm bg-yellow-200 text-yellow-800 px-1 rounded mt-1">ซ่อม</span>
                                    <?php elseif ($isOccupied): ?>
                                        <p class="text-sm text-gray-600 truncate w-full mt-1"><?= mb_substr($bookingData['fname'], 0, 8) . '..'; ?></p>
                                    <?php else: ?>
                                        <span class="text-sm text-green-400 mt-1">ว่าง</span>
                                    <?php endif; ?>

                                    <?php if ($isOccupied): ?>
                                    <div class="absolute top-1/2 right-full transform -translate-y-1/2 mr-2 w-48 hidden group-hover:block z-50">
                                        <div class="bg-gray-800 text-white text-xs rounded-lg shadow-xl p-3 text-left relative">
                                            
                                            <div class="font-bold text-sm text-yellow-400 border-b border-gray-600 pb-1 mb-1 flex justify-between">
                                                <span>ห้อง <?= $room['room_number']; ?></span>
                                                <?php if($isMaintenance): ?>
                                                    <span class="text-red-400 text-sm font-normal">ปิดปรับปรุง</span>
                                                <?php else: ?>
                                                    <span class="text-green-400 text-sm font-normal">พักอยู่</span>
                                                <?php endif; ?>
                                            </div>

                                            <?php if ($isMaintenance): ?>
                                                <div class="py-1">
                                                    <p class="text-gray-300">สาเหตุการซ่อม:</p>
                                                    <p class="text-white mt-1 pl-2 border-l-2 border-yellow-500">
                                                        <?= htmlspecialchars($bookingData['fname']); ?>
                                                    </p>
                                                </div>
                                            
                                            <!-- การแสดงข้อมูล  Tooltip -->
                                            <?php else: ?>
                                                <div class="grid grid-cols-1 gap-1.5 mt-2">
                                                    <div>
                                                        <span class="text-gray-400 block text-[12px]">ผู้เข้าพัก:</span>
                                                        <span class="font-medium text-sm text-white"><?= htmlspecialchars($bookingData['fname']); ?></span>
                                                        <span class="font-medium text-sm text-white"><?= htmlspecialchars($bookingData['fname1']); ?></span>
                                                    </div>
                                                    
                                                    <div class="grid grid-cols-2 gap-2">
                                                        <div>
                                                            <span class="text-gray-400 block text-[12px]"><i class="far fa-calendar-check text-green-400"></i> เข้า</span>
                                                            <span class="text-gray-200"><?= date('d/m/y', strtotime($bookingData['sdate'])); ?></span>
                                                        </div>
                                                        <div>
                                                            <span class="text-gray-400 block text-[12px]"><i class="far fa-calendar-times text-red-400"></i> ออก</span>
                                                            <span class="text-gray-200">
                                                                <?= $bookingData['tdate'] ? date('d/m/y', strtotime($bookingData['tdate'])) : '-'; ?>
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <?php if(!empty($bookingData['phone'])): ?>
                                                        <div class="pt-1 border-t border-gray-600 mt-1">
                                                            <span class="text-gray-300"><i class="fas fa-phone-alt text-xs mr-1"></i> <?= $bookingData['phone']; ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>

                                            <div class="absolute top-1/2 left-full transform -translate-y-1/2 border-4 border-transparent border-l-gray-800"></div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <div id="checkinModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg leading-6 font-medium text-gray-900 text-center">🏠 บันทึกเข้าพักใหม่</h3>
                    <div class="mt-2 text-center text-gray-600 mb-4">
                        ห้อง: <span id="modal_room_show" class="font-bold text-indigo-600"></span>
                    </div>
                    
                    <form method="POST" action="api/housing_action.php">
                        <input type="hidden" name="action" value="checkin">
                        <input type="hidden" name="build_id" id="input_build_id">
                        <input type="hidden" name="room_number" id="input_room_number">

                        <div class="mb-3 text-left">
                            <label class="block text-sm font-medium text-gray-700">วันที่เข้าพัก (วัน-เดือน-ปี)</label>
                            <input type="date" name="sdate" required value="<?= date('d-m-Y'); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2">
                        </div>
                        
                        <div class="mb-4 text-left">
                            <label class="block text-sm font-medium text-gray-700">
                                <i class="fas fa-user mr-1 text-blue-500"></i> ผู้เข้าพักที่ 1 (ค้นหา)
                            </label>
                            <select id="employee_select" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 bg-white select2-box" style="width: 100%">
                                <option value="">-- กรุณาเลือกรายชื่อ --</option>
                                <?php foreach ($employee_options as $emp): ?>
                                    <option value="<?= htmlspecialchars($emp['Name3']); ?>">
                                        <?= htmlspecialchars($emp['Name2']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-4 text-left">
                            <label class="block text-sm font-medium text-gray-700">
                                <i class="fas fa-user mr-1 text-green-500"></i> ผู้เข้าพักที่ 2 (ค้นหา)
                            </label>
                            <select id="employee_select1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 bg-white select2-box" style="width: 100%">
                                <option value="">-- ไม่มีผู้พักร่วม --</option>
                                <?php 
                                    // ใช้ตัวแปรเดิม ($employee_options) ก็ได้ครับ ถ้าข้อมูลเหมือนกัน จะได้ไม่ต้อง query 2 รอบ
                                    foreach ($employee_options as $emp): 
                                ?>
                                    <option value="<?= htmlspecialchars($emp['Name3']); ?>">
                                        <?= htmlspecialchars($emp['Name2']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <input type="hidden" name="fname" id="input_fname">
                        <input type="hidden" name="fname1" id="input_fname1">

                        <div class="mb-3 text-left">
                            <label class="block text-sm font-medium text-gray-700">หมายเหตุ</label>
                            <textarea name="note" placeholder="ระบุหมายเหตุ" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2" required></textarea>
                        </div>

                        <div class="mb-3 text-left">
                            <label class="block text-sm font-medium text-gray-700">โทร</label>
                            <input type="number" name="phone" placeholder="ระบุโทรศัพท์" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2" required>
                        </div>

                        <div class="flex gap-2 justify-center mt-4">
                            <button type="submit" class="px-4 py-2 bg-green-600 text-white text-base font-medium rounded-md w-full shadow-sm hover:bg-green-700">บันทึก</button>
                            <button type="button" onclick="closeModals()" class="px-4 py-2 bg-gray-300 text-gray-700 text-base font-medium rounded-md w-full shadow-sm hover:bg-gray-400">ยกเลิก</button>
                        </div>
                        
                        <div class="text-center mt-3">
                            <button type="button" onclick="switchToMaintenance()" class="text-xs text-yellow-600 hover:text-yellow-800 underline">
                                <i class="fas fa-tools"></i> แจ้งปิดปรับปรุงห้องนี้
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div id="checkoutModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg leading-6 font-medium text-red-600 text-center">ข้อมูลผู้พัก / แจ้งออก</h3>

                    <div class="mt-4 bg-gray-50 p-3 rounded text-left text-sm">
                        <p><strong>ห้อง:</strong> <span id="out_room_number"></span></p>
                        <p><strong>ผู้พัก1:</strong> <span id="out_fname"></span></p>
                        <p><strong>ผู้พัก2:</strong> <span id="out_fname1"></span></p>
                        <p><strong>วันที่เข้า:</strong> <span id="out_sdate"></span></p>
                        <p><strong>วันที่ออก:</strong> <span id="out_tdate"></span></p>
                        <p><strong>หมายเหตุ:</strong> <span id="out_note"></span></p>
                    </div>

                    <form method="POST" action="api/housing_action.php" id="checkoutForm" class="mt-4 border-t pt-4">
                        <input type="hidden" name="action" id="form_action" value="checkout">
                        <input type="hidden" name="h_id" id="out_h_id">

                        <label class="block text-sm font-medium text-gray-700 text-left mb-1">วันที่ย้ายออก (ว/ด/ป) <span class="text-red-500">*</span></label>
                        <input type="date" name="checkout_date" required value="<?= date('Y-m-d'); ?>" class="block w-full rounded-md border-gray-300 shadow-sm border p-2 mb-4">

                        <div class="flex gap-2 justify-center">
                            <button type="button" onclick="confirmCheckout()" class="px-4 py-2 bg-red-600 text-white text-base font-medium rounded-md w-full shadow-sm hover:bg-red-700">
                                ยืนยันแจ้งออก
                            </button>
                            <button type="button" onclick="closeModals()" class="px-4 py-2 bg-gray-300 text-gray-700 text-base font-medium rounded-md w-full shadow-sm hover:bg-gray-400">
                                ปิด
                            </button>
                        </div>
                        
                        <div class="mt-4 pt-3 border-t border-gray-100 text-center">
                            <p class="text-xs text-gray-400 mb-1">กรณีจองผิด หรือต้องการยกเลิก</p>
                            <button type="button" onclick="confirmDelete()" class="text-xs text-red-400 hover:text-red-600 underline transition-colors">
                                <i class="fas fa-trash-alt mr-1"></i> ลบข้อมูลการจองนี้ทิ้ง
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>

        <div id="maintenanceModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <h3 class="text-lg font-medium text-yellow-600 text-center"><i class="fas fa-tools"></i> แจ้งปิดปรับปรุง</h3>
                <p class="text-center text-gray-500 text-sm mt-1">ห้อง: <span id="maint_room_number" class="font-bold"></span></p>
                
                <form method="POST" action="api/housing_action.php" class="mt-4">
                    <input type="hidden" name="action" value="maintenance">
                    <input type="hidden" name="build_id" id="maint_build_id">
                    <input type="hidden" name="room_number" id="maint_room_val">

                    <label class="block text-sm font-medium text-gray-700 text-left">สาเหตุ/รายละเอียด</label>
                    <textarea name="note" required placeholder="เช่น ท่อน้ำรั่ว, ทาสีใหม่" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 mb-4" rows="3"></textarea>

                    <div class="flex gap-2 justify-center">
                        <button type="submit" class="px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600">ยืนยัน</button>
                        <button type="button" onclick="closeModals()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">ยกเลิก</button>
                    </div>
                </form>
            </div>
        </div>

    </main>

    <script>
        // ฟังก์ชันอัปเดตค่าจาก Dropdown ลงใน Hidden Input
        function autoFillEmployee() {
            const selectBox = document.getElementById('employee_select');
            const selectBox1 = document.getElementById('employee_select1');

            // ใช้ jQuery ดึงค่า selected option
            const selectedName = $(selectBox).find(':selected').data('name');
            const selectedName1 = $(selectBox1).find(':selected').data('name');
            const selectedValue = $(selectBox).val(); // ค่าใน value=""

            if (selectedValue) {
                // ใส่ ชื่อ ลงใน fname (ไม่ต้องใส่ user_id แล้ว)
                document.getElementById('input_fname').value = selectedName;
            } else {
                document.getElementById('input_fname1').value = "";
            }
        }

        function thaiDateShort(dateStr){
            if(!dateStr) return "-";

            const months = [
                "", "ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.",
                "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค."
            ];

            const d = new Date(dateStr);
            const day = d.getDate();
            const month = months[d.getMonth()+1];
            const year = d.getFullYear() + 543;

            return day + " " + month + " " + year;
        }

        function openModal(buildId, roomNum, bookingData) {
            if (bookingData) {
                if (bookingData.user_id === 'MAINTENANCE') {
                    // ถ้าเป็นห้องซ่อม -> Alert ถามว่าซ่อมเสร็จหรือยัง
                    Swal.fire({
                        title: 'ห้องนี้ปิดปรับปรุง',
                        text: "สาเหตุ: " + bookingData.fname,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'ซ่อมเสร็จแล้ว (เปิดห้อง)',
                        cancelButtonText: 'ปิด',
                        confirmButtonColor: '#10B981'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            finishMaintenance(bookingData.h_id);
                        }
                    });
                } else {
                    // Check-out ปกติ
                    document.getElementById('out_room_number').innerText = roomNum;
                    document.getElementById('out_fname').innerText = bookingData.fname;
                    document.getElementById('out_fname1').innerText = bookingData.fname1 ? bookingData.fname1 : '-';
                    document.getElementById('out_sdate').innerText = thaiDateShort(bookingData.sdate);
                    document.getElementById('out_tdate').innerText = bookingData.tdate ? thaiDateShort(bookingData.tdate) : '-';
                    document.getElementById('out_note').innerText = bookingData.note ? bookingData.note : '-';
                    document.getElementById('out_h_id').value = bookingData.h_id;
                    document.getElementById('checkoutModal').classList.remove('hidden');
                }
            } else {
                // Check-in ปกติ
                document.getElementById('modal_room_show').innerText = roomNum;
                document.getElementById('input_build_id').value = buildId;
                document.getElementById('input_room_number').value = roomNum;
                
                // เตรียมค่าสำหรับโหมดซ่อมด้วย
                document.getElementById('maint_room_number').innerText = roomNum;
                document.getElementById('maint_build_id').value = buildId;
                document.getElementById('maint_room_val').value = roomNum;
                
                // รีเซ็ตค่า Select2 และ Hidden Input
                $('#employee_select').val(null).trigger('change');
                document.getElementById('input_fname').value = ""; 
                
                document.getElementById('checkinModal').classList.remove('hidden');
            }
        }

        function switchToMaintenance() {
            document.getElementById('checkinModal').classList.add('hidden');
            document.getElementById('maintenanceModal').classList.remove('hidden');
        }

        function finishMaintenance(hId) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'api/housing_action.php';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'finish_maintenance';
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'h_id';
            idInput.value = hId;

            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        }

        function closeModals() {
            document.getElementById('checkinModal').classList.add('hidden');
            document.getElementById('checkoutModal').classList.add('hidden');
            document.getElementById('maintenanceModal').classList.add('hidden');
        }

        function confirmCheckout() {
            Swal.fire({
                title: 'ยืนยันการแจ้งออก?',
                text: "ตรวจสอบวันที่ถูกต้องแล้วใช่หรือไม่?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ยืนยัน',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('checkoutForm').submit();
                }
            })
        }


        window.onclick = function(event) {
            let m1 = document.getElementById('checkinModal');
            let m2 = document.getElementById('checkoutModal');
            let m3 = document.getElementById('maintenanceModal');
            
            //if (event.target == m1) m1.classList.add('hidden');
            //if (event.target == m2) m2.classList.add('hidden');
           //if (event.target == m3) m3.classList.add('hidden');
        }

        window.onload = function() {
            const urlParams = new URLSearchParams(window.location.search);
            const status = urlParams.get('status');
            const msg = urlParams.get('msg');

            if (status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'เรียบร้อย!',
                    text: msg || 'ดำเนินการสำเร็จ',
                    showConfirmButton: false,
                    timer: 1500
                });
                window.history.replaceState({}, document.title, window.location.pathname);
            } else if (status === 'error') {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: msg || 'ไม่สามารถบันทึกข้อมูลได้',
                    confirmButtonText: 'ตกลง',
                    confirmButtonColor: '#d33'
                });
            }
        }

        // --- 1. ตั้งค่า Select2 ให้ค้นหาได้ ---
    $('#employee_select').select2({
        placeholder: "ค้นหาชื่อผู้เข้าพักที่ 1",
        allowClear: true,
        width: '100%'
    });

    $('#employee_select1').select2({
        placeholder: "ค้นหาชื่อผู้เข้าพักที่ 2 (ถ้ามี)",
        allowClear: true,
        width: '100%'
    });

    // --- 2. Logic เมื่อเลือกคนที่ 1 ---
    $('#employee_select').on('change', function() {
        var selectedValue = $(this).val();
        // ส่งค่าไปที่ hidden input
        $('#input_fname').val(selectedValue);
        
        // (Optional) ป้องกันไม่ให้เลือกคนเดียวกันในช่องที่ 2
        // checkDuplicate(selectedValue, 2);
    });

    // --- 3. Logic เมื่อเลือกคนที่ 2 ---
    $('#employee_select1').on('change', function() {
        var selectedValue = $(this).val();
        
        // ดึงค่าของคนที่ 1 มาเทียบ
        var person1 = $('#input_fname').val();

        // ตรวจสอบ: ถ้ามีการเลือกค่า และค่าดันไปซ้ำกับคนที่ 1
        if(selectedValue != "" && selectedValue == person1) {
            
            // 🔥 เรียกใช้ SweetAlert แทน alert ธรรมดา
            Swal.fire({
                icon: 'warning',             // ไอคอน: warning, error, success, info
                title: 'รายชื่อซ้ำกัน',          // หัวข้อ
                text: 'ไม่สามารถเลือกผู้เข้าพักซ้ำกันได้ครับ', // ข้อความ
                confirmButtonText: 'ตกลง',   // ข้อความปุ่ม
                confirmButtonColor: '#3085d6', // สีปุ่ม (ฟ้า)
                timer: 3000,                 // (Optional) ปิดเองใน 3 วิ
                timerProgressBar: true
            });

            // ล้างค่าทิ้ง
            $('#employee_select1').val(null).trigger('change'); 
            $('#input_fname1').val('');
            
        } else {
            // ถ้าไม่ซ้ำ ก็บันทึกค่าลง hidden input ปกติ
            $('#input_fname1').val(selectedValue);
        }
    });

        function toggleDropdown() {
            const menu = document.getElementById('adminMenu');
            menu.classList.toggle('hidden');
        }

        // ปิดเมนูเมื่อคลิกที่อื่น
        window.addEventListener('click', function(e) {
            const container = document.getElementById('dropdownContainer');
            if (!container.contains(e.target)) {
                document.getElementById('adminMenu').classList.add('hidden');
            }
        });

        // ฟังก์ชันสำหรับปุ่ม "ยืนยันแจ้งออก" (ของเดิมของคุณ)
        function confirmCheckout() {
            // เซ็ตค่า action เป็น checkout
            document.getElementById('form_action').value = 'checkout';
            document.getElementById('checkoutForm').submit();
        }

        // [เพิ่มใหม่] ฟังก์ชันสำหรับปุ่ม "ลบข้อมูล"
        function confirmDelete() {
            Swal.fire({
                title: 'ยืนยันการลบ?',
                text: "ข้อมูลการจองนี้จะถูกลบหายไปทันที (กู้คืนไม่ได้) \nใช้สำหรับกรณีจองผิดเท่านั้น",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33', // สีแดง
                cancelButtonColor: '#6b7280', // สีเทา
                confirmButtonText: 'ใช่, ลบเลย',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    // 1. เปลี่ยนค่า action ใน form เป็น 'delete'
                    document.getElementById('form_action').value = 'delete';
                    
                    // 2. ปิด required ของวันที่ออก (เพราะลบไม่ต้องใช้วันที่)
                    document.querySelector('input[name="checkout_date"]').removeAttribute('required');
                    
                    // 3. สั่ง Submit Form
                    document.getElementById('checkoutForm').submit();
                }
            });
        }
    </script>
</body>
</html>