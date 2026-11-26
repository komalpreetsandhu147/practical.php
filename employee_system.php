<?php
/**
 * =======================================================================
 * MINI PROJECT: Employee Record & Payroll Management System
 * Built for PHP / Web Development Practicals
 * Features: Full CRUD, Search, Filter, Sort, Salary Stats, CSV Export,
 *           Validation, SQL Injection Protection (PDO Prepared Statements)
 * =======================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$dbFile = __DIR__ . '/employees_data.sqlite';
try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Create table if not exists
    $pdo->exec("CREATE TABLE IF NOT EXISTS employees (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        emp_id TEXT UNIQUE NOT NULL,
        name TEXT NOT NULL,
        email TEXT NOT NULL,
        phone TEXT NOT NULL,
        department TEXT NOT NULL,
        designation TEXT NOT NULL,
        salary REAL NOT NULL,
        joining_date TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'Active',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Seed sample records
    $checkCount = $pdo->query("SELECT COUNT(*) AS count FROM employees")->fetch();
    if ($checkCount['count'] == 0) {
        $sample = [
            ['EMP-101', 'Vikram Malhotra', 'vikram.m@company.com', '9823456781', 'Information Technology', 'Senior Software Engineer', 85000, '2022-03-15', 'Active'],
            ['EMP-102', 'Ananya Deshmukh', 'ananya.d@company.com', '9834567892', 'Human Resources', 'HR Operations Manager', 65000, '2021-07-01', 'Active'],
            ['EMP-103', 'Rajesh Iyer', 'rajesh.i@company.com', '9845678903', 'Finance & Accounts', 'Financial Analyst', 58000, '2023-01-10', 'Active'],
            ['EMP-104', 'Neha Kapoor', 'neha.k@company.com', '9856789014', 'Sales & Marketing', 'Digital Marketing Specialist', 52000, '2023-06-20', 'On Leave'],
            ['EMP-105', 'Arun Kumar', 'arun.k@company.com', '9867890125', 'Operations', 'Logistics Coordinator', 45000, '2020-11-05', 'Active']
        ];
        $insertStmt = $pdo->prepare("INSERT INTO employees (emp_id, name, email, phone, department, designation, salary, joining_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($sample as $row) {
            $insertStmt->execute($row);
        }
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function setFlash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $msg];
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Export CSV
if (isset($_GET['action']) && $_GET['action'] === 'export_csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=employee_records_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Emp Code', 'Full Name', 'Email', 'Phone', 'Department', 'Designation', 'Salary', 'Joining Date', 'Status', 'Created At']);
    $rows = $pdo->query("SELECT * FROM employees ORDER BY id ASC")->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, [$r['id'], $r['emp_id'], $r['name'], $r['email'], $r['phone'], $r['department'], $r['designation'], $r['salary'], $r['joining_date'], $r['status'], $r['created_at']]);
    }
    fclose($out);
    exit;
}

// POST Actions
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    // DELETE
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
            $stmt->execute([$id]);
            setFlash('success', 'Employee record deleted successfully.');
        } else {
            setFlash('error', 'Invalid employee ID.');
        }
        header("Location: employee_system.php");
        exit;
    }

    // SAVE
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $emp_id = trim($_POST['emp_id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $designation = trim($_POST['designation'] ?? '');
        $salary = (float)($_POST['salary'] ?? 0);
        $joining_date = trim($_POST['joining_date'] ?? '');
        $status = trim($_POST['status'] ?? 'Active');

        $errors = [];
        if ($emp_id === '') $errors[] = 'Employee ID / Code is required.';
        if ($name === '') $errors[] = 'Employee name is required.';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if ($phone === '') $errors[] = 'Phone number is required.';
        if ($department === '') $errors[] = 'Department is required.';
        if ($designation === '') $errors[] = 'Designation is required.';
        if ($salary <= 0) $errors[] = 'Salary must be greater than zero.';
        if ($joining_date === '') $errors[] = 'Joining date is required.';

        // Duplicate code check
        if ($id > 0) {
            $dup = $pdo->prepare("SELECT id FROM employees WHERE emp_id = ? AND id != ?");
            $dup->execute([$emp_id, $id]);
        } else {
            $dup = $pdo->prepare("SELECT id FROM employees WHERE emp_id = ?");
            $dup->execute([$emp_id]);
        }
        if ($dup->fetch()) {
            $errors[] = "Employee ID '$emp_id' is already registered.";
        }

        if (empty($errors)) {
            if ($id > 0) {
                $u = $pdo->prepare("UPDATE employees SET emp_id=?, name=?, email=?, phone=?, department=?, designation=?, salary=?, joining_date=?, status=? WHERE id=?");
                $u->execute([$emp_id, $name, $email, $phone, $department, $designation, $salary, $joining_date, $status, $id]);
                setFlash('success', "Employee '{$name}' ($emp_id) updated successfully.");
            } else {
                $ins = $pdo->prepare("INSERT INTO employees (emp_id, name, email, phone, department, designation, salary, joining_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([$emp_id, $name, $email, $phone, $department, $designation, $salary, $joining_date, $status]);
                setFlash('success', "Employee '{$name}' ($emp_id) registered successfully.");
            }
            header("Location: employee_system.php");
            exit;
        } else {
            setFlash('error', implode('<br>', $errors));
        }
    }
}

// Edit Query
$editData = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editData = $stmt->fetch();
}

// View Query
$viewData = null;
if (isset($_GET['view'])) {
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->execute([(int)$_GET['view']]);
    $viewData = $stmt->fetch();
}

// Search and Filter
$search = trim($_GET['search'] ?? '');
$filterDept = trim($_GET['department'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');
$sortBy = trim($_GET['sort'] ?? 'id_desc');

$querySql = "SELECT * FROM employees WHERE 1=1";
$params = [];

if ($search !== '') {
    $querySql .= " AND (name LIKE ? OR emp_id LIKE ? OR email LIKE ? OR designation LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
}

if ($filterDept !== '') {
    $querySql .= " AND department = ?";
    $params[] = $filterDept;
}

if ($filterStatus !== '') {
    $querySql .= " AND status = ?";
    $params[] = $filterStatus;
}

switch ($sortBy) {
    case 'name_asc':    $querySql .= " ORDER BY name ASC"; break;
    case 'salary_desc': $querySql .= " ORDER BY salary DESC"; break;
    case 'salary_asc':  $querySql .= " ORDER BY salary ASC"; break;
    case 'emp_asc':     $querySql .= " ORDER BY emp_id ASC"; break;
    default:            $querySql .= " ORDER BY id DESC"; break;
}

$stmt = $pdo->prepare($querySql);
$stmt->execute($params);
$employees = $stmt->fetchAll();

// Statistics
$totalEmployees = $pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();
$activeCount = $pdo->query("SELECT COUNT(*) FROM employees WHERE status='Active'")->fetchColumn();
$totalPayroll = $pdo->query("SELECT SUM(salary) FROM employees WHERE status='Active'")->fetchColumn() ?: 0;
$avgSalary = $pdo->query("SELECT AVG(salary) FROM employees WHERE status='Active'")->fetchColumn() ?: 0;

$deptList = ['Information Technology', 'Human Resources', 'Finance & Accounts', 'Sales & Marketing', 'Operations', 'Quality Assurance'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Record & Payroll Management</title>
    <style>
        :root {
            --primary: #059669;
            --primary-hover: #047857;
            --success: #16a34a;
            --warning: #d97706;
            --danger: #dc2626;
            --bg: #f8fafc;
            --surface: #ffffff;
            --border: #e2e8f0;
            --text-main: #0f172a;
            --text-muted: #64748b;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background-color: var(--bg); color: var(--text-main); line-height: 1.5; padding-bottom: 50px; }
        
        .navbar { background: #1e293b; color: white; padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; }
        .navbar-brand { font-size: 1.25rem; font-weight: 700; display: flex; align-items: center; gap: 10px; color: white; text-decoration: none; }
        .nav-links { display: flex; gap: 8px; flex-wrap: wrap; }
        .nav-link { color: #cbd5e1; text-decoration: none; padding: 7px 14px; border-radius: 6px; font-size: 0.9rem; font-weight: 500; transition: all 0.2s; }
        .nav-link:hover, .nav-link.active { background: #334155; color: white; }
        .nav-link.active { background: var(--primary); }

        .container { max-width: 1200px; margin: 25px auto; padding: 0 16px; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 18px 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .stat-label { font-size: 0.85rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; }
        .stat-value { font-size: 1.8rem; font-weight: 700; color: var(--text-main); margin-top: 5px; }

        .alert { padding: 14px 18px; border-radius: 8px; margin-bottom: 20px; font-size: 0.95rem; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        .toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
        .filters { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 9px 16px; border-radius: 6px; font-size: 0.9rem; font-weight: 600; text-decoration: none; cursor: pointer; border: 1px solid transparent; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-hover); }
        .btn-secondary { background: white; border-color: var(--border); color: var(--text-main); }
        .btn-secondary:hover { background: #f1f5f9; }
        .btn-success { background: #16a34a; color: white; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-sm { padding: 5px 10px; font-size: 0.8rem; }

        input, select { padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: white; outline: none; }
        .input-group { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 15px; }

        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 24px; overflow: hidden; }
        .card-header { padding: 16px 20px; border-bottom: 1px solid var(--border); background: #fcfdfe; display: flex; justify-content: space-between; align-items: center; }
        .card-title { font-size: 1.15rem; font-weight: 700; }
        .card-body { padding: 20px; }

        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.92rem; }
        th { background: #f8fafc; padding: 12px 14px; font-weight: 600; color: #475569; border-bottom: 2px solid var(--border); }
        td { padding: 12px 14px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        tr:hover td { background-color: #f8fafc; }

        .badge { display: inline-block; padding: 3px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-active { background: #dcfce7; color: #15803d; }
        .badge-leave { background: #fef3c7; color: #b45309; }
        .badge-resigned { background: #fee2e2; color: #b91c1c; }

        .modal-overlay { position: fixed; inset: 0; background: rgba(0, 0, 0, 0.45); display: flex; align-items: center; justify-content: center; padding: 15px; z-index: 999; }
        .modal { background: white; border-radius: 10px; width: 100%; max-width: 620px; max-height: 90vh; overflow-y: auto; }
        .modal-header { padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .modal-body { padding: 20px; }
        .modal-footer { padding: 14px 20px; border-top: 1px solid var(--border); background: #fafafa; display: flex; justify-content: flex-end; gap: 10px; }
        .profile-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .profile-item { background: #f8fafc; padding: 10px 14px; border-radius: 6px; }
        .profile-label { font-size: 0.75rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; }
        .profile-val { font-weight: 600; color: var(--text-main); margin-top: 2px; }

        @media print {
            .navbar, .toolbar, .btn, .modal-overlay, .no-print { display: none !important; }
            body { background: white; padding: 0; }
            .card { border: none; box-shadow: none; }
            th, td { border: 1px solid #000; }
        }
    </style>
</head>
<body>

<header class="navbar no-print">
    <a href="miniproject.php" class="navbar-brand">
        <span>💼 Employee Record System</span>
    </a>
    <nav class="nav-links">
        <a href="miniproject.php" class="nav-link">🎓 Student Registration</a>
        <a href="employee_system.php" class="nav-link active">💼 Employee Records</a>
        <a href="library_system.php" class="nav-link">📚 Library Management</a>
        <a href="feedback_system.php" class="nav-link">💬 Online Feedback</a>
    </nav>
</header>

<main class="container">

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= $flash['message'] ?>
        </div>
    <?php endif; ?>

    <!-- Dashboard Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Workforce</div>
            <div class="stat-value"><?= (int)$totalEmployees ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Active Staff</div>
            <div class="stat-value" style="color: var(--success);"><?= (int)$activeCount ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Monthly Payroll</div>
            <div class="stat-value">₹<?= number_format($totalPayroll, 0) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Average Salary</div>
            <div class="stat-value">₹<?= number_format($avgSalary, 0) ?></div>
        </div>
    </div>

    <!-- Add/Edit Employee Form -->
    <section class="card" id="form-section">
        <div class="card-header">
            <h2 class="card-title"><?= $editData ? '✏️ Edit Employee Details' : '➕ Register New Employee' ?></h2>
            <?php if ($editData): ?>
                <a href="employee_system.php" class="btn btn-secondary btn-sm">Cancel Edit</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form method="post" action="employee_system.php">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= e($editData['id'] ?? 0) ?>">

                <div class="form-grid">
                    <div class="input-group">
                        <label for="emp_id"><strong>Employee Code / ID *</strong></label>
                        <input type="text" id="emp_id" name="emp_id" required placeholder="e.g. EMP-106" value="<?= e($editData['emp_id'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="name"><strong>Full Name *</strong></label>
                        <input type="text" id="name" name="name" required placeholder="e.g. Aditi Rao" value="<?= e($editData['name'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="email"><strong>Work Email *</strong></label>
                        <input type="email" id="email" name="email" required placeholder="aditi.rao@company.com" value="<?= e($editData['email'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="phone"><strong>Phone Number *</strong></label>
                        <input type="text" id="phone" name="phone" required placeholder="9812345678" value="<?= e($editData['phone'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="department"><strong>Department *</strong></label>
                        <select id="department" name="department" required>
                            <option value="">-- Select Department --</option>
                            <?php foreach ($deptList as $d): ?>
                                <option value="<?= e($d) ?>" <?= (isset($editData['department']) && $editData['department'] === $d) ? 'selected' : '' ?>><?= e($d) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="input-group">
                        <label for="designation"><strong>Designation / Job Title *</strong></label>
                        <input type="text" id="designation" name="designation" required placeholder="e.g. Lead Developer" value="<?= e($editData['designation'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="salary"><strong>Monthly Salary (₹) *</strong></label>
                        <input type="number" id="salary" name="salary" required step="500" min="1000" placeholder="e.g. 60000" value="<?= e($editData['salary'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="joining_date"><strong>Date of Joining *</strong></label>
                        <input type="date" id="joining_date" name="joining_date" required value="<?= e($editData['joining_date'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="status"><strong>Employment Status *</strong></label>
                        <select id="status" name="status" required>
                            <option value="Active" <?= (isset($editData['status']) && $editData['status'] === 'Active') ? 'selected' : '' ?>>Active</option>
                            <option value="On Leave" <?= (isset($editData['status']) && $editData['status'] === 'On Leave') ? 'selected' : '' ?>>On Leave</option>
                            <option value="Resigned" <?= (isset($editData['status']) && $editData['status'] === 'Resigned') ? 'selected' : '' ?>>Resigned</option>
                        </select>
                    </div>
                </div>

                <div style="margin-top: 15px; display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <?= $editData ? '💾 Update Employee' : '➕ Add Employee' ?>
                    </button>
                    <button type="reset" class="btn btn-secondary">Clear</button>
                </div>
            </form>
        </div>
    </section>

    <!-- Employees Table -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">👥 Staff Directory (<?= count($employees) ?> records)</h2>
            <div class="toolbar" style="margin-bottom: 0;">
                <a href="employee_system.php?action=export_csv" class="btn btn-success btn-sm">📥 Export CSV</a>
                <button onclick="window.print()" class="btn btn-secondary btn-sm">🖨️ Print List</button>
            </div>
        </div>

        <div class="card-body">
            <!-- Filter toolbar -->
            <form method="get" action="employee_system.php" class="toolbar no-print">
                <div class="filters">
                    <input type="text" name="search" placeholder="Search by name, ID, title..." value="<?= e($search) ?>" style="min-width: 220px;">
                    
                    <select name="department">
                        <option value="">All Departments</option>
                        <?php foreach ($deptList as $d): ?>
                            <option value="<?= e($d) ?>" <?= $filterDept === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="Active" <?= $filterStatus === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="On Leave" <?= $filterStatus === 'On Leave' ? 'selected' : '' ?>>On Leave</option>
                        <option value="Resigned" <?= $filterStatus === 'Resigned' ? 'selected' : '' ?>>Resigned</option>
                    </select>

                    <select name="sort">
                        <option value="id_desc" <?= $sortBy === 'id_desc' ? 'selected' : '' ?>>Sort: Newest</option>
                        <option value="name_asc" <?= $sortBy === 'name_asc' ? 'selected' : '' ?>>Sort: Name (A-Z)</option>
                        <option value="salary_desc" <?= $sortBy === 'salary_desc' ? 'selected' : '' ?>>Sort: Salary (High to Low)</option>
                        <option value="salary_asc" <?= $sortBy === 'salary_asc' ? 'selected' : '' ?>>Sort: Salary (Low to High)</option>
                    </select>

                    <button type="submit" class="btn btn-primary btn-sm">🔍 Filter</button>
                    <?php if ($search !== '' || $filterDept !== '' || $filterStatus !== '' || $sortBy !== 'id_desc'): ?>
                        <a href="employee_system.php" class="btn btn-secondary btn-sm">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Emp ID</th>
                            <th>Employee Name</th>
                            <th>Department & Role</th>
                            <th>Contact Info</th>
                            <th>Salary</th>
                            <th>Status</th>
                            <th class="no-print">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($employees)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 25px; color: var(--text-muted);">No employees found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($employees as $emp): ?>
                                <tr>
                                    <td><strong><?= e($emp['emp_id']) ?></strong></td>
                                    <td>
                                        <div style="font-weight: 600;"><?= e($emp['name']) ?></div>
                                        <small style="color: var(--text-muted);">Joined: <?= e($emp['joining_date']) ?></small>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600;"><?= e($emp['department']) ?></div>
                                        <small style="color: var(--text-muted);"><?= e($emp['designation']) ?></small>
                                    </td>
                                    <td>
                                        <div>✉️ <?= e($emp['email']) ?></div>
                                        <small style="color: var(--text-muted);">📞 <?= e($emp['phone']) ?></small>
                                    </td>
                                    <td>
                                        <span style="font-weight: 600; color: #047857;">₹<?= number_format($emp['salary'], 2) ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                            $bClass = 'badge-active';
                                            if ($emp['status'] === 'On Leave') $bClass = 'badge-leave';
                                            if ($emp['status'] === 'Resigned') $bClass = 'badge-resigned';
                                        ?>
                                        <span class="badge <?= $bClass ?>"><?= e($emp['status']) ?></span>
                                    </td>
                                    <td class="no-print" style="white-space: nowrap;">
                                        <a href="employee_system.php?view=<?= (int)$emp['id'] ?>" class="btn btn-secondary btn-sm">👁️ View</a>
                                        <a href="employee_system.php?edit=<?= (int)$emp['id'] ?>#form-section" class="btn btn-primary btn-sm">✏️ Edit</a>
                                        <form method="post" action="employee_system.php" style="display:inline;" onsubmit="return confirm('Delete employee record for <?= e($emp['name']) ?>?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$emp['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Employee View Modal -->
    <?php if ($viewData): ?>
        <div class="modal-overlay">
            <div class="modal">
                <div class="modal-header">
                    <h3 style="margin: 0;">💼 Employee Profile Card</h3>
                    <a href="employee_system.php" style="text-decoration: none; font-size: 1.4rem; color: #64748b;">&times;</a>
                </div>
                <div class="modal-body">
                    <div style="text-align: center; margin-bottom: 20px;">
                        <div style="width: 70px; height: 70px; border-radius: 50%; background: #d1fae5; color: #065f46; display: inline-flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: bold; margin-bottom: 8px;">
                            <?= strtoupper(substr($viewData['name'], 0, 1)) ?>
                        </div>
                        <h2 style="font-size: 1.3rem; margin: 0;"><?= e($viewData['name']) ?></h2>
                        <div style="color: var(--text-muted); font-size: 0.9rem;"><?= e($viewData['designation']) ?> &bull; <?= e($viewData['department']) ?></div>
                    </div>

                    <div class="profile-grid">
                        <div class="profile-item">
                            <div class="profile-label">Employee ID</div>
                            <div class="profile-val"><?= e($viewData['emp_id']) ?></div>
                        </div>
                        <div class="profile-item">
                            <div class="profile-label">Status</div>
                            <div class="profile-val"><?= e($viewData['status']) ?></div>
                        </div>
                        <div class="profile-item">
                            <div class="profile-label">Work Email</div>
                            <div class="profile-val"><?= e($viewData['email']) ?></div>
                        </div>
                        <div class="profile-item">
                            <div class="profile-label">Contact Phone</div>
                            <div class="profile-val"><?= e($viewData['phone']) ?></div>
                        </div>
                        <div class="profile-item">
                            <div class="profile-label">Monthly Compensation</div>
                            <div class="profile-val" style="color: #047857;">₹<?= number_format($viewData['salary'], 2) ?></div>
                        </div>
                        <div class="profile-item">
                            <div class="profile-label">Joining Date</div>
                            <div class="profile-val"><?= e($viewData['joining_date']) ?></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="employee_system.php?edit=<?= (int)$viewData['id'] ?>#form-section" class="btn btn-primary btn-sm">Edit Employee</a>
                    <a href="employee_system.php" class="btn btn-secondary btn-sm">Close</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

</main>

<footer style="text-align: center; color: var(--text-muted); font-size: 0.85rem; margin-top: 30px;" class="no-print">
    PHP Practical Mini Project &bull; Employee Record Management System &bull; <?= date('Y') ?>
</footer>

</body>
</html>
