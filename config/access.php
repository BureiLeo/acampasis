<?php

return [
    'roles' => ['admin' => 'Administração', 'coordenacao' => 'Coordenação', 'secretaria' => 'Secretaria', 'tesouraria' => 'Tesouraria', 'equipe' => 'Equipe'],
    'customizable' => [
        'manage-shirts' => 'Consultar, imprimir e registrar entregas de camisetas',
        'create-camp' => 'Criar, editar, arquivar e restaurar edições',
        'delete-camp' => 'Excluir edições sem registros',
        'manage-tasks' => 'Gerenciar todas as tarefas',
        'manage-finance' => 'Consultar e alterar o financeiro',
        'manage-counts' => 'Consultar listas de inscrições',
        'create-registration' => 'Cadastrar fichas',
        'edit-registration' => 'Abrir e editar fichas, inclusive dados de saúde',
        'print-list' => 'Imprimir listas filtradas',
        'manage-invites' => 'Gerenciar links públicos',
        'manage-quadrant' => 'Consultar e distribuir o Quadrante',
        'edit-counts' => 'Alterar totais de participantes',
    ],
    'permissions' => [
        'manage-shirts' => ['admin', 'coordenacao', 'secretaria'],
        'create-camp' => ['admin', 'coordenacao'],
        'delete-camp' => ['admin'],
        'manage-users' => ['admin'],
        'create-registration' => ['admin', 'coordenacao', 'secretaria'],
        'edit-registration' => ['admin', 'coordenacao', 'secretaria'],
        'print-list' => ['admin', 'coordenacao', 'secretaria'],
        'manage-invites' => ['admin', 'coordenacao', 'secretaria'],
        'manage-quadrant' => ['admin', 'coordenacao', 'secretaria'],
        'edit-counts' => ['admin', 'coordenacao', 'secretaria'],
        'manage-counts' => ['admin', 'coordenacao', 'secretaria'],
        'manage-tasks' => ['admin', 'coordenacao', 'secretaria'],
        'manage-finance' => ['admin', 'tesouraria'],
    ],
];
