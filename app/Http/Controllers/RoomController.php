<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function closed()
    {
        $closedRooms = Room::where('is_closed', true)->get();

        return view('rooms.closed', compact('closedRooms'));
    }
    public function close(Request $request, Room $room)
{
    $data = $request->validate([
        'closure_reason' => ['required', 'string', 'max:255'],
    ]);

    $room->update([
        'is_closed' => true,
        'closure_reason' => $data['closure_reason'],
    ]);

    return redirect()->route('rooms.closed');
}

public function reopen(Room $room)
{
    $room->update(['is_closed' => false, 'closure_reason' => null]);

    return redirect()->route('rooms.closed');
}
}