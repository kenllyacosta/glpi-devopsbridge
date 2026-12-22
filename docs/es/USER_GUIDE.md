# Guía de uso

La User Story y cada Task requieren una **Description** redactada y revisada antes del envío. Una descripción vacía, solo espacios o HTML sin texto bloquea la aprobación y la creación. Complete también los campos disponibles del proceso que correspondan: criterios de aceptación, prioridad, estimación, actividad, horas, rutas, etiquetas y un responsable autorizado. Las plantillas incompletas deben completarse en la vista previa; los datos privados del ticket no se copian automáticamente.

Los campos HTML utilizan el editor enriquecido nativo de GLPI. Puede redactar descripciones y criterios con negritas, listas, encabezados, tablas y enlaces permitidos. Revise el formato sanitizado antes de aprobar. La transferencia excluye imágenes, adjuntos, medios embebidos, contenido activo, estilos de recursos y enlaces relativos. Las acciones de agregar y quitar Tasks siguen disponibles mientras completa el borrador.

En la pestaña de configuración del plugin, **Administrar conexiones de Azure DevOps**
permite crear y editar conexiones por entidad. Seleccione Entra ID y proporcione los GUID
del inquilino y de la aplicación y su secreto; PAT es una alternativa explícita. Se requiere
el permiso nativo de actualizar la configuración y la reautenticación de GLPI.

**Organización** es el nombre que aparece en `https://dev.azure.com/{organizacion}`.
**Proyecto** es el nombre o GUID del proyecto de Azure DevOps. **Tenant ID**, **Client ID**
y **Client secret** corresponden a la aplicación de Entra; escriba el valor del secreto
únicamente en GLPI. El formulario incluye ayudas accesibles para organización y proyecto.

Agregue la aplicación empresarial desde **Organization settings → Users → Add users**
de Azure DevOps y seleccione solo el proyecto autorizado. Para buscar por identificador,
utilice su **Object ID de Enterprise applications**. Consulte la
[guía de acceso de la aplicación](../AZURE_DEVOPS.md#entra-application-access) para los
permisos de proyecto, Area Path y etiquetas que requiere el plugin.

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

Las plantillas y la vinculación de historias existentes están disponibles como incrementos
de desarrollo probados. La sincronización de campos y los demás módulos siguen pendientes.
El ticket nunca se cierra automáticamente. Consulte las
[limitaciones actuales](../WORK_ITEMS.md) antes de usar este incremento de desarrollo.

Para probar la conexión, un operador debe suministrar al proceso las variables
`DEVOPSBRIDGE_ORG`, `DEVOPSBRIDGE_PROJECT`, `DEVOPSBRIDGE_AUTH` (`entra` o `pat`) y
`DEVOPSBRIDGE_TOKEN`, y ejecutar `php tools/connection-poc.php`. Utilizar un token temporal
y un proyecto de laboratorio autorizado. No guardar tokens en comandos, archivos versionados
ni capturas. La POC solo consulta; no crea ni modifica elementos.

Las operaciones ya aprobadas son inmutables. Un cambio de credenciales o del proceso
las deja en revisión; la renovación explícita se describe al final de esta guía.
No se ha publicado una versión estable ni recibido aprobación de GLPI Marketplace.
# Vincular una historia existente

En la pestaña **DevOps Bridge** del ticket, abra **Asociaciones de Work Items**.
Seleccione una conexión, indique el ID numérico de la historia y revise el tipo, título
y estado. Confirme la asociación únicamente si corresponde al ticket y a su entidad.
La confirmación vuelve a consultar Azure y rechaza una vista previa obsoleta. Este flujo
no envía el contenido del ticket y no necesita habilitar la transferencia de contenido.

El técnico necesita lectura/actualización del ticket y permisos propios para ver y
vincular. Crear, configurar y gestionar plantillas son permisos independientes. Varios
tickets de una misma entidad pueden compartir la historia; no se comparten comentarios
privados ni se transfiere automáticamente la autoridad sobre sus campos.

**Desvincular Work Item** exige permiso independiente, confirmación y una versión actual.
Solo elimina la asociación activa local: conserva la historia, las Tasks y las evidencias.
Funciona sin credenciales operativas; un envío en curso o incierto bloquea la acción.
Una creación anterior no puede continuar contra otra historia después de desvincularla.
La sincronización de campos sigue pendiente; las Tasks adicionales se describen abajo.

## Tasks adicionales sobre una historia existente

El candidato con esquema 0.1.6 agrega **Agregar Tasks al Work Item vinculado** cuando la
historia está vinculada y las operaciones anteriores terminaron. Se requiere permiso para
crear, actualización del ticket, metadatos vigentes y transferencia explícitamente habilitada.
Puede redactar Tasks, aplicar una plantilla, editar/eliminar filas y aprobar la vista previa
con el ID del padre existente. El plugin solo crea los hijos y verifica su relación real.
No crea otra historia ni modifica sus etiquetas. La revisión del padre puede aumentar por
las nuevas relaciones nativas de Azure.

Una operación pendiente o incierta debe resolverse antes de aprobar otro lote. Los IDs y
campos aprobados permanecen guardados; desvincular retiene las Tasks pendientes sin
redirigirlas hacia otra historia. Las pruebas del editor, la VM y la jerarquía real en
Azure pasaron para el artefacto documentado en APPEND_TASKS_QA.md. No es una versión estable.

## Renovar autorización: candidato de desarrollo

Si cambian las credenciales o los metadatos, una operación aprobada anteriormente queda
retenida. El técnico original puede abrir **Revisar autorización pendiente**, comprobar
los IDs conocidos y los campos pendientes, y confirmar **Renovar autorización** para la
conexión actual. Se conservan el autor, la aprobación original, las correlaciones y los
datos enviados. La renovación no crea Work Items: procesar, reintentar un rechazo seguro
y reconciliar un resultado incierto siguen siendo acciones separadas. Nunca cree otra
historia para recuperar una operación incierta. El esquema 0.1.7 pasó las pruebas nativas,
de navegador y de jerarquía real registradas en AUTHORIZATION_RENEWAL_QA.md. La versión
estable sigue en HOLD por los demás hitos.

## Consultar estados: candidato con esquema 0.1.8

Este incremento sigue en validación y todavía no está aceptado para publicación.
El administrador puede habilitar la observación manual en una conexión e importar sus
metadatos vigentes. En el perfil del técnico, conceda **Ver** y **Sincronizar**, además
de los derechos nativos de lectura y actualización del ticket. No necesita conceder
creación ni configuración y la transferencia de contenido del ticket puede seguir desactivada.

Desde **Estado de Work Items de Azure**, seleccione la conexión vinculada y pulse
**Actualizar estado de Work Items**. El plugin consulta la historia y sus hijos reales,
comprueba el proyecto, el tipo, los estados y las revisiones, y conserva un resumen cifrado.
El avance usa las categorías del proceso importado; una operación de creación terminada
no significa que la Task esté completada. Sin estimaciones, el avance en horas queda sin calcular.

Un usuario autorizado para ver el ticket puede consultar el último resumen sin permiso
para actualizarlo. La fecha indica cuándo se observó, no garantiza que siga vigente.
El historial exige su propio permiso. Un error de lectura, permisos o jerarquía conserva
el resumen anterior. No se importan comentarios, responsables, descripciones ni adjuntos.
No se cambia ni cierra el ticket, ni se modifica Azure. La consulta programada, los
Service Hooks y la sincronización bidireccional siguen pendientes.

## Pull Requests vinculadas

Abra **Pull Requests vinculadas** desde la integración del ticket, seleccione la conexión
y pulse **Consultar Pull Requests vinculadas**. Necesita permiso de actualización del
ticket y de sincronización, una conexión activa con sincronización habilitada, metadatos
recién importados y un elemento padre vinculado. Se consultan hasta ocho vínculos nativos
del padre; no puede introducir IDs arbitrarios. La respuesta muestra ID, título, estado y
si es borrador. No se importan código, registros, artefactos, comentarios ni adjuntos.
Si cambia la asociación o falla la autorización, se descarta el resultado. No se modifica
el ticket, Azure ni ningún pipeline.

## Resúmenes de ejecuciones

La página de entregas permite introducir el ID de pipeline y de ejecución. Solo muestra
un resumen si Azure confirma que la ejecución referencia el elemento padre autorizado del
ticket, en el mismo proyecto. Rechaza ejecuciones ajenas antes de consultar su resumen.
No inicia pipelines ni descarga registros o artefactos.

## Panel de integración

Abra **Panel de integración** desde el ticket o la configuración. Seleccione entidad,
conexión y período UTC de creación de tickets. **GUID del proyecto registrado** permite
filtrar las identidades guardadas, incluso si la conexión cambió de proyecto. El proyecto
configurado actualmente se muestra por separado, sin cambiar los datos históricos.

Los indicadores incluyen únicamente tickets que puede consultar. Los conteos de elementos
padre y Tasks usan observaciones guardadas y las categorías del proceso; un padre compartido
se cuenta una vez. Los datos y tiempos ausentes aparecen como desconocidos o no disponibles.
Una conexión activa no demuestra conectividad actual. Los despliegues, cambios ejecutados
y Zabbix quedan para versiones futuras. Abrir el panel no realiza consultas externas ni
modifica objetos. Si excede el límite de la consulta, seleccione un período más corto.
