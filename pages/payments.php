<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
/*
 * Payments: the cash ledger (PAYMENT), newest first, with totals per status.
 */
$failed = handle_post();

$payments = rows('SELECT p.*, c.Customer_Name, o.Order_Status
    FROM PAYMENT p
    JOIN FOOD_ORDER o ON o.Order_ID = p.Order_ID
    JOIN CUSTOMER c ON c.Customer_ID = o.Customer_ID
    ORDER BY COALESCE(p.Payment_Date, o.Order_Date) DESC, p.Payment_ID DESC');
$totals = array_fill_keys(PAY_STATUSES, 0.0);
foreach ($payments as $pay) {
    $totals[$pay['Payment_Status']] += (float) $pay['Amount'];
}
$staff = is_staff();

$title = 'Payments';
$tab = 'payments';
require LOMI_ROOT . '/parts/top.php';
?>

<div class="page-title">
    <div>
        <h1>Payments</h1>
        <p class="lede">Every peso in and out. Only payments marked Paid count as collected.</p>
    </div>
    <?php if ($staff): ?>
        <?= pad_button('pad-payment', '+ Record payment', 'Record a payment', ['status' => 'Paid', 'method' => 'Cash', 'date' => date('Y-m-d')]) ?>
    <?php endif; ?>
</div>

<div class="tally">
    <?php foreach ($totals as $status => $sum): ?>
        <p class="tally-item tally-<?= e(strtolower($status)) ?>"><span><?= e($status) ?></span><strong><?= e(peso($sum)) ?></strong></p>
    <?php endforeach; ?>
</div>

<div class="toolbar">
    <label class="search">
        <span class="sr-only">Search payments</span>
        <input type="search" placeholder="Search name, method or #" data-search-in="#payment-rows">
    </label>
</div>

<section class="ledger">
    <table>
        <thead>
        <tr>
            <th scope="col">Date</th><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Method</th>
            <th scope="col">Status</th><th scope="col" class="num">Amount</th>
            <?php if ($staff): ?><th scope="col"><span class="sr-only">Change</span></th><?php endif; ?>
        </tr>
        </thead>
        <tbody id="payment-rows">
        <?php foreach ($payments as $pay): ?>
            <tr data-search="<?= e(strtolower('#' . $pay['Order_ID'] . ' ' . $pay['Customer_Name'] . ' ' . $pay['Payment_Method'] . ' ' . $pay['Payment_Status'])) ?>">
                <td><?= e(day($pay['Payment_Date']) ?: '—') ?></td>
                <td><a class="order-link" href="<?= e(link_to('order', ['id' => $pay['Order_ID']])) ?>">#<?= (int) $pay['Order_ID'] ?></a></td>
                <td><?= e($pay['Customer_Name']) ?></td>
                <td><?= e($pay['Payment_Method']) ?></td>
                <td><?= stamp($pay['Payment_Status']) ?></td>
                <td class="num"><?= e(peso($pay['Amount'])) ?></td>
                <?php if ($staff): ?>
                    <td class="row-tools">
                        <?= pad_button('pad-payment', 'Edit', 'Edit payment', ['id' => $pay['Payment_ID'], 'order' => $pay['Order_ID'],
                            'method' => $pay['Payment_Method'], 'status' => $pay['Payment_Status'], 'amount' => $pay['Amount'],
                            'date' => $pay['Payment_Date']], 'link-btn') ?>
                        <?= delete_button('delete_payment', (int) $pay['Payment_ID'], 'Delete this ' . peso($pay['Amount']) . ' payment for order #' . $pay['Order_ID'] . '?') ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="empty-note" data-empty-for="#payment-rows"<?= $payments ? ' hidden' : '' ?>>No payments found.</p>
</section>

<?php
if ($staff) {
    pad_payment($failed);
}
require LOMI_ROOT . '/parts/bottom.php';
