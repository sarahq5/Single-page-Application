<?php
session_start();
include "db.php";

/* ── Auth guard ── */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$notif_msg  = "";
$notif_type = "";

/* ══════════════════════════════════════════
   1. CREATE
══════════════════════════════════════════ */
if (isset($_POST['action']) && $_POST['action'] === 'create') {
    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $grade   = trim($_POST['grade']);
    $section = trim($_POST['section']);
    $status  = $_POST['status'];

    if (empty($name) || empty($email) || empty($grade) || empty($section)) {
        $notif_msg  = "All fields are required.";
        $notif_type = "error";
    } else {
        $chk = $conn->prepare("SELECT id FROM students WHERE email = ?");
        $chk->bind_param("s", $email);
        $chk->execute();
        $chk->store_result();
        if ($chk->num_rows > 0) {
            $notif_msg  = "A student with this email already exists.";
            $notif_type = "error";
        } else {
            $ins = $conn->prepare(
                "INSERT INTO students (name, email, grade, section, status) VALUES (?,?,?,?,?)"
            );
            $ins->bind_param("sssss", $name, $email, $grade, $section, $status);
            if ($ins->execute()) {
                $notif_msg  = "Student \"$name\" added successfully.";
                $notif_type = "success";
            }
        }
    }
}

/* ══════════════════════════════════════════
   2. UPDATE
══════════════════════════════════════════ */
if (isset($_POST['action']) && $_POST['action'] === 'update') {
    $id      = intval($_POST['id']);
    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $grade   = trim($_POST['grade']);
    $section = trim($_POST['section']);
    $status  = $_POST['status'];

    $upd = $conn->prepare(
        "UPDATE students SET name=?, email=?, grade=?, section=?, status=? WHERE id=?"
    );
    $upd->bind_param("sssssi", $name, $email, $grade, $section, $status, $id);
    if ($upd->execute()) {
        $notif_msg  = "Student updated successfully.";
        $notif_type = "success";
    }
}

/* ══════════════════════════════════════════
   3. DELETE
══════════════════════════════════════════ */
if (isset($_GET['delete'])) {
    $id  = intval($_GET['delete']);
    $del = $conn->prepare("DELETE FROM students WHERE id = ?");
    $del->bind_param("i", $id);
    if ($del->execute()) {
        $notif_msg  = "Student deleted.";
        $notif_type = "warning";
    }
}

/* ── Login/logout notification from redirect ── */
if (empty($notif_msg) && isset($_GET['notif'])) {
    if ($_GET['notif'] === 'login') {
        $notif_msg  = "Welcome back, " . htmlspecialchars($_SESSION['user_name']) . "!";
        $notif_type = "success";
    }
}

/* ══════════════════════════════════════════
   4. SEARCH + 5. FILTER  (READ)
══════════════════════════════════════════ */
$search        = trim($_GET['search']   ?? "");
$filter_grade  = trim($_GET['grade']    ?? "");
$filter_status = trim($_GET['status']   ?? "");
$sort_col      = in_array($_GET['sort'] ?? "", ['name','grade','section','status','created_at'])
                    ? $_GET['sort'] : 'created_at';
$sort_dir      = ($_GET['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

$where  = [];
$params = [];
$types  = "";

if ($search !== "") {
    $where[]  = "(name LIKE ? OR email LIKE ?)";
    $like     = "%" . $search . "%";
    $params[] = $like;
    $params[] = $like;
    $types   .= "ss";
}
if ($filter_grade !== "") {
    $where[]  = "grade = ?";
    $params[] = $filter_grade;
    $types   .= "s";
}
if ($filter_status !== "") {
    $where[]  = "status = ?";
    $params[] = $filter_status;
    $types   .= "s";
}

$sql = "SELECT * FROM students";
if ($where) $sql .= " WHERE " . implode(" AND ", $where);
$sql .= " ORDER BY $sort_col $sort_dir";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$students = $stmt->get_result();

/* ── Grade list for filter dropdown ── */
$grades_res = $conn->query("SELECT DISTINCT grade FROM students ORDER BY grade");
$all_grades = [];
while ($g = $grades_res->fetch_assoc()) $all_grades[] = $g['grade'];

/* ── Count stats ── */
$total    = $conn->query("SELECT COUNT(*) AS c FROM students")->fetch_assoc()['c'];
$active   = $conn->query("SELECT COUNT(*) AS c FROM students WHERE status='Active'")->fetch_assoc()['c'];
$inactive = $total - $active;

/* ── Fetch single student for edit modal ── */
$edit_student = null;
if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $es  = $conn->prepare("SELECT * FROM students WHERE id = ?");
    $es->bind_param("i", $eid);
    $es->execute();
    $edit_student = $es->get_result()->fetch_assoc();
}

/* ── Next sort direction for column headers ── */
function sort_url($col, $current_col, $current_dir) {
    $dir = ($col === $current_col && $current_dir === 'ASC') ? 'DESC' : 'ASC';
    $params = $_GET;
    $params['sort'] = $col;
    $params['dir']  = $dir;
    return '?' . http_build_query($params);
}
function sort_icon($col, $current_col, $current_dir) {
    if ($col !== $current_col) return '<span class="sort-icon">↕</span>';
    return '<span class="sort-icon active">' . ($current_dir === 'ASC' ? '↑' : '↓') . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudentBase — Dashboard</title>
    <link rel="stylesheet" href="app.css">
</head>
<body>

<!-- ══════════════════════════════════════
     NOTIFICATION TOAST
══════════════════════════════════════ -->
<?php if ($notif_msg): ?>
<div class="toast toast--<?php echo $notif_type; ?>" id="toast">
    <span class="toast__icon">
        <?php
            echo $notif_type === 'success' ? '✓' :
                ($notif_type === 'error'   ? '✕' : '⚠');
        ?>
    </span>
    <span class="toast__msg"><?php echo htmlspecialchars($notif_msg); ?></span>
    <button class="toast__close" onclick="document.getElementById('toast').remove()">✕</button>
</div>
<?php endif; ?>

<!-- ══════════════════════════════════════
     HEADER
══════════════════════════════════════ -->
<header class="header">
    <div class="header__brand">
        <div class="header__icon">S</div>
        <span>StudentBase</span>
    </div>
    <div class="header__user">
        <span class="header__name">👤 <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
        <a href="logout.php" class="btn-logout">Log Out</a>
    </div>
</header>

<!-- ══════════════════════════════════════
     MAIN
══════════════════════════════════════ -->
<main class="main">

    <!-- STATS -->
    <div class="stats-row">
        <div class="stat-card">
            <span class="stat-card__num"><?php echo $total; ?></span>
            <span class="stat-card__label">Total Students</span>
        </div>
        <div class="stat-card stat-card--green">
            <span class="stat-card__num"><?php echo $active; ?></span>
            <span class="stat-card__label">Active</span>
        </div>
        <div class="stat-card stat-card--red">
            <span class="stat-card__num"><?php echo $inactive; ?></span>
            <span class="stat-card__label">Inactive</span>
        </div>
    </div>

    <!-- TOOLBAR: search + filter + add button -->
    <div class="toolbar">

        <form method="GET" action="index.php" class="toolbar__left" id="filterForm">
            <!-- 4. SEARCH -->
            <div class="search-wrap">
                <span class="search-icon">&#128269;</span>
                <input
                    type="text"
                    name="search"
                    placeholder="Search name or email…"
                    value="<?php echo htmlspecialchars($search); ?>"
                    class="search-input"
                    oninput="document.getElementById('filterForm').submit()"
                >
            </div>

            <!-- 5. FILTER -->
            <select name="grade" class="filter-select" onchange="this.form.submit()">
                <option value="">All Grades</option>
                <?php foreach ($all_grades as $g): ?>
                    <option value="<?php echo $g; ?>" <?php echo $filter_grade === $g ? 'selected' : ''; ?>>
                        <?php echo $g; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="Active"   <?php echo $filter_status === 'Active'   ? 'selected' : ''; ?>>Active</option>
                <option value="Inactive" <?php echo $filter_status === 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>

            <?php if ($search || $filter_grade || $filter_status): ?>
                <a href="index.php" class="btn-clear">✕ Clear</a>
            <?php endif; ?>

            <!-- preserve sort -->
            <input type="hidden" name="sort" value="<?php echo $sort_col; ?>">
            <input type="hidden" name="dir"  value="<?php echo $sort_dir; ?>">
        </form>

        <button class="btn-add" onclick="openModal('addModal')">+ Add Student</button>
    </div>

    <!-- TABLE -->
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>
                        <a href="<?php echo sort_url('name',$sort_col,$sort_dir); ?>" class="sort-link">
                            Name <?php echo sort_icon('name',$sort_col,$sort_dir); ?>
                        </a>
                    </th>
                    <th>Email</th>
                    <th>
                        <a href="<?php echo sort_url('grade',$sort_col,$sort_dir); ?>" class="sort-link">
                            Grade <?php echo sort_icon('grade',$sort_col,$sort_dir); ?>
                        </a>
                    </th>
                    <th>Section</th>
                    <th>
                        <a href="<?php echo sort_url('status',$sort_col,$sort_dir); ?>" class="sort-link">
                            Status <?php echo sort_icon('status',$sort_col,$sort_dir); ?>
                        </a>
                    </th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $i = 1;
            if ($students->num_rows > 0):
                while ($s = $students->fetch_assoc()):
            ?>
                <tr>
                    <td class="td-num"><?php echo $i++; ?></td>
                    <td class="td-name"><?php echo htmlspecialchars($s['name']); ?></td>
                    <td class="td-email"><?php echo htmlspecialchars($s['email']); ?></td>
                    <td><?php echo htmlspecialchars($s['grade']); ?></td>
                    <td><?php echo htmlspecialchars($s['section']); ?></td>
                    <td>
                        <span class="badge badge--<?php echo strtolower($s['status']); ?>">
                            <?php echo $s['status']; ?>
                        </span>
                    </td>
                    <td class="td-actions">
                        <button
                            class="btn-edit"
                            onclick="openEdit(
                                <?php echo $s['id']; ?>,
                                '<?php echo addslashes($s['name']); ?>',
                                '<?php echo addslashes($s['email']); ?>',
                                '<?php echo addslashes($s['grade']); ?>',
                                '<?php echo addslashes($s['section']); ?>',
                                '<?php echo $s['status']; ?>'
                            )"
                        >Edit</button>
                        <a
                            href="index.php?delete=<?php echo $s['id']; ?>"
                            class="btn-delete"
                            onclick="return confirm('Delete <?php echo addslashes($s['name']); ?>?')"
                        >Delete</a>
                    </td>
                </tr>
            <?php
                endwhile;
            else:
            ?>
                <tr>
                    <td colspan="7" class="td-empty">No students found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</main>

<!-- ══════════════════════════════════════
     ADD MODAL
══════════════════════════════════════ -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal__header">
            <h3>Add New Student</h3>
            <button class="modal__close" onclick="closeModal('addModal')">✕</button>
        </div>
        <form method="POST" action="index.php" class="modal__form">
            <input type="hidden" name="action" value="create">

            <div class="field-row">
                <div class="field">
                    <label>Full Name</label>
                    <input type="text" name="name" placeholder="Student name" required>
                </div>
                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="student@school.et" required>
                </div>
            </div>

            <div class="field-row">
                <div class="field">
                    <label>Grade</label>
                    <select name="grade" required>
                        <option value="">Select grade</option>
                        <?php for ($g = 1; $g <= 12; $g++): ?>
                            <option value="Grade <?php echo $g; ?>">Grade <?php echo $g; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Section</label>
                    <select name="section" required>
                        <option value="">Select section</option>
                        <?php foreach (['A','B','C','D','E'] as $sec): ?>
                            <option value="<?php echo $sec; ?>"><?php echo $sec; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="field">
                <label>Status</label>
                <select name="status">
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>

            <div class="modal__footer">
                <button type="button" class="btn-cancel" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-save">Add Student</button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════
     EDIT MODAL
══════════════════════════════════════ -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal__header">
            <h3>Edit Student</h3>
            <button class="modal__close" onclick="closeModal('editModal')">✕</button>
        </div>
        <form method="POST" action="index.php" class="modal__form">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id"     id="edit_id">

            <div class="field-row">
                <div class="field">
                    <label>Full Name</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email" id="edit_email" required>
                </div>
            </div>

            <div class="field-row">
                <div class="field">
                    <label>Grade</label>
                    <select name="grade" id="edit_grade" required>
                        <?php for ($g = 1; $g <= 12; $g++): ?>
                            <option value="Grade <?php echo $g; ?>">Grade <?php echo $g; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Section</label>
                    <select name="section" id="edit_section" required>
                        <?php foreach (['A','B','C','D','E'] as $sec): ?>
                            <option value="<?php echo $sec; ?>"><?php echo $sec; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="field">
                <label>Status</label>
                <select name="status" id="edit_status">
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>

            <div class="modal__footer">
                <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-save">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
/* ── Modal helpers ── */
function openModal(id) {
    document.getElementById(id).classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeModal(id) {
    document.getElementById(id).classList.remove('open');
    document.body.style.overflow = '';
}

/* Click outside to close */
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) closeModal(this.id);
    });
});

/* ── Open edit modal and populate fields ── */
function openEdit(id, name, email, grade, section, status) {
    document.getElementById('edit_id').value      = id;
    document.getElementById('edit_name').value    = name;
    document.getElementById('edit_email').value   = email;
    document.getElementById('edit_grade').value   = grade;
    document.getElementById('edit_section').value = section;
    document.getElementById('edit_status').value  = status;
    openModal('editModal');
}

/* ── Auto-dismiss toast after 4 seconds ── */
const toast = document.getElementById('toast');
if (toast) setTimeout(() => toast.remove(), 4000);
</script>

</body>
</html>
