# LabelStock

B2B *vitrin* (showcase / marketplace) for surplus & overstock adhesive-label stock,
plus related products (thermal-transfer ribbons, printers, barcode scanners,
accessories). Buyers discover stock by filtering on technical parameters
(type, liner, core size, adhesive, width, ...).

Stack: **Laravel 11 · Livewire 3 · MySQL**.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
# configure DB_* in .env, then:
php artisan migrate
npm install && npm run dev
php artisan serve
```

See `CLAUDE.md` for project vision, architecture, and the phased build plan.
# labelstock
