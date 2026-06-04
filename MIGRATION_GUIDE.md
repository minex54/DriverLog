# Alliance Insurance Driver Tracking System - Migration Guide

## Overview
This guide will help you migrate the Alliance Insurance Driver Tracking System from one machine to another while preserving all data, configurations, and customizations.

## Pre-Migration Checklist

### On Source Machine (Current)
- [ ] XAMPP is running (Apache + MySQL)
- [ ] System is accessible at `http://localhost/DriverLog`
- [ ] All recent data has been entered
- [ ] No users are currently logged in
- [ ] Backup verification completed

### Target Machine Requirements
- [ ] Windows OS
- [ ] XAMPP installed (Apache + MySQL + PHP)
- [ ] Modern web browser
- [ ] Sufficient disk space (minimum 100MB)

## Step 1: Export Database

### Method 1: Using phpMyAdmin (Recommended)
1. Open `http://localhost/phpmyadmin` on source machine
2. Select `driver_tracking` database
3. Click **Export** tab
4. Choose **Custom** export method
5. Select **SQL** format
6. Under **Object creation options**, check:
   - ✅ Add DROP TABLE / VIEW / PROCEDURE / FUNCTION / EVENT / TRIGGER statement
   - ✅ Add CREATE PROCEDURE / FUNCTION / EVENT
   - ✅ Add IF NOT EXISTS
7. Under **Data creation options**, check:
   - ✅ Complete inserts
   - ✅ Extended inserts
8. Click **Go** to download `driver_tracking.sql`

### Method 2: Using MySQL Command Line
```bash
cd C:\xampp\mysql\bin
mysqldump -u root -p driver_tracking > driver_tracking_backup.sql
```

## Step 2: Package Application Files

### Create Migration Package
1. Copy entire `DriverLog` folder from `C:\xampp\htdocs\DriverLog`
2. Create a migration folder with:
   ```
   DriverLog_Migration/
   ├── DriverLog/                 # Complete application folder
   ├── database_backup.sql        # Database export
   ├── MIGRATION_GUIDE.md         # This guide
   └── INSTALLATION_SCRIPT.bat    # Automated setup script
   ```

### Files to Include
- All PHP files (*.php)
- All CSS/JS files (assets/)
- Configuration files (config.php)
- Database schema files (*.sql)
- Documentation (README.md, PROJECT_SUMMARY.md)
- Corporate branding assets

## Step 3: Prepare Target Machine

### Install XAMPP
1. Download XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Install to `C:\xampp` (default location)
3. Start XAMPP Control Panel
4. Start **Apache** and **MySQL** services
5. Verify services are running (green indicators)

### Test XAMPP Installation
1. Open browser and go to `http://localhost`
2. Should see XAMPP welcome page
3. Go to `http://localhost/phpmyadmin`
4. Should see phpMyAdmin interface

## Step 4: Deploy Application

### Copy Application Files
1. Copy `DriverLog` folder to `C:\xampp\htdocs\`
2. Final path should be: `C:\xampp\htdocs\DriverLog\`
3. Verify all files are present

### Import Database
1. Open `http://localhost/phpmyadmin`
2. Click **New** to create database
3. Database name: `driver_tracking`
4. Collation: `utf8mb4_general_ci`
5. Click **Create**
6. Select the new database
7. Click **Import** tab
8. Choose your exported SQL file
9. Click **Go** to import

### Verify Configuration
1. Check `config.php` settings:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');  // Usually empty for XAMPP
   define('DB_NAME', 'driver_tracking');
   ```

## Step 5: Test Migration

### Access Application
1. Open browser and go to `http://localhost/DriverLog`
2. Should redirect to login page
3. Test login with default credentials:
   - **Admin**: admin / admin123
   - **User**: user1 / admin123

### Verify Functionality
- [ ] Login/logout works
- [ ] Dashboard displays correctly
- [ ] Driver data is present
- [ ] Trip history is intact
- [ ] Reports generate properly
- [ ] Admin functions work
- [ ] Corporate branding displays

### Data Verification
- [ ] All drivers are present
- [ ] Trip history is complete
- [ ] User accounts are intact
- [ ] System settings preserved
- [ ] Activity logs transferred

## Step 6: Post-Migration Tasks

### Security Updates
1. Change default passwords:
   ```sql
   UPDATE users SET password = PASSWORD('new_secure_password') WHERE username = 'admin';
   ```

2. Update session security (optional):
   - Generate new session keys
   - Clear old sessions

### Performance Optimization
1. Restart XAMPP services
2. Clear browser cache
3. Test auto-refresh functionality
4. Verify AJAX operations

### Backup Verification
1. Create immediate backup of new installation
2. Test restore procedure
3. Document any customizations made

## Troubleshooting

### Common Issues

**Database Connection Error**
- Check MySQL service is running
- Verify database credentials in config.php
- Ensure database exists and has data

**Permission Errors**
- Run XAMPP as administrator
- Check folder permissions
- Verify file ownership

**Missing Data**
- Re-import database backup
- Check SQL import logs for errors
- Verify database encoding (utf8mb4)

**Login Issues**
- Check user table exists
- Verify password hashing
- Clear browser cookies/cache

**Corporate Branding Missing**
- Verify assets folder copied completely
- Check CSS file paths
- Ensure image files transferred

### Error Logs
- Apache: `C:\xampp\apache\logs\error.log`
- MySQL: `C:\xampp\mysql\data\*.err`
- PHP: Check browser developer console

## Rollback Plan

If migration fails:
1. Keep original machine running
2. Document specific errors encountered
3. Use original system while troubleshooting
4. Consider incremental migration approach

## Migration Checklist

### Pre-Migration
- [ ] Source system backed up
- [ ] Database exported successfully
- [ ] All files copied to migration package
- [ ] Target machine prepared
- [ ] XAMPP installed and tested

### During Migration
- [ ] Application files deployed
- [ ] Database imported successfully
- [ ] Configuration verified
- [ ] Initial testing completed

### Post-Migration
- [ ] Full functionality testing
- [ ] Data integrity verified
- [ ] Security settings updated
- [ ] Performance optimized
- [ ] Backup created
- [ ] Documentation updated

## Support Contacts

For technical assistance during migration:
- Check error logs first
- Review this guide thoroughly
- Test each step incrementally
- Document any issues encountered

## Migration Success Criteria

✅ **System Access**: Application loads at `http://localhost/DriverLog`
✅ **Authentication**: Login/logout functions properly
✅ **Data Integrity**: All drivers, trips, and users present
✅ **Functionality**: All features work as expected
✅ **Performance**: System responds normally
✅ **Security**: Access controls functioning
✅ **Reporting**: Excel/PDF generation works
✅ **Branding**: Corporate styling displays correctly

---

**Migration Date**: _______________
**Performed By**: _______________
**Verified By**: _______________
**Notes**: _______________
