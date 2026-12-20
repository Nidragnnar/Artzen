<x-mail::message>
# Convite para a equipe

**{{ $inviter->name }}** convidou você para trabalhar no estúdio **{{ $workspace->name }}** no Artzen, como {{ $role->value === 'admin' ? 'administrador(a)' : 'integrante' }}.

<x-mail::button :url="$url">
Ver o convite
</x-mail::button>

O convite vale por 7 dias. Para aceitar, entre ou crie sua conta com este mesmo e-mail.

Se você não esperava este convite, pode ignorar esta mensagem.
</x-mail::message>
