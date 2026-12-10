# CMU Dormitory Management System

The Web-Based Dormitory Management System with Rule-Based Room Allocation and Reporting centralizes housing operations at Central Mindanao University. It covers Cattleya Residence Hall, Gardenia Residence Hall, Lawaan Student Village, Mahogany Residence Hall, Rose Residence Hall, and Sunrise Residence Hall.

## Project objectives

- Let students apply online and let dormitory managers publish application forms, review submissions, and track decisions.
- Use the five criteria from [Fidan and Erdem (2021)](https://doi.org/10.1017/S1471068421000302) to assess roommate compatibility. The questionnaire covers sleep habits, cleanliness, smoking habits, room environment, and study habits.
- Generate roommate recommendations using Personalized-SRTI (Stable Roommates with Ties and Incomplete Lists). Managers review recommendations, then assign residents to available beds under the dormitory placement and capacity rules.
- Track dormitory, room, and bed inventory, current occupancy, and assignment history.
- Track bills and verify recorded payments. Publish announcements and route resident maintenance requests and complaints to managers.
- Export occupancy, billing, and resident concern reports as PDF or Excel files.

## System architecture

| Location | What lives there |
| --- | --- |
| `app/Services/` | Personalized roommate ranking, matching runs, and optional diversity comparisons |
| `app/Http/Controllers/` | Accounts, applications, form publishing, inventory, bed assignments, matching, payments, concerns, notifications, and reports |
| `app/Models/` and `database/migrations/` | Eloquent models and the database schema |
| `routes/web.php` | Named web routes and access middleware |
| `resources/views/` | Blade views grouped by module and shared components in components/ |
| `resources/css/` and `resources/js/` | Bootstrap-based portal styles, PDF styles, and the application form builder |
| `database/seeders/` | The provisional application form and six CMU dormitory records |


## Tech stack and local setup

Use PHP 8.3 with Composer, Node.js 22.12 or later, and npm. The application uses Laravel 13, Blade, Bootstrap 5.3, Vite 8, Dompdf for PDF exports, and Laravel Excel for spreadsheets. Enable PHP ZIP support for spreadsheets and the PDO driver for your database.

1. Install dependencies and build the frontend.

   ~~~sh
   composer install
   npm install && npm run build
   ~~~

2. Copy `.env.example` to `.env` and run `php artisan key:generate`. For SQLite, create an empty `database/database.sqlite` file and keep `DB_CONNECTION=sqlite`. For Laragon MySQL, create a dedicated local database and set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in .env.

3. Initialize a disposable local database. The fresh migration command drops all tables in the configured database.

   ~~~sh
   php artisan migrate:fresh --seed
   ~~~

### Run the app locally

After the initial setup, open Laragon Terminal and run:

~~~powershell
cd C:\laragon\www\CMU-Dormitory-System
php artisan serve
~~~

Keep the terminal open and visit <http://127.0.0.1:8000>. The loading screen takes guests to sign-in.

For live CSS or JavaScript updates, run `npm run dev` in a second terminal from the project folder. For approval-triggered matching and configured email notifications, run `php artisan queue:work` in a separate terminal.

### Local account setup

Students must create an account through the registration page before signing in.

`CmuDormitorySeeder.php` creates the six hall records. To try manager workflows, run `php artisan dormitory:create-manager` and enter your own credentials at the prompts. Add rooms and beds through the manager portal before testing assignments.
