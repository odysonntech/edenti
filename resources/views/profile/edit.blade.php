@extends('layouts.edenti')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="mb-4">
        <h1 class="text-3xl font-black text-zinc-950 tracking-tight">Ajustes de Perfil</h1>
        <p class="text-xs text-zinc-500 mt-1">Administra tu información personal, contraseña y preferencias de cuenta.</p>
    </div>

    <!-- Información de Perfil -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200/80 ">
        <div class="max-w-xl">
            @include('profile.partials.update-profile-information-form')
        </div>
    </div>

    <!-- Actualizar Contraseña -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200/80 ">
        <div class="max-w-xl">
            @include('profile.partials.update-password-form')
        </div>
    </div>

    <!-- Eliminar Cuenta -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-zinc-200/80 ">
        <div class="max-w-xl">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</div>
@endsection
