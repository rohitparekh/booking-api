# Daybook: a booking and invoicing API

A REST API for a small service business, with a simple admin page that uses it. All names in the sample data are invented.

**Status:** demo project. The tests pass on GitHub Actions, and the screenshots below come from the running app with its sample data. The Docker setup has not been tried yet.

![A day of bookings for two people](docs/bookings.png)

![Invoice list](docs/invoices.png)

![Generated API documentation](docs/api-docs.png)

**Live demo:** not available yet.

## What it does

- Token login for two roles, admin and staff. Admins create the accounts. There is no public sign-up.
- Customers, services and bookings, with pagination and filters.
- Blocks double bookings for the same person, even when two requests arrive together.
- Creates one invoice, with tax, from each completed booking.
- Sends confirmation emails through a queue. Mailpit catches them, so nothing leaves your machine.
- An admin page for the day's bookings, customers and invoices.

## Tech stack

Laravel, PHP 8.4, PostgreSQL, Laravel Sanctum, Pest, Scramble (OpenAPI), Mailpit and Docker.

## Set up

You need Docker.

```bash
cp .env.example .env     # then set the three passwords
docker compose build
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate --seed
docker compose up
```

| Address | What it is |
|---|---|
| http://localhost:8000 | Admin page. Log in as `admin@example.com` or `staff@example.com` with the passwords from `.env` |
| http://localhost:8000/docs/api | OpenAPI documentation, generated from the code |
| http://localhost:8025 | Mailpit, which shows the confirmation emails |

## Tests

```bash
docker compose exec db createdb -U booking booking_test   # once
docker compose exec app composer test
docker compose exec app composer lint
```

The tests cover permissions, double bookings, validation and invoice totals. GitHub Actions runs them on every pull request.

## Endpoints

| Endpoint | Who can use it |
|---|---|
| `POST /api/login` | Anyone, up to 5 attempts a minute |
| `GET /api/me`, `POST /api/logout` | Admin, staff |
| `GET /api/staff` | Admin, staff |
| `POST /api/staff` | Admin |
| `GET, POST /api/customers`, `GET, PUT /api/customers/{id}` | Admin, staff |
| `DELETE /api/customers/{id}` | Admin |
| `GET /api/services`, `GET /api/services/{id}` | Admin, staff |
| `POST /api/services`, `PUT, DELETE /api/services/{id}` | Admin |
| `GET, POST /api/bookings`, `GET, PUT /api/bookings/{id}` | Admin; staff for their own |
| `POST /api/bookings/{id}/complete`, `/cancel`, `/invoice` | Admin; staff for their own |
| `GET /api/invoices`, `GET /api/invoices/{id}` | Admin; staff for their own |
| `POST /api/invoices/{id}/pay` | Admin |

Errors are always JSON with a `message`. Invalid input (422) also has `errors` for each field. Conflicts, such as a double booking, return 409.

## Design decisions

- **The database prevents double bookings.** A PostgreSQL exclusion constraint refuses overlapping times for the same person. A check in PHP alone would leave a gap between checking and saving.
- **Bookings keep their price.** Changing a service later does not change old bookings or invoices.
- **Money is stored in whole cents,** which avoids rounding errors from decimal numbers.
- **Times are stored in UTC.** Requests must include a time zone offset, so there is no guessing.
- **The admin page is plain HTML, CSS and JavaScript.** It uses the same public API as any other client and needs no build step.

## Known limits

- Any time can be booked. There are no opening hours or days off.
- Rescheduling and cancelling do not send an email.
- Email times are shown in UTC.
- Invoice numbers can have gaps, which some countries do not allow.
- An invoice has one line and one tax rate, and no currency is set.
- The admin page lists at most 100 people, customers and services in its forms, and 100 bookings a day.
- The Docker setup uses Laravel's development server and is not meant for production.
