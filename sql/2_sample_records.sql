-- Lomi House sample data. All names, phone numbers and addresses are invented for the class project.
-- Import AFTER 1_create_tables.sql, once.
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO `CUSTOMER` (`Customer_ID`, `Customer_Name`, `Phone`) VALUES
(1, 'Maria Dela Cruz', '0917 555 0101'),
(2, 'Jose Ramos', '0918 555 0102'),
(3, 'Ana Villanueva', NULL),
(4, 'Carlo Mendoza', '0927 555 0104'),
(5, 'Liza Aquino', '0905 555 0105');

INSERT INTO `ADDRESS` (`Address_ID`, `Customer_ID`, `Address_Type`, `City`, `Street`, `Zip_Code`) VALUES
(1, 1, 'Home', 'Lipa City', '12 Rizal St., Brgy. Poblacion', '4217'),
(2, 1, 'Work', 'Lipa City', 'Unit 3, Lipa Business Center, Ayala Highway', '4217'),
(3, 2, 'Home', 'Lipa City', '45 Mabini St., Brgy. Sabang', '4217'),
(4, 3, 'Home', 'Batangas City', '88 P. Burgos St.', '4200'),
(5, 4, 'Home', 'Tanauan City', 'Blk 5 Lot 2, Villa Teresa Subd.', '4232'),
(6, 5, 'Home', 'Lipa City', '21 C.M. Recto Ave.', '4217');

INSERT INTO `CATEGORY` (`Category_ID`, `Category_Name`) VALUES
(1, 'Lomi & Noodles'),
(2, 'Silog Meals'),
(3, 'Sides & Snacks'),
(4, 'Drinks');

INSERT INTO `MENU_ITEM` (`Item_ID`, `Category_ID`, `Item_Name`, `Unit_Price`) VALUES
(1, 1, 'Special Lomi', 120.00),
(2, 1, 'Lomi Overload', 165.00),
(3, 1, 'Pancit Canton', 110.00),
(4, 1, 'Bihon Guisado', 100.00),
(5, 2, 'Tapsilog', 135.00),
(6, 2, 'Longsilog', 120.00),
(7, 3, 'Lumpiang Shanghai (8 pcs)', 85.00),
(8, 3, 'Siomai (6 pcs)', 70.00),
(9, 4, 'Iced Tea (16 oz)', 35.00),
(10, 4, 'Bottled Water', 20.00);

INSERT INTO `FOOD_ORDER` (`Order_ID`, `Customer_ID`, `Address_ID`, `Order_Date`, `Order_Status`, `Total_Amount`) VALUES
(1, 1, 1, '2026-11-03', 'Delivered', 290.00),
(2, 2, 3, '2026-11-05', 'Delivered', 270.00),
(3, 3, 4, '2026-11-08', 'Delivered', 340.00),
(4, 1, 2, '2026-11-12', 'Delivered', 605.00),
(5, 4, 5, '2026-11-20', 'Cancelled', 110.00),
(6, 5, 6, '2026-11-28', 'Out for delivery', 555.00),
(7, 2, 3, '2026-11-30', 'Preparing', 220.00),
(8, 3, 4, '2026-12-01', 'Pending', 325.00);

-- Price_At_Order keeps the price paid at the time. Order 1 paid 110.00 for Special Lomi before it became 120.00.
INSERT INTO `ORDER_ITEM` (`Order_Item_ID`, `Order_ID`, `Item_ID`, `Quantity`, `Price_At_Order`) VALUES
(1, 1, 1, 2, 110.00),
(2, 1, 9, 2, 35.00),
(3, 2, 2, 1, 165.00),
(4, 2, 7, 1, 85.00),
(5, 2, 10, 1, 20.00),
(6, 3, 5, 2, 135.00),
(7, 3, 9, 2, 35.00),
(8, 4, 1, 3, 120.00),
(9, 4, 8, 2, 70.00),
(10, 4, 9, 3, 35.00),
(11, 5, 3, 1, 110.00),
(12, 6, 2, 2, 165.00),
(13, 6, 6, 1, 120.00),
(14, 6, 9, 3, 35.00),
(15, 7, 4, 1, 100.00),
(16, 7, 1, 1, 120.00),
(17, 8, 1, 2, 120.00),
(18, 8, 7, 1, 85.00);

INSERT INTO `PAYMENT` (`Payment_ID`, `Order_ID`, `Payment_Method`, `Payment_Date`, `Amount`, `Payment_Status`) VALUES
(1, 1, 'Cash', '2026-11-03', 290.00, 'Paid'),
(2, 2, 'GCash', '2026-11-05', 270.00, 'Paid'),
(3, 3, 'Cash', '2026-11-08', 340.00, 'Paid'),
(4, 4, 'GCash', '2026-11-12', 605.00, 'Paid'),
(5, 5, 'GCash', '2026-11-20', 110.00, 'Refunded'),
(6, 6, 'Cash', NULL, 555.00, 'Pending'),
(7, 7, 'GCash', '2026-11-30', 220.00, 'Paid'),
(8, 8, 'Cash', NULL, 325.00, 'Pending');

INSERT INTO `SHIPMENT` (`Shipment_ID`, `Order_ID`, `Ship_Date`, `Delivery_Date`, `Shipment_Status`, `Tracking_No`) VALUES
(1, 1, '2026-11-03', '2026-11-03', 'Delivered', 'LH-0001'),
(2, 2, '2026-11-05', '2026-11-05', 'Delivered', 'LH-0002'),
(3, 3, '2026-11-08', '2026-11-08', 'Delivered', 'LH-0003'),
(4, 4, '2026-11-12', '2026-11-12', 'Delivered', 'LH-0004'),
(5, 6, '2026-11-28', NULL, 'Out for delivery', 'LH-0006'),
(6, 7, NULL, NULL, 'Preparing', 'LH-0007');

COMMIT;
