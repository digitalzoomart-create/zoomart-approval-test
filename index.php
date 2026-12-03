<?php
/**
 * ZooFlow — Zoomart expense & purchase request approvals.
 * Front controller: every page goes through here.
 */

require __DIR__ . '/app/bootstrap.php';
require APP_DIR . '/controllers/requests.php';
require APP_DIR . '/controllers/team.php';
require APP_DIR . '/controllers/account.php';

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

start_session();

function request_path() {
    if (!empty($_SERVER['PATH_INFO'])) {
        $path = $_SERVER['PATH_INFO'];
    } else {
        $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        $path = parse_url($uri, PHP_URL_PATH);
        $base = base_path();
        if ($base !== '' && strpos($path, $base) === 0) {
            $path = substr($path, strlen($base));
        }
        if (strpos($path, '/index.php') === 0) {
            $path = substr($path, strlen('/index.php'));
        }
    }
    $path = '/' . trim((string) $path, '/');
    return $path === '/' ? '/' : $path . '/';
}

$GLOBALS['ROUTE_NAME'] = '';
function route_name() { return $GLOBALS['ROUTE_NAME']; }

$routes = array(
    // name => array(methods, pattern, handler)
    'dashboard'        => array('GET', '#^/$#', 'page_dashboard'),
    'login'            => array('GET|POST', '#^/login/$#', 'page_login'),
    'logout'           => array('POST', '#^/logout/$#', 'page_logout'),
    'password_change'  => array('GET|POST', '#^/account/password/$#', 'page_password_change'),
    'request_list'     => array('GET', '#^/requests/$#', 'page_request_list'),
    'request_export'   => array('GET', '#^/requests/export/$#', 'page_request_export'),
    'request_create'   => array('GET|POST', '#^/requests/new/$#', 'page_request_create'),
    'request_detail'   => array('GET|POST', '#^/requests/(\d+)/$#', 'page_request_detail'),
    'request_edit'     => array('GET|POST', '#^/requests/(\d+)/edit/$#', 'page_request_edit'),
    'request_action'   => array('POST', '#^/requests/(\d+)/(submit|cancel|approve|reject|request-info|complete)/$#', 'page_request_action'),
    'finance_action'   => array('POST', '#^/requests/(\d+)/finance/(purchase-in-progress|purchased|paid)/$#', 'page_finance_action'),
    'attachment'       => array('GET', '#^/requests/(\d+)/attachments/(\d+)/download/$#', 'page_attachment_download'),
    'team_list'        => array('GET', '#^/management/team/$#', 'page_team_list'),
    'person_create'    => array('GET|POST', '#^/management/team/new/$#', 'page_person_form'),
    'person_edit'      => array('GET|POST', '#^/management/team/(\d+)/edit/$#', 'page_person_form'),
    'person_toggle'    => array('POST', '#^/management/team/(\d+)/toggle-active/$#', 'page_person_toggle'),
    'person_reset_pw'  => array('POST', '#^/management/team/(\d+)/reset-password/$#', 'page_person_reset_password'),
    'department_create'=> array('GET|POST', '#^/management/departments/new/$#', 'page_department_form'),
    'department_edit'  => array('GET|POST', '#^/management/departments/(\d+)/edit/$#', 'page_department_form'),
    'categories'       => array('GET|POST', '#^/management/categories/$#', 'page_categories'),
);

$path = request_path();
$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
if ($method === 'HEAD') {
    $method = 'GET';
}

try {
    foreach ($routes as $name => $route) {
        if (preg_match($route[1], $path, $m)) {
            if (!in_array($method, explode('|', $route[0]), true)) {
                http_response_code(405);
                header('Allow: ' . str_replace('|', ', ', $route[0]));
                echo 'Method not allowed';
                exit;
            }
            $GLOBALS['ROUTE_NAME'] = $name;
            if ($method === 'POST') {
                verify_csrf();
            }
            array_shift($m);
            call_user_func_array($route[2], $m);
            exit;
        }
    }
    start_session();
    if (current_user()) {
        not_found();
    }
    redirect('/login/');
} catch (Exception $ex) {
    app_log('app-errors.log', get_class($ex) . ': ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    http_response_code(500);
    if (cfg('debug', false)) {
        echo '<pre>' . e((string) $ex) . '</pre>';
        exit;
    }
    render('error', array('title' => 'შეცდომა', 'code' => 500,
        'message' => 'რაღაც არასწორად წავიდა. სცადეთ თავიდან; თუ განმეორდება, მიმართეთ IT დეპარტამენტს.'));
}
