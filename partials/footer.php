</main>
<footer class="glass px-3 py-2 mb-4 d-flex flex-wrap justify-content-between gap-2 footer-stats">
  <span>Halaman ini: <b class="text-white"><?= $QUERY_STATS['count'] ?></b> query ·
    <b class="<?= $QUERY_STATS['ms'] >= SLOW_MS ? 'warm-text' : 'grad-text' ?>"><?= number_format($QUERY_STATS['ms'], 2) ?> ms</b></span>
  <span>Mode index: <b class="<?= index_on() ? 'grad-text' : 'warm-text' ?>"><?= index_on() ? 'ON' : 'OFF (lambat)' ?></b> · <a href="monitor.php" class="link-info">Monitor Log →</a></span>
</footer>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($pageScripts)) echo $pageScripts; ?>
</body>
</html>
