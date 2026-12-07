<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('icon')->default('cpu');
            $t->timestamps();
        });

        Schema::create('brands', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('sku')->unique();
            $t->string('barcode')->nullable();
            $t->string('summary', 500);
            $t->text('description');
            $t->json('specifications')->nullable();
            $t->unsignedBigInteger('price');
            $t->unsignedBigInteger('sale_price')->nullable();
            $t->unsignedBigInteger('cost_price')->nullable();
            $t->unsignedInteger('stock')->default(0);
            $t->unsignedInteger('low_stock')->default(3);
            $t->unsignedInteger('weight_grams')->default(0);
            $t->string('dimensions')->nullable();
            $t->boolean('active')->default(false);
            $t->boolean('featured')->default(false);
            $t->string('seo_title')->nullable();
            $t->string('seo_description')->nullable();
            $t->timestamps();
            $t->index(['active', 'category_id', 'id']);
            $t->index(['active', 'featured']);
        });

        Schema::create('product_variants', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('sku')->unique();
            $t->string('name');
            $t->unsignedBigInteger('price')->nullable();
            $t->unsignedInteger('stock')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('product_images', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->string('alt')->nullable();
            $t->unsignedSmallInteger('position')->default(0);
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t): void {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });

        Schema::create('banners', function (Blueprint $t): void {
            $t->id();
            $t->string('title');
            $t->string('description')->nullable();
            $t->string('image')->nullable();
            $t->string('destination')->default('shop');
            $t->unsignedSmallInteger('position')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('service_offerings', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description');
            $t->string('icon')->default('wrench');
            $t->boolean('remote')->default(true);
            $t->boolean('onsite')->default(true);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t): void {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->text('body');
            $t->boolean('published')->default(false);
            $t->timestamps();
        });

        Schema::create('addresses', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('label');
            $t->string('address');
            $t->string('town');
            $t->string('province', 40);
            $t->string('postcode', 15);
            $t->timestamps();
        });

        Schema::create('wishlists', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unique(['user_id', 'product_id']);
            $t->timestamps();
        });

        Schema::create('carts', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->json('items');
            $t->timestamps();
        });

        Schema::create('shipping_rates', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->string('type', 15);
            $t->json('provinces')->nullable();
            $t->unsignedBigInteger('price')->default(0);
            $t->unsignedBigInteger('per_kilogram')->default(0);
            $t->unsignedBigInteger('free_from')->nullable();
            $t->boolean('active')->default(false);
            $t->timestamps();
        });

        Schema::create('coupons', function (Blueprint $t): void {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('type', 15);
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('minimum')->default(0);
            $t->unsignedInteger('max_uses')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reference', 32)->unique();
            $t->uuid('public_token')->unique();
            $t->uuid('checkout_token')->unique();
            $t->string('name');
            $t->string('email');
            $t->string('phone', 35);
            $t->json('delivery');
            $t->json('billing')->nullable();
            $t->string('shipping_name');
            $t->string('shipping_type', 15);
            $t->string('currency', 3);
            $t->unsignedBigInteger('subtotal');
            $t->unsignedBigInteger('discount');
            $t->unsignedBigInteger('shipping');
            $t->unsignedBigInteger('tax');
            $t->unsignedBigInteger('total');
            $t->string('status', 32)->index();
            $t->string('tracking')->nullable();
            $t->text('owner_note')->nullable();
            $t->timestamp('reservation_expires_at')->nullable()->index();
            $t->timestamp('stock_released_at')->nullable();
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->foreignId('product_variant_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('sku');
            $t->unsignedBigInteger('unit_price');
            $t->unsignedInteger('quantity');
            $t->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 32);
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('gateway', 20);
            $t->string('status', 20)->index();
            $t->string('gateway_reference')->nullable();
            $t->unique(['gateway', 'gateway_reference']);
            $t->unsignedBigInteger('amount');
            $t->string('currency', 3);
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
        });

        Schema::create('payment_webhook_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $t->string('fingerprint', 64)->unique();
            $t->string('status', 30);
            $t->timestamps();
        });

        Schema::create('refunds', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('payment_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('amount');
            $t->string('reference');
            $t->string('reason');
            $t->unique(['payment_id', 'reference']);
            $t->timestamps();
        });

        Schema::create('inventory_movements', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('product_id')->constrained()->restrictOnDelete();
            $t->foreignId('product_variant_id')->nullable()->constrained()->restrictOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->integer('quantity');
            $t->string('reason', 40);
            $t->timestamps();
        });

        Schema::create('bookings', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('service_offering_id')->constrained()->restrictOnDelete();
            $t->string('reference', 32)->unique();
            $t->uuid('public_token')->unique();
            $t->string('name');
            $t->string('email');
            $t->string('phone', 35);
            $t->string('mode', 15);
            $t->string('address')->nullable();
            $t->text('issue');
            $t->string('attachment')->nullable();
            $t->timestamp('preferred_at')->nullable();
            $t->timestamp('confirmed_at')->nullable();
            $t->unsignedBigInteger('callout_fee');
            $t->unsignedBigInteger('extra_charges')->nullable();
            $t->string('currency', 3);
            $t->string('status', 25)->index();
            $t->text('owner_note')->nullable();
            $t->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->string('subject');
            $t->text('message');
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $t): void {
            $t->id();
            $t->string('email')->unique();
            $t->uuid('token')->unique();
            $t->timestamp('consented_at');
            $t->timestamp('unsubscribed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('reviews', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->text('body');
            $t->boolean('approved')->default(false);
            $t->unique(['user_id', 'product_id']);
            $t->index(['product_id', 'approved']);
            $t->timestamps();
        });

        Schema::create('return_requests', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->text('reason');
            $t->string('status', 25)->default('requested');
            $t->text('owner_note')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action');
            $t->string('subject');
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->timestamps();
        });

        Schema::create('roles', function (Blueprint $t): void {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });

        Schema::create('permissions', function (Blueprint $t): void {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });

        Schema::create('role_user', function (Blueprint $t): void {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['role_id', 'user_id']);
        });

        Schema::create('permission_role', function (Blueprint $t): void {
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->primary(['permission_id', 'role_id']);
        });
    }

    public function down(): void
    {
        foreach (['permission_role', 'role_user', 'permissions', 'roles', 'audit_logs', 'return_requests', 'reviews', 'newsletter_subscribers', 'inquiries', 'bookings', 'inventory_movements', 'refunds', 'payment_webhook_events', 'payments', 'order_status_histories', 'order_items', 'orders', 'coupons', 'shipping_rates', 'carts', 'wishlists', 'addresses', 'pages', 'service_offerings', 'banners', 'settings', 'product_images', 'product_variants', 'products', 'brands', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
