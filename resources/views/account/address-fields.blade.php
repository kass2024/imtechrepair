<x-field label="Label" name="label" :value="$address?->label" required maxlength="30" />
<x-field label="Street address" name="address" :value="$address?->address" required maxlength="250" />
<div class="two"><x-field label="Town or city" name="town" :value="$address?->town" required />
<label class="field">Province<select name="province" required><option value="">Choose a province</option>@foreach(config('store.provinces') as $province)<option @selected(old('province',$address?->province) === $province)>{{ $province }}</option>@endforeach</select></label></div>
<x-field label="Postal code" name="postcode" :value="$address?->postcode" required maxlength="15" />
