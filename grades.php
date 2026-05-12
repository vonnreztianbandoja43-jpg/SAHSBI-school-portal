<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Grades';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    $grade = (float)($_POST['grade'] ?? 0);
    $type = $_POST['type'] ?? 'assignment';
    $period = trim($_POST['period'] ?? '');

    if ($student_id && $subject_id && $grade >= 0) {
        $stmt = $conn->prepare("INSERT INTO grades (student_id, subject_id, grade, type, period, recorded_by) VALUES (?, ?, ?, ?, ?, ?)");
        $admin_id = $_SESSION['admin_id'];
        $stmt->bind_param('iidssi', $student_id, $subject_id, $grade, $type, $period, $admin_id);
        if ($stmt->execute()) {
            $message = 'Grade recorded successfully.';
        } else {
            $message = 'Error recording grade.';
        }
    }
}

$students = $conn->query("SELECT id, student_id, full_name FROM students ORDER BY full_name");
$subjects = $conn->query("SELECT id, name, code FROM subjects ORDER BY name");

$filter_student = (int)($_GET['student'] ?? 0);
$filter_subject = (int)($_GET['subject'] ?? 0);

$grades_query = "
    SELECT g.*, s.full_name as student_name, s.student_id as student_code, sub.name as subject_name 
    FROM grades g 
    JOIN students s ON g.student_id = s.id 
    JOIN subjects sub ON g.subject_id = sub.id 
    WHERE 1=1
";
$params = [];
$types = '';

if ($filter_student > 0) {
    $grades_query .= " AND g.student_id = ?";
    $params[] = $filter_student;
    $types .= 'i';
}
if ($filter_subject > 0) {
    $grades_query .= " AND g.subject_id = ?";
    $params[] = $filter_subject;
    $types .= 'i';
}

$grades_query .= " ORDER BY g.recorded_at DESC LIMIT 100";

if ($types) {
    $stmt = $conn->prepare($grades_query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $grades = $stmt->get_result();
} else {
    $grades = $conn->query($grades_query);
}

require_once 'includes/header.php';
?>

        <main class="main-content">
            <div class="page-header">
                <h1>Grades</h1>
                <p>Record and manage student grades</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success mb-2"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <div class="card mb-2">
                <div class="card-title">Record Grade</div>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Student</label>
                            <select name="student_id" required>
                                <option value="">Select student</option>
                                <?php while ($s = $students->fetch_assoc()): ?>
                                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['full_name']) ?> (<?= htmlspecialchars($s['student_id']) ?>)</option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Subject</label>
                            <select name="subject_id" required>
                                <option value="">Select subject</option>
                                <?php $subjects->data_seek(0); while ($sub = $subjects->fetch_assoc()): ?>
                                    <option value="<?= $sub['id'] ?>"><?= htmlspecialchars($sub['name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Grade</label>
                            <input type="number" name="grade" step="0.01" min="0" max="100" required placeholder="0–100">
                        </div>
                        <div class="form-group">
                            <label>Type</label>
                            <select name="type">
                                <option value="quiz">Quiz</option>
                                <option value="assignment">Assignment</option>
                                <option value="exam">Exam</option>
                                <option value="final">Final</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Period</label>
                            <input type="text" name="period" placeholder="e.g. Q1, Midterm">
                        </div>
                        <div class="form-group" style="align-self: flex-end;">
                            <button type="submit" class="btn btn-primary">Record</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-title">Grade History</div>
                <form method="GET" class="form-row mb-2">
                    <div class="form-group">
                        <label>Student</label>
                        <select name="student">
                            <option value="">All</option>
                            <?php $students->data_seek(0); while ($s = $students->fetch_assoc()): ?>
                                <option value="<?= $s['id'] ?>" <?= $filter_student == $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['full_name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Subject</label>
                        <select name="subject">
                            <option value="">All</option>
                            <?php $subjects->data_seek(0); while ($sub = $subjects->fetch_assoc()): ?>
                                <option value="<?= $sub['id'] ?>" <?= $filter_subject == $sub['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sub['name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group" style="align-self: flex-end;">
                        <button type="submit" class="btn btn-secondary">Filter</button>
                    </div>
                </form>

                <?php if ($grades->num_rows > 0): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Subject</th>
                                <th>Grade</th>
                                <th>Type</th>
                                <th>Period</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $grades->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['student_name']) ?></td>
                                <td><?= htmlspecialchars($row['subject_name']) ?></td>
                                <td><strong><?= number_format($row['grade'], 2) ?></strong></td>
                                <td><?= ucfirst($row['type']) ?></td>
                                <td><?= htmlspecialchars($row['period'] ?? '-') ?></td>
                                <td class="text-muted"><?= date('M j, Y', strtotime($row['recorded_at'])) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <p>No grades recorded yet.</p>
                </div>
                <?php endif; ?>
            </div>
        </main>

<?php require_once 'includes/footer.php'; ?>
