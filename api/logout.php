<?php
require_once __DIR__ . '/../config/database.php';

session_destroy();
redirect('/includes/login.php');
