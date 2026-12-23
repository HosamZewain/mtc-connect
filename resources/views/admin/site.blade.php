@php
$draft=setting('draft');
$s=$draft??setting('site',siteDefaults());
@endphp
<div class="spread"><a href="/admin/preview" class="btn outline" target="_blank" rel="noopener">معاينة الصفحة</a>
@if($draft&&$me->allowed('publishSite'))
<form method="post" action="/admin/content" data-confirm="نشر آخر مسودة محفوظة لكل الزوّار؟">@csrf<input type="hidden" name="version" value="{{hash('sha256',json_encode($draft))}}"><button name="action" value="publish">نشر النسخة المحفوظة</button></form>@endif</div>
@php
$edit=$me->allowed('content');
$sections=collect(['intro'=>'المقدمة','stats'=>'الإحصائيات','features'=>'مميزات المنصة','gallery'=>'صور اللقاءات','join'=>'دعوة الانضمام'])->sortBy(fn($txt,$key)=>$s[$key]['order']);
@endphp
<div class="panel admin-filters">
<label>بحث في الأقسام<input type="search" data-search placeholder="اسم القسم أو العنوان"></label>
<label>الظهور<select data-filter><option value="">الكل</option><option value="yes">ظاهر للزوّار</option><option value="no">مخفي</option></select></label>
<small data-count role="status"></small></div>
<form method="post" action="/admin/content" class="stack">@csrf
@if($edit)<label>نص زر الانضمام<input required name="cta" value="{{old('cta',$s['cta'])}}" maxlength="50"></label>@endif
<div class="data-frame"><table class="data-grid" aria-label="أقسام الصفحة"><thead><tr><th>القسم</th><th>العنوان</th><th>ظاهر للزوّار</th><th>الترتيب</th><th>المحتوى</th></tr></thead><tbody>
@foreach($sections as $key=>$txt)
<tr data-key="{{$txt}} {{$s[$key]['title']}}" data-kind="{{$s[$key]['visible']?'yes':'no'}}">
<td>{{$txt}}</td>
@if($edit)
<td><input name="sections[{{$key}}][title]" aria-label="عنوان {{$txt}}" value="{{old('sections.'.$key.'.title',$s[$key]['title'])}}" required maxlength="90"></td>
<td><input type="checkbox" aria-label="إظهار {{$txt}}" name="sections[{{$key}}][visible]" @checked(old('sections')?old('sections.'.$key.'.visible'):$s[$key]['visible'])></td>
<td><input class="ordinal" type="number" required min="1" max="50" aria-label="ترتيب {{$txt}}" name="sections[{{$key}}][order]" value="{{old('sections.'.$key.'.order',$s[$key]['order'])}}"></td>
<td><button type="button" class="soft" data-dialog="section-{{$key}}">{{mtcIcon("pencil")}} تحرير</button>
@component('admin.slot',['id'=>'section-'. $key,'heading'=>'محتوى القسم'])
<h3>{{$txt}}</h3>
<label>{{$key==='stats'?'تسميات المسجلين وأعضاء المجتمع والشركات والفرص والمناسبات بالترتيب، افصل بينها بعلامة |':'الوصف'}}<textarea maxlength="700" required name="sections[{{$key}}][body]">{{old('sections.'.$key.'.body',$key==='stats'?implode('|',\App\Support\CommunityStats::labels($s[$key]['body'])):$s[$key]['body'])}}</textarea></label>
@if($key==='gallery')<a class="btn outline" href="/admin/gallery">{{mtcIcon('images')}} إدارة صور معرض اللقاءات</a>
@elseif($key==='features')
@foreach($s['cards'] as $id=>$card)<div class="box stack"><label>الميزة {{$id+1}}<input required name="cards[{{$id}}][0]" maxlength="60" value="{{old('cards.'.$id.'.0',$card[0])}}"></label><textarea name="cards[{{$id}}][1]" maxlength="280" required>{{old('cards.'.$id.'.1',$card[1])}}</textarea></div>@endforeach
@endif
<button type="button" data-dismiss>الرجوع للجدول</button>
@endcomponent
</td>
@else
<td>{{$s[$key]['title']}}</td><td>{{$s[$key]['visible']?'نعم':'لا'}}</td><td>{{$s[$key]['order']}}</td><td><a href="/admin/preview#{{$key}}">معاينة</a></td>
@endif
</tr>
@endforeach
</tbody></table></div>
@if($edit)<button name="action" value="save">حفظ المسودة للمعاينة</button>@endif</form>
