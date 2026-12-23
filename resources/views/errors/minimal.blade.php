<x-layout :title="trim($__env->yieldContent('title'))" layout="guest">
    <p class="folio" aria-hidden="true">@yield('code')</p>
    <h1 class="page-title mt-6">@yield('message')</h1>
    <a href="{{ route('home') }}" class="btn btn-primary mt-6">Voltar para Hoje</a>
</x-layout>
