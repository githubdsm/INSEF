<?php

declare(strict_types=1);

/**
 * Estructura esperada del Excel.
 *
 * - "names": nombres aceptados para la pestaña.
 * - "header": encabezado esperado; "aliases": otras escrituras aceptadas.
 *   La comparación ignora mayúsculas, acentos y espacios, así que "Bróker", "BROKER"
 *   y "Broker " ya coinciden sin declararlos. Si en el Excel real cambia un encabezado,
 *   agregue la nueva escritura en "aliases" (no hace falta tocar el código ni el Excel).
 * - "type": year | month | code | text | number | integer | money | percent
 * - "dimension": true si la fila no puede ubicarse sin ese dato (se excluye y se reporta).
 * - "key": clave de negocio para detectar duplicados (se reportan, nunca se borran).
 */
return [
    'sheets' => [
        'bancos' => [
            'label' => 'Bancos',
            'names' => ['Bancos'],
            'columns' => [
                ['field' => 'anio', 'header' => 'Año', 'aliases' => ['Anio', 'Ano'], 'type' => 'year', 'dimension' => true],
                ['field' => 'mes', 'header' => 'Mes', 'type' => 'month', 'dimension' => true],
                ['field' => 'banco', 'header' => 'Banco', 'type' => 'code', 'dimension' => true],
                ['field' => 'marca', 'header' => 'Marca', 'type' => 'code', 'dimension' => true],
                ['field' => 'broker', 'header' => 'Broker', 'type' => 'code', 'dimension' => true],
                ['field' => 'concepto', 'header' => 'Concepto', 'type' => 'text', 'dimension' => true],
                ['field' => 'cifras', 'header' => 'Cifras', 'type' => 'number', 'nonNegative' => true],
            ],
            'key' => ['anio', 'mes', 'banco', 'marca', 'broker', 'concepto'],
        ],
        'creditos' => [
            'label' => 'Créditos por carrocería',
            'names' => ['Créditos por carrocería', 'Creditos por carroceria', 'Créditos'],
            'columns' => [
                ['field' => 'anio', 'header' => 'Año', 'aliases' => ['Anio', 'Ano'], 'type' => 'year', 'dimension' => true],
                ['field' => 'mes', 'header' => 'Mes', 'type' => 'month', 'dimension' => true],
                ['field' => 'banco', 'header' => 'Banco', 'type' => 'code', 'dimension' => true],
                ['field' => 'marca', 'header' => 'Marca', 'type' => 'code', 'dimension' => true],
                ['field' => 'broker', 'header' => 'Broker', 'type' => 'code', 'dimension' => true],
                ['field' => 'carroceria', 'header' => 'Carrocería', 'type' => 'code', 'dimension' => true],
                ['field' => 'engPct', 'header' => 'Enganche Promedio %', 'type' => 'percent', 'nonNegative' => true],
                ['field' => 'engMonto', 'header' => 'Enganche Promedio $', 'type' => 'money', 'nonNegative' => true],
                ['field' => 'mensualidad', 'header' => 'Mensualidad Promedio $', 'type' => 'money', 'nonNegative' => true],
                ['field' => 'plazoMeses', 'header' => 'Plazo Promedio', 'type' => 'number', 'nonNegative' => true],
                ['field' => 'plan', 'header' => 'Plan más cotizado', 'aliases' => ['Plan mas cotizado'], 'type' => 'text'],
            ],
            'key' => ['anio', 'mes', 'banco', 'marca', 'broker', 'carroceria'],
        ],
        'seguros' => [
            'label' => 'Seguros',
            'names' => ['Seguros'],
            'columns' => [
                ['field' => 'anio', 'header' => 'Año', 'aliases' => ['Anio', 'Ano'], 'type' => 'year', 'dimension' => true],
                ['field' => 'mes', 'header' => 'Mes', 'type' => 'month', 'dimension' => true],
                ['field' => 'broker', 'header' => 'Broker', 'type' => 'code', 'dimension' => true],
                ['field' => 'marca', 'header' => 'Marca', 'type' => 'code', 'dimension' => true],
                ['field' => 'aseguradora', 'header' => 'Aseguradora', 'type' => 'code', 'dimension' => true],
                ['field' => 'plan', 'header' => 'Plan', 'type' => 'text', 'dimension' => true],
                ['field' => 'polizas', 'header' => 'Pólizas Colocadas', 'aliases' => ['Polizas Colocadas'], 'type' => 'integer', 'nonNegative' => true],
                ['field' => 'pctMes', 'header' => '% Ventas mes', 'type' => 'percent', 'nonNegative' => true],
                ['field' => 'acumAnual', 'header' => 'Acumulado de Ventas', 'type' => 'number', 'nonNegative' => true],
                ['field' => 'pctAcum', 'header' => '% Ventas Acumulado', 'type' => 'percent', 'nonNegative' => true],
            ],
            'key' => ['anio', 'mes', 'broker', 'marca', 'aseguradora', 'plan'],
        ],
        'bhbb' => [
            'label' => 'BH&BB',
            'names' => ['BH&BB', 'BHBB', 'BH & BB'],
            'columns' => [
                ['field' => 'anio', 'header' => 'Año', 'aliases' => ['Anio', 'Ano'], 'type' => 'year', 'dimension' => true],
                ['field' => 'mes', 'header' => 'Mes', 'type' => 'month', 'dimension' => true],
                ['field' => 'broker', 'header' => 'Broker', 'type' => 'code', 'dimension' => true],
                ['field' => 'marca', 'header' => 'Marca', 'type' => 'code', 'dimension' => true],
                ['field' => 'aseguradora', 'header' => 'Aseguradora', 'type' => 'code', 'dimension' => true],
                ['field' => 'programa', 'header' => 'Programa', 'type' => 'code', 'dimension' => true],
                ['field' => 'siniestros', 'header' => 'Siniestros del mes', 'type' => 'integer', 'nonNegative' => true],
                ['field' => 'monto', 'header' => 'monto$', 'aliases' => ['Monto', 'Monto $', 'Monto MXN'], 'type' => 'money', 'nonNegative' => true],
                ['field' => 'pctAtendidos', 'header' => '% siniestros atendidos', 'type' => 'percent', 'nonNegative' => true],
            ],
            'key' => ['anio', 'mes', 'broker', 'marca', 'aseguradora', 'programa'],
        ],
    ],

    // Reglas de conciliación de porcentajes (definiciones confirmadas por el negocio).
    'shares' => [
        ['sheet' => 'seguros', 'field' => 'pctMes', 'value' => 'polizas', 'group' => ['anio', 'mes', 'broker', 'marca', 'plan'],
            'label' => '% Ventas mes = pólizas ÷ total de bróker + marca + plan del mes'],
        ['sheet' => 'seguros', 'field' => 'pctAcum', 'value' => 'acumAnual', 'group' => ['anio', 'mes', 'broker', 'marca', 'plan'],
            'label' => '% Ventas Acumulado = acumulado ÷ total acumulado de bróker + marca + plan'],
        ['sheet' => 'bhbb', 'field' => 'pctAtendidos', 'value' => 'siniestros', 'group' => ['anio', 'mes', 'programa', 'marca', 'broker'],
            'label' => '% siniestros atendidos = siniestros ÷ total de mes + programa + marca + bróker'],
    ],
    'shareTolerance' => 0.005,

    // El acumulado del año no debería bajar de un mes a otro (advertencia aprobada).
    'cumulative' => [
        ['sheet' => 'seguros', 'field' => 'acumAnual', 'series' => ['anio', 'broker', 'marca', 'plan', 'aseguradora']],
    ],

    'limits' => [
        'maxRowsPerSheet' => 200000,
        'maxRowsPerIssue' => 50,
    ],
];
