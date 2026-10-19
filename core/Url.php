<?php

function app_url($path = '')
{
    $basePath = rtrim($_ENV['APP_BASE_PATH'] ?? '', '/');
    $path = '/'.ltrim($path, '/');

    return ($basePath ?: '').$path;
}
