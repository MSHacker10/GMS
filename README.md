# Gas Cylinder Management System

A complete web-based system for managing gas cylinder delivery, pickup, filling, stock, and payment records.

## 🎯 Features

- **Admin Authentication** - Secure login system
- **Delivery/Pickup Management** - Track cylinder deliveries and pickups
- **Filling Records** - Manage cylinder filling operations
- **Payment Tracking** - Monitor cash and credit payments
- **Automatic Stock Calculation** - Real-time stock updates
- **Dashboard & Reports** - Daily and monthly summaries
- **Mobile Responsive** - Works on all devices

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Modern web browser

## 🚀 Installation

### 1. Database Setup

```bash
# Login to MySQL
mysql -u root -p

# Import the database schema
mysql -u root -p < database_schema.sql
```

Or manually:
1. Open phpMyAdmin
2. Create a new database named `gas_cylinder_db`
3. Import the `database_schema.sql` file

### 2. Configure Database Connection

Edit `config/database.php` and update the database credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'gas_cylinder_db');
```

### 3. Deploy Files

Copy all files to your web server directory:
- **XAMPP**: `C:\xampp\htdocs\gas-cylinder\`
- **WAMP**: `C:\wamp64\www\gas-cylinder\`
- **Linux**: `/var/www/html/gas-cylinder/`

### 4. Access the Application

Open your browser and navigate to:
```
http://localhost/gas-cylinder/
```

## 🔐 Default Login

- **Username**: `admin`
- **Password**: `admin123`

> ⚠️ **Important**: Change the default password after first login!

## 📊 Database Structure

### Tables

1. **users** - Admin user accounts
2. **deliveries** - Delivery and pickup records
3. **fillings** - Cylinder filling records
4. **payments** - Payment transactions
5. **stock_log** - Current stock levels (auto-updated)

### Stock Calculation Logic

```
Current Stock = Opening Stock + Filling - Delivery + Pickup
```

- **Delivery**: Decreases filled stock, increases empty stock
- **Pickup**: Increases empty stock
- **Filling**: Decreases empty stock, increases filled stock

## 🎨 Usage Guide

### Dashboard
- View daily summary of operations
- Check current stock levels
- Monitor pending payments
- Filter by date range

### Delivery/Pickup
- Add new delivery or pickup records
- Track customer information
- Assign drivers
- View recent transactions

### Filling
- Record cylinder filling operations
- Track gas weight and operator
- Monitor filling history

### Payment
- Add payment records
- Track cash and credit payments
- Monitor pending payments
- Manage customer credit

### Reports
- Generate monthly reports
- View detailed breakdowns
- Export data for analysis

## 🛠️ Troubleshooting

### Database Connection Error
- Check database credentials in `config/database.php`
- Ensure MySQL service is running
- Verify database exists

### Login Issues
- Clear browser cache and cookies
- Check PHP session configuration
- Verify user exists in database

### Stock Not Updating
- Check database triggers are created
- Verify MySQL user has trigger privileges
- Review error logs

## 📱 Mobile Access

The system is fully responsive and works on:
- Smartphones (iOS/Android)
- Tablets
- Desktop browsers

## 🔒 Security Features

- Password hashing (bcrypt)
- Session-based authentication
- SQL injection prevention (prepared statements)
- XSS protection
- CSRF protection

## 📝 File Structure

```
gas-cylinder/
├── api/
│   ├── auth.php          # Authentication endpoints
│   ├── deliveries.php    # Delivery/Pickup CRUD
│   ├── fillings.php      # Filling CRUD
│   ├── payments.php      # Payment CRUD
│   ├── stock.php         # Stock retrieval
│   └── reports.php       # Dashboard & reports
├── config/
│   └── database.php      # Database configuration
├── css/
│   └── style.css         # Responsive styling
├── js/
│   └── app.js            # Application logic
├── index.html            # Main application
├── database_schema.sql   # Database schema
└── README.md             # This file
```

## 🆘 Support

For issues or questions:
1. Check the troubleshooting section
2. Review PHP error logs
3. Check browser console for JavaScript errors

## 📄 License

This project is open-source and available for personal and commercial use.

## 🔄 Updates

To update the system:
1. Backup your database
2. Replace files (keep `config/database.php`)
3. Run any new migration scripts
4. Clear browser cache

---

**Developed with ❤️ for efficient gas cylinder management**
