/*
    Webshop › Statisztika (2026-11-27): a .js-ws-stat-chart kártyák grafikonjai ApexCharts-szal. Az adatot a szerver
    adja a data-stat JSON-ban (WebshopStatistic::data alakja), a forma a data-format (count | money | percent).
    Stílus a core irányítópultjáéhoz igazítva (Inter, szürke tengelyfeliratok, szaggatott rács).
*/
(function () {
    'use strict';

    if (typeof ApexCharts === 'undefined') {
        document.querySelectorAll('.js-ws-stat-chart').forEach(function (el) {
            el.innerHTML = '<div class="ws-stats-empty">A grafikonkönyvtár nem töltődött be (nincs internetkapcsolat?).</div>';
        });
        return;
    }

    // Kategória-paletta fix sorrendben (dataviz referencia, validálva: CVD ΔE >= 9,1, normál látás >= 19,6). Legfeljebb
    // 8 szelet van (a többi „Egyéb”), így nem ismétlődik; a halványabb árnyalatok miatt a jelmagyarázat kiírja az értéket.
    var COLORS = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300', '#6250d6', '#e34948'];
    var INK = '#0f1b3d';
    var FONT = 'Inter, sans-serif';
    var numberFormat = new Intl.NumberFormat('hu-HU', {maximumFractionDigits: 0});
    var percentFormat = new Intl.NumberFormat('hu-HU', {maximumFractionDigits: 1});
    var moneyTemplate = window.WsStatsMoneyTemplate || '{n} Ft';

    function formatter(format) {
        return function (value) {
            var n = Number(value) || 0;
            if (format === 'money') {
                return moneyTemplate.replace('{n}', numberFormat.format(Math.round(n)));
            }
            if (format === 'percent') {
                return (Math.abs(n) > 0 && Math.abs(n) < 1 ? smallPercentFormat : percentFormat).format(n) + '%';
            }
            if (format === 'decimal') {
                return percentFormat.format(n);
            }
            return numberFormat.format(Math.round(n)) + ' db';
        };
    }

    var smallPercentFormat = new Intl.NumberFormat('hu-HU', {maximumFractionDigits: 2});

    // tengelyen a nagy összegek rövidítve (1,2 M, 120 e), hogy a felirat ne nyomja össze a rajzterületet
    function axisFormatter(format) {
        var full = formatter(format);
        return function (value) {
            var n = Number(value) || 0;
            if (format === 'money' && Math.abs(n) >= 1000000) {
                return moneyTemplate.replace('{n}', percentFormat.format(n / 1000000) + ' M');
            }
            if (format === 'money' && Math.abs(n) >= 10000) {
                return moneyTemplate.replace('{n}', numberFormat.format(Math.round(n / 1000)) + ' e');
            }
            return full(value);
        };
    }

    var axisLabelStyle = {colors: '#64748b', fontSize: '12px', fontWeight: 600, fontFamily: FONT};
    var valueAxisStyle = {colors: '#94a3b8', fontSize: '12px', fontFamily: FONT};

    function lineOptions(data, format) {
        var categories = data.categories || [];
        var series = data.series || [];
        return {
            chart: {type: 'line', height: 300, fontFamily: FONT, toolbar: {show: false}, zoom: {enabled: false}, background: 'transparent'},
            series: series,
            colors: COLORS,
            stroke: {width: 2, curve: 'straight'},
            markers: {size: categories.length > 45 ? 0 : 4, strokeWidth: 0, hover: {size: 6}},
            xaxis: {
                categories: categories,
                labels: {style: axisLabelStyle, rotate: -45, hideOverlappingLabels: true},
                axisBorder: {show: false},
                axisTicks: {show: false},
                tickAmount: categories.length > 16 ? 15 : undefined,
                tooltip: {enabled: false},
            },
            yaxis: {labels: {style: valueAxisStyle, formatter: axisFormatter(format)}, min: 0, forceNiceScale: true},
            grid: {borderColor: '#e2e8f0', strokeDashArray: 4, yaxis: {lines: {show: true}}, xaxis: {lines: {show: false}}},
            dataLabels: {enabled: false},
            // egy sorozatnál nincs jelmagyarázat (a kártya címe nevezi meg)
            legend: {show: series.length > 1, position: 'top', fontFamily: FONT, labels: {colors: INK}},
            tooltip: {theme: 'light', shared: true, intersect: false, y: {formatter: formatter(format)}},
        };
    }

    function pieOptions(data, format) {
        var fmt = formatter(format);
        var values = (data.values || []).map(Number);
        var sum = values.reduce(function (a, b) { return a + b; }, 0) || 1;
        return {
            chart: {type: 'donut', height: 240, fontFamily: FONT, background: 'transparent'},
            series: values,
            labels: data.labels || [],
            colors: COLORS,
            stroke: {width: 2, colors: ['#fff']},
            plotOptions: {pie: {donut: {size: '42%'}}},
            dataLabels: {enabled: false},
            // a jelmagyarázat HTML-lista a kör alatt (pieLegend): így minden kör egyforma méretű marad
            legend: {show: false},
            tooltip: {theme: 'light', y: {formatter: fmt}},
            sum: sum,
        };
    }

    // Jelmagyarázat és értéktáblázat egyben: szín, felirat, százalék, érték — a szín nem egyedüli azonosító
    function pieLegend(el, data, format, sum) {
        var fmt = formatter(format);
        var list = document.createElement('ul');
        list.className = 'ws-stats-legend';
        (data.labels || []).forEach(function (label, i) {
            var value = Number((data.values || [])[i]) || 0;
            var item = document.createElement('li');
            var swatch = document.createElement('span');
            swatch.className = 'ws-stats-legend-swatch';
            swatch.style.backgroundColor = COLORS[i % COLORS.length];
            var name = document.createElement('span');
            name.className = 'ws-stats-legend-label';
            name.textContent = label;
            var figure = document.createElement('span');
            figure.className = 'ws-stats-legend-value';
            figure.textContent = percentFormat.format(value / sum * 100) + '% · ' + fmt(value);
            item.appendChild(swatch);
            item.appendChild(name);
            item.appendChild(figure);
            list.appendChild(item);
        });
        el.parentNode.insertBefore(list, el.nextSibling);
    }

    function barOptions(data, format) {
        var fmt = formatter(format);
        var labels = data.labels || [];
        var values = (data.values || []).map(Number);
        var maxValue = Math.max.apply(null, values.concat([0]));
        return {
            chart: {type: 'bar', height: Math.max(150, 36 * labels.length + 70), fontFamily: FONT, toolbar: {show: false}, background: 'transparent'},
            series: [{name: '', data: values}],
            colors: [COLORS[0]],
            plotOptions: {
                bar: {horizontal: true, borderRadius: 4, borderRadiusApplication: 'end', barHeight: labels.length < 3 ? '40%' : '62%',
                    dataLabels: {position: 'top'}},
            },
            // az érték az oszlop vége mögött; a tengely felső határa ezért a legnagyobb érték +35%
            dataLabels: {
                enabled: true,
                formatter: fmt,
                offsetX: 62,
                style: {colors: [INK], fontSize: '12px', fontWeight: 700, fontFamily: FONT},
            },
            xaxis: {
                categories: labels,
                min: 0,
                max: maxValue > 0 ? maxValue * 1.35 : undefined,
                tickAmount: 4,
                labels: {style: valueAxisStyle, formatter: axisFormatter(format)},
                axisBorder: {show: false},
                axisTicks: {show: false},
            },
            yaxis: {labels: {style: axisLabelStyle, maxWidth: 190}},
            grid: {borderColor: '#e2e8f0', strokeDashArray: 4, xaxis: {lines: {show: true}}, yaxis: {lines: {show: false}}},
            tooltip: {theme: 'light', y: {formatter: fmt, title: {formatter: function () { return ''; }}}},
            states: {hover: {filter: {type: 'darken', value: 0.92}}},
        };
    }

    // függőleges oszlopok (a hét napjai, órák): egy sorozat, jelmagyarázat nélkül, értékek a súgóban
    function columnOptions(data, format) {
        var fmt = formatter(format);
        var labels = data.labels || [];
        return {
            chart: {type: 'bar', height: 300, fontFamily: FONT, toolbar: {show: false}, background: 'transparent'},
            series: [{name: '', data: (data.values || []).map(Number)}],
            colors: [COLORS[0]],
            plotOptions: {bar: {borderRadius: 4, borderRadiusApplication: 'end', columnWidth: labels.length > 12 ? '70%' : '50%'}},
            dataLabels: {enabled: false},
            xaxis: {
                categories: labels,
                labels: {style: axisLabelStyle, rotate: -45, hideOverlappingLabels: true},
                axisBorder: {show: false},
                axisTicks: {show: false},
            },
            yaxis: {labels: {style: valueAxisStyle, formatter: axisFormatter(format)}, min: 0, forceNiceScale: true},
            grid: {borderColor: '#e2e8f0', strokeDashArray: 4, yaxis: {lines: {show: true}}, xaxis: {lines: {show: false}}},
            tooltip: {theme: 'light', y: {formatter: fmt, title: {formatter: function () { return ''; }}}},
            states: {hover: {filter: {type: 'darken', value: 0.92}}},
        };
    }

    document.querySelectorAll('.js-ws-stat-chart').forEach(function (el) {
        var data;
        try {
            data = JSON.parse(el.getAttribute('data-stat') || '{}');
        } catch (e) {
            return;
        }
        var format = el.getAttribute('data-format') || 'count';
        var type = el.getAttribute('data-chart');
        var options = type === 'line' ? lineOptions(data, format)
            : type === 'bar' ? barOptions(data, format)
            : type === 'column' ? columnOptions(data, format)
            : pieOptions(data, format);

        var sum = options.sum;
        delete options.sum;
        new ApexCharts(el, options).render();
        if (type === 'pie') {
            pieLegend(el, data, format, sum);
        }
    });
})();
