# DocDialy Backend V2

## Installation

1. Please check the official laravel installation guide for server requirements before you start. [Official Documentation](https://laravel.com/docs/5.4/installation#installation)
2. Official documentation for multi tenancy package we're using [Multitenancy For Laravel](https://tenancyforlaravel.com/docs/)

Install all the dependencies using composer

    composer install

Copy the example env file and make the required configuration changes in the .env file

    cp .env.example .env

Generate a new application key

    php artisan key:generate

Generate a new secret key (JWT)

    php artisan jwt:secret

Configure database connection in .env file

    DB_CONNECTION=pgsql
    DB_HOST=127.0.0.1
    DB_PORT=5432
    DB_DATABASE=database_name
    DB_USERNAME=database_username
    DB_PASSWORD=database_password

Run the database migrations

    php artisan migrate --seed

Create your first tenant

    php artisan tenants:create -d tenantName.localhost

Start the local development server

    php artisan serve

You can now test the api from http://tenantName.localhost:8000/api/...

---

##Run Application with Docker

### Pre-requisites

- Docker running on the host machine.
- Docker compose running on the host machine.
- Basic knowledge of Docker.

### Run

Clone the repo

    git clone git@ssh.dev.azure.com:v3/avaliance/MyPrisme/myPrisme-backend-v2

Change directory

    cd myPrisme-backend-v2

Build and run the Docker containers

    docker-compose up -d

This builds the containers and runs them in the background, while this

    docker-compose up

builds the containers to outputs their logs to the console.

Install Application

    docker exec application_app_1 sh install.sh

- You should be able to visit your app at http://localhost:2020

- To visit documentation http://localhost:2020/api/documentation

- The BaseUrl of Cabinet is http://cabinet.localhost:2020/api/tenant

To stop the containers run `docker-compose kill`, and to remove them run `docker-compose rm`

---

## Folders

- `app` - Contains all the Eloquent models
- `app/Http/Controllers` - Contains all the laravel auth controllers
- `app/Api/Back/V1/Controllers/` - Contains all the laravel API BACKEND controllers
- `app/Api/Front/V1/Controllers/` - Contains all the laravel API FRONTEND controllers
- `app/Http/Middleware` - Contains the JWT auth middleware
- `config` - Contains all the application configuration files
- `database/migrations` - Contains all the database migrations for CENTRAL APP
- `database/migrations/tenant` - Contains all the database migrations for tenant
- `database/seeds` - Contains the database seeder
- `routes` - Contains all the routes files

### Separate File for Routes

- For CENTRAL APP : All the API routes can be found in the `routes/api.php` file. This also follow the Laravel convention.
- For Tenanr APP : All the API routes can be found in the `routes/tenant.php` file.

## Tests

In order to run tests:

- be sure to have the PDO sqlite extension installed in your environment;

- run `composer test`;
  _This command will run tests and generate clover xml report that will be converted to Azure Pipeline coverage later_

- run `composer test:coverage`
  _This command will run tests and generate html reports that you can see locally_

## Troubleshooting

### Problem:

I get **Could not get any response** in postman when sending requests to the server

### Solution:

Go to Postman settings -> Proxy, Enable **Global Proxy Configuration** and check HTTP & HTTPS then configure the proxy input with localhost:8000 and Try again.

---
