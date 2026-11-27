<?php

/**
 * Model
 *
 * Clase base para todos los modelos. Implementa las operaciones
 * genéricas del CRUD y el método __toString().
 * También dispone de métodos para recuperar las entidades relacionadas 1 a N
 * y automatiza las tareas del CRUD, permitiendo que los modelos estén vacíos.
 *
 * Las propiedades de configuración para los modelos son:
 * protected static string $table: para configurar el nombre de la tabla en la BDD.
 * protected static array $jsonFields: para indicar los campos JSON que se deben
 * convertir automáticamente en arrays PHP.
 *
 * Última revisión 27/04/2026
 *
 * @author Robert Sallent <robert@fastlight.org>
 * @since 0.1.0
 * @since 0.9.2 añadido belongsToAny() y hasAny()
 * @since 1.4.1 añadido el método whereExactMatch()
 * @since 1.7.0 añadido el método groupBy()
 * @since 1.7.3 añadido el método clear()
 * @since 1.7.8 el método getTable() pasa a ser público
 * @since 1.7.8 añadido el método isNotNull()
 * @since 1.8.0 se puede indicar la propiedad estática $fillable en las clases del modelo
 * @since 1.8.0 se puede usar el método create() tanto para crear como para actualizar
 * @since 1.8.7 se implementa el método validate() de forma genérica
 * @since 2.2.2 se añade los métodos getNext() y getPrevious()
 * @since 2.6.5 se añaden los métodos toXML(), toJSON(), toCSV(), allToJSON(), filteredToJSON()
 * @since 2.13.1 se añaden los métodos whereIsNull() y whereIsNotNull()
 */

#[\AllowDynamicProperties]
abstract class Model{
    
    
    /**
     * Convierte un nombre de clase en PascalCase a snake_case.
     *
     * Ejemplos:
     * - UserProfile       => user_profile
     * - XMLParser         => xml_parser
     * - UserXMLParser     => user_xml_parser
     * - Version2Manager   => version2_manager
     *
     * @param string|null $class Nombre de la clase. Si es null usa la clase actual.
     * @return string Nombre en snake_case.
     */
    public static function classToTable(?string $class = null): string{
        $class ??= static::class;
        
        // Quitar namespace si existe
        if (($pos = strrpos($class, '\\')) !== false) {
            $class = substr($class, $pos + 1);
        }
        
        // XMLParser => XML_Parser
        $class = preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1_$2', $class);
        
        // UserProfile => User_Profile
        $class = preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $class);
        
        return mb_strtolower($class, 'UTF-8').'s';
    }
    
    
    /**
     * Retorna el nombre de la tabla asociada al modelo.
     * 
     * El nombre de la tabla será el nombre indicado en la propiedad
     * estática $table de la clase hija. 
     * 
     * Si no existe esta propiedad, FastLight tratará de determinar el nombre automáticamente, 
     * para ello convertirá el nombre de la clase, que debe estar en Pascal case al nombre de la tabla en
     * snake case y con una s adicional al final.
     * 
     * Ejemplos: 
     * - Libro          --> libros
     * - Producto       --> productos
     * - RecambioCoche  --> recambio_coches
     * 
     * @return string nombre de la tabla correspondiente con el modelo actual.
     */
    public static function getTable():string{
        return isset(static::$table) ? static::$table : static::classToTable();
    }
    
    
    
    /**
     * Retorna la lista de campos de tipo JSON definidos en el modelo.
     *  
     * @return array lista de campos JSON.
     */
    protected static function getJsonFields():array{
        return static::$jsonFields ?? [];
    }
    
    
    
    /**
     * Retorna la lista de propiedades en las que se permite la asignación masiva con create().
     *
     * @return array lista de propiedades en las que se permite la asignación masiva.
     */
    protected static function getFillables():array{
        return static::$fillable ?? [];
    }
    
    
    
    /**
     * Convierte los campos JSON en arrays.
     * 
     * Se utiliza, por ejemplo, para recuperar correctamente
     * los roles de los usuarios desde la BDD, convirtiéndolos de string
     * a un array de roles.
     * 
     * @return object el mismo objeto sobre el que se aplica el método.
     */
    public function parseJsonFields(): object{
        
        $properties = static::getJsonFields();
        
        foreach ($properties as $property) {
            
            if (!isset($this->$property)) 
                continue;
            
            $value = $this->$property;
            
            // si ya es array, no decodificar
            if (is_array($value))
                continue;
           
            
            $decoded = json_decode($value, true);
            
            // si falla, lo dejamos como está
            if (!is_array($decoded))
                continue;
           
            
            // limpiar duplicados solo si es array plano
            $this->$property = array_values(array_unique($decoded, SORT_REGULAR));
        }
        
        return $this;
    }
    
    
    /**
     * Recupera la entidad con el id siguiente a la actual
     *
     * @return Model|null la instancia o null si no existe
     */
    public function getNext():?Model{
        
        $class = static::class;       // recupera el nombre de la clase del modelo
        $table = static::getTable();  // recupera el nombre de la tabla
        
        /* return QueryBuilder::select($table, DB::get())
            ->where('id = >', $this->id)
            ->order('id', 'ASC')
            ->limit(1)
            ->getAndFetch($class);
            
            */
        
        $consulta = "SELECT *
                     FROM {$table}
                     WHERE id > {$this->id}
                     ORDER BY id ASC
                     LIMIT 1";
        return DB::select($consulta, $class);
    }
    
    
    /**
     * Recupera la entidad con el id anterior al actual
     *
     * @return Model|null la instancia o null si no existe
     */
    public function getPrevious():?Model{
        
        $class = get_called_class();    // recupera el nombre de la clase del modelo
        $table = self::getTable();      // recupera el nombre de la tabla
        
        $consulta = "SELECT * FROM {$table} 
                     WHERE id < {$this->id} 
                     ORDER BY id DESC 
                     LIMIT 1";
        return DB::select($consulta, $class);
    }
    
    
    
    /**
     * Permite crear o actualizar una entidad a partir de un array asociativo y la guarda en BDD.
     *
     * Ejemplo para guardar:
     *
     * Perro::create([
     *      'nombre' => request()->post('nombre'),
     *      'raza'   => request()->post('raza'),
     *      'peso'   => floatval(request()->post('peso'));
     * ]);
     *
     *
     * Ejemplo para actualizar:
     *
     * Perro::create([
     *      'nombre' => request()->post('nombre'),
     *      'raza'   => request()->post('raza'),
     *      'peso'   => floatval(request()->post('peso'));
     * ], request()->post('id'));
     *
     *
     * Puede ser PELIGROSO si se usa en combinación con alguno de los métodos que recuperan
     * los inputs de la Request en un array asociativo (por request()->posts()).
     *
     * Si hacemos User::create($request->posts()) crearemos un usuario a partir de los campos
     * del formulario de registo que llegan por POST en un solo paso, no tendremos que tomar
     * los campos uno a uno. Esto puede parecer ventajoso, pero nos exponemos a que inyecten
     * datos adicionales  a la BDD. Siguiendo el ejemplo, inyectar un campo "roles" con valor
     * "['ROLE_ADMIN']" provocaría que esa persona que se estaba registrando lo haga como
     * administrador.
     *
     * Para evitar eso, se ha implementado una PROTECCIÓN: solamente se mapearán
     * los campos indicados en la propiedad estática $fillable de la clase del modelo.
     * Por ejemplo el modelo User no permite la asignación masiva sobre el campo roles, puesto
     * que no está incluido en la propiedad estática $fillable.
     *
     * // en la clase User:
     * protected static $fillable = ['nombre','email','telefono','password'];
     *
     * @param array $data lista de propiedades de la entidad a modo de array asociativo.
     * @param int|null $id si se trata de una actualización, id del objeto a actualizar
     * @param bool $validate permite indicar si queremos aplicar la validación de la entidad automáticamente o no
     *
     * @return object la instancia del modelo creada.
     */
    public static function create(
        array $data, 
        ?int $id         = null,
        bool $validate   = true
    ):object{
        
        $class = get_called_class();    // recupera el nombre de la clase del modelo
        
        // si no hay ID, estamos creando una nueva entidad
        // si hay id, pretendemos hacer una actualización, así que recuperaremos el objeto
        $entity = $id !== null  ? $class::findOrFail($id) : new $class();        

        // mapea los datos del array asociativo en las propiedades del objeto
        foreach($data as $property => $value)
            // pero solamente lo hace si el nombre de la propiedad permite la asignación masiva,
            // esto es, está incluida en en el array $fillable del modelo
            if(in_array($property, $class::getFillables(), true)) 
                $entity->$property = $value;
            
        // una vez tiene el objeto preparado, lo guarda o lo actualiza en la BDD  
        // si hay ID hará una actualización, sino un guardado
        $id !== null  ? $entity->update($validate) : $entity->save($validate);
                
        return $entity;
    }
    
       
    
    /**
     * Recupera todas las entidades del modelo y las retorna en un array.
     * 
     * @param int $limit límite de resultados (para paginación).
     * @param int $offset desplazamiento (para paginación).
     * 
     * @return array lista de todas las entidades
     */
    public static function all(
        int $limit = 0,    
        int $offset = 0
    ):array{
        
        $table = self::getTable(); // recupera el nombre de la tabla
        
        // prepara la consulta y la ejecuta
        $query = "SELECT * FROM $table ";
        $query .= $limit? "LIMIT $limit OFFSET $offset" :"";
        
        $entities = DB::selectAll($query, get_called_class());
        
        foreach($entities as $entity)
            $entity->parseJsonFields();
        
        return $entities;
    }
    
      

    
    /**
     * Alias de all().
     *
     * @deprecated 0.8.7 Se mantiene por compatibilidad con versiones anteriores.
     *
     * @param int $limit límite de resultados (para paginación).
     * @param int $offset desplazamiento (para paginación).
     *
     * @return array lista de todas las entidades.
     */
    public static function get(
        int $limit = 0,
        int $offset = 0
    ):array{
        return get_called_class()::all($limit, $offset);
    }
    
    
    
    /**
     * Recupera una entidad concreta a partir de su identificador único.
     *
     * @param int $id identificador único de la entidad a recuperar.
     *
     * @return object|null un objeto del tipo entidad o NULL si no lo encuentra.
     */
    public static function find(int $id = 0):?object{
        $table = self::getTable(); // recupera el nombre de la tabla
        
        $query = "SELECT * FROM $table WHERE id=$id";
        $entity = DB::select($query, get_called_class());
        
        if($entity)
            $entity->parseJsonFields();
        
        return $entity;
    }
    

    
    /**
     * Alias de find().
     *
     * @deprecated 0.8.7 Se mantiene por compatibilidad con versiones anteriores.
     *
     * @param int $id identificador único de la entidad a recuperar.
     *
     * @return object|null un objeto del tipo entidad o NULL si no lo encuentra.
     */
    public static function getById(int $id = 0):?object{
         return get_called_class()::find($id);
    }
    
    
    
    /**
     * Recupera una entidad a partir de su identificador único o falla.
     *
     * @param int $id identificador único de la entidad a recuperar.
     * @param string|null $message texto a mostrar en caso de no encontrar la entidad con ese identificador.
     *
     * @throws NotFoundException si no encuentra la entidad con ese identificador.
     * @return object la entidad recuperada.
     */
    public static function findOrFail(
        int $id = 0,
        ?string $message = NULL
    ):object{
        
        if(!$id)
            throw new NothingToFindException("No se recibió el identificador.");
            
        $entity = get_called_class()::find($id);
        
        if(!$entity)
            throw new NotFoundException($message ?? "No se encontró la entidad buscada.");
            
        return $entity;
    }
    
    /**
     * Recupera entidades con un orden concreto.
     * 
     * @param string $orderField orden deseado para los resultados.
     * @param string $order sentido ascendente o descendente.
     * @param int $limit límite de resultados para paginación.
     * @param int $offset desplazamiento para paginación.
     * 
     * @return array lista de entidades recuperadas.
     */
    public static function orderBy(
        string $orderField = 'id',    
        string $order = 'ASC', 
        int $limit = 0,          
        int $offset = 0          
    ):array{
        
        $table = self::getTable(); // recupera el nombre de la tabla
        
        $query = "SELECT *
                  FROM $table
                  ORDER BY $orderField $order ";

        $query .= $limit? "LIMIT $limit OFFSET $offset" :"";
        
        $entities = DB::selectAll($query, get_called_class());
        
        foreach($entities as $entity)
            $entity->parseJsonFields();
            
        return $entities;
    }
    
    

    /**
     * Recupera entidades a partir de un filtro.
     * 
     * @param string $field campo para el filtro.
     * @param string $value valor buscado.
     * @param string $orderField orden de los resultados.
     * @param string $order sentido ascendente o descendente para el orden.
     * 
     * @return array lista de entidades con el filtro aplicado.
     */
    public static function getFiltered(
        string $field = 'id',    
        string $value = '',      
        string $orderField = 'id',    
        string $order = 'ASC'  
    ):array{
            
        $table = self::getTable(); // recupera el nombre de la tabla
        
        $consulta="SELECT *
                   FROM $table
                   WHERE $field LIKE '%$value%'
                   ORDER BY $orderField $order";
        
        $entities = DB::selectAll($consulta, get_called_class());
        
        
        foreach($entities as $entity)
            $entity->parseJsonFields();
            
        return $entities;
    }
    
    
    
    /**
     * Recupera entidades que tienen un campo concreto a NULL
     * 
     * @param string $field campo en el que buscar valores nulos
     * @param string $orderField campo para ordenar resultados
     * @param string $order sentido del orden (ASC o DESC)
     * 
     * @return array la lista de entidades con ese campo a NULL
     */
    public static function isNull(
        string $field,
        string $orderField = 'id',
        string $order = 'ASC'
    ):array{
        
        $table = self::getTable(); // recupera el nombre de la tabla
        
        $consulta="SELECT *
                   FROM $table
                   WHERE $field IS NULL
                   ORDER BY $orderField $order";
        
        $entities = DB::selectAll($consulta, get_called_class());
        
        
        foreach($entities as $entity)
            $entity->parseJsonFields();
            
        return $entities;
    }
    
    
    
    
    /**
     * Recupera entidades que tienen un campo concreto con valor NO NULO
     *
     * @param string $field campo en el que buscar valores no nulos
     * @param string $orderField campo para ordenar resultados
     * @param string $order sentido del orden (ASC o DESC)
     *
     * @return array la lista de entidades con ese campo no nulo
     */
    public static function isNotNull(
        string $field,
        string $orderField = 'id',
        string $order = 'ASC'
    ):array{
        
        $table = self::getTable(); // recupera el nombre de la tabla
        
        $consulta="SELECT *
               FROM $table
               WHERE $field IS NOT NULL
               ORDER BY $orderField $order";
        
        $entities = DB::selectAll($consulta, get_called_class());
        
        
        foreach($entities as $entity)
            $entity->parseJsonFields();
            
        return $entities;
    }
    
    
    
    
    
    
    /**
     * Recupera entidades a partir de un objeto Filter. Se combina con la paginación
     * gracias a los parámetros limit y offset.
     * 
     * @param Filter $filtro filtro a aplicar.
     * @param int $limit número de resultados por página.
     * @param int $offset desplazamiento.
     * 
     * @return array lista de entidades con el filtro aplicado.
     */
    public static function filter(
        Filter $filtro,                 
        int $limit = RESULTS_PER_PAGE,  
        int $offset = 0                         
    ):array{
            
            $tabla = self::getTable(); // recupera el nombre de la tabla
            
            $consulta="SELECT *
                       FROM $tabla
                       WHERE $filtro->field LIKE '%$filtro->text%'
                       ORDER BY $filtro->orderField $filtro->order 
                       LIMIT $limit 
                       OFFSET $offset ";
            
            $entities = DB::selectAll($consulta, get_called_class());
            
            foreach($entities as $entity)
                $entity->parseJsonFields();
                
            return $entities;
    }
    
    
    /**
     * Calcula el total de resultados a partir de un objeto filter.
     * 
     * @param Filter $filtro filtro a aplicar.
     * 
     * @return int total de resultados tras aplicar el filtro.
     */
    public static function filteredResults(Filter $filtro):int{
        
        $tabla = self::getTable(); // recupera el nombre de la tabla
        
        $consulta="SELECT COUNT(*) AS total
                       FROM $tabla
                       WHERE $filtro->field LIKE '%$filtro->text%'
                       ORDER BY $filtro->orderField $filtro->order ";
        
        $total = (DB::select($consulta))->total;
            
        return $total;
    }
    
    
    /**
     * Recupera entidades a partir de múltiples condiciones de filtrado.
     *
     * @param array $condiciones array asociativo campo => valor con las condiciones.
     * @param string $orden orden para los resultados.
     * @param string $sentido sentido ascendente o descendente.
     * @param int|null $limit límite de resultados
     * @param int|null $offset offset
     *
     * @return array lista de entidades con los filtros aplicados.
     */
    public static function where(
        array $condiciones  = [],    
        string $orden       = 'id',    
        string $sentido     = 'ASC',
        ?int $limit         = null,
        ?int $offset        = null
    ):array{
        
        $tabla = self::getTable(); // recupera el nombre de la tabla
        
        // preparación de la consulta
        $consulta="SELECT * FROM $tabla ";
        
        // se añaden las condiciones, siempre comprueba con LIKE
        if(sizeof($condiciones)){
            $consulta .= "WHERE ";
            
            foreach($condiciones as $campo => $valor)
                $consulta .= " $campo LIKE '%$valor%' AND ";
                
            $consulta = substr($consulta, 0, strlen($consulta)-4);
        }
        
        // ordenación
        $consulta .= "ORDER BY $orden $sentido ";
        
        // si hay límite, añade el limite
        if($limit)
            $consulta .= "LIMIT {$limit} ";
        
        // si hay offset añade el offset
        if($offset)
            $consulta .= "OFFSET {$offset}";
       
        // lanza la consulta y recupera los resultados
        $entities = DB::selectAll($consulta, get_called_class());
        
        // por si hubieran campos en JSON, los pasa a PHP
        foreach($entities as $entity)
            $entity->parseJsonFields();
            
        // retorna los resultados recuperados
        return $entities;
    }
    
    
    
    /**
     * Retorna una colección de entidades cuyo campo pasado por parámetro tiene valor nulo
     * 
     * @param string $field campo donde se buscan los valores nulos
     * 
     * @return array<Model> lista de resultados
     */
    public function whereNull(string $field):array{
        
        $tabla = self::getTable(); // recupera el nombre de la tabla
        
        $consulta = "SELECT * FROM {$table} WHERE {$field} IS NULL";
        
        // lanza la consulta y recupera los resultados
        $entities = DB::selectAll($consulta, get_called_class());
        
        // por si hubieran campos en JSON, los pasa a PHP
        foreach($entities as $entity)
            $entity->parseJsonFields();
            
        // retorna los resultados recuperados
        return $entities;  
    }
    
    
    
    /**
     * Retorna una colección de entidades cuyo campo pasado por parámetro tiene valor no nulo
     *
     * @param string $field campo donde se buscan los valores no nulos
     *
     * @return array<Model> lista de resultados
     */
    public function whereNotNull(string $field):array{
        
        $tabla = self::getTable(); // recupera el nombre de la tabla
        
        $consulta = "SELECT * FROM {$table} WHERE {$field} IS NOT NULL";
        
        // lanza la consulta y recupera los resultados
        $entities = DB::selectAll($consulta, get_called_class());
        
        // por si hubieran campos en JSON, los pasa a PHP
        foreach($entities as $entity)
            $entity->parseJsonFields();
            
        // retorna los resultados recuperados
        return $entities;
    }
    
    
    
    /**
     * Recupera entidades a partir de múltiples condiciones de filtrado. Búsqueda exacta.
     *
     * @param array $condiciones array asociativo campo => valor con las condiciones.
     * @param string $orden orden para los resultados.
     * @param string $sentido sentido ascendente o descendente.
     *
     * @param int $limit
     * @param int $offset
     * @return array lista de entidades con los filtros aplicados.
     */
    public static function whereExactMatch(
        array $condiciones = [],
        string $orden = 'id',
        string $sentido = 'ASC',
        int $limit = 0,
        int $offset = 0
    ):array{
            
        $tabla = self::getTable(); // recupera el nombre de la tabla
        
        $consulta="SELECT * FROM $tabla ";
        
        if(sizeof($condiciones)){
            $consulta .= "WHERE ";
            
            foreach($condiciones as $campo => $valor)
                $consulta .= " $campo='$valor' AND ";
                
                $consulta = substr($consulta, 0, strlen($consulta)-4);
        }
        
        $consulta .= "ORDER BY $orden $sentido";
        
        if($limit)
            $consulta .= " LIMIT $limit";
            
        if($offset)
            $consulta .= " OFFSET $offset";
        
        $entities = DB::selectAll($consulta, get_called_class());
        
        foreach($entities as $entity)
            $entity->parseJsonFields();
            
        return $entities;
    }
    
    
    
    /**
     * Guarda una entidad en la base de datos.
     * 
     * @param bool $validate permite indicar si queremos aplicar la validación de la entidad automáticamente o no
     * 
     * @return int el autonumérico asignado en la base de datos o 0 si la tabla no dispone de autonumérico.
     */
    public function save(
        bool $validate = true
    ):int{
               
        // Hay que validar (si el modelo tiene el método validate())
        if($validate && is_callable([$this, 'validate']))
            if($errors = $this->validate())
                throw new ValidationException(arrayToString($errors, false, false));  
        
        
        // recupera el nombre de la tabla
        $table = self::getTable(); 
        
        // crea la istancia del QueryBuilder para hacer el insert
        $qb = QueryBuilder::insert($table, DB::get());
         
        // prepara cada uno de los campos a insertar
        foreach(get_object_vars($this) as $propiedad=>$valor)
            $qb->field($propiedad, is_array($valor) | is_object($valor) ? json_encode($valor) : $valor);
            
        // ejecuta la consulta de insert
        $this->id = $qb->store(); // guarda el nuevo objeto
        
        // retorna el id del nuevo objeto
        return $this->id;
    }
    
    
    /**
     * Actualiza los datos de una entidad en la base de datos.
     * 
     * @param bool $validate permite indicar si queremos aplicar la validación de la entidad automáticamente o no
     * 
     * @return int el número de filas afectadas.
     */
    public function update(
        bool $validate = true
    ):int{
           
        // Hay que validar (si el modelo tiene el método validate())
        if($validate && is_callable([$this, 'validate']))
            if($errors = $this->validate())
                throw new ValidationException(arrayToString($errors, false, false));
        
        // recupera el nombre de la tabla
        $table = self::getTable(); 
        
        // crea la istancia del QueryBuilder para hacer el update
        $qb = QueryBuilder::update($table, DB::get());
        
        // desinstancia el updated_at para que se actualice automáticamente en la BDD, no le podemos enviar 'null'.
        unset($this->updated_at); 
        
        // prepara cada uno de los campos a actualizar
        foreach(get_object_vars($this) as $propiedad=>$valor)
            $qb->field($propiedad, is_array($valor) | is_object($valor) ? json_encode($valor) : $valor);
        
        $qb->where('id = ?', $this->id);
        
        // lanza la consulta y retorna el número de filas afectadas
        return $qb->edit();
    }
    
        
    /**
     * Elimina una entidad de la base de datos a partir de su identificador único.
     * 
     * @param int $id el identificador único de la entidad.
     * 
     * @return int el número de filas afectadas.
     */
    public static function delete(int $id):int{
        
        $tabla = self::getTable(); // recupera el nombre de la tabla
        
        $consulta="DELETE FROM $tabla WHERE id=$id";
        return DB::delete($consulta);
    }
    
    
    /**
     * Elimina una entidad de la base de datos.
     * 
     * @return int el número de filas afectadas.
     */
    public function deleteObject():int{
        return self::delete($this->id);
    }
    
    
    /**
     * Elimina los últimos registros de una tabla en la BDD. En caso
     * de no indicar el número de registros a borrar, los borra todos: PELIGROSO!.
     *
     * @param int|null $numero número de errores a borrar.
     * @param string $orderField orden a considerar.
     * @param string $order ascendente o descendente.
     *
     * @return int número de errores borrados.
     */
    public static function clear(
        ?int $numero        = null,
        string $orderField  = 'id',
        string $order       = 'DESC'
    ):int{
        
        $tabla = self::getTable(); // recupera el nombre de la tabla
        
        // prepara la consulta
        $consulta = "DELETE FROM $tabla";
        
        if($numero)
            $consulta .= " ORDER BY $orderField $order LIMIT $numero";
        
        // ejecuta la consulta
        return DB::delete($consulta);
    }
    
    
    /**
     * Realiza consultas de totales.
     * 
     * @param string $operacion operación deseada.
     * @param string $campo campo sobre el que realizar la operación.
     * 
     * @return mixed el resultado 
     */
    public static function total(
        string $operacion = 'COUNT',
        string $campo = '*'
    ){
        $tabla = self::getTable(); // recupera el nombre de la tabla
        
        return DB::total($tabla, $operacion, $campo);
    }
    
    
    /**
     * Realiza una consulta de totales con grupos.
     * 
     * Realiza una consulta de totales con grupos, pudiendo aplicar varios totales
     * a la vez y agrupando por múltiples campos. Tiene la limitación de que solamente
     * se pueden aplicar sobre una única tabla, no permite relaciones.
     * 
     * @param array $totales array asociativo en pares de campo => total a aplicar.
     * @param array $agruparPor array indexado con los nombres de los campos para el agrupado.
     * 
     * @return array con los resultados a modo de objetos stdClass
     */
    public static function groupBy(
        array $totales      = ['id' => 'COUNT'],
        array $agruparPor   = []
    ){
        $tabla = self::getTable(); // recupera el nombre de la tabla
        
        return DB::groupBy($tabla, $totales, $agruparPor);
    }
    
    
    /**
     * Sanea las propiedades de tipo string de un modelo
     * 
     * @param bool $entities convertir entidades HTML.
     * 
     * @return mixed el modelo con los strings saneados.
     */
    public function saneate(
        bool $entities = true
    ):mixed{
        
        foreach(get_object_vars($this) as $propiedad => $valor)
            if(gettype($valor) == 'string')
                $this->$propiedad = DB::escape($valor, $entities);
           
        return $this;
    }
    

    /**
     * Quita espacios en blanco al inicio y final de las propiedades de tipo string.
     * 
     * @return mixed el modelo con los strings sin espacios en blanco al inicio o final.
     */
    public function trim():mixed{
        
        foreach($this as $propiedad => $valor){
            if(gettype($valor) == 'string')
                $this->$propiedad = trim($valor);
        }
        
        return $this;
    }
    
    
    
    /**
     * Recupera entidades relacionadas en relaciones 1 a N.
     * EJEMPLO: $propietario->hasMany(string $entidad, string $foranea, string $local):array
     *
     * por ejemplo para recuperar préstamos de un socio sería:
     * $socio->hasMany('Prestamo', 'idsocio', 'id');
     *
     * Si la clave foranea respeta el nombre 'id' + entidad, no hace falta indicarla.
     * Si la clave local (primaria) se llama 'id', no hace falta indicarla.
     * el ejemplo anterior también funcionará como $socio->hasMany('Prestamo');
     *
     * @param string $related tipo de entidad (clase) relacionada.
     * @param string|null $foreignKey clave foránea.
     * @param string $localKey clave local.
     *
     * @return array lista de entidades relacionadas
     */
    public function hasMany(
        string $related, 
        ?string $foreignKey = null,
        string $localKey = 'id'
    ):array{
        
        $tabla = $related::$table ?? strtolower($related).'s';   // cálculo del nombre de la tabla
        
        $foreignKey = $foreignKey ?? 'id'.strtolower(get_called_class());  // cálculo foranea
        
        $consulta = "SELECT * FROM $tabla WHERE $foreignKey = ".$this->$localKey; // consulta
        $entities =  DB::selectAll($consulta, $related);
        
        foreach($entities as $entity)
            $entity->parseJsonFields();
            
        return $entities;
    }
    
    
    
    /**
     * Comprueba si una entidad tiene relacionadas entidades de otro
     * tipo en una relación 1 a N.
     *
     * @param string $related tipo de entidad (clase) relacionada.
     * @param string|null $foreignKey clave foránea.
     * @param string $localKey clave local.
     *
     * @return bool true si existen entidades relacionadas, false en caso contrario.
     */
    public function hasAny(
        string $related,
        ?string $foreignKey = null,
        string $localKey = 'id'
    ):bool{
        
        $table = $related::$table ?? strtolower($related).'s';   // cálculo del nombre de la tabla
        
        $foreignKey = $foreignKey ?? 'id'.strtolower(get_called_class());  // cálculo foranea
        
        $query = "SELECT COUNT(*) AS total
                     FROM $table 
                     WHERE $foreignKey = ".$this->$localKey; // consulta
        
        $result =  DB::select($query);
        
        return $result->total;
    }
    
    

    /**
     * Método que recupera objetos relacionados en relación 1 a N de forma inversa.
     * por ejemplo para recuperar el socio de un préstamo sería
     * $prestamo->belongsTo('Socio', 'idsocio', 'id');
     *
     * Si la clave foranea respeta el nombre 'id' + entidad, no hace falta indicarla.
     * Si la clave del propietario se llama 'id', no hace falta indicarla.
     *
     * El ejemplo anterior también funciona como $prestamo->belongsTo('Socio');
     *
     * @param string $related tipo de entidad (clase) relacionada.
     * @param string|null $foreignKey nombre de la clave foránea
     * @param string $ownerKey nombre de la clave primaria en la tabla del lado 1.
     *
     * @return object|null la entidad relacionada en el lado 1.
     */
    public function belongsTo(
        string $related,
        ?string $foreignKey = null,
        string $ownerKey = 'id'
    ):?object{
        
        $tabla = $related::$table ?? strtolower($related).'s';   // cálculo del nombre de la tabla
        
        $foreignKey = $foreignKey ?? 'id'.strtolower($related);  // cálculo  foranea
        
        $consulta="SELECT * FROM $tabla WHERE $ownerKey = ".($this->$foreignKey ?? 'NULL');
        $entity = DB::select($consulta, $related);
        
        if($entity)
            $entity->parseJsonFields();
        
        return $entity;
    }
    
    
    
    /**
     * Indica si una entidad que participa en una relación en el lado N está
     * relacionada con otra entidad en el lado 1.
     *
     * @param string $related tipo de entidad (clase) relacionada.
     * @param string|null $foreignKey nombre de la clave foránea
     * @param string $ownerKey nombre de la clave primaria en la tabla del lado 1.
     *
     * @return bool true si la entidad está vinculada a otra, false en caso contrario.
     */
    public function belongsToAny(
        string $related,
        ?string $foreignKey = null,
        string $ownerKey = 'id'
    ):bool{
            
        $table = $related::$table ?? strtolower($related).'s';   // cálculo del nombre de la tabla
        
        $foreignKey = $foreignKey ?? 'id'.strtolower($related);  // cálculo  foranea
        
        $query="SELECT COUNT(*) AS total
                   FROM $table 
                   WHERE $ownerKey = ".($this->$foreignKey ?? 'NULL');
        
        $result = DB::select($query);
        
        return $result->total;
    }
    
    
    
    /**
     * Recupera las entidades relacionadas en una relación N a N
     *
     * Este método calcula automáticamente:
     *
     * - El nombre de la tabla intermedia, mediante la unión de los nombres de las tablas
     *   correspondientes a las entidades implicadas, en lower snake case y ordenadas alfabéticamente.
     *   Por ejemplo, para las entidades Libro y Tema, buscará la tabla libros_temas.
     * - Los nombres de las tablas de las entidades de los extremos, siguiendo los mismos criterios
     *   que los otros métodos de esta clase.
     * - Las claves foráneas, haciendo id concatenado con el nombre de la entidad en minúsculas.
     * - Las claves primarias se llamarán por defecto id.
     *
     * Este comportamiento se puede cambiar mediante parámetros del método.
     *
     * @param string $related entidad relacionada
     * @param string|null $intermediateTable nombre de la tabla intermedia
     * @param string|null $foreign1 nombre de la clave foránea relacionada con la entidad actual
     * @param string|null $foreign2 nombre de la clave foránea relacionada con la entidad externa
     * @param string $owner1 nombre de la clave primaria de la entidad actual
     * @param string $owner2 nombre de la clave primaria de la entidad externa
     *
     * @return array lista de entidades externas relacionadas
     */
    public function belongsToMany(
        string $related,
        ?string $intermediateTable = NULL,
        ?string $foreign1 = NULL,
        ?string $foreign2 = NULL,
        string $owner1 = 'id',
        string $owner2 = 'id'
    ):array{
        // cálculo de los nombres de la tablas
        $tabla1 = self::getTable();
        $tabla2 = $related::$table ?? strtolower($related).'s';
        
        // cálculo del nombre de la tabla intermedia
        // es la unión de los nombres de las tablas ordenadas alfabéticamente y en
        // snake case.
        $tablas = [$tabla1, $tabla2];
        sort($tablas);
        $intermedia = $intermediateTable ?? $tablas[0]."_".$tablas[1];
        
        // cálculo de las foráneas
        $foreign1 = $foreign1 ?? 'id'.strtolower(get_called_class());
        $foreign2 = $foreign2 ?? 'id'.strtolower($related);
        
        // preparación de la consulta
        $consulta="SELECT $tabla2.* FROM $tabla2
                    INNER JOIN $intermedia ON $tabla2.$owner2 = $intermedia.$foreign2
                    INNER JOIN $tabla1 ON $intermedia.$foreign1 = $tabla1.$owner1
                WHERE $tabla1.$owner1 = ".$this->$owner1;
        
        // ejecución de la consulta
        $entities =  DB::selectAll($consulta, $related);
        
        foreach($entities as $entity)
            $entity->parseJsonFields();
            
        return $entities;
    }
    
    
    
    /**
     * Método validate() genérico que no valida nada.
     *
     * Las clases que hereden de Model deberían redefinir este método
     * validate() para validar cada uno de los campos de contienen mediante
     * las reglas adecuadas.
     *
     * @return array la lista de errores encontrados.
     */
    public function validate():array{
        return [];
    }
    
    
    
    /* --------------------------------------------------------------------------------------
     * MÉTODOS PARA EXPORTACIÓN DE DATOS
     * --------------------------------------------------------------------------------------  */
        
    /**
     * Convierte la entidad actual a JSON
     * 
     * Tiene dependencias de la librería JSON
     * 
     * @param bool $exceptions si debe lanzar excepciones ante un error (JsonException)
     * @param bool $pretty si debe añadir saltos de línea y tabuladores para que se vea bien
     * 
     * @return string cadena de texto con la entidad pasada a JSON
     */
    public function toJSON(
        bool $exceptions = true,
        bool $pretty = false 
    ):string{
        return JSON::encode($this);
    }
    
    
    /**
     * Convierte todas las entidades de este tipo desde la BDD a JSON
     * 
     * @param bool $exceptions
     * @param bool $pretty
     * @return string
     */
    public static function allToJSON(
        bool $exceptions = true,
        bool $pretty = false
    ):string{
        return JSON::encode(get_called_class()::all());
    }
    
    
    
    /**
     * Convierte todas las entidades de este tipo, que cumplan el filtro, desde la BDD a JSON
     
     * @param Filter $filter filtro a aplicar
     * @param bool $exceptions
     * @param bool $pretty
     * @return string
     */
    public static function filteredToJSON(
        Filter $filter,
        bool $exceptions = true,
        bool $pretty     = false
    ):string{
        return JSON::encode(get_called_class()::filter($filter));
    }
    
    
    
    /**
     * Convierte a XML la entidad actual
     *
     * Tiene dependencias con la librería XML
     *
     * @param string $root etiqueta para el elemento raíz
     * @param string|null $name etiqueta para el elemento actual
     * @param string $namespace espacio de nombres
     *
     * @return string una cadena de texto con la entidad pasada a XML
     */
    public function toXML(
        string $root      = 'root',
        ?string $name      = null,
        string $namespace = "https://fastlight.org"
    ):string{
        return XML::encode($this, $root, $name, $namespace);
    }
    
        
    
   /**
    * Convierte la entidad a CSV
    * 
    * Tiene dependencias con la librería CSV
    * 
    * @param string $fieldSeparator separador de campos
    * @param bool $columnHeaders si se desean cabeceras o no
    * @return string
    */
    public function toCSV(
        string $fieldSeparator   = ",",
        bool $columnHeaders = true
    ):string{
        return CSV::encode($this, $fieldSeparator, "\n", $columnHeaders);
    }
    
    
    
    /**
     * Convierte la entidad a cadena de texto
     * 
     * @return string
     */
    public function __toString():string{
        
        $texto = '';
        
        foreach($this as $propiedad => $valor){
            $texto .= is_array($valor) ? 
                "$propiedad: [ ".implode(', ',$valor)." ]" :
                "$propiedad: $valor, ";
        }
        return rtrim($texto, ', '); // quita la última coma
    }
}


