// A small admin page for the API. It has no build step and no dependencies.

const $ = (selector, root = document) => root.querySelector(selector);

// Kept for this browser tab only.
const TOKEN_KEY = 'daybook-token';

let user = null;

// --- API -------------------------------------------------------------------

class ApiError extends Error {}

async function api(path, { method = 'GET', body } = {}) {
    const token = sessionStorage.getItem(TOKEN_KEY);
    const response = await fetch(`/api/${path}`, {
        method,
        headers: {
            Accept: 'application/json',
            ...(body && { 'Content-Type': 'application/json' }),
            ...(token && { Authorization: `Bearer ${token}` }),
        },
        body: body && JSON.stringify(body),
    }).catch(() => {
        throw new ApiError('Could not reach the server. Check your connection and try again.');
    });

    if (response.status === 401) showLogin();
    if (response.status === 204) return null;

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const details = Object.values(data.errors ?? {}).flat();
        throw new ApiError(details.join(' ') || data.message || 'Something went wrong. Try again.');
    }
    return data;
}

// --- Building the page -------------------------------------------------------

/** Text is always added as text, never as HTML, so saved data cannot run code. */
function element(tag, props = {}, ...children) {
    const node = Object.assign(document.createElement(tag), props);
    node.append(...children.filter((child) => child !== null));
    return node;
}

const money = (cents) => (cents / 100).toLocaleString(undefined, { minimumFractionDigits: 2 });
const time = (iso) => new Date(iso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
const date = (iso) => new Date(iso).toLocaleDateString([], { day: 'numeric', month: 'short', year: 'numeric' });

function notify(message) {
    $('#notice').textContent = message;
}

/** A button that runs a request, then reloads the current view. */
function actionButton(label, path, done) {
    const button = element('button', { type: 'button', className: 'quiet', textContent: label });
    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            await api(path, { method: 'POST' });
            await showView();
            notify(done);
        } catch (error) {
            notify(error.message);
            button.disabled = false;
        }
    });
    return button;
}

function table(headings, rows) {
    const header = headings.map((heading) => element('th', { scope: 'col', textContent: heading }));
    const body = rows.map((cells) => element('tr', {}, ...cells.map((cell) => element('td', {}, cell))));
    return element(
        'div',
        { className: 'table-wrap' },
        element('table', {}, element('thead', {}, element('tr', {}, ...header)), element('tbody', {}, ...body)),
    );
}

function pager(meta, load) {
    if (meta.last_page === 1) return null;

    const step = (label, page) => {
        const button = element('button', { type: 'button', className: 'quiet', textContent: label });
        button.disabled = page < 1 || page > meta.last_page;
        button.addEventListener('click', () => load(page).catch((error) => notify(error.message)));
        return button;
    };
    return element(
        'div',
        { className: 'pager' },
        step('Previous', meta.current_page - 1),
        `Page ${meta.current_page} of ${meta.last_page}`,
        step('Next', meta.current_page + 1),
    );
}

/** Sends a form to `save` and shows any error above its fields. */
function handleForm(form, save) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const error = $('.error', form);
        const button = $('button', form);
        error.hidden = true;
        button.disabled = true;
        try {
            await save(Object.fromEntries(new FormData(form)));
        } catch (problem) {
            error.textContent = problem.message;
            error.hidden = false;
        } finally {
            button.disabled = false;
        }
    });
}

// --- Bookings ----------------------------------------------------------------

/** yyyy-mm-dd in the visitor's own time zone. */
function dayValue(day) {
    const two = (number) => String(number).padStart(2, '0');
    return `${day.getFullYear()}-${two(day.getMonth() + 1)}-${two(day.getDate())}`;
}

function selectedDay(offset = 0) {
    const [year, month, day] = $('#day').value.split('-').map(Number);
    return new Date(year, month - 1, day + offset);
}

async function loadBookings() {
    const range = new URLSearchParams({
        from: selectedDay().toISOString(),
        to: selectedDay(1).toISOString(),
        per_page: 100,
    });
    const [bookings, staff, customers, services] = await Promise.all([
        api(`bookings?${range}`),
        api('staff?per_page=100'),
        api('customers?per_page=100'),
        api('services?active=1&per_page=100'),
    ]);
    // Staff can only see and make their own bookings.
    const people = user.role === 'admin' ? staff.data : [user];

    $('#day-title').textContent = selectedDay().toLocaleDateString([], {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });
    $('#schedule').replaceChildren(
        ...people.map((person) => staffColumn(person, bookings.data.filter((item) => item.staff.id === person.id))),
    );

    const form = $('#booking-form');
    fillSelect(form.elements.customer_id, customers.data, (item) => item.name);
    fillSelect(form.elements.service_id, services.data, (item) =>
        `${item.name}, ${item.duration_minutes} min, ${money(item.price_cents)}`);
    fillSelect(form.elements.staff_id, people, (item) => item.name);
}

function staffColumn(person, bookings) {
    return element(
        'div',
        { className: 'column' },
        element('h2', { textContent: person.name }),
        bookings.length > 0
            ? element('ol', {}, ...bookings.map(bookingCard))
            : element('p', { className: 'muted', textContent: 'No bookings this day.' }),
    );
}

function bookingCard(booking) {
    const actions = [];
    if (booking.status === 'confirmed') {
        actions.push(
            actionButton('Complete', `bookings/${booking.id}/complete`, 'Booking completed.'),
            actionButton('Cancel', `bookings/${booking.id}/cancel`, 'Booking cancelled.'),
        );
    }
    if (booking.status === 'completed' && !booking.invoice_id) {
        actions.push(actionButton('Create invoice', `bookings/${booking.id}/invoice`, 'Invoice created.'));
    }
    const status = booking.invoice_id ? 'completed and invoiced' : booking.status;

    return element(
        'li',
        { className: `booking ${booking.status}` },
        element('time', {
            dateTime: booking.starts_at,
            textContent: `${time(booking.starts_at)} to ${time(booking.ends_at)}`,
        }),
        element('h3', { textContent: booking.customer.name }),
        element('p', { textContent: `${booking.service.name}, ${status}` }),
        actions.length > 0 ? element('div', { className: 'actions' }, ...actions) : null,
    );
}

function fillSelect(select, items, label) {
    const previous = select.value;
    select.replaceChildren(...items.map((item) => new Option(label(item), item.id)));
    if (items.some((item) => String(item.id) === previous)) select.value = previous;
}

function moveDay(days) {
    $('#day').value = dayValue(selectedDay(days));
    showView();
}

// --- Customers and invoices --------------------------------------------------

async function loadCustomers(page = 1) {
    const { data, meta } = await api(`customers?page=${page}`);
    const content = data.length > 0
        ? table(['Name', 'Email', 'Phone'], data.map((item) => [item.name, item.email, item.phone ?? 'None']))
        : element('p', { className: 'panel', textContent: 'No customers yet. Add the first one below.' });

    $('#customer-list').replaceChildren(...[content, pager(meta, loadCustomers)].filter(Boolean));
}

async function loadInvoices(page = 1) {
    const { data, meta } = await api(`invoices?page=${page}`);
    const rows = data.map((invoice) => [
        invoice.number,
        invoice.customer_name,
        invoice.service_name,
        date(invoice.issued_at),
        element('div', { className: 'number', textContent: money(invoice.total_cents) }),
        invoice.status === 'issued' && user.role === 'admin'
            ? actionButton('Mark as paid', `invoices/${invoice.id}/pay`, `${invoice.number} marked as paid.`)
            : invoice.status,
    ]);
    const content = data.length > 0
        ? table(['Number', 'Customer', 'Service', 'Issued', 'Total', 'Status'], rows)
        : element('p', { className: 'panel', textContent: 'No invoices yet. Complete a booking, then create one.' });

    $('#invoice-list').replaceChildren(...[content, pager(meta, loadInvoices)].filter(Boolean));
}

// --- Navigation and login ------------------------------------------------------

const views = { bookings: loadBookings, customers: loadCustomers, invoices: loadInvoices };

async function showView() {
    const name = location.hash.slice(1) in views ? location.hash.slice(1) : 'bookings';

    for (const view of Object.keys(views)) $(`#${view}`).hidden = view !== name;
    for (const link of document.querySelectorAll('.bar a')) {
        if (link.hash === `#${name}`) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
    }

    notify('Loading…');
    try {
        await views[name]();
        notify('');
    } catch (error) {
        notify(error.message);
    }
}

function showLogin() {
    sessionStorage.removeItem(TOKEN_KEY);
    user = null;
    $('#app').hidden = true;
    $('#login').hidden = false;
}

function showApp(loggedInUser) {
    user = loggedInUser;
    $('#who').textContent = `${user.name} (${user.role})`;
    $('#login').hidden = true;
    $('#app').hidden = false;
    return showView();
}

handleForm($('#login-form'), async (credentials) => {
    const { token, user: loggedInUser } = await api('login', { method: 'POST', body: credentials });
    sessionStorage.setItem(TOKEN_KEY, token);
    $('#login-form').reset();
    await showApp(loggedInUser);
});

handleForm($('#booking-form'), async ({ starts_at: start, ...booking }) => {
    // The API wants a time with an offset and no milliseconds.
    const startsAt = new Date(start).toISOString().replace('.000Z', 'Z');
    await api('bookings', { method: 'POST', body: { ...booking, starts_at: startsAt } });

    $('#day').value = start.slice(0, 10);
    await showView();
    notify('Booking saved. A confirmation email is on its way.');
});

handleForm($('#customer-form'), async (customer) => {
    await api('customers', { method: 'POST', body: customer });
    $('#customer-form').reset();
    await showView();
    notify('Customer added.');
});

$('#logout').addEventListener('click', async () => {
    await api('logout', { method: 'POST' }).catch(() => {});
    showLogin();
});
$('#previous-day').addEventListener('click', () => moveDay(-1));
$('#next-day').addEventListener('click', () => moveDay(1));
$('#day').addEventListener('change', () => $('#day').value && showView());
window.addEventListener('hashchange', () => user && showView());

$('#day').value = dayValue(new Date());

if (sessionStorage.getItem(TOKEN_KEY)) {
    api('me').then(({ data }) => showApp(data), showLogin);
} else {
    showLogin();
}
