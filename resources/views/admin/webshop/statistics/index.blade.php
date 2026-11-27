{{--
    Webshop › Statisztika (2026-11-27). A kártyákat a WebshopStatistics regiszter adja (WebshopStatisticsController::card):
    a csempéket a szerver formázza, a grafikonokat a webshop-statistics.js rajzolja ApexCharts-szal a data-chart JSON-ból.
--}}
@extends('admin.layouts.layout')
@section('title', 'Statisztika')

@section('content')
    @php
        $wsMoneyTemplate = __('webshop::common.money', ['amount' => '{n}']);
        $wsFormatValue = function ($value, string $format) {
            return match ($format) {
                'money' => \Weboldalnet\WebshopAiDefault\Helpers\WebshopHelper::money($value),
                'percent' => \Weboldalnet\WebshopAiDefault\Helpers\WebshopHelper::number($value, $value != 0 && abs($value) < 1 ? 2 : 1) . '%',
                'decimal' => \Weboldalnet\WebshopAiDefault\Helpers\WebshopHelper::number($value, 1),
                default => \Weboldalnet\WebshopAiDefault\Helpers\WebshopHelper::number($value) . ' db',
            };
        };
        $wsQuery = fn (array $extra = []) => http_build_query(array_merge([
            'tab' => $tab,
            'from' => $period->from->format('Y-m-d'),
            'to' => $period->to->format('Y-m-d'),
        ], $extra));
    @endphp

    <link rel="stylesheet" href="/packages/webshop/admin/css/webshop-admin.css?v={{ @filemtime(public_path('packages/webshop/admin/css/webshop-admin.css')) ?: 1 }}">

    <div class="container mt-lg-4 mt-3 mb-150 ws-stats">
        @include('admin.webshop.partials.alerts')

        <div class="row"><div class="col-lg-12"><h2 class="header-box my-2"><i class="fa-solid fa-chart-pie"></i> Statisztika</h2></div></div>

        <ul class="nav nav-pills ws-stats-tabs mb-3">
            @foreach($tabs as $tabKey => $tabLabel)
                <li class="nav-item">
                    <a class="nav-link @if($tab === $tabKey) active @endif" href="?{{ $wsQuery(['tab' => $tabKey]) }}">{{ $tabLabel }}</a>
                </li>
            @endforeach
        </ul>

        <div class="content-box bordered mb-3">
            <form method="GET" action="{{ route('admin.webshop.statistics.index') }}" class="ws-stats-period">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="ws-stats-period-fields">
                    <div>
                        <label for="ws-stats-from">Kezdőnap</label>
                        <input type="date" id="ws-stats-from" name="from" class="form-control" value="{{ $period->from->format('Y-m-d') }}" required>
                    </div>
                    <div>
                        <label for="ws-stats-to">Utolsó nap</label>
                        <input type="date" id="ws-stats-to" name="to" class="form-control" value="{{ $period->to->format('Y-m-d') }}" required>
                    </div>
                    <div class="ws-stats-period-submit">
                        <button type="submit" class="btn btn-dark"><i class="fa fa-search"></i> Lekérés</button>
                    </div>
                </div>
                <div class="ws-stats-presets">
                    @foreach($presets as $presetLabel => [$presetFrom, $presetTo])
                        @php
                            $wsPresetActive = $presetFrom->format('Y-m-d') === $period->from->format('Y-m-d')
                                && $presetTo->format('Y-m-d') === $period->to->format('Y-m-d');
                        @endphp
                        <a href="?{{ $wsQuery(['from' => $presetFrom->format('Y-m-d'), 'to' => $presetTo->format('Y-m-d')]) }}"
                           class="btn btn-sm {{ $wsPresetActive ? 'btn-primary' : 'btn-outline-primary' }}">{{ $presetLabel }}</a>
                    @endforeach
                </div>
                <span class="text-muted fs-14 d-block mt-2">
                    Időszak: {{ $period->label() }} ({{ $period->days() }} nap). A csempék alatti százalék az előző ugyanilyen hosszú időszakhoz mér
                    ({{ $period->previous()->label() }}).
                </span>
            </form>
        </div>

        @if(!$cards)
            <div class="kpi-empty-note mb-3">Ezen a fülön még nincs megjeleníthető mutató.</div>
        @endif

        <div class="row">
            @foreach($cards as $card)
                @if($card['chart'] === 'tiles')
                    <div class="col-12 mb-2">
                        @if($card['error'])
                            <div class="kpi-empty-note mb-3">A(z) „{{ $card['title'] }}” mutató nem tölthető be (a hiba a naplóban).</div>
                        @else
                            <div class="ws-stats-tiles">
                                @foreach($card['data']['tiles'] ?? [] as $tileData)
                                    @php
                                        $wsPrev = $tileData['previous'] ?? null;
                                        $wsDelta = null;
                                        if ($wsPrev !== null && (float) $wsPrev != 0.0) {
                                            $wsDelta = round(((float) $tileData['value'] - (float) $wsPrev) / abs((float) $wsPrev) * 100, 1);
                                        }
                                        // a lemondott/sikertelen rendelések növekedése rossz hír, a többié jó
                                        $wsInverse = in_array($tileData['tone'] ?? null, ['warn', 'bad'], true);
                                        $wsDeltaClass = $wsDelta === null || $wsDelta == 0.0 ? '' : (($wsDelta > 0) !== $wsInverse ? 'kpi-sub-good' : 'kpi-sub-bad');
                                    @endphp
                                    <div class="kpi @if(!empty($tileData['tone'])) kpi-{{ $tileData['tone'] }} @endif" data-stat-tile="{{ $tileData['key'] ?? '' }}">
                                        <div class="kpi-top">
                                            <div class="kpi-label">{{ $tileData['label'] }}</div>
                                            @if(!empty($tileData['icon']))
                                                <div class="kpi-icon"><i class="{{ $tileData['icon'] }}"></i></div>
                                            @endif
                                        </div>
                                        <div class="kpi-val ws-stats-tile-val">{{ $wsFormatValue($tileData['value'], $tileData['format'] ?? 'count') }}</div>
                                        <div class="kpi-sub {{ $wsDeltaClass }}">
                                            @if($wsDelta !== null)
                                                <i class="fa-solid {{ $wsDelta > 0 ? 'fa-arrow-trend-up' : ($wsDelta < 0 ? 'fa-arrow-trend-down' : 'fa-minus') }}"></i>
                                                {{ ($wsDelta > 0 ? '+' : '') . \Weboldalnet\WebshopAiDefault\Helpers\WebshopHelper::number($wsDelta, 1) }}%
                                                <span class="text-muted">(előző: {{ $wsFormatValue($wsPrev, $tileData['format'] ?? 'count') }})</span>
                                            @elseif($wsPrev !== null)
                                                <span class="text-muted">előző időszakban: {{ $wsFormatValue($wsPrev, $tileData['format'] ?? 'count') }}</span>
                                            @endif
                                        </div>
                                        @if(!empty($tileData['hint']))
                                            <span class="text-muted fs-12">{{ $tileData['hint'] }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    <div class="col-lg-{{ $card['width'] }} {{ $card['width'] < 12 ? 'col-md-6' : '' }} mb-3">
                        <div class="content-box bordered ws-stats-card h-100" id="ws-stat-{{ $card['key'] }}">
                            <h3 class="ws-stats-card-title">{{ $card['title'] }}</h3>
                            @if($card['hint'])
                                <span class="text-muted fs-12 d-block">{{ $card['hint'] }}</span>
                            @endif
                            @if($card['error'])
                                <div class="ws-stats-empty">A mutató nem tölthető be (a hiba a naplóban).</div>
                            @elseif($card['empty'])
                                <div class="ws-stats-empty">Nincs adat az időszakban.</div>
                            @else
                                <div class="ws-stats-chart js-ws-stat-chart"
                                     data-chart="{{ $card['chart'] }}"
                                     data-format="{{ $card['format'] }}"
                                     data-stat='@json($card['data'])'></div>
                            @endif
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>

    <script>window.WsStatsMoneyTemplate = @json($wsMoneyTemplate);</script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
    <script src="/packages/webshop/admin/js/webshop-statistics.js?v={{ @filemtime(public_path('packages/webshop/admin/js/webshop-statistics.js')) ?: 1 }}"></script>
@endsection
