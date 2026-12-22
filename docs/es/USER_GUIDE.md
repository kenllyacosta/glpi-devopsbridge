# Manual de uso — DevOps Bridge 1.0.0

Esta guía explica cómo escalar un ticket de GLPI a Azure DevOps creando una User Story sola,
una User Story con Tasks, o vinculando una historia existente. La disponibilidad depende del
perfil, de la entidad del ticket y de la conexión. El informe de aceptación de la publicación
determina el estado de distribución; este manual no implica aprobación de Marketplace.

## Antes de comenzar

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

## Opción A: crear una User Story sin Tasks

1. Abra el ticket en GLPI y seleccione la pestaña **DevOps Bridge**.
2. Seleccione la **Conexión** y pulse **Abrir conexión** (*Open connection*).
3. Complete el bloque **Elemento padre — User Story**. Redacte al menos **Title** y
   **Description**, además de los campos obligatorios del proyecto. La descripción debe tener
   contenido real: espacios o HTML vacío no son suficientes. Puede usar el editor enriquecido.
4. Deje únicamente el bloque del padre. El formulario inicial no obliga a agregar Tasks.
   Si ya añadió alguna, pulse **Quitar Task** en cada fila de Task hasta dejar solo el padre.
5. Complete los campos disponibles que correspondan: criterios de aceptación, prioridad,
   Story Points, responsable autorizado, Area Path, Iteration Path y etiquetas. El técnico
   redacta y valida los requisitos; no se inventan roles, criterios ni estimaciones.
6. Pulse **Vista previa** (*Preview*). Revise el proyecto, el tipo y todos los valores que se
   enviarán. Para corregirlos, vuelva al formulario y genere una nueva vista previa.
7. Marque **Apruebo transferir exactamente esta información al proyecto seleccionado** y pulse
   **Guardar operación aprobada** (*Save approved operation*). Este paso guarda la intención
   cifrada en GLPI; todavía no crea el Work Item remoto.
8. En **Operación guardada**, pulse **Procesar siguiente elemento** (*Process next item*).
   El plugin valida, crea y verifica la historia. Al terminar debe aparecer su ID y enlace
   de Azure DevOps. No hay Tasks pendientes en esta opción.

Puede escribir un título como `[GLPI #1234] Ajuste solicitado` si la política de la entidad
permite esa referencia. El contenido privado del ticket, los solicitantes y los adjuntos
no se copian automáticamente. Escalar no cambia por sí solo el grupo, estado o cierre del
ticket: ese proceso continúa bajo el control nativo de GLPI.

## Opción B: crear una User Story con Tasks

1. Abra el ticket, entre en **DevOps Bridge**, seleccione la conexión y pulse **Abrir conexión**.
2. Complete el padre como en la opción A, con **Title**, **Description** y campos requeridos.
3. Pulse **Agregar Task** (*Add task*) por cada hija que necesite. También puede seleccionar
   una **Plantilla de Tasks** y pulsar **Agregar Tasks de la plantilla** (*Append template
   Tasks*). La plantilla agrega filas al borrador; no crea elementos remotos.
4. Revise todas las Tasks: edite o quite las que no correspondan. Cada una necesita su propio
   **Title** y **Description**. Cuando el proceso lo permita, complete responsable, Activity,
   Original Estimate, Remaining Work, Completed Work, Area Path e Iteration Path. Revise las
   unidades y los valores válidos del proyecto. Complete las descripciones que falten en una
   plantilla y quite filas duplicadas antes de aprobar.
5. Pulse **Vista previa**. Compruebe que aparecen un padre y exactamente las Tasks esperadas,
   con sus campos y relación jerárquica. Hay un máximo de 50 Tasks por lote.
6. Marque la aprobación y pulse **Guardar operación aprobada**.
7. Pulse **Procesar siguiente elemento** una vez para la historia. Cuando tenga ID verificado,
   repita la acción para cada Task pendiente. Cada pulsación procesa un elemento, no todo el
   lote. El plugin crea primero el padre y luego los hijos con una relación real
   `System.LinkTypes.Hierarchy-Reverse`.
8. Confirme los IDs y enlaces de todas las filas. Abra la historia en Azure DevOps y revise
   sus vínculos/hijos en Boards. La vista de jerarquía puede variar según el proceso y backlog.

Una fila **Completado** en la operación de GLPI significa que la creación/verificación del
Work Item terminó; no significa que desarrollo haya completado la historia o la Task.
Si algunas Tasks fallan, la historia creada se conserva: continúe con esa operación guardada.

## Opción C: agregar Tasks más adelante

Abra la integración del ticket y la conexión del padre ya vinculado. Cuando no queden lotes
pendientes o inciertos, pulse **Agregar Tasks al Work Item vinculado**. Redacte las Tasks o
aplique una plantilla, complete sus descripciones, genere la vista previa y compruebe el ID
del padre existente. Apruebe el lote y procese cada Task. Este flujo crea únicamente hijos;
no crea otra User Story ni modifica los campos previamente aprobados del padre.

Si la acción no aparece, compruebe permisos de creación, transferencia habilitada, metadatos
vigentes, asociación activa y que el lote anterior haya terminado. Un cambio concurrente del
padre o de la asociación exige revisar otra vez la vista previa.

## Opción D: vincular una User Story que ya existe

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
