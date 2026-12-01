<?php
require_once 'include/auth.php';
include '../supabase.php';

if (file_exists(__DIR__ . '/include/supabaseAdmin.php')) {
    require_once __DIR__ . '/include/supabaseAdmin.php';
}

$activePage = "terms";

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

// body in DB is jsonb array of paragraphs / lists → edit as plain text
function bodyToText($body)
{
    if (is_string($body)) {
        $decoded = json_decode($body, true);
        $body = is_array($decoded) ? $decoded : [$body];
    }
    if (!is_array($body)) {
        return "";
    }
    $lines = [];
    foreach ($body as $part) {
        if (is_array($part)) {
            foreach ($part as $item) {
                $lines[] = "- " . $item;
            }
            $lines[] = "";
        } else {
            $lines[] = (string)$part;
            $lines[] = "";
        }
    }
    return trim(implode("\n", $lines));
}

function textToBody($text)
{
    $blocks = preg_split('/\R\s*\R/', trim($text));
    $body = [];
    foreach ($blocks as $block) {
        $block = trim($block);
        if ($block === "") {
            continue;
        }
        $lines = preg_split('/\R/', $block);
        $isList = true;
        $items = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === "") {
                continue;
            }
            if (str_starts_with($line, "- ") || str_starts_with($line, "* ")) {
                $items[] = trim(substr($line, 2));
            } else {
                $isList = false;
                break;
            }
        }
        if ($isList && count($items) > 0) {
            $body[] = $items;
        } else {
            $body[] = $block;
        }
    }
    return $body;
}

$msg = "";
$err = "";

// Delete
if (isset($_GET["delete"])) {
    $id = intval($_GET["delete"]);
    if ($id > 0) {
        $del = adminReq("DELETE", "terms_sections", null, "?id=eq." . $id);
        if (in_array($del["code"], [200, 204], true)) {
            header("Location: terms.php?msg=deleted");
            exit;
        }
        $err = "Could not delete section.";
    }
}

// Toggle publish
if (isset($_GET["toggle"])) {
    $id = intval($_GET["toggle"]);
    if ($id > 0) {
        $row = adminReq("GET", "terms_sections", null, "?select=is_published&id=eq." . $id);
        if (($row["code"] ?? 0) === 200 && !empty($row["data"][0])) {
            $pub = empty($row["data"][0]["is_published"]);
            adminReq("PATCH", "terms_sections", ["is_published" => $pub], "?id=eq." . $id);
            header("Location: terms.php?msg=toggled");
            exit;
        }
    }
}

// Save (add / edit)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id          = intval($_POST["id"] ?? 0);
    $sectionKey  = trim($_POST["section_key"] ?? "");
    $title       = trim($_POST["title"] ?? "");
    $bodyText    = trim($_POST["body"] ?? "");
    $sortOrder   = intval($_POST["sort_order"] ?? 0);
    $published   = isset($_POST["is_published"]);

    if ($sectionKey === "" || $title === "") {
        $err = "Section key and title are required.";
    } else {
        $data = [
            "section_key"  => $sectionKey,
            "title"        => $title,
            "body"         => textToBody($bodyText),
            "sort_order"   => $sortOrder,
            "is_published" => $published
        ];

        if ($id > 0) {
            $result = adminReq("PATCH", "terms_sections", $data, "?id=eq." . $id);
        } else {
            $result = adminReq("POST", "terms_sections", $data);
        }

        if (in_array($result["code"] ?? 0, [200, 201], true)) {
            header("Location: terms.php?msg=saved");
            exit;
        }
        $err = "Could not save (error " . ($result["code"] ?? "?") . "). Check columns match your table.";
    }
}

if (isset($_GET["msg"])) {
    $map = [
        "saved"   => "Section saved.",
        "deleted" => "Section deleted.",
        "toggled" => "Publish status updated."
    ];
    $msg = $map[$_GET["msg"]] ?? "";
}

// Load list
$list = adminReq(
    "GET",
    "terms_sections",
    null,
    "?select=id,section_key,title,body,sort_order,is_published&order=sort_order.asc"
);
$sections = (($list["code"] ?? 0) === 200 && is_array($list["data"] ?? null)) ? $list["data"] : [];

// Edit one?
$edit = null;
if (isset($_GET["edit"])) {
    $editId = intval($_GET["edit"]);
    foreach ($sections as $s) {
        if (intval($s["id"] ?? 0) === $editId) {
            $edit = $s;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Terms of Use | Admin</title>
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
                <h1 class="admin-title">Terms of Use</h1>
                <p class="admin-subtitle mb-0">
                    Edit sections shown on the public Terms page.
                    <?php echo count($sections); ?> section(s).
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="../terms.php" target="_blank" class="btn btn-export">
                    <i class="bi bi-box-arrow-up-right"></i> View page
                </a>
                <a href="dashboard.php" class="btn btn-export">Dashboard</a>
            </div>
        </div>

        <?php if ($msg !== ""): ?>
            <div class="alert alert-success"><?php echo e($msg); ?></div>
        <?php endif; ?>
        <?php if ($err !== ""): ?>
            <div class="alert alert-danger"><?php echo e($err); ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Form -->
            <div class="col-lg-5">
                <div class="card panel-card">
                    <div class="card-body">
                        <h2 class="panel-title mb-3">
                            <?php echo $edit ? "Edit section" : "Add section"; ?>
                        </h2>
                        <form method="post" action="terms.php">
                            <input type="hidden" name="id" value="<?php echo e($edit["id"] ?? 0); ?>">

                            <div class="mb-3">
                                <label class="form-label" for="section_key">Section key</label>
                                <input type="text" class="form-control" id="section_key" name="section_key" required
                                       value="<?php echo e($edit["section_key"] ?? ""); ?>"
                                       placeholder="acceptance">
                                <small class="text-muted">Short id used in page anchors, e.g. acceptance, privacy</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="title">Title</label>
                                <input type="text" class="form-control" id="title" name="title" required
                                       value="<?php echo e($edit["title"] ?? ""); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="body">Body</label>
                                <textarea class="form-control" id="body" name="body" rows="10"
                                          placeholder="Paragraph text.&#10;&#10;Blank line between paragraphs.&#10;&#10;- Bullet one&#10;- Bullet two"><?php
                                    echo e($edit ? bodyToText($edit["body"] ?? []) : "");
                                ?></textarea>
                                <small class="text-muted">Blank line = new paragraph. Lines starting with "- " = bullet list.</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="sort_order">Order</label>
                                <input type="number" class="form-control" id="sort_order" name="sort_order"
                                       value="<?php echo e($edit["sort_order"] ?? (count($sections) + 1)); ?>">
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="is_published" name="is_published"
                                    <?php
                                    $pub = $edit["is_published"] ?? true;
                                    echo !empty($pub) ? "checked" : "";
                                    ?>>
                                <label class="form-check-label" for="is_published">Published</label>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-action">
                                    <i class="bi bi-save"></i> <?php echo $edit ? "Update" : "Add"; ?> section
                                </button>
                                <?php if ($edit): ?>
                                    <a href="terms.php" class="btn btn-export">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- List -->
            <div class="col-lg-7">
                <div class="card panel-card">
                    <div class="card-body">
                        <h2 class="panel-title mb-3">Sections</h2>
                        <?php if (empty($sections)): ?>
                            <p class="text-muted mb-0">No sections yet. Add one on the left.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table ledger-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Order</th>
                                            <th>Title</th>
                                            <th>Key</th>
                                            <th>Status</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($sections as $s): ?>
                                            <tr>
                                                <td><?php echo e($s["sort_order"] ?? 0); ?></td>
                                                <td><strong><?php echo e($s["title"] ?? ""); ?></strong></td>
                                                <td><code><?php echo e($s["section_key"] ?? ""); ?></code></td>
                                                <td>
                                                    <?php if (!empty($s["is_published"])): ?>
                                                        <span class="status-badge status-completed">Published</span>
                                                    <?php else: ?>
                                                        <span class="status-badge status-pending">Hidden</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-nowrap">
                                                    <a class="btn btn-sm btn-action" href="terms.php?edit=<?php echo urlencode($s["id"]); ?>">Edit</a>
                                                    <a class="btn btn-sm btn-export" href="terms.php?toggle=<?php echo urlencode($s["id"]); ?>">
                                                        <?php echo !empty($s["is_published"]) ? "Hide" : "Publish"; ?>
                                                    </a>
                                                    <a class="btn btn-sm btn-export"
                                                       href="terms.php?delete=<?php echo urlencode($s["id"]); ?>"
                                                       onclick="return confirm('Delete this section?');">Delete</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include 'include/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>