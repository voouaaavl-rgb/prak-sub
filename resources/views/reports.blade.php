@extends('layouts.app')
@section('content')
<h2 class="h4 mb-3 pt-3">Room Capacity</h2>
<canvas id="chart" height="120"></canvas>
<script src="{{ asset('assets/js/chart.min.js') }}"></script>
<script>
const rows = @json($rows);
new Chart(document.getElementById('chart'), {
    type: 'bar',
    data: {
        labels: rows.map(r => r.title),
        datasets: [
            {label: 'Attendees', data: rows.map(r => r.attendees), backgroundColor: rows.map(r => r.attendees > r.capacity ? '#f1a7a0' : '#cbe0a8')},
            {label: 'Capacity', data: rows.map(r => r.capacity), backgroundColor: '#a3c9f4'}
        ]
    },
    options: {
        legend: {position: 'right', labels: {generateLabels: () => [
            {text: 'Attendees', fillStyle: '#cbe0a8'}, {text: 'Capacity', fillStyle: '#a3c9f4'}]}, onClick: () => {}},
        scales: {
            yAxes: [{ticks: {beginAtZero: true}, scaleLabel: {display: true, labelString: 'Capacity'}}],
            xAxes: [{scaleLabel: {display: true, labelString: 'Sessions'}}]
        }
    }
});
</script>
@endsection
