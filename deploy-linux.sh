#!/bin/bash

# Alliance Insurance Driver Tracking System - Linux Deployment Script
# This script automates the deployment process on Ubuntu/Debian systems

set -e  # Exit on any error

echo "=========================================="
echo "Alliance Insurance Driver Tracking System"
echo "Linux Deployment Script"
echo "=========================================="
echo

# Color codes for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Function to print colored output
print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Check if running as root
if [[ $EUID -eq 0 ]]; then
   print_error "This script should not be run as root for security reasons"
   print_status "Please run as a regular user with sudo privileges"
   exit 1
fi

# Check if sudo is available
if ! command -v sudo &> /dev/null; then
    print_error "sudo is required but not installed"
    exit 1
fi

print_status "Starting deployment process..."

# Update system packages
print_status "Updating system packages..."
sudo apt update && sudo apt upgrade -y

# Install LAMP stack
print_status "Installing Apache, MySQL, PHP..."
sudo apt install -y apache2 mysql-server php php-mysql php-mbstring php-xml php-curl php-zip php-gd php-json php-common php-cli php-pdo

# Install additional tools
sudo apt install -y curl wget unzip

# Start and enable services
print_status "Starting and enabling services..."
sudo systemctl start apache2
sudo systemctl enable apache2
sudo systemctl start mysql
sudo systemctl enable mysql

# Enable Apache modules
print_status "Enabling Apache modules..."
sudo a2enmod rewrite
sudo a2enmod ssl
sudo a2enmod headers

# Create application directory
print_status "Setting up application directory..."
sudo mkdir -p /var/www/html/DriverLog
sudo chown $USER:$USER /var/www/html/DriverLog

# Set up database
print_status "Setting up database..."
echo "Please enter a secure password for the database user:"
read -s DB_PASSWORD

# Create database and user
mysql -u root -p << EOF
CREATE DATABASE IF NOT EXISTS driver_tracking CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
CREATE USER IF NOT EXISTS 'driverlog_user'@'localhost' IDENTIFIED BY '$DB_PASSWORD';
GRANT ALL PRIVILEGES ON driver_tracking.* TO 'driverlog_user'@'localhost';
FLUSH PRIVILEGES;
EOF

if [ $? -eq 0 ]; then
    print_success "Database setup completed"
else
    print_error "Database setup failed"
    exit 1
fi

# Copy application files (assuming they're in current directory)
if [ -d "./DriverLog" ]; then
    print_status "Copying application files..."
    cp -r ./DriverLog/* /var/www/html/DriverLog/
elif [ -f "./index.php" ]; then
    print_status "Copying application files from current directory..."
    cp -r ./* /var/www/html/DriverLog/
else
    print_warning "Application files not found in current directory"
    print_status "Please manually copy your DriverLog files to /var/www/html/DriverLog/"
fi

# Update configuration file
if [ -f "/var/www/html/DriverLog/config-linux.php" ]; then
    print_status "Updating configuration..."
    cp /var/www/html/DriverLog/config.php /var/www/html/DriverLog/config-windows.php.bak
    cp /var/www/html/DriverLog/config-linux.php /var/www/html/DriverLog/config.php
    
    # Update database password in config
    sed -i "s/secure_password_here/$DB_PASSWORD/g" /var/www/html/DriverLog/config.php
    print_success "Configuration updated"
fi

# Set proper permissions
print_status "Setting file permissions..."
sudo chown -R www-data:www-data /var/www/html/DriverLog
sudo chmod -R 755 /var/www/html/DriverLog
sudo chmod -R 644 /var/www/html/DriverLog/*.php
sudo chmod 600 /var/www/html/DriverLog/config.php

# Create required directories
print_status "Creating required directories..."
sudo mkdir -p /var/log/driverlog
sudo chown www-data:www-data /var/log/driverlog
sudo chmod 755 /var/log/driverlog

sudo mkdir -p /var/backups/driverlog
sudo chown www-data:www-data /var/backups/driverlog
sudo chmod 755 /var/backups/driverlog

sudo mkdir -p /var/www/html/DriverLog/uploads
sudo chown www-data:www-data /var/www/html/DriverLog/uploads
sudo chmod 755 /var/www/html/DriverLog/uploads

# Create Apache virtual host
print_status "Creating Apache virtual host..."
sudo tee /etc/apache2/sites-available/driverlog.conf > /dev/null << EOF
<VirtualHost *:80>
    ServerName localhost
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
    
    ErrorLog \${APACHE_LOG_DIR}/driverlog_error.log
    CustomLog \${APACHE_LOG_DIR}/driverlog_access.log combined
</VirtualHost>
EOF

# Enable the site
sudo a2ensite driverlog.conf
sudo systemctl reload apache2

# Create PHP configuration
print_status "Configuring PHP security settings..."
sudo tee /etc/php/*/apache2/conf.d/99-driverlog.ini > /dev/null << EOF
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
session.cookie_httponly = 1
session.use_strict_mode = 1
EOF

# Restart services
print_status "Restarting services..."
sudo systemctl restart apache2
sudo systemctl restart mysql

# Import database if SQL file exists
if [ -f "./database_setup.sql" ]; then
    print_status "Importing database schema..."
    mysql -u driverlog_user -p$DB_PASSWORD driver_tracking < ./database_setup.sql
    print_success "Database schema imported"
elif [ -f "/var/www/html/DriverLog/database_setup.sql" ]; then
    print_status "Importing database schema..."
    mysql -u driverlog_user -p$DB_PASSWORD driver_tracking < /var/www/html/DriverLog/database_setup.sql
    print_success "Database schema imported"
else
    print_warning "Database schema file not found. Please import manually."
fi

# Test deployment
print_status "Testing deployment..."

# Test Apache
if curl -s -o /dev/null -w "%{http_code}" http://localhost/DriverLog/ | grep -q "200\|302"; then
    print_success "Apache is serving the application"
else
    print_warning "Apache test failed - check configuration"
fi

# Test database connection
if mysql -u driverlog_user -p$DB_PASSWORD -e "USE driver_tracking; SHOW TABLES;" > /dev/null 2>&1; then
    print_success "Database connection successful"
else
    print_warning "Database connection test failed"
fi

# Final instructions
echo
echo "=========================================="
print_success "Deployment completed!"
echo "=========================================="
echo
print_status "Access your application at: http://$(hostname -I | awk '{print $1}')/DriverLog/"
print_status "Default login credentials:"
echo "  - Admin: admin / admin123"
echo "  - User: user1 / admin123"
echo
print_warning "IMPORTANT SECURITY STEPS:"
echo "1. Change default passwords immediately"
echo "2. Configure SSL/HTTPS for production use"
echo "3. Set up firewall rules"
echo "4. Configure automated backups"
echo
print_status "For SSL setup, run: sudo certbot --apache -d your-domain.com"
print_status "Check logs at: /var/log/driverlog/ and /var/log/apache2/"
echo
print_status "Deployment log saved to: /tmp/driverlog-deployment.log"

# Save deployment info
cat > /tmp/driverlog-deployment.log << EOF
Alliance Insurance Driver Tracking System - Deployment Log
Date: $(date)
Server: $(hostname)
IP: $(hostname -I | awk '{print $1}')
Database User: driverlog_user
Application Path: /var/www/html/DriverLog/
Log Path: /var/log/driverlog/
Backup Path: /var/backups/driverlog/
EOF

print_success "Deployment script completed successfully!"
