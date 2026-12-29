<?php
/**
 * Html2Pdf Library - Tests
 *
 * HTML => PDF converter
 * distributed under the OSL-3.0 License
 *
 * @package   Html2pdf
 * @author    Laurent MINGUET <webmaster@html2pdf.fr>
 * @copyright 2008-2026 Laurent MINGUET
 */

// Router of the PHP built-in server used by the tests on the remote files
$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// log of the requests, to count the downloads
$requestLog = getenv('HTML2PDF_TEST_REQUEST_LOG');
if (is_string($requestLog) && $requestLog !== '') {
    file_put_contents($requestLog, $path . "\n", FILE_APPEND | LOCK_EX);
}

switch ($path) {
    case '/logo.png':
        header('Content-Type: image/png');
        readfile(dirname(__DIR__, 2) . '/Image/res/logo.png');
        break;

    case '/style.css':
        header('Content-Type: text/css');
        echo 'div { color: #FF0000; }';
        break;

    case '/css/images.css':
        header('Content-Type: text/css');
        echo 'div { background-image: url("../logo.png"); }';
        break;

    case '/redirect':
        // the target is never requested: a redirection is refused before
        header('Location: http://not-allowed.example/logo.png', true, 302);
        break;

    default:
        http_response_code(404);
}
