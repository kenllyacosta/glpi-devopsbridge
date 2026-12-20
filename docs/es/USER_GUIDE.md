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
respuesta mediante controles nativos alineados. Esta versión todavía no crea User Stories ni Tasks desde tickets. Incluye una POC por CLI
que consulta el proyecto y un generador de vista previa probado sin conexión.

Para probar la conexión, un operador debe suministrar al proceso las variables
`DEVOPSBRIDGE_ORG`, `DEVOPSBRIDGE_PROJECT`, `DEVOPSBRIDGE_AUTH` (`entra` o `pat`) y
`DEVOPSBRIDGE_TOKEN`, y ejecutar `php tools/connection-poc.php`. Utilizar un token temporal
y un proyecto de laboratorio autorizado. No guardar tokens en comandos, archivos versionados
ni capturas. La POC solo consulta; no crea ni modifica elementos.

El flujo previsto para 0.2 permite elegir una conexión autorizada desde el ticket, redactar
la historia y sus criterios, seleccionar una plantilla opcional, editar las Tasks y confirmar
una vista previa. Se creará primero la historia y después las Tasks con jerarquía real.
Los errores parciales conservarán la historia y las Tasks correctas; los resultados inciertos
se reconciliarán antes de reintentar. El ticket de GLPI no se cerrará automáticamente.
