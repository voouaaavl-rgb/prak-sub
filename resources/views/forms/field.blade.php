@php($value = old($name, $value ?? ''))
<div class="row"><div class="col-12 {{ ($type ?? '') === 'textarea' ? '' : 'col-lg-4' }} mb-3">
    <label for="{{ $name }}">{{ __($label) }}</label>
    @if(isset($options))
        <select class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}">
            @foreach($options as $k => $text)<option value="{{ $k }}" @selected((string) $k === (string) $value)>{{ __($text) }}</option>@endforeach
        </select>
    @elseif(($type ?? '') === 'textarea')
        <textarea class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" rows="5">{{ $value }}</textarea>
    @else
        <input type="{{ $type ?? 'text' }}" step="any" class="form-control @error($name) is-invalid @enderror" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $hint ?? '' }}">
    @endif
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div></div>
