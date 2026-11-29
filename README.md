# Smart Rental Item Management System

**Course:** CSE 2319 - Database Management System Lab  
**Team:** Orion  
**Stage:** 1 - User management (`users` table)

A rental shop system built with PHP and MySQL. It will manage users, rental items, rentals, payments, stock and late fines. The project is submitted in stages. This stage covers the `users` table and its full functionality.

## Stage 1 Features

- Dashboard with user counts (total, customers, admins, joined in last 7 days) and the latest users
- Add a user (customer or admin)
- Edit a user's name, email, phone and role
- Delete a user
- Search users by name, email or phone, and filter by role
- Input checks: valid email, phone format, no duplicate email
- The last admin cannot be deleted or changed to a customer

## The `users` Table

| Column | Type | Rule |
|---|---|---|
| `user_id` | INT | Primary key, auto increment |
| `full_name` | VARCHAR(100) | Required, cannot be blank |
| `email` | VARCHAR(120) | Required, unique |
| `phone` | VARCHAR(15) | Optional |
| `role` | VARCHAR(20) | `customer` or `admin` (CHECK), default `customer` |
| `created_at` | TIMESTAMP | Filled automatically with the current time |

Customers and admins are kept in one table and separated by `role`. In the next stages, `rentals` will refer to this table to show who rented an item and which admin verified the payment.

## Requirements

- MySQL Server and MySQL Workbench
- XAMPP (Apache and PHP)
- A web browser

## Setup

1. Start MySQL.
2. Open `database.sql` in MySQL Workbench and run all of it (lightning bolt button). It creates the `project_dbms` database with an empty `users` table.
3. Copy the `SmartRental_Stage1` folder into `C:\xampp\htdocs\`.
4. Start Apache in the XAMPP Control Panel.
5. Open `http://localhost/SmartRental_Stage1/`

**Warning:** running `database.sql` deletes and recreates the `project_dbms` database.

## Database Connection

`config.php` tries MySQL on port `3307` first and then on port `3306` (the XAMPP default, root user, empty password).

If your MySQL root user has a password, create `config.local.php` next to `config.php`:

```php
<?php
$localPassword = "your_password";
```

This file is listed in `.gitignore`, so the password is not uploaded to GitHub.

## Project Files

| File | Purpose |
|---|---|
| `database.sql` | Creates the database, the empty `users` table |
| `config.php` | Database connection and small helper functions |
| `users.php` | User management page |
| `header.php`, `footer.php` | Shared page layout |
| `index.php` | Dashboard page |
| `style.css` | Page design |

## Next Stages

- `items` table: rental items, categories, daily rent and stock
- `rentals` table: joins users and items, with payment, return and late fine
- Reports using SQL joins, grouping and views
