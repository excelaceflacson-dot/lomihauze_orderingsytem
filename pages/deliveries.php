<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
/*
 * Deliveries (SHIPMENT): where each order is on its way to the customer.
 */
$failed = handle_post();

$deliveries = rows('SELECT s.*, c.Customer_Name, a.Street, a.City
    FROM SHIPMENT s
    JOIN FOOD_ORDER o ON o.Order_ID = s.Order_ID
    JOIN CUSTOMER c ON c.Customer_ID = o.Customer_ID
    JOIN ADDRESS a ON a.Address_ID = o.Address_ID
    ORDER BY s.Shipment_ID DESC');
$waiting = rows("SELECT o.Order_ID, c.Customer_Name FROM FOOD_ORDER o JOIN CUSTOMER c ON c.Customer_ID = o.Customer_ID
    WHERE o.Order_Status <> 'Cancelled' AND NOT EXISTS (SELECT 1 FROM SHIPMENT s WHERE s.Order_ID = o.Order_ID)
    ORDER BY o.Order_ID");
$steps = ['Preparing', 'Out for delivery', 'Delivered'];
$staff = is_staff();

$title = 'Deliveries';
$tab = 'deliveries';
require LOMI_ROOT . '/parts/top.php';
?>

<div class="page-title">
    <div>
        <h1>Deliveries</h1>
        <p class="lede">One delivery per order, from the kitchen to the customer's door.</p>
    </div>
    <?php if ($staff): ?>
        <?= pad_button('pad-delivery', '+ Send out an order', 'Send out a delivery', ['status' => 'Preparing']) ?>
    <?php endif; ?>
</div>

<?php if ($waiting): ?>
    <p class="slip slip-info">
        Not sent out yet:
        <?php foreach ($waiting as $n => $w): ?>
            <a href="<?= e(link_to('order', ['id' => $w['Order_ID']])) ?>">#<?= (int) $w['Order_ID'] ?> <?= e($w['Customer_Name']) ?></a><?= $n < count($waiting) - 1 ? ',' : '' ?>
        <?php endforeach; ?>
    </p>
<?php endif; ?>

<section class="route-cards">
    <?php foreach ($deliveries as $d): ?>
        <?php $at = array_search($d['Shipment_Status'], $steps, true); ?>
        <article class="route-card">
            <header>
                <a class="order-link" href="<?= e(link_to('order', ['id' => $d['Order_ID']])) ?>">Order #<?= (int) $d['Order_ID'] ?></a>
                <span class="tracking"><?= e($d['Tracking_No'] ?? 'No tracking no.') ?></span>
            </header>
            <p class="route-to"><strong><?= e($d['Customer_Name']) ?></strong><br><?= e($d['Street']) ?>, <?= e($d['City']) ?></p>
            <ol class="route">
                <?php foreach ($steps as $n => $step): ?>
                    <li class="<?= $at !== false && $n <= $at ? 'done' : '' ?>"><?= e($step) ?></li>
                <?php endforeach; ?>
            </ol>
            <?php if ($d['Shipment_Status'] === 'Returned'): ?><p><?= stamp('Returned') ?></p><?php endif; ?>
            <p class="muted">Left: <?= e(day($d['Ship_Date'], 'M j') ?: '—') ?> · Delivered: <?= e(day($d['Delivery_Date'], 'M j') ?: '—') ?></p>
            <?php if ($staff): ?>
                <footer class="card-tools">
                    <?= pad_button('pad-delivery', 'Update', 'Edit delivery', ['id' => $d['Shipment_ID'], 'order' => $d['Order_ID'],
                        'status' => $d['Shipment_Status'], 'tracking' => $d['Tracking_No'], 'ship_date' => $d['Ship_Date'],
                        'delivered_date' => $d['Delivery_Date']], 'btn btn-plain btn-small') ?>
                    <?= delete_button('delete_delivery', (int) $d['Shipment_ID'], 'Delete the delivery record of order #' . $d['Order_ID'] . '?') ?>
                </footer>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<?php if (!$deliveries): ?><p class="empty-note">No deliveries yet.</p><?php endif; ?>

<?php
if ($staff) {
    pad_delivery($failed);
}
require LOMI_ROOT . '/parts/bottom.php';
