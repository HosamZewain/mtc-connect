@push("actions")
<button type="button" class="" data-dialog="compose">{{mtcIcon("plus")}} إعلان جديد</button>
@endpush
@component('admin.slot',['id'=>'compose','heading'=>'إنشاء إعلان'])
<form class="panel stack" method="post" action="/admin/news">@csrf
<input type="hidden" name="token" value="{{old('token',Str::uuid())}}">
<label>عنوان الإشعار<input required name="title" value="{{old('title')}}" maxlength="120"></label>
<label>نص الإعلان<textarea name="body" required maxlength="1800">{{old('body')}}</textarea></label>
<p class="small">الإعلان هيوصل جوّه المنصة. اللي فعّل تنبيهات جهازه ممكن يشوف العنوان ومختصر النص على شاشة القفل.</p>
<h3>تحديد الجمهور</h3><p>سيب الفلاتر فاضية لو الإعلان لكل الأعضاء المقبولين.</p>
<div class="grid two"><label>المدينة<input name="city" value="{{old('city')}}"></label>
<label>التخصص<select name="specialty"><option value="">كل التخصصات</option>@foreach(listingTerms()->get('specialty',[]) as $t)<option value="{{$t->id}}" @selected(old('specialty')==$t->id)>{{$t->label}}</option>@endforeach</select></label>
<label>سنوات الخبرة من<input name="min" type="number" min="0" max="90" value="{{old('min')}}"></label><label>لحد<input name="max" type="number" min="0" max="90" value="{{old('max')}}"></label></div>
<button name="action" value="preview" class="outline">معاينة الإعلان وعدد الأعضاء</button>
@if(session('campaign')&&old('token')===session('campaign.data.token'))
<div class="highlight stack"><b>{{session('campaign.data.title')}}</b><p class="copy">{{session('campaign.data.body')}}</p><b>عدد المستلمين · {{session('campaign.count')}}</b><span>منهم مشتركين في إشعارات الأجهزة · {{session('campaign.pushMembers',0)}}</span>
@if($u->allowed('send')||$u->allowed('broadcast'))<button name="action" value="send" data-confirm="إرسال الإعلان للمستلمين؟">تأكيد الإرسال</button>@endif</div>
@endif</form>

@endcomponent
<div class="data-frame"><table class="data-grid" aria-label="{{$nav[$page][0]}}">
<thead><tr><th scope="col">عنوان الإعلان</th><th scope="col">الجمهور</th><th scope="col">تاريخ الإرسال</th><th scope="col">التفاصيل</th></tr></thead>
<tbody>
@foreach($rows as $a)
<tr>
<td><bdi>{{$a->title}}</bdi></td><td>{{json_decode($a->filters,true)?'فئة محددة':'كل الأعضاء'}}</td><td>{{startsOn($a->created_at)}}</td><td><button type="button" class="soft" data-dialog="news-{{$a->id}}">{{mtcIcon("eye")}} عرض</button>
@component('admin.slot',['id'=>'news-'. $a->id,'heading'=>'نص الإعلان'])
<article class="panel stack compact"><b>{{$a->title}}</b><p class="copy">{{$a->body}}</p><small>{{startsOn($a->created_at)}}</small></article>
@endcomponent
</td>
</tr>
@endforeach
</tbody></table></div>
