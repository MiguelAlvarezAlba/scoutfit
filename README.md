# ⚽ ScoutFit — Sistema de scouting y compatibilidad de fichajes

Aplicación web que, **antes de fichar a un jugador, calcula en un % si encaja con un club**
según su perfil deportivo, económico, de edad y de valores — y explica por qué.
En esencia, una herramienta de *data scouting* pensada para clubes modestos
(Segunda División y categorías inferiores) que no disponen de grandes departamentos de datos.

Proyecto desarrollado para las prácticas (FCT) del Grado Superior de Desarrollo de Aplicaciones Web (DAW).

## ¿Qué hace?

- **Fichas de jugadores** con datos, radar de personalidad y trayectoria por temporadas.
- **Fichas de equipos** con plantilla y análisis (valor total, edad media, distribución por posiciones).
- **Motor de compatibilidad jugador–club**: un Fit Score (0–100 %) calculado a partir de 5 dimensiones
  ponderadas (encaje deportivo, económico, proyecto/edad, valores y nivel), con regla de veto económico
  y un veredicto explicado.
- **Mejores fichajes para un club**: ranking de los jugadores que mejor encajan en un club concreto.
- **Buscador** de jugadores y **gestión** (alta y edición) desde la propia web.

## Tecnologías

- **Backend:** PHP
- **Base de datos:** MySQL / MariaDB
- **Frontend:** HTML, CSS y JavaScript
- **Gráficos:** Chart.js
- **Entorno:** XAMPP (Apache + MySQL)

## Cómo ejecutarlo en local (XAMPP)

1. Instalar [XAMPP](https://www.apachefriends.org/) y arrancar **Apache** y **MySQL**.
2. Copiar este proyecto en `C:\xampp\htdocs\scouting`.
3. En phpMyAdmin, importar **primero** `sql/schema.sql` (crea la base de datos y las tablas)
   y **después** `sql/demo.sql` (club de demostración con datos ficticios).
4. Abrir `http://localhost/scouting/` y entrar con `demo@scoutfit.es` / `demo-scoutfit`,
   o crear un club nuevo desde «Crear cuenta».

Sin configurar nada, la aplicación usa el usuario `root` sin contraseña (lo que trae XAMPP).
Para cambiarlo, o para poner la clave de API-Football, copia `includes/config.example.php`
como `includes/config.php` y rellénalo (ese archivo no se sube a GitHub).

### Base de datos antigua

Si ya tenías la base de datos de antes (sin clubes), haz una copia y ejecuta
`sql/migracion_multicuenta.sql`: todos los datos pasan a la cuenta 1.

### Dar de alta un club a mano (licencias)

```
php scripts/crear_cuenta.php "Nombre del club" admin@club.es licencia
```

## Varios clubes en la misma instalación

Cada club cliente es una **cuenta**: sus usuarios solo ven y modifican sus propios equipos, jugadores y valoraciones.
Hay dos roles: **administrador** (gestiona usuarios, borra e importa) y **ojeador**.
Detalles de seguridad y diseño en [`docs/seguridad-y-multicuenta.md`](docs/seguridad-y-multicuenta.md).

## El motor de compatibilidad

Cada dimensión devuelve una nota de 0 a 100 según reglas diseñadas con criterio futbolístico,
y el resultado final es la media ponderada. La lógica está centralizada en `includes/motor.php`.

## Estado y limitaciones

- Los datos objetivos (edad, posición, valor de mercado) se introducen manualmente a partir de
  fuentes públicas; la valoración cualitativa (liderazgo, disciplina, compromiso, estilo) la define el club.
- Los pesos y umbrales del motor son ajustables y están calibrados a mano, no derivados de datos históricos.
- Próximos pasos: búsqueda de jugadores similares, recuperación de contraseña y registro de actividad.

---

Desarrollado por Miguel Álvarez.
