# Bloqueo de IP y direcciones bloqueadas

## Elegir método y duración

El administrador elige el método y la duración predeterminada en Ajustes → Bloqueo de IP. Hay adaptadores para Imunify360, Fail2ban, CSF, firewalld, Plesk Firewall e iptables, según los componentes instalados y activos. Volver a comprobar los métodos actualiza la detección sin cambiar la selección ni las reglas. Las opciones de Fail2ban se ocultan al elegir otro método.

El bloqueo afecta a todo el servidor, no solo al sitio seleccionado. Puede impedir acceso legítimo a otros sitios, correo, FTP o SSH. Revise la IP y las pruebas. Los patrones sospechosos son indicios, no pruebas de contraseñas rechazadas ni ataques exitosos.

## Comprobar y crear jails de Fail2ban

Check and create Fail2ban jails crea o repara las jails propias de StingyScan, las registra en Plesk y verifica su duración activa. Cada fila muestra las IP bloqueadas actualmente, leídas directamente de Fail2ban. “Moved” cuenta los bloqueos migrados, no todas las direcciones ya presentes.

| Jail | Duración | s |
| --- | --- | --- |
| StingyScan-1day | 1 día | 86400 s |
| StingyScan-1week | 1 semana | 604800 s |
| StingyScan-30days | 30 días | 2592000 s |
| StingyScan-permanent | Permanente | ∞ |

Solo se migran bloqueos antiguos gestionados por StingyScanner, después de verificar el reemplazo. Se conservan el inicio y vencimiento originales; otros bloqueos automáticos no cambian. Fail2ban retira los nuevos bloqueos nativos. Los migrados y temporales pueden seguir siendo retirados por StingyScanner en su vencimiento original. La tabla identifica al responsable.

Los otros métodos conservan el selector de duración. Con iptables, StingyScanner guarda el vencimiento y su tarea de cinco minutos retira los bloqueos gestionados vencidos, posiblemente en una ejecución posterior. Permanente significa hasta el desbloqueo manual. Las reglas iptables no son persistentes por sí mismas; la tarea restaura las registradas tras reiniciar. Revise los bloqueos antes de desinstalar un método.

## Bloquear una IP o una lista del período seleccionado

El botón Ban individual requiere un segundo clic. En Log file scanner, elija última hora, 1 día, 2 días o 1 semana y escanee ese período. BAN [número] IP’s usa el umbral guardado en Ajustes → Bloqueo de IP. La comparación es estrictamente mayor: el valor predeterminado 5 exige al menos 6 fallos. Se excluyen bloqueos ya registrados. El número del botón es el número de candidatos; un clic inicia el bloqueo de inmediato.

El bloqueo se ejecuta en el servidor como tarea en segundo plano de Plesk, un sitio tras otro; puede actualizar o cerrar la página. Cada sitio tiene su propia entrada en Scan Monitor con el progreso (procesadas/total, IP actual, éxitos/fallos) y un botón Stop; la tarea también aparece en la lista de tareas de Plesk. Marque sitios en Log file scanner para bloquear las direcciones de todos a la vez. Un botón *BAN 0 IP's* desactivado significa que ese sitio no tiene ninguna dirección por encima del umbral que aún no esté bloqueada. Un timeout no demuestra que el cortafuegos rechazó la operación: actualice primero la lista antes de repetir una acción de resultado incierto.

## Tools → Direcciones IP bloqueadas

La lista permite buscar bloqueos registrados por StingyScanner, no todos los bloqueos automáticos del cortafuegos. Busque una IP y ordene por IP, intentos, inicio o fin. Los intentos proceden de los logs conservados y no son necesariamente totales históricos. Se muestran método/jail, inicio, vencimiento y responsable de retirada. Cambiar duración inicia un período nuevo ahora; las opciones dependen del adaptador. Unban retira el bloqueo gestionado y conserva los automáticos ajenos. Permanente no tiene vencimiento programado.

