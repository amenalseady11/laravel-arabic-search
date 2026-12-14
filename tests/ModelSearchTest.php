<?php

namespace Ameen\ArabicSearch\Tests;

use Ameen\ArabicSearch\Concerns\ArabicSearchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;

class ModelSearchTest extends TestCase
{
    protected function defineDatabaseMigrations(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->arabicSearchable(['name', 'description']);
            $table->timestamps();
        });
    }

    #[Test]
    public function the_blueprint_macro_adds_shadow_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('products', ['name_search', 'description_search']));
    }

    #[Test]
    public function saving_fills_the_shadow_columns(): void
    {
        $product = Product::create(['name' => 'عطر أُمّ القُرى', 'description' => 'رائحة مميزة']);

        $this->assertSame('عطر ام القري', $product->name_search);
        $this->assertSame('رايحه مميزه', $product->description_search);
    }

    #[Test]
    public function it_finds_rows_whatever_the_spelling(): void
    {
        $ahmad = Product::create(['name' => 'مكتبة أحمد']);
        Product::create(['name' => 'مكتبة جرير']);

        $this->assertTrue($ahmad->is(Product::arabicSearch('احمد')->first()));
        $this->assertTrue($ahmad->is(Product::arabicSearch('مكتبه أَحمد')->sole()));
        $this->assertCount(2, Product::arabicSearch('مكتبة')->get());
        $this->assertCount(0, Product::arabicSearch('الرياض')->get());
    }

    #[Test]
    public function all_words_must_match_unless_any_is_asked(): void
    {
        Product::create(['name' => 'شقة للإيجار', 'description' => 'في حي الصفا بجدة']);
        Product::create(['name' => 'فيلا للبيع', 'description' => 'في الرياض']);

        $this->assertCount(1, Product::arabicSearch('شقه جدة')->get());
        $this->assertCount(2, Product::arabicSearch('شقه فيلا', mode: 'any')->get());
        $this->assertCount(0, Product::arabicSearch('جدة', ['name'])->get());
        $this->assertCount(1, Product::arabicSearch('جدة', ['description'])->get());
    }

    #[Test]
    public function an_empty_search_does_not_filter(): void
    {
        Product::create(['name' => 'أ']);
        Product::create(['name' => 'ب']);

        $this->assertCount(2, Product::arabicSearch('  ')->get());
    }

    #[Test]
    public function like_wildcards_in_the_term_are_taken_literally(): void
    {
        Product::create(['name' => 'خصم 50%']);
        Product::create(['name' => 'خصم 500']);

        $found = Product::query()->arabicSearch('50%')->get();
        $this->assertCount(2, $found, 'punctuation is folded, so % is ignored and both match 50');

        config(['arabic-search.normalize.punctuation' => false]);
        $this->app->forgetInstance(\Ameen\ArabicSearch\ArabicNormalizer::class);
        $this->artisan('arabic-search:reindex', ['model' => Product::class])->assertSuccessful();

        $this->assertCount(1, Product::arabicSearch('50%')->get());
    }

    #[Test]
    public function the_reindex_command_fills_old_rows(): void
    {
        DB::table('products')->insert(['name' => 'مدرسة النور', 'created_at' => now(), 'updated_at' => '2020-01-01 00:00:00']);

        $this->assertCount(0, Product::arabicSearch('مدرسه')->get());

        $this->artisan('arabic-search:reindex', ['model' => Product::class])->assertSuccessful();

        $this->assertCount(1, Product::arabicSearch('مدرسه')->get());
        $this->assertSame('2020-01-01 00:00:00', DB::table('products')->value('updated_at'));
    }

    #[Test]
    public function collections_can_be_filtered_in_memory(): void
    {
        $names = collect([['name' => 'أحمد'], ['name' => 'سارة'], ['name' => 'إبراهيم']]);

        $this->assertSame(['أحمد'], $names->arabicFilter('احمد', 'name')->pluck('name')->all());
        $this->assertSame(['سارة'], collect(['أحمد', 'سارة'])->arabicFilter('ساره')->values()->all());
    }
}

class Product extends Model
{
    use ArabicSearchable;

    protected $guarded = [];

    protected $arabicSearchable = ['name', 'description'];
}
