@php
    $types = \App\Http\Controllers\ProfileController::LINK_TYPES;
    $linkLabel = is_string($it['label'] ?? null) ? trim($it['label']) : '';
    $known = collect($types)->first(fn($name) => strcasecmp($name, $linkLabel) === 0);
    $linkType = $it['type'] ?? $known ?? ($linkLabel === '' ? 'Website' : 'Other');
    $custom = $linkType === 'Other';
@endphp
<div class="box stack compact entry">
    <div class="grid two">
        <label>نوع الرابط
            <select name="links[{{$i}}][type]" data-link-type>
                @foreach($types as $type)
                    <option value="{{$type}}" @selected($type===$linkType)>{{$type}}</option>
                @endforeach
            </select>
        </label>
        <label>مين يشوفه؟
            <select name="links[{{$i}}][access]">
                @foreach(config('mtc.audience') as $k=>$txt)
                    <option value="{{$k}}" @selected(($it['access']??'hidden')===$k)>{{$txt}}</option>
                @endforeach
            </select>
        </label>
    </div>
    <label data-link-custom @if(!$custom) hidden @endif>اسم الرابط (اختياري)
        <input name="links[{{$i}}][label]" dir="auto" maxlength="36" placeholder="مثلاً Behance"
               value="{{$custom && $known!=='Other' ? $linkLabel : ''}}" @disabled(!$custom)>
    </label>
    <label>عنوان الرابط<input dir="ltr" type="url" name="links[{{$i}}][url]" maxlength="500" placeholder="https://…" value="{{$it['url']??''}}"></label>
    <button type="button" class="plain danger" data-remove>إزالة الرابط</button>
</div>
