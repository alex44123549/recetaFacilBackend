-- DATOS DE PRUEBA. Usuarios ana y luis, verificados, clave Receta123* (solo local).
SET NAMES utf8mb4;
INSERT INTO rfusuarios (_nombre_usuario, _email, _contrasena, _verificado) VALUES
  ("ana", "ana@example.com", "$2y$12$zXlBKknXQdk1JuXhXk3ho.D7CCxy5WpbTL.FkAGgr9UeFST8Qo7/C", 1),
  ("luis", "luis@example.com", "$2y$12$zXlBKknXQdk1JuXhXk3ho.D7CCxy5WpbTL.FkAGgr9UeFST8Qo7/C", 1);
INSERT INTO rfusuarioauditoria (_id_usuario) SELECT id FROM rfusuarios;
