<x-mail::message>
# Pagamento não aprovado

A cobrança do plano **{{ $planName }}** do estúdio **{{ $workspace->name }}** não foi aprovada pelo cartão.

O plano continua ativo por enquanto, e o Stripe vai tentar cobrar de novo nos próximos dias. Para não perder os recursos do plano, atualize o cartão em "Plano e uso".

<x-mail::button :url="$url">
Atualizar o pagamento
</x-mail::button>

Nenhum dado do estúdio é apagado se o plano for encerrado.
</x-mail::message>
