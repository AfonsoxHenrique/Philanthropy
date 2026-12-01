<?php
$currentPage = basename($_SERVER["PHP_SELF"]);

$navLinks = [
    "index.php"    => "Home",
    "about.php"    => "About Us",
    "volunteer.php" => "Volunteer",
    "gallery.php"  => "Gallery",
    "donationPage.php" => "Donation"
];
?>
<nav class="navbar navbar-expand-lg custom-navbar">
    <div class="container-fluid">

        <a class="navbar-brand" href="./index.php">
            <img src="./assets/images/navBarLogo2.png" class="navBarLogo" alt="Phill Anthropy home">
        </a>

        <!-- Mobile Viewing Menu Button -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Menu HyperLinks -->
        <div class="collapse navbar-collapse" id="navbarNav">
            <div class="navbar-nav align-items-center mx-lg-auto gap-3">
                <?php foreach ($navLinks as $file => $label): ?>
                    <a class="nav-link<?php echo $currentPage === $file ? " active" : ""; ?>"
                        href="./<?php echo $file; ?>"
                        <?php echo $currentPage === $file ? 'aria-current="page"' : ""; ?>><?php echo $label; ?></a>
                <?php endforeach; ?>
            </div>
            <a href="./donationPage.php" class="btn donate-btn d-flex d-lg-inline-flex align-items-center gap-2 mx-auto mx-lg-0 mt-3 mt-lg-0">
                Donate Now
                <i class="bi bi-heart" aria-hidden="true"></i>
            </a>
        </div>

    </div>
</nav>