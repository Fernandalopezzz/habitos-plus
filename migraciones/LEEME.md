# Migraciones

Hábitos+ no usa una base de datos SQL. Guarda todo en un archivo JSON (`api/data/habitos.json`).

`001_estructura_inicial.json` es la estructura con la que arranca ese archivo: la versión del formato, las seis categorías por defecto y las listas vacías de hábitos y cumplimientos. Es la misma semilla que crea el backend (`semillaInicial()` en `api/src/app.php`) cuando el archivo no existe.

Si en el futuro cambia la forma de los datos, cada cambio se agrega acá como un archivo nuevo numerado (`002_...`), y se sube el número de `version`.
