


<?php
$bp = $base_path ?? '';
?>
<footer class="arsha-footer pt-5 pb-4 mt-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <h4 class="text-white mb-2">Arsha International Model School</h4>
        <p class="small mb-2">Dr. Yesodharan's Arsha International Model School — Kunnathumala, Mannoorkonam P.O., Nedumangad, Trivandrum 695541.</p>
        <p class="small mb-1"><i class="bi bi-telephone me-1"></i> 9495444894, 9995084189</p>
        <p class="small mb-0"><i class="bi bi-envelope me-1"></i> arshainternationalschool@gmail.com</p>
      </div>
      <div class="col-lg-4">
        <h5 class="text-white mb-2">Quick Links</h5>
        <ul class="list-unstyled small d-grid gap-1">
          <li><a href="<?= e($bp) ?>index.php">Home</a></li>
          <li><a href="<?= e($bp) ?>index.php#about">About Us</a></li>
          <li><a href="<?= e($bp) ?>index.php#facilities">Facilities &amp; School Info</a></li>
          <li><a href="<?= e($bp) ?>index.php#online-classes">Online Classes (Classes 1–8)</a></li>
          <li><a href="<?= e($bp) ?>login.php">Student &amp; Admin Login</a></li>
        </ul>
      </div>
      <div class="col-lg-4">
        <h5 class="text-white mb-2">Campus &amp; Learning Portal</h5>
        <p class="small mb-2">Integrating traditional Indian values with modern child-friendly education across Classes 1–8 and Early Years.</p>
        <a href="<?= e($bp) ?>index.php#online-classes" class="btn btn-sm btn-arsha px-3">Browse Online Classes</a>
      </div>
    </div>
    <hr class="border-secondary my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center small">
      <span>&copy; Dr. Yesodharan's Arsha International Model School. All Rights Reserved.</span>
      <span>Designed & Developed by <a href="https://arshainternationalschool.com/" target="_blank" class="text-decoration-none text-white">Dr. Yesodharan's Arsha International Model School</a></span>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
