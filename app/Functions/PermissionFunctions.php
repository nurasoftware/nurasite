<?php

namespace App\Functions;


class PermissionFunctions
{
    public static function check_permission($role, $permission, $post_type_id = null)
    {
        if (!(($role ?? null) || ($permission ?? null))) return false;

        $role_id = Role::where('role', $role)->value('id') ?? null;
        if (! $role_id) return false;

        if ($post_type_id)
            $permission_id = Permission::where(['permission' => $permission, 'post_type_id' => $post_type_id])->value('id') ?? null;
        else
            $permission_id = Permission::where(['permission' => $permission])->value('id') ?? null;

        if (!$permission_id) return false;

        return RolePermission::where(['role_id' => $role_id, 'permission_id' => $permission_id])->exists();
    }
}
