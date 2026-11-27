<?php

/**
 * SQLException
 *
 * Indica que ha fallado la ejecución de una consulta SQL.
 *
 * Cuando PDO lanza una excepción, queda accesible mediante getPrevious().
 *
 * Última revisión: 23/03/2025
 *
 * @author Robert Sallent <robertsallent@gmail.com>
 *
 * @since 1.8.0 nuevo método errorMessage()
 */

class SQLException extends DatabaseException{
    
    /**
     * Recupera el último mensaje de error a través de la conexión con la BDD.
     *
     * @return string|null el mensaje enviado por el SGDB.
     */
    public function errorMessage():?string{
        return DB::errorMessage();
    }
}
