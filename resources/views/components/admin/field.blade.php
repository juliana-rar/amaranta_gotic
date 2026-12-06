@props([
    'name',
    'label',
    'value' => '',
    'type' => 'text',
    'rows' => 4,
    'placeholder' => '',
    'hint' => null,
    'required' => false,
])

@php($id = preg_replace('/[^A-Za-z0-9_-]/', '_', $name))

@if($type === 'checkbox')
    <label class="adm-check" for="{{ $id }}">
        <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $value)) {{ $attributes }}>
        <span class="adm-check__box" aria-hidden="true"><x-admin.icon name="check" :size="13" /></span>
        <span class="adm-check__label">{{ $label }}</span>
    </label>
    @error($name)<p class="adm-error">{{ $message }}</p>@enderror
@else
    <div class="adm-field {{ $type === 'textarea' ? 'adm-field--full' : '' }}">
        <label for="{{ $id }}">
            {{ $label }}
            @if($required)<span class="adm-req" aria-hidden="true">*</span>@endif
        </label>

        @if($type === 'textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}"
                      class="adm-textarea" {{ $attributes }}>{{ old($name, $value) }}</textarea>
        @elseif($type === 'file')
            <input id="{{ $id }}" type="file" name="{{ $name }}" class="adm-file-input" {{ $attributes }}>
        @elseif($type === 'select')
            <select id="{{ $id }}" name="{{ $name }}" class="adm-select" {{ $attributes }}>
                {{ $slot }}
            </select>
        @else
            <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : old($name, $value) }}"
                   placeholder="{{ $placeholder }}" class="adm-input" {{ $attributes }}>
        @endif

        @if($hint)
            <p class="adm-hint">{{ $hint }}</p>
        @endif
        @error($name)<p class="adm-error">{{ $message }}</p>@enderror
    </div>
@endif
