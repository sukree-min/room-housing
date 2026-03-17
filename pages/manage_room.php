<?php
require_once __DIR__ . '/../includes/auth_session.php';
require_once __DIR__ . '/../includes/config.php';

requireRole(['1', '3', '4']); 

// ดึงข้อมูลอาคารทั้งหมดสำหรับ dropdown
$sql_buildings = "SELECT * FROM tbl_build ORDER BY b_id ASC";
$stmt = $conn_kkdoc->prepare($sql_buildings); 
$stmt->execute();
$buildings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ดึงข้อมูลห้องพักทั้งหมดพร้อมชื่ออาคาร
$sql_rooms = "SELECT r.*, b.build_type 
              FROM tbl_room_build r 
              LEFT JOIN tbl_build b ON r.build_id = b.b_id 
              ORDER BY b.b_id ASC, r.room_number ASC";
$stmt_r = $conn_kkdoc->prepare($sql_rooms);
$stmt_r->execute();
$rooms = $stmt_r->fetchAll(PDO::FETCH_ASSOC);
?>

<!doctype html>
<html lang="th">
<head>
    <title>จัดการห้องพัก</title>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <style>
        .select2-container .select2-selection--single {
            height: 42px;
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
            display: flex;
            align-items: center;
        }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">

    <?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="py-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="md:flex md:items-center md:justify-between mb-8">
             <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    <i class="fas fa-door-open text-indigo-600 mr-2"></i> เพิ่ม/จัดการห้องพัก
                </h2>
            </div>
            <div class="mt-4 flex md:mt-0 md:ml-4">
                <a href="housing_dashboard.php" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg text-sm shadow inline-flex items-center transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i> กลับหน้าหลัก
                </a>
            </div>
        </div>

        <div class="bg-white shadow-lg rounded-xl overflow-hidden border border-gray-100 mb-8 p-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">ฟอร์มเพิ่มห้องพักใหม่</h3>
            <form action="api/manage_action.php" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <input type="hidden" name="action" value="add_room">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">เลือกอาคาร</label>
                    <select name="build_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 bg-white form-select">
                        <option value="">-- เลือกอาคาร --</option>
                        <?php foreach($buildings as $b): ?>
                            <option value="<?= $b['b_id'] ?>"><?= htmlspecialchars($b['build_type']) ?> (รหัส: <?= htmlspecialchars($b['build_id']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">เลขห้องพัก / ชื่อห้อง</label>
                    <input type="text" name="room_number" required placeholder="เช่น 101, 102, A1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div class="md:col-span-2 flex justify-end mt-2">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-6 rounded-md shadow-sm">
                        <i class="fas fa-save mr-1"></i> บันทึกข้อมูลห้องพัก
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white shadow-lg rounded-xl overflow-hidden border border-gray-100 p-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">รายชื่อห้องพักทั้งหมด</h3>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">กรองตามอาคาร</label>
                <select id="filter_build" class="block w-full md:w-1/3 rounded-md border-gray-300 shadow-sm border p-2 bg-white" onchange="filterRooms()">
                    <option value="all">ทั้งหมด</option>
                    <?php foreach($buildings as $b): ?>
                        <option value="<?= $b['b_id'] ?>"><?= htmlspecialchars($b['build_type']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200" id="roomTable">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่ออาคาร</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เลขห้องพัก</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach($rooms as $r): ?>
                        <tr class="room-row" data-build="<?= $r['build_id'] ?>">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= $r['build_type'] ? htmlspecialchars($r['build_type']) : '<span class="text-red-400">อาคารูกลบไปแล้ว</span>' ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-indigo-600"><?= htmlspecialchars($r['room_number']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <button type="button" onclick="openEditRoomModal(<?= $r['r_id'] ?>, '<?= $r['build_id'] ?>', '<?= htmlspecialchars(addslashes($r['room_number'])) ?>')" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    <i class="fas fa-edit"></i> แก้ไข
                                </button>
                                <button type="button" onclick="confirmDelete(<?= $r['r_id'] ?>)" class="text-red-600 hover:text-red-900">
                                    <i class="fas fa-trash-alt"></i> ลบ
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($rooms)): ?>
                        <tr>
                            <td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">ไม่มีข้อมูลห้องพัก</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Edit Room -->
    <div id="editRoomModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
            <h3 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">แก้ไขข้อมูลห้องพัก</h3>
            <form action="api/manage_action.php" method="POST">
                <input type="hidden" name="action" value="edit_room">
                <input type="hidden" name="r_id" id="edit_r_id">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">เลือกอาคาร</label>
                    <select name="build_id" id="edit_r_build_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 bg-white form-select">
                        <option value="">-- เลือกอาคาร --</option>
                        <?php foreach($buildings as $b): ?>
                            <option value="<?= $b['b_id'] ?>"><?= htmlspecialchars($b['build_type']) ?> (รหัส: <?= htmlspecialchars($b['build_id']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">เลขห้องพัก / ชื่อห้อง</label>
                    <input type="text" name="room_number" id="edit_r_room_number" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div class="flex justify-end gap-2 mt-4">
                    <button type="button" onclick="closeEditRoomModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium py-2 px-4 rounded-md shadow-sm">
                        ยกเลิก
                    </button>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-md shadow-sm">
                        บันทึกการแก้ไข
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditRoomModal(r_id, build_id, room_number) {
            document.getElementById('edit_r_id').value = r_id;
            document.getElementById('edit_r_build_id').value = build_id;
            document.getElementById('edit_r_room_number').value = room_number;
            document.getElementById('editRoomModal').classList.remove('hidden');
        }

        function closeEditRoomModal() {
            document.getElementById('editRoomModal').classList.add('hidden');
        }
        function confirmDelete(id) {
            Swal.fire({
                title: 'ยืนยันการลบห้องพัก?',
                text: "ลบห้องพักนี้ใช่หรือไม่? ข้อมูลการจองที่เกี่ยวข้องกับห้องนี้อาจเกิดข้อผิดพลาดได้",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ลบข้อมูล',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `api/manage_action.php?action=delete_room&id=${id}`;
                }
            })
        }

        function filterRooms() {
            const filterVal = document.getElementById('filter_build').value;
            const rows = document.querySelectorAll('.room-row');
            
            rows.forEach(row => {
                if (filterVal === 'all' || row.dataset.build === filterVal) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        window.onload = function() {
            const urlParams = new URLSearchParams(window.location.search);
            const status = urlParams.get('status');
            const msg = urlParams.get('msg');

            if (status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'สำเร็จ',
                    text: msg || 'ดำเนินการเรียบร้อย',
                    showConfirmButton: false,
                    timer: 1500
                });
                window.history.replaceState({}, document.title, window.location.pathname);
            } else if (status === 'error') {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: msg || 'ไม่สามารถบันทึกข้อมูลได้',
                });
            }
        }
    </script>
</body>
</html>
