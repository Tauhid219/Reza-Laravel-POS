{{-- $name, $label, optional $drawer = checkbox name for "through my cash drawer" with $drawerLabel --}}
<label class="form-label">{{ $label ?? 'Payment Method' }}</label>
<select name="{{ $name ?? 'payment_method' }}" class="form-select" required>
  @foreach(\App\Support\PaymentMethod::LABELS as $value => $text)
    <option value="{{ $value }}" @selected(old($name ?? 'payment_method') === $value)>{{ $text }}</option>
  @endforeach
</select>
@isset($drawer)
  <label class="mt-2 mb-0 small d-block"><input type="checkbox" name="{{ $drawer }}" value="1" @checked(old($drawer))> {{ $drawerLabel ?? 'Paid from my open cash drawer' }}</label>
@endisset
