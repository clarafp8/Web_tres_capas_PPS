# Web_tres_capas_PPS
## El objetivo de esta práctica es diseñar, desplegar y auditar una infraestructura web completa en tres capas aisladas aplicando criterios reales de securización (hardening) de contenedores y orquestación con Docker Compose.
---

# Aplicación Web de Tres Capas Endurecida (Nginx, PHP-Apache, PostgreSQL)

Despliegue de alta disponibilidad y bajo privilegio orquestado con Docker Compose, segmentado en tres redes aisladas y auditado con Trivy.

## Arquitectura y segmentación de red

El tráfico externo entra únicamente por el puerto `8080` del host hacia `nginx` (sin privilegios), que balancea entre dos réplicas de PHP-Apache (`app1` y `app2`), conectadas a `postgres:17-alpine`.

| Servicio | Imagen / Base | Usuario | Redes | Puertos expuestos | Hardening principal |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `nginx` | `nginx/nginx-unprivileged:alpine` | No root | `frontend`, `app_net` | `8080` (host) | `cap_drop: ALL`, `no-new-privileges`, `read_only` |
| `app1`, `app2` | `php:8.4-apache` + `pdo_pgsql` | `www-data` | `app_net`, `backend` | Ninguno | `cap_drop: ALL`, `no-new-privileges`, `read_only`, `tmpfs` (`uid/gid=33`) |
| `postgres` | `postgres:17-alpine` | `70:70` | `backend` | Ninguno | Red interna, volumen `postgres_data`, `healthcheck` |

Redes configuradas:
- `frontend`: entrada pública hacia `nginx`.
- `app_net`: red puente interna (`internal: true`) entre `nginx`, `app1` y `app2`.
- `backend`: red puente interna (`internal: true`) entre `app1`, `app2` y `postgres`.

## Seguridad del repositorio y auditoría

- **Secretos y configuración**: Se ha creado un `.gitignore` para no subir credenciales reales ni archivos `.env`. Se ha subido un fichero `.env.example` con ejemplos de cómo están creadas las credenciales.
- **Informes de auditorías Trivy**: almacenados en `reports/trivy/` (`app.txt`, `nginx.txt`, `postgres.txt` y `RESUMEN.md`) con escaneo de vulnerabilidades `--scanners vuln --severity HIGH,CRITICAL`:
  - `web_tres_capas_pps-app1: php:8.4-apache`: 117 hallazgos (`HIGH`/`CRITICAL`)
  - `nginx/nginx-unprivileged:alpine`: 9 hallazgos (`HIGH`/`CRITICAL`)
  - `postgres:17-alpine`: 3 hallazgos (`HIGH`/`CRITICAL`)
- **Flujo de ramas**: desarrollo en `develop` aunque se ha trabajado en una rama `feature/app_tres_capas` y auditoría en `sec/auditoria`.

## Despliegue

```bash
# 1. Validar sintaxis de Compose
docker compose config

# 2. Reconstruir imágenes sin caché (opcional) y levantar los contenedores en segundo plano
docker compose build --no-cache
docker compose up -d

# 3. Comprobar estado y healthchecks
docker compose ps

# 4. Comprobar logs en caso de fallo
docker logs --tail 100 <nombre_de_contenedor>
```

## Verificación

### Balanceo de carga
for i in $(seq 1 6); do
  echo "--- Petición $i ---"
  curl -s http://localhost:8080/
  echo
done

### Prueba alta disponibilidad
docker compose stop app2 
curl -i -s http://localhost:8080/ | head -n 20
docker compose start app2
docker compose ps

### Comprobar que los usuarios sean no root
for c in nginx app1 app2 postgres; do
  echo "=== $c ==="
  docker compose exec -T "$c" sh -c 'whoami 2>&1 || true; id'
done

### Persistencia de datos en la BBDD
docker rm -f postgres
docker compose up -d postgres
source .env 2>/dev/null || true
docker compose ps postgres
<!-- La persistencia ha sido verificada. Más detalles en el PDF técnico -->




