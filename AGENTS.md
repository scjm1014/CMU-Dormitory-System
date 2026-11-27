# CMU Dormitory Management System

- Use PHP 8.3, Laravel 13, Blade, Bootstrap 5.3, and Vite. Check installed PHP dependencies with Composer and JavaScript dependencies in package.json before using package APIs.
- Follow sibling files and reuse existing controllers, services, and Blade components. Use named routes. Preserve existing migrations, route names, and workflows. Ask before changing dependencies.
- Keep shared Blade markup in resources/views/components and browser assets in resources/css and resources/js. Keep PDF styles compatible with Dompdf.
- Use Artisan generators for new Laravel classes. Pass --no-interaction for unattended commands. Use typed PHP methods, descriptive names, and braces for control structures.
- Use PHPUnit and existing factories for tests. Run the relevant tests with php artisan test --compact. Run vendor/bin/pint --dirty --format agent after editing PHP and npm run build after editing frontend assets.
- Read applicable .ai/rules before changes if that directory exists. Keep local secrets in the ignored .env and project notes in docs/.
