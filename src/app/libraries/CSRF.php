<?php

/**
 * Protege los formularios frente a la falsificación de solicitudes entre sitios.
 *
 * Genera tokens CSRF y los compara con el token guardado en sesión.
 *
 * Última modificación: 10/10/2026
 * @author Robert Sallent <robert@fastlight.org>
 */
class CSRF{
    
    /**
     * Genera un token CSRF de 256 bits y lo guarda en sesión.
     *
     * @return string Token generado en hexadecimal.
     */
    public static function create():string{
        
        // genera un token criptográficamente seguro de 256 bits
        $value = bin2hex(random_bytes(32));
        
        // guarda el token en sesión
        Session::set('csrf_token', $value);
        
        return $value;                      
    }
    
    
    /**
     * Comprueba que el token recibido coincide con el que se guarda en sesión.
     *
     * @param string|null $token Token recibido. Si es null, se busca en los datos POST.
     * @param bool $forget Indica si se elimina el token tras validarlo.
     * @return void
     * @throws CsrfException Si falta el token o su valor no coincide.
     */
    public static function check(
        ?string $token = null,
        bool $forget   = false
    ):void{
        // si no se le pasa el token, intenta recuperarlo por POST
        $token = $token ?? request()->post('csrf_token');

        // si aún así no hay token, lanza una excepción
        if(!$token)
            throw new CsrfException("No se recibió el token CSRF.");
        
        // recupera el token almacenado en sesión
        $storedToken = Session::get('csrf_token');

        // si no había token en sesión, lanza una excepción
        if(!$storedToken)
            throw new CsrfException("No existe el token CSRF.");
        
        // compara ambos tokens de forma segura
        if(!hash_equals($storedToken, $token))
            throw new CsrfException("No se pudo validar el token CSRF.");
              
        // si todo es correcto, borra el token de sesión (si se indica)
        if($forget)
            self::forget();
    }
    
    
    /**
     * Genera el campo oculto del formulario con el token de la sesión.
     *
     * @return string Campo input de tipo hidden.
     */
    public static function createInput(): string{
    
        // si ya hay un token en sesión, lo recupera; si no, crea uno nuevo
        $token = Session::has('csrf_token')
            ? Session::get('csrf_token')
            : self::create();

        // devuelve un input oculto con el token CSRF
        return "<input type='hidden' name='csrf_token' value='{$token}'>";
    }
    
    
    /**
     * Elimina de la sesión el token CSRF actual.
     *
     * @return void
     */
    public static function forget():void{
        Session::forget('csrf_token');
    }
    
}


    
