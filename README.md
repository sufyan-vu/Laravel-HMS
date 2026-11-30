IN PRODUCTION:
Use Supervisor to keep the worker running automatically. Supervisor restarts it if it crashes or the server restarts.

Example configuration:


[program:hospital-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/hospital-system/artisan queue:work database --sleep=3 --tries=5 --timeout=30
autostart=true
autorestart=true
numprocs=1
redirect_stderr=true
stdout_logfile=/var/log/hospital-queue.log
stopwaitsecs=3600



<!-- Docker -->
<!-- On this Machine -->

docker compose up -d
<!-- Check -->

docker compose ps
<!-- You should see:
- hospital-postgres — running
- hospital-redis — running
-->

docker compose stop
<!-- Stops both services. -->

docker compose start
<!-- Starts them Again -->

docker compose logs -f
<!-- Shows their logs. -->

<!-- Important: Do not run docker compose down -v. The -v option deletes the persistent database volumes. -->



### On Linux Server
- sudo apt update
- sudo apt upgrade -y

## Install Redis & PostgreSQL
- sudo apt install postgresql postgresql-contrib redis-server -y

## Install PHP Extensions
- sudo apt install php-pgsql php-redis -y

## Enable Both Services
- sudo systemctl enable postgresql
- sudo systemctl enable redis-server

## Start Them
- sudo systemctl start postgresql
- sudo systemctl start redis-server

# Check Their Status
- sudo systemctl status postgresql
- sudo systemctl status redis-server
(Both should be running: Active)

## On Linux:-> Use Supervisor
- sudo apt install supervisor -y

# Create 
- sudo nano /etc/supervisor/conf.d/hospital-worker.conf
- Paste the Code:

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

## Activate
- sudo supervisorctl reread
- sudo supervisorctl update
- sudo supervisorctl start hospital-worker:*
