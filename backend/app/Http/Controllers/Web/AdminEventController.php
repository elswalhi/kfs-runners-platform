<?php

namespace App\Http\Controllers\Web;

use App\Models\Event;
use App\Models\EventKitTemplate;
use App\Models\EventPhoto;
use App\Models\Race;
use App\Models\RaceKitPrice;
use App\Models\AppSetting;
use App\Services\QrCodeService;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminEventController
{
    public function storeKitTemplate(Request $request, Event $event)
    {
        $base = substr(Str::slug((string) $request->input('label')) ?: 'kit', 0, 16);
        $code = $base;
        for ($suffix = 2; $event->kitTemplates()->where('kit_type', $code)->exists(); $suffix++) $code = $base.'-'.$suffix;
        $request->merge(['kit_type' => $code]);
        $data = $request->validate([
            'kit_type' => ['required', 'alpha_dash', 'max:20', Rule::unique('event_kit_templates', 'kit_type')->where('event_id', $event->id)],
            'label' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', ($event->free_registration || $event->invitation_required) ? 'min:0' : 'gt:1', 'max:1000000'],
            'requires_shirt' => ['nullable', 'boolean'],
        ]);
        $event->kitTemplates()->create([...$data, 'requires_shirt' => $request->boolean('requires_shirt')]);
        return redirect()->to(route('admin.events.configure', $event).'#race-pricing')
            ->with('pricing_section', 'templates')->with('success', __('Default kit added for new distances.'));
    }

    public function updateKitTemplate(Request $request, Event $event, EventKitTemplate $template)
    {
        abort_unless((int) $template->event_id === (int) $event->id, 404);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'price' => ['required', 'numeric', ($event->free_registration || $event->invitation_required) ? 'min:0' : 'gt:1', 'max:1000000'],
            'requires_shirt' => ['nullable', 'boolean'],
        ]);
        $template->update([...$data, 'requires_shirt' => $request->boolean('requires_shirt')]);
        return redirect()->to(route('admin.events.configure', $event).'#race-pricing')
            ->with('pricing_section', 'templates')->with('success', __('Default kit saved for new distances.'));
    }

    public function destroyKitTemplate(Event $event, EventKitTemplate $template)
    {
        abort_unless((int) $template->event_id === (int) $event->id, 404);
        $template->delete();
        return redirect()->to(route('admin.events.configure', $event).'#race-pricing')
            ->with('pricing_section', 'templates')->with('success', __('Default kit removed from future distances.'));
    }

    public function storeKit(Request $request, Event $event, Race $race)
    {
        abort_unless($race->event_id === $event->id, 404);
        $data = $request->validate(['kit_type' => ['required', 'alpha_dash', 'max:20', Rule::unique('race_kit_prices', 'kit_type')->where('race_id', $race->id)], 'label' => ['required', 'string', 'max:100'], 'price' => ['required', 'numeric', ($event->free_registration || $event->invitation_required) ? 'min:0' : 'gt:1', 'max:1000000'], 'requires_shirt' => ['nullable', 'boolean']]);
        $race->kitPrices()->create([...$data, 'currency' => 'EGP', 'is_active' => true, 'requires_shirt' => $request->boolean('requires_shirt')]);
        return redirect()->to(route('admin.events.configure', $event).'#race-pricing')
            ->with('pricing_section', 'race-'.$race->id)->with('success', __('Kit added.'));
    }

    public function updateKit(Request $request, Event $event, Race $race, RaceKitPrice $kit)
    {
        abort_unless($race->event_id === $event->id && $kit->race_id === $race->id, 404);
        $data = $request->validate(['label' => ['required', 'string', 'max:100'], 'price' => ['required', 'numeric', ($event->free_registration || $event->invitation_required) ? 'min:0' : 'gt:1', 'max:1000000'], 'is_active' => ['nullable', 'boolean'], 'requires_shirt' => ['nullable', 'boolean']]);
        DB::transaction(function () use ($race, $kit, $data, $request) {
            $lockedRace = Race::query()->whereKey($race->id)->lockForUpdate()->firstOrFail();
            $lockedKit = $lockedRace->kitPrices()->whereKey($kit->id)->lockForUpdate()->firstOrFail();
            if ($lockedRace->is_active && $lockedKit->is_active && ! $request->boolean('is_active') && ! $lockedRace->kitPrices()->where('is_active', true)->whereKeyNot($kit->id)->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['kit' => __('An active distance needs at least one active kit.')]);
            $race->registrations()->where('kit_type', $kit->kit_type)->whereNull('kit_label')->update(['kit_label' => $kit->label ?: ucfirst($kit->kit_type) . ' Kit']);
            $lockedKit->update([...$data, 'is_active' => $request->boolean('is_active'), 'requires_shirt' => $request->boolean('requires_shirt')]);
        });
        return redirect()->to(route('admin.events.configure', $event).'#race-pricing')
            ->with('pricing_section', 'race-'.$race->id)->with('success', __('Kit saved.'));
    }
    public function switchEvent(Request $request)
    {
        $data = $request->validate(['event' => ['required', 'integer', 'exists:events,id']]);
        return redirect()->route('admin.events.configure', $data['event']);
    }

    public function index(Request $request)
    {
        $events = Event::query()
            ->when($request->user()->role === 'event_manager', fn ($query) => $query->whereIn('id', $request->user()->raceDayEvents()->select('events.id')))
            ->with(['coverPhoto'])
            ->withCount(['photos', 'races', 'registrations'])
            ->orderByDesc('is_current')
            ->orderByDesc('starts_at')
            ->orderByDesc('event_year')
            ->orderBy('sort_order')
            ->get();
        $currentEvents = $events->where('is_current', true)->values();
        $selectedEvent = $events->firstWhere('id', $request->integer('event'))
            ?? $currentEvents->firstWhere('is_default', true)
            ?? $currentEvents->first()
            ?? $events->first();
        $selectedEvent?->load(['races' => fn ($query) => $query->with('kitPrices')->withCount('registrations')->orderBy('sort_order')->orderBy('id')]);
        $currentRegistrationCount = $currentEvents->sum('registrations_count');
        $nextEvent = $currentEvents->filter(fn (Event $event) => $event->starts_at && $event->starts_at->isFuture())->sortBy('starts_at')->first();

        return view('admin.events.index', compact('events', 'currentEvents', 'selectedEvent', 'currentRegistrationCount', 'nextEvent'));
    }

    public function configure(Event $event)
    {
        $event->load(['coverPhoto', 'kitTemplates', 'races' => fn ($query) => $query->with('kitPrices')->withCount('registrations')->orderBy('sort_order')->orderBy('id')]);
        $registrationStats = [
            'total' => $event->registrations()->count(),
            'confirmed' => $event->registrations()->where('status', 'confirmed')->count(),
            'pending' => $event->registrations()->where('payment_status', 'pending')->count(),
            'revenue' => $event->registrations()->where('payment_status', 'paid')->sum('amount'),
        ];
        $eventOptions = Event::query()->when(auth()->user()->role === 'event_manager', fn ($query) => $query->whereIn('id', auth()->user()->raceDayEvents()->select('events.id')))->orderByDesc('is_current')->orderByDesc('starts_at')->orderBy('title')->get(['id', 'title', 'title_ar']);
        $recentRegistrations = $event->registrations()->with('race')->latest('registrations.created_at')->limit(5)->get();
        $eventTrend = collect(range(6, 0))->map(function ($daysAgo) use ($event) {
            $date = now()->subDays($daysAgo);
            return ['date' => $date->format('d M'), 'count' => $event->registrations()->whereDate('registrations.created_at', $date->toDateString())->count()];
        });
        $qrFields = QrCodeService::runnerFields();
        $selectedQrFields = $event->qr_fields ?? AppSetting::get('runner_qr_fields', QrCodeService::defaultRunnerFields());
        if (! is_array($selectedQrFields)) {
            $selectedQrFields = QrCodeService::defaultRunnerFields();
        }
        $selectedQrFields = array_values(array_intersect(array_keys($qrFields), $selectedQrFields));

        return view('admin.events.configure', compact('event', 'qrFields', 'selectedQrFields', 'registrationStats', 'eventOptions', 'recentRegistrations', 'eventTrend'));
    }

    public function updateSettings(Request $request, Event $event)
    {
        if ($request->boolean('registration_fields_present')) $request->merge(['registration_fields' => $request->input('registration_fields', [])]);
        $qrFields = QrCodeService::runnerFields();
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'title_ar' => ['sometimes', 'nullable', 'string', 'max:180'],
            'event_year' => ['sometimes', 'required', 'integer', 'between:1900,2200'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'location' => ['sometimes', 'nullable', 'string', 'max:180'],
            'location_ar' => ['sometimes', 'nullable', 'string', 'max:180'],
            'summary' => ['sometimes', 'nullable', 'string', 'max:280'],
            'summary_ar' => ['sometimes', 'nullable', 'string', 'max:280'],
            'registration_enabled' => ['sometimes', 'boolean'],
            'invitation_required' => ['sometimes', 'boolean'],
            'free_registration' => ['sometimes', 'boolean'],
            'registration_fields' => ['sometimes', 'array'],
            'registration_fields.*' => ['string', Rule::in(['birthDate', 'gender', 'idNumber'])],
            'confirmation_subject' => ['sometimes', 'nullable', 'string', 'max:190'],
            'confirmation_message' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'payments_enabled' => ['sometimes', 'boolean'],
            'countdown_enabled' => ['sometimes', 'boolean'],
            'is_current' => ['sometimes', 'boolean'],
            'is_published' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
            'qr_fields' => ['sometimes', 'required', 'array', 'min:1'],
            'qr_fields.*' => ['required', 'string', Rule::in(array_keys($qrFields))],
        ]);

        $isCurrent = array_key_exists('is_current', $data) ? $request->boolean('is_current') : $event->is_current;
        if ($request->boolean('invitation_required', $event->invitation_required) && $request->boolean('free_registration', $event->free_registration)) return back()->withErrors(['free_registration' => __('Choose either open free registration or invitation-only registration.')])->withInput();
        $registrationEnabled = array_key_exists('registration_enabled', $data) ? $request->boolean('registration_enabled') : $event->registration_enabled;
        if (array_key_exists('is_default', $data) && $request->boolean('is_default') && (! $isCurrent || ! $registrationEnabled)) {
            return back()->withErrors(['is_default' => __('The default event must be current and accept registrations.')])->withInput();
        }
        if (($event->invitation_required || $event->free_registration) && (($request->has('invitation_required') && ! $request->boolean('invitation_required')) || ($request->has('free_registration') && ! $request->boolean('free_registration'))) && ! $request->boolean('invitation_required', $event->invitation_required) && ! $request->boolean('free_registration', $event->free_registration)
            && $event->races()->where('is_active', true)->whereHas('kitPrices', fn ($query) => $query->where('is_active', true)->where('price', '<=', 1))->exists()) {
            return back()->withErrors(['invitation_required' => __('Set active race prices above 1 EGP before disabling invitations.')])->withInput();
        }

        DB::transaction(function () use ($event, $request, $data) {
            if (array_key_exists('is_default', $data) && $request->boolean('is_default')) {
                Event::query()->where('is_default', true)->where('id', '!=', $event->id)->update(['is_default' => false]);
            }

            $updates = collect($data)->except(['qr_fields'])->all();
            foreach (['registration_enabled', 'invitation_required', 'free_registration', 'payments_enabled', 'countdown_enabled', 'is_current', 'is_published', 'is_default'] as $booleanField) {
                if (array_key_exists($booleanField, $data)) {
                    $updates[$booleanField] = $request->boolean($booleanField);
                }
            }
            if (array_key_exists('qr_fields', $data)) {
                $updates['qr_fields'] = array_values(array_unique($data['qr_fields']));
            }

            $event->update($updates);
        });

        return back()->with('success', __('Event settings saved.'));
    }

    public function storeRace(Request $request, Event $event)
    {
        $templates = $event->kitTemplates()->get()->keyBy('id');
        $active = $request->boolean('is_active', true);
        $minimum = ($event->invitation_required || $event->free_registration) ? 'min:0' : 'min:1.01';
        $priceRules = ['numeric', 'decimal:0,2', $minimum, 'max:1000000'];
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('races', 'slug')->where('event_id', $event->id)],
            'distance_label' => ['required', 'string', 'max:40'],
            'category_type' => ['required', Rule::in(['individual', 'family', 'para'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'bib_number_start' => ['required', 'integer', 'min:1', 'max:999999999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
        $attributes = [];
        if ($templates->isNotEmpty()) {
            $rules['kit_ids'] = [$active ? 'required' : 'sometimes', 'array', 'list'];
            $rules['kit_ids.*'] = ['integer', 'distinct', Rule::in($templates->keys()->all())];
            $rules['kit_prices'] = ['sometimes', 'array:'.$templates->keys()->implode(',')];
            foreach ($templates as $template) {
                if (in_array($template->id, (array) $request->input('kit_ids', []))) {
                    $rules["kit_prices.$template->id"] = ['required', ...$priceRules];
                    $attributes["kit_prices.$template->id"] = __('Price for :kit', ['kit' => $template->label]);
                }
            }
        } else {
            $rules['kit_ids'] = $rules['kit_prices'] = ['prohibited'];
            $rules['full_price'] = $rules['basic_price'] = ['nullable', ...$priceRules];
        }

        $data = $request->validate($rules, [
            'kit_ids.required' => __('Select at least one kit for an active distance.'),
            'kit_ids.*.in' => __('Choose kits from this event only.'),
        ], $attributes);
        if ($active && $templates->isEmpty() && ! isset($data['full_price']) && ! isset($data['basic_price'])) {
            return back()->withErrors(['kit' => __('Add at least one kit price or leave the distance inactive.')])->withInput();
        }
        $race = DB::transaction(function () use ($event, $data, $active, $templates) {
            $race = $event->races()->create([
                'name' => trim($data['name']),
                'slug' => strtolower($data['slug']),
                'distance_label' => trim($data['distance_label']),
                'category_type' => $data['category_type'],
                'sort_order' => $data['sort_order'] ?? ((int) $event->races()->max('sort_order') + 1),
                'is_active' => $active,
                'bib_number_start' => $data['bib_number_start'],
                'next_bib_number' => $data['bib_number_start'],
            ]);

            if ($templates->isNotEmpty()) {
                foreach ($templates->only($data['kit_ids'] ?? []) as $template) {
                    $race->kitPrices()->create([
                        'kit_type' => $template->kit_type,
                        'label' => $template->label,
                        'requires_shirt' => $template->requires_shirt,
                        'price' => $data['kit_prices'][$template->id],
                        'currency' => 'EGP',
                        'is_active' => true,
                    ]);
                }
            } else {
                foreach (['full' => $data['full_price'] ?? null, 'basic' => $data['basic_price'] ?? null] as $kit => $price) {
                    if ($price === null) continue;
                    $race->kitPrices()->create(['kit_type' => $kit, 'price' => $price, 'currency' => 'EGP', 'is_active' => true]);
                }
            }
            return $race;
        });

        return redirect()->to(route('admin.events.configure', $event).'#race-pricing')
            ->with('pricing_section', 'race-'.$race->id)
            ->with('success', __('Race distance and prices added to this event.'));
    }

    public function updateRace(Request $request, Event $event, Race $race)
    {
        abort_unless((int) $race->event_id === (int) $event->id, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('races', 'slug')->where('event_id', $event->id)->ignore($race->id)],
            'distance_label' => ['required', 'string', 'max:40'],
            'category_type' => ['required', Rule::in(['individual', 'family', 'para'])],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'bib_number_start' => ['required', 'integer', 'min:1', 'max:999999999'],
            'full_price' => ['nullable', 'numeric', ($event->invitation_required || $event->free_registration) ? 'min:0' : 'gt:1', 'max:1000000'],
            'basic_price' => ['nullable', 'numeric', ($event->invitation_required || $event->free_registration) ? 'min:0' : 'gt:1', 'max:1000000'],
        ]);

        DB::transaction(function () use ($race, $data, $request) {
            $activeKitTypes = $race->kitPrices()->where('is_active', true)->pluck('kit_type')->unique();
            if ($request->boolean('is_active') && $activeKitTypes->isEmpty()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['kit' => __('An active race needs at least one active kit.')]);
            }

            $nextBibNumber = max((int) $race->next_bib_number, (int) $data['bib_number_start'], (int) $race->registrations()->max('bib_number') + 1);
            $race->update([
                ...collect($data)->except(['full_price', 'basic_price'])->all(),
                'name' => trim($data['name']),
                'slug' => strtolower($data['slug']),
                'distance_label' => trim($data['distance_label']),
                'is_active' => $request->boolean('is_active'),
                'next_bib_number' => $nextBibNumber,
            ]);

        });

        return redirect()->to(route('admin.events.configure', $event).'#race-pricing')
            ->with('pricing_section', 'race-'.$race->id)->with('success', __('Event race settings saved.'));
    }

    public function destroyRace(Event $event, Race $race)
    {
        abort_unless((int) $race->event_id === (int) $event->id, 404);
        if ($race->registrations()->exists()) {
            return back()->withErrors(['race' => __('This distance has registrations. Deactivate it instead of deleting it.')]);
        }

        $race->delete();

        return redirect()->to(route('admin.events.configure', $event).'#race-pricing')->with('success', __('Race distance removed from this event.'));
    }

    public function create()
    {
        return view('admin.events.wizard', ['qrFields' => QrCodeService::runnerFields(), 'defaultQrFields' => QrCodeService::defaultRunnerFields()]);
    }

    public function store(Request $request)
    {
        if ($request->boolean('wizard')) {
            $mode = $request->validate(['registration_mode' => ['required', Rule::in(['paid', 'invitation', 'free'])]])['registration_mode'];
            $request->merge(['invitation_required' => $mode === 'invitation', 'free_registration' => $mode === 'free']);
            if ($request->has('kits') && is_array($request->input('kits'))) {
                $usedCodes = [];
                $request->merge(['kits' => collect($request->input('kits'))->map(function ($kit) use (&$usedCodes) {
                    if (! is_array($kit)) return $kit;
                    $base = strtolower(trim((string) ($kit['kit_type'] ?? '')));
                    if ($base === '') $base = Str::slug((string) ($kit['label'] ?? '')) ?: 'kit';
                    $base = substr($base, 0, 16);
                    $code = $base;
                    for ($suffix = 2; in_array($code, $usedCodes, true); $suffix++) $code = $base.'-'.$suffix;
                    $kit['kit_type'] = $code;
                    $usedCodes[] = $code;
                    return $kit;
                })->all()]);
            }
        }
        $data = $this->validatedEvent($request);
        $wizard = $request->boolean('wizard') && $request->has('kits') ? $request->validate([
            'kits' => ['required', 'array', 'min:1', 'max:30'],
            'kits.*.kit_type' => ['required', 'alpha_dash', 'max:20', 'distinct'],
            'kits.*.label' => ['required', 'string', 'max:100'],
            'kits.*.price' => ['required', 'numeric', ($request->boolean('invitation_required') || $request->boolean('free_registration')) ? 'min:0' : 'gt:1', 'max:1000000'],
            'kits.*.requires_shirt' => ['nullable', 'boolean'],
            'qr_fields' => ['required', 'array', 'min:1'], 'qr_fields.*' => ['required', Rule::in(array_keys(QrCodeService::runnerFields()))],
        ]) : ($request->boolean('wizard') ? $request->validate([
            'race_name' => ['required', 'string', 'max:120'], 'race_slug' => ['required', 'alpha_dash', 'max:120'],
            'distance_label' => ['required', 'string', 'max:40'], 'category_type' => ['required', Rule::in(['individual', 'family', 'para'])],
            'bib_number_start' => ['required', 'integer', 'min:1', 'max:999999999'],
            'full_price' => ['nullable', 'required_without:basic_price', 'numeric', ($request->boolean('invitation_required') || $request->boolean('free_registration')) ? 'min:0' : 'gt:1', 'max:1000000'],
            'basic_price' => ['nullable', 'required_without:full_price', 'numeric', ($request->boolean('invitation_required') || $request->boolean('free_registration')) ? 'min:0' : 'gt:1', 'max:1000000'],
            'qr_fields' => ['required', 'array', 'min:1'], 'qr_fields.*' => ['required', Rule::in(array_keys(QrCodeService::runnerFields()))],
        ]) : null);
        $photos = $data['photos'] ?? [];
        unset($data['photos']);
        $data['is_published'] = $request->boolean('is_published');
        $data['is_current'] = $request->boolean('is_current');
        $data['registration_enabled'] = $request->boolean('registration_enabled');
        $data['invitation_required'] = $request->boolean('invitation_required');
        $data['free_registration'] = $request->boolean('free_registration');
        if ($data['free_registration'] && $data['invitation_required']) return back()->withErrors(['free_registration' => __('Choose either open free registration or invitation-only registration.')])->withInput();
        $data['payments_enabled'] = $request->boolean('payments_enabled', true);
        $data['countdown_enabled'] = $request->boolean('countdown_enabled', true);
        $data['is_default'] = $request->boolean('is_default');
        $data['sort_order'] = (int) Event::query()->max('sort_order') + 1;
        if ($wizard) $data['qr_fields'] = array_values(array_unique($wizard['qr_fields']));

        if ($data['is_default'] && (! $data['is_current'] || ! $data['registration_enabled'])) {
            return back()->withErrors(['is_default' => __('The default event must be current and accept registrations.')])->withInput();
        }

        $event = DB::transaction(function () use ($data, $wizard) {
            if ($data['is_default']) {
                Event::query()->where('is_default', true)->update(['is_default' => false]);
            }

            $event = Event::query()->create($data);
            if (isset($wizard['kits'])) {
                foreach ($wizard['kits'] as $kit) {
                    $event->kitTemplates()->create(['kit_type' => $kit['kit_type'], 'label' => trim($kit['label']), 'price' => $kit['price'], 'requires_shirt' => (bool) ($kit['requires_shirt'] ?? false)]);
                }
            } elseif ($wizard) {
                $race = $event->races()->create(['name' => trim($wizard['race_name']), 'slug' => strtolower($wizard['race_slug']), 'distance_label' => trim($wizard['distance_label']), 'category_type' => $wizard['category_type'], 'sort_order' => 0, 'is_active' => true, 'bib_number_start' => $wizard['bib_number_start'], 'next_bib_number' => $wizard['bib_number_start']]);
                foreach (['full' => $wizard['full_price'] ?? null, 'basic' => $wizard['basic_price'] ?? null] as $kit => $price) if ($price !== null) $race->kitPrices()->create(['kit_type' => $kit, 'price' => $price, 'currency' => 'EGP', 'is_active' => true]);
            }
            return $event;
        });
        $this->storePhotos($event, $photos);

        if ($event->drive_url) {
            $this->performDriveSync($event);
        }

        return redirect()->to(route('admin.events.configure', $event).'#race-pricing')->with('success', __('Event created. Add distances and prices to finish setup.'));
    }

    public function edit(Event $event)
    {
        $event->load(['photos' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'), 'coverPhoto']);

        return view('admin.events.form', ['event' => $event, 'isCreating' => false]);
    }

    public function update(Request $request, Event $event)
    {
        $previousDriveUrl = $event->drive_url;
        $data = $this->validatedEvent($request, $event);
        $photos = $data['photos'] ?? [];
        unset($data['photos']);
        $data['is_published'] = $request->boolean('is_published');
        $data['is_current'] = $request->boolean('is_current');
        $data['registration_enabled'] = $request->boolean('registration_enabled');
        $data['payments_enabled'] = $request->boolean('payments_enabled', true);
        $data['countdown_enabled'] = $request->boolean('countdown_enabled', true);
        $data['is_default'] = $request->boolean('is_default');

        if ($data['is_default'] && (! $data['is_current'] || ! $data['registration_enabled'])) {
            return back()->withErrors(['is_default' => __('The default event must be current and accept registrations.')])->withInput();
        }

        DB::transaction(function () use ($event, $data) {
            if ($data['is_default']) {
                Event::query()->where('is_default', true)->where('id', '!=', $event->id)->update(['is_default' => false]);
            }
            $event->update($data);
        });
        $this->storePhotos($event, $photos);

        if ($event->drive_url && ($event->drive_url !== $previousDriveUrl || $request->boolean('sync_drive'))) {
            $synced = $this->performDriveSync($event);
            if ($synced > 0) {
                return back()->with('success', __('Event details updated and :count photos synced from Google Drive.', ['count' => $synced]));
            }
        }

        return back()->with('success', __('Event details updated.'));
    }

    public function destroy(Event $event)
    {
        if ($event->registrations()->exists()) {
            return back()->withErrors(['event' => __('This event has registrations. Keep the event and disable registration instead of deleting it.')]);
        }

        $event->races()->get()->each->delete();

        foreach ($event->photos as $photo) {
            if (! $photo->isBundledAsset() && ! $photo->isExternalUrl()) {
                Storage::disk('public')->delete($photo->path);
            }
        }

        $event->delete();

        return redirect()->route('admin.events.index')->with('success', __('Event deleted.'));
    }

    public function setCover(Event $event, EventPhoto $photo)
    {
        abort_unless((int) $photo->event_id === (int) $event->id, 404);

        EventPhoto::query()->where('event_id', $event->id)->update(['is_cover' => false]);
        $photo->update(['is_cover' => true]);

        return back()->with('success', __('Event cover photo updated.'));
    }

    public function addPhotos(Request $request, Event $event)
    {
        $data = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:20'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
        ]);
        $this->storePhotos($event, $data['photos']);

        return back()->with('success', __('Event photos added.'));
    }

    public function syncDrivePhotos(Request $request, Event $event)
    {
        $driveUrl = trim((string) ($request->input('drive_url') ?: $event->drive_url));
        if ($driveUrl === '') {
            return back()->withErrors(['drive_url' => __('Please provide a Google Drive folder URL.')]);
        }

        if (! filter_var($driveUrl, FILTER_VALIDATE_URL) || ! str_contains($driveUrl, 'drive.google.com')) {
            return back()->withErrors(['drive_url' => __('The URL must be a valid Google Drive link.')]);
        }

        if ($event->drive_url !== $driveUrl) {
            $event->update(['drive_url' => $driveUrl]);
        }

        $replaceExisting = $request->boolean('replace_existing');
        $synced = $this->performDriveSync($event, $replaceExisting);

        if ($synced === 0 && ! $replaceExisting) {
            // Check if photos exist on drive but were all already in DB
            $fetched = GoogleDriveService::fetchPhotosFromFolder($driveUrl);
            if (empty($fetched)) {
                return back()->withErrors(['drive_url' => __('Could not find any photos in the provided Google Drive folder. Please ensure the folder sharing setting is set to "Anyone with the link can view".')]);
            }

            return back()->with('success', __('All :count photos from Google Drive are already synced.', ['count' => count($fetched)]));
        }

        $total = $event->photos()->count();

        return back()->with('success', __('Synced :count photos from Google Drive. Event now has :total photos.', [
            'count' => $synced,
            'total' => $total,
        ]));
    }

    public function deletePhoto(Event $event, EventPhoto $photo)
    {
        abort_unless((int) $photo->event_id === (int) $event->id, 404);
        $wasCover = $photo->is_cover;
        if (! $photo->isBundledAsset() && ! $photo->isExternalUrl()) {
            Storage::disk('public')->delete($photo->path);
        }
        $photo->delete();

        if ($wasCover) {
            $event->photos()->orderBy('sort_order')->orderBy('id')->first()?->update(['is_cover' => true]);
        }

        return back()->with('success', __('Event photo removed.'));
    }

    public function photoPreview(Event $event, EventPhoto $photo)
    {
        abort_unless((int) $photo->event_id === (int) $event->id, 404);
        if ($photo->isExternalUrl()) {
            return redirect()->away($photo->adminUrl());
        }
        if ($photo->isBundledAsset()) {
            abort_unless(is_file(public_path($photo->path)), 404);

            return response()->file(public_path($photo->path), [
                'Cache-Control' => 'private, max-age=3600',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $path = $photo->path;
        abort_unless(is_string($path) && str_starts_with($path, 'events/' . $event->id . '/') && ! str_contains($path, '..'), 404);
        abort_unless(Storage::disk('public')->exists($path), 404);

        return response()->file(Storage::disk('public')->path($path), [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function validatedEvent(Request $request, ?Event $event = null): array
    {
        $slug = trim((string) $request->input('slug'));
        $request->merge(['slug' => Str::slug($slug !== '' ? $slug : (string) $request->input('title'))]);

        $slugRule = Rule::unique('events', 'slug');
        if ($event) {
            $slugRule->ignore($event->id);
        }

        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'title_ar' => ['nullable', 'string', 'max:180'],
            'slug' => ['required', 'alpha_dash', 'max:200', $slugRule],
            'event_year' => ['required', 'integer', 'between:1900,2200'],
            'starts_at' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:180'],
            'location_ar' => ['nullable', 'string', 'max:180'],
            'summary' => ['nullable', 'string', 'max:280'],
            'summary_ar' => ['nullable', 'string', 'max:280'],
            'description' => ['nullable', 'string', 'max:20000'],
            'description_ar' => ['nullable', 'string', 'max:20000'],
            'registration_url' => ['nullable', 'url', 'max:2048'],
            'source_url' => ['nullable', 'url', 'max:2048'],
            'drive_url' => ['nullable', 'url', 'max:2048'],
            'is_published' => ['nullable', 'boolean'],
            'is_current' => ['nullable', 'boolean'],
            'registration_enabled' => ['nullable', 'boolean'],
            'invitation_required' => ['nullable', 'boolean'],
            'free_registration' => ['nullable', 'boolean'],
            'payments_enabled' => ['nullable', 'boolean'],
            'countdown_enabled' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
            'photos' => ['nullable', 'array', 'max:20'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
        ]);
    }

    private function performDriveSync(Event $event, bool $replaceExisting = false): int
    {
        if (! $event->drive_url) {
            return 0;
        }

        $fetchedPhotos = GoogleDriveService::fetchPhotosFromFolder($event->drive_url);
        if (empty($fetchedPhotos)) {
            return 0;
        }

        if ($replaceExisting) {
            foreach ($event->photos as $p) {
                if ($p->isExternalUrl()) {
                    $p->delete();
                }
            }
            $event->load('photos');
        }

        $existingPaths = $event->photos()->pluck('path')->all();
        $existingMap = array_flip($existingPaths);

        $hasCover = $event->photos()->where('is_cover', true)->exists();
        $sortOrder = (int) $event->photos()->max('sort_order');
        $addedCount = 0;

        foreach ($fetchedPhotos as $photoData) {
            $path = $photoData['path'];
            if (isset($existingMap[$path])) {
                continue;
            }

            $sortOrder++;
            $event->photos()->create([
                'path' => $path,
                'alt' => $photoData['name'] ?? $event->title,
                'is_cover' => ! $hasCover,
                'sort_order' => $sortOrder,
            ]);
            $hasCover = true;
            $addedCount++;
        }

        return $addedCount;
    }

    private function storePhotos(Event $event, array $photos): void
    {
        $hasCover = $event->photos()->where('is_cover', true)->exists();
        $sortOrder = (int) $event->photos()->max('sort_order');

        foreach ($photos as $photo) {
            $path = $photo->store('events/' . $event->id, 'public');
            if (! $path) {
                continue;
            }

            $sortOrder++;
            $event->photos()->create([
                'path' => $path,
                'alt' => $event->title,
                'is_cover' => ! $hasCover,
                'sort_order' => $sortOrder,
            ]);
            $hasCover = true;
        }
    }
}
