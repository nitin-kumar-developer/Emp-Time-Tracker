# TTMS Deployment Guide

## Prerequisites
- PHP 8.1 or higher
- MySQL 8.0 or higher
- Composer
- Node.js and npm (for frontend assets)
- Python 3.8+ (for desktop client)

## Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd ttms
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Install Node.js dependencies**
   ```bash
   npm install
   ```

4. **Environment Configuration**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Update `.env` with your database credentials:
   ```
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=ttms
   DB_USERNAME=root
   DB_PASSWORD=codefire
   ```

5. **Database Setup**
   ```bash
   php artisan migrate
   php artisan db:seed  # If seeders are available
   ```

6. **Build Assets**
   ```bash
   npm run build
   ```

## Cron Job Setup

The application requires scheduled tasks for automated report generation. Set up the following cron job:

```bash
# Edit crontab
crontab -e

# Add this line to run Laravel scheduler every minute
* * * * * cd /path-to-your-project/ttms && php artisan schedule:run >> /dev/null 2>&1
```

This will automatically run:
- Weekly productivity reports every Monday at 9:00 AM
- Monthly productivity reports on the 1st of each month at 9:00 AM

## Web Server Configuration

### Apache
Ensure `mod_rewrite` is enabled and create a virtual host:

```apache
<VirtualHost *:80>
    ServerName ttms.local
    DocumentRoot /path/to/ttms/public

    <Directory /path/to/ttms/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### Nginx
```nginx
server {
    listen 80;
    server_name ttms.local;
    root /path/to/ttms/public;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
```

## SSL Configuration (Production)

For production deployment, configure SSL:

```bash
# Using Let's Encrypt
sudo certbot --apache -d ttms.yourdomain.com
# or
sudo certbot --nginx -d ttms.yourdomain.com
```

## Desktop Client Deployment

The desktop client requires Python and tkinter:

```bash
cd ttms_desktop
pip install -r requirements.txt
python app.py  # Run the desktop client
```

## Backup Strategy

Set up automated backups for the database:

```bash
# Add to crontab for daily backups at 2 AM
0 2 * * * mysqldump -u root -p ttms > /path/to/backups/ttms_$(date +\%Y\%m\%d).sql
```

## Monitoring

Consider setting up monitoring for:
- Laravel logs: `storage/logs/laravel.log`
- PHP errors
- Database connections
- Disk space usage

## Production Checklist

- [ ] Environment variables configured
- [ ] Database migrated and seeded
- [ ] Assets compiled
- [ ] Cron jobs configured
- [ ] SSL certificate installed
- [ ] File permissions set correctly
- [ ] Backup strategy implemented
- [ ] Monitoring set up

## Troubleshooting

### Common Issues

1. **Permission denied errors**
   ```bash
   chown -R www-data:www-data storage bootstrap/cache
   chmod -R 775 storage bootstrap/cache
   ```

2. **Cron jobs not running**
   - Check cron logs: `grep CRON /var/log/syslog`
   - Ensure paths are absolute in crontab
   - Test manually: `php artisan schedule:run`

3. **Database connection issues**
   - Verify credentials in `.env`
   - Check MySQL service status
   - Ensure user has proper permissions

## Support

For issues or questions, check:
- Laravel documentation: https://laravel.com/docs
- Application logs: `storage/logs/laravel.log`
- Database logs