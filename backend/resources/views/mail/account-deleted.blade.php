<x-mail::message>
# Conta excluída

Olá, {{ $name }}. Sua conta no Artzen foi excluída, como você pediu.

@if (count($workspaces) > 0)
Também foram apagados os estúdios de que você era dono, com todos os clientes, comissões, transações e arquivos:

@foreach ($workspaces as $workspace)
- {{ $workspace }}
@endforeach
@endif

Se havia assinatura paga, ela foi cancelada e não haverá novas cobranças. Os registros de pagamentos já feitos continuam no Stripe pelo prazo que a lei exige.

Se não foi você quem pediu, procure o suporte do Artzen o quanto antes.
</x-mail::message>
