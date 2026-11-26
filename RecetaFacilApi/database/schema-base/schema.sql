-- Estructura de Receta Fácil, RECONSTRUIDA leyendo el código (no hay respaldo de la base original).
-- Los cambios de aquí en adelante van en database/migrations/AAAA-MM-DD_descripcion.sql.
SET NAMES utf8mb4;
CREATE TABLE rfusuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, _nombre_usuario VARCHAR(191), _email VARCHAR(191) UNIQUE,
  _contrasena VARCHAR(255), _verificado TINYINT NOT NULL DEFAULT 0);
CREATE TABLE rfusuarioauditoria (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, _id_usuario INT UNSIGNED,
  _fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP, _fecha_ultimo_acceso DATETIME NULL);
CREATE TABLE rfrecipes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, _title VARCHAR(255), _ingredients TEXT, _directions TEXT, _ner TEXT);
CREATE TABLE rfrecetas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, _id_recipe INT UNSIGNED, _id_usuario INT UNSIGNED,
  _guardada TINYINT NOT NULL DEFAULT 0, _fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE rfcoleccionrecetas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, _nombre VARCHAR(191), _id_receta INT UNSIGNED, _id_usuario INT UNSIGNED,
  _fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE rfcoleccionrecetas_details (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, id_collect_recipe INT UNSIGNED, id_recipe INT UNSIGNED);
CREATE TABLE rfingredients (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, _nombre VARCHAR(191));
