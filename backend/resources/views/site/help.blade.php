@extends('site.layout', [
    'title' => 'Ajuda · Artzen',
    'description' => 'Guia do Artzen: primeiros passos, comissões, Work Queue, financeiro, arquivos, portfólio, links para clientes e planos.',
])

@section('style')
    .doc { display: grid; gap: 40px; grid-template-columns: 220px minmax(0, 1fr); padding-top: 48px; padding-bottom: 72px; }
    .toc { position: sticky; top: 88px; align-self: start; font-size: 14px; }
    .toc ol { list-style: none; padding: 0; margin: 12px 0 0; display: grid; gap: 2px; }
    .toc a { display: block; padding: 6px 10px; border-radius: 8px; color: var(--muted); text-decoration: none; }
    .toc a:hover, .toc a:focus-visible { color: var(--text); background: var(--surface); }
    article.guide h1 { font-size: clamp(28px, 5vw, 40px); }
    article.guide > p.lead { color: var(--muted); font-size: 17px; margin: 12px 0 8px; }
    article.guide section { padding: 32px 0 0; scroll-margin-top: 80px; }
    article.guide h2 { font-size: 22px; margin-bottom: 12px; }
    article.guide p, article.guide li { color: #d1d5db; }
    article.guide ul, article.guide ol { padding-left: 20px; display: grid; gap: 6px; }
    article.guide strong { color: var(--text); }
    .note { border-left: 3px solid var(--brand); background: var(--surface); padding: 12px 16px; border-radius: 0 10px 10px 0; color: var(--muted); }
    .plans { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-top: 8px; }
    .plan { display: flex; flex-direction: column; gap: 8px; padding: 16px; }
    .plan h3 { font-size: 16px; } .plan__head { display: flex; justify-content: space-between; gap: 8px; }
    .tag { font-size: 12px; padding: 2px 8px; border-radius: 999px; background: var(--surface-2); color: var(--muted); }
    .price { margin: 0; font-weight: 600; font-size: 20px; } .price .muted { font-size: 14px; font-weight: 400; }
    .plan ul { margin: 0; font-size: 14px; } .plans-note { font-size: 14px; }
    @media (max-width: 860px) { .doc { grid-template-columns: 1fr; } .toc { position: static; } }
@endsection

@section('content')
    <div class="wrap doc">
        <nav class="toc" aria-label="{{ __('Nesta página') }}">
            <strong>{{ __('Nesta página') }}</strong>
            <ol>
                <li><a href="#comecar">{{ __('Primeiros passos') }}</a></li>
                <li><a href="#comissoes">{{ __('Comissões') }}</a></li>
                <li><a href="#work-queue">{{ __('Work Queue') }}</a></li>
                <li><a href="#financeiro">{{ __('Financeiro') }}</a></li>
                <li><a href="#arquivos">{{ __('Arquivos') }}</a></li>
                <li><a href="#portfolio">{{ __('Portfólio') }}</a></li>
                <li><a href="#portal">{{ __('Links para clientes') }}</a></li>
                <li><a href="#planos">{{ __('Planos e limites') }}</a></li>
                <li><a href="#equipe">{{ __('Equipe') }}</a></li>
                <li><a href="#privacidade">{{ __('Privacidade e dados') }}</a></li>
            </ol>
        </nav>

        <article class="guide">
            <h1>{{ __('Guia do Artzen') }}</h1>
            <p class="lead">{{ __('Tudo o que você precisa para organizar suas encomendas, em linguagem simples.') }}</p>

            <section id="comecar">
                <h2>{{ __('Primeiros passos') }}</h2>
                <ol>
                    <li>{{ __('Crie sua conta em') }} <a href="/register">{{ __('Criar conta') }}</a>. {{ __('Seu estúdio já nasce pronto, no plano Free.') }}</li>
                    <li>{{ __('Na Visão geral, a lista "Primeiros passos" mostra o que falta: cadastrar um cliente, criar uma comissão, registrar um pagamento, enviar um arquivo e publicar o portfólio.') }}</li>
                    <li>{{ __('Em Configurações, ajuste o nome do estúdio, a moeda padrão (BRL ou USD) e o fuso horário usado nos prazos.') }}</li>
                </ol>
            </section>

            <section id="comissoes">
                <h2>{{ __('Comissões') }}</h2>
                <p>{{ __('Cada comissão tem cliente, preço, moeda, prazo, prioridade e uma etapa. As etapas seguem a ordem natural de uma encomenda:') }}</p>
                <p><strong>{{ __('Consulta → Orçamento → Aguardando pagamento → Aceita → Em produção → Em revisão → Concluída → Entregue') }}</strong>. {{ __('Dá para cancelar em qualquer etapa antes da entrega.') }}</p>
                <ul>
                    <li>{{ __('O app só oferece as mudanças de etapa que fazem sentido. Uma comissão entregue pode ser reaberta (volta para produção) e uma cancelada volta a ser consulta, pelo botão "Mudar status".') }}</li>
                    <li>{{ __('Pagamento e andamento são separados: uma comissão paga não é marcada como concluída sozinha.') }}</li>
                    <li>{{ __('Em Atualizações você registra o progresso (com porcentagem) e notas. Comissões concluídas, entregues ou canceladas podem ser arquivadas.') }}</li>
                </ul>
            </section>

            <section id="work-queue">
                <h2>{{ __('Work Queue') }}</h2>
                <p>{{ __('Organize as tarefas do dia a dia em quadro (arrastar e soltar), lista ou calendário. Cada tarefa pode ter prazo, prioridade, subtarefas e ficar ligada a uma comissão. A coluna da tarefa é independente da etapa da comissão.') }}</p>
            </section>

            <section id="financeiro">
                <h2>{{ __('Financeiro') }}</h2>
                <ul>
                    <li>{{ __('Registre receitas e despesas, recebidas ou pendentes. Pagamentos parciais de uma comissão são registrados na própria comissão.') }}</li>
                    <li>{{ __('Valores em BRL e USD aparecem separados. O Artzen não converte moedas, porque não usa cotação automática.') }}</li>
                    <li>{{ __('O relatório mensal está em todos os planos; o anual, no Pro.') }}</li>
                    <li>{{ __('O botão "Exportar planilha" baixa os lançamentos do período num arquivo CSV, que abre no Excel e no Google Planilhas.') }}</li>
                </ul>
                <p class="note">{{ __('Os pagamentos são registrados por você. O Artzen não cobra seus clientes nem movimenta dinheiro.') }}</p>
            </section>

            <section id="arquivos">
                <h2>{{ __('Arquivos') }}</h2>
                <p>{{ __('Envie PNG, JPG, GIF, WEBP, PSD, ZIP e outros formatos aceitos, de até :mb MB cada. O conteúdo do arquivo é conferido (não só a extensão). Os arquivos ficam privados: os links de download expiram depois de alguns minutos.', ['mb' => config('files.max_upload_mb')]) }}</p>
                <p>{{ __('Imagens grandes ganham uma miniatura leve para as listas e galerias; o original nunca é alterado e é ele que você baixa.') }}</p>
            </section>

            <section id="portfolio">
                <h2>{{ __('Portfólio') }}</h2>
                <p>{{ __('Em Portfólio, escolha seu endereço (ex.: :url)', ['url' => preg_replace('#^https?://#', '', url('/@seu-nome'))]) }}{{ __(', foto, biografia e redes, e adicione trabalhos com capa, categoria e tags. Só os trabalhos marcados como públicos aparecem, e você pode tirar a página do ar quando quiser.') }}</p>
            </section>

            <section id="portal">
                <h2>{{ __('Links de acompanhamento para clientes') }}</h2>
                <p>{{ __('No plano Pro, cada comissão pode gerar um link seguro para o cliente acompanhar o pedido sem criar conta. O cliente vê a etapa, o prazo, o progresso, as atualizações e os arquivos que você liberar.') }}</p>
                <ul>
                    <li>{{ __('Valores, pagamentos e notas internas nunca aparecem.') }}</li>
                    <li>{{ __('O endereço completo só é mostrado uma vez, na criação. O link pode expirar e você pode revogá-lo a qualquer momento.') }}</li>
                </ul>
            </section>

            <section id="planos">
                <h2>{{ __('Planos e limites') }}</h2>
                @include('site._plans')
                <ul style="margin-top: 16px">
                    <li>{{ __('Veja seu plano e quanto já usou no menu da sua conta, em "Plano e uso".') }}</li>
                    <li>{{ __('Ao atingir um limite, o Artzen avisa e nada é apagado. Ao voltar do Pro para o Free, tudo continua lá; os limites valem só para coisas novas.') }}</li>
                    <li>{{ __('Para criar outro estúdio, use o seletor de estúdios no topo do menu. No Free cada pessoa tem 1 estúdio próprio; com o estúdio atual no Pro ou no Studio, você pode criar outros (cada novo começa no Free).') }}</li>
                    <li>{{ __('A interface também está em inglês: troque em Configurações → Preferências → Idioma, ou na tela de entrar.') }}</li>
                </ul>
            </section>

            <section id="equipe">
                <h2>{{ __('Equipe (plano Studio)') }}</h2>
                <ul>
                    <li>{{ __('Em "Equipe", no menu da sua conta, convide pessoas pelo e-mail. O convite vale por 7 dias e só funciona com a conta daquele e-mail.') }}</li>
                    <li>{{ __('Administradores podem tudo. Integrantes trabalham em clientes, comissões, tarefas e arquivos; financeiro, portfólio e exclusões dependem das permissões que você liberar.') }}</li>
                    <li>{{ __('Remover alguém tira o acesso na hora, sem apagar nada do que a pessoa fez. Quem participa de mais de um estúdio troca entre eles no topo do menu.') }}</li>
                    <li>{{ __('Comissões e tarefas podem ter um responsável: escolha a pessoa no campo "Responsável" ao criar ou editar. Ela recebe um aviso por e-mail, e o filtro "Comigo" mostra só o que é seu.') }}</li>
                    <li>{{ __('Se você participa de mais de um estúdio, "Todos os estúdios" no menu mostra o resumo de cada um e os próximos prazos de todos juntos. Valores em dinheiro só aparecem dos estúdios em que você vê o financeiro.') }}</li>
                    <li>{{ __('O dono pode passar o estúdio para outra pessoa da equipe: no menu "…" ao lado dela, escolha "Passar o estúdio" e confirme com a senha. Você continua como administrador e pode sair depois.') }}</li>
                </ul>
            </section>

            <section id="privacidade">
                <h2>{{ __('Privacidade e dados') }}</h2>
                <ul>
                    <li>{{ __('Em "Configurações → Privacidade e dados", gere um arquivo ZIP com seus dados e os arquivos dos estúdios de que você é dono. Avisamos por e-mail quando estiver pronto; o arquivo fica disponível por 7 dias.') }}</li>
                    <li>{{ __('Na mesma página você exclui a sua conta. Isso apaga de vez os estúdios de que você é dono, com tudo dentro, e cancela a assinatura paga. Não dá para desfazer.') }}</li>
                    <li>{{ __('Em "Configurações → Conta" você troca nome, e-mail e senha. O novo e-mail só passa a valer depois que você confirmar pelo link enviado a ele. Esqueceu a senha? Na tela de entrar, use "Esqueci minha senha".') }}</li>
                    <li>{{ __('Como tratamos os dados está na') }} <a href="{{ route('site.privacy') }}">{{ __('Política de privacidade') }}</a>; {{ __('as regras de uso, nos') }} <a href="{{ route('site.terms') }}">{{ __('Termos de uso') }}</a>.</li>
                    <li>{{ __('Se o seu estúdio tem outras pessoas na equipe, passe o estúdio para alguém dela (ou remova a equipe) antes. Nos estúdios de outras pessoas, você só sai da equipe; o que fez lá continua.') }}</li>
                </ul>
            </section>
        </article>
    </div>
@endsection
