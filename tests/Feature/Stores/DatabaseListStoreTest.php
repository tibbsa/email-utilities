<?php

declare(strict_types=1);

namespace AshAllenDesign\EmailUtilities\Tests\Feature\Stores;

use AshAllenDesign\EmailUtilities\Lists\ListType;
use AshAllenDesign\EmailUtilities\Stores\DatabaseListStore;
use AshAllenDesign\EmailUtilities\Tests\Feature\TestCase;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;

class DatabaseListStoreTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->migration()->up();
    }

    #[Test]
    public function null_is_returned_if_the_list_is_not_in_the_table(): void
    {
        $this->assertNull((new DatabaseListStore())->get(ListType::DisposableDomains));
    }

    #[Test]
    public function list_can_be_stored_and_retrieved(): void
    {
        $store = new DatabaseListStore();

        $store->put(ListType::DisposableDomains, ['disposable.com', 'throwaway.com']);

        $this->assertSame(['disposable.com', 'throwaway.com'], $store->get(ListType::DisposableDomains));
        $this->assertSame(1, DB::table('email_utilities_lists')->count());
    }

    #[Test]
    public function storing_a_list_again_updates_the_existing_row(): void
    {
        $store = new DatabaseListStore();

        $store->put(ListType::DisposableDomains, ['disposable.com']);
        $store->put(ListType::DisposableDomains, ['throwaway.com']);

        $this->assertSame(['throwaway.com'], $store->get(ListType::DisposableDomains));
        $this->assertSame(1, DB::table('email_utilities_lists')->count());
    }

    #[Test]
    public function lists_are_stored_under_separate_rows(): void
    {
        $store = new DatabaseListStore();

        $store->put(ListType::DisposableDomains, ['disposable.com']);
        $store->put(ListType::RoleAccounts, ['admin']);

        $this->assertSame(['disposable.com'], $store->get(ListType::DisposableDomains));
        $this->assertSame(['admin'], $store->get(ListType::RoleAccounts));
        $this->assertSame(2, DB::table('email_utilities_lists')->count());
    }

    #[Test]
    public function custom_table_name_is_used(): void
    {
        config(['email-utilities.storage.database.table' => 'custom_lists']);

        $this->migration()->up();

        $store = new DatabaseListStore();

        $store->put(ListType::DisposableDomains, ['disposable.com']);

        $this->assertSame(1, DB::table('custom_lists')->count());
        $this->assertSame(['disposable.com'], $store->get(ListType::DisposableDomains));
    }

    #[Test]
    public function null_is_returned_if_the_stored_list_is_empty(): void
    {
        DB::table('email_utilities_lists')->insert(['name' => 'disposable-domains', 'items' => '[]']);

        $this->assertNull((new DatabaseListStore())->get(ListType::DisposableDomains));
    }

    #[Test]
    public function table_is_dropped_when_the_migration_is_rolled_back(): void
    {
        $this->migration()->down();

        $this->assertFalse(Schema::hasTable('email_utilities_lists'));
    }

    /**
     * Use the migration that's published to applications, so that the tests
     * run against the same table.
     */
    private function migration(): Migration
    {
        return require __DIR__.'/../../../database/migrations/create_email_utilities_lists_table.php.stub';
    }
}
