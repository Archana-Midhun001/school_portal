<?php $base_path = $base_path ?? ''; ?>
<footer id="contact" class="footer-arsha pt-5 pb-4 mt-5">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary">
            <div class="col-lg-5">
                <h5 class="mb-3">Dr. Yesodharan's Arsha International Model School</h5>
                <p class="small mb-2">
                    A research-based institution established for developing an international learning model
                    by integrating traditional Indian values with modern child-friendly principles of education.
                </p>
                <p class="small mb-0 text-warning">
                    Dr. M.R. Yesodharan (MA Psy, MA Socio, Ph.D Psychology) — CEO &amp; Founder
                </p>
            </div>
            <div class="col-lg-4">
                <h5 class="mb-3">Get In Touch</h5>
                <ul class="list-unstyled small mb-0">
                    <li class="mb-2"><i class="bi bi-geo-alt-fill text-warning me-2"></i>Kunnathumala, Mannoorkonam P.O., Nedumangad, Trivandrum 695541</li>
                    <li class="mb-2"><i class="bi bi-telephone-fill text-warning me-2"></i>9495444894, 9995084189</li>
                    <li><i class="bi bi-envelope-fill text-warning me-2"></i>arshainternationalschool@gmail.com</li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h5 class="mb-3">Online Class Portal</h5>
                <ul class="list-unstyled small mb-0">
                    <li class="mb-2"><a href="<?= e($base_path) ?>index.php" class="text-decoration-none text-light">Home</a></li>
                    <li class="mb-2"><a href="<?= e($base_path) ?>login.php" class="text-decoration-none text-light">Student &amp; Admin Login</a></li>
                    <li><span class="text-white-50">Classes 1 to 8 • All Subjects</span></li>
                </ul>
            </div>
        </div>
        <div class="pt-3 text-center small text-white-50">
            &copy; <?= date('Y') ?> Dr. Yesodharan's Arsha International Model School. All Rights Reserved.
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
