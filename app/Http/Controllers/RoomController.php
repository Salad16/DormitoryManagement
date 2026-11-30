<?php

namespace App\Http\Controllers;

use App\Domain\Exceptions\BusinessRuleException;
use App\Models\Building;
use App\Models\Room;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index(Request $request)
    {
        $rooms = Room::with('building')
            ->search($request->q)
            ->when($request->building_id, fn ($q, $b) => $q->where('building_id', $b))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->status === 'full', fn ($q) => $q->whereColumn('occupants', '>=', 'capacity'))
            ->when($request->status === 'vacancy', fn ($q) => $q->where('status', Room::STATUS_AVAILABLE)->whereColumn('occupants', '<', 'capacity'))
            ->when($request->status === 'maintenance', fn ($q) => $q->where('status', Room::STATUS_MAINTENANCE))
            ->orderBy('building_id')->orderBy('room_number')
            ->paginate(10)->withQueryString();

        return view('rooms.index', ['rooms' => $rooms, 'buildings' => Building::orderBy('name')->get()]);
    }

    public function show(Room $room)
    {
        $room->load('building', 'leases.tenant');

        return view('rooms.show', compact('room'));
    }

    public function create()
    {
        return view('rooms.form', ['room' => new Room(), 'buildings' => Building::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $image = $data['image'] ?? null;
        unset($data['image'], $data['remove_image']);

        if ($image !== null) {
            $data['image_path'] = $image->store('rooms', 'public');
        }

        $room = Room::create($data);
        $this->audit->record('room.created', "Room {$room->label()} created", $room);

        return redirect()->route('rooms.index')->with('success', 'Room created.');
    }

    public function edit(Room $room)
    {
        return view('rooms.form', ['room' => $room, 'buildings' => Building::orderBy('name')->get()]);
    }

    public function update(Request $request, Room $room)
    {
        $data = $this->validated($request, $room);
        $image = $data['image'] ?? null;
        $removeImage = (bool) ($data['remove_image'] ?? false);
        unset($data['image'], $data['remove_image']);

        try {
            $room->resize((int) $data['capacity']); // protected invariant: capacity >= occupants
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        $oldImagePath = $room->image_path;
        if ($image !== null) {
            $data['image_path'] = $image->store('rooms', 'public');
        } elseif ($removeImage) {
            $data['image_path'] = null;
        }

        $room->fill($data)->save();
        if (($image !== null || $removeImage) && $oldImagePath !== null) {
            Storage::disk('public')->delete($oldImagePath);
        }
        $this->audit->record('room.updated', "Room {$room->label()} updated", $room);

        return redirect()->route('rooms.index')->with('success', 'Room updated.');
    }

    public function destroy(Room $room)
    {
        if ($room->leases()->exists() || $room->reservationRequests()->exists()) {
            return back()->with('error', 'Cannot delete a room that has lease or reservation history.');
        }
        $label = $room->label();
        if ($room->image_path !== null) {
            Storage::disk('public')->delete($room->image_path);
        }
        $room->delete();
        $this->audit->record('room.deleted', "Room {$label} deleted");

        return redirect()->route('rooms.index')->with('success', 'Room deleted.');
    }

    private function validated(Request $request, ?Room $room = null): array
    {
        $building = Building::find($request->input('building_id'));
        $maximumFloor = $building?->floors ?? 60;

        return $request->validate([
            'building_id' => ['required', 'exists:buildings,id'],
            'room_number' => ['required', 'string', 'max:20', Rule::unique('rooms')->where('building_id', $request->building_id)->ignore($room?->id)],
            'floor' => ['required', 'integer', 'min:1', "max:{$maximumFloor}"],
            'type' => ['required', Rule::in(array_keys(config('dorm.room_types')))],
            'capacity' => ['required', 'integer', 'min:1', 'max:12'],
            'monthly_rate' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'status' => ['required', Rule::in([Room::STATUS_AVAILABLE, Room::STATUS_MAINTENANCE])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'amenities' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_image' => ['sometimes', 'boolean'],
        ]);
    }
}
