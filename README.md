<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Brother Deyb: safe QA and upgrade

Run all isolated backend checks, build, and offline browser UI checks using:

```powershell
powershell -ExecutionPolicy Bypass -File tests/run-safe.ps1
```

The PHP feature tests only run against a disposable in-memory database; they never reset the local MySQL store or demo. The browser audit uses fixtures and intercepted network requests; it does not create live transactions. Screenshots are written to `storage/qa-audit/new`.

Before applying the store integrity migration, back up the existing database and verify that any required historical data has been restored. Run `php artisan migrate` only against the intended, verified database. On a deliberately fresh installation, provision the administrator with `php artisan store:admin`. Do not run `migrate:fresh` or the demo seeder against a store database containing real records.

## Local project presentation

Start Apache and MySQL in XAMPP. The actual project database is `brotherdeyb`, managed at http://localhost/phpmyadmin/.

**START-LOCAL.cmd** (or the original **START-DEMO.cmd**) launches this same project against the normal local MySQL database, using the compiled frontend. It does not create a separate demonstration environment or insert data on startup.

- Storefront: http://127.0.0.1:8011/
- Admin: http://127.0.0.1:8011/deployed12292026

The local catalogue contains 25 illustrative in-stock watch listings and five pre-order watch listings, with opening inventory records. In Inventory > Add/Edit watch > Listing type, select In stock for on-hand goods or Pre-order for reservation slots. The available quantity is the number of units or pre-order slots available. Zero availability hides the listing from the storefront. No sample orders, payment history, expenses, or gallery posts were inserted. Sample watch prices, costs, and illustrations are for presentation, not verified commercial inventory.

If no administrator exists, use `php artisan store:admin` from the project folder to choose an administrator password. The local administrator is provisioned separately, with a password stored as a hash. Do not share or reuse the development password in production.

The earlier separate SQLite demo files are retained as archives only. The previous `scripts/start-demo.ps1` is an optional isolated legacy presentation launcher; do not use it for the actual project. The SQL schema and legacy archive exports are stored privately in `storage`; never re-import them over an existing database.

### Storefront revisions (December 29, 2026)

With XAMPP MySQL running, back up the existing `brotherdeyb` database and run `php artisan migrate` in the project directory. The revision migration adds the optional Facebook URL to transaction posts and the limited-edition flag and previous selling price to watches. It does not reset existing inventory, orders or posts.

Use Sold Gallery > Add/Edit post to supply or remove a Facebook post URL. Use Add/Edit watch > Edition to mark a limited edition. The storefront filters by edition and availability, and displays the previous price only once a selling price has actually changed. The approved logo is stored in `public/bd-logo-new.png`.

## Store staff account

Run `php artisan migrate` against the intended store database after backing it up. Then use `php artisan store:staff` to create `staff@store.local`, or `php artisan store:staff employee@example.com` to choose another email. The command prompts for a password and confirms it without displaying the password; it never changes an existing account.

Sign in at the existing admin URL with the account email and password. The existing administrator retains full access; staff lands on Inventory and can manage all other sections, including Sales & expenses (cost and profit data), but cannot access the Dashboard or its Excel export. Ordinary users are not granted management permissions by this migration.
