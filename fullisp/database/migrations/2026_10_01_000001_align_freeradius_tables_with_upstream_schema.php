<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aligns the daemon-owned RADIUS tables with the upstream FreeRADIUS 3 schema
 * shipped in mods-config/sql/main/mysql/schema.sql.
 *
 * The original migration modelled radacct on the MikroTik/StarRadius layout
 * (starttime/stoptime, sessionid, nasport, ...) and omitted radgroupreply,
 * nasreload and radreply's `id` column. The sql module's stock queries
 * reference those upstream names directly, so every accounting insert failed
 * and radreply lookups selected a non-existent `id` column.
 *
 * Only tables the daemon owns are touched here. radcheck, radgroupcheck,
 * radusergroup and radpostauth are managed by the application (or already
 * match upstream) and are deliberately left alone.
 */
return new class extends Migration
{
    /** Columns the upstream radacct has; used to detect an unconverted table. */
    private const RADACCT_UPSTREAM = [
        'acctsessionid', 'acctuniqueid', 'username', 'realm', 'nasipaddress',
        'nasportid', 'nasporttype', 'acctstarttime', 'acctupdatetime',
        'acctstoptime', 'acctinterval', 'acctsessiontime', 'acctauthentic',
        'connectinfo_start', 'connectinfo_stop', 'acctinputoctets',
        'acctoutputoctets', 'calledstationid', 'callingstationid',
        'acctterminatecause', 'servicetype', 'framedprotocol',
        'framedipaddress', 'framedipv6address', 'framedipv6prefix',
        'framedinterfaceid', 'delegatedipv6prefix', 'class',
    ];

    private const RADACCT_DDL = <<<'SQL'
        CREATE TABLE radacct (
          radacctid bigint(21) NOT NULL auto_increment,
          acctsessionid varchar(64) NOT NULL default '',
          acctuniqueid varchar(32) NOT NULL default '',
          username varchar(64) NOT NULL default '',
          realm varchar(64) default '',
          nasipaddress varchar(15) NOT NULL default '',
          nasportid varchar(32) default NULL,
          nasporttype varchar(32) default NULL,
          acctstarttime datetime NULL default NULL,
          acctupdatetime datetime NULL default NULL,
          acctstoptime datetime NULL default NULL,
          acctinterval int(12) default NULL,
          acctsessiontime int(12) unsigned default NULL,
          acctauthentic varchar(32) default NULL,
          connectinfo_start varchar(128) default NULL,
          connectinfo_stop varchar(128) default NULL,
          acctinputoctets bigint(20) default NULL,
          acctoutputoctets bigint(20) default NULL,
          calledstationid varchar(50) NOT NULL default '',
          callingstationid varchar(50) NOT NULL default '',
          acctterminatecause varchar(32) NOT NULL default '',
          servicetype varchar(32) default NULL,
          framedprotocol varchar(32) default NULL,
          framedipaddress varchar(15) NOT NULL default '',
          framedipv6address varchar(45) NOT NULL default '',
          framedipv6prefix varchar(45) NOT NULL default '',
          framedinterfaceid varchar(44) NOT NULL default '',
          delegatedipv6prefix varchar(45) NOT NULL default '',
          class varchar(64) default NULL,
          PRIMARY KEY (radacctid),
          UNIQUE KEY acctuniqueid (acctuniqueid),
          KEY username (username),
          KEY framedipaddress (framedipaddress),
          KEY framedipv6address (framedipv6address),
          KEY framedipv6prefix (framedipv6prefix),
          KEY framedinterfaceid (framedinterfaceid),
          KEY delegatedipv6prefix (delegatedipv6prefix),
          KEY acctsessionid (acctsessionid),
          KEY acctsessiontime (acctsessiontime),
          KEY acctstarttime (acctstarttime),
          KEY acctinterval (acctinterval),
          KEY acctstoptime (acctstoptime),
          KEY nasipaddress (nasipaddress),
          KEY class (class)
        ) ENGINE = INNODB
        SQL;

    public function up(): void
    {
        $mysql = DB::connection()->getDriverName() === 'mysql';

        if (Schema::hasTable('radacct')) {
            $columns = Schema::getColumnListing('radacct');

            if (array_diff(self::RADACCT_UPSTREAM, $columns) !== []) {
                DB::statement('DROP TABLE radacct');
            }
        }

        if (! Schema::hasTable('radacct')) {
            if ($mysql) {
                DB::statement(self::RADACCT_DDL);
            } else {
                $this->createRadAcctPortable();
            }
        }

        if (! Schema::hasColumn('radreply', 'id')) {
            DB::statement('DROP TABLE IF EXISTS radreply');

            if ($mysql) {
                DB::statement(<<<'SQL'
                    CREATE TABLE radreply (
                      id int(11) unsigned NOT NULL auto_increment,
                      username varchar(64) NOT NULL default '',
                      attribute varchar(64) NOT NULL default '',
                      op char(2) NOT NULL DEFAULT '=',
                      value varchar(253) NOT NULL default '',
                      PRIMARY KEY (id),
                      KEY username (username(32))
                    )
                    SQL);
            } else {
                $this->createRadReplyPortable('radreply', 'username');
            }
        }

        if (! Schema::hasTable('radgroupreply')) {
            if ($mysql) {
                DB::statement(<<<'SQL'
                    CREATE TABLE radgroupreply (
                      id int(11) unsigned NOT NULL auto_increment,
                      groupname varchar(64) NOT NULL default '',
                      attribute varchar(64) NOT NULL default '',
                      op char(2) NOT NULL DEFAULT '=',
                      value varchar(253) NOT NULL default '',
                      PRIMARY KEY (id),
                      KEY groupname (groupname(32))
                    )
                    SQL);
            } else {
                $this->createRadReplyPortable('radgroupreply', 'groupname');
            }
        }

        if (! Schema::hasTable('nasreload')) {
            if ($mysql) {
                DB::statement(<<<'SQL'
                    CREATE TABLE nasreload (
                      nasipaddress varchar(15) NOT NULL,
                      reloadtime datetime NOT NULL,
                      PRIMARY KEY (nasipaddress)
                    ) ENGINE = INNODB
                    SQL);
            } else {
                Schema::create('nasreload', function (Blueprint $table) {
                    $table->string('nasipaddress', 15)->primary();
                    $table->dateTime('reloadtime');
                });
            }
        }

        if (! Schema::hasTable('nas')) {
            if ($mysql) {
                DB::statement(<<<'SQL'
                    CREATE TABLE nas (
                      id int(10) NOT NULL auto_increment,
                      nasname varchar(128) NOT NULL,
                      shortname varchar(32),
                      type varchar(30) DEFAULT 'other',
                      ports int(5),
                      secret varchar(60) DEFAULT 'secret' NOT NULL,
                      server varchar(64),
                      community varchar(50),
                      description varchar(200) DEFAULT 'RADIUS Client',
                      PRIMARY KEY (id),
                      KEY nasname (nasname)
                    ) ENGINE = INNODB
                    SQL);
            } else {
                Schema::create('nas', function (Blueprint $table) {
                    $table->increments('id');
                    $table->string('nasname', 128);
                    $table->string('shortname', 32)->nullable();
                    $table->string('type', 30)->default('other');
                    $table->integer('ports')->nullable();
                    $table->string('secret', 60)->default('secret');
                    $table->string('server', 64)->nullable();
                    $table->string('community', 50)->nullable();
                    $table->string('description', 200)->default('RADIUS Client');
                });
            }
        }

        if (Schema::hasTable('radpostauth') && ! Schema::hasColumn('radpostauth', 'class')) {
            DB::statement('ALTER TABLE radpostauth ADD COLUMN class varchar(64) NULL');
        }
    }

    /**
     * The DDL above is the daemon's own schema, so MySQL gets it verbatim. The
     * test suite runs on SQLite, which rejects auto_increment, ENGINE and the
     * inline KEY clauses; these two builders produce the same columns without
     * the MySQL-only syntax.
     */
    private function createRadAcctPortable(): void
    {
        Schema::create('radacct', function (Blueprint $table) {
            $table->increments('radacctid');
            $table->string('acctsessionid', 64)->default('');
            $table->string('acctuniqueid', 32)->default('');
            $table->string('username', 64)->default('');
            $table->string('realm')->nullable();
            $table->string('nasipaddress', 15)->default('');
            $table->string('nasportid', 32)->nullable();
            $table->string('nasporttype', 32)->nullable();
            $table->dateTime('acctstarttime')->nullable();
            $table->dateTime('acctupdatetime')->nullable();
            $table->dateTime('acctstoptime')->nullable();
            $table->integer('acctinterval')->nullable();
            $table->integer('acctsessiontime')->nullable();
            $table->string('acctauthentic', 32)->nullable();
            $table->string('connectinfo_start', 128)->nullable();
            $table->string('connectinfo_stop', 128)->nullable();
            $table->bigInteger('acctinputoctets')->nullable();
            $table->bigInteger('acctoutputoctets')->nullable();
            $table->string('calledstationid', 50)->default('');
            $table->string('callingstationid', 50)->default('');
            $table->string('acctterminatecause', 32)->default('');
            $table->string('servicetype', 32)->nullable();
            $table->string('framedprotocol', 32)->nullable();
            $table->string('framedipaddress', 15)->default('');
            $table->string('framedipv6address', 45)->default('');
            $table->string('framedipv6prefix', 45)->default('');
            $table->string('framedinterfaceid', 44)->default('');
            $table->string('delegatedipv6prefix', 44)->default('');
            $table->string('class', 64)->nullable();
            $table->unique('acctuniqueid');
        });
    }

    private function createRadReplyPortable(string $name, string $ownerColumn): void
    {
        Schema::create($name, function (Blueprint $table) use ($ownerColumn) {
            $table->increments('id');
            $table->string($ownerColumn, 64)->default('');
            $table->string('attribute', 64)->default('');
            $table->string('op', 2)->default('=');
            $table->string('value', 253)->default('');
        });
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS radgroupreply');
        DB::statement('DROP TABLE IF EXISTS nasreload');
        DB::statement('DROP TABLE IF EXISTS nas');
    }
};
