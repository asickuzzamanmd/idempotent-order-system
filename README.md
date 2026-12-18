🛒 Idempotent Order System (Preventing Double Orders)

A lightweight, production-ready Order System built with HTML/CSS/JavaScript, PHP (PDO), and MySQL designed to solve one of the most common real-world e-commerce bugs: Duplicate Orders caused by double-clicks, slow internet connections, page refreshes, or concurrent requests (race conditions).

Challenge Statement: A customer clicked the order button twice due to a slow internet connection, and instead of one pair of shoes, two pairs were ordered. This project ensures that no matter what happens, only one order is ever created.

🛡️ How Double Orders Are Prevented (3-Layer Protection)

Relying solely on disabling the frontend button is not enough. This system implements defense-in-depth across three layers:

1. Frontend Protection (index.html)

Unique Idempotency Key (UUID): Generates a unique UUID using crypto.randomUUID() when the order page loads and persists it in localStorage.

Refresh & Retry Safety: If the network is slow and the user refreshes the page or retries the request, the frontend sends the exact same Idempotency Key from localStorage.

Click Lock & Button State: Immediately sets an isSubmitting flag and disables the order button on click to prevent rapid double-clicks.

2. Backend Protection (create_order.php)

Header & Body Key Extraction: Reads the Idempotency-Key from the request header (or JSON body as a fallback).

Idempotency Check: Before inserting a new order, the API checks whether an order with that key already exists. If it does, it safely returns the existing order with "is_duplicate": true instead of creating a new record.

3. Database Protection (schema.sql)

UNIQUE Constraint: The idempotency_key column in the MySQL orders table has a UNIQUE KEY constraint.

Race Condition Handling: Even if two identical requests hit the server at the exact same millisecond, MySQL rejects the duplicate insert with error code 1062. The PHP backend wraps the operation in a Transaction, catches the duplicate key exception, rolls back safely, and returns the original confirmed order.

📸 Proof of Work / Screenshots

Create a screenshots/ folder in your repository and place your images there using the filenames below (or update the paths accordingly):

1. Successful First Order

Order confirmed for 1 Pair of Classic Running Shoes (ORD-B8F387C7) with an active Idempotency Key.

2. Duplicate Request Prevented (After Page Refresh)

After refreshing the page and submitting again with the same Idempotency Key, the system safely blocks the duplicate and returns the existing order code.

3. Database Verification (phpMyAdmin)

Only 1 row exists in the orders table despite multiple submission attempts.

📂 Project Structure

order-system/
├── screenshots/
│   ├── order-confirmed.png
│   ├── duplicate-prevented.png
│   └── database-verification.png
├── schema.sql          # MySQL database and table schema with UNIQUE constraint
├── db.php              # Secure PDO database connection
├── create_order.php    # Idempotent backend API endpoint
├── index.html          # Product page with UUID & localStorage handling
└── README.md           # Project documentation


🚀 How to Run Locally (XAMPP)

Clone the Repository

git clone https://github.com/asickuzzamanmd/idempotent-order-system.git


Move the folder into your XAMPP htdocs/ directory (e.g., htdocs/order-system/).

Setup the Database

Start Apache and MySQL in XAMPP.

Open http://localhost/phpmyadmin.

Import or run the SQL queries inside schema.sql to create the order_system database and orders table.

Configure Database Connection

Open db.php and verify your MySQL credentials (default XAMPP settings: user root, empty password "").

Run the Application

Open your browser and navigate to:

http://localhost/order-system/index.html


🧪 How to Test Idempotency

Rapid Double-Click Test: Click Place Order (1 Pair) multiple times quickly — the button disables immediately, and only one request is sent.

Page Refresh Test: After the order is confirmed, refresh the browser (F5) and click the button again — the app reuses the same Idempotency-Key from localStorage and displays "Duplicate Request Prevented!".

Database Check: Refresh the orders table in phpMyAdmin and confirm that only 1 row was created.

New Order Test: Click Start a New Order to clear localStorage, generate a fresh UUID, and place a genuinely new order.

🛠️ Tech Stack

Frontend: HTML5, CSS3, Vanilla JavaScript (Fetch API, Web Crypto API, localStorage)

Backend: PHP 8+ (PDO, Transactions, Exception Handling)

Database: MySQL (InnoDB, UNIQUE Constraint)

👨‍💻 Author

Md. Asickuzzaman

CSE Final Semester Student

Built for the Double-Order Prevention Engineering Challenge.