# Reto 2: Ejercicio Docker + Open Nebula

**Despliegue de Aplicaciones Web**
Eathan Garzon
## 1. Descripción del proyecto

Aplicación web en PHP que guarda una visita en MySQL cada vez que se abre. Está desplegada con Docker Compose en una máquina virtual Debian 13 de la nube privada del centro. El contador de visitas sirve para demostrar que los datos persisten al recrear los contenedores.

### Servicios

| Servicio | Imagen | Puerto | Redes | Acceso |
|---|---|---|---|---|
| `web` | Apache + PHP 8.2 | 8082 | frontend, backend | Público |
| `db` | mysql:8.0 | 3306 | backend | Solo otros contenedores |
| `phpmyadmin` | phpmyadmin:latest | 127.0.0.1:8083 | backend | Solo desde la VM (túnel SSH) |

### Estructura del repositorio

```
.
├── docker-compose.yml   # Definición de la pila
├── Dockerfile           # PHP + Apache con la extensión pdo_mysql
├── .env.example         # Plantilla de variables
├── .gitignore           # Excluye el .env real
└── src/index.php        # Aplicación web
```

Las contraseñas están en un archivo `.env` que solo existe en el servidor y no se sube a Git.

## 2. Investigación de arquitecturas cloud

### 2.1 Por qué no sirven Netlify, Vercel o GitHub Pages

Estas plataformas sirven archivos estáticos (HTML, CSS, JS) desde una CDN y, como mucho, ejecutan funciones serverless cortas y sin estado. Por eso no encajan con este proyecto:

- **No ejecutan contenedores.** Un `docker-compose.yml` no se puede desplegar tal cual.
- **No tienen servidor Apache ni PHP tradicional** funcionando de forma continua.
- **No ofrecen una base de datos MySQL con disco persistente.** Su sistema de archivos es efímero.

### 2.2 Comparativa de los tres modelos viables

| Criterio | Nube privada IaaS (OpenNebula) | Nube pública IaaS (AWS EC2 / DigitalOcean) | PaaS de contenedores (Railway / Render / Coolify) |
|---|---|---|---|
| Control | Total sobre la VM, desde Sunstone y SSH | Total sobre la instancia | Limitado, la plataforma gestiona el SO |
| Docker Compose | Nativo tras instalar Docker | Nativo tras instalar Docker | Limitado, o nativo solo en Coolify |
| Persistencia MySQL | Volumen Docker en el disco de la VM | Volumen Docker o disco EBS | Volúmenes gestionados, a menudo de pago |
| URL | IP del centro + puerto o proxy inverso | IP pública elástica + Security Groups | Subdominio HTTPS automático |
| Coste | Sin coste, recursos del centro | Capa gratuita limitada, suele pedir tarjeta | Plan gratuito muy limitado o pago por uso |

### 2.3 Solución elegida

**OpenNebula (IaaS privado).** Es la única opción que cumple a la vez estos requisitos: ejecuta Docker Compose sin adaptaciones, no tiene coste ni exige tarjeta, da control total sobre red y firewall y es la que pide el enunciado.

## 3. Cuestiones clave

### 3.1 Equivalencia IaaS: OpenNebula frente a AWS EC2

Lanzar una VM en OpenNebula y crear una instancia EC2 es, en esencia, lo mismo: pides una máquina virtual con unos recursos y el proveedor te la entrega lista para conectarte por SSH.

| Concepto | OpenNebula | AWS EC2 |
|---|---|---|
| Imagen base del sistema | Plantilla (template) con imagen Debian | AMI |
| Tamaño de la máquina | CPU, memoria y disco de la plantilla | Tipo de instancia (t3.micro, etc.) |
| Red | Red virtual con IP asignada | VPC y subred |
| Acceso SSH | `SSH_PUBLIC_KEY` en el contexto | Key pair |
| Panel de gestión | Sunstone | Consola de AWS |
| Reglas de acceso | Firewall de la VM (UFW) | Security Groups |

La diferencia principal es quién es el dueño de la infraestructura: en OpenNebula, el centro; en AWS, Amazon, que cobra por uso.

### 3.2 Enrutamiento y proxy inverso

Varias VMs comparten una sola IP pública, y desde fuera todas llegan a la misma dirección y al mismo puerto (80/443). Con solo la IP no hay forma de saber a qué VM va cada petición.

Un **proxy inverso** (Nginx Proxy Manager, Caddy) recibe todas las peticiones en esa IP y decide a qué VM enviarlas según el nombre de dominio. Además puede gestionar HTTPS en un único sitio.

La alternativa es el **mapeo de puertos**: cada VM recibe un puerto distinto en la IP compartida (`IP:8082`, `IP:8083`...). Es más simple, pero las URLs son menos limpias y no hay HTTPS automático.

En este proyecto se usa mapeo de puertos: la web se publica en el puerto 8082.

### 3.3 Seguridad: phpMyAdmin expuesto en Internet

**Riesgos de dejarlo abierto con credenciales por defecto:**

- **Fuerza bruta:** los bots escanean Internet buscando phpMyAdmin y prueban usuarios y contraseñas comunes (`root/root`).
- **Acceso total a los datos:** quien entre puede leer, modificar o borrar toda la base de datos.
- **Vulnerabilidades conocidas:** si la imagen no se actualiza, un atacante puede explotar fallos públicos sin necesitar credenciales.
- **Pivotar hacia el resto del sistema:** desde la base de datos se puede intentar escalar el ataque.

**Mitigaciones aplicadas en este despliegue:**

| Medida | Cómo se aplica |
|---|---|
| phpMyAdmin no accesible desde la red | Escucha solo en `127.0.0.1:8083`; se accede por túnel SSH (`ssh -L 8083:127.0.0.1:8083`) |
| MySQL no expuesto | El servicio `db` no publica ningún puerto |
| Redes separadas | `db` y `phpmyadmin` solo están en la red `backend` |
| Contraseñas fuertes y fuera de Git | Generadas con `openssl rand`, guardadas en `.env` (permisos 600, en `.gitignore`) |
| SSH con clave | Autenticación por clave pública, sin contraseña |
| Firewall | UFW activo: solo 22, 8082 y 8080 permitidos |

**Comprobación:** con el túnel cerrado, `http://172.20.234.66:8083` no responde; con el túnel abierto, `http://localhost:8083` sí.

> Nota: Docker publica puertos saltándose UFW, por lo que la protección real de phpMyAdmin y MySQL es la configuración del `docker-compose.yml` y no el firewall.
