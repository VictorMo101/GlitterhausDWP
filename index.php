<?php
require_once __DIR__ . "/app/config/session.php";
require_once __DIR__ . "/app/config/connection.php";
require_once __DIR__ . "/app/helpers/functions.php";
require_once __DIR__ . "/app/models/User.php";
require_once __DIR__ . "/app/models/Movie.php";
require_once __DIR__ . "/app/models/Booking.php";
require_once __DIR__ . "/app/models/About.php";
require_once __DIR__ . "/app/models/News.php";
require_once __DIR__ . "/app/controllers/AuthController.php";
require_once __DIR__ . "/app/controllers/MovieController.php";
require_once __DIR__ . "/app/controllers/BookingController.php";
require_once __DIR__ . "/app/controllers/AboutController.php";
require_once __DIR__ . "/app/controllers/admin/AdminDashboardController.php";
require_once __DIR__ . "/app/controllers/admin/AdminAboutController.php";
require_once __DIR__ . "/app/controllers/admin/AdminCompanyInfoController.php";
require_once __DIR__ . "/app/controllers/admin/AdminOpeningHoursController.php";
require_once __DIR__ . "/app/controllers/admin/AdminNewsController.php";
require_once __DIR__ . "/app/controllers/NewsController.php";

$about = new AboutController(new About($connection));
$auth = new AuthController(new User($connection));
$movies = new MovieController(new Movie($connection), new News($connection), new About($connection));
$bookings = new BookingController(new Booking($connection));
$news = new NewsController(new News($connection));
$adminAboutModel = new About($connection);
$adminNewsModel = new News($connection);
$adminDashboard = new AdminDashboardController();
$adminAbout = new AdminAboutController($adminAboutModel);
$adminCompanyInfo = new AdminCompanyInfoController($adminAboutModel);
$adminOpeningHours = new AdminOpeningHoursController($adminAboutModel);
$adminNews = new AdminNewsController($adminNewsModel);

$routes = [
    'about' => [$about, 'about'],
    'home' => [$movies, 'movie'],
    'newsOverview' => [$news, 'news'],
    'newsArticle' => [$news, 'newsArticle'],
    'movieDetails' => [$movies, 'movieDetails'],
    'movieBooking' => [$bookings, 'movieBooking'],
    'bookings' => [$bookings, 'index'],
    'login' => [$auth, 'login'],
    'register' => [$auth, 'register'],
    'logout' => [$auth, 'logout'],
    'admin' => [$adminDashboard, 'admin'],
    'adminAbout' => [$adminAbout, 'adminAbout'],
    'adminCompanyInfo' => [$adminCompanyInfo, 'update'],
    'adminOpeningHours' => [$adminOpeningHours, 'update'],
    'adminNews' => [$adminNews, 'adminNews'],
];
$page = $_GET['page'] ?? 'home';

if (!isset($routes[$page])) {
    http_response_code(404);
    require __DIR__ . '/app/views/404.php';
    exit;
}

call_user_func($routes[$page]);
