<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400;600;800&display=swap">
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
    <script type="module" src="{{ asset('admin.js') }}"></script>
</head>
<body>
    <main id="login" class="login" hidden>
        <form id="login-form" method="post" class="stack">
            <h1>{{ config('app.name') }}</h1>
            <p class="muted">Log in to see today's bookings.</p>
            <p class="error" role="alert" hidden></p>
            <label>Email <input name="email" type="email" autocomplete="username" required></label>
            <label>Password <input name="password" type="password" autocomplete="current-password" required></label>
            <button>Log in</button>
        </form>
    </main>

    <div id="app" hidden>
        <header class="bar">
            <strong class="brand">{{ config('app.name') }}</strong>
            <nav aria-label="Main">
                <a href="#bookings">Bookings</a>
                <a href="#customers">Customers</a>
                <a href="#invoices">Invoices</a>
            </nav>
            <span id="who"></span>
            <button id="logout" class="link">Log out</button>
        </header>

        <p id="notice" class="notice" role="status"></p>

        <main>
            <section id="bookings" aria-labelledby="day-title" hidden>
                <div class="title-row">
                    <h1 id="day-title">Bookings</h1>
                    <div class="day-picker">
                        <button id="previous-day" class="quiet" aria-label="Previous day">&larr;</button>
                        <input id="day" type="date" aria-label="Day">
                        <button id="next-day" class="quiet" aria-label="Next day">&rarr;</button>
                    </div>
                </div>
                <div id="schedule" class="schedule"></div>

                <form id="booking-form" class="panel">
                    <h2>New booking</h2>
                    <p class="error" role="alert" hidden></p>
                    <div class="fields">
                        <label>Customer <select name="customer_id" required></select></label>
                        <label>Service <select name="service_id" required></select></label>
                        <label>With <select name="staff_id" required></select></label>
                        <label>Start <input name="starts_at" type="datetime-local" required></label>
                    </div>
                    <button>Book</button>
                </form>
            </section>

            <section id="customers" aria-labelledby="customers-title" hidden>
                <h1 id="customers-title">Customers</h1>
                <div id="customer-list"></div>
                <form id="customer-form" class="panel">
                    <h2>New customer</h2>
                    <p class="error" role="alert" hidden></p>
                    <div class="fields">
                        <label>Name <input name="name" maxlength="100" required></label>
                        <label>Email <input name="email" type="email" required></label>
                        <label>Phone (optional) <input name="phone" type="tel" maxlength="30"></label>
                    </div>
                    <button>Add customer</button>
                </form>
            </section>

            <section id="invoices" aria-labelledby="invoices-title" hidden>
                <h1 id="invoices-title">Invoices</h1>
                <div id="invoice-list"></div>
            </section>
        </main>
    </div>
</body>
</html>
