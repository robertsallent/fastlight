<?php

/** BASE TEMPLATE
 *
 * Se usa para generar las partes comunes de todas las vistas
 *
 * Última revisión: 21/05/2026
 * 
 * @author Robert Sallent <robert@fastlight.org>
 *
 */
class Base{
    
    /**
     * Lista de ficheros CSS para usar con este template
     *
     *    Se pueden añadir o quitar entradas sin problema.
     *
     *    Si tienes otros templates que hereden de éste, puedes redefinir la propiedad
     *    para usar otras hojas de estilo diferentes.
     *
     *    Puede ser útil que tus ficheros CSS importen éstos (si así  lo quieres).
     *
     * @var array
     */
    protected array $css = [
        'standard'  => '/css/base.css',         // hoja de estilo para PC
        'tablet'    => '/css/base_tablet.css',  // hoja de estilo para tablet
        'phone'     => '/css/base_phone.css',   // hoja de estilo para teléfono
        'printer'   => '/css/base_printer.css'  // hoja de estilo para impresora    
    ];
    
    
    
    /**
     * Media queries para cargar los distintos ficheros CSS.
     *
     *  Puedes añadir o quitar entradas sin problema, reescribirlas o bien cambiar
     *  los rangos de resolución para los distintos tipos de pantalla.
     *
     *  Adaptar al gusto.
     *
     * @var array
     */
    protected array $mediaQueries = [
        'standard'  => 'screen',
        'tablet'    => 'screen and (max-width: 850px)',
        'phone'     => 'screen and (max-width: 450px)',
        'printer'   => 'print'
    ];
    
    
    
    /* ****************************************************************************
     * METADATA
     *****************************************************************************/
    
    /**
     * Coloca las etiquetas META, el título y el favicon de la web
     *
     * @param string $title texto para el elemento TITLE de la página
     * @param string $description descripción para la meta description
     * @param string|null $image imagen a mostrar en redes (por ejemplo FaceBook) si se enlaz la página desde ellas
     * @param string $author autor del sitio web
     * @return void
     */
    public function metaData(
        string $title,
        string $description,
        ?string $image = APP_LOGO,
        string $author = APP_AUTHOR
    ){ ?>

        <!-- CHARSET Y TITULO -->
    	<meta charset="<?= HTML_CHARSET ?>">
    	<title><?= $title ?>, en <?= APP_NAME ?></title>
    	
        <!-- META TAGS -->
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="<?= $description ?>">
        <meta name="author" content="<?= $author ?>">
        <meta name="theme-color" content="#579">
        
        <!-- META PARA REDES SOCIALES -->
        <meta property="og:title" content="<?= $title ?>, en <?= APP_NAME ?>">
        <meta property="og:description" content="<?= $description ?>">
        <meta property="og:image" content="<?= $image ?>">
        <meta property="og:url" content="<?= APP_URL.request()->url ?>">
        <meta property="og:type" content="website">
        
        <!-- COLOR DEL TEMA -->
        <meta name="theme-color" content="<?= APP_COLOR ?>>">

        <!-- WEBMANIFEST -->
        <link rel="manifest" href="/site.webmanifest">
        
        <!-- FAVICON -->
    	<link rel="shortcut icon" href="/favicon.ico" type="image/png">	
    	
    	<!-- APPLE TOUCH ICONS -->
    	<link rel="apple-touch-icon" sizes="57x57" href="/images/icons/apple/apple-touch-icon-57x57.png">
        <link rel="apple-touch-icon" sizes="60x60" href="/images/icons/apple/apple-touch-icon-60x60.png">
        <link rel="apple-touch-icon" sizes="72x72" href="/images/icons/apple/apple-touch-icon-72x72.png">
        <link rel="apple-touch-icon" sizes="76x76" href="/images/icons/apple/apple-touch-icon-76x76.png">
        <link rel="apple-touch-icon" sizes="114x114" href="/images/icons/apple/apple-touch-icon-114x114.png">
        <link rel="apple-touch-icon" sizes="120x120" href="/images/icons/apple/apple-touch-icon-120x120.png">
        <link rel="apple-touch-icon" sizes="144x144" href="/images/icons/apple/apple-touch-icon-144x144.png">
        <link rel="apple-touch-icon" sizes="152x152" href="/images/icons/apple/apple-touch-icon-152x152.png">
        <link rel="apple-touch-icon" sizes="167x167" href="/images/icons/apple/apple-touch-icon-167x167.png">
        <link rel="apple-touch-icon" sizes="180x180" href="/images/icons/apple/apple-touch-icon-180x180.png">
        <link rel="apple-touch-icon" href="/images/icons/apple/apple-touch-icon-180x180.png"> 
    <?php }
    
    
    
    /* ****************************************************************************
     * CARGA DE FICHEROS CSS
     *****************************************************************************/
    
    /**
     * Prepara el HTML con las etiquetas <link> a todos los ficheros CSS, configurados mediante 
     * las propiedades $css y $mediaQueries definidas más arriba.
     * 
     * @return string HTML con los links a los ficheros CSS.
     */
    public function css(){
        $html = "
        <!-- CSS -->\n";
        
        // para cada fichero CSS a cargar...
        foreach($this->css as $device => $file){
            
            // si no es null...
            if($file){
                // añade la etiqueta <link> para cargar el fichero CSS al HTML, incluyendo la media query
                $html .= "\t\t<link rel='stylesheet' media='".($this->mediaQueries[$device])."' type='text/css' href='$file'>\n";
            }
        }
        return $html;
    }
    
    
    
    /* ****************************************************************************
     * LOGIN / LOGOUT
     *****************************************************************************/
    
    /**
     * Prepara el HTML con los enlaces de login/logout en función del 
     * rol de usuario identificado.
     * 
     * @return string HTML con los enlaces a login y logout.
     */
    public function login(){

        $html = "<nav id='access-bar'>";


        // enlaces a las redes sociales
        $html .= "\t<div class='left no-print'>
                        <a class='social-icon' href='https://www.linkedin.com/in/robert-sallent-l%C3%B3pez-4187a866'>
                            <img src='/images/logos/linkedin.png' alt='LinkediIn'>
                        </a><a class='social-icon' href='https://github.com/robertsallent/fastlight'>
                            <img src='/images/logos/github.png' alt='GitHub'>
                        </a>
                    </div>";
        
        
        // Opciones de LogIn y LogOut
        // si el usuario no está identificado
        if(Login::guest()){
            
            // prepara el HTML solamente con el botón de "LogIn"
            $html .= "
                <div class='right' id='login-bar'>
                    <a class='button-light' href='/Login'>Acceso</a>
                </div>";
            
            
        // en caso de que el usuario sí esté identificado
        }else{
            $user = Login::user(); // recupera el usuario
            $name = htmlspecialchars($user->displayname, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            preg_match('/\A\s*+(\X)/u', $user->displayname, $matches);
            $initial = $matches[1] ?? '?';
            $initial = function_exists('mb_convert_case')
                ? mb_convert_case($initial, MB_CASE_UPPER_SIMPLE, 'UTF-8')
                : strtoupper($initial);
            $initial = htmlspecialchars($initial, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            
            // pone el texto "Bienvenido usuario" con un enlace a su home
            $html .= "
                <div class='right' id='login-bar'>
                    <span class='pc'>Bienvenido</span>
                    <a class='negrita' href='/User/home' title='Acceder al espacio personal' aria-label='Espacio personal de $name'>
                        <span class='login-name' aria-hidden='true'>$name</span>
                        <span class='login-initial' aria-hidden='true'>$initial</span>
                    </a>
                    <span class='pc cursiva'>&lt;$user->email&gt;</span>";
                                
                    // si el usuario es administrador, le informa de ello
                    if($user->isAdmin())
                        $html .= "
                    <span class='pc'> eres
                        <a class='negrita' href='/Admin' title='Ir al panel del administrador'>administrador</a>.
                    </span>";
                                    
                    // pone la imagen de perfil y el enlace a logout
                    $html .= " 
                    <a href='/User/home'>
                    <img src='".USER_IMAGE_FOLDER."/".($user->picture ?? DEFAULT_USER_IMAGE)."'
                        alt='Imagen de perfil'>
                    </a>   
                    <a class='button-light' href='/Logout'>LogOut</a>
                </div>";

        }

        $html .= "</nav>";

        return $html; // retorna el código HTML generado
    }
        
        
    /* ****************************************************************************
     * HEADER
     *****************************************************************************/
    
    /**
     * Genera el HTML con el header principal de la página.
     *
     * @param string|null $title título a mostrar, por defecto será el nombre de la aplicación.
     * @param string|null $subtitle subtítulo a mostrar.
     *
     * @return string HTML con el header principal de la página.
     */
    public function header(
        ?string $title    = null, 
        ?string $subtitle = null
    ){ 
        return "
            <header id='main-header'>
                <div class='flex-container gap1'>
                    <figure class='flex1 perfect-centered'>
                        <a href='/'>
                            <img alt='FastLight Logo' src='/images/logos/fastlight.png'>
                        </a>
                    </figure>
                    <hgroup class='flex7'>
                	    <h1>".($title ?? APP_NAME)."</h1>
                        ".($subtitle ? "<p>".$subtitle."</p>" : "")."
                    </hgroup>
                </div>
            </header>
        ";
    }
    
       
        
    /* ****************************************************************************
     * MENÚ
     *****************************************************************************/
    
     /**
     * Genera el HTML con el menú principal de la página.
     * 
     * @return string HTML del menú principal de la página.
     */
    public function menu(){ 
        
        // script para el botón de la hamburguesa
        $html = "<script src='/js/components/burguerMenu.js'></script>";
        
        // inicio del menú
        $html .= "<nav id='main-menu'>\n";
        
        // botón de la hamburguesa (para pantallas pequeñas)
        $html .= "\t<button class='button' id='burger' aria-label='Abrir menú'>
                  <span></span>
                  <span></span>
                  <span></span>
                 </button>";
        
        // listado de enlaces del menú principal
        $html .= "\t<menu class='menu flex1'>\n";
        
        // enlace a inicio
        $html .= "\t\t<li><a href='/'>Inicio</a></li>\n";
        
        // enlace al panel del administrador
        if(Login::oneRole(ADMIN_PANEL_ROLES))
            $html .= "\t\t<li><a href='/admin'>Panel del administrador</a></li>\n";
            
        // enlace externo a la documentación online en https://fastlight.org
        $html .= "\t\t<li>
                    <a target='_blank' class='url' href='https://fastlight.org' title='https://fastlight.org'>
                        Documentación online
                    </a>
            </li>\n";

        // enlace externo a la API en https://docs.fastlight.org
        $html .= "\t\t<li>
                    <a target='_blank' class='url' href='https://docs.fastlight.org' title='https://docs.fastlight.org'>
                        Referencia de clases
                    </a>
            </li>\n";

        // fin del menú principal
        $html .= "\t</menu>\n";
        $html .= "</nav>\n";
        
        return $html;
    } 
        
    

    /* ****************************************************************************
     * ACEPTAR COOKIES
     *****************************************************************************/
    
    /**
     * Genera el HTML para el modal de "aceptar cookies".
     *
     * @return string HTML con el modal de "aceptar cookies".
     */
    public function acceptCookies(){
        return ACCEPT_COOKIES && !HttpCookie::get(ACCEPT_COOKIES_NAME) ?
        "<div class='modal w50' id='cookieModal'>
            	<form method='POST' class='centered-block' id='accept-cookies' action='/Cookie/accept'>
            		<h2>Aceptar cookies</h2>
            		".toHTML(ACCEPT_COOKIES_MESSAGE)."
            		<div class='centered'>
                        <input type='submit' class='button' name='accept' value='Aceptar'>
                        <input type='button' class='button-light' value='Omitir' onclick='cookieModal.remove()'>
                    </div>
                    <p class='mt2 right'>
                        <a href='/Cookie/policy'>Política de cookies</a>
                    </p>
        		</form>
            </div>"
            : '';
    }
    
    
    
    
    /* ****************************************************************************
     * MIGAS
     *****************************************************************************/
    
    /**
     * Genera el HTML del elemento migas, que construye a partir de un array asociativo.
     * 
     * @param array $migas array asociativo con las entradas que deben aparecer en el migas.
     * 
     * @return string HTML del elemento migas.
     */
    public function breadCrumbs(
        array $migas = []
    ):string{
       
        $migas = ["Inicio"=>"/"] + $migas; // coloca el enlace a "inicio"
        
        // prepara el migas a partir del array 
        $html = "<nav aria-label='breadcrumb' class='breadcrumbs'>\n";
        $html .= "\t<span class='mini pc'>Te encuentras en: </span>\n";
        $html .= "\t<ul>\n";
        
        foreach($migas as $miga => $ruta){
            $html .= "\t\t<li>";
            $html .= $ruta ? "<a href='$ruta'>$miga</a>" : $miga;
            $html .= "</li>\n"; 
        }
        
        $html .= "\t</ul>\n";
        $html .= "</nav>\n";
        
        return $html;
    } 
    
    
    /* ****************************************************************************
     * BOTÓN DE IMPRIMIR
     *****************************************************************************/
    
    /**
     * Genera el control que abre el cuadro de impresión del navegador.
     *
     * @return string
     */
    public function printButton(){
        return "<p class='no-print'>
    				<span class='pc'>Puedes imprimir esta página haciendo clic en el botón de impresión<span>
    				<a class='button action-icon' onclick='window.print()'>
    					<img src='/images/icons/print.png' alt='Imprimir' title='Imprimir'>
    				</a>
    			</p>";
    }
      
          
          
     /* ****************************************************************************
     * MENSAJES FLASHEADOS QUE APARECEN EN MODALES
     *****************************************************************************/

    /**
     * @param string|null $type
     * @return string
     */
    public function showMessage(?string $type = 'message'):string{
        
        // recupera el tipo de mensaje
        $mensaje = Session::getFlash($type);
        
        // si no hay mensaje no retorna nada
        if(!$mensaje)
            return '';
        
        // títulos para los modales
        $titles = [
            'success' => 'Operación realizada con éxito',
            'warning' => 'Atención',
            'danger'  => 'Peligro',
            'error'   => 'Se ha producido un error',
            'message'  => 'Mensaje'
        ];
        
        // iconos
        $icons = [
            'success' => '✓',
            'warning' => '⚠',
            'danger'  => '💀',
            'error'  => '✕',
            'message'  => 'ℹ'
        ];
        
        // HTML resultante
        return "
            <div class='modal' onclick='this.remove()'>
                <div class='message {$type} perfect-centered' onclick='event.stopPropagation()'>
                    <div class='message-icon'>{$icons[$type]}</div>
                    <h2>{$titles[$type]}</h2>
                    
                    <p class='message-text'>{$mensaje}</p>
                    
                    <button class='button w200px phone100' onclick='this.closest(\".modal\").remove()'>
                        Cerrar
                    </button>            
                </div>
            </div>";
    }
   
                
 
        
    /**
     * Retorna el HTML para los mensajes de éxito, advertencia y error flasheados en sesión.
     *
     * @return string HTML con mensajes.
     */
    public function messages(){
        return 
            $this->showMessage('success').
            $this->showMessage('message').
            $this->showMessage('warning').
            $this->showMessage('error').
            $this->showMessage('danger');
    }
        
    
    
    /* ****************************************************************************
     * FILTROS DE BÚSQUEDA
     *****************************************************************************/

    /**
     * Genera un identificador distinto para cada diálogo de la vista.
     *
     * @var int
     */
    private int $filterDialogCount = 0;
    
    /**
     * Coloca el diálogo de búsqueda y las acciones del listado.
     *
     * @param array $fields array asociativo de campos para el desplegable "buscar en" pares de nombre a mostrar => nombre del campo
     * @param array $orders array asociativo de campos para el desplegable "ordenar por" pares de nombre a mostrar => nombre del campo
     * @param string $selectedField opción seleccionada por defecto en el desplegable "buscar en"
     * @param string $selectedOrder opción seleccionada por defecto en el desplegable "ordenar por"
     * @param Filter|null $filter filtro aplicado (si lo hubiera)
     * @param string|null $action URL a la que enviar el formulario, por defecto se hace la petición a la misma URL
     *
     * @return string HTML resultante
     */
    public function filter(
        array $fields         = [],
        array $orders         = [],
        string $selectedField = '',
        string $selectedOrder = '',
        ?Filter $filter       = null,
        ?string $action       = null,
    ){
        if($filter === null)
            return $this->filterForm($fields, $orders, $selectedField, $selectedOrder, $action);

        return $this->renderFilterDialog($fields, $orders, $selectedField, $selectedOrder, $action, $filter);
    }
    
    
    /**
     * Retorna el diálogo de búsqueda con los valores iniciales del listado.
     *
     * @param array $fields lista de campos para el desplegable con el campo de búsqueda.
     * @param array $orders lista de campos para el desplegable con el orden de los resultados.
     * @param string $selectedField campo seleccionado por defecto en el desplegable con los campos de búsqueda.
     * @param string $selectedOrder campo seleccionado por defecto en el desplegable con los campos de ordenación.
     * @param string|null $action URL donde se enviará el formulario de búsqueda.
     *
     * @return string HTML con el formulario de búsqueda.
     */
    public function filterForm(
        array $fields         = [],
        array $orders         = [],
        string $selectedField = '',
        string $selectedOrder = '',
        ? string $action      = NULL, 
    ){
        return $this->renderFilterDialog($fields, $orders, $selectedField, $selectedOrder, $action, null);
    }


    /**
     * Prepara los datos del parcial para aplicar un filtro nuevo o editar el activo.
     *
     * @param array $fields Campos que se pueden buscar.
     * @param array $orders Campos que se pueden ordenar.
     * @param string $selectedField Campo de búsqueda inicial.
     * @param string $selectedOrder Campo de ordenación inicial.
     * @param string|null $action Destino del formulario. Con null se usa la URL actual.
     * @param Filter|null $filter Filtro que se está editando, si existe.
     * @return string
     */
    private function renderFilterDialog(
        array $fields,
        array $orders,
        string $selectedField,
        string $selectedOrder,
        ?string $action,
        ?Filter $filter
    ):string{
        $id = 'list-filter-'.++$this->filterDialogCount;
        $formAction = $action ?? URL::get();
        $title = $filter ? 'Editar filtro' : 'Buscar y filtrar';
        $removeForm = $filter ? $this->removeFilterForm($filter, $formAction) : '';
        $text = $filter?->text ?? '';

        // Los valores guardados prevalecen sobre los que define el listado por defecto.
        $selects = [
            '_campo' => [
                'label' => 'Buscar en',
                'options' => $fields,
                'selected' => $filter?->field ?? ($fields[$selectedField] ?? ''),
            ],
            '_campoOrden' => [
                'label' => 'Ordenar por',
                'options' => $orders,
                'selected' => $filter?->orderField ?? ($orders[$selectedOrder] ?? ''),
            ],
            '_sentidoOrden' => [
                'label' => 'Sentido',
                'options' => ['Ascendente' => 'ASC', 'Descendente' => 'DESC'],
                'selected' => $filter?->order ?? 'ASC',
            ],
        ];

        ob_start();
        try{
            require __DIR__.'/../mvc/views/components/filter-dialog.php';
            return ob_get_contents();
        }finally{
            ob_end_clean();
        }
    }


    /**
     * Genera el botón para quitar un filtro y el resumen de los valores aplicados.
     *
     * @param Filter $filter filtro aplicado.
     * @param string|null $action URL donde se enviará el formulario.
     *
     * @return string
     */
    public function removeFilterForm(
        Filter $filter,
        ?string $action = NULL
    ){
        $formAction = $action ?? URL::get();
        $direction = $filter->order === 'ASC' ? 'ascendente' : 'descendente';

        ob_start();
        try{
            require __DIR__.'/../mvc/views/components/filter-dialog-remove.php';
            return ob_get_contents();
        }finally{
            ob_end_clean();
        }
    }
    
    
    /**
     * Crea el formulario para exportar resultados a distintos formatos. En el controlador
     * debe existir el método para permitir la exportación
     * 
     * @param string $url
     * @return string
     */
    public function exportForm(string $url):string{
        return "<section class='pc'>
                    <h2>Exportación de datos</h2>
                    <p class='info'>Puedes exportar todos los datos a <i>JSON, XML, CSV, CSV-Excel</i> o texto.</p>
                    <form class='p1 m0 no-border no-shadow' method='POST' action='$url'>
                        <span>En formato</span>
                        <select name='format'>
                            <option value='JSON'>JSON</option>
                            <option value='XML'>XML</option>
                            <option value='CSV'>CSV</option>
                            <option value='CSV-Excel'>CSV para Excel</option>
                            <option value='TEXT'>Texto</option>
                        </select>
                        
                        <input type='checkbox' name='download' value='1' id='chk-download'>
                        <label for='chk-download'>Descargar</label>
                        
                        <input type='submit' class='button' value='Exportar'>
                    </form> 
                </section>";
     }
    
 
    /* ****************************************************************************
     * FOOTER
     *****************************************************************************/
    
    
    /**
     * Genera el HTML con el footer principal de la página.
     * 
     * @return string HTML con el footer.
     */
    public function footer(){
        return "
        <footer id='main-footer' class='page-footer'>
            <div class='page-footer-copy'>
                <p><a class='page-footer-brand' href='https://github.com/robertsallent/fastlight'>FastLight Framework</a></p>
                <p class='pc'>
                    Desarrollado por <a href='https://robertsallent.com'>
                    Robert Sallent</a> para sus cursos de desarrollo de aplicaciones web (2022 - 2026).
                </p>
                <p class='page-footer-policy'>
                    <a href='/Cookie/policy'>Política de cookies</a>
                </p>
            </div>

            <ul class='page-footer-social' aria-label='Perfiles del autor'>
                <li>
                    <a href='https://robertsallent.com' rel='author'>
                        <img src='/images/logos/robertsallent.png' alt='Robert Sallent'>
                    </a>
                </li>
                <li>
                    <a href='https://www.linkedin.com/in/robert-sallent-l%C3%B3pez-4187a866'>
                        <img src='/images/logos/linkedin.png' alt='LinkedIn'>
                    </a>
                </li>
                <li>
                    <a href='https://github.com/robertsallent'>
                        <img src='/images/logos/github.png' alt='GitHub'>
                    </a>
                </li>
            </ul>
        </footer>";
    }  
    
    
    /**
     * muestra la versión del framework usada
     * 
     * @return string
     */
    public function version(){
        $text = '';
        
        if(SHOW_VERSION){
            $text .= "<p id='version' class='right m1 italic mini'>";
            $text .= APP_NAME.",  versión ".APP_VERSION;
            $text .="</p>";
        }

        return $text;
    }
}

