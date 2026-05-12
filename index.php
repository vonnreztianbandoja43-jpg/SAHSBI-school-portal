<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Dashboard';

// Fetch stats
$students = $conn->query("SELECT COUNT(*) as c FROM students")->fetch_assoc()['c'];
$subjects = $conn->query("SELECT COUNT(*) as c FROM subjects")->fetch_assoc()['c'];
$attendance_today = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE date = CURDATE()")->fetch_assoc()['c'];
$total_grades = $conn->query("SELECT COUNT(*) as c FROM grades")->fetch_assoc()['c'];

// Recent attendance
$recent_attendance = $conn->query("
    SELECT a.date, a.status, s.full_name as student, sub.name as subject 
    FROM attendance a 
    JOIN students s ON a.student_id = s.id 
    JOIN subjects sub ON a.subject_id = sub.id 
    ORDER BY a.created_at DESC LIMIT 5
");

require_once 'includes/header.php';
?>

        <main class="main-content">
            <div class="page-header">
                <h1>Dashboard</h1>
                <p>Welcome back, <?= htmlspecialchars($_SESSION['admin_name']) ?></p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="value"><?= (int)$students ?></div>
                    <div class="label">Students</div>
                </div>
                <div class="stat-card">
                    <div class="value"><?= (int)$subjects ?></div>
                    <div class="label">Subjects</div>
                </div>
                <div class="stat-card">
                    <div class="value"><?= (int)$attendance_today ?></div>
                    <div class="label">Attendance Today</div>
                </div>
                <div class="stat-card">
                    <div class="value"><?= (int)$total_grades ?></div>
                    <div class="label">Grade Records</div>
                </div>
            </div>

            <div class="card">
                <div class="card-title">Recent Attendance</div>
                <?php if ($recent_attendance->num_rows > 0): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Student</th>
                                <th>Subject</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $recent_attendance->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['date']) ?></td>
                                <td><?= htmlspecialchars($row['student']) ?></td>
                                <td><?= htmlspecialchars($row['subject']) ?></td>
                                <td><span class="badge badge-<?= htmlspecialchars($row['status']) ?>"><?= ucfirst($row['status']) ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <p>No attendance records yet.</p>
                </div>
                <?php endif; ?>
            </div>
        </main>

<?php require_once 'includes/footer.php'; ?>
