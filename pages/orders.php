<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
/*
 * Orders: every order as a ticket. Filter by status with the chips, or search by name, dish or order number.
 */
require LOMI_ROOT . '/parts/ticket.php';
$failed = handle_post();

$status = $_GET['status'] ?? '';
if (!in_array($status, ORDER_STATUSES, true)) {
    $status = '';
}
$orders = $status === '' ? tickets() : tickets('o.Order_Status = ?', [$status]);
$counts = [];
foreach (rows('SELECT Order_Status, COUNT(*) AS n FROM FOOD_ORDER GROUP BY Order_Status') as $c) {
    $counts[$c['Order_Status']] = (int) $c['n'];
}

$title = 'Orders';
$tab = 'orders';
require LOMI_ROOT . '/parts/top.php';
?>

<div class="page-title">
    <div>
        <h1>Orders</h1>
        <p class="lede">Tap a ticket to see its dishes, payments and delivery.</p>
    </div>
    <?php if (is_staff()): ?>
        <?= pad_button('pad-order', '+ New order', 'New order', ['date' => date('Y-m-d'), 'status' => 'Pending']) ?>
    <?php endif; ?>
</div>

<div class="toolbar">
    <nav class="chips" aria-label="Filter by status">
        <a href="<?= e(link_to('orders')) ?>"<?= $status === '' ? ' aria-current="true"' : '' ?>>All <span><?= array_sum($counts) ?></span></a>
        <?php foreach (ORDER_STATUSES as $s): ?>
            <a href="<?= e(link_to('orders', ['status' => $s])) ?>"<?= $status === $s ? ' aria-current="true"' : '' ?>>
                <?= e($s) ?> <span><?= $counts[$s] ?? 0 ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <label class="search">
        <span class="sr-only">Search orders</span>
        <input type="search" placeholder="Search name, dish or #" data-search-in="#order-wall">
    </label>
</div>

<section class="ticket-wall" id="order-wall">
    <?php foreach ($orders as $order): ?>
        <?php ticket($order); ?>
    <?php endforeach; ?>
</section>
<p class="empty-note" data-empty-for="#order-wall"<?= $orders ? ' hidden' : '' ?>>No orders here.</p>

<?php
if (is_staff()) {
    pad_order($failed);
}
require LOMI_ROOT . '/parts/bottom.php';
