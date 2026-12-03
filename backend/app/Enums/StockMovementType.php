<?php

namespace App\Enums;

/**
 * Los únicos tipos de movimiento que existen.
 *
 * Un "enum" es una lista cerrada de valores. En vez de escribir el texto
 * 'entrada' por todos lados (y arriesgarte a escribir 'entrda'), usas
 * StockMovementType::Entrada y PHP te avisa si te equivocas.
 */
enum StockMovementType: string
{
    case Entrada = 'entrada'; // llegan piezas: el stock SUBE
    case Salida = 'salida';   // se van piezas: el stock BAJA
    case Ajuste = 'ajuste';   // conteo físico: el stock queda en el número que digas
}
