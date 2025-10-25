<?php
// Configuración simple. Edita estos valores según tu entorno en Hostinger o local.
// DB_TYPE: 'sqlite' o 'mysql'
define('DB_TYPE', getenv('DB_TYPE') ?: 'sqlite');

// Para SQLite, se usará el archivo data.sqlite en la raíz del proyecto
define('SQLITE_FILE', __DIR__ . DIRECTORY_SEPARATOR . 'data.sqlite');

// Para MySQL, define estas variables (puedes setearlas en el entorno del servidor)
define('MYSQL_HOST', getenv('MYSQL_HOST') ?: 'localhost');
define('MYSQL_USER', getenv('MYSQL_USER') ?: 'root');
define('MYSQL_PASSWORD', getenv('MYSQL_PASSWORD') ?: '');
define('MYSQL_DATABASE', getenv('MYSQL_DATABASE') ?: 'erp_db');

// Opcional: TWILIO variables (si deseas integrar Twilio en PHP después)
define('TWILIO_SID', getenv('TWILIO_SID') ?: '');
define('TWILIO_TOKEN', getenv('TWILIO_TOKEN') ?: '');
define('TWILIO_WHATSAPP_FROM', getenv('TWILIO_WHATSAPP_FROM') ?: '');

// Timezone
date_default_timezone_set('Europe/Madrid');

?>
