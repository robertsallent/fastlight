<?php

/**
 * FastLightException
 *
 * Excepción base de FastLight.
 *
 * Conserva el tipo y la causa del fallo. ErrorHandler se encarga de
 * registrar las excepciones que deben quedar en el log o en la base de datos.
 *
 * Última revisión: 19/04/2026
 *
 * @author Robert Sallent <robert@fastlight.org>
 * @since 1.9.0
 */

class FastLightException extends Exception{
    
    /**
     * Nombre del tipo original de la excepción o del error.
     *
     * @var string
     */
    public string $type;
    
    /**
     * Crea una excepción que puede usarse durante el arranque y en scripts PHP.
     *
     * @param string $message Descripción del fallo.
     * @param int|string $code Código que se guarda como entero.
     * @param Throwable|null $previous Error previo que causó la excepción.
     * @param string|null $type Tipo original si se está adaptando otro error.
     */
    public function __construct(
        string $message         = "", 
        int|string $code        = 0, 
        ?Throwable $previous    = null,
        ?string $type           = null
    ){
        parent::__construct($message, intval($code), $previous);
        $this->type = $type ?? static::class;
    }
    
    
    
    /**
     * Adapta un Throwable para consumidores que esperan una FastLightException.
     *
     * @param Throwable $t Error original que se conserva como causa.
     * @return self Excepción con el tipo y la ubicación del fallo original.
     */
    public static function fromThrowable(Throwable $t):self{
        $exception = new self($t->getMessage(), $t->getCode(), $t, get_class($t));
        $exception->line = $t->getLine();
        $exception->file = $t->getFile();
        return $exception;
    }
        
}
