@extends('errors.layout', [
    'status' => 429,
    'title' => 'Limite de tentativas atingido',
    'description' => 'Aguarde alguns instantes e tente novamente.',
    'icon' => 'clock',
])
