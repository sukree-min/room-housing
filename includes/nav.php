<?php
// session_start();
// การดึงข้อมูลผู้ใช้จาก Session
// (โค้ดส่วนนี้จะทำงานเมื่อมีการ include ไฟล์นี้)

// ใช้ Null Coalescing Operator (??) หรือ Ternary Operator 
// เพื่อกำหนดค่าเริ่มต้น หากไม่มี Session Login 
$user_id = $_SESSION['user_id'] ?? null; 
$user_name = $_SESSION['username'] ?? 'ผู้ใช้งานทั่วไป'; 
$user_role = $_SESSION['role_name'] ?? 'ไม่ได้เข้าสู่ระบบ'; 
?>
<script>
    window.isLoggedIn = <?php echo $user_id ? 'true' : 'false'; ?>;
</script>

<nav class="sticky top-0 bg-white shadow-lg z-10">
    <div class="container mx-auto px-4 md:px-12 py-3 flex justify-between items-center">
        
        <a href="/kch-all/index.php" class="text-xl font-bold text-gray-800 hover:text-green-800 transition duration-150">
            HOME | โรงพยาบาลเกาะจันทร์
        </a>

        <div class="flex items-center space-x-4">
            
            <div class="hidden sm:flex items-center space-x-3 p-2 bg-gray-50 rounded-full border border-gray-200">
                <i class="fas fa-user-circle text-2xl <?php echo $user_id ? 'text-blue-500' : 'text-gray-400'; ?>"></i>
                <div class="text-right">
                    <p class="text-sm font-medium text-gray-700 leading-tight">
                        <?php echo htmlspecialchars($user_name); ?>
                    </p>
                    <p class="text-xs text-gray-500 leading-tight">
                        สถานะ: <?php echo htmlspecialchars($user_role); ?>
                    </p>
                </div>
            </div>
            
            <?php if ($user_id): ?>
                <button 
                    onclick="confirmLogout()" 
                    title="ออกจากระบบ" 
                    class="px-3 py-2 rounded-full flex items-center justify-center text-md font-semibold whitespace-nowrap
                        bg-red-100 text-red-600 
                        hover:bg-red-600 hover:text-white 
                        transition-all duration-300 shadow-md hover:shadow-lg">
                    LOGOUT
                </button>
            <?php else: ?>
                <a 
                    href="/kch-housing/auth/login.php" 
                    title="เข้าสู่ระบบ" 
                    class="px-3 py-2 rounded-full flex items-center justify-center text-md font-semibold whitespace-nowrap
                        bg-green-100 text-green-600 
                        hover:bg-green-600 hover:text-white 
                        transition-all duration-300 shadow-md hover:shadow-lg">
                    LOGIN
                </a>
            <?php endif; ?>
            
        </div>
    </div>
</nav>