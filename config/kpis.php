<?php

declare(strict_types=1);

/**
 * Conceptos de la pestaña Bancos que tienen fórmula. Un concepto nuevo en el Excel
 * se muestra con su total, se reporta como "concepto nuevo" y no entra en ninguna tasa.
 * La comparación ignora mayúsculas y acentos.
 * El diccionario completo de indicadores está en docs/indicadores.md.
 */
return [
    'bancosConceptos' => [
        'solicitudes' => 'Cantidad de Solicitudes de credito',
        'aprobadas' => 'Solicitudes Aprobadas',
        'condicionadas' => 'Solicitudes Condicionadas',
        'operados' => 'Creditos Operados',
        'aprobadosSinOperar' => 'Creditos Aprobados sin Operar',
    ],
];
