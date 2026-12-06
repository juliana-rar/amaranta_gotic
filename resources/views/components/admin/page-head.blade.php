@props(['title', 'subtitle' => null, 'eyebrow' => null])

@if(isset($actions) && $actions->isNotEmpty())
    <header class="adm-page-head">
        <div class="adm-page-head__actions">{{ $actions }}</div>
    </header>
@endif
