# Instalación en laboratorio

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
