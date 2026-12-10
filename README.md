# Task Forge

Task Forge is a side project for experimenting with project and ticket
organization. It is built with Laravel, Inertia v3, React, Mantine, Tailwind
CSS, Wayfinder, and Pest.

## Prerequisites

- PHP 8.3 or later
- Composer
- Node.js and pnpm

## Local setup

Clone the repository, then from its root run:

```bash
composer setup
```

This script installs dependencies, creates `.env` if needed, generates the
application key, runs migrations, and builds the frontend.

## Development

Start the local Laravel, Vite, Pail, and queue processes with:

```bash
composer run dev
```

Mail uses Laravel's `log` mailer by default. To inspect messages in a local
Mailpit instance, set these values in `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

Mailpit is optional local tooling, not an application dependency. Its default
browser interface is available at <http://127.0.0.1:8025>.

## Useful commands

```bash
composer run format
```

This runs Rector, Pint (including Blade), and Biome to lint and format the PHP
and frontend code.
