<x-mail::message>
# Seus dados estão prontos

A exportação que você pediu terminou. O arquivo ZIP tem seus dados de cadastro e tudo dos estúdios de que você é dono, incluindo os arquivos enviados.

Para baixar, entre no Artzen e abra "Privacidade e dados". Por segurança, o download só funciona com você logado.

<x-mail::button :url="$url">
Baixar meus dados
</x-mail::button>

O arquivo fica disponível até {{ $export->expires_at?->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }} (horário de Brasília). Depois disso é apagado.

Se não foi você quem pediu, troque sua senha.
</x-mail::message>
