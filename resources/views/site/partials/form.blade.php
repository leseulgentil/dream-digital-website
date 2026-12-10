{{--
  Formulaire public branché (commercial, support, interconnexion, tarif, suppression des données).
  Reprend la présentation des gabarits TplFormulaire / TplJuridique de la maquette.
  Variables : $action, $fields (SiteView::fields), $submit, $confText, $privacyHref, $t, $lead (facultatif).
--}}
@php
  $errors = $errors ?? new \Illuminate\Support\ViewErrorBag;
  $status = session('status');
@endphp
<form method="post" action="{{ $action }}" data-site-form novalidate style="{{ $formStyle ?? 'display: flex; flex-direction: column; gap: 16px' }}">
  @csrf
  @if (! empty($lead))<p style="margin: 0; color: #555555">{{ $lead }}</p>@endif
  @if ($status)
    <div class="site-alert site-alert--ok" role="status" tabindex="-1" data-form-status>{{ $status }}</div>
  @endif
  @if ($errors->any())
    <div class="site-alert site-alert--err" role="alert" tabindex="-1" data-form-errors>
      {{ $t['formErrors'] ?? (app()->getLocale() === 'en' ? 'Please check the highlighted fields.' : 'Merci de vérifier les champs signalés.') }}
    </div>
  @endif
  {{-- Champ piège anti-robots : invisible pour les humains. --}}
  <div aria-hidden="true" style="position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 14px 16px">
    @foreach ($fields as $f)
      @php
        $err = $errors->first($f['name']) ?: $errors->first($f['name'] . '.*');
        $errId = $f['id'] . '-err';
        $describedBy = trim(($f['hasHint'] ? $f['id'] . '-hint ' : '') . ($err ? $errId : ''));
      @endphp
      <div style="display: flex; flex-direction: column; gap: 6px; min-width: 0; {{ $f['span'] }}">
        @if ($f['isChecks'])
          <fieldset style="border: 0; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 6px" @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
            <legend style="font-size: 13.5px; font-weight: 700; padding: 0; margin-bottom: 6px">{{ $f['label'] }}@if ($f['req'])<span aria-hidden="true" style="color: #b42318"> *</span>@endif</legend>
            <div style="display: flex; flex-wrap: wrap; gap: 8px">
              @foreach ($f['opts'] as $o)
                <label style="min-height: 40px; padding: 0 12px; display: inline-flex; align-items: center; gap: 8px; border: 1px solid #d0d0d0; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; background: #FFFFFF"><input type="checkbox" name="{{ $f['name'] }}[]" value="{{ $o['v'] }}" @checked(in_array($o['v'], $f['vals'], true)) style="width: 18px; height: 18px; accent-color: #0B4847">{{ $o['l'] }}</label>
              @endforeach
            </div>
          </fieldset>
        @else
          <label for="{{ $f['id'] }}" style="font-size: 13.5px; font-weight: 700">{{ $f['label'] }}@if ($f['req'])<span aria-hidden="true" style="color: #b42318"> *</span>@endif</label>
          @if ($f['isText'])
            <input id="{{ $f['id'] }}" name="{{ $f['name'] }}" class="fld" type="{{ $f['type'] }}" value="{{ $f['val'] }}" placeholder="{{ $f['ph'] }}" autocomplete="{{ $f['ac'] }}" @if ($f['req']) required aria-required="true" @endif @if ($err) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
          @elseif ($f['isArea'])
            <textarea id="{{ $f['id'] }}" name="{{ $f['name'] }}" class="fld" rows="5" placeholder="{{ $f['ph'] }}" style="resize: vertical" @if ($f['req']) required aria-required="true" @endif @if ($err) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>{{ $f['val'] }}</textarea>
          @elseif ($f['isSelect'])
            <select id="{{ $f['id'] }}" name="{{ $f['name'] }}" class="fld" @if ($f['req']) required aria-required="true" @endif @if ($err) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
              @foreach ($f['opts'] as $o)
                <option value="{{ $o['v'] }}" @selected((string) $o['v'] === $f['val'])>{{ $o['l'] }}</option>
              @endforeach
            </select>
          @endif
        @endif
        @if ($f['hasHint'])<span id="{{ $f['id'] }}-hint" style="font-size: 12.5px; color: #6e6e6e">{{ $f['hint'] }}</span>@endif
        @if ($err)<span id="{{ $errId }}" class="site-field-error">{{ $err }}</span>@endif
      </div>
    @endforeach
  </div>
  <label style="display: flex; gap: 10px; align-items: flex-start; font-size: 14px; color: #444444; cursor: pointer">
    <input type="checkbox" name="consent" value="1" required @checked(old('consent')) @if ($errors->has('consent')) aria-invalid="true" aria-describedby="consent-err" @endif style="width: 20px; height: 20px; margin-top: 2px; flex-shrink: 0; accent-color: #0B4847">
    <span>{{ $t['consent'] ?? '' }} <a href="{{ $privacyHref }}" style="color: #083433; text-decoration: underline">{{ $t['privacy'] ?? '' }}</a>.</span>
  </label>
  @if ($errors->has('consent'))<span id="consent-err" class="site-field-error">{{ $errors->first('consent') }}</span>@endif
  <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center">
    <button type="submit" style="min-height: 48px; padding: 0 22px; border: 0; border-radius: 10px; background: #0B4847; color: #FFFFFF; font-weight: 700; font-size: 15px">{{ $submit }}</button>
  </div>
  @if (! empty($confText))
    <div style="display: flex; gap: 10px; padding: 12px 14px; border-radius: 12px; background: #e6f5f0; color: #075c46; font-size: 14px"><span style="width: 20px; height: 20px; border-radius: 50%; background: #e6f5f0; color: #0b8b6b; display: grid; place-items: center; flex-shrink: 0; margin-top: 2px"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink: 0"><path d="M5 12l5 5L20 7"></path></svg></span><span><b>{{ $t['confTitle'] ?? '' }}</b> {{ $confText }}</span></div>
  @endif
</form>
