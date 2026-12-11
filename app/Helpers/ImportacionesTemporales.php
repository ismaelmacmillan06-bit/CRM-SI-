<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;

/**
 * Vistas previas de las cargas masivas (alumnos y docentes). Se guardan en el disco
 * local mientras el usuario confirma; traen usuarios y contraseñas MEE, así que las
 * que nadie confirmó se borran solas pasado un día. Se limpia en cada carga nueva para
 * no depender de una tarea programada en el servidor.
 */
class ImportacionesTemporales
{
    public const CARPETA = 'importaciones';

    public const VIGENCIA_SEGUNDOS = 86400;

    public static function limpiarVencidas(): int
    {
        $disco = Storage::disk('local');
        $limite = time() - self::VIGENCIA_SEGUNDOS;
        $borradas = 0;

        foreach ($disco->files(self::CARPETA) as $archivo) {
            try {
                if ($disco->lastModified($archivo) < $limite && $disco->delete($archivo)) {
                    $borradas++;
                }
            } catch (\Throwable $e) {
                // Otro usuario pudo confirmarla y borrarla al mismo tiempo: no es un error
            }
        }

        return $borradas;
    }
}
