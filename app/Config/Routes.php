<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// =========================================================================
// 1. Modul Autentikasi (khusus tamu / pengguna yang belum login)
// =========================================================================
$routes->group('', ['filter' => 'guest'], static function ($routes) {
    $routes->get('/', 'AuthController::login');
    $routes->get('login', 'AuthController::login');
    $routes->post('login', 'AuthController::processLogin');
    $routes->get('register', 'AuthController::register');
    $routes->post('register', 'AuthController::processRegister');
});

// Logout dapat dipanggil oleh pengguna yang sudah login
$routes->get('logout', 'AuthController::logout');
$routes->post('logout', 'AuthController::logout');

// =========================================================================
// 2. Modul Pelanggan / Terautentikasi (filter: auth)
// =========================================================================
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');

    // Slot integrasi modul tim lain:
    // $routes->get('rooms', 'RoomController::index');
    // $routes->get('rooms/(:num)', 'RoomController::detail/$1');
    // $routes->get('reservations', 'ReservationController::index');
    // $routes->get('reservations/create', 'ReservationController::create');
    // $routes->post('reservations', 'ReservationController::store');
});

// =========================================================================
// 3. Modul Admin (filter: admin)
// =========================================================================
$routes->group('admin', ['filter' => 'admin'], static function ($routes) {
    $routes->get('dashboard', 'AdminController::index');

    // Kelola data pengguna (lihat, cari/filter, dan hapus)
    $routes->get('users', 'AdminController::users');
    $routes->post('users/delete/(:num)', 'AdminController::deleteUser/$1');

    // Slot integrasi modul tim lain:
    // $routes->get('rooms', 'AdminController::rooms');
    // $routes->get('reservations', 'AdminController::reservations');
});
