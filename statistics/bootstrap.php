<?php
if (!defined('IN_SCRIPT')) exit;

// Legacy configuration, skins and relative JPGraph paths use the application root.
if (!chdir(dirname(__DIR__))) {
    http_response_code(500);
    exit;
}
require_once __DIR__.'/../global.php';
