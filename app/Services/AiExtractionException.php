<?php

namespace App\Services;

/** Échec de l'analyse IA d'un CV : l'appelant bascule sur l'analyse par mots-clés. */
class AiExtractionException extends \RuntimeException
{
}
