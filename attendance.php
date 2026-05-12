<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Attendance';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int)($_POST['student_id'] ?? 0);
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    $date = $_POST['date'] ?? '';
    $status = $_POST['status'] ?? 'present';

    if ($student_id && $subject_id && $date) {
        $stmt = $conn->prepare("INSERT INTO attendance (student_id, subject_id, date, status, recorded_by) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status)");
        $admin_id = $_SESSION['admin_id'];
        $stmt->bind_param('iissi', $student_id, $subject_id, $date, $status, $admin_id);
        if ($stmt->execute()) {
            $message = 'Attendance recorded successfully.';
        } else {
            $message = 'Error recording attendance.';
        }
    }
}

$students = $conn->query("SELECT id, student_id, full_name FROM students ORDER BY full_name");
$subjects = $conn->query("SELECT id, name, code FROM subjects ORDER BY name");

$filter_date = $_GET['date'] ?? date('Y-m-d');
$filter_subject = (int)($_GET['subject'] ?? 0);

$attendance_query = "
    SELECT a.*, s.full_name as student_name, s.student_id as student_code, sub.name as subject_name 
    FROM attendance a 
    JOIN students s ON a.student_id = s.id 
    JOIN subjects sub ON a.subject_id = sub.id 
    WHERE a.date = ?
";
$params = [$filter_date];
$types = 's';

if ($filter_subject > 0) {
    $attendance_query .= " AND a.subject_id = ?";
    $params[] = $filter_subject;
    $types .= 'i';
}

$attendance_query .= " ORDER BY s.full_name";

$stmt = $conn->prepare($attendance_query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$attendance = $stmt->get_result();

require_once 'includes/header.php';
?>

        <main class="main-content">
            <div class="page-header">
                <h1>Attendance</h1>
                <p>Record and view student attendance</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success mb-2"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <div class="card mb-2">
                <div class="card-title">Record Attendance</div>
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
                            <label>Date</label>
                            <input type="date" name="date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="present">Present</option>
                                <option value="absent">Absent</option>
                                <option value="late">Late</option>
                                <option value="excused">Excused</option>
                            </select>
                        </div>
                        <div class="form-group" style="align-self: flex-end;">
                            <button type="submit" class="btn btn-primary">Record</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card-title">View Attendance</div>
                <form method="GET" class="form-row mb-2">
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" name="date" value="<?= htmlspecialchars($filter_date) ?>">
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

                <?php if ($attendance->num_rows > 0): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $attendance->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['student_name']) ?> (<?= htmlspecialchars($row['student_code']) ?>)</td>
                                <td><?= htmlspecialchars($row['subject_name']) ?></td>
                                <td><span class="badge badge-<?= htmlspecialchars($row['status']) ?>"><?= ucfirst($row['status']) ?></span></td>
                                <td class="text-muted"><?= htmlspecialchars($row['notes'] ?? '-') ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <p>No attendance records for this date.</p>
                </div>
                <?php endif; ?>
            </div>
        </main>

<?php require_once 'includes/footer.php'; ?>
