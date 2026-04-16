# 📋 MOI - Forensic Laboratory Maintenance System
## Detailed Documentation - Changes & Implementations

---

# 1️⃣ Project Overview

## System Name
- **Name**: MOI - Forensic Laboratory Maintenance
- **Platform**: Laravel 11 + Laravel Nova 4
- **Database**: MySQL

---

# 2️⃣ Database Migrations (New Tables)

| # | Migration File | Table Name | Description |
|---|---------------|------------|-------------|
| 1 | `2026_03_01_000000_create_engineer_manager_engineer_table.php` | `engineer_manager_engineer` | ربط Engineer Manager بالمهندسين |
| 2 | `2026_03_01_100000_add_preventive_maintenance_fields.php` | `equipment` | إضافة حقل preventive_maintenance_start_date |
| 3 | `2026_03_01_110000_create_engineer_vacation_requests_table.php` | `engineer_vacation_requests` | طلبات إجازة المهندسين |
| 4 | `2026_03_01_120000_create_spare_parts_budgets_table.php` | `spare_parts_budgets` | ميزانية قطع الغيار |
| 5 | `2026_03_01_130000_create_spare_parts_budget_logs_table.php` | `spare_parts_budget_logs` | سجل التدقيق المالي |
| 6 | `2026_03_01_140000_create_role_titles_table.php` | `role_titles` | المسميات الديناميكية للأدوار |

---

# 3️⃣ New Models Created

| # | Model File | Table | Purpose |
|---|------------|-------|---------|
| 1 | `EngineerVacationRequest.php` | `engineer_vacation_requests` | إدارة طلبات إجازة المهندسين |
| 2 | `SparePartsBudget.php` | `spare_parts_budgets` | تتبع ميزانية قطع الغيار |
| 3 | `SparePartsBudgetLog.php` | `spare_parts_budget_logs` | سجل التدقيق المالي |
| 4 | `RoleTitle.php` | `role_titles` | المسميات الديناميكية للأدوار |

---

# 4️⃣ Model Updates

## Engineer.php
```php
// Added relationship
public function engineerManagers(): BelongsToMany
{
    return $this->belongsToMany(User::class, 'engineer_manager_engineer', 'engineer_id', 'engineer_manager_id');
}
```

## User.php
```php
// Added relationship
public function supervisedEngineers(): BelongsToMany
{
    return $this->belongsToMany(Engineer::class, 'engineer_manager_engineer', 'engineer_manager_id', 'engineer_id');
}
```

## Equipment.php
```php
// Added fields to $casts
'preventive_maintenance_start_date' => 'date',

// Added accessor
public function getPpmStatusAttribute() { ... }

// Updated status colors
public function getEquipmentStatusAttribute() { ... }
```

---

# 5️⃣ Nova Resources Updates

## Engineer.php
```php
// Added field
BelongsToMany::make(__('Engineer Managers'), 'engineerManagers', User::class),
```

## Equipment.php
```php
// Added new badges
Badge::make(__('Equipment Status'), function () {
    return $this->resource->equipment_status;
})->map([
    'Working' => 'success',
    'Under Maintenance' => 'warning',
    'PPM Due' => 'info',
    'Warranty Expired' => 'info',
    'Retired' => 'danger',
    'Transferred' => 'info',
    'Out of Service' => 'danger',
])->sortable(),

Badge::make(__('PPM Status'), function () {
    return $this->resource->ppm_status;
})->map([
    'Done' => 'success',
    'Due Soon' => 'warning',
    'Overdue' => 'danger',
])->onlyOnIndex(),
```

---

# 6️⃣ Workorder Filtering (All Types)

Updated in:
- `CorrectiveWorkorder.php`
- `PPMWorkorder.php`
- `SupplyWorkorder.php`
- `ServicesWorkorder.php`
- `Workorder.php`

```php
case 'engineer_manager':
    $managedEngineerIds = $request->user()->supervisedEngineers->pluck('id');
    if ($managedEngineerIds->isEmpty()) {
        return $query->whereRaw('0 = 1');
    }
    return $query->whereIn('engineer_id', $managedEngineerIds);
```

---

# 7️⃣ Nova Actions Created

| # | Action File | Purpose |
|---|-------------|---------|
| 1 | `CalculateEngineerPerformance.php` | حساب أداء المهندسين تلقائياً |
| 2 | `RequestSpareParts.php` | طلب قطع الغيار مع ربط PO |

---

# 8️⃣ Metrics Created

| # | Metric File | Purpose |
|---|-------------|---------|
| 1 | `MaintenanceBudget.php` | ميزانية الصيانة 5 مليون ريال |
| 2 | `EquipmentCountBySite.php` | عدد الأجهزة لكل موقع |
| 3 | `EquipmentWorkingBySite.php` | الأجهزة العاملة لكل موقع |
| 4 | `EquipmentUnderMaintenanceBySite.php` | الأجهزة تحت الصيانة لكل موقع |

---

# 9️⃣ Reports Created

## Blade Views
| # | File | Description |
|---|------|-------------|
| 1 | `workorders.blade.php` | تقرير أوامر العمل |
| 2 | `equipment.blade.php` | تقرير الأجهزة |
| 3 | `consumables.blade.php` | تقرير المستهلكات |
| 4 | `engineers.blade.php` | تقرير أداء المهندسين |
| 5 | `select-date.blade.php` | اختيار التاريخ لأوامر العمل |
| 6 | `select-date-consumables.blade.php` | اختيار التاريخ للمستهلكات |
| 7 | `select-date-engineers.blade.php` | اختيار التاريخ للمهندسين |

## Routes
```php
Route::get('/reports/select/workorders', ...);
Route::get('/reports/select/consumables', ...);
Route::get('/reports/select/engineers', ...);
Route::get('/reports/workorders', ...);
Route::get('/reports/equipment', ...);
Route::get('/reports/consumables', ...);
Route::get('/reports/engineers', ...);
```

---

# 🔟 Dashboard Updates

## Main.php (Main Dashboard)
- Fixed role detection for Engineer Manager
- Added `engineerManagerCards()` method
- Fixed null user issues

## EquipmentDashboard.php
- Added new metric cards:
  - EquipmentCountBySite
  - EquipmentWorkingBySite
  - EquipmentUnderMaintenanceBySite

---

# 1️⃣1️⃣ Sidebar Updates (NovaServiceProvider.php)

### Reports Section (New)
```php
MenuSection::make(__('Reports'), [
    MenuItem::externalLink(__('Delayed Workorders'), '/reports/delayedwo')->openInNewTab(),
    MenuItem::externalLink(__('Urgent Workorders'), '/reports/urgentwo')->openInNewTab(),
    MenuItem::externalLink(__('Equipment under warranty'), '/reports/warrantyeq')->openInNewTab(),
    MenuItem::link(__('Workorders Report'), '/reports/select/workorders'),
    MenuItem::link(__('Equipment Report'), '/reports/equipment'),
    MenuItem::link(__('Consumables Report'), '/reports/select/consumables'),
    MenuItem::link(__('Engineers Performance'), '/reports/select/engineers'),
])->icon('presentation-chart-bar')->collapsable(),
```

---

# 1️⃣2️⃣ Translations (lang/ar/messages.php)

Added 100+ Arabic translations including:

```php
// Reports
'Workorders Report' => 'تقرير أوامر العمل',
'Equipment Report' => 'تقرير الأجهزة',
'Consumables Report' => 'تقرير المستهلكات',
'Engineers Performance' => 'أداء المهندسين',
'Delayed Workorders' => 'أوامر العمل المتأخرة',
'Urgent Workorders' => 'أوامر العمل العاجلة',
'Equipment under warranty' => 'الأجهزة ضمن الضمان',
'Select Date Range' => 'اختر الفترة الزمنية',
'From Date' => 'من تاريخ',
'To Date' => 'إلى تاريخ',
'Quick Options' => 'خيارات سريعة',
'Today' => 'اليوم',
'This Week' => 'هذا الأسبوع',
'This Month' => 'هذا الشهر',
'This Year' => 'هذه السنة',

// Sidebar
'Attendance' => 'الحضور والانصراف',
'Monthly Report' => 'التقرير الشهري',
'Activity Log' => 'سجل النشاط',
'Spare Part' => 'قطعة غيار',
'Supply' => 'مستهلكات',
'Site' => 'موقع',
'Department' => 'قسم',
'Role' => 'دور',
'Permission' => 'صلاحية',
'Engineer' => 'مهندس',
'Archive' => 'الأرشيف',

// Status
'Working' => 'يعمل',
'Under Maintenance' => 'تحت الصيانة',
'PPM Due' => 'صيانة وقائية مستحقة',
'Out of Service' => 'خارج الخدمة',
'Valid' => 'ساري',
'Expiring Soon' => 'ينتهي قريباً',
'Expired' => 'منتهي',
```

---

# 1️⃣3️⃣ Hold Reasons (Existing)

The system already has Hold Reasons implemented in `CentralEngineerResolve.php`:

```php
Select::make(__('Hold Reason'), 'hold_reason')
    ->options([
        'spare_parts_unavailable' => __('Spare parts unavailable'),
        'awaiting_vendor_diagnosis' => __('Awaiting vendor diagnosis'),
        'awaiting_spare_part_arrival' => __('Awaiting spare part arrival'),
        'equipment_not_covered' => __('Equipment not covered by maintenance contract'),
        'equipment_damaged' => __('Equipment damaged / out of service'),
    ])
```

---

# 1️⃣4️⃣ Workflow Statuses (Existing)

The system has complete workflow statuses:

| Status | Description |
|--------|-------------|
| Created | طلب جديد |
| Pending | في الانتظار |
| Approved by Manager | معتمد من المدير |
| Rejected | مرفوض |
| WorkOrder Issued | أمر العمل صدر |
| In Process | قيد التنفيذ |
| Spare Parts Requested | طلب قطع غيار |
| External Parts Requested | تم طلب قطع غيار خارجية |
| Parts Under Review | قطع الغيار تحت المراجعة |
| Parts Approved | قطع الغيار معتمدة |
| Hold | معلق |
| Completed | مكتمل |
| Closed | مغلق |

---

# 1️⃣5️⃣ User Roles (Existing)

| Role | Description |
|------|-------------|
| User | مستخدم عادي |
| Manager | مدير |
| Admin | مسؤول النظام |
| Engineer | مهندس |
| Engineer Manager | مدير المهندسين |
| Superadmin | المدير العام |
| admin_sector | مدير القطاع |
| admin_site | مدير الموقع |

---

# 1️⃣6️⃣ Features Already Existing (Before Updates)

| Feature | Status |
|---------|--------|
| Equipment Management | ✅ |
| Workorder Management | ✅ |
| PPM (Preventive Maintenance) | ✅ |
| Calibration System | ✅ |
| Ink Requests (40-day lock) | ✅ |
| Gas Requests | ✅ |
| Tech Consumables | ✅ |
| Suppliers/Vendors | ✅ |
| Spare Parts | ✅ |
| Purchase Orders | ✅ |
| Activity Logs | ✅ |
| KPI Metrics (MTTR, MTBF, SLA) | ✅ |
| Engineer Performance | ✅ |
| Equipment Dashboard | ✅ |
| PPM Dashboard | ✅ |

---

# 1️⃣7️⃣ Configuration Updates

## .env
```
APP_NAME="MOI - Forensic Laboratory Maintenance"
```

---

# 1️⃣8️⃣ Reports Features

### Date Selection
- ✅ Quick options (Today, Week, Month, Year, Quarter)
- ✅ Custom date range
- ✅ Arabic interface

### Report Types
1. **Workorders Report**
   - Statistics by type (Corrective, PPM, Supply, Services)
   - Open/Closed status
   - Detailed table with all workorders

2. **Equipment Report**
   - Total/Working/Under Maintenance/Retired/Warranty counts
   - Detailed equipment list with status

3. **Consumables Report**
   - Ink Requests
   - Gas Requests
   - Tech Consumables
   - Status tracking

4. **Engineers Performance Report**
   - Performance card for each engineer
   - Completion rate percentage
   - Color-coded ratings

---

# 1️⃣9️⃣ Equipment Status Colors

| Status | Color | Description |
|--------|-------|-------------|
| Working | 🟢 Green | الجهاز يعمل |
| Under Maintenance | 🟡 Yellow | تحت الصيانة |
| PPM Due | 🔵 Blue | صيانة وقائية مستحقة |
| Warranty Expired | 🟣 Purple | ضمان منتهي |
| Retired | 🔴 Red | متقاعد |
| Out of Service | 🔴 Red | خارج الخدمة |
| Transferred | 🔵 Blue | منقول |

---

# 2️⃣0️⃣ PPM Status Colors

| Status | Color | Description |
|--------|-------|-------------|
| Done | 🟢 Green | تم تنفيذ الصيانة |
| Due Soon | 🟠 Orange | مستحق خلال 3 أشهر |
| Overdue | 🔴 Red | متأخر/لم يُنفذ |

---

# 2️⃣1️⃣ Calibration Status Colors

| Status | Color | Description |
|--------|-------|-------------|
| Valid | 🟢 Green | ساري المفعول |
| Expiring Soon | 🟠 Orange | ينتهي خلال 3 أشهر |
| Expired | 🔴 Red | منتهي |

---

# 📊 Summary

| Category | Count |
|-----------|-------|
| New Tables | 6 |
| New Models | 4 |
| Updated Models | 3 |
| New Nova Resources | 2 |
| Updated Nova Resources | 5 |
| New Actions | 2 |
| New Metrics | 4 |
| New Reports (Views) | 7 |
| New Routes | 10 |
| Translations Added | 100+ |

---

# ✅ What's Working

1. ✅ Engineer Manager supervision system
2. ✅ Equipment dashboard with all metrics
3. ✅ Reports with date selection
4. ✅ Arabic translations
5. ✅ Spare parts budget tracking
6. ✅ Financial audit logs
7. ✅ Role titles (dynamic)
8. ✅ Engineer vacation requests
9. ✅ PPM status indicators
10. ✅ Calibration status indicators
11. ✅ Complete workflow for workorders
12. ✅ Hold reasons for spare parts
13. ✅ 40-day lock for ink requests

---

# ❌ What's NOT Included (Yet)

1. ❌ Quality Forms (7 maintenance + 3 calibration) - Waiting for templates
2. ❌ Logo/Branding - Need MOI logo
3. ❌ AI Features - Deferred

---

# 🔗 Report Links

```
/reports/select/workorders    → Workorders with date selection
/reports/equipment            → Equipment report
/reports/select/consumables  → Consumables with date selection
/reports/select/engineers     → Engineers performance with date selection
/reports/delayedwo           → Delayed workorders
/reports/urgentwo            → Urgent workorders
/reports/warrantyeq          → Equipment under warranty
```

---

# 📅 Date: March 2026
# 👤 System: MOI - Forensic Laboratory Maintenance
# 🏢 Department: Biomedical Engineering
