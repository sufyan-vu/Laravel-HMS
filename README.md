Laravel-HMS

A Laravel-based backend application designed to serve the Hospital Management System (HMS) Flutter Android application.

Overview

Laravel-HMS provides the backend services and infrastructure required by the Hospital Management System mobile application.

Technologies Used
Backend: Laravel (PHP)
Mobile Application: Flutter
Database: PostgreSQL
Queue & Cache: Redis
Containerization: Docker & Docker Compose
Queue Management: Laravel Queue & Supervisor
Docker Setup
Start Services
bash
docker compose up -d

Check Running Containers
bash
docker compose ps


You should see the following services running:

hospital-postgres
hospital-redis
Stop Services
bash
docker compose stop

Start Stopped Services
bash
docker compose start

View Logs
bash
docker compose logs -f


Important: Do not run docker compose down -v unless you intentionally want to delete persistent database volumes.

Linux Server Setup
1. Update Packages
bash
sudo apt update
sudo apt upgrade -y

2. Install PostgreSQL and Redis
bash
sudo apt install postgresql postgresql-contrib redis-server -y

3. Install PHP Extensions
bash
sudo apt install php-pgsql php-redis -y

4. Enable Services
bash
sudo systemctl enable postgresql
sudo systemctl enable redis-server

5. Start Services
bash
sudo systemctl start postgresql
sudo systemctl start redis-server

6. Check Service Status
bash
sudo systemctl status postgresql
sudo systemctl status redis-server


Both services should show Active (running).

Laravel Queue Configuration

Laravel queues handle background jobs asynchronously.

Production Setup Using Supervisor

Supervisor keeps Laravel queue workers running automatically and restarts them if they crash or the server restarts.

1. Install Supervisor
bash
sudo apt install supervisor -y

2. Create Supervisor Configuration
bash
sudo nano /etc/supervisor/conf.d/hospital-worker.conf

3. Add Configuration

The following example uses Redis as the queue connection:

ini
[program:hospital-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/hospital-system/artisan queue:work redis --sleep=1 --tries=5 --timeout=30
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/hospital-system/storage/logs/worker.log
stopwaitsecs=3600


Note: Make sure /var/www/hospital-system matches your actual Laravel project directory and that your Laravel queue connection is configured to use Redis.

4. Activate Supervisor
bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start hospital-worker:*

5. Check Worker Status
bash
sudo supervisorctl status

Alternative: Database Queue

If you use Laravel's database queue driver instead of Redis, use this worker command in your Supervisor configuration:

ini
command=php /var/www/hospital-system/artisan queue:work database --sleep=3 --tries=5 --timeout=30


Choose the queue driver that matches your Laravel .env configuration.

Important Notes
Configure your database credentials in the .env file.
Make sure PostgreSQL and Redis are running before starting queue workers.
Run Laravel migrations when setting up a new environment.
Ensure the Laravel storage and bootstrap/cache directories have appropriate permissions.
Never commit your .env file or expose application secrets.
Project

Laravel-HMS – Backend services for a Flutter-based Hospital Management System.