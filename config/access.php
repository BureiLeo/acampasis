<?php

return [
    'roles' => ['admin' => 'Administração', 'coordenacao' => 'Coordenação', 'secretaria' => 'Secretaria', 'tesouraria' => 'Tesouraria', 'equipe' => 'Equipe'],
    'permissions' => [
        'create-camp' => ['admin', 'coordenacao'],
        'delete-camp' => ['admin'],
        'manage-users' => ['admin'],
        'manage-counts' => ['admin', 'coordenacao', 'secretaria'],
        'manage-tasks' => ['admin', 'coordenacao', 'secretaria'],
        'manage-finance' => ['admin', 'tesouraria'],
    ],
];
