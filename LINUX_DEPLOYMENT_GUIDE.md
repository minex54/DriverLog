# Alliance Insurance Driver Tracking System - Linux Deployment Guide

## Overview
This guide covers deploying the Alliance Insurance Driver Tracking System on Linux servers using Apache, MySQL, and PHP (LAMP stack).

## Supported Linux Distributions
- Ubuntu 20.04+ / Debian 10+
- CentOS 7+ / RHEL 7+
- Amazon Linux 2
- Other LAMP-compatible distributions

## Prerequisites
- Root or sudo access
- Internet connection for package installation
- Minimum 1GB RAM, 2GB recommended
- 10GB available disk space

---

## Method 1: Ubuntu/Debian Deployment

### Step 1: Update System
```bash
sudo apt update && sudo apt upgrade -y
```

### Step 2: Install LAMP Stack
```bash
# Install Apache, MySQL, PHP
sudo apt install apache2 mysql-server php php-mysql php-mbstring php-xml php-curl php-zip php-gd -y

# Install additional PHP extensions
sudo apt install php-json php-common php-cli php-pdo -y
```

### Step 3: Configure Apache
```bash
# Enable Apache modules
sudo a2enmod rewrite
sudo a2enmod ssl

# Start and enable Apache
sudo systemctl start apache2
sudo systemctl enable apache2

# Check status
sudo systemctl status apache2
```

### Step 4: Configure MySQL
```bash
# Secure MySQL installation
sudo mysql_secure_installation

# Create database and user
sudo mysql -u root -p
```

**In MySQL prompt:**
```sql
CREATE DATABASE driver_tracking CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
CREATE USER 'driverlog_user'@'localhost' IDENTIFIED BY 'secure_password_here';
GRANT ALL PRIVILEGES ON driver_tracking.* TO 'driverlog_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Step 5: Deploy Application
```bash
# Navigate to web directory
cd /var/www/html

# Create application directory
sudo mkdir DriverLog
sudo chown $USER:$USER DriverLog

# Copy application files (from your migration package)
# Upload via SCP, SFTP, or git clone
```

### Step 6: Set Permissions
```bash
# Set proper ownership
sudo chown -R www-data:www-data /var/www/html/DriverLog

# Set directory permissions
sudo find /var/www/html/DriverLog -type d -exec chmod 755 {} \;

# Set file permissions
sudo find /var/www/html/DriverLog -type f -exec chmod 644 {} \;

# Make specific files executable if needed
sudo chmod +x /var/www/html/DriverLog/*.sh
```

---

## Method 2: CentOS/RHEL Deployment

### Step 1: Update System
```bash
sudo yum update -y
# For CentOS 8+: sudo dnf update -y
```

### Step 2: Install LAMP Stack
```bash
# Install Apache
sudo yum install httpd -y

# Install MySQL/MariaDB
sudo yum install mariadb-server mariadb -y

# Install PHP
sudo yum install php php-mysql php-mbstring php-xml php-curl php-zip php-gd php-json -y
```

### Step 3: Start Services
```bash
# Start and enable Apache
sudo systemctl start httpd
sudo systemctl enable httpd

# Start and enable MySQL
sudo systemctl start mariadb
sudo systemctl enable mariadb

# Start PHP-FPM (if using)
sudo systemctl start php-fpm
sudo systemctl enable php-fpm
```

### Step 4: Configure Firewall
```bash
# Open HTTP and HTTPS ports
sudo firewall-cmd --permanent --add-service=http
sudo firewall-cmd --permanent --add-service=https
sudo firewall-cmd --reload
```

### Step 5: Configure SELinux (if enabled)
```bash
# Check SELinux status
sestatus

# Set SELinux contexts for web directory
sudo setsebool -P httpd_can_network_connect 1
sudo setsebool -P httpd_can_network_connect_db 1
sudo restorecon -R /var/www/html/DriverLog
```

---

## Configuration Files

### Apache Virtual Host Configuration

Create `/etc/apache2/sites-available/driverlog.conf` (Ubuntu) or `/etc/httpd/conf.d/driverlog.conf` (CentOS):

```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /var/www/html/DriverLog
    
    <Directory /var/www/html/DriverLog>
        AllowOverride All
        Require all granted
        Options -Indexes
    </Directory>
    
    # Security headers
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
    
    # PHP settings
    php_value upload_max_filesize 10M
    php_value post_max_size 10M
    php_value memory_limit 256M
    
    ErrorLog ${APACHE_LOG_DIR}/driverlog_error.log
    CustomLog ${APACHE_LOG_DIR}/driverlog_access.log combined
</VirtualHost>
```

**Enable the site (Ubuntu):**
```bash
sudo a2ensite driverlog.conf
sudo systemctl reload apache2
```

### Updated Configuration for Linux

**Replace config.php with Linux-optimized version:**
```bash
# Backup original config
cp config.php config-windows.php.bak

# Use the Linux configuration
cp config-linux.php config.php

# Edit the database credentials
nano config.php
```

**Update these values in config.php:**
```php
define('DB_USER', 'driverlog_user');  // Your MySQL user
define('DB_PASS', 'your_secure_password');  // Your MySQL password
```

---

## Database Import

### Import Database Schema
```bash
# Import the database
mysql -u driverlog_user -p driver_tracking < database_setup.sql

# Or if you have a backup from Windows
mysql -u driverlog_user -p driver_tracking < your_backup_file.sql
```

### Verify Database Import
```bash
mysql -u driverlog_user -p
```
```sql
USE driver_tracking;
SHOW TABLES;
SELECT COUNT(*) FROM drivers;
SELECT COUNT(*) FROM users;
EXIT;
```

---

## Security Hardening

### File Permissions
```bash
# Set secure permissions
sudo chown -R www-data:www-data /var/www/html/DriverLog
sudo chmod -R 755 /var/www/html/DriverLog
sudo chmod -R 644 /var/www/html/DriverLog/*.php
sudo chmod 600 /var/www/html/DriverLog/config.php
```

### Create Required Directories
```bash
# Create log directory
sudo mkdir -p /var/log/driverlog
sudo chown www-data:www-data /var/log/driverlog
sudo chmod 755 /var/log/driverlog

# Create backup directory
sudo mkdir -p /var/backups/driverlog
sudo chown www-data:www-data /var/backups/driverlog
sudo chmod 755 /var/backups/driverlog

# Create uploads directory
sudo mkdir -p /var/www/html/DriverLog/uploads
sudo chown www-data:www-data /var/www/html/DriverLog/uploads
sudo chmod 755 /var/www/html/DriverLog/uploads
```

### PHP Security Settings
Create `/etc/php/7.4/apache2/conf.d/99-driverlog.ini`:
```ini
; Security settings for Driver Log
expose_php = Off
display_errors = Off
log_errors = On
error_log = /var/log/driverlog/php_errors.log

; Upload settings
upload_max_filesize = 10M
post_max_size = 10M
max_execution_time = 300
memory_limit = 256M

; Session security
session.cookie_secure = 1
session.cookie_httponly = 1
session.use_strict_mode = 1
session.cookie_samesite = "Strict"
```

### Restart Services
```bash
sudo systemctl restart apache2
sudo systemctl restart mysql
```

---

## SSL/HTTPS Setup (Recommended)

### Using Let's Encrypt (Free SSL)
```bash
# Install Certbot
sudo apt install certbot python3-certbot-apache -y  # Ubuntu
# sudo yum install certbot python3-certbot-apache -y  # CentOS

# Get SSL certificate
sudo certbot --apache -d your-domain.com

# Auto-renewal
sudo crontab -e
# Add: 0 12 * * * /usr/bin/certbot renew --quiet
```

### Update Virtual Host for HTTPS
```apache
<VirtualHost *:443>
    ServerName your-domain.com
    DocumentRoot /var/www/html/DriverLog
    
    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/your-domain.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/your-domain.com/privkey.pem
    
    # Same directory and security settings as HTTP version
    <Directory /var/www/html/DriverLog>
        AllowOverride All
        Require all granted
        Options -Indexes
    </Directory>
    
    # Enhanced security headers for HTTPS
    Header always set Strict-Transport-Security "max-age=63072000; includeSubDomains; preload"
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
</VirtualHost>

# Redirect HTTP to HTTPS
<VirtualHost *:80>
    ServerName your-domain.com
    Redirect permanent / https://your-domain.com/
</VirtualHost>
```

---

## Monitoring and Maintenance

### Log Monitoring
```bash
# Monitor Apache logs
sudo tail -f /var/log/apache2/driverlog_access.log
sudo tail -f /var/log/apache2/driverlog_error.log

# Monitor application logs
sudo tail -f /var/log/driverlog/security.log
sudo tail -f /var/log/driverlog/php_errors.log
```

### Automated Backups
Create `/usr/local/bin/backup-driverlog.sh`:
```bash
#!/bin/bash
BACKUP_DIR="/var/backups/driverlog"
DATE=$(date +%Y%m%d_%H%M%S)
DB_BACKUP="$BACKUP_DIR/db_backup_$DATE.sql"
FILES_BACKUP="$BACKUP_DIR/files_backup_$DATE.tar.gz"

# Create backup directory
mkdir -p $BACKUP_DIR

# Backup database
mysqldump -u driverlog_user -p'your_password' driver_tracking > $DB_BACKUP

# Backup application files
tar -czf $FILES_BACKUP -C /var/www/html DriverLog

# Keep only last 7 days of backups
find $BACKUP_DIR -name "*.sql" -mtime +7 -delete
find $BACKUP_DIR -name "*.tar.gz" -mtime +7 -delete

echo "Backup completed: $DATE"
```

**Make executable and schedule:**
```bash
sudo chmod +x /usr/local/bin/backup-driverlog.sh
sudo crontab -e
# Add: 0 2 * * * /usr/local/bin/backup-driverlog.sh
```

---

## Performance Optimization

### MySQL Optimization
Add to `/etc/mysql/mysql.conf.d/mysqld.cnf`:
```ini
[mysqld]
innodb_buffer_pool_size = 256M
query_cache_type = 1
query_cache_size = 64M
max_connections = 100
```

### Apache Optimization
Enable compression in `/etc/apache2/mods-available/deflate.conf`:
```apache
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/plain
    AddOutputFilterByType DEFLATE text/html
    AddOutputFilterByType DEFLATE text/xml
    AddOutputFilterByType DEFLATE text/css
    AddOutputFilterByType DEFLATE application/xml
    AddOutputFilterByType DEFLATE application/xhtml+xml
    AddOutputFilterByType DEFLATE application/rss+xml
    AddOutputFilterByType DEFLATE application/javascript
    AddOutputFilterByType DEFLATE application/x-javascript
</IfModule>
```

```bash
sudo a2enmod deflate
sudo systemctl restart apache2
```

---

## Testing Deployment

### Verification Checklist
```bash
# Test web server
curl -I http://localhost/DriverLog/

# Test database connection
mysql -u driverlog_user -p -e "SELECT COUNT(*) FROM driver_tracking.drivers;"

# Check PHP functionality
php -v
php -m | grep mysql

# Verify file permissions
ls -la /var/www/html/DriverLog/

# Check logs
sudo tail /var/log/apache2/error.log
sudo tail /var/log/driverlog/php_errors.log
```

### Access Application
1. Open browser: `http://your-server-ip/DriverLog/`
2. Login with: admin / admin123
3. Verify all functionality works
4. Test corporate branding displays correctly

---

## Troubleshooting

### Common Linux Issues

**Permission Denied Errors:**
```bash
sudo chown -R www-data:www-data /var/www/html/DriverLog
sudo chmod -R 755 /var/www/html/DriverLog
```

**Database Connection Failed:**
```bash
# Check MySQL is running
sudo systemctl status mysql

# Test connection
mysql -u driverlog_user -p

# Check PHP MySQL extension
php -m | grep mysql
```

**Apache Not Starting:**
```bash
# Check configuration
sudo apache2ctl configtest

# Check error logs
sudo tail /var/log/apache2/error.log
```

**SELinux Issues (CentOS/RHEL):**
```bash
# Check SELinux status
sestatus

# Set proper contexts
sudo setsebool -P httpd_can_network_connect_db 1
sudo restorecon -R /var/www/html/DriverLog
```

---

## Production Deployment Checklist

### Security
- [ ] SSL certificate installed and configured
- [ ] Database user has minimal required privileges
- [ ] File permissions set correctly (644 for files, 755 for directories)
- [ ] PHP display_errors turned off
- [ ] Security headers configured
- [ ] Firewall configured (only HTTP/HTTPS open)

### Performance
- [ ] MySQL optimized for server resources
- [ ] Apache compression enabled
- [ ] PHP opcache enabled
- [ ] Log rotation configured

### Monitoring
- [ ] Backup script scheduled
- [ ] Log monitoring in place
- [ ] Disk space monitoring
- [ ] SSL certificate renewal automated

### Functionality
- [ ] All pages load correctly
- [ ] Database operations work
- [ ] File uploads function (if applicable)
- [ ] Reports generate properly
- [ ] Corporate branding displays

---

## Migration from Windows to Linux

### Data Transfer
1. **Export from Windows XAMPP:**
   ```bash
   # Use the backup_database.bat script or phpMyAdmin export
   ```

2. **Transfer files:**
   ```bash
   # Using SCP
   scp -r DriverLog/ user@linux-server:/tmp/

   # Using rsync
   rsync -avz DriverLog/ user@linux-server:/var/www/html/
   ```

3. **Import on Linux:**
   ```bash
   mysql -u driverlog_user -p driver_tracking < backup_file.sql
   ```

### Configuration Updates
- Update `config.php` with Linux database credentials
- Adjust file paths for Linux filesystem
- Set proper permissions
- Configure Apache virtual host

---

## Support and Maintenance

### Regular Tasks
- **Weekly**: Check logs for errors
- **Monthly**: Update system packages
- **Quarterly**: Review security settings
- **Annually**: Renew SSL certificates (if not automated)

### Monitoring Commands
```bash
# System resources
htop
df -h
free -h

# Service status
sudo systemctl status apache2 mysql

# Application logs
sudo tail -f /var/log/driverlog/*.log
```

Your Alliance Insurance Driver Tracking System is now ready for professional Linux deployment with enhanced security, performance, and monitoring capabilities!

