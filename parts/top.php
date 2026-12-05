<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
/*
 * Top of every staff/guest page: the shop front (awning and signboard) and the tabs.
 * The page sets $title (browser tab text) and $tab (which tab is highlighted) before including this.
 */
$tabs = [
    'kitchen' => 'Kitchen',
    'orders' => 'Orders',
    'menu' => 'Menu',
    'customers' => 'Customers',
    'payments' => 'Payments',
    'deliveries' => 'Deliveries',
];
$inKitchen = (int) value('SELECT COUNT(*) FROM FOOD_ORDER WHERE Order_Status IN (\'Pending\', \'Preparing\')');
$message = take_note();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Lomi House</title>
    <link rel="icon" href="<?= e(asset('icon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('lomi.css')) ?>">
</head>
<body>
<header class="shopfront">
    <div class="awning" aria-hidden="true"></div>
    <div class="shopfront-inner">
        <a class="signboard" href="index.php">
            <img src="<?= e(asset('bowl.svg')) ?>" alt="" width="64" height="59">
            <span>
                <span class="shop-name">Lomi House</span>
                <span class="shop-tagline">Mainit na lomi, araw-araw</span>
            </span>
        </a>
        <div class="staff-box">
            <?php if (is_staff()): ?>
                <span class="staff-tag">On duty: <strong><?= e($_SESSION['staff_name']) ?></strong></span>
                <form method="post" action="<?= e(link_to('signout')) ?>">
                    <?= token_field() ?>
                    <button class="btn btn-ghost btn-small" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a class="btn btn-ghost btn-small" href="<?= e(link_to('signin')) ?>">Staff sign in</a>
            <?php endif; ?>
        </div>
    </div>
    <nav class="tabs" aria-label="Sections">
        <?php foreach ($tabs as $page => $label): ?>
            <a href="<?= e(link_to($page)) ?>"<?= $tab === $page ? ' aria-current="page"' : '' ?>>
                <?= e($label) ?>
                <?php if ($page === 'orders' && $inKitchen > 0): ?>
                    <span class="tab-count" title="Orders still in the kitchen"><?= $inKitchen ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
</header>
<main class="counter">
    <?php if ($message): ?>
        <div class="slip slip-<?= e($message['type']) ?>" role="status"><?= e($message['message']) ?></div>
    <?php endif; ?>
