# Torre de Control Logístico (Supply Chain & OTIF Monitor)

Aplicación web ejecutiva en **Dark Mode** diseñada para la **trazabilidad operativa de despachos, monitoreo de cumplimiento OTIF (On-Time In-Full) y evaluación de transportistas**.

---

## 🎯 Propósito del Proyecto (Caso de Uso)

En operaciones de distribución y cadena de suministro, detectar a tiempo los pedidos retrasados y medir objetivamente el desempeño de cada operador logístico es clave para proteger el nivel de servicio al cliente. Esta herramienta permite:

* **Visualizar el flujo operativo (Pipeline):** Monitorea órdenes *En Preparación*, *En Tránsito*, *Entregadas* y *Alertas de Retraso* con filtrado interactivo en un clic.
* **Calcular automáticamente el indicador OTIF:** Evalúa si cada orden cerrada o vencida cumplió simultáneamente con la fecha prometida (*On-Time*) y la entrega completa (*In-Full*).
* **Comparar transportistas:** Gráfico interactivo de doble eje que contrasta el porcentaje de cumplimiento OTIF frente al volumen de órdenes asignadas por operador.

---

## 🛠️ Stack Tecnológico y Arquitectura

* **Backend:** PHP 8.2 con PDO, cálculo automático de desviaciones con `DateTime` y consultas preparadas.
* **Base de Datos:** SQLite embebido con inicialización automática y 10 órdenes de despacho de ejemplo precargadas.
* **Frontend:** Interfaz ejecutiva *Dark Mode* responsiva con gráficos interactivos mediante **Chart.js**.
* **Despliegue:** Contenedor Docker (`php:8.2-apache`) listo para despliegue continuo en **Render**.

---

## 📂 Estructura del Repositorio

```text
├── Dockerfile             # Configuración Apache + PHP 8.2 + extensión SQLite
├── index.php              # Torre de Control Dark Mode, pipeline de estados, KPIs y Chart.js
├── acciones.php           # Importación CSV, altas manuales y exportación de reporte OTIF
├── db.php                 # Conexión PDO SQLite y precarga de despachos de ejemplo
├── ejemplo_despachos.csv  # Archivo CSV de prueba listo para importar
└── README.md              # Documentación técnica y operativa
```

---

## 🚀 Ejecución Local

### Con Docker
```bash
docker build -t supply-chain-tower .
docker run -p 8080:80 supply-chain-tower
```
Abrir en el navegador: `http://localhost:8080`

### Con PHP local
```bash
php -S localhost:8000
```
