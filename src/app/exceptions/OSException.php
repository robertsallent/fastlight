<?php

/**OSException 
 *
 * Para distinguir las excepciones producidas por el Sistema Operativo.
 * Útiles para cuando se hace una llamada a sistema y la operación falla
 * 
 *
  * Última revisión: 25/03/2026
 * 
 * @author Robert Sallent <robert@fastlight.org>
 * @since v0.7.3
 */

/** Indica que ha fallado una operación del sistema o un proceso externo. */
class OSException extends FastLightException{}

