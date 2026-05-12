<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Subjects';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $description = trim($_POST['description'] ?? '');
        if ($name && $code) {
            $stmt = $conn->prepare("INSERT INTO subjects (name, code, description) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $name, $code, $description);
            if ($stmt->execute()) {
                $message = 'Subject added successfully.';
            } else {
                $message = 'Error: subject code may already exist.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $conn->query("DELETE FROM subjects WHERE id = $id");
            $message = 'Subject deleted.';
        }
    }
}

$subjects = $conn->query("SELECT s.*, 
    (SELECT COUNT(*) FROM enrollments WHERE subject_id = s.id) as enrollment_count,
    (SELECT COUNT(*) FROM grades WHERE subject_id = s.id) as grade_count
    FROM subjects s ORDER BY s.name");

require_once 'includes/header.php';
?>

        <main class="main-content">
            <div class="page-header">
                <h1>Subjects</h1>
                <p>Manage course subjects</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success mb-2"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <div class="card mb-2">
                <div class="card-title">Add Subject</div>
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" name="name" required placeholder="e.g. Mathematics">
                        </div>
                        <div class="form-group">
                            <label>Code</label>
                            <input type="text" name="code" required placeholder="e.g. MATH101">
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <input type="text" name="description" placeholder="Optional description">
                        </div>
                        <div class="form-group" style="align-self: flex-end;">
                            <button type="submit" class="btn btn-primary">Add Subject</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-title">All Subjects</div>
                <?php if ($subjects->num_rows > 0): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Enrollments</th>
                                <th>Grades</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $subjects->fetch_assoc()): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($row['code']) ?></code></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td class="text-muted"><?= htmlspecialchars($row['description'] ?? '-') ?></td>
                                <td><?= $row['enrollment_count'] ?></td>
                                <td><?= $row['grade_count'] ?></td>
                                <td>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this subject?');">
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
                    <p>No subjects yet. Add one above.</p>
                </div>
                <?php endif; ?>
            </div>
        </main>

<?php require_once 'includes/footer.php'; ?>
