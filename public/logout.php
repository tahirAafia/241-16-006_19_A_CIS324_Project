<?php
require_once __DIR__ . '/../app/controllers/Auth.php';
Auth::logout();
redirect('login.php');
