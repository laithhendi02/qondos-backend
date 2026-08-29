# 🛠️ Qondos - Backend RESTful API

![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![REST API](https://img.shields.io/badge/REST-API-blue?style=for-the-badge)
![Sanctum](https://img.shields.io/badge/Laravel-Sanctum-orange?style=for-the-badge)

**Qondos Backend** هو المحرك الأساسي (RESTful API) لمنصة تطبيق **قندوس (Qondos)** لخدمات الصيانة المنزلية المعتمدة على تحديد الموقع الجغرافي. يوفر النظام حلولاً متكاملة لإدارة طلبات العمالة والتواصل بين العملاء، الفنيين، ولوحة تحكم الإدارة.

---

## 🌟 المميزات الرئيسية (Key Features)

### 👤 تطبيق العميل (Customer App)
- **المصادقة وإدارة الحساب:** تسجيل الحساب، الدخول، وتحديث الملف الشخصي والموقع الجغرافي (Lat/Lng).
- **طلبات الصيانة المباشرة:** إنشاء طلبات الصيانة بالصوت والصور وتحديد مواعيد الزيارة مع دعم الدفع النقدي والإلكتروني.
- **الخدمات الخاصة (المزايدات):** إنشاء طلبات خاصة وتلقي عروض الأسعار (Bids) من الفنيين والموافقة عليها.
- **نظام التقييم:** إمكانية تقييم الفنيين بعد إكمال الطلب.

### 👷 تطبيق الفني (Technician App)
- **التسجيل الذكي:** تقديم أوراق التوثيق (الهوية، الحساب البنكي، التخصص) للمراجعة الإدارية.
- **نظام الموقع والجاهزية:** تصفية الطلبات القريبة بناءً على الموقع الجغرافي وخاصية التفرغ (Available/Unavailable).
- **المحفظة المالية (Wallet):** تتبع الأرباح والمبالغ المعلقة وتقديم طلبات سحب الأرباح (Payouts).

### 👨‍💼 لوحة تحكم الإدارة (Admin Panel)
- **إدارة المستخدمين:** تفعيل وتجميد حسابات الفنيين والعملاء، وتزويد أرصدة المحافظ.
- **إدارة الخدمات والمحتوى:** التحكم في كتالوج الخدمات وتحديث الشروط والأحكام.
- **المالية والتقارير:** معالجة طلبات السحب وتوفير تقارير مالية شاملة للإيرادات والعمولات.

---

## 🛠️ البنية البرمجية (Architecture & Directory Structure)

تم تنظيم متحكمات المشروع (Controllers) وفق النمط البرمجي الصحيح لتوزيع المسؤوليات:

```text
app/Http/Controllers/Api/
├── CustomerAuthController.php       # مصادقة العميل
├── OrderController.php              # طلبات العميل
├── ServiceController.php             # كتالوج الخدمات
├── TechnicianAuthController.php   # مصادقة الفني
├── TechnicianOrderController.php    # طلبات الفني
├── TechnicianWalletController.php   # محفظة الفني
└── Admin/                           # لوحة تحكم الإدارة
    ├── ContentController.php        # إدارة المحتوى
    ├── FinanceController.php        # إدارة المالية والتقارير
    ├── ServiceController.php        # إدارة الخدمات
    ├── SettingController.php        # إعدادات النظام
    └── UserController.php           # إدارة المستخدمين