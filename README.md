<h1>FastLight Framework</h1>

    		
<h2>Bienvenido!</h2>
        		
<a href="https://fastlight.org">FastLight</a> es un framework rápido y ligero para desarrollar aplicaciones web en PHP.

La creación de APIs RESTFUL ha sido separada a un proyecto distinto, llamado FastLightAPI.

Los repositorios en GitHub de ambos proyectos son:

- https://github.com/robertsallent/fastlight.git
- https://github.com/robertsallent/fastlightapi.git


FastLight está planteado como framework para docencia, pero se puede utilizar para desarrollos profesionales pequeños y medianos. Incorpora las características esenciales para crear aplicaciones web rápidas, sólidas y fiables, pero no incluye algunas funcionalidades que desarrollamos en clase (las encontraréis detalladas en la documentación y tutoriales). 

Todas las herramientas que incorpora han sido creadas expresamente para él, aunque está basado en frameworks PHP anteriores que he implementado desde 2013, cogiendo las ideas más interesantes en cada caso.

Su modo de empleo está inspirado en Laravel/Symfony (aunque sus ancestros se inspiraban en CodeIgniter), lo que deriva en una transición muy sencilla desde FastLight hacia Laravel, Symfony u otros frameworks MVC sobre PHP.	    
		   
<h2>Características</h2>
		    	
Como todo framework, dispone de herramientas para facilitar las tareas necesarias para llevar a buen término un proyecto web, de forma rápida y organizada.

<h3>Lo que incorpora de serie:</h3>

- Integración con Docker.
- Patrón de diseño MVC con kernel / controlador frontal. 
- Dispatcher con mapeo directo y router configurable.
- ORM con Query builder y clase base para los modelos, que hace uso de PDO con sentencias preparadas y "magia".
- Autoload mediante mapa de clases.
- Middleware.
- Gestión integrada de errores y herramientas de depuración.
- Registo en ficheros (LOG).
- Motor de plantillas con templates intercambiables.
- CSS con multitud de clases para facilitar la tarea de maquetación.
- Mecanismos para diseños adaptables con flex layout 
- Sistema para tests unitarios.
- Motor de estadísticas para analizar las visitas a las distintas URLs del proyecto.
- Mecanismos de búsqueda y paginación de resultados.
- Autenticación y autorización basada en roles.
- Librerias para trabajar con XML, JSON y CSV.
- Herramientas de exportacion de datos a múltiples formatos.
- Protección CSRF para formularios y APIs.
- Multitud de librerías para las funcionalidades habituales: trabajo con ficheros y directorios, subida de ficheros, bases de datos...
- Ejemplos, documentación, tutoriales y manuales para clase.
- ...

<h3>Lo que se desarrolla en clase:</h3>

- Formulario de contacto con envío de email.
- Espacio personal (home).
- Operaciones de registro y baja de usuario.
- Gestión de usuarios y roles.
- Otras operaciones del administrador.
- Aplicaciones de gestión completas.
- APIs restful.
- ...
                        
<h3>Lo que incoroprará en futuras versiones:</h3>
                       
- API Keys.
- ...
    				
  
<h2>IMPORTANTE</h2>
Estoy trabajando en la documentación sobre cómo implementar proyectos web completos haciendo uso de este framework. Estad atentos a mi <a href='https://www.linkedin.com/in/robert-sallent-l%C3%B3pez-4187a866'>LinkedIn</a>.
 
<h2>Requisitos</h2>

En docencia trabajamos cada año con las últimas versiones de PHP. En este sentido, el código del framework se va adaptando para funcionar en versiones nuevas, eliminando el soporte para las antiguas.

Actualmente, la versión 2.8.0 del framework ha sido testeada en PHP 8.2 con MySQL 8.0. Esto no quiere decir que no funcione en versiones ligeramente anteriores o posteriores, pero no se garantiza que lo haga.


<h2>Integración con Docker</h2>

Para montar el servidor con Docker, copia `.env.example` a `.env` en la raíz si
todavía no existe y completa las contraseñas de MySQL. Después, levanta los
servicios con este comando.

docker-compose up -d

Se creará todo lo necesario para poder trabajar, incuida la base de datos fastlight (que encontrarás en /docker/mysql/initdb) con las tablas base del framework.

Para crear tus propias aplicaciones, puedes cambiar los ficheros SQL de esta carpeta (recomendado) o importar el SQL posteriormente.

Para realizar las pruebas, en el navegador escribe:
- Pruebas de la aplicación: localhost:8080 
- Phpmyadmin: localhost:8081

<h2>Rutas</h2>

Selecciona el modo con `ROUTING` en `src/config/config.php`.

| Modo | Cómo se resuelve la petición |
| --- | --- |
| `DIRECT` | FastLight deduce el controlador y el método de la URL. Por ejemplo, `/admin/panel` llama a `AdminController::panel()`. |
| `ROUTER` | FastLight busca la primera regla coincidente en `src/config/routes.php`. Si no encuentra ninguna, devuelve un 404. |
| `BOTH` | FastLight consulta el fichero de rutas primero y usa el mapeo directo si no encuentra ninguna coincidencia. |

El fichero `src/config/routes.php` devuelve un array de rutas. Cada entrada indica el
controlador y el método al que se dirige la petición. Por ejemplo:

```php
'/estadisticas/{page}' => [StatController::class, 'list'],
```

`/estadisticas/2?orden=fecha` invoca `StatController::list(2)`. La consulta sigue
disponible en la petición. Cada variable entre llaves ocupa un segmento y los
argumentos se pasan al método de izquierda a derecha. Las rutas admiten la barra
final opcional. En ambos tipos de mapeo se ignoran las mayúsculas de las partes
fijas de la ruta y se conserva la escritura de los parámetros.

En el mapeo directo, `/FORGOT-PASSWORD` se resuelve como
`ForgotPasswordController::index()`. El nombre de controlador se convierte de
kebab-case a PascalCase y el nombre de método a camelCase.

Coloca las reglas literales antes de las variables que puedan coincidir con ellas.
Al usar `ROUTER`, declara las rutas de los enlaces, formularios y redirecciones
de tu aplicación. Usa `BOTH` para introducir reglas de forma gradual.

<h2>Configuración local</h2>

Copia `src/config/.env.example` a `src/config/.env` si el fichero local todavía no
existe. Ahí puedes configurar la URL, el router, el correo, la conexión PDO, la sesión,
las subidas y las opciones de depuración. El fichero local está excluido de Git.

Durante el arranque, `src/public/index.php` registra el autoload y carga el entorno.
`config.php` usa los ajustes obtenidos para definir las constantes de la aplicación.

Cada línea define un ajuste con `NOMBRE=valor`. Los comentarios empiezan por `#`
al principio de la línea. Escribe los booleanos como `true` o `false`. Usa comillas
simples para valores literales como rutas de Windows y comillas dobles con escapes
JSON si necesitas incluir comillas o espacios al principio o al final. FastLight
busca primero el ajuste en `src/config/.env`, después en el entorno del proceso PHP
y finalmente usa el valor por defecto de `config.php`.

Con Docker, el `.env` de la raíz configura Compose y la inicialización de MySQL.
Comprueba que `DB_NAME` corresponda a la base que vas a usar y que `DB_PASS` coincida
con la contraseña de `DB_USER`. Si usas `root`, corresponde a `MYSQL_ROOT_PASSWORD`.
Si usas la cuenta de `MYSQL_USER`, corresponde a `MYSQL_PASSWORD`.

En producción, configura `DEBUG=false`, `DISPLAY_ERRORS=false` y `TEST_ENABLED=false`.
Con HTTPS, activa `SESSION_COOKIE_SECURE=true`.

<h3>Clave de la aplicación</h3>

`APP_KEY` se usa para los hashes de contraseña y para cifrar el ZIP de backup.
En instalaciones nuevas con datos reales, elige una clave aleatoria privada de al
menos 32 bytes. La clave pública de la plantilla sirve para las cuentas de ejemplo
del SQL inicial. Si usas otra clave, genera las contraseñas de esas cuentas con ella.

Conserva la misma clave mientras uses la misma base de datos. Si se pierde o se cambia,
habrá que restablecer las contraseñas ya protegidas con esa clave. Las cuentas con hashes
MD5 se migran automáticamente tras un inicio de sesión correcto. Conserva también
las claves anteriores si necesitas abrir copias que se cifraron con ellas.

<h3>Recuperación de contraseña</h3>

El formulario de recuperación envía un enlace de un solo uso que caduca en 30
minutos. Configura `APP_URL` en `src/config/.env` con la dirección desde la que
los usuarios acceden a esa instalación. En producción, usa una URL HTTPS.

MySQL crea `password_resets` al inicializar Docker con un volumen nuevo. Si una base
existente aún no tiene esa tabla, selecciónala en phpMyAdmin y ejecuta solo el bloque
`CREATE TABLE IF NOT EXISTS password_resets` que está al final de
`docker/mysql/initdb/basic_tables.sql`. El fichero completo borra y vuelve a crear
la base de datos.

<h2>Consideraciones</h2>

<h3>Backup desde el panel de administración</h3>

En producción, sirve el panel por HTTPS. El formulario pide la contraseña del
administrador y el ZIP se abre con `APP_KEY`. Comparte el archivo solo con personas
autorizadas y mantén la clave privada, ya que también protege los hashes de login.

Para verificar TLS con una CA privada de MySQL, monta su certificado de CA en el
contenedor PHP y configura `BACKUP_DB_CA` con la ruta interna del certificado.
En desarrollo, con `DEBUG` activo y el servicio Docker `mysql`, se permite su
certificado autofirmado si no se ha configurado una CA.

Las credenciales para el volcado se leen de `src/config/config.php`. Si usas una cuenta
dedicada para la aplicación, concede únicamente los permisos necesarios. Para el volcado
de tablas, vistas y disparadores, el cliente necesita `SELECT`, `SHOW VIEW` y `TRIGGER`
según los objetos presentes. La imagen PHP incluye el cliente MariaDB. Usa el cliente
`mariadb` para restaurar el SQL extraído del ZIP.

Ha sido desarrollado completamente desde cero por <a href="https://robertsallent.com">Robert Sallent</a> y no tiene dependencias con paquetes externos. Su funcionamiento se explica en detalle en los cursos de <a href="https://php.net">PHP</a> y desarrollo web, que imparte desde 2010, en distintos <a href="https://serveiocupacio.gencat.cat/es/soc/com-ens-organitzem/centres-propis-formacio-cifo-cfpa/centres-dinnovacio-i-formacio-ocupacional-cifo/index.html">Centros de Innovación y Formación Ocupacional</a> (CIFO) de la província de Barcelona para la Generalitat de Catalunya.
        		   	   
     		   
<h2>Licencia</h2>    

FastLight se distribuye bajo licencia <b>GPL 3.0</b>, con lo que puedes usarlo libremente para desarrolar aplicaciones web sin tener que pagar absolutamente nada. Solamente tienes la obligación de reconocer al autor (Robert Sallent).
  

Estas son algunas consideraciones a tener en cuenta:
- Eres libre de usar este framework para desarrollar aplicaciones web y APIs para uso particular y profesional.
- En docencia, puedes usar tanto el framework como los apuntes y tutoriales. Si creas apuntes derivados de los originales no puedes omitir la mención al autor.
- Puedes desarrollar aplicaciones web y distribuirlas libremente. 
- Puedes obtener ingresos con las aplicaciones desarrolladas a partir de FastLight, pero si pretendes distribuir versiones modificadas o derivadas del framework, debes mantenerlas como Open Source.
- Si te es útil en el trabajo y sacas rendimiento de él, plantéate la posibilidad de realizar una donación al autor.

Este software es Open Source, el autor (Robert Sallent) <b>no se hará responsable de los errores o fallos de seguridad que se pudieran producir y de los daños que pudieran derivar de ello</b>.

Se aceptan sugerencias y los reportes de errores serán tenidos en consideración, actualizando o corrigiendo los problemas lo antes posible.


