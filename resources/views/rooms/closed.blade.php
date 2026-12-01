<div>
    @forelse ($closedRooms as $room)
        <p>{{ $room->name }} : {{ $room->closure_reason }}</p>
    @empty
        <p>Aucune salle fermée.</p>
    @endforelse
</div>