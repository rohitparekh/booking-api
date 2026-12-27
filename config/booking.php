<?php

return [
    // Tax added to every invoice, as a whole percentage.
    'tax_percent' => (int) env('INVOICE_TAX_PERCENT', 0),

    // Read by the seeder only.
    'demo_admin_password' => env('DEMO_ADMIN_PASSWORD'),
    'demo_staff_password' => env('DEMO_STAFF_PASSWORD'),
];
