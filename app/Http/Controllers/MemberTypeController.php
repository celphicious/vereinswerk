<?php

namespace App\Http\Controllers;

use App\MemberType;
use App\Services\MemberTypePresetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Verwaltung der Mitgliedsarten (Einstellungen): anlegen, bearbeiten, sortieren, deaktivieren, Vorlagen.
 * System-Typen (Debitor, Kreditor, nicht zugeordnet) sind schreibgeschützt.
 */
class MemberTypeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(MemberTypePresetService $presets)
    {
        return view('pages.memberTypes', [
            'types' => MemberType::query()->membership()->withCount('members')->ordered()->get(),
            'systemTypes' => MemberType::query()->where('is_system', true)->withCount('members')->ordered()->get(),
            'presets' => $presets->all(),
        ]);
    }

    public function create()
    {
        return view('pages.memberTypeForm', [
            'type' => new MemberType([
                'kind' => MemberType::KIND_PERSON,
                'annual_fee' => 0,
                'billable' => true,
                'prorate_first_year' => true,
                'public_signup' => true,
                'active' => true,
                'color' => '#2563eb',
            ]),
            'membersCount' => 0,
            'convertTargets' => $this->convertTargets(null),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $data['sort_order'] = ((int) MemberType::query()->membership()->max('sort_order')) + 10;
        $data['is_system'] = false;
        MemberType::create($data);

        return redirect()->route('memberTypes')->with('success', 'Mitgliedsart „'.$data['name'].'“ angelegt.');
    }

    public function edit($id)
    {
        $type = MemberType::query()->membership()->findOrFail($id);

        return view('pages.memberTypeForm', [
            'type' => $type,
            'membersCount' => $type->members()->count(),
            'convertTargets' => $this->convertTargets($type),
        ]);
    }

    public function update(Request $request, $id)
    {
        $type = MemberType::query()->membership()->findOrFail($id);
        $data = $this->validated($request, $type);
        $type->update($data);

        return redirect()->route('memberTypes')->with('success', 'Mitgliedsart „'.$type->name.'“ gespeichert.');
    }

    /** Eine Position nach oben/unten (Pfeile). */
    public function move(Request $request, $id)
    {
        $direction = $request->input('direction') === 'up' ? 'up' : 'down';
        $types = MemberType::query()->membership()->ordered()->get()->values();
        $index = $types->search(fn ($t) => (int) $t->id === (int) $id);
        if ($index === false) {
            abort(404);
        }
        $swap = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swap < 0 || $swap >= $types->count()) {
            return redirect()->route('memberTypes');
        }
        $ids = $types->pluck('id')->all();
        [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
        $this->applyOrder($ids);

        return redirect()->route('memberTypes');
    }

    /** Neue Reihenfolge per Drag & Drop: order[] = Liste von IDs. */
    public function reorder(Request $request)
    {
        $ids = array_map('intval', (array) $request->input('order', []));
        $known = MemberType::query()->membership()->pluck('id')->map(fn ($i) => (int) $i)->all();
        $ids = array_values(array_intersect($ids, $known));
        $this->applyOrder($ids);

        return response()->json(['ok' => true]);
    }

    public function toggleActive($id)
    {
        $type = MemberType::query()->membership()->findOrFail($id);
        $type->active = !$type->active;
        $type->save();

        return redirect()->route('memberTypes')->with('success', 'Mitgliedsart „'.$type->name.'“ '.($type->active ? 'aktiviert.' : 'deaktiviert.'));
    }

    public function destroy($id)
    {
        $type = MemberType::query()->membership()->findOrFail($id);
        $count = $type->members()->count();
        if ($count > 0) {
            return redirect()->route('memberTypes')->with('error', 'Der Mitgliedsart „'.$type->name.'“ sind '.$count.' Mitglieder zugeordnet – bitte deaktivieren statt löschen.');
        }

        DB::transaction(function () use ($type) {
            MemberType::query()->where('converts_to_code', $type->code)->get()->each(function ($other) {
                $other->update(['converts_to_code' => null, 'converts_after_months' => null]);
            });
            $type->delete();
        });

        return redirect()->route('memberTypes')->with('success', 'Mitgliedsart „'.$type->name.'“ gelöscht.');
    }

    /** Vorlage anwenden (ergänzt fehlende Arten; vorhandene bleiben unverändert). */
    public function applyPreset(Request $request, MemberTypePresetService $presets)
    {
        $key = (string) $request->input('preset');
        if (!array_key_exists($key, $presets->all())) {
            return redirect()->route('memberTypes')->with('error', 'Unbekannte Vorlage.');
        }
        $presets->apply($key, false);

        return redirect()->route('memberTypes')->with('success', 'Vorlage angewendet: fehlende Mitgliedsarten wurden ergänzt.');
    }

    /** Alte Beitragsseite -> neue Verwaltung. */
    public function legacyFees()
    {
        return redirect()->route('memberTypes');
    }

    /** @param int[] $ids */
    protected function applyOrder(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            foreach (array_values($ids) as $position => $id) {
                MemberType::query()->whereKey($id)->get()->each(
                    fn ($t) => $t->update(['sort_order' => ($position + 1) * 10])
                );
            }
        });
    }

    /** @return \Illuminate\Support\Collection<int, MemberType> */
    protected function convertTargets(?MemberType $current)
    {
        return MemberType::query()->membership()->ordered()
            ->when($current, fn ($q) => $q->where('code', '<>', $current->code))
            ->get();
    }

    protected function validated(Request $request, ?MemberType $type): array
    {
        if (!$type && $request->filled('code')) {
            $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        }
        $hasMembers = $type && $type->members()->exists();
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'annual_fee' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'converts_to_code' => [
                'nullable', 'string', 'max:10',
                Rule::exists('member_types', 'code')->where('is_system', 0),
            ],
            'converts_after_months' => ['nullable', 'integer', 'min:0', 'max:1200', 'required_with:converts_to_code'],
        ];
        if (!$type) {
            $rules['code'] = [
                'required', 'string', 'max:10', 'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('member_types', 'code'),
                Rule::notIn(array_merge(MemberType::systemCodes(), ['OM', 'NM'])),
            ];
        }
        if (!$hasMembers) {
            $rules['kind'] = ['required', Rule::in([MemberType::KIND_PERSON, MemberType::KIND_ORGANIZATION])];
        }

        $validated = $request->validate($rules, [
            'code.regex' => 'Der Code darf nur Buchstaben, Ziffern, "-" und "_" enthalten.',
            'code.not_in' => 'Dieser Code ist für System-Typen reserviert.',
            'converts_after_months.required_with' => 'Bitte die Anzahl Monate für den automatischen Wechsel angeben.',
        ]);

        if ($type && !empty($validated['converts_to_code']) && $validated['converts_to_code'] === $type->code) {
            abort(422, 'Der Wechsel kann nicht auf dieselbe Mitgliedsart zeigen.');
        }

        $validated['billable'] = $request->boolean('billable');
        $validated['prorate_first_year'] = $request->boolean('prorate_first_year');
        $validated['public_signup'] = $request->boolean('public_signup');
        $validated['active'] = $request->boolean('active', true);
        $validated['color'] = $validated['color'] ?? null;
        if (empty($validated['converts_to_code'])) {
            $validated['converts_to_code'] = null;
            $validated['converts_after_months'] = null;
        }
        if (isset($validated['code'])) {
            $validated['code'] = strtoupper($validated['code']);
        }

        return $validated;
    }
}
