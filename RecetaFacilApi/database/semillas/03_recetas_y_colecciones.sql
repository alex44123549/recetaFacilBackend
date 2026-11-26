-- DATOS DE PRUEBA. Recetas consultadas/guardadas y colecciones de ana y luis; fechas relativas a la carga.
SET NAMES utf8mb4;
SET @ana := (SELECT id FROM rfusuarios WHERE _email = 'ana@example.com');
SET @luis := (SELECT id FROM rfusuarios WHERE _email = 'luis@example.com');
-- Recetas consultadas (_guardada = 0) y guardadas (_guardada = 1), repartidas en la semana y antes
CREATE TEMPORARY TABLE plan (titulo VARCHAR(191), usuario INT, guardada TINYINT, horas INT);
INSERT INTO plan VALUES
  ('Arroz con pollo', 1, 1, 2), ('Huevos pericos', 1, 1, 5), ('Arepa con queso', 1, 1, 9),
  ('Sancocho de pollo', 1, 1, 26), ('Ajiaco', 1, 1, 30), ('Carne guisada', 1, 1, 50),
  ('Pollo al limón', 1, 1, 55), ('Panqueques', 1, 1, 74), ('Avena con banano', 1, 1, 80),
  ('Arroz con leche', 1, 1, 98), ('Brownie', 1, 1, 120), ('Torta de banano', 1, 1, 150),
  ('Lentejas guisadas', 1, 1, 400), ('Patacones', 1, 1, 700),
  ('Guacamole', 1, 0, 1), ('Pasta boloñesa', 1, 0, 3), ('Crema de zapallo', 1, 0, 8),
  ('Camarones al ajillo', 1, 0, 28), ('Chili con carne', 1, 0, 52), ('Tostadas francesas', 1, 0, 77),
  ('Pescado al horno', 1, 0, 101), ('Batido de fresa', 1, 0, 140), ('Ensalada de atún', 1, 0, 300),
  ('Puré de papa', 1, 0, 900),
  ('Fríjoles guisados', 2, 1, 4), ('Espagueti con salsa de tomate', 2, 1, 30), ('Hamburguesa casera', 2, 1, 60),
  ('Arroz con coco', 2, 0, 6), ('Papas al horno', 2, 0, 40);
UPDATE plan SET usuario = IF(usuario = 1, @ana, @luis);

INSERT INTO rfrecetas (_id_recipe, _id_usuario, _guardada, _fecha_registro)
  SELECT r.id, p.usuario, p.guardada, NOW() - INTERVAL p.horas HOUR
  FROM plan p JOIN rfrecipes r ON r._title = p.titulo;

-- Colecciones con recetas guardadas del mismo usuario
CREATE TEMPORARY TABLE plan_col (nombre VARCHAR(191), usuario INT, titulo VARCHAR(191), horas INT);
INSERT INTO plan_col VALUES
  ('Almuerzos', 1, 'Arroz con pollo', 1), ('Almuerzos', 1, 'Sancocho de pollo', 1), ('Almuerzos', 1, 'Ajiaco', 1),
  ('Almuerzos', 1, 'Carne guisada', 1), ('Almuerzos', 1, 'Pollo al limón', 1),
  ('Desayunos', 1, 'Huevos pericos', 30), ('Desayunos', 1, 'Arepa con queso', 30),
  ('Desayunos', 1, 'Panqueques', 30), ('Desayunos', 1, 'Avena con banano', 30),
  ('Postres', 1, 'Arroz con leche', 200), ('Postres', 1, 'Brownie', 200), ('Postres', 1, 'Torta de banano', 200),
  ('Rápidas', 2, 'Espagueti con salsa de tomate', 20), ('Rápidas', 2, 'Hamburguesa casera', 20);
UPDATE plan_col SET usuario = IF(usuario = 1, @ana, @luis);

INSERT INTO rfcoleccionrecetas (_nombre, _id_receta, _id_usuario, _fecha_registro)
  SELECT nombre, NULL, usuario, NOW() - INTERVAL MIN(horas) HOUR FROM plan_col GROUP BY nombre, usuario;

INSERT INTO rfcoleccionrecetas_details (id_collect_recipe, id_recipe)
  SELECT c.id, rr.id
  FROM plan_col pc
  JOIN rfcoleccionrecetas c ON c._nombre = pc.nombre AND c._id_usuario = pc.usuario
  JOIN rfrecipes r ON r._title = pc.titulo
  JOIN rfrecetas rr ON rr._id_recipe = r.id AND rr._id_usuario = pc.usuario AND rr._guardada = 1;
