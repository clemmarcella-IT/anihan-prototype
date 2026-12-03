<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Public Landing & Authentication
$routes->get('/', 'AuthController::index');
$routes->post('auth/login', 'AuthController::login');
$routes->post('auth/register', 'AuthController::register');
$routes->get('auth/logout', 'AuthController::logout');
$routes->post('auth/logout', 'AuthController::logout');
$routes->get('auth/return-ag-worker', 'AuthController::returnToAgWorker');

// Supplier Portal
$routes->group('supplier', ['filter' => 'auth:supplier'], static function (RouteCollection $routes) {
    $routes->get('/', 'SupplierController::index');
    $routes->get('shop', 'SupplierController::shop');
    $routes->post('orders/place', 'SupplierController::placeOrder');
    $routes->get('orders', 'SupplierController::orders');
    $routes->post('orders/cancel/(:num)', 'SupplierController::cancelOrder/$1');
    $routes->post('orders/confirm/(:num)', 'SupplierController::confirmPickup/$1');
    $routes->post('orders/rate/(:num)', 'SupplierController::rateOrder/$1');
    $routes->get('chat', 'SupplierController::chat');
    $routes->post('chat/send', 'SupplierController::sendMessage');
    $routes->get('account', 'SupplierController::account');
    $routes->post('account/update', 'SupplierController::updateAccount');
});

// Farmer Portal
$routes->group('farmer', ['filter' => 'auth:farmer'], static function (RouteCollection $routes) {
    $routes->get('/', 'FarmerController::index');
    $routes->get('sell', 'FarmerController::sell');
    $routes->post('sell/save', 'FarmerController::saveListing');
    $routes->post('sell/toggle/(:num)', 'FarmerController::toggleListing/$1');
    $routes->post('sell/delete/(:num)', 'FarmerController::deleteListing/$1');
    $routes->get('orders', 'FarmerController::orders');
    $routes->post('orders/accept/(:num)', 'FarmerController::acceptOrder/$1');
    $routes->post('orders/reject/(:num)', 'FarmerController::rejectOrder/$1');
    $routes->post('orders/advance/(:num)', 'FarmerController::advanceOrder/$1');
    $routes->post('orders/revert/(:num)', 'FarmerController::revertOrder/$1');
    $routes->get('shop', 'FarmerController::shop');
    $routes->get('chat', 'FarmerController::chat');
    $routes->post('chat/send', 'FarmerController::sendMessage');
    $routes->get('account', 'FarmerController::account');
    $routes->post('account/update', 'FarmerController::updateAccount');
});

// Agri-Worker Portal
$routes->group('ag-worker', ['filter' => 'auth:ag_worker'], static function (RouteCollection $routes) {
    $routes->get('/', 'AgWorkerController::index');
    $routes->post('farmers/create', 'AgWorkerController::registerFarmer');
    $routes->post('farmers/assist/(:num)', 'AgWorkerController::assistFarmer/$1');
    $routes->get('pricing', 'AgWorkerController::pricing');
    $routes->post('pricing/save', 'AgWorkerController::savePrice');
    $routes->post('pricing/delete/(:num)', 'AgWorkerController::deletePrice/$1');
    $routes->get('orders', 'AgWorkerController::orders');
    $routes->get('account', 'AgWorkerController::account');
    $routes->post('account/update', 'AgWorkerController::updateAccount');
});

// LGU Admin Portal
$routes->group('admin', ['filter' => 'auth:lgu_admin'], static function (RouteCollection $routes) {
    $routes->get('/', 'AdminController::index');
    $routes->get('account', 'AdminController::account');
    $routes->post('account/update', 'AdminController::updateProfile');
    $routes->post('interventions/create', 'AdminController::triggerIntervention');
    $routes->get('accounts', 'AdminController::accounts');
    $routes->post('accounts/status/(:num)', 'AdminController::updateAccountStatus/$1');
    $routes->post('accounts/save', 'AdminController::saveAccount');
    $routes->post('accounts/delete/(:num)', 'AdminController::deleteAccount/$1');
    $routes->get('graphs', 'AdminController::graphs');
    $routes->get('orders', 'AdminController::orders');
});
