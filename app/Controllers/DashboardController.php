<?php

namespace App\Controllers;

/**
 * Controller halaman utama pelanggan setelah login.
 */
class DashboardController extends BaseController
{
    public function index(): string
    {
        return view('user/dashboard');
    }
}
