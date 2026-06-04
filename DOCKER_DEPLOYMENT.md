# Alliance Insurance Driver Tracking System - Docker Deployment

## Overview
Deploy the Alliance Insurance Driver Tracking System using Docker containers for easy portability and scalability.

## Prerequisites
- Docker installed
- Docker Compose installed
- Basic understanding of Docker concepts

---

## Quick Start with Docker Compose

### 1. Create Docker Compose File

Create `docker-compose.yml`:

```yaml
version: '3.8'

services:
  web:
    build: .
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./DriverLog:/var/www/html/DriverLog
      - ./logs:/var/log/driverlog
      - ./backups:/var/backups/driverlog
    depends_on:
      - db
    environment:
      - DB_HOST=db
      - DB_USER=driverlog_user
      - DB_PASS=secure_password_123
      - DB_NAME=driver_tracking
    networks:
      - driverlog-network

  db:
    image: mysql:8.0
    restart: always
    environment:
      MYSQL_DATABASE: driver_tracking
      MYSQL_USER: driverlog_user
      MYSQL_PASSWORD: secure_password_123
      MYSQL_ROOT_PASSWORD: root_password_123
    volumes:
      - db_data:/var/lib/mysql
      - ./database_setup.sql:/docker-entrypoint-initdb.d/database_setup.sql
    ports:
      - "3306:3306"
    networks:
      - driverlog-network

  phpmyadmin:
    image: phpmyadmin/phpmyadmin
    restart: always
    ports:
      - "8080:80"
    environment:
      PMA_HOST: db
      PMA_USER: root
      PMA_PASSWORD: root_password_123
    depends_on:
      - db
    networks:
      - driverlog-network

volumes:
  db_data:

networks:
  driverlog-network:
    driver: bridge
```

### 2. Create Dockerfile

Create `Dockerfile`:

```dockerfile
FROM php:8.1-apache

# Install system dependencies
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    libxml2-dev \
    libcurl4-openssl-dev \
    unzip \
    curl \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
    gd \
    mysqli \
    pdo \
    pdo_mysql \
    zip \
    xml \
    curl \
    mbstring

# Enable Apache modules
RUN a2enmod rewrite ssl headers

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY DriverLog/ /var/www/html/DriverLog/

# Create required directories
RUN mkdir -p /var/log/driverlog /var/backups/driverlog /var/www/html/DriverLog/uploads

# Set permissions
RUN chown -R www-data:www-data /var/www/html/DriverLog \
    && chown -R www-data:www-data /var/log/driverlog \
    && chown -R www-data:www-data /var/backups/driverlog \
    && chmod -R 755 /var/www/html/DriverLog \
    && chmod 600 /var/www/html/DriverLog/config.php

# Copy Apache configuration
COPY docker/apache-config.conf /etc/apache2/sites-available/000-default.conf

# Copy PHP configuration
COPY docker/php.ini /usr/local/etc/php/conf.d/driverlog.ini

# Expose ports
EXPOSE 80 443

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=60s --retries=3 \
    CMD curl -f http://localhost/DriverLog/ || exit 1

# Start Apache
CMD ["apache2-foreground"]
```

### 3. Create Docker Configuration Files

Create `docker/apache-config.conf`:

```apache
<VirtualHost *:80>
    ServerName localhost
    DocumentRoot /var/www/html/DriverLog
    
    <Directory /var/www/html/DriverLog>
        AllowOverride All
        Require all granted
        Options -Indexes
        DirectoryIndex index.php
    </Directory>
    
    # Security headers
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
    
    # PHP settings
    php_value upload_max_filesize 10M
    php_value post_max_size 10M
    php_value memory_limit 256M
    php_value max_execution_time 300
    
    ErrorLog /var/log/apache2/error.log
    CustomLog /var/log/apache2/access.log combined
</VirtualHost>
```

Create `docker/php.ini`:

```ini
; Security settings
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
session.cookie_samesite = "Strict"

; Timezone
date.timezone = "Africa/Johannesburg"
```

### 4. Create Docker-specific Config

Create `config-docker.php`:

```php
<?php
// Database configuration for Docker deployment
define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_USER', getenv('DB_USER') ?: 'driverlog_user');
define('DB_PASS', getenv('DB_PASS') ?: 'secure_password_123');
define('DB_NAME', getenv('DB_NAME') ?: 'driver_tracking');

// Application settings
define('APP_NAME', 'Alliance Insurance Driver Tracking System');
define('APP_VERSION', '1.0');

// Timezone
date_default_timezone_set('Africa/Johannesburg');

// Docker-specific paths
define('UPLOAD_PATH', '/var/www/html/DriverLog/uploads/');
define('LOG_PATH', '/var/log/driverlog/');
define('BACKUP_PATH', '/var/backups/driverlog/');

// Security settings for production
define('SECURE_COOKIES', false); // Set to true with HTTPS
define('SESSION_TIMEOUT', 3600);
define('MAX_LOGIN_ATTEMPTS', 5);

// Database connection class
class Database {
    private $host = DB_HOST;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $dbname = DB_NAME;
    private $dbh;
    private $error;

    public function __construct() {
        $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->dbname . ';charset=utf8mb4';
        $options = array(
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        );

        $retries = 5;
        while ($retries > 0) {
            try {
                $this->dbh = new PDO($dsn, $this->user, $this->pass, $options);
                break;
            } catch(PDOException $e) {
                $retries--;
                if ($retries === 0) {
                    $this->error = $e->getMessage();
                    error_log("Database connection failed: " . $this->error);
                    die("Database connection failed. Please contact administrator.");
                }
                sleep(2); // Wait before retry
            }
        }
    }

    // ... rest of the Database class methods (same as original)
}

// Helper functions (same as original config.php)
function formatTime($datetime) {
    if (!$datetime) return '';
    return date('H:i', strtotime($datetime));
}

function formatDate($datetime) {
    if (!$datetime) return '';
    return date('Y-m-d', strtotime($datetime));
}

function formatDateTime($datetime) {
    if (!$datetime) return '';
    return date('Y-m-d H:i', strtotime($datetime));
}

function timeAgo($datetime) {
    if (!$datetime) return '';
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'Just now';
    if ($time < 3600) return floor($time/60) . ' min ago';
    if ($time < 86400) return floor($time/3600) . ' hr ago';
    return floor($time/86400) . ' day(s) ago';
}
?>
```

---

## Deployment Commands

### Build and Start
```bash
# Clone or copy your project files
git clone <your-repo> driverlog-docker
cd driverlog-docker

# Create required directories
mkdir -p logs backups docker

# Copy configuration files (create the docker configs above)

# Build and start containers
docker-compose up -d --build

# Check status
docker-compose ps

# View logs
docker-compose logs -f web
```

### Access Application
- **Application**: http://localhost/DriverLog/
- **phpMyAdmin**: http://localhost:8080/
- **Default Login**: admin / admin123

---

## Production Docker Deployment

### With SSL/HTTPS

Update `docker-compose.yml` for production:

```yaml
version: '3.8'

services:
  web:
    build: .
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./DriverLog:/var/www/html/DriverLog
      - ./logs:/var/log/driverlog
      - ./backups:/var/backups/driverlog
      - ./ssl:/etc/ssl/certs/driverlog
    depends_on:
      - db
    environment:
      - DB_HOST=db
      - DB_USER=driverlog_user
      - DB_PASS=${DB_PASSWORD}
      - DB_NAME=driver_tracking
      - DOMAIN_NAME=${DOMAIN_NAME}
    networks:
      - driverlog-network

  db:
    image: mysql:8.0
    restart: always
    environment:
      MYSQL_DATABASE: driver_tracking
      MYSQL_USER: driverlog_user
      MYSQL_PASSWORD: ${DB_PASSWORD}
      MYSQL_ROOT_PASSWORD: ${ROOT_PASSWORD}
    volumes:
      - db_data:/var/lib/mysql
      - ./database_setup.sql:/docker-entrypoint-initdb.d/database_setup.sql
    networks:
      - driverlog-network
    # Don't expose MySQL port in production
    # ports:
    #   - "3306:3306"

  # Remove phpMyAdmin in production or restrict access
  # phpmyadmin:
  #   ...

volumes:
  db_data:

networks:
  driverlog-network:
    driver: bridge
```

Create `.env` file:
```env
DB_PASSWORD=your_secure_database_password
ROOT_PASSWORD=your_secure_root_password
DOMAIN_NAME=your-domain.com
```

### SSL Configuration

Add to `Dockerfile`:
```dockerfile
# Install Certbot for SSL
RUN apt-get update && apt-get install -y certbot python3-certbot-apache

# Copy SSL configuration
COPY docker/ssl-config.conf /etc/apache2/sites-available/001-ssl.conf
RUN a2ensite 001-ssl.conf
```

---

## Docker Management Commands

### Container Management
```bash
# Start services
docker-compose up -d

# Stop services
docker-compose down

# Restart specific service
docker-compose restart web

# View logs
docker-compose logs -f web
docker-compose logs -f db

# Execute commands in container
docker-compose exec web bash
docker-compose exec db mysql -u root -p
```

### Database Operations
```bash
# Backup database
docker-compose exec db mysqldump -u root -p driver_tracking > backup.sql

# Restore database
docker-compose exec -T db mysql -u root -p driver_tracking < backup.sql

# Access MySQL
docker-compose exec db mysql -u driverlog_user -p driver_tracking
```

### Monitoring
```bash
# Container stats
docker stats

# Container health
docker-compose ps

# Disk usage
docker system df

# Clean up unused resources
docker system prune -a
```

---

## Scaling and Load Balancing

### Multiple Web Containers
```yaml
services:
  web:
    build: .
    deploy:
      replicas: 3
    # ... other config

  nginx:
    image: nginx:alpine
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./nginx.conf:/etc/nginx/nginx.conf
    depends_on:
      - web
```

### Nginx Load Balancer Config
```nginx
upstream driverlog_backend {
    server web_1:80;
    server web_2:80;
    server web_3:80;
}

server {
    listen 80;
    server_name your-domain.com;
    
    location / {
        proxy_pass http://driverlog_backend;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    }
}
```

---

## Backup and Recovery

### Automated Backup Script
Create `backup-docker.sh`:
```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="./backups"

# Create backup directory
mkdir -p $BACKUP_DIR

# Backup database
docker-compose exec -T db mysqldump -u root -p$ROOT_PASSWORD driver_tracking > $BACKUP_DIR/db_backup_$DATE.sql

# Backup application files
tar -czf $BACKUP_DIR/files_backup_$DATE.tar.gz DriverLog/

# Keep only last 7 days
find $BACKUP_DIR -name "*.sql" -mtime +7 -delete
find $BACKUP_DIR -name "*.tar.gz" -mtime +7 -delete

echo "Backup completed: $DATE"
```

### Recovery
```bash
# Restore database
docker-compose exec -T db mysql -u root -p$ROOT_PASSWORD driver_tracking < backups/db_backup_YYYYMMDD_HHMMSS.sql

# Restore files
tar -xzf backups/files_backup_YYYYMMDD_HHMMSS.tar.gz
```

---

## Troubleshooting

### Common Issues

**Container won't start:**
```bash
docker-compose logs web
docker-compose logs db
```

**Database connection issues:**
```bash
# Check if database is ready
docker-compose exec db mysql -u root -p -e "SHOW DATABASES;"

# Check network connectivity
docker-compose exec web ping db
```

**Permission issues:**
```bash
# Fix file permissions
docker-compose exec web chown -R www-data:www-data /var/www/html/DriverLog
```

**SSL issues:**
```bash
# Generate self-signed certificate for testing
docker-compose exec web openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout /etc/ssl/private/apache-selfsigned.key \
  -out /etc/ssl/certs/apache-selfsigned.crt
```

---

## Security Best Practices

1. **Use environment variables** for sensitive data
2. **Don't expose database ports** in production
3. **Use SSL/HTTPS** for production deployments
4. **Regular security updates** of base images
5. **Implement proper logging** and monitoring
6. **Use Docker secrets** for sensitive configuration
7. **Run containers as non-root** when possible
8. **Scan images** for vulnerabilities

---

Your Alliance Insurance Driver Tracking System is now ready for Docker deployment with scalability, portability, and production-ready features!
