<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Standard FreeRADIUS SQL schema.
 *
 * FreeRADIUS authenticates and accounts straight out of these tables, so the
 * column names and keys have to match its own schema.sql exactly - the server
 * issues raw INSERT/SELECT against them.
 *
 * DATETIME columns are nullable with no zero-date default on purpose: MySQL
 * 5.7+ and MariaDB in strict mode reject '0000-00-00 00:00:00', and the
 * legacy FreeRADIUS schema ships that default, which breaks inserts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radcheck', function (Blueprint $table) {
            $table->id();
            $table->string('username', 64)->default('');
            $table->string('attribute', 64)->default('');
            $table->char('op', 2)->default('==');
            $table->string('value', 253)->default('');

            $table->unique(['username', 'attribute']);
            $table->index('attribute');
        });

        Schema::create('radgroupcheck', function (Blueprint $table) {
            $table->id();
            $table->string('groupname', 64)->default('');
            $table->string('attribute', 64)->default('');
            $table->char('op', 2)->default('==');
            $table->string('value', 253)->default('');
        });

        Schema::create('radusergroup', function (Blueprint $table) {
            $table->id();
            $table->string('username', 64)->default('');
            $table->string('groupname', 64)->default('');
            $table->integer('priority')->default(0);
        });

        Schema::create('radacct', function (Blueprint $table) {
            $table->id('radacctid');
            $table->string('sessionid', 64)->default('');
            $table->string('username', 64)->default('');
            $table->string('groupname', 64)->default('');
            $table->string('realm', 64)->default('');
            $table->string('nasipaddress', 15)->default('');
            $table->string('nasport', 32)->nullable();
            $table->timestamp('starttime')->nullable();
            $table->timestamp('stoptime')->nullable();
            $table->integer('interval')->nullable();
            $table->timestamp('authenticated')->nullable();
            $table->timestamp('connecttime')->nullable();
            $table->timestamp('lastupdate')->nullable();
            $table->unsignedInteger('acctsessiontime')->nullable();
            $table->unsignedBigInteger('acctinputoctets')->nullable();
            $table->unsignedBigInteger('acctoutputoctets')->nullable();
            $table->string('calledstationid', 250)->nullable();
            $table->string('callingstationid', 250)->nullable();
            $table->string('acctterminatecause', 32)->default('');
            $table->string('acctsessionid', 64)->default('');
            $table->unsignedBigInteger('acctinputpackets')->nullable();
            $table->unsignedBigInteger('acctoutputpackets')->nullable();
        });

        Schema::create('radpostauth', function (Blueprint $table) {
            $table->id();
            $table->string('username', 64)->default('');
            $table->string('pass', 64)->default('');
            $table->string('reply', 32)->default('');
            $table->timestamp('authdate')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radpostauth');
        Schema::dropIfExists('radacct');
        Schema::dropIfExists('radusergroup');
        Schema::dropIfExists('radgroupcheck');
        Schema::dropIfExists('radcheck');
    }
};
