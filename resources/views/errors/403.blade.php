@extends('errors::minimal')

@section('title', 'Acceso Denegado')
@section('code', '403')
@section('message', __($exception->getMessage() ?: 'No tienes permisos para acceder a esta sección.'))
