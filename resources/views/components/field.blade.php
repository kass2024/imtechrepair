@props(['label', 'name', 'value' => null, 'type' => 'text'])
<label class="field">{{ $label }}
    @if($type === 'textarea')
        <textarea name="{{ $name }}" {{ $attributes }}>{{ old($name, $value) }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" @if(!in_array($type, ['password','file'])) value="{{ old($name, $value) }}" @endif {{ $attributes }}>
    @endif
    @error($name)<small class="text-error">{{ $message }}</small>@enderror
</label>
