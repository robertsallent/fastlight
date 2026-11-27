<?php
/**
 * Clase FileList
 *
 * Permite hacer listados de directorio y búsqueda de ficheros por extensión
 * o por nombre de forma muy simple.
 *
 * Última mofidicación: 10/10/2025.
 *
 * @author Robert Sallent
 *
 * @since 1.7.4 añadido el método getFiles() y el método estático files().
 * @since 2.1.3 añadidos el método getFileNames() y el método estático fileNames()
 */
   
class FileList{
    /** @var string $directory directorio de búsqueda */
    private $directory; 
    
    
    
    /**
     * Constructor 
     * 
     * @param string $directory directorio de trabajo, por defecto el directorio actual
     */
    public function __construct(string $directory = '.'){
        $this->directory = $directory;
    }
    
    
    
    /**
     * Setter para la propiedad directory
     *
     * @param string $directory directorio al que queremos cambiar
     * @return void
     */
    public function setDirectory(string $directory){
        $this->directory = $directory;
    }
    
    
    /**
     * Getter para la propiedad directory
     * 
     * @return string directorio de trabajo actual
     */
    public function getDirectory():string{
        return $this->directory;
    }
    
    
    
    /**
     * Recupera la lista de entradas en el directorio de trabajo.
     * Recupera un array de strings (rutas).
     * Para filtrar, puede recibir una expresión regular o un listado de extensiones
     *
     * @param string|array|null $matches expresión regular o lista de extensiones
     * @param bool $specialEntries permite indicar si queremos que aparezcan el . y el ..
     *
     * @return array listado de entradas de directorio coincidentes con los filtros aplicados, ordenadas alfabéticamente
     */
    public function getEntries(
        string|array|NULL $matches   = "/.*/",
        bool $specialEntries         = false
    ):array{
        
        $all = scandir($this->directory);
        
        // si no se habilita $specialEntries, quitamos el . y el ..
        if(!$specialEntries)
            $all = array_diff($all, ['.', '..']);
        
        // prepara la REGEXP y el array para los resultados
        $filter = !empty($matches) ? $matches : "/\.*/";
        $filtered = []; 
        
        // si nos pasan un array de extensiones, cambiamos la expresión regular
        if(gettype($matches) == 'array'){
            
            $filter = "/\.(";
            
            foreach($matches as $extension)
                $filter .= "$extension|";
            
            $filter = rtrim($filter, '|').')$/i';
        }
       
        // filtra las entradas del directorio aplicando la expresión regular
        foreach($all as $entry)
            if(preg_match($filter, $entry))
                $filtered[] = "$this->directory/$entry";
       
                
        // si las specialEntries estaban habilitadas y había filtros,
        // al aplicar filtros se habrán quitado de los resultados
        if($specialEntries && $filter != "/\.*/")
            array_push($filtered, '.', '..');
        
        // ordena alfabéticamente
        sort($filtered);
        
        return $filtered;
    }
    
    

    /**
     * Recupera la lista de nombres de fichero en el directorio de trabajo.
     * Recupera un array de strings (nombres de fichero).
     * Para filtrar, puede recibir una expresión regular o un listado de extensiones
     *
     * @param bool $extension true para nombres de fichero con extensión o false para solamente el nombre de fichero sin extensión
     * @param string|array|null $matches expresión regular o lista de extensiones
     * @param bool $specialEntries permite indicar si queremos que aparezcan el . y el ..
     *
     * @return array listado de entradas de directorio coincidentes con los filtros aplicados, ordenadas alfabéticamente
     */
    public function getFileNames(
        bool $extension              = true,
        string|array|NULL $matches   = "/.*/",
        bool $specialEntries         = false
    ):array{  
        
        // recupera las entradas del directorio
        $paths = $this->getEntries($matches, $specialEntries);
        
        // prepara la lista para los nombres
        $fileNames = [];
        
        // guarda los nombres en la lista (con o sin extensión)
        foreach($paths as $path)
            $fileNames[] =  pathinfo($path, $extension ? PATHINFO_FILENAME : PATHINFO_FILENAME);
        
        // retorna la lista 
        return $fileNames; 
    }
    
    
    
    /**
     * Método  que permite recuperar el listado de directorio a modo de array de objetos de tipo File.
     *
     * @param array|string|null $matches expresión regular o array de extensiones
     *
     * @return array lista de entradas coincidentes
     */  
    public function getFiles(
        array|string|NULL $matches  = "/.*/"
    ):array{
        
        $files = []; // array para los resultados
        
        // recupera las entradas del directorio
        $entries = $this->getEntries($matches);
        
        // las pasa a objetos de tipo File y las mete en el array
        foreach($entries as $entry)
            $files[] = new File($entry);
                       
        return $files;
    }

    
    
    /**
     * Método estático que permite recuperar el listado de ficheros del directorio
     * con o sin filtros. Recupera un array de strings (rutas).
     *
     * Es una alternativa más simple al uso del método de objeto getEntries().
     *
     * @param string $directorio directorio de trabajo
     * @param array|string|null $matches expresión regular o array de extensiones
     * @param bool $specialEntries permite indicar si queremos que aparezcan el . y el ..
     *
     * @return array lista de entradas coincidentes
     */ 
    public static function get(
        string $directorio          = ".",        
        array|string|NULL $matches  = "/.*/",   
        bool $specialEntries        = false
    ):array{
            
        return (new FileList($directorio))->getEntries($matches, $specialEntries);
    }
    
    
    
    /**
     * Método estático que permite recuperar el listado de directorio con o sin filtros.
     * Recupera un array de objetos de tipo File.
     *
     * @param string $directorio directorio de trabajo
     * @param array|string|null $matches expresión regular o array de extensiones
     *
     * @return array lista de entradas coincidentes
     */ 
    public static function files(
        string $directorio          = ".",
        array|string|NULL $matches  = "/.*/"
    ):array{
        
        return (new FileList($directorio))->getFiles($matches);
    }
    
    
    
    
    /**
     * Método estático que recupera la lista de nombres de fichero en el directorio de trabajo.
     *
     * Recupera un array de strings (nombres de fichero).
     * Para filtrar, puede recibir una expresión regular o un listado de extensiones
     *
     * @param bool $extensions true para nombres de fichero con extensión o false para solamente el nombre de fichero sin extensión
     * @param string $directorio directorio de trabajo
     * @param string|array|null $matches expresión regular o lista de extensiones
     * @param bool $specialEntries permite indicar si queremos que aparezcan el . y el ..
     *
     * @return array listado de entradas de directorio coincidentes con los filtros aplicados, ordenadas alfabéticamente
     */
    public static function fileNames(
        bool $extensions            = true,
        string $directorio          = ".",
        array|string|NULL $matches  = "/.*/",
        bool $specialEntries        = false
    ):array{
        
        return (new FileList($directorio))->getFileNames($extensions, $matches, $specialEntries);
    }
}