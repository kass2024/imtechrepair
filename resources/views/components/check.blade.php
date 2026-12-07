@props(['label','name','checked' => false])
<input type="hidden" name="{{ $name }}" value="0">
<label class="check"><input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) {{ $attributes }}> <span>{{ $label }}</span></label>
