<x-mail::message>
# {{ $change ? 'Confirme seu novo e-mail' : 'Confirme seu e-mail' }}

Olá, {{ $name }}. {{ $change ? 'Para passar a usar este endereço na sua conta do Artzen, confirme pelo botão abaixo. Até lá, o e-mail antigo continua valendo.' : 'Falta só confirmar que este e-mail é seu. É por ele que chegam os avisos e o link para criar uma nova senha.' }}

<x-mail::button :url="$url">
Confirmar e-mail
</x-mail::button>

O link vale por {{ $hours }} horas. Se não foi você, ignore esta mensagem.
</x-mail::message>
