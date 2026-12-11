@extends('layouts.app')
@section('content')
<h2 class="h4 mb-3 pt-3">{{ __('Room Capacity') }}</h2>
<canvas id="chart" height="120"></canvas>
<script src="{{ asset('assets/js/chart.min.js') }}"></script>
<script>
const rows = @json($rows);
Chart.defaults.global.defaultFontColor = '#cfc9ea';
Chart.defaults.scale.gridLines.color = 'rgba(167,139,250,.12)';
new Chart(document.getElementById('chart'), {
    type: 'bar',
    data: {
        labels: rows.map(r => r.title),
        datasets: [
            {label: @json(__('Attendees')), data: rows.map(r => r.attendees), backgroundColor: rows.map(r => r.attendees > r.capacity ? '#ef4444' : '#34d399')},
            {label: @json(__('Capacity')), data: rows.map(r => r.capacity), backgroundColor: '#a78bfa'}
        ]
    },
    options: {
        legend: {position: 'right', labels: {generateLabels: () => [
            {text: @json(__('Attendees')), fillStyle: '#34d399'}, {text: @json(__('Capacity')), fillStyle: '#a78bfa'}]}, onClick: () => {}},
        scales: {
            yAxes: [{ticks: {beginAtZero: true}, scaleLabel: {display: true, labelString: @json(__('Capacity'))}}],
            xAxes: [{scaleLabel: {display: true, labelString: @json(__('Sessions'))}}]
        }
    }
});
</script>
@endsection
