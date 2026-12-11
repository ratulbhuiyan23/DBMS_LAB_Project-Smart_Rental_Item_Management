# Smart Rental Item Management System

## Project Stages

- **Stage 1:** [View stage 1 code and date](https://github.com/ratulbhuiyan23/DBMS_LAB_Project-Smart_Rental_Item_Management/commit/a6a8ae6) (commit `a6a8ae6`, "Add files via upload")
- **Full project:** current version on the `main` branch

**Course:** CSE 2319 - DBMS Lab Work  
**Team:** Orion

This project is a simple rental management system made with PHP and MySQL. It manages customers, admins, rental items, payments, stock, returns, and late fines.

The system uses three database tables: `users`, `items`, and `rentals`. It also uses two views: `rental_summary` and `overdue_rentals`.

## 1. Requirements

- MySQL Server and MySQL Workbench
- XAMPP (Apache and PHP)
- A web browser

## 2. Database Setup

1. Start your MySQL Server.
2. Open MySQL Workbench and connect to your local MySQL server.
3. Open the `database.sql` file from this project.
4. Select all the SQL code and click the lightning bolt button to run it.
5. The database `project_dbms`, its three tables, and two views will be created automatically.

**Important:** Running `database.sql` again will delete the existing project tables and views before creating them again. Back up any data you want to keep before running it.

## 3. PHP Project Setup

1. Extract the project folder from the ZIP file.
2. Copy the `SmartRental` folder into your XAMPP `htdocs` folder. The location should be similar to:

   `C:\xampp\htdocs\SmartRental`

3. Open `config.php` and check the MySQL host, port, database name, username, and password. They must match your MySQL Server settings.
4. Start Apache from the XAMPP Control Panel. MySQL must also be running.
5. Open this address in your browser:

   `http://localhost/SmartRental/`

## 4. Main Database Tables

- **users:** Stores customer and admin information. The `role` column identifies each user as a customer or admin.
- **items:** Stores item names, categories, daily rent, stock, and availability.
- **rentals:** Stores each rental request, customer, item, quantity, dates, payment information, rental status, return date, fine, and the admin who verified payment.

The `rentals` table connects the `users` and `items` tables.

## 5. Main Features

- Add and manage customers, admins, and rental items.
- Create a rental for one customer and one item with a selected quantity.
- Calculate the rental amount using the daily rent stored in the database.
- Reduce item stock when a rental is saved.
- Save the rental and stock update together using a database transaction.
- Submit a payment method and transaction ID for checking.
- Let an admin mark a payment as Paid and save the selected admin's ID.
- Activate a rental only after its payment is marked Paid.
- Return an item, calculate a late fine, and add the returned quantity to stock.
- Cancel a rental and return its quantity to stock.
- Keep rental history. Rental records cannot be deleted.
- Show combined information using SQL JOIN and database views.

## 6. Payment and Rental Process

1. Create a rental. Its status is `Pending` and its payment status is `Unpaid`.
2. Submit a payment method and transaction ID. The payment status becomes `Pending`.
3. Select an admin and click **Mark Paid** after checking the payment.
4. Click **Activate** to activate the rental.
5. When the item is returned, enter the actual return date and click **Return**.
6. The system calculates the late fine, if there is any, and returns the quantity to stock.

This is a manual payment verification process. It does not use an automatic payment gateway.

## 7. Late Fine Calculation

The fine is calculated using this formula:

`Fine = Late days × Daily rent × Quantity × 50%`

The fine rate can be changed in `config.php` using the `$FINE_RATE` value.

## 8. Important Notes

- The database name in `config.php` must be `project_dbms`.
- The MySQL port and password in `config.php` must match your local MySQL Server.
- The database starts empty. Add users and items from the web pages before creating a rental.
- The payment process is for project demonstration. The current project does not have a real customer/admin login system, so admin actions are not protected by login.
- `queries.sql` has sample SQL queries (JOIN, GROUP BY, views, subqueries, and a transaction). Run them in MySQL Workbench after adding some data.
