# Laravel Arabic Search

[![tests](https://github.com/amenalseady11/laravel-arabic-search/actions/workflows/tests.yml/badge.svg)](https://github.com/amenalseady11/laravel-arabic-search/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777bb4)
![Laravel](https://img.shields.io/badge/Laravel-11%20%7C%2012%20%7C%2013-ff2d20)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

Arabic-aware search for Eloquent. A user types `احمد` and finds `أحمد`. They type `مدرسه` and find `مدرسة`.

```php
Product::arabicSearch('مكتبه احمد')->get();   // finds "مكتبة أحمد"
```

[العربية ↓](#بالعربي)

## Why

Search is one of the first features every app needs, and Arabic breaks plain `LIKE` queries. The same word is commonly typed several ways:

| Typed | Stored | Plain `LIKE` |
| --- | --- | --- |
| احمد | أحمد | no match |
| مدرسه | مدرسة | no match |
| مستشفي | مستشفى | no match |
| محمد | مُحَمَّد | no match |
| ٣ غرف | 3 غرف | no match |

Database collations don't fold these letters, and full-text engines need extra servers. Existing PHP packages for this have almost no users. This package fixes it inside your normal database with no extra service:

1. It keeps a **normalized copy** of each searchable column (for example `name_search`), filled on every save.
2. `arabicSearch()` normalizes the user's words the same way and searches those copies.

Because both sides are normalized the same way, every spelling meets in the middle. It works on MySQL, MariaDB, PostgreSQL, SQLite and SQL Server.

## Install

```bash
composer require amenalseady11/laravel-arabic-search
php artisan vendor:publish --tag=arabic-search-config   # optional
```

## Usage

### 1. Add the shadow columns

```php
Schema::table('products', function (Blueprint $table) {
    $table->arabicSearchable(['name', 'description']);   // adds name_search, description_search
});
```

### 2. Use the trait

```php
use Ameen\ArabicSearch\Concerns\ArabicSearchable;

class Product extends Model
{
    use ArabicSearchable;

    protected $arabicSearchable = ['name', 'description'];
    // or name the columns yourself: ['name' => 'name_normalized']
}
```

### 3. Fill rows that already exist

```bash
php artisan arabic-search:reindex "App\Models\Product"
```

This writes the shadow columns directly, so it doesn't fire model events or change `updated_at`.

### 4. Search

```php
Product::arabicSearch($request->q)->paginate();               // every word must match
Product::arabicSearch('شقه فيلا', mode: 'any')->get();          // any word
Product::arabicSearch('جدة', ['description'])->get();           // one column only

Product::where('active', true)->arabicSearch($q)->latest()->get(); // chains like any scope
```

### Without a database

```php
use Ameen\ArabicSearch\Facades\ArabicSearch;

ArabicSearch::normalize('مُحَمَّدٌ أحمد');           // "محمد احمد"
ArabicSearch::contains('شقة للإيجار في جدة', 'جده ايجار'); // true

collect($users)->arabicFilter('ساره', 'name');   // filter a collection in memory
```

## What gets folded

Each one can be turned off in `config/arabic-search.php`.

| Switch | Example |
| --- | --- |
| `diacritics` | مَدْرَسَة → مدرسة |
| `tatweel` | جـــدة → جدة |
| `alef` | أ إ آ ٱ → ا |
| `ta_marbuta` | ة → ه |
| `alef_maqsura` | ى → ي |
| `hamza_carriers` | ؤ → و، ئ → ي |
| `digits` | ١٢٣ → 123 |
| `lowercase` | Laravel → laravel |
| `punctuation` | ، ؛ ؟ . → space |

## Good to know

- `LIKE '%word%'` can't use a normal index. For tables with up to a few hundred thousand rows it is usually fast enough. For millions of rows, put a full-text index on the shadow columns or send them to Scout/Meilisearch: they are already normalized, which helps those engines too.
- The search escapes `%` and `_` in what the user types.

## Testing

```bash
composer test
```

---

## بالعربي

حزمة Laravel تخلي البحث بالعربي **يلقى النتيجة مهما اختلفت طريقة الكتابة**: المستخدم يكتب `احمد` ويلقى `أحمد`، يكتب `مدرسه` ويلقى `مدرسة`، يكتب `مستشفي` ويلقى `مستشفى`.

### ليش؟

استعلام `LIKE` العادي يفشل مع الهمزات والتاء المربوطة والألف المقصورة والتشكيل والأرقام العربية. الحزمة تحفظ نسخة "موحّدة" من كل عمود تبحث فيه، وتوحّد كلمات البحث بنفس الطريقة، فتلتقي كل الكتابات المختلفة. بدون أي خادم بحث إضافي.

### الاستخدام

```php
// في الـ migration
$table->arabicSearchable(['name', 'description']);

// في الموديل
use \Ameen\ArabicSearch\Concerns\ArabicSearchable;
protected $arabicSearchable = ['name', 'description'];

// البحث
Product::arabicSearch('مكتبه احمد')->get();
```

وللسجلات الموجودة من قبل:

```bash
php artisan arabic-search:reindex "App\Models\Product"
```

## License

MIT. See [LICENSE](LICENSE).
