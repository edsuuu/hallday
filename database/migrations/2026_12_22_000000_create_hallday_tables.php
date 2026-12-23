<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Este arquivo mudou de nome com o produto. Quem instalou antes já tem as
     * tabelas, e o Laravel tentaria criá-las de novo no próximo migrate.
     */
    public function up(): void
    {
        if (Schema::hasTable('parties')) {
            return;
        }

        Schema::create('spaces', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('capacity');
            $table->unsignedBigInteger('base_price_cents');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('document')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_cents');
            $table->boolean('per_guest')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('parties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('space_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('status')->default('quote')->index();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->index();
            $table->unsignedInteger('guests');
            $table->unsignedBigInteger('discount_cents')->default(0);
            $table->date('quote_valid_until')->nullable();
            $table->date('hold_until')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('party_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('party_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_price_cents');
            $table->boolean('per_guest')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('occupancies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('space_id')->constrained()->restrictOnDelete();
            $table->foreignId('party_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('slot');
            $table->unique(['space_id', 'slot']);
        });

        Schema::create('contracts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('party_id')->unique()->constrained()->cascadeOnDelete();
            $table->longText('body');
            $table->unsignedBigInteger('total_cents');
            $table->dateTime('generated_at');
            $table->foreignId('generated_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('signed_at')->nullable();
            $table->text('signed_note')->nullable();
            $table->timestamps();
        });

        Schema::create('installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('party_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->date('due_date')->index();
            $table->unsignedBigInteger('amount_cents');
            $table->dateTime('paid_at')->nullable();
            $table->string('payment_method')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['party_id', 'number']);
        });

        Schema::create('tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('party_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->date('due_date')->index();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('done_at')->nullable();
            $table->foreignId('done_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('task_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->unsignedInteger('days_before');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        Schema::create('party_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('party_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('action');
            $table->json('details')->nullable();
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('party_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('task_templates');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('installments');
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('occupancies');
        Schema::dropIfExists('party_items');
        Schema::dropIfExists('parties');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('spaces');
    }
};
