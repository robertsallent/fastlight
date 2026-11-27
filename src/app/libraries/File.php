<?php

/**
 * Clase File
 *
 * Facilita el trabajo con ficheros. Dispone de métodos interesantes
 * para trabajar con ficheros y para comprobar tipos MIME.
 *
 * Última modificación: 25/03/2026.
 *
 * @author Robert Sallent <robert@fastlight.org>
 *
 * @since 1.1.4 añadidos métodos para copiar y mover ficheros.
 * @since 1.3.7 añadido el método getSize() y su alias size().
 * @since 1.7.4 añadido el método append().
 * @since 2.1.2 añadido el método zip()
 * @since 2.5.1 añadidos los métodos estáticos doExist(), canRead() y canWrite()
 */

    class File{
        
        /** @var string $path ruta al fichero */
        protected string $path;
        
        
        /**
         * Constructor de File
         * 
         * @param string $path ruta donde se encuentra el fichero
         */
        public function __construct(string $path){
            $this->path = $path;
        }
        
        
        
        /**
         * Getter de la propiedad $path
         * 
         * @return string
         */
        public function getPath():string{
            return $this->path;
        }    
        
        
        
        /**
         * Setter de la propiedad $path
         *
         * @param string $path ruta al fichero
         * @return void
         */
        public function setPath(string $path){
            $this->path = $path;
        }     
        
        
        
        /**
         * Comprueba si el fichero existe.
         * 
         * @return bool true si existe o false en caso contrario.
         */
        public function exists():bool{
            return file_exists($this->path);
        }
        
        
        
        /**
         * Comprueba si el fichero es legible.
         * 
         * @return bool true si es legible o false en caso contrario
         */
        public function isReadable():bool{
            return is_readable($this->path);
        }
        
        
        
        
        /**
         * Comprueba si se puede escribir en el fichero.
         *
         * @return bool true si se puede escribir o false en caso contrario
         */
        public function isWritable():bool{
            return is_writable($this->path);
        }
        
       
        
        /**
         * Recupera el tamaño del fichero en bytes.
         *
         * @return int|false el número de bytes que ocupa el fichero o false en caso de error.
         */
        public function getSize():int|false{
            return filesize($this->path);
        }
        
        
                
        /**
         * Recupera la extensión del fichero.
         * 
         * @return string la extensión del fichero
         */
        public function getExtension():string{
            return pathinfo($this->path, PATHINFO_EXTENSION);
        }
        
        
        
        /**
         * Recupera el nombre base del fichero.
         *
         * @return string el nombre base del fichero
         */
        public function getBaseName():string{
            return pathinfo($this->path, PATHINFO_BASENAME);
        }
        
        
        /**
         * Recupera el nombre del fichero.
         *
         * @return string el nombre del fichero
         */
        public function getName():string{
            return pathinfo($this->path, PATHINFO_FILENAME);
        }
        
        
        
        /**
         * Recupera el directorio del fichero.
         *
         * @return string el nombre del fichero
         */
        public function getFolder():string{
            return pathinfo($this->path, PATHINFO_DIRNAME);
        }
        
        
        
        /**
         * Recupera el tipo MIME
         *
         * Recupera el tipo MIME del fichero usando la extensión finfo de PHP
         *
         * @return string|false el tipo MIME o false si falla
         */
        public function getMime():string|false{
            return $this->exists() ? (new finfo(FILEINFO_MIME_TYPE))->file($this->path) : false;
        }
        
        
        
        /**
         * Comprueba el tipo MIME
         *
         * Este método sirve para comprobar si el tipo MIME del fichero
         * coincide con el que le indiquemos por parámetro.
         *
         * @param string $mime tipo mime deseado
         *
         * @return bool true si el fichero es del tipo indicado, false en caso contrario
         */
        public function is(string $mime):bool{
            return self::mime($this->path) === $mime;
        }
        
        
        
        /**
         * Comprueba el tipo MIME mediante expresión regular
         *
         * Este método comprueba si un fichero es de un tipo MIME que coincida
         * con la expresión regular indicada por parámetro.
         *
         * @param string $regexp expresión regular que usaremos para hacer match
         *
         * @return bool true si el tipo de fichero valida la expresión regular, false en caso contrario
         */
        public function checkMime(string $regexp):bool{
            return (bool) preg_match($regexp, $this->getMime());
        }
        
        
        
        /**
         * Comprueba el tipo MIME y lo busca en un listado
         *
         * Comprueba si el tipo MIME de un fichero está en un array de tipos
         * indicados por parámetro
         *
         * @param array $mimes lista de tipos MIME a comprobar
         * @return bool true si encuentra el tipo MIME del fichero en la lista, false en caso contrario
         */
        public function has(array $mimes):bool{
            return in_array($this->getMime(), $mimes);
        }
        
        
        
        /**
         * Recupera el contenido de un fichero (o lo descarga).
         *
         * @throws FileException si no encuentra el fichero.
         * @return string el contenido del fichero.
         */
        public function read():string{
            
            // comprueba si el fichero existe
            if(!$this->exists())
                throw new FileException("No se encontró el fichero $this->path.");
                
            // imprime el contenido del fichero
            return file_get_contents($this->path);
        }
        
        
        
        /**
         * Añade contenido textual al final del fichero.
         *
         * @param string $text texto a añadir al final del fichero.
         * @param bool $newLine si queremos añadir salto de línea al final.
         *
         * @return int el número de bytes añadidos al fichero, -1 indica que se produjo un error.
         */
        public function append(string $text, bool $newLine = true):int{
            
            //abre el fichero para añadir datos
            if($file = fopen($this->path, 'a')){
               
                // escribe los datos en el fichero
                $bytes = $newLine? fprintf($file, "%s\n", $text) : fprintf($file, "%s", $text);
                
                // cierra el fichero
                fclose($file);
            }
            
            return $bytes ?? -1;
        }
        
        
        
        /**
         * Fuerza la descarga de un fichero
         *
         * @param string|null $fileName nombre con el que se descargará el fichero. NULL para el nombre original del fichero.
         *
         * @throws FileException si no encuentra el fichero.
         * @return string el contenido del fichero.
         */
        public function download(?string $fileName    = NULL):string{
            
            // comprueba si el fichero existe
            if(!$this->exists())
                throw new FileException("No se encontró el fichero $this->path.");
            
            // calcula el nombre del fichero a descargar
            $fileName = $fileName ?? $this->getBaseName();
            
            // añade una cabecera para intentar forzar la descarga
            header("Content-disposition: attachment; filename=$fileName");
            
            // imprime el contenido del fichero
            return file_get_contents($this->path);
        }
        
        
        
        /**
         * Copia un fichero
         *
         * @param string $path ruta de destino
         * @param bool $exception se deben lanzar excepciones?
         * @param bool $warnings se deben mostrar los warnings?
         *
         * @return File un objeto File que referencia al nuevo fichero creado (la copia)
         */
        public function copy(
            string $path,
            bool $exception     = false,
            bool $warnings      = false
        ):File{
            $done = $warnings ? copy($this->path, $path) : @copy($this->path, $path);
            
            if(!$done && $exception)
                throw new FileException("No se pudo copiar el fichero $this->path en $path");
                
            return new File($path);
        }
        
        
        
        
        /**
         * Mueve un fichero
         *
         * @param string $path ruta de destino
         * @param bool $exception se deben lanzar excepciones?
         * @param bool $warnings se deben mostrar los warnings?
         *
         * @return bool si lo ha conseguido o no
         */
        public function move(
            string $path,
            bool $exception = false,
            bool $warnings = false
        ):bool{
            $done = $warnings ? rename($this->path, $path) : @rename($this->path, $path);
            
            if(!$done && $exception)
                throw new FileException("No se pudo mover el fichero $this->path a $path");
                
            // al mover el fichero hay que actualizar el path
            $this->path = $path;
                
            return $done;
        }
        
        
        
        /**
         * Elimina un fichero
         *
         * Método de objeto para eliminar el fichero actual
         *
         * @param bool $exception permite indicar si queremos lanzar excepciones en caso de error
         * @param bool $warnings permite indicar si queremos mostrar advertencias en caso de que las hubiera
         *
         * @return bool
         */
        public function delete(
            bool $exception = false,    // lanzar excepción si no puede borrar?
            bool $warnings = false      // mostrar warnings?
        ):bool{
            $done = $warnings ? unlink($this->path) : @unlink($this->path);
            
            if(!$done && $exception)
                throw new FileException("No se pudo eliminar el fichero.");
                
            return $done;
        }
        
        
        
        /**
         * Comprime el fichero a un fichero ZIP
         *
         * Los ficheros comprimidos se colocarán directamente en la carpeta temporal, a no
         * ser que se indique otra carpeta.
         *
         * @param string|null $name nombre del fichero de destino (opcional, por defecto será el nombre original con enxtensión ZIP)
         * @param string $folder carpeta de destino (opcional, por defecto la carpeta temporal del proyecto)
         * @param string|null $password si se indica, se encripta el fichero y ésta es la clave para poderlo recuperar cuando se abra el ZIP (opcional)
         *
         * @return File intancia de File que referencia al nuevo fichero comprimido en la carpeta temporal.
         */
        public function zip(
            ?string $name       = null, 
            string $folder      = '../tmp',
            #[\SensitiveParameter] ?string $password = null,
            
        ):File{
            // Verifica si el archivo existe y es legible
            if(!$this->isReadable())
                throw new FileException("No se pudo leer el fichero a comprimir.");
            
            // Si no viene el nombre, usaremos el nombre original del fichero pero con extensión zip
            if(empty($name))
                $name = pathinfo($this->path, PATHINFO_FILENAME).".zip";
            
            // los ficheros comprimidos generados se colocarán en la carpeta temporal
            $path = "$folder/{$name}";
                
            // crea la instancia de ZipArchive
            $zip = new ZipArchive(); 
            
            // intenta crear el fichero en la carpeta temporal
            if($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true)
                throw new FileException("No se pudo crear el fichero {$name}.");
            
            $entry = $this->getBaseName();
            $valid = false;

            try{
                // El cifrado se aplica a la entrada del ZIP. Todos los pasos deben tener éxito.
                $valid = $zip->addFile($this->path, $entry)
                    && ($password === null || $password === ''
                        || $zip->setEncryptionName($entry, ZipArchive::EM_AES_256, $password));
            }finally{
                $closed = $zip->close();
                if(!$valid || !$closed)
                    @unlink($path);
            }

            if(!$valid || !$closed)
                throw new FileException("No se pudo completar el fichero {$name}.");
            
            // retorna una instancia File que referencia al nuevo fichero comprimido
            return new File($path);           
        }
        
        
        /* -----------------------------------------------------------------
         * MÉTODOS DE CLASE (alternativos al uso de los métodos de objeto)
         * ----------------------------------------------------------------- */
       
        /** Alternativa estática al método exists()
         *
         * @param string $path
         * @return bool
         */
        public static function doExist(string $path):bool{
            return (new File($path))->exists();
        }
        
        
        
        /** Alternativa estática al método isReadable()
         *
         * @param string $path
         * @return bool
         */
        public static function canRead(string $path):bool{
            return (new File($path))->isReadable();
        }
        
        
        
        /** Alternativa estática al método isWritable()
         *
         * @param string $path
         * @return bool
         */
        public static function canWrite(string $path):bool{
            return (new File($path))->isWritable();
        }
        
        
        
        /**
         * Alternativa de clase al método getSize()
         *
         * @param string $path
         * @return int|false el número de bytes que ocupa el fichero
         */
        public static function size(string $path):int|false{
            return filesize($path);
        }
        
        
        
        /**
         * Método estático para recuperar la extensión de un fichero
         * a partir de una ruta.
         *
         * @param string $path ruta al fichero.
         *
         * @return string extensión del fichero.
         */
        public static function extension(string $path = ''):string{
            return pathinfo($path, PATHINFO_EXTENSION);
        }
        
        
        
        /**
         * Método estático para recuperar el nombre base de un fichero
         * a partir de una ruta.
         *
         * @param string $path ruta al fichero.
         *
         * @return string nombre base del fichero.
         */
        public static function baseName(string $path = ''):string{
            return pathinfo($path, PATHINFO_BASENAME);
        }
        
        
        
        
        /**
         * Método estático para recuperar el nombre de un fichero
         * a partir de una ruta.
         *
         * @param string $path ruta al fichero.
         *
         * @return string nombre del fichero.
         */
        public static function name(string $path = ''):string{
            return pathinfo($path, PATHINFO_FILENAME);
        }
        
        
   
        /**
         * Método estático para recuperar el directorio de un fichero
         * a partir de una ruta.
         *
         * @param string $path ruta al fichero.
         *
         * @return string directorio del fichero.
         */
        public static function folder(string $path = ''):string{
            return pathinfo($path, PATHINFO_DIRNAME);
        }
        
        

                
        /**
         * Recupera el tipo MIME
         * 
         * Este método estático recupera el tipo MIME de un fichero, usando la 
         * extensión finfo de PHP.
         * 
         * @param string $path ruta donde se encuentra ubicado el fichero
         * 
         * @return string tipo MIME detectado
         */
        public static function mime(string $path){
            return (new finfo(FILEINFO_MIME_TYPE))->file($path);
        }
        
        
        
        
        /**
         * Comprueba el tipo MIME
         * 
         * Este método estático sirve para comprobar si el tipo MIME del fichero
         * coincide con el que le indiquemos por parámetro.
         * 
         * @param string $path ruta en la que se encuentra el fichero
         * @param string $mime tipo mime deseado
         * 
         * @return bool true si el fichero es del tipo indicado, false en caso contrario
         */
        public static function isMime(string $path, string $mime):bool{
           return self::mime($path) == $mime;
        }
        
        
      
        
        /**
         * Comprueba el tipo MIME mediante expresión regular
         * 
         * Este método estático comprueba si un fichero es de un tipo MIME que coincida
         * con la expresión regular indicada por parámetro.
         * 
         * @param string $path ruta en la que se encuentra el fichero
         * @param string $regexp expresión regular que usaremos para hacer match
         * 
         * @return bool true si el tipo de fichero valida la expresión regular, false en caso contrario
         */
        public static function mimeCheck(string $path, string $regexp):bool{
            return preg_match($regexp, self::mime($path));
        }
        
       
        
        /**
         * Comprueba el tipo MIME y lo busca en un listado
         * 
         * Este método estático comprueba si el tipo MIME de un fichero 
         * está en un array de tipos indicados por parámetro
         * 
         * @param string $path ruta en la que se encuentra el fichero
         * @param array $mimes lista de tipos MIME a comprobar
         * @return bool true si encuentra el tipo MIME del fichero en la lista, false en caso contrario
         */
        public static function hasMime(string $path, array $mimes):bool{
            return in_array(self::mime($path), $mimes);
        }
        
        
        
        /**
         * Copia un fichero, método estático alternativo al de objeto
         *
         * @param string $origin ruta de origen
         * @param string $destiny ruta de destino
         * @param bool $exception se deben lanzar excepciones?
         * @param bool $warnings se deben mostrar los warnings?
         *
         * @return string una cadena de texto con la ruta de la copia
         */
        public static function makeCopy(
            string $origin,
            string $destiny,
            bool $exception     = false,
            bool $warnings      = false
        ):string{
            return (new File($origin))->copy($destiny, $exception, $warnings)->getPath();
        }
        
        
        
        /**
         * Mueve un fichero, alternativa estática al método de objeto
         *
         * @param string $origin ruta de origen
         * @param string $destiny ruta de destino
         * @param bool $exception se deben lanzar excepciones?
         * @param bool $warnings se deben mostrar los warnings?
         *
         * @return bool si lo ha conseguido o no
         */
        public static function doMove(
            string $origin, 
            string $destiny,
            bool $exception = false,
            bool $warnings = false
        ):bool{
            return (new File($origin))->move($destiny, $exception, $warnings);
        }
        
        
        
        /**
         * Elimina un fichero
         *
         * Método estático que elimina un fichero del sistema de ficheros del servidor.
         *
         * @param string $path ruta donde se encuentra el fichero a eliminar
         * @param bool $exception permite indicar si queremos lanzar excepciones en caso de error
         * @param bool $warnings permite indicar si queremos mostrar advertencias en caso de que las hubiera
         *
         * @throws FileException si no se puede eliminar el fichero
         *
         * @return bool
         */
        public static function remove(
            string $path,              // ubicación del fichero
            bool $exception = false,    // lanzar excepción si no puede borrar?
            bool $warnings = false      // mostrar warnings?
        ):bool{
            
            return (new self($path))->delete();
        }
        
        
        
        /**
         * Método __toString()
         * 
         * @return string
         */
        public function __toString():string{
            return $this->path;
        }
        
    }


