<?php
require '../../core/config.php';

// Access Control
if ($_SESSION['user']['role'] != 'admin') die('Access denied');

$message = '';
$mode = ($_GET['mode'] ?? 'role') === 'user' ? 'user' : 'role';

// Handle Role Privilege Save
if (isset($_POST['save_privileges'])) {
    $mode = 'role';
    $role_key = $_POST['role_key'];

    try {
        $pdo->beginTransaction();

        $stmtDel = $pdo->prepare("DELETE FROM role_privileges WHERE role_key = ?");
        $stmtDel->execute([$role_key]);

        if (isset($_POST['privileges']) && is_array($_POST['privileges'])) {
            $stmtIns = $pdo->prepare("INSERT INTO role_privileges (role_key, privilege_key) VALUES (?, ?)");
            foreach ($_POST['privileges'] as $priv_key) {
                $stmtIns->execute([$role_key, $priv_key]);
            }
        }

        $pdo->commit();
        $message = '<div class="alert alert-success">Privileges updated for role: <strong>' . htmlspecialchars($role_key) . '</strong></div>';
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// Handle Per-User Privilege Save
if (isset($_POST['save_user_privileges'])) {
    $mode = 'user';
    $target_user_id = (int)($_POST['user_id'] ?? 0);

    if ($target_user_id > 0) {
        try {
            $pdo->beginTransaction();

            $stmtDel = $pdo->prepare("DELETE FROM user_privileges WHERE user_id = ?");
            $stmtDel->execute([$target_user_id]);

            $overrides = $_POST['user_priv'] ?? [];
            if (is_array($overrides)) {
                $stmtIns = $pdo->prepare("INSERT INTO user_privileges (user_id, privilege_key, is_allowed) VALUES (?, ?, ?)");
                foreach ($overrides as $priv_key => $val) {
                    if ($val === 'allow') {
                        $stmtIns->execute([$target_user_id, $priv_key, 1]);
                    } elseif ($val === 'deny') {
                        $stmtIns->execute([$target_user_id, $priv_key, 0]);
                    }
                    // 'inherit' removes override row
                }
            }

            $pdo->commit();

            // Refresh current session privileges if admin edited themselves
            if ((int)$_SESSION['user']['id'] === $target_user_id) {
                $_SESSION['user_privileges'] = loadUserPrivileges($pdo, $_SESSION['user']);
            }

            $message = '<div class="alert alert-success">User-specific privileges updated successfully. Changes apply on the user\'s next login.</div>';
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

// Fetch Roles
$roles = $pdo->query("SELECT * FROM user_roles ORDER BY role_name")->fetchAll();
$selected_role = $_GET['role'] ?? ($_POST['role_key'] ?? ($roles[0]['role_key'] ?? ''));

// Fetch Users (for By User tab)
$users = $pdo->query("
    SELECT u.id, u.username, u.role, o.office_name
    FROM users u
    LEFT JOIN provincial_offices o ON o.id = u.office_id
    ORDER BY u.username
")->fetchAll();
$selected_user_id = (int)($_GET['user_id'] ?? ($_POST['user_id'] ?? ($users[0]['id'] ?? 0)));
$selected_user = null;
foreach ($users as $u) {
    if ((int)$u['id'] === $selected_user_id) {
        $selected_user = $u;
        break;
    }
}

// Fetch All Privileges Grouped by Category
$raw_privileges = $pdo->query("SELECT * FROM privileges ORDER BY category, privilege_name")->fetchAll();
$grouped_privileges = [];
foreach ($raw_privileges as $p) {
    $grouped_privileges[$p['category']][] = $p;
}

// Fetch Current Role Privileges
$active_privs = [];
if ($mode === 'role' && $selected_role) {
    $current_privs = $pdo->prepare("SELECT privilege_key FROM role_privileges WHERE role_key = ?");
    $current_privs->execute([$selected_role]);
    $active_privs = $current_privs->fetchAll(PDO::FETCH_COLUMN);
}

// Fetch Role Default + User Overrides (for By User tab)
$user_role_privs = [];
$user_overrides = [];
if ($mode === 'user' && $selected_user) {
    $stRole = $pdo->prepare("SELECT privilege_key FROM role_privileges WHERE role_key = ?");
    $stRole->execute([$selected_user['role']]);
    $user_role_privs = $stRole->fetchAll(PDO::FETCH_COLUMN);

    $stUser = $pdo->prepare("SELECT privilege_key, is_allowed FROM user_privileges WHERE user_id = ?");
    $stUser->execute([$selected_user['id']]);
    foreach ($stUser->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $user_overrides[$row['privilege_key']] = (int)$row['is_allowed'] === 1 ? 'allow' : 'deny';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Privileges</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/sidebar_layout.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-light">
<?php include '../../includes/navbar.php'; ?>
<div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar-container d-none d-lg-block">
        <?php include '../../includes/sidebar.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid mt-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2>Manage Privileges</h2>
            </div>

            <!-- Mode Tabs -->
            <ul class="nav nav-tabs mb-3">
                <li class="nav-item">
                    <a class="nav-link <?= $mode === 'role' ? 'active fw-bold' : '' ?>" href="?mode=role&role=<?= urlencode($selected_role) ?>">
                        <i class="fas fa-user-tag me-1"></i> By Role
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $mode === 'user' ? 'active fw-bold' : '' ?>" href="?mode=user&user_id=<?= $selected_user_id ?>">
                        <i class="fas fa-user-cog me-1"></i> By User
                    </a>
                </li>
            </ul>

            <?= $message ?>

            <?php if ($mode === 'role'): ?>
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <form method="get" class="row align-items-center">
                            <input type="hidden" name="mode" value="role">
                            <div class="col-auto">
                                <label class="fw-bold">Select Role:</label>
                            </div>
                            <div class="col-auto">
                                <select name="role" class="form-select" onchange="this.form.submit()">
                                    <?php foreach ($roles as $r): ?>
                                        <option value="<?= htmlspecialchars($r['role_key']) ?>" <?= $selected_role == $r['role_key'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($r['role_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <input type="hidden" name="role_key" value="<?= htmlspecialchars($selected_role) ?>">

                            <div class="row">
                                <?php foreach ($grouped_privileges as $category => $privs): ?>
                                    <div class="col-md-4 mb-4">
                                        <div class="card h-100">
                                            <div class="card-header bg-primary text-white">
                                                <?= htmlspecialchars($category) ?>
                                            </div>
                                            <div class="card-body">
                                                <?php foreach ($privs as $p): ?>
                                                    <div class="form-check mb-2">
                                                        <input class="form-check-input" type="checkbox"
                                                               name="privileges[]"
                                                               value="<?= htmlspecialchars($p['privilege_key']) ?>"
                                                               id="priv_<?= $p['id'] ?>"
                                                               <?= in_array($p['privilege_key'], $active_privs) ? 'checked' : '' ?>>
                                                        <label class="form-check-label" for="priv_<?= $p['id'] ?>">
                                                            <?= htmlspecialchars($p['privilege_name']) ?>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <hr>
                            <div class="text-end">
                                <button type="submit" name="save_privileges" class="btn btn-success btn-lg">
                                    <i class="fas fa-save me-2"></i> Save Privileges
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <form method="get" class="row align-items-center g-2">
                            <input type="hidden" name="mode" value="user">
                            <div class="col-auto">
                                <label class="fw-bold">Select User:</label>
                            </div>
                            <div class="col-md-5">
                                <select name="user_id" class="form-select" onchange="this.form.submit()">
                                    <?php foreach ($users as $u): ?>
                                        <option value="<?= (int)$u['id'] ?>" <?= $selected_user_id === (int)$u['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($u['username']) ?> (<?= htmlspecialchars($u['role']) ?>)<?= $u['office_name'] ? ' - ' . htmlspecialchars($u['office_name']) : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php if ($selected_user && $selected_user['role'] === 'admin'): ?>
                                <div class="col-auto">
                                    <span class="badge bg-info text-dark">Admin always has full access</span>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>
                    <div class="card-body">
                        <?php if ($selected_user): ?>
                        <div class="alert alert-light border small mb-3">
                            <i class="fas fa-info-circle text-primary me-1"></i>
                            <strong>Inherit</strong> uses the user's role default (<code><?= htmlspecialchars($selected_user['role']) ?></code>).
                            Choose <strong>Allow</strong> or <strong>Deny</strong> to override a specific privilege for <strong><?= htmlspecialchars($selected_user['username']) ?></strong>.
                        </div>
                        <form method="post">
                            <input type="hidden" name="user_id" value="<?= (int)$selected_user['id'] ?>">

                            <div class="row">
                                <?php foreach ($grouped_privileges as $category => $privs): ?>
                                    <div class="col-lg-6 mb-4">
                                        <div class="card h-100">
                                            <div class="card-header bg-primary text-white">
                                                <?= htmlspecialchars($category) ?>
                                            </div>
                                            <div class="card-body p-2">
                                                <table class="table table-sm align-middle mb-0">
                                                    <tbody>
                                                    <?php foreach ($privs as $p):
                                                        $pk = $p['privilege_key'];
                                                        $roleDefault = in_array($pk, $user_role_privs) || $selected_user['role'] === 'admin';
                                                        $currentVal = $user_overrides[$pk] ?? 'inherit';
                                                    ?>
                                                        <tr>
                                                            <td>
                                                                <div class="small fw-semibold"><?= htmlspecialchars($p['privilege_name']) ?></div>
                                                                <span class="badge <?= $roleDefault ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>" style="font-size:0.65rem;">
                                                                    Role: <?= $roleDefault ? 'Allowed' : 'Not Allowed' ?>
                                                                </span>
                                                            </td>
                                                            <td style="width: 150px;">
                                                                <select name="user_priv[<?= htmlspecialchars($pk) ?>]" class="form-select form-select-sm">
                                                                    <option value="inherit" <?= $currentVal === 'inherit' ? 'selected' : '' ?>>Inherit (Role)</option>
                                                                    <option value="allow" <?= $currentVal === 'allow' ? 'selected' : '' ?>>Allow</option>
                                                                    <option value="deny" <?= $currentVal === 'deny' ? 'selected' : '' ?>>Deny</option>
                                                                </select>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <hr>
                            <div class="text-end">
                                <button type="submit" name="save_user_privileges" class="btn btn-success btn-lg">
                                    <i class="fas fa-save me-2"></i> Save User Privileges
                                </button>
                            </div>
                        </form>
                        <?php else: ?>
                            <div class="text-muted">No users found.</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
