<?php
require_once __DIR__ . '/../app/controllers/auth_check.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();
requireRole(['admin', 'manager']);

$isAdmin = (($_SESSION['role_code'] ?? '') === 'admin');

// Thống kê hồ sơ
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

$fullName = $_SESSION['full_name'] ?? '';
$roleName = $_SESSION['role_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="assets/css/style.css">
<title>Khu vực quản trị</title>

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

.topbar {
    height: 76px;
    background: #263f60;
    color: white;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 24px;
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
}

.mobile-menu-toggle {
    display: none;
    background: #405d80;
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 5px;
    font-size: 18px;
    cursor: pointer;
    margin-bottom: 12px;
}

.layout {
    display: flex;
    min-height: calc(100vh - 76px);
}

.sidebar {
    width: 260px;
    flex-shrink: 0;
    background: #fff;
    border-right: 1px solid #e2e8f0;
    padding: 20px 12px;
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
        justify-content: space-between;
    }

.sidebar.collapsed .sidebar-heading span,
.sidebar.collapsed #sidebarMenu {
        display: block;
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

.main-content {
    flex: 1;
    min-width: 0;
    padding: 20px;
}

.welcome {
    background: white;
    border-radius: 10px;
    padding: 25px;
    margin-bottom: 18px;
    box-shadow: 0 2px 8px rgba(15,23,42,.04);
}

.welcome h2 {
    margin: 0 0 8px;
}

.welcome p {
    color: #64748b;
    margin: 0;
}

.content-frame {
    display: none;
    width: 100%;
    height: calc(100vh - 120px);
    border: none;
    background: white;
    border-radius: 10px;
}

@media (max-width: 768px) {
    .mobile-menu-toggle {
    display: block;
    }

    .topbar {
        padding: 12px;
        height: auto;
    }

    .topbar h1 {
        font-size: 15px;
    }

    .topbar a {
        font-size: 13px;
        padding: 8px 10px;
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

    .sidebar-heading {
    display: flex;
    align-items: center;
    justify-content: flex-start;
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

    .sidebar.show {
        display: block;
    }

    .main-content {
        padding: 12px;
    }

    .content-frame {
        height: calc(100vh - 145px);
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
        <p>Khu vực quản trị</p>
    </div>

    <a href="/logout.php">Đăng xuất</a>
</header>

<div class="layout">

    <aside class="sidebar" id="sidebar">
        <div class="sidebar-heading">
        <span>MENU</span>
        </div>

    <div id="sidebarMenu">

        <button class="menu-item active" onclick="showHome(this)">
            🏠 Trang chủ
        </button>

        <div class="sidebar-title">Quản lý hệ thống</div>

        <?php if ($isAdmin): ?>
        <button class="menu-item"
            onclick="openPage('/users.php', this)">
            👤 Quản lý tài khoản
        </button>
        <?php endif; ?>

        <button class="menu-item"
            onclick="openPage('/departments.php', this)">
            🏢 Quản lý phòng ban
        </button>

        <button class="menu-item"
            onclick="openPage('/case-types.php', this)">
            📁 Quản lý loại hồ sơ
        </button>

        <button class="menu-item" onclick="toggleSubmenu()">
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
        <div class="sidebar-title">Theo dõi hồ sơ tuyển sinh</div>

        <button class="menu-item"
            onclick="openPage('/cases.php', this)">
            📄 Danh sách hồ sơ
        </button>

        <button class="menu-item"
            onclick="openPage('/case-create.php', this)">
            ➕ Tiếp nhận hồ sơ
        </button>

        <div class="sidebar-title">Tài khoản</div>

        <button class="menu-item"
            onclick="openPage('/change-password.php', this)">
            🔑 Đổi mật khẩu
        </button>
            </div>
    </aside>

    <main class="main-content">
        <button type="button" class="mobile-menu-toggle" onclick="toggleSidebar()">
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
            Xin chào,
            <?= htmlspecialchars($_SESSION['full_name'] ?? 'Quản trị viên') ?>!
        </h2>

        <span class="home-role">
            <?= htmlspecialchars($_SESSION['role_name'] ?? 'Quản trị hệ thống') ?>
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
            title="Nội dung quản trị">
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
    const sidebar = document.getElementById('sidebar');

    if (window.innerWidth <= 768) {
        sidebar.classList.toggle('show');
    } else {
        sidebar.classList.toggle('collapsed');
    }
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
