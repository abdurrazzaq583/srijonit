<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pppoe_users', function (Blueprint $table) {
            // Section 1 - PPPoE client (server & network info)
            $table->string('service', 20)->default('pppoe')->after('comment');
            $table->string('profile_alias')->nullable()->after('profile');

            // Section 2 - personal & address info
            $table->string('client_name')->nullable()->after('username');
            $table->string('phone_number', 30)->nullable()->after('client_name');
            $table->string('whatsapp_number', 30)->nullable()->after('phone_number');
            $table->string('email')->nullable()->after('whatsapp_number');
            $table->string('flat_level')->nullable()->after('email');
            $table->string('house_road')->nullable()->after('flat_level');
            $table->string('division')->nullable()->after('house_road');
            $table->string('district')->nullable()->after('division');
            $table->string('thana')->nullable()->after('district');
            $table->string('post_office')->nullable()->after('thana');
            $table->text('address')->nullable()->after('post_office');

            // Section 3 - KYC / BTRC compliance
            $table->string('father_name')->nullable()->after('address');
            $table->string('mother_name')->nullable()->after('father_name');
            $table->date('dob')->nullable()->after('mother_name');
            $table->string('profession')->nullable()->after('dob');
            $table->string('nationality')->default('Bangladeshi')->after('profession');
            $table->string('id_type', 30)->default('NID')->after('nationality');
            $table->string('nid_number')->nullable()->after('id_type');
            $table->string('reference_name')->nullable()->after('nid_number');
            $table->string('reference_phone', 30)->nullable()->after('reference_name');
            $table->string('btrc_category', 40)->default('Broadband_Wired')->after('reference_phone');
            $table->string('allocated_ip')->nullable()->after('btrc_category');
            $table->string('signature_file')->nullable()->after('allocated_ip');
            $table->string('client_photo')->nullable()->after('signature_file');
            $table->string('nid_front')->nullable()->after('client_photo');
            $table->string('nid_back')->nullable()->after('nid_front');

            // Location (linked to the existing zones / subzones / zone_boxes tables)
            $table->unsignedBigInteger('zone_id')->nullable()->after('nid_back')->index();
            $table->unsignedBigInteger('subzone_id')->nullable()->after('zone_id')->index();
            $table->unsignedBigInteger('box_id')->nullable()->after('subzone_id')->index();

            // Section 4 - billing & invoicing rules
            $table->string('software_client_id')->nullable()->after('box_id')->index();
            $table->date('activation_date')->nullable()->after('software_client_id');
            $table->string('billing_type', 20)->default('prorata')->after('activation_date');
            $table->unsignedTinyInteger('billing_day')->default(1)->after('billing_type');
            $table->decimal('monthly_bill', 12, 2)->default(0)->after('billing_day');
            $table->string('user_type', 30)->default('Home User')->after('monthly_bill');
            $table->boolean('automatic')->default(true)->after('user_type');
            $table->date('extended_date')->nullable()->after('automatic');
        });
    }

    public function down(): void
    {
        Schema::table('pppoe_users', function (Blueprint $table) {
            $columns = [
                'service', 'profile_alias',
                'client_name', 'phone_number', 'whatsapp_number', 'email',
                'flat_level', 'house_road', 'division', 'district', 'thana',
                'post_office', 'address',
                'father_name', 'mother_name', 'dob', 'profession', 'nationality',
                'id_type', 'nid_number', 'reference_name', 'reference_phone',
                'btrc_category', 'allocated_ip',
                'signature_file', 'client_photo', 'nid_front', 'nid_back',
                'zone_id', 'subzone_id', 'box_id',
                'software_client_id', 'activation_date', 'billing_type', 'billing_day',
                'monthly_bill', 'user_type', 'automatic', 'extended_date',
            ];

            $table->dropColumn($columns);
        });
    }
};
