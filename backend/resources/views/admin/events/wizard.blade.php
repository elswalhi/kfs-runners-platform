@extends('admin.layout')
@section('title', __('Create event') . ' · KFS Runners')
@section('section', __('Events'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/kfs-admin-events.css') }}">
<style>
.wizard-layout{display:grid;grid-template-columns:220px minmax(0,1fr);gap:20px}.wizard-steps{padding:20px;align-self:start}.wizard-steps ol{padding-inline-start:22px}.wizard-steps li{padding:7px 0;color:#71877e}.wizard-steps li.active{color:#005846;font-weight:800}.wizard-panel{padding:24px}.wizard-panel [hidden]{display:none!important}.wizard-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.wizard-grid label{display:grid;gap:5px}.wizard-grid input,.wizard-grid select,.wizard-grid textarea{width:100%;padding:10px;border:1px solid #cdded6;border-radius:7px}.wizard-grid .wide{grid-column:1/-1}.wizard-controls{display:flex;gap:10px;flex-wrap:wrap;margin-top:20px}.wizard-panel fieldset{border:1px solid #dce7e0;padding:15px;border-radius:8px}.wizard-panel fieldset label{display:block;margin:10px 0}.wizard-step{min-height:220px}@media(max-width:700px){.wizard-layout,.wizard-grid{grid-template-columns:1fr}.wizard-grid .wide{grid-column:auto}.wizard-steps ol{display:flex;gap:15px;overflow:auto}.wizard-steps li{min-width:120px}.wizard-panel{padding:16px}}
.wizard-panel,.wizard-steps,.wizard-grid label{min-width:0}.wizard-grid input,.wizard-grid select,.wizard-grid textarea{box-sizing:border-box}@media(max-width:700px){.wizard-layout,.wizard-grid{grid-template-columns:minmax(0,1fr)}}
</style>
@endpush
@section('content')
<div class="event-admin-form-heading"><div><span class="stitch-eyebrow">{{ __('EVENT MANAGEMENT') }}</span><h1>{{ __('Create event') }}</h1></div><a class="event-admin-back" href="{{ route('admin.events.index') }}">← {{ __('All events') }}</a></div>
@if($errors->any())<div class="event-admin-flash error" role="alert"><strong>{{ __('Please review your entries.') }}</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form method="POST" action="{{ route('admin.events.store') }}" id="event-wizard">@csrf<input type="hidden" name="wizard" value="1">
<div class="wizard-layout">
<nav class="event-admin-panel wizard-steps" aria-label="{{ __('Creation steps') }}"><ol id="wizard-steps"><li>{{ __('Event details') }}</li><li>{{ __('Registration type') }}</li><li>{{ __('Race distance') }}</li><li>{{ __('Kit pricing') }}</li><li>{{ __('Registration settings') }}</li><li>{{ __('QR and confirmation') }}</li><li>{{ __('Review') }}</li></ol></nav>
<section class="event-admin-panel wizard-panel">
<div class="wizard-step" data-step><h2>{{ __('Event details') }}</h2><div class="wizard-grid">
<label>{{ __('Event title (English)') }}<input name="title" value="{{ old('title') }}" required maxlength="180"></label><label>{{ __('Event title (Arabic)') }}<input name="title_ar" value="{{ old('title_ar') }}" dir="rtl" maxlength="180"></label>
<label>{{ __('Page slug') }}<input name="slug" value="{{ old('slug') }}" required maxlength="200" pattern="[A-Za-z0-9_-]+"></label><label>{{ __('Event year') }}<input name="event_year" type="number" min="1900" max="2200" value="{{ old('event_year', now()->year) }}" required></label>
<label>{{ __('Race date and start time') }}<input name="starts_at" type="datetime-local" value="{{ old('starts_at') }}"></label><label>{{ __('Location') }}<input name="location" value="{{ old('location') }}" maxlength="180"></label>
<label class="wide">{{ __('Short description') }}<textarea name="summary" maxlength="280">{{ old('summary') }}</textarea></label>
</div></div>
<div class="wizard-step" data-step><h2>{{ __('Registration type') }}</h2><fieldset><legend>{{ __('Choose registration type') }}</legend>
<label><input type="radio" name="invitation_required" value="0" @checked(!old('invitation_required'))> {{ __('Paid registration') }}</label>
<label><input type="radio" name="invitation_required" value="1" @checked(old('invitation_required'))> {{ __('Free registration with single-use invitations') }}</label></fieldset><p>{{ __('Invitation links are consumed only after registration is completed.') }}</p></div>
<div class="wizard-step" data-step><h2>{{ __('Race distance') }}</h2><p>{{ __('Add the first distance. You can add more after creating the event.') }}</p><div class="wizard-grid">
<label>{{ __('Race name') }}<input name="race_name" value="{{ old('race_name') }}" required maxlength="120"></label><label>{{ __('Race slug') }}<input name="race_slug" value="{{ old('race_slug') }}" required maxlength="120" pattern="[A-Za-z0-9_-]+"></label>
<label>{{ __('Distance label') }}<input name="distance_label" value="{{ old('distance_label') }}" placeholder="5 KM" required maxlength="40"></label><label>{{ __('Category') }}<select name="category_type"><option value="individual">{{ __('Individual') }}</option><option value="family" @selected(old('category_type') === 'family')>{{ __('Family') }}</option><option value="para" @selected(old('category_type') === 'para')>{{ __('Para race') }}</option></select></label>
<label>{{ __('Bib number start') }}<input name="bib_number_start" type="number" min="1" max="999999999" value="{{ old('bib_number_start') }}" required></label></div></div>
<div class="wizard-step" data-step><h2>{{ __('Kit pricing') }}</h2><p>{{ __('Enter the price in EGP for each kit. Invitation events can use zero.') }}</p><div class="wizard-grid"><label>{{ __('Full kit price (EGP)') }}<input name="full_price" type="number" min="0" max="1000000" step="0.01" value="{{ old('full_price') }}" required></label><label>{{ __('Basic kit price (EGP)') }}<input name="basic_price" type="number" min="0" max="1000000" step="0.01" value="{{ old('basic_price') }}" required></label></div></div>
<div class="wizard-step" data-step><h2>{{ __('Registration settings') }}</h2><p>{{ __('Runner name, date of birth, gender and ID are required. Contact details, distance and kit are collected during registration.') }}</p><fieldset><legend>{{ __('Event availability') }}</legend>
@foreach ([['is_current', __('Show as current event')], ['registration_enabled', __('Accept registrations')], ['payments_enabled', __('Accept EasyKash payments')], ['countdown_enabled', __('Show event countdown')], ['is_published', __('Publish public event page')], ['is_default', __('Use as default event')]] as [$name, $label])<label><input type="hidden" name="{{ $name }}" value="0"><input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, in_array($name, ['payments_enabled','countdown_enabled'])))> {{ $label }}</label>@endforeach
</fieldset></div>
<div class="wizard-step" data-step><h2>{{ __('QR and confirmation') }}</h2><p>{{ __('Paid or free confirmed runners receive their confirmation email and QR when email is configured.') }}</p><fieldset><legend>{{ __('QR code fields') }}</legend>@foreach($qrFields as $key => $label)<label><input type="checkbox" name="qr_fields[]" value="{{ $key }}" @checked(in_array($key, old('qr_fields', $defaultQrFields)))> {{ $label }}</label>@endforeach</fieldset><small>{{ __('Include a registration reference or race number to support race-day lookup.') }}</small></div>
<div class="wizard-step" data-step><h2>{{ __('Review event') }}</h2><p id="wizard-summary"></p><p>{{ __('After creating the event you can add more distances, edit the event page and create invitations.') }}</p></div>
<div class="wizard-controls"><button class="stitch-btn stitch-btn-secondary" type="button" id="wizard-back">{{ __('Back') }}</button><button class="stitch-btn stitch-btn-primary" type="button" id="wizard-next">{{ __('Continue') }}</button><button class="stitch-btn stitch-btn-primary" type="submit" id="wizard-submit">{{ __('Create event') }}</button><a href="{{ route('admin.events.index') }}">{{ __('Cancel') }}</a></div>
</section></div></form>
@endsection
@push('scripts')
<script>
(()=>{const form=document.getElementById('event-wizard'), panels=[...form.querySelectorAll('[data-step]')], labels=[...document.querySelectorAll('#wizard-steps li')], back=document.getElementById('wizard-back'),next=document.getElementById('wizard-next'),submit=document.getElementById('wizard-submit');let step=0;
function show(i){step=i;panels.forEach((p,n)=>p.hidden=n!==i);labels.forEach((l,n)=>{l.classList.toggle('active',n===i);if(n===i)l.setAttribute('aria-current','step');else l.removeAttribute('aria-current')});back.hidden=i===0;next.hidden=i===panels.length-1;submit.hidden=i!==panels.length-1;if(i===6)document.getElementById('wizard-summary').textContent=form.elements.title.value+' · '+form.elements.distance_label.value+' · '+(form.querySelector('[name=invitation_required]:checked').value==='1'?@js(__('Invitation only')):@js(__('Paid registration')));}
next.addEventListener('click',()=>{for(const field of panels[step].querySelectorAll('input,select,textarea'))if(!field.reportValidity())return;if(step===3&&form.querySelector('[name=invitation_required]:checked').value==='0'&&[form.elements.full_price,form.elements.basic_price].some(x=>Number(x.value)<=1)){alert(@js(__('Paid kit prices must be greater than 1 EGP.')));return}if(step===5&&!form.querySelector('[name="qr_fields[]"]:checked')){alert(@js(__('Select at least one QR field.')));return}show(step+1)});
back.addEventListener('click',()=>show(step-1));show(0)})();
</script>
@endpush
