# Diccionario de indicadores

Todos los porcentajes se guardan en escala 0 a 1 y se muestran ×100 una sola vez. Si un denominador es 0 o falta un dato, el resultado es **N/D**.

## Bancos

| Indicador | Fórmula | Unidad | Notas |
|---|---|---|---|
| Solicitudes, aprobadas, condicionadas, operados, aprobados sin operar | Suma de *Cifras* por concepto | Solicitudes / créditos | “Aprobados sin operar” es un concepto de origen: no se calcula como aprobadas − operados |
| Tasa de aprobación | Aprobadas ÷ Solicitudes | % | Confirmado: las aprobadas son parte de las solicitudes del mes |
| Tasa de condicionamiento | Condicionadas ÷ Solicitudes | % | |
| Tasa de operación | Operados ÷ Solicitudes | % | |
| Conversión aprobados → operados | Operados ÷ Aprobadas | % | Puede superar 100% si se operan aprobaciones de meses anteriores; se avisa |

Dimensiones: año, mes, banco, marca, bróker, concepto. El filtro Concepto aplica a la tabla de detalle; los KPI y las tasas siempre usan todos los conceptos.

## Créditos por carrocería

| Indicador | Cálculo | Unidad | Notas |
|---|---|---|---|
| Enganche promedio % | Valor del archivo | % | Sin ponderador: al agrupar se muestra el rango mínimo–máximo y el número de registros, nunca un promedio de promedios |
| Enganche promedio $ | Valor del archivo | MXN | Igual |
| Mensualidad promedio $ | Valor del archivo | MXN | Igual |
| Plazo promedio | Valor del archivo | Meses | Igual |
| Plan más cotizado | Cuántas combinaciones lo tienen como más cotizado | Combinaciones | No es el número de cotizaciones |

Dimensiones: año, mes, banco, marca, bróker, carrocería, plan más cotizado.

## Seguros

| Indicador | Fórmula | Unidad | Notas |
|---|---|---|---|
| Pólizas colocadas | Suma | Pólizas | Se puede sumar entre meses y aseguradoras |
| % Ventas mes | Pólizas ÷ total de pólizas de bróker + marca + plan del mes | % | Se muestra el valor del archivo y el calculado; las diferencias se reportan |
| Acumulado de ventas | Valor del archivo, acumulado del año | Pólizas | Nunca se suma entre meses: se usa el último mes de la selección |
| % Ventas acumulado | Acumulado ÷ total acumulado de bróker + marca + plan | % | Se valida igual que % Ventas mes |
| Participación (gráficas) | Pólizas del grupo ÷ pólizas de la selección actual | % | Depende de los filtros activos |

Validación adicional: si el acumulado del año de una combinación baja respecto al mes anterior, se reporta como advertencia.

## BH&BB (Back to Home y Back to Brand)

| Indicador | Fórmula | Unidad | Notas |
|---|---|---|---|
| Siniestros del mes | Suma | Siniestros | Siempre separado del monto |
| Monto | Suma | MXN | |
| % siniestros atendidos | Siniestros de la aseguradora ÷ total de siniestros de mes + programa + marca + bróker | % | Es participación, no una tasa de resolución ni de cierre |

Dimensiones: año, mes, bróker, marca, aseguradora, programa.

## Panel general

Cada tarjeta muestra los indicadores de su módulo con su propia unidad y periodo. No existe un “total general” que mezcle solicitudes, pólizas, siniestros o montos.
