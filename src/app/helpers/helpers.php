<?php

/**
 * Funciones helper para realizar tareas habituales.
 *
 * Última revisión: 21/09/2026
 *
 * @author Robert Sallent <robert@fastlight.org>
 *
 * @since 1.4.2 añadidos request() y user().
 * @since 1.7.4 añadidos helpers formatInt() y formatFloat()
 * @since 2.0.0 añadido el helper humanDate()
 * @since 2.1.0 añadidas snakeToCamel() y snake()
 * @since 2.4.3 nuevas funciones kebab(), camel(), fromKebab(), fromCamel(), fromSnake(), kebabToCamel() y camelToKebab()
 * @since 2.9.0 nueva función pascalToSnake()
 * @since 2.12.0 nuevo helper e()
 */


/*
 |--------------------------------------------------------------------------
 | CONFIGURACIÓN DE ENTORNO
 |--------------------------------------------------------------------------
*/


/**
 * Obtiene un ajuste del fichero local, del entorno del proceso o del valor por defecto.
 *
 * La búsqueda sigue ese orden. El tipo del valor por defecto determina la conversión.
 * Sin valor por defecto, devuelve el texto original o null si falta la variable.
 *
 * @param string $name Nombre del ajuste, por ejemplo DB_PORT.
 * @param string|int|bool|null $default Valor de respaldo y tipo esperado.
 * @return string|int|bool|null Valor resuelto.
 * @throws RuntimeException Si falla la carga o un ajuste entero o booleano es inválido.
 */
function env(string $name, string|int|bool|null $default = null):string|int|bool|null{
    $value = App::loadEnv()[$name] ?? getenv($name);

    // getenv() devuelve false si falta la variable. Una cadena vacía sigue siendo un valor.
    if($value === false)
        return $default;

    if($default === null || is_string($default))
        return $value;

    $filter = is_bool($default) ? FILTER_VALIDATE_BOOLEAN : FILTER_VALIDATE_INT;
    $typed = filter_var($value, $filter, FILTER_NULL_ON_FAILURE);
    if($value === '' || $typed === null)
        throw new RuntimeException("Valor incorrecto para {$name} en la configuración de entorno.");

    return $typed;
}



/*
 |--------------------------------------------------------------------------
 | DEPURACIÓN Y VOLCADO DE DATOS SOBRE EL DOCUMENTO
 |--------------------------------------------------------------------------
*/


/**
 * Función para volcar el contenido de variables sobre el documento.
 * Útil para depuración.
 *
 * @param mixed ...$things variable a mostrar.
 * @return void
 */
function dump(...$things){
    echo "<pre>";
    
    foreach($things as $thing)
        var_dump($thing);
    
    echo "</pre>";
}


/**
 * Dump and Die, vuelca el contenido de variables sobre el documento
 * y detiene la ejecución.
 *
 * @param mixed $thing variable a mostrar.
 * @param string $message mensaje a mostrar al finalizar la ejecución.
 * @return void
 */
function dd($thing, string $message = 'Se detuvo la ejecución.'){
    dump($thing);
    die($message);
}



/*
 |--------------------------------------------------------------------------
 | ARRAYS
 |--------------------------------------------------------------------------
*/


/**
 * Convierte un array en string para ser mostrado en vistas o mensajes.
 * 
 * @param array $lista array a convertir.
 * @param bool $brackets mostrar corchetes rodeando el array?
 * @param bool $associative se trata de un array asociativo?
 * @param string $separator separador de elementos, por defecto la coma y un espacio.
 * @param string $keyValueSeparator separador entre clave y valor.
 * 
 * @return string representación del array a modo texto.
 */
function arrayToString(
    array $lista,
    bool $brackets    = true,
    bool $associative = true,
    string $separator = ", ",
    string $keyValueSeparator = " => "
):string{
    
    $texto = '';
    
    foreach($lista as $clave => $valor){
        
        if(gettype($valor)=='array')
            $valor = arrayToString($valor, $brackets, $associative, $separator);
        
        $texto .= $associative ? "$clave $keyValueSeparator $valor$separator" : "$valor$separator";
    }
    
    return $brackets ? '[ '.rtrim($texto, "$separator").' ]' : rtrim($texto, "$separator");
}


/*
 |--------------------------------------------------------------------------
 | STRINGS
 |--------------------------------------------------------------------------
 */

/**
 * Convierte un texto a lower snake case
 *
 * @param string $texto el texto a convertir
 * @return string el texto convertido
 */
function snake(string $texto): string {
    // reemplaza espacios o guiones por guiones bajos
    $texto = preg_replace('/[\s\-]+/', '_', $texto);
    
    // inserta guiones bajos antes de mayúsculas (de camel case a snake case)
    $texto = preg_replace('/([a-z])([A-Z])/', '$1_$2', $texto);
    
    // convierte todo a minúsculas
    return strtolower($texto);
}


/** Convierte un texto a lower kebab case
 * 
 * @param string $texto texto original
 * @return string resultado en kebab case
 */
function kebab(string $texto): string {
    return strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $texto), '-'));
}


/** Convierte un texto a camel case
 * 
 * @param string $texto texto a convertir
 * @param bool $pascal si deseamos usar pascal case (inicial en mayúsculas)
 * @return string resultado
 */
function camel(
    string $texto, 
    bool $pascal = false
): string {
    
    // realiza las sustituciones
    $resultado = str_replace(' ', '', ucwords(preg_replace('/[^a-z0-9]+/i', ' ', strtolower($texto))));
    
    // retorna el resultado, la inicial estará en mayúsculas si se indicó Pascal case
    return $pascal ? $resultado : lcfirst($resultado);
}


/**
 * Convierte de snake case a camel o Pascal case
 *
 * @param string $texto texto a convertir
 * @param bool $pascal si está a true retornará Pascal Case (inicial en mayúsculas). Opcional, por defecto false
 *
 * @return string el resultado de pasar de snake a camel case o Pascal case
 */
function snakeToCamel(
    string $texto, 
    bool $pascal = false
): string {
    
    // divide la cadena en partes separadas por guiones bajos
    $partes = explode('_', strtolower($texto));
    
    // convierte la primera letra de cada parte en mayúscula
    $partes = array_map('ucfirst', $partes);
    $resultado = implode('', $partes);
    
    // retorna Pascal case o camel case
    return $pascal? $resultado : lcfirst($resultado);
}



/** Pasa de camel case a snake case
 * 
 * @param string $texto texto a convertir
 * @return string texto en snake case
 */
function camelToSnake(string $texto): string {
    
    // separa transición minúscula número a mayúscula
    $resultado = preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $texto);
    
    // separa bloques de mayúsculas seguidas (HTTPResponse → HTTP_Response)
    $resultado = preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1_$2', $resultado);
    
    return mb_strtolower($resultado, 'UTF-8');
}



/** Pasa de Pascal case a snake case
 *
 * @param string $texto texto a convertir
 * @return string texto en snake case
 */
function pascalToSnake(string $texto): string{
    // separa transición: minúscula/número a mayúscula
    $resultado = preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $texto);
    
    // separa bloques de mayúsculas (HTTPResponse a HTTP_Response)
    $resultado = preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1_$2', $resultado);
    
    return mb_strtolower($resultado, 'UTF-8');
}



/** Pasa un texto de kebab case a camel case
 *
 * @param string $texto texto en kebab-case
 * @param bool $pascal opcional, true si queremos el texto en Pascal case
 * @return string texto en camel case
 */
function kebabToCamel(
    string $texto,
    bool $pascal = false
) {
    $resultado = lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $texto))));
    return $pascal? ucfirst($resultado) : $resultado;
}


/** Pasa un texto de camel a kebab kase
 *
 * Ojo, alfabeto inglés sin acentos ni diéresis ni "ñ" ni "ç"...
 *
 * @param string $texto texto en camel case
 * @param bool $pascal opcional, true si queremos el texto en Pascal case
 * @return string texto en kebab case
 */
function camelToKebab(
    string $texto,
    bool $pascal = false
) {
    $resultado = strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $texto));
    return $pascal? ucfirst($resultado) : $resultado;
}



/** Pasa de snake case a texto
 * 
 * @param string $texto texto a convertir
 * @param bool $capitalize si queremos las iniciales de cada palabra en mayúsculas
 * @return string resultado
 */
function fromSnake(
    string $texto,
    bool $capitalize = false
): string {
    
    // quita los guiones bajos
    $resultado = str_replace('_', ' ', strtolower($texto));
    
    // retorna el resultado
    return $capitalize ? ucwords($resultado) : $resultado;
}


/** Pasa de kebab case a texto
 *
 * @param string $texto texto a convertir
 * @param bool $capitalize si queremos las iniciales de cada palabra en mayúsculas
 * @return string resultado
 */
function fromKebab(
    string $texto,
    bool $capitalize = false
): string {
    
    // quita los guiones bajos
    $resultado = str_replace('-', ' ', strtolower($texto));
    
    // retorna el resultado
    return $capitalize ? ucwords($resultado) : $resultado;
}


/**
 * Pasa de camel case a texto
 *
 * @param string $texto texto a convertir
 * @param bool $capitalizar si queremos las iniciales de cada palabra en mayúsculas
 * @return string resultado
 */

function fromCamel(
    string $texto,
    bool $capitalizar = false
): string {
    
    // separa palabras antes de cada mayúscula
    $resultado = preg_replace('/(?<!^)[A-Z]/', ' $0', $texto);
    
    // pasa a minúsculas
    $resultado = strtolower($resultado);
    
    // capitaliza si se indica
    return $capitalizar ? ucfirst($resultado) : $resultado;
}

/*
 |--------------------------------------------------------------------------
 | FORMATEANDO HTML
 |--------------------------------------------------------------------------
 */
/**
 * Normaliza los saltos de línea en \n. 
 * 
 * Se implementa de esta forma porque FastLight (por ahora) guarda los datos escapados y las entidades
 * en la base de datos. Al ser un framework para docencia, lo hago así por seguridad.
 * 
 * @param string $text texto a normalizar
 * @return string texto normalizado
 */
function makeEndLines(string $text = ''): string{
    // Normalizar y eliminar saltos de línea consecutivos
    $text = preg_replace("/(?:&#13;&#10;|&#13;|&#10;){2,}/", "\n", $text);
    
    // eliminar los saltos de línea al inicio y final
    return trim($text, "\n");
}

/**
 * Convierte un texto a párrafos HTML.
 * 
 * Añade las etiquetas <p> y </p> al inicio y final y reemplaza los saltos de línea \n
 * por las etiquetas de cierre y apertura de párrafo. Además colapsa los espacios
 * en blanco consecutivos.
 * 
 * @param string $text texto a convertir
 * 
 * @return string texto metido en párrafos.
 */
function makeParagraphs(string $text    = ''):string{
    
     // cambia los saltos de línea por etiquetas HTML
    $text =  str_replace("\n", "</p><p>", $text);
    // $text =  str_replace('&#10;', "</p><p>", $text);
        
    // elimina espacios en blanco consecutivos
    $text = preg_replace('/\s+/', ' ', $text);
    
    return "<p>{$text}</p>";
}


/**
 * Convierte líneas que comienzan por guión en listas HTML.
 * Cada línea se considera un "párrafo".
 * 
 * @param string $html el texto a procesar.
 * 
 * @return string el HTML con las listas convertidas.
 */
function makeLists(string $html) {

    // Separar por saltos de línea
    $lineas = preg_split('/\r\n|\r|\n/', $html);

    $resultado = '';
    $enLista = false;

    foreach ($lineas as $linea) {

        $contenido = trim($linea);

        // Línea vacía → cerrar lista si está abierta y saltar
        if ($contenido === '') {
            if ($enLista) {
                $resultado .= "</ul>\n";
                $enLista = false;
            }
            continue;
        }

        // Detecta si la línea comienza por guión
        if (preg_match('/^\s*-\s*/', $contenido)) {

            // Abrir lista si no está abierta
            if (!$enLista) {
                $resultado .= "<ul>\n";
                $enLista = true;
            }

            // Quitar el guión y espacios
            $contenidoSinGuion = preg_replace('/^\s*-\s*/', '', $contenido);

            $resultado .= "\t<li>$contenidoSinGuion</li>\n";

        } else {

            // Terminar lista si está abierta
            if ($enLista) {
                $resultado .= "</ul>\n";
                $enLista = false;
            }

            $resultado .= "<p>$contenido</p>\n";
        }
    }

    // Cerrar lista si el texto termina dentro de una lista
    if ($enLista) {
        $resultado .= "</ul>\n";
    }

    return $resultado;
}



/**
 * Convierte los enlaces de texto en enlaces HTML
 *
 * @param string $html texto donde realizar la sustitución
 * @return string
 */
function makeLinks(string $html): string {
     return preg_replace_callback(
        '/\b(https?:\/\/[^\s,<>"\'()]+)/i',
        function ($match) {
            $href    = preg_replace('/(?:[.;:!?\'""]|(?:&#0*39;|&apos;|&quot;))+$/', '', $match[1]);
            $display = $match[1];
            return "<a href='{$href}' rel='nofollow noopener noreferrer'>{$display}</a> ";
        },
        $html
    );
}


/**
 * Convierte las líneas que comiencen por _hx en cabeceras de orden x (<hx>)
 *
 * @param string $html
 * @return string|array|null
 */
function makeHeaders(string $html = '') {
    // Buscar todas las líneas que comiencen por _h[1-6]
    return preg_replace_callback(
        '/_h([1-6])\s(.*?)\n/s',                          // regexp de búsqueda
        function($match){
            return "<h{$match[1]}>{$match[2]}</h{$match[1]}>";      // retorna las líneas bien formadas
        },
        $html
    );
}


/**
 * Convierte las direcciones de correo en enlaces HTML.
 *
 * @param string $html Texto donde realizar la sustitución.
 * @return string
 */
function makeEmails(string $html): string{
    return preg_replace_callback(
        '/(?<![="\'])\b([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})\b/i',
        function ($match) {
            $email = $match[1];
            
            return "<a href=\"mailto:{$email}\">{$email}</a>";
        },
        $html
    );
}

/**
 * Convierte _b...b_ en texto en negrita.
 *
 * @param string $html Texto donde realizar la sustitución.
 * @return string
 */
function makeBold(string $html): string{
    return preg_replace(
        '/_b(.*?)b_/s',
        '<strong>$1</strong>',
        $html
    );
}


/**
 * Procesa un texto para mostrarlo como HTML.
 *
 * @param string|null $text
 * @param bool $endLines
 * @param bool $lists
 * @param bool $headers
 * @param bool $links
 * @param bool $paragraphs
 * @param bool $bold
 * @param bool $emails
 * @return string
 */
function toHTML(
    ?string $text    = null,
    bool $endLines   = true,
    bool $lists      = true,
    bool $headers    = true,
    bool $links      = true,
    bool $paragraphs = true,
    bool $bold       = true,
    bool $emails     = true
): string {
    
    // si no hay texto...
    if ($text === null || $text === '')
        return '';
   
    // lista de transformaciones a aplicar
    $transformations = [
        'makeEndLines'   => $endLines,
        'makeLists'      => $lists,
        'makeHeaders'    => $headers,
        'makeParagraphs' => $paragraphs,
        'makeBold'       => $bold,
        'makeEmails'     => $emails,
        'makeLinks'      => $links,
    ];

    // aplicar las transformaciones
    foreach ($transformations as $function => $enabled) 
        if ($enabled) 
            $text = $function($text);

    // retorna el resultado
    return $text;
}



/**
 * Decodifica el html_entities en las cadenas de texto de objetos.
 *
 * Útil para respuestas de APIS.
 *
 * @param mixed $obj
 * @return mixed
 */
function decodeStringFields(mixed $obj):mixed{
    
    foreach ($obj as $key => $value)
        if (is_string($value)){
            // Primero decodificamos entidades HTML normales
            $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            // Luego reemplazamos los &#13; por salto de línea
            $decoded = str_replace(["\r", "\n", "&#13;"], " ", $decoded);
            // También podemos limpiar múltiples espacios
            $decoded = preg_replace('/\s+/', ' ', $decoded);
            $obj->$key = $decoded;
    }
    
    // retorna el objeto con las html_entities decodificadas
    return $obj;
}



    
/**
 * Escapa texto para salida segura en HTML.
 *
 * @param mixed $value
 * @param bool $doubleEncode evita re-escape si ya está escapado
 * @return string
 */
function e(mixed $value, bool $doubleEncode = false): string{
    if ($value === null)
        return '';
    
    if (is_object($value) && !method_exists($value, '__toString'))
        return '';
    
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', $doubleEncode);
}


/*
 |--------------------------------------------------------------------------
 | FORMATEO DE NÚMEROS
 |--------------------------------------------------------------------------
 */

/**
 * Formatea un número entero para poner el separador de miles
 * 
 * @param int $number el número a formatear
 * 
 * @return string el número formateado
 */
function formatInt(int $number):string{
    return number_format($number, 0, ',', '.');
}



/**
 * Formatea un número float para poner el separador de miles y de decimales
 *
 * @param float $number el número a formatear
 *
 * @param int $decimal
 * @return string el número formateado
 */
function formatFloat(float $number, int $decimal = 0):string{
    return number_format($number, $decimal, ',', '.');
}



/*
 |--------------------------------------------------------------------------
 | FECHAS
 |--------------------------------------------------------------------------
 */

/**
 * Formatea las fechas a modo texto, por ejemplo: 11 de septiembre de 2025
 * 
 * @param string $date fecha a formatear
 * @param bool $time permite indicar si se debe mostrar también la hora en formato hh:mm:ss
 * @param string $lang código de idioma 
 * 
 * @return string fecha formateada a modo de texto
 */
function humanDate(
    string $date, 
    bool $time      = true,
    string $lang    = 'ES'   
):string{
    
    // tomar el idioma del config.php (si está definido)
    $lang = defined('LANGUAGE_CODE') ? LANGUAGE_CODE : $lang;
    
    switch(strtoupper($lang)){
        case 'ES':
            $months = ["enero", "febrero", "marzo", "abril", "mayo", "junio", "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre"];
            break;
            
        case 'CA':
            $months = ["gener", "febrer", "març", "abril", "maig", "juny", "juliol", "agost", "setembre", "octubre", "novembre", "desembre"];
            break;
            
        case 'FR':
            $months = ["janvier", "février", "mars", "avril", "mai", "juin", "juillet", "août", "septembre", "octobre", "novembre", "décembre"];
            break;
            
        case 'DE':
            $months = ["Januar", "Februar", "März", "April", "Mai", "Juni", "Juli", "August", "September", "Oktober", "November", "Dezember"];
            break;
            
        default:
            $months = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
            break;
    }
    
    
    $dateTime = explode(" ", $date);
    $dateArray = explode("-", $dateTime[0]);
    
    $result = intval($dateArray[2])." de ".$months[$dateArray[1]-1]." de ".$dateArray[0];
    
    if($time && ($dateTime[1] ?? false))
        $result .= ", a las ".$dateTime[1];   
    
    return $result;
}


/*
 |--------------------------------------------------------------------------
 | REQUESTS
 |--------------------------------------------------------------------------
 */


/**
 * Retorna la petición mediante un objeto de tipo Request.
 *
 * @return Request el objeto Request con la información de la petición.
 */
function request(){
    return Request::retrieve();
}



/*
 |--------------------------------------------------------------------------
 | RESPONSES Y VIEWS
 |--------------------------------------------------------------------------
 */

/**
 * Carga una vista a partir del nombre y una lista de parámetros.
 *
 * @param string $name nombre de la vista, sin la extensión.
 * @param array $parameters array asociativo con los datos que se le pasan a la vista.
 * @param int $httpCode código HTTP de la respuesta
 * @param string $status frase de estado HTTP
 *
 *
 * @return ViewResponse
 *
 * @throws ViewException en caso de que algo falle.
 */
function view(
    string $name,
    array $parameters   = [],
    int $httpCode       = 200,
    string $status      = 'OK',
):ViewResponse{
    return new ViewResponse($name, $parameters, $httpCode, $status);
}


/**
 * Comprueba si una vista existe y es legible.
 *
 * @param string $name nombre de la vista.
 *
 * @return bool true si la vista existe y es legible, false en caso contrario.
 */
function viewExists(string $name):bool{
    return View::exists($name);
}


/**
 * Aborta la operación y retorna una respuesta de error, cargando
 * la vista personalizada si existe.
 *
 * @param int $code código HTTP del error.
 * @param string $status texto de estado http
 * @param string $message mensaje para mostrar.
 * @param Throwable|null $t error o excepción producida, para preparar mejor la respuesta
 *
 * @return Response
 *
 * @throws ViewException si no encuentra la vista.
 */
function abort(
    int $code           = 500,
    string $status      = 'INTERNAL SERVER ERROR',
    string $message     = '',
    ?Throwable $t        = null
):Response{
    return new ViewErrorResponse($t, $code, $status, $message);
}



/*
 |--------------------------------------------------------------------------
 | REDIRECCIONES Y URLS
 |--------------------------------------------------------------------------
 */


/**
 * helper que permite realizar redirecciones de forma simple.
 *
 * @param string $url URL a la que queremos redireccionar.
 * @param int $delay retardo en la redirección.
 * @param int $httpCode código HTTP
 * @param string $status frase de estado HTTP
 * @return RedirectResponse
 */
function redirect(
    string $url = '/', 
    int $delay = 0,
    int $httpCode       = 302,
    string $status      = 'FOUND'
):RedirectResponse{
    return new RedirectResponse($url, $delay, $httpCode, $status);
}


/**
 * Redirección a la URL anterior
 *
 * @return RedirectResponse
 */
function back(){
    return redirect(request()->previousUrl ?? '/');
}


/*
 |--------------------------------------------------------------------------
 | USUARIOS
 |--------------------------------------------------------------------------
 */


/**
 * Retorna el usuario identificado en la sesión.
 * 
 * @return User el usuario identificado
 */
function user(){
    return Login::user();    
}



/*
 |--------------------------------------------------------------------------
 | FORMULARIOS
 |--------------------------------------------------------------------------
 */

/**
 * Recupera el valor de un input flasheado en sesión (de la petición anterior).
 *
 * Si no existe un valor anterior, retorna el valor almacenado en la BDD,
 * si se ha proporcionado. En caso contrario, retorna una cadena vacía.
 *
 * @param string $inputName Nombre del input a recuperar.
 * @param string|null $dbValue Valor actual almacenado en la BDD.
 *
 * @return string Valor que debe mostrarse en el input.
 */
function old(
    string $inputName,
    ?string $dbValue = null
): string {
    return request()->previousInputs[$inputName] ?? $dbValue ?? '';
}


/**
 * Selecciona una opción dependiendo del valor.
 *
 * Prioriza el valor de la petición anterior. Si no existe,
 * utiliza el valor almacenado en la BDD.
 *
 * @param string $inputName Nombre del input.
 * @param string $value Valor a comprobar.
 * @param string|null $dbValue Valor actual almacenado en la BDD.
 *
 * @return string "selected" o cadena vacía.
 */
function oldSelected(
    string $inputName,
    string $value,
    ?string $dbValue = null
): string {

    $oldValue = request()->previousInputs[$inputName] ?? $dbValue;

    return $oldValue == $value ? ' selected ' : '';
}


/**
 * Marca un checkbox o botón de radio, dependiendo del valor.
 *
 * Prioriza el valor de la petición anterior. Si no existe,
 * utiliza el valor almacenado en la BDD.
 *
 * @param string $inputName Nombre del input.
 * @param string|int $value Valor a comprobar.
 * @param bool $default Si debe estar marcado por defecto.
 * @param string|null $dbValue Valor actual almacenado en la BDD.
 *
 * @return string "checked" o cadena vacía.
 */
function oldChecked(
    string $inputName,
    string|int $value   = 1,
    bool $default       = false,
    ?string $dbValue    = null
): string {

    $oldValue = request()->previousInputs[$inputName] ?? $dbValue;

    if ($oldValue === null)
        return $default ? ' checked ' : '';

    return $oldValue == $value ? ' checked ' : '';
}



/*
 |--------------------------------------------------------------------------
 | TOKENS Y SEGURIDAD
 |--------------------------------------------------------------------------
 */


/**
 * Crea un token CSRF y un input hidden para colocarlo en el formulario
 * 
 * @return string el código del input
 */
function csrf():string{
    // crea un nuevo token CSRF y lo guarda en sesión
    CSRF::create();
    
    // retorna un input hidden para colocarlo en el formulario
    return CSRF::createInput();
}




