-- Run these SELECT statements in phpMyAdmin's SQL tab after importing both files.

-- 1. Record counts compared with the expected numbers
SELECT 'CUSTOMER' AS table_name, COUNT(*) AS actual, 5 AS expected FROM `CUSTOMER` UNION ALL
SELECT 'ADDRESS' AS table_name, COUNT(*) AS actual, 6 AS expected FROM `ADDRESS` UNION ALL
SELECT 'CATEGORY' AS table_name, COUNT(*) AS actual, 4 AS expected FROM `CATEGORY` UNION ALL
SELECT 'MENU_ITEM' AS table_name, COUNT(*) AS actual, 10 AS expected FROM `MENU_ITEM` UNION ALL
SELECT 'FOOD_ORDER' AS table_name, COUNT(*) AS actual, 8 AS expected FROM `FOOD_ORDER` UNION ALL
SELECT 'ORDER_ITEM' AS table_name, COUNT(*) AS actual, 18 AS expected FROM `ORDER_ITEM` UNION ALL
SELECT 'PAYMENT' AS table_name, COUNT(*) AS actual, 8 AS expected FROM `PAYMENT` UNION ALL
SELECT 'SHIPMENT' AS table_name, COUNT(*) AS actual, 6 AS expected FROM `SHIPMENT`;

-- 2. Every order total equals the sum of its items (this should return no rows)
SELECT o.Order_ID, o.Total_Amount, SUM(i.Quantity * i.Price_At_Order) AS items_total
FROM FOOD_ORDER o JOIN ORDER_ITEM i ON i.Order_ID = o.Order_ID
GROUP BY o.Order_ID, o.Total_Amount
HAVING o.Total_Amount <> items_total;

-- 3. Orders with customer, delivery address and items
SELECT o.Order_ID, c.Customer_Name, CONCAT(a.Street, ', ', a.City) AS deliver_to, o.Order_Status,
       m.Item_Name, i.Quantity, i.Price_At_Order
FROM FOOD_ORDER o
JOIN CUSTOMER c ON c.Customer_ID = o.Customer_ID
JOIN ADDRESS a ON a.Address_ID = o.Address_ID
JOIN ORDER_ITEM i ON i.Order_ID = o.Order_ID
JOIN MENU_ITEM m ON m.Item_ID = i.Item_ID
ORDER BY o.Order_ID, i.Order_Item_ID;

-- 4. Sales (not counting cancelled orders) should be 2,605.00; collected payments should be 1,725.00
SELECT (SELECT SUM(Total_Amount) FROM FOOD_ORDER WHERE Order_Status <> 'Cancelled') AS sales,
       (SELECT SUM(Amount) FROM PAYMENT WHERE Payment_Status = 'Paid') AS collected;
