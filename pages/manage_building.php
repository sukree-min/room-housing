<?php
require_once __DIR__ . '/../includes/auth_session.php';
require_once __DIR__ . '/../includes/config.php';

requireRole(['1', '3', '4']); 

// ดึงข้อมูลอาคารทั้งหมด
$sql_buildings = "SELECT * FROM tbl_build ORDER BY b_id ASC";
$stmt = $conn_kkdoc->prepare($sql_buildings); 
$stmt->execute();
$buildings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!doctype html>
<html lang="th">
<head>
    <title>จัดการอาคาร</title>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>
<body class="bg-gray-100 min-h-screen">

    <?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="py-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="md:flex md:items-center md:justify-between mb-8">
             <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    <i class="fas fa-building text-indigo-600 mr-2"></i> เพิ่ม/จัดการอาคาร
                </h2>
            </div>
            <div class="mt-4 flex md:mt-0 md:ml-4">
                <a href="housing_dashboard.php" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg text-sm shadow inline-flex items-center transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i> กลับหน้าหลัก
                </a>
            </div>
        </div>

        <div class="bg-white shadow-lg rounded-xl overflow-hidden border border-gray-100 mb-8 p-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">ฟอร์มเพิ่มอาคารใหม่</h3>
            <form action="api/manage_action.php" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <input type="hidden" name="action" value="add_building">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">รหัสอาคาร</label>
                    <input type="text" name="build_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">ชื่ออาคาร / ประเภท</label>
                    <input type="text" name="build_type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">รูปภาพอาคาร (ถ้ามี)</label>
                    <input type="file" name="build_img" accept="image/*" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                </div>

                <div class="md:col-span-3 flex justify-end mt-2">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-6 rounded-md shadow-sm">
                        <i class="fas fa-save mr-1"></i> บันทึกข้อมูลอาคาร
                    </button>
                </div>
            </form>
        </div>

        <div class="bg-white shadow-lg rounded-xl overflow-hidden border border-gray-100 p-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">รายชื่ออาคารทั้งหมด</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ลำดับ (b_id)</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">รหัสอาคาร</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่ออาคาร</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">รูปภาพ</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach($buildings as $b): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= $b['b_id'] ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= htmlspecialchars($b['build_id']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars($b['build_type']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php if($b['build_img']): ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">มีรูปภาพ</span>
                                <?php else: ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">ไม่มีรูปภาพ</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <button type="button" onclick="openEditBuildingModal(<?= $b['b_id'] ?>, '<?= htmlspecialchars(addslashes($b['build_id'])) ?>', '<?= htmlspecialchars(addslashes($b['build_type'])) ?>')" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    <i class="fas fa-edit"></i> แก้ไข
                                </button>
                                <button type="button" onclick="confirmDelete(<?= $b['b_id'] ?>, 'building')" class="text-red-600 hover:text-red-900">
                                    <i class="fas fa-trash-alt"></i> ลบ
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($buildings)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">ไม่มีข้อมูลอาคาร</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Edit Building -->
    <div id="editBuildingModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
            <h3 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">แก้ไขข้อมูลอาคาร</h3>
            <form action="api/manage_action.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit_building">
                <input type="hidden" name="b_id" id="edit_b_id">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">รหัสอาคาร</label>
                    <input type="text" name="build_id" id="edit_build_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">ชื่ออาคาร / ประเภท</label>
                    <input type="text" name="build_type" id="edit_build_type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm border p-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">รูปภาพอาคารใหม่ (ถ้าต้องการเปลี่ยน)</label>
                    <input type="file" name="build_img" accept="image/*" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                </div>

                <div class="flex justify-end gap-2 mt-4">
                    <button type="button" onclick="closeEditModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-medium py-2 px-4 rounded-md shadow-sm">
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
        function openEditBuildingModal(b_id, build_id, build_type) {
            document.getElementById('edit_b_id').value = b_id;
            document.getElementById('edit_build_id').value = build_id;
            document.getElementById('edit_build_type').value = build_type;
            document.getElementById('editBuildingModal').classList.remove('hidden');
        }

        function closeEditModal() {
            document.getElementById('editBuildingModal').classList.add('hidden');
        }
        function confirmDelete(id, type) {
            Swal.fire({
                title: 'ยืนยันการลบ?',
                text: "หากลบอาคาร ข้อมูลห้องพักที่ผูกกับอาคารนี้อาจสูญหายหรือเกิดข้อผิดพลาดได้ ยืนยันใช่หรือไม่?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ลบข้อมูล',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `api/manage_action.php?action=delete_building&id=${id}`;
                }
            })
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
