# BusTrack

منصة Laravel لإدارة النقل الجامعي. يتابع الطالب موقع الباص ووقت وصوله، ويسجّل السائق صعود الركاب، وتدير الجامعة المسارات والجداول والاشتراكات من لوحة واحدة.

[كود المشروع](bustrack-laravel/) · [دليل المشروع](bustrack-laravel/README.md) · [توثيق الـAPI](bustrack-laravel/docs/API.md)

## الواجهات

| الدور | الوظائف |
| --- | --- |
| الطالب | تتبّع الباص، تصفية الباصات حسب المحطة، معرفة وقت الوصول والمقاعد المتبقية، طلب الانتظار، عرض بطاقة QR وسجل الرحلات والدفعات |
| السائق | بدء الرحلة ومشاركة الموقع، متابعة طلبات الانتظار، ومسح بطاقات الصعود |
| أدمن الجامعة | إدارة الحافلات والمسارات والجداول والمستخدمين والاشتراكات، وعرض مؤشرات أداء السائقين وتنبيهات الطقس |
| مالك المنصة | إدارة الجامعات وخطط الاشتراك |

## التشغيل محليًا

المتطلبات هي PHP 8.2 أو أحدث مع `pdo_mysql`، وComposer، وNode.js مع npm، وخادم MariaDB أو MySQL. يحتاج تشغيل اختبارات المشروع إلى `pdo_sqlite` أيضًا.

1. افتح phpMyAdmin وأنشئ قاعدة جديدة باسم `bustrack_laravel`، أو أنشئها من تبويب SQL.

   ```sql
   CREATE DATABASE IF NOT EXISTS bustrack_laravel
     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. ادخل مجلد Laravel وأنشئ ملف الإعدادات عند التشغيل لأول مرة.

   ```powershell
   cd bustrack-laravel
   composer install
   Copy-Item .env.example .env
   ```

3. عدّل قيم الاتصال في `.env` حسب إعدادات الخادم. استخدم `mysql` بدل `mariadb` عند تشغيل MySQL.

   ```dotenv
   DB_CONNECTION=mariadb
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=bustrack_laravel
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. شغّل أوامر التجهيز والتطوير.

   ```powershell
   composer setup
   composer dev
   ```

ينشئ `composer setup` مفاتيح التطبيق الناقصة، ويشغّل Laravel migrations لإنشاء الجداول وإضافة بيانات العرض المحلية، ويبني ملفات الواجهة. يشغّل `composer dev` خادم التطبيق وReverb وعامل المهام والمجدول. [افتح BusTrack محليًا](http://127.0.0.1:8000/).

## حسابات العرض المحلية

| الدور | البريد |
| --- | --- |
| الطالب | `rider01@bustrack.test` |
| السائق | `driver02@bustrack.test` |
| أدمن الجامعة | `admin@bustrack.test` |
| مالك المنصة | `owner@bustrack.test` |

كلمة مرور حسابات العرض هي `12345678`. تُنشأ هذه الحسابات عند استخدام `APP_ENV=local`.

## الاختبارات

شغّل الأمر التالي من داخل `bustrack-laravel`.

```powershell
php artisan test
```
