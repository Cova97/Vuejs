<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Entrada = 'entrada';
    case Salida = 'salida';
    // En un ajuste, la cantidad es el stock contado, no la diferencia.
    case Ajuste = 'ajuste';
}
