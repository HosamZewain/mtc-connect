<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Keep existing IDs because approved member profiles and filters reference them.
    private const LABELS = [
        'field' => ['تطوير البرمجيات' => 'Software Development', 'التصميم' => 'Design', 'التسويق' => 'Marketing', 'المبيعات وتطوير الأعمال' => 'Sales & Business Development', 'إدارة المنتجات والمشروعات' => 'Product & Project Management', 'التعليم والتدريب' => 'Education & Training', 'البيانات والذكاء الاصطناعي' => 'Data & AI', 'التوظيف والموارد البشرية' => 'Human Resources', 'التشغيل والتمويل' => 'Operations & Finance', 'تكنولوجيا المعلومات' => 'Information Technology', 'ريادة الأعمال' => 'Entrepreneurship', 'مجال آخر' => 'Other'],
        'specialty' => ['تطوير الواجهات' => 'Frontend Development', 'تطوير الخلفية' => 'Backend Development', 'تطبيقات الموبايل' => 'Mobile Development', 'تطوير متكامل' => 'Full Stack Development', 'اختبار البرمجيات' => 'Quality Assurance', 'تصميم تجربة المستخدم' => 'UI/UX Design', 'أمن المعلومات' => 'Cybersecurity', 'البنية التحتية' => 'Cloud & DevOps', 'تحليل البيانات' => 'Data Analytics', 'نمو الأعمال' => 'Business Growth', 'المبيعات' => 'Sales', 'صناعة المحتوى' => 'Content Creation', 'إدارة المنتجات' => 'Product Management', 'تخصص آخر' => 'Other'],
        'skill' => ['التسويق الرقمي' => 'Digital Marketing', 'البيع للشركات' => 'B2B Sales', 'إدارة الفرق' => 'Team Leadership', 'كتابة المحتوى' => 'Copywriting', 'إدارة المشاريع' => 'Project Management', 'التعلم الآلي' => 'Machine Learning', 'تحليل الأعمال' => 'Business Analysis', 'اختبار البرمجيات' => 'Software Testing', 'لسه بتعلم' => 'Learning', 'مهارة أخرى' => 'Other'],
        'industry' => ['المطاعم' => 'Food & Beverage', 'التجارة الإلكترونية' => 'E-commerce', 'التعليم' => 'Education', 'الصحة' => 'Healthcare', 'الخدمات المالية' => 'Financial Services', 'الصناعة' => 'Manufacturing', 'البرمجيات' => 'Software & SaaS', 'العقارات' => 'Real Estate', 'التصدير' => 'Export'],
    ];

    private const EXTRA = [
        'field' => ['Executive Leadership' => 'C-Level Executive Management إدارة عليا قيادة تنفيذية', 'Business Strategy' => 'استراتيجية الأعمال', 'Technology Leadership' => 'CTO القيادة التقنية'],
        'specialty' => ['Engineering Management' => 'إدارة الفرق الهندسية', 'Technology Strategy' => 'CTO استراتيجية التكنولوجيا', 'Enterprise Architecture' => 'معمارية المؤسسات', 'General Management' => 'CEO الإدارة العامة', 'Operations Management' => 'COO إدارة العمليات', 'Venture Capital' => 'VC الاستثمار الجريء'],
        'skill' => ['Strategic Planning' => 'التخطيط الاستراتيجي', 'Team Building' => 'بناء فرق العمل', 'Technical Leadership' => 'القيادة التقنية', 'Digital Transformation' => 'التحول الرقمي', 'IT Governance' => 'حوكمة تكنولوجيا المعلومات', 'Budgeting' => 'إدارة الميزانيات', 'Scaling Engineering Teams' => 'توسيع الفرق الهندسية', 'Product Strategy' => 'استراتيجية المنتج', 'Fundraising' => 'جمع التمويل', 'Go-to-Market Strategy' => 'GTM دخول السوق', 'Stakeholder Management' => 'إدارة أصحاب المصلحة'],
    ];

    public function up(): void
    {
        Schema::create('profile_drafts', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $t->longText('payload');
            $t->uuid('revision');
            $t->timestamps();
        });
        foreach (self::LABELS as $kind => $terms) {
            foreach ($terms as $old => $new) {
                $row = DB::table('terms')->where(['kind' => $kind, 'label' => $old, 'state' => 'active'])->whereNull('author')->first();
                if (! $row || DB::table('terms')->where(['kind' => $kind, 'label' => $new])->exists()) {
                    continue;
                }
                $alias = trim($old.' '.($row->alias === $new ? '' : $row->alias));
                DB::table('terms')->where('id', $row->id)->update(['label' => $new, 'alias' => mb_substr($alias, 0, 120)]);
            }
        }
        foreach (self::EXTRA as $kind => $terms) {
            foreach ($terms as $label => $alias) {
                DB::table('terms')->insertOrIgnore(compact('kind', 'label', 'alias') + ['state' => 'active', 'created_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Labels and added terms can be in use by existing members.
        Schema::dropIfExists('profile_drafts');
    }
};
