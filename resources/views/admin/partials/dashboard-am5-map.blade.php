<script>
    (function() {
        if (!document.getElementById('chartdiv')) {
            return;
        }

        if (typeof am5 === 'undefined' || typeof am5map === 'undefined') {
            document.getElementById('chartdiv').innerHTML =
                '<p class="text-muted text-center mb-0 py-5">Harita kütüphanesi yüklenemedi.</p>';
            return;
        }

        am5.ready(function() {
            fetch(@json(asset('countries.json')))
                .then(function(res) { return res.json(); })
                .then(function(countries) {
                    var data = @json($MapData ?? collect());

                    var root = am5.Root.new('chartdiv');
                    root.setThemes([am5themes_Animated.new(root)]);

                    var chart = root.container.children.push(am5map.MapChart.new(root, {
                        panX: 'rotateX',
                        panY: 'rotateY',
                        projection: am5map.geoOrthographic(),
                        paddingBottom: 20,
                        paddingTop: 20,
                        paddingLeft: 20,
                        paddingRight: 20
                    }));

                    chart.series.push(am5map.MapPolygonSeries.new(root, {
                        geoJSON: am5geodata_worldLow,
                        exclude: ['AQ']
                    }));

                    var bubbleSeries = chart.series.push(
                        am5map.MapPointSeries.new(root, {
                            valueField: 'value',
                            calculateAggregates: true,
                            polygonIdField: 'id'
                        })
                    );

                    var circleTemplate = am5.Template.new({});

                    bubbleSeries.bullets.push(function(root, series, dataItem) {
                        var container = am5.Container.new(root, {});

                        var circle = container.children.push(
                            am5.Circle.new(root, {
                                radius: 20,
                                fillOpacity: 0.7,
                                fill: am5.color(0xff0000),
                                cursorOverStyle: 'pointer',
                                tooltipText: '{name}: [bold]{value}[/]'
                            }, circleTemplate)
                        );

                        var countryLabel = container.children.push(
                            am5.Label.new(root, {
                                text: '{name}',
                                paddingLeft: 5,
                                populateText: true,
                                fontWeight: 'bold',
                                fontSize: 13,
                                centerY: am5.p50
                            })
                        );

                        circle.on('radius', function(radius) {
                            countryLabel.set('x', radius);
                        });

                        return am5.Bullet.new(root, {
                            sprite: container,
                            dynamic: true
                        });
                    });

                    bubbleSeries.bullets.push(function(root, series, dataItem) {
                        return am5.Bullet.new(root, {
                            sprite: am5.Label.new(root, {
                                text: "{value.formatNumber('#.')}",
                                fill: am5.color(0xffffff),
                                populateText: true,
                                centerX: am5.p50,
                                centerY: am5.p50,
                                textAlign: 'center'
                            }),
                            dynamic: true
                        });
                    });

                    chart.animate({
                        key: 'rotationX',
                        from: 0,
                        to: 360,
                        duration: 30000,
                        loops: Infinity
                    });

                    var backgroundSeries = chart.series.push(am5map.MapPolygonSeries.new(root, {}));
                    backgroundSeries.mapPolygons.template.setAll({
                        fill: root.interfaceColors.get('alternativeBackground'),
                        fillOpacity: 0.1,
                        strokeOpacity: 0
                    });
                    backgroundSeries.data.push({
                        geometry: am5map.getGeoRectangle(90, 180, -90, -180)
                    });

                    var graticuleSeries = chart.series.push(am5map.GraticuleSeries.new(root, {}));
                    graticuleSeries.mapLines.template.setAll({
                        strokeOpacity: 0.1,
                        stroke: root.interfaceColors.get('alternativeBackground')
                    });

                    bubbleSeries.data.setAll(data);

                    function updateData() {
                        for (var i = 0; i < bubbleSeries.dataItems.length; i++) {
                            if (!data[i]) {
                                continue;
                            }

                            var code = null;
                            for (var c = 0; c < countries.length; c++) {
                                if (countries[c].name.toLowerCase() === String(data[i].country).toLowerCase()) {
                                    code = countries[c].code;
                                    break;
                                }
                            }

                            bubbleSeries.data.setIndex(i, {
                                value: data[i].screenPageViews,
                                id: code,
                                name: data[i].country
                            });
                        }
                    }

                    updateData();
                    setInterval(updateData, 2000);
                })
                .catch(function() {
                    document.getElementById('chartdiv').innerHTML =
                        '<p class="text-muted text-center mb-0 py-5">Ülke haritası verisi yüklenemedi.</p>';
                });
        });
    })();
</script>
