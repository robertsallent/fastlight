<?php

/** XMLException 
 *
 * Indica un fallo al leer, validar o generar XML.
 *
 * En una respuesta HTTP se clasifica como un error de entrada de tipo 400
 * por pertenecer a la familia ApiException.
 *
 * Última revisión: 23/03/2025
 * 
 * @author Robert Sallent <robertsallent@gmail.com>
 */

class XMLException extends ApiException{}
