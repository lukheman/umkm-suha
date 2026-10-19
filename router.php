<?php

// Router untuk PHP built-in server. File publik tetap tersimpan di public/.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$basePath = rtrim(getenv('APP_BASE_PATH') ?: '', '/');
if ($basePath !== '' && (rtrim($path, '/') === $basePath || strpos($path, $basePath.'/') === 0)) {
    $path = substr($path, strlen($basePath)) ?: '/';
}
$rootFile = __DIR__.$path;
$publicFile = __DIR__.'/public'.(substr($path, 0, 1) === '/' ? $path : '/'.$path);

// Jangan pernah mengirim source PHP sebagai file statis.
if ($path !== '/' && pathinfo($rootFile, PATHINFO_EXTENSION) !== 'php' && is_file($rootFile)) {
    $file = $rootFile;
} elseif ($path !== '/' && pathinfo($publicFile, PATHINFO_EXTENSION) !== 'php' && is_file($publicFile)) {
    $file = $publicFile;
} else {
    $file = null;
}

if ($file) {
    $mime = mime_content_type($file);
    if ($mime) {
        header('Content-Type: '.$mime);
    }
    readfile($file);
    return true;
}

require __DIR__.'/index.php';
