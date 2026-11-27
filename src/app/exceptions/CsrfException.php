<?php

/**CsrfException 
 *
 * Para distinguir las excepciones de token CSRF
 *
  * Última revisión: 23/03/2025
 * 
 * @author Robert Sallent <robertsallent@gmail.com>
 * @since v0.7.3
 */

/** Indica que falta el token CSRF o que el token recibido es inválido. */
class CsrfException extends FastLightException{}

