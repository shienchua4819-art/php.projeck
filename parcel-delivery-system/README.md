# ParcelTrack — Parcel Delivery Management System

A complete parcel delivery / rider-tracking system built with **native PHP**,
**MySQL**, **HTML/CSS**, and **vanilla JavaScript + AJAX**. No frontend
framework, no PHP framework, no Bootstrap — everything is hand-built.

## Features

- Admin & Delivery Rider roles with session-based auth and RBAC
- Live GPS tracking (browser Geolocation API) with a Leaflet map on the
  admin side, polled/pushed every 15 seconds
- Route history replay for any rider on any past date
- Parcel CRUD, auto-generated tracking numbers, rider assignment
- Delivery status workflow: Pending → Out for Delivery → Delivered / Failed
- Proof-of-delivery photo capture (device camera via `getUserMedia`, with
  client-side compression before upload) or gallery upload
- Dashboard with live stats, searchable/filterable data tables
- Activity log / audit trail, CSV report export
- CSRF protection, prepared statements everywhere, hashed passwords,
  file-upload validation, `.htaccess` hardening on sensitive folders

## Folder Structure

```
parcel-delivery-system/
├── admin/              Admin pages (dashboard, parcels, riders, tracking, reports, logs)
├── rider/               Rider pages (dashboard, history, profile)
├── api/                 AJAX/JSON endpoints consumed by the front-end JS
├── assets/
│   ├── css/              style.css (shared), admin.css, rider.css
│   ├── js/                ajax.js, tracking.js, admin.js, rider.js, page-specific scripts
│   └── uploads/           delivery_photos/, profile_photos/ (writable)
├── config/              config.php, database.php
├── includes/            auth.php, functions.php, csrf.php, shared page headers/footers
├── database/            schema.sql
├── login.php / logout.php / index.php
```

## Setup

1. **Create the database.** Import the schema (also creates 3 demo accounts):
   ```
   mysql -u root -p < database/schema.sql
   ```

2. **Configure the connection.** Edit `config/database.php` if your MySQL
   user/password differ from the defaults (`root` / empty password).

3. **Point your web server** (Apache/XAMPP/etc.) at this folder so it's
   reachable at `/parcel-delivery-system/` — that path is hard-coded in
   `config/config.php` (`BASE_URL`) and in the JS API calls. If you deploy
   under a different path, update `BASE_URL` in `config/config.php` and the
   `/parcel-delivery-system/...` prefixes inside `assets/js/*.js`.

4. **Make the uploads folder writable** by the web server:
   ```
   chmod -R 755 assets/uploads
   ```

5. **Open** `http://localhost/parcel-delivery-system/login.php`.

### Demo accounts

| Role   | Username | Password       |
|--------|----------|----------------|
| Admin  | admin    | Password123!   |
| Rider  | rider01  | Password123!   |
| Rider  | rider02  | Password123!   |

Change these passwords (or the accounts) before using this in production.

## Notes

- The rider dashboard requests camera and location permissions — serve the
  app over **HTTPS** (or `localhost`) in production, since browsers block
  `getUserMedia`/`geolocation` on plain HTTP for any other origin.
- GPS pings are pushed every `LOCATION_UPDATE_INTERVAL` seconds (default 15,
  configurable in `config/config.php`) while a rider is toggled Online, and
  stored both as the rider's "current position" and as a row in
  `rider_locations` for route history.
- `display_errors` is off by default (see `config/config.php`); check your
  PHP error log while developing.
