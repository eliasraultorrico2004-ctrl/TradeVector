<x-layouts.app title="Reportar contenido">
    <section class="page-heading"><p class="eyebrow">Confianza y privacidad</p><h1>Reportar {{ $target === 'message' ? 'este mensaje' : 'este anuncio' }}.</h1><p>Se revisará únicamente el contenido denunciado y la explicación necesaria. No se comparte tu identidad con la persona denunciada. No adjuntes documentos, contraseñas o datos bancarios.</p></section>
    <section class="panel narrow">@if ($message)<h2>Mensaje elegido</h2><p class="preserve-text">{{ $message->body }}</p>@else<h2>{{ $listing->currentRevision->title }}</h2>@endif
        <form class="form-stack" method="POST" action="{{ $target === 'message' ? route('reports.message-store', $message->public_id) : route('reports.listing-store', $listing) }}">@csrf
            @if ($listing)<input type="hidden" name="listing_revision_id" value="{{ old('listing_revision_id', $listing->current_revision_id) }}">@endif
            <label for="report-reason">Motivo</label><select id="report-reason" name="reason_code" required><option value="">Selecciona un motivo</option>@foreach (\App\Enums\ReportReason::cases() as $reason)<option value="{{ $reason->value }}" @selected(old('reason_code') === $reason->value)>{{ $reason->label() }}</option>@endforeach</select>
            <label for="report-details">Explica lo ocurrido</label><textarea id="report-details" name="details" rows="5" minlength="10" maxlength="1000" required>{{ old('details') }}</textarea><small>Entre 10 y 1.000 caracteres. Describe el problema sin copiar el resto de la conversación o datos privados innecesarios. No se garantiza atención inmediata.</small><button class="button primary" type="submit">Enviar reporte privado</button>
        </form>
    </section>
</x-layouts.app>
