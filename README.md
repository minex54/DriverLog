# Driver Tracking System

A modern, web-based driver tracking system built with PHP and MySQL for XAMPP. This system digitizes manual driver logbooks, providing real-time status tracking, trip management, and comprehensive reporting.

## Features

### Core Functionality
- **Real-time Dashboard**: Live driver status with color-coded cards
- **Trip Management**: Easy add/return functionality with one-click operations
- **Auto-refresh**: Dashboard updates every 30 seconds
- **Modern UI**: Professional, reception-friendly interface
- **Mobile Responsive**: Works on all devices
- **Reporting**: Excel and PDF export capabilities
- **AJAX Operations**: No page reloads for common actions

### Authentication & Security
- **User Authentication**: Secure login/logout system
- **Role-based Access**: Admin and User roles with different permissions
- **Session Management**: Secure session handling with database storage
- **Activity Logging**: Complete audit trail of system activities
- **Password Security**: Encrypted password storage

### Administration
- **Admin Dashboard**: Comprehensive system overview and statistics
- **User Management**: Create, edit, and delete user accounts
- **Driver Management**: Add, edit, and remove drivers from the system
- **System Monitoring**: Real-time statistics and activity monitoring
- **Role Assignment**: Manage user permissions and access levels

## System Requirements

- Windows OS
- XAMPP (Apache + MySQL + PHP)
- Modern web browser (Chrome, Firefox, Edge, Safari)

## Installation Guide

### Step 1: Install XAMPP

1. Download XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Run the installer and install to `C:\xampp`
3. Start XAMPP Control Panel
4. Start **Apache** and **MySQL** services

### Step 2: Setup Database

1. Open your web browser and go to `http://localhost/phpmyadmin`
2. Click "Import" tab
3. Choose file: `database_setup.sql` from the project folder
4. Click "Go" to import the database

**Alternative method:**
1. In phpMyAdmin, click "SQL" tab
2. Copy and paste the contents of `database_setup.sql`
3. Click "Go"

### Step 3: Deploy Application

1. Copy the entire `DriverLog` folder to `C:\xampp\htdocs\`
2. The final path should be: `C:\xampp\htdocs\DriverLog\`

### Step 4: Access Application

1. Open your web browser
2. Go to: `http://localhost/DriverLog`
3. You will be redirected to the login page
4. Use the default credentials to log in:

**Default Login Credentials:**
- **Administrator**: 
  - Username: `admin`
  - Password: `admin123`
- **Regular User**: 
  - Username: `user1`
  - Password: `admin123`

5. After login, you'll see the Driver Tracking System dashboard

## Default Data

The system comes with sample drivers and trips:

**Drivers:**
- Mazwi (License: DL001)
- Kapita (License: DL002)
- Mazwi Bishop (License: DL003)

**Sample Trips:**
- Historical trips based on the original logbook data

## User Guide

### Adding a New Trip

1. Click "Add Trip" button on the dashboard
2. Select an available driver from the dropdown
3. Enter the destination
4. Time out is automatically set to current time (can be modified)
5. Add optional notes
6. Click "Add Trip"

### Returning a Driver

1. Find the driver card showing "Out" status
2. Click the "Return Now" button
3. Confirm the action
4. Driver status will update to "Available"

### Generating Reports

1. Click "Reports" button on the dashboard
2. Choose report type:
   - **Daily**: Today's activities
   - **Weekly**: Current week's activities
   - **Custom Range**: Specify date range
3. Select format:
   - **Excel**: Downloads .xls file directly
   - **PDF**: Opens printable page - use Ctrl+P (Windows) or Cmd+P (Mac) and select "Save as PDF"
4. For PDF: The system opens a print-optimized page with instructions

### Dashboard Features

- **Green Cards**: Available drivers
- **Red Cards**: Drivers currently out
- **Auto-refresh**: Updates every 30 seconds
- **Recent Activity**: Shows completed trips
- **Time Tracking**: Shows how long drivers have been out

## Configuration

### Database Settings

Edit `config.php` to modify database connection:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'driver_tracking');
```

### Timezone

The system is set to South African timezone. To change:

```php
date_default_timezone_set('Your/Timezone');
```

### Auto-refresh Interval

To change the 30-second auto-refresh interval, edit `assets/js/script.js`:

```javascript
// Change 30000 to desired milliseconds
setInterval(refreshDashboard, 30000);
```

## Updating Existing Database

If you already have the driver tracking system running and want to add authentication, follow these steps:

### Option 1: Using phpMyAdmin (Recommended)
1. Open phpMyAdmin in your browser: `http://localhost/phpmyadmin`
2. Select your `driver_tracking` database
3. Click the "Import" tab
4. Choose the file: `database_update.sql`
5. Click "Go" to execute the update

### Option 2: Using SQL Tab
1. Open phpMyAdmin and select your `driver_tracking` database
2. Click the "SQL" tab
3. Copy and paste the contents of `database_update.sql`
4. Click "Go" to execute

### What the Update Does:
- ✅ **Preserves existing data** - Your drivers and trips remain unchanged
- ✅ **Adds authentication tables** - users, user_sessions, activity_log
- ✅ **Creates default accounts** - admin and user1 with password: admin123
- ✅ **Updates database views** - Refreshes current_driver_status view
- ✅ **Safe execution** - Uses IF NOT EXISTS to prevent conflicts

## File Structure

```
DriverLog/
├── index.php              # Main dashboard (now with authentication)
├── login.php              # User login page
├── logout.php             # Logout handler
├── auth.php               # Authentication class
├── admin.php              # Admin dashboard
├── manage-users.php       # User management
├── manage-drivers.php     # Driver management
├── api.php                # AJAX API endpoints
├── reports.php            # Report generation
├── pdf_generator.php      # PDF report generator
├── config.php             # Database configuration
├── database_setup.sql     # Complete database schema (new installations)
├── database_update.sql    # Update script (existing installations)
├── setup.php              # Installation wizard
├── README.md              # This file
└── assets/
    ├── css/
    │   └── style.css      # Modern CSS styling
    ├── js/
    │   └── script.js      # JavaScript functionality
    └── images/            # Image assets
```

## Database Schema

### Core Tables

1. **drivers**: Driver information and current status
2. **trips**: Trip records with time in/out tracking

### Authentication Tables (New)

3. **users**: User accounts with authentication and roles
4. **user_sessions**: Active user sessions with expiration
5. **activity_log**: System activity and security audit trail

### Key Fields

**Drivers & Trips:**
- `drivers.status`: 'available' or 'out'
- `trips.time_out`: When driver left
- `trips.time_in`: When driver returned (NULL if still out)

**Authentication:**
- `users.role`: 'admin' or 'user'
- `users.status`: 'active' or 'inactive'
- `user_sessions.expires_at`: Session expiration timestamp
- `activity_log.action`: Type of action performed

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Ensure MySQL is running in XAMPP
   - Check database credentials in `config.php`
   - Verify database exists in phpMyAdmin

2. **Page Not Loading**
   - Ensure Apache is running in XAMPP
   - Check file permissions
   - Verify files are in correct directory

3. **AJAX Not Working**
   - Check browser console for JavaScript errors
   - Ensure `api.php` is accessible
   - Verify database connection

4. **Reports Not Generating**
   - Check PHP error logs
   - Ensure proper file permissions
   - Verify database data exists

5. **PDF Reports Not Working**
   - PDF reports open as HTML pages for printing
   - Use browser's Print function (Ctrl+P) and select "Save as PDF"
   - Ensure pop-ups are not blocked
   - For true PDF files, consider installing a PDF library like TCPDF

### Error Logs

- Apache errors: `C:\xampp\apache\logs\error.log`
- PHP errors: Check browser developer tools console

## Security Considerations

### For Production Use

1. **Change Database Password**
   ```sql
   SET PASSWORD FOR 'root'@'localhost' = PASSWORD('your_secure_password');
   ```

2. **Update config.php**
   ```php
   define('DB_PASS', 'your_secure_password');
   ```

3. **Enable HTTPS**
4. **Implement User Authentication**
5. **Regular Database Backups**

## Customization

### Adding New Drivers

1. Go to phpMyAdmin
2. Navigate to `driver_tracking` database
3. Open `drivers` table
4. Click "Insert" to add new driver

### Modifying Colors

Edit `assets/css/style.css` CSS variables:

```css
:root {
    --available-color: #10b981;  /* Green for available */
    --out-color: #ef4444;        /* Red for out */
    --primary-color: #2563eb;    /* Blue for primary actions */
}
```

### Adding Fields

1. Modify database schema in `database_setup.sql`
2. Update PHP code in `index.php` and `api.php`
3. Adjust frontend in HTML/CSS/JavaScript

## Support

For technical support or feature requests:

1. Check this README for common solutions
2. Review error logs for specific issues
3. Ensure all installation steps were followed correctly

## Version History

- **v1.0**: Initial release with core functionality
  - Driver status tracking
  - Trip management
  - Real-time dashboard
  - Excel/PDF reporting
  - Mobile responsive design

## License

This project is provided as-is for internal business use. Modify and distribute as needed for your organization.
