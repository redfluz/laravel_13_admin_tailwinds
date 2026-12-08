# Redfluz CRUD — PHP

Redfluz is a Laravel, React, and Tailwind CSS CRUD application with role-based page permissions, activity history, direct messages, and self-service profile settings.

- YouTube: [youtube.com/@redfluz](https://youtube.com/@redfluz)
- GitHub: [github.com/redfluz](https://github.com/redfluz)

## Local setup

Requirements: PHP and Composer, Node.js 22.18+ (or 24.11+/26+), and the database configured in `.env`.

```sh
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
composer run dev
```

Run `composer run dev` to start development; it invokes `php artisan dev` to run the Laravel server, queue worker, and Vite. Open [http://localhost:8000](http://localhost:8000). The `migrate:fresh` command resets the configured database before seeding it.

If message attachments (images or documents) don't appear, run `php artisan storage:link` to link `storage/app/public` into `public/storage`.
The seeded accounts use `password`:

| Role | Email |
| --- | --- |
| Administrator | `admin@example.com` |
| Content Manager | `manager@example.com` |
| Read Only | `viewer@example.com` |

## License

Redfluz-authored project code is licensed for hobby and other noncommercial use under [PolyForm Noncommercial 1.0.0](https://polyformproject.org/licenses/noncommercial/1.0.0). Commercial use requires separate written permission from Redfluz. Third-party dependencies retain their own licenses. See `LICENSE` for the license notice.
