# Workorder Flow Charts

## 1. Corrective Workorder (صيانة تصحيحية)

```mermaid
flowchart TD
    A[User - User] -->|Creates WO| B[Manager]
    B -->|Approves| C[Engineer Manager]
    C -->|Approves| D[Zone Engineer]
    D -->|Executes Work| E[Admin/Superadmin]
    E -->|Final Approval & Close| F((Closed))
    
    B -.->|Rejected| G[Rejected - Closed]
    C -.->|Rejected| G
    D -.->|Rejected| G
    
    style A fill:#3b82f6,color:#fff
    style B fill:#f59e0b,color:#fff
    style C fill:#8b5cf6,color:#fff
    style D fill:#10b981,color:#fff
    style E fill:#ef4444,color:#fff
    style G fill:#6b7280,color:#fff
```

---

## 2. PPM Workorder (صيانة وقائية)

```mermaid
flowchart TD
    A[User] -->|Creates WO| B[Manager]
    B -->|Approves| C[Engineer Manager]
    C -->|Approves| D[Engineer]
    D -->|Executes PPM| E[Admin/Superadmin]
    E -->|Final Approval & Close| F((Closed))
    
    B -.->|Rejected| G[Rejected - Closed]
    C -.->|Rejected| G
    D -.->|Rejected| G
    
    style A fill:#3b82f6,color:#fff
    style B fill:#f59e0b,color:#fff
    style C fill:#8b5cf6,color:#fff
    style D fill:#10b981,color:#fff
    style E fill:#ef4444,color:#fff
    style G fill:#6b7280,color:#fff
```

---

## 3. Supply Workorder (توريدات)

```mermaid
flowchart TD
    A[User] -->|Creates WO| B[Manager]
    B -->|Approves| C[Engineer Manager]
    C -->|Approves| D[Admin/Superadmin]
    D -->|Final Approval| E[Auto: Create Takesupply]
    E -->|Deduct Stock| F[Update Supply Qty]
    F -->|Close WO| G((Closed))
    
    B -.->|Rejected| H[Rejected - Closed]
    C -.->|Rejected| H
    D -.->|Rejected| H
    
    subgraph Supply Types
    AT[Equipment<br/>Gas<br/>Ink<br/>Consumable]
    end
    
    A -.-> AT
    
    style A fill:#3b82f6,color:#fff
    style B fill:#f59e0b,color:#fff
    style C fill:#8b5cf6,color:#fff
    style D fill:#ef4444,color:#fff
    style E fill:#14b8a6,color:#fff
    style G fill:#10b981,color:#fff
    style H fill:#6b7280,color:#fff
```

---

## 4. Services Workorder (خدمات)

```mermaid
flowchart TD
    A[User] -->|Creates WO| B[Manager]
    B -->|Approves| C[Engineer Manager]
    C -->|Approves| D[Engineer]
    D -->|Executes Service| E[Admin/Superadmin]
    E -->|Final Approval & Close| F((Closed))
    
    B -.->|Rejected| G[Rejected - Closed]
    C -.->|Rejected| G
    D -.->|Rejected| G
    
    style A fill:#3b82f6,color:#fff
    style B fill:#f59e0b,color:#fff
    style C fill:#8b5cf6,color:#fff
    style D fill:#10b981,color:#fff
    style E fill:#ef4444,color:#fff
    style G fill:#6b7280,color:#fff
```

---

## 📊 ملخص الأدوار والألوان

| اللون | الدور |
|------|-------|
| 🔵 أزرق | User (طالب الصيانة) |
| 🟠 برتقالي | Manager (مدير القسم) |
| 🟣 بنفسجي | Engineer Manager (مهندس مدير) |
| 🟢 أخضر | Engineer / Zone Engineer (مهندس التنفيذ) |
| 🔴 أحمر | Admin / Superadmin (الموافقة النهائية) |
| ⚫ رمادي | مرفوض (Rejected) |

---

## 🔑 النقاط المهمة:

1. **Zone Engineer** يشوف Corrective بس
2. **Engineer Manager** يشوف الأنواع اللي عين ему
3. **Supply** = Admin هو اللي يصرف المستلزمات
4. **كل نوع** ليه flow مختلف حسب متطلبات العمل
