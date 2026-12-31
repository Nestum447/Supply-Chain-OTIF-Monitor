# Torre de Control Logístico | Executive BI Analytics

Dashboard ejecutivo en **Dark Mode** inspirado en herramientas modernas de Business Intelligence para el **monitoreo de despachos, valor de carga movilizada y cumplimiento OTIF (On-Time In-Full)**.

---

## 🎯 Características Visuales y Analíticas

* **Cabecera BI y Filtro Dinámico por Ruta:** Píldoras interactivas para segmentar métricas y gráficos por corredor logístico (*Norte, Central, Occidente, Oriente, Sur*).
* **Cajón Desplegable de Importación CSV:** Permite cargar nuevos manifiestos con opción de reemplazar o anexar registros en SQLite al instante.
* **Tarjetas KPI con Indicador Live:** Cumplimiento OTIF Global (%), Valor de Carga Movilizada ($), Órdenes Activas y Alertas de Retraso.
* **Visualizaciones Duales (Chart.js):**
  * Gráfico de línea con área degradada para la evolución diaria de valor movilizado.
  * Gráfico de dona (*Doughnut*) para la distribución porcentual por estado operativo.
* **Ranking Top 5 y Bitácora Interactiva:** Listado de los 5 despachos de mayor valor, formulario lateral de alta rápida y tabla con eliminación individual (`✕`) y exportación a CSV.

---

## 📂 Estructura del Repositorio

```text
├── Dockerfile             # Contenedor Apache + PHP 8.2 + SQLite
├── index.php              # Interfaz Executive BI Dark Mode y gráficos Chart.js
├── acciones.php           # Importación CSV (reemplazar/anexar), altas, bajas y exportación
├── db.php                 # Conexión PDO SQLite y precarga de 10 despachos de ejemplo
├── ejemplo_despachos.csv  # Plantilla CSV lista para importar
└── README.md              # Documentación del proyecto
```

---

## 🚀 Ejecución Local con Docker

```bash
docker build -t torre-control-bi .
docker run -p 8080:80 torre-control-bi
```
Abrir en el navegador: `http://localhost:8080`
