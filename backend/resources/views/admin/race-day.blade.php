@extends('admin.layout')
@section('title', __('Race day') . ' · KFS Runners')
@section('section', __('Race day'))
@section('content')
<div class="stitch-hero"><div><span class="stitch-eyebrow">{{ __('RACE DAY') }}</span><h1>{{ __('Kit pickup') }}</h1><p>{{ __('Choose an event and scan a runner QR, or enter a registration reference or bib number.') }}</p></div></div>
<div class="stitch-panel" style="max-width:850px">
<form method="POST" action="{{ route('admin.race-day.search') }}" id="scan-form">@csrf
<label for="event_id">{{ __('Event') }}</label>
<select class="stitch-select" id="event_id" name="event_id" required style="width:100%;margin:8px 0 16px"><option value="">{{ __('Choose event') }}</option>@foreach($events as $event)<option value="{{ $event->id }}" @selected((string) old('event_id', request('event_id')) === (string) $event->id)>{{ $event->translated('title') }}</option>@endforeach</select>
<label for="code">{{ __('QR text, registration reference or bib number') }}</label>
<textarea class="stitch-input" name="code" id="code" rows="3" required style="width:100%;height:auto;margin:8px 0">{{ old('code', $code) }}</textarea>
<div style="display:flex;gap:8px;flex-wrap:wrap"><button class="stitch-btn stitch-btn-primary" type="submit">{{ __('Find runner') }}</button><button class="stitch-btn stitch-btn-secondary" type="button" id="start-camera">{{ __('Scan QR with camera') }}</button></div>
<p id="camera-status" role="status" style="margin-top:10px"></p><video id="camera-preview" playsinline muted hidden style="max-width:100%;max-height:280px;border-radius:10px"></video>
</form></div>
@if($code !== '')
<div style="max-width:850px;margin-top:20px">
@if(!request('event_id')) <div class="stitch-panel">{{ __('Choose an event to search.') }}</div> @endif
@forelse($results as $runner)
<article class="stitch-panel" style="margin-bottom:12px">
<h2>{{ $runner->first_name }} {{ $runner->last_name }}</h2>
<p>{{ $runner->registration_code }} · {{ __('Bib') }} {{ $runner->bib_number ?? '—' }} · {{ $runner->race?->distance_label }} · {{ ucfirst($runner->kit_type) }} @if($runner->shirt_size) · {{ $runner->shirt_size }} @endif</p>
<p>{{ __('Registration') }}: {{ ucfirst($runner->status) }} · {{ __('Payment') }}: {{ ucfirst($runner->payment_status) }}</p>
@if($runner->kit_collected_at)<p><strong>{{ __('Kit collected') }}</strong> · {{ $runner->kit_collected_at->format('d M Y H:i') }} · {{ $runner->kitCollectedBy?->name ?? __('Administrator') }}</p>
@elseif($runner->payment_status === 'paid' && $runner->bib_number)
<form method="POST" action="{{ route('admin.registrations.kit-pickup', $runner) }}" onsubmit="return confirm(@js(__('Confirm that this runner has collected the kit?')))">@csrf<button type="submit" class="stitch-btn stitch-btn-primary">{{ __('Confirm kit pickup') }}</button></form>
@else <p>{{ __('Payment and race number are required before kit pickup.') }}</p> @endif
</article>
@empty @if(request('event_id'))<div class="stitch-panel">{{ __('No matching runner found. Check the event and reference.') }}</div>@endif @endforelse
</div>
@endif
@endsection
@push('scripts')
<script>
(() => {
 const button=document.getElementById('start-camera'), video=document.getElementById('camera-preview'), status=document.getElementById('camera-status');
 let stream=null, timer=null;
 const stop=()=>{if(timer)clearInterval(timer);if(stream)stream.getTracks().forEach(t=>t.stop());stream=null;video.hidden=true};
 button.addEventListener('click', async()=>{
   if(stream){stop();return}
   if(!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia){status.textContent=@js(__('Camera scanning is unavailable in this browser. Enter the reference or bib number instead.'));return}
   try {
     const detector=new BarcodeDetector({formats:['qr_code']});
     stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'},audio:false});video.srcObject=stream;video.hidden=false;await video.play();
     status.textContent=@js(__('Point the camera at the runner QR code.'));
     timer=setInterval(async()=>{try{const codes=await detector.detect(video);if(codes.length){document.getElementById('code').value=codes[0].rawValue;stop();status.textContent=@js(__('QR detected. Select the event and find the runner.'));}}catch(e){}},500);
   } catch(e){stop();status.textContent=@js(__('Could not open the camera. Check camera access or enter the reference manually.'));}
 });
 window.addEventListener('pagehide',stop);
})();
</script>
@endpush
