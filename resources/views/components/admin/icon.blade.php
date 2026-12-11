@props(['name', 'size' => 20, 'class' => ''])
{{-- Envoltorio del componente de iconos: el HTML lo genera App\Support\AdminIcons. --}}
{!! \App\Support\AdminIcons::svg($name, $size, $class) !!}