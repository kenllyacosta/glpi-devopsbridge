# Manual de uso — DevOps Bridge

Esta guía explica cómo escalar un ticket de GLPI a Azure DevOps creando una User Story sola,
una User Story con Tasks, o vinculando una historia existente. La disponibilidad depende del
perfil, de la entidad del ticket y de la conexión. El informe de aceptación de la publicación
determina el estado de distribución; este manual no implica aprobación de Marketplace.

## Antes de comenzar

La pestaña muestra la entidad del ticket y solo sus conexiones activas. Las conexiones de
la entidad raíz, superior u otras entidades no se heredan, aunque aparezcan en el dashboard.
Si la lista está vacía, solicite al administrador una conexión autorizada en la entidad del
ticket. Conserve las conexiones con operaciones vinculadas en su entidad original.

Al abrir una conexión, **Preparación del envío** muestra permisos del ticket y de creación,
activación, autorización de transferencias, metadatos vigentes y tipos configurados.
Cada requisito pendiente indica cómo resolverlo. Estas comprobaciones locales no demuestran
permisos de escritura en Azure ni aprueban o envían información. Guardar el borrador,
generar la vista previa, aprobar y crear son pasos diferentes; revise los resultados
guardados antes de reanudar un envío interrumpido.

El administrador debe instalar y activar el plugin, y configurar una conexión de la misma
entidad del ticket. En la configuración de DevOps Bridge → **Administrar conexiones de Azure
DevOps**, debe guardar una conexión activa, probarla e **Importar desde Azure DevOps**.
Para crear elementos también debe habilitar **Permitir transferencias aprobadas de datos de
tickets**. Una prueba de conexión exitosa solo demuestra lectura del proyecto; no habilita
transferencias ni demuestra permisos de escritura. Los metadatos caducan después de una hora;
importe de nuevo si vencieron o cambió el proceso.

Se prefiere una aplicación de Microsoft Entra ID autorizada en la organización y el proyecto.
PAT limitado es una alternativa. Introduzca secretos únicamente en la configuración protegida;
no en títulos, descripciones, capturas ni comentarios. Consulte [Azure DevOps](../AZURE_DEVOPS.md)
y [configuración](../CONFIGURATION.md) para permisos de Work Items, áreas y etiquetas.

El técnico debe usar la interfaz central/estándar de GLPI, tener lectura y actualización del
ticket, acceso a su entidad y permisos del plugin para **Ver** y **Crear elementos de trabajo**.
Configurar, gestionar plantillas, vincular, desvincular, consultar historial y sincronizar son
permisos independientes. La interfaz simplificada no muestra esta integración.

El proyecto debe disponer de User Story y Task. Si usa otros tipos, el administrador debe
configurar explícitamente un equivalente compatible e importar sus campos; no se sustituye
User Story automáticamente por Bug, Issue o PBI.

## Preparar, revisar y crear

1. Abra la pestaña **DevOps Bridge** del ticket, seleccione la conexión y pulse **Abrir conexión**.
2. Revise el destino: organización, proyecto, equipo y valores predeterminados de área e iteración.
3. El padre toma el título y la descripción segura del ticket; ambos son editables. **State**
   queda en **New** para la historia y las Tasks cuando el proceso lo permite. Si no existe
   New, seleccione explícitamente un estado válido. Se conservan sus cambios posteriores.
4. Complete los campos con asterisco; los errores aparecen junto al campo. **Area Path** e
   **Iteration Path** permiten elegir rutas importadas o escribirlas manualmente, tanto en
   la conexión como en cada Work Item. Azure DevOps valida su existencia antes de crear.
5. **Sin Tasks:** deje únicamente el padre. **Con Tasks:** pulse **Agregar Task**, o elija una
   plantilla y **Agregar Tasks de la plantilla**. Cada hija requiere su propio título,
   descripción y campos obligatorios. Edite o quite las filas que no correspondan. Máximo: 50.
6. Pulse **Vista previa** y revise todos los campos y la jerarquía real. Si cambia el borrador,
   debe generar otra vista previa antes de aprobar.
7. Marque la autorización explícita y pulse **Crear Work Items aprobados** una sola vez.
   Primero se guarda la intención; después se procesa cada elemento mediante solicitudes
   asíncronas autorizadas, empezando por la historia. Verá el avance, los errores y los enlaces.
8. Mantenga la página abierta. **Pausar después del elemento actual** evita iniciar el siguiente.
   Al cerrar la pestaña, se conserva la operación. Vuelva y pulse **Continuar creación**.
   El procesamiento necesita una sesión autorizada; no suplanta usuarios mediante cron.

Si hay un resultado incierto, el proceso se detiene: use **Conciliar resultado incierto**,
no cree otra historia. Los rechazos conservan su confirmación explícita para reintentar.
Un fallo parcial conserva el padre y las Tasks completadas. Al terminar tendrá sus IDs,
enlaces y el acceso **Agregar Tasks al Work Item vinculado**.

**Creación completada** significa que terminó la integración, no el trabajo de desarrollo.
El ticket GLPI permanece abierto para su proceso nativo de validación.

## Borradores privados

Los cambios se guardan automáticamente y cifrados en el servidor; **Guardar borrador** fuerza
el guardado. Compruebe el mensaje de éxito antes de salir. El borrador pertenece al usuario,
ticket, entidad, conexión y modo de creación/anexado. Sobrevive a recargas y al cierre de una
pestaña; no se guarda en el almacenamiento local del navegador. Cambiar de conexión guarda
primero los cambios. Si falla el guardado, se cancela el cambio de conexión. El navegador
advierte al salir cuando todavía hay cambios sin guardar.

Otra pestaña no puede sobrescribir una revisión más reciente, ni siquiera después de
que se descarte y recree el borrador. **Descartar borrador** requiere confirmación.
Los borradores caducan a los siete días y la acción de metadatos elimina los vencidos.
Hay un límite de diez por usuario y un control global de admisión. Desactivar el plugin
no elimina los borradores. Los cambios de destino/proceso exigen una nueva revisión;
un borrador guardado nunca sustituye la aprobación. Quite secretos y datos de clientes
no autorizados antes de aprobar. Se excluyen imágenes y archivos incrustados.

## Agregar Tasks más adelante

Cuando no haya lotes anteriores pendientes o inciertos, abra la conexión y pulse **Agregar
Tasks al Work Item vinculado**. Prepare las Tasks, revise el padre existente y confirme
una sola vez. No se vuelve a crear ni se sobrescribe la historia. Si el padre o su relación
cambian durante la revisión, deberá generar otra vista previa. Compruebe los permisos,
el consentimiento, los metadatos y los lotes anteriores si no aparece la acción.

Sin JavaScript siguen disponibles los controles nativos **Procesar siguiente elemento**;
el guardado automático y el procesamiento asíncrono requieren JavaScript.

## Vincular una User Story que ya existe

Desde la pestaña del ticket abra **Asociaciones de Work Items**. Seleccione la conexión,
indique el ID numérico de la historia, solicite su vista previa y confirme la asociación
solo después de comprobar tipo, título, proyecto y estado. Necesita los permisos propios de
ver y vincular, además de lectura/actualización del ticket. Este flujo consulta Azure y no
envía contenido del ticket; no necesita habilitar transferencias de contenido.

Varios tickets de la misma entidad pueden apuntar a una historia. **Desvincular Work Item**
requiere permiso y confirmación independientes; elimina la asociación activa local y conserva
los Work Items remotos y la evidencia. El envío en curso o incierto bloquea esa desvinculación.

## Consultar avance, historial y dashboard

**Estado de Work Items de Azure** muestra el último resumen guardado. Con permiso para
sincronizar y actualizar el ticket, conexión activa, sincronización habilitada y metadatos
vigentes, pulse **Actualizar estado de Work Items** para consultar la historia y sus hijos.
La fecha indica cuándo se observó. Un error conserva el resumen anterior. La actualización
es manual: no hay sincronización bidireccional, comentarios importados ni cierre automático.
El avance utiliza las categorías y estimaciones del proceso; horas ausentes quedan sin calcular.

**Panel de integración** se abre desde el ticket o la configuración. Filtre por entidad,
conexión, GUID de proyecto registrado y período UTC de creación del ticket. Los indicadores
incluyen únicamente tickets visibles; un padre compartido se cuenta una vez. Los datos
faltantes aparecen como desconocidos/no disponibles. Abrir el panel no consulta Azure.
Una conexión marcada activa no equivale a una prueba de conectividad actual.

**Pull Requests vinculadas** permite consultas acotadas de vínculos nativos del padre.
Los resúmenes de pipeline requieren que Azure confirme la relación con ese Work Item en
el mismo proyecto. No se inician pipelines ni se descargan código, registros o artefactos.
El historial disponible depende del permiso correspondiente.

## Recuperación y dudas frecuentes

**Save draft** guarda el borrador privado: no crea ni envía Tasks a Azure DevOps.
**Add task** agrega otra fila editable; tampoco envía elementos.
Para enviar una Task a una historia ya vinculada, abra **Add Tasks to linked Work Item**,
complete su título, Description y los demás campos obligatorios y pulse **Preview**.
Revise el padre y los campos, marque la autorización de transferencia y pulse
**Create approved Work Items**. La confirmación inicia el procesamiento mientras la
página permanece abierta. No es necesario pulsar Add task si ya ve una fila de Task.
Los campos opcionales pueden quedar vacíos.

| Situación | Acción |
|---|---|
| No aparece la pestaña | Verifique interfaz central, plugin activo, permiso Ver y acceso nativo al ticket/entidad. |
| La conexión no aparece | Debe estar activa y pertenecer a la entidad del ticket. |
| Se conecta pero no permite crear | Habilite transferencias, importe metadatos vigentes y compruebe permisos GLPI/Azure y tipos configurados. |
| Falta un campo | Reimporte el catálogo. El formulario depende del tipo/proceso y admite únicamente campos soportados y escribibles. |
| Description vacía | Redacte contenido real en el padre y en cada Task; complete también los campos obligatorios del proceso. |
| Vista previa vencida | Genere una nueva; su autorización previa dura diez minutos y debe corresponder al mismo actor/destino. |
| Una Task falló después de crear el padre | Conserve la operación y el padre existentes; no cree otra historia. |
| Estado Incierto | Use **Reconciliar resultado incierto**. Una respuesta perdida puede haber creado el elemento. No repita manualmente el POST. |
| Rechazo confirmado y recuperable | Corrija la causa externa, confirme **Reintentar elemento rechazado** y luego procese los mismos campos aprobados. Respete la espera y los límites indicados. |
| Cambiaron credenciales o proceso | El autor original revisa **Revisar autorización pendiente** y confirma **Renovar autorización**; esto no crea elementos. |
| Es necesario cambiar datos ya aprobados | La intención es inmutable. Un reintento no edita los campos; solicite revisión administrativa sin modificar la base de datos ni duplicar la creación. |

El editor admite formato permitido, listas, tablas y enlaces; el contenido activo, imágenes,
adjuntos y medios embebidos se excluyen. No transfiera credenciales, claves privadas, datos
financieros o personales sensibles ni adjuntos privados. En producción utilice HTTPS.

Zabbix, Service Hooks, consulta programada, sincronización bidireccional y aprobaciones de
despliegue están pospuestos. Consulte [diagnóstico](../TROUBLESHOOTING.md),
[respaldo/restauración](../BACKUP_RESTORE.md) y [privacidad](../PRIVACY.md).

## Actualización automática de metadatos

Las conexiones activas renuevan el catálogo mediante la acción automática nativa RefreshMetadata.
El administrador debe comprobar que se ejecuta cada 15 minutos. Esto no habilita la transferencia:
autorice **Permitir transferencias de datos de tickets aprobadas** solo cuando corresponda.
Si el catálogo caduca por un error, revise la acción automática o importe de nuevo manualmente.

Un borrador nuevo de User Story toma el título del ticket como Title y su descripción
original como Description. Ambos campos son editables. Se conserva el formato enriquecido
permitido y se excluyen imágenes/archivos incrustados y HTML inseguro. Agregar Tasks no
sobrescribe lo editado. Las Tasks no heredan la descripción del ticket. Si el contenido
supera el límite de seguridad del editor, el técnico debe redactar un resumen.
