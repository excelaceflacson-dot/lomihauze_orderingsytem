<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
/*
 * Customers: one index card per customer (CUSTOMER) with their delivery addresses (ADDRESS).
 */
$failed = handle_post();

$customers = rows('SELECT c.Customer_ID, c.Customer_Name, c.Phone,
        (SELECT COUNT(*) FROM FOOD_ORDER o WHERE o.Customer_ID = c.Customer_ID) AS orders,
        (SELECT COALESCE(SUM(o.Total_Amount), 0) FROM FOOD_ORDER o
         WHERE o.Customer_ID = c.Customer_ID AND o.Order_Status <> \'Cancelled\') AS spent,
        (SELECT MAX(o.Order_Date) FROM FOOD_ORDER o WHERE o.Customer_ID = c.Customer_ID) AS last_order
    FROM CUSTOMER c ORDER BY c.Customer_Name');
$addresses = [];
foreach (rows('SELECT a.*, (SELECT COUNT(*) FROM FOOD_ORDER o WHERE o.Address_ID = a.Address_ID) AS used
               FROM ADDRESS a ORDER BY a.Address_ID') as $address) {
    $addresses[$address['Customer_ID']][] = $address;
}
$staff = is_staff();

$title = 'Customers';
$tab = 'customers';
require LOMI_ROOT . '/parts/top.php';
?>

<div class="page-title">
    <div>
        <h1>Customers</h1>
        <p class="lede"><?= e(count_of(count($customers), 'suki', 'suki')) ?> (regulars) and where we deliver to.</p>
    </div>
    <?php if ($staff): ?>
        <?= pad_button('pad-customer', '+ New customer', 'New customer', ['type' => 'Home']) ?>
    <?php endif; ?>
</div>

<div class="toolbar">
    <label class="search">
        <span class="sr-only">Search customers</span>
        <input type="search" placeholder="Search name, phone or city" data-search-in="#customer-cards">
    </label>
</div>

<section class="index-cards" id="customer-cards">
    <?php foreach ($customers as $c): ?>
        <?php $list = $addresses[$c['Customer_ID']] ?? []; ?>
        <article class="index-card" data-search="<?= e(strtolower($c['Customer_Name'] . ' ' . $c['Phone'] . ' ' . implode(' ', array_column($list, 'City')))) ?>">
            <header>
                <h2><?= e($c['Customer_Name']) ?></h2>
                <p><?= e($c['Phone'] ?? 'No phone number') ?></p>
            </header>
            <div class="index-lines">
            <p class="card-stats">
                <span><b><?= (int) $c['orders'] ?></b> <?= (int) $c['orders'] === 1 ? 'order' : 'orders' ?></span>
                <span><b><?= e(peso($c['spent'])) ?></b> spent</span>
                <span>Last: <b><?= e(day($c['last_order'], 'M j') ?: '—') ?></b></span>
            </p>
            <ul class="address-list">
                <?php foreach ($list as $a): ?>
                    <li>
                        <span class="address-type"><?= e($a['Address_Type']) ?></span>
                        <span><?= e($a['Street']) ?>, <?= e($a['City']) ?> <?= e($a['Zip_Code']) ?></span>
                        <?php if ($staff): ?>
                            <span class="row-tools">
                                <?= pad_button('pad-address', 'Edit', 'Edit address', ['id' => $a['Address_ID'], 'customer' => $c['Customer_ID'],
                                    'type' => $a['Address_Type'], 'street' => $a['Street'], 'city' => $a['City'], 'zip' => $a['Zip_Code']], 'link-btn') ?>
                                <?php if ((int) $a['used'] === 0): ?>
                                    <?= delete_button('delete_address', (int) $a['Address_ID'], 'Delete the address ' . $a['Street'] . '?') ?>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            </div>
            <?php if ($staff): ?>
                <footer class="card-tools">
                    <?= pad_button('pad-address', '+ Address', 'Add an address', ['customer' => $c['Customer_ID'], 'type' => 'Home'], 'btn btn-plain btn-small') ?>
                    <?= pad_button('pad-customer', 'Edit', 'Edit customer', ['id' => $c['Customer_ID'], 'name' => $c['Customer_Name'], 'phone' => $c['Phone']], 'btn btn-plain btn-small') ?>
                    <?php if ((int) $c['orders'] === 0): ?>
                        <?= delete_button('delete_customer', (int) $c['Customer_ID'], 'Delete ' . $c['Customer_Name'] . ' and their addresses?') ?>
                    <?php endif; ?>
                </footer>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</section>
<p class="empty-note" data-empty-for="#customer-cards"<?= $customers ? ' hidden' : '' ?>>No customers found.</p>

<?php
if ($staff) {
    pad_customer($failed);
    pad_address($failed);
}
require LOMI_ROOT . '/parts/bottom.php';
