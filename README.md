# Concrete Workshop - Premium PHP Website

A professional, "super attractive" e-commerce website for a concrete workshop.

## Features
- **Premium Design**: Modern, architectural aesthetic using Vanilla CSS.
- **Product Variations**: Support for items with multiple sizes (e.g., Cylinders).
- **Cart System**: Fully functional shopping cart with session persistence.
- **Checkout**: Simulated payment gateway integration.
- **Admin Dashboard**: Secure area to manage product prices and view customer orders.
- **SQLite Database**: Zero-config database (can be swapped for MySQL).

## Setup Instructions
1. **PHP Environment**: Ensure you have PHP installed (e.g., via XAMPP, WAMP, or MAMP).
2. **Move Files**: Place the project folder in your server's root directory (e.g., `htdocs` or `www`).
3. **Initialize Database**:
   - Run `php seed.php` in the terminal to populate the initial products and admin account.
   - Or simply open `seed.php` in your browser.
4. **Admin Access**:
   - URL: `http://localhost/jnb/admin/login.php`
   - Username: `admin`
   - Password: `admin123`

## Technology Stack
- **Back-end**: PHP Core, PDO (SQLite).
- **Front-end**: Vanilla CSS (Modern CSS variables), Vanilla JavaScript.
- **Images**: Custom AI-generated logos and product assets.
