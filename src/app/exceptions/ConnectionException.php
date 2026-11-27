<?php

/**
 * ConnectionException
 *
 * Indica que no se ha podido abrir la conexión con la base de datos.
 *
 * Conserva el error de PDO como causa. ErrorHandler puede registrarla en
 * fichero o en el log del servidor sin volver a conectar.
 *
 * Última revisión: 30/04/2025
 *
 * @author Robert Sallent <robertsallent@gmail.com>
 * @since 1.9.4
 */

class ConnectionException extends DatabaseException{}
