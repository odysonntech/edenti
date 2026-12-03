@extends('errors::minimal')

@section('title', 'Demasiadas Peticiones')
@section('code', '429')
@section('message', 'Has realizado demasiadas solicitudes en poco tiempo. Espera unos segundos e inténtalo de nuevo.')
