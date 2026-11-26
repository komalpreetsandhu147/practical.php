<?php
$db = new PDO('sqlite:' . __DIR__ . '/students.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$db->exec("CREATE TABLE IF NOT EXISTS students (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    course TEXT NOT NULL
)");

$message = '';
$editStudent = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $stmt = $db->prepare('DELETE FROM students WHERE id = ?');
        $stmt->execute([$_POST['id']]);
        $message = 'Student deleted.';
    } elseif ($action === 'save') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $id = $_POST['id'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $course === '') {
            $message = 'Please enter a name, valid email, and course.';
        } elseif ($id !== '') {
            $stmt = $db->prepare('UPDATE students SET name = ?, email = ?, course = ? WHERE id = ?');
            $stmt->execute([$name, $email, $course, $id]);
            $message = 'Student updated.';
        } else {
            $stmt = $db->prepare('INSERT INTO students (name, email, course) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, $course]);
            $message = 'Student registered.';
        }
    }
}

if (isset($_GET['edit'])) {
    $stmt = $db->prepare('SELECT * FROM students WHERE id = ?');
    $stmt->execute([$_GET['edit']]);
    $editStudent = $stmt->fetch(PDO::FETCH_ASSOC);
}

$students = $db->query('SELECT * FROM students ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Registration</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f2f4f7; margin: 30px; color: #222; }
        main { max-width: 850px; margin: auto; }
        section { background: white; padding: 20px; margin-bottom: 20px; border-radius: 8px; }
        label { display: block; margin-top: 12px; }
        input { width: 100%; padding: 9px; margin-top: 5px; box-sizing: border-box; }
        button, .button { display: inline-block; margin-top: 12px; padding: 8px 12px; border: 0; border-radius: 4px; background: #3157d5; color: white; text-decoration: none; cursor: pointer; }
        .delete { background: #b42318; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
    </style>
</head>
<body>
<main>
    <h1>Student Registration</h1>

    <section>
        <h2><?= $editStudent ? 'Edit student' : 'Register a student' ?></h2>
        <?php if ($message !== ''): ?>
            <p><?= h($message) ?></p>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editStudent['id'] ?? '') ?>">

            <label for="name">Name</label>
            <input id="name" name="name" required value="<?= h($editStudent['name'] ?? '') ?>">

            <label for="email">Email</label>
            <input id="email" name="email" type="email" required value="<?= h($editStudent['email'] ?? '') ?>">

            <label for="course">Course</label>
            <input id="course" name="course" required placeholder="For example, BCA" value="<?= h($editStudent['course'] ?? '') ?>">

            <button type="submit"><?= $editStudent ? 'Update student' : 'Register student' ?></button>
            <?php if ($editStudent): ?>
                <a class="button" href="project.php">Cancel</a>
            <?php endif; ?>
        </form>
    </section>

    <section>
        <h2>Student list</h2>
        <?php if (!$students): ?>
            <p>No students registered yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr><th>Name</th><th>Email</th><th>Course</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?= h($student['name']) ?></td>
                            <td><?= h($student['email']) ?></td>
                            <td><?= h($student['course']) ?></td>
                            <td>
                                <a href="project.php?edit=<?= (int) $student['id'] ?>">Edit</a>
                                <form method="post" style="display:inline" onsubmit="return confirm('Delete this student?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
                                    <button class="delete" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
