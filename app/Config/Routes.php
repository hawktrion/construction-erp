<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('/login', 'Admin::index');
$routes->get('/forgot-password', 'Admin::forgotPassword');
$routes->post('/authentication', 'Admin::authenticate');
$routes->get('/dashboard', 'Dashboard::index', ['filter' => 'auth']);
$routes->get('/logout', 'Admin::logout', ['filter' => 'auth']);
$routes->get('/profile', 'Admin::profile', ['filter' => 'auth']);
$routes->post('/profile', 'Admin::profile', ['filter' => 'auth']);

$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('projects', 'Projects::index');
    $routes->get('projects/create', 'Projects::create');
    $routes->post('projects/create', 'Projects::create');
    $routes->get('projects/(:num)', 'Projects::show/$1');
    $routes->get('projects/(:num)/edit', 'Projects::edit/$1');
    $routes->post('projects/(:num)/edit', 'Projects::edit/$1');
    $routes->post('projects/(:num)/status', 'Projects::status/$1');
    $routes->post('projects/(:num)/delete', 'Projects::delete/$1');
    $routes->post('projects/(:num)/team', 'Projects::team/$1');
    $routes->post('projects/(:num)/team/(:num)/deactivate', 'Projects::deactivateTeam/$1/$2');
    $routes->post('projects/(:num)/documents', 'Projects::document/$1');
    $routes->get('projects/documents/(:num)/download', 'Projects::documentDownload/$1');
    $routes->post('projects/(:num)/documents/(:num)/delete', 'Projects::documentDelete/$1/$2');
    $routes->post('projects/(:num)/milestones', 'Projects::milestone/$1');
    $routes->post('projects/(:num)/milestones/(:num)/status', 'Projects::milestoneStatus/$1/$2');
    $routes->post('projects/(:num)/milestones/(:num)/delete', 'Projects::milestoneDelete/$1/$2');
    $routes->get('projects/(:num)/sites', 'Projects::sites/$1');
    $routes->post('projects/(:num)/sites/create', 'Projects::createSite/$1');

    $routes->get('sites', 'Sites::index');
    $routes->get('sites/create', 'Sites::create');
    $routes->post('sites/create', 'Sites::create');
    $routes->get('sites/(:num)', 'Sites::show/$1');
    $routes->get('sites/(:num)/edit', 'Sites::edit/$1');
    $routes->post('sites/(:num)/edit', 'Sites::edit/$1');
    $routes->post('sites/(:num)/status', 'Sites::status/$1');
    $routes->post('sites/(:num)/delete', 'Sites::delete/$1');
    $routes->post('sites/(:num)/team', 'Sites::team/$1');
    $routes->post('sites/(:num)/team/(:num)/deactivate', 'Sites::deactivateTeam/$1/$2');
    $routes->post('sites/(:num)/documents', 'Sites::document/$1');
    $routes->get('sites/documents/(:num)/download', 'Sites::documentDownload/$1');
    $routes->post('sites/(:num)/photos', 'Sites::photo/$1');
    $routes->get('sites/photos/(:num)/view', 'Sites::photoDownload/$1');
    $routes->post('sites/(:num)/milestones', 'Sites::milestone/$1');

    $routes->get('bills', 'Bills::index');
    $routes->get('bills/create', 'Bills::create');
    $routes->post('bills/create', 'Bills::create');
    $routes->get('bills/(:num)', 'Bills::show/$1');
    $routes->get('bills/(:num)/pdf', 'Bills::pdf/$1');
    $routes->get('bills/(:num)/edit', 'Bills::edit/$1');
    $routes->post('bills/(:num)/edit', 'Bills::edit/$1');
    $routes->post('bills/(:num)/delete', 'Bills::delete/$1');
    $routes->post('bills/(:num)/pay', 'Bills::pay/$1');

    $routes->get('expenses', 'Expenses::index');
    $routes->get('expenses/create', 'Expenses::create');
    $routes->post('expenses/create', 'Expenses::save');
    $routes->get('expenses/projects/(:num)/sites', 'Expenses::sites/$1');
    $routes->get('expenses/attachments/(:num)/download', 'Expenses::attachmentDownload/$1');
    $routes->get('expenses/(:num)/edit', 'Expenses::edit/$1');
    $routes->post('expenses/(:num)/edit', 'Expenses::save/$1');
    $routes->post('expenses/(:num)/delete', 'Expenses::delete/$1');
    $routes->get('expenses/(:num)', 'Expenses::show/$1');
    $routes->post('expenses/(:num)/approval', 'Expenses::approval/$1');

    $routes->get('clients', 'Clients::index');
    $routes->get('clients/create', 'Clients::create');
    $routes->post('clients/create', 'Clients::create');
    $routes->get('clients/(:num)', 'Clients::show/$1');
    $routes->get('clients/(:num)/edit', 'Clients::edit/$1');
    $routes->post('clients/(:num)/edit', 'Clients::edit/$1');
    $routes->post('clients/(:num)/delete', 'Clients::delete/$1');

    $routes->get('vendors', 'Vendors::index');
    $routes->get('vendors/create', 'Vendors::create');
    $routes->post('vendors/create', 'Vendors::create');
    $routes->get('vendors/(:num)', 'Vendors::show/$1');
    $routes->get('vendors/(:num)/edit', 'Vendors::edit/$1');
    $routes->post('vendors/(:num)/edit', 'Vendors::edit/$1');
    $routes->post('vendors/(:num)/delete', 'Vendors::delete/$1');

    $routes->get('settings', 'Settings::index', ['filter' => 'auth:Admin']);
    $routes->post('settings', 'Settings::update', ['filter' => 'auth:Admin']);
});

$routes->get('users', 'Users::index', ['filter' => 'auth:Admin']);
$routes->get('users/create', 'Users::create', ['filter' => 'auth:Admin']);
$routes->post('users/create', 'Users::save', ['filter' => 'auth:Admin']);
$routes->get('users/(:num)', 'Users::show/$1', ['filter' => 'auth:Admin']);
$routes->get('users/(:num)/edit', 'Users::edit/$1', ['filter' => 'auth:Admin']);
$routes->post('users/(:num)/edit', 'Users::save/$1', ['filter' => 'auth:Admin']);
$routes->post('users/(:num)/status', 'Users::status/$1', ['filter' => 'auth:Admin']);
$routes->post('users/(:num)/delete', 'Users::delete/$1', ['filter' => 'auth:Admin']);
