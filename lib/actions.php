<?php
declare(strict_types=1);
defined('LOMI_ROOT') || exit; // only runs when opened through index.php

/*
 * actions.php – what happens when a pop-up form is sent.
 * Every form has a hidden "do" field naming its action, e.g. do=save_dish.
 * Each action returns null when it worked (the page then reloads with a message),
 * or the form's values and problems so the same pop-up opens again with the messages.
 */

/** Called at the top of every page. Does nothing for normal page views (GET). */
function handle_post(): ?array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return null;
    }
    staff_only();
    if (!token_is_valid()) {
        http_response_code(400);
        exit('This form has expired. Go back, reload the page and try again.');
    }
    $actions = [
        'save_order' => 'save_order', 'delete_order' => 'delete_order',
        'save_line' => 'save_line', 'delete_line' => 'delete_line',
        'save_payment' => 'save_payment', 'delete_payment' => 'delete_payment',
        'save_delivery' => 'save_delivery', 'delete_delivery' => 'delete_delivery',
        'save_customer' => 'save_customer', 'delete_customer' => 'delete_customer',
        'save_address' => 'save_address', 'delete_address' => 'delete_address',
        'save_dish' => 'save_dish', 'delete_dish' => 'delete_dish',
        'save_category' => 'save_category', 'delete_category' => 'delete_category',
    ];
    $do = posted('do');
    if (!isset($actions[$do])) {
        http_response_code(400);
        exit('Unknown action.');
    }
    $failed = $actions[$do]();
    if ($failed === null) {
        go_back();
    }
    return $failed;
}

/** What a failed form returns: which pop-up to reopen, with the typed values and the messages. */
function reopen(string $dialog, array $problems): array
{
    note('bad', 'Please check the highlighted fields.');
    return ['dialog' => $dialog, 'values' => $_POST, 'problems' => $problems];
}

/** Delete one row, unless a rule says no. Shows the reason as a message. */
function delete_with_check(string $sql, int $id, ?string $blocker, string $done): ?array
{
    if ($blocker !== null) {
        note('bad', $blocker);
        return null;
    }
    run($sql, [$id]);
    note('ok', $done);
    return null;
}

// --- orders ---------------------------------------------------------------

function save_order(): ?array
{
    $id = editing_id();
    [$v, $problems] = read_order($id);
    if ($problems) {
        return reopen('pad-order', $problems);
    }
    if ($id === null) {
        run('INSERT INTO FOOD_ORDER (Customer_ID, Address_ID, Order_Date, Order_Status, Total_Amount) VALUES (?, ?, ?, ?, 0)',
            [$v['customer'], $v['address'], $v['date'], $v['status']]);
        $id = (int) db()->lastInsertId();
        note('ok', 'Order #' . $id . ' started. Add the dishes next.');
        go('order', ['id' => $id]);
    }
    run('UPDATE FOOD_ORDER SET Customer_ID = ?, Address_ID = ?, Order_Date = ?, Order_Status = ? WHERE Order_ID = ?',
        [$v['customer'], $v['address'], $v['date'], $v['status'], $id]);
    note('ok', 'Order #' . $id . ' updated.');
    return null;
}

function delete_order(): ?array
{
    $id = editing_id() ?? 0;
    $blocker = order_delete_blocker($id);
    if ($blocker === null) {
        run('DELETE FROM FOOD_ORDER WHERE Order_ID = ?', [$id]);
        note('ok', 'Order #' . $id . ' was deleted.');
        go('orders');
    }
    note('bad', $blocker);
    return null;
}

// --- dishes in an order -----------------------------------------------------

function save_line(): ?array
{
    $id = editing_id();
    [$v, $problems] = read_line($id);
    if ($problems) {
        return reopen('pad-line', $problems);
    }
    // The dish line and the new order total are saved together.
    all_or_nothing(function () use ($id, $v) {
        if ($id === null) {
            run('INSERT INTO ORDER_ITEM (Order_ID, Item_ID, Quantity, Price_At_Order) VALUES (?, ?, ?, ?)',
                [$v['order'], $v['dish'], $v['qty'], $v['price']]);
        } else {
            run('UPDATE ORDER_ITEM SET Item_ID = ?, Quantity = ?, Price_At_Order = ? WHERE Order_Item_ID = ?',
                [$v['dish'], $v['qty'], $v['price'], $id]);
        }
        recount_order($v['order']);
    });
    $dish = value('SELECT Item_Name FROM MENU_ITEM WHERE Item_ID = ?', [$v['dish']]);
    note('ok', $v['qty'] . ' × ' . $dish . ($id === null ? ' added to' : ' updated in') . ' order #' . $v['order'] . '.');
    return null;
}

function delete_line(): ?array
{
    $id = editing_id() ?? 0;
    $line = row('SELECT oi.*, m.Item_Name FROM ORDER_ITEM oi JOIN MENU_ITEM m ON m.Item_ID = oi.Item_ID WHERE Order_Item_ID = ?', [$id]);
    if (!$line) {
        note('bad', 'That dish was already removed.');
        return null;
    }
    $blocker = line_delete_blocker($line);
    if ($blocker !== null) {
        note('bad', $blocker);
        return null;
    }
    all_or_nothing(function () use ($line) {
        run('DELETE FROM ORDER_ITEM WHERE Order_Item_ID = ?', [$line['Order_Item_ID']]);
        recount_order((int) $line['Order_ID']);
    });
    note('ok', $line['Item_Name'] . ' was removed from order #' . $line['Order_ID'] . '.');
    return null;
}

// --- payments -------------------------------------------------------------

function save_payment(): ?array
{
    $id = editing_id();
    [$v, $problems] = read_payment($id);
    if ($problems) {
        return reopen('pad-payment', $problems);
    }
    $values = [$v['order'], $v['method'], $v['date'], $v['amount'], $v['status']];
    if ($id === null) {
        run('INSERT INTO PAYMENT (Order_ID, Payment_Method, Payment_Date, Amount, Payment_Status) VALUES (?, ?, ?, ?, ?)', $values);
    } else {
        run('UPDATE PAYMENT SET Order_ID = ?, Payment_Method = ?, Payment_Date = ?, Amount = ?, Payment_Status = ? WHERE Payment_ID = ?',
            array_merge($values, [$id]));
    }
    note('ok', peso($v['amount']) . ' ' . strtolower($v['status']) . ' payment saved for order #' . $v['order'] . '.');
    return null;
}

function delete_payment(): ?array
{
    return delete_with_check('DELETE FROM PAYMENT WHERE Payment_ID = ?', editing_id() ?? 0, null, 'The payment was deleted.');
}

// --- deliveries -----------------------------------------------------------

function save_delivery(): ?array
{
    $id = editing_id();
    [$v, $problems] = read_delivery($id);
    if ($problems) {
        return reopen('pad-delivery', $problems);
    }
    $values = [$v['order'], $v['ship_date'], $v['delivered_date'], $v['status'], $v['tracking']];
    if ($id === null) {
        run('INSERT INTO SHIPMENT (Order_ID, Ship_Date, Delivery_Date, Shipment_Status, Tracking_No) VALUES (?, ?, ?, ?, ?)', $values);
    } else {
        run('UPDATE SHIPMENT SET Order_ID = ?, Ship_Date = ?, Delivery_Date = ?, Shipment_Status = ?, Tracking_No = ? WHERE Shipment_ID = ?',
            array_merge($values, [$id]));
    }
    note('ok', 'Delivery for order #' . $v['order'] . ' saved: ' . $v['status'] . '.');
    return null;
}

function delete_delivery(): ?array
{
    return delete_with_check('DELETE FROM SHIPMENT WHERE Shipment_ID = ?', editing_id() ?? 0, null, 'The delivery was deleted.');
}

// --- customers and addresses ------------------------------------------------

function save_customer(): ?array
{
    $id = editing_id();
    [$v, $problems] = read_customer($id);
    if ($problems) {
        return reopen('pad-customer', $problems);
    }
    if ($id === null) {
        // CUSTOMER and its first ADDRESS are saved in one transaction.
        all_or_nothing(function () use ($v) {
            run('INSERT INTO CUSTOMER (Customer_Name, Phone) VALUES (?, ?)', [$v['name'], $v['phone']]);
            $customerId = (int) db()->lastInsertId();
            run('INSERT INTO ADDRESS (Customer_ID, Address_Type, City, Street, Zip_Code) VALUES (?, ?, ?, ?, ?)',
                [$customerId, $v['type'], $v['city'], $v['street'], $v['zip']]);
        });
        note('ok', $v['name'] . ' was added with their ' . strtolower($v['type']) . ' address.');
    } else {
        run('UPDATE CUSTOMER SET Customer_Name = ?, Phone = ? WHERE Customer_ID = ?', [$v['name'], $v['phone'], $id]);
        note('ok', $v['name'] . ' was updated.');
    }
    return null;
}

function delete_customer(): ?array
{
    $id = editing_id() ?? 0;
    $blocker = customer_delete_blocker($id);
    if ($blocker !== null) {
        note('bad', $blocker);
        return null;
    }
    // Because of ON DELETE RESTRICT, the addresses are deleted first, in the same transaction.
    all_or_nothing(function () use ($id) {
        run('DELETE FROM ADDRESS WHERE Customer_ID = ?', [$id]);
        run('DELETE FROM CUSTOMER WHERE Customer_ID = ?', [$id]);
    });
    note('ok', 'The customer and their addresses were deleted.');
    return null;
}

function save_address(): ?array
{
    $id = editing_id();
    [$v, $problems] = read_address($id);
    if ($problems) {
        return reopen('pad-address', $problems);
    }
    $values = [$v['type'], $v['city'], $v['street'], $v['zip']];
    if ($id === null) {
        run('INSERT INTO ADDRESS (Customer_ID, Address_Type, City, Street, Zip_Code) VALUES (?, ?, ?, ?, ?)', array_merge([$v['customer']], $values));
    } else {
        run('UPDATE ADDRESS SET Address_Type = ?, City = ?, Street = ?, Zip_Code = ? WHERE Address_ID = ?', array_merge($values, [$id]));
    }
    note('ok', 'Address saved: ' . $v['street'] . ', ' . $v['city'] . '.');
    return null;
}

function delete_address(): ?array
{
    $id = editing_id() ?? 0;
    return delete_with_check('DELETE FROM ADDRESS WHERE Address_ID = ?', $id, address_delete_blocker($id), 'The address was deleted.');
}

// --- menu -----------------------------------------------------------------

function save_dish(): ?array
{
    $id = editing_id();
    [$v, $problems] = read_dish($id);
    if ($problems) {
        return reopen('pad-dish', $problems);
    }
    if ($id === null) {
        run('INSERT INTO MENU_ITEM (Category_ID, Item_Name, Unit_Price) VALUES (?, ?, ?)', [$v['category'], $v['name'], $v['price']]);
    } else {
        run('UPDATE MENU_ITEM SET Category_ID = ?, Item_Name = ?, Unit_Price = ? WHERE Item_ID = ?', [$v['category'], $v['name'], $v['price'], $id]);
    }
    note('ok', $v['name'] . ' is on the menu at ' . peso($v['price']) . '.');
    return null;
}

function delete_dish(): ?array
{
    $id = editing_id() ?? 0;
    return delete_with_check('DELETE FROM MENU_ITEM WHERE Item_ID = ?', $id, dish_delete_blocker($id), 'The dish was taken off the menu.');
}

function save_category(): ?array
{
    $id = editing_id();
    [$v, $problems] = read_category($id);
    if ($problems) {
        return reopen('pad-category', $problems);
    }
    if ($id === null) {
        run('INSERT INTO CATEGORY (Category_Name) VALUES (?)', [$v['name']]);
    } else {
        run('UPDATE CATEGORY SET Category_Name = ? WHERE Category_ID = ?', [$v['name'], $id]);
    }
    note('ok', 'Category "' . $v['name'] . '" saved.');
    return null;
}

function delete_category(): ?array
{
    $id = editing_id() ?? 0;
    return delete_with_check('DELETE FROM CATEGORY WHERE Category_ID = ?', $id, category_delete_blocker($id), 'The category was deleted.');
}
