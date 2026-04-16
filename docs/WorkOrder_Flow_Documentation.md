# Work Order System - Complete Flow Documentation
# نظام أوامر العمل - توثيق كامل للتدفقات

---

## جدول المحتويات

1. [نظرة عامة على الأنواع والحالات](#overview)
2. [Corrective Work Order - أمر عمل صيانة تصحيحية](#corrective)
3. [PPM Work Order - أمر عمل صيانة وقائية](#ppm)
4. [Supply Work Order - أمر عمل توريدات](#supply)
5. [Services Work Order - أمر عمل خدمات](#services)
6. [External Parts Flow - تدفق قطع الغيار الخارجية](#external-parts)

---

## <a name="overview"></a> 1. نظرة عامة

### أنواع أوامر العمل (4 أنواع)

| النوع | الكود | الوصف |
|-------|-------|-------|
| **Corrective** | `COR-{n}` | صيانة تصحيحية (إصلاح أعطال) |
| **PPM** | `PPM-{n}` | صيانة وقائية مجدولة |
| **Supply** | `SUP-{n}` | توريدات ومستلزمات |
| **Services** | `SVC-{n}` | خدمات عامة |

### جميع الحالات الممكنة (wo_status)

| الحالة | الوصف | الأنواع المستخدمة |
|--------|-------|-------------------|
| `New` | جديد - تم إنشاؤه | الكل |
| `In Process` | قيد التنفيذ | الكل |
| `Need Parts` | يحتاج قطع غيار | Corrective, PPM, Services |
| `Waiting Parts` | في انتظار قطع الغيار | Corrective |
| `Hold` | معلق (يتطلب سبب) | Corrective, PPM, Services |
| `Escalated to Central` | تم تصعيده للمعمل المركزي | Corrective فقط |
| `External Parts Requested` | تم طلب قطع غيار خارجية | Corrective, PPM, Services |
| `Parts Under Review` | عرض أسعار قيد المراجعة | Corrective, PPM, Services |
| `Parts Approved` | تمت الموافقة على القطع | Corrective, PPM, Services |
| `Complete` | مكتمل | الكل |
| `Closed` | مغلق | الكل |

### حالات الموافقة (approval_status)

| الحالة | الوصف |
|--------|-------|
| `Pending` | في انتظار موافقة المدير |
| `Manager Approved` | وافق المدير |
| `Admin Approved` | وافق الأدمن |
| `Rejected` | مرفوض ومغلق |

### الأدوار المشاركة

| الدور | الوصف |
|-------|-------|
| `user` | المستخدم (منشئ الأمر) |
| `manager` | مدير القسم |
| `engineer` | مهندس المنطقة (Zone Engineer) |
| `engineer_manager` | مدير المهندسين / المعمل المركزي |
| `admin` / `superadmin` | مدير النظام |
| `admin_sector` / `admin_site` | مدير القطاع / الموقع |

---

## <a name="corrective"></a> 2. Corrective Work Order - أمر عمل صيانة تصحيحية

### الوصف
أمر عمل لإصلاح عطل في جهاز. هذا هو النوع الأكثر تعقيدًا ويتضمن عدة مسارات ممكنة.

### Flowchart

```mermaid
flowchart TD
    A([🔵 المستخدم ينشئ أمر عمل تصحيحي]) --> B{هل يوجد أمر عمل تصحيحي<br/>مفتوح لنفس الجهاز؟}
    B -->|نعم| B1([❌ رفض الإنشاء])
    B -->|لا| C[✅ إنشاء أمر العمل<br/>wo_status = New<br/>approval_status = Pending<br/>no = COR-N]
    
    C --> C1[تعيين المهندس تلقائيًا<br/>من بيانات الجهاز]
    C1 --> C2[إرسال إشعارات لـ:<br/>Admin + User + Engineer]
    
    C2 --> D{المدير: موافقة أم رفض؟}
    
    D -->|رفض| D1[approval_status = Rejected<br/>wo_status = Closed<br/>hold_reason = سبب الرفض]
    D1 --> END([🔴 نهاية - مغلق])
    
    D -->|موافقة| E[approval_status = Manager Approved<br/>تعيين المهندس إن لم يكن معينًا]
    
    E --> F{مهندس المنطقة:<br/>ماذا يفعل؟}
    
    F -->|إصلاح مباشر| G[Resolve by Zone Engineer<br/>wo_status = Complete<br/>تعليق ≥ 300 حرف<br/>+ تقرير فني اختياري]
    G --> ADMIN_CLOSE
    
    F -->|تصعيد للمركزي| H[Escalate to Central Lab<br/>wo_status = Escalated to Central<br/>+ تعليق المهندس]
    
    F -->|طلب قطع غيار خارجية| I[Request External Parts<br/>wo_status = External Parts Requested<br/>تعيين engineer_manager]
    I --> EXT_PARTS
    
    H --> J{مدير المهندسين<br/>Central Lab Resolution}
    
    J -->|تم الإصلاح| K[wo_status = Complete<br/>repair = التعليق]
    K --> ADMIN_CLOSE
    
    J -->|يحتاج قطع غيار| L[wo_status = Need Parts<br/>+ hold_reason]
    L --> EXT_PARTS
    
    J -->|رفض| M[wo_status = Closed<br/>+ سبب الرفض]
    M --> END
    
    EXT_PARTS[/تدفق قطع الغيار الخارجية<br/>انظر القسم 6/]
    EXT_PARTS --> ADMIN_CLOSE
    
    ADMIN_CLOSE{Admin: تغيير الحالة}
    ADMIN_CLOSE -->|إغلاق| CLOSED[wo_status = Closed<br/>closed_at = now]
    CLOSED --> END
```

### السيناريوهات بالتفصيل

#### السيناريو 1: إصلاح مباشر بواسطة مهندس المنطقة (الأبسط)
1. **المستخدم** ينشئ أمر عمل → `New` + `Pending`
2. **المدير** يوافق → `Manager Approved`
3. **مهندس المنطقة** يفحص الجهاز ويصلحه → يضغط "Resolve (Zone Engineer)"
   - يكتب تعليق ≥ 300 حرف
   - يرفق تقرير فني (اختياري)
   - `wo_status` = `Complete`
4. **الأدمن** يغلق أمر العمل → `Closed`

#### السيناريو 2: تصعيد للمعمل المركزي ← إصلاح
1. **المستخدم** ينشئ → **المدير** يوافق
2. **مهندس المنطقة** لا يستطيع الإصلاح → يضغط "Escalate to Central Lab"
   - `wo_status` = `Escalated to Central`
3. **مدير المهندسين** يفحص ويصلح → يضغط "Central Lab Resolution" → `Fixed`
   - `wo_status` = `Complete`
4. **الأدمن** يغلق

#### السيناريو 3: تصعيد للمركزي ← يحتاج قطع غيار
1. نفس الخطوات 1-2 من السيناريو 2
2. **مدير المهندسين** يجد أنه يحتاج قطع غيار → "Needs Spare Parts"
   - `wo_status` = `Need Parts`
3. يبدأ تدفق قطع الغيار الخارجية (انظر القسم 6)

#### السيناريو 4: تصعيد للمركزي ← رفض
1. نفس الخطوات 1-2 من السيناريو 2
2. **مدير المهندسين** يرفض لأحد الأسباب:
   - `outside_maintenance_contract`: الجهاز خارج عقد الصيانة
   - `no_spare_parts`: لا تتوفر قطع غيار
   - `other`: سبب آخر
3. `wo_status` = `Closed`

#### السيناريو 5: طلب قطع غيار خارجية مباشرة من المهندس
1. **المستخدم** ينشئ → **المدير** يوافق
2. **مهندس المنطقة** يحدد أنه يحتاج قطع غيار → "Request External Parts"
   - `wo_status` = `External Parts Requested`
   - يعين `engineer_manager`
3. يبدأ تدفق قطع الغيار الخارجية (انظر القسم 6)

#### السيناريو 6: رفض المدير
1. **المستخدم** ينشئ أمر عمل
2. **المدير** يرفض مع ذكر السبب
   - `approval_status` = `Rejected`
   - `wo_status` = `Closed`
   - ينتهي أمر العمل

### القيود والشروط الخاصة
- **لا يمكن إنشاء** أمر عمل تصحيحي جديد لجهاز لديه أمر عمل تصحيحي مفتوح (ليس Closed/Complete)
- **مهندس المنطقة فقط** هو من يرى أوامر العمل التصحيحية ويعمل عليها
- **التصعيد للمركزي** متاح فقط لأوامر العمل التصحيحية
- أي إجراء من المهندس يتطلب أن يكون **المدير قد وافق أولاً** (`approved_at_manager !== null`)

---

## <a name="ppm"></a> 3. PPM Work Order - أمر عمل صيانة وقائية

### الوصف
أمر عمل للصيانة الوقائية المجدولة. يُنشأ بواسطة الأدمن فقط، وقد يتم تحويله من جدول PPM.

### Flowchart

```mermaid
flowchart TD
    A1([🔵 الأدمن ينشئ أمر عمل PPM]) --> C
    A2([🔵 تحويل من جدول PPM<br/>TransferPpmToWorkorder]) --> C
    
    C[✅ إنشاء أمر العمل<br/>wo_status = New<br/>type = PPM<br/>no = PPM-N]
    
    C --> D{المدير: موافقة أم رفض؟}
    
    D -->|رفض| D1[approval_status = Rejected<br/>wo_status = Closed]
    D1 --> END([🔴 نهاية - مغلق])
    
    D -->|موافقة| E[approval_status = Manager Approved<br/>تعيين المهندس من الجهاز]
    
    E --> F{مدير المهندسين:<br/>ماذا يفعل؟}
    
    F -->|تم الإصلاح| G[Resolve by Engineer Manager<br/>wo_status = Complete<br/>تعليق ≥ 300 حرف]
    G --> ADMIN_CLOSE
    
    F -->|تعليق| H[wo_status = Hold<br/>+ hold_reason]
    H --> LATER[معالجة لاحقة]
    LATER --> F
    
    F -->|طلب قطع غيار خارجية| I[Request External Parts<br/>wo_status = External Parts Requested]
    I --> EXT_PARTS
    
    EXT_PARTS[/تدفق قطع الغيار الخارجية<br/>انظر القسم 6/]
    EXT_PARTS --> ADMIN_CLOSE
    
    ADMIN_CLOSE{Admin: تغيير الحالة}
    ADMIN_CLOSE -->|إغلاق| CLOSED[wo_status = Closed]
    CLOSED --> END
```

### السيناريوهات بالتفصيل

#### السيناريو 1: صيانة وقائية ناجحة
1. **الأدمن** ينشئ أمر عمل PPM (أو يتم تحويله من جدول PPM)
2. **المدير** يوافق → `Manager Approved`
3. **مدير المهندسين** ينفذ الصيانة → "Resolve (Engineer Manager)"
   - تعليق ≥ 300 حرف + تقرير فني اختياري
   - `wo_status` = `Complete`
4. **الأدمن** يغلق → `Closed`

#### السيناريو 2: صيانة وقائية مع تعليق
1. **الأدمن** ينشئ → **المدير** يوافق
2. **مدير المهندسين** يجد مشكلة → "Hold"
   - يختار سبب التعليق (مثلاً: قطع غيار غير متوفرة)
   - `wo_status` = `Hold`
3. يتم التعامل مع المشكلة لاحقًا

#### السيناريو 3: صيانة وقائية تحتاج قطع غيار
1. **الأدمن** ينشئ → **المدير** يوافق
2. **المهندس** يطلب قطع غيار خارجية → يبدأ تدفق القطع الخارجية

#### السيناريو 4: تحويل من جدول PPM
1. **الأدمن** يستخدم "TransferPpmToWorkorder" من صفحة جدول PPM
2. يتم إنشاء أمر عمل PPM تلقائيًا بنوع PPM

### القيود والشروط الخاصة
- **الأدمن فقط** يمكنه إنشاء أوامر عمل PPM
- مهندس المنطقة (engineer) **لا يرى** أوامر عمل PPM
- **مدير المهندسين** هو المسؤول عن التنفيذ
- أمر عمل PPM يُعتبر **متأخرًا** إذا كان `wo_date` قبل بداية الشهر الحالي ولم يُغلق

### أسباب التعليق المتاحة (Hold Reasons)
- قطع غيار غير متوفرة
- انتظار تشخيص العطل من الوكيل المعتمد
- انتظار وصول قطعة الغيار
- الجهاز غير مشمول بعقد الصيانة
- الجهاز خارج الخدمة أو تالف

---

## <a name="supply"></a> 4. Supply Work Order - أمر عمل توريدات

### الوصف
أمر عمل لطلب مستلزمات أو توريدات. هذا هو النوع الأبسط ولا يتضمن مهندسين.

### أنواع التوريدات الفرعية (supply_type)

| النوع الفرعي | الوصف | ملاحظات |
|-------------|-------|---------|
| `equipment` | مستلزمات أجهزة | مرتبط بجهاز ومخزون |
| `gas` | غازات (نيتروجين، هيليوم، أرجون...) | يدعم عناصر متعددة `gas_items` |
| `ink` | حبر (جهاز أو مكتبي) | `device`: مرتبط بجهاز / `office`: مستفيد |
| `consumable` | مستهلكات (قفازات، أقنعة، حقن...) | نوع المستهلك |

### Flowchart

```mermaid
flowchart TD
    A([🔵 المستخدم ينشئ أمر عمل توريدات]) --> B[اختيار نوع التوريد]
    
    B --> B1[equipment: اختيار جهاز + مادة + كمية]
    B --> B2[gas: اختيار نوع الغاز + كمية<br/>يدعم عناصر متعددة]
    B --> B3[ink - device: اختيار جهاز]
    B --> B4[ink - office: اسم المستفيد]
    B --> B5[consumable: اختيار نوع المستهلك + كمية]
    
    B1 & B2 & B3 & B4 & B5 --> C[✅ إنشاء أمر العمل<br/>wo_status = New<br/>approval_status = Pending<br/>no = SUP-N]
    
    C --> D{المدير: موافقة أم رفض؟}
    
    D -->|رفض| D1[approval_status = Rejected<br/>wo_status = Closed]
    D1 --> END([🔴 نهاية - مغلق])
    
    D -->|موافقة| E[approval_status = Manager Approved]
    
    E --> F{الأدمن: موافقة أم رفض؟}
    
    F -->|رفض| F1[approval_status = Rejected<br/>wo_status = Closed]
    F1 --> END
    
    F -->|موافقة| G[approval_status = Admin Approved]
    
    G --> H{هل يوجد supply_id<br/>و supply_qty؟}
    
    H -->|نعم| I[إنشاء Takesupply<br/>take_no = TS-N<br/>خصم الكمية من المخزون]
    I --> J[صرف التوريد]
    
    H -->|لا| J2[موافقة بدون صرف مباشر]
    
    J & J2 --> ADMIN_CLOSE{Admin: إغلاق}
    ADMIN_CLOSE --> CLOSED[wo_status = Closed]
    CLOSED --> END
```

### السيناريوهات بالتفصيل

#### السيناريو 1: طلب توريد مع صرف مباشر (equipment)
1. **المستخدم** ينشئ أمر عمل توريدات → يختار `equipment`
   - يحدد الجهاز + المادة من المخزون + الكمية
2. **المدير** يوافق → `Manager Approved`
3. **الأدمن** يوافق → `Admin Approved`
   - يتم إنشاء سجل `Takesupply` تلقائيًا
   - يتم خصم الكمية من مخزون `Supply`
4. **الأدمن** يغلق → `Closed`

#### السيناريو 2: طلب غاز
1. **المستخدم** ينشئ أمر عمل → يختار `gas`
   - يحدد أنواع الغاز والكميات (يمكن إضافة عناصر متعددة عبر `gas_items`)
2. **المدير** يوافق → **الأدمن** يوافق → إغلاق

#### السيناريو 3: طلب حبر لجهاز
1. **المستخدم** ينشئ → يختار `ink` → `device`
   - يحدد الجهاز المستهدف
2. **المدير** يوافق → **الأدمن** يوافق → إغلاق

#### السيناريو 4: طلب حبر مكتبي
1. **المستخدم** ينشئ → يختار `ink` → `office`
   - يكتب اسم المستفيد (بدون ربط بجهاز)
2. **المدير** يوافق → **الأدمن** يوافق → إغلاق

#### السيناريو 5: طلب مستهلكات
1. **المستخدم** ينشئ → يختار `consumable`
   - يحدد نوع المستهلك + الكمية
2. **المدير** يوافق → **الأدمن** يوافق → إغلاق

#### السيناريو 6: رفض في أي مرحلة
1. **المدير** أو **الأدمن** يرفض → `Rejected` + `Closed`

### القيود والشروط الخاصة
- **لا يوجد مهندس** في تدفق التوريدات
- **لا يوجد تدفق قطع غيار خارجية**
- **الأدمن** هو المسؤول عن الصرف
- بعض أنواع التوريدات (مثل حبر المكتب) لا تحتاج ربط بجهاز
- عند الموافقة على التوريد يتم **خصم الكمية من المخزون تلقائيًا**

---

## <a name="services"></a> 5. Services Work Order - أمر عمل خدمات

### الوصف
أمر عمل لطلب خدمة معينة (غير إصلاح أو صيانة وقائية). يشبه PPM في التدفق.

### Flowchart

```mermaid
flowchart TD
    A([🔵 المستخدم ينشئ أمر عمل خدمات]) --> C[✅ إنشاء أمر العمل<br/>wo_status = New<br/>approval_status = Pending<br/>no = SVC-N]
    
    C --> D{المدير: موافقة أم رفض؟}
    
    D -->|رفض| D1[approval_status = Rejected<br/>wo_status = Closed]
    D1 --> END([🔴 نهاية - مغلق])
    
    D -->|موافقة| E[approval_status = Manager Approved<br/>تعيين المهندس من الجهاز]
    
    E --> F{مدير المهندسين:<br/>ماذا يفعل؟}
    
    F -->|تم التنفيذ| G[Resolve by Engineer Manager<br/>wo_status = Complete<br/>تعليق ≥ 300 حرف]
    G --> ADMIN_CLOSE
    
    F -->|تعليق| H[wo_status = Hold<br/>+ hold_reason]
    H --> LATER[معالجة لاحقة]
    LATER --> F
    
    F -->|طلب قطع غيار خارجية| I[wo_status = External Parts Requested]
    I --> EXT_PARTS
    
    EXT_PARTS[/تدفق قطع الغيار الخارجية<br/>انظر القسم 6/]
    EXT_PARTS --> ADMIN_CLOSE
    
    ADMIN_CLOSE{Admin: تغيير الحالة}
    ADMIN_CLOSE -->|إغلاق| CLOSED[wo_status = Closed]
    CLOSED --> END
```

### السيناريوهات بالتفصيل

#### السيناريو 1: خدمة بسيطة (تنفيذ مباشر)
1. **المستخدم** ينشئ أمر عمل خدمات → `New` + `Pending`
2. **المدير** يوافق → `Manager Approved`
3. **مدير المهندسين** ينفذ الخدمة → "Resolve (Engineer Manager)"
   - تعليق ≥ 300 حرف
   - `wo_status` = `Complete`
4. **الأدمن** يغلق → `Closed`

#### السيناريو 2: خدمة مع تعليق
1. نفس الخطوات 1-2
2. **مدير المهندسين** يعلق → `Hold` مع ذكر السبب
3. يتم التعامل مع المشكلة لاحقًا

#### السيناريو 3: خدمة تحتاج قطع غيار
1. نفس الخطوات 1-2
2. يطلب قطع غيار خارجية → يبدأ تدفق القطع

### القيود والشروط الخاصة
- مهندس المنطقة (engineer) **لا يرى** أوامر عمل الخدمات
- **مدير المهندسين** هو المسؤول عن التنفيذ
- يُعتبر **متأخرًا** إذا مضى عليه أكثر من 5 أيام بدون إغلاق

---

## <a name="external-parts"></a> 6. External Parts Flow - تدفق قطع الغيار الخارجية

### الوصف
هذا التدفق الفرعي يُستخدم مع Corrective وPPM وServices عندما يحتاج أمر العمل قطع غيار من مصدر خارجي.

### Flowchart

```mermaid
flowchart TD
    START([🔵 بداية - طلب قطع غيار خارجية]) --> A[المهندس يضغط<br/>Request External Parts]
    
    A --> B[wo_status = External Parts Requested<br/>تعيين engineer_manager<br/>وصف القطع المطلوبة]
    
    B --> C[مدير المهندسين يدخل<br/>صفحة عرض الأسعار<br/>/parts-quotation/workorder]
    
    C --> D[إضافة القطع المطلوبة:<br/>- قطعة الغيار<br/>- السعر<br/>- الكمية<br/>= إجمالي السعر]
    
    D --> E[Submit Parts Quotation<br/>wo_status = Parts Under Review<br/>إنشاء سجلات Needpart]
    
    E --> F{الأدمن: مراجعة عرض الأسعار<br/>Approve Parts Quotation}
    
    F -->|موافقة| G[wo_status = Parts Approved<br/>parts_approved_at = now]
    
    F -->|رفض| H[wo_status = External Parts Requested<br/>حذف عرض الأسعار<br/>العودة للخطوة B]
    H --> C
    
    G --> I{الأدمن: الموافقة النهائية<br/>Approve External Parts}
    
    I -->|موافقة| J[wo_status = Parts Approved<br/>رفع مستند الموافقة الإدارية]
    J --> K([✅ العودة للتدفق الرئيسي<br/>لإكمال أمر العمل])
    
    I -->|رفض| L[wo_status = In Process<br/>hold_reason = سبب الرفض<br/>العودة للعمل العادي]
    L --> K
```

### الخطوات بالتفصيل

#### الخطوة 1: طلب القطع (Request External Parts)
- **من يقوم بها:** المهندس (engineer)
- **الشروط:** `wo_status` = `In Process` أو `New` + المدير وافق
- **النتيجة:**
  - `wo_status` → `External Parts Requested`
  - تعيين `engineer_manager_id`
  - حفظ `external_parts_request` (وصف القطع)

#### الخطوة 2: إعداد عرض الأسعار (Parts Quotation)
- **من يقوم بها:** مدير المهندسين (engineer_manager)
- **كيف:** يدخل صفحة `/parts-quotation/{workorder}`
- **ما يفعله:**
  - إضافة كل قطعة غيار مع السعر والكمية
  - يمكن إضافة ملاحظات
- **النتيجة:**
  - حذف أي قطع سابقة
  - إنشاء سجلات `Needpart` جديدة
  - `wo_status` → `Parts Under Review`

#### الخطوة 3: مراجعة عرض الأسعار (Approve Parts Quotation)
- **من يقوم بها:** الأدمن / سوبر أدمن
- **الشروط:** `wo_status` = `Parts Under Review` أو `Parts Approved`
- **القرارات:**
  - **موافقة:** `wo_status` → `Parts Approved`
  - **رفض:** `wo_status` → `External Parts Requested` (يعود لمدير المهندسين لتعديل العرض)

#### الخطوة 4: الموافقة النهائية (Approve External Parts)
- **من يقوم بها:** الأدمن / سوبر أدمن
- **الشروط:** `wo_status` = `Parts Under Review`
- **القرارات:**
  - **موافقة:** `wo_status` → `Parts Approved` + رفع مستند الموافقة الإدارية
  - **رفض:** `wo_status` → `In Process` + سبب الرفض → يعود أمر العمل للتدفق العادي

---

## 7. ملخص مقارنة بين الأنواع

```mermaid
flowchart LR
    subgraph COR["Corrective (COR)"]
        direction TB
        C1[User إنشاء] --> C2[Manager موافقة]
        C2 --> C3[Zone Engineer تنفيذ]
        C3 --> C4{تصعيد؟}
        C4 -->|لا| C5[Complete]
        C4 -->|نعم| C6[Central Lab]
        C6 --> C5
        C5 --> C7[Admin إغلاق]
    end
    
    subgraph PPM["PPM"]
        direction TB
        P1[Admin إنشاء] --> P2[Manager موافقة]
        P2 --> P3[Eng Manager تنفيذ]
        P3 --> P4[Complete]
        P4 --> P5[Admin إغلاق]
    end
    
    subgraph SUP["Supply (SUP)"]
        direction TB
        S1[User إنشاء] --> S2[Manager موافقة]
        S2 --> S3[Admin موافقة + صرف]
        S3 --> S4[Takesupply]
        S4 --> S5[Admin إغلاق]
    end
    
    subgraph SVC["Services (SVC)"]
        direction TB
        V1[User إنشاء] --> V2[Manager موافقة]
        V2 --> V3[Eng Manager تنفيذ]
        V3 --> V4[Complete]
        V4 --> V5[Admin إغلاق]
    end
```

## 8. جدول مقارنة سريع

| الخاصية | Corrective | PPM | Supply | Services |
|---------|-----------|-----|--------|----------|
| **من ينشئ** | المستخدم | الأدمن فقط | المستخدم | المستخدم |
| **يحتاج جهاز** | نعم | نعم | حسب النوع | نعم |
| **من ينفذ** | مهندس المنطقة | مدير المهندسين | الأدمن (صرف) | مدير المهندسين |
| **تصعيد للمركزي** | ✅ نعم | ❌ لا | ❌ لا | ❌ لا |
| **قطع غيار خارجية** | ✅ نعم | ✅ نعم | ❌ لا | ✅ نعم |
| **حد التأخير** | 5 أيام | بداية الشهر | 5 أيام | 5 أيام |
| **منع التكرار** | ✅ لنفس الجهاز | ❌ لا | ❌ لا | ❌ لا |
| **Takesupply** | ❌ لا | ❌ لا | ✅ نعم | ❌ لا |

## 9. الإشعارات والتنبيهات

### عند الإنشاء
- إشعار لـ Admin/Superadmin
- إشعار للمستخدم المنشئ
- إشعار للمهندس المعين (إن وُجد)

### تنبيهات التأخير (`workorders:notify-delayed`)
- تعمل كـ Scheduled Command
- تبحث عن أوامر عمل بحالة `New` أو `In Process` مضى عليها أكثر من **24 ساعة**
- ترسل إشعار `WorkorderDelayNotification` للمستخدم والمهندس
- لا ترسل نفس الإشعار مرتين في نفس اليوم

## 10. الطوابع الزمنية المُتتبعة

| الطابع الزمني | متى يُحدَّث |
|--------------|-------------|
| `wo_date` | عند الإنشاء |
| `wo_start` | عند تغيير الحالة لـ In Process |
| `wo_finish` | عند تغيير الحالة لـ Complete |
| `closed_at` | عند تغيير الحالة لـ Closed |
| `approved_at_manager` | عند موافقة المدير |
| `approved_at_admin` | عند موافقة الأدمن |
| `external_parts_requested_at` | عند طلب قطع غيار خارجية |
| `parts_under_review_at` | عند تقديم عرض الأسعار |
| `parts_approved_at` | عند الموافقة على القطع |
| `escalated_to_central_at` | عند التصعيد للمركزي |
| `zone_engineer_resolved_at` | عند حل المهندس المنطقة |
| `central_engineer_resolved_at` | عند حل المعمل المركزي |
