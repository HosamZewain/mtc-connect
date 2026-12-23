<div class="box stack compact entry" data-item><div class="grid two">
<label>الاتجاه<select name="items[{{$i}}][side]" data-side><option value="offer">أقدر أقدم</option><option value="need" @selected(($it['side']??'')==='need')>بدور على</option></select></label>
<label>نوع التعاون<select name="items[{{$i}}][kind]"><option value="">نوع التعاون (اختياري)</option>@foreach(config('mtc.kind_labels') as $kind=>$kindLabel)<option value="{{$kind}}" @selected(($it['kind']??'')===$kind)>{{$kindLabel}}</option>@endforeach</select></label></div>
<label>التفاصيل<textarea name="items[{{$i}}][description]" maxlength="500" placeholder="اشرح الموضوع وأول خطوة مناسبة ليك">{{$it['description']??''}}</textarea></label>
<label data-offer>المقابل للخدمة * مطلوب عند النشر<select name="items[{{$i}}][payment]"><option value="">اختار المقابل</option>@foreach(config('mtc.payments') as $k=>$pay)<option value="{{$k}}" @selected(($it['payment']??'')===$k)>{{$pay}}</option>@endforeach</select></label>
<label data-need class="check"><input type="checkbox" name="items[{{$i}}][private]" @checked(!empty($it['private']))>خاص بيا ومش ظاهر لغيري</label>
<div class="spread"><label class="check"><input type="checkbox" name="items[{{$i}}][paused]" @checked(!empty($it['paused']))>إيقاف مؤقت</label><button type="button" class="plain danger" data-remove>إزالة البند</button></div>
</div>
