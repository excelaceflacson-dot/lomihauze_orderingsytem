<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
/*
 * Makes a password hash for settings.php. It never saves anything itself:
 * you copy the line it shows into settings.php. Works only while no staff password is set.
 */
$hashLine = null;
$problem = null;
$alreadySet = $settings['staff_password_hash'] !== '';
if (!$alreadySet && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    if (!token_is_valid()) {
        $problem = 'The form expired. Please try again.';
    } elseif (strlen($password) < 8) {
        $problem = 'Use at least 8 characters.';
    } elseif (!hash_equals($password, (string) ($_POST['again'] ?? ''))) {
        $problem = 'The two passwords are not the same.';
    } else {
        $hashLine = "'staff_password_hash' => '" . password_hash($password, PASSWORD_DEFAULT) . "',";
    }
}
$title = 'Set the staff password';
require LOMI_ROOT . '/parts/plain_top.php';
?>
<div class="sign-card">
    <h1>Staff password</h1>
    <?php if ($alreadySet): ?>
        <p>A staff password is already set in settings.php, so this page is switched off.
            To change it, empty <code>staff_password_hash</code> in settings.php and open this page again.</p>
    <?php elseif ($hashLine): ?>
        <p>Copy this line into <code>settings.php</code>, replacing the empty <code>staff_password_hash</code> line:</p>
        <textarea readonly rows="3" onclick="this.select()"><?= e($hashLine) ?></textarea>
        <p class="lede">Only this scrambled hash is stored, never the password itself (password_hash). Then sign in with your new password.</p>
    <?php else: ?>
        <p class="lede">Type the password the staff will use. This page only shows its hash; nothing is saved.</p>
        <?php if ($problem): ?><p class="slip slip-bad" role="alert"><?= e($problem) ?></p><?php endif; ?>
        <form method="post" class="sign-form">
            <?= token_field() ?>
            <label for="password">New password</label>
            <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
            <label for="again">Type it again</label>
            <input id="again" name="again" type="password" minlength="8" autocomplete="new-password" required>
            <label class="peek"><input type="checkbox" data-peek="#password, #again"> Show passwords</label>
            <button class="btn btn-wide" type="submit">Make the hash</button>
        </form>
    <?php endif; ?>
    <p class="sign-foot"><a href="<?= e(link_to('signin')) ?>">← Staff sign in</a></p>
</div>
<?php
require LOMI_ROOT . '/parts/plain_bottom.php';
