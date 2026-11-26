<?php
/**
 * =======================================================================
 * MINI PROJECT: Library Book & Catalog Management System
 * Built for PHP / Web Development Practicals
 * Features: Full CRUD, Quick Issue/Return (+/-), Category Filter, Search,
 *           Statistics, CSV Export, SQL Injection Safe (PDO Prepared)
 * =======================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$dbFile = __DIR__ . '/library_data.sqlite';
try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    $pdo->exec("CREATE TABLE IF NOT EXISTS books (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        isbn TEXT UNIQUE NOT NULL,
        title TEXT NOT NULL,
        author TEXT NOT NULL,
        category TEXT NOT NULL,
        total_copies INTEGER NOT NULL DEFAULT 1,
        available_copies INTEGER NOT NULL DEFAULT 1,
        rack_no TEXT NOT NULL,
        published_year INTEGER NOT NULL,
        status TEXT NOT NULL DEFAULT 'Available',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Seed sample books
    $checkCount = $pdo->query("SELECT COUNT(*) AS count FROM books")->fetch();
    if ($checkCount['count'] == 0) {
        $sampleBooks = [
            ['978-0131103627', 'The C Programming Language', 'Brian W. Kernighan & Dennis M. Ritchie', 'Computer Science', 5, 4, 'Rack CS-01', 1988, 'Available'],
            ['978-0262033848', 'Introduction to Algorithms (CLRS)', 'Thomas H. Cormen et al.', 'Algorithms', 4, 2, 'Rack AL-03', 2009, 'Available'],
            ['978-0596000486', 'PHP & MySQL Web Development', 'Luke Welling & Laura Thomson', 'Web Engineering', 6, 5, 'Rack WEB-02', 2016, 'Available'],
            ['978-0132350884', 'Clean Code', 'Robert C. Martin', 'Software Engineering', 3, 0, 'Rack SE-05', 2008, 'Issued Out'],
            ['978-1449331818', 'Learning JavaScript Design Patterns', 'Addy Osmani', 'Web Engineering', 4, 3, 'Rack JS-01', 2012, 'Available']
        ];
        $ins = $pdo->prepare("INSERT INTO books (isbn, title, author, category, total_copies, available_copies, rack_no, published_year, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($sampleBooks as $sb) {
            $ins->execute($sb);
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
    header('Content-Disposition: attachment; filename=library_books_' . date('Y-m-d') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'ISBN', 'Book Title', 'Author', 'Category', 'Total Copies', 'Available Copies', 'Rack No', 'Published Year', 'Status', 'Registered At']);
    $rows = $pdo->query("SELECT * FROM books ORDER BY id ASC")->fetchAll();
    foreach ($rows as $r) {
        fputcsv($out, [$r['id'], $r['isbn'], $r['title'], $r['author'], $r['category'], $r['total_copies'], $r['available_copies'], $r['rack_no'], $r['published_year'], $r['status'], $r['created_at']]);
    }
    fclose($out);
    exit;
}

// POST Requests
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    // QUICK ISSUE BOOK (-1 available)
    if ($action === 'issue') {
        $id = (int)($_POST['id'] ?? 0);
        $book = $pdo->query("SELECT * FROM books WHERE id = $id")->fetch();
        if ($book && $book['available_copies'] > 0) {
            $newAvail = $book['available_copies'] - 1;
            $newStatus = ($newAvail === 0) ? 'Issued Out' : 'Available';
            $upd = $pdo->prepare("UPDATE books SET available_copies = ?, status = ? WHERE id = ?");
            $upd->execute([$newAvail, $newStatus, $id]);
            setFlash('success', "1 copy of '{$book['title']}' issued successfully.");
        } else {
            setFlash('error', "No copies available to issue.");
        }
        header("Location: library_system.php");
        exit;
    }

    // QUICK RETURN BOOK (+1 available)
    if ($action === 'return') {
        $id = (int)($_POST['id'] ?? 0);
        $book = $pdo->query("SELECT * FROM books WHERE id = $id")->fetch();
        if ($book && $book['available_copies'] < $book['total_copies']) {
            $newAvail = $book['available_copies'] + 1;
            $newStatus = 'Available';
            $upd = $pdo->prepare("UPDATE books SET available_copies = ?, status = ? WHERE id = ?");
            $upd->execute([$newAvail, $newStatus, $id]);
            setFlash('success', "1 copy of '{$book['title']}' returned to shelf.");
        } else {
            setFlash('error', "All copies are already accounted for in the library.");
        }
        header("Location: library_system.php");
        exit;
    }

    // DELETE BOOK
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
            $stmt->execute([$id]);
            setFlash('success', 'Book entry removed from catalog.');
        }
        header("Location: library_system.php");
        exit;
    }

    // SAVE OR UPDATE
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $isbn = trim($_POST['isbn'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $total_copies = (int)($_POST['total_copies'] ?? 1);
        $available_copies = (int)($_POST['available_copies'] ?? 1);
        $rack_no = trim($_POST['rack_no'] ?? '');
        $published_year = (int)($_POST['published_year'] ?? date('Y'));
        
        $status = ($available_copies > 0) ? 'Available' : 'Issued Out';

        $errors = [];
        if ($isbn === '') $errors[] = 'ISBN is required.';
        if ($title === '') $errors[] = 'Book title is required.';
        if ($author === '') $errors[] = 'Author name is required.';
        if ($category === '') $errors[] = 'Category is required.';
        if ($total_copies < 1) $errors[] = 'Total copies must be at least 1.';
        if ($available_copies < 0 || $available_copies > $total_copies) $errors[] = 'Available copies must be between 0 and total copies.';
        if ($rack_no === '') $errors[] = 'Shelf / Rack location is required.';

        // Check duplicate ISBN
        if ($id > 0) {
            $dup = $pdo->prepare("SELECT id FROM books WHERE isbn = ? AND id != ?");
            $dup->execute([$isbn, $id]);
        } else {
            $dup = $pdo->prepare("SELECT id FROM books WHERE isbn = ?");
            $dup->execute([$isbn]);
        }
        if ($dup->fetch()) {
            $errors[] = "ISBN '$isbn' already exists in library catalogue.";
        }

        if (empty($errors)) {
            if ($id > 0) {
                $u = $pdo->prepare("UPDATE books SET isbn=?, title=?, author=?, category=?, total_copies=?, available_copies=?, rack_no=?, published_year=?, status=? WHERE id=?");
                $u->execute([$isbn, $title, $author, $category, $total_copies, $available_copies, $rack_no, $published_year, $status, $id]);
                setFlash('success', "Book '{$title}' updated successfully.");
            } else {
                $ins = $pdo->prepare("INSERT INTO books (isbn, title, author, category, total_copies, available_copies, rack_no, published_year, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([$isbn, $title, $author, $category, $total_copies, $available_copies, $rack_no, $published_year, $status]);
                setFlash('success', "New book '{$title}' added to catalog.");
            }
            header("Location: library_system.php");
            exit;
        } else {
            setFlash('error', implode('<br>', $errors));
        }
    }
}

// Edit Query
$editData = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editData = $stmt->fetch();
}

// Search and Filter
$search = trim($_GET['search'] ?? '');
$filterCategory = trim($_GET['category'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');
$sortBy = trim($_GET['sort'] ?? 'id_desc');

$querySql = "SELECT * FROM books WHERE 1=1";
$params = [];

if ($search !== '') {
    $querySql .= " AND (title LIKE ? OR author LIKE ? OR isbn LIKE ? OR rack_no LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
}

if ($filterCategory !== '') {
    $querySql .= " AND category = ?";
    $params[] = $filterCategory;
}

if ($filterStatus !== '') {
    $querySql .= " AND status = ?";
    $params[] = $filterStatus;
}

switch ($sortBy) {
    case 'title_asc': $querySql .= " ORDER BY title ASC"; break;
    case 'author_asc': $querySql .= " ORDER BY author ASC"; break;
    case 'year_desc':  $querySql .= " ORDER BY published_year DESC"; break;
    case 'avail_desc': $querySql .= " ORDER BY available_copies DESC"; break;
    default:           $querySql .= " ORDER BY id DESC"; break;
}

$stmt = $pdo->prepare($querySql);
$stmt->execute($params);
$books = $stmt->fetchAll();

// Statistics
$totalTitles = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$totalPhysicalBooks = $pdo->query("SELECT SUM(total_copies) FROM books")->fetchColumn() ?: 0;
$totalAvailableCopies = $pdo->query("SELECT SUM(available_copies) FROM books")->fetchColumn() ?: 0;
$totalIssued = $totalPhysicalBooks - $totalAvailableCopies;

$categoryList = ['Computer Science', 'Algorithms', 'Web Engineering', 'Software Engineering', 'Database Systems', 'Mathematics', 'General Science'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Book Management System</title>
    <style>
        :root {
            --primary: #7c3aed;
            --primary-hover: #6d28d9;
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
        .badge-available { background: #dcfce7; color: #15803d; }
        .badge-issued { background: #fee2e2; color: #b91c1c; }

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
        <span>📚 Library Management System</span>
    </a>
    <nav class="nav-links">
        <a href="miniproject.php" class="nav-link">🎓 Student Registration</a>
        <a href="employee_system.php" class="nav-link">💼 Employee Records</a>
        <a href="library_system.php" class="nav-link active">📚 Library Management</a>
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
            <div class="stat-label">Total Unique Titles</div>
            <div class="stat-value"><?= (int)$totalTitles ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Physical Copies</div>
            <div class="stat-value"><?= (int)$totalPhysicalBooks ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Available on Shelf</div>
            <div class="stat-value" style="color: var(--success);"><?= (int)$totalAvailableCopies ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Currently Issued</div>
            <div class="stat-value" style="color: var(--warning);"><?= (int)$totalIssued ?></div>
        </div>
    </div>

    <!-- Add/Edit Book Form -->
    <section class="card" id="form-section">
        <div class="card-header">
            <h2 class="card-title"><?= $editData ? '✏️ Edit Book Record' : '➕ Add Book to Catalog' ?></h2>
            <?php if ($editData): ?>
                <a href="library_system.php" class="btn btn-secondary btn-sm">Cancel Edit</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form method="post" action="library_system.php">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= e($editData['id'] ?? 0) ?>">

                <div class="form-grid">
                    <div class="input-group">
                        <label for="isbn"><strong>ISBN Number *</strong></label>
                        <input type="text" id="isbn" name="isbn" required placeholder="e.g. 978-0131103627" value="<?= e($editData['isbn'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="title"><strong>Book Title *</strong></label>
                        <input type="text" id="title" name="title" required placeholder="e.g. Clean Code" value="<?= e($editData['title'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="author"><strong>Author(s) *</strong></label>
                        <input type="text" id="author" name="author" required placeholder="e.g. Robert C. Martin" value="<?= e($editData['author'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="category"><strong>Category / Subject *</strong></label>
                        <select id="category" name="category" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categoryList as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= (isset($editData['category']) && $editData['category'] === $cat) ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="input-group">
                        <label for="total_copies"><strong>Total Physical Copies *</strong></label>
                        <input type="number" id="total_copies" name="total_copies" required min="1" value="<?= e($editData['total_copies'] ?? 1) ?>">
                    </div>

                    <div class="input-group">
                        <label for="available_copies"><strong>Available Copies *</strong></label>
                        <input type="number" id="available_copies" name="available_copies" required min="0" value="<?= e($editData['available_copies'] ?? 1) ?>">
                    </div>

                    <div class="input-group">
                        <label for="rack_no"><strong>Shelf / Rack Location *</strong></label>
                        <input type="text" id="rack_no" name="rack_no" required placeholder="e.g. Rack CS-04" value="<?= e($editData['rack_no'] ?? '') ?>">
                    </div>

                    <div class="input-group">
                        <label for="published_year"><strong>Publication Year *</strong></label>
                        <input type="number" id="published_year" name="published_year" required min="1900" max="2099" value="<?= e($editData['published_year'] ?? date('Y')) ?>">
                    </div>
                </div>

                <div style="margin-top: 15px; display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <?= $editData ? '💾 Update Book' : '➕ Save to Catalog' ?>
                    </button>
                    <button type="reset" class="btn btn-secondary">Clear</button>
                </div>
            </form>
        </div>
    </section>

    <!-- Books Catalog Table -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">📖 Library Catalog & Stock (<?= count($books) ?> books)</h2>
            <div class="toolbar" style="margin-bottom: 0;">
                <a href="library_system.php?action=export_csv" class="btn btn-success btn-sm">📥 Export CSV</a>
                <button onclick="window.print()" class="btn btn-secondary btn-sm">🖨️ Print List</button>
            </div>
        </div>

        <div class="card-body">
            <!-- Filter Toolbar -->
            <form method="get" action="library_system.php" class="toolbar no-print">
                <div class="filters">
                    <input type="text" name="search" placeholder="Search by title, author, ISBN..." value="<?= e($search) ?>" style="min-width: 230px;">
                    
                    <select name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categoryList as $c): ?>
                            <option value="<?= e($c) ?>" <?= $filterCategory === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="Available" <?= $filterStatus === 'Available' ? 'selected' : '' ?>>Available</option>
                        <option value="Issued Out" <?= $filterStatus === 'Issued Out' ? 'selected' : '' ?>>Issued Out</option>
                    </select>

                    <select name="sort">
                        <option value="id_desc" <?= $sortBy === 'id_desc' ? 'selected' : '' ?>>Sort: Newest</option>
                        <option value="title_asc" <?= $sortBy === 'title_asc' ? 'selected' : '' ?>>Sort: Title (A-Z)</option>
                        <option value="author_asc" <?= $sortBy === 'author_asc' ? 'selected' : '' ?>>Sort: Author (A-Z)</option>
                        <option value="year_desc" <?= $sortBy === 'year_desc' ? 'selected' : '' ?>>Sort: Year (Recent)</option>
                    </select>

                    <button type="submit" class="btn btn-primary btn-sm">🔍 Filter</button>
                    <?php if ($search !== '' || $filterCategory !== '' || $filterStatus !== '' || $sortBy !== 'id_desc'): ?>
                        <a href="library_system.php" class="btn btn-secondary btn-sm">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ISBN</th>
                            <th>Book Title & Author</th>
                            <th>Category</th>
                            <th>Copies (Avail / Total)</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th class="no-print">Quick Circulation & Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($books)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 25px; color: var(--text-muted);">No books in library match criteria.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($books as $b): ?>
                                <tr>
                                    <td><code><?= e($b['isbn']) ?></code></td>
                                    <td>
                                        <div style="font-weight: 600; font-size: 0.95rem;"><?= e($b['title']) ?></div>
                                        <small style="color: var(--text-muted);">By <?= e($b['author']) ?> (<?= e($b['published_year']) ?>)</small>
                                    </td>
                                    <td><?= e($b['category']) ?></td>
                                    <td>
                                        <strong style="color: <?= $b['available_copies'] > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                                            <?= (int)$b['available_copies'] ?>
                                        </strong> / <?= (int)$b['total_copies'] ?>
                                    </td>
                                    <td><span style="background: #f1f5f9; padding: 2px 6px; border-radius: 4px;"><?= e($b['rack_no']) ?></span></td>
                                    <td>
                                        <span class="badge <?= $b['status'] === 'Available' ? 'badge-available' : 'badge-issued' ?>">
                                            <?= e($b['status']) ?>
                                        </span>
                                    </td>
                                    <td class="no-print" style="white-space: nowrap;">
                                        <!-- Quick Issue Button -->
                                        <form method="post" action="library_system.php" style="display:inline;">
                                            <input type="hidden" name="action" value="issue">
                                            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm" title="Issue 1 Copy" <?= $b['available_copies'] <= 0 ? 'disabled' : '' ?>>📤 Issue</button>
                                        </form>

                                        <!-- Quick Return Button -->
                                        <form method="post" action="library_system.php" style="display:inline;">
                                            <input type="hidden" name="action" value="return">
                                            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm" title="Return 1 Copy" <?= $b['available_copies'] >= $b['total_copies'] ? 'disabled' : '' ?>>📥 Return</button>
                                        </form>

                                        <a href="library_system.php?edit=<?= (int)$b['id'] ?>#form-section" class="btn btn-primary btn-sm">✏️</a>

                                        <form method="post" action="library_system.php" style="display:inline;" onsubmit="return confirm('Delete book <?= e($b['title']) ?>?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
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

</main>

<footer style="text-align: center; color: var(--text-muted); font-size: 0.85rem; margin-top: 30px;" class="no-print">
    PHP Practical Mini Project &bull; Library Management System &bull; <?= date('Y') ?>
</footer>

</body>
</html>
