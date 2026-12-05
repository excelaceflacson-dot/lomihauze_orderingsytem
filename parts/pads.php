<?php
defined('LOMI_ROOT') || exit; // only runs when opened through index.php
/*
 * pads.php – the pop-up forms, drawn like a waiter's order pad.
 *
 * How a pop-up works:
 *  1. A button has data-pad="pad-dish" and data-fill='{"name": "...", ...}'.
 *  2. static/lomi.js copies data-fill into the form and opens the <dialog>.
 *  3. The form is sent to the same page; lib/actions.php checks and saves it.
 *  4. If something is wrong, the page is shown again with this pop-up already open
 *     ($failed holds the typed values and the messages).
 */

/** A button that opens a pop-up. $fill holds the values to put in the form. */
function pad_button(string $pad, string $label, string $title, array $fill = [], string $class = 'btn'): string
{
    return '<button type="button" class="' . e($class) . '" data-pad="' . e($pad) . '" data-title="' . e($title) . '"'
        . ' data-fill="' . e(json_encode($fill, JSON_UNESCAPED_UNICODE)) . '">' . e($label) . '</button>';
}

/** A small Delete button. static/lomi.js asks "Are you sure?" in a pop-up before sending it. */
function delete_button(string $do, int $id, string $question, string $label = 'Delete'): string
{
    return '<form method="post" class="inline-form" data-confirm="' . e($question) . '">' . token_field()
        . '<input type="hidden" name="do" value="' . e($do) . '"><input type="hidden" name="id" value="' . $id . '">'
        . '<button type="submit" class="link-btn danger">' . e($label) . '</button></form>';
}

/** The values and messages for one pop-up, when it was sent and needs fixing. */
function pad_state(?array $failed, string $pad): array
{
    if ($failed && $failed['dialog'] === $pad) {
        return [true, $failed['values'], $failed['problems']];
    }
    return [false, [], []];
}

function pad_start(string $pad, array $titles, string $do, ?array $failed): array
{
    [$open, $v, $p] = pad_state($failed, $pad);
    $title = !empty($v['id']) ? $titles[1] : $titles[0];
    echo '<dialog class="pad" id="' . e($pad) . '" aria-labelledby="' . e($pad) . '-title"' . ($open ? ' data-autoopen' : '') . '>';
    echo '<form method="post" class="pad-sheet">' . token_field();
    echo '<input type="hidden" name="do" value="' . e($do) . '">';
    echo '<input type="hidden" name="id" value="' . e($v['id'] ?? '') . '">';
    echo '<button type="button" class="pad-close" data-close aria-label="Close">×</button>';
    echo '<p class="pad-kicker">Lomi House · order pad</p>';
    echo '<h2 class="pad-title" id="' . e($pad) . '-title">' . e($title) . '</h2>';
    echo '<div class="pad-lines">';
    return [$v, $p];
}

function pad_end(string $button): void
{
    echo '</div><div class="pad-buttons">';
    echo '<button class="btn" type="submit">' . e($button) . '</button>';
    echo '<button class="btn btn-plain" type="button" data-close>Cancel</button>';
    echo '</div></form></dialog>';
}

function hidden(string $name, $value): void
{
    echo '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
}

// ---------------------------------------------------------------------------

function order_choices(): array
{
    $choices = [];
    foreach (rows('SELECT o.Order_ID, o.Order_Status, o.Total_Amount, c.Customer_Name
                   FROM FOOD_ORDER o JOIN CUSTOMER c ON c.Customer_ID = o.Customer_ID ORDER BY o.Order_ID DESC') as $o) {
        $choices[$o['Order_ID']] = '#' . $o['Order_ID'] . ' · ' . $o['Customer_Name'] . ' · ' . peso($o['Total_Amount']) . ' · ' . $o['Order_Status'];
    }
    return $choices;
}

function pad_order(?array $failed): void
{
    [$v, $p] = pad_start('pad-order', ['New order', 'Edit order'], 'save_order', $failed);
    $customers = [];
    foreach (rows('SELECT Customer_ID, Customer_Name FROM CUSTOMER ORDER BY Customer_Name') as $c) {
        $customers[$c['Customer_ID']] = $c['Customer_Name'];
    }
    $addresses = [];
    foreach (rows('SELECT Address_ID, Customer_ID, Address_Type, Street, City FROM ADDRESS ORDER BY Customer_ID, Address_ID') as $a) {
        $addresses[$a['Address_ID']] = ['text' => $a['Address_Type'] . ': ' . $a['Street'] . ', ' . $a['City'],
            'data' => ['customer' => $a['Customer_ID']]];
    }
    dropdown('customer', 'Customer', $customers, $v['customer'] ?? '', $p['customer'] ?? null, ['required' => true]);
    dropdown('address', 'Deliver to', $addresses, $v['address'] ?? '', $p['address'] ?? null,
        ['required' => true, 'hint' => 'Only the chosen customer\'s addresses are listed.']);
    box('date', 'Order date', $v['date'] ?? '', $p['date'] ?? null, ['type' => 'date', 'required' => true]);
    dropdown('status', 'Status', same(ORDER_STATUSES), $v['status'] ?? '', $p['status'] ?? null, ['required' => true]);
    pad_end('Save order');
}

function pad_line(?array $failed, int $orderId): void
{
    [$v, $p] = pad_start('pad-line', ['Add a dish', 'Change dish'], 'save_line', $failed);
    hidden('order', $orderId);
    $menu = [];
    foreach (rows('SELECT m.Item_ID, m.Item_Name, m.Unit_Price, k.Category_Name FROM MENU_ITEM m
                   JOIN CATEGORY k ON k.Category_ID = m.Category_ID ORDER BY k.Category_ID, m.Item_Name') as $m) {
        $menu[$m['Category_Name']][$m['Item_ID']] = ['text' => $m['Item_Name'] . ' — ' . peso($m['Unit_Price']),
            'data' => ['price' => $m['Unit_Price']]];
    }
    dropdown('dish', 'Dish', $menu, $v['dish'] ?? '', $p['dish'] ?? null, ['required' => true, 'groups' => true, 'wide' => true]);
    box('qty', 'Quantity', $v['qty'] ?? '', $p['qty'] ?? null, ['type' => 'number', 'min' => 1, 'step' => 1, 'required' => true]);
    box('price', 'Price at order (₱)', $v['price'] ?? '', $p['price'] ?? null,
        ['inputmode' => 'decimal', 'placeholder' => 'Menu price', 'hint' => 'Leave empty to use today\'s menu price.']);
    pad_end('Save dish');
}

function pad_payment(?array $failed, ?int $fixedOrder = null): void
{
    [$v, $p] = pad_start('pad-payment', ['Record a payment', 'Edit payment'], 'save_payment', $failed);
    if ($fixedOrder !== null) {
        hidden('order', $fixedOrder);
    } else {
        dropdown('order', 'Order', order_choices(), $v['order'] ?? '', $p['order'] ?? null, ['required' => true, 'wide' => true]);
    }
    dropdown('method', 'Method', same(PAY_METHODS), $v['method'] ?? '', $p['method'] ?? null, ['required' => true]);
    dropdown('status', 'Status', same(PAY_STATUSES), $v['status'] ?? '', $p['status'] ?? null, ['required' => true]);
    box('amount', 'Amount (₱)', $v['amount'] ?? '', $p['amount'] ?? null, ['inputmode' => 'decimal', 'required' => true]);
    box('date', 'Payment date', $v['date'] ?? '', $p['date'] ?? null, ['type' => 'date', 'hint' => 'Needed for Paid and Refunded.']);
    pad_end('Save payment');
}

function pad_delivery(?array $failed, ?int $fixedOrder = null): void
{
    [$v, $p] = pad_start('pad-delivery', ['Send out a delivery', 'Edit delivery'], 'save_delivery', $failed);
    if ($fixedOrder !== null) {
        hidden('order', $fixedOrder);
    } else {
        dropdown('order', 'Order', order_choices(), $v['order'] ?? '', $p['order'] ?? null, ['required' => true, 'wide' => true]);
    }
    dropdown('status', 'Status', same(DELIVERY_STATUSES), $v['status'] ?? '', $p['status'] ?? null, ['required' => true]);
    box('tracking', 'Tracking no.', $v['tracking'] ?? '', $p['tracking'] ?? null, ['max' => 30, 'placeholder' => 'LH-0009']);
    box('ship_date', 'Left the kitchen', $v['ship_date'] ?? '', $p['ship_date'] ?? null, ['type' => 'date', 'hint' => 'Empty while Preparing.']);
    box('delivered_date', 'Delivered on', $v['delivered_date'] ?? '', $p['delivered_date'] ?? null, ['type' => 'date', 'hint' => 'Only when Delivered.']);
    pad_end('Save delivery');
}

function address_fields(array $v, array $p): void
{
    dropdown('type', 'Address type', same(ADDRESS_TYPES), $v['type'] ?? '', $p['type'] ?? null, ['required' => true]);
    box('zip', 'ZIP code', $v['zip'] ?? '', $p['zip'] ?? null, ['required' => true, 'max' => 4, 'inputmode' => 'numeric', 'placeholder' => '4217']);
    box('street', 'Street', $v['street'] ?? '', $p['street'] ?? null, ['required' => true, 'max' => 120, 'wide' => true, 'placeholder' => '12 Rizal St., Brgy. Poblacion']);
    box('city', 'City', $v['city'] ?? '', $p['city'] ?? null, ['required' => true, 'max' => 80, 'list' => 'city-list', 'wide' => true]);
    echo '<datalist id="city-list">';
    foreach (['Lipa City', 'Batangas City', 'Tanauan City', 'Santo Tomas', 'Malvar'] as $city) {
        echo '<option value="' . e($city) . '">';
    }
    echo '</datalist>';
}

function pad_customer(?array $failed): void
{
    [$v, $p] = pad_start('pad-customer', ['New customer', 'Edit customer'], 'save_customer', $failed);
    box('name', 'Customer name', $v['name'] ?? '', $p['name'] ?? null, ['required' => true, 'max' => 80, 'wide' => true]);
    box('phone', 'Mobile number', $v['phone'] ?? '', $p['phone'] ?? null, ['max' => 20, 'inputmode' => 'tel', 'placeholder' => '0917 555 0101', 'wide' => true]);
    // Only for a new customer: their first address (an order needs one).
    echo '<fieldset class="pad-group" data-only-new><legend>First delivery address</legend>';
    address_fields($v, $p);
    echo '</fieldset>';
    pad_end('Save customer');
}

function pad_address(?array $failed): void
{
    [$v, $p] = pad_start('pad-address', ['Add an address', 'Edit address'], 'save_address', $failed);
    hidden('customer', $v['customer'] ?? '');
    address_fields($v, $p);
    pad_end('Save address');
}

function pad_dish(?array $failed): void
{
    [$v, $p] = pad_start('pad-dish', ['Add a dish to the menu', 'Edit dish'], 'save_dish', $failed);
    $categories = [];
    foreach (rows('SELECT Category_ID, Category_Name FROM CATEGORY ORDER BY Category_ID') as $k) {
        $categories[$k['Category_ID']] = $k['Category_Name'];
    }
    box('name', 'Dish name', $v['name'] ?? '', $p['name'] ?? null, ['required' => true, 'max' => 80, 'wide' => true]);
    dropdown('category', 'Category', $categories, $v['category'] ?? '', $p['category'] ?? null, ['required' => true]);
    box('price', 'Menu price (₱)', $v['price'] ?? '', $p['price'] ?? null,
        ['required' => true, 'inputmode' => 'decimal', 'hint' => 'Old orders keep the price they were sold at.']);
    pad_end('Save dish');
}

function pad_category(?array $failed): void
{
    [$v, $p] = pad_start('pad-category', ['New menu category', 'Rename category'], 'save_category', $failed);
    box('name', 'Category name', $v['name'] ?? '', $p['name'] ?? null, ['required' => true, 'max' => 80, 'wide' => true]);
    pad_end('Save category');
}
