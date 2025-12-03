<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMpesaColumnsToTransactionPayments extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
            // Check if columns don't already exist
            if (!Schema::hasColumn('transaction_payments', 'mpesa_receipt_number')) {
                $table->string('mpesa_receipt_number')->nullable()->after('card_number');
            }
            if (!Schema::hasColumn('transaction_payments', 'mpesa_transaction_id')) {
                $table->string('mpesa_transaction_id')->nullable()->after('mpesa_receipt_number');
            }
            if (!Schema::hasColumn('transaction_payments', 'mpesa_phone_number')) {
                $table->string('mpesa_phone_number')->nullable()->after('mpesa_transaction_id');
            }
            if (!Schema::hasColumn('transaction_payments', 'mpesa_amount')) {
                $table->decimal('mpesa_amount', 22, 4)->nullable()->after('mpesa_phone_number');
            }
            if (!Schema::hasColumn('transaction_payments', 'mpesa_status')) {
                $table->string('mpesa_status')->nullable()->after('mpesa_amount');
            }
            if (!Schema::hasColumn('transaction_payments', 'mpesa_response')) {
                $table->text('mpesa_response')->nullable()->after('mpesa_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
            $table->dropColumn([
                'mpesa_receipt_number',
                'mpesa_transaction_id',
                'mpesa_phone_number',
                'mpesa_amount',
                'mpesa_status',
                'mpesa_response',
            ]);
        });
    }
}