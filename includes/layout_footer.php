<?php
// Fin des pages avec menu. $pageScripts (JS propres à la page) est facultatif.
?>
        </div>

        <footer class="footer">
          <p class="text-muted text-center mb-0">© <?= date('Y') ?> <?= e(APP_NAME) ?></p>
        </footer>
      </div>
    </div>
  </div>

  <script src="<?= asset('vendors/js/vendor.bundle.base.js') ?>"></script>
  <script src="<?= asset('js/off-canvas.js') ?>"></script>
  <script src="<?= asset('js/hoverable-collapse.js') ?>"></script>
  <script src="<?= asset('js/template.js') ?>"></script>
  <script src="<?= asset('js/responsive.js') ?>"></script>
  <?php foreach ($pageScripts ?? [] as $layoutScript): ?>
    <script src="<?= asset($layoutScript) ?>"></script>
  <?php endforeach; ?>
</body>

</html>
