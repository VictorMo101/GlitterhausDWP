<?php
require_once __DIR__ . "/app/config/session.php";
require_once __DIR__ . "/app/config/connection.php";
require_once __DIR__ . "/app/helpers/functions.php";
require_once __DIR__ . "/vendor/autoload.php";
require_once __DIR__ . "/app/helpers/Mailer.php";
require_once __DIR__ . "/app/models/User.php";
require_once __DIR__ . "/app/models/Movie.php";
require_once __DIR__ . "/app/models/Screening.php";
require_once __DIR__ . "/app/models/Booking.php";
require_once __DIR__ . "/app/models/About.php";
require_once __DIR__ . "/app/models/CompanyInfo.php";
require_once __DIR__ . "/app/models/OpeningHours.php";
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
require_once __DIR__ . "/app/controllers/admin/AdminMovieController.php";
require_once __DIR__ . "/app/controllers/ContactController.php";

$about = new AboutController(new About($connection), new CompanyInfo($connection), new OpeningHours($connection));
$auth = new AuthController(new User($connection));
$movies = new MovieController(new Movie($connection), new News($connection), new About($connection));
$bookings = new BookingController(new Booking($connection));
$news = new NewsController(new News($connection));
$adminDashboard = new AdminDashboardController(); // Does not use a model or database connection.
$adminAbout = new AdminAboutController(new About($connection), new CompanyInfo($connection), new OpeningHours($connection));
$adminCompanyInfo = new AdminCompanyInfoController(new CompanyInfo($connection));
$adminOpeningHours = new AdminOpeningHoursController(new OpeningHours($connection));
$adminNews = new AdminNewsController(new News($connection));
$adminMovie = new AdminMovieController(new Movie($connection), new Screening($connection));
$contact = new ContactController(new Mailer());

$routes = [
    'about' => [$about, 'about'],
    'home' => [$movies, 'movie'],
    'newsOverview' => [$news, 'news'],
    'newsArticle' => [$news, 'newsArticle'],
    'movieDetails' => [$movies, 'movieDetails'],
    'movieBooking' => [$bookings, 'movieBooking'],
    'bookings' => [$bookings, 'index'],
    'bookingDelete' => [$bookings, 'delete'],
    'bookingInvoice' => [$bookings, 'invoice'],
    'login' => [$auth, 'login'],
    'register' => [$auth, 'register'],
    'profile' => [$auth, 'profile'],
    'logout' => [$auth, 'logout'],
    'admin' => [$adminDashboard, 'admin'],
    'adminAbout' => [$adminAbout, 'adminAbout'],
    'adminCompanyInfo' => [$adminCompanyInfo, 'update'],
    'adminOpeningHours' => [$adminOpeningHours, 'update'],
    'adminNews' => [$adminNews, 'adminNews'],
    'adminMovie' => [$adminMovie, 'adminMovie'],
    'contact' => [$contact, 'contact'],
    'contactSend' => [$contact, 'send'],
];
// Get the page name from the URL.
// If no page name is given, use the homepage.
$page = $_GET['page'] ?? 'home';

// Check if the requested page exists in the routes array.
if (!isset($routes[$page])) {
    // Set the HTTP status code to 404.
    http_response_code(404);
    // Display the 404 page and stop execution.
    require __DIR__ . '/app/views/404.php';
    exit;
}

// Find the matching controller and execute its method.
call_user_func($routes[$page]);
