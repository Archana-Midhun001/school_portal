<?php
require_once 'config/security.php';
$base_path = '';
$is_logged_in = isset($_SESSION['user_id'], $_SESSION['role']);
$dash_url = ($is_logged_in && $_SESSION['role'] === 'admin')
    ? 'admin/dashboard.php'
    : 'student_dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dr. Yesodharan's Arsha International Model School — Online Classes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&family=Lobster+Two:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/arsha-theme.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<?php include 'includes/navbar.php'; ?>

<main class="container flex-grow-1">
    <!-- Hero Section -->
    <section class="hero-arsha p-4 p-md-5 mb-5 shadow-sm">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge rounded-pill bg-warning text-dark px-3 py-2 mb-3 fw-semibold">
                    Learning Through Joy, Every Single Day!
                </span>
                <h1 class="display-5 fw-bold mb-3">
                    Make A Brighter Future For Your Child
                </h1>
                <p class="fs-6 text-white-50 mb-4">
                    Dr. Yesodharan's Arsha International Model School provides structured
                    <strong>Class 1 to Class 8</strong> online video lessons organized by
                    <strong>Subject</strong> and <strong>Chapter</strong> — English, Malayalam, Hindi,
                    General Science, Social Science, Mathematics, and Computer Science.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= e($is_logged_in ? $dash_url : 'login.php') ?>"
                       class="btn btn-arsha btn-lg px-4">
                        <?= $is_logged_in ? 'Go to Dashboard' : 'Login to Dashboard' ?>
                    </a>
                    <a href="#classes" class="btn btn-outline-light btn-lg rounded-pill px-4">
                        Explore Classes 1–8
                    </a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="bg-white text-dark rounded-4 p-4 shadow">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold"
                             style="width:48px;height:48px;background:#FE5D37;">
                            <i class="bi bi-play-btn-fill fs-5"></i>
                        </div>
                        <div>
                            <h5 class="mb-0">Online Video Classroom</h5>
                            <small class="text-muted">Secure Student &amp; Admin Portal</small>
                        </div>
                    </div>
                    <p class="small text-muted mb-3">
                        Log in with your school username and password to watch chapter-wise lessons for your assigned class.
                    </p>
                    <a href="<?= e($is_logged_in ? $dash_url : 'login.php') ?>" class="btn btn-arsha-dark w-100">
                        <?= $is_logged_in ? 'Open My Dashboard' : 'Sign In Now' ?>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- School Facilities -->
    <section id="facilities" class="mb-5 pt-2">
        <div class="text-center mb-4">
            <span class="section-badge mb-2">Our Campus &amp; Care</span>
            <h2 class="fw-bold">School Facilities</h2>
            <p class="text-muted mx-auto" style="max-width:640px;">
                A warm, safe, and stimulating learning environment designed so every child can truly shine.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <div class="facility-pill text-center">
                    <div class="facility-icon"><i class="bi bi-display"></i></div>
                    <h5>Smart Classrooms</h5>
                    <p class="small text-muted mb-0">Interactive, technology-enabled learning spaces with digital video support.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="facility-pill text-center">
                    <div class="facility-icon"><i class="bi bi-pc-display-horizontal"></i></div>
                    <h5>Science &amp; CS Labs</h5>
                    <p class="small text-muted mb-0">Well-equipped laboratories for practical learning and early innovation.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="facility-pill text-center">
                    <div class="facility-icon"><i class="bi bi-book"></i></div>
                    <h5>Library &amp; Reading</h5>
                    <p class="small text-muted mb-0">Resource-rich reading corner nurturing curiosity and language fluency.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="facility-pill text-center">
                    <div class="facility-icon"><i class="bi bi-heart-pulse"></i></div>
                    <h5>Meditation &amp; Wellness</h5>
                    <p class="small text-muted mb-0">Daily mindfulness, arts, sports, and positive learning for holistic growth.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Methodological Innovations -->
    <section id="innovations" class="mb-5 pt-2">
        <div class="row align-items-center g-4">
            <div class="col-lg-5">
                <span class="section-badge mb-2">Why Arsha Model School</span>
                <h2 class="fw-bold mb-3">Child-Friendly Educational Innovations</h2>
                <p class="text-muted">
                    Headed by psychologist and educationist <strong>Dr. M.R. Yesodharan</strong>, our methodology
                    blends traditional Indian values with joyful, stress-free academic focus.
                </p>
                <a href="login.php" class="btn btn-arsha px-4">Access Student Portal</a>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    <div class="col-md-6"><div class="innovation-item fw-semibold">Family-Inclusive Education</div></div>
                    <div class="col-md-6"><div class="innovation-item fw-semibold">One Day – One Task Learning</div></div>
                    <div class="col-md-6"><div class="innovation-item fw-semibold">Activity-Based Teaching</div></div>
                    <div class="col-md-6"><div class="innovation-item fw-semibold">Individual Attention (15:1 Ratio)</div></div>
                    <div class="col-md-6"><div class="innovation-item fw-semibold">Multilingual (English, Malayalam &amp; Hindi)</div></div>
                    <div class="col-md-6"><div class="innovation-item fw-semibold">Leadership &amp; Life Skills</div></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Classes 1 to 8 & Subjects Overview -->
    <section id="classes" class="mb-4 pt-2">
        <div class="text-center mb-4">
            <span class="section-badge mb-2">Academic Video Curriculum</span>
            <h2 class="fw-bold">Classes 1 to 8 — Subject &amp; Chapter Wise</h2>
            <p class="text-muted">Each class covers 7 core subjects with chapter-by-chapter video lessons.</p>
        </div>

        <div class="row g-3 mb-4">
            <?php for ($i = 1; $i <= 8; $i++): ?>
            <div class="col-6 col-md-3">
                <div class="card arsha-card text-center p-3 h-100">
                    <div class="fw-bold fs-5 brand-font" style="color:#FE5D37;">Class <?= $i ?></div>
                    <div class="small text-muted mb-2">7 Subjects • Chapter Videos</div>
                    <a href="<?= e($is_logged_in ? $dash_url : 'login.php') ?>" class="btn btn-sm btn-outline-dark rounded-pill mt-auto">
                        Open Class
                    </a>
                </div>
            </div>
            <?php endfor; ?>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
