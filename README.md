# FarmBook

A bookkeeping web app for farmers, built during my Full Stack Developer internship at 2 Hats Logic Solution (June–July 2026). Published with the company’s permission.

## Features
- Manage lands, labourers and labour expenses
- Record fertilizer use, crop stock, sales and other expenses
- Dashboard, reports and data export
- Login and profile management

## Built with
PHP, Laravel, MySQL, Blade, AdminLTE

## Setup
You need PHP, Composer, Node.js and MySQL.

1. Create an empty MySQL database named `farmbook`.
2. Run:
   ```
   composer install
   npm install
   npm run build
   copy .env.example .env
   php artisan key:generate
   php artisan migrate
   php artisan serve
   ```
3. Open http://127.0.0.1:8000/register and create an account.
