@extends('errors::minimal')

@section('title', 'Página No Encontrada')
@section('code', '404')
@section('message', __($exception->getMessage() ?: 'El recurso o la página que buscas no existe o fue movida.'))
