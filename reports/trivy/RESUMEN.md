# Auditoría Trivy — Web_tres_capas_PPS

- Rama: `sec/auditoria_trivy`
- Severidades: `HIGH`, `CRITICAL` (`--scanners vuln`)
- Imágenes auditadas:
  - `web_tres_capas_pps-app1:latest` (`d327184b0c3b`, 745MB) — **117** hallazgos (`HIGH`/`CRITICAL`)
  - `nginx/nginx-unprivileged:alpine` (`7ed6972cf804`, 91MB) — **9** hallazgos (`HIGH`/`CRITICAL`)
  - `postgres:17-alpine` (`84962f84a57f`, 439MB) — **3** hallazgos (`HIGH`/`CRITICAL`)

## Comandos ejecutados
- `trivy image --severity HIGH,CRITICAL --scanners vuln web_tres_capas_pps-app1:latest | tee app.txt`
- `trivy image --severity HIGH,CRITICAL --scanners vuln nginx/nginx-unprivileged:alpine | tee nginx.txt`
- `trivy image --severity HIGH,CRITICAL --scanners vuln postgres:17-alpine | tee postgres.txt`

## Priorización y mitigaciones
- **App (`web_tres_capas_pps-app1:latest`, 117):** Mayor superficie de ataque por heredar Debian + Apache + PHP 8.4 + `libpq-dev`. Revisar primero las `CRITICAL` con `Fixed Version` disponible y reconstruir con `docker compose build --pull --no-cache app1 app2`. Si el proyecto lo permite, valorar a futuro una base más ligera (p. ej. PHP-FPM sobre Alpine).
- **Nginx (`nginx/nginx-unprivileged:alpine`, 9):** Superficie reducida sobre Alpine. Comprobar si hay actualización de etiqueta/digest y mantener el endurecimiento actual (`cap_drop: ALL`, `read_only: true`, `no-new-privileges`, sin acceso a `backend`).
- **PostgreSQL (`postgres:17-alpine`, 3):** Impacto muy acotado en el stack al estar aislado en la red interna `backend` (sin puertos publicados al host) y ejecutándose con `user: "70:70"`. Actualizar `postgres:17-alpine` en ventanas de mantenimiento si salen parches.
