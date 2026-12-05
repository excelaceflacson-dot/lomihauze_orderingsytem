# Lomi House Database Creation and Connection

Name: [Your full name]  
Section: [Your section]  
Subject: Fundamentals of Database Systems  
Project: Lomi House Food Ordering System  
Date completed: [Enter the actual date]

Complete this outline in Google Docs with screenshots from your own XAMPP and hosting setup. Replace each placeholder only after you finish that step, and do not describe unfinished work as finished.

## Project purpose

Explain how the system records Lomi House's customers and their delivery addresses, the menu and its categories, orders and the dishes in each order, payments and deliveries.

## ERD

- Evidence 1: [Your ERD, for example docs/LomiHouse.vuerd.json opened in ERD Editor]
- Explain the eight one-to-many relationships, and that ORDER_ITEM resolves the many-to-many relationship between FOOD_ORDER and MENU_ITEM.
- Note the assumption: the last SHIPMENT column is Tracking_No (change it if your ERD is different).

## GitHub repository

- Repository URL: [Paste the actual repository URL]
- Collaborator username required by the assignment: [Instructor's username]
- Invitation status: [What you actually saw]
- Evidence: [Screenshots of the repository files and the collaborator invitation]

## Database creation

- Database name: lomi_house
- Database tool and actual version: [Your installed version]
- Evidence 2: [The new database]
- Evidence 3: [All eight tables in Structure]
- Evidence 4: [FOOD_ORDER columns, primary key, foreign keys and types]

## Sample records

The sample data has 65 invented records in eight tables, including 10 dishes and 8 orders.

- Evidence 5: [Successful import of sql/2_sample_records.sql]
- Evidence 6: [MENU_ITEM in Browse]
- Evidence 7: [Results of sql/3_check_queries.sql: counts, order total check, orders with their dishes]

## PHP database connection

| Setting | Actual value |
| --- | --- |
| Database name | [Your value] |
| Database username | [Your value] |
| Database password | [Your local demonstration value; write "empty" if it really is empty] |
| Database host | [Your value] |
| Database port | [Your value] |
| Connection code | lib/db.php (values from settings.php) |

- Evidence 8: [The connection code, with no private passwords visible]
- Evidence 9: [The kitchen board showing the cash box totals]
- Observed test result: [What actually happened]

## Website features

Explain that every page opens through index.php, that the website reads and changes the database with PHP PDO prepared statements, and that the order total is recalculated in a transaction whenever a dish changes.

- Evidence 10: [Staff sign-in page]
- Evidence 11: [Orders page with the order tickets]
- Evidence 12: [Adding a dish to an order in the order pad, and the order total changing]
- Evidence 13: [A rule in action, for example choosing another customer's address, or adding a dish to a delivered order]
- Evidence 14: [Deleting a customer who has orders being refused, explained with ON DELETE RESTRICT]

## Hosting

- Provider: [InfinityFree or Hostinger]
- Live URL: [Your site address]
- Deployment status: [Actual status]
- Evidence 15: [Hosting dashboard, with no passwords visible]
- Evidence 16: [The live site in the browser, showing the URL]

## Conclusion

Briefly describe what you completed, any problems you ran into, and what happened when you tested the database connection. Describe any remaining work honestly.
