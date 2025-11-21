# Ejecutar WeMoove Ranking con Docker

Instrucciones rápidas para levantar la página de ranking en Docker (para pruebas locales).

1) Desde PowerShell, situarse en el directorio del proyecto:

```pwsh
Set-Location 'D:\WORK\RMBCorp\WeMoove\ranking-wemoove'
```

2) Construir y levantar el contenedor:

```pwsh
docker compose up --build -d
# o, si usas docker-compose (v1):
docker-compose up --build -d
```

3) Abrir en el navegador: http://localhost:8000/

4) Para ver la posición de un usuario, añade `?user_id=ID` a la URL.

Notas:
- El archivo `.env` en este directorio se utilizará por `docker-compose` para establecer las variables de entorno.

