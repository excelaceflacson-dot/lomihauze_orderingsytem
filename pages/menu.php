<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
/*
 * Menu: the chalkboard with every category (CATEGORY) and dish (MENU_ITEM) and today's prices.
 */
$failed = handle_post();

$categories = rows('SELECT k.Category_ID, k.Category_Name FROM CATEGORY k ORDER BY k.Category_ID');
$dishes = rows("SELECT m.Item_ID, m.Category_ID, m.Item_Name, m.Unit_Price,
        (SELECT COALESCE(SUM(oi.Quantity), 0) FROM ORDER_ITEM oi JOIN FOOD_ORDER o ON o.Order_ID = oi.Order_ID
         WHERE oi.Item_ID = m.Item_ID AND o.Order_Status <> 'Cancelled') AS served,
        (SELECT COUNT(*) FROM ORDER_ITEM oi WHERE oi.Item_ID = m.Item_ID) AS used
    FROM MENU_ITEM m ORDER BY m.Item_Name");
$byCategory = [];
foreach ($dishes as $dish) {
    $byCategory[$dish['Category_ID']][] = $dish;
}
$staff = is_staff();

$title = 'Menu';
$tab = 'menu';
require LOMI_ROOT . '/parts/top.php';
?>

<div class="page-title">
    <div>
        <h1>Menu</h1>
        <p class="lede"><?= e(count_of(count($dishes), 'dish', 'dishes')) ?> in <?= e(count_of(count($categories), 'category', 'categories')) ?>.
            Prices here are today's prices; past orders keep the price they were sold at.</p>
    </div>
    <?php if ($staff): ?>
        <div class="title-buttons">
            <?= pad_button('pad-category', '+ Category', 'New menu category', [], 'btn btn-plain') ?>
            <?= pad_button('pad-dish', '+ Dish', 'Add a dish to the menu') ?>
        </div>
    <?php endif; ?>
</div>

<section class="chalkboard menu-board">
    <h2 class="menu-board-title">Lomi House <span>Menu</span></h2>
    <div class="menu-columns">
        <?php foreach ($categories as $category): ?>
            <?php $list = $byCategory[$category['Category_ID']] ?? []; ?>
            <section class="menu-section">
                <h3 class="menu-heading">
                    <?= e($category['Category_Name']) ?>
                    <?php if ($staff): ?>
                        <span class="chalk-tools">
                            <?= pad_button('pad-category', 'rename', 'Rename category', ['id' => $category['Category_ID'], 'name' => $category['Category_Name']], 'chalk-btn') ?>
                            <?php if (!$list): ?>
                                <?= delete_button('delete_category', (int) $category['Category_ID'], 'Delete the category ' . $category['Category_Name'] . '?', 'delete') ?>
                            <?php endif; ?>
                        </span>
                    <?php endif; ?>
                </h3>
                <ul class="menu-list">
                    <?php foreach ($list as $dish): ?>
                        <li>
                            <span class="menu-dish"><?= e($dish['Item_Name']) ?>
                                <small><?= (int) $dish['served'] ?> served</small></span>
                            <span class="menu-dots" aria-hidden="true"></span>
                            <span class="menu-price"><?= e(peso($dish['Unit_Price'])) ?></span>
                            <?php if ($staff): ?>
                                <span class="chalk-tools">
                                    <?= pad_button('pad-dish', 'edit', 'Edit dish', ['id' => $dish['Item_ID'], 'name' => $dish['Item_Name'],
                                        'category' => $dish['Category_ID'], 'price' => $dish['Unit_Price']], 'chalk-btn') ?>
                                    <?php if ((int) $dish['used'] === 0): ?>
                                        <?= delete_button('delete_dish', (int) $dish['Item_ID'], 'Take ' . $dish['Item_Name'] . ' off the menu?', 'delete') ?>
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                    <?php if (!$list): ?>
                        <li class="menu-empty">No dishes yet.</li>
                    <?php endif; ?>
                </ul>
            </section>
        <?php endforeach; ?>
    </div>
    <p class="chalk-foot">Dishes that were already ordered cannot be deleted (ON DELETE RESTRICT), but you can rename them or change the price.</p>
</section>

<?php
if ($staff) {
    pad_dish($failed);
    pad_category($failed);
}
require LOMI_ROOT . '/parts/bottom.php';
