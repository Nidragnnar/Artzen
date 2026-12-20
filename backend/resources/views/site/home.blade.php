@extends('site.layout', [
    'title' => 'Artzen — o estúdio do artista independente, organizado',
    'description' => 'Clientes, comissões, prazos, pagamentos, arquivos e portfólio num só lugar. Feito para pixel artists, ilustradores e freelancers criativos.',
])

@section('style')
    .hero { padding: 96px 0 72px; }
    .hero h1 { font-size: clamp(34px, 6vw, 56px); max-width: 20ch; }
    .hero p.lead { font-size: 18px; color: var(--muted); max-width: 56ch; margin: 20px 0 32px; }
    .actions { display: flex; flex-wrap: wrap; gap: 12px; }
    .flow { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 48px; font-size: 13px; }
    .flow span { padding: 4px 10px; border-radius: 999px; background: var(--surface-2); color: var(--muted); }
    .flow span.on { background: rgba(124,58,237,.18); color: var(--brand-text); }
    .flow em { color: var(--border); font-style: normal; }
    .grid3 { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); margin-top: 36px; }
    .feature h3 { font-size: 17px; margin-bottom: 8px; }
    .feature p { margin: 0; color: var(--muted); font-size: 15px; }
    .feature .ico { width: 36px; height: 36px; border-radius: 10px; background: var(--surface-2); display: grid; place-items: center; margin-bottom: 14px; color: var(--brand-text); font-weight: 700; }
    h2 { font-size: clamp(26px, 4vw, 36px); }
    .plans { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); margin-top: 36px; }
    .plan { display: flex; flex-direction: column; gap: 14px; }
    .plan--featured { border-color: var(--brand); box-shadow: 0 0 0 1px var(--brand); }
    .plan__head { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
    .plan h3 { font-size: 18px; }
    .tag { font-size: 12px; padding: 2px 8px; border-radius: 999px; background: var(--surface-2); color: var(--muted); }
    .price { font-size: 32px; font-weight: 600; margin: 0; letter-spacing: -.02em; }
    .price .muted { font-size: 15px; font-weight: 400; }
    .plan ul { list-style: none; padding: 0; margin: 0; display: grid; gap: 8px; font-size: 15px; }
    .plan li { padding-left: 24px; position: relative; }
    .plan li::before { content: ""; position: absolute; left: 4px; top: 8px; width: 10px; height: 6px; border-left: 2px solid var(--success); border-bottom: 2px solid var(--success); transform: rotate(-45deg); }
    .plans-note { margin-top: 20px; font-size: 14px; }
    details { border-bottom: 1px solid var(--border); padding: 16px 0; }
    summary { cursor: pointer; font-weight: 500; }
    details p { color: var(--muted); margin: 10px 0 0; }
    .cta { text-align: center; }
    .cta p { color: var(--muted); margin: 12px 0 28px; }
    .cta .actions { justify-content: center; }
@endsection

@section('content')
    <section class="hero">
        <div class="wrap">
            <p class="eyebrow">{{ __('Para artistas que trabalham com encomendas') }}</p>
            <h1>{{ __('Seu estúdio criativo, organizado de ponta a ponta.') }}</h1>
            <p class="lead">{{ __('Clientes, comissões, prazos, pagamentos, arquivos e portfólio no mesmo lugar. Menos planilha e conversa perdida, mais tempo desenhando.') }}</p>
            <div class="actions">
                <a class="btn btn--primary btn--lg" href="/register">{{ __('Criar conta grátis') }}</a>
                <a class="btn btn--ghost btn--lg" href="#planos">{{ __('Ver planos') }}</a>
            </div>
            <div class="flow" aria-label="{{ __('Etapas de uma comissão') }}">
                <span>{{ __('Consulta') }}</span><em>→</em>
                <span>{{ __('Orçamento') }}</span><em>→</em>
                <span>{{ __('Aceita') }}</span><em>→</em>
                <span class="on">{{ __('Em produção') }}</span><em>→</em>
                <span>{{ __('Em revisão') }}</span><em>→</em>
                <span>{{ __('Entregue') }}</span>
            </div>
        </div>
    </section>

    <section id="recursos" style="padding-top: 24px">
        <div class="wrap">
            <p class="eyebrow">{{ __('O que tem no Artzen') }}</p>
            <h2>{{ __('Tudo o que uma encomenda precisa, do pedido à entrega.') }}</h2>
            <div class="grid3">
                <article class="card feature"><div class="ico" aria-hidden="true">01</div><h3>{{ __('Comissões com etapas claras') }}</h3><p>{{ __('Do pedido à entrega, com prazo, prioridade e histórico. Pagamento e andamento ficam separados: pago não quer dizer pronto.') }}</p></article>
                <article class="card feature"><div class="ico" aria-hidden="true">02</div><h3>{{ __('Clientes num lugar só') }}</h3><p>{{ __('Contato, plataforma onde vocês conversam, encomendas, pagamentos e arquivos de cada cliente, com notas privadas.') }}</p></article>
                <article class="card feature"><div class="ico" aria-hidden="true">03</div><h3>{{ __('Work Queue') }}</h3><p>{{ __('Quadro, lista e calendário. Arraste tarefas entre colunas, crie subtarefas e veja o que vence esta semana.') }}</p></article>
                <article class="card feature"><div class="ico" aria-hidden="true">04</div><h3>{{ __('Financeiro em BRL e USD') }}</h3><p>{{ __('Receitas, despesas e pagamentos parciais. Cada moeda é somada separadamente, sem conversões inventadas.') }}</p></article>
                <article class="card feature"><div class="ico" aria-hidden="true">05</div><h3>{{ __('Arquivos protegidos') }}</h3><p>{{ __('PNG, GIF, PSD, ZIP e outros, organizados por comissão. Nada fica exposto em link público permanente.') }}</p></article>
                <article class="card feature"><div class="ico" aria-hidden="true">06</div><h3>{{ __('Portfólio e portal do cliente') }}</h3><p>{{ __('Uma página pública com seus trabalhos e, no Pro, um link seguro para o cliente acompanhar o pedido.') }}</p></article>
            </div>
        </div>
    </section>

    <section id="planos">
        <div class="wrap">
            <p class="eyebrow">{{ __('Planos') }}</p>
            <h2>{{ __('Comece grátis. Cresça quando precisar.') }}</h2>
            @include('site._plans')
        </div>
    </section>

    <section id="perguntas">
        <div class="wrap" style="max-width: 760px">
            <p class="eyebrow">{{ __('Perguntas frequentes') }}</p>
            <h2>{{ __('Antes de começar') }}</h2>
            <div style="margin-top: 24px">
                <details><summary>{{ __('Preciso de cartão para começar?') }}</summary><p>{{ __('Não. O plano Free não tem custo nem prazo, e o teste do Pro também não pede cartão.') }}</p></details>
                <details><summary>{{ __('O que acontece se eu voltar para o Free?') }}</summary><p>{{ __('Nada é apagado. Os limites do Free passam a valer só para coisas novas: por exemplo, você não cadastra um 11º cliente, mas todos os que já existem continuam lá.') }}</p></details>
                <details><summary>{{ __('Como pago o plano Pro?') }}</summary><p>{{ __('Nesta primeira versão o pagamento ainda não é feito dentro do app: a assinatura é combinada com a equipe do Artzen. O pagamento online vem em uma próxima etapa.') }}</p></details>
                <details><summary>{{ __('Meus clientes veem meus valores?') }}</summary><p>{{ __('Não. O link de acompanhamento mostra só o andamento, as atualizações e os arquivos que você liberar. Valores e notas internas nunca aparecem.') }}</p></details>
            </div>
        </div>
    </section>

    <section class="cta">
        <div class="wrap">
            <h2>{{ __('Organize sua próxima comissão no Artzen.') }}</h2>
            <p>{{ __('Leva menos de um minuto para criar a conta.') }}</p>
            <div class="actions"><a class="btn btn--primary btn--lg" href="/register">{{ __('Criar conta grátis') }}</a></div>
        </div>
    </section>
@endsection
