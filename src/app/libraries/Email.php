<?php

/**
 *   Clase Email
 *
 *   Facilita la tarea de enviar emails.
 *
 *   Consulta la documentación y ejemplos en:
 *   https://fastlight.org/Backend/email
 *
 *   Última mofidicación: 17/09/2026
 *
 * @author Robert Sallent <robert@fastlight.org>
 */
class Email{
    
    /** @var string fecha actual */
    public string $date; 
    
    /** @var string destinatario del email */
    public string $to;
    
    /** @var string asunto del mensaje */
    public string $subject;
    
    /** @var string cuerpo del mensaje */
    public string $message;
    
    /** @var string|null remitente del email (ej: 'no-reply@fastlight.org') */
    public ?string $from;
    
    /** @var string|null nombre del remitente (ej: 'Mensajería de FastLight') */
    public ?string $name;
    
    /** @var string|null email del remitente físico (para la operación de contacto, ej: 'pepe@fastlight.org') */
    public ?string $realFrom;
    
    /** @var string|null nombre del remitente físico (para la operación de contacto, ej: 'Pepe') */
    public ?string $realName;
      
    /** @var string cabeceras adicionales */
    public string $headers;

    /**
     * Contenido del PNG y los identificadores que enlazan el logo con el HTML.
     *
     * @var string
     */
    private string $logo = '';
    /**
     * Identificador MIME de la imagen incrustada que se usa en el correo.
     *
     * @var string|null
     */
    private ?string $logoId = null;
    /**
     * Separador MIME que delimita las partes del correo.
     *
     * @var string|null
     */
    private ?string $mimeBoundary = null;
    
    /**
     * Constructor de la clase Email
     *
     * @param string $to destinatario del email
     * @param string $subject asunto del mensaje
     * @param string $message cuerpo del mensaje
     * @param string|null $from dirección de correo para el envío del email (por ejemplo 'noreply@fastlight.org')
     * @param string|null $name nombre del remitente para el envío del email (por ejemplo 'Fastlight Contact Form')
     * @param string|null $realFrom email de la persona que se pone en contacto (para la operación de contacto)
     * @param string|null $realName nombre de la persona que se pone en contacto (para la operación de contacto)
     */
    public function __construct(
        string $to,
        string $subject,
        string $message,
        ?string $from     = null, // si no está indicado, lo toma de config.php (DEFAULT_EMAIL)  
        ?string $name     = null, // si no está indicado, lo toma de config.php (DEFAULT_EMAIL_NAME)        
        ?string $realFrom = null,
        ?string $realName = null 
    ){
        
        $this->date         = date('d/m/y H:i:s');
        $this->to           = $to;
        $this->subject      = $subject;
        $this->from         = $from ?? (defined('DEFAULT_EMAIL') ? DEFAULT_EMAIL : null);
        $this->name         = $name ?? (defined('DEFAULT_EMAIL_NAME') ? DEFAULT_EMAIL_NAME : null);     
        $this->realFrom     = $realFrom;
        $this->realName     = $realName;
        
        // Prepara el HTML y comprueba si se puede incrustar el logo.
        $this->prepareMessage($message);

        // El correo usa multipart/related cuando el HTML y su imagen viajan juntos.
        $this->headers  = "MIME-Version: 1.0\r\n";
        $this->headers .= $this->mimeBoundary !== null
            ? "Content-Type: multipart/related; type=\"text/html\"; boundary=\"{$this->mimeBoundary}\"\r\n"
            : "Content-Type: text/html; charset=UTF-8\r\n";
        $this->headers .= "From: $this->name <$this->from>\r\n";
    }
           
    
    /**
     * Construye el HTML del correo y aplica el CSS antes de enviarlo.
     *
     * @param string $message Fragmento HTML preparado por la aplicación.
     * @return void
     */
    protected function prepareMessage(string $message){
        $root = dirname(__DIR__, 2);

        // La cabecera usa el logo local como parte del mensaje MIME.
        $logo = @file_get_contents($root.'/public/images/logos/fastlight.png');
        if($logo !== false && $logo !== ''){
            $this->logo = $logo;
            $this->logoId = bin2hex(random_bytes(16)).'@fastlight.org';
            $this->mimeBoundary = 'fastlight_'.bin2hex(random_bytes(16));
        }

        $escape = static fn(string $value):string =>
            htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // El layout usa HTML de correo. No necesita una petición ni una sesión web.
        ob_start();
        try{
            require $root.'/mvc/views/email/layout.php';
            $html = ob_get_contents();
        }finally{
            ob_end_clean();
        }

        $css = @file_get_contents($root.'/public/css/email.css');
        $this->message = EmailCssInliner::inline($html, $css === false ? '' : $css);
    }


    /**
     * Prepara el cuerpo para mail(). El HTML y el logo se codifican por separado.
     *
     * @return string
     */
    private function prepareMimeBody():string{
        if($this->mimeBoundary === null)
            return $this->message;

        $boundary = $this->mimeBoundary;

        return "--{$boundary}\r\n"
            ."Content-Type: text/html; charset=UTF-8\r\n"
            ."Content-Transfer-Encoding: base64\r\n\r\n"
            .chunk_split(base64_encode($this->message))
            ."--{$boundary}\r\n"
            ."Content-Type: image/png\r\n"
            ."Content-ID: <{$this->logoId}>\r\n"
            ."Content-Disposition: inline; filename=\"fastlight.png\"\r\n"
            ."Content-Transfer-Encoding: base64\r\n\r\n"
            .chunk_split(base64_encode($this->logo))
            ."--{$boundary}--\r\n";
    }


    /**
     * Envía el email usando la función mail() de PHP
     *
     * @param string|null $to email del destinatario, permite enviar a otro destinatario sin cambiar ninguna otra propiedad del email
     * @return Email El propio mensaje, para encadenar llamadas.
     *
     * @throws EmailException en caso de no poder enviar el mensaje
     */
    public function send(?string $to = NULL):Email{
        
        // modifica el servidor SMTP si está configurado en el fichero de configuración
        if(defined('SMTP'))
            ini_set("SMTP", SMTP);
        
        // modifica el puerto SMTP si está configurado en el fichero de configuración
        if(defined('SMTP_PORT'))
            ini_set("smtp_port", SMTP_PORT);
        
        // envía el email, si no puede lanza una excepción EmailException
        if(!mail($to ?? $this->to, $this->subject, $this->prepareMimeBody(), $this->headers))
            throw new EmailException("No se pudo enviar el email.");
        
        // retorna el propio objeto, para permitir chaining
        return $this;
    }     
}


