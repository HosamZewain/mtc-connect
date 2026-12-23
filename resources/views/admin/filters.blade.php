<form method="get" class="panel admin-filters" action="/admin/{{$page}}">
<label>البحث<input type="search" name="q" maxlength="100" value="{{request('q')}}" placeholder="{{['reports'=>'رقم البلاغ أو العنصر','audit'=>'الإجراء أو رقم المسؤول','events'=>'المناسبة أو المكان','news'=>'العنوان أو النص','companies'=>'الشركة أو التخصص أو العضو','opps'=>'عنوان الفرصة أو العضو','terms'=>'الاسم أو كلمة بديلة'][$page]??'الاسم أو الرقم'}}"></label>
@foreach(['state'=>[$table['label'],$table['states']],'kind'=>['النوع',$table['kinds']],'sort'=>['الترتيب',$table['sorts']]] as $field=>[$label,$options])
@if($options)
<label>{{$label}}<select name="{{$field}}">
@if($field!=='sort')<option value="">الكل</option>@endif
@foreach($options as $key=>$title)
<option value="{{$key}}" @selected(($field==='state'?$table['state']:request($field))===$key)>{{$title}}</option>
@endforeach</select></label>
@endif
@endforeach
<button>{{mtcIcon('search')}} بحث</button>
@if(request()->query())<a href="/admin/{{$page}}">مسح الفلاتر</a>@endif
</form>
