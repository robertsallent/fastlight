<?php


/**
 * Registra mensajes en un fichero de texto con un límite opcional en bytes.
 *
 * Las escrituras y el borrado se coordinan mediante un fichero auxiliar .lock.
 * Si hay que recortar el historial, el nuevo contenido se prepara en un temporal
 * antes de reemplazar el fichero original.
 *
 * Última modificación: 26/11/2026
 *
 * @author Robert Sallent <robertsallent@gmail.com>
 * @since 1.7.5 Control del tamaño máximo del fichero de LOG.
 */
 
class Log extends File{
    
    /** @var int Tamaño máximo del fichero en bytes. Un valor de 0 lo deja ilimitado. */
    protected int $maxSize;
    
    
    /**
     * Inicializa el límite a partir de LOG_MAX_SIZE o usa 0 si no está definido.
     *
     * @param string $path Ruta del fichero de LOG.
     */
    public function __construct(string $path){
        parent::__construct($path);
        
        $this->setMaxSize(defined('LOG_MAX_SIZE')? LOG_MAX_SIZE : 0);
    }
    
    
   
    /**
     * Cambia el límite que se aplicará al realizar la siguiente escritura.
     *
     * @param int $maxSize Tamaño máximo en bytes. Un valor de 0 desactiva el límite.
     * @return void
     * @throws FileException Si el tamaño es negativo.
     */
    public function setMaxSize(int $maxSize = 0){
        if($maxSize < 0)
            throw new FileException("El tamaño del fichero de LOG no puede ser negativo.");
        
        $this->maxSize = $maxSize;
    }
    
    
    
    /**
     * Devuelve el límite de tamaño configurado para este fichero.
     *
     * @return int Tamaño máximo en bytes, o 0 si es ilimitado.
     */
    public function getMaxSize():int{
        return $this->maxSize;
    }
    
    
    
    /**
     * Adquiere un bloqueo exclusivo sobre un fichero auxiliar que se conserva
     * al reemplazar o borrar el LOG. Cerrar el recurso libera el bloqueo.
     *
     * @param string $path Ruta del LOG cuyo bloqueo se solicita.
     * @return resource|false Recurso bloqueado, o false si no se pudo adquirir.
     */
    private function lock(string $path){
        $lock = @fopen($path.'.lock', 'cb');
        if($lock === false)
            return false;

        if(flock($lock, LOCK_EX))
            return $lock;

        fclose($lock);
        return false;
    }


    /**
     * Añade texto y conserva las líneas más recientes que caben en el límite.
     *
     * @param string $text Texto que se añade al final del fichero.
     * @param bool $newLine Indica si se debe añadir un salto de línea tras el texto.
     * @return int Bytes añadidos, incluido el salto de línea si procede, o -1 si falla la escritura
     *             o el texto por sí solo supera el límite.
     */
    public function append(string $text, bool $newLine = true):int{
        if($newLine)
            $text .= "\n";

        $bytes = strlen($text);
        if($this->maxSize && $bytes > $this->maxSize)
            return -1;

        // Una ruta directa y un enlace al mismo fichero existente comparten el bloqueo.
        $path = realpath($this->path) ?: $this->path;
        $lock = $this->lock($path);
        if($lock === false)
            return -1;

        $temporary = null;
        try{
            // Abre el fichero después de bloquear por si otra escritura acaba de reemplazarlo.
            $file = @fopen($path, 'a+b');
            if($file === false)
                return -1;

            try{
                $stat = fstat($file);
                if($stat === false)
                    return -1;

                $size = $stat['size'];
                // Calcula los bytes de historial que hay que retirar para que quepa la entrada.
                $overflow = $size - ($this->maxSize - $bytes);
                if(!$this->maxSize || $overflow <= 0){
                    if(@fwrite($file, $text) === $bytes && @fflush($file))
                        return $bytes;

                    // Intenta recuperar el tamaño anterior si la escritura fue parcial.
                    @ftruncate($file, $size);
                    return -1;
                }

                $directory = dirname($path);
                $temporary = @tempnam($directory, 'fl-log-');
                // El reemplazo requiere un temporal en el mismo directorio que el LOG.
                if($temporary === false || realpath(dirname($temporary)) !== realpath($directory))
                    return -1;

                if(!$this->writeTrimmed($file, $temporary, $size, $overflow, $text))
                    return -1;
            }finally{
                fclose($file);
            }

            // Conserva los permisos y publica el contenido completo en un solo paso.
            if(!@chmod($temporary, $stat['mode'] & 0777) || !@rename($temporary, $path))
                return -1;

            $temporary = null;
            return $bytes;
        }finally{
            if(is_string($temporary))
                @unlink($temporary);

            fclose($lock);
            // Las próximas lecturas deben consultar el tamaño actual del fichero.
            clearstatcache(true, $this->path);
        }
    }


    /**
     * Escribe en el temporal el historial que cabe y la entrada nueva.
     * Copia desde un límite de línea para evitar fragmentos de entradas antiguas.
     *
     * @param resource $file Fichero original abierto mientras se mantiene el bloqueo.
     * @param string $path Ruta del fichero temporal.
     * @param int $size Tamaño del historial original en bytes.
     * @param int $overflow Número mínimo de bytes que hay que descartar del inicio.
     * @param string $text Entrada nueva, con el salto de línea ya añadido si procede.
     * @return bool Indica si se escribió y se vació el búfer del temporal correctamente.
     */
    private function writeTrimmed($file, string $path, int $size, int $overflow, string $text):bool{
        // Empieza un byte antes del corte para aprovechar un salto de línea justo en el límite.
        if(fseek($file, $overflow - 1) !== 0)
            return false;

        // Lee por bloques para limitar la memoria aunque el historial tenga líneas largas.
        while(($chunk = fgets($file, 8192)) !== false){
            if(str_ends_with($chunk, "\n"))
                break;
        }

        $offset = ftell($file);
        if($offset === false || ($chunk === false && !feof($file)))
            return false;

        $temporary = @fopen($path, 'wb');
        if($temporary === false)
            return false;

        try{
            $remaining = $size - $offset;
            return stream_copy_to_stream($file, $temporary, $remaining) === $remaining
                && @fwrite($temporary, $text) === strlen($text)
                && @fflush($temporary);
        }finally{
            fclose($temporary);
        }
    }


    /**
     * Borra el LOG bajo el mismo bloqueo que usan las escrituras y los recortes.
     *
     * @param bool $exception Indica si se debe lanzar una excepción si falla el borrado.
     * @param bool $warnings Indica si se deben mostrar los avisos de PHP al borrar el fichero.
     * @return bool Indica si se borró el fichero.
     * @throws FileException Si el borrado falla y se ha solicitado una excepción.
     */
    public function delete(bool $exception = false, bool $warnings = false):bool{
        $lock = $this->lock(realpath($this->path) ?: $this->path);
        $deleted = false;
        if($lock !== false){
            try{
                $deleted = parent::delete(false, $warnings);
            }finally{
                fclose($lock);
            }
        }

        // Una FileException puede registrar un error, por eso se lanza con el bloqueo liberado.
        if(!$deleted && $exception)
            throw new FileException("No se pudo eliminar el fichero.");

        return $deleted;
    }
    
    
    
    /**
     * Formatea una entrada y la añade al LOG respetando el límite configurado.
     *
     * @param string $level nivel del error, por ejemplo NOTICE, WARNING, ERROR
     * @param string $message mensaje adjunto
     * @param bool $addDate permite indicar si queremos añadir la fecha en la línea
     * 
     * @return int Bytes añadidos, o -1 si la entrada no se ha guardado.
     */
    
    public function add(
        string $level       = 'ERROR',
        string $message     = 'se ha producido un error',
        bool $addDate       = true
    ){
        $addDate?
            $text = date("d/m/Y H:i:s")." - $level - $message":
            $text = "$level - $message";
        
        return $this->append($text);
    } 
    
    
     
    /**
     * Abre un LOG por su ruta y añade una entrada con el límite de la configuración.
     * 
     * @param string $route ruta al fichero de log 
     * @param string $level nivel del error, por ejemplo NOTICE, WARNING, ERROR
     * @param string $message mensaje adjunto
     * @param bool $addDate permite indicar si queremos añadir la fecha en la línea
     * 
     * @return int Bytes añadidos, o -1 si la entrada no se ha guardado.
     */
    public static function addMessage(
        string $route   = '../logs/error.log',
        string $level   = 'ERROR',
        string $message = 'se ha producido un error',
        bool $addDate   = true
    ):int{       
       return (new Log($route))->add($level, $message, $addDate);
    }   
}
