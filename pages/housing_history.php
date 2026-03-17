<?php
// housing_history.php
require_once __DIR__ . '/../includes/auth_session.php';
require_once __DIR__ . '/../includes/config.php';
requireRole(['1', '3', '4']);

// ดึงข้อมูลทั้งหมด โดยเรียงจากวันที่เข้าพักล่าสุด
// ดึงเฉพาะที่มี tdate แล้ว (Check-out แล้ว) หรือจะดึงทั้งหมดก็ได้
$sql = "SELECT h.*, b.build_type 
        FROM tbl_homef h 
        JOIN tbl_build b ON h.build = b.b_id 
        ORDER BY h.sdate DESC"; 
$stmt = $conn_kkdoc->prepare($sql);
$stmt->execute();
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!doctype html>
<html lang="th">
<head>
    <title>ประวัติการเข้าพัก - Housing</title>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>
<body class="bg-gray-100 font-sans">
    <?php require_once __DIR__ . '/../includes/nav.php'; ?>

    <main class="py-10 max-w-7xl mx-auto px-4">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800">📜 ประวัติการเข้าพัก / สถานะห้อง</h2>
            <a href="housing_dashboard.php" class="bg-indigo-600 text-white px-4 py-2 rounded shadow hover:bg-indigo-700">
                <i class="fas fa-arrow-left"></i> กลับหน้า Dashboard
            </a>
        </div>

        <div class="bg-white shadow rounded-lg p-6">
            <table id="historyTable" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">อาคาร / ห้อง</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อผู้พัก1 / สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อผู้พัก2 / สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เบอร์โทร</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่เข้า</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่ออก</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ผู้บันทึก</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($history as $row): ?>
                        <?php 
                            $isMaintenance = ($row['user_id'] === 'MAINTENANCE');
                            $isActive = ($row['tdate'] == null || $row['tdate'] >= date('Y-m-d'));
                            
                            $statusBadge = '';
                            if ($isMaintenance) {
                                $statusBadge = '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">ปิดปรับปรุง</span>';
                            } elseif ($isActive) {
                                $statusBadge = '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">พักอยู่</span>';
                            } else {
                                $statusBadge = '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">ออกแล้ว</span>';
                            }
                        ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?= $row['room_number']; ?></div>
                                <div class="text-sm text-gray-500"><?= $row['build_type']; ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?= htmlspecialchars($row['fname']); ?></div>
                                <div><?= $statusBadge; ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?= htmlspecialchars($row['fname1'] ?: '-'); ?></div>
                                <div>
                                    <?php 
                                        if ($row['fname1']) {
                                            echo $isActive ? '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">พักอยู่</span>' 
                                                          : '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">ออกแล้ว</span>';
                                        } else {
                                            echo '-';
                                        }
                                    ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= htmlspecialchars($row['phone']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= date('d/m/Y', strtotime($row['sdate'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= $row['tdate'] ? date('d/m/Y', strtotime($row['tdate'])) : '-'; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?= htmlspecialchars($row['user_stamp']); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script>
        $(document).ready(function() {
            $('#historyTable').DataTable({
                "order": [[ 4, "desc" ]], // เรียงตามวันที่เข้า ล่าสุดก่อน
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.4/i18n/th.json"
                }
            });
        });
    </script>
</body>
</html>