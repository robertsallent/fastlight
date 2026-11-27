<?php

/**
 * Configuración general de la aplicación web.
 *
 * public/index.php prepara el entorno antes de incluir este fichero.
 * Las directivas que usan env() consultan src/config/.env, el entorno del proceso
 * y el valor por defecto, en ese orden. El tipo del valor por defecto determina
 * si el ajuste se interpreta como texto, entero o booleano.
 * El resto de los valores se fija directamente en este fichero.
 *
 * Bloques de configuración
 * - Aplicación y enrutamiento
 * - Correo electrónico
 * - Versiones de PHP y HTTP
 * - Base de datos
 * - Usuarios, roles e imágenes
 * - Inicio de sesión
 * - Sesión y cookie de sesión
 * - Vistas y plantillas
 * - Paginación
 * - Subida de ficheros
 * - Aviso de cookies
 * - Depuración y registro de errores
 * - Tests y ejemplos
 * - Estadísticas de visitas
 * - CORS y autenticación de API
 *
 * Última revisión: 26/11/2026
 *
 * @author Robert Sallent <robert@fastlight.org>
 * @since 0.1.0
 * @since 1.0.0 se pueden configurar las vistas de error personalizadas
 * @since 1.1.5 añadidos los parámetros de configuración de subida de ficheros
 * @since 1.2.2 se puede configurar el mensaje de "aceptar cookies"
 * @since 1.4.2 se pueden configurar los roles que pueden ver test, errores y ejemplos HTML y se puede indicar la versión de la aplicación.
 * @since 1.4.5 se puede indicar que queremos que se compruebe la versión de PHP del servidor
 * @since 1.6.0 se han quitado algunas opciones de depuración (demasiadas opciones)
 * @since 1.7.5 se puede limitar el tamaño máximo del fichero de LOG.
 * @since 1.7.6 añadidas SESSION_NAME, SESSION_TIME y SESSION_COOKIE_EXPIRE
 * @since 1.8.3 añadida la posibilidad de indicar la carpeta para las fotos de perfil de usuario y su imagen por defecto.
 * @since 1.8.3 eliminada la constante ADMIN_ROLE, no aportaba nada y complicaba la comprensión del código
 * @since 1.9.8 añadida la constante TEST_ENABLED, que permite habilitar o deshabilitar los test.
 * @since 1.9.10 añadida la constante LANGUAGE_CODE, para indicar el código de idioma de la aplicación.
 * @since 2.0.2 añadida la constante DISPLAY_ERRORS, que permite mostrar errores en pantalla (en producción debe estar a false).
 * @since 2.0.6 añadidas nuevas directivas de configuración de correo
 * @since 2.0.8 añadidos nuevos parámetros de configuración de la cookie de sesión
 * @since 2.2.0 añadidas HTML_CHARSET, APP_AUTHOR, APP_URL, APP_LOGO, LOGIN_FIELD y ALLOW_OTHER_LOGIN_FIELD
 * @since 2.4.3 añadida APP_COLOR, que permite definir el color del tema para mejor integración de aspecto en el teléfono móvil.
 * @since 3.0.0 añadida ROUTING, que permite elegir entre mapeo directo de URLs o enrutamiento mediante las reglas definidas en el router (o ambas).
 */


/* -------------------------------------------------------------
 * APLICACIÓN Y ENRUTAMIENTO
 *
 * Identidad de la aplicación, presentación HTML y resolución de controladores y métodos.
 * -------------------------------------------------------------*/

/**
 * Nombre visible de la aplicación en las vistas y en los mensajes que la identifican.
 *
 * @var string
 */
define('APP_NAME', env('APP_NAME', 'FastLight Framework 3'));

/**
 * Nombre de autor que la plantilla utiliza por defecto en los metadatos HTML.
 *
 * @var string
 */
define('APP_AUTHOR', env('APP_AUTHOR', 'Robert Sallent'));

/**
 * URL pública base, con esquema. Se usa en metadatos y para construir enlaces de recuperación de contraseña.
 *
 * @var string
 */
define('APP_URL', env('APP_URL', 'https://fastlight.org'));

/**
 * URL de la imagen que se usa por defecto en los metadatos para compartir páginas.
 *
 * @var string
 */
define('APP_LOGO', env('APP_LOGO', 'https://fastlight.org/images/logos/fastlight.png'));

/**
 * Color CSS enviado en el metadato theme-color de las páginas.
 *
 * @var string
 */
define('APP_COLOR', env('APP_COLOR', '#579'));

/**
 * Clave privada y estable de al menos 32 bytes para el HMAC de las contraseñas y la protección del ZIP de backup.
 * Configúrala en el entorno. Cambiarla afecta a la comprobación de las contraseñas ya almacenadas.
 *
 * @var string
 */
define('APP_KEY', env('APP_KEY', ''));

/**
 * Modo de resolución de URLs. DIRECT interpreta la URL como controlador y método.
 * ROUTER usa las reglas de src/config/routes.php. BOTH prueba esas reglas primero y después el mapeo directo.
 *
 * @var string
 */
define('ROUTING', env('ROUTING', 'DIRECT'));

/**
 * Codificación declarada en el metadato charset de las páginas HTML.
 *
 * @var string
 */
define('HTML_CHARSET', env('HTML_CHARSET', 'UTF-8'));

/**
 * Código de idioma que las vistas usan en el atributo lang del documento.
 *
 * @var string
 */
define('LANGUAGE_CODE', env('LANGUAGE_CODE', 'es'));

/**
 * Versión de la aplicación que puede mostrarse en las páginas generadas.
 *
 * @var string
 */
define('APP_VERSION', '3.0.0-alpha2');

/**
 * Activa la presentación del número de versión mediante el componente de la plantilla.
 *
 * @var bool
 */
define('SHOW_VERSION', env('SHOW_VERSION', true));

/**
 * Clase de controlador que usa el mapeo directo cuando la URL omite ese segmento.
 *
 * @var string
 */
define('DEFAULT_CONTROLLER', env('DEFAULT_CONTROLLER', 'WelcomeController'));

/**
 * Método que usa el mapeo directo cuando la URL omite la operación.
 *
 * @var string
 */
define('DEFAULT_METHOD', env('DEFAULT_METHOD', 'index'));

/**
 * Trata las cadenas vacías de GET, POST y cookies como valores ausentes.
 * Si la lectura recibe un valor por defecto, devuelve ese valor. En otro caso devuelve null.
 *
 * @var bool
 */
define('EMPTY_STRINGS_TO_NULL', true);


/* -------------------------------------------------------------
 * CORREO ELECTRÓNICO
 *
 * Define el remitente predeterminado, el contacto administrativo y los ajustes SMTP que Email pasa a PHP.
 * En Docker, mail() utiliza msmtp. Su destino se configura en docker/php/Dockerfile.
 * -------------------------------------------------------------*/

/**
 * Servidor de correo saliente que Email::send() asigna a la directiva SMTP de PHP.
 *
 * @var string
 */
define('SMTP', env('SMTP', 'mailpit'));

/**
 * Puerto de correo saliente que Email::send() asigna a la directiva smtp_port de PHP. Se expresa como texto.
 *
 * @var string
 */
define('SMTP_PORT', env('SMTP_PORT', '1025'));

/**
 * Dirección de contacto del administrador que puede mostrarse en un error general de la aplicación.
 *
 * @var string
 */
define('ADMIN_EMAIL', env('ADMIN_EMAIL', 'admin@fastlight.test.local'));

/**
 * Nombre asociado al contacto administrativo para plantillas o integraciones que lo utilicen.
 *
 * @var string
 */
define('ADMIN_EMAIL_NAME', env('ADMIN_EMAIL_NAME', 'App admin'));

/**
 * Dirección de remitente que usa la clase Email por defecto.
 *
 * @var string
 */
define('DEFAULT_EMAIL', env('DEFAULT_EMAIL', 'no-reply@fastlight.test.local'));

/**
 * Nombre visible del remitente que usa la clase Email por defecto.
 *
 * @var string
 */
define('DEFAULT_EMAIL_NAME', env('DEFAULT_EMAIL_NAME', 'No-reply test'));


/* -------------------------------------------------------------
 * VERSIONES DE PHP Y HTTP
 *
 * Controla la comprobación de PHP al arrancar y los datos que utiliza la clase Response.
 * -------------------------------------------------------------*/

/**
 * Versión mínima de PHP exigida cuando CHECK_PHP_VERSION está activado.
 *
 * @var string
 */
define('MIN_PHP_VERSION', '8.4.0');

/**
 * Si vale true, el punto de entrada detiene el arranque cuando PHP es anterior a MIN_PHP_VERSION.
 *
 * @var bool
 */
define('CHECK_PHP_VERSION', true);

/**
 * Versión HTTP inicial que almacena cada objeto Response.
 * Al enviar la línea de estado, Response usa el protocolo indicado por el servidor en SERVER_PROTOCOL.
 *
 * @var string
 */
define('HTTP_VERSION', '1.1');

/**
 * Codificación que Response declara en la cabecera Content-Type.
 *
 * @var string
 */
define('RESPONSE_CHARSET', env('RESPONSE_CHARSET', 'utf-8'));


/* -------------------------------------------------------------
 * BASE DE DATOS
 *
 * Parámetros de conexión PDO y del cliente que genera el volcado SQL de administración.
 * -------------------------------------------------------------*/

/**
 * Nombre del controlador PDO usado para construir el DSN. El valor incluido corresponde a MySQL.
 *
 * @var string
 */
define('SGDB',env('SGDB', 'mysql'));

/**
 * Host de la base de datos. En Docker Compose, mysql es el nombre del servicio.
 *
 * @var string
 */
define('DB_HOST',env('DB_HOST', 'mysql'));

/**
 * Cuenta con la que la aplicación se identifica ante la base de datos.
 *
 * @var string
 */
define('DB_USER',env('DB_USER', 'root'));

/**
 * Contraseña de DB_USER. Su valor se puede proporcionar en src/config/.env o en el entorno del proceso.
 *
 * @var string
 */
define('DB_PASS',env('DB_PASS', ''));

/**
 * Nombre de la base de datos usada por la aplicación y seleccionada para el volcado.
 *
 * @var string
 */
define('DB_NAME',env('DB_NAME', 'fastlight'));

/**
 * Puerto TCP del servidor de base de datos, expresado como entero.
 *
 * @var int
 */
define('DB_PORT',  env('DB_PORT', 3306));

/**
 * Ruta al certificado de la CA privada que el cliente de volcado usa para verificar el servidor.
 * Una cadena vacía deja que el controlador de administración elija la verificación según el entorno.
 *
 * @var string
 */
define('BACKUP_DB_CA', env('BACKUP_DB_CA', ''));

/**
 * Juego de caracteres solicitado en la conexión PDO.
 *
 * @var string
 */
define('DB_CHARSET',env('DB_CHARSET', 'utf8'));


/* -------------------------------------------------------------
 * USUARIOS, ROLES E IMÁGENES
 *
 * Ajustes de contraseñas, catálogos de roles, permisos por sección e imágenes de perfil.
 * -------------------------------------------------------------*/

/**
 * Longitud mínima en caracteres que se exige al elegir una nueva contraseña en la recuperación de acceso.
 *
 * @var int
 */
define('PASSWORD_LENGTH', 6);

/**
 * Catálogo asociativo de roles. Cada etiqueta visible corresponde a un identificador de rol.
 *
 * @var array
 */
define('USER_ROLES', [
    'Usuario'       => 'ROLE_USER',
    'Administrador' => 'ROLE_ADMIN',
    'Test'          => 'ROLE_TEST',
    'API'           => 'ROLE_API',
    'Estudiante'    => 'ROLE_STUDENT',
    'Debug'         => 'ROLE_DEBUG',
    'Bloqueado'     => 'ROLE_BLOCKED'
]);

/**
 * Roles que permiten acceder al panel de administración. Basta con tener uno de los indicados.
 *
 * @var array
 */
define('ADMIN_PANEL_ROLES', ['ROLE_ADMIN', 'ROLE_TEST']);

/**
 * Roles que permiten consultar y gestionar el registro de errores desde su controlador.
 *
 * @var array
 */
define('ERROR_ROLES', ['ROLE_ADMIN']);

/**
 * Roles que permiten consultar y ejecutar los tests y ejemplos cuando TEST_ENABLED está activo.
 *
 * @var array
 */
define('TEST_ROLES', ['ROLE_ADMIN', 'ROLE_TEST']);

/**
 * Roles que permiten consultar y gestionar las estadísticas de visitas.
 *
 * @var array
 */
define('STATS_ROLES', ['ROLE_ADMIN', 'ROLE_TEST']);

/**
 * Ruta pública a la carpeta desde la que se sirven las imágenes de perfil.
 *
 * @var string
 */
define('USER_IMAGE_FOLDER',env('USER_IMAGE_FOLDER', '/images/users'));

/**
 * Nombre del fichero que se usa como imagen de perfil predeterminada dentro de USER_IMAGE_FOLDER.
 *
 * @var string
 */
define('DEFAULT_USER_IMAGE', env('DEFAULT_USER_IMAGE', 'default.png'));

/**
 * Límite previsto, en bytes, para código que implemente subidas de imágenes de perfil.
 * El valor 0 representa un límite desactivado.
 *
 * @var int
 */
define('USER_IMAGE_MAX_SIZE', env('USER_IMAGE_MAX_SIZE', 0));


/* -------------------------------------------------------------
 * INICIO DE SESIÓN
 *
 * Define el identificador de acceso, el destino tras iniciar sesión y el registro de intentos fallidos.
 * -------------------------------------------------------------*/

/**
 * Campo de la tabla users que se compara con el identificador introducido.
 * Admite email, phone o both para aceptar cualquiera de los dos. Un campo adicional requiere ALLOW_OTHER_LOGIN_FIELD.
 *
 * @var string
 */
define('LOGIN_FIELD', env('LOGIN_FIELD', 'email'));

/**
 * Permite indicar otra columna válida de users en LOGIN_FIELD. El valor de esa columna debería ser único por usuario.
 *
 * @var bool
 */
define('ALLOW_OTHER_LOGIN_FIELD', false);

/**
 * Ruta predeterminada tras identificarse. Una operación pendiente tiene prioridad sobre este ajuste.
 *
 * @var string
 */
define('REDIRECT_AFTER_LOGIN', env('REDIRECT_AFTER_LOGIN', '/'));

/**
 * Guarda los intentos fallidos de identificación en el fichero LOGIN_ERRORS_FILE.
 *
 * @var bool
 */
define('LOG_LOGIN_ERRORS', env('LOG_LOGIN_ERRORS', false));

/**
 * Ruta al fichero que recibe los intentos fallidos cuando LOG_LOGIN_ERRORS está activado.
 *
 * @var string
 */
define('LOGIN_ERRORS_FILE', env('LOGIN_ERRORS_FILE', '../logs/login.log'));

/**
 * Guarda los intentos fallidos de identificación en la tabla configurada en ERROR_DB_TABLE.
 *
 * @var bool
 */
define('DB_LOGIN_ERRORS', env('DB_LOGIN_ERRORS', false));


/* -------------------------------------------------------------
 * SESIÓN Y COOKIE DE SESIÓN
 *
 * Controla la conservación de los datos de sesión en PHP y los atributos de su cookie.
 * -------------------------------------------------------------*/

/**
 * Nombre de la sesión de PHP y de la cookie que transporta su identificador.
 *
 * @var string
 */
define('SESSION_NAME', env('SESSION_NAME', 'FL3SESSID'));

/**
 * Tiempo en segundos tras el cual PHP puede eliminar datos de sesión inactivos. Se aplica a session.gc_maxlifetime.
 *
 * @var int
 */
define('SESSION_TIME', env('SESSION_TIME', 1440));

/**
 * Duración de la cookie de sesión en segundos. El valor 0 crea una cookie de sesión del navegador.
 *
 * @var int
 */
define('SESSION_COOKIE_EXPIRE', env('SESSION_COOKIE_EXPIRE', 0));

/**
 * Con true, el navegador solo envía la cookie de sesión mediante una conexión HTTPS.
 *
 * @var bool
 */
define('SESSION_COOKIE_SECURE', env('SESSION_COOKIE_SECURE', false));

/**
 * Con true, el navegador restringe el acceso de JavaScript a la cookie de sesión.
 *
 * @var bool
 */
define('SESSION_COOKIE_HTTPONLY', env('SESSION_COOKIE_HTTPONLY', true));


/* -------------------------------------------------------------
 * VISTAS Y PLANTILLAS
 *
 * Ubicación de los ficheros de vista y elección de los componentes que los enmarcan.
 * -------------------------------------------------------------*/

/**
 * Ruta base en el servidor desde la que View busca y carga los ficheros PHP de las vistas.
 *
 * @var string
 */
define('VIEWS_FOLDER', __DIR__.'/../mvc/views');

/**
 * Clase de plantilla que se usa por defecto. Se incluyen Base, Dark y Retro.
 * Un usuario identificado puede seleccionar su propia plantilla.
 *
 * @var string
 */
define('TEMPLATE', env('TEMPLATE', 'Base'));


/* -------------------------------------------------------------
 * PAGINACIÓN
 *
 * Valor predeterminado para las consultas y los listados que se dividen en páginas.
 * -------------------------------------------------------------*/

/**
 * Número predeterminado de registros por página en los listados paginados.
 *
 * @var int
 */
define('RESULTS_PER_PAGE', 10);


/* -------------------------------------------------------------
 * SUBIDA DE FICHEROS
 *
 * Destino y límite predeterminados que usa UploadedFile al validar y guardar archivos.
 * -------------------------------------------------------------*/

/**
 * Directorio del servidor donde UploadedFile guarda los ficheros subidos por defecto.
 *
 * @var string
 */
define('UPLOAD_FOLDER', env('UPLOAD_FOLDER', '../storage'));

/**
 * Tamaño máximo predeterminado por fichero subido, en bytes.
 * El valor 0 desactiva el límite de FastLight. Los límites de subida del servidor siguen aplicándose.
 *
 * @var int
 */
define('UPLOAD_MAX_SIZE', env('UPLOAD_MAX_SIZE', 0));


/* -------------------------------------------------------------
 * AVISO DE COOKIES
 *
 * Controla el aviso y la cookie que recuerda que el usuario lo ha aceptado.
 * -------------------------------------------------------------*/

/**
 * Muestra el aviso de cookies mientras el navegador carezca de la cookie de aceptación.
 *
 * @var bool
 */
define('ACCEPT_COOKIES', true);

/**
 * Texto del aviso de cookies. La plantilla lo convierte a HTML con el helper toHTML().
 *
 * @var string
 */
define(
    'ACCEPT_COOKIES_MESSAGE',
    "Para visitar este sitio debes aceptar las cookies. 
     Este cuadro de diálogo se puede configurar para que aparezca o no en el fichero config.php."
);

/**
 * Nombre de la cookie que identifica la aceptación del aviso.
 *
 * @var string
 */
define('ACCEPT_COOKIES_NAME', 'accept-cookies');

/**
 * Fecha de caducidad de la cookie como marca temporal Unix en segundos.
 * El valor actual vence una semana después del momento de creación. El valor 0 crea una cookie de sesión.
 *
 * @var int
 */
define('ACCEPT_COOKIES_EXPIRATION', time()+604800);


/* -------------------------------------------------------------
 * DEPURACIÓN Y REGISTRO DE ERRORES
 *
 * Separa la presentación de errores, su persistencia en disco o base de datos y las vistas personalizadas.
 * -------------------------------------------------------------*/

/**
 * Con false, el arranque desactiva display_errors de PHP.
 * Con true, se aplica la configuración de visualización del servidor.
 *
 * @var bool
 */
define('DISPLAY_ERRORS', env('DISPLAY_ERRORS', true));

/**
 * Activa los detalles de diagnóstico de FastLight en las respuestas de error.
 * Los usuarios con ROLE_DEBUG pueden ver esos detalles cuando el modo general está desactivado.
 *
 * @var bool
 */
define('DEBUG', env('DEBUG', true));

/**
 * Secciones del informe de depuración que se muestran junto al error.
 * user incluye el usuario y el cliente. trace incluye el origen y la traza de llamadas.
 * request incluye el contexto HTTP. session incluye los datos de sesión.
 *
 * @var array
 */
define('DEBUG_INFO', [
    'user',
    'trace',
    'request',
    'session',
]);

/**
 * Habilita el registro en ERROR_LOG_FILE de los fallos que recibe ErrorHandler.
 *
 * @var bool
 */
define('LOG_ERRORS', env('LOG_ERRORS', true));

/**
 * Ruta al fichero que recibe las excepciones cuando LOG_ERRORS está activado.
 *
 * @var string
 */
define('ERROR_LOG_FILE', env('ERROR_LOG_FILE', '../logs/error.log'));

/**
 * Límite por fichero gestionado por Log, en bytes, incluidos los registros de errores y de login.
 * El valor configurado equivale a 8 MiB. El valor 0 desactiva el límite.
 *
 * @var int
 */
define('LOG_MAX_SIZE', 8388608);

/**
 * Habilita el registro en base de datos de los fallos que recibe ErrorHandler.
 * Se requiere una petición inicializada y una conexión disponible.
 *
 * @var bool
 */
define('DB_ERRORS', env('DB_ERRORS', true));

/**
 * Nombre de la tabla que usa AppError para los errores y los intentos fallidos almacenados en la base de datos.
 *
 * @var string
 */
define('ERROR_DB_TABLE', 'errors');

/**
 * Permite usar una vista httperrors/<código>.php si existe, por ejemplo httperrors/404.php.
 * Cuando falta la vista específica, se utiliza la vista genérica de error.
 *
 * @var bool
 */
define('USE_CUSTOM_ERROR_VIEWS', true);


/* -------------------------------------------------------------
 * TESTS Y EJEMPLOS
 *
 * Controla la disponibilidad y la ubicación de los ejemplos ejecutables desde TestController.
 * -------------------------------------------------------------*/

/**
 * Habilita el acceso a tests y ejemplos para los usuarios autorizados en TEST_ROLES.
 *
 * @var bool
 */
define('TEST_ENABLED', env('TEST_ENABLED', true));

/**
 * Ruta base del servidor desde la que TestController enumera y carga los tests y ejemplos PHP.
 *
 * @var string
 */
define('TEST_FOLDER', __DIR__.'/../test');


/* -------------------------------------------------------------
 * ESTADÍSTICAS DE VISITAS
 *
 * Controla el recuento por URL que realizan los controladores que tienen habilitado el seguimiento.
 * -------------------------------------------------------------*/

/**
 * Activa el registro de visitas en los controladores que realizan seguimiento.
 *
 * @var bool
 */
define('SAVE_STATS', env('SAVE_STATS', true));

/**
 * Nombre de la tabla donde el modelo Stat guarda los recuentos de visitas.
 *
 * @var string
 */
define('STATS_TABLE', 'stats');


/* -------------------------------------------------------------
 * CORS Y AUTENTICACIÓN DE API
 *
 * Request::allowedByCors() consulta ALLOW_METHODS para comprobar el método HTTP.
 * Las demás directivas quedan disponibles para integraciones que preparen cabeceras CORS o autentiquen peticiones de API.
 * -------------------------------------------------------------*/

/**
 * Origen previsto para la cabecera Access-Control-Allow-Origin en una integración CORS.
 *
 * @var string
 */
define('ALLOW_ORIGIN', env('ALLOW_ORIGIN', 'http://localhost'));

/**
 * Métodos HTTP en mayúsculas, separados por comas, que admite Request::allowedByCors().
 *
 * @var string
 */
define('ALLOW_METHODS', 'POST, GET, PUT, DELETE, OPTIONS');

/**
 * Nombres de las cabeceras de petición previstas para Access-Control-Allow-Headers, separados por comas.
 *
 * @var string
 */
define('ALLOW_HEADERS', 'csrf_token');

/**
 * Valor textual previsto para Access-Control-Allow-Credentials. La cadena 'true' indica que se admiten credenciales.
 *
 * @var string
 */
define('ALLOW_CREDENTIALS', 'true');

/**
 * Identificador del mecanismo de autenticación de API. COOKIE designa la autenticación mediante cookie de sesión.
 *
 * @var string
 */
define('API_AUTHENTICATION', 'COOKIE');
