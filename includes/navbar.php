<?php
$base_path = $base_path ?? '';
$is_logged_in = isset($_SESSION['user_id'], $_SESSION['role']);
$dash_link = ($is_logged_in && $_SESSION['role'] === 'admin')
    ? $base_path . 'admin/dashboard.php'
    : $base_path . 'student_dashboard.php';
?>
<div class="topbar-arsha py-2 d-none d-md-block">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <i class="bi bi-geo-alt-fill text-warning me-1"></i>
            Kunnathumala, Mannoorkonam P.O., Nedumangad, Trivandrum 695541
        </div>
        <div>
            <i class="bi bi-telephone-fill text-warning me-1"></i> 9495444894, 9995084189
            <span class="mx-2">|</span>
            <i class="bi bi-envelope-fill text-warning me-1"></i> arshainternationalschool@gmail.com
        </div>
    </div>
</div>

<nav class="navbar navbar-expand-lg navbar-arsha sticky-top shadow-sm mb-4">
    <div class="container py-1">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e($base_path) ?>index.php">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white fw-bold"
                  style="width:40px;height:40px;background:#FE5D37;">A</span>
            <div>
                <div class="brand-font fw-bold fs-5 lh-1" style="color:#FE5D37;">Arsha International</div>
                <small class="text-muted" style="font-size:0.72rem;">Dr. Yesodharan's Model School</small>
            </div>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#arshaNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="arshaNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="<?= e($base_path) ?>index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= e($base_path) ?>index.php#facilities">Facilities</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= e($base_path) ?>index.php#innovations">Innovations</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= e($base_path) ?>index.php#classes">Classes 1–8</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= e($base_path) ?>index.php#contact">Contact</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if ($is_logged_in): ?>
                    <span class="small fw-semibold text-dark me-1">
                        <?= e($_SESSION['full_name'] ?? '') ?>
                    </span>
                    <a href="<?= e($dash_link) ?>" class="btn btn-arsha btn-sm px-3">
                        Dashboard
                    </a>
                    <form method="POST" action="<?= e($base_path) ?>logout.php" class="d-inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                            Logout
                        </button>
                    </form>
                <?php else: ?>
                    <a href="<?= e($base_path) ?>login.php" class="btn btn-arsha px-4 py-2">
                        Dashboard Login <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
