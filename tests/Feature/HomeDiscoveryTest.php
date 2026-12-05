<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HomeDiscoveryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'app.client_id' => 'library-a',
        ]);
        DB::purge('sqlite');

        Schema::create('tbook', function (Blueprint $table) {
            $table->string('book_id');
            $table->string('isbn')->primary();
            $table->string('title')->nullable();
            $table->string('writer')->nullable();
            $table->string('cover')->nullable();
            $table->string('category_id')->nullable();
            $table->string('publisher_id')->nullable();
            $table->text('sinopsis')->nullable();
            $table->integer('age')->nullable();
            $table->integer('page')->nullable();
            $table->string('year')->nullable();
        });
        Schema::create('tmapping_book', function (Blueprint $table) {
            $table->string('client_id');
            $table->string('book_id');
            $table->integer('copy')->nullable();
        });
        Schema::create('tbook_category', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('description');
        });
        Schema::create('trent_book', function (Blueprint $table) {
            $table->string('client_id');
            $table->string('book_id');
            $table->dateTime('start_date');
            $table->integer('user_id')->nullable();
            $table->string('flag_end')->default('N');
        });
        Schema::create('ttrx_read', function (Blueprint $table) {
            $table->string('client_id');
            $table->string('book_id');
            $table->integer('user_id');
            $table->string('flag_end');
        });
        Schema::create('tpublisher', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('description');
        });
    }

    public function test_home_discoveries_are_scoped_to_library_and_rank_expected_records(): void
    {
        $this->withoutMiddleware();
        $this->seedDiscoveryBooks();

        DB::table('trent_book')->insert([
            ['client_id' => 'library-a', 'book_id' => 'book-1', 'start_date' => now()->subDays(2)],
            ['client_id' => 'library-a', 'book_id' => 'book-1', 'start_date' => now()->subDay()],
            ['client_id' => 'library-a', 'book_id' => 'book-2', 'start_date' => now()->subDay()],
            ['client_id' => 'library-a', 'book_id' => 'book-2', 'start_date' => now()->subDays(9)],
            ['client_id' => 'library-b', 'book_id' => 'book-4', 'start_date' => now()->subDay()],
        ]);

        $response = $this->getJson('/getHomeDiscoveries')->assertOk();

        $response->assertJsonCount(2, 'borrowed_books')
            ->assertJsonPath('borrowed_books.0.book_id', 'book-1')
            ->assertJsonPath('borrowed_books.0.borrow_count', 2)
            ->assertJsonPath('top_category.name', 'Fiksi')
            ->assertJsonPath('top_category.title_count', 2)
            ->assertJsonPath('top_author.name', 'Ayu')
            ->assertJsonPath('top_author.title_count', 2);

        $this->assertNotContains(
            'book-4',
            collect($response->json('random_books'))->pluck('book_id')->all()
        );
    }

    public function test_home_discoveries_return_empty_borrowing_list_when_no_recent_transactions_exist(): void
    {
        $this->withoutMiddleware();
        $this->seedDiscoveryBooks();

        $this->getJson('/getHomeDiscoveries')
            ->assertOk()
            ->assertJsonPath('borrowed_books', [])
            ->assertJsonPath('top_category.name', 'Fiksi')
            ->assertJsonPath('top_category.title_count', 2)
            ->assertJsonCount(2, 'top_category.books')
            ->assertJsonCount(3, 'random_books')
            ->assertJsonPath('top_author.name', 'Ayu');
    }

    public function test_book_details_do_not_use_other_clients_loans_or_collections(): void
    {
        $this->withoutMiddleware();
        $this->seedDiscoveryBooks();
        DB::table('tpublisher')->insert(['id' => 'p1', 'description' => 'Penerbit']);
        DB::table('tbook')->update(['publisher_id' => 'p1']);
        DB::table('tmapping_book')->update(['copy' => 4]);
        DB::table('trent_book')->insert([
            'client_id' => 'library-b',
            'book_id' => 'book-1',
            'user_id' => 7,
            'flag_end' => 'N',
            'start_date' => now(),
        ]);
        $user = new User(['role' => 'member', 'client_id' => 'library-a']);
        $user->id = 7;
        $this->actingAs($user);

        foreach (['getDetail', 'getDetailAudioBook', 'getDetailVideoBook'] as $endpoint) {
            $this->getJson('/' . $endpoint . '?id=isbn-1')
                ->assertOk()
                ->assertJsonPath('rent', 'N')
                ->assertJsonPath('remaining', 4);
        }

        foreach (['getDetailAudioBook', 'getDetailVideoBook'] as $endpoint) {
            $this->getJson('/' . $endpoint . '?id=isbn-4')->assertOk()->assertContent('{}');
        }
    }

    public function test_reader_information_uses_the_current_library_and_book(): void
    {
        $this->withoutMiddleware();
        $this->seedDiscoveryBooks();
        Schema::create('tclient', function (Blueprint $table) {
            $table->string('client_id');
            $table->string('application_name');
        });
        DB::table('tclient')->insert([
            ['client_id' => 'library-a', 'application_name' => 'Perpustakaan A'],
            ['client_id' => 'library-b', 'application_name' => 'Perpustakaan B'],
        ]);

        $this->getJson('/book-reader-info?token=book-1')
            ->assertOk()
            ->assertJsonPath('title', 'Buku Satu')
            ->assertJsonPath('writer', 'Ayu')
            ->assertJsonPath('application_name', 'Perpustakaan A');
        $this->getJson('/book-reader-info?token=book-4')->assertNotFound();
        $this->getJson('/book-reader-info')->assertNotFound();
    }

    public function test_reader_information_requires_authentication(): void
    {
        config(['session.driver' => 'array']);
        $this->getJson('/book-reader-info?token=book-1')->assertUnauthorized();
    }

    private function seedDiscoveryBooks(): void
    {
        DB::table('tbook_category')->insert([
            ['id' => 'fiction', 'description' => 'Fiksi'],
            ['id' => 'science', 'description' => 'Sains'],
        ]);

        DB::table('tbook')->insert([
            ['book_id' => 'book-1', 'isbn' => 'isbn-1', 'title' => 'Buku Satu', 'writer' => 'Ayu', 'category_id' => 'fiction'],
            ['book_id' => 'book-2', 'isbn' => 'isbn-2', 'title' => 'Buku Dua', 'writer' => 'Ayu', 'category_id' => 'fiction'],
            ['book_id' => 'book-3', 'isbn' => 'isbn-3', 'title' => 'Buku Tiga', 'writer' => 'Bima', 'category_id' => 'science'],
            ['book_id' => 'book-4', 'isbn' => 'isbn-4', 'title' => 'Buku Empat', 'writer' => 'Citra', 'category_id' => 'science'],
        ]);

        DB::table('tmapping_book')->insert([
            ['client_id' => 'library-a', 'book_id' => 'book-1'],
            ['client_id' => 'library-a', 'book_id' => 'book-2'],
            ['client_id' => 'library-a', 'book_id' => 'book-3'],
            ['client_id' => 'library-b', 'book_id' => 'book-4'],
        ]);
    }
}
