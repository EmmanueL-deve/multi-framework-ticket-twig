# Twig Ticket App — EMIRATE (PHP + Twig)

This is the **Twig** (PHP) implementation of the Multi-Framework Ticket Web App challenge.
It mirrors the React and Vue versions and includes:
- Landing page with wavy hero and decorative circles
- Auth (Login/Signup) using server-side users + session
- Dashboard (stats) and Ticket Management (CRUD) stored in `/data/tickets.json`
- Consistent layout, colors, and responsive styles

## Quick start (development)

Requirements:
- PHP 8.0+
- Composer

1. Install Composer dependencies
```bash
composer install
```

2. Run the built-in PHP server from the `src` folder:
```bash
php -S localhost:8080 -t public ../src/index.php
```

3. Open http://localhost:8080 in your browser.

## Notes
- Seed data: `/data/tickets.json` and `/data/users.json` (test user: `test@emirate.com`, password: `password123` hashed)
- For production, use proper database and secure password storage.

## Files of interest
- `src/index.php` — front controller and route handling
- `templates/` — Twig templates
- `public/assets/` — SVGs and CSS
- `data/` — tickets.json and users.json (mock DB)

## License & credits
Built for HNG Internship challenge by **EMIRATE**.
