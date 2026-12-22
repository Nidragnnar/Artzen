<x-mail::message>
# Problema na cópia do banco

A cópia de segurança automática (ou o teste mensal dela) do banco do {{ config('app.name') }} ({{ config('app.url') }}) não foi feita em {{ now()->toDateTimeString() }} (UTC).

Motivo informado:

<x-mail::panel>
{{ $reason }}
</x-mail::panel>

Confira no servidor com `docker compose -f compose.prod.yaml --env-file backend/.env exec php php artisan artzen:backup`. Veja docs/publicar.md.
</x-mail::message>
