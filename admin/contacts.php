<?php
require_once 'include/auth.php';
include '../supabase.php';

if (file_exists(__DIR__ . '/include/supabaseAdmin.php')) {
    require_once __DIR__ . '/include/supabaseAdmin.php';
}

$activePage = "contacts";

function e($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

function adminReq($method, $table, $data = null, $query = "")
{
    if (function_exists("supabaseAdminRequest")) {
        return supabaseAdminRequest($method, $table, $data, $query);
    }
    return supabaseRequest($method, $table, $data, $query);
}

$msg = "";
$err = "";

// Optional: mark as read (only if you add a status column later)
// Optional: delete message
if (isset($_GET["delete"])) {
    $id = intval($_GET["delete"]);
    if ($id > 0) {
        $del = adminReq("DELETE", "contacts", null, "?id=eq." . $id);
        if (in_array($del["code"], [200, 204], true)) {
            header("Location: contacts.php?msg=deleted");
            exit;
        }
        $err = "Could not delete message (error " . ($del["code"] ?? "?") . ").";
    }
}

if (isset($_GET["msg"]) && $_GET["msg"] === "deleted") {
    $msg = "Message deleted.";
}

// Load messages (newest first)
$result = adminReq(
    "GET",
    "contacts",
    null,
    "?select=id,created_at,name,email,subject,message&order=created_at.desc"
);

$messages = [];
if (($result["code"] ?? 0) === 200 && is_array($result["data"] ?? null)) {
    $messages = $result["data"];
} elseif (($result["code"] ?? 0) !== 200) {
    $err = "Could not load messages (error " . ($result["code"] ?? 0) . "). Check RLS / admin access.";
}

$total = count($messages);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Messages | Phill Anthropy Console</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../style/admin.css" rel="stylesheet">
</head>
<body class="admin-body">
<?php include 'include/header.php'; ?>

<div class="admin-wrapper">
    <?php include 'include/sidebar.php'; ?>

    <main class="admin-main">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-4">
            <div>
                <h1 class="admin-title">Contact Messages</h1>
                <p class="admin-subtitle mb-0">
                    Messages sent from the public contact form.
                    <?php echo $total; ?> <?php echo $total === 1 ? "message" : "messages"; ?>.
                </p>
            </div>
            <a href="dashboard.php" class="btn btn-export">
                <i class="bi bi-arrow-left"></i> Dashboard
            </a>
        </div>

        <?php if ($msg !== ""): ?>
            <div class="alert alert-success"><?php echo e($msg); ?></div>
        <?php endif; ?>
        <?php if ($err !== ""): ?>
            <div class="alert alert-danger"><?php echo e($err); ?></div>
        <?php endif; ?>

        <div class="card panel-card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table ledger-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($messages)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4">
                                        No contact messages yet.
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($messages as $row): ?>
                                <?php
                                $id = $row["id"] ?? "";
                                $date = !empty($row["created_at"])
                                    ? date("M d, Y H:i", strtotime($row["created_at"]))
                                    : "—";
                                $body = $row["message"] ?? "";
                                $short = strlen($body) > 80 ? substr($body, 0, 80) . "…" : $body;
                                ?>
                                <tr>
                                    <td class="ledger-date text-nowrap"><?php echo e($date); ?></td>
                                    <td><?php echo e($row["name"] ?? "—"); ?></td>
                                    <td>
                                        <?php if (!empty($row["email"])): ?>
                                            <a href="mailto:<?php echo e($row["email"]); ?>">
                                                <?php echo e($row["email"]); ?>
                                            </a>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo e($row["subject"] ?? "—"); ?></td>
                                    <td>
                                        <span title="<?php echo e($body); ?>"><?php echo e($short); ?></span>
                                        <?php if (strlen($body) > 80): ?>
                                            <button type="button"
                                                class="btn btn-sm btn-export mt-1"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#msg<?php echo e($id); ?>">
                                                View full
                                            </button>
                                            <div class="collapse mt-2" id="msg<?php echo e($id); ?>">
                                                <div class="small border rounded p-2 bg-light">
                                                    <?php echo nl2br(e($body)); ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <a class="btn btn-sm btn-export"
                                           href="contacts.php?delete=<?php echo urlencode($id); ?>"
                                           onclick="return confirm('Delete this message?');">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include 'include/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>