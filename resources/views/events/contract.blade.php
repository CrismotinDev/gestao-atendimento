<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Contrato - {{ $event->name }}</title>
    <style>
        @page { margin: 42px 48px; }
        body { color: #20252b; font-family: DejaVu Sans, sans-serif; font-size: 10.5px; line-height: 1.45; }
        h1 { color: #111827; font-size: 18px; margin: 0 0 3px; text-align: center; }
        h2 { border-bottom: 1px solid #cbd5e1; color: #1f2937; font-size: 11px; margin: 15px 0 6px; padding-bottom: 3px; }
        p { margin: 5px 0; text-align: justify; }
        .company { text-align: center; margin-bottom: 18px; }
        .company strong { font-size: 13px; }
        .muted { color: #64748b; }
        .box { background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 5px; padding: 9px 11px; }
        .row { margin: 3px 0; }
        .label { color: #475569; font-weight: bold; }
        .signatures { margin-top: 48px; width: 100%; }
        .signature { display: inline-block; text-align: center; vertical-align: top; width: 47%; }
        .line { border-top: 1px solid #1f2937; margin: 0 auto 5px; width: 88%; }
        .footer { color: #64748b; font-size: 8.5px; margin-top: 22px; text-align: center; }
    </style>
</head>
<body>
    <div class="company">
        <h1>CONTRATO DE LOCAÇÃO DO SALÃO DE FESTAS</h1>
        <strong>Cantinho da Costela</strong><br>
        CNPJ: 36.516.592/0001-46 · Telefone: (41) 99863-0453<br>
        Rua Avelino Motin, 285 – Cercadinho - Colombo/PR
    </div>

    <h2>DADOS DO EVENTO</h2>
    <div class="box">
        <div class="row"><span class="label">Tipo de evento:</span> {{ $event->event_type }} &nbsp;&nbsp; <span class="label">Evento:</span> {{ $event->name }}</div>
        <div class="row"><span class="label">Locatário:</span> {{ $event->client_name }} @if($event->tenant_cpf) · <span class="label">CPF:</span> {{ $event->tenant_cpf }} @endif</div>
        @if($event->phone)<div class="row"><span class="label">Contato:</span> {{ $event->phone }}</div>@endif
    </div>

    <h2>VIGÊNCIA</h2>
    <p>Das {{ $event->start_time ? substr((string) $event->start_time, 0, 5) : '____:____' }} do dia {{ $event->event_date?->format('d/m/Y') }} até às {{ $event->end_time ? substr((string) $event->end_time, 0, 5) : '____:____' }} do dia {{ $event->event_date?->format('d/m/Y') }}.</p>

    <h2>CLÁUSULA 1 – DAS PARTES</h2>
    <p>O Cantinho da Costela, doravante denominado LOCADOR, e o LOCATÁRIO acima identificado, firmam o presente contrato.</p>
    <h2>CLÁUSULA 2 – DO OBJETO</h2>
    <p>Locacao do salao de festas, incluindo banheiros masculino e feminino
        @if($event->space_mode), em formato {{ strtolower((string) $event->space_mode) }}@endif.
    </p>
    <h2>CLÁUSULA 3 – DA FINALIDADE</h2>
    <p>Uso exclusivo para eventos familiares, sociais ou culturais.</p>
    <h2>CLÁUSULA 4 – DOS VALORES E CONDIÇÕES</h2>
    <p>Valor contratado: <strong>{{ $event->contracted_amount !== null ? 'R$ ' . number_format((float) $event->contracted_amount, 2, ',', '.') : 'a definir' }}</strong>.</p>
    @if($event->price_per_person)<p>Valor por pessoa: <strong>R$ {{ number_format((float) $event->price_per_person, 2, ',', '.') }}</strong>.</p>@endif
    @if($event->minimum_guests)<p>Quantidade mínima: <strong>{{ $event->minimum_guests }} pessoas</strong>.</p>@endif
    <p>Quantidade prevista de convidados: <strong>{{ $event->guests_final ?? ($event->adults_expected + $event->children_expected) }} pessoas</strong> ({{ $event->adults_expected }} adultos e {{ $event->children_expected }} crianças).</p>
    <p>O LOCATÁRIO deverá informar a quantidade final de convidados com no mínimo 5 (cinco) dias de antecedência do evento, sendo esta a base para cálculo do valor total. Após a confirmação da quantidade, não será permitida redução no número de convidados.</p>
    @if($event->menu_description)<p><span class="label">Cardápio/serviços:</span> {{ $event->menu_description }}</p>@endif
    <p><span class="label">Pagamento:</span> {{ $event->payment_method ?: 'A combinar entre as partes' }}. Sinal previsto: {{ $event->deposit_amount ? 'R$ ' . number_format((float) $event->deposit_amount, 2, ',', '.') : 'não informado' }}. Saldo restante até 5 dias antes do evento.</p>

    <h2>CLÁUSULA 5 – DAS BEBIDAS</h2>
    <p>{{ $event->beverage_mode ?: 'A modalidade de bebidas deverá ser definida entre as partes antes do evento.' }}@if($event->cork_fee) Taxa de rolha: R$ {{ number_format((float) $event->cork_fee, 2, ',', '.') }}.@endif</p>
    <h2>CLÁUSULA 6 – DO CANCELAMENTO</h2>
    <p>Em caso de cancelamento por parte do LOCATÁRIO, não haverá devolução dos valores pagos, salvo acordo formal entre as partes.</p>
    <h2>CLÁUSULA 7 – DA SEGURANÇA E CONSERVAÇÃO</h2>
    <p>A responsabilidade pela segurança dos convidados e pelo controle de acesso é do LOCATÁRIO. É proibido o uso de pregos, fitas ou materiais que danifiquem o espaço. Eventuais danos ao patrimônio serão ressarcidos pelo LOCATÁRIO.</p>
    <h2>CLÁUSULA 8 – DO HORÁRIO E SERVIÇOS ADICIONAIS</h2>
    <p>O encerramento ocorrerá às {{ $event->end_time ? substr((string) $event->end_time, 0, 5) : '____:____' }}. Hora adicional: {{ $event->additional_hour_fee ? 'R$ ' . number_format((float) $event->additional_hour_fee, 2, ',', '.') : 'valor a definir' }}. Gerador: {{ $event->generator_fee ? 'R$ ' . number_format((float) $event->generator_fee, 2, ',', '.') : 'disponível mediante custo adicional' }}.</p>
    <h2>CLÁUSULA 9 – DOS OBJETOS PESSOAIS</h2>
    <p>O LOCADOR não se responsabiliza por objetos pessoais, valores, equipamentos ou quaisquer pertences deixados, esquecidos ou extraviados no local.</p>
    <h2>CLÁUSULA 10 – DAS CRIANÇAS E DISPOSIÇÕES FINAIS</h2>
    <p>Crianças de 0 a 4 anos são isentas; de 5 a 9 anos pagam 50%; acima de 10 anos pagam integralmente. As partes declaram estar de acordo com todas as condições estabelecidas neste contrato.</p>

    <div class="signatures">
        <div class="signature"><div class="line"></div><strong>LOCADOR</strong><br>Cantinho da Costela<br>CNPJ: 36.516.592/0001-46</div>
        <div class="signature"><div class="line"></div><strong>LOCATÁRIO</strong><br>{{ $event->client_name }}<br>CPF: {{ $event->tenant_cpf ?: '_______________________' }}</div>
    </div>
    <div class="footer">{{ $event->contract_city ?: 'Colombo/PR' }}, {{ ($event->contract_date ?: now())->format('d') }} de {{ ($event->contract_date ?: now())->translatedFormat('F') }} de {{ ($event->contract_date ?: now())->format('Y') }}.</div>
</body>
</html>
