<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Public Catalog & Homepage
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// Authentication
$routes->get('login', 'AuthController::login');
$routes->post('auth/login', 'AuthController::processLogin');
$routes->get('register', 'AuthController::register');
$routes->post('auth/register', 'AuthController::processRegister');
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);
$routes->get('forgot-password', 'AuthController::forgotPassword');
$routes->post('forgot-password', 'AuthController::sendResetLink');
$routes->get('reset-password/(:segment)', 'AuthController::resetPassword/$1');
$routes->post('reset-password', 'AuthController::processResetPassword');

// Customer Portal (authenticated)
$routes->group('customer', ['filter' => 'auth'], static function ($routes) {
    $routes->get('dashboard', 'CustomerController::index');
    $routes->get('profile', 'CustomerController::profile');
    $routes->post('profile', 'CustomerController::updateProfile');
    $routes->post('profile/password', 'CustomerController::updatePassword');

    $routes->get('bookings/checkout/(:segment)', 'BookingController::checkout/$1');
    $routes->get('bookings', 'BookingController::index');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings/(:segment)', 'BookingController::detail/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');

    $routes->post('payments', 'PaymentController::create');
    $routes->post('payments/(:segment)/simulate', 'PaymentController::simulateSandbox/$1');

    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::downloadPdf/$1');
});

// Ticket Officer QR Scanner & Check-in Validation
$routes->group('officer', ['filter' => ['auth', 'role:officer,organizer,admin']], static function ($routes) {
    $routes->get('scanner', 'ValidationController::scanner');
    $routes->post('validate', 'ValidationController::validateQr');
});

// Super Admin Only (Users, Event Categories, Settings)
$routes->group('admin', ['filter' => ['auth', 'role:admin']], static function ($routes) {
    $routes->get('users', 'UserController::index');
    $routes->get('users/new', 'UserController::create');
    $routes->post('users', 'UserController::store');
    $routes->get('users/(:num)/edit', 'UserController::edit/$1');
    $routes->post('users/(:num)', 'UserController::update/$1');
    $routes->post('users/(:num)/toggle-status', 'UserController::toggleStatus/$1');
    $routes->post('users/(:num)/delete', 'UserController::delete/$1');

    $routes->get('event-categories', 'EventCategoryController::index');
    $routes->get('event-categories/new', 'EventCategoryController::create');
    $routes->post('event-categories', 'EventCategoryController::store');
    $routes->get('event-categories/(:num)/edit', 'EventCategoryController::edit/$1');
    $routes->post('event-categories/(:num)', 'EventCategoryController::update/$1');
    $routes->post('event-categories/(:num)/delete', 'EventCategoryController::delete/$1');

    $routes->get('settings', 'UserController::settings');
    $routes->post('settings', 'UserController::updateSettings');
});

// Admin & Event Organizer (Dashboard, Events, Tickets, Bookings, Payments, E-Tickets, Check-in, Reports)
$routes->group('admin', ['filter' => ['auth', 'role:admin,organizer']], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::admin');

    $routes->get('events', 'EventController::adminIndex');
    $routes->get('events/new', 'EventController::create');
    $routes->post('events', 'EventController::store');
    $routes->get('events/(:num)/edit', 'EventController::edit/$1');
    $routes->post('events/(:num)', 'EventController::update/$1');
    $routes->post('events/(:num)/delete', 'EventController::delete/$1');

    $routes->get('tickets', 'TicketController::index');
    $routes->get('tickets/new', 'TicketController::create');
    $routes->post('tickets', 'TicketController::store');
    $routes->get('tickets/(:num)/edit', 'TicketController::edit/$1');
    $routes->post('tickets/(:num)', 'TicketController::update/$1');
    $routes->post('tickets/(:num)/toggle-status', 'TicketController::toggleStatus/$1');
    $routes->post('tickets/(:num)/delete', 'TicketController::delete/$1');

    $routes->get('bookings', 'BookingController::adminIndex');
    $routes->get('bookings/(:num)', 'BookingController::adminDetail/$1');

    $routes->get('payments', 'PaymentController::index');
    $routes->post('payments/(:num)/verify', 'PaymentController::verifyManual/$1');

    $routes->get('etickets', 'ETicketController::adminIndex');
    $routes->get('checkin', 'ValidationController::scanner');

    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/export/pdf', 'ReportController::exportPdf');
    $routes->get('reports/export/excel', 'ReportController::exportExcel');
});

// Public Payment Gateway Webhook (CSRF-exempt di Filters.php, wajib HMAC signature)
$routes->post('webhooks/payment', 'PaymentController::webhook');
