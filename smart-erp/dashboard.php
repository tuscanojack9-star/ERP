<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

require 'config/db.php';

$user = htmlspecialchars($_SESSION['user'] ?? '', ENT_QUOTES, 'UTF-8');
$userRole = $_SESSION['user_role'] ?? 'admin';
$employeeId = isset($_SESSION['employee_id']) ? (int) $_SESSION['employee_id'] : 0;

$totalSales = $conn->query('SELECT COUNT(*) FROM sales')->fetchColumn();
$revenue = $conn->query('SELECT SUM(quantity * price) FROM sales')->fetchColumn();
$employees = $conn->query('SELECT COUNT(*) FROM employees')->fetchColumn();
$profit = $revenue ? $revenue * 0.30 : 0;

$page = $_GET['page'] ?? '';
$allowedPages = $userRole === 'employee'
    ? ['pos', 'inventory', 'reports', 'attendance', 'after_sales', 'employees']
    : ['pos', 'inventory', 'employees', 'payroll', 'reports', 'attendance', 'after_sales'];
$activePage = in_array($page, $allowedPages, true) ? $page : '';
$moduleFile = '';

$employeeRecord = null;
if ($userRole === 'employee' && $employeeId > 0) {
    $employeeStmt = $conn->prepare('SELECT employee_code, fullname, department, position, status, hired_date, email, phone, profile_image FROM employees WHERE id = ?');
    $employeeStmt->execute([$employeeId]);
    $employeeRecord = $employeeStmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($activePage) {
    $moduleFile = __DIR__ . '/modules/' . $activePage . '.php';
    if (!is_file($moduleFile)) {
        $activePage = '';
        $moduleFile = '';
    } else {
        define('INLINE_MODULE', true);
    }
}

function activeClass(string $current, string $target): string
{
    return $current === $target ? 'class="active"' : '';
}

function formatCurrency($amount)
{
    return '₱' . number_format($amount, 2);
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <div class="sidebar">
        <h2>HIGH END</h2>
        <ul>
            <li><a href="dashboard.php" <?php echo activeClass($activePage, ''); ?>>Home</a></li>
            <li><a href="dashboard.php?page=pos" <?php echo activeClass($activePage, 'pos'); ?>>Point of Sale</a></li>
            <li><a href="dashboard.php?page=inventory" <?php echo activeClass($activePage, 'inventory'); ?>>Products</a>
            </li>
            <li><a href="dashboard.php?page=employees" <?php echo activeClass($activePage, 'employees'); ?>>
                    <?php echo $userRole === 'employee' ? 'My Account' : 'Employees'; ?>
                </a></li>
            <?php if ($userRole !== 'employee'): ?>
                <li><a href="dashboard.php?page=payroll" <?php echo activeClass($activePage, 'payroll'); ?>>Payroll</a></li>
            <?php endif; ?>
            <li><a href="dashboard.php?page=reports" <?php echo activeClass($activePage, 'reports'); ?>>Reports</a></li>
            <li><a href="dashboard.php?page=attendance" <?php echo activeClass($activePage, 'attendance'); ?>>Attendance</a></li>
            <li><a href="dashboard.php?page=after_sales" <?php echo activeClass($activePage, 'after_sales'); ?>>After Sales</a></li>
            <?php if ($userRole !== 'employee'): ?>
                <li><a href="#">Settings</a></li>
            <?php endif; ?>
            <li><a href="auth/logout.php">Logout</a></li>
        </ul>
    </div>

    <div class="main-content">
        <?php if ($activePage && $moduleFile): ?>
            <div class="module-container">
                <?php include $moduleFile; ?>
            </div>
        <?php else: ?>
            <h1>WELCOME</h1>
            <h2>
                <?php echo $user; ?>
            </h2>

            <?php if ($userRole === 'employee' && $employeeRecord): ?>
                <div class="cards">
                    <div class="card">Employee Number<br><strong><?php echo htmlspecialchars($employeeRecord['employee_code'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                    <div class="card">Department<br><strong><?php echo htmlspecialchars($employeeRecord['department'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                    <div class="card">Position<br><strong><?php echo htmlspecialchars($employeeRecord['position'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                    <div class="card">Status<br><strong><?php echo htmlspecialchars($employeeRecord['status'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></strong></div>
                </div>
            <?php else: ?>
                <div class="cards">
                    <div class="card">Total Sales<br><strong><?php echo (int) $totalSales; ?></strong></div>
                    <div class="card">Revenue<br><strong><?php echo formatCurrency($revenue ?? 0); ?></strong></div>
                    <div class="card">Profit<br><strong><?php echo formatCurrency($profit); ?></strong></div>
                    <div class="card">Employees<br><strong><?php echo (int) $employees; ?></strong></div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="assets/js/main.js"></script>
</body>

</html>
