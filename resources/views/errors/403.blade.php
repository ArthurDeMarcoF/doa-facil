@extends('errors.layout', [
    'status' => 403,
    'title' => 'Acesso negado',
    'description' => 'Você não tem permissão para acessar esta página.',
    'icon' => 'shield',
])
