<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
/*
 * ticket.php – an order drawn as a paper kitchen ticket (used on the Kitchen and Orders pages).
 */

/**
 * Orders with their customer, amount paid and dishes.
 * $where is SQL written in the page code (never from the visitor); $args are its ? values.
 */
function tickets(string $where = '1 = 1', array $args = []): array
{
    $orders = rows("SELECT o.Order_ID, o.Order_Date, o.Order_Status, o.Total_Amount, c.Customer_Name, a.City,
                (SELECT COALESCE(SUM(p.Amount), 0) FROM PAYMENT p WHERE p.Order_ID = o.Order_ID AND p.Payment_Status = 'Paid') AS Paid
            FROM FOOD_ORDER o
            JOIN CUSTOMER c ON c.Customer_ID = o.Customer_ID
            JOIN ADDRESS a ON a.Address_ID = o.Address_ID
            WHERE $where
            ORDER BY o.Order_Date DESC, o.Order_ID DESC", $args);
    if (!$orders) {
        return [];
    }
    $byId = [];
    foreach ($orders as $order) {
        $order['lines'] = [];
        $byId[$order['Order_ID']] = $order;
    }
    $marks = implode(',', array_fill(0, count($byId), '?'));
    foreach (rows("SELECT oi.Order_ID, oi.Quantity, m.Item_Name FROM ORDER_ITEM oi
                   JOIN MENU_ITEM m ON m.Item_ID = oi.Item_ID
                   WHERE oi.Order_ID IN ($marks) ORDER BY oi.Order_Item_ID", array_keys($byId)) as $line) {
        $byId[$line['Order_ID']]['lines'][] = $line;
    }
    return array_values($byId);
}

/** Print one ticket. The whole ticket links to the order page. */
function ticket(array $o, int $maxLines = 4): void
{
    $balance = $o['Order_Status'] === 'Cancelled' ? 0 : (float) $o['Total_Amount'] - (float) $o['Paid'];
    $search = strtolower('#' . $o['Order_ID'] . ' ' . $o['Customer_Name'] . ' ' . $o['City'] . ' ' . $o['Order_Status']
        . ' ' . implode(' ', array_column($o['lines'], 'Item_Name')));
    ?>
    <a class="ticket" href="<?= e(link_to('order', ['id' => $o['Order_ID']])) ?>" data-search="<?= e($search) ?>">
        <span class="ticket-head">
            <span class="ticket-no">#<?= (int) $o['Order_ID'] ?></span>
            <span class="ticket-date"><?= e(day($o['Order_Date'], 'M j')) ?></span>
        </span>
        <span class="ticket-who"><?= e($o['Customer_Name']) ?> <small><?= e($o['City']) ?></small></span>
        <span class="ticket-lines">
            <?php foreach (array_slice($o['lines'], 0, $maxLines) as $line): ?>
                <span><b><?= (int) $line['Quantity'] ?>×</b> <?= e($line['Item_Name']) ?></span>
            <?php endforeach; ?>
            <?php if (count($o['lines']) > $maxLines): ?>
                <span class="more">+ <?= count($o['lines']) - $maxLines ?> more</span>
            <?php elseif (!$o['lines']): ?>
                <span class="more">No dishes yet</span>
            <?php endif; ?>
        </span>
        <span class="ticket-total">
            <span>Total</span><strong><?= e(peso($o['Total_Amount'])) ?></strong>
        </span>
        <span class="ticket-foot">
            <span class="ticket-pay"><?= $balance > 0 ? 'To collect: ' . e(peso($balance)) : ($o['Order_Status'] === 'Cancelled' ? 'No charge' : 'Fully paid') ?></span>
            <?= stamp($o['Order_Status']) ?>
        </span>
    </a>
    <?php
}
