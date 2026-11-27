<?php

/**
 * Indica que falta el cuerpo JSON de una petición o que su sintaxis es inválida.
 *
 * Al heredar de ApiException se traduce en HTTP 400. Si PHP detecta un error
 * al decodificar el cuerpo, su JsonException nativa queda como causa.
 */
class JsonRequestException extends ApiException{}
