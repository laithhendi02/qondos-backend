<?php

return [
    // المصادقة (Auth)
    'register_success'             => 'تم التسجيل بنجاح',
    'login_success'                => 'تم تسجيل الدخول بنجاح',
    'logout_success'               => 'تم تسجيل الخروج بنجاح',
    'invalid_credentials'          => 'رقم الجوال أو كلمة المرور غير صحيحة',
    'account_under_review'         => 'حسابك قيد المراجعة من قبل الإدارة',
    'incomplete_profile'           => 'حساب الفني غير مكتمل',

    // الموقع الجغرافي
    'location_updated'             => 'تم تحديث الموقع بنجاح',
    'location_required'            => 'الرجاء تحديث موقعك الجغرافي أولاً',

    // الطلبات (عام)
    'order_created'                => 'تم إنشاء الطلب بنجاح',
    'order_not_available'          => 'هذا الطلب لم يعد متاحاً',
    'order_accepted'               => 'تم قبول الطلب، في انتظار موافقة العميل',
    'order_already_taken'          => 'تم قبول الطلب من قبل فني آخر',
    'order_not_pending_customer'   => 'الطلب ليس في انتظار موافقتك',
    'order_not_in_progress'        => 'الطلب ليس قيد التنفيذ',
    'order_sent_to_customer'       => 'تم تنفيذ الطلب، في انتظار تأكيد العميل',
    'order_not_waiting_confirmation'=> 'الطلب ليس في انتظار تأكيد الإكمال',
    'order_not_open'               => 'الطلب لم يعد مفتوحاً',

    // خدمات الصيانة
    'not_maintenance_service'      => 'الخدمة المحددة ليست خدمة صيانة',

    // تأكيد الفني
    'technician_confirmed'         => 'تم تأكيد الفني، جاري التنفيذ',
    'technician_rejected'          => 'تم رفض الفني',

    // إكمال الطلب والتقييم
    'completion_confirmed'         => 'تم تأكيد الإكمال والتقييم وتسجيل المعاملة المالية',

    // الرصيد والدفع
    'insufficient_balance'         => 'رصيدك غير كافٍ',

    // العروض (Bids)
    'bid_placed'                   => 'تم إرسال عرض السعر بنجاح',
    'bid_already_placed'           => 'لقد قمت بتقديم عرض سابقاً على هذا الطلب',
    'bid_accepted'                 => 'تم قبول العرض وسيبدأ العمل',
    'bid_rejected'                 => 'تم رفض العرض',
    'bid_not_pending'              => 'العرض غير معلق',
    'order_not_available_for_bids' => 'هذا الطلب غير متاح للعروض',

    // الخدمات الخاصة
    'special_order_created'        => 'تم إنشاء طلب الخدمة الخاصة',

    // المحفظة وطلبات التحويل
    'payout_requested'             => 'تم إرسال طلب التحويل للمراجعة',
    'payout_not_available_for_approval' => 'الطلب غير متاح للموافقة',
    'payout_approved'              => 'تمت الموافقة على طلب التحويل وخصم المبلغ من رصيد الفني',
    'payout_not_available_for_rejection' => 'الطلب غير متاح للرفض',
    'payout_rejected'              => 'تم رفض طلب التحويل',

    // الديون والحدود
    'debt_limit_exceeded'          => 'لقد تجاوزت الحد الأعلى للديون. لا يمكنك استقبال طلبات جديدة.',
    'pay_debt_to_accept'           => 'لا يمكنك قبول طلبات جديدة حتى تسدد ديونك',
    'pay_debt_to_bid'              => 'لا يمكنك تقديم عروض حتى تسدد ديونك',

    // إدارة المستخدمين (Admin)
    'user_added'                   => 'تم إضافة المستخدم',
    'user_updated'                 => 'تم تعديل المستخدم',
    'user_deleted'                 => 'تم حذف المستخدم',
    'technician_approved'          => 'تم تفعيل الفني',
    'technician_disapproved'       => 'تم إلغاء تفعيل الفني',
    'technician_blocked'           => 'تم إيقاف الفني',
    'technician_unblocked'         => 'تم إلغاء الإيقاف',
    'not_technician'               => 'المستخدم ليس فنيًا',
    'tech_profile_not_found'       => 'الملف الفني غير موجود',

    // إدارة الخدمات (Admin)
    'service_added'                => 'تم إضافة الخدمة بنجاح',
    'service_updated'              => 'تم تعديل الخدمة',
    'service_deleted'              => 'تم حذف الخدمة',

    // إدارة المحتوى (Admin)
    'content_added'                => 'تمت الإضافة',
    'content_updated'              => 'تم التعديل',
    'content_deleted'              => 'تم الحذف',

    // الإعدادات (Admin)
    'setting_updated'              => 'تم تحديث الإعداد',

    // عامة
    'unauthorized'                 => 'غير مصرح',
    'no_changes'                   => 'لا توجد تغييرات لتطبيقها',
    'profile_updated'              => 'تم تحديث الملف الشخصي بنجاح',
    'available'                    => 'أنت الآن جاهز لاستقبال الطلبات',
    'unavailable'                  => 'أنت الآن غير جاهز',
];