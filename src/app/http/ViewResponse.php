<?php

/**
 * ViewResponse
 *
 * Respuestas HTTP con vistas
 *
 * Última modificación: 09/01/2025
 *
 * @author Robert Sallent <robertsallent@gmail.com>
 * @since 1.5.0
 */

class ViewResponse extends Response{
        
    /** @var View $view vista a cargar */
    protected View $view;
    
   
    /**
     * Constructor de ViewResponse
     * 
     * @param string $name nombre de la vista a cargar
     * @param array $params array asociativo con los parámetros a pasar a la vista
     * @param int $httpCode código HTTP
     * @param string $status frase correspondiente al estado
     */
    public function __construct(
        string $name,
        array $params       = [],
        int $httpCode       = 200,
        string $status      = 'OK'
    ){    
        // llama al constructor de la clase padre
        parent::__construct('text/html', $httpCode, $status);
        
        // propiedades no heredadas
        $this->view = new View($name, $params);  
    }
    
    
    /**
     * Getter de view
     *
     * @return View la vista
     */
    public function getView():View{
        return $this->view;
    }
    
    
    /**
     * Setter de view
     *
     * @param View $view nueva vista a cargar
     * @return void
     */
    public function setView(View $view){
        $this->view = $view;
    }
    
       
    /**
     * Renderiza la vista y envía el resultado completo al cliente.
     *
     * @return void
     * @throws ViewException Si el renderizado falla antes de enviar las cabeceras.
     */
    public function send(){
        $bufferLevel = ob_get_level();
        ob_start();

        try{
            $this->view->load();

            // Vuelca los búferes abiertos por la vista al búfer de la respuesta.
            while(ob_get_level() > $bufferLevel + 1 && ob_end_flush()){}
            $content = ob_get_contents();
        }finally{
            // Descarta el HTML parcial y respeta los búferes del llamador.
            while(ob_get_level() > $bufferLevel && ob_end_clean()){}
        }

        $this->prepare();
        echo $content;
        die();
    }
}

