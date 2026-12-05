<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
/*
 * Staff sign-in. Wrong passwords are counted; after 5 the form pauses for 5 minutes (lib/staff.php).
 */
if (is_staff()) {
    go('kitchen');
}
$problem = null;
$name = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = posted('name');
    if (!token_is_valid()) {
        $problem = 'The form expired. Please try again.';
    } else {
        $problem = sign_in($name, (string) ($_POST['password'] ?? ''));
        if ($problem === null) {
            note('ok', 'Welcome, ' . $name . '! The kitchen is open.');
            go('kitchen');
        }
    }
}
$message = take_note();
$showDemo = $settings['staff_password_hash'] === '' && on_this_computer();

$title = 'Staff sign in';
require LOMI_ROOT . '/parts/plain_top.php';
?>
<div class="hanging-sign" aria-hidden="true"><span>Staff only</span></div>
<div class="sign-card">
    <img src="<?= e(asset('bowl.svg')) ?>" alt="" width="88" height="81" class="sign-bowl">
    <h1>Lomi House</h1>
    <p class="lede">Staff sign in to take orders, record payments and update deliveries.</p>
    <?php if ($message): ?><p class="slip slip-<?= e($message['type']) ?>"><?= e($message['message']) ?></p><?php endif; ?>
    <?php if ($problem): ?><p class="slip slip-bad" role="alert"><?= e($problem) ?></p><?php endif; ?>
    <form method="post" class="sign-form">
        <?= token_field() ?>
        <label for="name">Username</label>
        <input id="name" name="name" value="<?= e($name) ?>" autocomplete="username" required>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <label class="peek"><input type="checkbox" data-peek="#password"> Show password</label>
        <button class="btn btn-wide" type="submit">Sign in</button>
    </form>
    <p class="sign-foot">
        <a href="index.php">← Back to the kitchen board</a> (no sign-in needed to look around)
        <?php if ($showDemo): ?><br>Demo on this computer: <b>staff</b> / <b><?= e($settings['demo_password']) ?></b><?php endif; ?>
    </p>
</div>
<?php
require LOMI_ROOT . '/parts/plain_bottom.php';
