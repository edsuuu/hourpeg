# hourpeg

Online booking for salons, studios, clinics and workshops. Customers pick a service, who, a day and a free time on their phone, with no account. Two customers never get the same time. Many businesses share one installation, each on its own subdomain, isolated from each other.

Laravel 13, Livewire 4, SQLite by default, MySQL by environment variable (the test suite passes on MySQL 8.4 in CI). The interface is in Brazilian Portuguese only. MIT license. [Try a sample booking](https://edsuuu.github.io/hourpeg/) · [Português](README.md)

## Quick start

Requires PHP 8.4, Composer 2, Node 22.12+ and Git.

```bash
git clone https://github.com/edsuuu/hourpeg.git
cd hourpeg
composer setup   # prints the demo owners' passwords once
composer dev
```

Open `http://localhost:8000` and `http://studio-demo.localhost:8000`.

For hosting (wildcard DNS, `APP_URL`, `php artisan admin:create` to create the first administrator, queue, scheduler) and the list of known limits, see the [Portuguese README](README.md#hospedar).
