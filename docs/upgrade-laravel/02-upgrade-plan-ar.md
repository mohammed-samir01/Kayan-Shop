# خطة الترقية من Laravel 8 إلى Laravel 11

## 🎯 الهدف النهائي

### الإصدارات المستهدفة

- **Laravel:** من `8.65` → إلى `11.x` (أحدث إصدار مستقر)
- **PHP:** من `8.0|8.1` → إلى `8.2` أو `8.3` (حسب ما يدعمه Laravel 11)
- **Laravel 11 يتطلب:** PHP 8.2 على الأقل

### سبب الترقية على مراحل

الترقية على مراحل (8 → 9 → 10 → 11) ضرورية للأسباب التالية:

1. **تقليل المخاطر:** كل إصدار له Breaking Changes خاصة به
2. **سهولة التتبع:** تحديد المشاكل في كل مرحلة
3. **الاستقرار:** التأكد من عمل كل إصدار قبل الانتقال للتالي
4. **التوافق:** بعض الباكدجات قد تحتاج تحديث تدريجي

---

## 📋 خطة الترقية على مراحل

### المرحلة 0: تجهيز البيئة (قبل البدء)

#### 1. عمل فرع Git جديد
```bash
git checkout -b upgrade/laravel-11
git push -u origin upgrade/laravel-11
```

#### 2. أخذ Backup
- ✅ Backup كامل لقاعدة البيانات
- ✅ Backup لملف `.env`
- ✅ Backup لملف `composer.json` و `composer.lock`
- ✅ Tag في Git: `git tag backup-before-upgrade`

#### 3. التأكد من البيئة
- ✅ التأكد من إمكانية تشغيل PHP 8.2+ في بيئة التطوير
- ✅ التأكد من Composer 2.2.0+
- ✅ إعداد بيئة Staging للاختبار (إن أمكن)

---

### المرحلة 1: الترقية من Laravel 8 إلى Laravel 9

#### متطلبات Laravel 9
- **PHP:** 8.0 أو أعلى
- **Composer:** 2.0+

#### التعديلات في `composer.json`

```json
{
  "require": {
    "php": "^8.0|^8.1",
    "laravel/framework": "^9.0",
    "laravel/passport": "^11.0",
    "laravel/sanctum": "^3.0",
    "laravel/socialite": "^5.3",
    "laravel/tinker": "^2.7",
    // باقي الباكدجات...
  },
  "require-dev": {
    "phpunit/phpunit": "^9.5.10",
    "nunomaduro/collision": "^6.0",
    "facade/ignition": "^2.17"
  }
}
```

#### أهم Breaking Changes من 8 → 9

1. **RouteServiceProvider:**
   - إزالة `$namespace` (اختياري في 9، إجباري في 11)
   - تحديث Routes لاستخدام Fully Qualified Class Names

2. **Http Kernel:**
   - تغيير `$routeMiddleware` إلى `$middlewareAliases`

3. **Factories:**
   - تحديث Factories لتتوافق مع Laravel 9

4. **Dates:**
   - إزالة `$dates` Property - استخدام `$casts` بدلاً منها

5. **Helpers:**
   - بعض Helpers قد تكون deprecated

#### ما سيتم فحصه في الكود

- ✅ Routes - إزالة namespace
- ✅ Middleware - تحديث Kernel
- ✅ Models - التحقق من `$dates` و `$casts`
- ✅ Factories - تحديث إذا لزم
- ✅ Helpers - التحقق من deprecated functions

#### خطوات التنفيذ

1. تحديث `composer.json`
2. تشغيل `composer update --with-all-dependencies`
3. تحديث `app/Http/Kernel.php`
4. تحديث Routes (إزالة namespace)
5. تحديث Models (استبدال `$dates` بـ `$casts`)
6. اختبار التطبيق

---

### المرحلة 2: الترقية من Laravel 9 إلى Laravel 10

#### متطلبات Laravel 10
- **PHP:** 8.1 أو أعلى
- **Composer:** 2.2.0+

#### التعديلات في `composer.json`

```json
{
  "require": {
    "php": "^8.1",
    "laravel/framework": "^10.0",
    "laravel/passport": "^11.0",
    "laravel/sanctum": "^3.2",
    "laravel/socialite": "^5.4",
    "laravel/tinker": "^2.8",
    // إزالة fruitcake/laravel-cors
  },
  "require-dev": {
    "phpunit/phpunit": "^10.0",
    "nunomaduro/collision": "^7.0",
    "spatie/laravel-ignition": "^2.0"  // استبدال facade/ignition
  }
}
```

#### أهم Breaking Changes من 9 → 10

1. **CORS:**
   - إزالة `fruitcake/laravel-cors`
   - استخدام `\Illuminate\Http\Middleware\HandleCors::class` المدمج

2. **Ignition:**
   - استبدال `facade/ignition` بـ `spatie/laravel-ignition`

3. **dispatchNow:**
   - إزالة `dispatchNow()` - استخدام `dispatchSync()` بدلاً منها

4. **PHPUnit:**
   - ترقية PHPUnit إلى 10.x

5. **Dates:**
   - إزالة كاملة لـ `$dates` Property

#### ما سيتم تعديله

- ✅ `composer.json` - إزالة CORS، تحديث Ignition
- ✅ `app/Http/Kernel.php` - تحديث HandleCors
- ✅ Jobs - استبدال `dispatchNow()` بـ `dispatchSync()`
- ✅ Models - إزالة أي `$dates` متبقية
- ✅ Tests - تحديث PHPUnit

---

### المرحلة 3: الترقية من Laravel 10 إلى Laravel 11

#### متطلبات Laravel 11
- **PHP:** 8.2 أو أعلى
- **Composer:** 2.2.0+

#### التعديلات في `composer.json`

```json
{
  "require": {
    "php": "^8.2",
    "laravel/framework": "^11.0",
    "laravel/passport": "^12.0",
    "laravel/sanctum": "^4.0",
    "laravel/socialite": "^5.5",
    "laravel/tinker": "^2.9",
    // باقي الباكدجات...
  },
  "require-dev": {
    "phpunit/phpunit": "^11.0",
    "nunomaduro/collision": "^8.0",
    "spatie/laravel-ignition": "^2.4"
  }
}
```

#### أهم Breaking Changes من 10 → 11

1. **Bootstrap Structure:**
   - تغيير كامل في `bootstrap/app.php`
   - بنية جديدة تماماً

2. **RouteServiceProvider:**
   - **إزالة كاملة** - Routes تُسجل مباشرة في `routes/`

3. **Config Files:**
   - بعض Config Files تم دمجها أو إزالتها
   - `config/app.php` قد يحتاج تحديث

4. **Middleware:**
   - تغييرات في طريقة تسجيل Middleware

5. **PHPUnit:**
   - ترقية PHPUnit إلى 11.x

#### ما سيتم تعديله

- ✅ `bootstrap/app.php` - إعادة كتابة كاملة
- ✅ `app/Providers/RouteServiceProvider.php` - إزالة أو تبسيط
- ✅ Routes - نقل التسجيل من RouteServiceProvider
- ✅ Config Files - تحديث حسب الحاجة
- ✅ Middleware - تحديث التسجيل

---

## 📦 التعامل مع الباكدجات

### قائمة الباكدجات التي يجب تحديثها

#### في Laravel 9:
- `laravel/passport`: `^10.2` → `^11.0`
- `laravel/sanctum`: `^2.11` → `^3.0`
- `laravel/socialite`: `^5.2` → `^5.3`
- `barryvdh/laravel-dompdf`: `^2.0` → `^2.1` (أو أحدث)
- `intervention/image`: `^2.7` → `^2.8` (أو الانتقال لـ v3)

#### في Laravel 10:
- `laravel/passport`: `^11.0` → `^11.0` (أو أحدث)
- `laravel/sanctum`: `^3.0` → `^3.2`
- `laravel/socialite`: `^5.3` → `^5.4`
- `phpunit/phpunit`: `^9.5.10` → `^10.0`
- `nunomaduro/collision`: `^5.10` → `^7.0`
- إزالة `fruitcake/laravel-cors`
- استبدال `facade/ignition` بـ `spatie/laravel-ignition`

#### في Laravel 11:
- `laravel/passport`: `^11.0` → `^12.0`
- `laravel/sanctum`: `^3.2` → `^4.0`
- `laravel/socialite`: `^5.4` → `^5.5`
- `phpunit/phpunit`: `^10.0` → `^11.0`
- `nunomaduro/collision`: `^7.0` → `^8.0`

### باكدجات قد تحتاج استبدال

#### 1. `paypal/rest-api-sdk-php: ^1.14`
- **المشكلة:** قديم جداً وغير مدعوم
- **الحل:** 
  - خيار 1: استخدام `paypal/rest-api-sdk-php: ^1.15` (إن وجد)
  - خيار 2: الانتقال لـ PayPal SDK الجديد
  - خيار 3: استخدام Guzzle مباشرة مع PayPal API

#### 2. `nexmo/laravel: ^2.4`
- **المشكلة:** قديم
- **الحل:**
  - خيار 1: استخدام `vonage/vonage-laravel` (الاسم الجديد)
  - خيار 2: استخدام Twilio فقط

#### 3. `intervention/image: ^2.7`
- **المشكلة:** قديم
- **الحل:**
  - خيار 1: ترقية إلى `^2.8`
  - خيار 2: الانتقال لـ `intervention/image: ^3.0` (Breaking Changes)

#### 4. `barryvdh/laravel-dompdf: ^2.0`
- **المشكلة:** قديم
- **الحل:** ترقية إلى `^2.1` أو أحدث

---

## 🧪 خطة الاختبارات والتحقق

### بعد كل مرحلة ترقية

#### 1. أوامر Artisan الأساسية
```bash
# التحقق من الإصدار
php artisan about

# تنظيف Cache
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

# التحقق من Routes
php artisan route:list

# التحقق من Migrations
php artisan migrate:status
```

#### 2. الاختبارات (إن وجدت)
```bash
# تشغيل Tests
php artisan test

# أو
vendor/bin/phpunit
```

#### 3. التحقق من الأخطاء
```bash
# فحص Syntax Errors
php -l app/Http/Kernel.php
php -l app/Providers/RouteServiceProvider.php

# فحص Deprecated Warnings
php artisan about
```

### خطوات Manual Testing الرئيسية

#### 1. الصفحة الرئيسية
- ✅ فتح الصفحة الرئيسية
- ✅ التحقق من عدم وجود أخطاء
- ✅ التحقق من تحميل CSS/JS

#### 2. لوحة التحكم (Admin)
- ✅ تسجيل الدخول كـ Admin
- ✅ فتح لوحة التحكم
- ✅ التحقق من القوائم

#### 3. عمليات CRUD الأساسية
- ✅ إنشاء منتج جديد
- ✅ تعديل منتج
- ✅ حذف منتج
- ✅ عرض قائمة المنتجات

#### 4. عملية الدفع
- ✅ إضافة منتج للسلة
- ✅ الانتقال للدفع
- ✅ اختبار طريقة دفع واحدة على الأقل
- ✅ التحقق من إنشاء الطلب

#### 5. APIs
- ✅ اختبار API endpoint واحد على الأقل
- ✅ التحقق من Authentication
- ✅ التحقق من Response Format

#### 6. Queue Jobs (إن كانت مفعلة)
- ✅ إرسال Email
- ✅ التحقق من معالجة Job

---

## 🔄 خطة الرجوع (Rollback Plan)

### الاعتماد على Git

#### في حالة الفشل في أي مرحلة:

1. **الرجوع للفرع السابق:**
   ```bash
   git checkout main  # أو master
   git branch -D upgrade/laravel-11
   ```

2. **الرجوع لـ Tag:**
   ```bash
   git checkout backup-before-upgrade
   ```

3. **استعادة قاعدة البيانات:**
   - استعادة من Backup

4. **استعادة .env:**
   - استعادة من Backup

### خطة Rollback لكل مرحلة

#### بعد Laravel 9:
- إذا فشلت الترقية لـ 10، يمكن البقاء على 9
- Laravel 9 مدعوم حتى سبتمبر 2024

#### بعد Laravel 10:
- إذا فشلت الترقية لـ 11، يمكن البقاء على 10
- Laravel 10 مدعوم حتى سبتمبر 2025

---

## ✅ Checklist الترقية

### المرحلة 0: التجهيز
- [ ] **UP-00-01:** عمل فرع Git جديد `upgrade/laravel-11`
- [ ] **UP-00-02:** أخذ Backup كامل (قاعدة بيانات + .env + composer files)
- [ ] **UP-00-03:** إنشاء Git Tag: `backup-before-upgrade`
- [ ] **UP-00-04:** التأكد من PHP 8.2+ في بيئة التطوير
- [ ] **UP-00-05:** التأكد من Composer 2.2.0+

### المرحلة 1: Laravel 8 → 9
- [ ] **UP-01-01:** تحديث `composer.json` للانتقال إلى Laravel 9
- [ ] **UP-01-02:** تحديث PHP constraint إلى `^8.0|^8.1`
- [ ] **UP-01-03:** تشغيل `composer update --with-all-dependencies`
- [ ] **UP-01-04:** تحديث `app/Http/Kernel.php` ($routeMiddleware → $middlewareAliases)
- [ ] **UP-01-05:** تحديث Routes (إزالة namespace من RouteServiceProvider)
- [ ] **UP-01-06:** تحديث Models (استبدال $dates بـ $casts)
- [ ] **UP-01-07:** تحديث Factories إذا لزم
- [ ] **UP-01-08:** تحديث الباكدجات المتوافقة مع Laravel 9
- [ ] **UP-01-09:** تشغيل `php artisan about` والتحقق من عدم وجود أخطاء
- [ ] **UP-01-10:** اختبار Manual Testing الأساسي
- [ ] **UP-01-11:** Commit التغييرات: "Upgrade to Laravel 9"

### المرحلة 2: Laravel 9 → 10
- [ ] **UP-02-01:** تحديث `composer.json` للانتقال إلى Laravel 10
- [ ] **UP-02-02:** تحديث PHP constraint إلى `^8.1`
- [ ] **UP-02-03:** إزالة `fruitcake/laravel-cors` من composer.json
- [ ] **UP-02-04:** استبدال `facade/ignition` بـ `spatie/laravel-ignition`
- [ ] **UP-02-05:** تحديث `app/Http/Kernel.php` (HandleCors)
- [ ] **UP-02-06:** استبدال `dispatchNow()` بـ `dispatchSync()` في Jobs
- [ ] **UP-02-07:** تحديث PHPUnit إلى 10.x
- [ ] **UP-02-08:** تحديث الباكدجات المتوافقة مع Laravel 10
- [ ] **UP-02-09:** تشغيل `composer update --with-all-dependencies`
- [ ] **UP-02-10:** تشغيل `php artisan about` والتحقق من عدم وجود أخطاء
- [ ] **UP-02-11:** اختبار Manual Testing الأساسي
- [ ] **UP-02-12:** Commit التغييرات: "Upgrade to Laravel 10"

### المرحلة 3: Laravel 10 → 11
- [ ] **UP-03-01:** تحديث `composer.json` للانتقال إلى Laravel 11
- [ ] **UP-03-02:** تحديث PHP constraint إلى `^8.2`
- [ ] **UP-03-03:** تحديث `bootstrap/app.php` (البنية الجديدة)
- [ ] **UP-03-04:** إزالة أو تبسيط `RouteServiceProvider`
- [ ] **UP-03-05:** نقل تسجيل Routes من RouteServiceProvider
- [ ] **UP-03-06:** تحديث Config Files حسب الحاجة
- [ ] **UP-03-07:** تحديث Middleware Registration
- [ ] **UP-03-08:** تحديث PHPUnit إلى 11.x
- [ ] **UP-03-09:** تحديث الباكدجات المتوافقة مع Laravel 11
- [ ] **UP-03-10:** تشغيل `composer update --with-all-dependencies`
- [ ] **UP-03-11:** تشغيل `php artisan about` والتحقق من عدم وجود أخطاء
- [ ] **UP-03-12:** اختبار Manual Testing الشامل
- [ ] **UP-03-13:** Commit التغييرات: "Upgrade to Laravel 11"

### المرحلة 4: المراجعة النهائية
- [ ] **UP-04-01:** تحديث جميع الباكدجات إلى آخر إصدارات متوافقة
- [ ] **UP-04-02:** تشغيل `composer update` نهائي
- [ ] **UP-04-03:** تشغيل جميع الاختبارات (إن وجدت)
- [ ] **UP-04-04:** اختبار شامل لجميع الميزات الحرجة
- [ ] **UP-04-05:** مراجعة Logs للأخطاء
- [ ] **UP-04-06:** تحديث Documentation
- [ ] **UP-04-07:** إنشاء ملف `docs/upgrade-laravel/03-changes-summary-ar.md`
- [ ] **UP-04-08:** إنشاء/تحديث `docs/upgrade-laravel/README.md`
- [ ] **UP-04-09:** مراجعة نهائية للكود
- [ ] **UP-04-10:** Merge للفرع الرئيسي بعد الموافقة

---

## 📝 ملاحظات إضافية

### FIXME - يحتاج توضيح

1. **بيئة الإنتاج:**
   - ما هو إصدار PHP في بيئة الإنتاج؟
   - هل يمكن ترقية PHP في بيئة الإنتاج؟
   - ما هي خطة الترقية في الإنتاج؟

2. **الاعتمادات الحرجة:**
   - هل هناك تكاملات خارجية حرجة لا يمكن توقفها؟
   - ما هي أوقات الذروة التي يجب تجنب الترقية فيها؟

3. **النسخ الاحتياطية:**
   - هل يوجد نظام Backup تلقائي؟
   - ما هي خطة Rollback في حالة الفشل في الإنتاج؟

4. **الاختبارات:**
   - هل يوجد بيئة Staging للاختبار؟
   - ما هي الميزات الحرجة التي يجب اختبارها أولاً؟

5. **الباكدجات المخصصة:**
   - هل هناك باكدجات مخصصة قد تحتاج تحديث؟
   - ما هي الباكدجات التي لا يمكن استبدالها؟

---

## ⚠️ تحذيرات مهمة

1. **لا تقم بالترقية مباشرة في الإنتاج**
   - استخدم بيئة Staging أولاً
   - اختبر كل شيء قبل النشر

2. **احتفظ بنسخة احتياطية**
   - قاعدة البيانات
   - ملفات المشروع
   - ملفات .env

3. **راقب الأخطاء**
   - تحقق من Logs بعد كل خطوة
   - راقب Deprecated Warnings

4. **اختبر كل شيء**
   - لا تعتمد على أن "كل شيء يعمل"
   - اختبر الميزات الحرجة يدوياً

---

**تاريخ الخطة:** 2024
**الإصدار:** 1.0
**الحالة:** جاهزة للتنفيذ بعد الموافقة

---

## 🚨 تذكير مهم

**لا تبدأ التنفيذ حتى أكتب لك: `APPROVE_UPGRADE`**

