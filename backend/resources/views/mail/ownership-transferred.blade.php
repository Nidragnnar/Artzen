<x-mail::message>
# Você agora é dono do estúdio

{{ $previous->name }} passou o estúdio **{{ $workspace->name }}** para você. A partir de agora você é o dono: cuida da equipe, do plano e pode excluir o estúdio. {{ $previous->name }} continua na equipe como administrador.

Se o estúdio tem assinatura paga, ela continua no cartão de antes até alguém trocar em "Plano e uso → Gerenciar assinatura".

<x-mail::button :url="$url">
Ver a equipe
</x-mail::button>
</x-mail::message>
