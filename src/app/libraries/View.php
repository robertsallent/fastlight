<?php


/**
 * View
 *
 * Trabajo con vistas
 *
 * Es importante saber que las vistas, además de las variables mapeadas,
 * dispondrán de una variable $template y otra $identifiedUser, que contendrán
 * una referencia a la instancia del template a usar y al usuario identificado
 * respectivamente.
 *
 * Última revisión: 10/10/2025
 *
 * @author Robert Sallent <robertsallent@gmail.com>
 * @since 1.3.0
 * @since 1.5.0 añadidos setters y getters para las propiedades
 * @since 2.1.3 soporte para templates configurables para cada usuario
 */

class View{

    /** @var string nombre de la vista */
    private string $name;
    
    /** @var array parámetros de la vista */
    private array $parameters;
    
    
    /**
     * Constructor 
     * 
     * @param string $name nombre de la vista
     * @param array $parameters parámetros a pasar a la vista
     */
    public function __construct(
        string $name      = '',
        array $parameters = []
    ){
        $this->name       = $name;
        $this->parameters = $parameters;
    }
    
    
    /**
     * Setter del nombre de la vista
     *
     * @param string $name
     * @return void
     */
    public function setName(string $name){
        $this->name = $name;
    }
    
    
    /**
     * Getter del nombre de la vista
     * 
     * @return string
     */
    public function getName():string{
        return $this->name;
    }
    
    
    /**
     * Setter de los parámetros
     *
     * @param array $params
     * @return void
     */
    public function setParams(array $params){
        $this->parameters = $params;
    }
    
    
    /**
     * Getter de los parámetros
     * 
     * @return array
     */
    public function getParams():array{
        return $this->parameters;
    }
        
    /**
     * Añade o modifica un parámetro para la vista.
     *
     * @param string $name nombre del parámetro
     * @param mixed $value valor del parámetro
     * @return void
     */
    public function setParam(string $name, mixed $value){
        $this->parameters[$name] = $value;
    }
    
    
    /**
     * Elimina un parámetro para la vista.
     *
     * @param string $name nombre del parámetro a eliminar
     * @return void
     */
    public function removeParam(string $name){
        unset($this->parameters[$name]);
    }
    
    
    /**
     * Comprueba si una vista existe y es legible
     * 
     * @param string $name nombre de la vista a cargar
     * 
     * @return bool true solo si la vista existe y es legible
     */
    public static function exists(string $name):bool{
        return is_readable(VIEWS_FOLDER."/$name.php");
    }
    
    
    
    /**
     * Ejecuta la vista con sus parámetros, el usuario y la plantilla activa.
     *
     * @return void
     * @throws ViewException Si falla la carga de la plantilla o la ejecución de la vista.
     */
    public function load(){
        try{
            foreach($this->parameters as $variable => $valor)
                $$variable = $valor;

            $identifiedUser = Login::user();
            $templateClass = $identifiedUser?->template ?? TEMPLATE;
            $template = new $templateClass();

            @require VIEWS_FOLDER."/$this->name.php";
        }catch(Throwable $error){
            // Conserva la causa para que el manejador pueda diagnosticar el fallo.
            throw new ViewException("Error al cargar la vista $this->name.", 0, $error);
        }
    }
}

