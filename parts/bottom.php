<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
// Bottom of every staff/guest page. Closes what parts/top.php opened.
?>
</main>
<footer class="shop-footer">
    <span>Lomi House Food Ordering System</span>
    <span>Fundamentals of Database Systems project</span>
    <span>Database: <?= e($settings['db_name']) ?></span>
</footer>

<!-- Small pop-up used by every Delete button (assets: static/lomi.js) -->
<dialog class="pad pad-small" id="pad-confirm">
    <form method="dialog" class="pad-sheet">
        <h2 class="pad-title">Are you sure?</h2>
        <p class="confirm-text"></p>
        <div class="pad-buttons">
            <button class="btn btn-danger" value="yes">Yes, delete</button>
            <button class="btn btn-plain" value="no">Keep it</button>
        </div>
    </form>
</dialog>
<script src="<?= e(asset('lomi.js')) ?>"></script>
</body>
</html>
