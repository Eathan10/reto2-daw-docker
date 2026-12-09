# Reto 2: De localhost a producción en la nube

**CFGS Desarrollo de Aplicaciones Web · Despliegue de Aplicaciones Web**
**Autor:** Eathan Garzon (GitHub: [Eathan10](https://github.com/Eathan10))
**URL de producción:** http://172.20.234.66:8082 (accesible desde la red del centro)

## 1. Descripción del proyecto

Aplicación web en PHP que guarda una visita en MySQL cada vez que se abre. Está desplegada con Docker Compose en una máquina virtual Debian 13 de la nube privada del centro (OpenNebula). El contador de visitas sirve para demostrar que los datos persisten al recrear los contenedores.

### Servicios

| Servicio | Imagen | Puerto | Redes | Acceso |
|---|---|---|---|---|
| `web` | Apache + PHP 8.2 (Dockerfile propio) | 8082 | frontend, backend | Público |
| `db` | mysql:8.0 | 3306 (sin publicar) | backend | Solo otros contenedores |
| `phpmyadmin` | phpmyadmin:latest | 127.0.0.1:8083 | backend | Solo desde la VM (túnel SSH) |

### Estructura del repositorio

```
.
├── docker-compose.yml   # Definición de la pila
├── Dockerfile           # PHP + Apache con la extensión pdo_mysql
├── .env.example         # Plantilla de variables (sin valores reales)
├── .gitignore           # Excluye el .env real
└── src/index.php        # Aplicación web
```

Las contraseñas están en un archivo `.env` que solo existe en el servidor y no se sube a Git.

## 2. Investigación de arquitecturas cloud

### 2.1 Por qué no sirven Netlify, Vercel o GitHub Pages

Estas plataformas (Jamstack) sirven archivos estáticos (HTML, CSS, JS) desde una CDN y, como mucho, ejecutan funciones serverless cortas y sin estado. Por eso no encajan con este proyecto:

- **No ejecutan contenedores.** Un `docker-compose.yml` no se puede desplegar tal cual.
- **No tienen servidor Apache ni PHP tradicional** funcionando de forma continua.
- **No ofrecen una base de datos MySQL con disco persistente.** Su sistema de archivos es efímero: lo que se escribe se pierde al terminar la función.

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
