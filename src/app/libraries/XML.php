<?php

/**
 * Herramientas para convertir registros PHP a XML, recuperarlos y validar documentos.
 *
 * @author Robert Sallent <robertsallent@gmail.com>
 */
class XML{

    /**
     * Namespace que identifica los atributos de tipos usados en la conversión XML.
     *
     * @var string
     */
    private const TYPE_NAMESPACE = 'https://fastlight.org/xml/types';

    /**
     * Valida un documento XML con un fichero XSD de confianza.
     *
     * @param string $xml
     * @param string $schema
     * @return bool
     * @throws XMLException si el documento no se puede cargar o la ruta XSD está vacía.
     */
    public static function validateWithSchema(string $xml, string $schema):bool{
        $document = self::loadDocument($xml, false);

        if(trim($schema) === '')
            throw new XMLException('Indica el fichero de esquema XML.');

        try{
            return @$document->schemaValidate($schema);
        }catch(ValueError $error){
            throw new XMLException('No se pudo cargar el esquema XML.', 0, $error);
        }
    }


    /**
     * Convierte un objeto, un registro asociativo o una lista de registros a XML.
     * Los campos se representan como elementos y las listas anidadas usan elementos item.
     * Los valores nulos se representan como elementos vacíos.
     *
     * @param array|object $data
     * @param string $root
     * @param string|null $name
     * @param string $namespace
     * @return string
     * @throws XMLException si los datos no se pueden representar como XML.
     */
    public static function encode(
        array|object $data = [],
        string $root = 'root',
        ?string $name = null,
        string $namespace = 'https://fastlight.org'
    ):string{
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->formatOutput = true;
        $records = is_array($data) && !array_filter(array_keys($data), 'is_string') ? $data : [$data];

        try{
            $rootNode = $document->createElementNS($namespace !== '' ? $namespace : null, $root);
            $document->appendChild($rootNode);

            foreach($records as $record){
                if(!is_object($record) && !is_array($record))
                    throw new XMLException('Cada registro XML debe ser un objeto o un array.');

                // Usamos el nombre corto de la clase para que el namespace PHP no forme parte de la etiqueta.
                $elementName = $name ?? 'item';
                if($name === null && is_object($record)){
                    $class = new ReflectionClass($record);
                    if(!$class->isAnonymous())
                        $elementName = strtolower($class->getShortName());
                }

                self::appendValue($rootNode, $elementName, $record, 0);
            }

            $xml = $document->saveXML();
            if($xml === false)
                throw new XMLException('No se pudo generar el documento XML.');

            return $xml;
        }catch(DOMException | ValueError $error){
            throw new XMLException('No se pudo generar el documento XML. Revisa los nombres de los elementos.', 0, $error);
        }
    }


    /**
     * Recupera un objeto por cada elemento hijo de la raíz.
     * Los nodos anidados se devuelven como arrays asociativos y las etiquetas repetidas como listas.
     * Los valores de texto se mantienen como cadenas.
     *
     * @param string $origin
     * @param string $class
     * @param bool $file true para cargar un fichero, false para leer una cadena XML.
     * @return array
     * @throws XMLException si el documento no es válido o no se puede mapear a la clase.
     */
    public static function decode(string $origin, string $class = 'stdClass', bool $file = true):array{
        $document = self::loadDocument($origin, $file);
        if($document->documentElement->childElementCount === 0)
            return [];

        try{
            $reflection = new ReflectionClass($class);
            $dynamic = is_a($class, stdClass::class, true) || $reflection->hasMethod('__set');
            for($parent = $reflection; !$dynamic && $parent; $parent = $parent->getParentClass())
                $dynamic = (bool) $parent->getAttributes(AllowDynamicProperties::class);

            $records = [];
            foreach($document->documentElement->childNodes as $element){
                if(!$element instanceof DOMElement)
                    continue;

                $record = $reflection->newInstance();
                foreach(self::readFields($element) as $field => $value){
                    if($reflection->hasProperty($field) && $reflection->getProperty($field)->isStatic())
                        throw new XMLException("El campo '{$field}' corresponde a una propiedad estática de {$class}.");

                    if(!$dynamic && !property_exists($record, $field))
                        throw new XMLException("El campo '{$field}' no está declarado en {$class}.");

                    $record->$field = $value;
                }

                $records[] = $record;
            }

            return $records;
        }catch(ReflectionException | Error $error){
            throw new XMLException("No se pudieron convertir los registros XML a {$class}.", 0, $error);
        }
    }


    /**
     * Lee y valida un documento XML a partir de un fichero o una cadena.
     *
     * @param string $origin Ruta al fichero o contenido XML.
     * @param bool $file Indica si origin es una ruta.
     * @return DOMDocument
     * @throws XMLException Si el origen no contiene un documento XML válido.
     */
    private static function loadDocument(string $origin, bool $file):DOMDocument{
        $document = new DOMDocument();
        try{
            $loaded = trim($origin) !== '' && ($file
                ? @$document->load($origin, LIBXML_NONET)
                : @$document->loadXML($origin, LIBXML_NONET));
        }catch(ValueError $error){
            throw new XMLException('No se pudo leer el documento XML.', 0, $error);
        }

        if(!$loaded || !$document->documentElement)
            throw new XMLException('No se pudo leer el documento XML.');

        return $document;
    }


    /**
     * Añade un valor o una colección al documento XML de forma recursiva.
     *
     * @param DOMElement $parent Elemento al que se añade el hijo.
     * @param string $name Nombre del elemento hijo.
     * @param mixed $value Valor que se va a convertir.
     * @param int $depth Profundidad actual de anidación.
     * @return void
     * @throws XMLException Si se supera la profundidad de anidación admitida.
     */
    private static function appendValue(DOMElement $parent, string $name, mixed $value, int $depth):void{
        if($depth >= 128)
            throw new XMLException('El XML supera la profundidad de anidación admitida. Comprueba si hay referencias circulares.');

        $document = $parent->ownerDocument;
        $element = $document->createElementNS($parent->namespaceURI, $name);
        $parent->appendChild($element);

        // El atributo distingue una lista de un objeto con un campo llamado item.
        if(is_array($value) && array_is_list($value))
            $element->setAttributeNS(self::TYPE_NAMESPACE, 'fl:list', 'true');

        if(is_object($value))
            $value = get_object_vars($value);

        if(is_array($value)){
            foreach($value as $key => $child)
                self::appendValue($element, is_int($key) ? 'item' : $key, $child, $depth + 1);
        }elseif($value !== null){
            if(!is_scalar($value))
                throw new XMLException("No se puede convertir el campo '{$name}' a texto XML.");

            // Un nodo de texto escapa caracteres como & y < sin interpretar entidades de entrada.
            $text = (string) $value;
            if(preg_match('/\A[\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]*\z/u', $text) !== 1)
                throw new XMLException("El campo '{$name}' contiene caracteres incompatibles con XML 1.0.");

            $element->appendChild($document->createTextNode($text));
        }
    }


    /**
     * Agrupa los elementos hijos por nombre y conserva los campos repetidos.
     *
     * @param DOMElement $element Elemento que contiene los campos.
     * @return array
     */
    private static function readFields(DOMElement $element):array{
        $fields = [];
        foreach($element->childNodes as $child){
            if(!$child instanceof DOMElement)
                continue;

            $fields[$child->nodeName][] = self::readValue($child);
        }

        // Agrupar antes de aplanar evita confundir una lista repetida con un valor que ya era un array.
        return array_map(static fn(array $values) => count($values) === 1 ? $values[0] : $values, $fields);
    }


    /**
     * Convierte un elemento XML en texto, un mapa de campos o una lista.
     *
     * @param DOMElement $element Elemento que se va a convertir.
     * @return string|array
     */
    private static function readValue(DOMElement $element):string|array{
        if($element->getAttributeNS(self::TYPE_NAMESPACE, 'list') === 'true'){
            $items = [];
            foreach($element->childNodes as $child)
                if($child instanceof DOMElement)
                    $items[] = self::readValue($child);

            return $items;
        }

        return $element->childElementCount === 0 ? $element->textContent : self::readFields($element);
    }
}
