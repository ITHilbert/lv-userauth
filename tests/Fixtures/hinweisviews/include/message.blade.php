{{-- Meldungs-View einer Anwendung, die `warning` selbst ausgibt (Gegenstück ohne Ausgabe: Fixtures/views) --}}
@if (session('warning'))
    <div class="alert alert-warning">{{ session('warning') }}</div>
@endif
