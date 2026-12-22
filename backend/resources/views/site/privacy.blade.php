@php
    // Dado ainda não preenchido aparece destacado no rascunho
    $fill = fn (?string $value, string $placeholder) => new \Illuminate\Support\HtmlString(
        $value !== null ? e($value) : '<span class="fill">['.e($placeholder).']</span>'
    );
@endphp
@extends('site.legal', [
    'title' => 'Política de privacidade · Artzen',
    'description' => 'Como o Artzen trata os dados pessoais de artistas e dos clientes deles, conforme a LGPD.',
    'heading' => 'Política de privacidade',
    'toc' => [
        'quem' => 'Quem somos',
        'papeis' => 'Seus dados e os dos seus clientes',
        'dados' => 'Que dados tratamos',
        'finalidades' => 'Para que usamos',
        'compartilhamento' => 'Com quem compartilhamos',
        'internacional' => 'Transferência internacional',
        'retencao' => 'Por quanto tempo guardamos',
        'direitos' => 'Seus direitos',
        'cookies' => 'Cookies e armazenamento local',
        'seguranca' => 'Segurança',
        'menores' => 'Menores de idade',
        'mudancas' => 'Mudanças nesta política',
    ],
])

@section('legal')
    <section id="quem">
        <h2>Quem somos</h2>
        <p>O Artzen é um serviço on-line para artistas organizarem clientes, encomendas, tarefas, pagamentos, arquivos e portfólio. Quem responde pelo serviço é {{ $fill($legal['name'], 'nome ou razão social') }} ({{ $fill($legal['document'], 'CPF ou CNPJ') }}). Para qualquer assunto sobre seus dados, inclusive como encarregado (art. 41 da LGPD), fale com {{ $fill($legal['contact'], 'e-mail de contato') }}.</p>
    </section>

    <section id="papeis">
        <h2>Seus dados e os dos seus clientes</h2>
        <ul>
            <li><strong>Dados da sua conta</strong> (nome, e-mail, senha, plano): o Artzen decide como tratá-los e é o <strong>controlador</strong>.</li>
            <li><strong>Dados que você cadastra sobre seus clientes</strong> (nome, contato, observações, encomendas, pagamentos, arquivos): quem decide o que entra e para quê é você. Nesses dados, você é o <strong>controlador</strong> e o Artzen é o <strong>operador</strong>: guardamos e processamos só para prestar o serviço a você, seguindo as suas instruções no app.</li>
            <li>Por isso, cabe a você ter uma base legal para cadastrar seus clientes (normalmente, a execução do contrato da encomenda) e atender os pedidos deles. As ferramentas de exportar e excluir ajudam nisso.</li>
        </ul>
    </section>

    <section id="dados">
        <h2>Que dados tratamos</h2>
        <ul>
            <li><strong>Cadastro:</strong> nome, e-mail e senha (guardada só como hash; ninguém consegue lê-la).</li>
            <li><strong>Estúdio e equipe:</strong> nome do estúdio, fuso horário, moeda, quem participa, papéis, permissões e convites enviados.</li>
            <li><strong>Conteúdo que você cadastra:</strong> clientes, comissões, atualizações, tarefas, lançamentos financeiros, arquivos, portfólio e links de acompanhamento.</li>
            <li><strong>Histórico de atividades:</strong> quem fez o quê e quando dentro do estúdio, para você acompanhar a equipe e para segurança.</li>
            <li><strong>Assinatura:</strong> plano, situação e identificadores do Stripe. Os dados do cartão são digitados direto no Stripe; o Artzen nunca os recebe.</li>
            <li><strong>Dados técnicos:</strong> endereço IP e informações do navegador nos registros do servidor, usados contra abuso e para corrigir erros.</li>
        </ul>
        <p>Não usamos ferramentas de análise de comportamento, anúncios nem rastreadores de terceiros.</p>
    </section>

    <section id="finalidades">
        <h2>Para que usamos</h2>
        <ul>
            <li><strong>Prestar o serviço</strong> que você contratou (execução de contrato, art. 7º, V): manter sua conta, guardar seus dados, mostrar o portfólio público e os links que você cria.</li>
            <li><strong>Enviar e-mails do serviço:</strong> convites de equipe, avisos de atribuição, exportação pronta, problemas de pagamento e confirmação de exclusão. Não enviamos propaganda.</li>
            <li><strong>Cobrar a assinatura</strong> e cumprir obrigações fiscais e contábeis (art. 7º, II).</li>
            <li><strong>Segurança e prevenção de fraude</strong> (legítimo interesse, art. 7º, IX): limitar tentativas de login, registrar atividades e investigar abusos.</li>
            <li><strong>Exercício de direitos</strong> em processos, quando necessário (art. 7º, VI).</li>
        </ul>
    </section>

    <section id="compartilhamento">
        <h2>Com quem compartilhamos</h2>
        <p>Não vendemos nem alugamos dados. Compartilhamos só o necessário com:</p>
        <ul>
            <li><strong>Stripe</strong>, que processa os pagamentos da assinatura.</li>
            <li><strong>Provedor de e-mail</strong>, que entrega as mensagens do serviço: {{ $fill(null, 'nome do provedor') }}.</li>
            <li><strong>Provedor de hospedagem e armazenamento</strong>, onde ficam o banco de dados e os arquivos: {{ $fill(null, 'nome do provedor') }}.</li>
            <li><strong>Pessoas que você autoriza:</strong> a sua equipe, os clientes com quem você compartilha um link de acompanhamento e qualquer visitante do portfólio que você publicar.</li>
            <li><strong>Autoridades</strong>, quando a lei ou uma ordem judicial obrigar.</li>
        </ul>
    </section>

    <section id="internacional">
        <h2>Transferência internacional</h2>
        <p>O Stripe e, conforme a hospedagem escolhida, outros fornecedores processam dados fora do Brasil. Isso acontece com as garantias previstas no art. 33 da LGPD, como cláusulas contratuais de proteção de dados oferecidas por esses fornecedores.</p>
    </section>

    <section id="retencao">
        <h2>Por quanto tempo guardamos</h2>
        <ul>
            <li><strong>Conta e conteúdo:</strong> enquanto a conta existir. Itens que você exclui podem continuar guardados como excluídos até a conta ser excluída.</li>
            <li><strong>Ao excluir a conta</strong> (Configurações → Privacidade e dados): apagamos na hora a conta, os estúdios de que você é dono e os arquivos deles. Nos estúdios de outras pessoas, o que você fez lá continua, porque o trabalho é delas.</li>
            <li><strong>Arquivo de exportação:</strong> fica disponível por {{ $exportDays }} dias e depois é apagado.</li>
            <li><strong>Registros de pagamento:</strong> ficam no Stripe e conosco pelo prazo exigido pela legislação fiscal, mesmo depois da exclusão.</li>
            <li><strong>Registros do servidor:</strong> {{ $fill(null, 'prazo dos registros e das cópias de segurança') }}.</li>
        </ul>
    </section>

    <section id="direitos">
        <h2>Seus direitos</h2>
        <p>Pela LGPD (art. 18) você pode confirmar se tratamos seus dados, acessá-los, corrigi-los, pedir a portabilidade, a eliminação, informações sobre compartilhamento e revisar consentimentos. No próprio app:</p>
        <ul>
            <li><strong>Corrigir:</strong> os dados do estúdio, dos clientes e das encomendas você edita no app. Para corrigir o nome ou o e-mail da conta, escreva para o contato abaixo.</li>
            <li><strong>Acessar e levar seus dados:</strong> Configurações → Privacidade e dados → Gerar arquivo (ZIP com tudo).</li>
            <li><strong>Eliminar:</strong> Configurações → Privacidade e dados → Excluir conta.</li>
        </ul>
        <p>Para o resto, escreva para {{ $fill($legal['contact'], 'e-mail de contato') }}. Respondemos em até 15 dias. Se um cliente seu pedir algo sobre os dados dele, quem responde é você; podemos ajudar com as ferramentas do app. Você também pode reclamar à Autoridade Nacional de Proteção de Dados (ANPD).</p>
    </section>

    <section id="cookies">
        <h2>Cookies e armazenamento local</h2>
        <p>Usamos só o necessário para o serviço funcionar, por isso não pedimos consentimento para cookies:</p>
        <ul>
            <li><strong>Cookie de sessão</strong>, que mantém você conectado, e <strong>cookie de proteção</strong> contra envio de formulários por outros sites (XSRF).</li>
            <li><strong>Armazenamento local do navegador</strong> com preferências: tema claro ou escuro, último estúdio aberto e modo de visualização da Work Queue.</li>
        </ul>
        <p>As fontes do site ficam no nosso próprio servidor: abrir o Artzen não avisa nenhum outro serviço.</p>
    </section>

    <section id="seguranca">
        <h2>Segurança</h2>
        <p>Senhas com hash, conexões cifradas em produção, isolamento entre estúdios verificado por testes automáticos, arquivos privados só por links temporários, limites de tentativas e registro de atividades. Nenhum sistema é infalível; se houver um incidente que traga risco relevante, avisaremos você e a ANPD, como manda a lei.</p>
    </section>

    <section id="menores">
        <h2>Menores de idade</h2>
        <p>O Artzen é para maiores de 18 anos ou para quem tem autorização dos responsáveis, como prevê o art. 14 da LGPD.</p>
    </section>

    <section id="mudancas">
        <h2>Mudanças nesta política</h2>
        <p>Se mudarmos algo importante, avisaremos por e-mail ou no app antes de valer. A data no topo mostra a versão atual.</p>
    </section>
@endsection
