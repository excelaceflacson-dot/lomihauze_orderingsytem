-- =============================================================
-- Lomi House Food Ordering System: the eight tables
-- 1. In phpMyAdmin create an empty database named lomi_house (utf8mb4_unicode_ci)
-- 2. Select it, open Import, and import this file once
-- Nothing is dropped, so importing twice only gives "already exists" errors.
-- =============================================================
SET NAMES utf8mb4;

CREATE TABLE `CUSTOMER` (
  `Customer_ID` INT NOT NULL AUTO_INCREMENT,
  `Customer_Name` VARCHAR(80) NOT NULL,
  `Phone` VARCHAR(20) NULL,
  PRIMARY KEY (`Customer_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ADDRESS` (
  `Address_ID` INT NOT NULL AUTO_INCREMENT,
  `Customer_ID` INT NOT NULL,
  `Address_Type` VARCHAR(20) NOT NULL,
  `City` VARCHAR(80) NOT NULL,
  `Street` VARCHAR(120) NOT NULL,
  `Zip_Code` VARCHAR(10) NOT NULL,
  PRIMARY KEY (`Address_ID`),
  CONSTRAINT `fk_address_customer` FOREIGN KEY (`Customer_ID`) REFERENCES `CUSTOMER` (`Customer_ID`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `CATEGORY` (
  `Category_ID` INT NOT NULL AUTO_INCREMENT,
  `Category_Name` VARCHAR(80) NOT NULL,
  PRIMARY KEY (`Category_ID`),
  UNIQUE KEY `uq_category_category_name` (`Category_Name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `MENU_ITEM` (
  `Item_ID` INT NOT NULL AUTO_INCREMENT,
  `Category_ID` INT NOT NULL,
  `Item_Name` VARCHAR(80) NOT NULL,
  `Unit_Price` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`Item_ID`),
  CONSTRAINT `fk_menu_item_category` FOREIGN KEY (`Category_ID`) REFERENCES `CATEGORY` (`Category_ID`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `FOOD_ORDER` (
  `Order_ID` INT NOT NULL AUTO_INCREMENT,
  `Customer_ID` INT NOT NULL,
  `Address_ID` INT NOT NULL,
  `Order_Date` DATE NOT NULL,
  `Order_Status` VARCHAR(20) NOT NULL,
  `Total_Amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`Order_ID`),
  CONSTRAINT `fk_food_order_customer` FOREIGN KEY (`Customer_ID`) REFERENCES `CUSTOMER` (`Customer_ID`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_food_order_address` FOREIGN KEY (`Address_ID`) REFERENCES `ADDRESS` (`Address_ID`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ORDER_ITEM` (
  `Order_Item_ID` INT NOT NULL AUTO_INCREMENT,
  `Order_ID` INT NOT NULL,
  `Item_ID` INT NOT NULL,
  `Quantity` INT NOT NULL,
  `Price_At_Order` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`Order_Item_ID`),
  CONSTRAINT `fk_order_item_food_order` FOREIGN KEY (`Order_ID`) REFERENCES `FOOD_ORDER` (`Order_ID`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_order_item_menu_item` FOREIGN KEY (`Item_ID`) REFERENCES `MENU_ITEM` (`Item_ID`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `PAYMENT` (
  `Payment_ID` INT NOT NULL AUTO_INCREMENT,
  `Order_ID` INT NOT NULL,
  `Payment_Method` VARCHAR(20) NOT NULL,
  `Payment_Date` DATE NULL,
  `Amount` DECIMAL(10,2) NOT NULL,
  `Payment_Status` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`Payment_ID`),
  CONSTRAINT `fk_payment_food_order` FOREIGN KEY (`Order_ID`) REFERENCES `FOOD_ORDER` (`Order_ID`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `SHIPMENT` (
  `Shipment_ID` INT NOT NULL AUTO_INCREMENT,
  `Order_ID` INT NOT NULL,
  `Ship_Date` DATE NULL,
  `Delivery_Date` DATE NULL,
  `Shipment_Status` VARCHAR(20) NOT NULL,
  `Tracking_No` VARCHAR(30) NULL,
  PRIMARY KEY (`Shipment_ID`),
  CONSTRAINT `fk_shipment_food_order` FOREIGN KEY (`Order_ID`) REFERENCES `FOOD_ORDER` (`Order_ID`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
