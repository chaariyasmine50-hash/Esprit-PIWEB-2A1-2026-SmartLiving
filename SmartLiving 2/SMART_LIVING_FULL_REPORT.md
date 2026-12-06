# تقرير شامل عن مشروع Smart Living

> هذا التقرير مبني على قراءة ملفات النسخة الحالية، وحالة Git، وفحص قراءة فقط لمخطط قاعدة التطوير. لم تُشغّل أي Migration أو SQL، ولم تتغير ملفات التطبيق أو قاعدة البيانات أثناء إعداد التقرير.

## 1. النسخة الحالية وسجل العمل

- **مسار المشروع:** `C:\xampp_new\htdocs\SmartLiving_UR_Git\SmartLiving 2`
- **الفرع الحالي:** `feature/urban-reporting`
- **آخر Commit:** `4301225` — `Implement smart priority and duplicate incident detection`
- **Commits السابقة الظاهرة:** `9cff1dc` — Incident CRUD؛ `028db99` — IncidentCategory CRUD؛ وقبلها `c5a31c1`.
- **لا توجد Commits بعد `4301225`** في الحالة التي راجعتها، ولا يظهر تغيير staged.

### التغييرات المحلية غير المحفوظة في Commit

الملفات المعدّلة:

- `README.md`
- `docs/urban-reporting-business-rules.md`
- `index.php`
- `models/Incident.php`
- `views/assets/css/admin.css`
- `views/assets/css/style.css`
- `views/assets/js/validation.js`
- `views/incident_detail.php`
- `views/layout_admin.php`

ملفات Task الجديدة غير المتتبعة في Git:

- `controllers/TaskController.php`
- `models/Task.php`
- `views/task_form.php`

حسب سجل الجلسة المتاح، كان تعديل `models/Incident.php` محليًا قبل متابعة Task، وطلب المستخدم الحفاظ عليه. لذلك لا ينبغي استبداله أو التراجع عنه. تغييرات Task وتنسيق Back Office ما زالت ضمن Working Tree وليست Commit.

في هذه المراجعة أُضيف **هذا التقرير فقط**؛ لم أعدّل أو أحذف أي كود أو ملف آخر.

## 2. هيكل المشروع والتقنيات

المجلد `SmartLiving 2` هو تطبيق PHP مستقل، ويحتوي على 45 ملفًا عند الجرد، من ضمنها الأصول والصورة التوضيحية. التقنيات الظاهرة في التنفيذ:

- PHP 8 بأسلوب OOP، وMySQL/MariaDB عبر PDO.
- HTML وCSS وJavaScript للتحقق التفاعلي والتنسيق.
- MVC بسيط من دون Framework: الـModel يمثل البيانات، والـController يتولى المنطق واستعلامات DB، والـView يعرض HTML.

أهم المجلدات والملفات:

- `config/database.php`: اتصال PDO Singleton؛ يقرأ إعدادات الاتصال من Environment Variables.
- `index.php`: نقطة الدخول المركزية، بدء الجلسة، Security Headers، إنشاء Controllers، والتحقق من الحساب ثم توجيه `action` إلى الـController والـView.
- `controllers/`: منطق المصادقة وإدارة الحسابات والبلاغات والتصنيفات والمهام.
- `models/`: `UserModel`, `Incident`, `IncidentCategory`, `Task`؛ تحتوي خصائص وGetters/Setters وتحويل الصفوف إلى Objects.
- `services/`: قواعد Smart Priority وDuplicate Detection، منفصلة عن Controllers.
- `views/`: صفحات Front Office وBack Office، و`layout.php` و`layout_admin.php`، مع `partials` للمساعدة وعرض الرسائل.
- `views/assets/css/`: `style.css` للواجهة العامة و`admin.css` للإدارة.
- `views/assets/js/validation.js`: تحقق المتصفح والتأكيد قبل إجراءات الحذف.
- `migrations/`: سكربت إعداد قاعدة تطوير جديدة وسكربت تحديث تطوير قائم.
- `docs/`: قواعد العمل و`class_diagram.png`.
- `smartliving.sql`: ملف SQL قديم/أساسي منفصل عن Migrations التطوير.

الـRoutes ليست في ملفات Router منفصلة؛ `index.php` يقرأ `action` ويضمّن الـViews المناسبة. استعلامات DB موجودة في Controllers، لا في Views، وتستخدم PDO Prepared Statements.

## 3. Urban Reporting: البلاغات

### الحقول والقواعد

يحتوي جدول `incident` في قاعدة التطوير الحالية على:

`id`, `title`, `description`, `photo`, `latitude`, `longitude`, `location`, `status`, `priority`, `createdAt`, `userId`, `category_id`.

- `title` مطلوب بطول 5–150 حرفًا، و`description` مطلوب بحد أدنى 20 حرفًا، و`location` مطلوب حتى 255 حرفًا.
- الإحداثيات اختيارية، لكن يجب إدخال Latitude وLongitude معًا، وبالنطاق الجغرافي الصحيح.
- الصورة اختيارية، والصيغ المدعومة JPG/PNG/WEBP حتى 3 MB.
- عند الإنشاء، يفرض الخادم `SUBMITTED` ولا يأخذ `status` أو `priority` من المواطن.
- المواطن يستطيع تعديل وحذف **بلاغه هو** عندما تكون حالته `SUBMITTED` فقط. بعد بدء المعالجة، تمنع الواجهة والخادم ذلك.
- المسؤول يستطيع تحديث الحالة والأولوية؛ لا يستطيع اختيار انتقال Status غير مسموح.

### CRUD والحالة والأولوية

الكود ينفذ:

- **Create:** `IncidentController::create()` يتحقق من المستخدم والفئة والمدخلات، ويفحص التكرار، ثم يسجل البلاغ.
- **Read:** `findAllForUser()` يعرض بلاغات مالك الجلسة فقط؛ `findAllAdmin()` يعرض قائمة الإدارة مع بحث وفلاتر؛ `findById()` يفرض الملكية للمستخدم.
- **Update:** `updateOwn()` يسمح للمالك بتعديل بيانات بلاغ `SUBMITTED` فقط.
- **Delete:** `deleteOwn()` يحذف بلاغ المالك إذا بقي `SUBMITTED`، ويرفض الحذف إذا وُجدت له Tasks.
- انتقالات الحالة المسموحة: `SUBMITTED → IN_PROGRESS` أو `REJECTED`، و`IN_PROGRESS → RESOLVED` أو `REJECTED`. `RESOLVED` و`REJECTED` نهائيتان؛ يسمح بإبقاء الحالة كما هي.
- الأولويات النهائية: `LOW`, `MEDIUM`, `HIGH`، ويختارها المسؤول.

الصور لا تُعرض برابط ملف مباشر: `IncidentController::getAuthorizedPhoto()` وRoute `incident_photo` يتحققان من جلسة المستخدم وملكية البلاغ أو صلاحية Admin قبل قراءة الملف.

### Smart Priority Recommendation

`services/IncidentPriorityRecommender.php` يطبق قواعد نصية، وليس AI Model:

- يفحص Category بالاسم، والعنوان والوصف للكلمات/العبارات التي توحي بخطر أو استعجال؛ عند مطابقة عبارة خطر يقترح `HIGH`.
- يقترح `LOW` عادةً لفئات المساحات الخضراء، و`MEDIUM` للإنارة والطرق والنفايات والمياه.
- الفئة غير المعروفة تحصل على اقتراح `MEDIUM` مع سبب يدعو للمراجعة.
- التوصية وسببها يظهران في `views/admin_incidents.php`. لا تُحفظ كأولوية نهائية تلقائيًا؛ التحكم النهائي يبقى للمسؤول.

الحد: المطابقة قائمة على كلمات وقواعد ونفي بسيط، فلا تفهم السياق أو المرادفات فهمًا كاملًا. يلزم أن يراجع المسؤول الحالات المهمة بنفسه.

### Duplicate Incident Detection

`services/IncidentDuplicateDetector.php` يعمل على الخادم:

- يقيّد المرشحين إلى الفئة نفسها والحالات المفتوحة `SUBMITTED` و`IN_PROGRESS` خلال آخر 30 يومًا.
- يطبّع النصوص إلى أحرف صغيرة، ويزيل علامات الترقيم ويوحّد المسافات؛ ويزيل علامات التشكيل عند توافر `Normalizer`.
- يقارن الموقع والعنوان، ويستخدم الوصف كقرينة إضافية. الحدود الحالية: تشابه الموقع لا يقل عن 0.75؛ ويعد العنوان متشابهًا عند 0.60، أو عند 0.45 مع تشابه وصف لا يقل عن 0.60.
- المواطن يرى تنبيهًا عامًا فقط، ويستطيع مراجعة مدخلاته وتأكيد الإرسال إذا كانت المشكلة مختلفة. لا تعرض له أسماء أو أرقام أو صور البلاغات الأخرى.
- في Back Office يمكن إظهار مؤشر `Possible duplicate` للمسؤول.

هذه آلية تشابه تقريبية؛ قد تفوّت صياغات مختلفة أو تنتج تطابقًا غير دقيق، لذلك المؤشر للمراجعة وليس قرار دمج أو حذف تلقائي.

## 4. Incident Categories

الكيان `IncidentCategory` في `models/IncidentCategory.php` و`IncidentCategoryController.php` يحتوي:

`id`, `name`, `description`, `is_active`, `created_at`.

المسؤول يستطيع إنشاء التصنيف وعرضه وتعديله وتفعيله/تعطيله وحذفه. الاسم فريد، والتصنيف المرتبط ببلاغ لا يُحذف. التصنيف المعطّل يبقى محفوظًا ويظهر للإدارة، لكنه لا يُعرض للاختيار عند إنشاء أو تعديل بلاغ جديد. المواطن المسجّل يستطيع تصفح التصنيفات النشطة عبر صفحة Categories.

الربط: `incident.category_id = incident_category.id`. يستخدم `IncidentController` `LEFT JOIN` حتى لا تختفي البلاغات القديمة التي ليس لها تصنيف.

## 5. Task المرتبطة بالبلاغ

الجدول الموجود `task` يُستعمل كما هو، ولا يوجد جدول Task مكرر. الحقول:

`id`, `title`, `description`, `assignedTeam`, `dueDate`, `status`, `incidentId`.

- العلاقة: Incident واحد إلى Tasks متعددة، وكل Task ترتبط ببلاغ واحد عبر `task.incidentId`.
- Admin ينشئ Task من Incident Details، ويستطيع عرضها وتعديلها وحذفها. حالة المهمة الجديدة `TODO`؛ الحالات المقبولة `TODO`, `IN_PROGRESS`, `DONE`.
- `title` مطلوب حتى 150 حرفًا؛ `assignedTeam` نص اختياري حتى 100 حرف؛ `dueDate` اختياري ويجب أن يكون تاريخًا صالحًا، ويسمح بتعديل الموعد إذا أصبح في الماضي.
- المواطن يرى Tasks المرتبطة ببلاغاته فقط للقراءة، دون أزرار الإدارة.
- `TaskController::findForIncident()` يستخدم `JOIN` بين Task وIncident ويقيّد قراءة المواطن بـ`userId`. التعديل والحذف يتحققان من ارتباط Task بالـIncident المطلوب، ويستخدمان POST وCSRF.
- تغيير Task Status لا يحدّث Incident Status تلقائيًا.
- قائمة التفاصيل تعرض Title وAssigned Team وDue Date وStatus؛ حقل Task `description` محفوظ في النموذج والقاعدة، لكنه لا يظهر في قائمة التفاصيل.

صفحة الإدارة هي `incident_show` نفسها، وفيها تفاصيل Incident وإدارة Status/Priority وقسم Tasks. `task_create`, `task_edit`, `task_delete` هي Routes الإدارة. التحقق السابق في المتصفح، حسب سجل الجلسة، شمل الإضافة والتعديل والحذف، رسائل الرجوع إلى Incident Details، Validation، وعزل العرض بين Admin والمواطن.

**ملاحظة مهمة:** قاعدة البيانات تضع `ON DELETE CASCADE` على علاقة Task بالبلاغ، لكن مسار الحذف في `IncidentController::deleteOwn()` يفحص Tasks ويرفض حذف البلاغ المرتبط بها. أي حذف مباشر خارج هذا المسار قد يحذف المهام التابعة تلقائيًا.

## 6. الصفحات والـRoutes والصلاحيات

| الوظيفة | Route / صفحة التنفيذ | الصلاحية |
|---|---|---|
| تسجيل/دخول/خروج | `register`, `login`, `logout` | زائر أو جلسة مسجلة حسب المسار |
| مساحة المستخدم والملف | `dashboard`, `profile`, `password`, `account_delete` | مستخدم مسجل |
| قائمة بلاغات المواطن | `incidents` — `views/incidents.php` | `user`؛ استعلام بالمالك |
| إنشاء/تعديل بلاغ | `incident_create`, `incident_edit` — `views/incident_form.php` | `user`؛ ملكية وStatus على الخادم |
| تفاصيل البلاغ | `incident_show` — `views/incident_detail.php` | المستخدم يرى بلاغه، وAdmin يرى كل البلاغات |
| حذف/صورة البلاغ | `incident_delete`, `incident_photo` | حذف المالك لبلاغ SUBMITTED؛ الصورة بعد فحص الصلاحية |
| تصفح التصنيفات | `incident_categories` | مستخدم مسجل |
| إدارة البلاغات | `admin_incidents`, `admin_incident_update` — `views/admin_incidents.php` | `admin` |
| إدارة التصنيفات | `admin_incident_categories`, `admin_category_create`, `admin_category_edit`, `admin_category_toggle`, `admin_category_delete` | `admin` |
| إدارة المهام | `task_create`, `task_edit`, `task_delete` | `admin`؛ Tasks المواطن للقراءة داخل التفاصيل |
| إدارة الحسابات | `admin`, `admin_users`, `admin_user_create`, `admin_user_edit`, `admin_user_toggle`, `admin_user_delete` | `admin` |

`AuthController::requireAuth()` و`requireRole()` تحمي Routes، كما يعيد `index.php` قراءة المستخدم ودوره وحالته من قاعدة البيانات في كل طلب. التسجيل يفرض Role `user`، وحساب `blocked` لا يستطيع الدخول.

## 7. Database وملفات SQL

### ما في SQL وما تحقق من قاعدة التطوير

ملف `smartliving.sql` يحتوي أوامر `DROP TABLE` وSeed لحسابات تجريبية، وجداول أوسع من Urban Reporting. تعريفه الأصلي لـ`incident` لا يتضمن `location` أو `category_id`؛ لذلك لا ينبغي تشغيله على قاعدة مستخدمة، ولا سيما قاعدة `smartliving`.

ملفا التطوير:

- `migrations/001_create_smartliving_urban_dev.sql`: إنشاء قاعدة التطوير والجداول الأساسية `users`, `incident_category`, `incident`, `task` والفهارس والعلاقات وتصنيفات أولية.
- `migrations/002_upgrade_smartliving_urban_dev.sql`: ترقية قاعدة تطوير قائمة بإضافة Category وحقول/فهرس `incident` الناقصة ومفتاح الفئة، مع الحفاظ على الصفوف الموجودة. لا يعيد إنشاء جدول Task؛ يفترض وجوده في النسخة الأصلية.

في هذه المراجعة اتصلت **للقراءة فقط** وتحققت أن `SELECT DATABASE()` أعاد `smartliving_urban_dev`، وأن الجداول الأربعة المذكورة موجودة. كما تحققت من العلاقات الفعلية:

- `incident.category_id → incident_category.id` مع `ON DELETE RESTRICT`.
- `incident.userId → users.id` مع `ON DELETE CASCADE`.
- `task.incidentId → incident.id` مع `ON DELETE CASCADE`.

لم أراجع محتويات سجلات المستخدمين أو البلاغات، ولم أنفذ SQL أو أكتب إلى قاعدة البيانات. هذا التحقق يخص قاعدة التطوير الموجودة الآن فقط، ولا يثبت أن قاعدة أخرى لها المخطط نفسه.

`config/database.php` افتراضيًا يختار `smartliving` إذا لم تُضبط Environment Variable. توجد نسخة `.htaccess` محلية غير متتبعة ومضافة إلى `.git/info/exclude` تضبط اسم قاعدة التطوير لطلبات Apache. يجب التأكد من تحميل إعداد التطوير قبل أي اختبار يكتب بيانات؛ لا تعتمد على وجود الملف المحلي في نسخة Git أخرى.

## 8. Validation وSecurity

- التحقق من جانب الخادم في Controllers هو الأساس؛ JavaScript في `validation.js` لتحسين تجربة المستخدم فقط.
- عمليات الكتابة تستخدم Prepared Statements، وإعداد PDO يعطل Emulated Prepares.
- POST وCSRF مستخدمان في إنشاء/تعديل/حذف البلاغات والتصنيفات والمهام وإدارة الحسابات، مع مقارنة Token عبر `hash_equals()`.
- يتم Escaping لمخرجات Views بدالة `e()` المبنية على `htmlspecialchars()`.
- كلمات المرور تُخزّن عبر `password_hash()` وتُفحص بـ`password_verify()`؛ وتُجدّد Session ID بعد الدخول.
- توجد Session Cookies بخيارات `HttpOnly`, `SameSite=Lax`, وStrict Mode، ومدة خمول 30 دقيقة، مع عدة Security Headers.
- رفع الصور يتحقق من الامتداد/MIME ومحتوى الصورة والحجم، ويستخدم اسمًا عشوائيًا ومجلد تخزين خارج الويب؛ الوصول يمر عبر Route يفحص الملكية.

### نقاط أمنية/تقنية تستحق المتابعة

1. Route `logout` يعمل عبر GET ورابط مباشر، ولا يظهر له CSRF Token. الأفضل أن يكون إجراءً POST محميًا بـCSRF لتجنب تسجيل خروج غير مقصود عبر طلب خارجي.
2. `session.cookie_secure` معلّق في `index.php`. هذا مناسب للتطوير المحلي غير المشفر، لكن يجب تفعيله عند النشر عبر HTTPS.
3. حذف المستخدم في `UserController` مع `ON DELETE CASCADE` على `incident.userId` قد يحذف بلاغاته ومهامها من قاعدة البيانات. يلزم قرار واضح حول الاحتفاظ بسجل البلاغات قبل استعمال حذف الحساب على بيانات حقيقية.
4. قاعدة `name` في JavaScript تحصر الأحرف في نطاق لاتيني، بينما تحقق PHP يستخدم `\p{L}` ويدعم حروفًا أوسع. قد يرفض المتصفح بعض الأسماء المقبولة في PHP؛ يلزم توحيد القاعدتين.
5. يوجد اختلاف توثيقي: `README.md` ما زال يشرح تشغيل `smartliving.sql` ويعرض بيانات دخول تجريبية، رغم وجود `DROP TABLE` فيه. لم أنقل أي بيانات اعتماد إلى هذا التقرير؛ لا تشغّل الملف على قاعدة موجودة، وراجع بيانات README/SQL قبل مشاركة المشروع.

## 9. الاختبارات وحالتها

### ما شُغّل في هذه المراجعة

- `php -l` لكل ملفات PHP الـ33: **نجح**.
- `node --check` لملف JavaScript واحد: **نجح**.
- `git diff --check`: **نجح**.
- فحص قاعدة التطوير كان قراءة فقط، وتأكد من اسم القاعدة والجداول والعلاقات المذكورة أعلاه.

هذه فحوص Syntax ومخطط، وليست اختبارًا تشغيليًا شاملًا للصفحات أو حالات الحافة.

### سجل الاختبارات اليدوية السابق

حسب سجل الجلسة المتاح، أُجريت سابقًا اختبارات Chrome لعمليات Incident CRUD وIncidentCategory CRUD وSmart Priority وDuplicate Detection. كما سُجل اختبار Task بحساب Admin ومستخدم عادي: إنشاء Task بحالة `TODO`، تعديلها، حذفها، التحقق من رسائل النجاح/الخطأ، عرض القراءة فقط لصاحب البلاغ، وعدم عرض مهام غيره، والتأكد من أن تغيير Task لا يغيّر Status/Priority للبلاغ. أُفيد بتنظيف سجلات الاختبار المؤقتة.

هذه نتائج تاريخية من سياق العمل السابق؛ لم أعد تنفيذ اختبار متصفح في هذه المراجعة. لا يوجد في الملفات التي جردتها مجلد أو Suite اختبارات آلية مخصصة، لذلك لا أستطيع اعتبار Syntax Check دليلًا على أن كل تدفق يعمل حاليًا.

## 10. النواقص والاختلافات والخطوات التالية

- `docs/class_diagram.png` يعرض Incident وTask وعلاقتهما، لكنه لا يعرض `IncidentCategory` أو `category_id`. كما أن رسم Task لا يبيّن `incidentId` ضمن الحقول، رغم وجود علاقة مرسومة. الرسم لا يعكس بدقة جميع حقول وسلوك النسخة الحالية.
- في `views/user_space.php` و`views/layout_admin.php` خدمات Green Events والForum وRewards وComplaints وDonations ظاهرة كـ`Coming soon` أو `soon`، ولا يوجد في المجلد الحالي Controllers/Models تنفيذية لهذه الخدمات. وجودها في README أو SQL لا يعني أنها مكتملة.
- صفحة البلاغ تعرض مهامها للقراءة فقط للمستخدم، لكنها لا تعرض وصف Task حاليًا.
- التشغيل الفعلي لكل Role والـRoutes يعتمد على إعداد XAMPP وقاعدة التطوير والبيانات المحلية؛ لم أتحقق من كل صفحات التطبيق في المتصفح في هذه المراجعة.
- التغييرات المحلية، خاصة Task، غير ملتزمة في Commit. يجب الحفاظ عليها عند المتابعة وعدم استعمال أوامر تمسح Working Tree.

### اقتراحات مرتبة للمرحلة القادمة (دون تنفيذها هنا)

1. قبل أي تعديل لاحق، راجع `git status` واحفظ نسخة/Commit بعد مراجعة المستخدم؛ لا تتراجع عن تعديل `models/Incident.php` المحلي.
2. راجع أمان `logout` عبر POST/CSRF، وتأكد من إعداد قاعدة التطوير قبل اختبارات الكتابة.
3. حدّث `README.md` لإزالة التعليمات التي تشجع تشغيل SQL تدميري وبيانات الدخول التجريبية، وراجع `class_diagram.png` لتضمين Category وحقول Task الحالية.
4. وحّد تحقق الاسم في JavaScript وPHP، واتخذ قرارًا بشأن سياسة الاحتفاظ ببلاغات المستخدم عند حذف حسابه.
5. نفّذ اختبارًا يدويًا جديدًا بعد تثبيت النسخة المحلية، أو أضف اختبارات تكامل صغيرة لمسارات CRUD والصلاحيات إن كانت ضمن خطة الفريق.

## رسالة جاهزة للمساعد التالي

أنت تعمل على Smart Living داخل `C:\xampp_new\htdocs\SmartLiving_UR_Git\SmartLiving 2` وعلى الفرع `feature/urban-reporting`. آخر Commit هو `4301225`. اقرأ التقرير وراجع `git status` قبل أي عمل: يوجد عمل محلي غير ملتزم، وملفات Task جديدة غير متتبعة، كما يوجد تعديل سابق مهم في `models/Incident.php` يجب الحفاظ عليه. لا تستخدم `reset` أو `checkout` لإزالة هذه التغييرات.

الموديول الحالي يشمل Incident CRUD وIncidentCategory CRUD وSmart Priority Recommendation وDuplicate Detection، ويضيف Task مرتبطة بـIncident عبر `task.incidentId`. Routes المهام موجودة في `index.php`، و`TaskController.php`, `Task.php`, `task_form.php` غير متتبعة حتى الآن. قاعدة التطوير التي تحققت منها هي `smartliving_urban_dev`؛ `config/database.php` يرجع إلى `smartliving` عند غياب الإعداد، لذلك تحقق من `SELECT DATABASE()` قبل أي اختبار يكتب بيانات. لا تشغّل `smartliving.sql` ولا أي Migration تلقائيًا؛ ملف SQL الأصلي يحتوي `DROP TABLE`. لا تغيّر User Management أو Authentication أو قاعدة البيانات من دون طلب.

في هذه الجولة أُنشئ هذا التقرير فقط، ولم يُعدّل أي كود أو تُكتب بيانات. فحوص PHP وJavaScript و`git diff --check` نجحت؛ أما نتائج Chrome المذكورة أعلاه فهي من الاختبارات السابقة وليست إعادة اختبار في هذه الجولة.
