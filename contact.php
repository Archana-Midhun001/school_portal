<?php
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/db.php';

$base_path = '';
$page_title = "Contact Us — Dr. Yesodharan's Arsha International Model School";

$success_msg = '';
$error_msg = '';

$sender_name = '';
$sender_email = '';
$sender_phone = '';
$inquiry_topic = 'General Inquiry';
$message_body = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $sender_name   = trim($_POST['full_name'] ?? '');
    $sender_email  = trim($_POST['email'] ?? '');
    $sender_phone  = trim($_POST['phone'] ?? '');
    $inquiry_topic = trim($_POST['topic'] ?? 'General Inquiry');
    $message_body  = trim($_POST['message'] ?? '');

    $allowed_topics = [
        'General Inquiry',
        'Admissions (Classes 1–8 & Kindergarten)',
        'Student Login & Online Classes',
        'School Office & Campus Visit'
    ];
    if (!in_array($inquiry_topic, $allowed_topics, true)) {
        $inquiry_topic = 'General Inquiry';
    }

    if ($sender_name === '' || $message_body === '') {
        $error_msg = 'Please enter your name and your message.';
    } elseif ($sender_email !== '' && !filter_var($sender_email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = 'Please enter a valid email address.';
    } elseif (strlen($message_body) > 2000) {
        $error_msg = 'Your message is too long (maximum 2000 characters).';
    } else {
        // Automatically create `contact_messages` table if it does not exist yet, then save
        $saved_to_db = false;
        if (isset($conn) && $conn instanceof mysqli) {
            try {
                $conn->query("
                    CREATE TABLE IF NOT EXISTS contact_messages (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        full_name VARCHAR(120) NOT NULL,
                        email VARCHAR(150) NULL,
                        phone VARCHAR(25) NULL,
                        topic VARCHAR(100) NOT NULL DEFAULT 'General Inquiry',
                        message TEXT NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        INDEX idx_contact_created (created_at)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");

                $ins = $conn->prepare(
                    "INSERT INTO contact_messages (full_name, email, phone, topic, message) VALUES (?, ?, ?, ?, ?)"
                );
                $ins->bind_param("sssss", $sender_name, $sender_email, $sender_phone, $inquiry_topic, $message_body);
                $ins->execute();
                $saved_to_db = true;
            } catch (mysqli_sql_exception $ex) {
                error_log("Contact message DB insert error: " . $ex->getMessage());
            }
        }

        if (!$saved_to_db) {
            error_log(sprintf(
                "Contact Inquiry | Topic: %s | Name: %s | Email: %s | Phone: %s | Message: %s",
                $inquiry_topic,
                $sender_name,
                $sender_email,
                $sender_phone,
                $message_body
            ));
        }

        $success_msg = "Thank you for reaching out to Dr. Yesodharan's Arsha International Model School. Our office in Nedumangad, Trivandrum has received your message.";
        $sender_name = '';
        $sender_email = '';
        $sender_phone = '';
        $inquiry_topic = 'General Inquiry';
        $message_body = '';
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
  <link href="<?= e($base_path) ?>assets/css/arsha-theme.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
  <?php include __DIR__ . '/includes/navbar.php'; ?>

  <header class="arsha-hero py-4">
    <div class="container">
      <span class="section-badge mb-2">Get In Touch</span>
      <h1 class="h2 mb-1">Contact Us</h1>
      <p class="text-muted mb-0">
        Dr. Yesodharan's Arsha International Model School — Nedumangad, Trivandrum 695541
      </p>
    </div>
  </header>

  <main class="container flex-grow-1 py-5">
    <div class="row g-4">
      <div class="col-lg-5">
        <div class="arsha-card p-4 h-100">
          <h3 class="h4 mb-3">School Contact Details</h3>
          <p class="small text-muted mb-4">
            Reach out for admissions, student login support, online class assistance, or campus information.
          </p>

          <div class="d-grid gap-3 small">
            <div class="d-flex align-items-start gap-3">
              <i class="bi bi-geo-alt-fill fs-5 mt-1" style="color:#00892a;"></i>
              <div>
                <strong class="d-block text-dark">Address</strong>
                <span>Nedumangad, Trivandrum 695541, Kerala, India</span>
              </div>
            </div>

            <div class="d-flex align-items-start gap-3">
              <i class="bi bi-telephone-fill fs-5 mt-1" style="color:#00892a;"></i>
              <div>
                <strong class="d-block text-dark">Phone Numbers</strong>
                <a href="tel:9495444894" class="text-decoration-none text-dark">9495444894</a>,
                <a href="tel:9995084189" class="text-decoration-none text-dark">9995084189</a>
              </div>
            </div>

            <div class="d-flex align-items-start gap-3">
              <i class="bi bi-envelope-fill fs-5 mt-1" style="color:#00892a;"></i>
              <div>
                <strong class="d-block text-dark">Email</strong>
                <a href="mailto:arshainternationalschool@gmail.com" class="text-decoration-none" style="color:#00892a;">
                  arshainternationalschool@gmail.com
                </a>
              </div>
            </div>

            <div class="d-flex align-items-start gap-3">
              <i class="bi bi-clock-fill fs-5 mt-1" style="color:#00892a;"></i>
              <div>
                <strong class="d-block text-dark">School &amp; Portal Support</strong>
                <span>Monday – Saturday, School Office Hours</span>
              </div>
            </div>
          </div>

          <hr class="my-4">
          <div class="d-flex flex-wrap gap-2">
            <a href="<?= e($base_path) ?>index.php#online-classes" class="btn btn-sm btn-arsha px-3">Browse Classes 1–8</a>
            <a href="<?= e($base_path) ?>login.php" class="btn btn-sm btn-arsha-dark px-3">Portal Login</a>
          </div>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="arsha-card p-4 h-100">
          <h3 class="h4 mb-3">Send a Message</h3>

          <?php if ($success_msg !== ''): ?>
            <div class="alert alert-success small" role="alert">
              <?= e($success_msg) ?>
            </div>
          <?php endif; ?>

          <?php if ($error_msg !== ''): ?>
            <div class="alert alert-danger small" role="alert">
              <?= e($error_msg) ?>
            </div>
          <?php endif; ?>

          <form method="POST" action="contact.php" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label for="fullName" class="form-label fw-semibold">Your Name *</label>
                <input type="text" id="fullName" name="full_name" class="form-control"
                       value="<?= e($sender_name) ?>" maxlength="120" required>
              </div>
              <div class="col-md-6">
                <label for="phoneInput" class="form-label fw-semibold">Phone Number</label>
                <input type="tel" id="phoneInput" name="phone" class="form-control"
                       value="<?= e($sender_phone) ?>" maxlength="25" placeholder="e.g. 9495444894">
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label for="emailInput" class="form-label fw-semibold">Email Address</label>
                <input type="email" id="emailInput" name="email" class="form-control"
                       value="<?= e($sender_email) ?>" maxlength="150" placeholder="name@example.com">
              </div>
              <div class="col-md-6">
                <label for="topicSelect" class="form-label fw-semibold">Topic</label>
                <select id="topicSelect" name="topic" class="form-select">
                  <?php foreach (['General Inquiry', 'Admissions (Classes 1–8 & Kindergarten)', 'Student Login & Online Classes', 'School Office & Campus Visit'] as $opt): ?>
                    <option value="<?= e($opt) ?>" <?= $inquiry_topic === $opt ? 'selected' : '' ?>>
                      <?= e($opt) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="mb-3">
              <label for="messageBox" class="form-label fw-semibold">Message *</label>
              <textarea id="messageBox" name="message" rows="5" class="form-control"
                        maxlength="2000" required><?= e($message_body) ?></textarea>
            </div>

            <button type="submit" class="btn btn-arsha px-4 py-2">
              <i class="bi bi-send-fill me-1"></i>Send Message
            </button>
          </form>
        </div>
      </div>
      <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3944.906921939108!2d77.00655257572197!3d8.604934895481358!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3b05b802924827b5%3A0x5d7a9ee9e93d623f!2sDr.Yesodharan's%20Arsha%20International%20Model%20School!5e0!3m2!1sen!2sin!4v1796897526326!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
    </div>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>