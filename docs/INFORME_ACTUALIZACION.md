# Actualización: pestaña Detalle y correcciones (05/12/2026)

Versión anterior respaldada en GitHub con la etiqueta **`respaldo-antes-detalle`**.

## Cambios
- **Liquidación diaria › Detalle (nuevo):** filtros por fechas, responsable (lista) y cliente (con sugerencias). Los resultados aparecen solo al presionar Buscar y se ocultan al cambiar un filtro. Muestra un resumen único: 5 tarjetas, pagos y ajustes, FISE por tipo (clientes y chofer por separado) y ventas por producto con precio promedio ponderado.
- **Cuenta unificada:** usa la misma regla que Créditos y cobranzas (mismo CONOCIDO COMO = una cuenta). Busca por nombre, conocido como, alias o código, sin coincidencias aproximadas, y no modifica clientes ni ventas.
- **Eliminar liquidaciones:** cada liquidación recibe un id único. Las antiguas sin id reciben uno con el mismo formato que ya usaba Bonificaciones, así el avance archivado sigue coincidiendo. Al eliminar se borra solo la seleccionada.
- **FISE histórico:** se reconocen los registros con cantidades por tipo y los antiguos que solo tienen el importe, sin sumar ambos.
- **Validación:** no se guarda una venta con balones sin código válido. Los mensajes indican la fila y el dato que falta.
- **Cambio de mes:** antes de limpiar, las liquidaciones se guardan en un archivo histórico del servidor (tabla `glp_liquidation_archive`). Si eso falla, no se borra nada. Detalle consulta también los meses cerrados. Respaldo incluye y restaura ese archivo.
- **Seguridad de datos:** si el navegador no tiene espacio para cargar todo, avisa y no envía cambios de esa sección, para no reemplazar lo guardado en el servidor.

## Errores encontrados y corregidos
1. Al eliminar una liquidación antigua sin id se borraban **todas** las que no tenían id.
2. Historial, CSV y detalle ignoraban los registros antiguos con `liqDate` o `qty`.
3. Liquidación perdía el FISE de registros antiguos que solo guardaban el importe. Resumen perdía el FISE general antiguo.
4. Resumen y Prevención calculaban mal los balones pendientes de registros antiguos con `qty`.
5. Bonificaciones no recibía el aviso de actualización del panel (`refresh-bonification` y `refresh-bonificacion`).
6. Liquidación no actualizaba el Historial cuando cambiaban las liquidaciones desde otra pantalla o computadora.
7. Una fila con balones y sin código se descartaba sin avisar al guardar.

## Pruebas automáticas ejecutadas (navegador real, servidor de prueba)
- ✅ Registros antiguos reciben id único y estable
- ✅ Ids antiguos con el mismo formato que usa Bonificaciones
- ✅ Al entrar a Detalle no aparecen tablas ni resultados
- ✅ Responsables en lista desplegable con todos los registrados
- ✅ 1. Resumen general (todos): tarjetas (venta, balones, precio, FISE, efectivo)
- ✅ 1. Resumen general (todos): pagos y ajustes
- ✅ 1. Resumen general (todos): FISE por tipo (20 / 43 / 63, clientes y chofer separados)
- ✅ 1. Resumen general (todos): ventas por producto y precio promedio ponderado
- ✅ 2. Solo responsable CARLOS RUIZ: tarjetas (venta, balones, precio, FISE, efectivo)
- ✅ 2. Solo responsable CARLOS RUIZ: pagos y ajustes
- ✅ 2. Solo responsable CARLOS RUIZ: FISE por tipo (20 / 43 / 63, clientes y chofer separados)
- ✅ 2. Solo responsable CARLOS RUIZ: ventas por producto y precio promedio ponderado
- ✅ 3. Responsable sin movimientos muestra mensaje claro
- ✅ 4. "Fanny Cuba" da una sola sugerencia de cuenta unificada
- ✅ 5. Mayúsculas y espacios normalizados
- ✅ 6. Búsqueda por código vinculado (102)
- ✅ 7. Búsqueda por nombre registrado de un código vinculado
- ✅ 8. "Jo" sugiere los clientes que coinciden
- ✅ 9. Búsqueda por conocido como (La Jose)
- ✅ 10. Cuenta unificada FANNY CUBA (101+102+103): tarjetas (venta, balones, precio, FISE, efectivo)
- ✅ 10. Cuenta unificada FANNY CUBA (101+102+103): pagos y ajustes
- ✅ 10. Cuenta unificada FANNY CUBA (101+102+103): FISE por tipo (20 / 43 / 63, clientes y chofer separados)
- ✅ 10. Cuenta unificada FANNY CUBA (101+102+103): ventas por producto y precio promedio ponderado
- ✅ 10b. Encabezado muestra los códigos vinculados
- ✅ 10c. La cuenta suma exactamente las ventas de los códigos 101 + 102 + 103
- ✅ 11. Responsable JUAN PEREZ + cuenta FANNY CUBA: tarjetas (venta, balones, precio, FISE, efectivo)
- ✅ 11. Responsable JUAN PEREZ + cuenta FANNY CUBA: pagos y ajustes
- ✅ 11. Responsable JUAN PEREZ + cuenta FANNY CUBA: FISE por tipo (20 / 43 / 63, clientes y chofer separados)
- ✅ 11. Responsable JUAN PEREZ + cuenta FANNY CUBA: ventas por producto y precio promedio ponderado
- ✅ 12. Cliente sin alias (Jorge Bodega) por nombre: tarjetas (venta, balones, precio, FISE, efectivo)
- ✅ 12. Cliente sin alias (Jorge Bodega) por nombre: pagos y ajustes
- ✅ 12. Cliente sin alias (Jorge Bodega) por nombre: FISE por tipo (20 / 43 / 63, clientes y chofer separados)
- ✅ 12. Cliente sin alias (Jorge Bodega) por nombre: ventas por producto y precio promedio ponderado
- ✅ 13. Rango de fechas 01/12 – 05/12 (incluye registros antiguos y FISE sin tipo): tarjetas (venta, balones, precio, FISE, efectivo)
- ✅ 13. Rango de fechas 01/12 – 05/12 (incluye registros antiguos y FISE sin tipo): pagos y ajustes
- ✅ 13. Rango de fechas 01/12 – 05/12 (incluye registros antiguos y FISE sin tipo): FISE por tipo (20 / 43 / 63, clientes y chofer separados)
- ✅ 13. Rango de fechas 01/12 – 05/12 (incluye registros antiguos y FISE sin tipo): ventas por producto y precio promedio ponderado
- ✅ 14. Rango de fechas 10/11 – 20/11: tarjetas (venta, balones, precio, FISE, efectivo)
- ✅ 14. Rango de fechas 10/11 – 20/11: pagos y ajustes
- ✅ 14. Rango de fechas 10/11 – 20/11: FISE por tipo (20 / 43 / 63, clientes y chofer separados)
- ✅ 14. Rango de fechas 10/11 – 20/11: ventas por producto y precio promedio ponderado
- ✅ 15. Al cambiar un filtro se ocultan los resultados anteriores
- ✅ 16. Rango inválido muestra mensaje
- ✅ 17. Limpiar reinicia filtros y oculta resultados
- ✅ 18. Eliminar una liquidación antigua no borra la otra parecida
- ✅ 18b. El servidor guardó la eliminación (una sola)
- ✅ 19. No guarda venta con balones sin código de cliente
- ✅ 20. No guarda venta con código inexistente
- ✅ 21. Pide el producto si falta
- ✅ 22. Venta válida se guarda con id único
- ✅ 23. Cambio de mes: liquidaciones archivadas en el servidor sin duplicar
- ✅ 24. Cambio de mes: se limpian las liquidaciones del periodo
- ✅ 25. Cambio de mes: se conservan clientes y responsables
- ✅ 26. Cambio de mes: saldo pendiente de créditos se conserva
- ✅ 27. Cambio de mes: saldo de balones se conserva
- ✅ 28. Repetir el cambio de mes no duplica saldos
- ✅ 29. Detalle consulta meses ya cerrados (archivo histórico): tarjetas (venta, balones, precio, FISE, efectivo)
- ✅ 29. Detalle consulta meses ya cerrados (archivo histórico): pagos y ajustes
- ✅ 29. Detalle consulta meses ya cerrados (archivo histórico): FISE por tipo (20 / 43 / 63, clientes y chofer separados)
- ✅ 29. Detalle consulta meses ya cerrados (archivo histórico): ventas por producto y precio promedio ponderado
- ✅ 30. Respaldo incluye datos y archivo histórico
- ✅ 31. Restaurar devuelve los clientes y el archivo histórico
- ✅ 32. Sin errores en la consola en los 9 módulos- ✅ Bonificación calcula lo mismo antes y después de asignar ids a registros antiguos
- ✅ 3 000 liquidaciones: Detalle 20–45 ms, Resumen ~40 ms, Historial ~330 ms
- ✅ 6 000 liquidaciones (más de lo que cabe en el navegador): avisa y el servidor conserva todo

## No comprobado
- Las pruebas usaron un servidor que imita las rutas de Laravel. El código PHP nuevo (archivo histórico) solo se revisó en sintaxis; se comprueba en el próximo despliegue en Render.
- Sin datos reales del sistema; se usaron datos simulados con la estructura actual y la de versiones anteriores que el propio código reconoce.
- Límite del navegador: unas 3 500–4 000 liquidaciones por mes caben en el almacenamiento local. Con el cierre de mes eso no es un problema normalmente.
