<?php

/*
|--------------------------------------------------------------------------
| Pest
|--------------------------------------------------------------------------
| Les tests Feature et Unit s'exécutent sur l'application Laravel complète.
| Chaque fichier déclare lui-même uses(RefreshDatabase::class) si besoin.
*/

pest()->extend(Tests\TestCase::class)->in('Feature', 'Unit');
