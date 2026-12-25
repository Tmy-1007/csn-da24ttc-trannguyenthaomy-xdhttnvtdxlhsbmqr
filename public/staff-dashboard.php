<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();
requireRole(['intake_staff', 'processing_staff']);

$role = $_SESSION['role_code'] ?? '';
$isIntake = $role === 'intake_staff';

$fullName = $_SESSION['full_name'] ?? 'Nhân viên';
$roleName = $_SESSION['role_name'] ?? 'Nhân viên';

$statsStmt = $conn->query("
    SELECT
        COUNT(*) AS total_cases,
        COALESCE(SUM(cs.code = 'SUPPLEMENT_REQUIRED'), 0) AS supplement_cases,
        COALESCE(SUM(c.due_date < NOW() AND cs.is_final = 0), 0) AS overdue_cases
    FROM cases c
    INNER JOIN case_statuses cs ON c.status_id = cs.id
");

$caseStats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$totalCases = (int)($caseStats['total_cases'] ?? 0);
$supplementCases = (int)($caseStats['supplement_cases'] ?? 0);
$overdueCases = (int)($caseStats['overdue_cases'] ?? 0);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="assets/css/style.css">
<title>Khu vực nhân viên</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f6fb;
    color: #263445;
}

/* Thanh tiêu đề */
.topbar {
    min-height: 76px;
    background: #263f60;
    color: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 24px;
    gap: 12px;
}

.topbar h1 {
    font-size: 19px;
    margin: 0;
}

.topbar p {
    margin: 5px 0 0;
    color: #dce7f5;
    font-size: 14px;
}

.topbar a {
    color: white;
    text-decoration: none;
    background: #d9534f;
    padding: 10px 15px;
    border-radius: 6px;
    white-space: nowrap;
}

/* Bố cục chính */
.layout {
    display: flex;
    min-height: calc(100vh - 76px);
}

/* Sidebar */
.sidebar {
    width: 260px;
    flex-shrink: 0;
    background: #fff;
    border-right: 1px solid #e2e8f0;
    padding: 20px 12px;
    transition: width .2s ease;
}

.sidebar-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    padding: 10px 12px;
    margin-bottom: 10px;
    color: #64748b;
    font-size: 13px;
    font-weight: bold;
}

.sidebar-heading button {
    border: none;
    background: transparent;
    color: #263f60;
    padding: 2px 5px;
    font-size: 16px;
    cursor: pointer;
    border-radius: 4px;
}

.sidebar-heading button:hover {
    background: #e8f0fe;
}

.sidebar.collapsed {
    width: 55px;
    padding: 12px 5px;
}

.sidebar.collapsed .sidebar-heading {
    justify-content: center;
    padding: 8px 0;
}

.sidebar.collapsed .sidebar-heading span,
.sidebar.collapsed #sidebarMenu {
    display: none;
}

.sidebar-title {
    font-size: 13px;
    font-weight: bold;
    color: #64748b;
    padding: 10px 12px;
    text-transform: uppercase;
}

.menu-item {
    display: block;
    width: 100%;
    padding: 12px 14px;
    margin-bottom: 5px;
    border: none;
    border-radius: 7px;
    background: transparent;
    color: #334155;
    text-decoration: none;
    text-align: left;
    font-size: 14px;
    cursor: pointer;
}

.menu-item:hover,
.menu-item.active {
    background: #e8f0fe;
    color: #1d4ed8;
    font-weight: bold;
}

/* Nội dung */
.main-content {
    flex: 1;
    min-width: 0;
    padding: 20px;
}

.content-frame {
    display: none;
    width: 100%;
    height: calc(100vh - 120px);
    border: none;
    background: white;
    border-radius: 10px;
}

/* Trang chủ */
.home-header {
    background: linear-gradient(135deg, #e8f3ff, #f4f9ff);
    padding: 30px;
    border-radius: 12px;
    margin-bottom: 25px;
    border-left: 5px solid #2878c8;
}

.home-school-name {
    color: #2878c8;
    font-size: 14px;
    font-weight: 700;
    letter-spacing: 1.5px;
    margin-bottom: 10px;
}

.home-header h2 {
    color: #24476b;
    font-size: 25px;
    margin: 0 0 10px;
}

.home-header p {
    color: #52677d;
    margin: 0;
    line-height: 1.6;
}

.home-welcome,
.home-introduction,
.home-guide {
    background: #fff;
    padding: 22px 25px;
    border-radius: 10px;
    margin-bottom: 18px;
    border: 1px solid #e5eaf0;
}

.home-welcome h2 {
    color: #24476b;
    margin: 0 0 12px;
}

.home-role {
    display: inline-block;
    background: #e5f1ff;
    color: #2466a5;
    padding: 6px 13px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
}

.home-welcome p,
.home-introduction p,
.home-guide p {
    color: #596579;
    line-height: 1.7;
    margin-bottom: 0;
}

.home-introduction h3,
.home-guide h3 {
    color: #24476b;
    margin: 0 0 10px;
}

/* Nút menu trên điện thoại */
.mobile-menu-toggle {
    display: none;
    background: #405d80;
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 5px;
    font-size: 18px;
    cursor: pointer;
}

@media (max-width: 768px) {
    .topbar {
        padding: 12px;
        height: auto;
        flex-wrap: wrap;
    }

    .topbar h1 {
        font-size: 15px;
    }

    .topbar a {
        font-size: 13px;
        padding: 8px 10px;
    }

    .mobile-menu-toggle {
        display: block;
    }

    .layout {
        display: block;
    }

    .sidebar {
        display: none;
        width: 100%;
        border-right: none;
        border-bottom: 1px solid #e2e8f0;
    }

    .sidebar.show {
        display: block;
    }

    .sidebar.collapsed {
        width: 100%;
    }

    .sidebar.collapsed .sidebar-heading {
        justify-content: space-between;
    }

    .sidebar.collapsed .sidebar-heading span,
    .sidebar.collapsed #sidebarMenu {
        display: block;
    }

    .main-content {
        padding: 12px;
    }

    .content-frame {
        height: calc(100vh - 145px);
    }

    .home-header {
        padding: 22px;
    }

    .home-header h2 {
        font-size: 21px;
    }
}

.submenu {
    display: none;
    padding-left: 12px;
}

.submenu.show {
    display: block;
}

.submenu .menu-item {
    font-size: 13px;
    padding: 10px;
}

.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 18px;
}

.stat-card {
    display: block;
    padding: 20px;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    text-decoration: none;
    color: #263445;
    box-shadow: 0 2px 8px rgba(15, 23, 42, .04);
}

.stat-title {
    color: #64748b;
    font-size: 14px;
    font-weight: 600;
}

.stat-number {
    margin: 10px 0 6px;
    color: #263f60;
    font-size: 30px;
    font-weight: 700;
}

.stat-description {
    color: #64748b;
    font-size: 12px;
}

.stat-card-overdue {
    border-left: 4px solid #dc5555;
}

.stat-card-overdue .stat-number {
    color: #dc5555;
}

.stat-card-overdue:hover {
    background: #fff8f8;
}

@media (max-width: 768px) {
    .dashboard-stats {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<header class="topbar">
    <div>
        <h1>HỆ THỐNG TIẾP NHẬN VÀ THEO DÕI HỒ SƠ TUYỂN SINH</h1>
        <p>Khu vực nhân viên</p>
    </div>

    <a href="/logout.php">Đăng xuất</a>
</header>

<div class="layout">

    <aside class="sidebar" id="sidebar">

        <div class="sidebar-heading">
            <span>MENU </span>
            <button type="button" onclick="toggleSidebar()" id="sidebarToggle">
                ☰
            </button>
        </div>

        <div id="sidebarMenu">

    <button class="menu-item active" onclick="showHome(this)">
        🏠 Trang chủ
    </button>

    <div class="sidebar-title">Nghiệp vụ hồ sơ tuyển sinh</div>

    <?php if ($isIntake): ?>
    <button class="menu-item"
        onclick="openPage('/case-create.php', this)">
        ➕ Tiếp nhận hồ sơ
    </button>
    <?php endif; ?>

    <button class="menu-item"
        onclick="openPage('/cases.php', this)">
        📄 Danh sách hồ sơ
    </button>

    <button class="menu-item"
        onclick="openPage('/case-supplements.php', this)">
        📝 Yêu cầu bổ sung
    </button>

    <button class="menu-item" type="button" onclick="toggleSubmenu()">
        📋 Quản lý thông tin đăng ký
        <span id="submenuArrow">▾</span>
    </button>

    <div id="registrationSubmenu" class="submenu">
        <button class="menu-item"
            onclick="openPage('/applicants.php', this)">
            ↳ Quản lý phụ huynh / người giám hộ
        </button>

        <button class="menu-item"
            onclick="openPage('/students.php', this)">
            ↳ Quản lý trẻ
        </button>
    </div>

    <div class="sidebar-title">Tài khoản</div>

    <button class="menu-item"
        onclick="openPage('/change-password.php', this)">
        🔑 Đổi mật khẩu
    </button>

</div>
    </aside>

    <main class="main-content">

        <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
            ☰ Menu
        </button>

        <section class="welcome" id="homeContent">

            <div class="home-header">
                <div class="home-school-name">TRƯỜNG MẦM NON</div>

                <h2>Hệ thống quản lý hồ sơ tuyển sinh</h2>

                <p>
                    Hệ thống tiếp nhận và theo dõi xử lý hồ sơ đăng ký nhập học bằng mã QR.
                </p>
            </div>

            <div class="home-welcome">
                <h2>
                    Xin chào, <?= htmlspecialchars($fullName) ?>!
                </h2>

                <span class="home-role">
                    <?= htmlspecialchars($roleName) ?>
                </span>

                <p>
                    Chào mừng bạn đến với hệ thống quản lý hồ sơ tuyển sinh của nhà trường.
                </p>
            </div>

            <div class="home-introduction">
                <h3>Giới thiệu hệ thống</h3>

                <p>
                    Hệ thống hỗ trợ nhà trường tiếp nhận, quản lý và theo dõi quá trình
                    xử lý hồ sơ đăng ký nhập học cho trẻ. Đồng thời, phụ huynh có thể
                    sử dụng mã QR để tra cứu tình trạng hồ sơ thuận tiện.
                </p>
            </div>

            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-title">Tổng số hồ sơ</div>
                    <div class="stat-number">
                        <?= number_format($totalCases) ?>
                    </div>
                    <div class="stat-description">Tất cả hồ sơ đã tiếp nhận</div>
                </div>

                <div class="stat-card">
                    <div class="stat-title">Hồ sơ yêu cầu bổ sung</div>
                    <div class="stat-number">
                        <?= number_format($supplementCases) ?>
                    </div>
                    <div class="stat-description">Hồ sơ đang chờ bổ sung thông tin</div>
                </div>

                <a class="stat-card stat-card-overdue"
   href="/cases.php?overdue=1"
   target="_blank"
   rel="noopener noreferrer">
                    <div class="stat-title">Hồ sơ quá hạn</div>
                    <div class="stat-number">
                        <?= number_format($overdueCases) ?>
                    </div>
                    <div class="stat-description">Nhấn để xem danh sách hồ sơ quá hạn</div>
                </a>
            </div>          

        </section>

        <iframe
            id="contentFrame"
            class="content-frame"
            name="contentFrame"
            title="Nội dung nhân viên">
        </iframe>

    </main>

</div>

<script>
function openPage(url, button) {
    document.getElementById('homeContent').style.display = 'none';

    const frame = document.getElementById('contentFrame');
    frame.style.display = 'block';
    frame.src = url;

    setActive(button);

    document.getElementById('sidebar').classList.remove('show');
}

function showHome(button) {
    document.getElementById('contentFrame').style.display = 'none';
    document.getElementById('homeContent').style.display = 'block';

    setActive(button);

    document.getElementById('sidebar').classList.remove('show');
}

function setActive(button) {
    document.querySelectorAll('.menu-item').forEach(item => {
        item.classList.remove('active');
    });

    button.classList.add('active');
}

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('collapsed');
}

function toggleMobileMenu() {
    document.getElementById('sidebar').classList.toggle('show');
}

function toggleSubmenu() {
    const submenu = document.getElementById('registrationSubmenu');
    const arrow = document.getElementById('submenuArrow');

    submenu.classList.toggle('show');

    arrow.textContent = submenu.classList.contains('show') ? '▴' : '▾';
}
</script>

</body>
</html>
