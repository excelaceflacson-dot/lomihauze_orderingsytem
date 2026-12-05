<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
/*
 * Kitchen board (the dashboard): orders still being cooked or delivered,
 * the cash box totals, best sellers and sales by category.
 */
require LOMI_ROOT . '/parts/ticket.php';
$failed = handle_post();

$cash = row("SELECT COUNT(*) AS orders,
        COALESCE(SUM(CASE WHEN Order_Status <> 'Cancelled' THEN Total_Amount END), 0) AS sales,
        COALESCE(SUM(Order_Status = 'Cancelled'), 0) AS cancelled
    FROM FOOD_ORDER");
$collected = (float) value("SELECT COALESCE(SUM(Amount), 0) FROM PAYMENT WHERE Payment_Status = 'Paid'");
$refunded = (float) value("SELECT COALESCE(SUM(Amount), 0) FROM PAYMENT WHERE Payment_Status = 'Refunded'");
$toCollect = (float) $cash['sales'] - $collected;
$bowls = (int) value("SELECT COALESCE(SUM(oi.Quantity), 0) FROM ORDER_ITEM oi
    JOIN FOOD_ORDER o ON o.Order_ID = oi.Order_ID WHERE o.Order_Status <> 'Cancelled'");

// Orders still on the stove or on the road, grouped by status.
$rail = ['Pending' => [], 'Preparing' => [], 'Out for delivery' => []];
foreach (tickets("o.Order_Status IN ('Pending', 'Preparing', 'Out for delivery')") as $order) {
    $rail[$order['Order_Status']][] = $order;
}

$bestSellers = rows("SELECT m.Item_Name, SUM(oi.Quantity) AS servings
    FROM ORDER_ITEM oi
    JOIN MENU_ITEM m ON m.Item_ID = oi.Item_ID
    JOIN FOOD_ORDER o ON o.Order_ID = oi.Order_ID
    WHERE o.Order_Status <> 'Cancelled'
    GROUP BY m.Item_ID, m.Item_Name
    ORDER BY servings DESC, m.Item_Name
    LIMIT 5");
$byCategory = rows("SELECT k.Category_Name,
        COALESCE(SUM(CASE WHEN o.Order_Status <> 'Cancelled' THEN oi.Quantity * oi.Price_At_Order END), 0) AS sales
    FROM CATEGORY k
    LEFT JOIN MENU_ITEM m ON m.Category_ID = k.Category_ID
    LEFT JOIN ORDER_ITEM oi ON oi.Item_ID = m.Item_ID
    LEFT JOIN FOOD_ORDER o ON o.Order_ID = oi.Order_ID
    GROUP BY k.Category_ID, k.Category_Name
    ORDER BY sales DESC");

$title = 'Kitchen board';
$tab = 'kitchen';
require LOMI_ROOT . '/parts/top.php';
$onStove = count($rail['Pending']) + count($rail['Preparing']);
?>

<section class="chalkboard hero">
    <div class="hero-text">
        <p class="chalk-kicker">Kitchen board · <?= e(date('l, M j')) ?></p>
        <h1 class="chalk-title">What's cooking?</h1>
        <p class="chalk-line">
            <?= e(count_of($onStove, 'order')) ?> on the stove ·
            <?= e(count_of(count($rail['Out for delivery']), 'order')) ?> on the road
        </p>
        <div class="hero-buttons">
            <?php if (is_staff()): ?>
                <?= pad_button('pad-order', '+ New order', 'New order', ['date' => date('Y-m-d'), 'status' => 'Pending'], 'btn btn-yellow') ?>
            <?php endif; ?>
            <a class="btn btn-chalk" href="<?= e(link_to('menu')) ?>">See the menu</a>
        </div>
    </div>
    <img class="hero-bowl" src="<?= e(asset('bowl.svg')) ?>" alt="" width="190" height="174">
</section>

<?php if (!is_staff()): ?>
    <aside class="sticky-note">
        <strong>Hello, guest!</strong>
        This is a student project for <em>Fundamentals of Database Systems</em>: a lomi house that records customers,
        addresses, the menu, orders, payments and deliveries in eight MySQL tables. You are looking at sample records.
        Staff sign in to take orders.
    </aside>
<?php endif; ?>

<div class="kitchen-grid">
    <section class="rail" aria-label="Orders in progress">
        <?php foreach ($rail as $status => $orders): ?>
            <div class="rail-column">
                <h2 class="rail-title"><?= e($status) ?> <span><?= count($orders) ?></span></h2>
                <?php foreach ($orders as $order): ?>
                    <?php ticket($order, 3); ?>
                <?php endforeach; ?>
                <?php if (!$orders): ?>
                    <p class="rail-empty">Nothing here.</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </section>

    <aside class="receipt" aria-label="Cash box">
        <p class="receipt-head">LOMI HOUSE<br>Kaha (cash box)</p>
        <p class="receipt-row"><span>Orders</span><span><?= (int) $cash['orders'] ?></span></p>
        <p class="receipt-row"><span>Bowls &amp; plates served</span><span><?= $bowls ?></span></p>
        <p class="receipt-rule"></p>
        <p class="receipt-row big"><span>Sales</span><span><?= e(peso($cash['sales'])) ?></span></p>
        <p class="receipt-row"><span>Collected</span><span><?= e(peso($collected)) ?></span></p>
        <p class="receipt-row due"><span>To collect</span><span><?= e(peso($toCollect)) ?></span></p>
        <p class="receipt-rule"></p>
        <p class="receipt-row small"><span>Cancelled orders</span><span><?= (int) $cash['cancelled'] ?></span></p>
        <p class="receipt-row small"><span>Refunded</span><span><?= e(peso($refunded)) ?></span></p>
        <p class="receipt-foot">Sales leave out cancelled orders.<br>Salamat po!</p>
    </aside>
</div>

<div class="two-up">
    <section class="chalkboard">
        <h2 class="chalk-heading">Best sellers</h2>
        <?php $most = max(array_merge([1], array_map('intval', array_column($bestSellers, 'servings')))); ?>
        <ol class="chalk-list">
            <?php foreach ($bestSellers as $dish): ?>
                <li>
                    <span class="chalk-name"><?= e($dish['Item_Name']) ?></span>
                    <span class="chalk-bar" style="--share: <?= round($dish['servings'] / $most, 3) ?>" aria-hidden="true"></span>
                    <span class="chalk-count"><?= (int) $dish['servings'] ?> served</span>
                </li>
            <?php endforeach; ?>
        </ol>
        <?php if (!$bestSellers): ?><p class="chalk-line">No dishes served yet.</p><?php endif; ?>
    </section>

    <section class="paper">
        <h2 class="paper-heading">Sales by category</h2>
        <?php $top = max(array_merge([1], array_map('floatval', array_column($byCategory, 'sales')))); ?>
        <ul class="bars">
            <?php foreach ($byCategory as $category): ?>
                <li>
                    <span class="bar-label"><?= e($category['Category_Name']) ?></span>
                    <span class="bar-track"><span class="bar-fill" style="--share: <?= round($category['sales'] / $top, 3) ?>"></span></span>
                    <span class="bar-value"><?= e(peso($category['sales'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="paper-note">Quantity × price at order, cancelled orders left out.</p>
    </section>
</div>

<?php
if (is_staff()) {
    pad_order($failed);
}
require LOMI_ROOT . '/parts/bottom.php';
