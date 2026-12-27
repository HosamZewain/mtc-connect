@if(in_array('role', $fields, true))
<label>المسمى الوظيفي
<input name="role" required maxlength="90" autocomplete="organization-title" dir="auto" placeholder="مثلاً مهندس أو طالب" value="{{is_string(old('role')) ? old('role') : ''}}" @error('role') aria-invalid="true" @enderror>
</label>
@endif
@if(in_array('whatsapp', $fields, true))
<div>
<label>رقم الموبايل (WhatsApp)
<input name="whatsapp" required type="tel" autocomplete="tel" inputmode="tel" dir="ltr" maxlength="40" placeholder="01XXXXXXXXX" value="{{is_string(old('whatsapp')) ? old('whatsapp') : ''}}" aria-describedby="mobile-hint" @error('whatsapp') aria-invalid="true" @enderror>
</label>
<small id="mobile-hint" class="muted">هنضيف كود مصر تلقائيًا. لو رقمك من دولة تانية، ابدأ بـ <bdi dir="ltr">+</bdi> وكود الدولة.</small>
</div>
@endif
