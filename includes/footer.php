    </div><!-- /.page-content -->
</main><!-- /.main-content -->
</div><!-- /.app-layout -->

<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<?php if (isset($extraScripts)): ?>
    <?php foreach ($extraScripts as $script): ?>
        <script src="<?= $script ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
