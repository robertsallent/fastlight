<?php

/**
 * Response
 *
 * Respuestas HTTP
 *
 * Última modificación: 06/10/2025
 *
 * @author Robert Sallent <robert@fastlight.org>
 * @since 0.9.13
 * @since 1.5.0 eliminados los métodos toXmlResponse y toJsonResponse (ya no son necesarios).
 */

class Response{
        
    /** @var string $version versión HTTP a usar en la respuesta */
    protected string $version;
    
    /** @var string $contentType tipo MIME del contenido */
    protected string $contentType;
    
    /** @var int $httpCode código HTTP de la respuesta */
    protected int $httpCode;
    
    /** @var string $status mensaje o código de estado */
    public string $status = '';

    /** @var string $timestamp fecha y hora de la respuesta */
    public string $timestamp;  
    
    /**
     * var string $debug información adicional para el modo debug
     *
     * @var string
     */
    protected string $debug = '';
       
    /** @var HttpHeaderBag|null $headers cabeceras HTTP que se deben incluir en la respuesta */
    protected static ?HttpHeaderBag $headers = null;
    
    /** @var HttpCookieBag|null $cookies cookies para añadir en la respuesta */
    protected static ?HttpCookieBag $cookies = null;
    
    
  
    /**
     * Constructor de Response
     *
     * @param string $contentType tipo de contenido
     * @param int $httpCode código HTTP
     * @param string $status frase correspondiente al estado
     */
    public function __construct(
        string $contentType = 'text/html',
        int $httpCode       = 200,
        string $status      = 'OK'
    ){    
        
        // propiedades básicas
        $this->version      = HTTP_VERSION;
        $this->contentType  = $contentType;
        $this->httpCode     = $httpCode;  
        $this->status       = $status;
        
        $this->timestamp    = date('Y-m-d H:i:s');

    }
    
    
    
    /* ============================================================================
     * SETTERS Y GETTERS
     * ============================================================================
     */
    
    /**
     * Getter de version
     *
     * @return string versión HTTP a usar en la respuesta
     */
    public function getVersion():string{
        return $this->version;
    }
    
    
    /**
     * Setter de version
     *
     * @param string $version versión HTTP de la respuesta
     * @return void
     */
    public function setVersion(string $version){
        $this->version = $version;
    }
    
    
    
    /**
     * Getter de status
     * 
     * @return string $status
     */
    public function getStatus():string{
        return $this->status;
    }
    
    
    /**
     * Setter de status
     *
     * @param string $status mensaje de estado
     * @return void
     */
    public function setStatus(string $status){
        $this->status = $status;
    }
    
    
    /**
     * Getter de httpCode
     *
     * @return string Código de estado HTTP.
     */
    public function getHttpCode():string{
        return $this->httpCode;
    }
    
      
    /**
     * Setter de httpCode
     *
     * @param int $httpCode el código HTTP de estado
     * @return void
     */
    public function setHttpCode(int $httpCode){
        $this->httpCode = $httpCode;
    }
    
    
    /**
     * Getter de contentType
     *
     * @return string $contentType
     */
    public function getContentType():string{
        return $this->contentType;
    }
    
    /**
     * Setter de contentType
     *
     * @param string $contentType el tipo MIME del contenido
     * @return void
     */
    public function setContentType(string $contentType){
        $this->contentType = $contentType;
    }

    
    
    
    /* ============================================================================
     * TRABAJANDO CON COOKIES Y ENCABEZADOS
     * ============================================================================ */
    
    /**
     * Crea una nueva cookie y la almacena en la bolsa de cookies que serán adjuntadas
     * a la Response.
     *
     * @param string $name nombre de la cookie
     * @param string $value valor de la cookie
     * @param int $expires tiempo de expiración, 0 para cookie de sesión.
     * @param string $path ruta para la que se debe adjuntar la cookie
     * @param string $domain dominio
     * @param bool $secure transmitir solo por https
     * @param bool $httpOnly accesible solo en el lado del servidor
     * @return void
     */
    public static function addCookie(
        string $name,
        string $value   = "",
        int $expires    = 0,
        string $path    = "",
        string $domain  = "",
        bool $secure    = false,
        bool $httpOnly  = false
    ){
        // por si no se había creado la bolsa de cookies...
        self::$cookies = self::$cookies ?? new HttpCookieBag();
        
        // crea la cookie y la añade a una bolsa de cookies que se adjuntarán a la respuesta
        self::$cookies->push(
            new HttpCookie($name, $value, $expires, $path, $domain, $secure, $httpOnly)
        );
    }
    
    
    
    /**
     * Crea un nuevo encabezado y lo adjunta a la bolsa de encabezados que serán adjuntados en la Response
     *
     * @param string $header
     * @param bool $replace
     * @param int $responseCode
     * @return void
     */
    public static function addHeader(
        string $header,
        bool $replace     = true,
        int $responseCode = 0
    ){
        // por si no se había creado la bolsa de headers...
        self::$headers = self::$headers ?? new HttpHeaderBag();
        
        // añade el header a la bolsa de headers que se adjuntarán con la Response
        self::$headers->push(
            new HttpHeader($header, $replace, $responseCode)
        );
    }
    
     
    
/* ============================================================================
 * PREPARACIÓN DE LAS RESPUESTAS
 * ============================================================================
 */
      
    /**
     *  Añade a la respuesta los encabezados y las cookies.
     *
     * @return Response el mismo objeto Response.
     */
    protected function prepare():Response{
              
        // PREPARACIÓN DE LOS HEADERS  
        // añade la cabecera HTTP para content-type (con charset).
        self::addHeader("Content-type:$this->contentType; charset=".RESPONSE_CHARSET);
       
        // añade la cabecera con el código de respuesta y mensaje de estado
        self::addHeader($_SERVER['SERVER_PROTOCOL']." $this->httpCode $this->status");
                
        // añade unas cabeceras adicionales con informacion del framework
        self::addHeader("Framework: FastLight <info@fastlight.org>");
        self::addHeader("Author: Robert Sallent <robert@fastlight.org>");
               
        // ENVÍO DE LAS CABECERAS
        if(self::$headers)
            foreach(self::$headers->getItems() as $header)
                $header->send();
           
        // ENVÍO DE LAS COOKIES
        if(self::$cookies)
            foreach(self::$cookies->getItems() as $cookie)
                $cookie->send();
                
        
        return $this; // retorna la misma respuesta (para permitir chaining).
    }
    
    
    
    /**
     * Asigna el estado HTTP correspondiente al tipo de la excepción.
     *
     * Las subclases conservan el estado de su familia. La excepción original
     * aporta el archivo y la línea para el diagnóstico.
     *
     * @param Throwable $t Excepción o error producido durante la petición.
     * @return Response La propia respuesta, para encadenar operaciones.
     */
    public function evaluateError(Throwable $t):Response{
        [$this->httpCode, $this->status] = match(true){
            $t instanceof ApiException => [400, 'BAD REQUEST'],
            $t instanceof NotIdentifiedException,
            $t instanceof ForbiddenException => [403, 'FORBIDDEN'],
            $t instanceof LoginException,
            $t instanceof AuthException => [401, 'NOT AUTHORIZED'],
            $t instanceof NothingToFindException,
            $t instanceof NotFoundException => [404, 'NOT FOUND'],
            $t instanceof MethodNotAllowedException => [405, 'METHOD NOT ALLOWED'],
            $t instanceof CsrfException => [419, 'PAGE EXPIRED'],
            $t instanceof ValidationException => [422, 'UNPROCESSABLE ENTITY'],
            default => [500, 'INTERNAL SERVER ERROR'],
        };

        $this->debug = defined('DEBUG') && DEBUG
            ? ' En fichero '.$t->getFile().' línea '.$t->getLine()
            : '';

        return $this;
    }
    
   
    /**
     * prepara y genera la respuesta
     *
     * @return void
     */
    public function send(){
        $this->prepare();
        echo $this;
        die();
    }
    
 
    /**
     * @return string
     */
    public function __toString(){
        return $this->message ?? $this->status;
    }   
}