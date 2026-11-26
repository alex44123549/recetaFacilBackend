<?php

declare(strict_types=1);

namespace App\Models;

use App\Db;
use RedBeanPHP\R;

/** Tablas rfusuarios y rfusuarioauditoria (antes UserRepository). Mismas consultas y mismas respuestas. */
class UsuariosModel
{
    public function findByUserName($username): array
    {
        try {
            Db::conectar();
            $resultado = R::findOne('rfusuarios', '_email=?', [$username]);
            if (!$resultado) {
                return ['Code' => 404, 'Message' => 'User not found'];
            }

            return ['Code' => 200, 'Message' => 'User found', 'Data' => $resultado];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function createUser($data): array
    {
        try {
            Db::conectar();
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            $user = R::dispense('rfusuarios');
            $user->NombreUsuario = $data['username'];
            $user->Contrasena = $data['password'];
            $user->Email = $data['email'];
            R::store($user);

            return [
                'Code' => 201,
                'Message' => 'User created successfully',
                'Data' => $data['email'],
                'id' => $user->id,
            ];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function ActivateAccountUser($id): array
    {
        try {
            Db::conectar();
            $user = R::load('rfusuarios', $id);
            $user->_verificado = 1;
            R::store($user);

            return [
                'Code' => 201,
                'Message' => 'User activated successfully',
                'Id' => $user->id,
                'email' => $user->Email,
            ];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function UpdateUserPassword($pass, $id): array
    {
        try {
            Db::conectar();
            $user = R::load('rfusuarios', $id);
            $user->_contrasena = password_hash($pass, PASSWORD_DEFAULT);
            R::store($user);

            return ['Code' => 200, 'Message' => 'Password updated successfully'];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }

    public function insertUserAuditory($data): array
    {
        try {
            Db::conectar();
            $auditoria = R::dispense('rfusuarioauditoria');
            $auditoria->_id_usuario = $data;
            R::store($auditoria);

            return ['Code' => 201, 'Message' => 'User auditory regist create'];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => 'Excepcion?'];
        }
    }

    public function loginUserAuditory($id): array
    {
        try {
            Db::conectar();
            $auditoria = R::findOne('rfusuarioauditoria', '_id_usuario=?', [$id]);
            if (!$auditoria) {
                return ['Code' => 404, 'Message' => 'Usuario no encontrado'];
            }
            date_default_timezone_set('America/Bogota');
            $auditoria->_fecha_ultimo_acceso = R::isoDateTime();
            R::store($auditoria);

            return ['Code' => 200, 'Message' => 'Auditoria Actualizada'];
        } catch (\Exception $e) {
            return ['Code' => 500, 'Message' => $e->getMessage()];
        }
    }
}
