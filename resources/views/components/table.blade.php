<div class="table-responsive">
    <table {{ $attributes->class('table table-hover align-middle mb-0') }}>
        <thead class="table-light">{{ $head }}</thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
