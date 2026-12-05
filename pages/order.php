<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
/*
 * One order: its dishes (ORDER_ITEM), payments (PAYMENT) and delivery (SHIPMENT) on one page.
 */
$id = (int) ($_GET['id'] ?? 0);
$failed = handle_post();

$order = row('SELECT o.*, c.Customer_Name, c.Phone, a.Address_Type, a.Street, a.City, a.Zip_Code
    FROM FOOD_ORDER o
    JOIN CUSTOMER c ON c.Customer_ID = o.Customer_ID
    JOIN ADDRESS a ON a.Address_ID = o.Address_ID
    WHERE o.Order_ID = ?', [$id]);
if (!$order) {
    note('bad', 'Order #' . $id . ' was not found.');
    go('orders');
}

$lines = rows('SELECT oi.*, m.Item_Name, m.Unit_Price, k.Category_Name
    FROM ORDER_ITEM oi
    JOIN MENU_ITEM m ON m.Item_ID = oi.Item_ID
    JOIN CATEGORY k ON k.Category_ID = m.Category_ID
    WHERE oi.Order_ID = ? ORDER BY oi.Order_Item_ID', [$id]);
$payments = rows('SELECT * FROM PAYMENT WHERE Order_ID = ? ORDER BY Payment_ID', [$id]);
$delivery = row('SELECT * FROM SHIPMENT WHERE Order_ID = ?', [$id]);

$paid = paid_so_far($id);
$cancelled = $order['Order_Status'] === 'Cancelled';
$balance = $cancelled ? 0 : (float) $order['Total_Amount'] - $paid;
// Not yet covered by a paid or pending payment (refunded payments do not count).
$leftToPay = $cancelled ? 0 : (float) $order['Total_Amount']
    - (float) value('SELECT COALESCE(SUM(Amount), 0) FROM PAYMENT WHERE Order_ID = ? AND Payment_Status <> \'Refunded\'', [$id]);
$canChangeDishes = in_array($order['Order_Status'], KITCHEN_STATUSES, true);
$deleteBlocker = order_delete_blocker($id);
$staff = is_staff();

$title = 'Order #' . $id;
$tab = 'orders';
require LOMI_ROOT . '/parts/top.php';
?>

<p class="crumbs"><a href="<?= e(link_to('orders')) ?>">← All orders</a></p>

<div class="order-layout">
    <article class="ticket ticket-big">
        <header class="ticket-head">
            <span class="ticket-no">Order #<?= $id ?></span>
            <span class="ticket-date"><?= e(day($order['Order_Date'], 'D, M j, Y')) ?></span>
        </header>
        <?= stamp($order['Order_Status']) ?>

        <table class="dish-table">
            <thead>
            <tr><th scope="col">Qty</th><th scope="col">Dish</th><th scope="col" class="num">Price</th><th scope="col" class="num">Amount</th>
                <?php if ($staff && $canChangeDishes): ?><th scope="col"><span class="sr-only">Change</span></th><?php endif; ?></tr>
            </thead>
            <tbody>
            <?php foreach ($lines as $line): ?>
                <tr>
                    <td class="qty"><?= (int) $line['Quantity'] ?>×</td>
                    <td><?= e($line['Item_Name']) ?>
                        <?php if ((float) $line['Price_At_Order'] !== (float) $line['Unit_Price']): ?>
                            <small class="price-note">menu price now <?= e(peso($line['Unit_Price'])) ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="num"><?= e(peso($line['Price_At_Order'])) ?></td>
                    <td class="num"><?= e(peso($line['Quantity'] * $line['Price_At_Order'])) ?></td>
                    <?php if ($staff && $canChangeDishes): ?>
                        <td class="row-tools">
                            <?= pad_button('pad-line', 'Change', 'Change dish', ['id' => $line['Order_Item_ID'], 'order' => $id,
                                'dish' => $line['Item_ID'], 'qty' => $line['Quantity'], 'price' => $line['Price_At_Order']], 'link-btn') ?>
                            <?= delete_button('delete_line', (int) $line['Order_Item_ID'], 'Remove ' . $line['Item_Name'] . ' from order #' . $id . '?', 'Remove') ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if (!$lines): ?>
                <tr><td colspan="5" class="empty-row">No dishes yet.</td></tr>
            <?php endif; ?>
            </tbody>
            <tfoot>
            <tr><th scope="row" colspan="3">Total</th><td class="num total"><?= e(peso($order['Total_Amount'])) ?></td>
                <?php if ($staff && $canChangeDishes): ?><td></td><?php endif; ?></tr>
            </tfoot>
        </table>

        <?php if ($staff && $canChangeDishes): ?>
            <?= pad_button('pad-line', '+ Add a dish', 'Add a dish', ['order' => $id, 'qty' => 1]) ?>
        <?php elseif ($staff): ?>
            <p class="ticket-note">Dishes are locked because the order is <?= e(strtolower($order['Order_Status'])) ?>.
                Only Pending and Preparing orders can change.</p>
        <?php endif; ?>
    </article>

    <div class="order-side">
        <section class="card">
            <h2 class="card-title">Customer</h2>
            <p class="card-big"><?= e($order['Customer_Name']) ?></p>
            <p><?= e($order['Phone'] ?? 'No phone number') ?></p>
            <p class="muted"><?= e($order['Address_Type']) ?>: <?= e($order['Street']) ?>, <?= e($order['City']) ?> <?= e($order['Zip_Code']) ?></p>
            <?php if ($staff): ?>
                <div class="card-tools">
                    <?= pad_button('pad-order', 'Edit order', 'Edit order', ['id' => $id, 'customer' => $order['Customer_ID'],
                        'address' => $order['Address_ID'], 'date' => $order['Order_Date'], 'status' => $order['Order_Status']], 'btn btn-plain btn-small') ?>
                    <?php if ($deleteBlocker === null): ?>
                        <?= delete_button('delete_order', $id, 'Delete order #' . $id . '? It has no dishes, payments or delivery.', 'Delete order') ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2 class="card-title">Payments</h2>
            <p class="money-line"><span>Paid</span><strong><?= e(peso($paid)) ?></strong></p>
            <p class="money-line <?= $balance > 0 ? 'due' : '' ?>"><span>To collect</span><strong><?= e(peso($balance)) ?></strong></p>
            <ul class="mini-list">
                <?php foreach ($payments as $pay): ?>
                    <li>
                        <span><?= e($pay['Payment_Method']) ?> · <?= e(peso($pay['Amount'])) ?>
                            <small><?= e($pay['Payment_Date'] ? day($pay['Payment_Date'], 'M j') : 'not yet paid') ?></small></span>
                        <?= stamp($pay['Payment_Status']) ?>
                        <?php if ($staff): ?>
                            <span class="row-tools">
                                <?= pad_button('pad-payment', 'Edit', 'Edit payment', ['id' => $pay['Payment_ID'], 'order' => $id,
                                    'method' => $pay['Payment_Method'], 'status' => $pay['Payment_Status'],
                                    'amount' => $pay['Amount'], 'date' => $pay['Payment_Date']], 'link-btn') ?>
                                <?= delete_button('delete_payment', (int) $pay['Payment_ID'], 'Delete this ' . peso($pay['Amount']) . ' payment?') ?>
                            </span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($staff && $leftToPay > 0): ?>
                <?= pad_button('pad-payment', '+ Record payment', 'Record a payment', ['order' => $id, 'amount' => number_format($leftToPay, 2, '.', ''),
                    'status' => 'Paid', 'method' => 'Cash', 'date' => date('Y-m-d')], 'btn btn-small') ?>
            <?php elseif ($staff && $balance > 0): ?>
                <p class="muted">A pending payment covers the rest. Use <b>Edit</b> to mark it Paid when the money comes in.</p>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2 class="card-title">Delivery</h2>
            <?php if ($delivery): ?>
                <?php $steps = ['Preparing', 'Out for delivery', 'Delivered']; $at = array_search($delivery['Shipment_Status'], $steps, true); ?>
                <ol class="route">
                    <?php foreach ($steps as $n => $step): ?>
                        <li class="<?= $at !== false && $n <= $at ? 'done' : '' ?>"><?= e($step) ?></li>
                    <?php endforeach; ?>
                </ol>
                <?php if ($delivery['Shipment_Status'] === 'Returned'): ?><p><?= stamp('Returned') ?></p><?php endif; ?>
                <p>Tracking: <strong><?= e($delivery['Tracking_No'] ?? '—') ?></strong></p>
                <p class="muted">Left: <?= e(day($delivery['Ship_Date']) ?: '—') ?> · Delivered: <?= e(day($delivery['Delivery_Date']) ?: '—') ?></p>
                <?php if ($staff): ?>
                    <div class="card-tools">
                        <?= pad_button('pad-delivery', 'Update delivery', 'Edit delivery', ['id' => $delivery['Shipment_ID'], 'order' => $id,
                            'status' => $delivery['Shipment_Status'], 'tracking' => $delivery['Tracking_No'],
                            'ship_date' => $delivery['Ship_Date'], 'delivered_date' => $delivery['Delivery_Date']], 'btn btn-plain btn-small') ?>
                        <?= delete_button('delete_delivery', (int) $delivery['Shipment_ID'], 'Delete the delivery record of order #' . $id . '?') ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted"><?= $cancelled ? 'Cancelled orders are not delivered.' : 'Not sent out yet.' ?></p>
                <?php if ($staff && !$cancelled): ?>
                    <?= pad_button('pad-delivery', '+ Send out', 'Send out a delivery', ['order' => $id, 'status' => 'Preparing'], 'btn btn-small') ?>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php
if ($staff) {
    pad_order($failed);
    pad_line($failed, $id);
    pad_payment($failed, $id);
    pad_delivery($failed, $id);
}
require LOMI_ROOT . '/parts/bottom.php';
