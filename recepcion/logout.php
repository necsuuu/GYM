<?php
require_once __DIR__ . '/../config/database.php';
session_destroy();
header("Location: /recepcion/login.php");
exit;
