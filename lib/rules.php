<?php
declare(strict_types=1);
defined('LOMI_ROOT') || exit; // only runs when opened through index.php

/*
 * rules.php – Lomi House's own rules.
 * The database already checks keys, foreign keys, NOT NULL and the unique category name.
 * These functions read each pop-up form, check the format (input.php) and then the
 * restaurant's rules, and return [$values, $problems]. Nothing is saved when $problems is not empty.
 */

const ORDER_STATUSES = ['Pending', 'Preparing', 'Out for delivery', 'Delivered', 'Cancelled'];
const KITCHEN_STATUSES = ['Pending', 'Preparing'];          // dishes can still change
const PAY_METHODS = ['Cash', 'GCash', 'Maya', 'Card'];
const PAY_STATUSES = ['Pending', 'Paid', 'Refunded'];
const DELIVERY_STATUSES = ['Preparing', 'Out for delivery', 'Delivered', 'Returned'];
const ADDRESS_TYPES = ['Home', 'Work', 'Other'];

// ---------------------------------------------------------------------------
// Small lookups used by several rules
// ---------------------------------------------------------------------------

/** Money already paid for an order (payments marked Paid), optionally leaving one payment out. */
function paid_so_far(int $orderId, int $exceptPaymentId = 0): float
{
    return (float) value('SELECT COALESCE(SUM(Amount), 0) FROM PAYMENT
        WHERE Order_ID = ? AND Payment_Status = \'Paid\' AND Payment_ID <> ?', [$orderId, $exceptPaymentId]);
}

function order_brief(int $orderId): ?array
{
    return row('SELECT Order_ID, Customer_ID, Order_Date, Order_Status, Total_Amount FROM FOOD_ORDER WHERE Order_ID = ?', [$orderId]);
}

/** Is this name already used by another record? The collation ignores upper/lower case. */
function name_taken(string $table, string $column, string $key, string $name, ?int $id): bool
{
    return value("SELECT COUNT(*) FROM `$table` WHERE `$column` = ? AND `$key` <> ?", [$name, $id ?? 0]) > 0;
}

/** FOOD_ORDER.Total_Amount = sum of quantity × price at order of its dishes. Called inside the same transaction. */
function recount_order(int $orderId): void
{
    run('UPDATE FOOD_ORDER SET Total_Amount =
            (SELECT COALESCE(SUM(Quantity * Price_At_Order), 0) FROM ORDER_ITEM WHERE Order_ID = ?)
         WHERE Order_ID = ?', [$orderId, $orderId]);
}

// ---------------------------------------------------------------------------
// Orders
// ---------------------------------------------------------------------------

function read_order(?int $id): array
{
    $problems = [];
    $v = [
        'customer' => record_id($problems, 'customer', 'Customer', 'CUSTOMER', 'Customer_ID'),
        'address' => record_id($problems, 'address', 'Delivery address', 'ADDRESS', 'Address_ID'),
        'date' => date_value($problems, 'date', 'Order date'),
        'status' => one_of($problems, 'status', 'Order status', ORDER_STATUSES),
    ];

    // The delivery address must be one of this customer's addresses.
    if ($v['customer'] && $v['address']) {
        $owner = (int) value('SELECT Customer_ID FROM ADDRESS WHERE Address_ID = ?', [$v['address']]);
        if ($owner !== $v['customer']) {
            $problems['address'] = 'This address belongs to another customer. Choose one of this customer\'s addresses.';
        }
    }
    if ($id !== null) {
        // A paid order is refunded before it is cancelled.
        $paid = paid_so_far($id);
        if ($v['status'] === 'Cancelled' && $paid > 0) {
            $problems['status'] = peso($paid) . ' has been paid for this order. Mark that payment as Refunded before cancelling.';
        }
        // The order date cannot be after the order was paid or sent out.
        $firstPaid = value('SELECT MIN(Payment_Date) FROM PAYMENT WHERE Order_ID = ?', [$id]);
        $firstShip = value('SELECT MIN(Ship_Date) FROM SHIPMENT WHERE Order_ID = ?', [$id]);
        if ($v['date'] && $firstPaid && $v['date'] > $firstPaid) {
            $problems['date'] = 'This order has a payment dated ' . day($firstPaid) . ', so it cannot be ordered after that.';
        } elseif ($v['date'] && $firstShip && $v['date'] > $firstShip) {
            $problems['date'] = 'This order left the kitchen on ' . day($firstShip) . ', so it cannot be ordered after that.';
        }
    }
    return [$v, $problems];
}

/** Why an order cannot be deleted, or null. (Its rows in other tables must go first: ON DELETE RESTRICT.) */
function order_delete_blocker(int $id): ?string
{
    $parts = [];
    $dishes = (int) value('SELECT COUNT(*) FROM ORDER_ITEM WHERE Order_ID = ?', [$id]);
    $payments = (int) value('SELECT COUNT(*) FROM PAYMENT WHERE Order_ID = ?', [$id]);
    $deliveries = (int) value('SELECT COUNT(*) FROM SHIPMENT WHERE Order_ID = ?', [$id]);
    if ($dishes) { $parts[] = count_of($dishes, 'dish', 'dishes'); }
    if ($payments) { $parts[] = count_of($payments, 'payment'); }
    if ($deliveries) { $parts[] = 'a delivery'; }
    return $parts ? 'Order #' . $id . ' still has ' . implode(', ', $parts) . '. Remove them first, or set the order to Cancelled.' : null;
}

// ---------------------------------------------------------------------------
// Dishes in an order (ORDER_ITEM)
// ---------------------------------------------------------------------------

function read_line(?int $id): array
{
    $problems = [];
    $v = [
        'order' => record_id($problems, 'order', 'Order', 'FOOD_ORDER', 'Order_ID'),
        'dish' => record_id($problems, 'dish', 'Dish', 'MENU_ITEM', 'Item_ID'),
        'qty' => whole_number($problems, 'qty', 'Quantity'),
        'price' => peso_amount($problems, 'price', 'Price at order', false),
    ];
    if (!$v['order']) {
        return [$v, $problems];
    }
    $order = order_brief($v['order']);

    // A line being edited must belong to this order.
    if ($id !== null && (int) value('SELECT Order_ID FROM ORDER_ITEM WHERE Order_Item_ID = ?', [$id]) !== $v['order']) {
        $problems['dish'] = 'This dish line was not found in order #' . $v['order'] . '.';
        return [$v, $problems];
    }
    // Dishes can only change while the kitchen still has the order.
    if (!in_array($order['Order_Status'], KITCHEN_STATUSES, true)) {
        $problems['dish'] = 'Order #' . $order['Order_ID'] . ' is ' . $order['Order_Status'] . ', so its dishes can no longer change.';
        return [$v, $problems];
    }
    // Each dish once per order: change the quantity instead.
    if ($v['dish'] && value('SELECT COUNT(*) FROM ORDER_ITEM WHERE Order_ID = ? AND Item_ID = ? AND Order_Item_ID <> ?',
            [$v['order'], $v['dish'], $id ?? 0]) > 0) {
        $problems['dish'] = 'This dish is already in the order. Change its quantity instead.';
    }
    // Empty price: use today's menu price.
    if ($v['dish'] && $v['price'] === null && !isset($problems['price'])) {
        $v['price'] = value('SELECT Unit_Price FROM MENU_ITEM WHERE Item_ID = ?', [$v['dish']]);
    }
    // The order total cannot drop below what was already paid.
    if ($v['qty'] && $v['price'] !== null && !$problems) {
        $otherLines = (float) value('SELECT COALESCE(SUM(Quantity * Price_At_Order), 0) FROM ORDER_ITEM
            WHERE Order_ID = ? AND Order_Item_ID <> ?', [$v['order'], $id ?? 0]);
        $paid = paid_so_far($v['order']);
        if ($otherLines + $v['qty'] * (float) $v['price'] < $paid) {
            $problems['qty'] = peso($paid) . ' has already been paid for this order, so its total cannot go below that.';
        }
    }
    return [$v, $problems];
}

function line_delete_blocker(array $line): ?string
{
    $order = order_brief((int) $line['Order_ID']);
    if (!in_array($order['Order_Status'], KITCHEN_STATUSES, true)) {
        return 'Order #' . $order['Order_ID'] . ' is ' . $order['Order_Status'] . ', so its dishes can no longer change.';
    }
    $paid = paid_so_far((int) $order['Order_ID']);
    if ((float) $order['Total_Amount'] - $line['Quantity'] * $line['Price_At_Order'] < $paid) {
        return peso($paid) . ' has already been paid for this order, so this dish cannot be removed.';
    }
    return null;
}

// ---------------------------------------------------------------------------
// Payments
// ---------------------------------------------------------------------------

function read_payment(?int $id): array
{
    $problems = [];
    $v = [
        'order' => record_id($problems, 'order', 'Order', 'FOOD_ORDER', 'Order_ID'),
        'method' => one_of($problems, 'method', 'Payment method', PAY_METHODS),
        'status' => one_of($problems, 'status', 'Payment status', PAY_STATUSES),
        'amount' => peso_amount($problems, 'amount', 'Amount'),
        'date' => date_value($problems, 'date', 'Payment date', false),
    ];
    if (in_array($v['status'], ['Paid', 'Refunded'], true) && $v['date'] === null && !isset($problems['date'])) {
        $problems['date'] = 'A ' . strtolower($v['status']) . ' payment needs a payment date.';
    }
    if (!$v['order']) {
        return [$v, $problems];
    }
    $order = order_brief($v['order']);
    if ($v['date'] && $v['date'] < $order['Order_Date']) {
        $problems['date'] = 'The order was placed on ' . day($order['Order_Date']) . ', so it cannot be paid before that.';
    }
    if ($order['Order_Status'] === 'Cancelled' && $v['status'] === 'Paid') {
        $problems['status'] = 'Order #' . $order['Order_ID'] . ' is cancelled. Mark the payment as Refunded or Pending.';
    }
    // Paid and pending payments together cannot be more than the order total.
    if ($v['amount'] !== null && $v['status'] !== 'Refunded' && !isset($problems['amount'])) {
        $others = (float) value('SELECT COALESCE(SUM(Amount), 0) FROM PAYMENT
            WHERE Order_ID = ? AND Payment_Status <> \'Refunded\' AND Payment_ID <> ?', [$v['order'], $id ?? 0]);
        $left = (float) $order['Total_Amount'] - $others;
        if ((float) $v['amount'] > $left + 0.001) {
            $problems['amount'] = 'Only ' . peso(max($left, 0)) . ' of this order\'s ' . peso($order['Total_Amount']) . ' total is left to pay.';
        }
    }
    return [$v, $problems];
}

// ---------------------------------------------------------------------------
// Deliveries (SHIPMENT)
// ---------------------------------------------------------------------------

function read_delivery(?int $id): array
{
    $problems = [];
    $v = [
        'order' => record_id($problems, 'order', 'Order', 'FOOD_ORDER', 'Order_ID'),
        'status' => one_of($problems, 'status', 'Delivery status', DELIVERY_STATUSES),
        'ship_date' => date_value($problems, 'ship_date', 'Ship date', false),
        'delivered_date' => date_value($problems, 'delivered_date', 'Delivery date', false),
        'tracking' => text_value($problems, 'tracking', 'Tracking no.', 30, false),
    ];
    $status = $v['status'];
    if ($v['order']) {
        $order = order_brief($v['order']);
        $other = value('SELECT Shipment_ID FROM SHIPMENT WHERE Order_ID = ? AND Shipment_ID <> ?', [$v['order'], $id ?? 0]);
        if ($order['Order_Status'] === 'Cancelled') {
            $problems['order'] = 'Order #' . $order['Order_ID'] . ' is cancelled, so it is not delivered.';
        } elseif ($other !== null) {
            $problems['order'] = 'Order #' . $order['Order_ID'] . ' already has delivery #' . $other . '. Edit that one instead.';
        }
        if ($v['ship_date'] && $v['ship_date'] < $order['Order_Date']) {
            $problems['ship_date'] = 'The order was placed on ' . day($order['Order_Date']) . ', so it cannot leave before that.';
        }
    }
    if (in_array($status, ['Out for delivery', 'Delivered', 'Returned'], true) && $v['ship_date'] === null && !isset($problems['ship_date'])) {
        $problems['ship_date'] = 'A delivery that is ' . strtolower($status) . ' needs a ship date.';
    }
    if ($status === 'Delivered' && $v['delivered_date'] === null && !isset($problems['delivered_date'])) {
        $problems['delivered_date'] = 'A delivered order needs a delivery date.';
    }
    if ($v['ship_date'] && $v['delivered_date'] && $v['delivered_date'] < $v['ship_date']) {
        $problems['delivered_date'] = 'The delivery date cannot be before the ship date.';
    }
    if ($v['tracking'] && name_taken('SHIPMENT', 'Tracking_No', 'Shipment_ID', $v['tracking'], $id)) {
        $problems['tracking'] = 'Tracking no. ' . $v['tracking'] . ' is already used.';
    }
    return [$v, $problems];
}

// ---------------------------------------------------------------------------
// Customers and addresses
// ---------------------------------------------------------------------------

/** A new customer also needs a first address, saved together in one transaction. */
function read_customer(?int $id): array
{
    $problems = [];
    $v = [
        'name' => text_value($problems, 'name', 'Customer name', 80),
        'phone' => phone_value($problems, 'phone', 'Phone'),
    ];
    if ($v['name'] && name_taken('CUSTOMER', 'Customer_Name', 'Customer_ID', $v['name'], $id)) {
        $problems['name'] = 'A customer named "' . $v['name'] . '" already exists.';
    }
    if ($id === null) {
        [$address, $addressProblems] = read_address_fields();
        $v += $address;
        $problems += $addressProblems;
    }
    return [$v, $problems];
}

function read_address_fields(): array
{
    $problems = [];
    $v = [
        'type' => one_of($problems, 'type', 'Address type', ADDRESS_TYPES),
        'street' => text_value($problems, 'street', 'Street', 120),
        'city' => text_value($problems, 'city', 'City', 80),
        'zip' => zip_value($problems, 'zip', 'ZIP code'),
    ];
    return [$v, $problems];
}

function read_address(?int $id): array
{
    $problems = [];
    $customer = record_id($problems, 'customer', 'Customer', 'CUSTOMER', 'Customer_ID');
    [$v, $addressProblems] = read_address_fields();
    $v['customer'] = $customer;
    if ($id !== null && $customer && (int) value('SELECT Customer_ID FROM ADDRESS WHERE Address_ID = ?', [$id]) !== $customer) {
        $problems['street'] = 'This address belongs to another customer.';
    }
    return [$v, $problems + $addressProblems];
}

function customer_delete_blocker(int $id): ?string
{
    $orders = (int) value('SELECT COUNT(*) FROM FOOD_ORDER WHERE Customer_ID = ?', [$id]);
    return $orders ? 'This customer has ' . count_of($orders, 'order') . ', so they cannot be deleted.' : null;
}

function address_delete_blocker(int $id): ?string
{
    $orders = (int) value('SELECT COUNT(*) FROM FOOD_ORDER WHERE Address_ID = ?', [$id]);
    return $orders ? 'This address is used by ' . count_of($orders, 'order') . ', so it cannot be deleted.' : null;
}

// ---------------------------------------------------------------------------
// Menu: dishes (MENU_ITEM) and categories
// ---------------------------------------------------------------------------

function read_dish(?int $id): array
{
    $problems = [];
    $v = [
        'name' => text_value($problems, 'name', 'Dish name', 80),
        'category' => record_id($problems, 'category', 'Category', 'CATEGORY', 'Category_ID'),
        'price' => peso_amount($problems, 'price', 'Menu price'),
    ];
    if ($v['name'] && name_taken('MENU_ITEM', 'Item_Name', 'Item_ID', $v['name'], $id)) {
        $problems['name'] = '"' . $v['name'] . '" is already on the menu.';
    }
    return [$v, $problems];
}

function read_category(?int $id): array
{
    $problems = [];
    $v = ['name' => text_value($problems, 'name', 'Category name', 80)];
    if ($v['name'] && name_taken('CATEGORY', 'Category_Name', 'Category_ID', $v['name'], $id)) {
        $problems['name'] = 'The category "' . $v['name'] . '" already exists.';
    }
    return [$v, $problems];
}

function dish_delete_blocker(int $id): ?string
{
    $orders = (int) value('SELECT COUNT(DISTINCT Order_ID) FROM ORDER_ITEM WHERE Item_ID = ?', [$id]);
    return $orders ? 'This dish is in ' . count_of($orders, 'order') . ', so it cannot be deleted. You can rename it or change its price instead.' : null;
}

function category_delete_blocker(int $id): ?string
{
    $dishes = (int) value('SELECT COUNT(*) FROM MENU_ITEM WHERE Category_ID = ?', [$id]);
    return $dishes ? 'This category still has ' . count_of($dishes, 'dish', 'dishes') . '. Move or delete them first.' : null;
}
