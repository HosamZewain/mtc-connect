<div class="entry co-social box">
<label>المنصة<select name="links[{{$index}}][type]" data-company-platform>
@foreach(\App\Models\Company::NETWORKS as $platform)<option @selected(($item['type']??'LinkedIn')===$platform)>{{$platform}}</option>@endforeach
</select></label>
<label data-company-other @if(($item['type']??'')!=='Other') hidden @endif>اسم الرابط<input maxlength="40" name="links[{{$index}}][label]" value="{{($item['type']??'')==='Other'?($item['label']??''):''}}"></label>
<label class="co-url">الرابط<input type="url" name="links[{{$index}}][url]" maxlength="500" dir="ltr" placeholder="https://…" value="{{$item['url']??''}}"></label>
<button type="button" class="plain danger" data-remove aria-label="إزالة الرابط">{{mtcIcon('trash-2')}}</button>
</div>
