<?php
// Yalnızca geliştirme sunucusu için: php -S localhost:8000 router.php
// Apache'de bu işi data/.htaccess ve uploads/.htaccess yapar.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
if (preg_match('#^/(data|includes)(/|$)#', $path) || preg_match('#^/uploads/.*\.ph#i', $path)) {
    http_response_code(403);
    exit('403 Forbidden');
}
return false;
