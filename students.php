<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Students';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    
    if ($action === 'add') {
        $student_id = trim($_POST['student_id'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($student_id && $full_name) {
            $stmt = $conn->prepare("INSERT INTO students (student_id, full_name, email) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $student_id, $full_name, $email);
            if ($stmt->execute()) {
                $message = 'Student added successfully.';
            } else {
                $message = 'Error: student ID may already exist.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $conn->query("DELETE FROM students WHERE id = $id");
            $message = 'Student deleted.';
        }
    }
}

$students = $conn->query("SELECT * FROM students ORDER BY full_name");

require_once 'includes/header.php';
?>

        <main class="main-content">
            <div class="page-header">
                <h1>Students</h1>
                <p>Manage student records</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success mb-2"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <div class="card mb-2">
                <div class="card-title">Add Student</div>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Student ID</label>
                            <input type="text" name="student_id" required placeholder="e.g. STU001">
                        </div>
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" required placeholder="Student name">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" placeholder="Optional">
                        </div>
                        <div class="form-group" style="align-self: flex-end;">
                            <button type="submit" class="btn btn-primary">Add Student</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-title">All Students</div>
                <?php if ($students->num_rows > 0): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $students->fetch_assoc()): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($row['student_id']) ?></code></td>
                                <td><?= htmlspecialchars($row['full_name']) ?></td>
                                <td class="text-muted"><?= htmlspecialchars($row['email'] ?? '-') ?></td>
                                <td>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this student?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <p>No students yet. Add one above.</p>
                </div>
                <?php endif; ?>
            </div>
        </main>

<?php require_once 'includes/footer.php'; ?>
