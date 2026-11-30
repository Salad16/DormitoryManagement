<?php

namespace App\Http\Controllers;

use Closure;
use App\Models\Building;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

class BuildingController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index(Request $request)
    {
        $buildings = Building::withCount('rooms')
            ->when($request->q, fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('buildings.index', compact('buildings'));
    }

    public function create()
    {
        return view('buildings.form', ['building' => new Building()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $image = $data['image'] ?? null;
        unset($data['image'], $data['remove_image']);

        $building = Building::create($data);
        if ($image !== null) {
            $building->update(['image_path' => $image->store('buildings', 'public')]);
        }
        $this->audit->record('building.created', "Building {$building->name} created", $building);

        return redirect()->route('buildings.index')->with('success', 'Building created.');
    }

    public function edit(Building $building)
    {
        return view('buildings.form', compact('building'));
    }

    public function update(Request $request, Building $building)
    {
        $data = $this->validated($request, $building);
        $image = $data['image'] ?? null;
        $removeImage = (bool) ($data['remove_image'] ?? false);
        unset($data['image'], $data['remove_image']);

        $oldImagePath = $building->image_path;
        if ($image !== null) {
            $data['image_path'] = $image->store('buildings', 'public');
        } elseif ($removeImage) {
            $data['image_path'] = null;
        }

        $building->update($data);
        if (($image !== null || $removeImage) && $oldImagePath !== null) {
            Storage::disk('public')->delete($oldImagePath);
        }
        $this->audit->record('building.updated', "Building {$building->name} updated", $building);

        return redirect()->route('buildings.index')->with('success', 'Building updated.');
    }

    public function destroy(Building $building)
    {
        if ($building->rooms()->exists()) {
            return back()->with('error', 'Cannot delete a building that still has rooms.');
        }
        if ($building->image_path !== null) {
            Storage::disk('public')->delete($building->image_path);
        }
        $building->delete();
        $this->audit->record('building.deleted', "Building {$building->name} deleted");

        return redirect()->route('buildings.index')->with('success', 'Building deleted.');
    }

    private function validated(Request $request, ?Building $building = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:buildings,name' . ($building ? ",{$building->id}" : '')],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_image' => ['sometimes', 'boolean'],
            'floors' => [
                'required',
                'integer',
                'min:1',
                'max:60',
                function (string $attribute, mixed $value, Closure $fail) use ($building): void {
                    if ($building !== null && $building->rooms()->where('floor', '>', $value)->exists()) {
                        $fail('The floor count cannot be lower than the highest floor currently used by a room.');
                    }
                },
            ],
        ]);
    }
}
