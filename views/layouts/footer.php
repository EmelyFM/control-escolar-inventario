<?php
declare(strict_types=1);

if (!defined('APP_ACCESS')) {
    http_response_code(403);
    exit('Acceso denegado');
}

$baseUrl = Validator::escape(BASE_URL);
$scripts = $pageScripts ?? [];
?>
</main>

<footer class="app-footer d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
    <div>
        <strong><?= Validator::escape(APP_NAME) ?></strong>
    </div>
    <div>
        Arquitectura PHP 8 MVC + MySQL PDO &middot; <?= date('Y') ?>
    </div>
</footer>
</div><!-- /.app-main -->
</div><!-- /.app-wrapper -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<?php $apiVersion = (string) (@filemtime(ROOT_PATH . '/public/js/api.js') ?: time()); ?>
<script src="<?= $baseUrl ?>/public/js/api.js?v=<?= $apiVersion ?>"></script>

<?php foreach ($scripts as $scriptPath): ?>
    <?php
    $cleanPath = ltrim((string) $scriptPath, '/');
    $scriptVer = (string) (@filemtime(ROOT_PATH . '/' . $cleanPath) ?: time());
    ?>
    <script data-module-script="1" src="<?= $baseUrl ?>/<?= Validator::escape($cleanPath) ?>?v=<?= $scriptVer ?>"></script>
<?php endforeach; ?>
</body>
</html>
