# Guía de uso

En la pestaña de configuración del plugin, **Administrar conexiones de Azure DevOps**
permite crear y editar conexiones por entidad. Seleccione Entra ID y proporcione los GUID
del inquilino y de la aplicación y su secreto; PAT es una alternativa explícita. Se requiere
el permiso nativo de actualizar la configuración y la reautenticación de GLPI.

Las credenciales se cifran con la clave de GLPI y no se muestran al editar. Dejar la
credencial vacía conserva el valor solo si no cambia la identidad de la conexión. Guarde
antes de probarla y actívela para habilitar la consulta del proyecto. La prueba no crea
Work Items ni demuestra permisos de escritura. Use HTTPS para credenciales reales;
el laboratorio HTTP sirve para datos sintéticos.

El botón **Importar desde Azure DevOps** ya permite consultar los tipos, campos y estados
reales del proyecto. Requiere el permiso **Administrar catálogos del proveedor** del perfil.
Si falta User Story, el plugin informa y no sustituye el tipo automáticamente. Las
transferencias aprobadas de datos de tickets permanecen desactivadas de forma predeterminada.

La configuración general permite guardar tiempos de conexión/solicitud y el límite de
respuesta mediante controles nativos alineados. Ya se pueden crear historias y Tasks
desde la pestaña **DevOps Bridge** del ticket en el entorno de pruebas.

1. El administrador debe activar **Permitir transferencias aprobadas de datos de tickets**
   e importar los metadatos del proyecto. Los técnicos necesitan permisos de visualización
   y creación del plugin, además de lectura y actualización sobre el ticket.
2. Abra la pestaña del ticket, seleccione una conexión de la misma entidad y ábrala.
3. Redacte el título y la información autorizada. Agregue, edite o quite Tasks.
4. Pulse **Vista previa** y revise todos los campos. No se copian automáticamente los
   datos del ticket ni sus adjuntos. El contenido y los criterios los redacta el técnico.
5. Marque la aprobación de transferencia y guarde la operación. Todavía no se crea nada
   en Azure DevOps en este paso.
6. Pulse **Procesar siguiente elemento** para la historia y para cada Task. La relación
   padre se verifica mediante la API, antes de permitir el siguiente elemento.
7. Si aparece un resultado incierto, use **Reconciliar resultado incierto**. No repita
   manualmente la creación en Azure: una respuesta perdida puede haber creado el elemento.

Las plantillas, la vinculación de historias existentes, la sincronización y los demás
módulos siguen pendientes. El ticket nunca se cierra automáticamente. Consulte las
[limitaciones actuales](../WORK_ITEMS.md) antes de usar este incremento de desarrollo.

Para probar la conexión, un operador debe suministrar al proceso las variables
`DEVOPSBRIDGE_ORG`, `DEVOPSBRIDGE_PROJECT`, `DEVOPSBRIDGE_AUTH` (`entra` o `pat`) y
`DEVOPSBRIDGE_TOKEN`, y ejecutar `php tools/connection-poc.php`. Utilizar un token temporal
y un proyecto de laboratorio autorizado. No guardar tokens en comandos, archivos versionados
ni capturas. La POC solo consulta; no crea ni modifica elementos.

Las operaciones ya aprobadas son inmutables. Un cambio de credenciales o del proceso
las deja en revisión; el flujo de reaprobación y recuperación todavía está pendiente.
No se ha publicado una versión estable ni recibido aprobación de GLPI Marketplace.
