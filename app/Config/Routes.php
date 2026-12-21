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
    $routes->get('rooms', 'RoomController::index');
    $routes->get('rooms/(:num)', 'RoomController::detail/$1');
    $routes->get('availability', 'RoomController::availability');
    $routes->get('availability/slots', 'RoomController::slots');
    $routes->post('availability/check', 'RoomController::checkAvailability');
    $routes->get('reservations', 'ReservationController::index');
    $routes->get('reservations/create', 'ReservationController::create');
    $routes->get('reservations/policy', 'ReservationController::policy');
    $routes->get('reservations/(:num)', 'ReservationController::detail/$1');
    $routes->post('reservations', 'ReservationController::store');
    $routes->post('reservations/(:num)/cancel', 'ReservationController::requestCancellation/$1');
    $routes->post('reservations/(:num)/reschedule', 'ReservationController::requestReschedule/$1');
    $routes->get('reservasi/(:num)/bayar', 'PembayaranController::show/$1');
    $routes->post('reservasi/(:num)/bayar/simulasi', 'PembayaranController::simulate/$1');
    $routes->get('reservasi/(:num)/kwitansi', 'PembayaranController::receipt/$1');
});

// =========================================================================
// 3. Modul Admin (filter: admin)
// =========================================================================
$routes->group('admin', ['filter' => 'admin'], static function ($routes) {
    $routes->get('dashboard', 'AdminController::index');

    // Kelola data ruangan
    $routes->get('rooms', 'AdminController::rooms');
    $routes->get('rooms/new', 'AdminController::roomForm');
    $routes->post('rooms', 'AdminController::storeRoom');
    $routes->get('rooms/(:num)/edit', 'AdminController::roomForm/$1');
    $routes->post('rooms/(:num)', 'AdminController::updateRoom/$1');
    $routes->post('rooms/(:num)/toggle-status', 'AdminController::toggleRoomStatus/$1');
    $routes->post('rooms/(:num)/delete', 'AdminController::deleteRoom/$1');

    // Kelola reservasi dan pembayaran
    $routes->get('reservations', 'AdminController::reservations');
    $routes->get('reservations/(:num)', 'AdminController::reservationDetail/$1');
    $routes->post('reservations/(:num)/cancel/approve', 'AdminController::approveCancellation/$1');
    $routes->post('reservations/(:num)/cancel/reject', 'AdminController::rejectCancellation/$1');
    $routes->post('reservations/(:num)/reschedule/approve', 'AdminController::approveReschedule/$1');
    $routes->post('reservations/(:num)/reschedule/reject', 'AdminController::rejectReschedule/$1');
    $routes->post('reservations/(:num)/delete', 'AdminController::deleteReservation/$1');

    // Kelola data pengguna (lihat, cari/filter, dan hapus)
    $routes->get('users', 'AdminController::users');
    $routes->post('users/delete/(:num)', 'AdminController::deleteUser/$1');
    $routes->post('reservations/(:num)/terima-dp', 'PembayaranController::confirmDp/$1');
    $routes->post('reservations/(:num)/lunasi', 'PembayaranController::settle/$1');
});
