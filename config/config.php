<?php
// ============================================
// PROFIT GYM - Configuración principal
// ============================================

// Datos del gimnasio
define('GYM_NOMBRE', 'PROFIT GYM');
define('GYM_DIRECCION', '');
define('GYM_TELEFONO', '');

// Cuotas
define('CUOTA_REGULAR', 30000.00);
define('CUOTA_UNIVERSITARIO', 25000.00);

// Zona horaria
date_default_timezone_set('America/Argentina/Buenos_Aires');

// Modo debug (controlado por .env)
define('DEBUG', filter_var($_ENV['APP_DEBUG'] ?? 'false', FILTER_VALIDATE_BOOLEAN));

if (DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
