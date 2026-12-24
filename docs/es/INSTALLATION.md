# Instalación en laboratorio

## Instalación desde una publicación de GitHub

1. Confirma que GLPI 12 funciona y que puedes entrar con el perfil Super-Admin. Consulta el informe de aceptación de la versión para conocer las versiones verificadas de GLPI, PHP y la base de datos.
2. Descarga el archivo de la versión y su `SHA256SUMS` a una carpeta temporal. Ejecuta `sha256sum -c SHA256SUMS` desde esa carpeta y detente si falla la verificación.
3. Extrae el archivo en la carpeta temporal. Copia su único directorio `devopsbridge` a `<GLPI>/plugins/` y asegúrate de que la cuenta del servicio PHP pueda leerlo. Si ya existe en cualquiera de las ubicaciones de plugins, sigue el procedimiento de actualización.
4. En **Configuración → Complementos**, selecciona **Instalar** y luego **Activar** en DevOps Bridge. Para usar la consola, ejecuta lo siguiente desde la raíz de GLPI y sustituye `www-data` si el servicio PHP usa otra cuenta.

   ```bash
   read -r -p 'Usuario Super-Admin de GLPI: ' admin
   sudo -u www-data php bin/console plugin:install devopsbridge --username="$admin" &&
     sudo -u www-data php bin/console plugin:activate devopsbridge &&
     sudo -u www-data php bin/console plugin:list --path
   ```

   Si PHP-FPM define `GLPI_CONFIG_DIR`, `GLPI_VAR_DIR`, `GLPI_LOG_DIR` o `GLPI_MARKETPLACE_DIR`, pasa esos mismos valores a la consola con `sudo -u www-data env` antes del comando `php` en cada línea. Un error en la ruta predeterminada `files/` puede indicar que faltan esas variables en la consola.
5. En **Configuración → General → DevOps Bridge**, guarda una conexión activa para la entidad correcta, prueba la conexión e importa los metadatos. Consulta la [configuración](../CONFIGURATION.md) y los [permisos de Azure DevOps](../AZURE_DEVOPS.md).

## Actualización de una instalación existente

1. Anota la versión y ubicación instaladas. Respalda la base de datos de GLPI, la configuración, la clave de cifrado y el código del plugin fuera de la raíz web y de los directorios de plugins.
2. Descarga, verifica y extrae la nueva versión en una carpeta temporal como en la instalación.
3. Desactiva DevOps Bridge desde **Configuración → Complementos** o ejecuta `php bin/console plugin:deactivate devopsbridge` con la cuenta y el entorno indicados arriba.
4. Mueve la carpeta antigua fuera de los directorios donde GLPI busca plugins. Coloca el directorio nuevo `devopsbridge` completo en la misma ubicación.
5. Selecciona **Actualizar** en GLPI o ejecuta los comandos de instalación por consola. Activa el plugin y confirma la versión y el estado. Usa `--force` solo en una reinstalación autorizada de desarrollo con la misma versión.
6. Prueba la conexión existente e importa los metadatos. Si falla la actualización, deja el plugin desactivado mientras investigas. Si vuelves atrás después de un cambio de esquema, restaura el código, la base de datos y la clave del mismo respaldo. Desinstalar elimina los datos guardados del plugin.

## Pruebas de laboratorio

Versión preparada: 1.0.0. Verifique el SHA-256 y el informe de aceptación de la publicación oficial; un paquete local de QA no equivale a una publicación aprobada. Se probaron instalación, activación,
reinstalación, desactivación y desinstalación en una VM con GLPI 12.0.3. Consulte
[el informe](../VM_QA_REPORT.md). No usar sistemas ni credenciales productivas.

1. Preparar GLPI 12 con PHP de 64 bits 8.3–8.5 y sus extensiones obligatorias, curl y mbstring.
   Usar MariaDB 10.11+ o MySQL 8.0+. Configurar el servidor web con raíz en `public/` de GLPI.
2. Copiar el código en `plugins/devopsbridge`, excluyendo `.research`, `.tools`, `.git` y secretos.
3. Como administrador, abrir Configuración → Complementos e instalar y activar DevOps Bridge.
4. Buscar la pestaña DevOps Bridge en la configuración general o utilizar el acceso de
   configuración del plugin. Permite guardar límites HTTP y administrar conexiones por entidad
   con credenciales cifradas. Use HTTPS para credenciales reales y consulte CONFIGURATION.md.
5. En el laboratorio, desactivar y verificar que se conserva el marcador de configuración.
   Reactivar y conservar los datos. Antes de desinstalar en un laboratorio dedicado, respalde
   la base de datos y la clave de GLPI: la desinstalación elimina las tablas de conexiones y operaciones,
   el marcador y los límites HTTP del plugin.
6. Reinstalar y registrar evidencias. No se eliminan Work Items remotos.

La instalación usa el esquema 0.1.8 y limpia las plantillas Twig compiladas mediante la
API nativa de GLPI. Al actualizar código de desarrollo con la misma versión, ejecute la
reinstalación nativa con `php bin/console plugin:install devopsbridge --force --username=<administrador>`
y después `php bin/console plugin:activate devopsbridge`. Copiar archivos sobre el plugin
activo no ejecuta los hooks de instalación. `php bin/console cache:clear` permite resolver
una caché antigua durante el diagnóstico en una instancia autorizada.

Al actualizar, respalde y desactive el plugin. Sustituya el directorio completo del código;
no mezcle el archivo nuevo con una carpeta antigua, porque conservaría archivos retirados.
Guarde temporalmente el código anterior fuera de los directorios web y de plugins, compruebe
el nuevo directorio y ejecute la instalación y activación nativas. Los datos y secretos se
conservan en la base de datos y los directorios nativos de GLPI, no en archivos del plugin.
El repositorio incluye un verificador de solo lectura para QA con Python 3.11 o posterior:
`python3 tools/verify-installed.py /ruta/plugins/devopsbridge /ruta/candidato.tar.gz`.

Se requieren pruebas tanto en VM tradicional como en Docker. El informe de esta iteración
registra las pruebas todavía pendientes; no confundir un lint correcto con instalación PASS.
