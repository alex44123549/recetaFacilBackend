-- Esquema RECONSTRUIDO leyendo el código (no hay respaldo del original) + recetas de prueba.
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
INSERT INTO rfrecipes (_title,_ingredients,_directions,_ner) VALUES
('Arroz con huevo','["1 taza de arroz","2 huevos","sal"]','["Cocinar el arroz","Freír los huevos","Servir"]','["arroz","huevos","sal"]'),
('Arepa con queso','["1 taza de harina de maíz","100 g de queso","agua"]','["Mezclar","Formar las arepas","Asar"]','["harina de maíz","queso","agua"]'),
('Sopa de lentejas','["1 taza de lentejas","1 papa","1 zanahoria"]','["Remojar","Cocinar","Servir"]','["lentejas","papa","zanahoria"]');
