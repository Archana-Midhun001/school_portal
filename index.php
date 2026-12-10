<?php
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/db.php';

$base_path = '';
$page_title = "Dr. Yesodharan's Arsha International Model School — Online Class Portal";

$classes = [];
if (isset($conn) && $conn instanceof mysqli) {
    $colsRes = $conn->query("SHOW COLUMNS FROM classes");
    $cols = [];
    if ($colsRes) {
        while ($colRow = $colsRes->fetch_assoc()) {
            $cols[$colRow['Field']] = true;
        }
    }

    if (!empty($cols)) {
        $labelExpr = isset($cols['name'])
            ? 'name'
            : (isset($cols['class_name'])
                ? 'class_name AS name'
                : (isset($cols['title'])
                    ? 'title AS name'
                    : "CONCAT('Class ', id) AS name"));

        $descExpr = isset($cols['description'])
            ? 'description'
            : "'' AS description";

        $orderCol = isset($cols['sort_order'])
            ? 'sort_order ASC, id ASC'
            : 'id ASC';

        $sql = "SELECT id, {$labelExpr}, {$descExpr} FROM classes ORDER BY {$orderCol}";
        $res = $conn->query($sql);
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                if (trim((string)$row['description']) === '') {
                    $row['description'] = 'Structured subject- and chapter-wise video lessons for ' . $row['name'] . '.';
                }
                $classes[] = $row;
            }
        }
    }
}

if (empty($classes)) {
    for ($i = 1; $i <= 8; $i++) {
        $classes[] = [
            'id' => $i,
            'name' => 'Class ' . $i,
            'description' => 'Structured subject- and chapter-wise video lessons for Class ' . $i . '.',
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Heebo:wght@400;500;600;700&family=Lobster+Two:wght@700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
  <link href="<?= e($base_path) ?>assets/css/arsha-theme.css" rel="stylesheet">
</head>
<body>
  <?php include __DIR__ . '/includes/navbar.php'; ?>

  <!-- Hero Section -->
  <header class="arsha-hero py-5">
    <div class="container py-3">
      <div class="row align-items-center g-4">
        <div class="col-lg-7">
          <span class="section-badge mb-3">Dr. Yesodharan's Arsha International Model School</span>
          <h1 class="display-5 mb-3">Make A Brighter Future With Interactive Online Classes</h1>
          <p class="lead mb-4">
            Integrating traditional Indian values with modern child-friendly learning across Classes 1 to 8,
            complete with subject-wise lessons, chapter videos, and guided student access.
          </p>
          <div class="d-flex flex-wrap gap-2">
            <a href="#online-classes" class="btn btn-arsha px-4 py-2">Explore Classes 1–8</a>
            <a href="<?= e($base_path) ?>login.php" class="btn btn-arsha-dark px-4 py-2">Student &amp; Admin Login</a>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="arsha-card p-4">
            <h3 class="h4 mb-2">Learning Portal Highlights</h3>
            <p class="small text-muted mb-3">Nedumangad, Trivandrum 695541</p>
            <ul class="list-unstyled d-grid gap-2 small mb-0">
              <li><i class="bi bi-check-circle-fill me-2" style="color:#FE5D37;"></i>Classes 1 to 8 across 7 core subjects</li>
              <li><i class="bi bi-check-circle-fill me-2" style="color:#FE5D37;"></i>Chapter-wise video lessons &amp; protected streaming</li>
              <li><i class="bi bi-check-circle-fill me-2" style="color:#FE5D37;"></i>Admin-managed student accounts &amp; uploads</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </header>

  <main>
    <!-- About Us Section -->
    <section id="about" class="py-5">
      <div class="container">
        <div class="row g-4 align-items-center">
          <div class="col-lg-6">
            <span class="section-badge mb-2">About Us</span>
            <h2 class="h1 mb-3">Rooted in Values, Built for Modern Learners</h2>
            <p class="mb-3">
              Dr. Yesodharan's Arsha International Model School is dedicated to nurturing curious, confident,
              and compassionate learners through activity-based teaching, individual attention, and strong values.
            </p>
            <a href="#admission" class="btn btn-arsha px-4 py-2">Admission &amp; Guidance</a>
          </div>
          <div class="col-lg-6">
            <div class="row g-3">
              <div class="col-sm-6">
                <div class="arsha-card p-3 h-100">
                  <h4 class="h5 mb-1">15:1 Ratio</h4>
                  <p class="small mb-0">Focused individual guidance for every learner.</p>
                </div>
              </div>
              <div class="col-sm-6">
                <div class="arsha-card p-3 h-100">
                  <h4 class="h5 mb-1">Multilingual Focus</h4>
                  <p class="small mb-0">Strong foundation in English, Malayalam, and Hindi.</p>
                </div>
              </div>
              <div class="col-sm-6">
                <div class="arsha-card p-3 h-100">
                  <h4 class="h5 mb-1">Activity-Based</h4>
                  <p class="small mb-0">Concept clarity paired with engaging daily tasks.</p>
                </div>
              </div>
              <div class="col-sm-6">
                <div class="arsha-card p-3 h-100">
                  <h4 class="h5 mb-1">Caring Campus</h4>
                  <p class="small mb-0">Safe, joyful, and inclusive learning environment.</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Online Classes (Classes 1-8) Section -->
    <section id="online-classes" class="py-5" style="background-color:#FFF5F3;">
      <div class="container">
        <div class="text-center mb-4">
          <span class="section-badge mb-2">Online Class Portal</span>
          <h2 class="h1 mb-2">Classes 1 to 8</h2>
          <p class="text-muted mx-auto" style="max-width:640px;">
            Select a class to browse subjects and chapter-wise video lessons.
          </p>
        </div>

        <div class="row g-4">
          <?php foreach ($classes as $cls): ?>
            <div class="col-sm-6 col-lg-3">
              <div class="arsha-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                  <span class="section-badge mb-2">Class <?= (int)$cls['id'] ?></span>
                  <h3 class="h4 mb-2"><?= e((string)$cls['name']) ?></h3>
                  <p class="small mb-4"><?= e((string)($cls['description'] ?? 'Subject and chapter lessons.')) ?></p>
                </div>
                <a href="<?= e($base_path) ?>subjects.php?class_id=<?= (int)$cls['id'] ?>" class="btn btn-sm btn-arsha w-100 py-2">
                  View Subjects
                </a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- Facilities & Early Years / Admission Anchor Section -->
    <section id="facilities" class="py-5">
      <div class="container">
        <div class="row g-4">
          <div id="classes" class="col-lg-6">
            <div class="arsha-card p-4 h-100">
              <span class="section-badge mb-2">Early Years &amp; Kindergarten</span>
              <h3 class="h3 mb-2">Play-Based Foundation</h3>
              <p class="small mb-0">
                Supportive early learning spaces that build curiosity, communication, social skills, and readiness for primary classes.
              </p>
            </div>
          </div>
          <div id="admission" class="col-lg-6">
            <div class="arsha-card p-4 h-100">
              <span class="section-badge mb-2">Admissions &amp; Support</span>
              <h3 class="h3 mb-2">Connect With Our School Office</h3>
              <p class="small mb-3">
                Reach out to our team in Nedumangad, Trivandrum for admission inquiries, student login credentials, or online class support.
              </p>
              <a href="#contact" class="btn btn-sm btn-arsha-dark px-3">See Contact Details</a>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>