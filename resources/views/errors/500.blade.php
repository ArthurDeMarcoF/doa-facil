@extends('errors.layout', [
    'status' => 500,
    'title' => 'Erro interno',
    'description' => 'Não foi possível concluir sua solicitação. Tente novamente em instantes.',
    'icon' => 'alert-circle',
])
