<?php
require __DIR__ . '/../config/config.php';
spl_autoload_register(function ($c) {
    foreach ([__DIR__ . '/../app/core/' . $c . '.php', __DIR__ . '/../app/models/' . $c . '.php'] as $f) {
        if (file_exists($f)) {
            require_once $f;
            return;
        }
    }
});
require __DIR__ . '/../app/core/Controller.php';
require __DIR__ . '/../app/core/Router.php';
session_set_save_handler(new DbSessionHandler(), true);
session_start();
(new Router())->dispatch();
