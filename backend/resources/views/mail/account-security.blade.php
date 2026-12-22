<x-mail::message>
# {{ $kind === 'password' ? 'Senha trocada' : 'E-mail trocado' }}

Olá, {{ $name }}.
@if ($kind === 'password')
A senha da sua conta no Artzen acabou de ser trocada. Quem estava conectado em outros aparelhos precisa entrar de novo.

Se foi você, não precisa fazer nada. Se não foi, crie uma nova senha agora: o link chega neste e-mail.

<x-mail::button :url="$url">
Criar nova senha
</x-mail::button>
@else
O e-mail da sua conta no Artzen passou a ser **{{ $newEmail }}**. Este endereço não recebe mais os avisos da conta.

Se foi você, não precisa fazer nada. Se não foi, responda o suporte do Artzen o quanto antes pelo endereço {{ $url }}.
@endif
</x-mail::message>
