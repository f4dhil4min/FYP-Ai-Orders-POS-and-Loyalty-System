<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ✅ Public landing
$routes->get('/', 'Site\LandingController::index');

// (optional quick aliases; if addRedirect not available, see fallback below)
$routes->addRedirect('staff', 'login');
$routes->addRedirect('customer', 'app/login');

/* ===== Staff Auth (Web) ===== */
$routes->get('login',            'Auth\WebAuthController::login');
$routes->post('login',           'Auth\WebAuthController::attempt');
$routes->get('forgot-password',  'Auth\WebAuthController::forgotPassword');
$routes->post('forgot-password', 'Auth\WebAuthController::processForgotPassword');
$routes->get('reset-password/(:any)',  'Auth\WebAuthController::resetPassword/$1');
$routes->post('reset-password/(:any)', 'Auth\WebAuthController::updatePassword/$1');
$routes->get('logout',           'Auth\WebAuthController::logout');

/** Public impersonation return */
$routes->get('impersonation/return', 'Admin\UserController::returnToAdmin', ['as' => 'impersonation.return']);

/* NOTE: Removed the old "Quick dashboards (auth)" groups so that all pages use role filters consistently. */

/* =========================
 * ADMIN (full access)
 * ========================= */
$routes->group('admin', [
    'filter'    => 'role:administrator',
    'namespace' => 'App\Controllers\Admin',
], static function ($r) {
    // Dashboard
    $r->get('dashboard', 'DashboardController::index');

    // Users
    $r->get ('users',                 'UserController::index');
    $r->get ('users/create',          'UserController::create');
    $r->post('users/store',           'UserController::store');
    $r->get ('users/edit/(:num)',     'UserController::edit/$1');
    $r->post('users/update/(:num)',   'UserController::update/$1');
    
    // ✅ accept POST (plain form) and DELETE (method spoofing via _method=DELETE)
    $r->match(['post','delete'], 'users/delete/(:num)', 'UserController::delete/$1');
    $r->post('users/bulk-delete',     'UserController::bulkDelete');
    
    // (optional) hard-delete endpoint, also accept POST/DELETE
    $r->match(['post','delete'], 'users/force-delete/(:num)', 'UserController::forceDelete/$1');
    
    $r->get ('users/login-as/(:num)', 'UserController::loginAs/$1');
    $r->get ('users/return-to-admin', 'UserController::returnToAdmin');




    // Branches (inside admin group w/ role:administrator)
    $r->get ('branches',                 'BranchController::index');
    $r->get ('branches/create',          'BranchController::create');
    $r->post('branches/store',           'BranchController::store');
    $r->get ('branches/edit/(:num)',     'BranchController::edit/$1');
    $r->post('branches/update/(:num)',   'BranchController::update/$1');
    $r->delete('branches/delete/(:num)', 'BranchController::delete/$1');
    $r->post('branches/bulk-delete',     'BranchController::bulkDelete');
    $r->get ('branches/preview-code',    'BranchController::previewCode'); // JSON/AJAX
    $r->get ('branches/geocode-missing', 'BranchGeoController::geocodeMissing');
    $r->post('branches/geocode-one/(:num)', 'BranchGeoController::geocodeOne/$1');


    // Menus
    $r->get ('menus',               'MenuController::index');
    $r->get ('menus/create',        'MenuController::create');
    $r->post('menus/store',         'MenuController::store');
    $r->get ('menus/edit/(:num)',   'MenuController::edit/$1');
    $r->post('menus/update/(:num)', 'MenuController::update/$1');
    $r->get ('menus/delete/(:num)', 'MenuController::delete/$1');
    $r->post('menus/bulk-delete',   'MenuController::bulkDelete');

    // Categories
    $r->get ('categories',               'CategoryController::index');
    $r->get ('categories/create',        'CategoryController::create');
    $r->post('categories/store',         'CategoryController::store');
    $r->get ('categories/edit/(:num)',   'CategoryController::edit/$1');
    $r->post('categories/update/(:num)', 'CategoryController::update/$1');
    $r->post('categories/delete/(:num)', 'CategoryController::delete/$1');
    $r->post('categories/bulk-delete',   'CategoryController::bulkDelete');

    // Points
    $r->get ('points/policies',               'PointsPolicyController::index');
    $r->get ('points/policies/create',        'PointsPolicyController::create');
    $r->post('points/policies/store',         'PointsPolicyController::store');
    $r->get ('points/policies/edit/(:num)',   'PointsPolicyController::edit/$1');
    $r->post('points/policies/update/(:num)', 'PointsPolicyController::update/$1');
    $r->post('points/policies/delete/(:num)', 'PointsPolicyController::delete/$1');
    $r->post('points/policies/bulk-delete',   'PointsPolicyController::bulkDelete');
    $r->get ('points/transactions',           'PointsAdminController::transactions');
    $r->get ('points/balances',               'PointsAdminController::balances');
    $r->get ('points/user/(:num)',            'PointsAdminController::user/$1');

    // Vouchers
    $r->get ('vouchers',               'VoucherController::index');
    $r->get ('vouchers/create',        'VoucherController::create');
    $r->post('vouchers/store',         'VoucherController::store');
    $r->get ('vouchers/edit/(:num)',   'VoucherController::edit/$1');
    $r->post('vouchers/update/(:num)', 'VoucherController::update/$1');
    $r->post('vouchers/delete/(:num)', 'VoucherController::delete/$1');
    $r->post('vouchers/bulk-delete',   'VoucherController::bulkDelete');
    $r->get ('vouchers/claims/(:num)', 'VoucherController::claims/$1');
    $r->get ('vouchers/users',         'VoucherController::users');
    $r->get ('vouchers/claims-all',    'VoucherController::claimsAll');
    $r->get ('vouchers/user/(:num)',   'VoucherController::user/$1');

    // Feedback
    $r->get ('feedback',                      'FeedbackController::index');
    $r->get ('feedback/view/(:num)',          'FeedbackController::view/$1');
    $r->post('feedback/update-status/(:num)', 'FeedbackController::updateStatus/$1');
    $r->post('feedback/reply/(:num)',         'FeedbackController::reply/$1');
    $r->post('feedback/delete/(:num)',        'FeedbackController::delete/$1');
    $r->post('feedback/bulk-delete',          'FeedbackController::bulkDelete');

    // Memberships
    $r->get ('memberships',                        'MembershipsController::index');
    $r->get ('memberships/create',                 'MembershipsController::create');
    $r->post('memberships/store',                  'MembershipsController::store');
    $r->get ('memberships/edit/(:num)',            'MembershipsController::edit/$1');
    $r->post('memberships/update/(:num)',          'MembershipsController::update/$1');
    $r->post('memberships/regenerate/(:num)',      'MembershipsController::regenerate/$1');
    $r->post('memberships/regenerate-code/(:num)', 'MembershipsController::regenerateCode/$1');
    $r->post('memberships/rebuild/(:num)',         'MembershipsController::rebuild/$1');
    $r->post('memberships/bulk-delete',            'MembershipsController::bulkDelete');
    $r->post('memberships/delete/(:num)',          'MembershipsController::delete/$1');

    // Orders
    $r->get('orders',                         'OrderController::index');          // Active orders (all stores)
    $r->get('orders/history',                 'OrderController::history');        // History (all stores)
    $r->get('orders/print/customer/(:num)',   'OrderController::printCustomer/$1');
    $r->get('orders/print/kitchen/(:num)',    'OrderController::printKitchen/$1');

    // Wallet
    $r->group('wallet', static function ($g) {
        $g->get ('balances',     'WalletAdminController::balances');
        $g->get ('transactions', 'WalletAdminController::transactions');
        $g->get ('adjust',       'WalletAdminController::adjustForm');
        $g->post('adjust',       'WalletAdminController::adjustStore');

        // NEW: AJAX user lookup for typeahead
        $g->get ('user-lookup',  'WalletAdminController::userLookup');
    });

    // Payments
    $r->group('payments', static function ($g) {
        $g->get ('/',            'PaymentsController::index');
        $g->get ('create-cash',  'PaymentsController::createCash');
        $g->post('store-cash',   'PaymentsController::storeCash');
    });

    // Banners
    $r->get ('banners',                 'Banners::index');
    $r->get ('banners/create',          'Banners::create');
    $r->post('banners/store',           'Banners::store');
    $r->get ('banners/(:num)/edit',     'Banners::edit/$1');
    $r->post('banners/(:num)/update',   'Banners::update/$1');
    $r->post('banners/(:num)/delete',   'Banners::delete/$1');
    $r->post('banners/reorder',         'Banners::reorder');
    $r->post('banners/toggle/(:num)',   'Banners::toggle/$1');
    $r->get ('banners/feed',            'Banners::feed'); // optional


    // Reports — Sales (All branches)
    $r->get('reports/sales',       'ReportController::sales');
    $r->get('reports/sales/print', 'ReportController::salesPrint');

});


/* =========================
 * BRANCH
 * ========================= */
$routes->group('branch', [
    'filter'    => 'role:branch',
    'namespace' => 'App\Controllers\Branch',
], static function ($r) {
    $r->get('/',         'DashboardController::index');
    $r->get('dashboard', 'DashboardController::index');

    // Staff
    $r->get ('staff',               'StaffController::index');
    $r->get ('staff/create',        'StaffController::create');
    $r->post('staff/store',         'StaffController::store');
    $r->get ('staff/edit/(:num)',   'StaffController::edit/$1');
    $r->post('staff/update/(:num)', 'StaffController::update/$1');
    $r->post('staff/delete/(:num)', 'StaffController::delete/$1');
    $r->post('staff/bulk-delete',   'StaffController::bulkDelete');

    // Menus
    $r->get ('menus',                        'MenuController::index');
    $r->post('menus/save',                   'MenuController::save');
    $r->post('menus/enable/(:num)',          'MenuController::enable/$1');
    $r->post('menus/disable/(:num)',         'MenuController::disable/$1');
    $r->post('menus/bulk-enable',            'MenuController::bulkEnable');
    $r->post('menus/bulk-disable',           'MenuController::bulkDisable');
    $r->get ('menus/clear-override/(:num)',  'MenuController::clearOverride/$1');
    
    

    // Orders (read-only)
    $r->get('orders',                          'OrderController::index');
    $r->get('orders/history',                  'OrderController::history');
    $r->get('orders/print/customer/(:num)',    'OrderController::printCustomer/$1');
    $r->get('orders/print/kitchen/(:num)',     'OrderController::printKitchen/$1');

    // Reports — Sales
    $r->get('reports/sales',                   'ReportController::sales');
    $r->get('reports/sales/print',             'ReportController::salesPrint');
});





/* =========================
 * COUNTER (POS)
 * ========================= */
$routes->group('counter', [
    'filter'    => 'role:counter',
    'namespace' => 'App\Controllers\Counter',
], static function ($r) {
    $r->get('dashboard', 'DashboardController::index');

    // Membership ops
    $r->get ('membership/lookup',         'MembershipOpsController::lookup');
    $r->post('membership/earn',           'MembershipOpsController::earn');
    $r->post('membership/redeem-voucher', 'MembershipOpsController::redeemVoucher');

    // Orders
    $r->get ('orders/create',               'OrderController::create');
    $r->get ('orders',                      'OrderController::index');
    $r->post('orders/update-status/(:num)', 'OrderController::updateStatus/$1');
    $r->get ('orders/history',              'OrderController::history');
    $r->get ('orders/member-lookup',        'OrderController::memberLookup');
    $r->get ('orders/eligible-vouchers',    'OrderController::eligibleVouchers');
    $r->post('orders/store',                'OrderController::store');
    $r->get('orders/options/(:num)', 'OrderController::options/$1');



    $r->get('orders/customize/(:num)', 'OrderController::customize/$1');
    $r->post('orders/customize/(:num)', 'OrderController::customize/$1');


    // Printing
    $r->get ('orders/print/customer/(:num)','OrderController::printCustomer/$1');
    $r->get ('orders/print/kitchen/(:num)', 'OrderController::printKitchen/$1');
    $r->get ('orders/print/(:num)',         'OrderController::printCustomer/$1');
});

/* =========================
 * KITCHEN
 * ========================= */
$routes->group('kitchen', [
    'filter'    => 'role:kitchen',
    'namespace' => 'App\Controllers\Kitchen',
], static function ($r) {
    $r->get ('dashboard',                   'DashboardController::index');
    $r->get ('orders',                      'OrderBoardController::index');
    $r->get ('orders/list',                 'OrderBoardController::list');
    $r->get ('orders/detail/(:num)',   'OrderBoardController::detail/$1');
    $r->post('orders/update-status/(:num)', 'OrderBoardController::updateStatus/$1');
});




/* =========================
 * CUSTOMER (public + auth)
 * ========================= */

// Optional convenience: /app -> /app/home
$routes->get('app', static function () {
    return redirect()->to(site_url('app/home'));
});

// ---------- PUBLIC (no login) ----------
$routes->group('app', static function ($r) {
    // Auth (public)
    $r->get ('login',     'Auth\CustomerAuthController::login');
    $r->post('login',     'Auth\CustomerAuthController::attempt');
    $r->get ('signup',    'Auth\CustomerAuthController::signup');
    $r->post('register',  'Auth\CustomerAuthController::register');
    $r->get ('logout',    'Auth\CustomerAuthController::logout');

    // Password flow
    $r->get ('forgot-password', 'Auth\CustomerAuthController::forgotPassword');
    $r->post('forgot-password','Auth\CustomerAuthController::processForgotPassword');
    $r->get ('reset-code',     'Auth\CustomerAuthController::resetCodeForm');
    $r->post('reset-code',     'Auth\CustomerAuthController::resetCodeVerify');
    $r->get ('new-password',   'Auth\CustomerAuthController::newPasswordForm');
    $r->post('new-password',   'Auth\CustomerAuthController::newPasswordUpdate');
});

// ---------- AUTH-REQUIRED ----------
$routes->group('app', [
    'namespace' => 'App\Controllers\Customer',
    'filter'    => 'role:customer',
], static function ($r) {

    // Home & Menu
    $r->get('home',    'HomeController::index', ['as' => 'app.home']);
    $r->get('menu',    'MenuController::index', ['as' => 'app.menu']);
    $r->get('rewards', 'RewardsController::index', ['as' => 'app.rewards']);

    // Cart + Customize
    $r->get('cart',                 'CartController::index', ['as' => 'app.cart']);
    $r->get('order/customize/(:num)','CustomizeController::show/$1', ['as' => 'app.order.customize']);

    // Settings
    $r->get ('settings',             'SettingsController::index', ['as' => 'app.settings']);
    $r->post('settings/save',        'SettingsController::save');
    $r->post('settings/toggle',      'SettingsController::toggle');
    $r->post('settings/export',      'SettingsController::exportData');
    $r->post('settings/clear-cache', 'SettingsController::clearCache');

    // Profile
    $r->get ('profile',          'ProfileController::index', ['as' => 'app.profile']);
    $r->post('profile/save',     'ProfileController::save');
    $r->post('profile/avatar',   'ProfileController::avatar');
    $r->post('profile/password', 'ProfileController::password');

    // Pickup Store
    $r->get('pickup-store',               'StoreController::index',  ['as' => 'app.pickup']);
    $r->get('pickup-store/search',        'StoreController::search');
    $r->get('pickup-store/nearby',        'StoreController::nearby');
    $r->get('pickup-store/select/(:num)', 'StoreController::select/$1', ['as' => 'app.pickup.select']);
    $r->get('pickup-store/use/(:num)',    'StoreController::select/$1'); // legacy alias

    // Orders
    $r->get ('orders',              'OrdersController::index', ['as' => 'app.orders']);
    $r->get ('order/(:num)',        'OrdersController::show/$1', ['as' => 'app.order.show']);
    $r->post('order/cancel/(:num)', 'OrderCancelController::cancel/$1', ['as' => 'app.order.cancel']);

    // Checkout (wallet-only)
    // Primary modern path:
    $r->post('checkout',        'OrderCheckoutController::checkout', ['as' => 'app.checkout']);
    // Back-compat path (older forms/clients):
    $r->post('order/checkout',  'OrderCheckoutController::checkout', ['as' => 'app.order.checkout']);
    // Optional GET -> redirect to cart (prevents 404 on direct hits)
    $r->get ('checkout',        'OrderCheckoutController::index');

    // Feedback
    $r->get ('feedback',      'FeedbackController::index');
    $r->post('feedback/save', 'FeedbackController::save');

    // Wallet overview + history
    $r->get('wallet', 'WalletController::index');

    // Topup flow (ToyyibPay)
    $r->get ('topup',        'WalletTopupController::new');
    $r->post('topup/create', 'WalletTopupController::create');
    $r->get ('topup/return', 'WalletTopupController::return');
    $r->get ('topup/status', 'WalletTopupController::status');
});







/* =========================
 * PUBLIC endpoints
 * ========================= */
$routes->post('payment/toyyibpay/callback', 'Payment\ToyyibpayController::callback');

// Fallback if addRedirect not available:
// $routes->get('staff', static fn() => redirect()->to('login'));
// $routes->get('customer', static fn() => redirect()->to('app/login'));
