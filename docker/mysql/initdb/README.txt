Ficheros SQL que se cargarán al levantar Docker.

En caso de no usar Docker, se pueden importar a mano.

Listado de ficheros:

- basic_tables.sql: tablas básicas necesarias para el funcionamiento normal del framework.
- sales_example.sql_: datos de ejemplo. Para la primera inicialización de MySQL,
  renombrar a sales_example.sql para que Docker lo ejecute tras basic_tables.sql.
  Si la base ya está inicializada y aún no tiene las tablas de ejemplo, importar
  el fichero de ventas manualmente.

En una base existente que aún no tenga la tabla password_resets, ejecuta solo el
bloque CREATE TABLE de password_resets al final de basic_tables.sql. El fichero
completo borra y vuelve a crear la base de datos.
