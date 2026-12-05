# Lomi House Food Ordering System

A PHP and MySQL project for Fundamentals of Database Systems, styled like a Filipino carinderia: a striped awning, a chalkboard menu, order tickets pinned on a rail, a cash-box receipt and order-pad pop-ups. The database follows the Lomi House ERD: customers, delivery addresses, menu categories, dishes, orders, the dishes in each order, payments and deliveries.

| Page | What it shows |
| --- | --- |
| **Kitchen** (dashboard) | Orders that are pending, preparing or out for delivery, as tickets; the cash box (sales, collected, to collect); best sellers; sales by category |
| **Orders** | Every order as a ticket, with status filters and a search box |
| **Order #n** | One order: its dishes, payments and delivery, all changed in pop-ups |
| **Menu** | The chalkboard menu with today's prices, by category |
| **Customers** | An index card for each customer with their delivery addresses |
| **Payments** | The payment ledger with totals for Paid, Pending and Refunded |
| **Deliveries** | Each delivery's progress: Preparing → Out for delivery → Delivered |

Anyone can look around. Only signed-in staff see the buttons that add, change or delete records. Set `'guests_can_view' => false` in `settings.php` to make every page private.

## What was assumed from the ERD picture

| Item | Decision |
| --- | --- |
| Sixth SHIPMENT column (cut off in the screenshot) | `Tracking_No VARCHAR(30) NULL`. Change it if your ERD says something else. |
| `FOOD_ORDER.Total_Amount` | Kept as in the ERD, with `DEFAULT 0.00`. The website adds it up from the order's dishes, so it can never disagree with them. |
| Sample data | Invented: 5 customers, 6 addresses, 4 categories, 10 dishes, 8 orders, 18 order lines, 8 payments, 6 deliveries (65 records). |
| Keys | `INT AUTO_INCREMENT` primary keys. Foreign keys use `ON UPDATE CASCADE ON DELETE RESTRICT`. |

`docs/LomiHouse.vuerd.json` is the ERD as an ERD Editor file (VS Code extension). It matches the SQL exactly.

## Run it in XAMPP on Windows

1. Extract the ZIP and copy the `lomi-house` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin/, click **New**, type `lomi_house`, choose `utf8mb4_unicode_ci` and click **Create**.
4. Select `lomi_house`, open **Import**, and import `sql/1_create_tables.sql`. Then import `sql/2_sample_records.sql`.
5. Open http://localhost/lomi-house/. Click **Staff sign in** and use the demo login **staff** / **lomihouse2026**.
6. The cash box should show **8 orders**, sales of **₱2,605.00**, **₱1,725.00** collected and **₱880.00** to collect.
7. In phpMyAdmin's **SQL** tab, run `sql/3_check_queries.sql`. It shows the record counts, checks that every order total equals its dishes (no rows means correct), lists the orders with their dishes, and shows the sales totals.

Import each SQL file only once. The files never drop tables, so a second import gives "already exists" or duplicate errors.

## How the code is organized

Every page opens through one file, `index.php`, with the page name in the address: `index.php?p=menu`, `index.php?p=order&id=4`.

```
index.php            the front door: picks the page file from ?p=
settings.sample.php  database and staff settings (copy to settings.php for hosting)
lib/                 the working parts (visitors cannot open this folder)
  boot.php           loads everything, starts the session, shows a friendly error page
  db.php             the PDO connection and rows(), row(), value(), run(), all_or_nothing()
  staff.php          sign-in, sign-out, the form token
  input.php          reads form boxes and checks their format (dates, amounts, ZIP, phone…)
  rules.php          Lomi House's rules for each table (read_order(), read_line(), …)
  actions.php        what each pop-up form does when sent (save_order(), delete_dish(), …)
  html.php           e(), peso(), day(), stamp() and the form box builders
pages/               one file per page: kitchen, orders, order, menu, customers, payments, deliveries, signin…
parts/               the shop front (top.php), footer (bottom.php), tickets and the order-pad pop-ups (pads.php)
static/              lomi.css, lomi.js, the bowl drawing and the fonts
sql/                 1_create_tables.sql, 2_sample_records.sql, 3_check_queries.sql
docs/                LomiHouse.vuerd.json (the ERD)
```

What happens when staff save a pop-up, for example adding a dish to order #8:

1. `static/lomi.js` opens the order pad and fills in the boxes. The form is sent to `index.php?p=order&id=8` with `do=save_line`.
2. `pages/order.php` calls `handle_post()` in `lib/actions.php`. It checks the sign-in and the form token, then runs `save_line()`.
3. `read_line()` in `lib/rules.php` checks the boxes and the rules (the order is still in the kitchen, the dish is not already in it, the total stays above what was paid).
4. If something is wrong, the page opens again with the same pop-up and the messages under the boxes. If everything is right, the dish and the new order total are saved together in one transaction, and the page reloads with a message.

## Setting the staff password

- The username is **staff**. The demo password `lomihouse2026` works only on your own computer (localhost), and only while no real password is set.
- To set a real password, open `index.php?p=password`, type the password twice, and paste the line it shows into `settings.php` (copy `settings.sample.php` to `settings.php` first). The page switches itself off once a password is set.
- Only the `password_hash()` hash is stored. After 5 wrong passwords, sign-in pauses for 5 minutes.

## What the website checks before saving

The database already checks primary keys, foreign keys, NOT NULL and the unique category name. The pop-ups check these first, plus the restaurant's own rules:

| Rule | Example message |
| --- | --- |
| Required boxes, maximum lengths, real dates (2000 to next year) | "Order date must be a real date." |
| Fixed lists: order status, payment method and status, delivery status, address type | "Choose a payment method from the list." |
| Whole quantities of at least 1; prices and amounts more than ₱0.00 | "Quantity must be a whole number." |
| Philippine mobile numbers, 4-digit ZIP codes | "ZIP code must be 4 digits, like 4217." |
| No duplicate customer names, dishes, categories or tracking numbers (upper/lower case ignored) | "\"special lomi\" is already on the menu." |
| The delivery address must be one of the customer's own addresses (the address list follows the chosen customer) | "This address belongs to another customer…" |
| A dish appears once per order | "This dish is already in the order. Change its quantity instead." |
| Dishes can change only while the order is Pending or Preparing | "Order #6 is Out for delivery, so its dishes can no longer change." |
| An order total never drops below what was paid | "₱400.00 has already been paid for this order…" |
| Paid and pending payments together cannot be more than the total; Paid and Refunded need a date on or after the order date | "Only ₱50.00 of this order's ₱450.00 total is left to pay." |
| A paid order is refunded before it is cancelled; a cancelled order gets no Paid payment and no delivery | "Mark that payment as Refunded before cancelling." |
| One delivery per order; Out for delivery, Delivered and Returned need a ship date; Delivered needs a delivery date; no delivering before shipping or shipping before ordering | "A delivered order needs a delivery date." |
| An order cannot be dated after its payment or delivery | "This order has a payment dated…" |
| Records still in use are not deleted (ON DELETE RESTRICT) | "This customer has 2 orders, so they cannot be deleted." |

Deleting a customer who has no orders also deletes their addresses, in one transaction. Leaving the "Price at order" box empty uses today's menu price.

## Ideas for your defense

- **Price_At_Order keeps history.** Order 1 paid ₱110.00 for Special Lomi. If the menu price changes, old orders keep their price; the order page even notes "menu price now ₱…".
- **Total_Amount is derived data,** recalculated by `recount_order()` inside the same transaction as the dish change (`all_or_nothing()` in `lib/db.php`), so both are saved or neither is.
- **ORDER_ITEM** turns the many-to-many relationship between FOOD_ORDER and MENU_ITEM into two one-to-many relationships.
- **ON DELETE RESTRICT** stops deleting a customer with orders, a dish that was sold, or an address an order used.
- **Prepared statements** (`?` placeholders in `lib/db.php`) stop SQL injection; `e()` stops HTML injection; the hidden `token` field stops forms sent from other websites (CSRF).

## Security measures

- Every query with a typed value is a prepared statement. Table and column names are written in the code, never taken from the visitor.
- Everything printed on a page goes through `e()` (`htmlspecialchars`).
- Every form carries the session's token; changing records and signing out only work as POST forms.
- The session cookie is HttpOnly and SameSite; the session ID changes after sign-in.
- Database errors are written to the PHP error log; visitors see a short message.
- `lib/`, `pages/`, `parts/`, `sql/` and `docs/` have `.htaccess` files that block direct access, and every PHP file in them stops at once if opened directly.
- CSS and JavaScript links include the file's change time, so browsers load updates right away.

## Putting it online (InfinityFree)

1. In the InfinityFree client area, open **MySQL Databases** and create a database. Note the host name, database name, username and password.
2. Open that database's **phpMyAdmin → SQL** and run `1_create_tables.sql`, then `2_sample_records.sql`. Use the original files: an export from XAMPP on Windows can change the table names to lowercase, and the online server treats `food_order` and `FOOD_ORDER` as different tables.
3. Upload everything except `sql/` and `docs/` into `htdocs` with the **File Manager** (its unzip often fails, so upload the files and folders, or use FileZilla). Delete InfinityFree's `index2.html`.
4. In `htdocs`, create `settings.php` from `settings.sample.php` with the hosting database values. Then open `index.php?p=password` on the live site and paste the line it gives into `settings.php`.
5. Sign in on the live site. Never put `settings.php` or the hosting password on GitHub or in screenshots.

Free subdomains with a bare login page are sometimes flagged as phishing, and InfinityFree suspends flagged accounts. This site opens on the kitchen board, works over HTTPS, and asks for a password only to change records, which lowers that risk.

## Database design

| Table | Purpose | Sample records |
| --- | --- | ---: |
| CUSTOMER | People who order | 5 |
| ADDRESS | Delivery addresses; each belongs to one customer | 6 |
| CATEGORY | Menu sections | 4 |
| MENU_ITEM | Dishes and drinks with today's price | 10 |
| FOOD_ORDER | Orders: customer, delivery address, date, status, total | 8 |
| ORDER_ITEM | Dishes in each order, with quantity and price at order | 18 |
| PAYMENT | Payments for orders | 8 |
| SHIPMENT | Deliveries of orders | 6 |
| **Total** | | **65** |

All relationships are one-to-many: CUSTOMER → ADDRESS, CUSTOMER → FOOD_ORDER, ADDRESS → FOOD_ORDER, CATEGORY → MENU_ITEM, FOOD_ORDER → ORDER_ITEM, MENU_ITEM → ORDER_ITEM, FOOD_ORDER → PAYMENT and FOOD_ORDER → SHIPMENT.

## GitHub

Upload the folder to a repository (include `.gitignore` and the `.htaccess` files), check that `settings.php` is not in it, and invite your instructor's username as a collaborator.

## Testing done

Tested with PHP 8.3 and MariaDB 10.11 (not on XAMPP for Windows itself):

- **SQL files:** all import cleanly.
- **Rules:** 63 automated checks of the rules, totals, deletes, guest access, the form token and sign-out all passed.
- **Sample data:** every sample record re-saves without changes through the pop-ups. Dish lines of orders that already left the kitchen are skipped, because they are locked.
- **Browser:** the pop-ups, the confirm box, the address list, search and the phone layout were checked, with no JavaScript errors.

Run it once in your own XAMPP before submitting.
