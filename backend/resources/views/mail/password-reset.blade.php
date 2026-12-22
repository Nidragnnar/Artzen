<x-mail::message>
# Crie uma nova senha

Olá, {{ $name }}. Recebemos um pedido para criar uma nova senha para a sua conta no Artzen.

<x-mail::button :url="$url">
Criar nova senha
</x-mail::button>

O link vale por {{ $minutes }} minutos e só funciona uma vez. Se não foi você, ignore esta mensagem: sua senha continua a mesma.
</x-mail::message>
