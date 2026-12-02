@php
    $name = $f['name'];
    $type = $f['type'] ?? 'text';
    $val = $f['value'] ?? null;
    $current = $val instanceof \Closure ? $val($item) : data_get($item, $name);
    if ($current === null && ! $item->exists && array_key_exists('default', $f)) { $current = $f['default']; }
    if ($current instanceof \Carbon\CarbonInterface) { $current = $current->format($type === 'time' ? 'H:i' : 'Y-m-d'); }
    if ($type === 'time' && is_string($current)) { $current = substr($current, 0, 5); }
    $value = old($name, $current);
    $required = ! empty($f['required']) && ! ($type === 'password' && $item->exists);
@endphp
<div class="col-md-{{ $type === 'textarea' ? 12 : 6 }}">
    @if($type === 'checkbox')
        <div class="form-check mt-4">
            <input type="hidden" name="{{ $name }}" value="0">
            <input class="form-check-input" type="checkbox" id="f_{{ $name }}" name="{{ $name }}" value="1" @checked((bool) $value)>
            <label class="form-check-label" for="f_{{ $name }}">{{ $f['label'] }}</label>
        </div>
    @else
        <label class="form-label" for="f_{{ $name }}">{{ $f['label'] }} @if($required)<span class="text-danger">*</span>@endif</label>
        @if($type === 'select')
            @php($opts = is_callable($f['options']) ? $f['options']() : $f['options'])
            <select class="form-select @error($name) is-invalid @enderror" id="f_{{ $name }}" name="{{ $name }}" @required($required)>
                <option value="">— pilih —</option>
                @foreach($opts as $k => $l)<option value="{{ $k }}" @selected((string) $value === (string) $k)>{{ $l }}</option>@endforeach
            </select>
        @elseif($type === 'textarea')
            <textarea class="form-control @error($name) is-invalid @enderror" id="f_{{ $name }}" name="{{ $name }}" rows="3">{{ $value }}</textarea>
        @else
            <input type="{{ $type }}" class="form-control @error($name) is-invalid @enderror" id="f_{{ $name }}" name="{{ $name }}"
                   value="{{ $type === 'password' ? '' : $value }}" @required($required) @if($type === 'password') autocomplete="new-password" @endif>
        @endif
        @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if(! empty($f['help']))<div class="form-text">{{ $f['help'] }}</div>@endif
    @endif
</div>
