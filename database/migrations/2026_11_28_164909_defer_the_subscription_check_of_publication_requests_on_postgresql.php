<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: on PostgreSQL, deleting a user who has subscriptions sets `user_id` of their requests to null
     * while it deletes the subscriptions, before setting `subscription_id` to null too: checked right away, the request
     * would still point to a deleted subscription. Checked at the end of the transaction, it no longer does.
     */
    public function up(): void
    {
        $this->recreateSubscriptionForeignKey(deferred: true);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->recreateSubscriptionForeignKey(deferred: false);
    }

    private function recreateSubscriptionForeignKey(bool $deferred): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        Schema::table('publication_requests', function (Blueprint $table) use ($deferred) {
            $table->dropForeign(['subscription_id']);
            $table->foreign('subscription_id')->references('id')->on('publication_subscriptions')->nullOnDelete()
                ->deferrable($deferred)->initiallyImmediate(! $deferred);
        });
    }
};
