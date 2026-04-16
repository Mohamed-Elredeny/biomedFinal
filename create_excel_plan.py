#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
إنشاء ملف Excel لخطة تطوير نظام Biomed
"""

from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.utils import get_column_letter

# إنشاء Workbook جديد
wb = Workbook()
ws = wb.active
ws.title = "خطة التطوير - 20 يوم"

# تعريف الألوان
header_fill = PatternFill(start_color="1F4E78", end_color="1F4E78", fill_type="solid")
phase1_fill = PatternFill(start_color="E7E6E6", end_color="E7E6E6", fill_type="solid")
phase2_fill = PatternFill(start_color="FFF2CC", end_color="FFF2CC", fill_type="solid")
high_difficulty = PatternFill(start_color="F4B084", end_color="F4B084", fill_type="solid")
medium_difficulty = PatternFill(start_color="FFE699", end_color="FFE699", fill_type="solid")
low_difficulty = PatternFill(start_color="C6E0B4", end_color="C6E0B4", fill_type="solid")

# تعريف الخطوط
header_font = Font(name='Arial', size=12, bold=True, color="FFFFFF")
title_font = Font(name='Arial', size=11, bold=True)
normal_font = Font(name='Arial', size=10)

# تعريف المحاذاة
center_alignment = Alignment(horizontal='center', vertical='center', wrap_text=True)
right_alignment = Alignment(horizontal='right', vertical='center', wrap_text=True)

# تعريف الحدود
thin_border = Border(
    left=Side(style='thin'),
    right=Side(style='thin'),
    top=Side(style='thin'),
    bottom=Side(style='thin')
)

# إضافة العنوان الرئيسي
ws.merge_cells('A1:G1')
ws['A1'] = 'خطة تطوير نظام Biomed - 20 يوم'
ws['A1'].font = Font(name='Arial', size=16, bold=True, color="1F4E78")
ws['A1'].alignment = center_alignment

# إضافة معلومات عامة
ws.merge_cells('A2:G2')
ws['A2'] = 'المدة: 20 يوم عمل | إجمالي الساعات: ~155 ساعة | تاريخ الإنشاء: 31 يناير 2026'
ws['A2'].font = Font(name='Arial', size=10, italic=True)
ws['A2'].alignment = center_alignment

# إضافة صف فارغ
ws.append([])

# إضافة رأس الجدول
headers = ['اليوم', 'المرحلة', 'اسم التاسك', 'الوصف', 'الصعوبة', 'الوقت (ساعات)', 'المخرجات الرئيسية']
ws.append(headers)

# تنسيق رأس الجدول
for col_num, header in enumerate(headers, 1):
    cell = ws.cell(row=4, column=col_num)
    cell.font = header_font
    cell.fill = header_fill
    cell.alignment = center_alignment
    cell.border = thin_border

# البيانات - المرحلة الأولى: التنظيف وفهم الكود (5 أيام)
phase1_data = [
    ['1', 'التنظيف والفهم', 'تحليل معماري شامل للنظام', 
     'فحص كامل لبنية المشروع، فهم العلاقات بين الجداول، دراسة Controllers و Models الرئيسية، وتوثيق الـ Business Logic الحالي',
     'متوسطة (5/10)', '8', 'خريطة معمارية، قائمة Models، توثيق Routes'],
    
    ['2', 'التنظيف والفهم', 'تدقيق وتنظيف كود أوامر العمل',
     'مراجعة شاملة لكود Workorders، تحديد الـ Code Smells، الكود المكرر، والـ Dead Code',
     'عالية (7/10)', '8', 'قائمة المشاكل، تحديد الدوال المكررة، خطة إعادة الهيكلة'],
    
    ['3', 'التنظيف والفهم', 'تحسين استعلامات قاعدة البيانات',
     'مراجعة كل الـ Queries، تحديد الـ N+1 Problems، إضافة Indexes المناسبة، وتحسين الأداء',
     'متوسطة (6/10)', '7', 'قائمة Slow Queries، خطة Indexes، تحسين Eager Loading'],
    
    ['4', 'التنظيف والفهم', 'تدقيق كود الواجهات',
     'مراجعة Blade Templates، JavaScript Code، وتحديد التحسينات المطلوبة في الـ UI/UX',
     'متوسطة (5/10)', '7', 'قائمة مشاكل الواجهات، تحديد Unused CSS/JS، خطة UX'],
    
    ['5', 'التنظيف والفهم', 'إنشاء وثائق فنية كاملة',
     'كتابة توثيق شامل للنظام، إنشاء ERD Diagram، توثيق الـ APIs، وكتابة دليل المطور',
     'متوسطة (4/10)', '8', 'ERD Diagram، API Documentation، Developer Guide'],
]

# البيانات - المرحلة الثانية: معالجة المشاكل (15 يوم)
phase2_data = [
    ['6', 'التطوير', 'تحسين نظام التعرف على الوجه',
     'إصلاح مشاكل الإضاءة، تحسين دقة التعرف، إضافة معالجة للصور، وتحسين الأداء',
     'عالية جداً (9/10)', '8', 'دقة تعرف >95%، سرعة <2 ثانية، معالجة إضاءة محسنة'],
    
    ['7', 'التطوير', 'ربط نظام المخزون بأوامر العمل',
     'إنشاء نظام متكامل لربط Supply/Corrective/Service مع Workorders، مع تتبع المواد المستخدمة',
     'عالية (8/10)', '9', 'نظام ربط كامل، تقارير استهلاك، تنبيهات نقص المخزون'],
    
    ['8', 'التطوير', 'تطوير سير عمل الموافقات',
     'إنشاء نظام موافقات متعدد المستويات، إضافة إشعارات، وتتبع حالة الطلبات',
     'متوسطة (6/10)', '7', 'نظام موافقات مرن، إشعارات فورية، تقارير الموافقات'],
    
    ['9', 'التطوير', 'تطوير نظام التقارير الشامل',
     'إنشاء تقارير احترافية حسب النوع، المواقع، التواريخ، مع إمكانية التصدير',
     'متوسطة (6/10)', '8', '10+ تقارير جاهزة، Dashboard تحليلي، Export Templates'],
    
    ['10', 'التطوير', 'إنشاء نظام الصيانة الوقائية',
     'بناء نظام لجدولة الصيانة الدورية، إنشاء تنبيهات تلقائية، وتتبع تاريخ الصيانة',
     'عالية (7/10)', '8', 'نظام جدولة ذكي، تنبيهات تلقائية، تقارير الصيانة'],
    
    ['11', 'التطوير', 'تطوير واجهة إدارة أوامر العمل',
     'إعادة تصميم واجهة الإدارة، إضافة Drag & Drop، تحسين الفلترة والبحث',
     'متوسطة (6/10)', '7', 'واجهة حديثة، تحسين الإنتاجية، تجربة مستخدم أفضل'],
    
    ['12', 'التطوير', 'تطوير نظام توزيع المهام الذكي',
     'إنشاء نظام ذكي لتوزيع المهام على الفنيين حسب التخصص، الحمل، والموقع',
     'عالية (8/10)', '8', 'توزيع ذكي، تحسين الكفاءة، تقليل وقت الاستجابة'],
    
    ['13', 'التطوير', 'بناء نظام إشعارات متكامل',
     'إنشاء نظام إشعارات شامل (Email, SMS, Push, In-App) مع إمكانية التخصيص',
     'متوسطة (6/10)', '7', 'نظام إشعارات مرن، قوالب قابلة للتخصيص، تتبع الإشعارات'],
    
    ['14', 'التطوير', 'تطوير نظام الصلاحيات المتقدم',
     'إنشاء نظام صلاحيات دقيق، Role-based Access Control، وإدارة الأذونات',
     'عالية (7/10)', '8', 'نظام صلاحيات محكم، أمان محسّن، سهولة الإدارة'],
    
    ['15', 'التطوير', 'إنشاء واجهة متجاوبة للموبايل',
     'تحسين التجاوب، إنشاء PWA، وتحسين تجربة المستخدم على الأجهزة المحمولة',
     'متوسطة (6/10)', '8', 'تجربة ممتازة على الموبايل، دعم Offline، تطبيق PWA'],
    
    ['16', 'التطوير', 'بناء نظام تقييم الأداء',
     'إنشاء نظام لتقييم جودة العمل، رضا العملاء، وأداء الفنيين',
     'متوسطة (5/10)', '7', 'نظام تقييم شامل، تقارير الأداء، تحسين الجودة'],
    
    ['17', 'التطوير', 'إنشاء لوحة تحكم تحليلية متقدمة',
     'بناء Dashboard احترافي مع KPIs، رسوم بيانية تفاعلية، وتحليلات متقدمة',
     'عالية (7/10)', '8', 'Dashboard احترافي، رؤى تحليلية، تقارير تنفيذية'],
    
    ['18', 'التطوير', 'تطوير نظام المخزون وقطع الغيار',
     'إنشاء نظام متكامل لإدارة المخزون، تتبع قطع الغيار، وإدارة الموردين',
     'عالية (8/10)', '9', 'نظام مخزون كامل، تتبع دقيق، تكامل مع الموردين'],
    
    ['19', 'التطوير', 'تحسين شامل للأداء والحماية',
     'تحسين سرعة التطبيق، إضافة Caching، تأمين النظام، وتحسين الـ Security',
     'عالية (8/10)', '8', 'أداء محسّن 50%+، أمان محكم، استجابة أسرع'],
    
    ['20', 'الاختبار', 'اختبار شامل وتوثيق نهائي',
     'اختبار كامل للنظام، كتابة Unit Tests، Integration Tests، وتوثيق نهائي',
     'متوسطة (6/10)', '8', 'Test Coverage >70%، توثيق كامل، نظام جاهز للإنتاج'],
]

# دالة لتحديد لون الصعوبة
def get_difficulty_fill(difficulty_text):
    if 'عالية جداً' in difficulty_text or '(9/10)' in difficulty_text or '(8/10)' in difficulty_text:
        return high_difficulty
    elif 'متوسطة' in difficulty_text:
        return medium_difficulty
    else:
        return low_difficulty

# إضافة بيانات المرحلة الأولى
current_row = 5
for row_data in phase1_data:
    ws.append(row_data)
    for col_num in range(1, 8):
        cell = ws.cell(row=current_row, column=col_num)
        cell.border = thin_border
        cell.font = normal_font
        
        if col_num == 1:  # اليوم
            cell.alignment = center_alignment
            cell.fill = phase1_fill
        elif col_num == 2:  # المرحلة
            cell.alignment = center_alignment
            cell.fill = phase1_fill
            cell.font = title_font
        elif col_num == 3:  # اسم التاسك
            cell.alignment = right_alignment
            cell.font = title_font
        elif col_num == 4:  # الوصف
            cell.alignment = right_alignment
        elif col_num == 5:  # الصعوبة
            cell.alignment = center_alignment
            cell.fill = get_difficulty_fill(row_data[4])
        elif col_num == 6:  # الوقت
            cell.alignment = center_alignment
        else:  # المخرجات
            cell.alignment = right_alignment
    
    current_row += 1

# إضافة بيانات المرحلة الثانية
for row_data in phase2_data:
    ws.append(row_data)
    for col_num in range(1, 8):
        cell = ws.cell(row=current_row, column=col_num)
        cell.border = thin_border
        cell.font = normal_font
        
        if col_num == 1:  # اليوم
            cell.alignment = center_alignment
            cell.fill = phase2_fill
        elif col_num == 2:  # المرحلة
            cell.alignment = center_alignment
            cell.fill = phase2_fill
            cell.font = title_font
        elif col_num == 3:  # اسم التاسك
            cell.alignment = right_alignment
            cell.font = title_font
        elif col_num == 4:  # الوصف
            cell.alignment = right_alignment
        elif col_num == 5:  # الصعوبة
            cell.alignment = center_alignment
            cell.fill = get_difficulty_fill(row_data[4])
        elif col_num == 6:  # الوقت
            cell.alignment = center_alignment
        else:  # المخرجات
            cell.alignment = right_alignment
    
    current_row += 1

# تعديل عرض الأعمدة
ws.column_dimensions['A'].width = 8   # اليوم
ws.column_dimensions['B'].width = 15  # المرحلة
ws.column_dimensions['C'].width = 35  # اسم التاسك
ws.column_dimensions['D'].width = 60  # الوصف
ws.column_dimensions['E'].width = 18  # الصعوبة
ws.column_dimensions['F'].width = 15  # الوقت
ws.column_dimensions['G'].width = 45  # المخرجات

# تعديل ارتفاع الصفوف
ws.row_dimensions[1].height = 25
ws.row_dimensions[2].height = 20
ws.row_dimensions[4].height = 30

for row in range(5, current_row):
    ws.row_dimensions[row].height = 50

# إضافة ورقة ملخص
summary_ws = wb.create_sheet("ملخص التحسينات")

# عنوان الملخص
summary_ws.merge_cells('A1:C1')
summary_ws['A1'] = 'ملخص التحسينات الرئيسية'
summary_ws['A1'].font = Font(name='Arial', size=14, bold=True, color="1F4E78")
summary_ws['A1'].alignment = center_alignment

summary_ws.append([])

# التحسينات الرئيسية
improvements = [
    ['#', 'التحسين', 'الفائدة'],
    ['1', 'نظام Face Detection محسّن', 'دقة أعلى من 95% ومعالجة أفضل للإضاءة'],
    ['2', 'ربط Supply مع Workorders', 'تتبع كامل للمواد والمخزون'],
    ['3', 'نظام موافقات متعدد المستويات', 'سير عمل مرن واحترافي'],
    ['4', 'تقارير شاملة ومتقدمة', 'تحليلات وإحصائيات دقيقة'],
    ['5', 'صيانة وقائية ذكية', 'جدولة تلقائية وتنبيهات'],
    ['6', 'توزيع مهام ذكي', 'تحسين الكفاءة والإنتاجية'],
    ['7', 'نظام إشعارات متكامل', 'تواصل فعّال مع المستخدمين'],
    ['8', 'صلاحيات محكمة', 'أمان وتحكم أفضل'],
    ['9', 'واجهة موبايل ممتازة', 'تجربة سلسة على كل الأجهزة'],
    ['10', 'إدارة مخزون متقدمة', 'تتبع دقيق وتكامل مع الموردين'],
]

for row_data in improvements:
    summary_ws.append(row_data)

# تنسيق جدول الملخص
for row in range(3, 14):
    for col in range(1, 4):
        cell = summary_ws.cell(row=row, column=col)
        cell.border = thin_border
        
        if row == 3:  # رأس الجدول
            cell.font = header_font
            cell.fill = header_fill
            cell.alignment = center_alignment
        else:
            cell.font = normal_font
            if col == 1:
                cell.alignment = center_alignment
            else:
                cell.alignment = right_alignment

summary_ws.column_dimensions['A'].width = 8
summary_ws.column_dimensions['B'].width = 40
summary_ws.column_dimensions['C'].width = 50

# إضافة مؤشرات النجاح
summary_ws.append([])
summary_ws.append([])
summary_ws.merge_cells('A16:C16')
summary_ws['A16'] = 'مؤشرات النجاح'
summary_ws['A16'].font = Font(name='Arial', size=14, bold=True, color="1F4E78")
summary_ws['A16'].alignment = center_alignment

kpis = [
    ['المؤشر', 'الهدف'],
    ['تحسين الأداء', '50%+'],
    ['دقة Face Detection', 'أعلى من 95%'],
    ['تقليل وقت معالجة الطلبات', '40%'],
    ['رضا المستخدمين', 'أعلى من 90%'],
    ['Test Coverage', 'أعلى من 70%'],
]

summary_ws.append([])
for row_data in kpis:
    summary_ws.append(row_data + [''])

# تنسيق جدول المؤشرات
for row in range(18, 24):
    for col in range(1, 3):
        cell = summary_ws.cell(row=row, column=col)
        cell.border = thin_border
        
        if row == 18:  # رأس الجدول
            cell.font = header_font
            cell.fill = header_fill
            cell.alignment = center_alignment
        else:
            cell.font = normal_font
            if col == 1:
                cell.alignment = right_alignment
            else:
                cell.alignment = center_alignment
                cell.fill = PatternFill(start_color="C6E0B4", end_color="C6E0B4", fill_type="solid")

# حفظ الملف
output_file = 'خطة_تطوير_Biomed_20_يوم.xlsx'
wb.save(output_file)
print(f'✅ تم إنشاء الملف بنجاح: {output_file}')
