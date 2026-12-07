@props(['name', 'label', 'type' => 'text', 'value' => null, 'bag' => 'default'])
<div class="mb-3">
    <label for="{{ $attributes->get('id', $name) }}" class="form-label">{{ $label }}</label>
    <div class="position-relative">
        <input type="{{ $type }}" name="{{ $name }}"
            @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
            {{ $attributes->merge(['id' => $name])->class(['form-control', 'is-invalid' => $errors->getBag($bag)->has($name), 'pe-5' => $type === 'password']) }}>
        @if ($type === 'password')
            <button type="button" class="btn btn-link position-absolute end-0 top-0 text-muted password-addon" aria-label="Tampilkan password"><i class="ri-eye-fill"></i></button>
        @endif
    </div>
    @foreach ($errors->getBag($bag)->get($name) as $message)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @endforeach
</div>
