@extends('layouts.app')
@section('content')
<h2 class="h4 mb-3 pt-3">Room Capacity</h2>
<canvas id="chart" height="120"></canvas>
<script src="{{ asset('assets/js/chart.min.js') }}"></script>
<script>
const rows = @json($rows);
Chart.defaults.global.defaultFontColor = '#c9c2de';
Chart.defaults.scale.gridLines.color = 'rgba(168,85,247,.18)';
new Chart(document.getElementById('chart'), {
    type: 'bar',
    data: {
        labels: rows.map(r => r.title),
        datasets: [
            {label: 'Attendees', data: rows.map(r => r.attendees), backgroundColor: rows.map(r => r.attendees > r.capacity ? '#ff4d6d' : '#4ade80')},
            {label: 'Capacity', data: rows.map(r => r.capacity), backgroundColor: '#a855f7'}
        ]
    },
    options: {
        legend: {position: 'right', labels: {generateLabels: () => [
            {text: 'Attendees', fillStyle: '#4ade80'}, {text: 'Capacity', fillStyle: '#a855f7'}]}, onClick: () => {}},
        scales: {
            yAxes: [{ticks: {beginAtZero: true}, scaleLabel: {display: true, labelString: 'Capacity'}}],
            xAxes: [{scaleLabel: {display: true, labelString: 'Sessions'}}]
        }
    }
});
</script>
@endsection
