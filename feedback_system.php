<?php
/**
 * =======================================================================
 * MINI PROJECT: Online Feedback & Grievance Review System
 * Built for PHP / Web Development Practicals
 * Features: Star Rating System, Sentiment Breakdown, Admin Status Update,
 *           Search, Filter, CSV Export, Prepared Statements, XSS Protection
 * =======================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$dbFile = __DIR__ . '/feedback_data.sqlite';
try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    $pdo->exec("CREATE TABLE IF NOT EXISTS feedbacks (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL,
        category TEXT NOT NULL,
        rating INTEGER NOT NULL,
        subject TEXT NOT NULL,
        message TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'New',
        admin_notes TEXT DEFAULT '',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Seed sample feedback records
    $checkCount = $pdo->query("SELECT COUNT(*) AS count FROM feedbacks")->fetch();
    if ($checkCount['count'] == 0) {
        $sample = [
            ['Kavita Nair', 'kavita.nair@example.com', 'Teaching & Faculty', 5, 'Exceptional Web Dev Sessions', 'The PHP and MySQL practical lab sessions are very helpful and hands-on!', 'Resolved', 'Thank you for your valuable feedback!'],
            ['Aditya Joshi', 'aditya.j@example.com', 'Lab Infrastructure', 4, 'High Speed Internet in Lab 3', 'Computers in Lab 3 run very well, but adding extra power outlets would be great.', 'Under Review', 'Noted, facilities team will inspect.'],
            ['Simran Kaur', 'simran.k@example.com', 'Course Curriculum', 5, 'Modern Syllabus', 'Great inclusion of PDO and security topics in the practical syllabus.', 'Resolved', 'Glad you like it.'],
            ['Manish Pandey', 'manish.p@example.com', 'Campus Facilities', 3, 'Library Air Conditioning', 'During afternoon hours, the library AC needs lower temperature setting.', 'New', ''],
            ['Deepak Soni', 'deepak.s@example.com', 'Overall Experience', 5, 'Campus Culture and Labs', 'Overall outstanding learning atmosphere and supportive mentors.', 'New', '']
        ];
        $ins = $pdo->prepare("INSERT INTO feedbacks (name, email, category, rating, subject, message, status, admin_notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($sample as $row) {
            $ins->execute($row);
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

// CSV Export
if (isset($_GET['action']) && $_GET['action'] === 'export_csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=feedback_data_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'User Name', 'Email', 'Category', 'Rating', 'Subject', 'Message', 'Status', 'Admin Notes', 'Date Submitted']);
    $rows = $pdo->query("SELECT * FROM feedbacks ORDER BY id DESC")->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, [$r['id'], $r['name'], $r['email'], $r['category'], $r['rating'], $r['subject'], $r['message'], $r['status'], $r['admin_notes'], $r['created_at']]);
    }
    fclose($out);
    exit;
}

// POST Requests
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    // DELETE FEEDBACK
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM feedbacks WHERE id = ?");
            $stmt->execute([$id]);
            setFlash('success', 'Feedback entry removed.');
        }
        header("Location: feedback_system.php");
        exit;
    }

    // UPDATE STATUS & ADMIN NOTE
    if ($action === 'update_status') {
        $id = (int)($_POST['id'] ?? 0);
        $status = trim($_POST['status'] ?? 'New');
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        $u = $pdo->prepare("UPDATE feedbacks SET status = ?, admin_notes = ? WHERE id = ?");
        $u->execute([$status, $admin_notes, $id]);
        setFlash('success', 'Feedback status updated.');
        header("Location: feedback_system.php");
        exit;
    }

    // SUBMIT NEW FEEDBACK
    if ($action === 'save') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $rating = (int)($_POST['rating'] ?? 5);
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        $errors = [];
        if ($name === '') $errors[] = 'Your name is required.';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if ($category === '') $errors[] = 'Please choose a category.';
        if ($rating < 1 || $rating > 5) $errors[] = 'Please select a valid rating (1 to 5).';
        if ($subject === '') $errors[] = 'Feedback topic / subject is required.';
        if ($message === '') $errors[] = 'Message content cannot be blank.';

        if (empty($errors)) {
            $ins = $pdo->prepare("INSERT INTO feedbacks (name, email, category, rating, subject, message) VALUES (?, ?, ?, ?, ?, ?)");
            $ins->execute([$name, $email, $category, $rating, $subject, $message]);
            setFlash('success', "Thank you, {$name}! Your feedback has been recorded successfully.");
            header("Location: feedback_system.php");
            exit;
        } else {
            setFlash('error', implode('<br>', $errors));
        }
    }
}

// Search and Filter
$search = trim($_GET['search'] ?? '');
$filterCategory = trim($_GET['category'] ?? '');
$filterRating = trim($_GET['rating'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');

$querySql = "SELECT * FROM feedbacks WHERE 1=1";
$params = [];

if ($search !== '') {
    $querySql .= " AND (name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
}

if ($filterCategory !== '') {
    $querySql .= " AND category = ?";
    $params[] = $filterCategory;
}

if ($filterRating !== '') {
    $querySql .= " AND rating = ?";
    $params[] = (int)$filterRating;
}

if ($filterStatus !== '') {
    $querySql .= " AND status = ?";
    $params[] = $filterStatus;
}

$querySql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($querySql);
$stmt->execute($params);
$feedbacks = $stmt->fetchAll();

// Analytics
$totalCount = $pdo->query("SELECT COUNT(*) FROM feedbacks")->fetchColumn() ?: 0;
$avgRating = $pdo->query("SELECT AVG(rating) FROM feedbacks")->fetchColumn() ?: 0;
$resolvedCount = $pdo->query("SELECT COUNT(*) FROM feedbacks WHERE status='Resolved'")->fetchColumn() ?: 0;

// Star distribution
$starCounts = [];
for ($i = 5; $i >= 1; $i--) {
    $starCounts[$i] = (int)$pdo->query("SELECT COUNT(*) FROM feedbacks WHERE rating = $i")->fetchColumn();
}

$categoryList = ['Teaching & Faculty', 'Course Curriculum', 'Lab Infrastructure', 'Campus Facilities', 'Overall Experience'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Feedback & Grievance System</title>
    <style>
        :root {
            --primary: #ea580c;
            --primary-hover: #c2410c;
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

        input, select, textarea { padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; background: white; outline: none; }
        .input-group { display: flex; flex-direction: column; gap: 5px; margin-bottom: 14px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 15px; }

        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 24px; overflow: hidden; }
        .card-header { padding: 16px 20px; border-bottom: 1px solid var(--border); background: #fcfdfe; display: flex; justify-content: space-between; align-items: center; }
        .card-title { font-size: 1.15rem; font-weight: 700; }
        .card-body { padding: 20px; }

        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.92rem; }
        th { background: #f8fafc; padding: 12px 14px; font-weight: 600; color: #475569; border-bottom: 2px solid var(--border); }
        td { padding: 12px 14px; border-bottom: 1px solid var(--border); vertical-align: top; }
        tr:hover td { background-color: #f8fafc; }

        .badge { display: inline-block; padding: 3px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; }
        .badge-new { background: #dbeafe; color: #1d4ed8; }
        .badge-review { background: #fef3c7; color: #b45309; }
        .badge-resolved { background: #dcfce7; color: #15803d; }

        .star-gold { color: #f59e0b; font-size: 1.1rem; }
        .progress-bar-bg { background: #e2e8f0; border-radius: 9999px; height: 8px; width: 100%; overflow: hidden; }
        .progress-bar-fill { background: #f59e0b; height: 100%; border-radius: 9999px; }

        @media print {
            .navbar, .toolbar, .btn, .no-print { display: none !important; }
            body { background: white; padding: 0; }
            .card { border: none; box-shadow: none; }
            th, td { border: 1px solid #000; }
        }
    </style>
</head>
<body>

<header class="navbar no-print">
    <a href="miniproject.php" class="navbar-brand">
        <span>💬 Online Feedback System</span>
    </a>
    <nav class="nav-links">
        <a href="miniproject.php" class="nav-link">🎓 Student Registration</a>
        <a href="employee_system.php" class="nav-link">💼 Employee Records</a>
        <a href="library_system.php" class="nav-link">📚 Library Management</a>
        <a href="feedback_system.php" class="nav-link active">💬 Online Feedback</a>
    </nav>
</header>

<main class="container">

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= $flash['message'] ?>
        </div>
    <?php endif; ?>

    <!-- Statistics & Rating Summary -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Submissions</div>
            <div class="stat-value"><?= (int)$totalCount ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Average Satisfaction Rating</div>
            <div class="stat-value" style="color: #ea580c;">
                ⭐ <?= number_format($avgRating, 1) ?> <span style="font-size: 1rem; color: var(--text-muted); font-weight: normal;">/ 5.0</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Resolved Feedback</div>
            <div class="stat-value" style="color: var(--success);"><?= (int)$resolvedCount ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Rating Distribution</div>
            <div style="margin-top: 8px; display: flex; flex-direction: column; gap: 4px; font-size: 0.8rem;">
                <?php foreach ($starCounts as $stars => $cnt): ?>
                    <?php $pct = $totalCount > 0 ? round(($cnt / $totalCount) * 100) : 0; ?>
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <span><?= $stars ?>★</span>
                        <div class="progress-bar-bg">
                            <div class="progress-bar-fill" style="width: <?= $pct ?>%;"></div>
                        </div>
                        <span style="color: var(--text-muted); min-width: 25px;"><?= $cnt ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Submit Feedback Form -->
    <section class="card" id="form-section">
        <div class="card-header">
            <h2 class="card-title">📝 Submit Your Feedback / Review</h2>
        </div>
        <div class="card-body">
            <form method="post" action="feedback_system.php">
                <input type="hidden" name="action" value="save">

                <div class="form-grid">
                    <div class="input-group">
                        <label for="name"><strong>Your Name *</strong></label>
                        <input type="text" id="name" name="name" required placeholder="e.g. Priya Sharma">
                    </div>

                    <div class="input-group">
                        <label for="email"><strong>Your Email Address *</strong></label>
                        <input type="email" id="email" name="email" required placeholder="priya@example.com">
                    </div>

                    <div class="input-group">
                        <label for="category"><strong>Feedback Category *</strong></label>
                        <select id="category" name="category" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categoryList as $cat): ?>
                                <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="input-group">
                        <label for="rating"><strong>Experience Rating *</strong></label>
                        <select id="rating" name="rating" required>
                            <option value="5">⭐⭐⭐⭐⭐ 5 Stars - Excellent</option>
                            <option value="4">⭐⭐⭐⭐ 4 Stars - Very Good</option>
                            <option value="3">⭐⭐⭐ 3 Stars - Average</option>
                            <option value="2">⭐⭐ 2 Stars - Below Average</option>
                            <option value="1">⭐ 1 Star - Poor</option>
                        </select>
                    </div>

                    <div class="input-group" style="grid-column: 1 / -1;">
                        <label for="subject"><strong>Subject / Topic *</strong></label>
                        <input type="text" id="subject" name="subject" required placeholder="e.g. Lab equipment and software setup">
                    </div>

                    <div class="input-group" style="grid-column: 1 / -1;">
                        <label for="message"><strong>Detailed Comments / Suggestions *</strong></label>
                        <textarea id="message" name="message" rows="3" required placeholder="Write your comments, observations or recommendations here..."></textarea>
                    </div>
                </div>

                <div style="margin-top: 15px; display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">🚀 Submit Feedback</button>
                    <button type="reset" class="btn btn-secondary">Clear</button>
                </div>
            </form>
        </div>
    </section>

    <!-- Feedback Entries Card -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">💬 Feedbacks & Inquiries Directory (<?= count($feedbacks) ?> entries)</h2>
            <div class="toolbar" style="margin-bottom: 0;">
                <a href="feedback_system.php?action=export_csv" class="btn btn-success btn-sm">📥 Export CSV</a>
                <button onclick="window.print()" class="btn btn-secondary btn-sm">🖨️ Print Summary</button>
            </div>
        </div>

        <div class="card-body">
            <!-- Filter Toolbar -->
            <form method="get" action="feedback_system.php" class="toolbar no-print">
                <div class="filters">
                    <input type="text" name="search" placeholder="Search comments, names, subjects..." value="<?= e($search) ?>" style="min-width: 240px;">
                    
                    <select name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categoryList as $c): ?>
                            <option value="<?= e($c) ?>" <?= $filterCategory === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select name="rating">
                        <option value="">All Ratings</option>
                        <option value="5" <?= $filterRating === '5' ? 'selected' : '' ?>>5 Stars</option>
                        <option value="4" <?= $filterRating === '4' ? 'selected' : '' ?>>4 Stars</option>
                        <option value="3" <?= $filterRating === '3' ? 'selected' : '' ?>>3 Stars</option>
                        <option value="2" <?= $filterRating === '2' ? 'selected' : '' ?>>2 Stars</option>
                        <option value="1" <?= $filterRating === '1' ? 'selected' : '' ?>>1 Star</option>
                    </select>

                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="New" <?= $filterStatus === 'New' ? 'selected' : '' ?>>New</option>
                        <option value="Under Review" <?= $filterStatus === 'Under Review' ? 'selected' : '' ?>>Under Review</option>
                        <option value="Resolved" <?= $filterStatus === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                    </select>

                    <button type="submit" class="btn btn-primary btn-sm">🔍 Filter</button>
                    <?php if ($search !== '' || $filterCategory !== '' || $filterRating !== '' || $filterStatus !== ''): ?>
                        <a href="feedback_system.php" class="btn btn-secondary btn-sm">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>User & Date</th>
                            <th>Rating & Category</th>
                            <th>Subject & Feedback</th>
                            <th>Status & Response</th>
                            <th class="no-print">Admin Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($feedbacks)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 25px; color: var(--text-muted);">No feedback records found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($feedbacks as $fb): ?>
                                <tr>
                                    <td style="min-width: 170px;">
                                        <div style="font-weight: 600;"><?= e($fb['name']) ?></div>
                                        <small style="color: var(--text-muted);"><?= e($fb['email']) ?></small>
                                        <div style="font-size: 0.75rem; color: #94a3b8; margin-top: 4px;"><?= e($fb['created_at']) ?></div>
                                    </td>
                                    <td style="min-width: 150px;">
                                        <div class="star-gold">
                                            <?= str_repeat('★', (int)$fb['rating']) . str_repeat('☆', 5 - (int)$fb['rating']) ?>
                                        </div>
                                        <small style="font-weight: 600; color: #475569;"><?= e($fb['category']) ?></small>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--text-main); margin-bottom: 4px;"><?= e($fb['subject']) ?></div>
                                        <div style="color: #334155; font-size: 0.9rem; white-space: pre-line;"><?= e($fb['message']) ?></div>
                                    </td>
                                    <td style="min-width: 170px;">
                                        <?php 
                                            $stClass = 'badge-new';
                                            if ($fb['status'] === 'Under Review') $stClass = 'badge-review';
                                            if ($fb['status'] === 'Resolved') $stClass = 'badge-resolved';
                                        ?>
                                        <span class="badge <?= $stClass ?>"><?= e($fb['status']) ?></span>
                                        <?php if (!empty($fb['admin_notes'])): ?>
                                            <div style="margin-top: 5px; font-size: 0.8rem; background: #f8fafc; padding: 5px 8px; border-radius: 4px; border-left: 2px solid var(--primary);">
                                                <strong>Reply:</strong> <?= e($fb['admin_notes']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="no-print" style="white-space: nowrap;">
                                        <!-- Inline Quick Status Update Form -->
                                        <form method="post" action="feedback_system.php" style="margin-bottom: 6px;">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="id" value="<?= (int)$fb['id'] ?>">
                                            <div style="display: flex; gap: 4px; align-items: center;">
                                                <select name="status" style="padding: 3px 6px; font-size: 0.8rem;">
                                                    <option value="New" <?= $fb['status'] === 'New' ? 'selected' : '' ?>>New</option>
                                                    <option value="Under Review" <?= $fb['status'] === 'Under Review' ? 'selected' : '' ?>>In Review</option>
                                                    <option value="Resolved" <?= $fb['status'] === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                                                </select>
                                                <button type="submit" class="btn btn-secondary btn-sm" style="padding: 3px 8px;">Update</button>
                                            </div>
                                        </form>

                                        <form method="post" action="feedback_system.php" onsubmit="return confirm('Delete this feedback entry?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$fb['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" style="padding: 3px 8px;">🗑️ Delete</button>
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

</main>

<footer style="text-align: center; color: var(--text-muted); font-size: 0.85rem; margin-top: 30px;" class="no-print">
    PHP Practical Mini Project &bull; Online Feedback & Review System &bull; <?= date('Y') ?>
</footer>

</body>
</html>
