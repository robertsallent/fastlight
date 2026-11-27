<?php

/**
 * ViewErrorResponse
 *
 * Respuesta HTML de error con soporte para vistas por estado HTTP.
 *
 * Última modificación: 08/01/2025
 *
 * @author Robert Sallent <robertsallent@gmail.com>
 * @since 1.5.0
 */

class ViewErrorResponse extends ViewResponse{
        
   
    /**
     * Prepara la vista de error y el estado HTTP.
     *
     * @param Throwable|null $t Error que determina el estado HTTP, si se indica.
     * @param int $httpCode Código HTTP usado en ausencia de un error.
     * @param string $status Frase de estado usada en ausencia de un error.
     * @param string|null $message Mensaje HTML preparado por el llamador.
     */
    public function __construct(
        ?Throwable $t        = null, 
        int $httpCode       = 500,
        string $status      = 'INTERNAL SERVER ERROR',
        ?string $message     = null
    ){    
        // El diagnóstico preparado por el llamador puede contener HTML.
        // El mensaje de una excepción se trata como texto.
        $message ??= htmlspecialchars($t?->getMessage() ?? 'Se ha producido un error.', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        parent::__construct(
            'error',   // vista de error por defecto
            ['message' => $message],
            $httpCode, 
            $status
        );
        
        // si se le pasa el error o excepción producido actualiza los códigos HTTP, 
        // el mensaje de estado y la vista en función de su tipo
        if($t){
            // modifica la Response a partir de los datos de la excepción
            $this->evaluateError($t);

            // calcula el nombre de la nueva vista de error personalizada a cargar (si es necesario)
            $name = (USE_CUSTOM_ERROR_VIEWS && View::exists("httperrors/".$this->httpCode)) ? "httperrors/".$this->httpCode : 'error';

            // cambia la vista a cargar
            $this->view->setName($name);            
        }  
    }
}

