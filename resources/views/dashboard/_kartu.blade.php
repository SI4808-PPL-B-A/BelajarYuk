<div class="kartu-grid">
    @foreach($kartu as $k)
        <a class="kartu" href="{{ route($k['rute']) }}">
            <span class="kartu-label">{{ $k['label'] }}</span>
            <span class="kartu-nilai">{{ $k['nilai'] }}<small>{{ $k['satu'] }}</small></span>
        </a>
    @endforeach
</div>
