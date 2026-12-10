<?php
$bp = $base_path ?? '';
if (!function_exists('e')) {
    function e(string $value): string {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<nav class="navbar navbar-expand-lg arsha-navbar sticky-top py-2">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 py-0" href="<?= e($bp) ?>index.php">
      <img src="<?= e($bp) ?>assets/images/arsha-logo-full.png" alt="Dr. Yesodharan's Arsha International Model School Emblem"
           height="54" style="width:auto; object-fit:contain;">
      
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#arshaNav"
            aria-controls="arshaNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="arshaNav">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="<?= e($bp) ?>index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e($bp) ?>index.php#about">About Us</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e($bp) ?>index.php#facilities">School Info</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e($bp) ?>index.php#contact">Contact Us</a></li>
      </ul>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if (!empty($_SESSION['user_id'])): ?>
          <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <a href="<?= e($bp) ?>admin/dashboard.php" class="btn btn-sm btn-arsha-dark px-3">Admin Dashboard</a>
          <?php else: ?>
            <a href="<?= e($bp) ?>student_dashboard.php" class="btn btn-sm btn-arsha px-3">My Class</a>
          <?php endif; ?>
          <a href="<?= e($bp) ?>logout.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Logout</a>
        <?php else: ?>
          <a href="<?= e($bp) ?>login.php" class="btn btn-sm btn-arsha px-3">Login</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
