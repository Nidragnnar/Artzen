<x-mail::message>
# {{ $kind === 'commission' ? 'Nova comissão para você' : 'Nova tarefa para você' }}

{{ $actor ?? 'Alguém da equipe' }} colocou você como responsável {{ $kind === 'commission' ? 'pela comissão' : 'pela tarefa' }} **{{ $title }}** no estúdio **{{ $workspace }}**.

<x-mail::button :url="$url">
{{ $kind === 'commission' ? 'Ver a comissão' : 'Ver a tarefa' }}
</x-mail::button>
</x-mail::message>
