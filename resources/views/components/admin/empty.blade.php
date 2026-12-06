@props(['icon' => 'sparkles', 'title', 'text' => null])

<div class="adm-empty">
    <span class="adm-empty__icon"><x-admin.icon :name="$icon" :size="22" /></span>
    <h3>{{ $title }}</h3>
    @if($text)
        <p>{{ $text }}</p>
    @endif
    @if(isset($actions) && $actions->isNotEmpty())
        <div class="adm-empty__actions">{{ $actions }}</div>
    @endif
</div>
