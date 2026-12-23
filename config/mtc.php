<?php

return [
    'registration' => env('MTC_REGISTRATION', true),
    'payments' => ['paid' => 'Paid', 'free' => 'Free', 'equity' => 'Equity Partnership', 'private' => 'أفضل عدم الإفصاح'],
    'audience' => ['hidden' => 'مخفي', 'contacts' => 'جهات اتصالي فقط', 'members' => 'كل الأعضاء'],
    'kind_aliases' => [
        'توجيه مهني' => ['mentor', 'mentorship', 'منتور', 'مينتور', 'إرشاد مهني', 'مرشد'],
        'شراكة' => ['شريك', 'cofounder', 'co-founder', 'partner'],
        'توظيف' => ['وظيفة', 'شغل', 'job', 'jobs'],
        'استشارة' => ['استشارات', 'consultant', 'استشاري'],
        'مشروع مستقل' => ['فريلانسر', 'فريلانس', 'freelancer'],
        'مساعدة سريعة' => ['help', 'مساعدة'], 'تدريب' => ['كورس', 'internship'],
    ],
    'kinds' => ['شراكة', 'توظيف', 'توجيه مهني', 'تدريب', 'مساعدة سريعة', 'استشارة', 'مشروع مستقل', 'تعارف مهني', 'أخرى'],
    'kind_labels' => ['شراكة' => 'Partnership', 'توظيف' => 'Hiring', 'توجيه مهني' => 'Mentoring', 'تدريب' => 'Training', 'مساعدة سريعة' => 'Quick Help', 'استشارة' => 'Consulting', 'مشروع مستقل' => 'Freelance Project', 'تعارف مهني' => 'Networking', 'أخرى' => 'Other'],
    'categories' => ['field' => 'Fields', 'specialty' => 'Specialties', 'skill' => 'Skills', 'industry' => 'Industries'],
    'terms' => [
        'field' => ['تطوير البرمجيات' => 'Software Development', 'التصميم' => 'Design', 'التسويق' => 'Marketing', 'المبيعات وتطوير الأعمال' => 'Sales', 'إدارة المنتجات والمشروعات' => 'Product Management', 'التعليم والتدريب' => 'Education', 'البيانات والذكاء الاصطناعي' => 'AI', 'التوظيف والموارد البشرية' => 'HR', 'التشغيل والتمويل' => 'Finance', 'تكنولوجيا المعلومات' => 'IT', 'ريادة الأعمال' => 'Startup', 'مجال آخر' => 'Other'],
        'specialty' => ['تطوير الواجهات' => 'Frontend', 'تطوير الخلفية' => 'Backend', 'تطبيقات الموبايل' => 'Mobile', 'تطوير متكامل' => 'Full Stack', 'اختبار البرمجيات' => 'QA', 'تصميم تجربة المستخدم' => 'UX UI', 'أمن المعلومات' => 'Security', 'البنية التحتية' => 'DevOps', 'تحليل البيانات' => 'Data', 'نمو الأعمال' => 'Growth', 'المبيعات' => 'Sales', 'صناعة المحتوى' => 'Content', 'إدارة المنتجات' => 'Product', 'تخصص آخر' => 'Other'],
        'skill' => ['Laravel' => 'PHP', 'React' => 'JavaScript', 'Flutter' => 'Dart', 'Python' => 'بايثون', 'Figma' => 'فيجما', 'التسويق الرقمي' => 'Digital Marketing', 'البيع للشركات' => 'B2B Sales', 'إدارة الفرق' => 'Leadership', 'كتابة المحتوى' => 'Copywriting', 'إدارة المشاريع' => 'Project Management', 'التعلم الآلي' => 'Machine Learning', 'تحليل الأعمال' => 'BA', 'اختبار البرمجيات' => 'Testing', 'لسه بتعلم' => 'Learning', 'مهارة أخرى' => 'Other'],
        'industry' => ['المطاعم' => 'Restaurants', 'التجارة الإلكترونية' => 'Ecommerce', 'التعليم' => 'Education', 'الصحة' => 'Health', 'الخدمات المالية' => 'Fintech', 'الصناعة' => 'Manufacturing', 'البرمجيات' => 'SaaS', 'العقارات' => 'Real Estate', 'التصدير' => 'Export']],
    'vapid' => ['publicKey' => env('VAPID_PUBLIC_KEY'), 'privateKey' => env('VAPID_PRIVATE_KEY'), 'subject' => env('VAPID_SUBJECT', env('APP_URL'))],
    'roles' => ['dashboard' => 'عرض إحصائيات المجتمع', 'review' => 'مراجعة العضوية', 'accept' => 'قبول العضويات', 'reject' => 'رفض وطلب استكمال', 'suspend' => 'إيقاف الحسابات وإعادتها', 'deletion' => 'تنفيذ طلبات الحذف', 'reports' => 'مراجعة البلاغات', 'reviewCompanies' => 'مراجعة ونشر وإخفاء الشركات', 'opps' => 'مراجعة الفرص', 'publishOpp' => 'اعتماد الفرص', 'closeOpp' => 'إغلاق الفرص', 'editEvent' => 'تحرير المناسبات', 'publishEvent' => 'نشر المناسبات', 'cancelEvent' => 'إلغاء المناسبات', 'rsvp' => 'إدارة التسجيلات', 'content' => 'تحرير الصفحة العامة', 'publishSite' => 'نشر الصفحة العامة', 'terms' => 'إدارة القوائم', 'suggestions' => 'مراجعة الاقتراحات', 'badges' => 'إنشاء الشارات', 'award' => 'منح وسحب الشارات', 'compose' => 'تجهيز الإعلانات', 'send' => 'إرسال لفئة', 'broadcast' => 'إرسال للجميع'],
    'states' => ['draft' => 'مسودة', 'pending' => 'قيد المراجعة', 'revise' => 'مطلوب استكمال', 'rejected' => 'مرفوض', 'active' => 'مقبول', 'suspended' => 'موقوف', 'closed' => 'مغلق', 'published' => 'منشور', 'cancelled' => 'ملغى', 'waiting' => 'انتظار', 'confirmed' => 'مؤكد', 'withdrawn' => 'مسحوب', 'accepted' => 'مقبول', 'declined' => 'معتذر', 'ended' => 'منتهٍ', 'expired' => 'منتهي الصلاحية', 'open' => 'جديد', 'assigned' => 'قيد المراجعة', 'archived' => 'مؤرشف', 'blocked' => 'محظور'],
];
