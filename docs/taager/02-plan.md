# خطة التكامل مع منصة تاجر (Taager)

## 🎯 الهدف العام من التكامل

يهدف هذا التكامل إلى ربط متجر Laravel E-Commerce بمنصة تاجر (https://taager.com/sa) لتحقيق:

1. **استيراد منتجات تاجر تلقائياً**
   - جلب المنتجات من API تاجر
   - إنشاء/تحديث المنتجات في قاعدة البيانات المحلية
   - ربط المنتجات بمعرفات تاجر

2. **مزامنة الأسعار والمخزون بشكل دوري**
   - تحديث الأسعار من تاجر كل ساعة
   - تحديث المخزون كل 15 دقيقة
   - ضمان دقة البيانات بين النظامين

3. **إرسال الطلبات الجديدة مباشرة لمنصة تاجر**
   - عند إنشاء طلب جديد في النظام
   - إرسال تفاصيل الطلب إلى API تاجر
   - حفظ رقم الطلب من تاجر (`taager_order_id`)

4. **استقبال حالة الطلب وتحديثها (اختياري)**
   - Webhook من تاجر لتحديث حالة الطلب
   - مزامنة حالة الشحن والتوصيل

---

## 🔌 التواصل مع API الخاص بتاجر

### المتغيرات المطلوبة في `.env`

```env
# تاجر API Configuration
TAAGER_API_BASE_URL=https://api.taager.com
TAAGER_API_KEY=your_api_key_here
TAAGER_COUNTRY=sa
TAAGER_STORE_ID=your_store_id
TAAGER_API_TIMEOUT=30
TAAGER_RETRY_ATTEMPTS=3
```

### طريقة التوثيق (Authentication)

**الافتراض:** تاجر يستخدم API Key في Header
```
Authorization: Bearer {TAAGER_API_KEY}
```
أو
```
X-API-Key: {TAAGER_API_KEY}
```

**ملاحظة:** يجب التحقق من وثائق تاجر الفعلية لتأكيد طريقة التوثيق.

### أنواع REST Endpoints المطلوبة

#### 1. المنتجات (Products)
- `GET /api/products` - جلب قائمة المنتجات
- `GET /api/products/{id}` - جلب تفاصيل منتج
- `GET /api/products/stock` - جلب المخزون
- `GET /api/products/prices` - جلب الأسعار

#### 2. الطلبات (Orders)
- `POST /api/orders` - إنشاء طلب جديد
- `GET /api/orders/{id}` - جلب تفاصيل طلب
- `PUT /api/orders/{id}/status` - تحديث حالة الطلب

#### 3. الفئات (Categories)
- `GET /api/categories` - جلب قائمة الفئات

#### 4. Webhooks (اختياري)
- `POST /webhooks/taager/order-status` - استقبال تحديثات حالة الطلب

**ملاحظة:** هذه Endpoints افتراضية - يجب التحقق من وثائق تاجر الفعلية.

---

## 📋 خطة تنفيذ التكامل داخل Laravel

### أ) إنشاء Service للتعامل مع تاجر

**الملف:** `app/Services/Taager/TaagerClient.php`

**المسؤوليات:**
- إدارة الاتصال مع API تاجر
- معالجة التوثيق
- إرسال واستقبال الطلبات
- معالجة الأخطاء وإعادة المحاولة

**الدوال المطلوبة:**
```php
class TaagerClient
{
    // جلب المنتجات
    public function getProducts($page = 1, $perPage = 100): array
    
    // جلب منتج واحد
    public function getProduct($productId): array
    
    // جلب المخزون
    public function getStock($productId): int
    
    // جلب السعر
    public function getPrice($productId): float
    
    // جلب الفئات
    public function getCategories(): array
    
    // إنشاء طلب
    public function createOrder(array $orderData): array
    
    // جلب تفاصيل طلب
    public function getOrder($orderId): array
    
    // تحديث حالة طلب
    public function updateOrderStatus($orderId, $status): bool
}
```

**المعتمديات:**
- `GuzzleHttp\Client` (موجود بالفعل في المشروع)
- `config('taager')` للإعدادات

---

### ب) إعداد Config

**الملف:** `config/taager.php`

**المحتوى:**
```php
return [
    'api' => [
        'base_url' => env('TAAGER_API_BASE_URL'),
        'api_key' => env('TAAGER_API_KEY'),
        'country' => env('TAAGER_COUNTRY', 'sa'),
        'store_id' => env('TAAGER_STORE_ID'),
        'timeout' => env('TAAGER_API_TIMEOUT', 30),
        'retry_attempts' => env('TAAGER_RETRY_ATTEMPTS', 3),
    ],
    'sync' => [
        'products_interval' => env('TAAGER_SYNC_PRODUCTS_INTERVAL', '6 hours'),
        'stock_interval' => env('TAAGER_SYNC_STOCK_INTERVAL', '15 minutes'),
        'prices_interval' => env('TAAGER_SYNC_PRICES_INTERVAL', '1 hour'),
    ],
];
```

---

### ج) إنشاء Migration لتخزين معلومات تاجر

**الملف:** `database/migrations/YYYY_MM_DD_HHMMSS_add_taager_columns_to_products_table.php`

**إضافة الأعمدة التالية لجدول `products`:**
- `taager_product_id` - `string`, nullable, index
- `taager_sku` - `string`, nullable, index
- `taager_stock` - `integer`, default 0
- `taager_price` - `decimal(10,2)`, nullable
- `taager_category_id` - `string`, nullable
- `taager_synced_at` - `timestamp`, nullable
- `taager_sync_enabled` - `boolean`, default true

**الملف:** `database/migrations/YYYY_MM_DD_HHMMSS_add_taager_columns_to_orders_table.php`

**إضافة الأعمدة التالية لجدول `orders`:**
- `taager_order_id` - `string`, nullable, index
- `taager_synced_at` - `timestamp`, nullable
- `taager_sync_status` - `enum('pending', 'synced', 'failed')`, default 'pending'
- `taager_sync_error` - `text`, nullable

---

### د) مهام (Jobs) للمزامنة

#### 1. Job: SyncTaagerProductsJob

**الملف:** `app/Jobs/Taager/SyncTaagerProductsJob.php`

**المسؤوليات:**
- جلب المنتجات من API تاجر
- إنشاء/تحديث المنتجات في قاعدة البيانات
- ربط المنتجات بمعرفات تاجر
- معالجة الأخطاء وإعادة المحاولة

**المعاملات:**
- `$page` - رقم الصفحة
- `$perPage` - عدد العناصر في الصفحة

**السلوك:**
- جلب المنتجات من API
- لكل منتج:
  - البحث عن منتج موجود بـ `taager_product_id` أو `taager_sku`
  - إذا وُجد: تحديث البيانات
  - إذا لم يُوجد: إنشاء منتج جديد
- حفظ `taager_product_id`, `taager_sku`, `taager_price`
- تحديث `taager_synced_at`

#### 2. Job: SyncTaagerStockJob

**الملف:** `app/Jobs/Taager/SyncTaagerStockJob.php`

**المسؤوليات:**
- جلب المخزون من API تاجر
- تحديث `current_stock` و `taager_stock`
- معالجة المنتجات التي `taager_sync_enabled = true`

**السلوك:**
- جلب قائمة المنتجات المرتبطة بتاجر
- لكل منتج: جلب المخزون من API
- تحديث `current_stock` و `taager_stock`
- تحديث `taager_synced_at`

#### 3. Job: SyncTaagerPricesJob

**الملف:** `app/Jobs/Taager/SyncTaagerPricesJob.php`

**المسؤوليات:**
- جلب الأسعار من API تاجر
- تحديث `unit_price` و `taager_price`
- معالجة المنتجات التي `taager_sync_enabled = true`

**السلوك:**
- جلب قائمة المنتجات المرتبطة بتاجر
- لكل منتج: جلب السعر من API
- تحديث `unit_price` و `taager_price`
- تحديث `taager_synced_at`

#### 4. Job: SendOrderToTaagerJob

**الملف:** `app/Jobs/Taager/SendOrderToTaagerJob.php`

**المسؤوليات:**
- إرسال الطلب إلى API تاجر
- حفظ `taager_order_id`
- معالجة الأخطاء وإعادة المحاولة

**المعاملات:**
- `$orderId` - معرف الطلب

**السلوك:**
- جلب تفاصيل الطلب من قاعدة البيانات
- تحويل بيانات الطلب إلى تنسيق تاجر
- إرسال الطلب إلى API
- حفظ `taager_order_id` و `taager_synced_at`
- تحديث `taager_sync_status` إلى 'synced'
- في حالة الخطأ: تحديث `taager_sync_status` إلى 'failed' و `taager_sync_error`

---

### هـ) أوامر (Artisan Commands)

#### 1. Command: taager:sync-products

**الملف:** `app/Console/Commands/Taager/SyncProductsCommand.php`

**الوصف:** مزامنة المنتجات من تاجر

**الاستخدام:**
```bash
php artisan taager:sync-products
php artisan taager:sync-products --page=1 --per-page=50
```

**الخيارات:**
- `--page` - رقم الصفحة (افتراضي: 1)
- `--per-page` - عدد العناصر (افتراضي: 100)
- `--all` - مزامنة جميع الصفحات

**السلوك:**
- إرسال `SyncTaagerProductsJob` إلى Queue
- عرض رسالة نجاح/فشل

#### 2. Command: taager:sync-stock

**الملف:** `app/Console/Commands/Taager/SyncStockCommand.php`

**الوصف:** مزامنة المخزون من تاجر

**الاستخدام:**
```bash
php artisan taager:sync-stock
php artisan taager:sync-stock --product-id=123
```

**الخيارات:**
- `--product-id` - مزامنة منتج محدد فقط

**السلوك:**
- إرسال `SyncTaagerStockJob` إلى Queue
- عرض رسالة نجاح/فشل

#### 3. Command: taager:sync-prices

**الملف:** `app/Console/Commands/Taager/SyncPricesCommand.php`

**الوصف:** مزامنة الأسعار من تاجر

**الاستخدام:**
```bash
php artisan taager:sync-prices
php artisan taager:sync-prices --product-id=123
```

**الخيارات:**
- `--product-id` - مزامنة منتج محدد فقط

**السلوك:**
- إرسال `SyncTaagerPricesJob` إلى Queue
- عرض رسالة نجاح/فشل

#### 4. Command: taager:send-order

**الملف:** `app/Console/Commands/Taager/SendOrderCommand.php`

**الوصف:** إرسال طلب محدد إلى تاجر

**الاستخدام:**
```bash
php artisan taager:send-order --order-id=123
```

**الخيارات:**
- `--order-id` - معرف الطلب (مطلوب)

**السلوك:**
- إرسال `SendOrderToTaagerJob` إلى Queue
- عرض رسالة نجاح/فشل

---

### و) إعداد جدولة (Scheduler)

**الملف:** `app/Console/Kernel.php`

**التعديلات:**
```php
protected function schedule(Schedule $schedule)
{
    // مزامنة المنتجات كل 6 ساعات
    $schedule->command('taager:sync-products --all')
        ->everySixHours()
        ->withoutOverlapping()
        ->runInBackground();
    
    // مزامنة المخزون كل 15 دقيقة
    $schedule->command('taager:sync-stock')
        ->everyFifteenMinutes()
        ->withoutOverlapping()
        ->runInBackground();
    
    // مزامنة الأسعار كل ساعة
    $schedule->command('taager:sync-prices')
        ->hourly()
        ->withoutOverlapping()
        ->runInBackground();
}
```

**ملاحظة:** يجب إعداد Cron Job على الخادم:
```cron
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

---

### ز) تكامل الطلبات

**الملف:** `app/CPU/order-manager.php`

**التعديلات في دالة `generate_order()`:**

بعد إنشاء الطلب بنجاح (بعد السطر 576):
```php
// إرسال الطلب إلى تاجر
if (config('taager.api.api_key')) {
    SendOrderToTaagerJob::dispatch($order_id)
        ->delay(now()->addSeconds(5)); // تأخير 5 ثواني للتأكد من حفظ الطلب
}
```

**الملف:** `app/Model/Order.php`

**إضافة العلاقة (اختياري):**
```php
public function taagerOrder()
{
    // إذا كان هناك جدول منفصل لتاجر
}
```

---

### ح) معالجة الأخطاء

#### 1. Retry Mechanism

**في Jobs:**
```php
public $tries = 3; // عدد المحاولات
public $backoff = [60, 300, 900]; // تأخير بين المحاولات (بالثواني)
```

#### 2. Logging

**الملف:** `config/logging.php` (إضافة Channel جديد)

**أو استخدام Log مخصص:**

**الملف:** `app/Services/Taager/TaagerLogger.php`

```php
class TaagerLogger
{
    public static function log($message, $level = 'info', $context = [])
    {
        \Log::channel('taager')->$level($message, $context);
    }
    
    public static function logError($message, $exception, $context = [])
    {
        \Log::channel('taager')->error($message, array_merge($context, [
            'exception' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]));
    }
}
```

**الملف:** `storage/logs/taager.log` (سيتم إنشاؤه تلقائياً)

#### 3. Failed Jobs Table

**الاستفادة من:** `failed_jobs` table (موجود بالفعل)

**عند فشل Job:**
- يتم حفظه في `failed_jobs`
- يمكن إعادة المحاولة يدوياً: `php artisan queue:retry {job-id}`

---

### ط) خطة اختبار

#### 1. اختبار استيراد المنتجات

**الخطوات:**
1. تشغيل `php artisan taager:sync-products --page=1 --per-page=10`
2. التحقق من إنشاء/تحديث المنتجات في قاعدة البيانات
3. التحقق من حفظ `taager_product_id`, `taager_sku`
4. التحقق من Logs

**الحالات:**
- ✅ نجاح: منتجات مستوردة
- ❌ فشل: خطأ في API أو بيانات غير صحيحة

#### 2. اختبار تحديث المخزون

**الخطوات:**
1. إنشاء منتج مرتبط بتاجر
2. تشغيل `php artisan taager:sync-stock --product-id={id}`
3. التحقق من تحديث `current_stock` و `taager_stock`

**الحالات:**
- ✅ نجاح: المخزون محدث
- ❌ فشل: منتج غير موجود في تاجر

#### 3. اختبار إرسال الطلب

**الخطوات:**
1. إنشاء طلب جديد في النظام
2. التحقق من إرسال Job إلى Queue
3. التحقق من حفظ `taager_order_id`
4. التحقق من تحديث `taager_sync_status`

**الحالات:**
- ✅ نجاح: طلب مرسل و `taager_order_id` محفوظ
- ❌ فشل: خطأ في API أو بيانات غير صحيحة

#### 4. اختبار حالات API

**أ) Unauthorized (401)**
- إزالة/تغيير `TAAGER_API_KEY`
- التحقق من Logging والرسائل

**ب) Timeout**
- تقليل `TAAGER_API_TIMEOUT` إلى 1 ثانية
- التحقق من Retry Mechanism

**ج) Invalid Data**
- إرسال بيانات غير صحيحة
- التحقق من Validation والرسائل

**د) Rate Limiting (429)**
- إرسال طلبات كثيرة
- التحقق من Throttling

---

## ✅ خطة العمل خطوة بخطوة (Checklist)

### المرحلة 1: الإعداد الأساسي

- [ ] **TGR-01** — إضافة متغيرات تاجر في `.env`
  - `TAAGER_API_BASE_URL`
  - `TAAGER_API_KEY`
  - `TAAGER_COUNTRY`
  - `TAAGER_STORE_ID`
  - `TAAGER_API_TIMEOUT`
  - `TAAGER_RETRY_ATTEMPTS`

- [ ] **TGR-02** — إنشاء `config/taager.php`
  - قراءة المتغيرات من `.env`
  - إعدادات المزامنة

- [ ] **TGR-03** — إنشاء `app/Services/Taager/TaagerClient.php`
  - إعداد HTTP Client
  - دوال API الأساسية
  - معالجة التوثيق

### المرحلة 2: قاعدة البيانات

- [ ] **TGR-04** — إنشاء Migration لإضافة أعمدة تاجر في `products`
  - `taager_product_id`
  - `taager_sku`
  - `taager_stock`
  - `taager_price`
  - `taager_category_id`
  - `taager_synced_at`
  - `taager_sync_enabled`

- [ ] **TGR-05** — إنشاء Migration لإضافة أعمدة تاجر في `orders`
  - `taager_order_id`
  - `taager_synced_at`
  - `taager_sync_status`
  - `taager_sync_error`

- [ ] **TGR-06** — تشغيل Migrations
  - `php artisan migrate`

### المرحلة 3: Jobs

- [ ] **TGR-07** — إنشاء `SyncTaagerProductsJob`
  - جلب المنتجات من API
  - إنشاء/تحديث المنتجات
  - معالجة الأخطاء

- [ ] **TGR-08** — إنشاء `SyncTaagerStockJob`
  - جلب المخزون
  - تحديث `current_stock`

- [ ] **TGR-09** — إنشاء `SyncTaagerPricesJob`
  - جلب الأسعار
  - تحديث `unit_price`

- [ ] **TGR-10** — إنشاء `SendOrderToTaagerJob`
  - إرسال الطلب
  - حفظ `taager_order_id`

### المرحلة 4: Commands

- [ ] **TGR-11** — إنشاء `SyncProductsCommand`
  - `php artisan taager:sync-products`

- [ ] **TGR-12** — إنشاء `SyncStockCommand`
  - `php artisan taager:sync-stock`

- [ ] **TGR-13** — إنشاء `SyncPricesCommand`
  - `php artisan taager:sync-prices`

- [ ] **TGR-14** — إنشاء `SendOrderCommand`
  - `php artisan taager:send-order`

### المرحلة 5: التكامل مع دورة الطلبات

- [ ] **TGR-15** — تعديل `order-manager.php`
  - إضافة `SendOrderToTaagerJob` بعد إنشاء الطلب

- [ ] **TGR-16** — تحديث `Order` Model
  - إضافة Fillable للأعمدة الجديدة

### المرحلة 6: Scheduler

- [ ] **TGR-17** — إعداد `Kernel.php`
  - جدولة مزامنة المنتجات
  - جدولة مزامنة المخزون
  - جدولة مزامنة الأسعار

- [ ] **TGR-18** — إعداد Cron Job على الخادم
  - `* * * * * php artisan schedule:run`

### المرحلة 7: Logging ومعالجة الأخطاء

- [ ] **TGR-19** — إنشاء `TaagerLogger`
  - Logging موحد
  - حفظ الأخطاء في `storage/logs/taager.log`

- [ ] **TGR-20** — إضافة Retry Mechanism في Jobs
  - `$tries = 3`
  - `$backoff = [60, 300, 900]`

- [ ] **TGR-21** — معالجة Failed Jobs
  - التحقق من `failed_jobs` table
  - إعادة المحاولة يدوياً

### المرحلة 8: الاختبار

- [ ] **TGR-22** — اختبار استيراد المنتجات
  - تشغيل Command
  - التحقق من البيانات

- [ ] **TGR-23** — اختبار تحديث المخزون
  - تشغيل Command
  - التحقق من التحديث

- [ ] **TGR-24** — اختبار إرسال الطلب
  - إنشاء طلب
  - التحقق من الإرسال

- [ ] **TGR-25** — اختبار حالات الخطأ
  - Unauthorized
  - Timeout
  - Invalid Data
  - Rate Limiting

### المرحلة 9: التحسينات (اختياري)

- [ ] **TGR-26** — إضافة Webhook لاستقبال تحديثات الطلبات
  - Route: `POST /webhooks/taager/order-status`
  - Controller: `TaagerWebhookController`

- [ ] **TGR-27** — إضافة Dashboard لعرض حالة المزامنة
  - عدد المنتجات المرتبطة
  - آخر مزامنة
  - الأخطاء الأخيرة

- [ ] **TGR-28** — تحسين الأداء
  - Batch Updates
  - Caching
  - Queue Priorities

---

## 🔒 ملاحظات أمنية

1. **لا تخزن Secrets في الكود**
   - جميع المفاتيح في `.env`
   - عدم Commit `.env` إلى Git

2. **Validation للبيانات**
   - التحقق من جميع البيانات القادمة من API
   - Sanitization قبل الحفظ

3. **Rate Limiting**
   - احترام حدود API
   - استخدام Throttling

4. **Error Messages**
   - عدم كشف معلومات حساسة في الأخطاء
   - Logging مفصل بدون كشف Secrets

---

## 📝 ملاحظات إضافية

### FIXME - يحتاج توضيح من المستخدم

1. **طريقة التوثيق الفعلية لتاجر**
   - هل يستخدم Bearer Token؟
   - هل يستخدم API Key في Header؟
   - هل يحتاج OAuth2؟

2. **Endpoints الفعلية**
   - ما هي URLs الفعلية للـ API؟
   - ما هو تنسيق البيانات المطلوب؟

3. **تنسيق البيانات**
   - كيف يبدو Product Object من تاجر؟
   - كيف يبدو Order Object المطلوب إرساله؟

4. **Webhooks**
   - هل تاجر يدعم Webhooks؟
   - ما هو تنسيق Webhook Payload؟

5. **Rate Limits**
   - ما هي حدود API؟
   - كم طلب في الثانية/الدقيقة؟

---

**تاريخ الخطة:** 2024
**الإصدار:** 1.0
**الحالة:** في انتظار الموافقة

---

## ⚠️ تذكير مهم

**لا تبدأ التنفيذ حتى أكتب: `APPROVED PLAN`**

