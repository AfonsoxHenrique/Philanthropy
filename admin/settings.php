<?php
require_once 'include/auth.php';
include '../supabase.php';

if (file_exists(__DIR__ . '/include/supabaseAdmin.php')) {
    require_once __DIR__ . '/include/supabaseAdmin.php';
}

$activePage = "settings";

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

// Keys managed on this page
$keys = [
    // Website
    "site_name"              => "",
    "site_tagline"           => "",
    // Contact
    "contact_email"          => "",
    "contact_phone"          => "",
    "contact_post"           => "",
    // Social
    "social_facebook"        => "",
    "social_instagram"       => "",
    "social_linkedin"        => "",
    // Fundraising
    "fundraising_goal"       => "20000",
    "fundraising_end_date"   => "",
    "fundraising_goal_label" => "Seasonal goal",
];

$msg = "";
$err = "";

// ---------- Save ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $ok = true;

    foreach ($keys as $key => $default) {
        $value = trim($_POST[$key] ?? "");

        // Light validation
        if ($key === "contact_email" && $value !== "" && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $err = "Enter a valid contact email.";
            $ok = false;
            break;
        }
        if ($key === "fundraising_goal" && $value !== "" && (!is_numeric($value) || floatval($value) < 0)) {
            $err = "Fundraising goal must be a number of 0 or more.";
            $ok = false;
            break;
        }

        $keys[$key] = $value;
    }

    if ($ok) {
        foreach ($keys as $key => $value) {
            $patch = adminReq(
                "PATCH",
                "site_settings",
                ["setting_value" => $value],
                "?setting_key=eq." . urlencode($key)
            );

            $updated = ($patch["code"] === 200 && is_array($patch["data"] ?? null) && count($patch["data"]) > 0);

            if (!$updated) {
                $ins = adminReq("POST", "site_settings", [
                    "setting_key"   => $key,
                    "setting_value" => $value
                ]);
                if (!in_array($ins["code"], [200, 201], true)) {
                    $ok = false;
                }
            }
        }

        if ($ok) {
            header("Location: settings.php?msg=saved");
            exit;
        }
        $err = "Some settings could not be saved. Check RLS on site_settings.";
    }
}

// ---------- Load ----------
$settingsResult = adminReq(
    "GET",
    "site_settings",
    null,
    "?select=setting_key,setting_value"
);

if (($settingsResult["code"] ?? 0) === 200 && is_array($settingsResult["data"] ?? null)) {
    foreach ($settingsResult["data"] as $row) {
        $k = $row["setting_key"] ?? "";
        if (array_key_exists($k, $keys)) {
            $keys[$k] = $row["setting_value"] ?? "";
        }
    }
}

if (isset($_GET["msg"]) && $_GET["msg"] === "saved") {
    $msg = "Settings saved.";
}

$adminEmail = $_SESSION["admin_email"] ?? $_SESSION["email"] ?? "Admin";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings | Phill Anthropy Console</title>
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
                <h1 class="admin-title">Settings</h1>
                <p class="admin-subtitle mb-0">
                    Site details, contact info, and fundraising goal used across the website.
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

        <form method="post" action="settings.php">

            <!-- Website -->
            <div class="card panel-card mb-4">
                <div class="card-body">
                    <h2 class="panel-title mb-3">Website</h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="site_name">Site name</label>
                            <input type="text" class="form-control" id="site_name" name="site_name"
                                   value="<?php echo e($keys["site_name"]); ?>"
                                   placeholder="Phill Anthropy">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="site_tagline">Tagline</label>
                            <input type="text" class="form-control" id="site_tagline" name="site_tagline"
                                   value="<?php echo e($keys["site_tagline"]); ?>"
                                   placeholder="Empowering classrooms in Cebu">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact -->
            <div class="card panel-card mb-4">
                <div class="card-body">
                    <h2 class="panel-title mb-3">Contact details</h2>
                    <p class="small text-muted mb-3">Shown on the Contact page, footer, and policy pages.</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="contact_email">Email</label>
                            <input type="email" class="form-control" id="contact_email" name="contact_email"
                                   value="<?php echo e($keys["contact_email"]); ?>"
                                   placeholder="phillanthropy.au@gmail.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="contact_phone">Phone</label>
                            <input type="text" class="form-control" id="contact_phone" name="contact_phone"
                                   value="<?php echo e($keys["contact_phone"]); ?>"
                                   placeholder="+61 459 694 894">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="contact_post">Address</label>
                            <input type="text" class="form-control" id="contact_post" name="contact_post"
                                   value="<?php echo e($keys["contact_post"]); ?>"
                                   placeholder="44-46 Canterbury Road, Blackburn South, VIC">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Social -->
            <div class="card panel-card mb-4">
                <div class="card-body">
                    <h2 class="panel-title mb-3">Social links</h2>
                    <p class="small text-muted mb-3">Optional. Leave blank to hide.</p>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="social_facebook">Facebook URL</label>
                            <input type="url" class="form-control" id="social_facebook" name="social_facebook"
                                   value="<?php echo e($keys["social_facebook"]); ?>"
                                   placeholder="https://facebook.com/...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="social_instagram">Instagram URL</label>
                            <input type="url" class="form-control" id="social_instagram" name="social_instagram"
                                   value="<?php echo e($keys["social_instagram"]); ?>"
                                   placeholder="https://instagram.com/...">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="social_linkedin">LinkedIn URL</label>
                            <input type="url" class="form-control" id="social_linkedin" name="social_linkedin"
                                   value="<?php echo e($keys["social_linkedin"]); ?>"
                                   placeholder="https://linkedin.com/...">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fundraising -->
            <div class="card panel-card mb-4">
                <div class="card-body">
                    <h2 class="panel-title mb-3">Fundraising goal</h2>
                    <p class="small text-muted mb-3">Used on the homepage and donate page progress.</p>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="fundraising_goal">Goal amount ($)</label>
                            <input type="number" class="form-control" id="fundraising_goal" name="fundraising_goal"
                                   min="0" step="1"
                                   value="<?php echo e($keys["fundraising_goal"]); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="fundraising_end_date">Goal ends</label>
                            <input type="text" class="form-control" id="fundraising_end_date" name="fundraising_end_date"
                                   value="<?php echo e($keys["fundraising_end_date"]); ?>"
                                   placeholder="15 April 2027">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="fundraising_goal_label">Label</label>
                            <input type="text" class="form-control" id="fundraising_goal_label" name="fundraising_goal_label"
                                   value="<?php echo e($keys["fundraising_goal_label"]); ?>"
                                   placeholder="Seasonal goal">
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-4">
                <button type="submit" class="btn btn-action">
                    <i class="bi bi-save"></i> Save settings
                </button>
            </div>
        </form>

        <!-- Account -->
        <div class="card panel-card mb-4">
            <div class="card-body">
                <h2 class="panel-title mb-3">Your account</h2>
                <p class="mb-3">
                    Signed in as <strong><?php echo e($adminEmail); ?></strong>
                </p>
                <a href="logout.php" class="btn btn-export">
                    <i class="bi bi-box-arrow-right"></i> Log out
                </a>
                <p class="small text-muted mt-3 mb-0">
                    To sync Zeffy payments, use the <a href="donations.php">Donations</a> page.
                </p>
            </div>
        </div>

    </main>
</div>

<?php include 'include/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>