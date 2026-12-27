<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** Page size for list endpoints: ?per_page=50, up to 100. */
    protected function perPage(Request $request): int
    {
        $request->validate(['per_page' => ['integer', 'between:1,100']]);

        return $request->integer('per_page', 20);
    }
}
