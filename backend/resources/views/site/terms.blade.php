@php
    // Dado ainda não preenchido aparece destacado no rascunho
    $fill = fn (?string $value, string $placeholder) => new \Illuminate\Support\HtmlString(
        $value !== null ? e($value) : '<span class="fill">['.e($placeholder).']</span>'
    );
@endphp
@extends('site.legal', [
    'title' => 'Termos de uso · Artzen',
    'description' => 'Regras de uso do Artzen: conta, planos, pagamentos, conteúdo, portfólio e encerramento.',
    'heading' => 'Termos de uso',
    'toc' => [
        'aceite' => 'Aceite',
        'servico' => 'O serviço',
        'conta' => 'Sua conta',
        'planos' => 'Planos e pagamento',
        'conteudo' => 'Seu conteúdo',
        'publico' => 'Portfólio e links públicos',
        'uso' => 'Uso aceitável',
        'equipe' => 'Equipes',
        'disponibilidade' => 'Disponibilidade',
        'responsabilidade' => 'Responsabilidade',
        'encerramento' => 'Encerramento',
        'mudancas' => 'Mudanças',
        'lei' => 'Lei e foro',
    ],
])

@section('legal')
    <section id="aceite">
        <h2>Aceite</h2>
        <p>Estes termos valem entre você e {{ $fill($legal['name'], 'nome ou razão social') }} ({{ $fill($legal['document'], 'CPF ou CNPJ') }}), responsável pelo Artzen. Ao criar uma conta, você declara que leu e aceita estes termos e a <a href="{{ route('site.privacy') }}">Política de privacidade</a>. Se usar o Artzen em nome de uma empresa, você declara ter poderes para isso.</p>
    </section>

    <section id="servico">
        <h2>O serviço</h2>
        <p>O Artzen é uma ferramenta on-line para organizar clientes, comissões, tarefas, finanças, arquivos e portfólio. Os pagamentos de encomendas que você registra no Financeiro são anotações suas: o Artzen não recebe, guarda nem transfere dinheiro entre você e seus clientes.</p>
    </section>

    <section id="conta">
        <h2>Sua conta</h2>
        <ul>
            <li>Você precisa ter 18 anos ou autorização dos responsáveis.</li>
            <li>Informe dados verdadeiros e guarde sua senha. O que for feito com a sua conta é responsabilidade sua.</li>
            <li>Se perceber uso indevido, avise pelo contato {{ $fill($legal['contact'], 'e-mail de contato') }}.</li>
        </ul>
    </section>

    <section id="planos">
        <h2>Planos e pagamento</h2>
        <ul>
            <li>O plano Free é gratuito, com os limites mostrados em <a href="{{ route('site.home') }}#planos">Planos</a>. Os planos pagos são assinaturas mensais, cobradas em dólar (US$) pelo Stripe, renovadas automaticamente até você cancelar.</li>
            <li>O teste grátis do Pro não pede cartão e acaba sozinho no prazo indicado; depois, o estúdio volta ao Free se você não assinar.</li>
            <li>Você cancela quando quiser em Plano e uso. O plano continua até o fim do período já pago, sem reembolso proporcional, salvo quando a lei exigir.</li>
            <li>Se o pagamento falhar, avisamos; se continuar sem pagamento, o estúdio volta ao Free. Nenhum dado é apagado por isso; você só não consegue criar itens além dos limites do Free até voltar a um plano pago ou ficar dentro deles.</li>
            <li>Preços e limites podem mudar; avisaremos antes, e a mudança vale a partir da renovação seguinte.</li>
            <li>Impostos: {{ $fill(null, 'tratamento de impostos e nota fiscal') }}.</li>
        </ul>
    </section>

    <section id="conteudo">
        <h2>Seu conteúdo</h2>
        <ul>
            <li>Suas artes, arquivos e dados continuam seus. Você nos dá apenas a permissão necessária para guardar, processar e exibir esse conteúdo do jeito que você configurar no app (por exemplo, no portfólio público).</li>
            <li>Você garante que tem direito de usar o que envia e que pode cadastrar os dados dos seus clientes. Sobre esses dados, veja a <a href="{{ route('site.privacy') }}#papeis">Política de privacidade</a>.</li>
            <li>Você pode baixar tudo a qualquer momento em Configurações → Privacidade e dados.</li>
        </ul>
    </section>

    <section id="publico">
        <h2>Portfólio e links públicos</h2>
        <p>O portfólio publicado e os links de acompanhamento podem ser abertos por qualquer pessoa que tenha o endereço. Você escolhe o que fica visível e pode despublicar o portfólio ou revogar um link quando quiser. Não publique dados pessoais de clientes sem autorização deles.</p>
    </section>

    <section id="uso">
        <h2>Uso aceitável</h2>
        <p>Não é permitido usar o Artzen para:</p>
        <ul>
            <li>publicar ou guardar conteúdo ilegal, que viole direitos autorais de terceiros, ou de abuso sexual infantil;</li>
            <li>assediar pessoas, enviar spam ou se passar por outra pessoa;</li>
            <li>distribuir vírus ou tentar acessar dados de outros estúdios;</li>
            <li>sobrecarregar o serviço de propósito ou contornar limites dos planos.</li>
        </ul>
        <p>Podemos remover conteúdo e suspender contas que descumpram estas regras, avisando o motivo quando a lei permitir.</p>
    </section>

    <section id="equipe">
        <h2>Equipes</h2>
        <p>O dono do estúdio decide quem participa e o que cada pessoa pode fazer. O conteúdo do estúdio pertence ao estúdio: quem sai da equipe deixa de ter acesso, e o que fez lá continua no estúdio. O dono pode passar o estúdio para outra pessoa da equipe.</p>
    </section>

    <section id="disponibilidade">
        <h2>Disponibilidade</h2>
        <p>Trabalhamos para manter o Artzen no ar e seus dados seguros, mas o serviço é oferecido como está, sem garantia de funcionar sem interrupções. Paradas para manutenção serão avisadas quando possível. Recomendamos baixar seus dados de tempos em tempos.</p>
    </section>

    <section id="responsabilidade">
        <h2>Responsabilidade</h2>
        <p>Não respondemos por negócios entre você e seus clientes, por conteúdo que você publicar nem por perdas indiretas, como lucros cessantes. Nos demais casos, nossa responsabilidade fica limitada ao valor que você pagou ao Artzen nos 12 meses anteriores ao problema. Nada disso afasta direitos que o Código de Defesa do Consumidor garanta a você.</p>
    </section>

    <section id="encerramento">
        <h2>Encerramento</h2>
        <p>Você pode excluir a conta a qualquer momento em Configurações → Privacidade e dados; a assinatura paga é cancelada junto. Se encerrarmos o serviço, avisaremos com pelo menos 30 dias de antecedência para você baixar seus dados.</p>
    </section>

    <section id="mudancas">
        <h2>Mudanças</h2>
        <p>Podemos atualizar estes termos. Mudanças importantes serão avisadas por e-mail ou no app antes de valer; continuar usando depois disso significa aceitar a nova versão.</p>
    </section>

    <section id="lei">
        <h2>Lei e foro</h2>
        <p>Estes termos seguem a lei brasileira. Fica eleito o foro de {{ $fill($legal['forum'], 'cidade/UF') }}, ressalvado o direito do consumidor de propor ação no foro do seu domicílio.</p>
    </section>
@endsection
