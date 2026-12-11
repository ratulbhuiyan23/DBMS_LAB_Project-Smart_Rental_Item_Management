-- Smart Rental Item Management System - Sample SQL queries
-- Run these in MySQL Workbench after adding some data from the web pages.

USE project_dbms;

-- 1. JOIN: which customer rented which item, and which admin verified the payment
SELECT rentals.rental_id, customers.full_name AS customer, items.item_name,
       rentals.quantity, rentals.total_amount, admins.full_name AS verified_by
FROM rentals
JOIN users AS customers ON customers.user_id = rentals.user_id
JOIN items ON items.item_id = rentals.item_id
LEFT JOIN users AS admins ON admins.user_id = rentals.verified_by
ORDER BY rentals.rental_id;

-- 2. GROUP BY: number of items and total stock in each category
SELECT category, COUNT(*) AS total_items, SUM(stock) AS total_stock
FROM items
GROUP BY category;

-- 3. GROUP BY: rentals and total amount by payment status
SELECT payment_status, COUNT(*) AS total_rentals, SUM(total_amount) AS total_amount
FROM rentals
GROUP BY payment_status;

-- 4. Check the total: daily rent x quantity x days
SELECT rentals.rental_id,
       items.daily_rent * rentals.quantity *
       GREATEST(DATEDIFF(rentals.return_date, rentals.rental_date), 1) AS calculated_total,
       rentals.total_amount
FROM rentals
JOIN items ON items.item_id = rentals.item_id;

-- 5. Payments waiting for an admin to check
SELECT rental_id, total_amount, payment_method, transaction_id
FROM rentals
WHERE payment_status = 'Pending';

-- 6. VIEW: full rental details
SELECT * FROM rental_summary;

-- 7. VIEW: overdue rentals with the fine so far
SELECT * FROM overdue_rentals;

-- 8. Late returns that have a fine
SELECT rental_id, return_date, actual_return_date,
       DATEDIFF(actual_return_date, return_date) AS days_late, fine_amount
FROM rentals
WHERE fine_amount > 0;

-- 9. Subquery: rentals above the average total
SELECT rental_id, total_amount
FROM rentals
WHERE total_amount > (SELECT AVG(total_amount) FROM rentals);

-- 10. LEFT JOIN: items that were never rented
SELECT items.item_name
FROM items
LEFT JOIN rentals ON rentals.item_id = items.item_id
WHERE rentals.rental_id IS NULL;

-- 11. GROUP BY: total rent and fine of each customer
SELECT users.full_name, SUM(rentals.total_amount) AS total_rent, SUM(rentals.fine_amount) AS total_fine
FROM users
JOIN rentals ON rentals.user_id = users.user_id
GROUP BY users.user_id, users.full_name
ORDER BY total_rent DESC;

-- 12. TRANSACTION: save a rental and reduce the stock together (ROLLBACK undoes both)
START TRANSACTION;
INSERT INTO rentals (user_id, item_id, quantity, rental_date, return_date, total_amount)
VALUES ((SELECT MIN(user_id) FROM users WHERE role = 'customer'),
        (SELECT MIN(item_id) FROM items),
        1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 DAY),
        (SELECT MIN(daily_rent) FROM items));
UPDATE items SET stock = stock - 1 WHERE item_id = (SELECT MIN(item_id) FROM (SELECT item_id FROM items) AS first_item);
SELECT * FROM rentals ORDER BY rental_id DESC LIMIT 1;
ROLLBACK;
